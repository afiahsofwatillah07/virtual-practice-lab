@extends('layouts.teacher', [
  'activeMenu' => 'profile',
  'pageTitle' => 'Profil Guru',
  'pageSubtitle' => 'Kelola informasi identitas, keahlian, dan keamanan akun'
])

@section('title', 'Profil Guru')
@section('page_id', 'teacher-profile')

@section('content')
@include('components.breadcrumb', ['items' => [
  ['label' => 'Dashboard', 'url' => route('teacher.dashboard')],
  ['label' => 'Profil Guru']
]])

<div class="stack-lg">
  <div class="card">
    <div class="profile-banner profile-banner--teacher">
      <span class="avatar avatar--lg avatar--teacher" data-user-initials>{{ auth()->user()->initials }}</span>
      <div>
        <h1 data-user-name>{{ auth()->user()->name }}</h1>
        <p data-user-email>{{ auth()->user()->email }}</p>
        <div class="row-wrap mt-2">
          <span class="badge badge-secondary"><i data-lucide="briefcase"></i> Guru Produktif RPL</span>
          <span class="badge badge-neutral" data-user-meta>{{ auth()->user()->specialty ?: 'Rekayasa Perangkat Lunak' }}</span>
        </div>
      </div>
    </div>

    <div class="card-body">
      <form id="teacher-profile-form" class="form-grid" novalidate>
        <div class="form-group">
          <label class="form-label" for="t-prof-name">Nama Lengkap <span class="form-required">*</span></label>
          <input id="t-prof-name" name="name" type="text" class="form-control" value="{{ auth()->user()->name }}" required>
          <span class="form-error" data-error-for="name"></span>
        </div>
        <div class="form-group">
          <label class="form-label" for="t-prof-email">Email</label>
          <input id="t-prof-email" name="email" type="email" class="form-control" value="{{ auth()->user()->email }}" readonly style="background: var(--color-bg-subtle);">
        </div>
        <div class="form-group">
          <label class="form-label" for="t-prof-nip">NIP</label>
          <input id="t-prof-nip" name="nip" type="text" class="form-control" value="{{ auth()->user()->nip }}" placeholder="Opsional">
        </div>
        <div class="form-group">
          <label class="form-label" for="t-prof-spec">Bidang Keahlian / Mapel Utama</label>
          <input id="t-prof-spec" name="specialty" type="text" class="form-control" value="{{ auth()->user()->specialty }}">
        </div>
        <div class="form-group form-group--full">
          <label class="form-label" for="t-prof-phone">No. HP</label>
          <input id="t-prof-phone" name="phone" type="tel" class="form-control" value="{{ auth()->user()->phone }}">
        </div>
        <div class="form-group form-group--full">
          <label class="form-label" for="t-prof-bio">Bio Singkat</label>
          <textarea id="t-prof-bio" name="bio" class="form-control" rows="3">{{ auth()->user()->bio }}</textarea>
        </div>
        <div class="form-group--full" style="display:flex; justify-content:flex-end;">
          <button type="submit" class="btn btn-secondary">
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
          <label class="form-label" for="t-cp-current">Kata Sandi Saat Ini <span class="form-required">*</span></label>
          <input id="t-cp-current" name="current_password" type="password" class="form-control" required autocomplete="current-password">
          <span class="form-error" data-error-for="current_password"></span>
        </div>
        <div class="form-group">
          <label class="form-label" for="t-cp-new">Kata Sandi Baru <span class="form-required">*</span></label>
          <input id="t-cp-new" name="password" type="password" class="form-control" placeholder="Minimal 8 karakter" required autocomplete="new-password">
          <span class="form-error" data-error-for="password"></span>
        </div>
        <div class="form-group">
          <label class="form-label" for="t-cp-confirm">Konfirmasi Kata Sandi Baru <span class="form-required">*</span></label>
          <input id="t-cp-confirm" name="password_confirmation" type="password" class="form-control" required autocomplete="new-password">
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
