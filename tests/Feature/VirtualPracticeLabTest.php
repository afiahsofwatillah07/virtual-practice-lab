<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\ClassRoom;
use App\Models\Material;
use App\Models\Notification;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class VirtualPracticeLabTest extends TestCase
{
    use RefreshDatabase;

    private function makeTeacher(string $email = 'guru@sekolah.sch.id'): User
    {
        return User::create([
            'name' => 'Guru Uji',
            'email' => $email,
            'password' => 'Password123!',
            'role' => 'teacher',
            'specialty' => 'Pemrograman Web',
        ]);
    }

    private function makeStudent(string $email = 'siswa@sekolah.sch.id'): User
    {
        return User::create([
            'name' => 'Siswa Uji',
            'email' => $email,
            'password' => 'Password123!',
            'role' => 'student',
            'grade_level' => 'X RPL 1',
        ]);
    }

    public function test_student_registration_forces_student_role_and_hashes_password(): void
    {
        $res = $this->postJson('/api/v1/auth/register', [
            'name' => 'Siswa Baru',
            'email' => 'baru@sekolah.sch.id',
            'role' => 'teacher', // attempted privilege escalation must be ignored
            'grade_level' => 'X RPL 1',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $res->assertStatus(201)->assertJsonPath('data.user.role', 'student');

        $user = User::where('email', 'baru@sekolah.sch.id')->firstOrFail();
        $this->assertSame('student', $user->role);
        $this->assertNotSame('Password123!', $user->password);
        $this->assertTrue(Hash::check('Password123!', $user->password));

        // Logout then duplicate email must fail
        $this->postJson('/api/v1/auth/logout')->assertOk();

        $dup = $this->postJson('/api/v1/auth/register', [
            'name' => 'Siswa Duplikat',
            'email' => 'baru@sekolah.sch.id',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);
        $dup->assertStatus(422)->assertJsonValidationErrors(['email']);
    }

    public function test_login_logout_and_role_redirects(): void
    {
        $teacher = $this->makeTeacher();
        $student = $this->makeStudent();

        // Wrong password rejected
        $this->postJson('/api/v1/auth/login', [
            'login' => $teacher->email,
            'password' => 'wrongpass',
        ])->assertStatus(422);

        // Teacher login redirects to teacher dashboard
        $this->postJson('/api/v1/auth/login', [
            'login' => $teacher->email,
            'password' => 'Password123!',
        ])->assertOk()->assertJsonPath('data.redirect', route('teacher.dashboard'));

        // Teacher cannot access student dashboard
        $this->get('/student/dashboard')->assertStatus(403);

        // Logout
        $this->postJson('/api/v1/auth/logout')->assertOk();

        // Guest redirected to login
        $this->get('/teacher/dashboard')->assertRedirect('/login');
        $this->get('/student/dashboard')->assertRedirect('/login');

        // Student login redirects to student dashboard & blocked from teacher area
        $this->postJson('/api/v1/auth/login', [
            'login' => $student->email,
            'password' => 'Password123!',
        ])->assertOk()->assertJsonPath('data.redirect', route('student.dashboard'));

        $this->get('/teacher/dashboard')->assertStatus(403);
        $this->postJson('/api/v1/classes', ['name' => 'Hack'])->assertStatus(403);
    }

    public function test_profile_update_cannot_change_role_and_password_change_works(): void
    {
        $student = $this->makeStudent();

        $this->actingAs($student)->putJson('/api/v1/auth/profile', [
            'name' => 'Siswa Terubah',
            'role' => 'teacher',
            'grade_level' => 'XI RPL 1',
        ])->assertOk()->assertJsonPath('data.role', 'student');

        $this->assertSame('student', $student->fresh()->role);
        $this->assertSame('Siswa Terubah', $student->fresh()->name);

        $this->actingAs($student)->putJson('/api/v1/auth/password', [
            'current_password' => 'Password123!',
            'password' => 'NewSecret99!',
            'password_confirmation' => 'NewSecret99!',
        ])->assertOk();

        $this->assertTrue(Hash::check('NewSecret99!', $student->fresh()->password));
    }

    public function test_class_creation_invitation_and_join_rules(): void
    {
        $teacher = $this->makeTeacher('g1@sekolah.sch.id');
        $otherTeacher = $this->makeTeacher('g2@sekolah.sch.id');
        $student = $this->makeStudent();

        // Teacher creates class
        $createRes = $this->actingAs($teacher)->postJson('/api/v1/classes', [
            'name' => 'Pemrograman Web — X RPL 1',
            'subject' => 'Pemrograman Web',
            'gradeLevel' => 'X',
            'academicYear' => '2026/2027',
            'semester' => 'Ganjil',
            'description' => 'Dasar HTML5',
            'status' => 'active',
        ]);
        $createRes->assertStatus(201);
        $classId = $createRes->json('data.id');
        $token = $createRes->json('data.inviteToken');
        $code = $createRes->json('data.inviteCode');

        // Other teacher cannot manage this class
        $this->actingAs($otherTeacher)->patchJson("/api/v1/classes/{$classId}/status")->assertStatus(403);
        $this->actingAs($otherTeacher)->deleteJson("/api/v1/classes/{$classId}")->assertStatus(403);

        // Invalid token returns 404
        $this->actingAs($student)->getJson('/api/v1/classes/invite/token-palsu-123')->assertStatus(404);

        // Valid preview does NOT auto-join
        $this->actingAs($student)->getJson("/api/v1/classes/invite/{$token}")
            ->assertOk()
            ->assertJsonPath('data.canJoin', true)
            ->assertJsonPath('data.alreadyJoined', false);
        $this->assertDatabaseMissing('class_members', ['class_room_id' => $classId, 'student_id' => $student->id]);

        // Join works
        $this->actingAs($student)->postJson("/api/v1/classes/invite/{$token}/join")->assertOk();
        $this->assertDatabaseHas('class_members', ['class_room_id' => $classId, 'student_id' => $student->id]);

        // Duplicate join rejected (409)
        $this->actingAs($student)->postJson('/api/v1/classes/join', ['invite_code' => $code])->assertStatus(409);

        // Closing class blocks new student from joining
        $student2 = $this->makeStudent('siswa2@sekolah.sch.id');
        $this->actingAs($teacher)->patchJson("/api/v1/classes/{$classId}/status")->assertOk();
        $this->actingAs($student2)->postJson("/api/v1/classes/invite/{$token}/join")->assertStatus(403);
    }

    public function test_materials_assignments_submissions_grading_and_notifications_flow(): void
    {
        $teacher = $this->makeTeacher();
        $otherTeacher = $this->makeTeacher('lain@sekolah.sch.id');
        $student = $this->makeStudent();
        $outsider = $this->makeStudent('luar@sekolah.sch.id');

        $class = ClassRoom::create([
            'teacher_id' => $teacher->id,
            'name' => 'Pemrograman Web X',
            'subject' => 'Pemrograman Web',
            'grade_level' => 'X',
            'academic_year' => '2026/2027',
            'semester' => 'Ganjil',
            'class_code' => 'PW-X-TEST',
            'invitation_token' => 'tok-' . str_repeat('a', 28),
            'status' => 'active',
        ]);
        $class->members()->create(['student_id' => $student->id, 'joined_at' => now()]);

        // Material CRUD + isolation + completion
        $matRes = $this->actingAs($teacher)->postJson('/api/v1/materials', [
            'classId' => $class->id,
            'title' => 'Dasar HTML5',
            'description' => 'Struktur HTML5',
            'content' => 'Konten materi HTML5',
            'status' => 'published',
        ])->assertStatus(201);
        $matId = $matRes->json('data.id');

        $this->actingAs($outsider)->getJson("/api/v1/materials/{$matId}")->assertStatus(403);
        $this->actingAs($student)->postJson("/api/v1/materials/{$matId}/complete")
            ->assertOk()
            ->assertJsonPath('data.isCompleted', true);

        // Assignment created with past deadline to verify server-side late check
        $asgRes = $this->actingAs($teacher)->postJson('/api/v1/assignments', [
            'classId' => $class->id,
            'title' => 'Praktik HTML Dasar',
            'type' => 'practice',
            'instructions' => 'Buat halaman HTML5 lengkap.',
            'dueDate' => now()->subDay()->toIso8601String(),
            'maxScore' => 100,
            'status' => 'published',
        ])->assertStatus(201);
        $asgId = $asgRes->json('data.id');

        // Outsider student blocked from submitting
        $this->actingAs($outsider)->postJson('/api/v1/submissions', [
            'assignment_id' => $asgId,
            'content' => '<h1>Hack</h1>',
        ])->assertStatus(403);

        // Draft save & submit by enrolled student
        $this->actingAs($student)->postJson("/api/v1/assignments/{$asgId}/draft", [
            'content' => '<h1>Draft</h1>',
            'html_code' => '<h1>Draft</h1>',
        ])->assertOk();

        $subRes = $this->actingAs($student)->postJson('/api/v1/submissions', [
            'assignment_id' => $asgId,
            'content' => '<!DOCTYPE html><html><body><h1>Halo</h1></body></html>',
            'html_code' => '<!DOCTYPE html><html><body><h1>Halo</h1></body></html>',
        ])->assertStatus(201)->assertJsonPath('data.isLate', true);
        $subId = $subRes->json('data.id');

        // Other teacher cannot grade
        $this->actingAs($otherTeacher)->postJson("/api/v1/submissions/{$subId}/grade", [
            'score' => 80,
        ])->assertStatus(403);

        // Negative & over-max score rejected
        $this->actingAs($teacher)->postJson("/api/v1/submissions/{$subId}/grade", [
            'score' => -1,
        ])->assertStatus(422);
        $this->actingAs($teacher)->postJson("/api/v1/submissions/{$subId}/grade", [
            'score' => 120,
        ])->assertStatus(422);

        // Valid grade + revision creates history & notification
        $this->actingAs($teacher)->postJson("/api/v1/submissions/{$subId}/grade", [
            'score' => 88,
            'feedback' => 'Bagus, rapikan indentasi.',
        ])->assertOk()->assertJsonPath('data.score', 88);

        $this->actingAs($teacher)->postJson("/api/v1/submissions/{$subId}/grade", [
            'score' => 94,
            'feedback' => 'Sudah sangat baik.',
        ])->assertOk()->assertJsonPath('data.isUpdate', true);

        $this->assertDatabaseCount('grade_histories', 2);
        $this->assertTrue(
            Notification::where('user_id', $student->id)
                ->where('title', 'Nilai Diperbarui')
                ->exists()
        );

        // Student sees updated grade & summary
        $this->actingAs($student)->getJson('/api/v1/grades/me')
            ->assertOk()
            ->assertJsonPath('data.rows.0.score', 94)
            ->assertJsonPath('data.stats.materialProgress', 100);

        // Student marks notifications read
        $this->actingAs($student)->postJson('/api/v1/notifications/read-all')->assertOk();
        $this->assertSame(
            0,
            Notification::where('user_id', $student->id)->whereNull('read_at')->count()
        );

        // Teacher dashboard aggregates accurately
        $this->actingAs($teacher)->getJson('/api/v1/dashboard/teacher')
            ->assertOk()
            ->assertJsonPath('data.stats.classesCount', 1)
            ->assertJsonPath('data.stats.studentsCount', 1)
            ->assertJsonPath('data.stats.materialsCount', 1)
            ->assertJsonPath('data.stats.assignmentsCount', 1)
            ->assertJsonPath('data.stats.pendingCount', 0);
    }

    public function test_all_blade_views_render_without_errors_and_intended_invite_redirect_works(): void
    {
        $teacher = $this->makeTeacher('v_guru@sekolah.sch.id');
        $student = $this->makeStudent('v_siswa@sekolah.sch.id');

        // Guest auth pages
        foreach (['/login', '/register', '/forgot-password', '/reset-password/test-token'] as $url) {
            $this->get($url)->assertOk();
        }

        // Intended invite redirect flow
        $this->get('/student/class-join?token=sampletok123')->assertRedirect('/login');
        $this->postJson('/api/v1/auth/login', [
            'login' => $student->email,
            'password' => 'Password123!',
        ])->assertOk()->assertJsonPath('data.redirect', url('/student/class-join?token=sampletok123'));

        // All student views
        $studentUrls = [
            '/student/dashboard', '/student/classes', '/student/class-join',
            '/student/class-detail', '/student/materials', '/student/material-detail',
            '/student/practice', '/student/assignments', '/student/assignment-detail',
            '/student/submission-detail', '/student/grades', '/student/profile',
        ];
        foreach ($studentUrls as $url) {
            $this->actingAs($student)->get($url)->assertOk();
        }

        // All teacher views
        $teacherUrls = [
            '/teacher/dashboard', '/teacher/classes', '/teacher/class-create',
            '/teacher/class-detail', '/teacher/class-students', '/teacher/materials',
            '/teacher/material-create', '/teacher/material-edit', '/teacher/assignments',
            '/teacher/assignment-create', '/teacher/assignment-detail', '/teacher/submissions',
            '/teacher/submission-review', '/teacher/grades', '/teacher/profile',
        ];
        foreach ($teacherUrls as $url) {
            $this->actingAs($teacher)->get($url)->assertOk();
        }

        // Error preview pages
        foreach (['/errors/403', '/errors/404', '/errors/419', '/errors/422', '/errors/500'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_private_file_upload_download_authorization_and_class_update(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');

        $teacher = $this->makeTeacher('up_guru@sekolah.sch.id');
        $student = $this->makeStudent('up_siswa@sekolah.sch.id');
        $outsider = $this->makeStudent('up_luar@sekolah.sch.id');

        $class = ClassRoom::create([
            'teacher_id' => $teacher->id,
            'name' => 'Basis Data XI',
            'subject' => 'Basis Data',
            'grade_level' => 'XI',
            'academic_year' => '2026/2027',
            'semester' => 'Ganjil',
            'class_code' => 'BD-XI-FILE',
            'invitation_token' => 'tok-' . str_repeat('b', 28),
            'status' => 'active',
        ]);
        $class->members()->create(['student_id' => $student->id, 'joined_at' => now()]);

        // Class update works
        $this->actingAs($teacher)->putJson("/api/v1/classes/{$class->id}", [
            'name' => 'Basis Data XI Updated',
            'subject' => 'Basis Data',
            'gradeLevel' => 'XI',
            'academicYear' => '2026/2027',
            'semester' => 'Genap',
            'description' => 'Updated desc',
            'status' => 'active',
        ])->assertOk()->assertJsonPath('data.name', 'Basis Data XI Updated');

        // Upload valid material attachment
        $matFile = \Illuminate\Http\UploadedFile::fake()->create('modul-sql.pdf', 120, 'application/pdf');
        $matRes = $this->actingAs($teacher)->post('/api/v1/materials', [
            'classId' => $class->id,
            'title' => 'Modul SQL',
            'content' => 'Isi modul SQL',
            'videoUrl' => 'https://example.com/video-sql',
            'status' => 'published',
            'attachment' => $matFile,
        ], ['Accept' => 'application/json'])->assertStatus(201);
        $matId = $matRes->json('data.id');

        // Reject invalid file extension
        $badFile = \Illuminate\Http\UploadedFile::fake()->create('virus.exe', 10, 'application/octet-stream');
        $this->actingAs($teacher)->post('/api/v1/materials', [
            'classId' => $class->id,
            'title' => 'File Bahaya',
            'content' => 'Should fail',
            'attachment' => $badFile,
        ], ['Accept' => 'application/json'])->assertStatus(422);

        // Authorized student downloads with nosniff header; outsider blocked (403)
        $this->actingAs($outsider)->get("/files/materials/{$matId}")->assertStatus(403);
        $dl = $this->actingAs($student)->get("/files/materials/{$matId}")->assertOk();
        $this->assertSame('nosniff', $dl->headers->get('X-Content-Type-Options'));

        // Student submission file upload & download authorization
        $asg = Assignment::create([
            'class_room_id' => $class->id,
            'teacher_id' => $teacher->id,
            'title' => 'Upload Query SQL',
            'instructions' => 'Kirim file .txt',
            'assignment_type' => 'code_upload',
            'max_score' => 100,
            'status' => 'published',
        ]);

        $subFile = \Illuminate\Http\UploadedFile::fake()->create('query.txt', 10, 'text/plain');
        $subRes = $this->actingAs($student)->post('/api/v1/submissions', [
            'assignment_id' => $asg->id,
            'content' => 'SELECT * FROM users;',
            'attachment' => $subFile,
        ], ['Accept' => 'application/json'])->assertStatus(201);
        $subId = $subRes->json('data.id');

        $this->actingAs($outsider)->get("/files/submissions/{$subId}")->assertStatus(403);
        $subDl = $this->actingAs($teacher)->get("/files/submissions/{$subId}")->assertOk();
        $this->assertSame('nosniff', $subDl->headers->get('X-Content-Type-Options'));

        // Forgot password broker executes cleanly without error
        $this->postJson('/api/v1/auth/logout')->assertOk();
        $this->postJson('/api/v1/auth/forgot-password', [
            'email' => $student->email,
        ])->assertOk();
    }
}
