<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Assignment;
use App\Models\ClassMember;
use App\Models\ClassRoom;
use App\Models\Material;
use App\Models\Submission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function teacherSummary(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->isTeacher(), 403);

        $classIds = ClassRoom::where('teacher_id', $user->id)->pluck('id');
        $uniqueStudents = ClassMember::whereIn('class_room_id', $classIds)
            ->distinct('student_id')
            ->count('student_id');

        $materialsCount = Material::whereIn('class_room_id', $classIds)->count();
        $assignmentsCount = Assignment::whereIn('class_room_id', $classIds)->count();
        $pendingCount = Submission::whereHas('assignment', fn ($q) => $q->whereIn('class_room_id', $classIds))
            ->where('status', '!=', 'graded')
            ->count();

        $recentSubmissions = Submission::with([
            'student:id,name',
            'assignment:id,title,class_room_id',
        ])
            ->whereHas('assignment', fn ($q) => $q->whereIn('class_room_id', $classIds))
            ->latest('submitted_at')
            ->limit(6)
            ->get()
            ->map(fn (Submission $s) => [
                'id' => $s->id,
                'studentName' => $s->student?->name ?? 'Siswa',
                'assignmentTitle' => $s->assignment?->title ?? 'Tugas',
                'submittedAt' => $s->submitted_at?->toIso8601String(),
                'status' => $s->status,
            ]);

        $activities = ActivityLog::whereIn('class_room_id', $classIds)
            ->latest()
            ->limit(6)
            ->get()
            ->map(fn (ActivityLog $a) => [
                'id' => $a->id,
                'title' => $a->description,
                'meta' => $a->meta ?? '',
                'createdAt' => $a->created_at?->toIso8601String(),
            ]);

        return response()->json([
            'success' => true,
            'data' => [
                'stats' => [
                    'classesCount' => $classIds->count(),
                    'studentsCount' => $uniqueStudents,
                    'materialsCount' => $materialsCount,
                    'assignmentsCount' => $assignmentsCount,
                    'pendingCount' => $pendingCount,
                ],
                'recentSubmissions' => $recentSubmissions,
                'activities' => $activities,
            ],
        ]);
    }
}
