# Virtual Practice Lab — Aplikasi Fullstack Laravel 12

Platform pembelajaran dan laboratorium praktik virtual berbasis web untuk siswa dan guru SMK jurusan **Rekayasa Perangkat Lunak (RPL)**.

Seluruh fitur frontend, backend, autentikasi, otorisasi, notifikasi, dan penyimpanan data berjalan dalam satu proyek **Laravel 12 Monolithic Application** yang terhubung langsung ke database **MySQL (`virtual_practice_lab`)**.

- **Tanpa akun demo** atau tombol login tanpa autentikasi.
- **Tanpa switch role / switch account**.
- **Tanpa mock data / `localStorage` sebagai database**.

---

## 1. Teknologi

- PHP 8.2+
- Laravel 12
- Laravel Blade + HTML5 + CSS3 modular + Vanilla JavaScript (ES Modules)
- MySQL (`virtual_practice_lab`)
- Eloquent ORM & Laravel Migrations
- Laravel Session Authentication + CSRF Protection + Policies + Rate Limiting
- Laravel Local Storage (privat) untuk file lampiran materi & pengumpulan siswa

---

## 2. Konfigurasi & Cara Menjalankan Lokal (XAMPP)

### Prasyarat
- XAMPP dengan **PHP 8.2+** dan **MySQL** aktif
- **Composer**

### Langkah Instalasi & Menjalankan
1. Pastikan Apache/MySQL di XAMPP berjalan dan buat database MySQL:
   ```sql
   CREATE DATABASE virtual_practice_lab CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
2. Atur file `.env` (jangan pernah memasukkan `.env` ke Git/ZIP):
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=virtual_practice_lab
   DB_USERNAME=root
   DB_PASSWORD=
   SESSION_DRIVER=database
   FILESYSTEM_DISK=local
   ```
3. Pasang dependensi dan jalankan migrasi (non-destruktif):
   ```bash
   composer install
   php artisan migrate
   ```
   > **Jangan** menjalankan `migrate:fresh` atau `migrate:reset` pada database yang sudah berisi data.
4. **Provisioning Akun Guru Pertama (Aman & Interaktif):**
   Registrasi publik hanya membuat akun siswa. Untuk membuat akun guru pertama tanpa menuliskan password permanen di source code:
   ```bash
   php artisan vpl:create-teacher
   ```
5. Jalankan server Laravel lokal:
   ```bash
   php artisan serve
   ```
6. Buka di browser: `http://127.0.0.1:8000` (otomatis diarahkan ke `/login`).

### Konfigurasi Email Reset Password (SMTP)
Secara default pada lingkungan lokal, `.env` memakai `MAIL_MAILER=log`, sehingga tautan reset kata sandi dari Laravel Password Broker ditulis ke `storage/logs/laravel.log` (belum terkirim ke inbox email). Untuk pengiriman email nyata di produksi, ubah `MAIL_MAILER=smtp` beserta `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, dan `MAIL_FROM_ADDRESS`.

---

## 3. Cara Registrasi Siswa

1. Buka `/register`.
2. Isi Nama Lengkap, Email, Kelas Saat Ini, dan Kata Sandi (minimal 8 karakter).
3. Sistem memaksa `role = 'student'` di backend — tidak ada opsi membuat akun guru secara publik.

---

## 4. Sinkronisasi Pembaruan Data

Aplikasi menggunakan mekanisme **scheduled polling** (`public/js/modules/realtime.js`) setiap 10 detik ke endpoint Laravel terautentikasi yang membaca langsung dari MySQL (notifikasi, antrean pengumpulan guru, nilai & feedback siswa). Polling otomatis berhenti saat tab browser tidak aktif (`document.hidden`). Aplikasi tidak mengklaim WebSocket aktif karena belum menggunakan Laravel Reverb.

---

## 5. Dokumentasi Terkait

- [DATABASE_STRUCTURE.md](DATABASE_STRUCTURE.md) — skema tabel, kolom, index, unique constraint, dan relasi Eloquent.
- [FEATURE_DOCUMENTATION.md](FEATURE_DOCUMENTATION.md) — daftar route, controller, policy, dan alur setiap fitur.
- [TESTING_REPORT.md](TESTING_REPORT.md) — laporan pengujian backend PHPUnit dan pemeriksaan kode.
