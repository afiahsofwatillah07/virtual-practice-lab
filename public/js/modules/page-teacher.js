/**
 * Teacher Page Controllers — Virtual Practice Lab (100% Real Laravel API & MySQL)
 * Tidak ada mock data maupun fallback localStorage.
 */

import { classService } from '../services/classService.js';
import { materialService } from '../services/materialService.js';
import { assignmentService } from '../services/assignmentService.js';
import { submissionService } from '../services/submissionService.js';
import { gradeService } from '../services/gradeService.js';
import { authService } from '../services/authService.js';
import { PRACTICE_EXERCISES } from '../config/practice-templates.js';
import {
  escapeHtml,
  sanitizePreviewHtml,
  formatDate,
  formatRelativeTime,
  getQueryParam,
  renderStatusBadge,
  renderAssignmentTypeBadge,
  renderBarChart,
  refreshIcons,
} from './ui-helpers.js';
import { validateForm, applyServerErrors } from './form-validation.js';
import { confirmDialog, openModal, closeModal } from './modal.js';
import { toast } from './toast.js';
import { bindCopyInviteButtons } from './class-invitation.js';
import { bindGradingForm, renderGradeHistory } from './grading.js';
import { bindChangePasswordForm } from './page-student.js';
import { realtime } from './realtime.js';

export function initTeacherPages(pageId, user) {
  if (!user) return;
  bindCopyInviteButtons();

  if (pageId === 'teacher-dashboard') renderDashboard();
  if (pageId === 'teacher-classes') renderClasses();
  if (pageId === 'teacher-class-create') renderClassCreate();
  if (pageId === 'teacher-class-detail') renderClassDetail();
  if (pageId === 'teacher-class-students') renderClassStudents();
  if (pageId === 'teacher-materials') renderMaterials();
  if (pageId === 'teacher-material-create') renderMaterialCreate();
  if (pageId === 'teacher-material-edit') renderMaterialEdit();
  if (pageId === 'teacher-assignments') renderAssignments();
  if (pageId === 'teacher-assignment-create') renderAssignmentCreate();
  if (pageId === 'teacher-assignment-detail') renderAssignmentDetail();
  if (pageId === 'teacher-submissions') renderSubmissions();
  if (pageId === 'teacher-submission-review') renderSubmissionReview();
  if (pageId === 'teacher-grades') renderGrades();
  if (pageId === 'teacher-profile') renderProfile();
}

async function renderDashboard() {
  const load = async () => {
    const res = await gradeService.getTeacherDashboard();
    if (!res.success) {
      if (res.status === 401) {
        window.location.href = '/login';
        return;
      }
      const box = document.getElementById('teacher-recent-submissions');
      if (box) {
        box.innerHTML = `<div class="alert alert-danger" style="margin:16px;"><i data-lucide="alert-circle"></i><div class="alert-content">${escapeHtml(res.message)}</div></div>`;
        refreshIcons();
      }
      return;
    }
    const { stats, recentSubmissions, activities } = res.data;

    const setStat = (id, val) => {
      const el = document.getElementById(id);
      if (el) el.textContent = String(val);
    };

    setStat('stat-teacher-classes', stats.classesCount);
    setStat('stat-teacher-students', stats.studentsCount);
    setStat('stat-teacher-materials', stats.materialsCount);
    setStat('stat-teacher-assignments', stats.assignmentsCount);
    setStat('stat-teacher-pending', stats.pendingCount);

    const recentSubsEl = document.getElementById('teacher-recent-submissions');
    if (recentSubsEl) {
      recentSubsEl.innerHTML = recentSubmissions.length
        ? `<div class="table-wrap"><table class="table">
            <thead><tr><th>Siswa</th><th>Tugas</th><th>Waktu</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
              ${recentSubmissions
                .map(
                  (s) => `
                  <tr>
                    <td class="fw-600">${escapeHtml(s.studentName)}</td>
                    <td>${escapeHtml(s.assignmentTitle)}</td>
                    <td>${escapeHtml(formatRelativeTime(s.submittedAt))}</td>
                    <td>${renderStatusBadge(s.status)}</td>
                    <td><a href="/teacher/submission-review?id=${encodeURIComponent(s.id)}" class="btn btn-sm btn-secondary">Periksa</a></td>
                  </tr>`
                )
                .join('')}
            </tbody>
          </table></div>`
        : '<div class="empty-state"><p class="empty-state-desc">Belum ada pengumpulan tugas masuk.</p></div>';
    }

    const actEl = document.getElementById('teacher-recent-activities');
    if (actEl) {
      actEl.innerHTML = activities.length
        ? activities
            .map(
              (a) => `
              <div class="activity-item">
                <div class="activity-icon"><i data-lucide="activity"></i></div>
                <div class="activity-body">
                  <div class="activity-title">${escapeHtml(a.title)}</div>
                  <div class="activity-meta">${escapeHtml(a.meta)} • ${escapeHtml(formatRelativeTime(a.createdAt))}</div>
                </div>
              </div>`
            )
            .join('')
        : '<p class="text-small text-muted">Belum ada aktivitas terbaru.</p>';
    }

    refreshIcons();
  };

  await load();
  realtime.on('poll:tick', () => load());
}

async function renderClasses() {
  const container = document.getElementById('teacher-classes-list');
  const statusFilter = document.getElementById('teacher-class-status-filter');
  if (!container) return;

  const draw = async () => {
    const res = await classService.list({ status: statusFilter ? statusFilter.value : '' });
    if (!res.success) {
      container.innerHTML = `<div class="alert alert-danger" style="grid-column:1/-1;"><i data-lucide="alert-circle"></i><div class="alert-content">${escapeHtml(res.message)}</div></div>`;
      refreshIcons();
      return;
    }

    const classes = res.data || [];
    if (!classes.length) {
      container.innerHTML = '<div class="card" style="grid-column:1/-1;"><div class="empty-state"><div class="empty-state-icon"><i data-lucide="school"></i></div><div class="empty-state-title">Belum ada kelas</div><p class="empty-state-desc">Buat kelas pertama Anda untuk mulai membagikan link undangan dan materi.</p><a href="/teacher/class-create" class="btn btn-secondary"><i data-lucide="plus"></i> Buat Kelas Baru</a></div></div>';
      refreshIcons();
      return;
    }

    container.innerHTML = classes
      .map(
        (cls) => `
        <article class="class-card">
          <div class="class-card-accent class-card-accent--teal"></div>
          <div class="class-card-body">
            <div class="row-between">
              <span class="badge badge-secondary"><i data-lucide="layers"></i> Tingkat ${escapeHtml(cls.gradeLevel || '-')}</span>
              ${renderStatusBadge(cls.status)}
            </div>
            <h3 class="class-card-title">${escapeHtml(cls.name)}</h3>
            <p class="text-small">${escapeHtml(cls.description || 'Belum ada deskripsi.')}</p>
            <div class="class-card-meta">
              <span><i data-lucide="users"></i> ${cls.studentsCount} siswa</span>
              <span><i data-lucide="book-open"></i> ${cls.materialsCount} materi</span>
              <span><i data-lucide="clipboard-list"></i> ${cls.assignmentsCount} tugas</span>
            </div>
            <div class="row-wrap mt-2">
              <button type="button" class="btn btn-sm btn-outline" data-copy-text="${escapeHtml(cls.inviteCode)}" data-copy-label="Kode undangan">
                <i data-lucide="copy"></i> ${escapeHtml(cls.inviteCode)}
              </button>
              ${cls.inviteUrl ? `<button type="button" class="btn btn-sm btn-outline" data-copy-text="${escapeHtml(cls.inviteUrl)}" data-copy-label="Link undangan"><i data-lucide="link"></i> Salin Link</button>` : ''}
            </div>
          </div>
          <div class="class-card-footer">
            <button type="button" class="btn btn-sm btn-ghost" data-toggle-cls="${escapeHtml(cls.id)}">
              ${cls.status === 'active' ? 'Nonaktifkan' : 'Aktifkan'}
            </button>
            <a href="/teacher/class-detail?id=${encodeURIComponent(cls.id)}" class="btn btn-sm btn-secondary">Kelola Kelas</a>
          </div>
        </article>`
      )
      .join('');
    refreshIcons();

    container.querySelectorAll('[data-toggle-cls]').forEach((btn) => {
      btn.addEventListener('click', async () => {
        const cid = btn.getAttribute('data-toggle-cls');
        const ok = await confirmDialog({
          title: 'Ubah Status Kelas',
          message: 'Apakah Anda yakin ingin mengubah status aktif/nonaktif kelas ini?',
          confirmText: 'Ubah Status',
          variant: 'primary',
        });
        if (!ok) return;
        const r = await classService.toggleStatus(cid);
        if (r.success) {
          toast.success('Status Diperbarui', r.message);
          draw();
        } else {
          toast.danger('Gagal', r.message);
        }
      });
    });
  };

  if (statusFilter) statusFilter.addEventListener('change', draw);
  await draw();
}

