/**
 * Virtual Practice Lab — Entry Point JavaScript
 * Seluruh data dan autentikasi menggunakan backend Laravel 12 + MySQL.
 */

import { initNavigation } from './modules/navigation.js';
import { initModals } from './modules/modal.js';
import { initTabs, initPasswordToggles, initBackButtons, refreshIcons } from './modules/ui-helpers.js';
import { realtime } from './modules/realtime.js';
import { getSessionUser } from './services/authService.js';
import { initAuthPages } from './modules/page-auth.js';
import { initStudentPages } from './modules/page-student.js';
import { initTeacherPages } from './modules/page-teacher.js';

document.addEventListener('DOMContentLoaded', () => {
  initModals();
  initTabs();
  initPasswordToggles();
  initBackButtons();
  initNavigation();
  realtime.init();
  refreshIcons();

  const pageId = document.body.dataset.page || '';
  const layoutRole = document.body.dataset.layoutRole || '';
  const user = getSessionUser();

  if (pageId.startsWith('auth-')) {
    initAuthPages(pageId);
  } else if (layoutRole === 'student' && user) {
    initStudentPages(pageId, user);
  } else if (layoutRole === 'teacher' && user) {
    initTeacherPages(pageId, user);
  }
});
