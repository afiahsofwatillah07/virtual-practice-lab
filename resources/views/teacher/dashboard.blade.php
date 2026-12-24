@extends('layouts.teacher', [
  'activeMenu' => 'dashboard',
  'pageTitle' => 'Dashboard Guru',
  'pageSubtitle' => 'Ringkasan kelas, siswa, materi, tugas, dan antrean penilaian'
])

@section('title', 'Dashboard Guru')
@section('page_id', 'teacher-dashboard')

@section('content')
<section class="teacher-hero" aria-label="Ringkasan Guru">
  <div>
    <h1>Selamat Datang, <span data-user-name>{{ auth()->user()->name }}</span></h1>
    <p>Kelola kelas berdasarkan mata pelajaran dan tingkat, bagikan link undangan unik, dan nilai hasil praktik siswa secara terstruktur.</p>
  </div>
  <div class="row-wrap">
    <a href="{{ route('teacher.class-create') }}" class="btn btn-light"><i data-lucide="plus"></i> Buat Kelas Baru</a>
    <a href="{{ route('teacher.submissions') }}" class="btn btn-glass"><i data-lucide="inbox"></i> Periksa Pengumpulan</a>
  </div>
</section>

<section class="grid grid-4 mb-6" aria-label="Statistik guru">
  <div class="stat-card">
    <div class="stat-card-content">
      <span class="stat-card-label">Kelas Dibuat</span>
      <span class="stat-card-value" id="stat-teacher-classes">0</span>
      <span class="stat-card-hint">Termasuk aktif &amp; arsip</span>
    </div>
    <div class="stat-card-icon stat-card-icon--secondary"><i data-lucide="school"></i></div>
  </div>
  <div class="stat-card">
    <div class="stat-card-content">
      <span class="stat-card-label">Total Siswa</span>
      <span class="stat-card-value" id="stat-teacher-students">0</span>
      <span class="stat-card-hint">Siswa unik lintas kelas</span>
    </div>
    <div class="stat-card-icon stat-card-icon--primary"><i data-lucide="users"></i></div>
  </div>
  <div class="stat-card">
    <div class="stat-card-content">
      <span class="stat-card-label">Materi &amp; Tugas</span>
      <span class="stat-card-value"><span id="stat-teacher-materials">0</span> / <span id="stat-teacher-assignments">0</span></span>
      <span class="stat-card-hint">Total modul &amp; tugas</span>
    </div>
    <div class="stat-card-icon stat-card-icon--success"><i data-lucide="book-open"></i></div>
  </div>
  <div class="stat-card">
    <div class="stat-card-content">
      <span class="stat-card-label">Belum Dinilai</span>
      <span class="stat-card-value" id="stat-teacher-pending">0</span>
      <span class="stat-card-hint">Menunggu review guru</span>
    </div>
    <div class="stat-card-icon stat-card-icon--warning"><i data-lucide="clock"></i></div>
  </div>
</section>

<section class="mb-6" aria-label="Pintasan utama guru">
  <h2 class="mb-3">Aksi Cepat</h2>
  <div class="shortcut-grid">
    <a href="{{ route('teacher.class-create') }}" class="shortcut-tile">
      <span class="shortcut-tile-icon"><i data-lucide="folder-plus"></i></span>
      <span>Buat Kelas</span>
    </a>
    <a href="{{ route('teacher.material-create') }}" class="shortcut-tile">
      <span class="shortcut-tile-icon"><i data-lucide="file-plus-2"></i></span>
      <span>Tambah Materi</span>
    </a>
    <a href="{{ route('teacher.assignment-create') }}" class="shortcut-tile">
      <span class="shortcut-tile-icon"><i data-lucide="clipboard-plus"></i></span>
      <span>Buat Tugas</span>
    </a>
    <a href="{{ route('teacher.submissions') }}" class="shortcut-tile">
      <span class="shortcut-tile-icon"><i data-lucide="inbox"></i></span>
      <span>Periksa Pengumpulan</span>
    </a>
    <a href="{{ route('teacher.grades') }}" class="shortcut-tile">
      <span class="shortcut-tile-icon"><i data-lucide="award"></i></span>
      <span>Lihat Nilai Siswa</span>
    </a>
  </div>
</section>

<section class="grid grid-sidebar-right">
  <div class="card">
    <div class="card-header">
      <span class="card-title"><i data-lucide="inbox"></i> Pengumpulan Terbaru</span>
      <a href="{{ route('teacher.submissions') }}" class="btn btn-sm btn-outline">Semua Pengumpulan</a>
    </div>
    <div id="teacher-recent-submissions">
      <div class="loading-state"><span class="spinner"></span> Memuat pengumpulan...</div>
    </div>
  </div>

  <aside class="card">
    <div class="card-header">
      <span class="card-title"><i data-lucide="activity"></i> Aktivitas Terbaru</span>
    </div>
    <div class="card-body">
      <div class="activity-list" id="teacher-recent-activities">
        <div class="loading-state"><span class="spinner"></span> Memuat aktivitas...</div>
      </div>
    </div>
  </aside>
</section>
@endsection
