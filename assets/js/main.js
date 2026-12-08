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
    element.innerHTML =
      '<span>' + message + '</span>' +
      '<button type="button" class="fc-toast__close" aria-label="Tutup">&times;</button>';
    root.appendChild(element);

    var timer = setTimeout(dismiss, 5000);

    function dismiss() {
      clearTimeout(timer);
      element.classList.add('is-leaving');
      setTimeout(function () {
        element.remove();
      }, 260);
    }

    $('.fc-toast__close', element).addEventListener('click', dismiss);
  }

  function validateField(field) {
    var input = $('input, select, textarea', field);
    if (!input) {
      return true;
    }
    var error = $('.fc-field__error', field);
    var message = '';

    if (input.hasAttribute('required') && !input.value.trim()) {
      message = 'Bagian ini wajib diisi.';
    } else if (input.type === 'email' && input.value && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(input.value)) {
      message = 'Format email belum benar.';
    } else if (input.name === 'no_hp' && input.value && !/^\+?[0-9]{9,16}$/.test(input.value.replace(/[\s-]/g, ''))) {
      message = 'No HP harus 9-16 digit angka.';
    }

    field.classList.toggle('has-error', Boolean(message));
    if (error) {
      error.hidden = !message;
      error.textContent = message;
    }
    return !message;
  }

  window.FreshUI = { $: $, $$: $$, toast: toast, validateField: validateField };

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
            tab.classList.toggle('is-active', tab.getAttribute('href') === '#' + entry.target.id);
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
