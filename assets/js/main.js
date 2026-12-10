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
      element.classList.remove('is-in');
      element.classList.add('is-leaving');
      setTimeout(function () {
        element.remove();
      }, 200);
    }

    close.addEventListener('click', dismiss);
    requestAnimationFrame(function () {
      element.classList.add('is-in');
    });
  }

  function submitForm(form, options) {
    var button = $('button[type="submit"]', form);
    if (button && button.disabled) {
      return;
    }
    var original = button ? button.textContent : '';
    if (button) {
      button.disabled = true;
      button.classList.add('is-busy');
      button.setAttribute('aria-busy', 'true');
      button.textContent = freshData.i18n.sending;
    }

    var data = new FormData(form);
    data.append('action', options.action);

    var controller = new AbortController();
    var timedOut = false;
    var timer = setTimeout(function () {
      timedOut = true;
      controller.abort();
    }, 15000);

    fetch(freshData.ajaxUrl, { method: 'POST', body: data, credentials: 'same-origin', signal: controller.signal })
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
        if (timedOut) {
          toast(freshData.i18n.timeout || 'Koneksi lambat. Coba lagi.', 'error');
          return;
        }
        options.onError(null);
      })
      .finally(function () {
        clearTimeout(timer);
        if (button) {
          button.disabled = false;
          button.classList.remove('is-busy');
          button.removeAttribute('aria-busy');
          button.textContent = original;
        }
      });
  }

  function scrollTo(el, block) {
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    el.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: block || 'start' });
  }

  window.FreshUI = { $: $, $$: $$, toast: toast, submitForm: submitForm, scrollTo: scrollTo };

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
        var input = $('input', form);
        if (input) {
          input.focus();
        }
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

  function initPreloader() {
    var preloader = $('#fc-preloader');
    if (!preloader) {
      return;
    }
    var done = false;
    function hide() {
      if (done) {
        return;
      }
      done = true;
      try {
        window.sessionStorage.setItem('fc_preloader_done', '1');
      } catch (error) {
        // sessionStorage bisa terblokir (mode privat); preloader tetap disembunyikan.
      }
      preloader.classList.add('is-done');
      setTimeout(function () {
        preloader.remove();
      }, 350);
    }

    var visited = false;
    try {
      visited = window.sessionStorage.getItem('fc_preloader_done') === '1';
    } catch (error) {
      visited = false;
    }
    if (visited) {
      done = true;
      preloader.classList.add('is-done');
      preloader.remove();
      return;
    }

    // initPreloader dipanggil saat DOMContentLoaded; fallback tetap ada
    // bila handler DOMContentLoaded tidak pernah jalan.
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', hide);
    } else {
      hide();
    }
    setTimeout(hide, 2500);
  }

  document.addEventListener('DOMContentLoaded', function () {
    initPreloader();
    initNav();
    initSearchBox();
    initAccordion();
    initScrollSpy();
  });
})();
