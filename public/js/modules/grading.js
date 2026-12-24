/**
 * Grading Module — Virtual Practice Lab
 * Seluruh penyimpanan nilai, validasi batas, dan riwayat revisi diproses oleh server Laravel & MySQL.
 */

import { gradeService } from '../services/gradeService.js';
import { validateForm, applyServerErrors } from './form-validation.js';
import { confirmDialog } from './modal.js';
import { toast } from './toast.js';
import { escapeHtml, formatDate } from './ui-helpers.js';

export function renderGradeHistory(container, history = []) {
  if (!container) return;
  if (!history.length) {
    container.innerHTML = '<p class="text-small text-muted">Belum ada riwayat penilaian sebelumnya.</p>';
    return;
  }

  container.innerHTML = `
    <div class="grade-history-list">
      ${history
        .map(
          (entry) => `
          <div class="grade-history-item">
            <div class="row-between">
              <strong>Nilai: ${escapeHtml(entry.score)}</strong>
              <span class="text-muted">${escapeHtml(formatDate(entry.updatedAt, true))}</span>
            </div>
            <div class="text-muted mt-2">${escapeHtml(entry.feedback || '(Tanpa catatan feedback)')}</div>
            <div class="text-small text-muted mt-2">Oleh: ${escapeHtml(entry.updatedBy || 'Guru')}</div>
          </div>
        `
        )
        .join('')}
    </div>
  `;
}

export function bindGradingForm({ form, submission, onSaved }) {
  if (!form || !submission) return;
  const maxScore = Number(submission.maxScore) || 100;

  form.addEventListener('submit', async (event) => {
    event.preventDefault();

    const valid = validateForm(form, {
      score: {
        required: true,
        requiredMessage: 'Nilai wajib diisi.',
        numeric: true,
        min: 0,
        max: maxScore,
      },
    });
    if (!valid) return;

    const scoreValue = Number(form.querySelector('[name="score"]').value);
    const feedbackValue = (form.querySelector('[name="feedback"]').value || '').trim();
    const isUpdate = submission.status === 'graded' && submission.score !== null;

    const confirmed = await confirmDialog({
      title: isUpdate ? 'Perbarui Penilaian Siswa?' : 'Simpan Penilaian Siswa?',
      message: `Nilai ${scoreValue}/${maxScore} untuk ${submission.studentName} akan disimpan ke database dan dikirimkan sebagai notifikasi kepada siswa.`,
      confirmText: isUpdate ? 'Perbarui Nilai' : 'Simpan Penilaian',
      variant: 'primary',
    });
    if (!confirmed) return;

    const submitBtn = form.querySelector('button[type="submit"]');
    if (submitBtn) submitBtn.disabled = true;

    const res = await gradeService.saveGrade(submission.id, {
      score: scoreValue,
      feedback: feedbackValue,
    });

    if (submitBtn) submitBtn.disabled = false;

    if (!res.success) {
      toast.danger('Gagal Menyimpan Nilai', res.message);
      applyServerErrors(form, res.errors);
      return;
    }

    toast.success(isUpdate ? 'Nilai Diperbarui' : 'Penilaian Disimpan', res.message);

    if (typeof onSaved === 'function') {
      onSaved(res.data);
    }
  });
}
