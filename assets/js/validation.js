/**
 * Fresh Consultant: validasi berlapis sisi peramban (masking live dan cek field).
 */
(function () {
  'use strict';

  var EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  var PHONE_RE = /^\+?[0-9]{9,16}$/;

  function maskValue(type, value) {
    if (type === 'phone') {
      var digits = value.replace(/[^0-9]/g, '').slice(0, 16);
      return value.charAt(0) === '+' ? '+' + digits : digits;
    }
    if (type === 'email') {
      return value.replace(/[^A-Za-z0-9@._+-]/g, '').toLowerCase().slice(0, 254);
    }
    if (type === 'name') {
      return value.replace(/[^\p{L}\s.'-]/gu, '').replace(/\s+/g, ' ').slice(0, 100);
    }
    if (type === 'person') {
      return value.replace(/[^\p{L}\s.'\-0-9&()/,]/gu, '').replace(/\s+/g, ' ').slice(0, 120);
    }
    if (type === 'number') {
      return value.replace(/[^0-9]/g, '').slice(0, 3);
    }
    return value;
  }

  var CONSENT_MESSAGE = 'Centang persetujuan pengolahan data untuk melanjutkan.';

  function legacyMessage(input) {
    if (input.type === 'checkbox') {
      return input.hasAttribute('required') && !input.checked ? CONSENT_MESSAGE : '';
    }
    if (input.hasAttribute('required') && !input.value.trim()) {
      return freshData.i18n.required;
    }
    return '';
  }

  function typedMessage(input) {
    var type = input.getAttribute('data-validate');
    var value = input.value.trim();
    if (!value) {
      return input.hasAttribute('required') ? freshData.i18n.required : '';
    }
    if (type === 'phone' && !PHONE_RE.test(value.replace(/[^0-9+]/g, ''))) {
      return freshData.i18n.invalidPhone;
    }
    if (type === 'email' && !EMAIL_RE.test(value)) {
      return freshData.i18n.invalidEmail;
    }
    if (type === 'name' && !/^[\p{L}\s.'-]+$/u.test(value)) {
      return freshData.i18n.invalidName;
    }
    if (type === 'number') {
      var jumlah = parseInt(value, 10);
      if (jumlah < 1 || jumlah > 500) {
        return freshData.i18n.invalidPeserta;
      }
    }
    return '';
  }

  function setDescribedby(input, errorId) {
    if (!input.hasAttribute('data-fc-describedby')) {
      input.setAttribute('data-fc-describedby', input.getAttribute('aria-describedby') || '');
    }
    input.setAttribute('aria-describedby', errorId);
  }

  function clearDescribedby(input) {
    var original = input.getAttribute('data-fc-describedby');
    if (original) {
      input.setAttribute('aria-describedby', original);
    } else {
      input.removeAttribute('aria-describedby');
    }
  }

  function validateField(field) {
    var input = field.querySelector('input, select, textarea');
    if (!input) {
      return true;
    }
    var message = input.getAttribute('data-validate') ? typedMessage(input) : legacyMessage(input);
    field.classList.toggle('has-error', Boolean(message));
    var error = field.querySelector('.fc-field__error');
    if (message) {
      if (!error) {
        error = document.createElement('p');
        error.className = 'fc-field__error';
        error.setAttribute('aria-live', 'polite');
        field.appendChild(error);
      }
      error.hidden = false;
      error.textContent = message;
      if (input.id) {
        error.id = input.id + '-error';
        setDescribedby(input, error.id);
      }
      input.setAttribute('aria-invalid', 'true');
      return false;
    }
    if (error) {
      error.hidden = true;
      error.textContent = '';
    }
    input.removeAttribute('aria-invalid');
    clearDescribedby(input);
    return true;
  }

  function handleServerError(form, result) {
    var firstErrorInput = null;
    var unmappedMessage = '';
    Object.keys(result.data.errors).forEach(function (name) {
      var input = form.elements[name];
      var field = input ? input.closest('.fc-field') : null;
      if (!field) {
        if (!unmappedMessage) { unmappedMessage = result.data.errors[name]; }
        return;
      }
      var error = field.querySelector('.fc-field__error');
      if (!error) {
        error = document.createElement('p');
        error.className = 'fc-field__error';
        error.setAttribute('aria-live', 'polite');
        field.appendChild(error);
      }
      field.classList.add('has-error');
      error.textContent = result.data.errors[name];
      error.hidden = false;
      if (input.id) {
        error.id = input.id + '-error';
        setDescribedby(input, error.id);
      }
      input.setAttribute('aria-invalid', 'true');
      if (!firstErrorInput) {
        firstErrorInput = input;
      }
    });
    return { input: firstErrorInput, message: unmappedMessage };
  }

  function blockKeystrokes(event) {
    if (event.isComposing) {
      return;
    }
    var input = event.target;
    if (!input.getAttribute) {
      return;
    }
    var type = input.getAttribute('data-validate');
    if (type !== 'phone' && type !== 'number') {
      return;
    }
    if (event.inputType !== 'insertText' || !event.data) {
      return;
    }
    var allowed = type === 'phone' ? /[0-9+]/ : /[0-9]/;
    if (!allowed.test(event.data)) {
      event.preventDefault();
    }
  }

  function bindLiveValidation() {
    document.addEventListener('beforeinput', blockKeystrokes);
    document.addEventListener('input', function (event) {
      if (event.isComposing) {
        return;
      }
      var input = event.target;
      if (!input.getAttribute) {
        return;
      }
      var type = input.getAttribute('data-validate');
      if (!type) {
        return;
      }
      var masked = maskValue(type, input.value);
      if (masked !== input.value) {
        input.value = masked;
      }
      var field = input.closest('.fc-field');
      if (field && field.classList.contains('has-error')) {
        validateField(field);
      }
    });
    document.addEventListener('blur', function (event) {
      var input = event.target;
      if (!input.getAttribute || !input.getAttribute('data-validate')) {
        return;
      }
      var field = input.closest('.fc-field');
      if (field) {
        validateField(field);
      }
    }, true);
  }

  window.FreshUI.validateField = validateField;
  window.FreshUI.handleServerError = handleServerError;

  document.addEventListener('DOMContentLoaded', bindLiveValidation);
})();
