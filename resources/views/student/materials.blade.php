@extends('layouts.student', [
  'activeMenu' => 'materials',
  'pageTitle' => 'Materi Pembelajaran',
  'pageSubtitle' => 'Kumpulan modul bacaan sesuai kelas yang Anda ikuti'
])

@section('title', 'Materi Pembelajaran')
@section('page_id', 'student-materials')

@section('content')
@include('components.breadcrumb', ['items' => [
  ['label' => 'Dashboard', 'url' => url('/student/dashboard')],
  ['label' => 'Materi Pembelajaran']
]])

<div class="page-header">
  <div class="page-header-text">
    <h1>Materi Pembelajaran</h1>
    <p>Pelajari konsep dasar sebelum mencoba langsung di Virtual Practice Lab.</p>
  </div>
  <div class="page-header-actions">
    <a href="{{ url('/student/practice') }}" class="btn btn-outline"><i data-lucide="code-2"></i> Buka Virtual Lab</a>
  </div>
</div>

<div class="filter-bar">
  <div class="input-with-icon input-icon-left filter-search">
    <span class="input-leading-icon"><i data-lucide="search"></i></span>
    <input type="search" id="student-material-search" class="form-control" placeholder="Cari judul atau deskripsi materi..." aria-label="Cari materi">
  </div>
  <select id="student-material-class-filter" class="form-control filter-select" aria-label="Filter berdasarkan kelas">
    <option value="">Semua Kelas Saya</option>
  </select>
</div>

<div class="grid grid-3" id="student-materials-list">
  <div class="loading-state" style="grid-column:1/-1;"><span class="spinner"></span> Memuat materi pembelajaran...</div>
</div>
@endsection
