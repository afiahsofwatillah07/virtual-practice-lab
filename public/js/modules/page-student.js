/**
 * Student Page Controllers — Virtual Practice Lab (100% Real Laravel API & MySQL)
 * Tidak ada mock data maupun fallback localStorage.
 */

import { classService } from '../services/classService.js';
import { materialService } from '../services/materialService.js';
import { assignmentService } from '../services/assignmentService.js';
import { submissionService } from '../services/submissionService.js';
import { gradeService } from '../services/gradeService.js';
import { authService } from '../services/authService.js';
import {
  escapeHtml,
  sanitizePreviewHtml,
  isSafeHttpUrl,
  formatDate,
  formatRelativeTime,
  getQueryParam,
  renderStatusBadge,
  renderAssignmentTypeBadge,
  renderBarChart,
  refreshIcons,
} from './ui-helpers.js';
import { validateForm, applyServerErrors } from './form-validation.js';
import { confirmDialog } from './modal.js';
import { toast } from './toast.js';
import { initClassJoinPage } from './class-invitation.js';
import { initPracticeLab } from './practice-editor.js';
import { realtime } from './realtime.js';

export function initStudentPages(pageId, user) {
  if (!user) return;
  if (pageId === 'student-dashboard') renderDashboard();
  if (pageId === 'student-classes') renderClasses();
  if (pageId === 'student-class-join') initClassJoinPage();
  if (pageId === 'student-class-detail') renderClassDetail();
  if (pageId === 'student-materials') renderMaterials();
  if (pageId === 'student-material-detail') renderMaterialDetail();
  if (pageId === 'student-practice') initPracticeLab();
  if (pageId === 'student-assignments') renderAssignments();
  if (pageId === 'student-assignment-detail') renderAssignmentDetail();
  if (pageId === 'student-submission-detail') renderSubmissionDetail();
  if (pageId === 'student-grades') renderGrades();
  if (pageId === 'student-profile') renderProfile();
}

