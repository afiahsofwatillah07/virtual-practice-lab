@extends('layouts.student', [
  'activeMenu' => 'classes',
  'pageTitle' => 'Detail Kelas',
  'pageSubtitle' => 'Materi, tugas, dan pengumuman khusus kelas ini'
])

@section('title', 'Detail Kelas')
@section('page_id', 'student-class-detail')

@section('content')
@include('components.breadcrumb', ['items' => [
  ['label' => 'Dashboard', 'url' => url('/student/dashboard')],
  ['label' => 'Kelas Saya', 'url' => url('/student/classes')],
  ['label' => 'Detail Kelas']
]])

<div id="student-class-detail-root">
  <div class="loading-state"><span class="spinner"></span> Memuat detail kelas...</div>
</div>
@endsection
