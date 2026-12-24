/**
 * Class Service — Virtual Practice Lab (Terhubung ke Backend Laravel & MySQL)
 */

import { API_CONFIG, apiRequest } from '../config/api.js';

export const classService = {
  async list({ status = '' } = {}) {
    const qs = status ? `?status=${encodeURIComponent(status)}` : '';
    return apiRequest(`${API_CONFIG.endpoints.classes.list}${qs}`);
  },

  async getById(classId) {
    return apiRequest(API_CONFIG.endpoints.classes.detail(classId));
  },

  async create(payload) {
    return apiRequest(API_CONFIG.endpoints.classes.create, {
      method: 'POST',
      body: JSON.stringify(payload),
    });
  },

  async update(classId, payload) {
    return apiRequest(API_CONFIG.endpoints.classes.update(classId), {
      method: 'PUT',
      body: JSON.stringify(payload),
    });
  },

  async remove(classId) {
    return apiRequest(API_CONFIG.endpoints.classes.delete(classId), {
      method: 'DELETE',
    });
  },

  async toggleStatus(classId) {
    return apiRequest(API_CONFIG.endpoints.classes.toggleStatus(classId), {
      method: 'PATCH',
    });
  },

  async getStudents(classId) {
    return apiRequest(API_CONFIG.endpoints.classes.students(classId));
  },

  async removeStudent(classId, studentId) {
    return apiRequest(API_CONFIG.endpoints.classes.removeStudent(classId, studentId), {
      method: 'DELETE',
    });
  },

  async previewByInvite({ token = '', code = '' }) {
    const identifier = (token || code || '').trim();
    return apiRequest(API_CONFIG.endpoints.classes.invitePreview(identifier));
  },

  async joinClass({ token = '', code = '' }) {
    if (token) {
      return apiRequest(API_CONFIG.endpoints.classes.joinByToken(token), {
        method: 'POST',
      });
    }
    return apiRequest(API_CONFIG.endpoints.classes.joinByCode, {
      method: 'POST',
      body: JSON.stringify({ invite_code: code }),
    });
  },

  async addAnnouncement(classId, payload) {
    return apiRequest(API_CONFIG.endpoints.classes.announcements(classId), {
      method: 'POST',
      body: JSON.stringify(payload),
    });
  },
};