async function renderDashboard() {
  const load = async () => {
    const [clsRes, matRes, asgRes, gradeRes, actRes] = await Promise.all([
      classService.list(),
      materialService.list(),
      assignmentService.list(),
      gradeService.getStudentSummary(),
      gradeService.getActivities(),
    ]);

    if ([clsRes, matRes, asgRes, gradeRes, actRes].some((r) => r.status === 401)) {
      window.location.href = '/login';
      return;
    }

    const failed = [clsRes, matRes, asgRes, gradeRes, actRes].find((r) => !r.success);
    if (failed) {
      const classGridErr = document.getElementById('student-dashboard-classes');
      if (classGridErr) {
        classGridErr.innerHTML = `<div class="alert alert-danger" style="grid-column:1/-1;"><i data-lucide="alert-circle"></i><div class="alert-content">${escapeHtml(failed.message)}</div></div>`;
        refreshIcons();
      }
      return;
    }

    const classes = clsRes.success ? clsRes.data || [] : [];
    const materials = matRes.success ? matRes.data || [] : [];
    const assignments = asgRes.success ? asgRes.data || [] : [];
    const summary = gradeRes.success ? gradeRes.data : { rows: [], stats: {} };
    const activities = actRes.success ? actRes.data || [] : [];

    const setStat = (id, val) => {
      const el = document.getElementById(id);
      if (el) el.textContent = String(val);
    };

    const activeTasks = assignments.filter((a) => a.studentStatus === 'not_started' || a.studentStatus === 'in_progress');
    const doneTasks = assignments.filter((a) => a.studentStatus === 'submitted' || a.studentStatus === 'graded');
    const latestGraded = (summary.rows || []).find((r) => r.score !== null);

    setStat('stat-student-classes', classes.length);
    setStat('stat-student-materials', materials.length);
    setStat('stat-student-active-tasks', activeTasks.length);
    setStat('stat-student-done-tasks', doneTasks.length);
    setStat('stat-student-latest-grade', latestGraded ? `${latestGraded.score}/${latestGraded.maxScore}` : '-');
    setStat('student-progress-pct', `${summary.stats?.materialProgress || 0}%`);

    const progressBar = document.getElementById('student-progress-bar');
    if (progressBar) progressBar.style.width = `${summary.stats?.materialProgress || 0}%`;

    const nextMat = materials.find((m) => !m.isCompleted) || materials[0];
    const contEl = document.getElementById('student-continue-card');
    if (contEl) {
      if (nextMat) {
        contEl.innerHTML = `
          <div class="continue-info">
            <div class="continue-icon"><i data-lucide="book-open"></i></div>
            <div style="min-width:0;">
              <div class="text-small text-primary fw-600">Lanjutkan Belajar • ${escapeHtml(nextMat.subject)}</div>
              <h3 style="margin-top:2px;">${escapeHtml(nextMat.title)}</h3>
              <p class="text-small mt-2">${escapeHtml(nextMat.description)}</p>
            </div>
          </div>
          <div class="row-wrap">
            <a href="/student/material-detail?id=${encodeURIComponent(nextMat.id)}" class="btn btn-primary"><i data-lucide="play"></i> Baca Materi</a>
            <a href="/student/practice" class="btn btn-outline"><i data-lucide="code-2"></i> Buka Virtual Lab</a>
          </div>
        `;
      } else {
        contEl.innerHTML = `
          <div class="continue-info">
            <div class="continue-icon"><i data-lucide="code-2"></i></div>
            <div>
              <h3>Belum Ada Materi di Kelas Anda</h3>
              <p class="text-small">Bergabunglah ke kelas menggunakan kode undangan guru atau mulai berlatih HTML mandiri di Virtual Lab.</p>
            </div>
          </div>
          <div class="row-wrap">
            <a href="/student/class-join" class="btn btn-outline"><i data-lucide="user-plus"></i> Gabung Kelas</a>
            <a href="/student/practice" class="btn btn-primary"><i data-lucide="play"></i> Buka Virtual Lab</a>
          </div>
        `;
      }
    }

    const classGrid = document.getElementById('student-dashboard-classes');
    if (classGrid) {
      if (!classes.length) {
        classGrid.innerHTML = `
          <div class="card" style="grid-column: 1 / -1;">
            <div class="empty-state">
              <div class="empty-state-icon"><i data-lucide="school"></i></div>
              <div class="empty-state-title">Belum bergabung ke kelas</div>
              <p class="empty-state-desc">Gunakan link atau kode undangan dari guru untuk mulai mengikuti kelas mata pelajaran Anda.</p>
              <a href="/student/class-join" class="btn btn-primary"><i data-lucide="user-plus"></i> Gabung Kelas</a>
            </div>
          </div>`;
      } else {
        classGrid.innerHTML = classes
          .map(
            (cls) => `
            <article class="class-card">
              <div class="class-card-accent"></div>
              <div class="class-card-body">
                <div class="row-between">
                  <span class="badge badge-primary"><i data-lucide="layers"></i> Kelas ${escapeHtml(cls.gradeLevel || '-')}</span>
                  ${renderStatusBadge(cls.status)}
                </div>
                <div class="class-card-title">${escapeHtml(cls.name)}</div>
                <p class="text-small">${escapeHtml(cls.teacherName)}</p>
                <div class="class-card-meta">
                  <span><i data-lucide="book-open"></i> ${cls.materialsCount} materi</span>
                  <span><i data-lucide="clipboard-list"></i> ${cls.assignmentsCount} tugas</span>
                </div>
              </div>
              <div class="class-card-footer">
                <span class="text-small text-muted">${escapeHtml(cls.semester || '')} ${escapeHtml(cls.academicYear || '')}</span>
                <a href="/student/class-detail?id=${encodeURIComponent(cls.id)}" class="btn btn-sm btn-outline">Buka Kelas</a>
              </div>
            </article>`
          )
          .join('');
      }
    }

    const deadlineEl = document.getElementById('student-dashboard-deadlines');
    if (deadlineEl) {
      const upcoming = assignments.slice(0, 5);
      deadlineEl.innerHTML = upcoming.length
        ? upcoming
            .map(
              (asg) => `
              <div class="deadline-item">
                <div class="deadline-item-main">
                  <div class="deadline-title">${escapeHtml(asg.title)}</div>
                  <div class="deadline-sub">${escapeHtml(asg.subject)} • ${asg.dueDate ? `Tenggat ${escapeHtml(formatDate(asg.dueDate, true))}` : 'Tanpa tenggat'}</div>
                </div>
                <div class="row-wrap">
                  ${renderStatusBadge(asg.studentStatus)}
                  <a href="/student/assignment-detail?id=${encodeURIComponent(asg.id)}" class="btn btn-sm btn-outline">Detail</a>
                </div>
              </div>`
            )
            .join('')
        : '<div class="empty-state" style="padding:24px;"><p class="empty-state-desc">Belum ada tugas yang tersedia.</p></div>';
    }

    const actEl = document.getElementById('student-dashboard-activities');
    if (actEl) {
      actEl.innerHTML = activities.length
        ? activities
            .slice(0, 6)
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
  const container = document.getElementById('student-classes-list');
  const searchInput = document.getElementById('student-class-search');
  if (!container) return;

  const res = await classService.list();
  if (!res.success) {
    container.innerHTML = `<div class="alert alert-danger" style="grid-column:1/-1;"><i data-lucide="alert-circle"></i><div class="alert-content">${escapeHtml(res.message)}</div></div>`;
    refreshIcons();
    return;
  }
  const classes = res.data || [];

  const draw = () => {
    const q = (searchInput ? searchInput.value : '').trim().toLowerCase();
    const filtered = classes.filter(
      (c) =>
        c.name.toLowerCase().includes(q)
        || (c.subject || '').toLowerCase().includes(q)
        || (c.teacherName || '').toLowerCase().includes(q)
    );

    if (!filtered.length) {
      container.innerHTML = `
        <div class="card" style="grid-column: 1 / -1;">
          <div class="empty-state">
            <div class="empty-state-icon"><i data-lucide="school"></i></div>
            <div class="empty-state-title">${classes.length ? 'Kelas tidak ditemukan' : 'Belum ada kelas yang diikuti'}</div>
            <p class="empty-state-desc">Gunakan link atau kode undangan dari guru untuk bergabung ke kelas.</p>
            <a href="/student/class-join" class="btn btn-primary"><i data-lucide="user-plus"></i> Gabung Kelas Baru</a>
          </div>
        </div>`;
      refreshIcons();
      return;
    }

    container.innerHTML = filtered
      .map(
        (cls) => `
        <article class="class-card">
          <div class="class-card-accent"></div>
          <div class="class-card-body">
            <div class="row-between">
              <span class="badge badge-primary"><i data-lucide="layers"></i> Tingkat ${escapeHtml(cls.gradeLevel || '-')}</span>
              ${renderStatusBadge(cls.status)}
            </div>
            <h3 class="class-card-title">${escapeHtml(cls.name)}</h3>
            <p class="text-small">${escapeHtml(cls.description || 'Belum ada deskripsi kelas.')}</p>
            <div class="class-card-meta">
              <span><i data-lucide="user"></i> ${escapeHtml(cls.teacherName)}</span>
              <span><i data-lucide="book-open"></i> ${cls.materialsCount} materi</span>
              <span><i data-lucide="clipboard-list"></i> ${cls.assignmentsCount} tugas</span>
            </div>
          </div>
          <div class="class-card-footer">
            <span class="text-small text-muted">${escapeHtml(cls.semester || '')} ${escapeHtml(cls.academicYear || '')}</span>
            <a href="/student/class-detail?id=${encodeURIComponent(cls.id)}" class="btn btn-sm btn-primary">Masuk Kelas</a>
          </div>
        </article>`
      )
      .join('');
    refreshIcons();
  };

  if (searchInput) searchInput.addEventListener('input', draw);
  draw();
}

async function renderClassDetail() {
  const classId = getQueryParam('id');
  const root = document.getElementById('student-class-detail-root');
  if (!root) return;

  if (!classId) {
    root.innerHTML = '<div class="alert alert-warning"><i data-lucide="alert-triangle"></i><div class="alert-content">ID kelas tidak ditemukan. Silakan pilih kelas dari halaman Kelas Saya.</div></div>';
    refreshIcons();
    return;
  }

  const clsRes = await classService.getById(classId);
  if (!clsRes.success) {
    root.innerHTML = `<div class="alert alert-danger"><i data-lucide="alert-circle"></i><div class="alert-content">${escapeHtml(clsRes.message)}</div></div>`;
    refreshIcons();
    return;
  }

  const cls = clsRes.data;
  const [matRes, asgRes] = await Promise.all([
    materialService.list({ classId: cls.id }),
    assignmentService.list({ classId: cls.id }),
  ]);
  const materials = matRes.success ? matRes.data || [] : [];
  const assignments = asgRes.success ? asgRes.data || [] : [];

  root.innerHTML = `
    <div class="card mb-5">
      <div class="class-card-accent"></div>
      <div class="card-body">
        <div class="row-between mb-3">
          <div class="row-wrap">
            <span class="badge badge-primary"><i data-lucide="layers"></i> Tingkat ${escapeHtml(cls.gradeLevel || '-')}</span>
            <span class="badge badge-neutral"><i data-lucide="calendar"></i> ${escapeHtml(cls.semester || '')} ${escapeHtml(cls.academicYear || '')}</span>
            ${renderStatusBadge(cls.status)}
          </div>
          <a href="/student/classes" class="btn btn-sm btn-outline"><i data-lucide="arrow-left"></i> Daftar Kelas</a>
        </div>
        <h1>${escapeHtml(cls.name)}</h1>
        <p class="mt-2">${escapeHtml(cls.description || 'Belum ada deskripsi kelas.')}</p>
        <div class="class-card-meta mt-4">
          <span><i data-lucide="user"></i> Pengampu: <strong>${escapeHtml(cls.teacherName)}</strong></span>
          <span><i data-lucide="users"></i> ${cls.studentsCount} siswa</span>
          <span><i data-lucide="book-open"></i> ${materials.length} materi terbit</span>
          <span><i data-lucide="clipboard-list"></i> ${assignments.length} tugas kelas</span>
        </div>
      </div>
    </div>

    <div data-tabs>
      <div class="tabs" role="tablist">
        <button type="button" class="tab-btn is-active" data-tab-target="tab-cls-materials" role="tab" aria-selected="true"><i data-lucide="book-open"></i> Materi (${materials.length})</button>
        <button type="button" class="tab-btn" data-tab-target="tab-cls-assignments" role="tab" aria-selected="false"><i data-lucide="clipboard-list"></i> Tugas (${assignments.length})</button>
        <button type="button" class="tab-btn" data-tab-target="tab-cls-announcements" role="tab" aria-selected="false"><i data-lucide="megaphone"></i> Pengumuman (${(cls.announcements || []).length})</button>
      </div>

      <div id="tab-cls-materials" class="tab-panel is-active">
        <div class="stack">
          ${materials.length
            ? materials.map((m) => `
              <div class="deadline-item">
                <div class="deadline-item-main">
                  <div class="deadline-title">${escapeHtml(m.order)}. ${escapeHtml(m.title)}</div>
                  <div class="deadline-sub">${escapeHtml(m.description)} • Estimasi ${escapeHtml(m.duration)}</div>
                </div>
                <div class="row-wrap">
                  ${m.isCompleted ? '<span class="badge badge-success"><i data-lucide="check-circle-2"></i> Selesai</span>' : '<span class="badge badge-neutral"><i data-lucide="circle"></i> Belum dibaca</span>'}
                  <a href="/student/material-detail?id=${encodeURIComponent(m.id)}" class="btn btn-sm btn-primary">Baca Materi</a>
                </div>
              </div>`).join('')
            : '<div class="card"><div class="empty-state"><p class="empty-state-desc">Belum ada materi yang diterbitkan di kelas ini.</p></div></div>'}
        </div>
      </div>

      <div id="tab-cls-assignments" class="tab-panel">
        <div class="stack">
          ${assignments.length
            ? assignments.map((a) => `
              <div class="deadline-item">
                <div class="deadline-item-main">
                  <div class="deadline-title">${escapeHtml(a.title)}</div>
                  <div class="deadline-sub">${a.dueDate ? `Deadline: ${escapeHtml(formatDate(a.dueDate, true))}` : 'Tanpa tenggat'} • Skor Maks: ${escapeHtml(a.maxScore)}</div>
                </div>
                <div class="row-wrap">
                  ${renderAssignmentTypeBadge(a.type)}
                  ${renderStatusBadge(a.studentStatus)}
                  <a href="/student/assignment-detail?id=${encodeURIComponent(a.id)}" class="btn btn-sm btn-primary">Kerjakan</a>
                </div>
              </div>`).join('')
            : '<div class="card"><div class="empty-state"><p class="empty-state-desc">Belum ada tugas pada kelas ini.</p></div></div>'}
        </div>
      </div>

      <div id="tab-cls-announcements" class="tab-panel">
        <div class="stack">
          ${(cls.announcements || []).length
            ? cls.announcements.map((ann) => `
              <article class="announcement-card">
                <div class="row-between mb-2">
                  <h4>${escapeHtml(ann.title)}</h4>
                  <span class="text-small text-muted">${escapeHtml(formatDate(ann.createdAt, true))}</span>
                </div>
                <p>${escapeHtml(ann.message)}</p>
              </article>`).join('')
            : '<div class="card"><div class="empty-state"><p class="empty-state-desc">Belum ada pengumuman dari guru.</p></div></div>'}
        </div>
      </div>
    </div>
  `;
  refreshIcons();
}

async function renderMaterials() {
  const listEl = document.getElementById('student-materials-list');
  const classFilter = document.getElementById('student-material-class-filter');
  const searchInput = document.getElementById('student-material-search');
  if (!listEl) return;

  const [clsRes, matRes] = await Promise.all([classService.list(), materialService.list()]);
  const classes = clsRes.success ? clsRes.data || [] : [];
  const materials = matRes.success ? matRes.data || [] : [];

  if (classFilter) {
    classFilter.innerHTML = `<option value="">Semua Kelas Saya</option>` + classes.map((c) => `<option value="${escapeHtml(c.id)}">${escapeHtml(c.name)}</option>`).join('');
  }

  const draw = () => {
    const cid = classFilter ? classFilter.value : '';
    const q = (searchInput ? searchInput.value : '').trim().toLowerCase();
    const filtered = materials.filter(
      (m) => (!cid || String(m.classId) === String(cid))
        && (m.title.toLowerCase().includes(q) || (m.description || '').toLowerCase().includes(q))
    );

    if (!filtered.length) {
      listEl.innerHTML = `<div class="card" style="grid-column:1/-1;"><div class="empty-state"><div class="empty-state-icon"><i data-lucide="book-x"></i></div><div class="empty-state-title">${materials.length ? 'Materi tidak ditemukan' : 'Belum ada materi tersedia'}</div><p class="empty-state-desc">Materi akan muncul setelah guru menerbitkannya pada kelas yang Anda ikuti.</p></div></div>`;
      refreshIcons();
      return;
    }

    listEl.innerHTML = filtered
      .map(
        (m) => `
        <article class="card">
          <div class="card-body stack">
            <div class="row-between">
              <span class="badge badge-primary"><i data-lucide="folder"></i> ${escapeHtml(m.subject || m.className)}</span>
              ${m.isCompleted ? '<span class="badge badge-success"><i data-lucide="check-circle-2"></i> Selesai</span>' : `<span class="badge badge-neutral"><i data-lucide="clock"></i> ${escapeHtml(m.duration)}</span>`}
            </div>
            <div>
              <h3>${escapeHtml(m.title)}</h3>
              <p class="text-small mt-2">${escapeHtml(m.description)}</p>
            </div>
            <div class="row-between mt-2">
              <span class="text-small text-muted">Urutan #${escapeHtml(m.order)}</span>
              <a href="/student/material-detail?id=${encodeURIComponent(m.id)}" class="btn btn-sm btn-primary">Baca Materi</a>
            </div>
          </div>
        </article>`
      )
      .join('');
    refreshIcons();
  };

  if (classFilter) classFilter.addEventListener('change', draw);
  if (searchInput) searchInput.addEventListener('input', draw);
  draw();
}

async function renderMaterialDetail() {
  const matId = getQueryParam('id');
  const root = document.getElementById('student-material-detail-root');
  if (!root) return;

  if (!matId) {
    root.innerHTML = '<div class="alert alert-warning"><i data-lucide="alert-triangle"></i><div class="alert-content">Materi tidak ditemukan.</div></div>';
    refreshIcons();
    return;
  }

  const matRes = await materialService.getById(matId);
  if (!matRes.success) {
    root.innerHTML = `<div class="alert alert-danger"><i data-lucide="alert-circle"></i><div class="alert-content">${escapeHtml(matRes.message)}</div></div>`;
    refreshIcons();
    return;
  }

  const mat = matRes.data;
  const siblingsRes = await materialService.list({ classId: mat.classId });
  const siblings = siblingsRes.success ? siblingsRes.data || [] : [];
  const idx = siblings.findIndex((s) => String(s.id) === String(mat.id));
  const prevMat = idx > 0 ? siblings[idx - 1] : null;
  const nextMat = idx >= 0 && idx < siblings.length - 1 ? siblings[idx + 1] : null;

  const draw = (current) => {
    root.innerHTML = `
      <div class="material-reader-grid">
        <aside class="material-toc card">
          <div class="card-header"><span class="card-title"><i data-lucide="list"></i> Daftar Materi Kelas</span></div>
          <div class="card-body">
            <ul class="toc-list">
              ${siblings
                .map(
                  (s) => `
                  <li>
                    <a href="/student/material-detail?id=${encodeURIComponent(s.id)}" class="toc-item ${String(s.id) === String(current.id) ? 'is-active' : ''}">
                      <i data-lucide="${s.isCompleted ? 'check-circle-2' : 'file-text'}"></i>
                      <span>${escapeHtml(s.order)}. ${escapeHtml(s.title)}</span>
                    </a>
                  </li>`
                )
                .join('')}
            </ul>
            <a href="/student/practice" class="btn btn-outline w-full mt-4"><i data-lucide="code-2"></i> Coba di Virtual Lab</a>
          </div>
        </aside>

        <article class="card">
          <div class="card-body">
            <div class="row-between mb-4">
              <div class="row-wrap">
                <span class="badge badge-primary"><i data-lucide="folder"></i> ${escapeHtml(current.className)}</span>
                <span class="badge badge-neutral"><i data-lucide="clock"></i> Estimasi ${escapeHtml(current.duration)}</span>
              </div>
              <button type="button" class="btn btn-sm ${current.isCompleted ? 'btn-success' : 'btn-outline'}" id="btn-toggle-complete">
                <i data-lucide="${current.isCompleted ? 'check-circle-2' : 'circle'}"></i>
                ${current.isCompleted ? 'Materi Selesai' : 'Tandai Selesai'}
              </button>
            </div>

            <h1>${escapeHtml(current.title)}</h1>
            <p class="mt-2 mb-5">${escapeHtml(current.description)}</p>

            ${current.mediaCaption ? `
              <div class="material-media-box">
                <div class="row" style="color: var(--color-primary-dark); font-weight:600; font-size: var(--text-xs);">
                  <i data-lucide="image"></i> Keterangan Media Pendukung
                </div>
                <p class="text-small mt-2">${escapeHtml(current.mediaCaption)}</p>
              </div>` : ''}

            ${current.videoUrl && isSafeHttpUrl(current.videoUrl) ? `
              <div class="mb-4">
                <a href="${escapeHtml(current.videoUrl)}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline">
                  <i data-lucide="video"></i> Buka Video Pendukung
                </a>
              </div>` : ''}

            ${current.hasAttachment ? `
              <div class="mb-4">
                <a href="${escapeHtml(current.downloadUrl)}" class="btn btn-sm btn-outline">
                  <i data-lucide="download"></i> Unduh Lampiran: ${escapeHtml(current.attachmentName)}
                </a>
              </div>` : ''}

            <div class="material-article" style="white-space: pre-wrap;">${escapeHtml(current.content)}</div>

            <div class="material-nav-footer">
              <div>
                ${prevMat ? `<a href="/student/material-detail?id=${encodeURIComponent(prevMat.id)}" class="btn btn-outline"><i data-lucide="arrow-left"></i> ${escapeHtml(prevMat.title)}</a>` : `<a href="/student/materials" class="btn btn-outline"><i data-lucide="arrow-left"></i> Semua Materi</a>`}
              </div>
              <div>
                ${nextMat ? `<a href="/student/material-detail?id=${encodeURIComponent(nextMat.id)}" class="btn btn-primary">Lanjut: ${escapeHtml(nextMat.title)} <i data-lucide="arrow-right"></i></a>` : `<a href="/student/practice" class="btn btn-primary"><i data-lucide="code-2"></i> Lanjut Praktik Virtual</a>`}
              </div>
            </div>
          </div>
        </article>
      </div>
    `;
    refreshIcons();

    const toggleBtn = document.getElementById('btn-toggle-complete');
    if (toggleBtn) {
      toggleBtn.addEventListener('click', async () => {
        toggleBtn.disabled = true;
        const res = await materialService.toggleComplete(current.id);
        toggleBtn.disabled = false;
        if (res.success) {
          toast.success('Progres Diperbarui', res.message);
          draw(res.data);
        } else {
          toast.danger('Gagal', res.message);
        }
      });
    }
  };

  draw(mat);
}

async function renderAssignments() {
  const listEl = document.getElementById('student-assignments-list');
  const classFilter = document.getElementById('student-asg-class-filter');
  const statusFilter = document.getElementById('student-asg-status-filter');
  if (!listEl) return;

  const clsRes = await classService.list();
  const classes = clsRes.success ? clsRes.data || [] : [];
  if (classFilter) {
    classFilter.innerHTML = `<option value="">Semua Kelas Saya</option>` + classes.map((c) => `<option value="${escapeHtml(c.id)}">${escapeHtml(c.name)}</option>`).join('');
  }

  const draw = async () => {
    const asgRes = await assignmentService.list();
    if (!asgRes.success) {
      listEl.innerHTML = `<div class="alert alert-danger"><i data-lucide="alert-circle"></i><div class="alert-content">${escapeHtml(asgRes.message)}</div></div>`;
      refreshIcons();
      return;
    }

    const items = asgRes.data || [];
    const cid = classFilter ? classFilter.value : '';
    const st = statusFilter ? statusFilter.value : '';
    const filtered = items.filter(
      (a) => (!cid || String(a.classId) === String(cid)) && (!st || a.studentStatus === st)
    );

    if (!filtered.length) {
      listEl.innerHTML = `<div class="empty-state"><div class="empty-state-icon"><i data-lucide="clipboard-x"></i></div><div class="empty-state-title">${items.length ? 'Tugas tidak ditemukan' : 'Belum ada tugas'}</div><p class="empty-state-desc">Tugas akan muncul ketika guru menerbitkannya di kelas yang Anda ikuti.</p></div>`;
      refreshIcons();
      return;
    }

    listEl.innerHTML = `
      <div class="table-wrap">
        <table class="table">
          <thead>
            <tr><th>Judul Tugas</th><th>Kelas</th><th>Jenis</th><th>Deadline</th><th>Status</th><th>Nilai</th><th>Aksi</th></tr>
          </thead>
          <tbody>
            ${filtered
              .map(
                (a) => `
                <tr>
                  <td><div class="fw-600">${escapeHtml(a.title)}</div><div class="text-small text-muted">${escapeHtml(a.description)}</div></td>
                  <td>${escapeHtml(a.className)}</td>
                  <td>${renderAssignmentTypeBadge(a.type)}</td>
                  <td>${a.dueDate ? escapeHtml(formatDate(a.dueDate, true)) : '-'}</td>
                  <td>${renderStatusBadge(a.studentStatus)}</td>
                  <td class="fw-700">${a.mySubmission && a.mySubmission.score !== null ? `${a.mySubmission.score}/${a.maxScore}` : '-'}</td>
                  <td><a href="/student/assignment-detail?id=${encodeURIComponent(a.id)}" class="btn btn-sm btn-primary">Buka</a></td>
                </tr>`
              )
              .join('')}
          </tbody>
        </table>
      </div>`;
    refreshIcons();
  };

  if (classFilter) classFilter.addEventListener('change', draw);
  if (statusFilter) statusFilter.addEventListener('change', draw);
  realtime.on('poll:tick', () => draw());
  await draw();
}

async function renderAssignmentDetail() {
  const asgId = getQueryParam('id');
  const root = document.getElementById('student-assignment-detail-root');
  if (!root) return;

  if (!asgId) {
    root.innerHTML = '<div class="alert alert-warning"><i data-lucide="alert-triangle"></i><div class="alert-content">Tugas tidak ditemukan.</div></div>';
    refreshIcons();
    return;
  }

  const res = await assignmentService.getById(asgId);
  if (!res.success) {
    root.innerHTML = `<div class="alert alert-danger"><i data-lucide="alert-circle"></i><div class="alert-content">${escapeHtml(res.message)}</div></div>`;
    refreshIcons();
    return;
  }

  const asg = res.data;
  const initialContent = asg.mySubmission?.content || asg.draft?.content || '';

  root.innerHTML = `
    <div class="grid grid-sidebar-right">
      <div class="stack-lg">
        <div class="card">
          <div class="card-body stack">
            <div class="row-between">
              <div class="row-wrap">${renderAssignmentTypeBadge(asg.type)} ${renderStatusBadge(asg.studentStatus)}</div>
              <a href="/student/assignments" class="btn btn-sm btn-outline"><i data-lucide="arrow-left"></i> Daftar Tugas</a>
            </div>
            <div>
              <h1>${escapeHtml(asg.title)}</h1>
              <p class="text-small mt-2">${escapeHtml(asg.className)} • ${asg.dueDate ? `Tenggat: <strong>${escapeHtml(formatDate(asg.dueDate, true))}</strong>` : 'Tanpa tenggat'} • Nilai Maks: <strong>${escapeHtml(asg.maxScore)}</strong></p>
            </div>
            <div class="alert alert-info">
              <i data-lucide="info"></i>
              <div class="alert-content">
                <div class="alert-title">Instruksi Pengerjaan</div>
                <p style="white-space: pre-line;">${escapeHtml(asg.instructions)}</p>
              </div>
            </div>
            ${asg.type === 'practice' ? `
              <div>
                <a href="/student/practice?assignment=${encodeURIComponent(asg.id)}&exercise=${encodeURIComponent(asg.practiceExerciseId || 'ex-1')}" class="btn btn-primary">
                  <i data-lucide="code-2"></i> Kerjakan di Virtual Practice Lab
                </a>
              </div>` : ''}
          </div>
        </div>

        <div class="card">
          <div class="card-header"><span class="card-title"><i data-lucide="send"></i> Form Pengumpulan Jawaban</span></div>
          <div class="card-body">
            <form id="student-submission-form" class="stack" novalidate>
              <div class="form-group">
                <label class="form-label" for="sub-content">${asg.type === 'practice' ? 'Kode HTML Hasil Praktik' : 'Jawaban Tugas'}</label>
                <textarea id="sub-content" name="content" class="form-control" rows="10" style="${asg.type === 'practice' ? 'font-family:var(--font-mono);font-size:0.8125rem;' : ''}" placeholder="Tuliskan jawaban atau kode di sini...">${escapeHtml(initialContent)}</textarea>
                <span class="form-error" data-error-for="content"></span>
              </div>

              <div class="form-group">
                <label class="form-label" for="sub-file">Lampiran File (Opsional — maks 5MB)</label>
                <input type="file" id="sub-file" name="attachment" class="form-control" accept=".html,.css,.js,.php,.txt,.pdf,.zip,.png,.jpg,.jpeg">
                <span class="form-hint">Format yang diizinkan: html, css, js, php, txt, pdf, zip, png, jpg. Disimpan di storage privat server.</span>
                ${asg.mySubmission?.attachmentName ? `<a href="${escapeHtml(asg.mySubmission.downloadUrl)}" class="btn btn-sm btn-outline mt-2" style="width:fit-content;"><i data-lucide="download"></i> Unduh: ${escapeHtml(asg.mySubmission.attachmentName)}</a>` : ''}
              </div>

              <div class="row-between">
                <button type="button" class="btn btn-outline" id="btn-save-draft"><i data-lucide="save"></i> Simpan Draft ke Server</button>
                <button type="submit" class="btn btn-primary"><i data-lucide="send"></i> ${asg.mySubmission ? 'Perbarui Pengumpulan' : 'Kumpulkan Tugas'}</button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <aside class="stack">
        <div class="card">
          <div class="card-header"><span class="card-title"><i data-lucide="award"></i> Status &amp; Penilaian</span></div>
          <div class="card-body stack-sm">
            <div class="row-between"><span class="text-muted">Status</span>${renderStatusBadge(asg.studentStatus)}</div>
            <div class="row-between"><span class="text-muted">Nilai</span><strong style="font-size:1.25rem;">${asg.mySubmission && asg.mySubmission.score !== null ? `${asg.mySubmission.score}/${asg.maxScore}` : 'Belum dinilai'}</strong></div>
            ${asg.mySubmission?.feedback ? `<div class="alert alert-success mt-3"><i data-lucide="message-square"></i><div class="alert-content"><div class="alert-title">Feedback Guru</div><p>${escapeHtml(asg.mySubmission.feedback)}</p></div></div>` : ''}
            ${asg.mySubmission ? `<a href="/student/submission-detail?id=${encodeURIComponent(asg.mySubmission.id)}" class="btn btn-outline w-full mt-3"><i data-lucide="eye"></i> Lihat Detail Pengumpulan</a>` : ''}
          </div>
        </div>
      </aside>
    </div>
  `;
  refreshIcons();

  const draftBtn = document.getElementById('btn-save-draft');
  if (draftBtn) {
    draftBtn.addEventListener('click', async () => {
      draftBtn.disabled = true;
      const val = document.getElementById('sub-content').value;
      const resDraft = await assignmentService.saveDraft(asg.id, {
        content: val,
        html_code: asg.type === 'practice' ? val : null,
      });
      draftBtn.disabled = false;
      if (resDraft.success) toast.success('Draft Disimpan', resDraft.message);
      else toast.danger('Gagal Menyimpan Draft', resDraft.message);
    });
  }

  const form = document.getElementById('student-submission-form');
  if (form) {
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const contentVal = form.querySelector('[name="content"]').value;
      const fileInput = form.querySelector('[name="attachment"]');
      const hasFile = Boolean(fileInput && fileInput.files && fileInput.files[0]);

      if (!contentVal.trim() && !hasFile) {
        toast.warning('Jawaban Kosong', 'Isi jawaban/kode atau lampirkan file terlebih dahulu.');
        return;
      }

      const ok = await confirmDialog({
        title: 'Kumpulkan Tugas',
        message: `Yakin ingin mengirim jawaban untuk "${asg.title}"?`,
        confirmText: 'Ya, Kumpulkan',
        variant: 'primary',
      });
      if (!ok) return;

      const fd = new FormData();
      fd.append('assignment_id', asg.id);
      fd.append('content', contentVal);
      if (asg.type === 'practice') fd.append('html_code', contentVal);
      if (hasFile) fd.append('attachment', fileInput.files[0]);

      const btn = form.querySelector('button[type="submit"]');
      if (btn) btn.disabled = true;
      const submitRes = await submissionService.submit(fd);
      if (btn) btn.disabled = false;

      if (!submitRes.success) {
        toast.danger('Gagal Mengumpulkan', submitRes.message);
        applyServerErrors(form, submitRes.errors);
        return;
      }
      toast.success('Berhasil Dikumpulkan', submitRes.message);
      setTimeout(() => {
        window.location.href = `/student/submission-detail?id=${encodeURIComponent(submitRes.data.id)}`;
      }, 650);
    });
  }
}

