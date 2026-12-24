@extends('layouts.student', [
  'activeMenu' => 'classes',
  'pageTitle' => 'Kelas Saya',
  'pageSubtitle' => 'Daftar kelas mata pelajaran yang sudah Anda ikuti'
])

@section('title', 'Kelas Saya')
@section('page_id', 'student-classes')

@section('content')
@include('components.breadcrumb', ['items' => [
  ['label' => 'Dashboard', 'url' => url('/student/dashboard')],
  ['label' => 'Kelas Saya']
]])

<div class="page-header">
  <div class="page-header-text">
    <h1>Kelas Saya</h1>
    <p>Materi dan tugas dipisahkan secara ketat sesuai kelas masing-masing agar tidak tercampur.</p>
  </div>
  <div class="page-header-actions">
    <a href="{{ url('/student/class-join') }}" class="btn btn-primary">
      <i data-lucide="user-plus"></i> Gabung Kelas Baru
    </a>
  </div>
</div>

<div class="filter-bar">
  <div class="input-with-icon input-icon-left filter-search">
    <span class="input-leading-icon"><i data-lucide="search"></i></span>
    <input type="search" id="student-class-search" class="form-control" placeholder="Cari nama kelas, mata pelajaran, atau guru..." aria-label="Cari kelas">
  </div>
</div>

<div class="grid grid-3" id="student-classes-list">
  <div class="loading-state" style="grid-column: 1 / -1;"><span class="spinner"></span> Memuat daftar kelas...</div>
</div>
@endsection
