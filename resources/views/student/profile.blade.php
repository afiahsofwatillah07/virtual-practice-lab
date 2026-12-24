@extends('layouts.student', [
  'activeMenu' => 'profile',
  'pageTitle' => 'Profil Siswa',
  'pageSubtitle' => 'Kelola informasi identitas dan keamanan akun Anda'
])

@section('title', 'Profil Siswa')
@section('page_id', 'student-profile')

@section('content')
@include('components.breadcrumb', ['items' => [
  ['label' => 'Dashboard', 'url' => route('student.dashboard')],
  ['label' => 'Profil Saya']
]])

<div class="stack-lg">
  <div class="card">
    <div class="profile-banner">
      <span class="avatar avatar--lg" data-user-initials>{{ auth()->user()->initials }}</span>
      <div>
        <h1 data-user-name>{{ auth()->user()->name }}</h1>
        <p data-user-email>{{ auth()->user()->email }}</p>
        <div class="row-wrap mt-2">
          <span class="badge badge-primary"><i data-lucide="graduation-cap"></i> Siswa SMK RPL</span>
          <span class="badge badge-neutral" data-user-meta>{{ auth()->user()->grade_level ?: 'Belum diatur' }}</span>
        </div>
      </div>
    </div>

    <div class="card-body">
      <form id="student-profile-form" class="form-grid" novalidate>
        <div class="form-group">
          <label class="form-label" for="prof-name">Nama Lengkap <span class="form-required">*</span></label>
          <input id="prof-name" name="name" type="text" class="form-control" value="{{ auth()->user()->name }}" required>
          <span class="form-error" data-error-for="name"></span>
        </div>
        <div class="form-group">
          <label class="form-label" for="prof-email">Email</label>
          <input id="prof-email" name="email" type="email" class="form-control" value="{{ auth()->user()->email }}" readonly style="background: var(--color-bg-subtle);">
        </div>
        <div class="form-group">
          <label class="form-label" for="prof-nis">NIS</label>
          <input id="prof-nis" name="nis" type="text" class="form-control" value="{{ auth()->user()->nis }}" placeholder="Nomor Induk Siswa">
        </div>
        <div class="form-group">
          <label class="form-label" for="prof-grade">Kelas</label>
          <select id="prof-grade" name="gradeLevel" class="form-control">
            @foreach(['X RPL 1','X RPL 2','XI RPL 1','XI RPL 2','XII RPL 1','XII RPL 2'] as $lvl)
              <option value="{{ $lvl }}" {{ auth()->user()->grade_level === $lvl ? 'selected' : '' }}>{{ $lvl }}</option>
            @endforeach
          </select>
        </div>
        <div class="form-group form-group--full">
          <label class="form-label" for="prof-phone">No. HP</label>
          <input id="prof-phone" name="phone" type="tel" class="form-control" value="{{ auth()->user()->phone }}" placeholder="08xx-xxxx-xxxx">
        </div>
        <div class="form-group form-group--full">
          <label class="form-label" for="prof-bio">Bio Singkat</label>
          <textarea id="prof-bio" name="bio" class="form-control" rows="3">{{ auth()->user()->bio }}</textarea>
        </div>
        <div class="form-group--full" style="display:flex; justify-content:flex-end;">
          <button type="submit" class="btn btn-primary">
            <i data-lucide="save"></i> Simpan Perubahan Profil
          </button>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-header"><span class="card-title"><i data-lucide="lock"></i> Ubah Kata Sandi</span></div>
    <div class="card-body">
      <form id="change-password-form" class="form-grid" novalidate>
        <div class="form-group form-group--full">
          <label class="form-label" for="cp-current">Kata Sandi Saat Ini <span class="form-required">*</span></label>
          <input id="cp-current" name="current_password" type="password" class="form-control" required autocomplete="current-password">
          <span class="form-error" data-error-for="current_password"></span>
        </div>
        <div class="form-group">
          <label class="form-label" for="cp-new">Kata Sandi Baru <span class="form-required">*</span></label>
          <input id="cp-new" name="password" type="password" class="form-control" placeholder="Minimal 8 karakter" required autocomplete="new-password">
          <span class="form-error" data-error-for="password"></span>
        </div>
        <div class="form-group">
          <label class="form-label" for="cp-confirm">Konfirmasi Kata Sandi Baru <span class="form-required">*</span></label>
          <input id="cp-confirm" name="password_confirmation" type="password" class="form-control" required autocomplete="new-password">
          <span class="form-error" data-error-for="password_confirmation"></span>
        </div>
        <div class="form-group--full" style="display:flex; justify-content:flex-end;">
          <button type="submit" class="btn btn-outline"><i data-lucide="key-round"></i> Perbarui Kata Sandi</button>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection
