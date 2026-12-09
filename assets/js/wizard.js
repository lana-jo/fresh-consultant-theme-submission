/**
 * Fresh Consultant: wizard pendaftaran 3 langkah.
 */
(function () {
  'use strict';

  var $ = FreshUI.$;
  var $$ = FreshUI.$$;
  var toast = FreshUI.toast;

  var current = 1;
  var total = 3;

  function validateStep(stepEl) {
    var valid = true;
    var firstError = null;
    $$('.fc-field', stepEl).forEach(function (field) {
      if (!FreshUI.validateField(field)) {
        valid = false;
        firstError = firstError || field;
      }
    });
    if (firstError) {
      var input = $('input, select, textarea', firstError);
      if (input) {
        input.focus();
      }
    }
    return valid;
  }

  function updateProgress() {
    var label = $('[data-progress-label]');
    var stepName = $('[data-progress-step]');
    if (label) {
      label.textContent = freshData.i18n.stepOf.replace('%1$d', current).replace('%2$d', total);
    }
    if (stepName) {
      stepName.textContent = freshData.i18n.stepNames[current];
    }
    $$('[data-segment]').forEach(function (segment) {
      var index = parseInt(segment.getAttribute('data-segment'), 10);
      segment.classList.toggle('is-done', index <= current);
    });
  }

  function goToStep(step) {
    current = step;
    var active = null;
    $$('.fc-step').forEach(function (fieldset) {
      var isActive = parseInt(fieldset.getAttribute('data-step'), 10) === step;
      fieldset.classList.toggle('is-active', isActive);
      if (isActive) {
        active = fieldset;
      }
    });
    updateProgress();
    var wizard = $('#fc-wizard-form');
    if (wizard) {
      wizard.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
    if (active) {
      var input = $('input, select, textarea', active);
      if (input) {
        input.focus();
      } else {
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
    if (!summary) {
      return;
    }
    var rows = [
      [freshData.i18n.summaryJudul, 'judul_pelatihan'], [freshData.i18n.summaryPeserta, 'jumlah_peserta'],
      [freshData.i18n.summaryPerusahaan, 'nama_perusahaan'], [freshData.i18n.summaryNama, 'nama_lengkap'],
      [freshData.i18n.summaryJabatan, 'jabatan'], [freshData.i18n.summaryEmail, 'email'], [freshData.i18n.summaryPhone, 'no_hp'],
    ];
    var list = document.createElement('dl');
    rows.forEach(function (row) {
      var input = form.elements[row[1]];
      if (input && input.value) {
        var term = document.createElement('dt');
        term.textContent = row[0];
        var detail = document.createElement('dd');
        detail.textContent = input.value;
        list.appendChild(term);
        list.appendChild(detail);
      }
    });
    summary.innerHTML = '';
    summary.appendChild(list);
  }

  function showSuccess(form, data) {
    var body = form.closest('.fc-wizard__body');
    if (!body) {
      return;
    }

    var panel = document.createElement('div');
    panel.className = 'fc-success';
    panel.setAttribute('role', 'status');

    var icon = document.createElement('div');
    icon.className = 'fc-success__icon';
    icon.innerHTML = '<svg viewBox="0 0 24 24" width="34" height="34" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>';

    var title = document.createElement('h2');
    title.className = 'fc-success__title';
    title.textContent = freshData.i18n.successTitle;

    var text = document.createElement('p');
    text.className = 'fc-success__text';
    text.textContent = (data && data.message) || '';

    panel.appendChild(icon);
    panel.appendChild(title);
    panel.appendChild(text);

    if (data && data.referensi) {
      var ref = document.createElement('p');
      ref.className = 'fc-success__ref';
      ref.appendChild(document.createTextNode(freshData.i18n.refLabel + ': '));
      var code = document.createElement('strong');
      code.textContent = data.referensi;
      ref.appendChild(code);
      panel.appendChild(ref);
    }

    var actions = document.createElement('p');
    actions.className = 'fc-success__actions';
    var link = document.createElement('a');
    link.className = 'fc-btn fc-btn--primary';
    link.href = freshData.homeUrl;
    link.textContent = freshData.i18n.successCta;
    actions.appendChild(link);
    panel.appendChild(actions);

    form.hidden = true;
    var progress = body.querySelector('.fc-progress');
    var meta = body.querySelector('.fc-progress__meta');
    if (progress) {
      progress.hidden = true;
    }
    if (meta) {
      meta.hidden = true;
    }
    body.insertBefore(panel, form);
    panel.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }

  function goNext(form) {
    var stepEl = $('.fc-step[data-step="' + current + '"]', form);
    if (!validateStep(stepEl)) {
      toast(freshData.i18n.checkStep, 'error');
      return;
    }
    goToStep(Math.min(total, current + 1));
    if (current === total) {
      buildSummary(form);
    }
  }

  function handleServerError(form, result) {
    var firstErrorInput = null;
    Object.keys(result.data.errors).forEach(function (name) {
      var input = form.elements[name];
      if (input) {
        var field = input.closest('.fc-field');
        var error = $('.fc-field__error', field);
        field.classList.add('has-error');
        if (error) {
          error.id = input.id + '-error';
          error.textContent = result.data.errors[name];
          error.hidden = false;
        }
        input.setAttribute('aria-invalid', 'true');
        input.setAttribute('aria-describedby', input.id + '-error');
        if (!firstErrorInput) {
          firstErrorInput = input;
        }
      }
    });
    if (firstErrorInput) {
      var stepEl = firstErrorInput.closest('.fc-step');
      if (stepEl) {
        goToStep(parseInt(stepEl.dataset.step, 10));
      }
      firstErrorInput.focus();
    }
    toast(result.data.message, 'error');
  }

  function initWizard() {
    var form = $('#fc-wizard-form');
    if (!form) {
      return;
    }

    $$('[data-next]', form).forEach(function (button) {
      button.addEventListener('click', function () {
        goNext(form);
      });
    });

    $$('[data-prev]', form).forEach(function (button) {
      button.addEventListener('click', function () {
        goToStep(Math.max(1, current - 1));
      });
    });

    form.addEventListener('submit', function (event) {
      event.preventDefault();
      if (current < total) {
        goNext(form);
        return;
      }
      if (!validateStep($('.fc-step[data-step="' + total + '"]', form))) {
        toast(freshData.i18n.checkForm, 'error');
        return;
      }
      FreshUI.submitForm(form, {
        action: 'fc_submit_pendaftaran',
        onSuccess: function (result) {
          showSuccess(form, result.data);
          toast(result.data.message, 'success');
        },
        onError: function (result) {
          if (result && result.data && result.data.errors) {
            handleServerError(form, result);
          } else {
            toast((result && result.data && result.data.message) || freshData.i18n.error, 'error');
          }
        }
      });
    });

    updateProgress();
  }

  document.addEventListener('DOMContentLoaded', initWizard);
})();
