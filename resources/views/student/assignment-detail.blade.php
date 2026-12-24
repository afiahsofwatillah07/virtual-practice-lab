@extends('layouts.student', [
  'activeMenu' => 'assignments',
  'pageTitle' => 'Detail Tugas',
  'pageSubtitle' => 'Baca instruksi, kerjakan, dan kirimkan hasil praktik Anda'
])

@section('title', 'Detail Tugas')
@section('page_id', 'student-assignment-detail')

@section('content')
@include('components.breadcrumb', ['items' => [
  ['label' => 'Dashboard', 'url' => url('/student/dashboard')],
  ['label' => 'Tugas', 'url' => url('/student/assignments')],
  ['label' => 'Detail Tugas']
]])

<div id="student-assignment-detail-root">
  <div class="loading-state"><span class="spinner"></span> Memuat detail tugas...</div>
</div>
@endsection
