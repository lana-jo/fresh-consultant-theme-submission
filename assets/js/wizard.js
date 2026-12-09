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
  var stepLabels = {
    1: 'Kebutuhan Pelatihan',
    2: 'Data Pribadi',
    3: 'Konfirmasi',
  };

  function validateStep(stepEl) {
    var valid = true;
    $$('.fc-field', stepEl).forEach(function (field) {
      var input = $('input, textarea', field);
      if (!input) {
        return;
      }
      var error = $('.fc-field__error', field);
      var message = '';

      if (input.hasAttribute('required') && !input.value.trim()) {
        message = 'Bagian ini wajib diisi.';
      } else if (input.type === 'email' && input.value && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(input.value)) {
        message = 'Format email belum benar.';
      } else if (input.name === 'no_hp' && input.value && !/^\+?[0-9]{9,16}$/.test(input.value.replace(/[\s-]/g, ''))) {
        message = 'No HP harus 9-16 digit angka.';
      } else if (input.name === 'jumlah_peserta' && input.value) {
        var jumlah = parseInt(input.value, 10);
        if (jumlah < 1 || jumlah > 500) {
          message = 'Jumlah peserta harus antara 1 dan 500.';
        }
      }

      field.classList.toggle('has-error', Boolean(message));
      if (error) {
        error.hidden = !message;
        error.textContent = message;
      }
      if (message) {
        valid = false;
      }
    });
    return valid;
  }

  function updateProgress() {
    var label = $('[data-progress-label]');
    var stepName = $('[data-progress-step]');
    if (label) {
      label.textContent = 'Langkah ' + current + ' dari ' + total;
    }
    if (stepName) {
      stepName.textContent = stepLabels[current];
    }
    $$('[data-segment]').forEach(function (segment) {
      var index = parseInt(segment.getAttribute('data-segment'), 10);
      segment.classList.toggle('is-done', index <= current);
    });
  }

  function goToStep(step) {
    current = step;
    $$('.fc-step').forEach(function (fieldset) {
      fieldset.classList.toggle('is-active', parseInt(fieldset.getAttribute('data-step'), 10) === step);
    });
    updateProgress();
    var wizard = $('#fc-wizard-form');
    if (wizard) {
      wizard.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  }

  function buildSummary(form) {
    var summary = $('[data-summary]', form);
    if (!summary) {
      return;
    }
    var rows = [
      ['Judul Pelatihan', 'judul_pelatihan'],
      ['Jumlah Peserta', 'jumlah_peserta'],
      ['Nama Perusahaan', 'nama_perusahaan'],
      ['Nama Lengkap', 'nama_lengkap'],
      ['Jabatan', 'jabatan'],
      ['Email', 'email'],
      ['No HP', 'no_hp'],
    ];
    var html = '<dl>';
    rows.forEach(function (row) {
      var input = form.elements[row[1]];
      if (input && input.value) {
        html += '<dt>' + row[0] + '</dt><dd>' + input.value + '</dd>';
      }
    });
    html += '</dl>';
    summary.innerHTML = html;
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
    icon.innerHTML =
      '<svg viewBox="0 0 24 24" width="34" height="34" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>';

    var title = document.createElement('h2');
    title.className = 'fc-success__title';
    title.textContent = 'Pendaftaran Terkirim';

    var text = document.createElement('p');
    text.className = 'fc-success__text';
    text.textContent = (data && data.message) || '';

    panel.appendChild(icon);
    panel.appendChild(title);
    panel.appendChild(text);

    if (data && data.referensi) {
      var ref = document.createElement('p');
      ref.className = 'fc-success__ref';
      ref.appendChild(document.createTextNode('Nomor referensi: '));
      var code = document.createElement('strong');
      code.textContent = '#' + data.referensi;
      ref.appendChild(code);
      panel.appendChild(ref);
    }

    var actions = document.createElement('p');
    actions.className = 'fc-success__actions';
    var link = document.createElement('a');
    link.className = 'fc-btn fc-btn--primary';
    link.href = freshData.homeUrl;
    link.textContent = 'Kembali ke Katalog';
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

  function initWizard() {
    var form = $('#fc-wizard-form');
    if (!form) {
      return;
    }

    $$('[data-next]', form).forEach(function (button) {
      button.addEventListener('click', function () {
        var stepEl = button.closest('.fc-step');
        if (!validateStep(stepEl)) {
          toast('Periksa kembali data pada langkah ini.', 'error');
          return;
        }
        goToStep(Math.min(total, current + 1));
        if (current === total) {
          buildSummary(form);
        }
      });
    });

    $$('[data-prev]', form).forEach(function (button) {
      button.addEventListener('click', function () {
        goToStep(Math.max(1, current - 1));
      });
    });

    form.addEventListener('submit', function (event) {
      event.preventDefault();
      var stepEl = $('.fc-step[data-step="3"]', form);
      if (!validateStep(stepEl)) {
        toast('Periksa kembali data sebelum mengirim.', 'error');
        return;
      }

      var button = $('button[type="submit"]', form);
      var original = button.textContent;
      button.disabled = true;
      button.textContent = freshData.i18n.sending;

      var data = new FormData(form);
      data.append('action', 'fc_submit_pendaftaran');

      fetch(freshData.ajaxUrl, { method: 'POST', body: data, credentials: 'same-origin' })
        .then(function (response) {
          return response.json();
        })
        .then(function (result) {
          if (result && result.success) {
            showSuccess(form, result.data);
            toast(result.data.message, 'success');
          } else if (result && result.data && result.data.errors) {
            Object.keys(result.data.errors).forEach(function (name) {
              var input = form.elements[name];
              if (input) {
                var field = input.closest('.fc-field');
                var error = $('.fc-field__error', field);
                field.classList.add('has-error');
                if (error) {
                  error.textContent = result.data.errors[name];
                  error.hidden = false;
                }
              }
            });
            toast(result.data.message, 'error');
          } else {
            toast((result && result.data && result.data.message) || freshData.i18n.error, 'error');
          }
        })
        .catch(function () {
          toast(freshData.i18n.error, 'error');
        })
        .finally(function () {
          button.disabled = false;
          button.textContent = original;
        });
    });

    updateProgress();
  }

  document.addEventListener('DOMContentLoaded', initWizard);
})();
