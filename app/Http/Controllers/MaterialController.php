<?php

namespace App\Http\Controllers;

use App\Models\ClassRoom;
use App\Models\Material;
use App\Models\MaterialCompletion;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MaterialController extends Controller
{
    public function __construct(private NotificationService $notificationService) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $classId = $request->query('class_id');
        $status = $request->query('status');

        $query = Material::query()->with(['classRoom:id,name,subject,teacher_id']);

        if ($user->isTeacher()) {
            $query->whereHas('classRoom', fn ($q) => $q->where('teacher_id', $user->id));
            if ($status && in_array($status, ['published', 'draft'], true)) {
                $query->where('status', $status);
            }
        } else {
            $query->where('status', 'published')
                ->whereHas('classRoom.members', fn ($q) => $q->where('student_id', $user->id));
        }

        if ($classId) {
            $query->where('class_room_id', (int) $classId);
        }

        $completedIds = $user->isStudent()
            ? MaterialCompletion::where('student_id', $user->id)->pluck('material_id')->all()
            : [];

        $materials = $query->orderBy('order_number')->orderBy('id')->get()
            ->map(fn (Material $m) => $this->formatMaterial($m, in_array($m->id, $completedIds, true)));

        return response()->json([
            'success' => true,
            'data' => $materials,
        ]);
    }

    public function show(Request $request, Material $material): JsonResponse
    {
        Gate::authorize('view', $material);
        $material->load('classRoom:id,name,subject,teacher_id');

        $isCompleted = $request->user()->isStudent()
            ? MaterialCompletion::where('material_id', $material->id)
                ->where('student_id', $request->user()->id)
                ->exists()
            : false;

        return response()->json([
            'success' => true,
            'data' => $this->formatMaterial($material, $isCompleted),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->isTeacher(), 403);

        $validated = $request->validate([
            'classId' => ['required', 'integer', 'exists:class_rooms,id'],
            'title' => ['required', 'string', 'min:3', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'content' => ['required', 'string', 'min:5'],
            'order' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', 'in:published,draft'],
            'duration' => ['nullable', 'string', 'max:40'],
            'mediaCaption' => ['nullable', 'string', 'max:255'],
            'videoUrl' => ['nullable', 'url', 'max:255'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,doc,docx,ppt,pptx,png,jpg,jpeg,webp,zip', 'max:10240'],
        ]);

        $classRoom = ClassRoom::findOrFail($validated['classId']);
        Gate::authorize('manage', $classRoom);

        $filePath = null;
        $origName = null;
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $origName = $file->getClientOriginalName();
            $filePath = $file->store('materials/' . $classRoom->id, 'local');
        }

        $material = Material::create([
            'class_room_id' => $classRoom->id,
            'teacher_id' => $user->id,
            'title' => trim($validated['title']),
            'description' => isset($validated['description']) ? trim($validated['description']) : null,
            'content' => $validated['content'],
            'file_path' => $filePath,
            'original_filename' => $origName,
            'video_url' => $validated['videoUrl'] ?? null,
            'order_number' => $validated['order'] ?? ($classRoom->materials()->count() + 1),
            'status' => $validated['status'] ?? 'published',
            'duration' => $validated['duration'] ?? '15 menit',
            'media_caption' => isset($validated['mediaCaption']) ? trim($validated['mediaCaption']) : null,
        ]);

        if ($material->status === 'published') {
            $studentIds = $classRoom->members()->pluck('student_id');
            $this->notificationService->notifyMany(
                $studentIds,
                "Materi Baru: {$classRoom->subject}",
                $material->title,
                'info',
                ['link' => route('student.material-detail', ['id' => $material->id])]
            );
        }

        $this->notificationService->logActivity(
            $user->id,
            $classRoom->id,
            'material.created',
            "{$user->name} menambahkan materi: {$material->title}",
            $classRoom->name
        );

        $material->load('classRoom:id,name,subject,teacher_id');

        return response()->json([
            'success' => true,
            'message' => $material->status === 'published'
                ? 'Materi berhasil diterbitkan.'
                : 'Materi disimpan sebagai draft.',
            'data' => $this->formatMaterial($material, false),
        ], 201);
    }

    public function update(Request $request, Material $material): JsonResponse
    {
        Gate::authorize('manage', $material);

        $validated = $request->validate([
            'classId' => ['nullable', 'integer', 'exists:class_rooms,id'],
            'title' => ['required', 'string', 'min:3', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'content' => ['required', 'string', 'min:5'],
            'order' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', 'in:published,draft'],
            'duration' => ['nullable', 'string', 'max:40'],
            'mediaCaption' => ['nullable', 'string', 'max:255'],
            'videoUrl' => ['nullable', 'url', 'max:255'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,doc,docx,ppt,pptx,png,jpg,jpeg,webp,zip', 'max:10240'],
        ]);

        $targetClassId = $material->class_room_id;
        if (!empty($validated['classId']) && (int) $validated['classId'] !== $material->class_room_id) {
            $newClass = ClassRoom::findOrFail($validated['classId']);
            Gate::authorize('manage', $newClass);
            $targetClassId = $newClass->id;
        }

        $updateData = [
            'class_room_id' => $targetClassId,
            'title' => trim($validated['title']),
            'description' => isset($validated['description']) ? trim($validated['description']) : null,
            'content' => $validated['content'],
            'video_url' => $validated['videoUrl'] ?? null,
            'order_number' => $validated['order'] ?? $material->order_number,
            'status' => $validated['status'] ?? $material->status,
            'duration' => $validated['duration'] ?? $material->duration,
            'media_caption' => isset($validated['mediaCaption']) ? trim($validated['mediaCaption']) : null,
        ];

        if ($request->hasFile('attachment')) {
            if ($material->file_path) {
                Storage::disk('local')->delete($material->file_path);
            }
            $file = $request->file('attachment');
            $updateData['original_filename'] = $file->getClientOriginalName();
            $updateData['file_path'] = $file->store('materials/' . $targetClassId, 'local');
        }

        $material->update($updateData);
        $material->load('classRoom:id,name,subject,teacher_id');

        return response()->json([
            'success' => true,
            'message' => 'Materi berhasil diperbarui.',
            'data' => $this->formatMaterial($material, false),
        ]);
    }

    public function destroy(Material $material): JsonResponse
    {
        Gate::authorize('manage', $material);
        if ($material->file_path) {
            Storage::disk('local')->delete($material->file_path);
        }
        $material->delete();

        return response()->json([
            'success' => true,
            'message' => 'Materi berhasil dihapus.',
        ]);
    }

    public function toggleComplete(Request $request, Material $material): JsonResponse
    {
        Gate::authorize('view', $material);
        $user = $request->user();
        abort_unless($user->isStudent(), 403);

        $existing = MaterialCompletion::where('material_id', $material->id)
            ->where('student_id', $user->id)
            ->first();

        if ($existing) {
            $existing->delete();
            $completed = false;
        } else {
            MaterialCompletion::create([
                'material_id' => $material->id,
                'student_id' => $user->id,
                'completed_at' => now(),
            ]);
            $completed = true;
        }

        $material->load('classRoom:id,name,subject,teacher_id');

        return response()->json([
            'success' => true,
            'message' => $completed
                ? 'Materi ditandai selesai. Progres belajar diperbarui.'
                : 'Tanda selesai dibatalkan.',
            'data' => $this->formatMaterial($material, $completed),
        ]);
    }

    public function download(Material $material): StreamedResponse
    {
        Gate::authorize('view', $material);
        abort_unless($material->file_path && Storage::disk('local')->exists($material->file_path), 404);

        return Storage::disk('local')->download(
            $material->file_path,
            $material->original_filename ?: basename($material->file_path),
            ['X-Content-Type-Options' => 'nosniff']
        );
    }

    private function formatMaterial(Material $m, bool $isCompleted): array
    {
        return [
            'id' => $m->id,
            'classId' => $m->class_room_id,
            'className' => $m->classRoom?->name ?? 'Kelas',
            'subject' => $m->classRoom?->subject ?? '',
            'title' => $m->title,
            'description' => $m->description ?? '',
            'content' => $m->content ?? '',
            'order' => $m->order_number,
            'status' => $m->status,
            'duration' => $m->duration ?? '15 menit',
            'mediaCaption' => $m->media_caption ?? '',
            'videoUrl' => $m->video_url ?? '',
            'hasAttachment' => (bool) $m->file_path,
            'attachmentName' => $m->original_filename ?? '',
            'downloadUrl' => $m->file_path ? route('materials.download', $m) : '',
            'isCompleted' => $isCompleted,
            'updatedAt' => $m->updated_at?->toIso8601String(),
        ];
    }
}
