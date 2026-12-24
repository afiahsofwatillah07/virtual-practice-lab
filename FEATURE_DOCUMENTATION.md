# Dokumentasi Fitur & Arsitektur — Virtual Practice Lab

## 1. Pemisahan Tanggung Jawab Backend

- **Models (`app/Models/`):** `User`, `ClassRoom`, `ClassMember`, `ClassInvitation`, `Material`, `Assignment`, `Submission`, `Grade`, `Notification`, `MaterialCompletion`, `GradeHistory`, `ClassAnnouncement`, `AssignmentDraft`, `ActivityLog`.
- **Middleware (`app/Http/Middleware/RoleMiddleware.php`):** alias `role` untuk pembatasan `role:student` dan `role:teacher`.
- **Policies (`app/Policies/`):** `ClassRoomPolicy`, `MaterialPolicy`, `AssignmentPolicy`, `SubmissionPolicy` (pemeriksaan kepemilikan & keanggotaan di sisi server).
- **Services (`app/Services/`):** `ClassService` (generator kode & token unik), `NotificationService` (notifikasi DB + log aktivitas).
- **Controllers (`app/Http/Controllers/`):**
  - `AuthController` — login, register (paksa `student`), logout, me, updateProfile, changePassword, forgotPassword, resetPassword.
  - `ClassRoomController` — CRUD kelas, status aktif/nonaktif, roster siswa, keluarkan siswa, pengumuman, preview undangan, gabung via token/kode.
  - `MaterialController` — CRUD materi, lampiran privat (`Storage::disk('local')`), download terproteksi Policy, toggle selesai.
  - `AssignmentController` — CRUD tugas, server-side draft saving.
  - `SubmissionController` — pengumpulan kode/jawaban/file privat, validasi keanggotaan & status terlambat di backend, download terproteksi Policy.
  - `GradeController` — simpan/perbarui nilai + `grade_histories` + notifikasi otomatis, ringkasan nilai siswa, rekap guru, notifikasi & aktivitas.
  - `DashboardController` — statistik dashboard guru bebas N+1.
- **Console Command:** `php artisan vpl:create-teacher` (provisioning akun guru interaktif tanpa password hardcoded).

---

## 2. Daftar Route Utama

### Autentikasi & Error
- `GET /` — redirect otomatis sesuai status login & role.
- `GET /login`, `GET /register`, `GET /forgot-password`, `GET /reset-password/{token}`.
- `POST /api/v1/auth/login`, `POST /api/v1/auth/register`, `POST /api/v1/auth/forgot-password`, `POST /api/v1/auth/reset-password` (dilindungi `throttle:auth-attempts`).
- `POST /api/v1/auth/logout`, `GET /api/v1/auth/me`, `PUT /api/v1/auth/profile`, `PUT /api/v1/auth/password`.
- Halaman error: `403`, `404`, `419`, `422`, `500`.

### Portal Siswa (`middleware: auth, role:student`)
- `/student/dashboard`, `/student/classes`, `/student/class-join`, `/student/class-detail`.
- `/student/materials`, `/student/material-detail`.
- `/student/practice` (Virtual Practice Lab HTML5 dengan iframe `sandbox=""` + simpan & kumpulkan langsung ke tugas MySQL).
- `/student/assignments`, `/student/assignment-detail`, `/student/submission-detail`.
- `/student/grades`, `/student/profile`.

### Portal Guru (`middleware: auth, role:teacher`)
- `/teacher/dashboard`, `/teacher/classes`, `/teacher/class-create`, `/teacher/class-detail`, `/teacher/class-students`.
- `/teacher/materials`, `/teacher/material-create`, `/teacher/material-edit`.
- `/teacher/assignments`, `/teacher/assignment-create`, `/teacher/assignment-detail`.
- `/teacher/submissions`, `/teacher/submission-review`.
- `/teacher/grades`, `/teacher/profile`.

### Download File Privat (`middleware: auth` + Policy)
- `GET /files/materials/{material}`
- `GET /files/submissions/{submission}`

---

## 3. Keamanan yang Diterapkan

- Hashing password bcrypt & session regeneration setelah login/ubah password.
- CSRF token (`@csrf` + header `X-CSRF-TOKEN` + `credentials: 'same-origin'`).
- Rate limiting pada autentikasi (`auth-attempts`: 10 request/menit).
- Role-based access control + Laravel Policies pada seluruh resource kelas/materi/tugas/pengumpulan/nilai.
- Validasi file upload (tipe & ukuran) dan penyimpanan pada disk lokal privat (`local`).
- Output escaping Blade (`{{ }}`) dan `escapeHtml()` di JS, serta iframe `sandbox=""` untuk preview kode siswa.
- Tidak ada akun demo, tidak ada fallback mock data, tidak ada `localStorage` untuk DB/autentikasi.