function renderClassCreate() {
  const form = document.getElementById('teacher-class-create-form');
  if (!form) return;

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    if (!validateForm(form, {
      name: { required: true, minLength: 3, requiredMessage: 'Nama kelas wajib diisi.' },
      subject: { required: true, requiredMessage: 'Mata pelajaran wajib diisi.' },
      gradeLevel: { required: true },
      academicYear: { required: true },
      semester: { required: true },
    })) return;

    const btn = form.querySelector('button[type="submit"]');
    if (btn) btn.disabled = true;

    const res = await classService.create({
      name: form.querySelector('[name="name"]').value,
      subject: form.querySelector('[name="subject"]').value,
      gradeLevel: form.querySelector('[name="gradeLevel"]').value,
      major: form.querySelector('[name="major"]').value,
      academicYear: form.querySelector('[name="academicYear"]').value,
      semester: form.querySelector('[name="semester"]').value,
      description: form.querySelector('[name="description"]').value,
      status: form.querySelector('[name="status"]').value,
    });

    if (btn) btn.disabled = false;
    if (!res.success) {
      toast.danger('Gagal Membuat Kelas', res.message);
      applyServerErrors(form, res.errors);
      return;
    }

    toast.success('Kelas Dibuat', res.message);
    setTimeout(() => {
      window.location.href = `/teacher/class-detail?id=${encodeURIComponent(res.data.id)}`;
    }, 550);
  });
}

