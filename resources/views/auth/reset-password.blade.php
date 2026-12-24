@extends('layouts.auth')

@section('title', 'Reset Kata Sandi')
@section('page_id', 'auth-reset-password')

@section('auth_content')
<div class="auth-card-header">
  <h2 class="auth-card-title">Buat Kata Sandi Baru</h2>
  <p class="auth-card-subtitle">Masukkan kata sandi baru minimal 8 karakter untuk akun Anda.</p>
</div>

<form id="reset-password-form" class="auth-form" novalidate>
  <input type="hidden" name="token" value="{{ $token ?? '' }}">

  <div class="form-group">
    <label class="form-label" for="reset-email">Alamat Email <span class="form-required">*</span></label>
    <input id="reset-email" name="email" type="email" class="form-control" value="{{ $email ?? '' }}" required autocomplete="email">
    <span class="form-error" data-error-for="email"></span>
  </div>

  <div class="form-group">
    <label class="form-label" for="reset-password">Kata Sandi Baru <span class="form-required">*</span></label>
    <div class="input-with-icon">
      <input id="reset-password" name="password" type="password" class="form-control" placeholder="Minimal 8 karakter" required autocomplete="new-password">
      <button type="button" class="input-action-btn" data-toggle-password="reset-password" aria-label="Tampilkan kata sandi">
        <i data-lucide="eye"></i>
      </button>
    </div>
    <span class="form-error" data-error-for="password"></span>
  </div>

  <div class="form-group">
    <label class="form-label" for="reset-password-confirm">Konfirmasi Kata Sandi Baru <span class="form-required">*</span></label>
    <div class="input-with-icon">
      <input id="reset-password-confirm" name="password_confirmation" type="password" class="form-control" placeholder="Ulangi kata sandi baru" required autocomplete="new-password">
      <button type="button" class="input-action-btn" data-toggle-password="reset-password-confirm" aria-label="Tampilkan konfirmasi kata sandi">
        <i data-lucide="eye"></i>
      </button>
    </div>
    <span class="form-error" data-error-for="password_confirmation"></span>
  </div>

  <button type="submit" class="btn btn-primary btn-lg w-full">
    <i data-lucide="key-round"></i> Simpan Kata Sandi Baru
  </button>
</form>

<p class="auth-footer-text">
  <a href="{{ route('login') }}">Kembali ke halaman masuk</a>
</p>
@endsection
