(function($) {
	'use strict';

  $(document).ready(function() {
    var userspnRecaptchaLoaderPromise = null;

    function userspnLoadRecaptchaScript() {
      if (typeof userspn_security === 'undefined' || !userspn_security.recaptcha_enabled || !userspn_security.recaptcha_site_key) {
        return null;
      }

      if (userspnRecaptchaLoaderPromise) {
        return userspnRecaptchaLoaderPromise;
      }

      if (typeof grecaptcha !== 'undefined') {
        userspnRecaptchaLoaderPromise = Promise.resolve();
        return userspnRecaptchaLoaderPromise;
      }

      userspnRecaptchaLoaderPromise = new Promise(function(resolve, reject) {
        // Check if script tag already exists (e.g. loaded by register form)
        var existing = document.querySelector('script[src*="recaptcha/api.js"]');
        if (existing) {
          var polls = 0;
          var interval = setInterval(function() {
            if (typeof grecaptcha !== 'undefined') {
              clearInterval(interval);
              resolve();
            } else if (polls++ > 50) {
              clearInterval(interval);
              reject();
            }
          }, 100);
          return;
        }

        var script = document.createElement('script');
        script.src = 'https://www.google.com/recaptcha/api.js?render=' + userspn_security.recaptcha_site_key;
        script.async = true;
        script.defer = true;
        script.onload = function() {
          resolve();
        };
        script.onerror = function() {
          userspnRecaptchaLoaderPromise = null;
          reject();
        };
        document.head.appendChild(script);
      });

      return userspnRecaptchaLoaderPromise;
    }
    $(document).on('submit', '.userspn-form', function(e){
      var userspn_form = $(this);
      var userspn_btn = userspn_form.find('input[type="submit"]');
      userspn_btn.addClass('userspn-link-disabled').siblings('.userspn-waiting').removeClass('userspn-display-none');

      var ajax_url = userspn_ajax.ajax_url;
      var data = {
        action: 'userspn_ajax_nopriv',
        userspn_ajax_nopriv_type: 'userspn_form_save',
        userspn_ajax_nopriv_nonce: userspn_ajax.userspn_ajax_nonce,
        userspn_form_id: userspn_form.attr('id'),
        userspn_form_type: userspn_btn.attr('data-userspn-type'),
        userspn_form_subtype: userspn_btn.attr('data-userspn-subtype'),
        userspn_form_user_id: userspn_btn.attr('data-userspn-user-id'),
        userspn_form_post_id: userspn_btn.attr('data-userspn-post-id'),
        ajax_keys: [],
      };

      if (!(typeof window['userspn_window_vars'] !== 'undefined')) {
        window['userspn_window_vars'] = [];
      }

      $(userspn_form.find('input:not([type="submit"]), select, textarea')).each(function(index, element) {
        if ($(this).parents('.userspn-html-multi-group').length) {
          if (!(typeof window['userspn_window_vars']['form_field_' + element.name] !== 'undefined')) {
            window['userspn_window_vars']['form_field_' + element.name] = [];
          }

          window['userspn_window_vars']['form_field_' + element.name].push($(element).val());

          data[element.name] = window['userspn_window_vars']['form_field_' + element.name];
        }else if (element.name.slice(-2) === '[]') {
          // pn-suite-integrations-settings-section-20261220: repeated fields (integrations matrix)
          if (!Array.isArray(data[element.name])) { data[element.name] = []; }
          data[element.name].push($(element).val());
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
            data[element.name] = $(element).val();
          }
        }

        // Integrations fields are saved server-side from $_POST;
        // keep their secrets out of the generic key/value payload.
        if (element.name.indexOf('pn_int_') !== 0 && element.name !== 'pn_integrations_nonce') {
          data.ajax_keys.push({
            id: element.name,
            node: element.nodeName,
            type: element.type,
          });
        }
      });

      $.post(ajax_url, data, function(response) {
        // Parse JSON response to extract error_key
        var responseData = response;
        if (typeof response === 'string') {
          try { responseData = JSON.parse(response); } catch(e) {}
        }
        var errorKey = (typeof responseData === 'object' && responseData !== null) ? (responseData.error_key || '') : response;

        if (response == 'userspn_profile_edit_success') {
          userspn_get_main_message(userspn_i18n.profile_updated);
          $(document).trigger('userspn_profile_updated');
        }else if (errorKey === 'userspn_form_save_error_unauthorized') {
          userspn_get_main_message(responseData.error_content || userspn_i18n.an_error_has_occurred);
        }else if (errorKey === 'userspn_form_save_error_unlogged') {
          userspn_get_main_message(userspn_i18n.user_unlogged);

          if (!$('.userspn-profile-wrapper .user-unlogged').length) {
            $('.userspn-profile-wrapper').prepend('<div class="userspn-alert userspn-alert-warning user-unlogged">' + userspn_i18n.user_unlogged + '</div>');
          }

          USERSPN_Popups.open($('#userspn-profile-popup'));
          $('#userspn-login input#user_login').focus();
        }else if (errorKey === 'userspn_form_save_error' || errorKey === 'userspn_nonce_ajax_nopriv_error_required' || errorKey === 'userspn_nonce_ajax_nopriv_error_invalid') {
          userspn_get_main_message(responseData.error_content || userspn_i18n.an_error_has_occurred);
        }else {
          userspn_get_main_message(userspn_i18n.saved_successfully);
        }

        userspn_btn.removeClass('userspn-link-disabled').siblings('.userspn-waiting').fadeOut('fast');
      }).fail(function() {
        // Transport-level failure: recover the button and its loader
        // exactly as on success, and tell the admin it did not save.
        userspn_btn.removeClass('userspn-link-disabled').siblings('.userspn-waiting').fadeOut('fast');
        userspn_get_main_message(userspn_i18n.an_error_has_occurred);
      });

      delete window['userspn_window_vars'];
      return false;
    });

    $(document).on('click', '.userspn-input-editor-builder-btn-add', function(e) {
      e.preventDefault();
      var userspn_btn = $(this);
      var userspn_ul = userspn_btn.closest('.userspn-toggle-content').find('.userspn-input-editor-builder-ul');
      userspn_btn.addClass('userspn-link-disabled');

      var ajax_url = userspn_ajax.ajax_url;
      var data = {
        action: 'userspn_ajax',
        userspn_ajax_type: 'userspn_input_editor_builder_add',
        userspn_ajax_nonce: userspn_ajax.userspn_ajax_nonce,
        userspn_meta: userspn_btn.attr('data-userspn-meta'),
        userspn_form_type: userspn_btn.closest('.userspn-user-register-fields-wrapper').attr('data-userspn-form-type'),
      };

      $.post(ajax_url, data, function(response) {
        $('.userspn-user-register-fields-edition').append(response);
        userspn_btn.removeClass('userspn-link-disabled');

        $('.userspn-select').each(function(index) {
          if ($(this).attr('multiple') == 'true') {
            // For a multiple select
            $(this).USERSPN_Selector({
              multiple: true,
              searchable: true,
              placeholder: userspn_i18n.select_options,
            });
          }else{
            // For a single select
            $(this).USERSPN_Selector();
          }
        });
      });
    });

    $(document).on('submit', '#userspn-newsletter-form', function(e) {
      var userspn_form = $(this);
      var userspn_btn = userspn_form.find('.userspn-newsletter-btn');
      userspn_btn.addClass('userspn-link-disabled').siblings('.userspn-waiting').fadeIn('slow');

      var ajax_url = userspn_ajax.ajax_url;
      var data = {
        action: 'userspn_ajax_nopriv',
        userspn_ajax_nopriv_type: 'userspn_newsletter',
        userspn_ajax_nopriv_nonce: userspn_ajax.userspn_ajax_nonce,
        userspn_email: userspn_form.find('#userspn-newsletter-email').val(),
      };

      var honeypotField = userspn_form.find('input[name="userspn_honeypot_field"]');
      if (honeypotField.length) {
        data['userspn_honeypot_field'] = honeypotField.val();
      }

      var recaptchaEnabled = (typeof userspn_security !== 'undefined' && userspn_security.recaptcha_enabled && userspn_security.recaptcha_site_key);

      function submitNewsletter() {
        $.post(ajax_url, data, function(response) {
          if (response == 'userspn_newsletter_success_activation_sent') {
            userspn_get_main_message(userspn_i18n.activation_email);
            $('.userspn-newsletter').html('<div class="userspn-alert-warning"><p>' + userspn_i18n.email_sent + '</p></div>');
          }else if (response == 'userspn_newsletter_success') {
            userspn_get_main_message(userspn_i18n.newsletter_subscribed);
            $('.userspn-newsletter').html('<div class="userspn-alert-success"><p>' + userspn_i18n.newsletter_subscribed + '</p></div>');
          }else if(response == 'userspn_newsletter_error_exceeded') {
            userspn_get_main_message(userspn_i18n.email_too_many);
            $('.userspn-newsletter').html('<div class="userspn-alert-error"><p>' + userspn_i18n.email_too_many + '</p></div>');
          }else if(response == 'userspn_newsletter_security_error') {
            userspn_get_main_message(userspn_i18n.security_error || userspn_i18n.an_error_has_occurred);
          }else if(response == 'userspn_newsletter_error') {
            userspn_get_main_message(userspn_i18n.an_error_has_occurred);
          }else{
            userspn_get_main_message(userspn_i18n.an_error_has_occurred);
          }

          USERSPN_Popups.close();
          userspn_btn.removeClass('userspn-link-disabled').siblings('.userspn-waiting').fadeOut('slow');
        });
      }

      function executeRecaptchaAndSubmit() {
        if (recaptchaEnabled && typeof grecaptcha !== 'undefined') {
          grecaptcha.ready(function() {
            grecaptcha.execute(userspn_security.recaptcha_site_key, {action: 'newsletter'}).then(function(token) {
              data['g-recaptcha-response'] = token;
              submitNewsletter();
            }).catch(function() {
              submitNewsletter();
            });
          });
        } else {
          submitNewsletter();
        }
      }

      // Lazy load: only load reCAPTCHA when the user actually submits
      if (recaptchaEnabled && typeof grecaptcha === 'undefined') {
        var loaderPromise = userspnLoadRecaptchaScript();
        if (loaderPromise) {
          loaderPromise.then(function() {
            executeRecaptchaAndSubmit();
          }).catch(function() {
            submitNewsletter();
          });
        } else {
          submitNewsletter();
        }
      } else {
        executeRecaptchaAndSubmit();
      }

      return false;
    });
  });
})(jQuery);
