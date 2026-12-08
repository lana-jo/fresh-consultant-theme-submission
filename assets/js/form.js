/**
 * Fresh Consultant: form pendaftaran singkat di sidebar detail pelatihan.
 */
(function () {
  'use strict';

  var $ = FreshUI.$;
  var $$ = FreshUI.$$;

  function initSidebarForm() {
    var form = $('#fc-daftar-form');
    if (!form) {
      return;
    }

    $$('.fc-field', form).forEach(function (field) {
      var input = $('input, textarea', field);
      if (input) {
        input.addEventListener('blur', function () {
          FreshUI.validateField(field);
        });
      }
    });

    form.addEventListener('submit', function (event) {
      event.preventDefault();
      var valid = true;
      $$('.fc-field', form).forEach(function (field) {
        if (!FreshUI.validateField(field)) {
          valid = false;
        }
      });
      if (!valid) {
        FreshUI.toast('Periksa kembali data yang belum lengkap.', 'error');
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
            FreshUI.toast(result.data.message, 'success');
            form.reset();
            var judul = $('#fc-judul', form);
            if (judul && judul.hasAttribute('readonly') && judul.defaultValue) {
              judul.value = judul.defaultValue;
            }
          } else {
            FreshUI.toast((result && result.data && result.data.message) || freshData.i18n.error, 'error');
          }
        })
        .catch(function () {
          FreshUI.toast(freshData.i18n.error, 'error');
        })
        .finally(function () {
          button.disabled = false;
          button.textContent = original;
        });
    });
  }

  document.addEventListener('DOMContentLoaded', initSidebarForm);
})();
