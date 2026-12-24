/**
 * Auth Page Controllers — Virtual Practice Lab (100% Real Laravel Session Auth)
 */

import { authService } from '../services/authService.js';
import { validateForm, applyServerErrors } from './form-validation.js';
import { toast } from './toast.js';

export function initAuthPages(pageId) {
  if (pageId === 'auth-login') initLoginPage();
  if (pageId === 'auth-register') initRegisterPage();
  if (pageId === 'auth-forgot-password') initForgotPasswordPage();
  if (pageId === 'auth-reset-password') initResetPasswordPage();
}

function initLoginPage() {
  const form = document.getElementById('login-form');
  if (!form) return;

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    const ok = validateForm(form, {
      identifier: { required: true, email: true, requiredMessage: 'Email wajib diisi.' },
      password: { required: true, requiredMessage: 'Kata sandi wajib diisi.' },
    });
    if (!ok) return;

    const btn = form.querySelector('button[type="submit"]');
    if (btn) btn.disabled = true;

    const res = await authService.login({
      identifier: form.querySelector('[name="identifier"]').value,
      password: form.querySelector('[name="password"]').value,
      remember: Boolean(form.querySelector('[name="remember"]')?.checked),
    });

    if (btn) btn.disabled = false;

    if (!res.success) {
      toast.danger('Gagal Masuk', res.message);
      if (res.errors?.login) {
        applyServerErrors(form, { identifier: res.errors.login });
      } else {
        applyServerErrors(form, res.errors);
      }
      return;
    }

    toast.success('Berhasil Masuk', res.message);
    window.location.href = res.data?.redirect || '/';
  });
}

function initRegisterPage() {
  const form = document.getElementById('register-form');
  if (!form) return;

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    const ok = validateForm(form, {
      name: { required: true, minLength: 3, requiredMessage: 'Nama lengkap wajib diisi.' },
      email: { required: true, email: true, requiredMessage: 'Email wajib diisi.' },
      password: { required: true, minLength: 8, requiredMessage: 'Kata sandi minimal 8 karakter.' },
      password_confirmation: {
        required: true,
        matchField: 'password',
        matchMessage: 'Konfirmasi kata sandi harus sama.',
      },
    });
    if (!ok) return;

    const btn = form.querySelector('button[type="submit"]');
    if (btn) btn.disabled = true;

    const res = await authService.registerStudent({
      name: form.querySelector('[name="name"]').value,
      email: form.querySelector('[name="email"]').value,
      gradeLevel: form.querySelector('[name="gradeLevel"]')?.value || '',
      password: form.querySelector('[name="password"]').value,
      passwordConfirmation: form.querySelector('[name="password_confirmation"]').value,
    });

    if (btn) btn.disabled = false;

    if (!res.success) {
      toast.danger('Registrasi Gagal', res.message);
      applyServerErrors(form, res.errors);
      return;
    }

    toast.success('Akun Siswa Dibuat', res.message);
    window.location.href = res.data?.redirect || '/student/dashboard';
  });
}

function initForgotPasswordPage() {
  const form = document.getElementById('forgot-password-form');
  const feedback = document.getElementById('forgot-feedback');
  if (!form) return;

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    const ok = validateForm(form, {
      email: { required: true, email: true, requiredMessage: 'Masukkan alamat email akun Anda.' },
    });
    if (!ok) return;

    const btn = form.querySelector('button[type="submit"]');
    if (btn) btn.disabled = true;
    const res = await authService.forgotPassword(form.querySelector('[name="email"]').value);
    if (btn) btn.disabled = false;

    if (!res.success) {
      toast.danger('Permintaan Gagal', res.message);
      applyServerErrors(form, res.errors);
      return;
    }

    toast.success('Permintaan Diproses', res.message);
    if (feedback) {
      feedback.hidden = false;
      feedback.textContent = res.message;
    }
    form.reset();
  });
}

function initResetPasswordPage() {
  const form = document.getElementById('reset-password-form');
  if (!form) return;

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    const ok = validateForm(form, {
      email: { required: true, email: true },
      password: { required: true, minLength: 8 },
      password_confirmation: {
        required: true,
        matchField: 'password',
        matchMessage: 'Konfirmasi kata sandi harus sama.',
      },
    });
    if (!ok) return;

    const btn = form.querySelector('button[type="submit"]');
    if (btn) btn.disabled = true;

    const res = await authService.resetPassword({
      token: form.querySelector('[name="token"]').value,
      email: form.querySelector('[name="email"]').value,
      password: form.querySelector('[name="password"]').value,
      passwordConfirmation: form.querySelector('[name="password_confirmation"]').value,
    });

    if (btn) btn.disabled = false;

    if (!res.success) {
      toast.danger('Reset Gagal', res.message);
      applyServerErrors(form, res.errors);
      return;
    }

    toast.success('Kata Sandi Direset', res.message);
    setTimeout(() => {
      window.location.href = res.data?.redirect || '/login';
    }, 800);
  });
}
