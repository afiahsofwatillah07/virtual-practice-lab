/**
 * Assignment Service — Virtual Practice Lab (Terhubung ke Backend Laravel & MySQL)
 */

import { API_CONFIG, apiRequest } from '../config/api.js';

export const assignmentService = {
  async list({ classId = '' } = {}) {
    const qs = classId ? `?class_id=${encodeURIComponent(classId)}` : '';
    return apiRequest(`${API_CONFIG.endpoints.assignments.list}${qs}`);
  },

  async getById(id) {
    return apiRequest(API_CONFIG.endpoints.assignments.detail(id));
  },

  async create(payload) {
    return apiRequest(API_CONFIG.endpoints.assignments.create, {
      method: 'POST',
      body: JSON.stringify(payload),
    });
  },

  async update(id, payload) {
    return apiRequest(API_CONFIG.endpoints.assignments.update(id), {
      method: 'PUT',
      body: JSON.stringify(payload),
    });
  },

  async remove(id) {
    return apiRequest(API_CONFIG.endpoints.assignments.delete(id), {
      method: 'DELETE',
    });
  },

  async saveDraft(assignmentId, payload) {
    return apiRequest(API_CONFIG.endpoints.assignments.draft(assignmentId), {
      method: 'POST',
      body: JSON.stringify(payload),
    });
  },
};
