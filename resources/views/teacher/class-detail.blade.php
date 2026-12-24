@extends('layouts.teacher', [
  'activeMenu' => 'classes',
  'pageTitle' => 'Detail Kelas',
  'pageSubtitle' => 'Link undangan unik, materi, tugas, dan pengumuman kelas'
])

@section('title', 'Detail Kelas — Guru')
@section('page_id', 'teacher-class-detail')

@section('content')
@include('components.breadcrumb', ['items' => [
  ['label' => 'Dashboard', 'url' => url('/teacher/dashboard')],
  ['label' => 'Kelola Kelas', 'url' => url('/teacher/classes')],
  ['label' => 'Detail Kelas']
]])

<div id="teacher-class-detail-root">
  <div class="loading-state"><span class="spinner"></span> Memuat informasi kelas...</div>
</div>
@endsection
