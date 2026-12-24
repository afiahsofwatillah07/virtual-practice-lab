<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\AssignmentDraft;
use App\Models\Submission;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubmissionController extends Controller
{
    public function __construct(private NotificationService $notificationService) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $classId = $request->query('class_id');
        $assignmentId = $request->query('assignment_id');
        $status = $request->query('status');

        $query = Submission::query()
            ->with([
                'student:id,name,email,nis',
                'assignment:id,class_room_id,title,assignment_type,max_score,due_at',
                'assignment.classRoom:id,name,subject,teacher_id',
                'grade.teacher:id,name',
            ]);

        if ($user->isTeacher()) {
            $query->whereHas('assignment.classRoom', fn ($q) => $q->where('teacher_id', $user->id));
        } else {
            $query->where('student_id', $user->id);
        }

        if ($classId) {
            $query->whereHas('assignment', fn ($q) => $q->where('class_room_id', (int) $classId));
        }
        if ($assignmentId) {
            $query->where('assignment_id', (int) $assignmentId);
        }
        if ($status && in_array($status, ['submitted', 'graded'], true)) {
            $query->where('status', $status);
        }

        $subs = $query->latest('submitted_at')->get()
            ->map(fn (Submission $s) => $this->formatSubmission($s));

        return response()->json([
            'success' => true,
            'data' => $subs,
        ]);
    }

    public function show(Submission $submission): JsonResponse
    {
        Gate::authorize('view', $submission);

        $submission->load([
            'student:id,name,email,nis',
            'assignment.classRoom:id,name,subject,teacher_id',
            'grade.teacher:id,name',
            'gradeHistories' => fn ($q) => $q->latest()->with('teacher:id,name'),
        ]);

        return response()->json([
            'success' => true,
            'data' => $this->formatSubmission($submission, true),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->isStudent(), 403);

        $validated = $request->validate([
            'assignment_id' => ['required', 'integer', 'exists:assignments,id'],
            'content' => ['nullable', 'string'],
            'html_code' => ['nullable', 'string'],
            'css_code' => ['nullable', 'string'],
            'javascript_code' => ['nullable', 'string'],
            'attachment' => ['nullable', 'file', 'mimes:html,css,js,php,txt,pdf,zip,png,jpg,jpeg', 'max:5120'],
        ]);

        $assignment = Assignment::with('classRoom')->findOrFail($validated['assignment_id']);
        Gate::authorize('submit', $assignment);

        $content = trim((string) ($validated['content'] ?? ''));
        $htmlCode = $validated['html_code'] ?? ($assignment->assignment_type === 'practice' ? $content : null);

        if ($content === '' && !$htmlCode && !$request->hasFile('attachment')) {
            return response()->json([
                'success' => false,
                'message' => 'Jawaban, kode praktik, atau file pengumpulan wajib diisi.',
                'errors' => ['content' => ['Isi jawaban atau lampirkan file terlebih dahulu.']],
            ], 422);
        }

        $now = now();
        $isLate = $assignment->due_at !== null && $now->greaterThan($assignment->due_at);

        $existing = Submission::where('assignment_id', $assignment->id)
            ->where('student_id', $user->id)
            ->first();

        $filePath = $existing?->file_path;
        $originalFilename = $existing?->original_filename;

        if ($request->hasFile('attachment')) {
            if ($filePath) {
                Storage::disk('local')->delete($filePath);
            }
            $file = $request->file('attachment');
            $originalFilename = $file->getClientOriginalName();
            $filePath = $file->store('submissions/' . $assignment->id, 'local');
        }

        $submission = Submission::updateOrCreate(
            [
                'assignment_id' => $assignment->id,
                'student_id' => $user->id,
            ],
            [
                'answer' => $content !== '' ? $content : $htmlCode,
                'html_code' => $htmlCode,
                'css_code' => $validated['css_code'] ?? null,
                'javascript_code' => $validated['javascript_code'] ?? null,
                'file_path' => $filePath,
                'original_filename' => $originalFilename,
                'submitted_at' => $now,
                'status' => $existing && $existing->status === 'graded' ? 'graded' : 'submitted',
                'is_late' => $isLate,
            ]
        );

        AssignmentDraft::where('assignment_id', $assignment->id)
            ->where('student_id', $user->id)
            ->delete();

        $this->notificationService->notify(
            $assignment->classRoom->teacher_id,
            $isLate ? 'Pengumpulan Terlambat Masuk' : 'Pengumpulan Tugas Baru',
            "{$user->name} mengumpulkan \"{$assignment->title}\".",
            $isLate ? 'warning' : 'info',
            ['link' => route('teacher.submission-review', ['id' => $submission->id])]
        );

        $this->notificationService->notify(
            $user->id,
            'Tugas Berhasil Dikumpulkan',
            "\"{$assignment->title}\" telah tersimpan di server.",
            'success',
            ['link' => route('student.submission-detail', ['id' => $submission->id])]
        );

        $this->notificationService->logActivity(
            $user->id,
            $assignment->class_room_id,
            'submission.created',
            "{$user->name} mengumpulkan {$assignment->title}",
            $assignment->classRoom->name
        );

        $submission->load([
            'student:id,name,email,nis',
            'assignment.classRoom:id,name,subject,teacher_id',
            'grade.teacher:id,name',
        ]);

        return response()->json([
            'success' => true,
            'message' => $isLate
                ? 'Tugas berhasil dikumpulkan (tercatat terlambat melewati deadline).'
                : 'Tugas berhasil dikumpulkan dan tersimpan di database.',
            'data' => $this->formatSubmission($submission),
        ], 201);
    }

    public function download(Submission $submission): StreamedResponse
    {
        Gate::authorize('view', $submission);
        abort_unless($submission->file_path && Storage::disk('local')->exists($submission->file_path), 404);

        return Storage::disk('local')->download(
            $submission->file_path,
            $submission->original_filename ?: basename($submission->file_path),
            ['X-Content-Type-Options' => 'nosniff']
        );
    }

    private function formatSubmission(Submission $s, bool $includeHistory = false): array
    {
        $data = [
            'id' => $s->id,
            'assignmentId' => $s->assignment_id,
            'classId' => $s->assignment?->class_room_id,
            'className' => $s->assignment?->classRoom?->name ?? 'Kelas',
            'subject' => $s->assignment?->classRoom?->subject ?? '',
            'studentId' => $s->student_id,
            'studentName' => $s->student?->name ?? 'Siswa',
            'studentNis' => $s->student?->nis ?? '-',
            'assignmentTitle' => $s->assignment?->title ?? 'Tugas',
            'assignmentType' => $s->assignment?->assignment_type ?? 'practice',
            'type' => $s->assignment?->assignment_type ?? 'practice',
            'maxScore' => (float) ($s->assignment?->max_score ?? 100),
            'dueDate' => $s->assignment?->due_at?->toIso8601String(),
            'content' => $s->answer ?? $s->html_code ?? '',
            'htmlCode' => $s->html_code ?? '',
            'cssCode' => $s->css_code ?? '',
            'javascriptCode' => $s->javascript_code ?? '',
            'attachmentName' => $s->original_filename ?? '',
            'downloadUrl' => $s->file_path ? route('submissions.download', $s) : '',
            'status' => $s->status,
            'isLate' => (bool) $s->is_late,
            'submittedAt' => $s->submitted_at?->toIso8601String(),
            'score' => $s->grade ? (float) $s->grade->score : null,
            'feedback' => $s->grade?->feedback ?? '',
            'gradedAt' => $s->grade?->graded_at?->toIso8601String(),
            'graderName' => $s->grade?->teacher?->name ?? '',
        ];

        if ($includeHistory) {
            $data['gradeHistory'] = $s->gradeHistories->map(fn ($h) => [
                'score' => (float) $h->score,
                'feedback' => $h->feedback ?? '',
                'updatedAt' => $h->created_at?->toIso8601String(),
                'updatedBy' => $h->teacher?->name ?? 'Guru',
            ])->values();
        }

        return $data;
    }
}
