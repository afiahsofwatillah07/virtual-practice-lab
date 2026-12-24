<?php

use App\Http\Controllers\AssignmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClassRoomController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GradeController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\SubmissionController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// ==================================================
// HALAMAN UTAMA
// ==================================================
Route::get('/', function () {
    if (Auth::check()) {
        return Auth::user()->isTeacher()
            ? redirect()->route('teacher.dashboard')
            : redirect()->route('student.dashboard');
    }

    return redirect()->route('login');
});

// ==================================================
// HALAMAN AUTENTIKASI (Guest Only)
// ==================================================
Route::middleware('guest')->group(function () {
    Route::view('/login', 'auth.login')->name('login');
    Route::view('/register', 'auth.register')->name('register');
    Route::view('/forgot-password', 'auth.forgot-password')->name('password.request');
    Route::get('/reset-password/{token}', function (Request $request, string $token) {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    })->name('password.reset');
});

// ==================================================
// ENDPOINT JSON INTERNAL (Laravel Session + CSRF)
// ==================================================
Route::prefix('api/v1')->group(function () {
    // Autentikasi publik dengan rate limiting
    Route::middleware(['guest', 'throttle:auth-attempts'])->prefix('auth')->group(function () {
        Route::post('/login', [AuthController::class, 'login'])->name('api.auth.login');
        Route::post('/register', [AuthController::class, 'register'])->name('api.auth.register');
        Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->name('api.auth.forgot');
        Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('api.auth.reset');
    });

    // Pratinjau undangan kelas (tidak menambahkan siswa secara otomatis)
    Route::get('/classes/invite/{token}', [ClassRoomController::class, 'invitePreview'])
        ->name('api.classes.invite.preview');

    // Endpoint terautentikasi (Session Cookie)
    Route::middleware('auth')->group(function () {
        // Profil & Auth
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('api.auth.logout');
        Route::get('/auth/me', [AuthController::class, 'me'])->name('api.auth.me');
        Route::put('/auth/profile', [AuthController::class, 'updateProfile'])->name('api.auth.profile');
        Route::put('/auth/password', [AuthController::class, 'changePassword'])->name('api.auth.password');

        // Kelas (akses difilter otomatis berdasarkan role & policy)
        Route::get('/classes', [ClassRoomController::class, 'index'])->name('api.classes.index');
        Route::get('/classes/{classRoom}', [ClassRoomController::class, 'show'])->name('api.classes.show');

        // Kelas khusus Guru
        Route::middleware('role:teacher')->group(function () {
            Route::post('/classes', [ClassRoomController::class, 'store'])->name('api.classes.store');
            Route::put('/classes/{classRoom}', [ClassRoomController::class, 'update'])->name('api.classes.update');
            Route::patch('/classes/{classRoom}/status', [ClassRoomController::class, 'toggleStatus'])->name('api.classes.toggle');
            Route::delete('/classes/{classRoom}', [ClassRoomController::class, 'destroy'])->name('api.classes.destroy');
            Route::get('/classes/{classRoom}/students', [ClassRoomController::class, 'students'])->name('api.classes.students');
            Route::delete('/classes/{classRoom}/students/{studentId}', [ClassRoomController::class, 'removeStudent'])->name('api.classes.students.remove');
            Route::post('/classes/{classRoom}/announcements', [ClassRoomController::class, 'storeAnnouncement'])->name('api.classes.announcements.store');
        });

        // Gabung kelas khusus Siswa
        Route::middleware('role:student')->group(function () {
            Route::post('/classes/invite/{token}/join', [ClassRoomController::class, 'joinByToken'])->name('api.classes.invite.join');
            Route::post('/classes/join', [ClassRoomController::class, 'joinByCode'])->name('api.classes.join');
        });

        // Materi
        Route::get('/materials', [MaterialController::class, 'index'])->name('api.materials.index');
        Route::get('/materials/{material}', [MaterialController::class, 'show'])->name('api.materials.show');
        Route::middleware('role:teacher')->group(function () {
            Route::post('/materials', [MaterialController::class, 'store'])->name('api.materials.store');
            Route::put('/materials/{material}', [MaterialController::class, 'update'])->name('api.materials.update');
            Route::post('/materials/{material}', [MaterialController::class, 'update'])->name('api.materials.update.post');
            Route::delete('/materials/{material}', [MaterialController::class, 'destroy'])->name('api.materials.destroy');
        });
        Route::post('/materials/{material}/complete', [MaterialController::class, 'toggleComplete'])
            ->middleware('role:student')
            ->name('api.materials.complete');

        // Tugas
        Route::get('/assignments', [AssignmentController::class, 'index'])->name('api.assignments.index');
        Route::get('/assignments/{assignment}', [AssignmentController::class, 'show'])->name('api.assignments.show');
        Route::middleware('role:teacher')->group(function () {
            Route::post('/assignments', [AssignmentController::class, 'store'])->name('api.assignments.store');
            Route::put('/assignments/{assignment}', [AssignmentController::class, 'update'])->name('api.assignments.update');
            Route::delete('/assignments/{assignment}', [AssignmentController::class, 'destroy'])->name('api.assignments.destroy');
        });
        Route::post('/assignments/{assignment}/draft', [AssignmentController::class, 'saveDraft'])
            ->middleware('role:student')
            ->name('api.assignments.draft');

        // Pengumpulan & Penilaian
        Route::get('/submissions', [SubmissionController::class, 'index'])->name('api.submissions.index');
        Route::get('/submissions/{submission}', [SubmissionController::class, 'show'])->name('api.submissions.show');
        Route::post('/submissions', [SubmissionController::class, 'store'])
            ->middleware('role:student')
            ->name('api.submissions.store');
        Route::post('/submissions/{submission}/grade', [GradeController::class, 'store'])
            ->middleware('role:teacher')
            ->name('api.grades.store');

        // Ringkasan Nilai, Dashboard Guru, Notifikasi & Aktivitas
        Route::get('/grades/me', [GradeController::class, 'studentSummary'])
            ->middleware('role:student')
            ->name('api.grades.me');
        Route::get('/grades/summary', [GradeController::class, 'teacherSummary'])
            ->middleware('role:teacher')
            ->name('api.grades.summary');
        Route::get('/dashboard/teacher', [DashboardController::class, 'teacherSummary'])
            ->middleware('role:teacher')
            ->name('api.dashboard.teacher');

        Route::get('/notifications', [GradeController::class, 'notifications'])->name('api.notifications.index');
        Route::post('/notifications/read-all', [GradeController::class, 'markAllNotificationsRead'])->name('api.notifications.read-all');
        Route::post('/notifications/{notification}/read', [GradeController::class, 'markNotificationRead'])->name('api.notifications.read');
        Route::get('/activities', [GradeController::class, 'activities'])->name('api.activities.index');
    });
});

