<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Login pengguna menggunakan email dan password dari database MySQL.
     */
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'login' => ['required', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ], [
            'login.required' => 'Email wajib diisi.',
            'login.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $credentials = [
            'email' => strtolower(trim($validated['login'])),
            'password' => $validated['password'],
        ];

        if (!Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'login' => ['Email atau kata sandi tidak sesuai.'],
            ]);
        }

        $request->session()->regenerate();

        $user = Auth::user();
        $defaultRedirect = $user->isTeacher()
            ? route('teacher.dashboard')
            : route('student.dashboard');

        $intended = $request->session()->pull('url.intended');
        $redirect = $this->sanitizeRedirect($intended, $user, $defaultRedirect);

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil.',
            'data' => [
                'user' => $this->formatUser($user),
                'redirect' => $redirect,
            ],
        ]);
    }

    /**
     * Registrasi publik khusus siswa. Role selalu ditetapkan 'student' dari server.
     */
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'grade_level' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.min' => 'Nama lengkap minimal 3 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email tersebut sudah terdaftar.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $user = User::create([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'password' => $validated['password'],
            'role' => 'student',
            'grade_level' => isset($validated['grade_level']) ? trim($validated['grade_level']) : null,
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        $intended = $request->session()->pull('url.intended');
        $redirect = $this->sanitizeRedirect($intended, $user, route('student.dashboard'));

        return response()->json([
            'success' => true,
            'message' => 'Registrasi siswa berhasil.',
            'data' => [
                'user' => $this->formatUser($user),
                'redirect' => $redirect,
            ],
        ], 201);
    }

    /**
     * Logout pengguna, invalidasi session, dan regenerasi CSRF token.
     */
    public function logout(Request $request): JsonResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json([
            'success' => true,
            'message' => 'Logout berhasil.',
            'data' => [
                'redirect' => route('login'),
            ],
        ]);
    }

    /**
     * Mengambil data pengguna yang sedang login.
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'user' => $this->formatUser($request->user()),
            ],
        ]);
    }

    /**
     * Mengubah profil pengguna (role TIDAK dapat diubah melalui endpoint ini).
     */
    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'grade_level' => ['nullable', 'string', 'max:30'],
            'nis' => ['nullable', 'string', 'max:30'],
            'nip' => ['nullable', 'string', 'max:40'],
            'specialty' => ['nullable', 'string', 'max:120'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
        ]);

        $data = [
            'name' => trim($validated['name']),
            'phone' => isset($validated['phone']) ? trim($validated['phone']) : null,
            'bio' => isset($validated['bio']) ? trim($validated['bio']) : null,
        ];

        if ($user->isStudent()) {
            $data['grade_level'] = isset($validated['grade_level']) ? trim($validated['grade_level']) : $user->grade_level;
            $data['nis'] = isset($validated['nis']) ? trim($validated['nis']) : $user->nis;
        }

        if ($user->isTeacher()) {
            $data['specialty'] = isset($validated['specialty']) ? trim($validated['specialty']) : $user->specialty;
            $data['nip'] = isset($validated['nip']) ? trim($validated['nip']) : $user->nip;
        }

        $user->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Profil berhasil diperbarui.',
            'data' => $this->formatUser($user->fresh()),
        ]);
    }

    /**
     * Mengubah kata sandi pengguna yang sedang login.
     */
    public function changePassword(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        if (!Hash::check($validated['current_password'], $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['Kata sandi saat ini tidak sesuai.'],
            ]);
        }

        $user->forceFill([
            'password' => $validated['password'],
            'remember_token' => Str::random(60),
        ])->save();

        $request->session()->regenerate();

        return response()->json([
            'success' => true,
            'message' => 'Kata sandi berhasil diperbarui.',
        ]);
    }

    /**
     * Permintaan reset password menggunakan Laravel Password Broker.
     * Catatan: pada konfigurasi lokal MAIL_MAILER=log, tautan reset ditulis ke storage/logs/laravel.log
     * hingga konfigurasi SMTP produksi diaktifkan.
     */
    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $status = Password::sendResetLink($request->only('email'));

        if ($status === Password::RESET_LINK_SENT) {
            return response()->json([
                'success' => true,
                'message' => config('mail.default') === 'log'
                    ? 'Permintaan reset diproses oleh Laravel Password Broker. Karena mailer saat ini adalah "log", tautan reset tersimpan di storage/logs/laravel.log (SMTP belum dikonfigurasi).'
                    : 'Tautan reset kata sandi telah dikirim ke email Anda.',
                'data' => ['mailer' => config('mail.default')],
            ]);
        }

        throw ValidationException::withMessages([
            'email' => [__($status)],
        ]);
    }

    /**
     * Proses reset password dengan token Laravel Password Broker.
     */
    public function resetPassword(Request $request): JsonResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return response()->json([
                'success' => true,
                'message' => 'Kata sandi berhasil direset. Silakan masuk dengan kata sandi baru.',
                'data' => ['redirect' => route('login')],
            ]);
        }

        throw ValidationException::withMessages([
            'email' => [__($status)],
        ]);
    }

    private function formatUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'initials' => $user->initials,
            'gradeLevel' => $user->grade_level,
            'nis' => $user->nis,
            'nip' => $user->nip,
            'specialty' => $user->specialty,
            'phone' => $user->phone,
            'bio' => $user->bio,
        ];
    }

    private function sanitizeRedirect(?string $intended, User $user, string $fallback): string
    {
        if (!$intended) {
            return $fallback;
        }

        $path = parse_url($intended, PHP_URL_PATH) ?: '';
        if ($user->isTeacher() && str_starts_with($path, '/teacher')) {
            return $intended;
        }
        if ($user->isStudent() && str_starts_with($path, '/student')) {
            return $intended;
        }

        return $fallback;
    }
}
