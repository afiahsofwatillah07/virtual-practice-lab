@extends('layouts.student', [
  'activeMenu' => 'dashboard',
  'pageTitle' => 'Dashboard Siswa',
  'pageSubtitle' => 'Ringkasan kelas, materi, tugas, dan progres belajar Anda'
])

@section('title', 'Dashboard Siswa')
@section('page_id', 'student-dashboard')

@section('content')
<section class="welcome-banner" aria-label="Sapaan siswa">
  <div>
    <h1>Halo, <span data-user-name>{{ auth()->user()->name }}</span></h1>
    <p>Siap melanjutkan latihan praktik mandiri hari ini? Coba materi terbaru atau langsung bereksperimen dengan HTML, CSS, dan JavaScript di Virtual Practice Lab.</p>
  </div>
  <div class="row-wrap">
    <a href="{{ route('student.practice') }}" class="btn btn-light">
      <i data-lucide="code-2"></i> Buka Virtual Lab
    </a>
    <a href="{{ route('student.class-join') }}" class="btn btn-glass">
      <i data-lucide="user-plus"></i> Gabung Kelas
    </a>
  </div>
</section>

<section class="grid grid-4 mb-6" aria-label="Ringkasan statistik belajar">
  <div class="stat-card">
    <div class="stat-card-content">
      <span class="stat-card-label">Kelas Diikuti</span>
      <span class="stat-card-value" id="stat-student-classes">0</span>
      <span class="stat-card-hint">Kelas aktif saat ini</span>
    </div>
    <div class="stat-card-icon stat-card-icon--primary"><i data-lucide="school"></i></div>
  </div>
  <div class="stat-card">
    <div class="stat-card-content">
      <span class="stat-card-label">Materi Tersedia</span>
      <span class="stat-card-value" id="stat-student-materials">0</span>
      <span class="stat-card-hint">Sesuai kelas yang diikuti</span>
    </div>
    <div class="stat-card-icon stat-card-icon--secondary"><i data-lucide="book-open"></i></div>
  </div>
  <div class="stat-card">
    <div class="stat-card-content">
      <span class="stat-card-label">Tugas Aktif</span>
      <span class="stat-card-value" id="stat-student-active-tasks">0</span>
      <span class="stat-card-hint"><span id="stat-student-done-tasks">0</span> tugas sudah dikirim/dinilai</span>
    </div>
    <div class="stat-card-icon stat-card-icon--warning"><i data-lucide="clipboard-list"></i></div>
  </div>
  <div class="stat-card">
    <div class="stat-card-content">
      <span class="stat-card-label">Nilai Terbaru</span>
      <span class="stat-card-value" id="stat-student-latest-grade">-</span>
      <span class="stat-card-hint">Dari database sekolah</span>
    </div>
    <div class="stat-card-icon stat-card-icon--success"><i data-lucide="award"></i></div>
  </div>
</section>

<section class="stack mb-6">
  <div class="card">
    <div class="card-body">
      <div class="row-between mb-2">
        <span class="fw-700">Progres Pembelajaran Materi</span>
        <span class="fw-700 text-primary" id="student-progress-pct">0%</span>
      </div>
      <div class="progress" role="progressbar" aria-label="Progres penyelesaian materi">
        <div class="progress-bar progress-bar--success" id="student-progress-bar" style="width: 0%;"></div>
      </div>
    </div>
  </div>

  <div class="continue-card" id="student-continue-card">
    <div class="loading-state"><span class="spinner"></span> Menyiapkan rekomendasi belajar...</div>
  </div>
</section>

<section class="grid grid-sidebar-right">
  <div class="stack-lg">
    <div>
      <div class="row-between mb-4">
        <h2>Kelas Saya</h2>
        <a href="{{ route('student.classes') }}" class="btn btn-sm btn-outline">Lihat Semua</a>
      </div>
      <div class="grid grid-2" id="student-dashboard-classes">
        <div class="loading-state"><span class="spinner"></span> Memuat kelas...</div>
      </div>
    </div>

    <div class="card">
      <div class="card-header">
        <span class="card-title"><i data-lucide="clock"></i> Tugas Mendekati Deadline</span>
        <a href="{{ route('student.assignments') }}" class="btn btn-sm btn-ghost">Semua Tugas</a>
      </div>
      <div class="card-body stack-sm" id="student-dashboard-deadlines">
        <div class="loading-state"><span class="spinner"></span> Memuat tugas...</div>
      </div>
    </div>
  </div>

  <aside class="stack-lg">
    <div class="card">
      <div class="card-header">
        <span class="card-title"><i data-lucide="activity"></i> Aktivitas Terbaru</span>
      </div>
      <div class="card-body">
        <div class="activity-list" id="student-dashboard-activities">
          <div class="loading-state"><span class="spinner"></span> Memuat aktivitas...</div>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-header">
        <span class="card-title"><i data-lucide="compass"></i> Pintasan Cepat</span>
      </div>
      <div class="card-body stack-sm">
        <a href="{{ route('student.practice') }}" class="btn btn-primary w-full"><i data-lucide="code-2"></i> Buka Virtual Lab</a>
        <a href="{{ route('student.materials') }}" class="btn btn-outline w-full"><i data-lucide="book-open"></i> Jelajahi Materi</a>
        <a href="{{ route('student.grades') }}" class="btn btn-outline w-full"><i data-lucide="bar-chart-3"></i> Cek Nilai &amp; Feedback</a>
      </div>
    </div>
  </aside>
</section>
@endsection
