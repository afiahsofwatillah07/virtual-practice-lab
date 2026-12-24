@extends('layouts.app')

@section('body_class', 'auth-body')
@section('layout_role', 'guest')

@section('body')
<div class="auth-layout">
  <aside class="auth-showcase" aria-label="Informasi Aplikasi Virtual Practice Lab">
    <div class="auth-showcase-inner">
      <a href="{{ route('login') }}" class="auth-brand">
        <span class="brand-mark" aria-hidden="true">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>
        </span>
        <div>
          <div class="auth-brand-name">Virtual Practice Lab</div>
          <div class="auth-brand-sub">Laboratorium Praktik Mandiri SMK RPL</div>
        </div>
      </a>

      <div class="auth-hero-copy">
        <span class="auth-hero-badge">
          <i data-lucide="sparkles"></i> Sarana Alternatif Praktik Mandiri
        </span>
        <h1 class="auth-hero-title">Belajar dan Praktik Kode Kapan Saja dari HP atau Komputer.</h1>
        <p class="auth-hero-desc">
          Platform edukasi interaktif untuk membantu siswa SMK jurusan Rekayasa Perangkat Lunak mencoba latihan praktik secara langsung tanpa harus menunggu giliran komputer laboratorium.
        </p>

        <ul class="auth-feature-list">
          <li class="auth-feature-item">
            <span class="auth-feature-icon"><i data-lucide="code-2"></i></span>
            <div>
              <div class="auth-feature-title">Virtual Practice Lab HTML, CSS &amp; JS</div>
              <div class="auth-feature-desc">Editor kode dengan preview sandbox aman dan penyimpanan langsung ke database.</div>
            </div>
          </li>
          <li class="auth-feature-item">
            <span class="auth-feature-icon"><i data-lucide="users"></i></span>
            <div>
              <div class="auth-feature-title">Sistem Kelas &amp; Link Undangan Unik</div>
              <div class="auth-feature-desc">Materi dan tugas terpisah per kelas dengan mekanisme konfirmasi bergabung.</div>
            </div>
          </li>
          <li class="auth-feature-item">
            <span class="auth-feature-icon"><i data-lucide="award"></i></span>
            <div>
              <div class="auth-feature-title">Penilaian, Feedback &amp; Notifikasi</div>
              <div class="auth-feature-desc">Seluruh nilai, riwayat revisi, dan notifikasi tersimpan rapi di server sekolah.</div>
            </div>
          </li>
        </ul>
      </div>
    </div>

    <div class="auth-showcase-footer">
      Virtual Practice Lab mendukung kegiatan belajar mandiri dan bukan pengganti penuh fasilitas laboratorium perangkat khusus.
    </div>
  </aside>

  <main id="main-content" class="auth-panel">
    <div class="auth-card">
      <div class="auth-card-brand-mobile">
        <span class="brand-mark" aria-hidden="true">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>
        </span>
        <div>
          <div class="brand-name">Virtual Practice Lab</div>
          <div class="brand-role">SMK RPL</div>
        </div>
      </div>

      @yield('auth_content')
    </div>
  </main>
</div>
@endsection