async function renderClassDetail() {
  const classId = getQueryParam('id');
  const root = document.getElementById('teacher-class-detail-root');
  if (!root) return;

  if (!classId) {
    root.innerHTML = '<div class="alert alert-warning"><i data-lucide="alert-triangle"></i><div class="alert-content">ID kelas tidak ditemukan.</div></div>';
    refreshIcons();
    return;
  }

  const draw = async () => {
    const res = await classService.getById(classId);
    if (!res.success) {
      root.innerHTML = `<div class="alert alert-danger"><i data-lucide="alert-circle"></i><div class="alert-content">${escapeHtml(res.message)}</div></div>`;
      refreshIcons();
      return;
    }

    const cls = res.data;
    const [matRes, asgRes] = await Promise.all([
      materialService.list({ classId: cls.id }),
      assignmentService.list({ classId: cls.id }),
    ]);
    const materials = matRes.success ? matRes.data || [] : [];
    const assignments = asgRes.success ? asgRes.data || [] : [];

    root.innerHTML = `
      <div class="row-between mb-5">
        <div>
          <div class="row-wrap mb-2">
            <span class="badge badge-secondary"><i data-lucide="layers"></i> Tingkat ${escapeHtml(cls.gradeLevel || '-')}</span>
            ${renderStatusBadge(cls.status)}
          </div>
          <h1>${escapeHtml(cls.name)}</h1>
          <p class="mt-2">${escapeHtml(cls.description || 'Belum ada deskripsi.')}</p>
        </div>
        <div class="row-wrap">
          <a href="/teacher/class-students?id=${encodeURIComponent(cls.id)}" class="btn btn-outline"><i data-lucide="users"></i> Anggota (${cls.studentsCount})</a>
          <button type="button" class="btn btn-outline" id="btn-edit-class">
            <i data-lucide="pencil"></i> Edit Kelas
          </button>
          <button type="button" class="btn btn-outline" id="btn-toggle-detail-status">
            <i data-lucide="power"></i> ${cls.status === 'active' ? 'Nonaktifkan' : 'Aktifkan'}
          </button>
          <button type="button" class="btn btn-danger-outline" id="btn-delete-class">
            <i data-lucide="trash-2"></i> Hapus Kelas
          </button>
        </div>
      </div>

      <div class="modal-backdrop" id="edit-class-modal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="edit-class-modal-title">
        <div class="modal-dialog modal-dialog--lg">
          <div class="modal-header">
            <h3 class="modal-title" id="edit-class-modal-title">Edit Informasi Kelas</h3>
            <button type="button" class="modal-close" data-modal-close aria-label="Tutup dialog"><i data-lucide="x"></i></button>
          </div>
          <form id="teacher-class-edit-form" novalidate>
            <div class="modal-body form-grid">
              <div class="form-group">
                <label class="form-label" for="e-cls-name">Nama Kelas <span class="form-required">*</span></label>
                <input id="e-cls-name" name="name" type="text" class="form-control" value="${escapeHtml(cls.name)}" required>
                <span class="form-error" data-error-for="name"></span>
              </div>
              <div class="form-group">
                <label class="form-label" for="e-cls-subject">Mata Pelajaran <span class="form-required">*</span></label>
                <input id="e-cls-subject" name="subject" type="text" class="form-control" value="${escapeHtml(cls.subject || '')}" required>
                <span class="form-error" data-error-for="subject"></span>
              </div>
              <div class="form-group">
                <label class="form-label" for="e-cls-grade">Tingkat Kelas</label>
                <select id="e-cls-grade" name="gradeLevel" class="form-control">
                  <option value="X" ${cls.gradeLevel === 'X' ? 'selected' : ''}>X</option>
                  <option value="XI" ${cls.gradeLevel === 'XI' ? 'selected' : ''}>XI</option>
                  <option value="XII" ${cls.gradeLevel === 'XII' ? 'selected' : ''}>XII</option>
                </select>
              </div>
              <div class="form-group">
                <label class="form-label" for="e-cls-major">Jurusan</label>
                <input id="e-cls-major" name="major" type="text" class="form-control" value="${escapeHtml(cls.major || 'Rekayasa Perangkat Lunak')}">
              </div>
              <div class="form-group">
                <label class="form-label" for="e-cls-year">Tahun Ajaran</label>
                <input id="e-cls-year" name="academicYear" type="text" class="form-control" value="${escapeHtml(cls.academicYear || '2026/2027')}">
              </div>
              <div class="form-group">
                <label class="form-label" for="e-cls-sem">Semester</label>
                <select id="e-cls-sem" name="semester" class="form-control">
                  <option value="Ganjil" ${cls.semester === 'Ganjil' ? 'selected' : ''}>Ganjil</option>
                  <option value="Genap" ${cls.semester === 'Genap' ? 'selected' : ''}>Genap</option>
                </select>
              </div>
              <div class="form-group form-group--full">
                <label class="form-label" for="e-cls-desc">Deskripsi Kelas</label>
                <textarea id="e-cls-desc" name="description" class="form-control" rows="3">${escapeHtml(cls.description || '')}</textarea>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
              <button type="submit" class="btn btn-secondary"><i data-lucide="save"></i> Simpan Perubahan</button>
            </div>
          </form>
        </div>
      </div>

      <div class="invite-panel mb-6">
        <div class="row-between">
          <div>
            <h3>Sistem Undangan Kelas Unik</h3>
            <p class="text-small mt-2">Bagikan kode atau link berikut kepada siswa. Siswa wajib login dan menekan tombol "Gabung Kelas".</p>
          </div>
          <div class="invite-code-pill">
            <span>${escapeHtml(cls.inviteCode)}</span>
            <button type="button" class="btn btn-sm btn-ghost" data-copy-text="${escapeHtml(cls.inviteCode)}" data-copy-label="Kode kelas"><i data-lucide="copy"></i></button>
          </div>
        </div>
        ${cls.inviteUrl ? `
          <div class="invite-link-group">
            <input type="text" class="form-control" readonly value="${escapeHtml(cls.inviteUrl)}" aria-label="Link undangan kelas">
            <button type="button" class="btn btn-secondary" data-copy-text="${escapeHtml(cls.inviteUrl)}" data-copy-label="Link undangan">
              <i data-lucide="link"></i> Salin Link
            </button>
          </div>` : ''}
      </div>

      <div class="grid grid-2 mb-6">
        <div class="card">
          <div class="card-header">
            <span class="card-title"><i data-lucide="book-open"></i> Materi Kelas (${materials.length})</span>
            <a href="/teacher/material-create?class_id=${encodeURIComponent(cls.id)}" class="btn btn-sm btn-secondary"><i data-lucide="plus"></i> Tambah</a>
          </div>
          <div class="card-body stack-sm">
            ${materials.length
              ? materials.map((m) => `
                <div class="deadline-item">
                  <div class="deadline-item-main">
                    <div class="deadline-title">${escapeHtml(m.order)}. ${escapeHtml(m.title)}</div>
                    <div class="deadline-sub">${escapeHtml(m.duration)}</div>
                  </div>
                  <div class="row-wrap">${renderStatusBadge(m.status)}<a href="/teacher/material-edit?id=${encodeURIComponent(m.id)}" class="btn btn-sm btn-outline">Edit</a></div>
                </div>`).join('')
              : '<p class="text-small text-muted">Belum ada materi di kelas ini.</p>'}
          </div>
        </div>

        <div class="card">
          <div class="card-header">
            <span class="card-title"><i data-lucide="clipboard-list"></i> Tugas Kelas (${assignments.length})</span>
            <a href="/teacher/assignment-create?class_id=${encodeURIComponent(cls.id)}" class="btn btn-sm btn-secondary"><i data-lucide="plus"></i> Buat Tugas</a>
          </div>
          <div class="card-body stack-sm">
            ${assignments.length
              ? assignments.map((a) => `
                <div class="deadline-item">
                  <div class="deadline-item-main">
                    <div class="deadline-title">${escapeHtml(a.title)}</div>
                    <div class="deadline-sub">${a.submissionCount} pengumpulan • ${a.gradedCount} dinilai</div>
                  </div>
                  <a href="/teacher/assignment-detail?id=${encodeURIComponent(a.id)}" class="btn btn-sm btn-outline">Detail</a>
                </div>`).join('')
              : '<p class="text-small text-muted">Belum ada tugas di kelas ini.</p>'}
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header"><span class="card-title"><i data-lucide="megaphone"></i> Pengumuman Kelas</span></div>
        <div class="card-body stack">
          <form id="teacher-ann-form" class="form-grid" novalidate>
            <div class="form-group">
              <label class="form-label" for="ann-title">Judul Pengumuman</label>
              <input id="ann-title" name="title" type="text" class="form-control" placeholder="Judul pengumuman">
              <span class="form-error" data-error-for="title"></span>
            </div>
            <div class="form-group">
              <label class="form-label" for="ann-msg">Isi Pesan</label>
              <input id="ann-msg" name="message" type="text" class="form-control" placeholder="Tuliskan informasi untuk siswa...">
              <span class="form-error" data-error-for="message"></span>
            </div>
            <div class="form-group--full">
              <button type="submit" class="btn btn-secondary"><i data-lucide="send"></i> Kirim Pengumuman</button>
            </div>
          </form>
          <div class="stack-sm">
            ${(cls.announcements || []).map((ann) => `
              <div class="announcement-card">
                <div class="row-between"><strong>${escapeHtml(ann.title)}</strong><span class="text-small text-muted">${escapeHtml(formatDate(ann.createdAt, true))}</span></div>
                <p class="mt-2">${escapeHtml(ann.message)}</p>
              </div>`).join('')}
          </div>
        </div>
      </div>
    `;
    refreshIcons();

    document.getElementById('btn-edit-class')?.addEventListener('click', () => {
      openModal('edit-class-modal');
    });

    const editForm = document.getElementById('teacher-class-edit-form');
    editForm?.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (!validateForm(editForm, {
        name: { required: true, minLength: 3 },
        subject: { required: true },
        academicYear: { required: true },
      })) return;
      const btn = editForm.querySelector('button[type="submit"]');
      if (btn) btn.disabled = true;
      const r = await classService.update(cls.id, {
        name: editForm.querySelector('[name="name"]').value,
        subject: editForm.querySelector('[name="subject"]').value,
        gradeLevel: editForm.querySelector('[name="gradeLevel"]').value,
        major: editForm.querySelector('[name="major"]').value,
        academicYear: editForm.querySelector('[name="academicYear"]').value,
        semester: editForm.querySelector('[name="semester"]').value,
        description: editForm.querySelector('[name="description"]').value,
        status: cls.status,
      });
      if (btn) btn.disabled = false;
      if (!r.success) {
        toast.danger('Gagal Memperbarui Kelas', r.message);
        applyServerErrors(editForm, r.errors);
        return;
      }
      closeModal('edit-class-modal');
      toast.success('Kelas Diperbarui', r.message);
      draw();
    });

    document.getElementById('btn-toggle-detail-status')?.addEventListener('click', async () => {
      const ok = await confirmDialog({
        title: 'Ubah Status Kelas',
        message: 'Ubah status aktif/nonaktif kelas ini?',
        confirmText: 'Ya, Ubah',
        variant: 'primary',
      });
      if (!ok) return;
      const r = await classService.toggleStatus(cls.id);
      if (r.success) {
        toast.success('Status Diperbarui', r.message);
        draw();
      } else {
        toast.danger('Gagal', r.message);
      }
    });

    document.getElementById('btn-delete-class')?.addEventListener('click', async () => {
      const ok = await confirmDialog({
        title: 'Hapus Kelas Permanen?',
        message: `Kelas "${cls.name}" beserta materi, tugas, dan data pengumpulan di dalamnya akan dihapus permanen dari MySQL.`,
        confirmText: 'Ya, Hapus Kelas',
        variant: 'danger',
      });
      if (!ok) return;
      const r = await classService.remove(cls.id);
      if (r.success) {
        toast.success('Kelas Dihapus', r.message);
        setTimeout(() => { window.location.href = '/teacher/classes'; }, 600);
      } else {
        toast.danger('Gagal', r.message);
      }
    });

    const annForm = document.getElementById('teacher-ann-form');
    annForm?.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (!validateForm(annForm, { title: { required: true }, message: { required: true } })) return;
      const r = await classService.addAnnouncement(cls.id, {
        title: annForm.querySelector('[name="title"]').value,
        message: annForm.querySelector('[name="message"]').value,
      });
      if (r.success) {
        toast.success('Pengumuman Dikirim', r.message);
        draw();
      } else {
        toast.danger('Gagal', r.message);
      }
    });
  };

  await draw();
}

