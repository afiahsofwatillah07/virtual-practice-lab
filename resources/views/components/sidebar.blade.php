@php
  $sidebarRole = $role ?? (auth()->user()?->role ?? 'student');
  $active = $activeMenu ?? '';
  $currentUser = auth()->user();
  $userMeta = $currentUser
    ? ($currentUser->isTeacher() ? ($currentUser->specialty ?: 'Guru RPL') : ($currentUser->grade_level ?: 'Siswa SMK RPL'))
    : '';
@endphp

<aside class="app-sidebar" id="app-sidebar" aria-label="Navigasi Utama">
  <div class="sidebar-brand">
    <span class="brand-mark {{ $sidebarRole === 'teacher' ? 'brand-mark--teacher' : '' }}" aria-hidden="true">
      <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
        <polyline points="16 18 22 12 16 6"/>
        <polyline points="8 6 2 12 8 18"/>
      </svg>
    </span>
    <div class="brand-text">
      <span class="brand-name">Virtual Practice Lab</span>
      <span class="brand-role">{{ $sidebarRole === 'teacher' ? 'Portal Guru RPL' : 'Portal Siswa RPL' }}</span>
    </div>
    <button type="button" class="sidebar-close-btn" id="sidebar-close-btn" aria-label="Tutup menu navigasi">
      <i data-lucide="x"></i>
    </button>
  </div>

  <nav class="sidebar-nav">
    @if($sidebarRole === 'student')
      <div>
        <div class="sidebar-group-title">Belajar</div>
        <ul class="sidebar-menu">
          <li>
            <a href="{{ route('student.dashboard') }}" class="sidebar-link {{ $active === 'dashboard' ? 'is-active' : '' }}">
              <i data-lucide="layout-dashboard"></i><span>Dashboard</span>
            </a>
          </li>
          <li>
            <a href="{{ route('student.classes') }}" class="sidebar-link {{ $active === 'classes' ? 'is-active' : '' }}">
              <i data-lucide="school"></i><span>Kelas Saya</span>
            </a>
          </li>
          <li>
            <a href="{{ route('student.class-join') }}" class="sidebar-link {{ $active === 'class-join' ? 'is-active' : '' }}">
              <i data-lucide="user-plus"></i><span>Gabung Kelas</span>
            </a>
          </li>
          <li>
            <a href="{{ route('student.materials') }}" class="sidebar-link {{ $active === 'materials' ? 'is-active' : '' }}">
              <i data-lucide="book-open"></i><span>Materi</span>
            </a>
          </li>
        </ul>
      </div>

      <div>
        <div class="sidebar-group-title">Praktik &amp; Tugas</div>
        <ul class="sidebar-menu">
          <li>
            <a href="{{ route('student.practice') }}" class="sidebar-link {{ $active === 'practice' ? 'is-active' : '' }}">
              <i data-lucide="code-2"></i><span>Virtual Lab</span>
              <span class="sidebar-badge sidebar-badge--info">Lab</span>
            </a>
          </li>
          <li>
            <a href="{{ route('student.assignments') }}" class="sidebar-link {{ $active === 'assignments' ? 'is-active' : '' }}">
              <i data-lucide="clipboard-list"></i><span>Tugas</span>
            </a>
          </li>
          <li>
            <a href="{{ route('student.grades') }}" class="sidebar-link {{ $active === 'grades' ? 'is-active' : '' }}">
              <i data-lucide="bar-chart-3"></i><span>Nilai &amp; Progres</span>
            </a>
          </li>
        </ul>
      </div>

      <div>
        <div class="sidebar-group-title">Akun</div>
        <ul class="sidebar-menu">
          <li>
            <a href="{{ route('student.profile') }}" class="sidebar-link {{ $active === 'profile' ? 'is-active' : '' }}">
              <i data-lucide="user"></i><span>Profil Saya</span>
            </a>
          </li>
        </ul>
      </div>
    @else
      <div>
        <div class="sidebar-group-title">Manajemen</div>
        <ul class="sidebar-menu">
          <li>
            <a href="{{ route('teacher.dashboard') }}" class="sidebar-link {{ $active === 'dashboard' ? 'is-active' : '' }}">
              <i data-lucide="layout-dashboard"></i><span>Dashboard</span>
            </a>
          </li>
          <li>
            <a href="{{ route('teacher.classes') }}" class="sidebar-link {{ $active === 'classes' ? 'is-active' : '' }}">
              <i data-lucide="school"></i><span>Kelola Kelas</span>
            </a>
          </li>
          <li>
            <a href="{{ route('teacher.materials') }}" class="sidebar-link {{ $active === 'materials' ? 'is-active' : '' }}">
              <i data-lucide="book-open"></i><span>Materi</span>
            </a>
          </li>
        </ul>
      </div>

      <div>
        <div class="sidebar-group-title">Evaluasi</div>
        <ul class="sidebar-menu">
          <li>
            <a href="{{ route('teacher.assignments') }}" class="sidebar-link {{ $active === 'assignments' ? 'is-active' : '' }}">
              <i data-lucide="clipboard-list"></i><span>Tugas Praktik</span>
            </a>
          </li>
          <li>
            <a href="{{ route('teacher.submissions') }}" class="sidebar-link {{ $active === 'submissions' ? 'is-active' : '' }}">
              <i data-lucide="inbox"></i><span>Pengumpulan</span>
            </a>
          </li>
          <li>
            <a href="{{ route('teacher.grades') }}" class="sidebar-link {{ $active === 'grades' ? 'is-active' : '' }}">
              <i data-lucide="award"></i><span>Rekap Nilai</span>
            </a>
          </li>
        </ul>
      </div>

      <div>
        <div class="sidebar-group-title">Akun</div>
        <ul class="sidebar-menu">
          <li>
            <a href="{{ route('teacher.profile') }}" class="sidebar-link {{ $active === 'profile' ? 'is-active' : '' }}">
              <i data-lucide="user"></i><span>Profil Guru</span>
            </a>
          </li>
        </ul>
      </div>
    @endif
  </nav>

  <div class="sidebar-footer">
    @if($currentUser)
      <a href="{{ route($sidebarRole === 'teacher' ? 'teacher.profile' : 'student.profile') }}" class="sidebar-user-card">
        <span class="avatar {{ $sidebarRole === 'teacher' ? 'avatar--teacher' : '' }}" data-user-initials>{{ $currentUser->initials }}</span>
        <div class="sidebar-user-info">
          <div class="sidebar-user-name" data-user-name>{{ $currentUser->name }}</div>
          <div class="sidebar-user-meta" data-user-meta>{{ $userMeta }}</div>
        </div>
      </a>
    @endif

    <button type="button" class="sidebar-link" style="width:100%; background:transparent; border:none;" data-action="logout">
      <i data-lucide="log-out"></i>
      <span>Keluar dari Akun</span>
    </button>
  </div>
</aside>
