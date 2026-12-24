/**
 * Template Panduan Latihan Virtual Practice Lab (Konten Kurikulum Statis Non-Database)
 * Seluruh jawaban dan pengumpulan siswa tetap disimpan di database MySQL melalui Laravel API.
 */

export const PRACTICE_EXERCISES = [
  {
    id: 'ex-1',
    title: '1. Membuat Halaman HTML Sederhana',
    difficulty: 'Dasar',
    estimatedMinutes: 10,
    description: 'Pelajari struktur dasar dokumen HTML5 lengkap mulai dari deklarasi doctype hingga elemen judul utama pada bagian body.',
    challenge: 'Lengkapi kode HTML5 di editor agar memiliki deklarasi <!DOCTYPE html>, elemen <title> berisi teks, satu judul utama <h1>, dan minimal satu paragraf <p>.',
    starterCode: `<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Halaman Pertamaku</title>
</head>
<body>
  <h1>Halo, Dunia Web!</h1>
  <p>Saya sedang berlatih membuat halaman HTML di Virtual Practice Lab.</p>
</body>
</html>`,
    checks: [
      { id: 'doctype', label: 'Memiliki deklarasi <!DOCTYPE html>', type: 'doctype' },
      { id: 'html', label: 'Menggunakan elemen <html>', selector: 'html' },
      { id: 'title', label: 'Memiliki <title> yang berisi teks', selector: 'head title', nonEmpty: true },
      { id: 'h1', label: 'Memiliki minimal 1 elemen <h1>', selector: 'body h1', min: 1 },
      { id: 'p', label: 'Memiliki minimal 1 paragraf <p>', selector: 'body p', min: 1 },
    ],
  },
  {
    id: 'ex-2',
    title: '2. Membuat Heading dan Paragraf',
    difficulty: 'Dasar',
    estimatedMinutes: 12,
    description: 'Gunakan hierarki heading (h1, h2) dan paragraf terstruktur untuk menyusun artikel singkat tentang jurusan RPL.',
    challenge: 'Buat satu <h1>, minimal dua subjudul <h2>, minimal dua paragraf <p>, dan gunakan penekanan teks <strong> atau <em>.',
    starterCode: `<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Artikel Rekayasa Perangkat Lunak</title>
  <style>
    body { font-family: sans-serif; padding: 16px; line-height: 1.6; color: #0f172a; }
    h1 { color: #1e40af; }
    h2 { color: #0f766e; margin-top: 20px; }
  </style>
</head>
<body>
  <h1>Mengenal Jurusan RPL</h1>
  <p><strong>Rekayasa Perangkat Lunak</strong> mempelajari pembuatan aplikasi web, desktop, dan mobile.</p>

  <h2>Materi yang Dipelajari</h2>
  <p>Siswa mempelajari algoritma, HTML, CSS, basis data, dan pemrograman berorientasi objek.</p>

  <h2>Prospek Karier</h2>
  <p>Tambahkan penjelasan prospek karier di sini.</p>
</body>
</html>`,
    checks: [
      { id: 'h1', label: 'Memiliki 1 judul utama <h1>', selector: 'h1', min: 1 },
      { id: 'h2', label: 'Memiliki minimal 2 subjudul <h2>', selector: 'h2', min: 2 },
      { id: 'p', label: 'Memiliki minimal 2 paragraf <p>', selector: 'p', min: 2 },
      { id: 'emphasis', label: 'Menggunakan penekanan <strong> atau <em>', selector: 'strong, em', min: 1 },
    ],
  },
  {
    id: 'ex-3',
    title: '3. Membuat Daftar (List)',
    difficulty: 'Dasar',
    estimatedMinutes: 12,
    description: 'Susun informasi menggunakan daftar tidak berurutan (<ul>) atau daftar berurutan (<ol>) agar mudah dibaca pengguna.',
    challenge: 'Buat judul <h1>, lalu tambahkan daftar (<ul> atau <ol>) dengan minimal 3 item <li>.',
    starterCode: `<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Daftar Mata Pelajaran RPL</title>
</head>
<body>
  <h1>Mata Pelajaran Produktif RPL</h1>
  <ul>
    <li>Pemrograman Web</li>
    <li>Basis Data</li>
    <li>Pemrograman Berorientasi Objek</li>
  </ul>
</body>
</html>`,
    checks: [
      { id: 'h1', label: 'Memiliki judul <h1>', selector: 'h1', min: 1 },
      { id: 'list', label: 'Menggunakan elemen <ul> atau <ol>', selector: 'ul, ol', min: 1 },
      { id: 'li', label: 'Memiliki minimal 3 item daftar <li>', selector: 'li', min: 3 },
    ],
  },
  {
    id: 'ex-4',
    title: '4. Membuat Tautan (Hyperlink)',
    difficulty: 'Menengah',
    estimatedMinutes: 15,
    description: 'Pelajari cara menghubungkan halaman web menggunakan elemen <a> dengan atribut href yang jelas dan deskriptif.',
    challenge: 'Buat judul <h1> dan minimal 2 tautan <a> dengan atribut href valid serta teks deskriptif.',
    starterCode: `<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Tautan Belajar RPL</title>
</head>
<body>
  <h1>Sumber Belajar Pemrograman Web</h1>
  <ul>
    <li><a href="https://developer.mozilla.org/id/" target="_blank" rel="noopener">MDN Web Docs</a></li>
    <li><a href="https://laravel.com/docs" target="_blank" rel="noopener">Dokumentasi Laravel</a></li>
  </ul>
</body>
</html>`,
    checks: [
      { id: 'h1', label: 'Memiliki judul <h1>', selector: 'h1', min: 1 },
      { id: 'a-count', label: 'Memiliki minimal 2 elemen tautan <a>', selector: 'a[href]', min: 2 },
      { id: 'a-nonempty', label: 'Setiap tautan memiliki atribut href valid', custom: 'validLinks' },
    ],
  },
  {
    id: 'ex-5',
    title: '5. Membuat Tabel Sederhana',
    difficulty: 'Menengah',
    estimatedMinutes: 18,
    description: 'Tampilkan data terstruktur seperti jadwal praktikum menggunakan elemen tabel HTML yang rapi.',
    challenge: 'Buat tabel <table> lengkap dengan minimal 3 header kolom <th> dan minimal 2 baris data <tr> berisi <td>.',
    starterCode: `<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Jadwal Praktikum RPL</title>
  <style>
    body { font-family: sans-serif; padding: 16px; color: #0f172a; }
    table { width: 100%; border-collapse: collapse; margin-top: 12px; }
    th, td { border: 1px solid #cbd5e1; padding: 8px 12px; text-align: left; }
    th { background: #eff6ff; color: #1e40af; }
  </style>
</head>
<body>
  <h1>Jadwal Praktikum</h1>
  <table>
    <thead>
      <tr>
        <th>Hari</th>
        <th>Mata Pelajaran</th>
        <th>Ruang</th>
      </tr>
    </thead>
    <tbody>
      <tr>
        <td>Senin</td>
        <td>Pemrograman Web</td>
        <td>Lab RPL 1</td>
      </tr>
      <tr>
        <td>Rabu</td>
        <td>Basis Data</td>
        <td>Lab RPL 2</td>
      </tr>
    </tbody>
  </table>
</body>
</html>`,
    checks: [
      { id: 'table', label: 'Menggunakan elemen <table>', selector: 'table', min: 1 },
      { id: 'th', label: 'Memiliki minimal 3 header kolom <th>', selector: 'th', min: 3 },
      { id: 'tr-data', label: 'Memiliki minimal 2 baris data (<td>)', custom: 'minDataRows' },
      { id: 'td', label: 'Memiliki minimal 6 sel data <td>', selector: 'td', min: 6 },
    ],
  },
];
