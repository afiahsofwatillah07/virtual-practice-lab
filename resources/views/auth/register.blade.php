@extends('layouts.auth')

@section('title', 'Registrasi Siswa')
@section('page_id', 'auth-register')

@section('auth_content')
<div class="auth-card-header">
  <h2 class="auth-card-title">Daftar Akun Siswa</h2>
  <p class="auth-card-subtitle">Buat akun siswa SMK RPL untuk mengakses kelas, materi, dan Virtual Practice Lab.</p>
</div>

<div class="alert alert-info mb-4" style="font-size: 0.78rem; padding: 10px 12px;" role="note">
  <i data-lucide="shield-check"></i>
  <div class="alert-content">
    Registrasi publik hanya membuat akun dengan peran <strong>Siswa</strong>. Akun guru dikelola secara terpisah oleh administrator sekolah.
  </div>
</div>

<form id="register-form" class="auth-form" novalidate>
  @csrf
  <div class="form-group">
    <label class="form-label" for="reg-name">Nama Lengkap <span class="form-required">*</span></label>
    <input id="reg-name" name="name" type="text" class="form-control" placeholder="Masukkan nama lengkap" autocomplete="name" required>
    <span class="form-error" data-error-for="name"></span>
  </div>

  <div class="form-group">
    <label class="form-label" for="reg-email">Email <span class="form-required">*</span></label>
    <input id="reg-email" name="email" type="email" class="form-control" placeholder="nama@sekolah.sch.id" autocomplete="email" required>
    <span class="form-error" data-error-for="email"></span>
  </div>

  <div class="form-group">
    <label class="form-label" for="reg-grade">Kelas Saat Ini</label>
    <select id="reg-grade" name="gradeLevel" class="form-control">
      <option value="X RPL 1">X RPL 1</option>
      <option value="X RPL 2">X RPL 2</option>
      <option value="XI RPL 1">XI RPL 1</option>
      <option value="XI RPL 2">XI RPL 2</option>
      <option value="XII RPL 1">XII RPL 1</option>
      <option value="XII RPL 2">XII RPL 2</option>
    </select>
    <span class="form-error" data-error-for="gradeLevel"></span>
  </div>

  <div class="form-group">
    <label class="form-label" for="reg-password">Kata Sandi <span class="form-required">*</span></label>
    <div class="input-with-icon">
      <input id="reg-password" name="password" type="password" class="form-control" placeholder="Minimal 8 karakter" autocomplete="new-password" required>
      <button type="button" class="input-action-btn" data-toggle-password="reg-password" aria-label="Tampilkan kata sandi">
        <i data-lucide="eye"></i>
      </button>
    </div>
    <span class="form-error" data-error-for="password"></span>
  </div>

  <div class="form-group">
    <label class="form-label" for="reg-password-confirm">Konfirmasi Kata Sandi <span class="form-required">*</span></label>
    <div class="input-with-icon">
      <input id="reg-password-confirm" name="password_confirmation" type="password" class="form-control" placeholder="Ulangi kata sandi" autocomplete="new-password" required>
      <button type="button" class="input-action-btn" data-toggle-password="reg-password-confirm" aria-label="Tampilkan konfirmasi kata sandi">
        <i data-lucide="eye"></i>
      </button>
    </div>
    <span class="form-error" data-error-for="password_confirmation"></span>
  </div>

  <button type="submit" class="btn btn-primary btn-lg w-full mt-2">
    <i data-lucide="user-plus"></i> Buat Akun Siswa
  </button>
</form>

<p class="auth-footer-text">
  Sudah memiliki akun? <a href="{{ route('login') }}">Masuk di sini</a>
</p>
@endsection
