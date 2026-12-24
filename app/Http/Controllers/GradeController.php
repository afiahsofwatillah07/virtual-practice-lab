<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Assignment;
use App\Models\ClassRoom;
use App\Models\Grade;
use App\Models\GradeHistory;
use App\Models\Material;
use App\Models\MaterialCompletion;
use App\Models\Notification;
use App\Models\Submission;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class GradeController extends Controller
{
    public function __construct(private NotificationService $notificationService) {}

    public function store(Request $request, Submission $submission): JsonResponse
    {
        Gate::authorize('grade', $submission);
        $submission->load('assignment.classRoom', 'student:id,name');

        $maxScore = (float) $submission->assignment->max_score;

        $validated = $request->validate([
            'score' => ['required', 'numeric', 'min:0', "max:{$maxScore}"],
            'feedback' => ['nullable', 'string', 'max:2000'],
        ], [
            'score.required' => 'Nilai wajib diisi.',
            'score.numeric' => 'Nilai harus berupa angka.',
            'score.min' => 'Nilai tidak boleh negatif.',
            'score.max' => "Nilai tidak boleh melebihi nilai maksimal ({$maxScore}).",
        ]);

        $user = $request->user();
        $score = (float) $validated['score'];
        $feedback = isset($validated['feedback']) ? trim($validated['feedback']) : '';

        $result = DB::transaction(function () use ($submission, $user, $score, $feedback) {
            $existing = Grade::where('submission_id', $submission->id)->first();
            $isUpdate = $existing !== null;

            $grade = Grade::updateOrCreate(
                ['submission_id' => $submission->id],
                [
                    'teacher_id' => $user->id,
                    'score' => $score,
                    'feedback' => $feedback,
                    'graded_at' => now(),
                ]
            );

            GradeHistory::create([
                'grade_id' => $grade->id,
                'submission_id' => $submission->id,
                'teacher_id' => $user->id,
                'score' => $score,
                'feedback' => $feedback,
            ]);

            $submission->update(['status' => 'graded']);

            return [$grade, $isUpdate];
        });

        [$grade, $isUpdate] = $result;

        $title = $isUpdate ? 'Nilai Diperbarui' : 'Tugas Sudah Dinilai';
        $message = "{$submission->assignment->title} memperoleh nilai {$score}/{$maxScore}"
            . ($feedback !== '' ? ' dengan feedback baru.' : '.');

        $this->notificationService->notify(
            $submission->student_id,
            $title,
            $message,
            'success',
            ['link' => route('student.grades'), 'submission_id' => $submission->id]
        );

        $this->notificationService->logActivity(
            $user->id,
            $submission->assignment->class_room_id,
            $isUpdate ? 'grade.updated' : 'grade.created',
            "{$user->name} " . ($isUpdate ? 'memperbarui nilai' : 'menilai') . " {$submission->student->name}: {$score}/{$maxScore}",
            $submission->assignment->title
        );

        $history = GradeHistory::with('teacher:id,name')
            ->where('submission_id', $submission->id)
            ->latest()
            ->get()
            ->map(fn (GradeHistory $h) => [
                'score' => (float) $h->score,
                'feedback' => $h->feedback ?? '',
                'updatedAt' => $h->created_at?->toIso8601String(),
                'updatedBy' => $h->teacher?->name ?? 'Guru',
            ]);

        return response()->json([
            'success' => true,
            'message' => $isUpdate
                ? 'Nilai dan feedback berhasil diperbarui di database.'
                : 'Penilaian berhasil disimpan dan notifikasi dikirim ke siswa.',
            'data' => [
                'submissionId' => $submission->id,
                'assignmentId' => $submission->assignment_id,
                'studentId' => $submission->student_id,
                'score' => (float) $grade->score,
                'maxScore' => $maxScore,
                'feedback' => $grade->feedback ?? '',
                'gradedAt' => $grade->graded_at?->toIso8601String(),
                'graderName' => $user->name,
                'isUpdate' => $isUpdate,
                'gradeHistory' => $history,
            ],
        ]);
    }

    public function studentSummary(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->isStudent(), 403);

        $classIds = $user->classMemberships()->pluck('class_room_id');
        $assignments = Assignment::with('classRoom:id,name,subject')
            ->whereIn('class_room_id', $classIds)
            ->where('status', '!=', 'draft')
            ->orderByRaw('due_at IS NULL, due_at ASC')
            ->get();

        $submissions = Submission::with('grade')
            ->where('student_id', $user->id)
            ->whereIn('assignment_id', $assignments->pluck('id'))
            ->get()
            ->keyBy('assignment_id');

        $rows = $assignments->map(function (Assignment $a) use ($submissions) {
            $sub = $submissions->get($a->id);
            return [
                'assignmentId' => $a->id,
                'assignmentTitle' => $a->title,
                'classId' => $a->class_room_id,
                'className' => $a->classRoom?->name ?? 'Kelas',
                'subject' => $a->classRoom?->subject ?? '',
                'maxScore' => (float) $a->max_score,
                'dueDate' => $a->due_at?->toIso8601String(),
                'submissionId' => $sub?->id,
                'status' => $sub ? $sub->status : ($a->due_at && $a->due_at->isPast() ? 'late' : 'not_started'),
                'score' => $sub && $sub->grade ? (float) $sub->grade->score : null,
                'feedback' => $sub?->grade?->feedback ?? '',
                'gradedAt' => $sub?->grade?->graded_at?->toIso8601String(),
            ];
        });

        $gradedRows = $rows->filter(fn ($r) => $r['score'] !== null);
        $avgScore = $gradedRows->count()
            ? round($gradedRows->avg(fn ($r) => $r['maxScore'] > 0 ? ($r['score'] / $r['maxScore']) * 100 : 0))
            : 0;

        $totalMaterials = Material::whereIn('class_room_id', $classIds)->where('status', 'published')->count();
        $completedMaterials = MaterialCompletion::where('student_id', $user->id)
            ->whereHas('material', fn ($q) => $q->whereIn('class_room_id', $classIds)->where('status', 'published'))
            ->count();

        $materialProgress = $totalMaterials > 0
            ? (int) round(($completedMaterials / $totalMaterials) * 100)
            : 0;

        return response()->json([
            'success' => true,
            'data' => [
                'rows' => $rows->values(),
                'stats' => [
                    'totalAssignments' => $rows->count(),
                    'submittedCount' => $rows->filter(fn ($r) => in_array($r['status'], ['submitted', 'graded'], true))->count(),
                    'gradedCount' => $gradedRows->count(),
                    'avgScore' => $avgScore,
                    'completedMaterials' => $completedMaterials,
                    'totalMaterials' => $totalMaterials,
                    'materialProgress' => $materialProgress,
                ],
            ],
        ]);
    }

    public function teacherSummary(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->isTeacher(), 403);

        $classId = $request->query('class_id');
        $classes = ClassRoom::where('teacher_id', $user->id)->orderBy('name')->get(['id', 'name', 'subject']);
        $filteredClasses = $classId
            ? $classes->where('id', (int) $classId)->values()
            : $classes;

        $filteredIds = $filteredClasses->pluck('id');
        $assignments = Assignment::whereIn('class_room_id', $filteredIds)->get(['id', 'class_room_id', 'title', 'max_score']);
        $asgsByClass = $assignments->groupBy('class_room_id');

        $members = \App\Models\ClassMember::with('student:id,name,nis')
            ->whereIn('class_room_id', $filteredIds)
            ->get();

        $submissions = Submission::with('grade:id,submission_id,score')
            ->whereIn('assignment_id', $assignments->pluck('id'))
            ->get()
            ->groupBy(fn ($s) => $s->student_id . ':' . $s->assignment_id);

        $rows = [];
        foreach ($members as $member) {
            $student = $member->student;
            $cls = $filteredClasses->firstWhere('id', $member->class_room_id);
            if (!$student || !$cls) continue;

            $classAsgs = $asgsByClass->get($cls->id, collect());
            $scores = [];
            $submittedCount = 0;
            $gradedScores = [];

            foreach ($classAsgs as $asg) {
                $sub = $submissions->get($student->id . ':' . $asg->id)?->first();
                if ($sub) $submittedCount++;
                $score = $sub?->grade ? (float) $sub->grade->score : null;
                if ($score !== null) $gradedScores[] = $score;

                $scores[] = [
                    'assignmentId' => $asg->id,
                    'title' => $asg->title,
                    'maxScore' => (float) $asg->max_score,
                    'score' => $score,
                    'submissionId' => $sub?->id,
                    'status' => $sub?->status ?? 'not_started',
                ];
            }

            $rows[] = [
                'studentId' => $student->id,
                'studentName' => $student->name,
                'nis' => $student->nis ?? '-',
                'classId' => $cls->id,
                'className' => $cls->name,
                'scores' => $scores,
                'submittedCount' => $submittedCount,
                'gradedCount' => count($gradedScores),
                'avgScore' => count($gradedScores) ? round(array_sum($gradedScores) / count($gradedScores)) : null,
            ];
        }

        return response()->json([
            'success' => true,
            'data' => [
                'classes' => $classes->values(),
                'rows' => $rows,
            ],
        ]);
    }

    public function notifications(Request $request): JsonResponse
    {
        $items = Notification::where('user_id', $request->user()->id)
            ->latest()
            ->limit(25)
            ->get()
            ->map(fn (Notification $n) => [
                'id' => $n->id,
                'title' => $n->title,
                'message' => $n->message,
                'type' => $n->type,
                'read' => $n->read_at !== null,
                'link' => $n->data['link'] ?? '',
                'createdAt' => $n->created_at?->toIso8601String(),
            ]);

        return response()->json([
            'success' => true,
            'data' => $items,
        ]);
    }

    public function markNotificationRead(Request $request, Notification $notification): JsonResponse
    {
        abort_unless((int) $notification->user_id === (int) $request->user()->id, 403);
        if (!$notification->read_at) {
            $notification->update(['read_at' => now()]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Notifikasi ditandai sudah dibaca.',
        ]);
    }

    public function markAllNotificationsRead(Request $request): JsonResponse
    {
        Notification::where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json([
            'success' => true,
            'message' => 'Semua notifikasi ditandai sudah dibaca.',
        ]);
    }

    public function activities(Request $request): JsonResponse
    {
        $user = $request->user();
        $classIds = $user->isTeacher()
            ? ClassRoom::where('teacher_id', $user->id)->pluck('id')
            : $user->classMemberships()->pluck('class_room_id');

        $items = ActivityLog::whereIn('class_room_id', $classIds)
            ->latest()
            ->limit(10)
            ->get()
            ->map(fn (ActivityLog $a) => [
                'id' => $a->id,
                'title' => $a->description,
                'meta' => $a->meta ?? '',
                'createdAt' => $a->created_at?->toIso8601String(),
            ]);

        return response()->json([
            'success' => true,
            'data' => $items,
        ]);
    }
}
