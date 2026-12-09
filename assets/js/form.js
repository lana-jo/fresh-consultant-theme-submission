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

    form.addEventListener('submit', function (event) {
      event.preventDefault();
      var valid = true;
      $$('.fc-field', form).forEach(function (field) {
        if (!FreshUI.validateField(field)) {
          valid = false;
        }
      });
      if (!valid) {
        var firstInvalid = $('.fc-field.has-error input, .fc-field.has-error textarea', form);
        if (firstInvalid) {
          firstInvalid.focus();
        }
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
          if (result && result.data && result.data.errors) {
            var first = FreshUI.handleServerError(form, result);
            if (first) {
              first.focus();
            }
          }
          FreshUI.toast((result && result.data && result.data.message) || freshData.i18n.error, 'error');
        }
      });
    });
  }

  document.addEventListener('DOMContentLoaded', initSidebarForm);
})();
