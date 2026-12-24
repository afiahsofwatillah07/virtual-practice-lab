@extends('layouts.app')

@section('title', '403 — Akses Ditolak')
@section('body')
<main id="main-content" class="error-page">
  <div class="error-card">
    <div class="error-code" style="color: var(--color-warning);">403</div>
    <h1 class="error-title">Akses Tidak Diizinkan</h1>
    <p class="error-desc">Anda tidak memiliki izin untuk membuka halaman ini. Pastikan Anda masuk menggunakan peran akun yang sesuai (Siswa atau Guru).</p>
    <div class="row-wrap" style="justify-content:center;">
      <a href="{{ url('/login') }}" class="btn btn-primary"><i data-lucide="log-in"></i> Halaman Masuk</a>
      <button type="button" class="btn btn-outline" data-go-back="{{ url('/student/dashboard') }}"><i data-lucide="arrow-left"></i> Kembali</button>
    </div>
  </div>
</main>
@endsection
