@extends('layouts.auth')

@section('title', 'Masuk')
@section('page_id', 'auth-login')

@section('auth_content')
<div class="auth-card-header">
  <h2 class="auth-card-title">Masuk ke Akun</h2>
  <p class="auth-card-subtitle">Gunakan email dan kata sandi akun siswa atau guru Anda yang terdaftar.</p>
</div>

<form id="login-form" class="auth-form" novalidate>
  @csrf
  <div class="form-group">
    <label class="form-label" for="login-identifier">Alamat Email <span class="form-required">*</span></label>
    <div class="input-with-icon input-icon-left">
      <span class="input-leading-icon"><i data-lucide="mail"></i></span>
      <input id="login-identifier" name="identifier" type="email" class="form-control" placeholder="nama@sekolah.sch.id" autocomplete="email" required>
    </div>
    <span class="form-error" data-error-for="identifier"></span>
  </div>

  <div class="form-group">
    <label class="form-label" for="login-password">Kata Sandi <span class="form-required">*</span></label>
    <div class="input-with-icon input-icon-left">
      <span class="input-leading-icon"><i data-lucide="lock"></i></span>
      <input id="login-password" name="password" type="password" class="form-control" placeholder="Masukkan kata sandi" autocomplete="current-password" required>
      <button type="button" class="input-action-btn" data-toggle-password="login-password" aria-label="Tampilkan kata sandi">
        <i data-lucide="eye"></i>
      </button>
    </div>
    <span class="form-error" data-error-for="password"></span>
  </div>

  <div class="auth-meta-row">
    <label class="form-check">
      <input type="checkbox" name="remember">
      <span>Ingat saya</span>
    </label>
    <a href="{{ route('password.request') }}" style="font-size: 0.8125rem; font-weight: 600;">Lupa kata sandi?</a>
  </div>

  <button type="submit" class="btn btn-primary btn-lg w-full">
    <i data-lucide="log-in"></i> Masuk
  </button>
</form>

<p class="auth-footer-text">
  Belum memiliki akun siswa? <a href="{{ route('register') }}">Daftar sekarang</a>
</p>
@endsection