async function renderSubmissionDetail() {
  const subId = getQueryParam('id');
  const root = document.getElementById('student-submission-detail-root');
  if (!root) return;

  if (!subId) {
    root.innerHTML = '<div class="alert alert-warning"><i data-lucide="alert-triangle"></i><div class="alert-content">ID pengumpulan tidak ditemukan.</div></div>';
    refreshIcons();
    return;
  }

  const draw = async () => {
    const res = await submissionService.getById(subId);
    if (!res.success) {
      root.innerHTML = `<div class="alert alert-danger"><i data-lucide="alert-circle"></i><div class="alert-content">${escapeHtml(res.message)}</div></div>`;
      refreshIcons();
      return;
    }
    const sub = res.data;
    root.innerHTML = `
      <div class="grid grid-sidebar-right">
        <div class="card">
          <div class="card-header">
            <span class="card-title"><i data-lucide="file-code-2"></i> Hasil Pengumpulan</span>
            ${renderStatusBadge(sub.status)}
          </div>
          <div class="card-body stack">
            <div>
              <h2>${escapeHtml(sub.assignmentTitle)}</h2>
              <p class="text-small mt-2">${escapeHtml(sub.className)} • Dikumpulkan ${escapeHtml(formatDate(sub.submittedAt, true))}</p>
            </div>
            ${sub.isLate ? '<div class="alert alert-warning"><i data-lucide="alert-triangle"></i><div class="alert-content">Pengumpulan tercatat melewati deadline.</div></div>' : ''}
            ${sub.attachmentName ? `<a href="${escapeHtml(sub.downloadUrl)}" class="btn btn-sm btn-outline" style="width:fit-content;"><i data-lucide="download"></i> Unduh File: ${escapeHtml(sub.attachmentName)}</a>` : ''}
            <div>
              <div class="form-label mb-2">Isi Jawaban / Kode</div>
              <pre class="code-box">${escapeHtml(sub.content || '(File lampiran saja)')}</pre>
            </div>
            ${sub.type === 'practice' && sub.content ? `
              <div>
                <div class="form-label mb-2">Preview HTML (Sandboxed)</div>
                <iframe class="review-preview-frame" sandbox="" referrerpolicy="no-referrer" title="Preview hasil praktik" srcdoc="${escapeHtml(sanitizePreviewHtml(sub.content))}"></iframe>
              </div>` : ''}
          </div>
        </div>

        <aside class="card">
          <div class="card-header"><span class="card-title"><i data-lucide="award"></i> Nilai &amp; Feedback Guru</span></div>
          <div class="card-body stack">
            <div style="text-align:center; padding: 16px; background: var(--color-bg); border-radius: var(--radius-lg); border: 1px solid var(--color-border);">
              <div class="text-small text-muted">Nilai Diperoleh</div>
              <div style="font-family:var(--font-display); font-size:2.25rem; font-weight:800; color: var(--color-primary);">
                ${sub.score !== null ? `${sub.score} / ${sub.maxScore}` : 'Menunggu'}
              </div>
              ${sub.gradedAt ? `<div class="text-small text-muted mt-2">Dinilai: ${escapeHtml(formatDate(sub.gradedAt, true))}</div>` : ''}
            </div>
            ${sub.feedback ? `
              <div class="alert alert-success">
                <i data-lucide="message-square"></i>
                <div class="alert-content">
                  <div class="alert-title">Catatan Guru (${escapeHtml(sub.graderName || 'Guru')})</div>
                  <p>${escapeHtml(sub.feedback)}</p>
                </div>
              </div>` : '<p class="text-small text-muted">Belum ada catatan feedback dari guru.</p>'}
            <a href="/student/grades" class="btn btn-outline w-full"><i data-lucide="bar-chart-3"></i> Lihat Semua Nilai</a>
          </div>
        </aside>
      </div>
    `;
    refreshIcons();
  };

  await draw();
  realtime.on('poll:tick', () => draw());
}

