@extends('layouts.teacher', [
  'activeMenu' => 'submissions',
  'pageTitle' => 'Pengumpulan Siswa',
  'pageSubtitle' => 'Periksa hasil praktik dan jawaban tugas yang masuk'
])

@section('title', 'Pengumpulan Tugas — Guru')
@section('page_id', 'teacher-submissions')

@section('content')
@include('components.breadcrumb', ['items' => [
  ['label' => 'Dashboard', 'url' => url('/teacher/dashboard')],
  ['label' => 'Pengumpulan Siswa']
]])

<div class="page-header">
  <div class="page-header-text">
    <h1>Daftar Pengumpulan Siswa</h1>
    <p>Klik <strong>Nilai</strong> atau <strong>Ubah Nilai</strong> untuk membuka kode siswa dan memberikan feedback realtime.</p>
  </div>
</div>

<div class="filter-bar">
  <select id="teacher-sub-class-filter" class="form-control filter-select" aria-label="Filter kelas">
    <option value="">Semua Kelas</option>
  </select>
  <select id="teacher-sub-status-filter" class="form-control filter-select" aria-label="Filter status penilaian">
    <option value="">Semua Status</option>
    <option value="submitted">Menunggu Dinilai</option>
    <option value="graded">Sudah Dinilai</option>
  </select>
</div>

<div class="card" id="teacher-submissions-table">
  <div class="loading-state"><span class="spinner"></span> Memuat pengumpulan siswa...</div>
</div>
@endsection
