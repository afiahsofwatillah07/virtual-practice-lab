<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">

  <title>@yield('title', 'Virtual Practice Lab') — Platform Praktik Virtual SMK RPL</title>
  <meta name="description" content="Virtual Practice Lab adalah platform pembelajaran dan laboratorium praktik interaktif berbasis web untuk siswa dan guru SMK jurusan Rekayasa Perangkat Lunak.">

  {{-- Typography --}}
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

  {{-- Design System & CSS --}}
  <link rel="stylesheet" href="{{ asset('css/variables.css') }}">
  <link rel="stylesheet" href="{{ asset('css/app.css') }}">
  <link rel="stylesheet" href="{{ asset('css/components.css') }}">
  <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
  <link rel="stylesheet" href="{{ asset('css/student.css') }}">
  <link rel="stylesheet" href="{{ asset('css/teacher.css') }}">
  <link rel="stylesheet" href="{{ asset('css/practice.css') }}">
  <link rel="stylesheet" href="{{ asset('css/responsive.css') }}">

  @stack('styles')

  @php
    $authUserData = auth()->check() ? [
      'id' => auth()->user()->id,
      'name' => auth()->user()->name,
      'email' => auth()->user()->email,
      'role' => auth()->user()->role,
      'initials' => auth()->user()->initials,
      'gradeLevel' => auth()->user()->grade_level,
      'nis' => auth()->user()->nis,
      'nip' => auth()->user()->nip,
      'specialty' => auth()->user()->specialty,
      'phone' => auth()->user()->phone,
      'bio' => auth()->user()->bio,
    ] : null;
  @endphp

  {{-- Konfigurasi Runtime Frontend (Terhubung Penuh ke Backend Laravel) --}}
  <script>
    window.VPL_CONFIG = {
      baseUrl: '/api/v1',
      realtimeDriver: 'polling',
      pollingIntervalMs: 10000
    };
    window.VPL_USER = @json($authUserData);
  </script>
</head>
<body class="@yield('body_class')" data-page="@yield('page_id', '')" data-layout-role="@yield('layout_role', '')">
  <a href="#main-content" class="skip-link">Lewati ke konten utama</a>

  @yield('body')

  @include('components.toast')

  {{-- Lucide Icons --}}
  <script src="https://unpkg.com/lucide@0.460.0/dist/umd/lucide.min.js" defer></script>

  {{-- Entry Point Vanilla JS ES Modules --}}
  <script type="module" src="{{ asset('js/app.js') }}"></script>

  @stack('scripts')
</body>
</html>
