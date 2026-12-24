@extends('layouts.app')

@section('body_class', 'app-body--teacher')
@section('layout_role', 'teacher')

@section('body')
<div class="app-shell app-shell--teacher">
  @include('components.sidebar', ['role' => 'teacher', 'activeMenu' => $activeMenu ?? ''])

  <div class="sidebar-backdrop" id="sidebar-backdrop" aria-hidden="true"></div>

  <div class="app-main">
    @include('components.topbar', [
      'role' => 'teacher',
      'pageTitle' => $pageTitle ?? 'Dashboard Guru',
      'pageSubtitle' => $pageSubtitle ?? 'Virtual Practice Lab — Panel Manajemen Kelas & Penilaian'
    ])

    <main id="main-content" class="app-content @yield('content_modifier', '')">
      @yield('content')
    </main>

    <footer class="app-footer">
      <span>&copy; 2026 Virtual Practice Lab — Panel Guru Rekayasa Perangkat Lunak.</span>
      <span>Portal Guru</span>
    </footer>
  </div>
</div>
@endsection