async function renderGrades() {
  const summaryEl = document.getElementById('student-grades-stats');
  const tableEl = document.getElementById('student-grades-table');
  const chartEl = document.getElementById('student-grades-chart');
  const liveBadge = document.getElementById('student-realtime-indicator');
  if (!tableEl) return;

  if (liveBadge) liveBadge.textContent = realtime.getDriverInfo().label;

  const draw = async () => {
    const res = await gradeService.getStudentSummary();
    if (!res.success) {
      tableEl.innerHTML = `<div class="alert alert-danger" style="margin:16px;"><i data-lucide="alert-circle"></i><div class="alert-content">${escapeHtml(res.message)}</div></div>`;
      refreshIcons();
      return;
    }

    const { rows, stats } = res.data;
    if (summaryEl) {
      summaryEl.innerHTML = `
        <div class="stat-card"><div class="stat-card-content"><span class="stat-card-label">Rata-rata Nilai</span><span class="stat-card-value">${stats.avgScore || '-'}</span><span class="stat-card-hint">${stats.gradedCount} tugas sudah dinilai</span></div><div class="stat-card-icon stat-card-icon--primary"><i data-lucide="award"></i></div></div>
        <div class="stat-card"><div class="stat-card-content"><span class="stat-card-label">Tugas Dikumpulkan</span><span class="stat-card-value">${stats.submittedCount}/${stats.totalAssignments}</span><span class="stat-card-hint">Semua kelas diikuti</span></div><div class="stat-card-icon stat-card-icon--secondary"><i data-lucide="send"></i></div></div>
        <div class="stat-card"><div class="stat-card-content"><span class="stat-card-label">Progres Materi</span><span class="stat-card-value">${stats.materialProgress}%</span><span class="stat-card-hint">${stats.completedMaterials}/${stats.totalMaterials} materi selesai</span></div><div class="stat-card-icon stat-card-icon--success"><i data-lucide="book-open-check"></i></div></div>
      `;
    }

    if (chartEl) {
      const gradedItems = rows
        .filter((r) => r.score !== null)
        .map((r) => ({
          label: r.assignmentTitle.slice(0, 14),
          valueText: `${r.score}`,
          percent: r.maxScore > 0 ? Math.round((r.score / r.maxScore) * 100) : 0,
        }));
      renderBarChart(chartEl, gradedItems);
    }

    tableEl.innerHTML = rows.length
      ? `<div class="table-wrap"><table class="table">
          <thead><tr><th>Tugas</th><th>Kelas</th><th>Status</th><th>Nilai</th><th>Feedback Guru</th><th>Tanggal Penilaian</th></tr></thead>
          <tbody>
            ${rows
              .map(
                (r) => `
                <tr>
                  <td class="fw-600">${escapeHtml(r.assignmentTitle)}</td>
                  <td>${escapeHtml(r.className)}</td>
                  <td>${renderStatusBadge(r.status)}</td>
                  <td class="fw-700">${r.score !== null ? `${r.score}/${r.maxScore}` : '-'}</td>
                  <td style="max-width:280px;">${escapeHtml(r.feedback || '-')}</td>
                  <td>${r.gradedAt ? escapeHtml(formatDate(r.gradedAt, true)) : '-'}</td>
                </tr>`
              )
              .join('')}
          </tbody>
        </table></div>`
      : '<div class="empty-state"><p class="empty-state-desc">Belum ada tugas dan nilai yang tercatat di database.</p></div>';

    refreshIcons();
  };

  await draw();
  realtime.on('poll:tick', () => draw());
}

