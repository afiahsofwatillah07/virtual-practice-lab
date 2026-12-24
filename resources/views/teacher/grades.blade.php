@extends('layouts.teacher', [
  'activeMenu' => 'grades',
  'pageTitle' => 'Rekap Nilai Siswa',
  'pageSubtitle' => 'Ringkasan capaian nilai siswa berdasarkan kelas'
])

@section('title', 'Rekap Nilai — Guru')
@section('page_id', 'teacher-grades')

@section('content')
@include('components.breadcrumb', ['items' => [
  ['label' => 'Dashboard', 'url' => url('/teacher/dashboard')],
  ['label' => 'Rekap Nilai']
]])

<div class="page-header">
  <div class="page-header-text">
    <h1>Rekap Nilai Kelas</h1>
    <p>Pantau rata-rata nilai dan progres pengumpulan tugas setiap siswa.</p>
  </div>
  <div class="page-header-actions">
    <select id="teacher-grade-class-filter" class="form-control filter-select" aria-label="Pilih kelas rekap nilai">
      <option value="">Semua Kelas Saya</option>
    </select>
  </div>
</div>

<div class="card mb-6">
  <div class="card-header">
    <span class="card-title"><i data-lucide="bar-chart-3"></i> Perbandingan Rata-rata Nilai Siswa</span>
  </div>
  <div class="card-body" id="teacher-grades-chart"></div>
</div>

<div class="card" id="teacher-grades-table">
  <div class="loading-state"><span class="spinner"></span> Memuat rekap nilai...</div>
</div>
@endsection
