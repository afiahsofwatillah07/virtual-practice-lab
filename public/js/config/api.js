/**
 * Konfigurasi API Terpusat — Virtual Practice Lab
 * Seluruh komunikasi menggunakan Laravel Session Cookie + CSRF Token same-origin.
 * Tidak ada mode mock, tidak ada fallback data contoh.
 */

const runtimeConfig = typeof window !== 'undefined' && window.VPL_CONFIG ? window.VPL_CONFIG : {};

export const API_CONFIG = {
  baseUrl: runtimeConfig.baseUrl || '/api/v1',
  timeoutMs: 15000,
  realtimeDriver: runtimeConfig.realtimeDriver || 'polling',
  pollingIntervalMs: runtimeConfig.pollingIntervalMs || 10000,

  endpoints: {
    auth: {
      login: '/auth/login',
      register: '/auth/register',
      logout: '/auth/logout',
      me: '/auth/me',
      forgotPassword: '/auth/forgot-password',
      resetPassword: '/auth/reset-password',
      profile: '/auth/profile',
      password: '/auth/password',
    },
    classes: {
      list: '/classes',
      create: '/classes',
      detail: (id) => `/classes/${id}`,
      update: (id) => `/classes/${id}`,
      delete: (id) => `/classes/${id}`,
      toggleStatus: (id) => `/classes/${id}/status`,
      students: (id) => `/classes/${id}/students`,
      removeStudent: (id, studentId) => `/classes/${id}/students/${studentId}`,
      announcements: (id) => `/classes/${id}/announcements`,
      invitePreview: (token) => `/classes/invite/${encodeURIComponent(token)}`,
      joinByToken: (token) => `/classes/invite/${encodeURIComponent(token)}/join`,
      joinByCode: '/classes/join',
    },
    materials: {
      list: '/materials',
      create: '/materials',
      detail: (id) => `/materials/${id}`,
      update: (id) => `/materials/${id}`,
      delete: (id) => `/materials/${id}`,
      complete: (id) => `/materials/${id}/complete`,
    },
    assignments: {
      list: '/assignments',
      create: '/assignments',
      detail: (id) => `/assignments/${id}`,
      update: (id) => `/assignments/${id}`,
      delete: (id) => `/assignments/${id}`,
      draft: (id) => `/assignments/${id}/draft`,
    },
    submissions: {
      list: '/submissions',
      create: '/submissions',
      detail: (id) => `/submissions/${id}`,
    },
    grades: {
      save: (submissionId) => `/submissions/${submissionId}/grade`,
      studentSummary: '/grades/me',
      teacherSummary: '/grades/summary',
      teacherDashboard: '/dashboard/teacher',
      notifications: '/notifications',
      markAllRead: '/notifications/read-all',
      markRead: (id) => `/notifications/${id}/read`,
      activities: '/activities',
    },
  },
};

export async function apiRequest(path, options = {}) {
  const controller = new AbortController();
  const timeout = setTimeout(() => controller.abort(), API_CONFIG.timeoutMs);

  const csrfMeta = document.querySelector('meta[name="csrf-token"]');
  const isFormData = typeof FormData !== 'undefined' && options.body instanceof FormData;

  const headers = {
    Accept: 'application/json',
    ...(!isFormData ? { 'Content-Type': 'application/json' } : {}),
    ...(csrfMeta ? { 'X-CSRF-TOKEN': csrfMeta.getAttribute('content') } : {}),
    ...(options.headers || {}),
  };

  try {
    const response = await fetch(`${API_CONFIG.baseUrl}${path}`, {
      ...options,
      headers,
      credentials: 'same-origin',
      signal: controller.signal,
    });

    const payload = await response.json().catch(() => ({}));

    if (response.status === 419) {
      return {
        success: false,
        status: 419,
        data: null,
        message: 'Sesi keamanan (CSRF) kedaluwarsa. Muat ulang halaman lalu coba kembali.',
        errors: null,
      };
    }

    if (response.status === 401) {
      return {
        success: false,
        status: 401,
        data: null,
        message: payload.message || 'Sesi Anda telah berakhir. Silakan masuk kembali.',
        errors: null,
      };
    }

    if (!response.ok) {
      let msg = payload.message || 'Terjadi kesalahan saat memproses permintaan.';
      if (response.status === 422 && payload.errors) {
        const firstErr = Object.values(payload.errors)[0];
        if (Array.isArray(firstErr) && firstErr[0]) {
          msg = firstErr[0];
        }
      }
      return {
        success: false,
        status: response.status,
        data: null,
        message: msg,
        errors: payload.errors || null,
      };
    }

    return {
      success: true,
      status: response.status,
      data: payload.data !== undefined ? payload.data : payload,
      message: payload.message || 'Berhasil.',
      errors: null,
      meta: payload.meta || null,
    };
  } catch (error) {
    return {
      success: false,
      status: 0,
      data: null,
      message:
        error && error.name === 'AbortError'
          ? 'Waktu koneksi ke server habis. Silakan coba lagi.'
          : 'Tidak dapat terhubung ke server. Periksa koneksi Anda.',
      errors: null,
    };
  } finally {
    clearTimeout(timeout);
  }
}
