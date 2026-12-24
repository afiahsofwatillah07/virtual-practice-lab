@extends('layouts.app')

@section('title', '419 — Sesi Kedaluwarsa')
@section('body')
<main id="main-content" class="error-page">
  <div class="error-card">
    <div class="error-code" style="color: var(--color-warning);">419</div>
    <h1 class="error-title">Sesi Halaman Kedaluwarsa</h1>
    <p class="error-desc">Token keamanan (CSRF) atau sesi Anda telah berakhir. Silakan muat ulang halaman dan coba kembali.</p>
    <div class="row-wrap" style="justify-content:center;">
      <button type="button" class="btn btn-primary" onclick="window.location.reload()"><i data-lucide="refresh-cw"></i> Muat Ulang</button>
      <a href="{{ route('login') }}" class="btn btn-outline"><i data-lucide="log-in"></i> Halaman Masuk</a>
    </div>
  </div>
</main>
@endsection
