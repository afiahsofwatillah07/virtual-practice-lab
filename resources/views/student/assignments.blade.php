@extends('layouts.student', [
  'activeMenu' => 'assignments',
  'pageTitle' => 'Daftar Tugas',
  'pageSubtitle' => 'Tugas praktik dan evaluasi dari seluruh kelas yang Anda ikuti'
])

@section('title', 'Daftar Tugas')
@section('page_id', 'student-assignments')

@section('content')
@include('components.breadcrumb', ['items' => [
  ['label' => 'Dashboard', 'url' => url('/student/dashboard')],
  ['label' => 'Tugas']
]])

<div class="page-header">
  <div class="page-header-text">
    <h1>Daftar Tugas</h1>
    <p>Hanya menampilkan tugas dari kelas yang sudah Anda ikuti agar tidak tercampur dengan kelas lain.</p>
  </div>
</div>

<div class="filter-bar">
  <select id="student-asg-class-filter" class="form-control filter-select" aria-label="Filter berdasarkan kelas">
    <option value="">Semua Kelas Saya</option>
  </select>
  <select id="student-asg-status-filter" class="form-control filter-select" aria-label="Filter berdasarkan status">
    <option value="">Semua Status</option>
    <option value="not_started">Belum dikerjakan</option>
    <option value="in_progress">Sedang dikerjakan</option>
    <option value="submitted">Sudah dikumpulkan</option>
    <option value="late">Terlambat</option>
    <option value="graded">Sudah dinilai</option>
  </select>
</div>

<div class="card" id="student-assignments-list">
  <div class="loading-state"><span class="spinner"></span> Memuat daftar tugas...</div>
</div>
@endsection
