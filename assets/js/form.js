/**
 * Fresh Consultant: form pendaftaran singkat di sidebar detail pelatihan.
 */
(function () {
  'use strict';

  var $ = FreshUI.$;
  var $$ = FreshUI.$$;

  function showInlineSuccess(card, message) {
    var existing = $('.fc-form-card__success', card);
    if (existing) {
      existing.remove();
    }
    var panel = document.createElement('div');
    panel.className = 'fc-form-card__success';
    panel.setAttribute('role', 'status');
    panel.setAttribute('tabindex', '-1');
    panel.style.marginTop = '18px';
    panel.style.padding = '14px 16px';
    panel.style.background = 'var(--fc-white)';
    panel.style.border = '1px solid var(--fc-border)';
    panel.style.borderLeft = '5px solid var(--fc-success)';
    panel.style.borderRadius = 'var(--fc-radius)';
    panel.style.fontSize = '14px';
    panel.textContent = message;
    card.appendChild(panel);
    panel.focus();
  }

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
          var message = result.data.message || freshData.i18n.successTitle;
          FreshUI.toast(message, 'success');
          form.reset();
          var judul = $('#fc-judul', form);
          if (judul && judul.hasAttribute('readonly') && judul.defaultValue) {
            judul.value = judul.defaultValue;
          }
          var card = form.closest('.fc-form-card');
          if (card) {
            showInlineSuccess(card, message);
          }
        },
        onError: function (result) {
          var message = result && result.data && result.data.message;
          if (result && result.data && result.data.errors) {
            var handled = FreshUI.handleServerError(form, result);
            if (handled.input) {
              handled.input.focus();
            }
            message = handled.message || message;
          }
          FreshUI.toast(message || freshData.i18n.error, 'error');
        }
      });
    });
  }

  document.addEventListener('DOMContentLoaded', initSidebarForm);
})();
