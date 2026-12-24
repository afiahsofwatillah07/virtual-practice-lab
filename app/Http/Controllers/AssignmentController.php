<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\AssignmentDraft;
use App\Models\ClassRoom;
use App\Models\Submission;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AssignmentController extends Controller
{
    public function __construct(private NotificationService $notificationService) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $classId = $request->query('class_id');

        $query = Assignment::query()
            ->with(['classRoom:id,name,subject,teacher_id'])
            ->withCount([
                'submissions as submission_count',
                'submissions as graded_count' => fn ($q) => $q->where('status', 'graded'),
            ]);

        if ($user->isTeacher()) {
            $query->whereHas('classRoom', fn ($q) => $q->where('teacher_id', $user->id));
        } else {
            $query->where('status', '!=', 'draft')
                ->whereHas('classRoom.members', fn ($q) => $q->where('student_id', $user->id));
        }

        if ($classId) {
            $query->where('class_room_id', (int) $classId);
        }

        $assignments = $query->orderByRaw('due_at IS NULL, due_at ASC')->latest()->get();

        $mySubs = $user->isStudent()
            ? Submission::with('grade')->where('student_id', $user->id)
                ->whereIn('assignment_id', $assignments->pluck('id'))
                ->get()->keyBy('assignment_id')
            : collect();

        $myDrafts = $user->isStudent()
            ? AssignmentDraft::where('student_id', $user->id)
                ->whereIn('assignment_id', $assignments->pluck('id'))
                ->get()->keyBy('assignment_id')
            : collect();

        return response()->json([
            'success' => true,
            'data' => $assignments->map(fn (Assignment $a) => $this->formatAssignment(
                $a,
                $user->isStudent() ? $mySubs->get($a->id) : null,
                $user->isStudent() ? $myDrafts->get($a->id) : null
            )),
        ]);
    }

    public function show(Request $request, Assignment $assignment): JsonResponse
    {
        Gate::authorize('view', $assignment);

        $assignment->load('classRoom:id,name,subject,teacher_id')
            ->loadCount([
                'submissions as submission_count',
                'submissions as graded_count' => fn ($q) => $q->where('status', 'graded'),
            ]);

        $user = $request->user();
        $mySub = $user->isStudent()
            ? Submission::with('grade.histories.teacher:id,name')
                ->where('assignment_id', $assignment->id)
                ->where('student_id', $user->id)
                ->first()
            : null;

        $draft = $user->isStudent()
            ? AssignmentDraft::where('assignment_id', $assignment->id)
                ->where('student_id', $user->id)
                ->first()
            : null;

        return response()->json([
            'success' => true,
            'data' => $this->formatAssignment($assignment, $mySub, $draft),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->isTeacher(), 403);

        $validated = $request->validate([
            'classId' => ['required', 'integer', 'exists:class_rooms,id'],
            'title' => ['required', 'string', 'min:3', 'max:255'],
            'type' => ['required', 'in:practice,text,code_upload'],
            'practiceExerciseId' => ['nullable', 'string', 'max:30'],
            'description' => ['nullable', 'string', 'max:1000'],
            'instructions' => ['required', 'string', 'min:5'],
            'dueDate' => ['nullable', 'date'],
            'maxScore' => ['required', 'numeric', 'min:1', 'max:1000'],
            'status' => ['nullable', 'in:published,draft,closed'],
        ]);

        $classRoom = ClassRoom::findOrFail($validated['classId']);
        Gate::authorize('manage', $classRoom);

        $assignment = Assignment::create([
            'class_room_id' => $classRoom->id,
            'teacher_id' => $user->id,
            'title' => trim($validated['title']),
            'description' => isset($validated['description']) ? trim($validated['description']) : null,
            'instructions' => trim($validated['instructions']),
            'assignment_type' => $validated['type'],
            'practice_exercise_id' => $validated['practiceExerciseId'] ?? null,
            'due_at' => $validated['dueDate'] ?? null,
            'max_score' => $validated['maxScore'],
            'status' => $validated['status'] ?? 'published',
        ]);

        if ($assignment->status === 'published') {
            $studentIds = $classRoom->members()->pluck('student_id');
            $this->notificationService->notifyMany(
                $studentIds,
                "Tugas Baru: {$classRoom->subject}",
                $assignment->title,
                'info',
                ['link' => route('student.assignment-detail', ['id' => $assignment->id])]
            );
        }

        $this->notificationService->logActivity(
            $user->id,
            $classRoom->id,
            'assignment.created',
            "{$user->name} menerbitkan tugas: {$assignment->title}",
            $classRoom->name
        );

        $assignment->load('classRoom:id,name,subject,teacher_id');

        return response()->json([
            'success' => true,
            'message' => 'Tugas berhasil disimpan.',
            'data' => $this->formatAssignment($assignment),
        ], 201);
    }

    public function update(Request $request, Assignment $assignment): JsonResponse
    {
        Gate::authorize('manage', $assignment);

        $validated = $request->validate([
            'title' => ['required', 'string', 'min:3', 'max:255'],
            'type' => ['required', 'in:practice,text,code_upload'],
            'practiceExerciseId' => ['nullable', 'string', 'max:30'],
            'description' => ['nullable', 'string', 'max:1000'],
            'instructions' => ['required', 'string', 'min:5'],
            'dueDate' => ['nullable', 'date'],
            'maxScore' => ['required', 'numeric', 'min:1', 'max:1000'],
            'status' => ['required', 'in:published,draft,closed'],
        ]);

        $assignment->update([
            'title' => trim($validated['title']),
            'assignment_type' => $validated['type'],
            'practice_exercise_id' => $validated['practiceExerciseId'] ?? null,
            'description' => isset($validated['description']) ? trim($validated['description']) : null,
            'instructions' => trim($validated['instructions']),
            'due_at' => $validated['dueDate'] ?? null,
            'max_score' => $validated['maxScore'],
            'status' => $validated['status'],
        ]);

        $assignment->load('classRoom:id,name,subject,teacher_id');

        return response()->json([
            'success' => true,
            'message' => 'Tugas berhasil diperbarui.',
            'data' => $this->formatAssignment($assignment),
        ]);
    }

    public function destroy(Assignment $assignment): JsonResponse
    {
        Gate::authorize('manage', $assignment);
        $assignment->delete();

        return response()->json([
            'success' => true,
            'message' => 'Tugas berhasil dihapus.',
        ]);
    }

    public function saveDraft(Request $request, Assignment $assignment): JsonResponse
    {
        Gate::authorize('submit', $assignment);

        $validated = $request->validate([
            'content' => ['nullable', 'string'],
            'html_code' => ['nullable', 'string'],
            'css_code' => ['nullable', 'string'],
            'javascript_code' => ['nullable', 'string'],
        ]);

        $draft = AssignmentDraft::updateOrCreate(
            [
                'assignment_id' => $assignment->id,
                'student_id' => $request->user()->id,
            ],
            [
                'content' => $validated['content'] ?? null,
                'html_code' => $validated['html_code'] ?? null,
                'css_code' => $validated['css_code'] ?? null,
                'javascript_code' => $validated['javascript_code'] ?? null,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Draft berhasil disimpan di server.',
            'data' => [
                'updatedAt' => $draft->updated_at?->toIso8601String(),
            ],
        ]);
    }

    private function formatAssignment(Assignment $a, ?Submission $mySub = null, ?AssignmentDraft $draft = null): array
    {
        $studentStatus = null;
        if ($mySub) {
            $studentStatus = $mySub->status === 'graded'
                ? 'graded'
                : ($mySub->is_late ? 'late' : 'submitted');
        } elseif ($a->due_at && $a->due_at->isPast()) {
            $studentStatus = 'late';
        } elseif ($draft) {
            $studentStatus = 'in_progress';
        } else {
            $studentStatus = 'not_started';
        }

        return [
            'id' => $a->id,
            'classId' => $a->class_room_id,
            'className' => $a->classRoom?->name ?? 'Kelas',
            'subject' => $a->classRoom?->subject ?? '',
            'title' => $a->title,
            'type' => $a->assignment_type,
            'practiceExerciseId' => $a->practice_exercise_id ?? '',
            'description' => $a->description ?? '',
            'instructions' => $a->instructions ?? '',
            'dueDate' => $a->due_at?->toIso8601String(),
            'maxScore' => (float) $a->max_score,
            'status' => $a->status,
            'submissionCount' => $a->submission_count ?? 0,
            'gradedCount' => $a->graded_count ?? 0,
            'studentStatus' => $studentStatus,
            'draft' => $draft ? [
                'content' => $draft->content ?? '',
                'htmlCode' => $draft->html_code ?? '',
                'cssCode' => $draft->css_code ?? '',
                'javascriptCode' => $draft->javascript_code ?? '',
                'updatedAt' => $draft->updated_at?->toIso8601String(),
            ] : null,
            'mySubmission' => $mySub ? [
                'id' => $mySub->id,
                'status' => $mySub->status,
                'content' => $mySub->answer ?? $mySub->html_code ?? '',
                'htmlCode' => $mySub->html_code ?? '',
                'cssCode' => $mySub->css_code ?? '',
                'javascriptCode' => $mySub->javascript_code ?? '',
                'attachmentName' => $mySub->original_filename ?? '',
                'downloadUrl' => $mySub->file_path ? route('submissions.download', $mySub) : '',
                'isLate' => (bool) $mySub->is_late,
                'submittedAt' => $mySub->submitted_at?->toIso8601String(),
                'score' => $mySub->grade ? (float) $mySub->grade->score : null,
                'feedback' => $mySub->grade?->feedback ?? '',
                'gradedAt' => $mySub->grade?->graded_at?->toIso8601String(),
            ] : null,
        ];
    }
}
