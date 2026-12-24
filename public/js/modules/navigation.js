/**
 * Navigation, Sidebar Drawer, Dropdown & Notification Module — Virtual Practice Lab
 * Seluruh data pengguna dan notifikasi berasal dari session & database Laravel.
 */

import { authService, getSessionUser } from '../services/authService.js';
import { gradeService } from '../services/gradeService.js';
import { escapeHtml, formatRelativeTime, refreshIcons } from './ui-helpers.js';
import { confirmDialog } from './modal.js';
import { toast } from './toast.js';
import { realtime } from './realtime.js';

export function initNavigation() {
  const sidebar = document.getElementById('app-sidebar');
  const backdrop = document.getElementById('sidebar-backdrop');
  const openBtn = document.getElementById('sidebar-open-btn');
  const closeBtn = document.getElementById('sidebar-close-btn');

  const closeSidebar = () => {
    if (!sidebar) return;
    sidebar.classList.remove('is-open');
    if (backdrop) backdrop.classList.remove('is-open');
    if (openBtn) openBtn.setAttribute('aria-expanded', 'false');
    document.body.style.overflow = '';
  };

  const openSidebar = () => {
    if (!sidebar) return;
    sidebar.classList.add('is-open');
    if (backdrop) backdrop.classList.add('is-open');
    if (openBtn) openBtn.setAttribute('aria-expanded', 'true');
    document.body.style.overflow = 'hidden';
  };

  if (openBtn) openBtn.addEventListener('click', openSidebar);
  if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
  if (backdrop) backdrop.addEventListener('click', closeSidebar);

  function closeAllDropdowns() {
    document.querySelectorAll('.dropdown-menu.is-open').forEach((menu) => menu.classList.remove('is-open'));
    document.querySelectorAll('[data-dropdown-toggle]').forEach((btn) => btn.setAttribute('aria-expanded', 'false'));
  }

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      closeSidebar();
      closeAllDropdowns();
    }
  });

  document.addEventListener('click', (event) => {
    const toggle = event.target.closest('[data-dropdown-toggle]');
    if (toggle) {
      event.preventDefault();
      event.stopPropagation();
      const targetId = toggle.getAttribute('data-dropdown-toggle');
      const menu = document.getElementById(targetId);
      if (!menu) return;
      const willOpen = !menu.classList.contains('is-open');
      closeAllDropdowns();
      if (willOpen) {
        menu.classList.add('is-open');
        toggle.setAttribute('aria-expanded', 'true');
      }
      return;
    }

    if (!event.target.closest('.dropdown-menu')) {
      closeAllDropdowns();
    }
  });

  // Real Laravel session logout
  document.addEventListener('click', async (event) => {
    const btn = event.target.closest('[data-action="logout"]');
    if (!btn) return;
    event.preventDefault();

    const ok = await confirmDialog({
      title: 'Keluar dari Aplikasi',
      message: 'Apakah Anda yakin ingin keluar dari akun Anda?',
      confirmText: 'Ya, Keluar',
      variant: 'danger',
    });
    if (!ok) return;

    const res = await authService.logout();
    if (!res.success) {
      toast.danger('Gagal Keluar', res.message);
      return;
    }

    window.location.href = res.data?.redirect || '/login';
  });

  if (getSessionUser()) {
    refreshNotifications();

    const markReadBtn = document.getElementById('notif-mark-read-btn');
    if (markReadBtn) {
      markReadBtn.addEventListener('click', async () => {
        const res = await gradeService.markAllRead();
        if (res.success) {
          await refreshNotifications();
          toast.info('Notifikasi dibaca', 'Semua notifikasi ditandai sudah dibaca.');
        } else {
          toast.danger('Gagal', res.message);
        }
      });
    }

    realtime.on('poll:tick', () => {
      refreshNotifications();
    });
  }
}

export function hydrateUserChrome() {
  const user = getSessionUser();
  if (!user) return;

  document.querySelectorAll('[data-user-name]').forEach((el) => {
    el.textContent = user.name;
  });
  document.querySelectorAll('[data-user-email]').forEach((el) => {
    el.textContent = user.email;
  });
  document.querySelectorAll('[data-user-initials]').forEach((el) => {
    el.textContent = user.initials || 'VP';
  });
  document.querySelectorAll('[data-user-meta]').forEach((el) => {
    el.textContent = user.role === 'teacher'
      ? user.specialty || 'Guru RPL'
      : user.gradeLevel || 'Siswa SMK RPL';
  });
}

let lastUnreadCount = null;

export async function refreshNotifications() {
  const listEl = document.getElementById('notif-list');
  const countEl = document.getElementById('notif-count');
  if (!listEl || !countEl || !getSessionUser()) return;

  const res = await gradeService.getNotifications();
  if (!res.success) {
    if (res.status === 401) {
      window.location.href = '/login';
    }
    return;
  }

  const items = Array.isArray(res.data) ? res.data : [];
  const unread = items.filter((n) => !n.read).length;

  if (lastUnreadCount !== null && unread > lastUnreadCount) {
    const newest = items.find((n) => !n.read);
    if (newest) {
      toast.info(newest.title, newest.message);
    }
  }
  lastUnreadCount = unread;

  countEl.textContent = unread > 9 ? '9+' : String(unread);
  countEl.hidden = unread === 0;

  if (!items.length) {
    listEl.innerHTML = '<div class="empty-state" style="padding: 24px;"><p class="empty-state-desc">Belum ada notifikasi.</p></div>';
    return;
  }

  listEl.innerHTML = items
    .slice(0, 10)
    .map(
      (item) => `
      <a href="${escapeHtml(item.link || '/student/dashboard')}" class="notif-item ${item.read ? '' : 'is-unread'}" data-notif-id="${escapeHtml(item.id)}" style="color: inherit;">
        <span class="notif-dot" aria-hidden="true"></span>
        <div class="notif-body">
          <div class="notif-title">${escapeHtml(item.title)}</div>
          <div class="notif-msg">${escapeHtml(item.message || '')}</div>
          <div class="notif-time">${escapeHtml(formatRelativeTime(item.createdAt))}</div>
        </div>
      </a>
    `
    )
    .join('');

  listEl.querySelectorAll('[data-notif-id]').forEach((el) => {
    el.addEventListener('click', async () => {
      const id = el.getAttribute('data-notif-id');
      if (id && el.classList.contains('is-unread')) {
        await gradeService.markRead(id);
      }
    });
  });

  refreshIcons();
}
