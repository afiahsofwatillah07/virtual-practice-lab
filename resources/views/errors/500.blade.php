@extends('layouts.app')

@section('title', '500 — Kesalahan Server')
@section('body')
<main id="main-content" class="error-page">
  <div class="error-card">
    <div class="error-code" style="color: var(--color-danger);">500</div>
    <h1 class="error-title">Terjadi Kesalahan Sistem</h1>
    <p class="error-desc">Sistem mengalami gangguan sementara saat memproses permintaan Anda. Silakan muat ulang halaman atau kembali ke beranda.</p>
    <div class="row-wrap" style="justify-content:center;">
      <button type="button" class="btn btn-primary" onclick="window.location.reload()"><i data-lucide="refresh-cw"></i> Muat Ulang</button>
      <a href="{{ url('/login') }}" class="btn btn-outline"><i data-lucide="arrow-left"></i> Kembali ke Masuk</a>
    </div>
  </div>
</main>
@endsection
