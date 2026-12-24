@extends('layouts.teacher', [
  'activeMenu' => 'submissions',
  'pageTitle' => 'Review & Penilaian',
  'pageSubtitle' => 'Periksa kode hasil praktik siswa dan kirim nilai secara realtime'
])

@section('title', 'Review Pengumpulan — Guru')
@section('page_id', 'teacher-submission-review')

@section('content')
@include('components.breadcrumb', ['items' => [
  ['label' => 'Dashboard', 'url' => url('/teacher/dashboard')],
  ['label' => 'Pengumpulan Siswa', 'url' => url('/teacher/submissions')],
  ['label' => 'Review & Penilaian']
]])

<div id="teacher-review-root">
  <div class="loading-state"><span class="spinner"></span> Memuat pekerjaan siswa...</div>
</div>
@endsection
