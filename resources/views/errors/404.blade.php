@extends('layouts.app')

@section('title', '404 — Halaman Tidak Ditemukan')
@section('body')
<main id="main-content" class="error-page">
  <div class="error-card">
    <div class="error-code">404</div>
    <h1 class="error-title">Halaman Tidak Ditemukan</h1>
    <p class="error-desc">Maaf, halaman atau tautan yang Anda tuju tidak tersedia atau telah dipindahkan.</p>
    <div class="row-wrap" style="justify-content:center;">
      <a href="{{ url('/student/dashboard') }}" class="btn btn-primary"><i data-lucide="home"></i> Dashboard Siswa</a>
      <a href="{{ url('/teacher/dashboard') }}" class="btn btn-outline"><i data-lucide="layout-dashboard"></i> Dashboard Guru</a>
    </div>
  </div>
</main>
@endsection
