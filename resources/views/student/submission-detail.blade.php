@extends('layouts.student', [
  'activeMenu' => 'assignments',
  'pageTitle' => 'Detail Pengumpulan',
  'pageSubtitle' => 'Riwayat jawaban yang telah dikumpulkan dan feedback guru'
])

@section('title', 'Detail Pengumpulan')
@section('page_id', 'student-submission-detail')

@section('content')
@include('components.breadcrumb', ['items' => [
  ['label' => 'Dashboard', 'url' => url('/student/dashboard')],
  ['label' => 'Tugas', 'url' => url('/student/assignments')],
  ['label' => 'Detail Pengumpulan']
]])

<div id="student-submission-detail-root">
  <div class="loading-state"><span class="spinner"></span> Memuat hasil pengumpulan...</div>
</div>
@endsection