// Download file privat (terproteksi auth + Policy)
Route::middleware('auth')->group(function () {
    Route::get('/files/materials/{material}', [MaterialController::class, 'download'])->name('materials.download');
    Route::get('/files/submissions/{submission}', [SubmissionController::class, 'download'])->name('submissions.download');
});

// ==================================================
// AREA SISWA (Auth + Role Student)
// ==================================================
Route::middleware(['auth', 'role:student'])
    ->prefix('student')
    ->name('student.')
    ->group(function () {
        Route::view('/dashboard', 'student.dashboard')->name('dashboard');
        Route::view('/classes', 'student.classes')->name('classes');
        Route::view('/class-join', 'student.class-join')->name('class-join');
        Route::view('/class-detail', 'student.class-detail')->name('class-detail');
        Route::view('/materials', 'student.materials')->name('materials');
        Route::view('/material-detail', 'student.material-detail')->name('material-detail');
        Route::view('/practice', 'student.practice')->name('practice');
        Route::view('/assignments', 'student.assignments')->name('assignments');
        Route::view('/assignment-detail', 'student.assignment-detail')->name('assignment-detail');
        Route::view('/submission-detail', 'student.submission-detail')->name('submission-detail');
        Route::view('/grades', 'student.grades')->name('grades');
        Route::view('/profile', 'student.profile')->name('profile');
    });

// ==================================================
// AREA GURU (Auth + Role Teacher)
// ==================================================
Route::middleware(['auth', 'role:teacher'])
    ->prefix('teacher')
    ->name('teacher.')
    ->group(function () {
        Route::view('/dashboard', 'teacher.dashboard')->name('dashboard');
        Route::view('/classes', 'teacher.classes')->name('classes');
        Route::view('/class-create', 'teacher.class-create')->name('class-create');
        Route::view('/class-detail', 'teacher.class-detail')->name('class-detail');
        Route::view('/class-students', 'teacher.class-students')->name('class-students');
        Route::view('/materials', 'teacher.materials')->name('materials');
        Route::view('/material-create', 'teacher.material-create')->name('material-create');
        Route::view('/material-edit', 'teacher.material-edit')->name('material-edit');
        Route::view('/assignments', 'teacher.assignments')->name('assignments');
        Route::view('/assignment-create', 'teacher.assignment-create')->name('assignment-create');
        Route::view('/assignment-detail', 'teacher.assignment-detail')->name('assignment-detail');
        Route::view('/submissions', 'teacher.submissions')->name('submissions');
        Route::view('/submission-review', 'teacher.submission-review')->name('submission-review');
        Route::view('/grades', 'teacher.grades')->name('grades');
        Route::view('/profile', 'teacher.profile')->name('profile');
    });

// ==================================================
// HALAMAN ERROR
// ==================================================
Route::view('/errors/403', 'errors.403')->name('errors.403');
Route::view('/errors/404', 'errors.404')->name('errors.404');
Route::view('/errors/419', 'errors.419')->name('errors.419');
Route::view('/errors/422', 'errors.422')->name('errors.422');
Route::view('/errors/500', 'errors.500')->name('errors.500');