async function renderClassStudents() {
  const titleEl = document.getElementById('class-students-title');
  const tableEl = document.getElementById('class-students-table');
  const selector = document.getElementById('class-students-selector');
  if (!tableEl) return;

  const classesRes = await classService.list();
  const classes = classesRes.success ? classesRes.data || [] : [];
  if (!classes.length) {
    tableEl.innerHTML = '<div class="empty-state"><div class="empty-state-title">Belum ada kelas</div><p class="empty-state-desc">Buat kelas terlebih dahulu untuk mengelola anggota siswa.</p><a href="/teacher/class-create" class="btn btn-secondary">Buat Kelas</a></div>';
    refreshIcons();
    return;
  }

  const classId = getQueryParam('id') || String(classes[0].id);
  if (selector) {
    selector.innerHTML = classes.map((c) => `<option value="${escapeHtml(c.id)}" ${String(c.id) === String(classId) ? 'selected' : ''}>${escapeHtml(c.name)}</option>`).join('');
    selector.addEventListener('change', () => {
      window.location.href = `/teacher/class-students?id=${encodeURIComponent(selector.value)}`;
    });
  }

  const draw = async () => {
    const [clsRes, studentsRes] = await Promise.all([
      classService.getById(classId),
      classService.getStudents(classId),
    ]);
    if (clsRes.success && titleEl) titleEl.textContent = clsRes.data.name;

    const students = studentsRes.success ? studentsRes.data || [] : [];
    if (!students.length) {
      tableEl.innerHTML = '<div class="empty-state"><div class="empty-state-icon"><i data-lucide="users"></i></div><div class="empty-state-title">Belum ada anggota siswa</div><p class="empty-state-desc">Bagikan kode atau link undangan kelas agar siswa dapat bergabung.</p></div>';
      refreshIcons();
      return;
    }

    tableEl.innerHTML = `<div class="table-wrap"><table class="table">
      <thead><tr><th>Siswa</th><th>NIS</th><th>Email</th><th>Tugas Dikumpulkan</th><th>Rata-rata Nilai</th><th>Aksi</th></tr></thead>
      <tbody>
        ${students.map((s) => `
          <tr>
            <td><div class="row"><span class="avatar avatar--sm">${escapeHtml(s.initials)}</span><span class="fw-600">${escapeHtml(s.name)}</span></div></td>
            <td>${escapeHtml(s.nis || '-')}</td>
            <td>${escapeHtml(s.email)}</td>
            <td>${s.submittedCount}/${s.totalAssignments}</td>
            <td class="fw-700">${s.avgScore !== null ? s.avgScore : '-'}</td>
            <td>
              <button type="button" class="btn btn-sm btn-danger-outline" data-remove-student="${escapeHtml(s.id)}" data-student-name="${escapeHtml(s.name)}">
                <i data-lucide="user-minus"></i> Keluarkan
              </button>
            </td>
          </tr>`).join('')}
      </tbody>
    </table></div>`;
    refreshIcons();

    tableEl.querySelectorAll('[data-remove-student]').forEach((btn) => {
      btn.addEventListener('click', async () => {
        const sid = btn.getAttribute('data-remove-student');
        const sname = btn.getAttribute('data-student-name');
        const ok = await confirmDialog({
          title: 'Keluarkan Siswa dari Kelas?',
          message: `${sname} akan dihapus dari daftar anggota kelas ini.`,
          confirmText: 'Ya, Keluarkan',
          variant: 'danger',
        });
        if (!ok) return;
        const r = await classService.removeStudent(classId, sid);
        if (r.success) {
          toast.success('Siswa Dikeluarkan', r.message);
          draw();
        } else {
          toast.danger('Gagal', r.message);
        }
      });
    });
  };

  await draw();
}

