/**
 * Fresh Consultant: utilitas UI bersama, navigasi, accordion, dan scrollspy.
 */
(function () {
  'use strict';

  function $(selector, scope) {
    return (scope || document).querySelector(selector);
  }

  function $$(selector, scope) {
    return Array.prototype.slice.call((scope || document).querySelectorAll(selector));
  }

  function toast(message, type) {
    var root = $('#fc-toast-root');
    if (!root) {
      return;
    }
    var element = document.createElement('div');
    element.className = 'fc-toast' + (type ? ' fc-toast--' + type : '');
    var text = document.createElement('span');
    text.textContent = message;
    var close = document.createElement('button');
    close.type = 'button';
    close.className = 'fc-toast__close';
    close.setAttribute('aria-label', freshData.i18n.closeToast);
    close.textContent = '\u00D7';
    element.appendChild(text);
    element.appendChild(close);
    root.appendChild(element);

    var timer = setTimeout(dismiss, 5000);

    function dismiss() {
      clearTimeout(timer);
      element.classList.add('is-leaving');
      setTimeout(function () {
        element.remove();
      }, 260);
    }

    close.addEventListener('click', dismiss);
  }

  function validateField(field) {
    var input = $('input, select, textarea', field);
    if (!input) {
      return true;
    }
    var message = '';

    if (input.hasAttribute('required') && !input.value.trim()) {
      message = freshData.i18n.required;
    } else if (input.type === 'email' && input.value && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(input.value)) {
      message = freshData.i18n.invalidEmail;
    } else if (input.name === 'no_hp' && input.value && !/^\+?[0-9]{9,16}$/.test(input.value.replace(/[\s-]/g, ''))) {
      message = freshData.i18n.invalidPhone;
    } else if (input.name === 'jumlah_peserta' && input.value) {
      var jumlah = parseInt(input.value, 10);
      if (jumlah < 1 || jumlah > 500) {
        message = freshData.i18n.invalidPeserta;
      }
    }

    field.classList.toggle('has-error', Boolean(message));
    var error = $('.fc-field__error', field);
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
    } else {
      if (error) {
        error.hidden = true;
        error.textContent = '';
      }
      input.removeAttribute('aria-invalid');
      input.removeAttribute('aria-describedby');
    }
    return !message;
  }

  function submitForm(form, options) {
    var button = $('button[type="submit"]', form);
    var original = button.textContent;
    button.disabled = true;
    button.textContent = freshData.i18n.sending;

    var data = new FormData(form);
    data.append('action', options.action);

    fetch(freshData.ajaxUrl, { method: 'POST', body: data, credentials: 'same-origin' })
      .then(function (response) {
        return response.json();
      })
      .then(function (result) {
        if (result && result.success) {
          options.onSuccess(result);
        } else {
          options.onError(result);
        }
      })
      .catch(function () {
        options.onError(null);
      })
      .finally(function () {
        button.disabled = false;
        button.textContent = original;
      });
  }

  window.FreshUI = { $: $, $$: $$, toast: toast, validateField: validateField, submitForm: submitForm };

  function initNav() {
    var toggle = $('#fc-nav-toggle');
    var nav = $('#fc-nav');
    if (!toggle || !nav) {
      return;
    }
    toggle.addEventListener('click', function () {
      var open = toggle.getAttribute('aria-expanded') === 'true';
      toggle.setAttribute('aria-expanded', String(!open));
      nav.classList.toggle('is-open');
    });
    document.addEventListener('keydown', function (event) {
      if (event.key !== 'Escape' || !nav.classList.contains('is-open')) {
        return;
      }
      nav.classList.remove('is-open');
      toggle.setAttribute('aria-expanded', 'false');
      toggle.focus();
    });
  }

  function initSearchBox() {
    var toggle = $('#fc-search-toggle');
    var form = $('#fc-search-form');
    if (!toggle || !form) {
      return;
    }
    toggle.addEventListener('click', function () {
      var open = form.hidden;
      form.hidden = !open;
      toggle.setAttribute('aria-expanded', String(open));
      if (open) {
        $('input', form).focus();
      }
    });
    document.addEventListener('keydown', function (event) {
      if (event.key !== 'Escape' || form.hidden) {
        return;
      }
      form.hidden = true;
      toggle.setAttribute('aria-expanded', 'false');
      toggle.focus();
    });
  }

  function initAccordion() {
    $$('.fc-accordion__toggle').forEach(function (button) {
      button.addEventListener('click', function () {
        var item = button.closest('.fc-accordion__item');
        var open = item.classList.toggle('is-open');
        button.setAttribute('aria-expanded', String(open));
      });
    });
  }

  function initScrollSpy() {
    var tabs = $$('.fc-tabs__row a');
    var blocks = $$('.fc-detail-block');
    if (!tabs.length || !blocks.length || !('IntersectionObserver' in window)) {
      return;
    }
    var observer = new IntersectionObserver(
      function (entries) {
        entries.forEach(function (entry) {
          if (!entry.isIntersecting) {
            return;
          }
          tabs.forEach(function (tab) {
            var active = tab.getAttribute('href') === '#' + entry.target.id;
            tab.classList.toggle('is-active', active);
            if (active) {
              tab.setAttribute('aria-current', 'true');
            } else {
              tab.removeAttribute('aria-current');
            }
          });
        });
      },
      { rootMargin: '-45% 0px -50% 0px' }
    );
    blocks.forEach(function (block) {
      observer.observe(block);
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    initNav();
    initSearchBox();
    initAccordion();
    initScrollSpy();
  });
})();
