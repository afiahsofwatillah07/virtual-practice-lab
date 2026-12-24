@extends('layouts.app')

@section('body_class', 'app-body--student')
@section('layout_role', 'student')

@section('body')
<div class="app-shell app-shell--student">
  @include('components.sidebar', ['role' => 'student', 'activeMenu' => $activeMenu ?? ''])

  <div class="sidebar-backdrop" id="sidebar-backdrop" aria-hidden="true"></div>

  <div class="app-main">
    @include('components.topbar', [
      'role' => 'student',
      'pageTitle' => $pageTitle ?? 'Dashboard Siswa',
      'pageSubtitle' => $pageSubtitle ?? 'Virtual Practice Lab — Ruang Belajar Siswa SMK RPL'
    ])

    <main id="main-content" class="app-content @yield('content_modifier', '')">
      @yield('content')
    </main>

    <footer class="app-footer">
      <span>&copy; 2026 Virtual Practice Lab — Platform Edukasi &amp; Praktik Mandiri SMK RPL.</span>
      <span>Portal Siswa</span>
    </footer>
  </div>
</div>
@endsection
