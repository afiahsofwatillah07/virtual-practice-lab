/**
 * Class Invitation Module — Virtual Practice Lab
 * Seluruh validasi token, status kelas, duplikat, dan gabung kelas dilakukan di server Laravel.
 */

import { classService } from '../services/classService.js';
import { copyToClipboard, escapeHtml, renderStatusBadge, refreshIcons } from './ui-helpers.js';
import { toast } from './toast.js';

export function bindCopyInviteButtons() {
  document.addEventListener('click', async (event) => {
    const codeBtn = event.target.closest('[data-copy-text]');
    if (!codeBtn) return;
    event.preventDefault();
    const text = codeBtn.getAttribute('data-copy-text');
    const label = codeBtn.getAttribute('data-copy-label') || 'Teks';
    const ok = await copyToClipboard(text);
    if (ok) {
      toast.success(`${label} disalin`, text);
    } else {
      toast.warning('Gagal menyalin otomatis', 'Silakan salin teks secara manual.');
    }
  });
}

export async function initClassJoinPage() {
  const previewContainer = document.getElementById('join-class-preview');
  const codeForm = document.getElementById('join-by-code-form');
  if (!previewContainer && !codeForm) return;

  const params = new URLSearchParams(window.location.search);
  const urlToken = params.get('token') || '';
  const urlCode = params.get('code') || '';

  const renderPreview = async ({ token = '', code = '' }) => {
    if (!previewContainer || (!token && !code)) return;

    previewContainer.innerHTML = '<div class="loading-state"><span class="spinner"></span>Memeriksa undangan kelas...</div>';
    const res = await classService.previewByInvite({ token, code });

    if (!res.success) {
      previewContainer.innerHTML = `
        <div class="alert alert-danger mt-4" role="alert">
          <i data-lucide="alert-circle"></i>
          <div class="alert-content">
            <div class="alert-title">Undangan Tidak Valid</div>
            <p>${escapeHtml(res.message)}</p>
          </div>
        </div>
      `;
      refreshIcons();
      return;
    }

    const cls = res.data;
    let actionHtml = '';

    if (cls.alreadyJoined) {
      actionHtml = `
        <div class="alert alert-info mb-4">
          <i data-lucide="check-circle-2"></i>
          <div class="alert-content">Anda sudah tergabung di kelas ini.</div>
        </div>
        <a href="/student/class-detail?id=${encodeURIComponent(cls.id)}" class="btn btn-primary w-full">
          <i data-lucide="arrow-right"></i> Buka Halaman Kelas
        </a>
      `;
    } else if (cls.isExpired) {
      actionHtml = `
        <div class="alert alert-warning">
          <i data-lucide="clock"></i>
          <div class="alert-content">
            <div class="alert-title">Link Kedaluwarsa</div>
            <p>Link undangan ini sudah melewati masa berlaku.</p>
          </div>
        </div>
      `;
    } else if (cls.status !== 'active' || !cls.canJoin) {
      actionHtml = `
        <div class="alert alert-warning">
          <i data-lucide="lock"></i>
          <div class="alert-content">
            <div class="alert-title">Kelas Sudah Ditutup</div>
            <p>Kelas ini sedang nonaktif sehingga tidak menerima anggota baru.</p>
          </div>
        </div>
      `;
    } else {
      actionHtml = `
        <button type="button" class="btn btn-primary btn-lg w-full" id="btn-confirm-join-class">
          <i data-lucide="user-plus"></i> Gabung Kelas Sekarang
        </button>
      `;
    }

    previewContainer.innerHTML = `
      <div class="card mt-5">
        <div class="class-card-accent"></div>
        <div class="card-body stack">
          <div class="row-between">
            <span class="badge badge-primary"><i data-lucide="layers"></i> Tingkat ${escapeHtml(cls.gradeLevel || '-')}</span>
            ${renderStatusBadge(cls.status)}
          </div>
          <div>
            <h2>${escapeHtml(cls.name)}</h2>
            <p class="mt-2">${escapeHtml(cls.description || 'Belum ada deskripsi kelas.')}</p>
          </div>
          <div class="class-card-meta">
            <span><i data-lucide="user"></i> ${escapeHtml(cls.teacherName)}</span>
            <span><i data-lucide="users"></i> ${cls.studentsCount} siswa</span>
            <span><i data-lucide="book-open"></i> ${cls.materialsCount} materi</span>
            <span><i data-lucide="clipboard-list"></i> ${cls.assignmentsCount} tugas</span>
          </div>
          <div class="mt-2">${actionHtml}</div>
        </div>
      </div>
    `;
    refreshIcons();

    const joinBtn = document.getElementById('btn-confirm-join-class');
    if (joinBtn) {
      joinBtn.addEventListener('click', async () => {
        joinBtn.disabled = true;
        const joinRes = await classService.joinClass({
          token: token || cls.inviteToken || '',
          code: code || cls.inviteCode || '',
        });
        if (!joinRes.success) {
          toast.danger('Gagal Bergabung', joinRes.message);
          joinBtn.disabled = false;
          return;
        }
        toast.success('Berhasil Bergabung!', joinRes.message);
        setTimeout(() => {
          window.location.href = `/student/class-detail?id=${encodeURIComponent(cls.id)}`;
        }, 650);
      });
    }
  };

  if (codeForm) {
    codeForm.addEventListener('submit', (event) => {
      event.preventDefault();
      const input = codeForm.querySelector('[name="invite_code"]');
      const code = (input ? input.value : '').trim();
      if (!code) {
        toast.warning('Kode kosong', 'Masukkan kode undangan kelas dari guru Anda.');
        return;
      }
      renderPreview({ code });
    });
  }

  if (urlToken || urlCode) {
    renderPreview({ token: urlToken, code: urlCode });
  }
}
