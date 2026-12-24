# Struktur Database — Virtual Practice Lab

Database MySQL: **`virtual_practice_lab`**

Seluruh perubahan skema dilakukan melalui migrasi tambahan non-destruktif (`2026_12_23_120000_extend_virtual_practice_lab_schema.php`).

---

## 1. Tabel Utama

### `users`
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint PK | Primary key |
| `name` | varchar | Nama lengkap pengguna |
| `email` | varchar UNIQUE | Email unik |
| `role` | varchar(20) | `student` atau `teacher` |
| `grade_level` | varchar(30) NULL | Tingkat/rombel siswa |
| `nis` | varchar(30) NULL | Nomor Induk Siswa |
| `nip` | varchar(40) NULL | Nomor Induk Pegawai (guru) |
| `specialty` | varchar(120) NULL | Bidang keahlian guru |
| `phone` | varchar(30) NULL | Nomor HP |
| `bio` | text NULL | Bio singkat |
| `password` | varchar | Password di-hash (bcrypt) |
| `remember_token` | varchar NULL | Token sesi ingat saya |
| `timestamps` | datetime | `created_at`, `updated_at` |

### `class_rooms`
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint PK | Primary key |
| `teacher_id` | FK → `users.id` | Pemilik kelas (cascade delete) |
| `name` | varchar | Nama kelas |
| `subject` | varchar NULL | Mata pelajaran |
| `grade_level` | varchar(10) | `X`, `XI`, atau `XII` |
| `major` | varchar(120) | Program keahlian |
| `academic_year` | varchar(20) | Tahun ajaran |
| `semester` | varchar(20) | `Ganjil` / `Genap` |
| `description` | text NULL | Deskripsi kelas |
| `class_code` | varchar(20) UNIQUE | Kode undangan unik |
| `invitation_token` | varchar(64) UNIQUE NULL | Token link undangan unik |
| `status` | varchar(20) | `active` / `inactive` |
| `timestamps` | datetime | |

### `class_members`
- `class_room_id` (FK → `class_rooms.id`), `student_id` (FK → `users.id`), `joined_at`.
- **Unique constraint:** `(class_room_id, student_id)` mencegah siswa bergabung dua kali.

### `class_invitations`
- `class_room_id` (FK), `created_by` (FK → `users.id`), `token` UNIQUE, `expires_at` NULL, `is_active` boolean.

### `materials`
- `class_room_id` (FK), `teacher_id` (FK), `title`, `description`, `content` (longText), `file_path` NULL, `original_filename` NULL, `video_url` NULL, `order_number`, `status` (`published`/`draft`), `duration`, `media_caption`.

### `assignments`
- `class_room_id` (FK), `teacher_id` (FK), `title`, `description`, `instructions` (longText), `assignment_type` (`practice`/`text`/`code_upload`), `practice_exercise_id` NULL, `due_at` NULL, `max_score` decimal(5,2), `status` (`published`/`draft`/`closed`).

### `submissions`
- `assignment_id` (FK), `student_id` (FK), `answer` (longText), `html_code` (longText), `css_code` (longText), `javascript_code` (longText), `file_path` NULL, `original_filename` NULL, `submitted_at`, `status` (`submitted`/`graded`), `is_late` boolean.
- **Unique constraint:** `(assignment_id, student_id)` untuk pengumpulan ulang yang konsisten.

### `grades`
- `submission_id` (FK UNIQUE), `teacher_id` (FK), `score` decimal(5,2), `feedback` text NULL, `graded_at`.

### `notifications`
- `user_id` (FK), `type`, `title`, `message`, `data` json NULL, `read_at` NULL.

---

## 2. Tabel Pendukung

| Tabel | Tujuan |
|---|---|
| `material_completions` | Melacak progres materi yang ditandai selesai oleh siswa (unique: `material_id, student_id`) |
| `grade_histories` | Mencatat seluruh riwayat pemberian & perubahan nilai oleh guru |
| `class_announcements` | Menyimpan pengumuman kelas yang dibuat guru |
| `assignment_drafts` | Menyimpan draft jawaban/kode siswa di server (unique: `assignment_id, student_id`) |
| `activity_logs` | Log aktivitas pembelajaran terindeks berdasarkan `(class_room_id, created_at)` |

---

## 3. Relasi Eloquent Utama

- `User` hasMany `teachingClasses`, `classMemberships`, `submissions`, `givenGrades`, `materials`, `assignments`, `materialCompletions`, `appNotifications` (tidak bentrok dengan `Notifiable::notifications()`).
- `User` belongsToMany `enrolledClasses` melalui `class_members`.
- `ClassRoom` belongsTo `teacher`; hasMany `members`, `invitations`, `materials`, `assignments`, `announcements`, `activityLogs`; belongsToMany `students`.
- `Material` belongsTo `classRoom`, `teacher`; hasMany `completions`.
- `Assignment` belongsTo `classRoom`, `teacher`; hasMany `submissions`, `drafts`.
- `Submission` belongsTo `assignment`, `student`; hasOne `grade`; hasMany `gradeHistories`.
- `Grade` belongsTo `submission`, `teacher`; hasMany `histories`.
