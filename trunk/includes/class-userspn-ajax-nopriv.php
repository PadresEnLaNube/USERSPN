<?php
if (!defined('ABSPATH')) {
    exit;
}
/**
 * Load the plugin no private Ajax functions.
 *
 * Load the plugin no private Ajax functions to be executed in background.
 *
 * @link       padresenlanube.com/
 * @since      1.0.0
 * @package    USERSPN
 * @subpackage USERSPN/includes
 * @author     Padres en la Nube
 */
class USERSPN_Ajax_Nopriv {
  /**
   * Whether a user meta key names plugin-internal or WordPress-core
   * state that a request must never write directly: membership
   * status/role (trusted by the memberships cron to grant roles),
   * payment, approval, invitation, 2FA/passkey, social-link and
   * reCAPTCHA state, the core capability keys and the session token
   * store. Profile extra fields (userspn_user_*) and standard
   * profile keys (first_name, last_name, ...) are NOT internal and
   * keep saving exactly as before.
   *
   * @since    1.1.139
   */
  private static function is_internal_meta_key($key) {
    // Canonical implementation: USERSPN_Security::is_internal_meta_key()
    // (shared with the private dispatcher and the REST API since 1.1.148).
    return USERSPN_Security::is_internal_meta_key($key);
  }

  /**
   * Load the plugin templates.
   *
   * @since    1.0.0
   */
  public function userspn_ajax_nopriv_server() {
    if (array_key_exists('userspn_ajax_nopriv_type', $_POST)) {
      if (!array_key_exists('userspn_ajax_nopriv_nonce', $_POST)) {
        echo wp_json_encode([
          'error_key' => 'userspn_nonce_ajax_nopriv_error_required',
          'error_content' => esc_html(__('Security check failed: Nonce is required.', 'userspn')),
        ]);

        exit;
      }

      if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['userspn_ajax_nopriv_nonce'])), 'userspn-nonce')) {
        echo wp_json_encode([
          'error_key' => 'userspn_nonce_ajax_nopriv_error_invalid',
          'error_content' => esc_html(__('Security check failed: Invalid nonce.', 'userspn')),
        ]);

        exit;
      }

      $userspn_ajax_nopriv_type = sanitize_key(wp_unslash($_POST['userspn_ajax_nopriv_type']));
      
      $userspn_ajax_keys = !empty($_POST['userspn_ajax_keys']) && is_array($_POST['userspn_ajax_keys']) ? array_map(function($key) {
        $key = is_array($key) ? $key : [];
        return array(
          'id' => isset($key['id']) && is_scalar($key['id']) ? sanitize_key($key['id']) : '',
          // userspn-symbol-field-save-20261222: the name the browser
          // actually posted (the field id verbatim). Field ids built
          // from labels with symbols or non-ASCII characters contain
          // percent-encoded sequences (e.g. %e2%99%80) that
          // sanitize_key() rewrites (e29980), so looking the value up
          // in $_POST by the sanitized id alone never found it and
          // the field saved empty while the form reported success.
          // The raw name is kept ONLY to find the posted value; the
          // storage key stays the sanitized id, exactly where these
          // values have always been written.
          'raw_id' => isset($key['id']) && is_scalar($key['id']) ? (string) $key['id'] : '',
          'node' => isset($key['node']) && is_scalar($key['node']) ? sanitize_key($key['node']) : '',
          'type' => isset($key['type']) && is_scalar($key['type']) ? sanitize_key($key['type']) : '',
          'multiple' => isset($key['multiple']) && is_scalar($key['multiple']) ? sanitize_text_field($key['multiple']) : ''
        );
      }, wp_unslash($_POST['userspn_ajax_keys'])) : [];
      // Backwards compatibility: accept 'ajax_keys' if 'userspn_ajax_keys' not present
      if (empty($userspn_ajax_keys) && !empty($_POST['ajax_keys'])) {
        $userspn_ajax_keys = is_array($_POST['ajax_keys']) ? array_map(function($key) {
          $key = is_array($key) ? $key : [];
          return array(
            'id' => isset($key['id']) && is_scalar($key['id']) ? sanitize_key($key['id']) : '',
            // userspn-symbol-field-save-20261222: see the raw_id note
            // in the userspn_ajax_keys map above.
            'raw_id' => isset($key['id']) && is_scalar($key['id']) ? (string) $key['id'] : '',
            'node' => isset($key['node']) && is_scalar($key['node']) ? sanitize_key($key['node']) : '',
            'type' => isset($key['type']) && is_scalar($key['type']) ? sanitize_key($key['type']) : '',
            'multiple' => isset($key['multiple']) && is_scalar($key['multiple']) ? sanitize_text_field($key['multiple']) : ''
          );
        }, wp_unslash($_POST['ajax_keys'])) : [];
      }

      $userspn_key_value = [];

      if (!empty($userspn_ajax_keys)) {
        foreach ($userspn_ajax_keys as $userspn_key) {
          // Robust detection of multiple-value fields
          // userspn-symbol-field-save-20261222: prefer the raw posted
          // name (see the intake map); the sanitized id is only the
          // storage key, it is not how the browser names the input.
          $raw_id = isset($userspn_key['raw_id']) && $userspn_key['raw_id'] !== '' ? $userspn_key['raw_id'] : (isset($userspn_key['id']) ? $userspn_key['id'] : '');
          $clear_key = str_replace('[]', '', $raw_id);
          
          // DEBUG: Log key processing for select-multiple
          $is_select_multiple = ($userspn_key['node'] === 'SELECT' || $userspn_key['node'] === 'select') && 
                                ($userspn_key['type'] === 'select-multiple');
          
          // Debug logs removed
          
          // For select-multiple fields, check both key formats (with and without [])
          // This is necessary because jQuery POST may preserve [] in key names
          $posted_value = null;
          
          if ($is_select_multiple) {
            // Check both with [] and without [] for select multiple fields
            if (isset($_POST[$raw_id]) && is_array($_POST[$raw_id])) {
              $posted_value = wp_unslash($_POST[$raw_id]);
            } elseif (isset($_POST[$clear_key]) && is_array($_POST[$clear_key])) {
              $posted_value = wp_unslash($_POST[$clear_key]);
            }
          } else {
            // For non-select-multiple fields, check only the clear key
            // This ensures html_multi fields are not affected
            $posted_value = isset($_POST[$clear_key]) ? wp_unslash($_POST[$clear_key]) : null;
          }
          
          $is_multiple_field = (
            $userspn_key['multiple'] === 'true' ||
            $userspn_key['multiple'] === true ||
            $userspn_key['multiple'] === 1 ||
            $userspn_key['type'] === 'select-multiple' ||
            is_array($posted_value)
          );

          if ($is_multiple_field) {
            $userspn_clear_key = $clear_key;
            $userspn_key_value[$userspn_clear_key] = [];

            if (!empty($posted_value)) {
              $unslashed_array = $posted_value;
              if (!is_array($unslashed_array)) {
                $unslashed_array = array($unslashed_array);
              }

              // Special handling: for select[multiple], sanitize the full array at once
              if ($is_select_multiple) {
                $sanitized_array = USERSPN_Forms::userspn_sanitizer(
                  $unslashed_array,
                  'select',
                  'select-multiple',
                  $userspn_key['field_config'] ?? []
                );
                if (!is_array($sanitized_array)) {
                  $sanitized_array = [];
                }
              } else {
                $sanitized_array = array_map(function($value) use ($userspn_key) {
                  return USERSPN_Forms::userspn_sanitizer(
                    $value,
                    $userspn_key['node'],
                    $userspn_key['type'],
                    $userspn_key['field_config'] ?? []
                  );
                }, $unslashed_array);
              }

              // Positional (html_multi) arrays must keep empty and
              // duplicate entries: each index is one row, and dropping
              // a value here shifts every later row of that field
              // against its sibling fields (e.g. a new child's surname
              // landing on the previous child). Only select-multiple
              // values are a set, so only they are filtered/deduped.
              if ($is_select_multiple) {
                $sanitized_array = array_filter($sanitized_array, function($v) { return $v !== '' && $v !== null; });
                $all_numeric = !empty($sanitized_array) && count(array_filter($sanitized_array, 'is_numeric')) === count($sanitized_array);
                if ($all_numeric) {
                  $sanitized_array = array_map('intval', $sanitized_array);
                }
                $sanitized_array = array_values(array_unique($sanitized_array));
              } else {
                $sanitized_array = array_values($sanitized_array);
              }

              $userspn_key_value[$userspn_clear_key] = $sanitized_array;
            } else {
              // Explicitly store empty array for multiple fields with no selection
              $userspn_key_value[$userspn_clear_key] = [];
            }
          } else {
            $sanitized_key = sanitize_key($userspn_key['id']);
            // userspn-symbol-field-save-20261222: the value was
            // posted under the raw field name; the sanitized key is
            // only a fallback for clients posting the storage key.
            $unslashed_value = !empty($_POST[$raw_id]) ? wp_unslash($_POST[$raw_id]) : (!empty($_POST[$sanitized_key]) ? wp_unslash($_POST[$sanitized_key]) : '');
            
            $userspn_key_id = !empty($unslashed_value) ? 
              USERSPN_Forms::userspn_sanitizer(
                $unslashed_value, 
                $userspn_key['node'], 
                $userspn_key['type'],
                $userspn_key['field_config'] ?? [],
              ) : '';
            
              $userspn_key_value[$userspn_key['id']] = $userspn_key_id;
          }
        }
      }

      switch ($userspn_ajax_nopriv_type) {
        case 'userspn_lostpassword':
          if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['userspn_ajax_nopriv_nonce'])), 'userspn-nonce')) {
            wp_send_json_error([
              'error_key' => 'invalid_nonce',
              'error_content' => __('Security check failed. Please try again.', 'userspn')
            ]);
          }
          wp_send_json_success([
            'message' => __('Security check passed. Proceeding with password reset...', 'userspn')
          ]);
          break;
        case 'userspn_form_save':
          $userspn_form_type = !empty($_POST['userspn_form_type']) ? sanitize_key(wp_unslash($_POST['userspn_form_type'])) : '';

          if (!empty($userspn_key_value) && !empty($userspn_form_type)) {
            $userspn_form_id = !empty($_POST['userspn_form_id']) ? sanitize_text_field(wp_unslash($_POST['userspn_form_id'])) : 0;
            $userspn_form_subtype = !empty($_POST['userspn_form_subtype']) ? sanitize_key(wp_unslash($_POST['userspn_form_subtype'])) : '';
            $user_id = !empty($_POST['userspn_form_user_id']) ? absint(wp_unslash($_POST['userspn_form_user_id'])) : 0;
            $post_id = !empty($_POST['userspn_form_post_id']) ? absint(wp_unslash($_POST['userspn_form_post_id'])) : 0;
            $post_type = !empty($_POST['userspn_form_post_type']) ? sanitize_key(wp_unslash($_POST['userspn_form_post_type'])) : '';

            if (($userspn_form_type == 'user' && empty($user_id) && !in_array($userspn_form_subtype, ['user_alt_new'])) || ($userspn_form_type == 'post' && (empty($post_id) && !(!empty($userspn_form_subtype) && in_array($userspn_form_subtype, ['post_new', 'post_edit'])))) || ($userspn_form_type == 'option' && !is_user_logged_in())) {
              // The submitted values used to be stashed in a PHP session
              // here, but nothing ever read them back; starting a session
              // only broke page caching. Just report the error.
              echo wp_json_encode(['error_key' => 'userspn_form_save_error_unlogged', ]);exit;
            }else{
              switch ($userspn_form_type) {
                case 'user':
                  if (!in_array($userspn_form_subtype, ['user_alt_new'])) {
                    if (empty($user_id)) {
                      if (USERSPN_Functions_User::userspn_user_is_admin(get_current_user_id())) {
                        $user_login = !empty($_POST['user_login']) ? sanitize_text_field(wp_unslash($_POST['user_login'])) : 0;
                        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- passwords are only unslashed; sanitizing would alter the credential.
                        $user_password = isset($_POST['user_password']) && is_scalar($_POST['user_password']) ? wp_unslash($_POST['user_password']) : 0;
                        $user_email = !empty($_POST['user_email']) ? sanitize_email(wp_unslash($_POST['user_email'])) : 0;

                        $user_id = USERSPN_Functions_User::userspn_user_insert($user_login, $user_password, $user_email);
                      }
                    }

                    if (!empty($user_id)) {
                      // Authorization: only the account owner or an admin may update user meta
                      if (!is_user_logged_in() || (intval($user_id) !== get_current_user_id() && !USERSPN_Functions_User::userspn_user_is_admin(get_current_user_id()))) {
                        echo wp_json_encode([
                          'error_key' => 'userspn_form_save_error_unauthorized',
                          'error_content' => esc_html(__('You are not authorized to perform this action.', 'userspn')),
                        ]);
                        exit;
                      }

                      foreach ($userspn_key_value as $userspn_key => $userspn_value) {
                        // Skip action and ajax type keys
                        if (in_array($userspn_key, ['action', 'userspn_ajax_nopriv_type'])) {
                          continue;
                        }

                        // Ensure option name is prefixed with userspn_
                        // Special case: if key is just 'userspn', don't add prefix as it's already the main option
                        $original_key = $userspn_key;
                        if ($userspn_key !== 'userspn' && strpos((string)$userspn_key, 'userspn_') !== 0) {
                          $userspn_key = 'userspn_' . $userspn_key;
                        } else {
                          // Key already has correct prefix
                        }

                        // Internal state keys (membership, payment,
                        // approval, 2FA, core capabilities...) are
                        // never written from a request: the memberships
                        // cron trusts userspn_membership_* to grant
                        // roles, so a forged key here would escalate.
                        if (!self::is_internal_meta_key($userspn_key)) {
                          update_user_meta($user_id, $userspn_key, $userspn_value);
                        }

                        // Additionally write to the original (non-prefixed) key
                        // This keeps standard WP fields (first_name, last_name, etc.) and legacy meta in sync
                        if (!empty($original_key) && strpos((string)$original_key, 'userspn_') !== 0 && !self::is_internal_meta_key($original_key)) {
                          update_user_meta($user_id, $original_key, $userspn_value);
                        }
                      }
                    }
                  }

                  do_action('userspn_form_save', $user_id, $userspn_key_value, $userspn_form_type, $userspn_form_subtype, '');
                  break;
                case 'post':
                  if (empty($userspn_form_subtype) || in_array($userspn_form_subtype, ['post_new', 'post_edit'])) {
                    if (empty($post_id)) {
                      // Allow any logged-in user to create a new post
                      if (is_user_logged_in()) {
                        $post_functions = new TASKSPN_Functions_Post();
                        $title = !empty($_POST[$post_type . '_title']) ? TASKSPN_Forms::taskspn_sanitizer(wp_unslash($_POST[$post_type . '_title'])) : '';
                        $description = !empty($_POST[$post_type . '_description']) ? TASKSPN_Forms::taskspn_sanitizer(wp_unslash($_POST[$post_type . '_description'])) : '';
                        
                        $post_id = $post_functions->taskspn_insert_post($title, $description, '', sanitize_title($title), $post_type, 'publish', get_current_user_id());
                      }
                    }

                    if (!empty($post_id)) {
                      // Authorization: only logged-in users who own the post or are admins may update post meta
                      if (!is_user_logged_in()) {
                        echo wp_json_encode([
                          'error_key' => 'userspn_form_save_error_unauthorized',
                          'error_content' => esc_html(__('You are not authorized to perform this action.', 'userspn')),
                        ]);
                        exit;
                      }

                      $post_author_id = intval(get_post_field('post_author', $post_id));
                      if (get_current_user_id() !== $post_author_id && !USERSPN_Functions_User::userspn_user_is_admin(get_current_user_id())) {
                        echo wp_json_encode([
                          'error_key' => 'userspn_form_save_error_unauthorized',
                          'error_content' => esc_html(__('You are not authorized to perform this action.', 'userspn')),
                        ]);
                        exit;
                      }

                      foreach ($userspn_key_value as $userspn_key => $userspn_value) {
                        if ($userspn_key == $post_type . '_title') {
                          wp_update_post([
                            'ID' => $post_id,
                            'post_title' => esc_html($userspn_value),
                          ]);
                        }

                        if ($userspn_key == $post_type . '_description') {
                          wp_update_post([
                            'ID' => $post_id,
                            'post_content' => esc_html($userspn_value),
                          ]);
                        }

                        // Skip action and ajax type keys
                        if (in_array($userspn_key, ['action', 'userspn_ajax_nopriv_type'])) {
                          continue;
                        }

                        // Ensure option name is prefixed with userspn_
                        // Special case: if key is just 'userspn', don't add prefix as it's already the main option
                        if ($userspn_key !== 'userspn' && strpos((string)$userspn_key, 'userspn_') !== 0) {
                          $userspn_key = 'userspn_' . $userspn_key;
                        } else {
                          // Key already has correct prefix
                        }

                        // Positional arrays are saved as submitted:
                        // filtering/deduping would shift row indexes
                        // between sibling html_multi fields.

                        update_post_meta($post_id, $userspn_key, $userspn_value);
                      }
                    }
                  }

                  do_action('userspn_form_save', $post_id, $userspn_key_value, $userspn_form_type, $userspn_form_subtype, $post_type);
                  break;
                case 'option':
                  if (USERSPN_Functions_User::userspn_user_is_admin(get_current_user_id())) {
                    $userspn_settings = new USERSPN_Settings();
                    $userspn_options = $userspn_settings->get_options();
                    $userspn_allowed_options = array_keys($userspn_options);

                    // First, add html_multi field IDs to allowed options temporarily
                    foreach ($userspn_options as $option_key => $option_config) {
                      if (isset($option_config['input']) && $option_config['input'] === 'html_multi' && 
                          isset($option_config['html_multi_fields']) && is_array($option_config['html_multi_fields'])) {
                        foreach ($option_config['html_multi_fields'] as $multi_field) {
                          if (isset($multi_field['id'])) {
                            $userspn_allowed_options[] = $multi_field['id'];
                          }
                        }
                      }
                    }

                    // Process remaining individual fields
                    foreach ($userspn_key_value as $userspn_key => $userspn_value) {
                      // Skip action and ajax type keys
                      if (in_array($userspn_key, ['action', 'userspn_ajax_nopriv_type'])) {
                        continue;
                      }

                      // Ensure option name is prefixed with userspn_
                      // Special case: if key is just 'userspn', don't add prefix as it's already the main option
                      if ($userspn_key !== 'userspn' && strpos((string)$userspn_key, 'userspn_') !== 0) {
                        $userspn_key = 'userspn_' . $userspn_key;
                      } else {
                        // Key already has correct prefix
                      }

                      // Only update if option is in allowed options list
                      if (in_array($userspn_key, $userspn_allowed_options)) {
                        update_option($userspn_key, $userspn_value);
                      }
                    }
                  }

                  // pn-suite-integrations-settings-section-20261220: the Suite Integrations section
                  // is part of this settings form, so the settings
                  // Save button persists it in the same request.
                  if (isset($_POST['pn_integrations_nonce']) && class_exists('USERSPN_Notifications')) {
                    $pn_int_result = USERSPN_Notifications::save_integrations_from_request();
                    if (empty($pn_int_result['success'])) {
                      echo wp_json_encode([
                        'error_key' => 'userspn_suite_integrations_error',
                        'error_content' => isset($pn_int_result['message']) ? $pn_int_result['message'] : '',
                      ]);
                      exit;
                    }
                  }

                  do_action('userspn_form_save', 0, $userspn_key_value, $userspn_form_type, $userspn_form_subtype, '');
                  break;
              }

              $popup_close = in_array($userspn_form_subtype, ['post_new', 'post_edit', 'user_alt_new']) ? true : '';
              $update_list = in_array($userspn_form_subtype, ['post_new', 'post_edit', 'user_alt_new']) ? true : '';
              $check = in_array($userspn_form_subtype, ['post_check', 'post_uncheck']) ? $userspn_form_subtype : '';
              
              if ($update_list && !empty($post_type)) {
                switch ($post_type) {
                  case 'userspn_basecpt':
                    $plugin_post_type_basecpt = new USERSPN_Post_Type_BaseCPT();
                    // Return the full wrapper so the search/add toolbar persists
                    $update_html = $plugin_post_type_basecpt->userspn_basecpt_list_wrapper();
                    break;
                }
              }else{
                $update_html = '';
              }

              echo wp_json_encode(['error_key' => '', 'popup_close' => $popup_close, 'update_list' => $update_list, 'update_html' => $update_html, 'check' => $check]);exit;
            }
          }else{
            echo wp_json_encode(['error_key' => 'userspn_form_save_error', ]);exit;
          }
          break;
        case 'userspn_profile_create':
          $userspn_email = !empty($_POST['userspn_email']) ? sanitize_email(wp_unslash($_POST['userspn_email'])) : '';
          // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- passwords are only unslashed; sanitizing would alter the credential.
          $userspn_password = isset($_POST['userspn_password']) && is_scalar($_POST['userspn_password']) ? wp_unslash($_POST['userspn_password']) : '';
          $extended = get_option('userspn_extended_registration', 'on');
          $plugin_user = new USERSPN_Functions_User();

          // Simple registration: only email required
          if ($extended !== 'on') {
            if (empty($userspn_email)) {
              echo 'userspn_profile_create_error';exit;
            }

            if (email_exists($userspn_email)) {
              // P0 anti-enumeration: same response as a new registration;
              // the account owner is notified by email instead.
              USERSPN_Security::send_existing_account_notice($userspn_email);
              echo 'userspn_profile_create_simple_success';exit;
            }

            $user_data = [
              'email' => $userspn_email,
              'first_name' => '',
              'last_name' => '',
              'description' => '',
              'ip' => USERSPN_Security::get_user_ip(),
              'user_agent' => isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'])) : ''
            ];

            $security_result = USERSPN_Security::validate_registration_security([
                'userspn_honeypot_field' => isset($_POST['userspn_honeypot_field']) ? sanitize_text_field(wp_unslash($_POST['userspn_honeypot_field'])) : '',
                'g-recaptcha-response' => isset($_POST['g-recaptcha-response']) ? sanitize_text_field(wp_unslash($_POST['g-recaptcha-response'])) : '',
              ], $user_data);
            if (is_wp_error($security_result)) {
              $security_error_data = $security_result->get_error_data();
              USERSPN_Security::log_security_event('registration_blocked', $security_result->get_error_message(), [
                'email' => $userspn_email,
                'ip' => USERSPN_Security::get_user_ip(),
                // userspn-recaptcha-error-codes-20261224: keep the WP
                // error code and Google's own error codes (when the
                // block came from reCAPTCHA) so a misconfigured key can
                // be told apart from a blocked bot in the log.
                'error_code' => $security_result->get_error_code(),
                'google_error_codes' => (is_array($security_error_data) && isset($security_error_data['google_error_codes'])) ? $security_error_data['google_error_codes'] : [],
              ]);
              echo wp_json_encode([
                'error_key' => 'userspn_profile_create_security_error',
                'error_message' => $security_result->get_error_message(),
                'error_code' => $security_result->get_error_code(),
              ]);
              exit;
            }

            $userspn_generated_password = wp_generate_password(24, true, true);
            $userspn_login = USERSPN_Functions_User::generate_unique_login($userspn_email);
            $user_id = USERSPN_Functions_User::userspn_user_insert($userspn_login, $userspn_generated_password, $userspn_email, '', '', $userspn_login, $userspn_login, $userspn_login, '', ['subscriber'], [
              ['userspn_secret_token' => bin2hex(openssl_random_pseudo_bytes(16))],
            ]);

            if (!$user_id) {
              $wp_error_msg = '';
              if (USERSPN_Functions_User::$last_insert_error && is_wp_error(USERSPN_Functions_User::$last_insert_error)) {
                $wp_error_msg = USERSPN_Functions_User::$last_insert_error->get_error_message();
              }
              USERSPN_Security::log_security_event('registration_failed', 'User creation failed: ' . ($wp_error_msg ?: 'unknown error'), [
                'email' => $userspn_email,
                'login' => $userspn_login,
                'ip' => USERSPN_Security::get_user_ip(),
                'wp_error' => $wp_error_msg,
              ]);
              echo 'userspn_profile_create_error';exit;
            }

            update_user_meta($user_id, 'userspn_registration_ip', USERSPN_Security::get_user_ip());
            update_user_meta($user_id, 'userspn_registration_user_agent', isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'])) : '');

            if (get_option('userspn_recaptcha_enabled') === 'on') {
              $recaptcha_token = isset($_POST['g-recaptcha-response']) ? sanitize_text_field(wp_unslash($_POST['g-recaptcha-response'])) : '';
              if (!empty($recaptcha_token)) {
                $recaptcha_result = USERSPN_Security::verify_recaptcha($recaptcha_token, 'register');
                if (!is_wp_error($recaptcha_result)) {
                  update_user_meta($user_id, 'userspn_recaptcha_score', $recaptcha_result['score']);
                  update_user_meta($user_id, 'userspn_recaptcha_threshold', $recaptcha_result['threshold']);
                  update_user_meta($user_id, 'userspn_recaptcha_timestamp', current_time('timestamp'));

                  if ($recaptcha_result['is_suspicious']) {
                    update_user_meta($user_id, 'userspn_recaptcha_suspicious', true);
                    USERSPN_Security::send_suspicious_registration_notification($user_id, $recaptcha_result, $user_data);
                    USERSPN_Security::log_security_event('suspicious_registration', 'Suspicious user registration detected', [
                      'user_id' => $user_id,
                      'email' => $userspn_email,
                      'score' => $recaptcha_result['score'],
                      'threshold' => $recaptcha_result['threshold'],
                      'ip' => USERSPN_Security::get_user_ip()
                    ]);
                  } else {
                    update_user_meta($user_id, 'userspn_recaptcha_suspicious', false);
                  }
                }
              }
            }

            wp_new_user_notification($user_id, null, 'user');

            USERSPN_Security::log_security_event('registration_success', 'Simple registration completed successfully', [
              'user_id' => $user_id,
              'email' => $userspn_email,
              'ip' => USERSPN_Security::get_user_ip()
            ]);

            do_action('userspn_profile_create', $user_id, $userspn_key_value);
            if (get_user_meta($user_id, 'userspn_approval_status', true) === 'pending') {
              echo 'userspn_profile_create_pending';exit;
            }
            echo 'userspn_profile_create_simple_success';exit;
          }

          // Extended registration: email + password + optional fields
          if (!empty($userspn_email) && !empty($userspn_password)) {
            if (email_exists($userspn_email)) {
              // P0 anti-enumeration: same response as a new registration;
              // the account owner is notified by email instead.
              USERSPN_Security::send_existing_account_notice($userspn_email);
              echo 'userspn_profile_create_success';exit;
            } else {
              $user_data = [
                'email' => $userspn_email,
                'first_name' => $userspn_key_value['first_name'] ?? '',
                'last_name' => $userspn_key_value['last_name'] ?? '',
                'description' => $userspn_key_value['description'] ?? '',
                'ip' => USERSPN_Security::get_user_ip(),
                'user_agent' => isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'])) : ''
              ];

              $security_result = USERSPN_Security::validate_registration_security([
                'userspn_honeypot_field' => isset($_POST['userspn_honeypot_field']) ? sanitize_text_field(wp_unslash($_POST['userspn_honeypot_field'])) : '',
                'g-recaptcha-response' => isset($_POST['g-recaptcha-response']) ? sanitize_text_field(wp_unslash($_POST['g-recaptcha-response'])) : '',
              ], $user_data);
              if (is_wp_error($security_result)) {
                $security_error_data = $security_result->get_error_data();
                USERSPN_Security::log_security_event('registration_blocked', $security_result->get_error_message(), [
                  'email' => $userspn_email,
                  'ip' => USERSPN_Security::get_user_ip(),
                  // userspn-recaptcha-error-codes-20261224: same error
                  // code capture as the simple registration flow above.
                  'error_code' => $security_result->get_error_code(),
                  'google_error_codes' => (is_array($security_error_data) && isset($security_error_data['google_error_codes'])) ? $security_error_data['google_error_codes'] : [],
                ]);
                echo wp_json_encode([
                  'error_key' => 'userspn_profile_create_security_error',
                  'error_message' => $security_result->get_error_message(),
                  'error_code' => $security_result->get_error_code(),
                ]);
                exit;
              }

              $userspn_login = USERSPN_Functions_User::generate_unique_login($userspn_email);
              $user_id = USERSPN_Functions_User::userspn_user_insert($userspn_login, $userspn_password, $userspn_email, '', '', $userspn_login, $userspn_login, $userspn_login, '', ['subscriber'], [
                ['userspn_secret_token' => bin2hex(openssl_random_pseudo_bytes(16))],
              ]);

              if (!$user_id) {
                $wp_error_msg = '';
                if (USERSPN_Functions_User::$last_insert_error && is_wp_error(USERSPN_Functions_User::$last_insert_error)) {
                  $wp_error_msg = USERSPN_Functions_User::$last_insert_error->get_error_message();
                }
                USERSPN_Security::log_security_event('registration_failed', 'User creation failed: ' . ($wp_error_msg ?: 'unknown error'), [
                  'email' => $userspn_email,
                  'login' => $userspn_login,
                  'password_length' => strlen($userspn_password),
                  'ip' => USERSPN_Security::get_user_ip(),
                  'wp_error' => $wp_error_msg,
                ]);
                echo 'userspn_profile_create_error';exit;
              }

              update_user_meta($user_id, 'userspn_registration_ip', USERSPN_Security::get_user_ip());
              update_user_meta($user_id, 'userspn_registration_user_agent', isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'])) : '');

              if (get_option('userspn_recaptcha_enabled') === 'on') {
                $recaptcha_token = isset($_POST['g-recaptcha-response']) ? sanitize_text_field(wp_unslash($_POST['g-recaptcha-response'])) : '';
                if (!empty($recaptcha_token)) {
                  $recaptcha_result = USERSPN_Security::verify_recaptcha($recaptcha_token, 'register');
                  if (!is_wp_error($recaptcha_result)) {
                    update_user_meta($user_id, 'userspn_recaptcha_score', $recaptcha_result['score']);
                    update_user_meta($user_id, 'userspn_recaptcha_threshold', $recaptcha_result['threshold']);
                    update_user_meta($user_id, 'userspn_recaptcha_timestamp', current_time('timestamp'));

                    if ($recaptcha_result['is_suspicious']) {
                      update_user_meta($user_id, 'userspn_recaptcha_suspicious', true);
                      USERSPN_Security::send_suspicious_registration_notification($user_id, $recaptcha_result, $user_data);
                      USERSPN_Security::log_security_event('suspicious_registration', 'Suspicious user registration detected', [
                        'user_id' => $user_id,
                        'email' => $userspn_email,
                        'score' => $recaptcha_result['score'],
                        'threshold' => $recaptcha_result['threshold'],
                        'ip' => USERSPN_Security::get_user_ip()
                      ]);
                    } else {
                      update_user_meta($user_id, 'userspn_recaptcha_suspicious', false);
                    }
                  }
                }
              }

              foreach ($userspn_key_value as $key => $value) {
                if (!in_array($key, ['action', 'userspn_ajax_nopriv', 'userspn_ajax_nopriv_type', 'userspn_email', 'userspn_password', 'g-recaptcha-response', 'userspn_honeypot_field']) && !self::is_internal_meta_key($key)) {
                  update_user_meta($user_id, $key, $value);
                }
              }

              USERSPN_Security::log_security_event('registration_success', 'User registration completed successfully', [
                'user_id' => $user_id,
                'email' => $userspn_email,
                'ip' => USERSPN_Security::get_user_ip()
              ]);

              do_action('userspn_profile_create', $user_id, $userspn_key_value);
              if (get_user_meta($user_id, 'userspn_approval_status', true) === 'pending') {
                echo 'userspn_profile_create_pending';exit;
              }
              echo 'userspn_profile_create_success';exit;
            }
          } else {
            echo 'userspn_profile_create_error';exit;
          }
          break;
        case 'userspn_newsletter':
          $plugin_user = new USERSPN_Functions_User();
          $userspn_email = !empty($_POST['userspn_email']) ? sanitize_email(wp_unslash($_POST['userspn_email'])) : '';
          $newsletter_recaptcha_result = null;
          $ip_address = USERSPN_Security::get_user_ip();

          if (!empty($userspn_email)) {
            // Validate email format first
            if (!is_email($userspn_email)) {
              USERSPN_Security::log_security_event('newsletter_invalid_email', 'Invalid email format', [
                'email' => $userspn_email,
              ]);
              echo 'userspn_newsletter_error';exit;
            }

            // Rate limiting for newsletter (more strict)
            if (get_option('userspn_rate_limiting_enabled') === 'on') {
              $rate_limit_result = USERSPN_Security::check_rate_limit($ip_address, 'newsletter');
              if (is_wp_error($rate_limit_result)) {
                USERSPN_Security::log_security_event('newsletter_rate_limit_blocked', $rate_limit_result->get_error_message(), [
                  'email' => $userspn_email,
                  'ip' => $ip_address,
                ]);
                echo 'userspn_newsletter_security_error';exit;
              }
            }

            // Validate suspicious email patterns
            $email_validation = USERSPN_Security::validate_email_suspicious($userspn_email);
            if (is_wp_error($email_validation)) {
              // Block temp emails and sequential patterns
              if (in_array($email_validation->get_error_code(), ['suspicious_email_temp', 'suspicious_email_sequential'])) {
                USERSPN_Security::log_security_event('newsletter_email_blocked', $email_validation->get_error_message(), [
                  'email' => $userspn_email,
                  'ip' => $ip_address,
                ]);
                echo 'userspn_newsletter_security_error';exit;
              }
            }

            // Honeypot validation
            if (get_option('userspn_honeypot_enabled') === 'on') {
              $honeypot_validation = USERSPN_Security::verify_honeypot(['userspn_honeypot_field' => isset($_POST['userspn_honeypot_field']) ? sanitize_text_field(wp_unslash($_POST['userspn_honeypot_field'])) : '']);
              if (is_wp_error($honeypot_validation)) {
                USERSPN_Security::log_security_event('newsletter_honeypot_blocked', $honeypot_validation->get_error_message(), [
                  'email' => $userspn_email,
                  'ip' => $ip_address,
                ]);
                echo 'userspn_newsletter_security_error';exit;
              }
            }

            // reCAPTCHA validation
            if (get_option('userspn_recaptcha_enabled') === 'on') {
              $recaptcha_token = isset($_POST['g-recaptcha-response']) ? sanitize_text_field(wp_unslash($_POST['g-recaptcha-response'])) : '';
              if (empty($recaptcha_token)) {
                USERSPN_Security::log_security_event('newsletter_recaptcha_missing', 'reCAPTCHA token missing', [
                  'email' => $userspn_email,
                  'ip' => $ip_address,
                ]);
                echo 'userspn_newsletter_security_error';exit;
              }
              
              $recaptcha_validation = USERSPN_Security::verify_recaptcha($recaptcha_token, 'newsletter');
              if (is_wp_error($recaptcha_validation)) {
                USERSPN_Security::log_security_event('newsletter_recaptcha_blocked', $recaptcha_validation->get_error_message(), [
                  'email' => $userspn_email,
                  'ip' => $ip_address,
                ]);
                echo 'userspn_newsletter_security_error';exit;
              }
              
              $newsletter_recaptcha_result = $recaptcha_validation;
              
              // Block suspicious reCAPTCHA scores
              if ($recaptcha_validation['is_suspicious']) {
                $block_suspicious = get_option('userspn_recaptcha_block_suspicious', 'on');
                if ($block_suspicious === 'on') {
                  USERSPN_Security::log_security_event('newsletter_recaptcha_suspicious_blocked', 'Suspicious reCAPTCHA score blocked', [
                    'email' => $userspn_email,
                    'ip' => $ip_address,
                    'score' => $recaptcha_validation['score'],
                    'threshold' => $recaptcha_validation['threshold'],
                  ]);
                  echo 'userspn_newsletter_security_error';exit;
                }
              }
            }

            // Akismet validation
            if (get_option('userspn_akismet_enabled') === 'on') {
              $akismet_data = [
                'email' => $userspn_email,
                'comment_type' => 'newsletter',
                'comment_content' => '',
              ];
              $akismet_validation = USERSPN_Security::verify_akismet($akismet_data);
              if (is_wp_error($akismet_validation)) {
                USERSPN_Security::log_security_event('newsletter_akismet_blocked', $akismet_validation->get_error_message(), [
                  'email' => $userspn_email,
                  'ip' => $ip_address,
                ]);
                echo 'userspn_newsletter_security_error';exit;
              }
            }

            if (email_exists($userspn_email)) {
              $user_id = get_user_by('email', $userspn_email)->ID;
            } else {
              $userspn_login = USERSPN_Functions_User::generate_unique_login($userspn_email);
              $userspn_password = bin2hex(openssl_random_pseudo_bytes(12));
              $user_id = USERSPN_Functions_User::userspn_user_insert($userspn_login, $userspn_password, $userspn_email, '', '', $userspn_login, $userspn_login, $userspn_login, '', ['userspn_newsletter_subscriber'], []);
            }

            if ($user_id) {
              $user_object = new WP_User($user_id);
              if (!in_array('userspn_newsletter_subscriber', (array) $user_object->roles, true)) {
                $user_object->add_role('userspn_newsletter_subscriber');
              }

              // Store registration IP and user agent for bot analysis
              update_user_meta($user_id, 'userspn_registration_ip', $ip_address);
              update_user_meta($user_id, 'userspn_registration_user_agent', isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'])) : '');
              update_user_meta($user_id, 'userspn_newsletter_registration_timestamp', current_time('timestamp'));

              if (!is_null($newsletter_recaptcha_result)) {
                update_user_meta($user_id, 'userspn_newsletter_recaptcha_score', $newsletter_recaptcha_result['score']);
                update_user_meta($user_id, 'userspn_newsletter_recaptcha_threshold', $newsletter_recaptcha_result['threshold']);
                update_user_meta($user_id, 'userspn_newsletter_recaptcha_timestamp', current_time('timestamp'));
                update_user_meta($user_id, 'userspn_newsletter_recaptcha_suspicious', $newsletter_recaptcha_result['is_suspicious'] ? '1' : '0');

                if ($newsletter_recaptcha_result['is_suspicious']) {
                  USERSPN_Security::log_security_event('newsletter_suspicious', 'Suspicious newsletter subscription detected', [
                    'user_id' => $user_id,
                    'email' => $userspn_email,
                    'score' => $newsletter_recaptcha_result['score'],
                    'threshold' => $newsletter_recaptcha_result['threshold'],
                    'ip' => $ip_address,
                  ]);
                }
              }
            }

            if (get_option('userspn_newsletter_activation') == 'on') {
              $plugin_mailing = new USERSPN_Mailing();
              $result = $plugin_mailing->userspn_send_newsletter_activation_email($user_id, $userspn_email);
              echo wp_kses_post($result);exit;
            } else {
              update_user_meta($user_id, 'userspn_newsletter_active', current_time('timestamp'));
              update_user_meta($user_id, 'userspn_notifications', 'on');

              if (class_exists('MAILPN_Mailing')) {
                $mailpn_plugin = new MAILPN_Mailing();
                $userspn_mailing_plugin = new USERSPN_Mailing();
                $registration_emails = $userspn_mailing_plugin->userspn_get_email_newsletter_welcome($user_id);

                if (!empty($registration_emails)) {
                  foreach ($registration_emails as $mail_id) {
                    $users_to = $mailpn_plugin->mailpn_get_users_to($mail_id);
                    if (in_array($user_id, $users_to)) {
                      do_shortcode('[mailpn-sender mailpn_type="newsletter_welcome" mailpn_user_to="' . $user_id . '" mailpn_subject="' . get_the_title($mail_id) . '" mailpn_id="' . $mail_id . '"]');
                    }
                  }
                }
              } else {
                $subject = __('Welcome to our newsletter', 'userspn');
                $body = __('Hello', 'userspn') . ' ' . esc_html($userspn_email) . ".<br>" . __('You have been subscribed to our newsletter. Welcome aboard!', 'userspn');
                wp_mail($userspn_email, $subject, $body);
              }

              echo 'userspn_newsletter_success';exit;
            }
          } else {
            echo 'userspn_newsletter_error';exit;
          }
          break;

        case 'userspn_email_code_request':
          // Verificar que la funcionalidad esté habilitada
          if (get_option('userspn_email_code_login_enabled') != 'on') {
            echo wp_json_encode([
              'error_key' => 'userspn_code_disabled',
              'error_content' => esc_html(__('This login method is not available.', 'userspn')),
            ]);
            exit;
          }

          // Obtener y validar email
          $userspn_email = isset($_POST['userspn_email']) ? sanitize_email(wp_unslash($_POST['userspn_email'])) : '';

          if (empty($userspn_email) || !is_email($userspn_email)) {
            echo wp_json_encode([
              'error_key' => 'userspn_code_invalid_email',
              'error_content' => esc_html(__('Please enter a valid email address.', 'userspn')),
            ]);
            exit;
          }

          // Verificar que el usuario exista (sin revelar si existe o no)
          $user = get_user_by('email', $userspn_email);

          if (!$user) {
            // Mensaje genérico para no revelar si el usuario existe
            echo wp_json_encode([
              'success' => true,
              'message' => esc_html(__('If the email exists, a verification code has been sent.', 'userspn')),
            ]);
            exit;
          }

          $user_id = $user->ID;

          // Rate limiting: verificar último envío. The response stays
          // generic so it cannot reveal that the account exists.
          $last_sent = get_user_meta($user_id, 'userspn_login_code_last_sent', true);
          $current_time = current_time('timestamp');

          if ($last_sent && ($current_time - $last_sent) < 60) {
            echo wp_json_encode([
              'success' => true,
              'message' => esc_html(__('If the email exists, a verification code has been sent.', 'userspn')),
            ]);
            exit;
          }

          // Generar código de 6 dígitos
          $code = sprintf('%06d', random_int(0, 999999));
          $expiry = $current_time + 900; // 15 minutos

          // P0: store only a hash of the code, never the plain code
          update_user_meta($user_id, 'userspn_login_code', wp_hash_password($code));
          update_user_meta($user_id, 'userspn_login_code_expiry', $expiry);
          update_user_meta($user_id, 'userspn_login_code_attempts', 0);
          update_user_meta($user_id, 'userspn_login_code_last_sent', $current_time);

          // Enviar email con código
          $userspn_mailing = new USERSPN_Mailing();
          $userspn_mailing->userspn_send_login_code_email($user_id, $code);

          echo wp_json_encode([
            'success' => true,
            'message' => esc_html(__('If the email exists, a verification code has been sent.', 'userspn')),
          ]);
          exit;

        case 'userspn_email_code_verify':
          // Verificar que la funcionalidad esté habilitada
          if (get_option('userspn_email_code_login_enabled') != 'on') {
            echo wp_json_encode([
              'error_key' => 'userspn_code_disabled',
              'error_content' => esc_html(__('This login method is not available.', 'userspn')),
            ]);
            exit;
          }

          // Obtener y validar datos
          $userspn_email = isset($_POST['userspn_email']) ? sanitize_email(wp_unslash($_POST['userspn_email'])) : '';
          $userspn_code = isset($_POST['userspn_code']) ? sanitize_text_field(wp_unslash($_POST['userspn_code'])) : '';

          if (empty($userspn_email) || !is_email($userspn_email)) {
            echo wp_json_encode([
              'error_key' => 'userspn_code_invalid_email',
              'error_content' => esc_html(__('Invalid email address.', 'userspn')),
            ]);
            exit;
          }

          if (empty($userspn_code) || strlen($userspn_code) != 6 || !ctype_digit($userspn_code)) {
            echo wp_json_encode([
              'error_key' => 'userspn_code_invalid_format',
              'error_content' => esc_html(__('Invalid code format.', 'userspn')),
            ]);
            exit;
          }

          // Verificar que el usuario exista
          $user = get_user_by('email', $userspn_email);

          if (!$user) {
            echo wp_json_encode([
              'error_key' => 'userspn_code_invalid',
              'error_content' => esc_html(__('Invalid verification code.', 'userspn')),
            ]);
            exit;
          }

          $user_id = $user->ID;

          // Obtener datos del código
          $stored_code = get_user_meta($user_id, 'userspn_login_code', true);
          $expiry = get_user_meta($user_id, 'userspn_login_code_expiry', true);
          $attempts = (int) get_user_meta($user_id, 'userspn_login_code_attempts', true);

          // Verificar intentos máximos
          if ($attempts >= 5) {
            // Limpiar código por seguridad
            delete_user_meta($user_id, 'userspn_login_code');
            delete_user_meta($user_id, 'userspn_login_code_expiry');
            delete_user_meta($user_id, 'userspn_login_code_attempts');
            delete_user_meta($user_id, 'userspn_login_code_last_sent');

            echo wp_json_encode([
              'error_key' => 'userspn_code_max_attempts',
              'error_content' => esc_html(__('Too many failed attempts. Please request a new code.', 'userspn')),
            ]);
            exit;
          }

          // Verificar que el código exista (generic error: do not
          // reveal whether the account or a pending code exists)
          if (empty($stored_code)) {
            echo wp_json_encode([
              'error_key' => 'userspn_code_invalid',
              'error_content' => esc_html(__('Invalid verification code.', 'userspn')),
            ]);
            exit;
          }

          // Verificar expiración
          $current_time = current_time('timestamp');
          if ($current_time > $expiry) {
            // Limpiar código expirado
            delete_user_meta($user_id, 'userspn_login_code');
            delete_user_meta($user_id, 'userspn_login_code_expiry');
            delete_user_meta($user_id, 'userspn_login_code_attempts');

            echo wp_json_encode([
              'error_key' => 'userspn_code_expired',
              'error_content' => esc_html(__('The verification code has expired. Please request a new one.', 'userspn')),
            ]);
            exit;
          }

          // Verificar que el código coincida (stored hashed; legacy
          // plain-text codes from before this update no longer verify)
          if (!wp_check_password($userspn_code, $stored_code)) {
            // Incrementar intentos fallidos
            update_user_meta($user_id, 'userspn_login_code_attempts', $attempts + 1);

            echo wp_json_encode([
              'error_key' => 'userspn_code_incorrect',
              'error_content' => esc_html(__('Incorrect verification code.', 'userspn')),
              'attempts_remaining' => 5 - ($attempts + 1),
            ]);
            exit;
          }

          // Código correcto. Limpiar todas las user meta relacionadas
          // con el código antes de completar el login.
          delete_user_meta($user_id, 'userspn_login_code');
          delete_user_meta($user_id, 'userspn_login_code_expiry');
          delete_user_meta($user_id, 'userspn_login_code_attempts');
          delete_user_meta($user_id, 'userspn_login_code_last_sent');

          // Resetear flag de advertencia de inactividad si existe
          update_user_meta($user_id, 'userspn_inactive_warning_sent', 'off');

          // The email code is a first factor only: when the account
          // has two-factor authentication, the login is parked as
          // pending (transient + HttpOnly cookie, exactly like the
          // sequential password login) and NO auth cookie is issued
          // until the second factor verifies on the login form.
          if (class_exists('USERSPN_2FA') && USERSPN_2FA::is_2fa_enabled()) {
            if (USERSPN_2FA::user_has_2fa_enabled($user_id)) {
              if (class_exists('USERSPN_2FA_Login')) {
                USERSPN_2FA_Login::start_pending_login($user_id, $user->user_login);
              }
              if (get_user_meta($user_id, 'userspn_2fa_method', true) === 'email') {
                USERSPN_2FA::send_email_2fa_code($user_id);
              }

              echo wp_json_encode([
                'success' => true,
                'requires_2fa' => true,
                'message' => esc_html(__('Two-factor authentication required.', 'userspn')),
                'redirect_url' => wp_login_url(),
              ]);
              exit;
            }

            // 2FA is mandatory for this account but not set up, and
            // the grace period is over: same refusal as the password
            // login intercept (USERSPN_2FA_Login::intercept_login()).
            if (USERSPN_2FA::is_2fa_required_for_user($user_id) && !USERSPN_2FA::is_in_grace_period($user_id)) {
              echo wp_json_encode([
                'error_key' => 'userspn_2fa_required',
                'error_content' => esc_html(__('Two-factor authentication is required for your account. Please contact an administrator or set up 2FA in your profile.', 'userspn')),
              ]);
              exit;
            }
          }

          // Sin 2FA pendiente: hacer login
          wp_set_current_user($user_id);
          wp_set_auth_cookie($user_id, true);
          do_action('wp_login', $user->user_login, $user);

          // Determinar URL de redirección
          $redirect_url = home_url();
          if (isset($_POST['redirect_to']) && !empty($_POST['redirect_to'])) {
            $redirect_url = esc_url_raw(wp_unslash($_POST['redirect_to']));
            // Only allow redirects to this site (open redirect protection).
            $redirect_url = wp_validate_redirect($redirect_url, home_url());

            // Limpiar parámetros de popup de la URL
            $parsed_url = wp_parse_url($redirect_url);
            if (isset($parsed_url['query'])) {
              parse_str($parsed_url['query'], $params);
              // Eliminar parámetros relacionados con popups
              unset($params['hostpn_action'], $params['hostpn_popup'], $params['hostpn_tab']);
              unset($params['userspn_action'], $params['userspn_popup'], $params['userspn_tab']);
              unset($params['hostpn_btn_id'], $params['userspn_btn_id']);

              // Reconstruir URL
              $redirect_url = $parsed_url['scheme'] . '://' . $parsed_url['host'];
              if (isset($parsed_url['path'])) {
                $redirect_url .= $parsed_url['path'];
              }
              if (!empty($params)) {
                $redirect_url .= '?' . http_build_query($params);
              }
              if (isset($parsed_url['fragment'])) {
                $redirect_url .= '#' . $parsed_url['fragment'];
              }
            }
          }

          echo wp_json_encode([
            'success' => true,
            'message' => esc_html(__('Login successful!', 'userspn')),
            'redirect_url' => $redirect_url,
          ]);
          exit;

        case 'userspn_google_auth_url':
          // Verificar que Google Login esté habilitado
          if (get_option('userspn_google_login_enabled') != 'on') {
            echo wp_json_encode([
              'error_key' => 'userspn_google_disabled',
              'error_content' => esc_html(__('Google login is not available.', 'userspn')),
            ]);
            exit;
          }

          $client_id = get_option('userspn_google_client_id');
          $client_secret = USERSPN_Security::get_secret_option('userspn_google_client_secret');

          if (empty($client_id) || empty($client_secret)) {
            echo wp_json_encode([
              'error_key' => 'userspn_google_not_configured',
              'error_content' => esc_html(__('Google login is not properly configured.', 'userspn')),
            ]);
            exit;
          }

          // Generar URL de autorización de Google
          // Usar admin-ajax.php como redirect URI (más compatible que REST API)
          $redirect_uri = admin_url('admin-ajax.php?action=userspn_google_callback');
          $state = wp_generate_password(32, false, false);
          set_transient('userspn_google_oauth_state_' . $state, '1', 600);
          $scope = 'email profile';

          $auth_url = add_query_arg([
            'client_id' => $client_id,
            'redirect_uri' => $redirect_uri,
            'response_type' => 'code',
            'scope' => $scope,
            'state' => $state,
            'access_type' => 'online',
            'prompt' => 'select_account',
          ], 'https://accounts.google.com/o/oauth2/v2/auth');

          echo wp_json_encode([
            'success' => true,
            'auth_url' => $auth_url,
          ]);
          exit;

        case 'userspn_facebook_auth_url':
          // Verificar que Meta Login esté habilitado
          if (get_option('userspn_facebook_login_enabled') != 'on') {
            echo wp_json_encode([
              'error_key' => 'userspn_facebook_disabled',
              'error_content' => esc_html(__('Meta login is not available.', 'userspn')),
            ]);
            exit;
          }

          $app_id = get_option('userspn_facebook_app_id');
          $app_secret = USERSPN_Security::get_secret_option('userspn_facebook_app_secret');

          if (empty($app_id) || empty($app_secret)) {
            echo wp_json_encode([
              'error_key' => 'userspn_facebook_not_configured',
              'error_content' => esc_html(__('Meta login is not properly configured.', 'userspn')),
            ]);
            exit;
          }

          // Generar URL de autorización de Meta
          $redirect_uri = admin_url('admin-ajax.php?action=userspn_facebook_callback');
          $state = wp_generate_password(32, false, false);
          set_transient('userspn_facebook_oauth_state_' . $state, '1', 600);
          $scope = 'email,public_profile';

          $auth_url = add_query_arg([
            'client_id' => $app_id,
            'redirect_uri' => $redirect_uri,
            'state' => $state,
            'scope' => $scope,
            'response_type' => 'code',
          ], 'https://www.facebook.com/v18.0/dialog/oauth');

          echo wp_json_encode([
            'success' => true,
            'auth_url' => $auth_url,
          ]);
          exit;

        case 'userspn_github_auth_url':
          // Verificar que GitHub Login esté habilitado
          if (get_option('userspn_github_login_enabled') != 'on') {
            echo wp_json_encode([
              'error_key' => 'userspn_github_disabled',
              'error_content' => esc_html(__('GitHub login is not available.', 'userspn')),
            ]);
            exit;
          }

          $client_id = get_option('userspn_github_client_id');
          $client_secret = USERSPN_Security::get_secret_option('userspn_github_client_secret');

          if (empty($client_id) || empty($client_secret)) {
            echo wp_json_encode([
              'error_key' => 'userspn_github_not_configured',
              'error_content' => esc_html(__('GitHub login is not properly configured.', 'userspn')),
            ]);
            exit;
          }

          // Generar URL de autorización de GitHub
          $redirect_uri = admin_url('admin-ajax.php?action=userspn_github_callback');
          $state = wp_generate_password(32, false, false);
          set_transient('userspn_github_oauth_state_' . $state, '1', 600);
          $scope = 'user:email';

          $auth_url = add_query_arg([
            'client_id' => $client_id,
            'redirect_uri' => $redirect_uri,
            'state' => $state,
            'scope' => $scope,
          ], 'https://github.com/login/oauth/authorize');

          echo wp_json_encode([
            'success' => true,
            'auth_url' => $auth_url,
          ]);
          exit;

        case 'userspn_apple_auth_url':
          // Verificar que Apple Login esté habilitado
          if (get_option('userspn_apple_login_enabled') != 'on') {
            echo wp_json_encode([
              'error_key' => 'userspn_apple_disabled',
              'error_content' => esc_html(__('Apple login is not available.', 'userspn')),
            ]);
            exit;
          }

          $service_id = get_option('userspn_apple_service_id');
          $team_id = get_option('userspn_apple_team_id');
          $key_id = get_option('userspn_apple_key_id');
          $private_key = USERSPN_Security::get_secret_option('userspn_apple_private_key');

          if (empty($service_id) || empty($team_id) || empty($key_id) || empty($private_key)) {
            echo wp_json_encode([
              'error_key' => 'userspn_apple_not_configured',
              'error_content' => esc_html(__('Apple login is not properly configured.', 'userspn')),
            ]);
            exit;
          }

          // Generar URL de autorización de Apple
          $redirect_uri = admin_url('admin-ajax.php?action=userspn_apple_callback');
          $state = wp_generate_password(32, false, false);
          set_transient('userspn_apple_oauth_state_' . $state, '1', 600);
          $scope = 'email name';

          $auth_url = add_query_arg([
            'client_id' => $service_id,
            'redirect_uri' => $redirect_uri,
            'response_type' => 'code',
            'state' => $state,
            'scope' => $scope,
            'response_mode' => 'form_post',
          ], 'https://appleid.apple.com/auth/authorize');

          echo wp_json_encode([
            'success' => true,
            'auth_url' => $auth_url,
          ]);
          exit;

        case 'userspn_x_auth_url':
          if (get_option('userspn_x_login_enabled') != 'on') {
            echo wp_json_encode([
              'error_key' => 'userspn_x_disabled',
              'error_content' => esc_html(__('X login is not available.', 'userspn')),
            ]);
            exit;
          }

          $client_id = get_option('userspn_x_client_id');
          $client_secret = USERSPN_Security::get_secret_option('userspn_x_client_secret');

          if (empty($client_id) || empty($client_secret)) {
            echo wp_json_encode([
              'error_key' => 'userspn_x_not_configured',
              'error_content' => esc_html(__('X login is not properly configured.', 'userspn')),
            ]);
            exit;
          }

          // X OAuth 2.0 with PKCE
          $redirect_uri = admin_url('admin-ajax.php?action=userspn_x_callback');
          $state = wp_generate_password(32, false, false);
          set_transient('userspn_x_oauth_state_' . $state, '1', 600);

          // Generate PKCE code verifier and challenge
          $code_verifier = wp_generate_password(64, false, false);
          $code_challenge = rtrim(strtr(base64_encode(hash('sha256', $code_verifier, true)), '+/', '-_'), '=');

          // Store code verifier in transient scoped to this state
          set_transient('userspn_x_code_verifier_' . $state, $code_verifier, 600);

          $auth_url = add_query_arg([
            'response_type' => 'code',
            'client_id' => $client_id,
            'redirect_uri' => $redirect_uri,
            'scope' => 'users.read tweet.read offline.access',
            'state' => $state,
            'code_challenge' => $code_challenge,
            'code_challenge_method' => 'S256',
          ], 'https://x.com/i/oauth2/authorize');

          echo wp_json_encode([
            'success' => true,
            'auth_url' => $auth_url,
          ]);
          exit;

        case 'userspn_google_callback':
          // Verificar que Google Login esté habilitado
          if (get_option('userspn_google_login_enabled') != 'on') {
            echo wp_json_encode([
              'error_key' => 'userspn_google_disabled',
              'error_content' => esc_html(__('Google login is not available.', 'userspn')),
            ]);
            exit;
          }

          $client_id = get_option('userspn_google_client_id');
          $client_secret = USERSPN_Security::get_secret_option('userspn_google_client_secret');

          if (empty($client_id) || empty($client_secret)) {
            echo wp_json_encode([
              'error_key' => 'userspn_google_not_configured',
              'error_content' => esc_html(__('Google login is not properly configured.', 'userspn')),
            ]);
            exit;
          }

          // Obtener código de autorización
          $code = isset($_POST['code']) ? sanitize_text_field(wp_unslash($_POST['code'])) : '';

          // Verify the OAuth state parameter to prevent Login CSRF. The
          // state is generated by the userspn_google_auth_url flow above and
          // stored as the same single-use transient that the dedicated
          // handler in class-userspn-google-oauth.php verifies and deletes.
          $state = isset($_POST['state']) ? sanitize_text_field(wp_unslash($_POST['state'])) : '';
          if (empty($state) || !get_transient('userspn_google_oauth_state_' . $state)) {
            echo wp_json_encode([
              'error_key' => 'userspn_google_invalid_state',
              'error_content' => esc_html(__('Security check failed. Please try again.', 'userspn')),
            ]);
            exit;
          }
          delete_transient('userspn_google_oauth_state_' . $state);

          if (empty($code)) {
            echo wp_json_encode([
              'error_key' => 'userspn_google_no_code',
              'error_content' => esc_html(__('No authorization code received.', 'userspn')),
            ]);
            exit;
          }

          // Intercambiar código por token de acceso
          $redirect_uri = home_url('/wp-json/userspn/v1/google-callback');

          $token_response = wp_remote_post('https://oauth2.googleapis.com/token', [
            'body' => [
              'code' => $code,
              'client_id' => $client_id,
              'client_secret' => $client_secret,
              'redirect_uri' => $redirect_uri,
              'grant_type' => 'authorization_code',
            ],
            'timeout' => 30,
          ]);

          if (is_wp_error($token_response)) {
            echo wp_json_encode([
              'error_key' => 'userspn_google_token_error',
              'error_content' => esc_html(__('Error connecting to Google.', 'userspn')),
            ]);
            exit;
          }

          $token_data = json_decode(wp_remote_retrieve_body($token_response), true);

          if (empty($token_data['access_token'])) {
            echo wp_json_encode([
              'error_key' => 'userspn_google_no_token',
              'error_content' => esc_html(__('Error obtaining access token.', 'userspn')),
            ]);
            exit;
          }

          // Obtener información del usuario de Google
          $user_info_response = wp_remote_get('https://www.googleapis.com/oauth2/v2/userinfo', [
            'headers' => [
              'Authorization' => 'Bearer ' . $token_data['access_token'],
            ],
            'timeout' => 30,
          ]);

          if (is_wp_error($user_info_response)) {
            echo wp_json_encode([
              'error_key' => 'userspn_google_userinfo_error',
              'error_content' => esc_html(__('Error getting user information.', 'userspn')),
            ]);
            exit;
          }

          $user_info = json_decode(wp_remote_retrieve_body($user_info_response), true);

          if (empty($user_info['email'])) {
            echo wp_json_encode([
              'error_key' => 'userspn_google_no_email',
              'error_content' => esc_html(__('No email address received from Google.', 'userspn')),
            ]);
            exit;
          }

          $google_email = sanitize_email($user_info['email']);
          $google_id = isset($user_info['id']) ? sanitize_text_field($user_info['id']) : '';
          $google_name = isset($user_info['name']) ? sanitize_text_field($user_info['name']) : '';
          $google_picture = isset($user_info['picture']) ? esc_url_raw($user_info['picture']) : '';

          // P0: require a provider-verified email before trusting it
          if (empty($user_info['verified_email']) && empty($user_info['email_verified'])) {
            echo wp_json_encode([
              'error_key' => 'userspn_google_email_unverified',
              'error_content' => esc_html(__('Your email is not verified with the provider.', 'userspn')),
            ]);
            exit;
          }

          // Already-linked identity wins, even if the provider email changed
          $user = null;
          if (!empty($google_id)) {
            $linked_users = get_users(['meta_key' => 'userspn_google_id', 'meta_value' => $google_id, 'number' => 1]);
            if (!empty($linked_users)) {
              $user = $linked_users[0];
            }
          }
          if (!$user) {
            $user = get_user_by('email', $google_email);
            if ($user) {
              // P0: never link a first-time identity silently
              $link_check = USERSPN_Security::social_login_link_check($user, 'google', $google_id);
              if (is_wp_error($link_check)) {
                echo wp_json_encode([
                  'error_key' => 'userspn_google_link_confirmation',
                  'error_content' => esc_html($link_check->get_error_message()),
                ]);
                exit;
              }
            }
          }

          if ($user) {
            // Usuario existe y vinculado - hacer login

            // Actualizar última conexión con Google
            update_user_meta($user->ID, 'userspn_google_last_login', current_time('timestamp'));

            // Login
            wp_set_current_user($user->ID);
            wp_set_auth_cookie($user->ID, true);
            do_action('wp_login', $user->user_login, $user);

            // Resetear flag de advertencia de inactividad
            update_user_meta($user->ID, 'userspn_inactive_warning_sent', 'off');

            echo wp_json_encode([
              'success' => true,
              'message' => esc_html(__('Login successful!', 'userspn')),
              'redirect_url' => home_url(),
            ]);
            exit;
          } else {
            // Usuario no existe - crear nuevo usuario
            $username = sanitize_user(str_replace('@', '_', $google_email));

            // Asegurar que el username sea único
            $base_username = $username;
            $counter = 1;
            while (username_exists($username)) {
              $username = $base_username . '_' . $counter;
              $counter++;
            }

            // Generar password aleatorio
            $password = wp_generate_password(16, true, true);

            // Crear usuario
            $user_id = wp_create_user($username, $password, $google_email);

            if (is_wp_error($user_id)) {
              echo wp_json_encode([
                'error_key' => 'userspn_user_creation_error',
                'error_content' => esc_html(__('Error creating user account.', 'userspn')),
              ]);
              exit;
            }

            // Actualizar datos del usuario
            if (!empty($google_name)) {
              $name_parts = explode(' ', $google_name, 2);
              wp_update_user([
                'ID' => $user_id,
                'first_name' => $name_parts[0],
                'last_name' => isset($name_parts[1]) ? $name_parts[1] : '',
                'display_name' => $google_name,
              ]);
            }

            // Guardar Google ID y metadatos
            update_user_meta($user_id, 'userspn_google_id', $google_id);
            update_user_meta($user_id, 'userspn_google_last_login', current_time('timestamp'));
            update_user_meta($user_id, 'userspn_registration_method', 'google');

            // Guardar foto de perfil de Google si está disponible
            if (!empty($google_picture)) {
              update_user_meta($user_id, 'userspn_google_picture', $google_picture);
            }

            // Ejecutar hook de registro (esto ejecutará userspn_user_register)
            do_action('user_register', $user_id);

            // Login automático
            wp_set_current_user($user_id);
            wp_set_auth_cookie($user_id, true);
            do_action('wp_login', $username, get_user_by('id', $user_id));

            echo wp_json_encode([
              'success' => true,
              'message' => esc_html(__('Account created successfully!', 'userspn')),
              'redirect_url' => home_url(),
            ]);
            exit;
          }

        // 2FA Login Cases
        case 'userspn_2fa_send_email_code':
          // This endpoint sends 2FA email code during login process
          $userspn_email = isset($_POST['userspn_email']) ? sanitize_email(wp_unslash($_POST['userspn_email'])) : '';
          // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- passwords are only unslashed; sanitizing would alter the credential.
          $userspn_password = isset($_POST['userspn_password']) && is_scalar($_POST['userspn_password']) ? wp_unslash($_POST['userspn_password']) : '';

          if (empty($userspn_email) || !is_email($userspn_email)) {
            echo wp_json_encode([
              'error' => esc_html(__('Invalid email address.', 'userspn')),
            ]);
            exit;
          }

          // Verify user exists and password is correct
          $user = get_user_by('email', $userspn_email);
          if (!$user || !wp_check_password($userspn_password, $user->user_pass, $user->ID)) {
            echo wp_json_encode([
              'error' => esc_html(__('Invalid credentials.', 'userspn')),
            ]);
            exit;
          }

          // Send 2FA code
          $result = USERSPN_2FA::send_email_2fa_code($user->ID);
          if (is_wp_error($result)) {
            echo wp_json_encode([
              'error' => $result->get_error_message(),
            ]);
            exit;
          }

          echo wp_json_encode([
            'success' => true,
            'message' => esc_html(__('Verification code sent to your email.', 'userspn')),
          ]);
          exit;

        case 'userspn_2fa_verify_login':
          // This endpoint verifies 2FA code and completes login
          $userspn_email = isset($_POST['userspn_email']) ? sanitize_email(wp_unslash($_POST['userspn_email'])) : '';
          // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- passwords are only unslashed; sanitizing would alter the credential.
          $userspn_password = isset($_POST['userspn_password']) && is_scalar($_POST['userspn_password']) ? wp_unslash($_POST['userspn_password']) : '';
          $userspn_2fa_code = isset($_POST['userspn_2fa_code']) ? sanitize_text_field(wp_unslash($_POST['userspn_2fa_code'])) : '';

          if (empty($userspn_email) || !is_email($userspn_email)) {
            echo wp_json_encode([
              'error' => esc_html(__('Invalid email address.', 'userspn')),
            ]);
            exit;
          }

          // Verify user exists and password is correct
          $user = get_user_by('email', $userspn_email);
          if (!$user || !wp_check_password($userspn_password, $user->user_pass, $user->ID)) {
            echo wp_json_encode([
              'error' => esc_html(__('Invalid credentials.', 'userspn')),
            ]);
            exit;
          }

          $user_id = $user->ID;

          // Verify 2FA code
          if (!USERSPN_2FA::verify_2fa_code($user_id, $userspn_2fa_code)) {
            echo wp_json_encode([
              'error' => esc_html(__('Invalid verification code. Please try again.', 'userspn')),
            ]);
            exit;
          }

          // Code is correct - complete login
          wp_set_current_user($user_id);
          wp_set_auth_cookie($user_id, true);
          do_action('wp_login', $user->user_login, $user);

          // Determinar URL de redirección
          $redirect_url = home_url();
          if (isset($_POST['redirect_to']) && !empty($_POST['redirect_to'])) {
            $redirect_url = esc_url_raw(wp_unslash($_POST['redirect_to']));
            // Only allow redirects to this site (open redirect protection).
            $redirect_url = wp_validate_redirect($redirect_url, home_url());

            // Limpiar parámetros de popup de la URL
            $parsed_url = wp_parse_url($redirect_url);
            if (isset($parsed_url['query'])) {
              parse_str($parsed_url['query'], $params);
              // Eliminar parámetros relacionados con popups
              unset($params['hostpn_action'], $params['hostpn_popup'], $params['hostpn_tab']);
              unset($params['userspn_action'], $params['userspn_popup'], $params['userspn_tab']);
              unset($params['hostpn_btn_id'], $params['userspn_btn_id']);

              // Reconstruir URL
              $redirect_url = $parsed_url['scheme'] . '://' . $parsed_url['host'];
              if (isset($parsed_url['path'])) {
                $redirect_url .= $parsed_url['path'];
              }
              if (!empty($params)) {
                $redirect_url .= '?' . http_build_query($params);
              }
              if (isset($parsed_url['fragment'])) {
                $redirect_url .= '#' . $parsed_url['fragment'];
              }
            }
          }

          echo wp_json_encode([
            'success' => true,
            'message' => esc_html(__('Login successful!', 'userspn')),
            'redirect_url' => $redirect_url,
          ]);
          exit;

        case 'userspn_passkey_auth_options':
          if (get_option('userspn_passkeys_enabled') !== 'on') {
            echo wp_json_encode(['error' => __('Passkeys are not enabled.', 'userspn')]);
            exit;
          }
          $passkeys = new USERSPN_Passkeys();
          $passkey_email = isset($_POST['userspn_email']) ? sanitize_email(wp_unslash($_POST['userspn_email'])) : '';
          $options = $passkeys->create_authentication_options($passkey_email);
          if (is_wp_error($options)) {
            echo wp_json_encode(['error' => $options->get_error_message()]);
            exit;
          }
          echo wp_json_encode(['success' => true, 'options' => $options]);
          exit;

        case 'userspn_passkey_auth_verify':
          if (get_option('userspn_passkeys_enabled') !== 'on') {
            echo wp_json_encode(['error' => __('Passkeys are not enabled.', 'userspn')]);
            exit;
          }
          // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- WebAuthn credential is JSON; it is unslashed, decoded and validated field by field in USERSPN_Passkeys.
          $credential = isset($_POST['credential']) ? wp_unslash($_POST['credential']) : '';
          if (is_string($credential)) {
            $credential = json_decode($credential, true);
          }
          $passkeys = new USERSPN_Passkeys();
          $result = $passkeys->verify_authentication($credential);
          if (is_wp_error($result)) {
            echo wp_json_encode(['error' => $result->get_error_message()]);
            exit;
          }

          $passkey_user_id = $result['user_id'];
          $user = get_userdata($passkey_user_id);

          wp_set_current_user($passkey_user_id);
          wp_set_auth_cookie($passkey_user_id, true);
          do_action('wp_login', $user->user_login, $user);

          if (class_exists('USERSPN_Security')) {
            USERSPN_Security::log_audit_event('login_success', 'User logged in via passkey', [
              'email' => $user->user_email,
              'method' => 'passkey',
            ], $passkey_user_id);
          }

          echo wp_json_encode([
            'success' => true,
            'message' => esc_html(__('Login successful!', 'userspn')),
            'redirect_url' => home_url(),
          ]);
          exit;

        case 'userspn_2fa_check_required':
          // Check if user needs 2FA verification
          $userspn_email = isset($_POST['userspn_email']) ? sanitize_email(wp_unslash($_POST['userspn_email'])) : '';
          // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- passwords are only unslashed; sanitizing would alter the credential.
          $userspn_password = isset($_POST['userspn_password']) && is_scalar($_POST['userspn_password']) ? wp_unslash($_POST['userspn_password']) : '';

          if (empty($userspn_email) || !is_email($userspn_email)) {
            echo wp_json_encode([
              'error' => esc_html(__('Invalid email address.', 'userspn')),
            ]);
            exit;
          }

          // Verify user exists and password is correct
          $user = get_user_by('email', $userspn_email);
          if (!$user || !wp_check_password($userspn_password, $user->user_pass, $user->ID)) {
            // Don't reveal that credentials are invalid for security
            echo wp_json_encode([
              'requires_2fa' => false,
            ]);
            exit;
          }

          $user_id = $user->ID;
          $has_2fa = USERSPN_2FA::user_has_2fa_enabled($user_id);
          $method = get_user_meta($user_id, 'userspn_2fa_method', true);

          echo wp_json_encode([
            'requires_2fa' => $has_2fa,
            'method' => $has_2fa ? $method : 'none',
          ]);
          exit;

        case 'userspn_sequential_login_check_email':
          $identifier = isset($_POST['userspn_identifier']) ? sanitize_text_field(wp_unslash($_POST['userspn_identifier'])) : '';

          if (empty($identifier)) {
            echo wp_json_encode([
              'success'       => false,
              'error_key'     => 'empty_identifier',
              'error_content' => esc_html(__('Please enter your email or username.', 'userspn')),
            ]);
            exit;
          }

          // P0 anti-enumeration: identical response whether or not the
          // account exists, with no display name or avatar. The
          // password step already unifies its error messages.
          if (USERSPN_Security::rate_limit_hit('sequential_login_check', $identifier, 20, 600)) {
            echo wp_json_encode([
              'success'       => false,
              'error_key'     => 'rate_limit',
              'error_content' => esc_html(__('Too many attempts. Please try again later.', 'userspn')),
            ]);
            exit;
          }

          echo wp_json_encode([
            'success' => true,
            'next'    => 'password',
          ]);
          exit;

        case 'userspn_sequential_login_submit':
          $identifier  = isset($_POST['userspn_identifier']) ? sanitize_text_field(wp_unslash($_POST['userspn_identifier'])) : '';
          // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- passwords are only unslashed; sanitizing would alter the credential.
          $password = isset($_POST['userspn_password']) && is_scalar($_POST['userspn_password']) ? wp_unslash($_POST['userspn_password']) : '';
          $remember    = !empty($_POST['userspn_remember']) && in_array(sanitize_text_field(wp_unslash($_POST['userspn_remember'])), ['1', 'true'], true);
          $redirect_to = !empty($_POST['redirect_to']) ? esc_url_raw(wp_unslash($_POST['redirect_to'])) : '';

          if (empty($identifier)) {
            echo wp_json_encode([
              'success'       => false,
              'error_key'     => 'empty_identifier',
              'error_content' => esc_html(__('Please enter your email or username.', 'userspn')),
            ]);
            exit;
          }

          if (empty($password)) {
            echo wp_json_encode([
              'success'       => false,
              'error_key'     => 'empty_password',
              'error_content' => esc_html(__('Please enter your password.', 'userspn')),
            ]);
            exit;
          }

          // Authenticate user
          $creds = [
            'user_login'    => $identifier,
            'user_password' => $password,
            'remember'      => $remember,
          ];

          $user = wp_signon($creds, is_ssl());

          if (is_wp_error($user)) {
            $error_code = $user->get_error_code();
            $error_message = $user->get_error_message();

            // Password verified but 2FA pending: the authenticate filter
            // parked a pending login (transient + cookie) and blocked the
            // sign-on. Send the user to the verification form instead of
            // reporting a generic login error.
            if ($error_code === 'userspn_2fa_required'
                && class_exists('USERSPN_2FA_Login')
                && USERSPN_2FA_Login::get_pending_login() !== null) {
              echo wp_json_encode([
                'success'      => true,
                'requires_2fa' => true,
                'message'      => esc_html(__('Two-factor authentication required.', 'userspn')),
                'redirect_url' => wp_login_url(),
              ]);
              exit;
            }

            if (in_array($error_code, ['incorrect_password', 'invalid_username', 'invalid_email'], true)) {
              $error_message = __('Incorrect password. Please try again.', 'userspn');
              $error_code = 'invalid_credentials';
            }

            echo wp_json_encode([
              'success'       => false,
              'error_key'     => $error_code,
              'error_content' => wp_strip_all_tags($error_message),
            ]);
            exit;
          }

          // Support 2FA if active for this user (fallback for when the
          // authenticate intercept did not already park the login):
          // pending state goes to a transient + HttpOnly cookie, never
          // to a PHP session.
          if (class_exists('USERSPN_2FA') && USERSPN_2FA::is_2fa_enabled() && USERSPN_2FA::user_has_2fa_enabled($user->ID)) {
            // wp_signon already set an auth cookie; revoke it until the
            // second factor is verified.
            wp_clear_auth_cookie();
            wp_set_current_user(0);
            if (class_exists('USERSPN_2FA_Login')) {
              USERSPN_2FA_Login::start_pending_login($user->ID, $user->user_login);
            }
            if (get_user_meta($user->ID, 'userspn_2fa_method', true) === 'email') {
              USERSPN_2FA::send_email_2fa_code($user->ID);
            }

            echo wp_json_encode([
              'success'      => true,
              'requires_2fa' => true,
              'message'      => esc_html(__('Two-factor authentication required.', 'userspn')),
              'redirect_url' => wp_login_url(),
            ]);
            exit;
          }

          wp_set_current_user($user->ID);

          if (empty($redirect_to)) {
            $redirect_to = home_url();
          } else {
            // Only allow redirects to this site (open redirect protection).
            $redirect_to = wp_validate_redirect($redirect_to, home_url());
          }

          echo wp_json_encode([
            'success'      => true,
            'message'      => esc_html(__('Login successful. Redirecting...', 'userspn')),
            'redirect_url' => $redirect_to,
          ]);
          exit;
      }

      echo wp_json_encode(['error_key' => '', ]);exit;
    }
  }
}