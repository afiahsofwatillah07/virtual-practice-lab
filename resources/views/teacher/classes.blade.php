@extends('layouts.teacher', [
  'activeMenu' => 'classes',
  'pageTitle' => 'Kelola Kelas',
  'pageSubtitle' => 'Atur kelas mata pelajaran, status keaktifan, dan link undangan unik'
])

@section('title', 'Kelola Kelas — Guru')
@section('page_id', 'teacher-classes')

@section('content')
@include('components.breadcrumb', ['items' => [
  ['label' => 'Dashboard', 'url' => url('/teacher/dashboard')],
  ['label' => 'Kelola Kelas']
]])

<div class="page-header">
  <div class="page-header-text">
    <h1>Daftar Kelas Saya</h1>
    <p>Setiap kelas memiliki kode dan link undangan unik agar siswa bergabung ke kelas yang tepat.</p>
  </div>
  <div class="page-header-actions">
    <a href="{{ url('/teacher/class-create') }}" class="btn btn-secondary">
      <i data-lucide="plus"></i> Buat Kelas Baru
    </a>
  </div>
</div>

<div class="filter-bar">
  <select id="teacher-class-status-filter" class="form-control filter-select" aria-label="Filter status kelas">
    <option value="">Semua Status Kelas</option>
    <option value="active">Aktif</option>
    <option value="inactive">Nonaktif / Arsip</option>
  </select>
</div>

<div class="grid grid-3" id="teacher-classes-list">
  <div class="loading-state" style="grid-column:1/-1;"><span class="spinner"></span> Memuat daftar kelas...</div>
</div>
@endsection
