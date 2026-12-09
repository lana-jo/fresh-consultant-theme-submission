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
        FreshUI.toast(freshData.i18n.checkForm, 'error');
        return;
      }

      FreshUI.submitForm(form, {
        action: 'fc_submit_pendaftaran',
        onSuccess: function (result) {
          FreshUI.toast(result.data.message, 'success');
          form.reset();
          var judul = $('#fc-judul', form);
          if (judul && judul.hasAttribute('readonly') && judul.defaultValue) {
            judul.value = judul.defaultValue;
          }
        },
        onError: function (result) {
          FreshUI.toast((result && result.data && result.data.message) || freshData.i18n.error, 'error');
        }
      });
    });
  }

  document.addEventListener('DOMContentLoaded', initSidebarForm);
})();
