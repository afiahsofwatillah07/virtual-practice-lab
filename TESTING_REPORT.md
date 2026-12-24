# Laporan Pengujian — Virtual Practice Lab Fullstack

Tanggal Pengujian: 23 Desember 2026
Environment: PHP 8.2.12, Laravel 12, MySQL (`virtual_practice_lab`), PHPUnit 11.5.58

---

## 1. Pemeriksaan Sintaks & Kebersihan Kode

| Pemeriksaan | Hasil |
|---|---|
| PHP lint (`app/`, `routes/`, `database/migrations/`) | **Lulus (0 error)** |
| JavaScript syntax check (`public/js/**/*.js`) | **Lulus (0 error)** |
| Pemindaian sisa `mock-data`, `isMockMode`, tombol akun demo, hardcode nama dummy | **Bersih (0 sisa kode aktif)** |
| Penghapusan `public/js/config/mock-data.js` | **Selesai** |
| Perbaikan whitespace sebelum `<?php` di `routes/` & `database/migrations/` | **Selesai (11 file diperbaiki)** |
| Registrasi command Artisan `vpl:create-teacher` | **Terdaftar & aktif** |

---

## 2. Migrasi Database (MySQL Non-Destruktif)

- Migrasi `2026_12_23_120000_extend_virtual_practice_lab_schema` berhasil dijalankan (Batch `[3]`, `2s DONE`).
- Tidak ada `migrate:fresh` atau `migrate:reset` yang dijalankan.
- Verifikasi integritas data awal: `users` tetap berisi `1` baris data (tidak terhapus).

---

## 3. Pengujian Backend PHPUnit (Isolated SQLite `:memory:`)

Command:
```bash
DB_CONNECTION=sqlite DB_DATABASE=:memory: vendor/bin/phpunit tests/Feature/VirtualPracticeLabTest.php --testdox
```

Hasil: **`OK (5 tests, 70 assertions)`**

1. **Student registration forces student role and hashes password** — Lulus
   - Percobaan eskalasi `role: teacher` saat registrasi tetap menghasilkan `student`.
   - Password tersimpan dalam bentuk hash bcrypt.
   - Email duplikat ditolak (`422`).
2. **Login logout and role redirects** — Lulus
   - Password salah ditolak (`422`).
   - Redirect login sesuai role (`teacher.dashboard` / `student.dashboard`).
   - Guru diblokir dari area siswa (`403`), siswa diblokir dari area guru & API buat kelas (`403`).
   - Guest diarahkan ke `/login`.
   - Logout mengakhiri sesi.
3. **Profile update cannot change role and password change works** — Lulus
   - Role tidak dapat diubah melalui endpoint profil.
   - Perubahan kata sandi memverifikasi password lama dan meng-hash password baru.
4. **Class creation invitation and join rules** — Lulus
   - Guru membuat kelas dengan `class_code` dan `invitation_token` unik.
   - Guru lain ditolak mengubah status/menghapus kelas (`403`).
   - Token tidak valid ditolak (`404`).
   - Pratinjau undangan tidak otomatis menambahkan siswa.
   - Gabung kelas berhasil, gabung duplikat ditolak (`409`), kelas nonaktif menolak anggota baru (`403`).
5. **Materials assignments submissions grading and notifications flow** — Lulus
   - Siswa luar kelas ditolak melihat materi (`403`) dan mengirim tugas (`403`).
   - Toggle selesai materi berfungsi (`material_completions`).
   - Deadline diperiksa di backend (`isLate: true` untuk tugas lewat deadline).
   - Simpan draft server-side berfungsi (`assignment_drafts`).
   - Guru lain ditolak menilai (`403`).
   - Nilai negatif (`-1`) dan melebihi batas (`120`) ditolak (`422`).
   - Simpan & revisi nilai tercatat di `grade_histories` (2 baris) dan membuat notifikasi `Nilai Diperbarui` untuk siswa.
   - Siswa dapat membaca ringkasan nilai dan menandai semua notifikasi sudah dibaca.
   - Statistik dashboard guru teragregasi akurat.

---

## 4. Batasan & Bagian yang Belum Diuji Otomatis

- **Pengiriman Email SMTP Reset Password:** Logika Laravel Password Broker sudah terpasang (`/api/v1/auth/forgot-password` & `/reset-password/{token}`), namun lingkungan lokal menggunakan `MAIL_MAILER=log`. Pengiriman email nyata perlu diuji ulang setelah kredensial SMTP diisi di `.env`.
- **Inspeksi Visual Browser & Responsivitas Lintas Viewport:** Pengujian backend & JS syntax sudah lulus penuh; silakan jalankan `php artisan serve` untuk menguji langsung tampilan interaktif, upload file, dan iframe sandbox Virtual Lab di browser desktop & HP (360px–1440px).
- **WebSocket / Laravel Reverb:** Belum diaktifkan. Pembaruan otomatis saat ini menggunakan polling terjadwal terautentikasi setiap 10 detik (otomatis berhenti saat tab tidak aktif).
