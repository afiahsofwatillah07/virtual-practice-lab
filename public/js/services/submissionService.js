/**
 * Submission Service — Virtual Practice Lab (Terhubung ke Backend Laravel & MySQL)
 */

import { API_CONFIG, apiRequest } from '../config/api.js';

export const submissionService = {
  async list({ classId = '', assignmentId = '', status = '' } = {}) {
    const params = new URLSearchParams();
    if (classId) params.set('class_id', classId);
    if (assignmentId) params.set('assignment_id', assignmentId);
    if (status) params.set('status', status);
    const qs = params.toString();
    return apiRequest(`${API_CONFIG.endpoints.submissions.list}${qs ? `?${qs}` : ''}`);
  },

  async getById(id) {
    return apiRequest(API_CONFIG.endpoints.submissions.detail(id));
  },

  async submit(payload) {
    const body = payload instanceof FormData ? payload : JSON.stringify(payload);
    return apiRequest(API_CONFIG.endpoints.submissions.create, {
      method: 'POST',
      body,
    });
  },
};
