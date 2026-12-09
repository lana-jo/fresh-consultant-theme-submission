/**
 * Fresh Consultant: validasi berlapis sisi peramban (masking live dan cek field).
 */
(function () {
  'use strict';

  function isDisposableEmail(value) {
    var domain = value.slice(value.lastIndexOf('@') + 1).toLowerCase();
    return (freshData.disposableTokens || []).some(function (token) {
      return domain.indexOf(token) !== -1;
    });
  }

  function maskValue(type, value) {
    if (type === 'phone') {
      var digits = value.replace(/[^0-9]/g, '').slice(0, 16);
      return value.charAt(0) === '+' ? '+' + digits : digits;
    }
    if (type === 'email') {
      return value.replace(/[^A-Za-z0-9@._+-]/g, '').slice(0, 254);
    }
    if (type === 'name') {
      return value.replace(/[^\p{L}\s.'-]/gu, '').replace(/\s{2,}/g, ' ').slice(0, 100);
    }
    if (type === 'person') {
      return value.replace(/[^\p{L}\s.'\-0-9&]/gu, '').replace(/\s{2,}/g, ' ').slice(0, 120);
    }
    if (type === 'number') {
      return value.replace(/[^0-9]/g, '').slice(0, 3);
    }
    return value;
  }

  function legacyMessage(input) {
    if (input.hasAttribute('required') && !input.value.trim()) {
      return freshData.i18n.required;
    }
    if (input.type === 'email' && input.value && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(input.value)) {
      return freshData.i18n.invalidEmail;
    }
    if (input.name === 'no_hp' && input.value && !/^\+?[0-9]{9,16}$/.test(input.value.replace(/[\s-]/g, ''))) {
      return freshData.i18n.invalidPhone;
    }
    if (input.name === 'jumlah_peserta' && input.value) {
      var jumlah = parseInt(input.value, 10);
      if (jumlah < 1 || jumlah > 500) {
        return freshData.i18n.invalidPeserta;
      }
    }
    return '';
  }

  function typedMessage(input) {
    var type = input.getAttribute('data-validate');
    var value = input.value.trim();
    if (!value) {
      return input.hasAttribute('required') ? freshData.i18n.required : '';
    }
    if (type === 'phone' && !/^\+?[0-9]{9,16}$/.test(value.replace(/[\s-]/g, ''))) {
      return freshData.i18n.invalidPhone;
    }
    if (type === 'email') {
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
        return freshData.i18n.invalidEmail;
      }
      if (isDisposableEmail(value)) {
        return freshData.i18n.disposableEmail;
      }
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
        field.appendChild(error);
      }
      error.hidden = false;
      error.textContent = message;
      error.id = input.id + '-error';
      input.setAttribute('aria-invalid', 'true');
      input.setAttribute('aria-describedby', error.id);
      return false;
    }
    if (error) {
      error.hidden = true;
      error.textContent = '';
    }
    input.removeAttribute('aria-invalid');
    input.removeAttribute('aria-describedby');
    return true;
  }

  function blockKeystrokes(event) {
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
      var disposable = type === 'email'
        && /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(input.value.trim())
        && isDisposableEmail(input.value.trim());
      if (field && (field.classList.contains('has-error') || disposable)) {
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

  document.addEventListener('DOMContentLoaded', bindLiveValidation);
})();
