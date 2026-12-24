@extends('layouts.teacher', [
  'activeMenu' => 'classes',
  'pageTitle' => 'Anggota Kelas',
  'pageSubtitle' => 'Kelola daftar siswa yang sudah bergabung ke kelas'
])

@section('title', 'Anggota Kelas — Guru')
@section('page_id', 'teacher-class-students')

@section('content')
@include('components.breadcrumb', ['items' => [
  ['label' => 'Dashboard', 'url' => url('/teacher/dashboard')],
  ['label' => 'Kelola Kelas', 'url' => url('/teacher/classes')],
  ['label' => 'Anggota Kelas']
]])

<div class="page-header">
  <div class="page-header-text">
    <h1 id="class-students-title">Anggota Kelas</h1>
    <p>Lihat progres pengumpulan tugas, rata-rata nilai, atau keluarkan siswa jika diperlukan.</p>
  </div>
  <div class="page-header-actions">
    <select id="class-students-selector" class="form-control filter-select" aria-label="Pilih kelas"></select>
  </div>
</div>

<div class="card" id="class-students-table">
  <div class="loading-state"><span class="spinner"></span> Memuat daftar siswa...</div>
</div>
@endsection
