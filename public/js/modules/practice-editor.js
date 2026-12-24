/**
 * Virtual Practice Lab — Editor & Sandboxed Preview Module
 * Kode praktik disimpan ke database MySQL melalui Laravel API saat siswa menyimpan draft
 * atau mengumpulkan ke tugas. Tidak menggunakan localStorage sebagai pengganti database.
 */

import { PRACTICE_EXERCISES } from '../config/practice-templates.js';
import { assignmentService } from '../services/assignmentService.js';
import { submissionService } from '../services/submissionService.js';
import { copyToClipboard, escapeHtml, getQueryParam, refreshIcons } from './ui-helpers.js';
import { toast } from './toast.js';
import { confirmDialog } from './modal.js';

function sanitizePreviewHtml(rawHtml = '') {
  const hasScript = /<script\b[^>]*>[\s\S]*?<\/script>/i.test(rawHtml) || /\son\w+\s*=/i.test(rawHtml);
  const cleaned = rawHtml
    .replace(/<script\b[^>]*>[\s\S]*?<\/script>/gi, '')
    .replace(/\son\w+\s*=\s*(['"]).*?\1/gi, '')
    .replace(/\son\w+\s*=\s*[^\s>]+/gi, '');
  return { cleaned, hasScript };
}

function evaluateChecks(rawHtml, checks = []) {
  const parser = new DOMParser();
  const doc = parser.parseFromString(rawHtml, 'text/html');
  const hasDoctype = /^\s*<!doctype\s+html\s*>/i.test(rawHtml);

  return checks.map((check) => {
    let passed = false;

    if (check.type === 'doctype') {
      passed = hasDoctype;
    } else if (check.custom === 'validLinks') {
      const links = Array.from(doc.querySelectorAll('a'));
      passed =
        links.length >= 2 &&
        links.every((a) => {
          const href = (a.getAttribute('href') || '').trim();
          return href.length > 0 && href !== '#' && a.textContent.trim().length > 0;
        });
    } else if (check.custom === 'minDataRows') {
      const rows = Array.from(doc.querySelectorAll('table tr')).filter(
        (tr) => tr.querySelectorAll('td').length > 0
      );
      passed = rows.length >= 2;
    } else if (check.selector) {
      const matched = Array.from(doc.querySelectorAll(check.selector));
      passed = check.nonEmpty
        ? matched.some((el) => el.textContent.trim().length > 0)
        : matched.length >= (check.min || 1);
    }

    return { ...check, passed };
  });
}

export async function initPracticeLab() {
  const root = document.getElementById('virtual-practice-lab');
  if (!root) return;

  const exerciseSelect = document.getElementById('lab-exercise-select');
  const descEl = document.getElementById('lab-task-desc');
  const challengeEl = document.getElementById('lab-challenge-text');
  const checklistEl = document.getElementById('lab-checklist');
  const difficultyBadge = document.getElementById('lab-difficulty-badge');
  const assignmentBanner = document.getElementById('lab-assignment-banner');

  const textarea = document.getElementById('lab-code-editor');
  const lineNumbers = document.getElementById('lab-line-numbers');
  const charCountEl = document.getElementById('lab-char-count');
  const previewFrame = document.getElementById('lab-preview-frame');
  const feedbackEl = document.getElementById('lab-feedback-body');
  const feedbackStatusEl = document.getElementById('lab-feedback-status');
  const workspace = document.getElementById('lab-workspace');

  const runBtn = document.getElementById('lab-run-btn');
  const resetBtn = document.getElementById('lab-reset-btn');
  const copyBtn = document.getElementById('lab-copy-btn');
  const clearBtn = document.getElementById('lab-clear-btn');
  const expandBtn = document.getElementById('lab-expand-btn');
  const autoRunCheck = document.getElementById('lab-autorun-toggle');
  const submitAssignmentBtn = document.getElementById('lab-submit-assignment-btn');

  // Optional: linked assignment loaded from MySQL
  const assignmentId = getQueryParam('assignment');
  let activeAssignment = null;
  if (assignmentId) {
    const asgRes = await assignmentService.getById(assignmentId);
    if (asgRes.success) {
      activeAssignment = asgRes.data;
      if (assignmentBanner) {
        assignmentBanner.hidden = false;
        assignmentBanner.innerHTML = `
          <i data-lucide="clipboard-check"></i>
          <div class="alert-content">
            <div class="alert-title">Mode Pengerjaan Tugas: ${escapeHtml(activeAssignment.title)}</div>
            <p>${escapeHtml(activeAssignment.className)} — Setelah selesai praktik, klik <strong>Kumpulkan ke Tugas</strong> untuk menyimpan hasil ke database.</p>
          </div>
        `;
      }
      if (submitAssignmentBtn) submitAssignmentBtn.hidden = false;
    } else if (assignmentBanner) {
      assignmentBanner.hidden = false;
      assignmentBanner.className = 'alert alert-danger mb-4';
      assignmentBanner.innerHTML = `<i data-lucide="alert-circle"></i><div class="alert-content">${escapeHtml(asgRes.message)}</div>`;
    }
  }

  if (exerciseSelect) {
    exerciseSelect.innerHTML = PRACTICE_EXERCISES.map(
      (ex) => `<option value="${escapeHtml(ex.id)}">${escapeHtml(ex.title)}</option>`
    ).join('');
  }

  let currentExercise = PRACTICE_EXERCISES[0];
  const initialExerciseId =
    (activeAssignment && activeAssignment.practiceExerciseId) || getQueryParam('exercise') || 'ex-1';
  const foundEx = PRACTICE_EXERCISES.find((e) => e.id === initialExerciseId);
  if (foundEx) currentExercise = foundEx;
  if (exerciseSelect) exerciseSelect.value = currentExercise.id;

  const updateLineNumbers = () => {
    const lines = textarea.value.split('\n').length;
    lineNumbers.textContent = Array.from({ length: Math.max(lines, 1) }, (_, i) => i + 1).join('\n');
    if (charCountEl) {
      charCountEl.textContent = `${lines} baris • ${textarea.value.length} karakter`;
    }
  };

  const renderChecklist = (results = null) => {
    if (!checklistEl) return;
    checklistEl.innerHTML = currentExercise.checks
      .map((check) => {
        const res = results ? results.find((r) => r.id === check.id) : null;
        const cls = !res ? '' : res.passed ? 'is-passed' : 'is-failed';
        const icon = !res ? 'circle' : res.passed ? 'check-circle-2' : 'x-circle';
        return `
          <li class="lab-check-item ${cls}">
            <i data-lucide="${icon}"></i>
            <span>${escapeHtml(check.label)}</span>
          </li>
        `;
      })
      .join('');
    refreshIcons();
  };

  const runCode = (announce = true) => {
    const raw = textarea.value;
    const { cleaned, hasScript } = sanitizePreviewHtml(raw);
    previewFrame.srcdoc = cleaned;

    const results = evaluateChecks(cleaned, currentExercise.checks);
    renderChecklist(results);

    const passedCount = results.filter((r) => r.passed).length;
    const totalCount = results.length;
    const allPassed = passedCount === totalCount;

    if (feedbackStatusEl) {
      feedbackStatusEl.innerHTML = allPassed
        ? `<span class="badge badge-success"><i data-lucide="check-circle-2"></i> ${passedCount}/${totalCount} Terpenuhi</span>`
        : `<span class="badge badge-warning"><i data-lucide="alert-circle"></i> ${passedCount}/${totalCount} Terpenuhi</span>`;
    }

    if (feedbackEl) {
      const missing = results.filter((r) => !r.passed);
      const scriptWarning = hasScript
        ? `<div class="alert alert-warning mb-3" style="padding: 8px 12px; font-size: 0.78rem;">
             <i data-lucide="shield-alert"></i>
             <div class="alert-content">Tag <code>&lt;script&gt;</code> atau event JavaScript diblokir pada preview sandbox demi keamanan aplikasi.</div>
           </div>`
        : '';

      if (allPassed) {
        feedbackEl.innerHTML = `${scriptWarning}
          <div class="alert alert-success" style="padding: 8px 12px; font-size: 0.8rem;">
            <i data-lucide="check-circle-2"></i>
            <div class="alert-content">Bagus! Seluruh elemen HTML yang diminta pada panduan latihan ini sudah ditemukan.</div>
          </div>`;
      } else {
        feedbackEl.innerHTML = `${scriptWarning}
          <p style="font-size: 0.8rem; color: var(--color-text-primary); font-weight: 600;">Langkah yang masih perlu dilengkapi:</p>
          <ul style="margin: 6px 0 0 18px; font-size: 0.78rem; color: var(--color-text-secondary);">
            ${missing.map((m) => `<li>${escapeHtml(m.label)}</li>`).join('')}
          </ul>`;
      }
    }

    refreshIcons();
    if (announce) {
      toast[allPassed ? 'success' : 'info'](
        'Kode dijalankan',
        `${passedCount} dari ${totalCount} kriteria elemen HTML terpenuhi.`
      );
    }
  };

  const loadExercise = (ex) => {
    currentExercise = ex;
    if (descEl) descEl.textContent = ex.description;
    if (challengeEl) challengeEl.textContent = ex.challenge;
    if (difficultyBadge) difficultyBadge.textContent = `${ex.difficulty} • ${ex.estimatedMinutes} mnt`;

    const savedCode = activeAssignment?.mySubmission?.htmlCode
      || activeAssignment?.mySubmission?.content
      || activeAssignment?.draft?.htmlCode
      || activeAssignment?.draft?.content;

    textarea.value = savedCode || ex.starterCode;
    updateLineNumbers();
    renderChecklist(null);
    runCode(false);
  };

  textarea.addEventListener('scroll', () => {
    lineNumbers.scrollTop = textarea.scrollTop;
  });

  textarea.addEventListener('keydown', (event) => {
    if (event.key === 'Tab') {
      event.preventDefault();
      const start = textarea.selectionStart;
      const end = textarea.selectionEnd;
      textarea.value = `${textarea.value.slice(0, start)}  ${textarea.value.slice(end)}`;
      textarea.selectionStart = textarea.selectionEnd = start + 2;
      updateLineNumbers();
    } else if ((event.ctrlKey || event.metaKey) && event.key === 'Enter') {
      event.preventDefault();
      runCode(true);
    }
  });

  let autoRunTimer = null;
  textarea.addEventListener('input', () => {
    updateLineNumbers();
    if (autoRunCheck && autoRunCheck.checked) {
      clearTimeout(autoRunTimer);
      autoRunTimer = setTimeout(() => runCode(false), 450);
    }
  });

  if (exerciseSelect) {
    exerciseSelect.addEventListener('change', () => {
      const next = PRACTICE_EXERCISES.find((e) => e.id === exerciseSelect.value);
      if (next) loadExercise(next);
    });
  }

  if (runBtn) runBtn.addEventListener('click', () => runCode(true));

  if (resetBtn) {
    resetBtn.addEventListener('click', async () => {
      const ok = await confirmDialog({
        title: 'Reset Kode Latihan',
        message: 'Kode pada editor akan dikembalikan ke template awal latihan ini.',
        confirmText: 'Reset Kode',
        variant: 'warning',
      });
      if (!ok) return;
      textarea.value = currentExercise.starterCode;
      updateLineNumbers();
      runCode(true);
    });
  }

  if (clearBtn) {
    clearBtn.addEventListener('click', async () => {
      const ok = await confirmDialog({
        title: 'Bersihkan Editor',
        message: 'Semua kode di editor akan dikosongkan. Lanjutkan?',
        confirmText: 'Bersihkan',
        variant: 'danger',
      });
      if (!ok) return;
      textarea.value = '';
      updateLineNumbers();
      runCode(false);
    });
  }

  if (copyBtn) {
    copyBtn.addEventListener('click', async () => {
      const ok = await copyToClipboard(textarea.value);
      if (ok) toast.success('Kode disalin', 'Kode HTML berhasil disalin ke clipboard.');
      else toast.warning('Gagal menyalin', 'Salin kode secara manual dari area editor.');
    });
  }

  if (expandBtn && workspace) {
    expandBtn.addEventListener('click', () => {
      const expanded = workspace.classList.toggle('is-expanded');
      expandBtn.innerHTML = `<i data-lucide="${expanded ? 'minimize-2' : 'maximize-2'}"></i> ${expanded ? 'Tampilkan Instruksi' : 'Perbesar Editor'}`;
      refreshIcons();
    });
  }

  document.querySelectorAll('[data-lab-tab]').forEach((tabBtn) => {
    tabBtn.addEventListener('click', () => {
      const target = tabBtn.getAttribute('data-lab-tab');
      document.querySelectorAll('[data-lab-tab]').forEach((b) => {
        b.classList.toggle('is-active', b === tabBtn);
        b.setAttribute('aria-selected', String(b === tabBtn));
      });
      document.querySelectorAll('[data-lab-pane]').forEach((pane) => {
        pane.classList.toggle('is-mobile-active', pane.getAttribute('data-lab-pane') === target);
      });
      if (target === 'preview') runCode(false);
    });
  });

  if (submitAssignmentBtn) {
    submitAssignmentBtn.addEventListener('click', async () => {
      if (!activeAssignment) return;
      if (!textarea.value.trim()) {
        toast.warning('Kode masih kosong', 'Tuliskan kode HTML sebelum mengumpulkan tugas.');
        return;
      }
      const ok = await confirmDialog({
        title: 'Kumpulkan Kode ke Tugas',
        message: `Kirim kode HTML saat ini sebagai jawaban untuk "${activeAssignment.title}"?`,
        confirmText: 'Ya, Kumpulkan',
        variant: 'primary',
      });
      if (!ok) return;

      submitAssignmentBtn.disabled = true;
      const res = await submissionService.submit({
        assignment_id: activeAssignment.id,
        content: textarea.value,
        html_code: textarea.value,
      });
      submitAssignmentBtn.disabled = false;

      if (!res.success) {
        toast.danger('Gagal Mengumpulkan', res.message);
        return;
      }
      toast.success('Tugas Dikumpulkan', res.message);
      setTimeout(() => {
        window.location.href = `/student/submission-detail?id=${encodeURIComponent(res.data.id)}`;
      }, 650);
    });
  }

  loadExercise(currentExercise);
}
