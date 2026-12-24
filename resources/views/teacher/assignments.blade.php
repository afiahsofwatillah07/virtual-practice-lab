@extends('layouts.teacher', [
  'activeMenu' => 'assignments',
  'pageTitle' => 'Tugas Praktik',
  'pageSubtitle' => 'Kelola tugas praktik Virtual Lab, teks, dan kode per kelas'
])

@section('title', 'Daftar Tugas — Guru')
@section('page_id', 'teacher-assignments')

@section('content')
@include('components.breadcrumb', ['items' => [
  ['label' => 'Dashboard', 'url' => url('/teacher/dashboard')],
  ['label' => 'Tugas Praktik']
]])

<div class="page-header">
  <div class="page-header-text">
    <h1>Daftar Tugas</h1>
    <p>Pantau jumlah pengumpulan siswa dan buka halaman detail untuk mulai menilai.</p>
  </div>
  <div class="page-header-actions">
    <a href="{{ url('/teacher/assignment-create') }}" class="btn btn-secondary">
      <i data-lucide="plus"></i> Buat Tugas Baru
    </a>
  </div>
</div>

<div class="filter-bar">
  <select id="teacher-asg-class-filter" class="form-control filter-select" aria-label="Filter tugas berdasarkan kelas">
    <option value="">Semua Kelas</option>
  </select>
</div>

<div class="card" id="teacher-assignments-table">
  <div class="loading-state"><span class="spinner"></span> Memuat daftar tugas...</div>
</div>
@endsection
