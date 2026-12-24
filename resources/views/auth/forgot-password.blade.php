@extends('layouts.auth')

@section('title', 'Lupa Kata Sandi')
@section('page_id', 'auth-forgot-password')

@section('auth_content')
<div class="auth-card-header">
  <h2 class="auth-card-title">Lupa Kata Sandi</h2>
  <p class="auth-card-subtitle">Masukkan email terdaftar untuk menerima tautan pengaturan ulang kata sandi.</p>
</div>

<div id="forgot-feedback" class="alert alert-info mb-4" hidden role="status"></div>

<form id="forgot-password-form" class="auth-form" novalidate>
  @csrf
  <div class="form-group">
    <label class="form-label" for="forgot-email">Alamat Email <span class="form-required">*</span></label>
    <div class="input-with-icon input-icon-left">
      <span class="input-leading-icon"><i data-lucide="mail"></i></span>
      <input id="forgot-email" name="email" type="email" class="form-control" placeholder="nama@sekolah.sch.id" autocomplete="email" required>
    </div>
    <span class="form-error" data-error-for="email"></span>
  </div>

  <button type="submit" class="btn btn-primary btn-lg w-full">
    <i data-lucide="send"></i> Kirim Tautan Reset Password
  </button>
</form>

<p class="auth-footer-text">
  <a href="{{ route('login') }}" style="display:inline-flex; align-items:center; gap:6px;">
    <i data-lucide="arrow-left" style="width:15px; height:15px;"></i> Kembali ke halaman masuk
  </a>
</p>
@endsection
