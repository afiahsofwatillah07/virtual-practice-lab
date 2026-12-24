@extends('layouts.teacher', [
  'activeMenu' => 'assignments',
  'pageTitle' => 'Detail Tugas',
  'pageSubtitle' => 'Instruksi tugas dan daftar pengumpulan siswa'
])

@section('title', 'Detail Tugas — Guru')
@section('page_id', 'teacher-assignment-detail')

@section('content')
@include('components.breadcrumb', ['items' => [
  ['label' => 'Dashboard', 'url' => url('/teacher/dashboard')],
  ['label' => 'Tugas Praktik', 'url' => url('/teacher/assignments')],
  ['label' => 'Detail Tugas']
]])

<div id="teacher-assignment-detail-root">
  <div class="loading-state"><span class="spinner"></span> Memuat detail tugas...</div>
</div>
@endsection