async function renderMaterials() {
  const tableEl = document.getElementById('teacher-materials-table');
  const classFilter = document.getElementById('teacher-mat-class-filter');
  if (!tableEl) return;

  const clsRes = await classService.list();
  const classes = clsRes.success ? clsRes.data || [] : [];
  if (classFilter) {
    classFilter.innerHTML = '<option value="">Semua Kelas</option>' + classes.map((c) => `<option value="${escapeHtml(c.id)}">${escapeHtml(c.name)}</option>`).join('');
  }

  const draw = async () => {
    const res = await materialService.list({ classId: classFilter ? classFilter.value : '' });
    if (!res.success) {
      tableEl.innerHTML = `<div class="alert alert-danger" style="margin:16px;"><i data-lucide="alert-circle"></i><div class="alert-content">${escapeHtml(res.message)}</div></div>`;
      refreshIcons();
      return;
    }

    const mats = res.data || [];
    if (!mats.length) {
      tableEl.innerHTML = '<div class="empty-state"><div class="empty-state-icon"><i data-lucide="book-x"></i></div><div class="empty-state-title">Belum ada materi</div><p class="empty-state-desc">Tambahkan materi pembelajaran pertama untuk kelas Anda.</p><a href="/teacher/material-create" class="btn btn-secondary"><i data-lucide="plus"></i> Tambah Materi</a></div>';
      refreshIcons();
      return;
    }

    tableEl.innerHTML = `<div class="table-wrap"><table class="table">
      <thead><tr><th>Urutan</th><th>Judul Materi</th><th>Kelas</th><th>Status</th><th>Diperbarui</th><th>Aksi</th></tr></thead>
      <tbody>
        ${mats.map((m) => `
          <tr>
            <td>#${escapeHtml(m.order)}</td>
            <td><div class="fw-600">${escapeHtml(m.title)}</div><div class="text-small text-muted">${escapeHtml(m.description)}</div></td>
            <td>${escapeHtml(m.className)}</td>
            <td>${renderStatusBadge(m.status)}</td>
            <td>${escapeHtml(formatDate(m.updatedAt))}</td>
            <td>
              <div class="table-actions">
                <a href="/teacher/material-edit?id=${encodeURIComponent(m.id)}" class="btn btn-sm btn-outline">Edit</a>
                <button type="button" class="btn btn-sm btn-danger-outline" data-delete-mat="${escapeHtml(m.id)}" data-mat-title="${escapeHtml(m.title)}">Hapus</button>
              </div>
            </td>
          </tr>`).join('')}
      </tbody>
    </table></div>`;
    refreshIcons();

    tableEl.querySelectorAll('[data-delete-mat]').forEach((btn) => {
      btn.addEventListener('click', async () => {
        const id = btn.getAttribute('data-delete-mat');
        const title = btn.getAttribute('data-mat-title');
        const ok = await confirmDialog({
          title: 'Hapus Materi?',
          message: `Materi "${title}" akan dihapus permanen dari database.`,
          confirmText: 'Ya, Hapus',
          variant: 'danger',
        });
        if (!ok) return;
        const r = await materialService.remove(id);
        if (r.success) {
          toast.success('Materi Dihapus', r.message);
          draw();
        } else {
          toast.danger('Gagal', r.message);
        }
      });
    });
  };

  if (classFilter) classFilter.addEventListener('change', draw);
  await draw();
}

async function renderMaterialCreate() {
  const form = document.getElementById('teacher-material-create-form');
  if (!form) return;

  const clsSelect = form.querySelector('[name="classId"]');
  const clsRes = await classService.list();
  const classes = clsRes.success ? clsRes.data || [] : [];
  const selectedClass = getQueryParam('class_id');

  if (!classes.length) {
    form.innerHTML = '<div class="alert alert-warning"><i data-lucide="alert-triangle"></i><div class="alert-content">Buat kelas terlebih dahulu sebelum menambahkan materi. <a href="/teacher/class-create" class="fw-700">Buat Kelas Baru</a></div></div>';
    refreshIcons();
    return;
  }

  if (clsSelect) {
    clsSelect.innerHTML = classes.map((c) => `<option value="${escapeHtml(c.id)}" ${String(c.id) === String(selectedClass) ? 'selected' : ''}>${escapeHtml(c.name)}</option>`).join('');
  }

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    if (!validateForm(form, {
      classId: { required: true },
      title: { required: true, minLength: 3 },
      content: { required: true, minLength: 5 },
    })) return;

    const btn = form.querySelector('button[type="submit"]');
    if (btn) btn.disabled = true;

    const fd = new FormData();
    fd.append('classId', form.querySelector('[name="classId"]').value);
    fd.append('title', form.querySelector('[name="title"]').value);
    fd.append('description', form.querySelector('[name="description"]').value);
    fd.append('order', form.querySelector('[name="order"]').value || '1');
    fd.append('duration', form.querySelector('[name="duration"]').value || '15 menit');
    fd.append('status', form.querySelector('[name="status"]').value);
    fd.append('mediaCaption', form.querySelector('[name="mediaCaption"]').value);
    const videoVal = form.querySelector('[name="videoUrl"]')?.value?.trim() || '';
    if (videoVal) fd.append('videoUrl', videoVal);
    fd.append('content', form.querySelector('[name="content"]').value);
    const fileInput = form.querySelector('[name="attachment"]');
    if (fileInput && fileInput.files && fileInput.files[0]) {
      fd.append('attachment', fileInput.files[0]);
    }

    const r = await materialService.create(fd);

    if (btn) btn.disabled = false;
    if (!r.success) {
      toast.danger('Gagal Menyimpan Materi', r.message);
      applyServerErrors(form, r.errors);
      return;
    }

    toast.success('Materi Disimpan', r.message);
    setTimeout(() => { window.location.href = '/teacher/materials'; }, 550);
  });
}

async function renderMaterialEdit() {
  const form = document.getElementById('teacher-material-edit-form');
  if (!form) return;
  const matId = getQueryParam('id');
  if (!matId) {
    form.innerHTML = '<div class="alert alert-warning"><i data-lucide="alert-triangle"></i><div class="alert-content">ID materi tidak ditemukan.</div></div>';
    refreshIcons();
    return;
  }

  const [clsRes, matRes] = await Promise.all([classService.list(), materialService.getById(matId)]);
  if (!matRes.success) {
    form.innerHTML = `<div class="alert alert-danger"><i data-lucide="alert-circle"></i><div class="alert-content">${escapeHtml(matRes.message)}</div></div>`;
    refreshIcons();
    return;
  }

  const m = matRes.data;
  const clsSelect = form.querySelector('[name="classId"]');
  if (clsSelect) {
    clsSelect.innerHTML = (clsRes.data || [])
      .map((c) => `<option value="${escapeHtml(c.id)}" ${String(c.id) === String(m.classId) ? 'selected' : ''}>${escapeHtml(c.name)}</option>`)
      .join('');
  }
  form.querySelector('[name="title"]').value = m.title || '';
  form.querySelector('[name="description"]').value = m.description || '';
  form.querySelector('[name="order"]').value = m.order || 1;
  form.querySelector('[name="duration"]').value = m.duration || '15 menit';
  form.querySelector('[name="status"]').value = m.status || 'published';
  if (form.querySelector('[name="videoUrl"]')) {
    form.querySelector('[name="videoUrl"]').value = m.videoUrl || '';
  }
  form.querySelector('[name="mediaCaption"]').value = m.mediaCaption || '';
  form.querySelector('[name="content"]').value = m.content || '';
  const curFileEl = document.getElementById('edit-mat-current-file');
  if (curFileEl && m.hasAttachment) {
    curFileEl.innerHTML = `File saat ini: <a href="${escapeHtml(m.downloadUrl)}">${escapeHtml(m.attachmentName)}</a>`;
  }

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    if (!validateForm(form, { title: { required: true }, content: { required: true } })) return;

    const btn = form.querySelector('button[type="submit"]');
    if (btn) btn.disabled = true;

    const fd = new FormData();
    fd.append('classId', form.querySelector('[name="classId"]').value);
    fd.append('title', form.querySelector('[name="title"]').value);
    fd.append('description', form.querySelector('[name="description"]').value);
    fd.append('order', form.querySelector('[name="order"]').value || '1');
    fd.append('duration', form.querySelector('[name="duration"]').value || '15 menit');
    fd.append('status', form.querySelector('[name="status"]').value);
    fd.append('mediaCaption', form.querySelector('[name="mediaCaption"]').value);
    const videoVal = form.querySelector('[name="videoUrl"]')?.value?.trim() || '';
    if (videoVal) fd.append('videoUrl', videoVal);
    fd.append('content', form.querySelector('[name="content"]').value);
    const fileInput = form.querySelector('[name="attachment"]');
    if (fileInput && fileInput.files && fileInput.files[0]) {
      fd.append('attachment', fileInput.files[0]);
    }

    const r = await materialService.update(matId, fd);

    if (btn) btn.disabled = false;
    if (!r.success) {
      toast.danger('Gagal Memperbarui', r.message);
      applyServerErrors(form, r.errors);
      return;
    }

    toast.success('Materi Diperbarui', r.message);
    setTimeout(() => { window.location.href = '/teacher/materials'; }, 550);
  });
}

