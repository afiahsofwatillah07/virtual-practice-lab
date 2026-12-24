@extends('layouts.teacher', [
  'activeMenu' => 'materials',
  'pageTitle' => 'Kelola Materi',
  'pageSubtitle' => 'Buat, edit, urutkan, dan terbitkan modul pembelajaran per kelas'
])

@section('title', 'Kelola Materi — Guru')
@section('page_id', 'teacher-materials')

@section('content')
@include('components.breadcrumb', ['items' => [
  ['label' => 'Dashboard', 'url' => url('/teacher/dashboard')],
  ['label' => 'Materi']
]])

<div class="page-header">
  <div class="page-header-text">
    <h1>Daftar Materi Pembelajaran</h1>
    <p>Kelola status draft maupun terbit untuk setiap kelas Anda.</p>
  </div>
  <div class="page-header-actions">
    <a href="{{ url('/teacher/material-create') }}" class="btn btn-secondary">
      <i data-lucide="plus"></i> Tambah Materi
    </a>
  </div>
</div>

<div class="filter-bar">
  <select id="teacher-mat-class-filter" class="form-control filter-select" aria-label="Filter materi berdasarkan kelas">
    <option value="">Semua Kelas</option>
  </select>
</div>

<div class="card" id="teacher-materials-table">
  <div class="loading-state"><span class="spinner"></span> Memuat daftar materi...</div>
</div>
@endsection
