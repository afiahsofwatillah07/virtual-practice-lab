/**
 * Grade, Dashboard, Activity & Notification Service — Virtual Practice Lab
 * Seluruh data diambil langsung dari database MySQL melalui Laravel API.
 */

import { API_CONFIG, apiRequest } from '../config/api.js';

export const gradeService = {
  async saveGrade(submissionId, { score, feedback = '' }) {
    return apiRequest(API_CONFIG.endpoints.grades.save(submissionId), {
      method: 'POST',
      body: JSON.stringify({ score: Number(score), feedback }),
    });
  },

  async getStudentSummary() {
    return apiRequest(API_CONFIG.endpoints.grades.studentSummary);
  },

  async getTeacherSummary(classId = '') {
    const qs = classId ? `?class_id=${encodeURIComponent(classId)}` : '';
    return apiRequest(`${API_CONFIG.endpoints.grades.teacherSummary}${qs}`);
  },

  async getTeacherDashboard() {
    return apiRequest(API_CONFIG.endpoints.grades.teacherDashboard);
  },

  async getNotifications() {
    return apiRequest(API_CONFIG.endpoints.grades.notifications);
  },

  async markRead(notificationId) {
    return apiRequest(API_CONFIG.endpoints.grades.markRead(notificationId), {
      method: 'POST',
    });
  },

  async markAllRead() {
    return apiRequest(API_CONFIG.endpoints.grades.markAllRead, {
      method: 'POST',
    });
  },

  async getActivities() {
    return apiRequest(API_CONFIG.endpoints.grades.activities);
  },
};
