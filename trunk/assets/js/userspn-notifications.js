(function($) {
	'use strict';

  $(document).ready(function() {
    $(window).on('load', function(e) {
      if (typeof userspn_get !== 'undefined' && userspn_get.userspn_notice) {
        USERSPN_Popups.open($('#userspn-popup-notice'));
      };

      if (typeof userspn_get !== 'undefined' && userspn_get.userspn_login) {
        /* https://domain.com/?userspn_login=register */
        
        var userspn_tab = userspn_get.userspn_login;
        USERSPN_Popups.open($('#userspn-profile-popup'));

        if (typeof userspn_tab !== 'undefined') {
          $('.userspn-tab-links[data-userspn-id="userspn-tab-' + userspn_tab + '"]').click();
          $('#userspn-' + userspn_tab + ' input#userspn_email').focus();
        }else{
          $('.userspn-tab-links[data-userspn-id="userspn-tab-login"]').click();
          $('#userspn-login input#user_login').focus();
        }
      };
    });

    // ---- Suite notification preferences (profile tab) ----
    function pnPostForm($form, ajaxType, extra, $feedback, done) {
      var data = new FormData();
      // Works for a real <form> and for the embedded copy inside the
      // WordPress profile screen (nested forms are invalid there).
      $form.find(':input').serializeArray().forEach(function (field) {
        data.append(field.name, field.value);
      });
      data.append('action', 'userspn_ajax');
      data.append('userspn_ajax_type', ajaxType);
      data.append('userspn_ajax_nonce', $form.attr('data-ajax-nonce') || '');
      if (extra) {
        Object.keys(extra).forEach(function (key) { data.append(key, extra[key]); });
      }
      var $submit = $form.find('input[type="submit"], .userspn-pn-notif-save');
      $submit.prop('disabled', true);
      fetch($form.attr('data-ajax-url'), { method: 'POST', body: data, credentials: 'same-origin' })
        .then(function (response) { return response.json(); })
        .then(function (result) {
          if ($feedback && $feedback.length) {
            $feedback.text(result.message || '');
            $feedback.toggleClass('userspn-pn-feedback-error', !result.success);
          }
          if (done) { done(result); }
        })
        .catch(function () {
          if ($feedback && $feedback.length) {
            $feedback.text('Network error. Your changes were not saved.');
            $feedback.addClass('userspn-pn-feedback-error');
          }
        })
        .finally(function () { $submit.prop('disabled', false); });
    }

    function pnSavePreferences($form) {
      pnPostForm($form, 'userspn_notification_preferences_save',
        { pn_user_id: $form.attr('data-user-id') || '' },
        $form.find('.userspn-pn-notif-feedback'));
    }
    $(document).on('submit', 'form.userspn-notification-preferences-form', function (e) {
      e.preventDefault();
      pnSavePreferences($(this));
    });
    $(document).on('click', '.userspn-pn-notif-save', function () {
      pnSavePreferences($(this).closest('.userspn-notification-preferences-form'));
    });

    // Per-plugin bulk switches: "Email only" / "All off".
    $(document).on('click', '.userspn-pn-notif-bulk', function () {
      var mode = $(this).attr('data-bulk');
      var $plugin = $(this).closest('.userspn-pn-notif-plugin');
      if (mode === 'email') {
        // "Email only" turns notifications on: enable the section first.
        pnSetPluginEnabled($plugin, true);
      }
      $plugin
        .find('input[type="checkbox"][name^="pn_prefs["]:not(:disabled)')
        .each(function () {
          var isEmail = /\]\[email\]$/.test(this.name);
          this.checked = mode === 'email' ? isEmail : false;
        });
      if (mode === 'off') {
        pnSetPluginEnabled($plugin, false);
      }
    });

    // Collapsible per-plugin sections: the header toggles its table.
    $(document).on('click', '.userspn-pn-notif-toggle', function () {
      var $plugin = $(this).closest('.userspn-pn-notif-plugin');
      var $body = $plugin.find('.userspn-pn-notif-plugin-body').first();
      var expanded = $(this).attr('aria-expanded') === 'true';
      $(this).attr('aria-expanded', expanded ? 'false' : 'true');
      $plugin.toggleClass('userspn-pn-notif-collapsed', expanded);
      if (expanded) {
        $body.attr('hidden', '');
      } else {
        $body.removeAttr('hidden');
      }
    });

    // Per-plugin master switch: off unchecks and disables the whole
    // table (the server also forces every preference of the plugin off
    // on save); on re-enables only the switches it disabled itself, so
    // channels the site has not connected stay disabled.
    function pnSetPluginEnabled($plugin, enabled) {
      var $master = $plugin.find('input[type="checkbox"][name^="pn_plugin_enabled["]').first();
      $master.prop('checked', enabled);
      $plugin.toggleClass('userspn-pn-notif-plugin-off', !enabled);
      $plugin.find('input[type="checkbox"][name^="pn_prefs["]').each(function () {
        var $input = $(this);
        if (!enabled) {
          if (!$input.prop('disabled')) {
            $input.data('pn-master-disabled', true);
            $input.prop('checked', false).prop('disabled', true);
          }
        } else if ($input.data('pn-master-disabled')) {
          $input.removeData('pn-master-disabled');
          $input.prop('disabled', false);
        }
      });
    }
    $(document).on('change', 'input[type="checkbox"][name^="pn_plugin_enabled["]', function () {
      pnSetPluginEnabled($(this).closest('.userspn-pn-notif-plugin'), this.checked);
    });

    // ---- Suite Integrations (admin settings) ----
    $(document).on('submit', '.userspn-suite-integrations-form', function (e) {
      e.preventDefault();
      var $form = $(this);
      pnPostForm($form, 'userspn_suite_integrations_save', null,
        $form.find('.userspn-pn-int-feedback'));
    });

    $(document).on('click', '.userspn-pn-int-send-test', function () {
      var $button = $(this);
      var channel = $button.attr('data-channel');
      var $form = $button.closest('.userspn-suite-integrations-form, #userspn-suite-integrations');
      var $result = $form.find('.userspn-pn-int-send-test-result[data-channel="' + channel + '"]');
      var destination = $form.find('.userspn-pn-int-test-destination[data-channel="' + channel + '"]').val() || '';
      $button.prop('disabled', true);
      $result.text('…');
      pnPostForm($form, 'userspn_suite_integrations_send_test',
        { pn_channel: channel, pn_test_destination: destination }, null,
        function (result) {
          $result.text(result.message || '');
          $button.prop('disabled', false);
        });
    });

    $(document).on('click', '.userspn-pn-int-test', function () {
      var $button = $(this);
      var channel = $button.attr('data-channel');
      var $form = $button.closest('.userspn-suite-integrations-form, #userspn-suite-integrations'); // pn-suite-integrations-settings-section-20261220
      var $result = $form.find('.userspn-pn-int-test-result[data-channel="' + channel + '"]');
      $button.prop('disabled', true);
      $result.text('…');
      pnPostForm($form, 'userspn_suite_integrations_test',
        { pn_channel: channel }, null,
        function (result) {
          $result.text(result.message || '');
          $button.prop('disabled', false);
        });
    });
  });
})(jQuery);