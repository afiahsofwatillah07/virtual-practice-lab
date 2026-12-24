@php
  $topbarRole = $role ?? (auth()->user()?->role ?? 'student');
  $currentUser = auth()->user();
@endphp

<header class="app-topbar">
  <div class="topbar-left">
    <button type="button" class="topbar-menu-btn" id="sidebar-open-btn" aria-label="Buka menu navigasi" aria-controls="app-sidebar" aria-expanded="false">
      <i data-lucide="menu"></i>
    </button>
    <div class="topbar-title-group">
      <div class="topbar-title">{{ $pageTitle ?? 'Virtual Practice Lab' }}</div>
      <div class="topbar-subtitle">{{ $pageSubtitle ?? 'SMK Rekayasa Perangkat Lunak' }}</div>
    </div>
  </div>

  <div class="topbar-right">
    {{-- Notification Dropdown --}}
    <div class="dropdown">
      <button type="button" class="topbar-icon-btn" data-dropdown-toggle="notif-dropdown-menu" aria-label="Notifikasi" aria-expanded="false">
        <i data-lucide="bell"></i>
        <span class="notif-count" id="notif-count" hidden>0</span>
      </button>
      <div class="dropdown-menu dropdown-menu--notif" id="notif-dropdown-menu" role="menu">
        <div class="dropdown-header">
          <strong style="font-size: 0.875rem;">Notifikasi</strong>
          <button type="button" class="btn btn-sm btn-ghost" id="notif-mark-read-btn">Tandai dibaca</button>
        </div>
        <div class="notif-list" id="notif-list">
          <div class="loading-state" style="padding: 20px;"><span class="spinner"></span></div>
        </div>
      </div>
    </div>

    {{-- User Menu Dropdown --}}
    @if($currentUser)
      <div class="dropdown">
        <button type="button" class="topbar-icon-btn" data-dropdown-toggle="user-dropdown-menu" aria-label="Menu akun" aria-expanded="false" style="width:auto; padding: 0 6px; gap: 6px;">
          <span class="avatar avatar--sm {{ $topbarRole === 'teacher' ? 'avatar--teacher' : '' }}" data-user-initials>{{ $currentUser->initials }}</span>
          <i data-lucide="chevron-down" style="width:15px; height:15px;"></i>
        </button>
        <div class="dropdown-menu" id="user-dropdown-menu" role="menu">
          <div style="padding: 8px 12px;">
            <div class="fw-600" data-user-name>{{ $currentUser->name }}</div>
            <div class="text-small text-muted" data-user-email>{{ $currentUser->email }}</div>
          </div>
          <div class="dropdown-divider"></div>
          <a href="{{ route($topbarRole === 'teacher' ? 'teacher.profile' : 'student.profile') }}" class="dropdown-item" role="menuitem">
            <i data-lucide="user"></i><span>Profil Saya</span>
          </a>
          <div class="dropdown-divider"></div>
          <button type="button" class="dropdown-item dropdown-item--danger" data-action="logout" role="menuitem">
            <i data-lucide="log-out"></i><span>Keluar</span>
          </button>
        </div>
      </div>
    @endif
  </div>
</header>
