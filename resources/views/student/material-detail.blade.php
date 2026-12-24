@extends('layouts.student', [
  'activeMenu' => 'materials',
  'pageTitle' => 'Baca Materi',
  'pageSubtitle' => 'Tampilan baca yang nyaman untuk HP maupun komputer'
])

@section('title', 'Detail Materi')
@section('page_id', 'student-material-detail')

@section('content')
@include('components.breadcrumb', ['items' => [
  ['label' => 'Dashboard', 'url' => url('/student/dashboard')],
  ['label' => 'Materi', 'url' => url('/student/materials')],
  ['label' => 'Baca Materi']
]])

<div id="student-material-detail-root">
  <div class="loading-state"><span class="spinner"></span> Memuat isi materi...</div>
</div>
@endsection
