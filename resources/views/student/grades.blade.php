@extends('layouts.student', [
  'activeMenu' => 'grades',
  'pageTitle' => 'Nilai & Progres',
  'pageSubtitle' => 'Pantau capaian nilai, feedback guru, dan penyelesaian materi'
])

@section('title', 'Nilai & Progres Siswa')
@section('page_id', 'student-grades')

@section('content')
@include('components.breadcrumb', ['items' => [
  ['label' => 'Dashboard', 'url' => route('student.dashboard')],
  ['label' => 'Nilai & Progres']
]])

<div class="page-header">
  <div class="page-header-text">
    <h1>Nilai &amp; Progres Belajar</h1>
    <p>Data diambil langsung dari database dan diperbarui otomatis secara berkala selama tab aktif.</p>
  </div>
  <div class="badge badge-primary" title="Mekanisme pembaruan data">
    <i data-lucide="refresh-cw"></i>
    <span id="student-realtime-indicator">Sinkronisasi Polling Otomatis</span>
  </div>
</div>

<section class="grid grid-3 mb-6" id="student-grades-stats">
  <div class="loading-state" style="grid-column:1/-1;"><span class="spinner"></span> Memuat ringkasan nilai...</div>
</section>

<div class="card mb-6">
  <div class="card-header">
    <span class="card-title"><i data-lucide="bar-chart-3"></i> Grafik Perolehan Nilai Tugas</span>
  </div>
  <div class="card-body" id="student-grades-chart"></div>
</div>

<div class="card">
  <div class="card-header">
    <span class="card-title"><i data-lucide="table"></i> Rincian Nilai &amp; Feedback Guru</span>
  </div>
  <div id="student-grades-table">
    <div class="loading-state"><span class="spinner"></span> Memuat tabel nilai...</div>
  </div>
</div>
@endsection