async function renderAssignments() {
  const tableEl = document.getElementById('teacher-assignments-table');
  const classFilter = document.getElementById('teacher-asg-class-filter');
  if (!tableEl) return;

  const clsRes = await classService.list();
  const classes = clsRes.success ? clsRes.data || [] : [];
  if (classFilter) {
    classFilter.innerHTML = '<option value="">Semua Kelas</option>' + classes.map((c) => `<option value="${escapeHtml(c.id)}">${escapeHtml(c.name)}</option>`).join('');
  }

  const draw = async () => {
    const res = await assignmentService.list({ classId: classFilter ? classFilter.value : '' });
    if (!res.success) {
      tableEl.innerHTML = `<div class="alert alert-danger" style="margin:16px;"><i data-lucide="alert-circle"></i><div class="alert-content">${escapeHtml(res.message)}</div></div>`;
      refreshIcons();
      return;
    }

    const list = res.data || [];
    if (!list.length) {
      tableEl.innerHTML = '<div class="empty-state"><div class="empty-state-icon"><i data-lucide="clipboard-x"></i></div><div class="empty-state-title">Belum ada tugas</div><p class="empty-state-desc">Buat tugas praktik atau teks untuk siswa di kelas Anda.</p><a href="/teacher/assignment-create" class="btn btn-secondary"><i data-lucide="plus"></i> Buat Tugas</a></div>';
      refreshIcons();
      return;
    }

    tableEl.innerHTML = `<div class="table-wrap"><table class="table">
      <thead><tr><th>Tugas</th><th>Kelas</th><th>Jenis</th><th>Deadline</th><th>Pengumpulan</th><th>Aksi</th></tr></thead>
      <tbody>
        ${list.map((a) => `
          <tr>
            <td><div class="fw-600">${escapeHtml(a.title)}</div><div class="text-small text-muted">Skor maks: ${escapeHtml(a.maxScore)}</div></td>
            <td>${escapeHtml(a.className)}</td>
            <td>${renderAssignmentTypeBadge(a.type)}</td>
            <td>${a.dueDate ? escapeHtml(formatDate(a.dueDate, true)) : '-'}</td>
            <td>${a.submissionCount} masuk (${a.gradedCount} dinilai)</td>
            <td>
              <div class="table-actions">
                <a href="/teacher/assignment-detail?id=${encodeURIComponent(a.id)}" class="btn btn-sm btn-secondary">Detail</a>
                <button type="button" class="btn btn-sm btn-danger-outline" data-delete-asg="${escapeHtml(a.id)}" data-asg-title="${escapeHtml(a.title)}">Hapus</button>
              </div>
            </td>
          </tr>`).join('')}
      </tbody>
    </table></div>`;
    refreshIcons();

    tableEl.querySelectorAll('[data-delete-asg]').forEach((btn) => {
      btn.addEventListener('click', async () => {
        const id = btn.getAttribute('data-delete-asg');
        const title = btn.getAttribute('data-asg-title');
        const ok = await confirmDialog({
          title: 'Hapus Tugas?',
          message: `Tugas "${title}" beserta pengumpulannya akan dihapus permanen dari database.`,
          confirmText: 'Ya, Hapus',
          variant: 'danger',
        });
        if (!ok) return;
        const r = await assignmentService.remove(id);
        if (r.success) {
          toast.success('Tugas Dihapus', r.message);
          draw();
        } else {
          toast.danger('Gagal', r.message);
        }
      });
    });
  };

  if (classFilter) classFilter.addEventListener('change', draw);
  await draw();
}

async function renderAssignmentCreate() {
  const form = document.getElementById('teacher-assignment-create-form');
  if (!form) return;

  const clsSelect = form.querySelector('[name="classId"]');
  const exSelect = form.querySelector('[name="practiceExerciseId"]');
  const clsRes = await classService.list();
  const classes = clsRes.success ? clsRes.data || [] : [];
  const selectedClass = getQueryParam('class_id');

  if (!classes.length) {
    form.innerHTML = '<div class="alert alert-warning"><i data-lucide="alert-triangle"></i><div class="alert-content">Buat kelas terlebih dahulu sebelum membuat tugas. <a href="/teacher/class-create" class="fw-700">Buat Kelas Baru</a></div></div>';
    refreshIcons();
    return;
  }

  if (clsSelect) {
    clsSelect.innerHTML = classes.map((c) => `<option value="${escapeHtml(c.id)}" ${String(c.id) === String(selectedClass) ? 'selected' : ''}>${escapeHtml(c.name)}</option>`).join('');
  }
  if (exSelect) {
    exSelect.innerHTML = '<option value="">Tanpa template khusus</option>' + PRACTICE_EXERCISES.map((ex) => `<option value="${escapeHtml(ex.id)}">${escapeHtml(ex.title)}</option>`).join('');
  }
  const typeSelect = form.querySelector('[name="type"]');
  const exGroup = exSelect ? exSelect.closest('.form-group') : null;
  const syncTypeUi = () => {
    if (exGroup && typeSelect) {
      exGroup.style.display = typeSelect.value === 'practice' ? '' : 'none';
    }
  };
  if (typeSelect) {
    typeSelect.addEventListener('change', syncTypeUi);
    syncTypeUi();
  }

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    if (!validateForm(form, {
      classId: { required: true },
      title: { required: true, minLength: 3 },
      instructions: { required: true, minLength: 5 },
      maxScore: { required: true, numeric: true, min: 1, max: 1000 },
    })) return;

    const btn = form.querySelector('button[type="submit"]');
    if (btn) btn.disabled = true;

    const r = await assignmentService.create({
      classId: form.querySelector('[name="classId"]').value,
      title: form.querySelector('[name="title"]').value,
      type: form.querySelector('[name="type"]').value,
      practiceExerciseId: form.querySelector('[name="practiceExerciseId"]')?.value || '',
      description: form.querySelector('[name="description"]').value,
      instructions: form.querySelector('[name="instructions"]').value,
      dueDate: form.querySelector('[name="dueDate"]').value || null,
      maxScore: form.querySelector('[name="maxScore"]').value,
      status: form.querySelector('[name="status"]').value,
    });

    if (btn) btn.disabled = false;
    if (!r.success) {
      toast.danger('Gagal Membuat Tugas', r.message);
      applyServerErrors(form, r.errors);
      return;
    }

    toast.success('Tugas Disimpan', r.message);
    setTimeout(() => { window.location.href = `/teacher/assignment-detail?id=${encodeURIComponent(r.data.id)}`; }, 550);
  });
}

