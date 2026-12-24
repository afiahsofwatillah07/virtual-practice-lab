@extends('layouts.app')

@section('title', '422 — Data Tidak Valid')
@section('body')
<main id="main-content" class="error-page">
  <div class="error-card">
    <div class="error-code" style="color: var(--color-danger);">422</div>
    <h1 class="error-title">Data Tidak Dapat Diproses</h1>
    <p class="error-desc">Beberapa informasi yang dikirimkan belum sesuai format atau melengkapi ketentuan validasi server. Silakan periksa kembali formulir Anda.</p>
    <div class="row-wrap" style="justify-content:center;">
      <button type="button" class="btn btn-primary" data-go-back="{{ url('/') }}"><i data-lucide="arrow-left"></i> Kembali</button>
    </div>
  </div>
</main>
@endsection
