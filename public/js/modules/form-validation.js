/**
 * Form Validation Module — Virtual Practice Lab
 * Validasi sisi klien yang jelas, mudah dipahami, dan aksesibel.
 */

export function clearFormErrors(form) {
  form.querySelectorAll('.is-invalid').forEach((el) => {
    el.classList.remove('is-invalid');
    el.removeAttribute('aria-invalid');
  });
  form.querySelectorAll('.form-error').forEach((el) => {
    el.textContent = '';
    el.classList.remove('is-visible');
  });
}

export function setFieldError(form, fieldName, message) {
  const field = form.querySelector(`[name="${fieldName}"]`);
  if (field) {
    field.classList.add('is-invalid');
    field.setAttribute('aria-invalid', 'true');
  }
  const errorEl = form.querySelector(`[data-error-for="${fieldName}"]`);
  if (errorEl) {
    errorEl.textContent = message;
    errorEl.classList.add('is-visible');
  }
}

export function applyServerErrors(form, errors = {}) {
  if (!errors) return;
  Object.entries(errors).forEach(([field, messages]) => {
    const msg = Array.isArray(messages) ? messages[0] : String(messages);
    setFieldError(form, field, msg);
  });
}

/**
 * Validasi field berdasarkan rules objek:
 * { email: { required: true, email: true }, score: { required: true, min: 0, max: 100 } }
 */
export function validateForm(form, rules) {
  clearFormErrors(form);
  let isValid = true;
  let firstInvalid = null;

  Object.entries(rules).forEach(([name, rule]) => {
    const field = form.querySelector(`[name="${name}"]`);
    if (!field) return;
    const rawValue = (field.value || '').trim();
    let error = '';

    if (rule.required && !rawValue) {
      error = rule.requiredMessage || 'Kolom ini wajib diisi.';
    } else if (rawValue && rule.email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(rawValue)) {
      error = 'Format email tidak valid.';
    } else if (rawValue && rule.minLength && rawValue.length < rule.minLength) {
      error = `Minimal ${rule.minLength} karakter.`;
    } else if (rawValue && rule.maxLength && rawValue.length > rule.maxLength) {
      error = `Maksimal ${rule.maxLength} karakter.`;
    } else if (rawValue && rule.matchField) {
      const other = form.querySelector(`[name="${rule.matchField}"]`);
      if (other && other.value !== field.value) {
        error = rule.matchMessage || 'Nilai tidak cocok.';
      }
    } else if (rawValue && rule.numeric) {
      const num = Number(rawValue);
      if (Number.isNaN(num)) {
        error = 'Harus berupa angka yang valid.';
      } else if (rule.min !== undefined && num < rule.min) {
        error = `Nilai tidak boleh kurang dari ${rule.min}.`;
      } else if (rule.max !== undefined && num > rule.max) {
        error = `Nilai tidak boleh lebih dari ${rule.max}.`;
      }
    } else if (typeof rule.custom === 'function') {
      error = rule.custom(rawValue, form) || '';
    }

    if (error) {
      setFieldError(form, name, error);
      isValid = false;
      if (!firstInvalid) firstInvalid = field;
    }
  });

  if (firstInvalid) {
    firstInvalid.focus();
  }
  return isValid;
}