async function renderAssignmentDetail() {
  const asgId = getQueryParam('id');
  const root = document.getElementById('teacher-assignment-detail-root');
  if (!root) return;
  if (!asgId) {
    root.innerHTML = '<div class="alert alert-warning"><i data-lucide="alert-triangle"></i><div class="alert-content">ID tugas tidak ditemukan.</div></div>';
    refreshIcons();
    return;
  }

  const [asgRes, subRes] = await Promise.all([
    assignmentService.getById(asgId),
    submissionService.list({ assignmentId: asgId }),
  ]);
  if (!asgRes.success) {
    root.innerHTML = `<div class="alert alert-danger"><i data-lucide="alert-circle"></i><div class="alert-content">${escapeHtml(asgRes.message)}</div></div>`;
    refreshIcons();
    return;
  }

  const asg = asgRes.data;
  const subs = subRes.success ? subRes.data || [] : [];

  root.innerHTML = `
    <div class="card mb-5">
      <div class="card-body stack">
        <div class="row-between">
          <div class="row-wrap">${renderAssignmentTypeBadge(asg.type)} ${renderStatusBadge(asg.status)}</div>
          <a href="/teacher/assignments" class="btn btn-sm btn-outline"><i data-lucide="arrow-left"></i> Daftar Tugas</a>
        </div>
        <h1>${escapeHtml(asg.title)}</h1>
        <p class="text-small">${escapeHtml(asg.className)} • ${asg.dueDate ? `Deadline: <strong>${escapeHtml(formatDate(asg.dueDate, true))}</strong>` : 'Tanpa deadline'} • Skor Maks: <strong>${escapeHtml(asg.maxScore)}</strong></p>
        <div class="alert alert-info"><i data-lucide="info"></i><div class="alert-content"><p style="white-space:pre-line;">${escapeHtml(asg.instructions)}</p></div></div>
      </div>
    </div>

    <div class="card">
      <div class="card-header"><span class="card-title"><i data-lucide="inbox"></i> Pengumpulan Siswa (${subs.length})</span></div>
      ${subs.length
        ? `<div class="table-wrap"><table class="table">
            <thead><tr><th>Siswa</th><th>Waktu Kumpul</th><th>Status</th><th>Nilai</th><th>Aksi</th></tr></thead>
            <tbody>
              ${subs.map((s) => `
                <tr>
                  <td class="fw-600">${escapeHtml(s.studentName)}</td>
                  <td>${escapeHtml(formatDate(s.submittedAt, true))}</td>
                  <td>${renderStatusBadge(s.status)}</td>
                  <td class="fw-700">${s.score !== null ? `${s.score}/${s.maxScore}` : '-'}</td>
                  <td><a href="/teacher/submission-review?id=${encodeURIComponent(s.id)}" class="btn btn-sm btn-secondary">Periksa &amp; Nilai</a></td>
                </tr>`).join('')}
            </tbody>
          </table></div>`
        : '<div class="empty-state"><p class="empty-state-desc">Belum ada siswa yang mengumpulkan tugas ini.</p></div>'}
    </div>
  `;
  refreshIcons();
}

async function renderSubmissions() {
  const tableEl = document.getElementById('teacher-submissions-table');
  const classFilter = document.getElementById('teacher-sub-class-filter');
  const statusFilter = document.getElementById('teacher-sub-status-filter');
  if (!tableEl) return;

  const clsRes = await classService.list();
  const classes = clsRes.success ? clsRes.data || [] : [];
  if (classFilter) {
    classFilter.innerHTML = '<option value="">Semua Kelas</option>' + classes.map((c) => `<option value="${escapeHtml(c.id)}">${escapeHtml(c.name)}</option>`).join('');
  }

  const draw = async () => {
    const res = await submissionService.list({
      classId: classFilter ? classFilter.value : '',
      status: statusFilter ? statusFilter.value : '',
    });
    if (!res.success) {
      tableEl.innerHTML = `<div class="alert alert-danger" style="margin:16px;"><i data-lucide="alert-circle"></i><div class="alert-content">${escapeHtml(res.message)}</div></div>`;
      refreshIcons();
      return;
    }

    const subs = res.data || [];
    if (!subs.length) {
      tableEl.innerHTML = '<div class="empty-state"><div class="empty-state-icon"><i data-lucide="inbox"></i></div><div class="empty-state-title">Tidak ada pengumpulan</div><p class="empty-state-desc">Belum ada pekerjaan siswa yang masuk.</p></div>';
      refreshIcons();
      return;
    }

    tableEl.innerHTML = `<div class="table-wrap"><table class="table">
      <thead><tr><th>Siswa</th><th>Tugas</th><th>Kelas</th><th>Waktu Kumpul</th><th>Status</th><th>Nilai</th><th>Aksi</th></tr></thead>
      <tbody>
        ${subs.map((s) => `
          <tr>
            <td><div class="fw-600">${escapeHtml(s.studentName)}</div><div class="text-small text-muted">NIS: ${escapeHtml(s.studentNis)}</div></td>
            <td>${escapeHtml(s.assignmentTitle)}</td>
            <td>${escapeHtml(s.className)}</td>
            <td>${escapeHtml(formatDate(s.submittedAt, true))}</td>
            <td>${renderStatusBadge(s.status)}</td>
            <td class="fw-700">${s.score !== null ? `${s.score}/${s.maxScore}` : '-'}</td>
            <td><a href="/teacher/submission-review?id=${encodeURIComponent(s.id)}" class="btn btn-sm btn-secondary">${s.status === 'graded' ? 'Ubah Nilai' : 'Nilai'}</a></td>
          </tr>`).join('')}
      </tbody>
    </table></div>`;
    refreshIcons();
  };

  if (classFilter) classFilter.addEventListener('change', draw);
  if (statusFilter) statusFilter.addEventListener('change', draw);
  realtime.on('poll:tick', () => draw());
  await draw();
}

