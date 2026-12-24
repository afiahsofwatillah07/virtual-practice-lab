/**
 * UI Helpers — Virtual Practice Lab
 * Utilitas bersama untuk escaping, formatting, badge status, tabs, dan ikon.
 */

export function escapeHtml(str = '') {
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

export function sanitizePreviewHtml(rawHtml = '') {
  return String(rawHtml)
    .replace(/<script\b[^>]*>[\s\S]*?<\/script>/gi, '')
    .replace(/\son\w+\s*=\s*(['"]).*?\1/gi, '')
    .replace(/\son\w+\s*=\s*[^\s>]+/gi, '');
}

export function isSafeHttpUrl(url = '') {
  try {
    const parsed = new URL(url, window.location.origin);
    return parsed.protocol === 'https:' || parsed.protocol === 'http:';
  } catch {
    return false;
  }
}

export function refreshIcons() {
  if (typeof window !== 'undefined' && window.lucide && typeof window.lucide.createIcons === 'function') {
    window.lucide.createIcons();
  }
}

export function getQueryParam(key, fallback = '') {
  const params = new URLSearchParams(window.location.search);
  return params.get(key) || fallback;
}

export function formatDate(isoString, includeTime = false) {
  if (!isoString) return '-';
  const date = new Date(isoString);
  if (Number.isNaN(date.getTime())) return '-';
  const opts = {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    ...(includeTime ? { hour: '2-digit', minute: '2-digit' } : {}),
  };
  return new Intl.DateTimeFormat('id-ID', opts).format(date);
}

export function formatRelativeTime(isoString) {
  if (!isoString) return '';
  const diffSec = Math.floor((Date.now() - new Date(isoString).getTime()) / 1000);
  if (diffSec < 60) return 'Baru saja';
  if (diffSec < 3600) return `${Math.floor(diffSec / 60)} menit lalu`;
  if (diffSec < 86400) return `${Math.floor(diffSec / 3600)} jam lalu`;
  if (diffSec < 604800) return `${Math.floor(diffSec / 86400)} hari lalu`;
  return formatDate(isoString);
}

/**
 * Badge status selalu memakai ikon + label teks + warna (bukan warna saja — aksesibilitas).
 */
export function renderStatusBadge(status) {
  const map = {
    not_started: { cls: 'badge-neutral', icon: 'circle', label: 'Belum dikerjakan' },
    in_progress: { cls: 'badge-info badge-primary', icon: 'clock', label: 'Sedang dikerjakan' },
    submitted: { cls: 'badge-primary', icon: 'send', label: 'Sudah dikumpulkan' },
    late: { cls: 'badge-danger', icon: 'alert-triangle', label: 'Terlambat' },
    graded: { cls: 'badge-success', icon: 'check-circle-2', label: 'Sudah dinilai' },
    active: { cls: 'badge-success', icon: 'check-circle-2', label: 'Aktif' },
    inactive: { cls: 'badge-neutral', icon: 'archive', label: 'Nonaktif' },
    published: { cls: 'badge-success', icon: 'globe', label: 'Terbit' },
    draft: { cls: 'badge-warning', icon: 'file-edit', label: 'Draft' },
  };
  const info = map[status] || { cls: 'badge-neutral', icon: 'info', label: status || '-' };
  return `<span class="badge ${info.cls}"><i data-lucide="${info.icon}"></i>${escapeHtml(info.label)}</span>`;
}

export function renderAssignmentTypeBadge(type) {
  const map = {
    practice: { cls: 'badge-primary', icon: 'code-2', label: 'Praktik Lab' },
    text: { cls: 'badge-secondary', icon: 'file-text', label: 'Jawaban Teks' },
    code_upload: { cls: 'badge-warning', icon: 'upload', label: 'File / Kode' },
  };
  const info = map[type] || { cls: 'badge-neutral', icon: 'clipboard', label: type || 'Tugas' };
  return `<span class="badge ${info.cls}"><i data-lucide="${info.icon}"></i>${escapeHtml(info.label)}</span>`;
}

/** Inisialisasi Tabs yang aksesibel */
export function initTabs() {
  document.addEventListener('click', (event) => {
    const btn = event.target.closest('[data-tab-target]');
    if (!btn) return;
    const container = btn.closest('[data-tabs]') || document;
    const targetId = btn.getAttribute('data-tab-target');

    container.querySelectorAll('[data-tab-target]').forEach((el) => {
      el.classList.remove('is-active');
      el.setAttribute('aria-selected', 'false');
    });
    btn.classList.add('is-active');
    btn.setAttribute('aria-selected', 'true');

    container.querySelectorAll('.tab-panel').forEach((panel) => {
      panel.classList.toggle('is-active', panel.id === targetId);
    });
  });
}

/** Toggle tampil/sembunyikan kata sandi */
export function initPasswordToggles() {
  document.addEventListener('click', (event) => {
    const btn = event.target.closest('[data-toggle-password]');
    if (!btn) return;
    const targetId = btn.getAttribute('data-toggle-password');
    const input = document.getElementById(targetId);
    if (!input) return;

    const isPassword = input.type === 'password';
    input.type = isPassword ? 'text' : 'password';
    btn.setAttribute('aria-label', isPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
    btn.innerHTML = `<i data-lucide="${isPassword ? 'eye-off' : 'eye'}"></i>`;
    refreshIcons();
  });
}

/** Salin teks ke clipboard dengan fallback textarea */
export async function copyToClipboard(text) {
  if (navigator.clipboard && window.isSecureContext) {
    try {
      await navigator.clipboard.writeText(text);
      return true;
    } catch {
      /* fallback below */
    }
  }
  const ta = document.createElement('textarea');
  ta.value = text;
  ta.style.position = 'fixed';
  ta.style.left = '-9999px';
  document.body.appendChild(ta);
  ta.select();
  let ok = false;
  try {
    ok = document.execCommand('copy');
  } catch {
    ok = false;
  }
  ta.remove();
  return ok;
}

/** Render grafik batang CSS sederhana untuk nilai & progres */
export function renderBarChart(container, items = []) {
  if (!container) return;
  if (!items.length) {
    container.innerHTML = '<div class="empty-state"><p class="empty-state-desc">Belum ada data nilai untuk ditampilkan dalam grafik.</p></div>';
    return;
  }
  container.innerHTML = `
    <div class="chart-bars" role="img" aria-label="Grafik ringkasan nilai">
      ${items
        .map((item) => {
          const pct = Math.max(0, Math.min(100, Number(item.percent) || 0));
          return `
            <div class="chart-bar-col" title="${escapeHtml(item.label)}: ${escapeHtml(item.valueText)}">
              <div class="chart-bar-value">${escapeHtml(item.valueText)}</div>
              <div class="chart-bar-track">
                <div class="chart-bar-fill" style="height: ${pct}%;"></div>
              </div>
              <div class="chart-bar-label">${escapeHtml(item.label)}</div>
            </div>
          `;
        })
        .join('')}
    </div>
  `;
}

/** Helper tombol kembali dengan fallback URL */
export function initBackButtons() {
  document.addEventListener('click', (event) => {
    const btn = event.target.closest('[data-go-back]');
    if (!btn) return;
    event.preventDefault();
    const fallback = btn.getAttribute('data-go-back') || '/';
    if (window.history.length > 1 && document.referrer.startsWith(window.location.origin)) {
      window.history.back();
    } else {
      window.location.href = fallback;
    }
  });
}
