/**
 * Material Service — Virtual Practice Lab (Terhubung ke Backend Laravel & MySQL)
 */

import { API_CONFIG, apiRequest } from '../config/api.js';

export const materialService = {
  async list({ classId = '', status = '' } = {}) {
    const params = new URLSearchParams();
    if (classId) params.set('class_id', classId);
    if (status) params.set('status', status);
    const qs = params.toString();
    return apiRequest(`${API_CONFIG.endpoints.materials.list}${qs ? `?${qs}` : ''}`);
  },

  async getById(id) {
    return apiRequest(API_CONFIG.endpoints.materials.detail(id));
  },

  async create(payload) {
    const body = payload instanceof FormData ? payload : JSON.stringify(payload);
    return apiRequest(API_CONFIG.endpoints.materials.create, {
      method: 'POST',
      body,
    });
  },

  async update(id, payload) {
    const isFormData = payload instanceof FormData;
    return apiRequest(API_CONFIG.endpoints.materials.update(id), {
      method: isFormData ? 'POST' : 'PUT',
      body: isFormData ? payload : JSON.stringify(payload),
    });
  },

  async remove(id) {
    return apiRequest(API_CONFIG.endpoints.materials.delete(id), {
      method: 'DELETE',
    });
  },

  async toggleComplete(id) {
    return apiRequest(API_CONFIG.endpoints.materials.complete(id), {
      method: 'POST',
    });
  },
};
