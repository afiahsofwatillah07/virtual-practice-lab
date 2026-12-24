/**
 * Modal & Confirmation Dialog Module — Virtual Practice Lab
 * Mendukung penutupan via tombol Esc, klik backdrop, dan pengembalian fokus.
 */

let lastFocusedElement = null;

export function openModal(modalId) {
  const modal = typeof modalId === 'string' ? document.getElementById(modalId) : modalId;
  if (!modal) return;
  lastFocusedElement = document.activeElement;
  modal.classList.add('is-open');
  modal.setAttribute('aria-hidden', 'false');
  document.body.style.overflow = 'hidden';

  const focusable = modal.querySelector('button, input, select, textarea, a[href]');
  if (focusable) {
    setTimeout(() => focusable.focus(), 40);
  }
}

export function closeModal(modalId) {
  const modal = typeof modalId === 'string' ? document.getElementById(modalId) : modalId;
  if (!modal) return;
  modal.classList.remove('is-open');
  modal.setAttribute('aria-hidden', 'true');
  document.body.style.overflow = '';

  if (lastFocusedElement && typeof lastFocusedElement.focus === 'function') {
    lastFocusedElement.focus();
    lastFocusedElement = null;
  }
}

export function initModals() {
  document.addEventListener('click', (event) => {
    const opener = event.target.closest('[data-modal-open]');
    if (opener) {
      event.preventDefault();
      openModal(opener.getAttribute('data-modal-open'));
      return;
    }

    const closer = event.target.closest('[data-modal-close]');
    if (closer) {
      event.preventDefault();
      const backdrop = closer.closest('.modal-backdrop');
      if (backdrop) closeModal(backdrop);
      return;
    }

    if (event.target.classList && event.target.classList.contains('modal-backdrop')) {
      closeModal(event.target);
    }
  });

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
      const opened = document.querySelectorAll('.modal-backdrop.is-open');
      if (opened.length > 0) {
        closeModal(opened[opened.length - 1]);
      }
    }
  });
}

/**
 * Dialog konfirmasi berbasis Promise untuk mencegah kesalahan (Error Prevention).
 */
export function confirmDialog({
  title = 'Konfirmasi Tindakan',
  message = 'Apakah Anda yakin ingin melanjutkan tindakan ini?',
  confirmText = 'Ya, Lanjutkan',
  cancelText = 'Batal',
  variant = 'danger',
} = {}) {
  return new Promise((resolve) => {
    let backdrop = document.getElementById('vpl-confirm-modal');
    if (!backdrop) {
      backdrop = document.createElement('div');
      backdrop.id = 'vpl-confirm-modal';
      backdrop.className = 'modal-backdrop';
      backdrop.setAttribute('role', 'dialog');
      backdrop.setAttribute('aria-modal', 'true');
      backdrop.setAttribute('aria-hidden', 'true');
      document.body.appendChild(backdrop);
    }

    const btnClass = variant === 'danger' ? 'btn-danger' : 'btn-primary';
    backdrop.innerHTML = `
      <div class="modal-dialog modal-dialog--sm">
        <div class="modal-header">
          <h3 class="modal-title"></h3>
          <button type="button" class="modal-close" aria-label="Tutup dialog" data-confirm-cancel>
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
          </button>
        </div>
        <div class="modal-body">
          <p class="confirm-msg" style="color: var(--color-text-secondary); line-height: 1.6;"></p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline" data-confirm-cancel></button>
          <button type="button" class="btn ${btnClass}" data-confirm-ok></button>
        </div>
      </div>
    `;

    backdrop.querySelector('.modal-title').textContent = title;
    backdrop.querySelector('.confirm-msg').textContent = message;
    backdrop.querySelector('button.btn-outline[data-confirm-cancel]').textContent = cancelText;
    backdrop.querySelector('[data-confirm-ok]').textContent = confirmText;

    const cleanup = (result) => {
      closeModal(backdrop);
      resolve(result);
    };

    backdrop.querySelectorAll('[data-confirm-cancel]').forEach((el) => {
      el.addEventListener('click', () => cleanup(false), { once: true });
    });
    backdrop.querySelector('[data-confirm-ok]').addEventListener('click', () => cleanup(true), { once: true });

    openModal(backdrop);
  });
}