function renderProfile() {
  const form = document.getElementById('student-profile-form');
  if (form) {
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (!validateForm(form, { name: { required: true, minLength: 3 } })) return;

      const btn = form.querySelector('button[type="submit"]');
      if (btn) btn.disabled = true;
      const res = await authService.updateProfile({
        name: form.querySelector('[name="name"]').value,
        nis: form.querySelector('[name="nis"]')?.value || '',
        grade_level: form.querySelector('[name="gradeLevel"]')?.value || '',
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

export function bindChangePasswordForm() {
  const pwForm = document.getElementById('change-password-form');
  if (!pwForm) return;

  pwForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const ok = validateForm(pwForm, {
      current_password: { required: true, requiredMessage: 'Kata sandi saat ini wajib diisi.' },
      password: { required: true, minLength: 8, requiredMessage: 'Kata sandi baru minimal 8 karakter.' },
      password_confirmation: {
        required: true,
        matchField: 'password',
        matchMessage: 'Konfirmasi kata sandi harus sama.',
      },
    });
    if (!ok) return;

    const btn = pwForm.querySelector('button[type="submit"]');
    if (btn) btn.disabled = true;
    const res = await authService.changePassword({
      currentPassword: pwForm.querySelector('[name="current_password"]').value,
      password: pwForm.querySelector('[name="password"]').value,
      passwordConfirmation: pwForm.querySelector('[name="password_confirmation"]').value,
    });
    if (btn) btn.disabled = false;

    if (!res.success) {
      toast.danger('Gagal Mengubah Kata Sandi', res.message);
      applyServerErrors(pwForm, res.errors);
      return;
    }

    toast.success('Kata Sandi Diperbarui', res.message);
    pwForm.reset();
  });
}
