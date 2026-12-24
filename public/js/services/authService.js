/**
 * Auth Service — Virtual Practice Lab (100% Laravel Session Auth + MySQL)
 * Tidak menggunakan localStorage untuk autentikasi maupun data akun.
 */

import { API_CONFIG, apiRequest } from '../config/api.js';

export function getSessionUser() {
  return typeof window !== 'undefined' && window.VPL_USER ? window.VPL_USER : null;
}

export const authService = {
  async login({ identifier, password, remember = false }) {
    return apiRequest(API_CONFIG.endpoints.auth.login, {
      method: 'POST',
      body: JSON.stringify({
        login: identifier,
        password,
        remember,
      }),
    });
  },

  async registerStudent({ name, email, password, passwordConfirmation, gradeLevel = '' }) {
    return apiRequest(API_CONFIG.endpoints.auth.register, {
      method: 'POST',
      body: JSON.stringify({
        name,
        email,
        grade_level: gradeLevel,
        password,
        password_confirmation: passwordConfirmation,
      }),
    });
  },

  async forgotPassword(email) {
    return apiRequest(API_CONFIG.endpoints.auth.forgotPassword, {
      method: 'POST',
      body: JSON.stringify({ email }),
    });
  },

  async resetPassword({ token, email, password, passwordConfirmation }) {
    return apiRequest(API_CONFIG.endpoints.auth.resetPassword, {
      method: 'POST',
      body: JSON.stringify({
        token,
        email,
        password,
        password_confirmation: passwordConfirmation,
      }),
    });
  },

  async updateProfile(payload) {
    return apiRequest(API_CONFIG.endpoints.auth.profile, {
      method: 'PUT',
      body: JSON.stringify(payload),
    });
  },

  async changePassword({ currentPassword, password, passwordConfirmation }) {
    return apiRequest(API_CONFIG.endpoints.auth.password, {
      method: 'PUT',
      body: JSON.stringify({
        current_password: currentPassword,
        password,
        password_confirmation: passwordConfirmation,
      }),
    });
  },

  async logout() {
    return apiRequest(API_CONFIG.endpoints.auth.logout, {
      method: 'POST',
    });
  },
};
