/**
 * Polling Synchronization Module — Virtual Practice Lab
 *
 * Menggunakan polling terjadwal ke endpoint Laravel terautentikasi (MySQL).
 * Otomatis berhenti sementara ketika tab browser tidak aktif (document.hidden)
 * untuk menghindari request berulang yang tidak diperlukan.
 */

import { API_CONFIG } from '../config/api.js';

const emitter = new EventTarget();
let pollingTimer = null;
let initialized = false;

function dispatchLocal(eventName, detail = {}) {
  emitter.dispatchEvent(new CustomEvent(eventName, { detail }));
}

function startPolling() {
  if (pollingTimer) return;
  const interval = API_CONFIG.pollingIntervalMs || 10000;
  pollingTimer = setInterval(() => {
    if (document.hidden) return;
    dispatchLocal('poll:tick', { at: new Date().toISOString() });
  }, interval);
}

function stopPolling() {
  if (pollingTimer) {
    clearInterval(pollingTimer);
    pollingTimer = null;
  }
}

export const realtime = {
  init() {
    if (initialized) return;
    initialized = true;

    const layoutRole = document.body.dataset.layoutRole;
    if (layoutRole !== 'student' && layoutRole !== 'teacher') {
      return;
    }

    startPolling();

    document.addEventListener('visibilitychange', () => {
      if (document.hidden) {
        stopPolling();
      } else {
        dispatchLocal('poll:tick', { at: new Date().toISOString(), resumed: true });
        startPolling();
      }
    });
  },

  emit(eventName, payload = {}) {
    dispatchLocal(eventName, payload);
  },

  on(eventName, handler) {
    this.init();
    const wrapped = (ev) => handler(ev.detail);
    emitter.addEventListener(eventName, wrapped);
    return () => emitter.removeEventListener(eventName, wrapped);
  },

  getDriverInfo() {
    return {
      driver: 'polling',
      label: `Sinkronisasi Server Otomatis (${Math.round((API_CONFIG.pollingIntervalMs || 10000) / 1000)} dtk)`,
    };
  },
};