async function renderSubmissionReview() {
  const subId = getQueryParam('id');
  const root = document.getElementById('teacher-review-root');
  if (!root) return;
  if (!subId) {
    root.innerHTML = '<div class="alert alert-warning"><i data-lucide="alert-triangle"></i><div class="alert-content">ID pengumpulan tidak ditemukan.</div></div>';
    refreshIcons();
    return;
  }

  const res = await submissionService.getById(subId);
  if (!res.success) {
    root.innerHTML = `<div class="alert alert-danger"><i data-lucide="alert-circle"></i><div class="alert-content">${escapeHtml(res.message)}</div></div>`;
    refreshIcons();
    return;
  }

  let sub = res.data;

  root.innerHTML = `
    <div class="review-layout">
      <div class="card">
        <div class="card-header">
          <span class="card-title"><i data-lucide="file-code-2"></i> Jawaban Siswa</span>
          <div class="row-wrap">
            ${renderAssignmentTypeBadge(sub.assignmentType)}
            <span id="review-status-badge">${renderStatusBadge(sub.status)}</span>
          </div>
        </div>
        <div class="card-body stack">
          <div>
            <h2>${escapeHtml(sub.assignmentTitle)}</h2>
            <p class="text-small mt-2">Siswa: <strong>${escapeHtml(sub.studentName)}</strong> (${escapeHtml(sub.studentNis)}) • ${escapeHtml(sub.className)} • Dikumpulkan: ${escapeHtml(formatDate(sub.submittedAt, true))}</p>
          </div>
          ${sub.isLate ? '<div class="alert alert-warning"><i data-lucide="alert-triangle"></i><div class="alert-content">Pengumpulan ini tercatat melewati tenggat waktu (terlambat).</div></div>' : ''}
          ${sub.attachmentName ? `<a href="${escapeHtml(sub.downloadUrl)}" class="btn btn-sm btn-outline" style="width:fit-content;"><i data-lucide="download"></i> Unduh File: ${escapeHtml(sub.attachmentName)}</a>` : ''}
          <div>
            <div class="form-label mb-2">Kode / Jawaban yang Dikumpulkan</div>
            <pre class="code-box">${escapeHtml(sub.content || '(File lampiran saja)')}</pre>
          </div>
          ${sub.assignmentType === 'practice' && sub.content ? `
            <div>
              <div class="form-label mb-2">Live Preview Hasil HTML (Sandboxed)</div>
              <iframe class="review-preview-frame" sandbox="" referrerpolicy="no-referrer" title="Preview kode siswa" srcdoc="${escapeHtml(sanitizePreviewHtml(sub.content))}"></iframe>
            </div>` : ''}
        </div>
      </div>

      <aside class="grading-panel card">
        <div class="card-header"><span class="card-title"><i data-lucide="award"></i> Form Penilaian</span></div>
        <div class="card-body stack">
          <form id="teacher-grading-form" class="stack" novalidate>
            <div class="form-group">
              <label class="form-label" for="grade-score">Nilai Numerik (0 – ${escapeHtml(sub.maxScore)}) <span class="form-required">*</span></label>
              <div class="score-input-row">
                <input id="grade-score" name="score" type="number" min="0" max="${escapeHtml(sub.maxScore)}" step="0.01" class="form-control" value="${sub.score !== null ? escapeHtml(sub.score) : ''}" placeholder="0">
                <span class="score-max-label">/ ${escapeHtml(sub.maxScore)}</span>
              </div>
              <span class="form-error" data-error-for="score"></span>
            </div>

            <div class="form-group">
              <label class="form-label" for="grade-feedback">Feedback Guru</label>
              <textarea id="grade-feedback" name="feedback" class="form-control" rows="4" placeholder="Berikan apresiasi atau saran perbaikan untuk siswa...">${escapeHtml(sub.feedback || '')}</textarea>
            </div>

            <button type="submit" class="btn btn-secondary btn-lg w-full">
              <i data-lucide="save"></i> ${sub.status === 'graded' ? 'Perbarui Penilaian' : 'Simpan Penilaian'}
            </button>
          </form>

          <div>
            <div class="form-label">Riwayat Perubahan Nilai</div>
            <div id="review-grade-history"></div>
          </div>
        </div>
      </aside>
    </div>
  `;
  refreshIcons();

  const historyEl = document.getElementById('review-grade-history');
  renderGradeHistory(historyEl, sub.gradeHistory || []);

  bindGradingForm({
    form: document.getElementById('teacher-grading-form'),
    submission: sub,
    onSaved: (updated) => {
      sub = {
        ...sub,
        score: updated.score,
        feedback: updated.feedback,
        status: 'graded',
        gradedAt: updated.gradedAt,
        gradeHistory: updated.gradeHistory,
      };
      const badgeEl = document.getElementById('review-status-badge');
      if (badgeEl) badgeEl.innerHTML = renderStatusBadge('graded');
      renderGradeHistory(historyEl, updated.gradeHistory || []);
      refreshIcons();
    },
  });
}

async function renderGrades() {
  const classFilter = document.getElementById('teacher-grade-class-filter');
  const tableEl = document.getElementById('teacher-grades-table');
  const chartEl = document.getElementById('teacher-grades-chart');
  if (!tableEl) return;

  const draw = async (selectedClass = '') => {
    const res = await gradeService.getTeacherSummary(selectedClass);
    if (!res.success) {
      if (res.status === 401) {
        window.location.href = '/login';
        return;
      }
      tableEl.innerHTML = `<div class="alert alert-danger" style="margin:16px;"><i data-lucide="alert-circle"></i><div class="alert-content">${escapeHtml(res.message)}</div></div>`;
      refreshIcons();
      return;
    }
    const { classes, rows } = res.data;

    if (classFilter && !classFilter.dataset.ready) {
      classFilter.innerHTML = '<option value="">Semua Kelas Saya</option>' + classes.map((c) => `<option value="${escapeHtml(c.id)}">${escapeHtml(c.name)}</option>`).join('');
      classFilter.dataset.ready = '1';
      classFilter.addEventListener('change', () => draw(classFilter.value));
    }

    if (chartEl) {
      const items = rows
        .filter((r) => r.avgScore !== null)
        .map((r) => ({
          label: r.studentName.split(' ')[0],
          valueText: String(r.avgScore),
          percent: r.avgScore,
        }));
      renderBarChart(chartEl, items);
    }

    tableEl.innerHTML = rows.length
      ? `<div class="table-wrap"><table class="table">
          <thead><tr><th>Siswa</th><th>NIS</th><th>Kelas</th><th>Tugas Masuk</th><th>Dinilai</th><th>Rata-rata</th></tr></thead>
          <tbody>
            ${rows.map((r) => `
              <tr>
                <td class="fw-600">${escapeHtml(r.studentName)}</td>
                <td>${escapeHtml(r.nis)}</td>
                <td>${escapeHtml(r.className)}</td>
                <td>${r.submittedCount}/${r.scores.length}</td>
                <td>${r.gradedCount}/${r.scores.length}</td>
                <td class="fw-700">${r.avgScore !== null ? r.avgScore : '-'}</td>
              </tr>`).join('')}
          </tbody>
        </table></div>`
      : '<div class="empty-state"><p class="empty-state-desc">Belum ada data nilai siswa.</p></div>';
  };

  await draw('');
  realtime.on('poll:tick', () => draw(classFilter ? classFilter.value : ''));
}

function renderProfile() {
  const form = document.getElementById('teacher-profile-form');
  if (form) {
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (!validateForm(form, { name: { required: true, minLength: 3 } })) return;

      const btn = form.querySelector('button[type="submit"]');
      if (btn) btn.disabled = true;

      const res = await authService.updateProfile({
        name: form.querySelector('[name="name"]').value,
        nip: form.querySelector('[name="nip"]')?.value || '',
        specialty: form.querySelector('[name="specialty"]')?.value || '',
        phone: form.querySelector('[name="phone"]')?.value || '',
        bio: form.querySelector('[name="bio"]')?.value || '',
      });

      if (btn) btn.disabled = false;
      if (!res.success) {
        toast.danger('Gagal Memperbarui Profil', res.message);
        applyServerErrors(form, res.errors);
        return;
      }
      toast.success('Profil Diperbarui', res.message);
      setTimeout(() => window.location.reload(), 600);
    });
  }

  bindChangePasswordForm();
}
