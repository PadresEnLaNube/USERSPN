(function($) {
	'use strict';

  // Promise-based reCAPTCHA loader (shared, deduplicates script tags)
  var recaptchaLoadPromise = null;

  function loadRecaptchaScript() {
    if (recaptchaLoadPromise) return recaptchaLoadPromise;

    // Already loaded by another script (e.g. userspn-ajax.js)
    if (typeof grecaptcha !== 'undefined') {
      recaptchaLoadPromise = Promise.resolve();
      return recaptchaLoadPromise;
    }

    recaptchaLoadPromise = new Promise(function(resolve, reject) {
      // Check if the script tag already exists
      var existing = document.querySelector('script[src*="recaptcha/api.js"]');
      if (existing) {
        // Script tag exists but hasn't executed yet - poll for it
        var polls = 0;
        var interval = setInterval(function() {
          if (typeof grecaptcha !== 'undefined') {
            clearInterval(interval);
            resolve();
          } else if (polls++ > 50) { // 5 seconds
            clearInterval(interval);
            reject(new Error('reCAPTCHA script timeout'));
          }
        }, 100);
        return;
      }

      var script = document.createElement('script');
      script.src = 'https://www.google.com/recaptcha/api.js?render=' + userspn_security.recaptcha_site_key;
      script.onload = function() { resolve(); };
      script.onerror = function() { recaptchaLoadPromise = null; reject(new Error('reCAPTCHA script failed to load')); };
      document.head.appendChild(script);
    });

    return recaptchaLoadPromise;
  }

  /**
   * Clean URL parameters after user registration to prevent popup from reopening
   */
  function userspn_clean_url_params() {
    try {
      if (window.history && window.history.replaceState) {
        var currentUrl = window.location.href;
        var url = new URL(currentUrl);
        var hadParams = false;

        // Remove popup-related parameters
        var paramsToRemove = [
          'hostpn_action',
          'hostpn_popup',
          'hostpn_tab',
          'userspn_action',
          'userspn_popup',
          'userspn_tab',
          'hostpn_btn_id',
          'userspn_btn_id'
        ];

        paramsToRemove.forEach(function(param) {
          if (url.searchParams.has(param)) {
            url.searchParams.delete(param);
            hadParams = true;
          }
        });

        if (hadParams) {
          var newUrl = url.toString();
          console.log('[USERSPN] Cleaning URL:', currentUrl, '->', newUrl);

          // Replace the current URL without reloading the page
          window.history.replaceState({}, document.title, newUrl);

          // Also update the href in case of refresh
          if (window.history.pushState) {
            window.history.replaceState(null, document.title, newUrl);
          }
        }
      }
    } catch (error) {
      console.error('[USERSPN] Error cleaning URL:', error);
    }
  }

  $(document).ready(function() {
    var recaptchaEnabled = (typeof userspn_security !== 'undefined' && userspn_security.recaptcha_enabled && userspn_security.recaptcha_site_key);

    $(document).on('submit', '#userspn-user-register-fields', function(e) {
      var userspn_form = $(this);
      var userspn_btn = userspn_form.find('input[type="submit"]');
      var userspn_waiting = userspn_btn.siblings('.userspn-waiting');

      // Ignore repeat submits while a registration is already in flight.
      if (userspn_form.data('userspn-register-submitting')) {
        return false;
      }
      userspn_form.data('userspn-register-submitting', true);

      // Disable the button for real and show the Data class loader printed
      // next to it (USERSPN_Data::userspn_loader(), which is hidden with
      // the userspn-display-none class). The loader covers the whole wait,
      // including the reCAPTCHA token request.
      userspn_btn.prop('disabled', true).addClass('userspn-link-disabled');
      userspn_waiting.removeClass('userspn-display-none userspn-display-none-soft').show();

      // Restore the button and hide the loader on every outcome, so a
      // failed or timed out request never leaves the form looking frozen.
      function userspn_register_restore() {
        userspn_form.data('userspn-register-submitting', false);
        userspn_btn.prop('disabled', false).removeClass('userspn-link-disabled');
        userspn_waiting.addClass('userspn-display-none');
      }

      var ajax_url = userspn_ajax.ajax_url;
      var data = {
        action: 'userspn_ajax_nopriv',
        userspn_ajax_nopriv_type: 'userspn_profile_create',
        userspn_ajax_nopriv_nonce: userspn_ajax.userspn_ajax_nonce,
        ajax_keys: [],
      };

      // Add honeypot field if enabled
      if (typeof userspn_security !== 'undefined' && userspn_security.honeypot_enabled) {
        data['userspn_honeypot_field'] = '';
      }

      if (!(typeof window['userspn_window_vars'] !== 'undefined')) {
        window['userspn_window_vars'] = [];
      }

      $('#userspn-user-register-fields input:not([type="submit"]), #userspn-user-register-fields select, #userspn-user-register-fields textarea').each(function(index, element) {

        if ($(this).attr('multiple') && $(this).parents('.userspn-html-multi-group').length) {
          if (!(typeof window['userspn_window_vars']['form_field_' + element.name] !== 'undefined')) {
            window['userspn_window_vars']['form_field_' + element.name] = [];
          }

          window['userspn_window_vars']['form_field_' + element.name].push($(element).val());

          data[element.name] = window['userspn_window_vars']['form_field_' + element.name];
        }else{
          if ($(this).is(':checkbox')) {
            if ($(this).is(':checked')) {
              data[element.name] = $(element).val();
            }else{
              data[element.name] = '';
            }
          }else if ($(this).is(':radio')) {
            if ($(this).is(':checked')) {
              data[element.name] = $(element).val();
            }
          }else{
            // Only set the value if it's not already set or if the current value is not empty
            if (!data.hasOwnProperty(element.name) || data[element.name] === '' || data[element.name] === null) {
              data[element.name] = $(element).val();
            }
          }
        }

        data.ajax_keys.push({
          id: element.name,
          node: element.nodeName,
          type: element.type,
        });
      });

      // Get reCAPTCHA token then submit
      function getRecaptchaTokenAndSubmit() {
        if (!recaptchaEnabled) {
          submitForm();
          return;
        }

        loadRecaptchaScript().then(function() {
          // Wait for grecaptcha.ready
          if (typeof grecaptcha !== 'undefined') {
            grecaptcha.ready(function() {
              grecaptcha.execute(userspn_security.recaptcha_site_key, {action: 'register'}).then(function(token) {
                data['g-recaptcha-response'] = token;
                submitForm();
              }).catch(function() {
                // Submit without token - server will log warning but allow registration
                submitForm();
              });
            });
          } else {
            submitForm();
          }
        }).catch(function() {
          // Submit without token - server will log warning but allow registration
          submitForm();
        });
      }

      function submitForm() {
        $.ajax({
          url: ajax_url,
          method: 'POST',
          data: data,
          timeout: 60000
        }).done(function(response) {
          console.log('data', data, 'response', response);

          // Try to parse JSON response (security errors now return JSON)
          var parsed = null;
          if (typeof response === 'string') {
            try { parsed = JSON.parse(response); } catch(e) { parsed = null; }
          } else {
            parsed = response;
          }

          if (parsed && parsed.error_key === 'userspn_profile_create_security_error') {
            // Show specific security error message
            var msg = parsed.error_message || userspn_i18n.security_error || 'Security validation failed. Please try again.';
            userspn_get_main_message(msg);
          } else if (response == 'userspn_profile_create_error') {
            userspn_get_main_message(userspn_i18n.an_error_has_occurred);
          }else if (response == 'userspn_profile_create_existing') {
            userspn_get_main_message(userspn_i18n.user_existing);
            $('.userspn-tab-links[data-userspn-id="userspn-tab-login"]').click();

            if (!$('.userspn-profile-wrapper .user-existing').length) {
              $('.userspn-profile-wrapper').prepend('<div class="userspn-alert userspn-alert-warning user-existing">' + userspn_i18n.user_existing + '</div>');
            }

            $('#userspn-login input#user_login').focus();
          }else if (response == 'userspn_profile_create_pending') {
            userspn_clean_url_params();
            userspn_form.trigger('reset');
            var pendingMsg = userspn_i18n.user_pending_approval || 'Your account has been created and is awaiting administrator approval. You will receive an email once it has been approved.';
            userspn_get_main_message(pendingMsg);
            if (!$('.userspn-profile-wrapper .user-pending-approval').length) {
              $('.userspn-profile-wrapper').prepend('<div class="userspn-alert userspn-alert-warning user-pending-approval">' + pendingMsg + '</div>');
            }
          }else if (response == 'userspn_profile_create_simple_success') {
            // Clean URL immediately
            userspn_clean_url_params();

            userspn_form.trigger('reset');
            userspn_get_main_message(userspn_i18n.user_created_check_email);

            if (!$('.userspn-profile-wrapper .user-created-check-email').length) {
              if ($('.userspn-profile-wrapper .user-unlogged').length) {
                $('.userspn-profile-wrapper .user-unlogged').fadeOut('slow');
              }

              $('.userspn-profile-wrapper').prepend('<div class="userspn-alert userspn-alert-warning user-created-check-email">' + userspn_i18n.user_created_check_email + '</div>');
            }
          }else {
            // Clean URL immediately for any other success response
            userspn_clean_url_params();

            $('.userspn-tab-links[data-userspn-id="userspn-tab-login"]').click();

            setTimeout(function() {
              userspn_get_main_message(userspn_i18n.user_created);

              if (!$('.userspn-profile-wrapper .user-created').length) {
                 if ($('.userspn-profile-wrapper .user-unlogged').length) {
                  $('.userspn-profile-wrapper .user-unlogged').fadeOut('slow');
                 }

                $('.userspn-profile-wrapper').prepend('<div class="userspn-alert userspn-alert-warning user-created">' + userspn_i18n.user_created + '</div>');
              }

              $('#userspn-login input#user_login').focus();
            }, 1000);
          }

        }).fail(function() {
          userspn_get_main_message(userspn_i18n.an_error_has_occurred);
        }).always(function() {
          userspn_register_restore();
        });
      }

      getRecaptchaTokenAndSubmit();

      delete window['userspn_window_vars'];
      return false;
    });
  });
})(jQuery);
