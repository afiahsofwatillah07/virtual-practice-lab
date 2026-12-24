<?php

namespace App\Http\Controllers;

use App\Models\ClassAnnouncement;
use App\Models\ClassInvitation;
use App\Models\ClassMember;
use App\Models\ClassRoom;
use App\Services\ClassService;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ClassRoomController extends Controller
{
    public function __construct(
        private ClassService $classService,
        private NotificationService $notificationService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $status = $request->query('status');

        $query = ClassRoom::query()
            ->with(['teacher:id,name'])
            ->withCount([
                'members as students_count',
                'materials as materials_count',
                'assignments as assignments_count',
            ]);

        if ($user->isTeacher()) {
            $query->where('teacher_id', $user->id);
        } else {
            $query->whereHas('members', fn ($q) => $q->where('student_id', $user->id));
        }

        if ($status && in_array($status, ['active', 'inactive'], true)) {
            $query->where('status', $status);
        }

        $classes = $query->latest()->get()->map(fn (ClassRoom $c) => $this->formatClass($c));

        return response()->json([
            'success' => true,
            'data' => $classes,
        ]);
    }

    public function show(Request $request, ClassRoom $classRoom): JsonResponse
    {
        Gate::authorize('view', $classRoom);

        $classRoom->load([
            'teacher:id,name',
            'announcements' => fn ($q) => $q->latest()->with('teacher:id,name'),
        ])->loadCount([
            'members as students_count',
            'materials as materials_count',
            'assignments as assignments_count',
        ]);

        return response()->json([
            'success' => true,
            'data' => $this->formatClass($classRoom, true),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->isTeacher(), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:255'],
            'subject' => ['required', 'string', 'min:2', 'max:255'],
            'gradeLevel' => ['required', 'in:X,XI,XII'],
            'major' => ['nullable', 'string', 'max:120'],
            'academicYear' => ['required', 'string', 'max:20'],
            'semester' => ['required', 'in:Ganjil,Genap'],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['nullable', 'in:active,inactive'],
        ], [
            'name.required' => 'Nama kelas wajib diisi.',
            'subject.required' => 'Mata pelajaran wajib diisi.',
            'gradeLevel.in' => 'Tingkat kelas harus X, XI, atau XII.',
        ]);

        $classCode = $this->classService->generateUniqueClassCode($validated['subject'], $validated['gradeLevel']);
        $token = $this->classService->generateUniqueInvitationToken();

        $classRoom = ClassRoom::create([
            'teacher_id' => $user->id,
            'name' => trim($validated['name']),
            'subject' => trim($validated['subject']),
            'grade_level' => $validated['gradeLevel'],
            'major' => trim($validated['major'] ?? 'Rekayasa Perangkat Lunak'),
            'academic_year' => trim($validated['academicYear']),
            'semester' => $validated['semester'],
            'description' => isset($validated['description']) ? trim($validated['description']) : null,
            'class_code' => $classCode,
            'invitation_token' => $token,
            'status' => $validated['status'] ?? 'active',
        ]);

        ClassInvitation::create([
            'class_room_id' => $classRoom->id,
            'created_by' => $user->id,
            'token' => $token,
            'is_active' => true,
        ]);

        $this->notificationService->logActivity(
            $user->id,
            $classRoom->id,
            'class.created',
            "Kelas baru dibuat: {$classRoom->name}",
            "{$classRoom->subject} • Tingkat {$classRoom->grade_level}"
        );

        $classRoom->load('teacher:id,name')->loadCount([
            'members as students_count',
            'materials as materials_count',
            'assignments as assignments_count',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Kelas berhasil dibuat beserta kode dan link undangan unik.',
            'data' => $this->formatClass($classRoom),
        ], 201);
    }

    public function update(Request $request, ClassRoom $classRoom): JsonResponse
    {
        Gate::authorize('manage', $classRoom);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:255'],
            'subject' => ['required', 'string', 'min:2', 'max:255'],
            'gradeLevel' => ['required', 'in:X,XI,XII'],
            'major' => ['nullable', 'string', 'max:120'],
            'academicYear' => ['required', 'string', 'max:20'],
            'semester' => ['required', 'in:Ganjil,Genap'],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['nullable', 'in:active,inactive'],
        ]);

        $classRoom->update([
            'name' => trim($validated['name']),
            'subject' => trim($validated['subject']),
            'grade_level' => $validated['gradeLevel'],
            'major' => trim($validated['major'] ?? $classRoom->major),
            'academic_year' => trim($validated['academicYear']),
            'semester' => $validated['semester'],
            'description' => isset($validated['description']) ? trim($validated['description']) : null,
            'status' => $validated['status'] ?? $classRoom->status,
        ]);

        $classRoom->load('teacher:id,name')->loadCount([
            'members as students_count',
            'materials as materials_count',
            'assignments as assignments_count',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Informasi kelas berhasil diperbarui.',
            'data' => $this->formatClass($classRoom),
        ]);
    }

    public function toggleStatus(ClassRoom $classRoom): JsonResponse
    {
        Gate::authorize('manage', $classRoom);

        $nextStatus = $classRoom->status === 'active' ? 'inactive' : 'active';
        $classRoom->update(['status' => $nextStatus]);
        $classRoom->invitations()->update(['is_active' => $nextStatus === 'active']);

        $classRoom->load('teacher:id,name')->loadCount([
            'members as students_count',
            'materials as materials_count',
            'assignments as assignments_count',
        ]);

        return response()->json([
            'success' => true,
            'message' => $nextStatus === 'active'
                ? 'Kelas diaktifkan kembali dan dapat menerima anggota baru.'
                : 'Kelas dinonaktifkan sehingga tidak menerima anggota baru.',
            'data' => $this->formatClass($classRoom),
        ]);
    }

    public function destroy(ClassRoom $classRoom): JsonResponse
    {
        Gate::authorize('manage', $classRoom);
        $name = $classRoom->name;
        $classRoom->delete();

        return response()->json([
            'success' => true,
            'message' => "Kelas \"{$name}\" berhasil dihapus.",
        ]);
    }

    public function students(ClassRoom $classRoom): JsonResponse
    {
        Gate::authorize('manage', $classRoom);

        $totalAssignments = $classRoom->assignments()->count();
        $assignmentIds = $classRoom->assignments()->pluck('id');

        $members = $classRoom->members()
            ->with(['student:id,name,email,nis,grade_level'])
            ->latest('joined_at')
            ->get();

        $submissions = \App\Models\Submission::query()
            ->with('grade:id,submission_id,score')
            ->whereIn('assignment_id', $assignmentIds)
            ->get()
            ->groupBy('student_id');

        $rows = $members->map(function (ClassMember $member) use ($submissions, $totalAssignments) {
            $student = $member->student;
            $studentSubs = $submissions->get($student->id, collect());
            $graded = $studentSubs->filter(fn ($s) => $s->grade !== null);
            $avgScore = $graded->count()
                ? round($graded->avg(fn ($s) => (float) $s->grade->score))
                : null;

            return [
                'id' => $student->id,
                'name' => $student->name,
                'email' => $student->email,
                'nis' => $student->nis,
                'gradeLevel' => $student->grade_level,
                'initials' => $student->initials,
                'joinedAt' => $member->joined_at?->toIso8601String(),
                'submittedCount' => $studentSubs->count(),
                'totalAssignments' => $totalAssignments,
                'avgScore' => $avgScore,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $rows,
        ]);
    }

    public function removeStudent(ClassRoom $classRoom, int $studentId): JsonResponse
    {
        Gate::authorize('manage', $classRoom);

        $deleted = $classRoom->members()->where('student_id', $studentId)->delete();
        if (!$deleted) {
            return response()->json([
                'success' => false,
                'message' => 'Siswa tidak ditemukan pada kelas ini.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Siswa berhasil dikeluarkan dari kelas.',
        ]);
    }

    public function storeAnnouncement(Request $request, ClassRoom $classRoom): JsonResponse
    {
        Gate::authorize('manage', $classRoom);

        $validated = $request->validate([
            'title' => ['required', 'string', 'min:3', 'max:255'],
            'message' => ['required', 'string', 'min:3', 'max:2000'],
        ]);

        $ann = ClassAnnouncement::create([
            'class_room_id' => $classRoom->id,
            'teacher_id' => $request->user()->id,
            'title' => trim($validated['title']),
            'message' => trim($validated['message']),
        ]);

        $studentIds = $classRoom->members()->pluck('student_id');
        $this->notificationService->notifyMany(
            $studentIds,
            "Pengumuman: {$classRoom->subject}",
            $ann->title,
            'info',
            ['link' => route('student.class-detail', ['id' => $classRoom->id])]
        );

        return response()->json([
            'success' => true,
            'message' => 'Pengumuman berhasil dikirim ke anggota kelas.',
            'data' => [
                'id' => $ann->id,
                'title' => $ann->title,
                'message' => $ann->message,
                'teacherName' => $request->user()->name,
                'createdAt' => $ann->created_at?->toIso8601String(),
            ],
        ], 201);
    }

    public function invitePreview(Request $request, string $identifier): JsonResponse
    {
        $classRoom = $this->resolveByTokenOrCode($identifier);
        if (!$classRoom) {
            return response()->json([
                'success' => false,
                'message' => 'Link atau kode undangan kelas tidak valid atau sudah tidak aktif.',
            ], 404);
        }

        $classRoom->load('teacher:id,name')->loadCount([
            'members as students_count',
            'materials as materials_count',
            'assignments as assignments_count',
        ]);

        $invitation = ClassInvitation::where('class_room_id', $classRoom->id)
            ->where('token', $identifier)
            ->first();

        $expired = $invitation && $invitation->expires_at && $invitation->expires_at->isPast();
        $inactiveInvite = $invitation && !$invitation->is_active;

        $user = $request->user();
        $alreadyJoined = $user && $user->isStudent()
            ? $classRoom->members()->where('student_id', $user->id)->exists()
            : false;

        return response()->json([
            'success' => true,
            'data' => array_merge($this->formatClass($classRoom), [
                'alreadyJoined' => $alreadyJoined,
                'isExpired' => (bool) $expired,
                'canJoin' => $classRoom->status === 'active' && !$expired && !$inactiveInvite && !$alreadyJoined,
            ]),
        ]);
    }

    public function joinByToken(Request $request, string $token): JsonResponse
    {
        return $this->performJoin($request, $token);
    }

    public function joinByCode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'invite_code' => ['required', 'string', 'max:64'],
        ]);

        return $this->performJoin($request, trim($validated['invite_code']));
    }

    private function performJoin(Request $request, string $identifier): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->isStudent(), 403);

        $classRoom = $this->resolveByTokenOrCode($identifier);
        if (!$classRoom) {
            return response()->json([
                'success' => false,
                'message' => 'Kode atau link undangan tidak ditemukan.',
            ], 404);
        }

        $invitation = ClassInvitation::where('class_room_id', $classRoom->id)
            ->where('token', $identifier)
            ->first();

        if ($classRoom->status !== 'active' || ($invitation && !$invitation->is_active)) {
            return response()->json([
                'success' => false,
                'message' => 'Kelas ini sudah ditutup/nonaktif sehingga tidak menerima anggota baru.',
            ], 403);
        }

        if ($invitation && $invitation->expires_at && $invitation->expires_at->isPast()) {
            return response()->json([
                'success' => false,
                'message' => 'Link undangan kelas sudah kedaluwarsa.',
            ], 403);
        }

        $exists = ClassMember::where('class_room_id', $classRoom->id)
            ->where('student_id', $user->id)
            ->exists();

        if ($exists) {
            return response()->json([
                'success' => false,
                'message' => 'Anda sudah tergabung di kelas ini.',
            ], 409);
        }

        ClassMember::create([
            'class_room_id' => $classRoom->id,
            'student_id' => $user->id,
            'joined_at' => now(),
        ]);

        $this->notificationService->logActivity(
            $user->id,
            $classRoom->id,
            'class.joined',
            "{$user->name} bergabung ke kelas {$classRoom->name}",
            'Melalui undangan kelas'
        );

        $this->notificationService->notify(
            $classRoom->teacher_id,
            'Anggota Kelas Baru',
            "{$user->name} baru saja bergabung ke kelas {$classRoom->name}.",
            'info',
            ['link' => route('teacher.class-students', ['id' => $classRoom->id])]
        );

        $classRoom->load('teacher:id,name')->loadCount([
            'members as students_count',
            'materials as materials_count',
            'assignments as assignments_count',
        ]);

        return response()->json([
            'success' => true,
            'message' => "Berhasil bergabung ke kelas {$classRoom->name}.",
            'data' => $this->formatClass($classRoom),
        ]);
    }

    private function resolveByTokenOrCode(string $identifier): ?ClassRoom
    {
        $clean = trim($identifier);
        if ($clean === '') {
            return null;
        }

        $byRoom = ClassRoom::query()
            ->where('invitation_token', $clean)
            ->orWhereRaw('UPPER(class_code) = ?', [strtoupper($clean)])
            ->first();

        if ($byRoom) {
            return $byRoom;
        }

        $invite = ClassInvitation::with('classRoom')
            ->where('token', $clean)
            ->first();

        return $invite?->classRoom;
    }

    private function formatClass(ClassRoom $c, bool $includeAnnouncements = false): array
    {
        $token = $c->invitation_token ?: optional($c->invitations()->latest()->first())->token;
        $data = [
            'id' => $c->id,
            'name' => $c->name,
            'subject' => $c->subject,
            'gradeLevel' => $c->grade_level,
            'major' => $c->major,
            'academicYear' => $c->academic_year,
            'semester' => $c->semester,
            'description' => $c->description,
            'status' => $c->status,
            'teacherId' => $c->teacher_id,
            'teacherName' => $c->teacher?->name ?? 'Guru RPL',
            'inviteCode' => $c->class_code,
            'inviteToken' => $token,
            'inviteUrl' => $token ? url('/student/class-join?token=' . urlencode($token)) : '',
            'studentsCount' => $c->students_count ?? 0,
            'materialsCount' => $c->materials_count ?? 0,
            'assignmentsCount' => $c->assignments_count ?? 0,
            'createdAt' => $c->created_at?->toIso8601String(),
        ];

        if ($includeAnnouncements) {
            $data['announcements'] = $c->announcements->map(fn (ClassAnnouncement $a) => [
                'id' => $a->id,
                'title' => $a->title,
                'message' => $a->message,
                'teacherName' => $a->teacher?->name ?? 'Guru',
                'createdAt' => $a->created_at?->toIso8601String(),
            ])->values();
        }

        return $data;
    }
}
