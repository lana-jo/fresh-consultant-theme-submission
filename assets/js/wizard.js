/** Fresh Consultant: wizard pendaftaran 3 langkah. */
(function () {
  'use strict';

  var $ = FreshUI.$;
  var $$ = FreshUI.$$;

  var current = 1, total = 1;

  function el(tag, text) {
    var node = document.createElement(tag);
    node.textContent = text;
    return node;
  }

  function validateStep(stepEl) {
    var valid = true;
    var firstError = null;
    $$('.fc-field', stepEl).forEach(function (field) {
      if (!FreshUI.validateField(field)) {
        valid = false;
        firstError = firstError || field;
      }
    });
    var input = firstError ? $('input, select, textarea', firstError) : null;
    if (input) { input.focus(); }
    return valid;
  }

  function updateProgress() {
    var label = $('[data-progress-label]');
    var stepName = $('[data-progress-step]');
    if (label) { label.textContent = freshData.i18n.stepOf.replace('%1$d', current).replace('%2$d', total); }
    if (stepName) { stepName.textContent = freshData.i18n.stepNames[current]; }
    $$('[data-segment]').forEach(function (segment) {
      segment.classList.toggle('is-done', parseInt(segment.getAttribute('data-segment'), 10) <= current);
    });
  }

  function goToStep(step) {
    current = step;
    var active = null;
    $$('.fc-step').forEach(function (fieldset) {
      var isActive = parseInt(fieldset.getAttribute('data-step'), 10) === step;
      fieldset.classList.toggle('is-active', isActive);
      if (isActive) { active = fieldset; }
    });
    updateProgress();
    FreshUI.scrollTo($('#fc-wizard-form'));
    if (active) {
      var input = $('input, select, textarea', active);
      if (input) { input.focus(); } else {
        var legend = $('legend', active);
        if (legend) {
          legend.setAttribute('tabindex', '-1');
          legend.focus();
        }
      }
    }
  }

  function buildSummary(form) {
    var summary = $('[data-summary]', form);
    if (!summary) { return; }
    var rows = [
      [freshData.i18n.summaryJudul, 'judul_pelatihan'], [freshData.i18n.summaryPeserta, 'jumlah_peserta'],
      [freshData.i18n.summaryPerusahaan, 'nama_perusahaan'], [freshData.i18n.summaryNama, 'nama_lengkap'],
      [freshData.i18n.summaryJabatan, 'jabatan'], [freshData.i18n.summaryEmail, 'email'], [freshData.i18n.summaryPhone, 'no_hp'],
    ];
    var list = document.createElement('dl');
    rows.forEach(function (row) {
      var input = form.elements[row[1]];
      if (input && input.value) {
        list.appendChild(el('dt', row[0]));
        list.appendChild(el('dd', input.value));
      }
    });
    summary.innerHTML = '';
    summary.appendChild(list);
  }

  function toggleProgress(body, hidden) {
    var progress = body.querySelector('.fc-progress');
    var meta = body.querySelector('.fc-progress__meta');
    if (progress) { progress.hidden = hidden; }
    if (meta) { meta.hidden = hidden; }
  }

  function showSuccess(form, data) {
    var body = form.closest('.fc-wizard__body');
    if (!body) { return; }

    var panel = document.createElement('div');
    panel.className = 'fc-success';
    panel.setAttribute('role', 'status');

    var icon = document.createElement('div');
    icon.className = 'fc-success__icon';
    icon.innerHTML = '<svg viewBox="0 0 24 24" width="34" height="34" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>';

    var title = el('h2', freshData.i18n.successTitle);
    title.className = 'fc-success__title';

    var text = el('p', (data && data.message) || '');
    text.className = 'fc-success__text';

    panel.appendChild(icon);
    panel.appendChild(title);
    panel.appendChild(text);

    if (data && data.referensi) {
      var ref = document.createElement('p');
      ref.className = 'fc-success__ref';
      ref.append(freshData.i18n.refLabel + ': ');
      var code = el('strong', data.referensi);
      ref.appendChild(code);
      panel.appendChild(ref);
    }

    var actions = document.createElement('p');
    actions.className = 'fc-success__actions';
    actions.style.cssText = 'display:flex;gap:12px;justify-content:center;flex-wrap:wrap';
    var link = document.createElement('a');
    link.className = 'fc-btn fc-btn--primary';
    link.href = freshData.homeUrl;
    link.textContent = freshData.i18n.successCta;
    actions.appendChild(link);
    var again = document.createElement('button');
    again.type = 'button';
    again.className = 'fc-btn fc-btn--ghost';
    again.textContent = freshData.i18n.successAgain || 'Daftar lagi';
    again.addEventListener('click', function () {
      resetWizard(form, panel);
    });
    actions.appendChild(again);
    panel.appendChild(actions);

    form.hidden = true;
    toggleProgress(body, true);
    body.insertBefore(panel, form);
    panel.setAttribute('tabindex', '-1');
    panel.focus();
    FreshUI.scrollTo(panel, 'center');
  }

  function resetWizard(form, panel) {
    toggleProgress(panel.parentNode, false);
    panel.remove();
    form.hidden = false;
    form.reset();
    $$('.fc-field.has-error', form).forEach(function (field) {
      field.classList.remove('has-error');
    });
    $$('.fc-field__error', form).forEach(function (error) {
      error.hidden = true;
      error.textContent = '';
    });
    $$('input, select, textarea', form).forEach(function (input) {
      input.removeAttribute('aria-invalid');
    });
    goToStep(1);
  }

  function goNext(form) {
    var stepEl = $('.fc-step[data-step="' + current + '"]', form);
    if (!validateStep(stepEl)) {
      FreshUI.toast(freshData.i18n.checkStep, 'error');
      return;
    }
    goToStep(Math.min(total, current + 1));
    if (current === total) { buildSummary(form); }
  }

  function handleServerError(form, result) {
    var handled = FreshUI.handleServerError(form, result);
    if (handled.input) {
      var stepEl = handled.input.closest('.fc-step');
      if (stepEl) { goToStep(parseInt(stepEl.dataset.step, 10)); }
      handled.input.focus();
    }
    FreshUI.toast(handled.message || (result && result.data && result.data.message) || freshData.i18n.error, 'error');
  }

  function initWizard() {
    var form = $('#fc-wizard-form');
    if (!form) { return; }

    total = $$('.fc-step', form).length;

    function bindAll(selector, handler) {
      $$(selector, form).forEach(function (button) {
        button.addEventListener('click', handler);
      });
    }

    bindAll('[data-next]', function () { goNext(form); });
    bindAll('[data-prev]', function () { goToStep(Math.max(1, current - 1)); });

    form.addEventListener('submit', function (event) {
      event.preventDefault();
      if (current < total) {
        goNext(form);
        return;
      }
      if (!validateStep($('.fc-step[data-step="' + total + '"]', form))) {
        FreshUI.toast(freshData.i18n.checkForm, 'error');
        return;
      }
      FreshUI.submitForm(form, {
        action: 'fc_submit_pendaftaran',
        onSuccess: function (result) {
          showSuccess(form, result.data);
          FreshUI.toast(result.data.message || freshData.i18n.successTitle, 'success');
        },
        onError: function (result) {
          if (result && result.data && result.data.errors) {
            handleServerError(form, result);
          } else {
            FreshUI.toast((result && result.data && result.data.message) || freshData.i18n.error, 'error');
          }
        }
      });
    });

    updateProgress();
  }

  document.addEventListener('DOMContentLoaded', initWizard);
})();
