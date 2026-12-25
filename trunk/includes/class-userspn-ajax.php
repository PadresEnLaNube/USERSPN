<?php
if (!defined('ABSPATH')) {
    exit;
}
/**
 * Load the plugin Ajax functions.
 *
 * Load the plugin Ajax functions to be executed in background.
 *
 * @link       padresenlanube.com/
 * @since      1.0.0
 * @package    USERSPN
 * @subpackage USERSPN/includes
 * @author     Padres en la Nube
 */
class USERSPN_Ajax {
  /**
   * Whether a user meta key names plugin-internal or WordPress-core
   * state that a request must never write directly: membership
   * status/role (trusted by the memberships cron to grant roles),
   * payment, approval, invitation, 2FA/passkey, social-link and
   * reCAPTCHA state, the core capability keys and the session token
   * store. Profile extra fields (userspn_user_*) and standard
   * profile keys (first_name, last_name, ...) are NOT internal.
   * Delegates to the canonical USERSPN_Security::is_internal_meta_key()
   * since 1.1.148, so this dispatcher, the public dispatcher and the
   * REST API always apply the same guard.
   *
   * @since    1.1.139
   */
  private static function is_internal_meta_key($key) {
    return USERSPN_Security::is_internal_meta_key($key);
  }

  /**
   * Load ajax functions.
   *
   * @since    1.0.0
   */
  public function userspn_ajax_server() {
    if (array_key_exists('userspn_ajax_type', $_POST)) {
      // Private dispatcher: authenticated users only (defense in depth;
      // sensitive cases additionally check capabilities below).
      if (!is_user_logged_in()) {
        echo wp_json_encode([
          'error_key' => 'userspn_permission_error',
          'error_content' => esc_html(__('You must be logged in.', 'userspn')),
        ]);
        exit;
      }

      // Always require nonce verification
      if (!array_key_exists('userspn_ajax_nonce', $_POST)) {
        echo wp_json_encode([
          'error_key' => 'userspn_nonce_ajax_error_required',
          'error_content' => esc_html(__('Security check failed: Nonce is required.', 'userspn')),
        ]);

        exit;
      }

      if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['userspn_ajax_nonce'])), 'userspn-nonce')) {
        echo wp_json_encode([
          'error_key' => 'userspn_nonce_ajax_error_invalid',
          'error_content' => esc_html(__('Security check failed: Invalid nonce.', 'userspn')),
        ]);

        exit;
      }

      $userspn_ajax_type = sanitize_key(wp_unslash($_POST['userspn_ajax_type']));

      $userspn_ajax_keys = !empty($_POST['userspn_ajax_keys']) && is_array($_POST['userspn_ajax_keys']) ? array_map(function($key) {
        $key = is_array($key) ? $key : [];
        return array(
          'id' => isset($key['id']) && is_scalar($key['id']) ? sanitize_key($key['id']) : '',
          // userspn-symbol-field-save-20261222: the raw posted field
          // name, kept only to find the value in $_POST (field ids
          // with percent-encoded symbols are rewritten by
          // sanitize_key(), so the sanitized id alone never matched
          // the posted name and the field saved empty). The storage
          // key stays the sanitized id, as always.
          'raw_id' => isset($key['id']) && is_scalar($key['id']) ? (string) $key['id'] : '',
          'node' => isset($key['node']) && is_scalar($key['node']) ? sanitize_key($key['node']) : '',
          'type' => isset($key['type']) && is_scalar($key['type']) ? sanitize_key($key['type']) : '',
          // Validation hints only; every scalar is sanitized and the
          // authoritative field definition stays server-side.
          'field_config' => !empty($key['field_config']) && is_array($key['field_config'])
            ? map_deep($key['field_config'], 'sanitize_text_field') : []
        );
      }, wp_unslash($_POST['userspn_ajax_keys'])) : [];

      $userspn_basecpt_id = !empty($_POST['userspn_basecpt_id']) ? absint(wp_unslash($_POST['userspn_basecpt_id'])) : 0;
      // Extra commonly used IDs
      $user_id = !empty($_POST['user_id']) ? absint(wp_unslash($_POST['user_id'])) : 0;
      $current_user_id = !empty($_POST['current_user_id']) ? absint(wp_unslash($_POST['current_user_id'])) : 0;
      $post_id = !empty($_POST['post_id']) ? absint(wp_unslash($_POST['post_id'])) : 0;
      $file_id = !empty($_POST['file_id']) ? absint(wp_unslash($_POST['file_id'])) : 0;
      
      $userspn_key_value = [];

      if (!empty($userspn_ajax_keys)) {
        foreach ($userspn_ajax_keys as $userspn_key) {
          // userspn-symbol-field-save-20261222: prefer the raw posted
          // name for every $_POST lookup in this loop (see raw_id in
          // the intake map above).
          $userspn_raw_id = isset($userspn_key['raw_id']) && $userspn_key['raw_id'] !== '' ? $userspn_key['raw_id'] : (string) $userspn_key['id'];
          if (strpos((string)$userspn_raw_id, '[]') !== false) {
            $userspn_clear_key = str_replace('[]', '', $userspn_raw_id);
            $userspn_key_value[$userspn_clear_key] = [];

            if (!empty($_POST[$userspn_clear_key])) {
              $unslashed_array = wp_unslash($_POST[$userspn_clear_key]);
              $sanitized_array = array_map(function($value) use ($userspn_key) {
                return USERSPN_Forms::userspn_sanitizer(
                  $value,
                  $userspn_key['node'],
                  $userspn_key['type'],
                  $userspn_key['field_config']
                );
              }, $unslashed_array);

              // Positional (html_multi) arrays must keep empty and
              // duplicate entries: each index is one row, and dropping
              // a value here shifts every later row of that field
              // against its sibling fields (e.g. a new child's surname
              // landing on the previous child). Only select-multiple
              // values are a set, so only they are filtered/deduped.
              $is_select_multiple = in_array(strtolower((string) $userspn_key['node']), ['select'], true)
                && $userspn_key['type'] === 'select-multiple';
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
              // explicit empty array for multiple fields
              $userspn_key_value[$userspn_clear_key] = [];
            }
          } else {
            $sanitized_key = sanitize_key($userspn_key['id']);
            // userspn-symbol-field-save-20261222: value lookup by the
            // raw posted name first, sanitized key as fallback.
            $userspn_posted_value = !empty($_POST[$userspn_raw_id]) ? wp_unslash($_POST[$userspn_raw_id]) : (!empty($_POST[$sanitized_key]) ? wp_unslash($_POST[$sanitized_key]) : '');
            $userspn_key_id = !empty($userspn_posted_value) ?
              USERSPN_Forms::userspn_sanitizer(
                $userspn_posted_value,
                $userspn_key['node'],
                $userspn_key['type'],
                $userspn_key['field_config']
              ) : '';
            $userspn_key_value[$userspn_key['id']] = $userspn_key_id;
          }
        }
      }

      switch ($userspn_ajax_type) {
        case 'userspn_assign_role':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode([
              'success' => false,
              'message' => esc_html(__('You do not have permission to manage user roles.', 'userspn')),
            ]);
            exit;
          }

          $role_nonce = !empty($_POST['userspn_role_nonce']) ? sanitize_text_field(wp_unslash($_POST['userspn_role_nonce'])) : '';
          if (!wp_verify_nonce($role_nonce, 'userspn-role-assignment')) {
            echo wp_json_encode([
              'success' => false,
              'message' => esc_html(__('Security check failed for role assignment.', 'userspn')),
            ]);
            exit;
          }

          $user_ids = !empty($_POST['user_ids']) && is_array($_POST['user_ids']) ? array_map('absint', wp_unslash($_POST['user_ids'])) : [];
          $role = !empty($_POST['role']) ? sanitize_text_field(wp_unslash($_POST['role'])) : '';
          $action_type = !empty($_POST['action_type']) ? sanitize_text_field(wp_unslash($_POST['action_type'])) : '';

          $plugin_roles = ['userspn_newsletter_subscriber'];
          if (!in_array($role, $plugin_roles)) {
            echo wp_json_encode([
              'success' => false,
              'message' => esc_html(__('Invalid role specified.', 'userspn')),
            ]);
            exit;
          }

          $role_labels = ['userspn_newsletter_subscriber' => __('Newsletter Subscriber', 'userspn')];

          // Ensure role exists in WordPress
          if (!get_role($role)) {
            add_role($role, $role_labels[$role], ['read' => true]);
          }

          $processed = 0;
          foreach ($user_ids as $uid) {
            $user = get_userdata($uid);
            if (!$user) continue;
            if ($action_type === 'assign') {
              $user->add_role($role);
            } else {
              $user->remove_role($role);
            }
            $processed++;
          }

          $label = $role_labels[$role];
          if ($action_type === 'assign') {
            // translators: %1$s is the role name, %2$d is the number of users
            $message = sprintf(__('%1$s role assigned to %2$d user(s) successfully.', 'userspn'), $label, $processed);
          } else {
            // translators: %1$s is the role name, %2$d is the number of users
            $message = sprintf(__('%1$s role removed from %2$d user(s) successfully.', 'userspn'), $label, $processed);
          }

          USERSPN_Security::log_audit_event('role_changed', $message, [
            'user_ids' => $user_ids,
            'role' => $role,
            'action_type' => $action_type,
          ], get_current_user_id());

          echo wp_json_encode([
            'success' => true,
            'message' => esc_html($message),
          ]);
          exit;
          break;
        case 'userspn_options_save':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'userspn_permission_error']);
            exit;
          }
          if (!empty($userspn_key_value)) {
            foreach ($userspn_key_value as $key => $value) {
              if (!in_array($key, ['action', 'userspn_ajax_type']) && strpos($key, 'userspn_') === 0) {
                if (USERSPN_Security::is_secret_option($key)) {
                  // P0: encrypt secrets at rest; an unchanged mask keeps
                  // the existing value instead of overwriting it.
                  $prepared = USERSPN_Security::prepare_secret_for_storage($key, is_string($value) ? $value : '');
                  if ($prepared !== null) {
                    update_option($key, $prepared);
                  }
                } else {
                  update_option($key, $value);
                }
              }
            }

            // Flush rewrite rules only here (admin context), never on frontend (avoids 503 on checkout).
            flush_rewrite_rules();
            USERSPN_Security::log_audit_event('settings_changed', 'Plugin settings updated', [
              'changed_keys' => array_keys($userspn_key_value),
            ], get_current_user_id());
            echo wp_json_encode(['error_key' => '']);
            exit;
          } else {
            echo wp_json_encode(['error_key' => 'userspn_options_save_error']);
            exit;
          }
          break;
        case 'userspn_recaptcha_test':
          // userspn-recaptcha-settings-test-20261224: end-to-end check
          // behind the "Test reCAPTCHA" button in the Security
          // settings. The browser generated a fresh token with the
          // configured Site Key (action "settings_test"); here it is
          // verified against Google with the SAVED Secret Key so the
          // admin can prove the pair works before relying on it.
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'userspn_permission_error']);
            exit;
          }
          $recaptcha_test_token = isset($_POST['userspn_recaptcha_token']) ? sanitize_text_field(wp_unslash($_POST['userspn_recaptcha_token'])) : '';
          $recaptcha_test_result = USERSPN_Security::test_recaptcha($recaptcha_test_token);
          USERSPN_Security::log_audit_event('recaptcha_settings_test', $recaptcha_test_result['success'] ? 'reCAPTCHA settings test passed' : 'reCAPTCHA settings test failed', [
            'success' => $recaptcha_test_result['success'],
            'score' => $recaptcha_test_result['score'],
            'google_error_codes' => $recaptcha_test_result['error_codes'],
          ], get_current_user_id());
          echo wp_json_encode([
            'error_key' => '',
            'configured' => $recaptcha_test_result['configured'],
            'success' => $recaptcha_test_result['success'],
            'score' => $recaptcha_test_result['score'],
            'threshold' => $recaptcha_test_result['threshold'],
            'error_codes' => $recaptcha_test_result['error_codes'],
            'messages' => $recaptcha_test_result['messages'],
          ]);
          exit;
          break;
        case 'userspn_popup_manager_edit':
          if (!current_user_can('edit_users')) {
            echo 'userspn_popup_manager_edit_error';
            exit;
          }
          if (!empty($user_id)) {
            global $wp_roles;
            $profile_array = apply_filters('userspn_register_fields', []);
            $user = new WP_User($user_id);
            $user_info = get_userdata($user_id);
            ?>
              <h5 class="userspn-text-align-center userspn-mb-30"><?php esc_html_e('User ID#', 'userspn'); ?><?php echo esc_html($user_id); ?> <?php echo esc_html($user_info->first_name); ?> <?php echo esc_html($user_info->last_name); ?> <?php echo esc_html($user_info->user_email); ?></h5>

              <form id="userspn-manage-form">
                <div class="userspn-input-wrapper">
                  <div class="userspn-display-inline-table userspn-width-100-percent userspn-tablet-display-block userspn-tablet-width-100-percent userspn-vertical-align-top">
                    <div class="userspn-p-10">
                      <label class="userspn-font-size-16 userspn-vertical-align-middle userspn-display-block" for="userspn_roles"><?php esc_html_e('Roles', 'userspn'); ?></label>
                    </div>
                  </div>
                  <div class="userspn-display-inline-table userspn-width-100-percent userspn-tablet-display-block userspn-tablet-width-100-percent userspn-vertical-align-top">
                    <div class="userspn-p-10">
                      <div class="userspn-input-field">
                        <select multiple id="userspn_roles" name="userspn_roles" class="userspn-select userspn-width-100-percent">
                          <?php foreach ($wp_roles->roles as $role_key => $role_value): ?>
                            <option value="<?php echo esc_attr($role_key); ?>" <?php echo (user_can($user_id, $role_key)) ? 'selected=""' : ''; ?>><?php echo esc_html($role_value['name']); ?></option>
                          <?php endforeach ?>
                        </select>
                      </div>
                    </div>
                  </div>
                </div>
                    
                <?php if (!empty($profile_array)): ?>
                  <?php foreach ($profile_array as $profile_field): ?>
                    <?php USERSPN_Forms::userspn_input_wrapper_builder($profile_field, 'user', esc_html($user_id), 0, 'full'); ?>
                  <?php endforeach ?>
                <?php endif ?>

                <div class="userspn-text-align-right">
                  <input type="submit" data-users-user-id="<?php echo esc_attr($user_id); ?>" value="<?php esc_html_e('Update user', 'userspn'); ?>" class="userspn-btn userspn-manage-btn"/><?php echo esc_html(USERSPN_Data::userspn_loader()); ?>
                </div>
              </form>
            <?php
            exit;
          } else {
            echo 'userspn_popup_manager_edit_error';
            exit;
          }
          break;
        case 'userspn_manager_edit':
          if (!empty($user_id) && current_user_can('manage_options')) {
            if (!empty($userspn_key_value)) {
              foreach ($userspn_key_value as $key => $value) {
                if ($key == 'userspn_roles') {
                  global $wp_roles;
                  $user = new WP_User($user_id);
                  foreach (array_keys($wp_roles->roles) as $role_key) {
                    if (in_array($role_key, $value)) {
                      $user->add_role($role_key);
                    } else {
                      $user->remove_role($role_key);
                    }
                  }
                } else {
                  // Defense in depth (this case is admin-only): the
                  // generic meta write never touches internal state
                  // keys; memberships, approvals and 2FA have their
                  // own dedicated cases.
                  if (!self::is_internal_meta_key($key)) {
                    update_user_meta($user_id, $key, $value);
                  }
                }
              }
            }

            do_action('userspn_manager_edit', $user_id, $userspn_key_value);
            USERSPN_Security::log_audit_event('profile_updated', 'User edited by admin', [
              'target_user_id' => $user_id,
              'changed_keys' => array_keys($userspn_key_value),
            ], get_current_user_id());
            echo 'userspn_manager_edit_success';
            exit;
          } else {
            echo 'userspn_manager_edit_error';
            exit;
          }
          break;
        case 'userspn_popup_manager_remove':
          if (!current_user_can('delete_users')) {
            echo 'userspn_popup_manager_remove_error';
            exit;
          }
          if (!empty($user_id)) {
            ?>
              <h3 class="userspn-text-align-center"><?php esc_html_e('Remove user', 'userspn'); ?></h3>
          
              <p class="userspn-text-align-center userspn-mb-10"><?php esc_html_e('User ID#', 'userspn'); ?><?php echo esc_html($user_id); ?> (<?php echo esc_html(get_user_by('id', $user_id)->first_name); ?> <?php echo esc_html(get_user_by('id', $user_id)->last_name); ?> <?php echo esc_html(get_user_by('id', $user_id)->user_email); ?>) <?php esc_html_e('will be removed completely from the system. This action cannot be undone. Are you sure?', 'userspn'); ?></p>
              
              <div class="userspn-display-table userspn-width-100-percent">
                <div class="userspn-display-inline-table userspn-width-50-percent userspn-tablet-display-block userspn-tablet-width-100-percent userspn-text-align-center">
                  <a href="#" class="userspn-popup-close userspn-color-main-0 userspn-text-decoration-none"><?php esc_html_e('Cancel', 'userspn'); ?></a>
                </div>

                <div class="userspn-display-inline-table userspn-width-50-percent userspn-tablet-display-block userspn-tablet-width-100-percent userspn-text-align-center">
                  <a href="#" class="userspn-btn userspn-remove" data-userspn-user-id="<?php echo esc_attr($user_id); ?>"><?php esc_html_e('Remove user', 'userspn'); ?></a>
                </div>
              </div>
            <?php
            exit;
          } else {
            echo 'userspn_popup_manager_remove_error';
            exit;
          }
          break;
        case 'userspn_manager_remove':
          if (!empty($user_id) && current_user_can('manage_options')) {
            $deleted_user = get_userdata($user_id);
            wp_delete_user($user_id);
            USERSPN_Security::log_audit_event('user_deleted', 'User deleted by admin', [
              'target_user_id' => $user_id,
              'email' => $deleted_user ? $deleted_user->user_email : '',
            ], get_current_user_id());
            echo 'userspn_manager_remove_success';
            exit;
          } else {
            echo 'userspn_manager_remove_error';
            exit;
          }
          break;
        case 'userspn_profile_progress':
          $user_id = get_current_user_id();
          if (!empty($user_id)) {
            $user = get_user_by('id', $user_id);
            if (!$user) {
              wp_send_json_error();
              exit;
            }

            $required_fields = [];
            if (get_option('userspn_user_name') == 'on') {
              $required_fields[] = [
                'id' => 'first_name',
                'name' => __('First Name', 'userspn'),
                'required' => get_option('userspn_user_name_compulsory') == 'on'
              ];
              $required_fields[] = [
                'id' => 'last_name',
                'name' => __('Last Name', 'userspn'),
                'required' => get_option('userspn_user_surname_compulsory') == 'on'
              ];
            }

            $custom_fields = apply_filters('userspn_register_fields', []);
            foreach ($custom_fields as $field) {
              if (!empty($field['required'])) {
                $required_fields[] = [
                  'id' => $field['id'],
                  'name' => $field['label'],
                  'required' => true
                ];
              }
            }

            $completed_fields = 0;
            $fields_status = [];
            foreach ($required_fields as $field) {
              $value = get_user_meta($user_id, $field['id'], true);
              $is_completed = !empty($value);
              if ($is_completed) {
                $completed_fields++;
              }
              $fields_status[] = [
                'name' => $field['name'],
                'completed' => $is_completed
              ];
            }

            $total_fields = count($required_fields);
            $percentage = $total_fields > 0 ? round(($completed_fields / $total_fields) * 100) : 100;

            wp_send_json_success([
              'percentage' => $percentage,
              'fields' => $fields_status
            ]);
            exit;
          }
          wp_send_json_error();
          exit;
          break;
        case 'userspn_settings_section_load':
          // userspn-lazy-settings-sections-20261222: the settings
          // page renders only the header of each top-level Forms
          // section plus the official Data loader; this action
          // returns the section's fields (same render the page used
          // to print eagerly) the first time the section is opened,
          // and again when the save protection preloads every
          // section that was never opened.
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'userspn_permission_error']);
            exit;
          }
          $userspn_section_id = isset($_POST['userspn_section_id']) ? sanitize_text_field(wp_unslash($_POST['userspn_section_id'])) : '';
          $userspn_settings_obj = new USERSPN_Settings();
          $userspn_all_options = $userspn_settings_obj->get_options();
          $userspn_section_html = USERSPN_Forms::userspn_render_settings_section($userspn_all_options, $userspn_section_id);
          if ($userspn_section_html === null) {
            echo wp_json_encode(['error_key' => 'userspn_settings_section_not_found', 'error_content' => esc_html__('The requested settings section could not be found.', 'userspn')]);
            exit();
          }
          echo wp_json_encode([
            'error_key' => '',
            'html' => $userspn_section_html,
          ]);
          exit;
          break;
        case 'userspn_user_register_fields_load':
          // userspn-deferred-field-editor-20261222: the settings
          // page renders only a placeholder of the extra fields
          // editor since 1.1.134 (the full editor is ~290 KB of
          // HTML and stalled the page on mobile); the editor markup
          // is fetched the first time its subsection is expanded.
          // Same output the settings page used to print eagerly.
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'userspn_permission_error']);
            exit;
          }
          echo do_shortcode('[userspn-user-register-fields]');
          exit;
          break;
        case 'userspn_user_register_fields_viewer':
          // userspn-viewer-save-first-20261222: fresh "Current form"
          // preview. The client first saves the editor's current
          // field/section configuration through the editor's own
          // save actions (userspn_profile_section_save and
          // userspn_input_editor_builder_save), then asks for this
          // render, so the preview always matches the configuration
          // stored at click time instead of the one from when the
          // page was built.
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'userspn_permission_error']);
            exit;
          }
          $userspn_viewer_form_type = !empty($_POST['userspn_form_type']) ? sanitize_key(wp_unslash($_POST['userspn_form_type'])) : 'option';
          $userspn_viewer_meta = !empty($_POST['userspn_meta']) ? sanitize_key(wp_unslash($_POST['userspn_meta'])) : 'userspn_forum_form_fields';
          $userspn_viewer_post_id = !empty($_POST['post_id']) ? absint(wp_unslash($_POST['post_id'])) : 0;
          // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The viewer helper returns internally built HTML; every dynamic value is escaped while it is built.
          echo USERSPN_Functions_User::userspn_user_register_fields_viewer_html($userspn_viewer_form_type, $userspn_viewer_meta, $userspn_viewer_post_id);
          exit;
          break;
        case 'userspn_input_editor_builder_add':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'userspn_permission_error']);
            exit;
          }
          $userspn_meta = !empty($_POST['userspn_meta']) ? sanitize_key(wp_unslash($_POST['userspn_meta'])) : [];

          $userspn_form_type = !empty($_POST['userspn_form_type']) ? sanitize_key(wp_unslash($_POST['userspn_form_type'])) : '';

          $userspn_array = [
            'id' => '',
            'class' => '',
            'input' => 'input',
            'type' => 'text',
            'required' => false,
            'label' => '',
            'form_type' => $userspn_form_type,
            'section' => USERSPN_Functions_User::userspn_user_register_default_section_id(),
            'userspn_meta' => $userspn_meta,
          ];

          USERSPN_Forms::userspn_input_editor_builder($userspn_array);
          exit;
          break;
        case 'userspn_input_editor_builder_save':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'userspn_permission_error']);
            exit;
          }
          $userspn_input_name = !empty($_POST['userspn_input_name']) ? sanitize_text_field(wp_unslash($_POST['userspn_input_name'])) : '';
          $userspn_input_current_id = !empty($_POST['userspn_input_current_id']) ? sanitize_text_field(wp_unslash($_POST['userspn_input_current_id'])) : 0;
          $userspn_input_type = !empty($_POST['userspn_input_type']) ? sanitize_key(wp_unslash($_POST['userspn_input_type'])) : '';
          $userspn_form_type = !empty($_POST['userspn_form_type']) ? sanitize_key(wp_unslash($_POST['userspn_form_type'])) : '';
          $userspn_input_id = !empty($_POST['userspn_input_id']) ? sanitize_text_field(wp_unslash($_POST['userspn_input_id'])) : 0;
          $userspn_input_class = !empty($_POST['userspn_input_class']) ? sanitize_text_field(wp_unslash($_POST['userspn_input_class'])) : '';
          $userspn_input_subtype = !empty($_POST['userspn_input_subtype']) ? sanitize_key(wp_unslash($_POST['userspn_input_subtype'])) : '';
          $userspn_input_subtype = !empty($_POST['userspn_input_subtype']) ? sanitize_key(wp_unslash($_POST['userspn_input_subtype'])) : '';
          $userspn_input_required = !empty($_POST['userspn_input_required']) ? sanitize_text_field(wp_unslash($_POST['userspn_input_required'])) : '';
          $userspn_input_min = !empty($_POST['userspn_input_min']) ? sanitize_text_field(wp_unslash($_POST['userspn_input_min'])) : 0;
          $userspn_input_max = !empty($_POST['userspn_input_max']) ? sanitize_text_field(wp_unslash($_POST['userspn_input_max'])) : 0;
          $userspn_input_label_min = !empty($_POST['userspn_input_label_min']) ? sanitize_text_field(wp_unslash($_POST['userspn_input_label_min'])) : '';
          $userspn_input_label_max = !empty($_POST['userspn_input_label_max']) ? sanitize_text_field(wp_unslash($_POST['userspn_input_label_max'])) : '';
          // userspn-number-min-max-decimals-20261222: settings of the
          // number subtype. Read with isset() instead of !empty()
          // because "0" is a valid minimum/maximum and empty('0') is
          // true in PHP. Anything not numeric is stored as "no limit".
          $userspn_input_number_min = isset($_POST['userspn_input_number_min']) ? sanitize_text_field(wp_unslash($_POST['userspn_input_number_min'])) : '';
          $userspn_input_number_max = isset($_POST['userspn_input_number_max']) ? sanitize_text_field(wp_unslash($_POST['userspn_input_number_max'])) : '';
          $userspn_input_number_decimals = isset($_POST['userspn_input_number_decimals']) ? sanitize_text_field(wp_unslash($_POST['userspn_input_number_decimals'])) : 'true';
          if (!is_numeric($userspn_input_number_min)) {
            $userspn_input_number_min = '';
          }
          if (!is_numeric($userspn_input_number_max)) {
            $userspn_input_number_max = '';
          }
          $userspn_input_number_decimals = ($userspn_input_number_decimals == 'true') ? true : false;
          // The options are entered one per line in a textarea, so they
          // must be sanitized with sanitize_textarea_field(): the plain
          // sanitize_text_field() used before turned every line break
          // into a space before the explode() below could split the
          // lines, merging all options into a single one.
          $userspn_select_options = !empty($_POST['userspn_select_options']) ? sanitize_textarea_field(wp_unslash($_POST['userspn_select_options'])) : '';
          $userspn_select_subtype = !empty($_POST['userspn_select_subtype']) ? sanitize_key(wp_unslash($_POST['userspn_select_subtype'])) : '';
          $userspn_textarea_subtype = !empty($_POST['userspn_textarea_subtype']) ? sanitize_key(wp_unslash($_POST['userspn_textarea_subtype'])) : '';
          $userspn_input_section = !empty($_POST['userspn_input_section']) ? sanitize_key(wp_unslash($_POST['userspn_input_section'])) : '';
          $userspn_meta = !empty($_POST['userspn_meta']) ? sanitize_key(wp_unslash($_POST['userspn_meta'])) : '';

          $userspn_input_required = ($userspn_input_required == 'true') ? true : false;
          $userspn_input_multiple = ($userspn_form_type == 'table') ? true : false;
          $userspn_select_multiple = ($userspn_select_subtype == 'true') ? true : false;

          if (!empty($userspn_input_name) && !empty($userspn_input_type) && !empty($userspn_form_type) && !empty($userspn_meta)) {
            $userspn_input_id = !empty($userspn_input_current_id) ? $userspn_input_current_id : 'userspn_user_' . str_replace('-', '_', substr(sanitize_title($userspn_input_name), 0, 23));

            switch ($userspn_input_type) {
              case 'input':
                $userspn_meta_value = [
                  'id' => $userspn_input_id,
                  'class' => 'userspn-input userspn-width-100-percent ' . $userspn_input_class,
                  'input' => 'input',
                  'type' => $userspn_input_subtype,
                  'required' => $userspn_input_required,
                  'multiple' => $userspn_input_multiple,
                  'label' => $userspn_input_name,
                  'form_type' => $userspn_form_type,
                  'userspn_meta' => $userspn_meta,
                  'userspn_min' => $userspn_input_min,
                  'userspn_max' => $userspn_input_max,
                  'userspn_label_min' => $userspn_input_label_min,
                  'userspn_label_max' => $userspn_input_label_max,
                ];
                // userspn-number-min-max-decimals-20261222: only number
                // fields carry these keys. Forms renders them as the
                // min/max/step attributes and USERSPN_Validation
                // enforces them under the same 'min'/'max'/'decimals'
                // keys. An empty minimum or maximum means "no limit",
                // so the key is only stored when a value was entered.
                if ($userspn_input_subtype == 'number') {
                  if ($userspn_input_number_min !== '') {
                    $userspn_meta_value['min'] = $userspn_input_number_min;
                  }
                  if ($userspn_input_number_max !== '') {
                    $userspn_meta_value['max'] = $userspn_input_number_max;
                  }
                  $userspn_meta_value['decimals'] = $userspn_input_number_decimals;
                }
                break;
              case 'select':
                $options = [];
                if (!empty($userspn_select_options)) {
                  foreach (explode(PHP_EOL, $userspn_select_options) as $option) {
                    $option = trim($option);
                    if ($option === '') {
                      continue;
                    }
                    $options[sanitize_title($option)] = $option;
                  }
                }

                $userspn_meta_value = [
                  'id' => $userspn_input_id,
                  'class' => 'userspn-select userspn-width-100-percent ' . $userspn_input_class,
                  'input' => 'select',
                  'options' => $options,
                  'required' => $userspn_input_required,
                  'multiple' => $userspn_select_multiple,
                  'label' => $userspn_input_name,
                  'form_type' => $userspn_form_type,
                  'userspn_meta' => $userspn_meta,
                ];
                break;
              case 'textarea':
                $userspn_meta_value = [
                  'id' => $userspn_input_id,
                  'class' => 'userspn-input userspn-width-100-percent ' . $userspn_input_class,
                  'input' => 'textarea',
                  'multiple' => $userspn_input_multiple,
                  'required' => $userspn_input_required,
                  'label' => $userspn_input_name,
                  'form_type' => $userspn_form_type,
                  'userspn_meta' => $userspn_meta,
                ];
                break;
            }

            // Profile field sections only apply to the global profile
            // fields (form type "option"); other form types keep
            // their stored field config untouched.
            if ($userspn_form_type == 'option') {
              $userspn_meta_value['section'] = USERSPN_Functions_User::userspn_user_register_normalize_section_id($userspn_input_section);
            }

            switch ($userspn_form_type) {
              case 'option':
                if (empty(get_option('userspn_user_register_fields'))) {
                  update_option('userspn_user_register_fields', [$userspn_input_id => $userspn_meta_value]);
                } else {
                  $userspn_option_new = get_option('userspn_user_register_fields', true);
                  $userspn_option_new[$userspn_input_id] = $userspn_meta_value;
                  update_option('userspn_user_register_fields', $userspn_option_new);
                }
                break;
              case 'forum':
                if (empty(get_post_meta($post_id, $userspn_meta, true))) {
                  update_post_meta($post_id, $userspn_meta, [$userspn_input_id => $userspn_meta_value]);
                } else {
                  $userspn_post_meta_new = get_post_meta($post_id, $userspn_meta, true);
                  $userspn_post_meta_new[$userspn_input_id] = $userspn_meta_value;
                  update_post_meta($post_id, $userspn_meta, $userspn_post_meta_new);
                }
                break;
              case 'table':
                if (empty(get_post_meta($post_id, $userspn_meta, true))) {
                  update_post_meta($post_id, $userspn_meta, [$userspn_input_id => $userspn_meta_value]);
                } else {
                  $userspn_post_meta_new = get_post_meta($post_id, $userspn_meta, true);
                  $userspn_post_meta_new[$userspn_input_id] = $userspn_meta_value;
                  update_post_meta($post_id, $userspn_meta, $userspn_post_meta_new);
                }
                break;
              case 'questionnaire':
                if (empty(get_post_meta($post_id, $userspn_meta, true))) {
                  update_post_meta($post_id, $userspn_meta, [$userspn_input_id => $userspn_meta_value]);
                } else {
                  $userspn_post_meta_new = get_post_meta($post_id, $userspn_meta, true);
                  $userspn_post_meta_new[$userspn_input_id] = $userspn_meta_value;
                  update_post_meta($post_id, $userspn_meta, $userspn_post_meta_new);
                }
                break;
            }

            ob_start();
            ?>
              <div class="userspn-user-register-field userspn-width-100-percent <?php echo esc_attr($userspn_input_id); ?>" id="<?php echo esc_attr($userspn_input_id); ?>">
                <label class="userspn-display-block" for="<?php echo esc_attr($userspn_input_id); ?>"><?php echo esc_html($userspn_input_name); ?></label>
                <?php USERSPN_Forms::userspn_input_builder($userspn_meta_value, 'user'); ?>
              </div>
            <?php
            $userspn_return_string = ob_get_contents();
            ob_end_clean();
            echo wp_json_encode(['error_key' => 0, 'html' => wp_kses($userspn_return_string, USERSPN_KSES), 'field_id' => $userspn_input_id, 'label' => $userspn_input_name, 'type' => $userspn_form_type, 'userspn_meta' => $userspn_meta]);
            exit;
          } else {
            echo wp_json_encode(['error_key' => 'empty']);
            exit;
          }
          break;
        case 'userspn_input_editor_builder_remove':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'userspn_permission_error']);
            exit;
          }
          $userspn_meta = !empty($_POST['userspn_meta']) ? sanitize_key(wp_unslash($_POST['userspn_meta'])) : '';
          $userspn_input_id = !empty($_POST['userspn_input_id']) ? sanitize_text_field(wp_unslash($_POST['userspn_input_id'])) : 0;
          $userspn_form_type = !empty($_POST['userspn_form_type']) ? sanitize_key(wp_unslash($_POST['userspn_form_type'])) : '';

          if (!empty($userspn_input_id) && !empty($userspn_form_type)) {
            if ($userspn_form_type == 'option') {
              $userspn_user_register_fields = get_option('userspn_user_register_fields');
              if (!empty($userspn_user_register_fields[$userspn_input_id])) {
                unset($userspn_user_register_fields[$userspn_input_id]);
                update_option('userspn_user_register_fields', $userspn_user_register_fields);
              }
            } else {
              $userspn_user_register_fields = get_post_meta($post_id, $userspn_meta, true);
              if (!empty($userspn_user_register_fields[$userspn_input_id])) {
                unset($userspn_user_register_fields[$userspn_input_id]);
                update_post_meta($post_id, $userspn_meta, $userspn_user_register_fields);
              }
            }

            echo 'userspn_input_editor_builder_remove_success';
            exit;
          } else {
            echo 'userspn_input_editor_builder_remove_error';
            exit;
          }
          break;
        case 'userspn_input_editor_builder_reorder':
          // userspn-field-drag-order-20261222: persist the order in
          // which the fields were dragged in the editor list. The
          // fields live in the same storage the save/remove cases
          // use (the userspn_user_register_fields option for the
          // profile fields, a post meta for the other form types),
          // always as a field_id => config array whose order is
          // the display order in the settings list and on every
          // profile surface, so reordering only rewrites the array
          // in the posted order; no field config is touched.
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'userspn_permission_error']);
            exit;
          }
          $userspn_meta = !empty($_POST['userspn_meta']) ? sanitize_key(wp_unslash($_POST['userspn_meta'])) : '';
          $userspn_form_type = !empty($_POST['userspn_form_type']) ? sanitize_key(wp_unslash($_POST['userspn_form_type'])) : '';
          $userspn_field_order = !empty($_POST['userspn_field_order']) && is_array($_POST['userspn_field_order']) ? array_filter(array_map(function ($userspn_field_id) {
            return is_scalar($userspn_field_id) ? sanitize_text_field($userspn_field_id) : '';
          }, wp_unslash($_POST['userspn_field_order']))) : [];

          if (!empty($userspn_form_type) && !empty($userspn_field_order)) {
            $userspn_stored_fields = ($userspn_form_type == 'option') ? get_option('userspn_user_register_fields') : get_post_meta($post_id, $userspn_meta, true);

            if (is_array($userspn_stored_fields) && !empty($userspn_stored_fields)) {
              $userspn_reordered_fields = [];
              foreach ($userspn_field_order as $userspn_field_id) {
                if (array_key_exists($userspn_field_id, $userspn_stored_fields)) {
                  $userspn_reordered_fields[$userspn_field_id] = $userspn_stored_fields[$userspn_field_id];
                }
              }
              // Fields missing from the posted order (for example
              // one added in another tab, or a field whose editor
              // is not part of this list) keep their relative order
              // at the end instead of being lost.
              foreach ($userspn_stored_fields as $userspn_field_id => $userspn_stored_field) {
                if (!array_key_exists($userspn_field_id, $userspn_reordered_fields)) {
                  $userspn_reordered_fields[$userspn_field_id] = $userspn_stored_field;
                }
              }

              if ($userspn_form_type == 'option') {
                update_option('userspn_user_register_fields', $userspn_reordered_fields);
              } else {
                update_post_meta($post_id, $userspn_meta, $userspn_reordered_fields);
              }

              echo 'userspn_input_editor_builder_reorder_success';
              exit;
            }
          }

          echo 'userspn_input_editor_builder_reorder_error';
          exit;
          break;
        case 'userspn_profile_section_save':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'userspn_permission_error']);
            exit;
          }
          $userspn_section_id = !empty($_POST['userspn_section_id']) ? sanitize_key(wp_unslash($_POST['userspn_section_id'])) : '';
          $userspn_section_name = !empty($_POST['userspn_section_name']) ? sanitize_text_field(wp_unslash($_POST['userspn_section_name'])) : '';
          $userspn_section_order = !empty($_POST['userspn_section_order']) ? intval(wp_unslash($_POST['userspn_section_order'])) : 0;
          $userspn_section_description = !empty($_POST['userspn_section_description']) ? sanitize_textarea_field(wp_unslash($_POST['userspn_section_description'])) : '';

          if (empty($userspn_section_name) || $userspn_section_id === USERSPN_Functions_User::userspn_user_register_default_section_id()) {
            echo wp_json_encode(['error_key' => 'empty']);
            exit;
          }

          $userspn_sections = get_option('userspn_user_register_field_sections', []);
          if (!is_array($userspn_sections)) {
            $userspn_sections = [];
          }

          if (empty($userspn_section_id) || !isset($userspn_sections[$userspn_section_id])) {
            // New section: build a unique id from its name.
            $userspn_section_base = 'userspn_section_' . substr(str_replace('-', '_', sanitize_title($userspn_section_name)), 0, 30);
            $userspn_section_id = $userspn_section_base;
            $userspn_section_suffix = 2;
            while (isset($userspn_sections[$userspn_section_id])) {
              $userspn_section_id = $userspn_section_base . '_' . $userspn_section_suffix;
              $userspn_section_suffix++;
            }
            if ($userspn_section_order === 0) {
              $userspn_section_order = (count($userspn_sections) + 1) * 10;
            }
          }

          $userspn_sections[$userspn_section_id] = [
            'id' => $userspn_section_id,
            'label' => $userspn_section_name,
            'order' => $userspn_section_order,
            'description' => $userspn_section_description,
          ];
          update_option('userspn_user_register_field_sections', $userspn_sections);

          echo wp_json_encode(['error_key' => 0, 'section_id' => $userspn_section_id, 'label' => $userspn_section_name, 'order' => $userspn_section_order, 'description' => $userspn_section_description]);
          exit;
          break;
        case 'userspn_profile_section_remove':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'userspn_permission_error']);
            exit;
          }
          $userspn_section_id = !empty($_POST['userspn_section_id']) ? sanitize_key(wp_unslash($_POST['userspn_section_id'])) : '';

          if (!empty($userspn_section_id) && $userspn_section_id !== USERSPN_Functions_User::userspn_user_register_default_section_id()) {
            $userspn_sections = get_option('userspn_user_register_field_sections', []);
            if (is_array($userspn_sections) && isset($userspn_sections[$userspn_section_id])) {
              unset($userspn_sections[$userspn_section_id]);
              update_option('userspn_user_register_field_sections', $userspn_sections);
            }
            // Fields that pointed to the removed section fall back
            // to the default section at read time, so no field or
            // user data needs to be rewritten here.
            echo 'userspn_profile_section_remove_success';
            exit;
          }

          echo 'userspn_profile_section_remove_error';
          exit;
          break;
        case 'userspn_notifications':
          // Legacy endpoint kept for backwards compatibility, but only
          // for the two fields it ever owned. Suite preferences go
          // through userspn_notification_preferences_save below.
          $user_id = get_current_user_id();
          if (!empty($user_id)) {
            foreach ($userspn_key_value as $key => $value) {
              if (in_array($key, ['userspn_notifications', 'userspn_lang'], true)) {
                update_user_meta($user_id, $key, $key === 'userspn_notifications' ? ($value === 'on' ? 'on' : 'off') : sanitize_key($value));
              }
            }
            echo 'userspn_notifications_success';
            exit;
          } else {
            echo 'userspn_notifications_error';
            exit;
          }
          break;
        case 'userspn_notification_preferences_save':
          // Dispatcher already verified login + userspn-nonce; the
          // method re-checks capability (own account or edit_user)
          // and the per-user form nonce.
          $target_user_id = !empty($_POST['pn_user_id']) ? absint(wp_unslash($_POST['pn_user_id'])) : get_current_user_id();
          echo wp_json_encode(USERSPN_Notifications::save_preferences_from_request($target_user_id));
          exit;
          break;
        case 'userspn_suite_integrations_save':
          echo wp_json_encode(USERSPN_Notifications::save_integrations_from_request());
          exit;
          break;
        case 'userspn_suite_integrations_test':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['status' => 'error', 'message' => esc_html__('You do not have permission to do this.', 'userspn')]);
            exit;
          }
          $test_nonce = !empty($_POST['pn_integrations_nonce']) ? sanitize_text_field(wp_unslash($_POST['pn_integrations_nonce'])) : '';
          if (!wp_verify_nonce($test_nonce, 'userspn_suite_integrations')) {
            echo wp_json_encode(['status' => 'error', 'message' => esc_html__('Security check failed. Reload the page and try again.', 'userspn')]);
            exit;
          }
          $test_channel = !empty($_POST['pn_channel']) ? sanitize_key(wp_unslash($_POST['pn_channel'])) : '';
          echo wp_json_encode(USERSPN_Notifications::test_connection($test_channel));
          exit;
          break;
        case 'userspn_suite_integrations_send_test':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['status' => 'error', 'message' => esc_html__('You do not have permission to do this.', 'userspn')]);
            exit;
          }
          $send_nonce = !empty($_POST['pn_integrations_nonce']) ? sanitize_text_field(wp_unslash($_POST['pn_integrations_nonce'])) : '';
          if (!wp_verify_nonce($send_nonce, 'userspn_suite_integrations')) {
            echo wp_json_encode(['status' => 'error', 'message' => esc_html__('Security check failed. Reload the page and try again.', 'userspn')]);
            exit;
          }
          $send_channel = !empty($_POST['pn_channel']) ? sanitize_key(wp_unslash($_POST['pn_channel'])) : '';
          $send_destination = !empty($_POST['pn_test_destination']) && is_scalar($_POST['pn_test_destination'])
            ? sanitize_text_field(wp_unslash($_POST['pn_test_destination'])) : '';
          echo wp_json_encode(USERSPN_Notifications::send_test_message($send_channel, $send_destination));
          exit;
          break;
        case 'userspn_file_uploaded_share':
          $share_post = !empty($post_id) ? get_post($post_id) : null;
          $can_share = $share_post && ((int) $share_post->post_author === get_current_user_id() || current_user_can('edit_post', $post_id));
          if (!empty($file_id) && !empty($post_id) && $can_share) {
            $userspn_meta_value = $file_id;
            if (empty(get_post_meta($post_id, 'userspn_file_uploaded_shared', true))) {
              update_post_meta($post_id, 'userspn_file_uploaded_shared', [$userspn_meta_value]);
            } else {
              $userspn_post_meta_new = get_post_meta($post_id, 'userspn_file_uploaded_shared', true);
              if (in_array($userspn_meta_value, $userspn_post_meta_new)) {
                unset($userspn_post_meta_new[array_search($file_id, $userspn_post_meta_new)]);
              } else {
                $userspn_post_meta_new[] = $userspn_meta_value;
              }
              update_post_meta($post_id, 'userspn_file_uploaded_shared', $userspn_post_meta_new);
            }
            echo 'userspn_file_uploaded_share_success';
            exit;
          } else {
            echo 'userspn_file_uploaded_share_error';
            exit;
          }
          break;
        case 'userspn_user_remove':
          // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- passwords are only unslashed; sanitizing would alter the credential.
          $password = isset($_POST['password']) && is_scalar($_POST['password']) ? wp_unslash($_POST['password']) : '';
          $delete_user_id = absint($user_id);

          if (!empty($delete_user_id) && !empty($password)) {
            $plugin_user = new USERSPN_Functions_User();
            if ($plugin_user->userspn_check_password($delete_user_id, $password)) {
              if (user_can($delete_user_id, 'administrator')) {
                echo 'userspn_user_remove_error';
                exit;
              }
              if ($delete_user_id !== get_current_user_id()) {
                echo 'userspn_user_remove_error';
                exit;
              }

              require_once(ABSPATH . 'wp-admin/includes/user.php');
              $deleted = wp_delete_user($delete_user_id);

              // Verify user is actually gone
              if ($deleted && !get_user_by('id', $delete_user_id)) {
                echo 'userspn_user_remove_success';
                exit;
              } else {
                if (class_exists('USERSPN_Security')) {
                  USERSPN_Security::log_security_event('user_delete_failed', 'wp_delete_user returned ' . var_export($deleted, true) . ' but user may still exist', [
                    'user_id' => $delete_user_id,
                    'user_still_exists' => (bool) get_user_by('id', $delete_user_id),
                  ]);
                }
                echo 'userspn_user_remove_error';
                exit;
              }
            } else {
              echo 'userspn_user_remove_error_invalid_password';
              exit;
            }
          } else {
            echo 'userspn_user_remove_error_empty';
            exit;
          }
          break;
        case 'userspn_csv_add_contacts':
          if (!current_user_can('manage_options')) {
            echo 'userspn_csv_add_contacts_error';
            exit;
          }
          if (!empty($user_id)) {
            $userspn_uploaded_file = get_posts(['fields' => 'ids', 'numberposts' => 1, 'post_type' => 'attachment', 'post_status' => ['any'], 'author' => $user_id, 'orderby' => 'ID', 'order' => 'DESC']);
            $plugin_csv = new USERSPN_CSV();
            $plugin_csv->userspn_csv_template_creator(esc_url(wp_get_attachment_url($userspn_uploaded_file[0])));
            echo 'userspn_csv_add_contacts_success';
            exit;
          } else {
            echo 'userspn_csv_add_contacts_error';
            exit;
          }
          break;
        case 'userspn_file_private_remove':
          if (!empty($user_id) && !empty($file_id)) {
            $file_post = get_post($file_id);
            if ($file_post && ((int)$file_post->post_author === get_current_user_id() || current_user_can('manage_options'))) {
              wp_delete_post($file_id, true);
              echo 'userspn_file_private_remove_success';
              exit;
            } else {
              echo 'userspn_file_private_remove_error';
              exit;
            }
          } else {
            echo 'userspn_file_private_remove_error';
            exit;
          }
          break;
        case 'userspn_user_files':
          if ($_FILES && !empty($post_id)) {
            require_once(ABSPATH . 'wp-admin/includes/image.php');
            require_once(ABSPATH . 'wp-admin/includes/file.php');
            require_once(ABSPATH . 'wp-admin/includes/media.php');
            $plugin_attachment = new USERSPN_Functions_Attachment();

            $userspn_uploaded_file = 'userspn_uploaded_file';
            $attach_id = media_handle_upload($userspn_uploaded_file, $post_id);
            update_post_meta($attach_id, 'userspn_user_files', strtotime('now'));
            echo wp_json_encode(['error_key' => '', 'response' => esc_html(__('Your file has been uploaded succesfully.', 'userspn')), 'html' => $plugin_attachment->userspn_get_private_file_uploaded($attach_id)]);
            exit;
          } else {
            echo wp_json_encode(['error_key' => 'empty', 'response' => esc_html(__('Please, select a valid file.', 'userspn'))]);
            exit;
          }
          break;
        case 'userspn_profile_image':
          if ($_FILES) {
            require_once(ABSPATH . 'wp-admin' . '/includes/image.php');
            require_once(ABSPATH . 'wp-admin' . '/includes/file.php');
            require_once(ABSPATH . 'wp-admin' . '/includes/media.php');

            $file_handler = 'userspn_uploaded_file';
            $userspn_related_user_id = get_current_user_id();
            if (current_user_can('edit_users') && !empty($_POST['userspn_related_user_id'])) {
              $userspn_related_user_id = absint(wp_unslash($_POST['userspn_related_user_id']));
            }
            $userspn_file_id = media_handle_upload($file_handler, 0);

            if (is_wp_error($userspn_file_id)) {
              echo 'userspn_profile_image_error';
              exit;
            } else {
              update_post_meta($userspn_file_id, 'userspn_related_user_id', $userspn_related_user_id);
              update_user_meta($userspn_related_user_id, 'userspn_user_image', $userspn_file_id);
              ?>
                <div class="userspn-display-table userspn-width-100-percent">
                  <div class="userspn-display-table-cell userspn-width-80-percent userspn-vertical-align-middle userspn-text-align-left">
                    <a href="<?php echo esc_url(wp_get_attachment_url($userspn_file_id)); ?>" download><h6 class="userspn-text-decoration-underline"><?php echo esc_html(get_the_title($userspn_file_id)); ?></h6></a>
                  </div>
                  <div class="userspn-display-table-cell userspn-width-20-percent userspn-text-align-right userspn-vertical-align-middle"></div>
                </div>
              <?php
              exit;
            }
          } else {
            echo 'userspn_profile_image_error';
            exit;
          }
          break;
        case 'userspn_remove_avatar':
          $userspn_user_id = get_current_user_id();
          if (current_user_can('edit_users') && !empty($_POST['userspn_user_id'])) {
            $userspn_user_id = absint(wp_unslash($_POST['userspn_user_id']));
          }
          if (!empty($userspn_user_id)) {
            $current_avatar_id = get_user_meta($userspn_user_id, 'userspn_user_image', true);
            if (!empty($current_avatar_id)) {
              wp_delete_attachment($current_avatar_id, true);
              delete_user_meta($userspn_user_id, 'userspn_user_image');
              echo wp_json_encode(['success' => true, 'message' => 'Avatar removed successfully']);
              exit;
            } else {
              echo wp_json_encode(['success' => false, 'message' => __('No avatar to remove', 'userspn')]);
              exit;
            }
          } else {
            echo wp_json_encode(['success' => false, 'message' => __('Invalid user ID', 'userspn')]);
            exit;
          }
          break;
        case 'userspn_get_avatar_html':
          $userspn_user_id = get_current_user_id();
          if (current_user_can('edit_users') && !empty($_POST['userspn_user_id'])) {
            $userspn_user_id = absint(wp_unslash($_POST['userspn_user_id']));
          }
          if (!empty($userspn_user_id)) {
            $plugin_user = new USERSPN_Functions_User();
            $avatar_html = do_shortcode('[userspn-get-avatar user_id="' . intval($userspn_user_id) . '" size="50"]');
            echo wp_json_encode(['html' => $avatar_html]);
            exit;
          } else {
            echo wp_json_encode(['html' => '']);
            exit;
          }
          break;
        case 'userspn_csv_template_upload':
          if (!current_user_can('manage_options')) {
            echo 'userspn_csv_template_upload_error';
            exit;
          }
          if ($_FILES) {
            $userspn_csv_template_upload = !empty($_POST['userspn_csv_template_upload']) ? absint(wp_unslash($_POST['userspn_csv_template_upload'])) : 0;
            require_once(ABSPATH . 'wp-admin/includes/image.php');
            require_once(ABSPATH . 'wp-admin/includes/file.php');
            require_once(ABSPATH . 'wp-admin/includes/media.php');
            $file_handler = 'userspn_csv_template_upload';
            $post_id = 0;
            $userspn_file_id = media_handle_upload($file_handler, $post_id);
            if (empty($userspn_file_id)) {
              echo 'userspn_csv_template_upload_error_empty';
              exit;
            } elseif (is_wp_error($userspn_file_id)) {
              echo 'userspn_csv_template_upload_error';
              exit;
            } else {
              $plugin_user = new USERSPN_Functions_User();
              echo wp_kses($plugin_user->userspn_csv_template_reader(wp_get_attachment_url($userspn_file_id)), USERSPN_KSES);
              exit;
            }
          } else {
            echo 'userspn_csv_template_upload_error';
            exit;
          }
          break;
        case 'userspn_analyze_bots':
          if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions');
          }
          $limit = !empty($_POST['limit']) ? absint(wp_unslash($_POST['limit'])) : 100;
          $results = USERSPN_Security::analyze_existing_users_for_bots($limit);
          wp_send_json_success($results);
          break;
        case 'userspn_get_bot_analysis':
          if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions');
          }
          $results = USERSPN_Security::get_bot_analysis_results();
          wp_send_json_success($results);
          break;
        case 'userspn_mark_user_as_bot':
          if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions');
          }
          $user_id = !empty($_POST['user_id']) ? absint(wp_unslash($_POST['user_id'])) : 0;
          if ($user_id) {
            USERSPN_Security::mark_user_as_bot($user_id);
            wp_send_json_success(__('User marked as bot', 'userspn'));
          } else {
            wp_send_json_error(__('Invalid user ID', 'userspn'));
          }
          break;
        case 'userspn_mark_user_as_human':
          if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Insufficient permissions', 'userspn'));
          }
          $user_id = !empty($_POST['user_id']) ? absint(wp_unslash($_POST['user_id'])) : 0;
          if ($user_id) {
            USERSPN_Security::mark_user_as_human($user_id);
            wp_send_json_success(__('User marked as human', 'userspn'));
          } else {
            wp_send_json_error(__('Invalid user ID', 'userspn'));
          }
          break;
        case 'userspn_delete_confirmed_bots':
          if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions');
          }
          $deleted_count = USERSPN_Security::delete_confirmed_bots();
          wp_send_json_success(['deleted_count' => $deleted_count]);
          break;
        case 'userspn_security_log_resolve':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'userspn_permission_error']);
            exit;
          }
          $log_id = !empty($_POST['log_id']) ? absint(wp_unslash($_POST['log_id'])) : 0;
          if ($log_id > 0) {
            global $wpdb;
            $table_name = $wpdb->prefix . 'userspn_security_logs';
            $wpdb->update($table_name, ['resolved' => 1], ['id' => $log_id], ['%d'], ['%d']);
            echo wp_json_encode(['error_key' => '']);
          } else {
            echo wp_json_encode(['error_key' => 'userspn_security_log_resolve_error']);
          }
          exit;
          break;
        case 'userspn_security_log_delete_old':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'userspn_permission_error']);
            exit;
          }
          $days = !empty($_POST['days']) ? absint(wp_unslash($_POST['days'])) : 30;
          global $wpdb;
          $table_name = $wpdb->prefix . 'userspn_security_logs';
          $wpdb->query($wpdb->prepare(
            "DELETE FROM $table_name WHERE created_at < DATE_SUB(NOW(), INTERVAL %d DAY)",
            $days
          ));
          echo wp_json_encode(['error_key' => '']);
          exit;
          break;
        case 'userspn_dashboard_period':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode([
              'error_key' => 'userspn_permission_error',
              'error_content' => esc_html(__('You do not have permission to view this data.', 'userspn')),
            ]);
            exit;
          }

          $allowed_periods = ['day', 'week', 'month', 'year', 'all'];
          $period = !empty($_POST['period']) ? sanitize_text_field(wp_unslash($_POST['period'])) : 'week';
          if (!in_array($period, $allowed_periods, true)) {
            $period = 'week';
          }

          $settings = new USERSPN_Settings();
          $users_data = $settings->get_userspn_users_last_week($period);
          $newsletter_data = $settings->get_userspn_newsletter_last_week($period);
          $logins_data = $settings->get_userspn_last_logins($period);
          $charts_data = $settings->get_userspn_charts_data($period);

          $period_labels = [
            'day'   => __('24h', 'userspn'),
            'week'  => __('7 days', 'userspn'),
            'month' => __('30 days', 'userspn'),
            'year'  => __('1 year', 'userspn'),
            'all'   => __('total', 'userspn'),
          ];

          $period_chart_titles = [
            'day'   => __('Evolution last 24 hours', 'userspn'),
            'week'  => __('Evolution last 7 days', 'userspn'),
            'month' => __('Evolution last 30 days', 'userspn'),
            'year'  => __('Evolution last year', 'userspn'),
            'all'   => __('Historical evolution', 'userspn'),
          ];

          $period_popup_titles = [
            'users' => [
              'day'   => __('New users in the last 24h', 'userspn'),
              'week'  => __('New users in the last week', 'userspn'),
              'month' => __('New users in the last month', 'userspn'),
              'year'  => __('New users in the last year', 'userspn'),
              'all'   => __('All users', 'userspn'),
            ],
            'newsletter' => [
              'day'   => __('Newsletter registrations in the last 24 hours', 'userspn'),
              'week'  => __('Newsletter registrations in the last week', 'userspn'),
              'month' => __('Newsletter registrations in the last month', 'userspn'),
              'year'  => __('Newsletter registrations in the last year', 'userspn'),
              'all'   => __('All Newsletter registrations', 'userspn'),
            ],
            'logins' => [
              'day'   => __('Logins in the last 24h', 'userspn'),
              'week'  => __('Logins in the last week', 'userspn'),
              'month' => __('Logins in the last month', 'userspn'),
              'year'  => __('Logins in the last year', 'userspn'),
              'all'   => __('All logins', 'userspn'),
            ],
          ];

          echo wp_json_encode([
            'error_key' => '',
            'widgets' => [
              'users'      => ['count' => $users_data['count']],
              'newsletter' => ['count' => $newsletter_data['count']],
              'logins'     => ['count' => $logins_data['count']],
            ],
            'popups' => [
              'users'      => [
                'title' => $period_popup_titles['users'][$period],
                'html'  => $users_data['html'],
              ],
              'newsletter' => [
                'title' => $period_popup_titles['newsletter'][$period],
                'html'  => $newsletter_data['html'],
              ],
              'logins'     => [
                'title' => $period_popup_titles['logins'][$period],
                'html'  => $logins_data['html'],
              ],
            ],
            'charts' => $charts_data,
            'labels' => [
              'widget_period' => $period_labels[$period],
              'chart_title'   => $period_chart_titles[$period],
            ],
          ]);
          exit;
          break;
        case 'userspn_basecpt_view':
          if (!empty($userspn_basecpt_id)) {
            try {
              $plugin_post_type_userspn = new USERSPN_Post_Type_BaseCPT();
              $basecpt_html = $plugin_post_type_userspn->userspn_basecpt_view(intval($userspn_basecpt_id));
              
              echo wp_json_encode([
                'error_key' => '', 
                'html' => $basecpt_html, 
              ]);
            } catch (Exception $e) {
              if (defined('WP_DEBUG') && WP_DEBUG) {
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- debug-only logging, gated by WP_DEBUG.
                error_log('USERSPN Error in userspn_basecpt_view: ' . $e->getMessage());
              }
              echo wp_json_encode([
                'error_key' => 'userspn_basecpt_view_error', 
                'error_content' => esc_html(__('An error occurred while showing the BaseCPT.', 'userspn')), 
              ]);
            }

            exit;
          }else{
            echo wp_json_encode([
              'error_key' => 'userspn_basecpt_view_error', 
              'error_content' => esc_html(__('BaseCPT ID is required.', 'userspn')), 
            ]);

            exit;
          }
          break;
        case 'userspn_basecpt_edit':
          if (!current_user_can('edit_posts')) {
            echo wp_json_encode(['error_key' => 'userspn_permission_error', 'error_content' => esc_html(__('You do not have permission to edit this item.', 'userspn'))]);
            exit;
          }
          // Check if the BaseCPT exists
          $userspn_basecpt = get_post($userspn_basecpt_id);

          if (!empty($userspn_basecpt_id)) {
            $plugin_post_type_userspn = new USERSPN_Post_Type_BaseCPT();
            echo wp_json_encode([
              'error_key' => '', 
              'html' => $plugin_post_type_userspn->userspn_basecpt_edit($userspn_basecpt_id), 
            ]);

            exit;
          }else{
            echo wp_json_encode([
              'error_key' => 'userspn_basecpt_edit_error', 
              'error_content' => esc_html(__('An error occurred while showing the BaseCPT.', 'userspn')), 
            ]);

            exit;
          }
          break;
        case 'userspn_basecpt_new':
          if (!is_user_logged_in()) {
            echo wp_json_encode([
              'error_key' => 'not_logged_in',
              'error_content' => esc_html(__('You must be logged in to create a new asset.', 'userspn')),
            ]);
            exit;
          }

          $plugin_post_type_userspn = new USERSPN_Post_Type_BaseCPT();

          echo wp_json_encode([
            'error_key' => '', 
            'html' => $plugin_post_type_userspn->userspn_basecpt_new($userspn_basecpt_id), 
          ]);

          exit;
          break;
        case 'userspn_basecpt_check':
          if (!empty($userspn_basecpt_id)) {
            $plugin_post_type_userspn = new USERSPN_Post_Type_BaseCPT();
            echo wp_json_encode([
              'error_key' => '', 
              'html' => $plugin_post_type_userspn->userspn_basecpt_check($userspn_basecpt_id), 
            ]);

            exit;
          }else{
            echo wp_json_encode([
              'error_key' => 'userspn_basecpt_check_error', 
              'error_content' => esc_html(__('An error occurred while checking the BaseCPT.', 'userspn')), 
              ]);

            exit;
          }
          break;
        case 'userspn_basecpt_duplicate':
          if (!current_user_can('edit_posts')) {
            echo wp_json_encode(['error_key' => 'userspn_permission_error', 'error_content' => esc_html(__('You do not have permission to duplicate this item.', 'userspn'))]);
            exit;
          }
          if (!empty($userspn_basecpt_id)) {
            $plugin_post_type_post = new USERSPN_Functions_Post();
            $plugin_post_type_post->userspn_duplicate_post($userspn_basecpt_id, 'publish');
            
            $plugin_post_type_userspn = new USERSPN_Post_Type_BaseCPT();
            echo wp_json_encode([
              'error_key' => '', 
              'html' => $plugin_post_type_userspn->userspn_basecpt_list(), 
            ]);

            exit;
          }else{
            echo wp_json_encode([
              'error_key' => 'userspn_basecpt_duplicate_error', 
              'error_content' => esc_html(__('An error occurred while duplicating the BaseCPT.', 'userspn')), 
            ]);

            exit;
          }
          break;
        case 'userspn_basecpt_remove':
          if (!current_user_can('delete_posts')) {
            echo wp_json_encode(['error_key' => 'userspn_permission_error', 'error_content' => esc_html(__('You do not have permission to remove this item.', 'userspn'))]);
            exit;
          }
          if (!empty($userspn_basecpt_id)) {
            wp_delete_post($userspn_basecpt_id, true);

            $plugin_post_type_userspn = new USERSPN_Post_Type_BaseCPT();
            echo wp_json_encode([
              'error_key' => '', 
              'html' => $plugin_post_type_userspn->userspn_basecpt_list(), 
            ]);

            exit;
          }else{
            echo wp_json_encode([
              'error_key' => 'userspn_basecpt_remove_error', 
              'error_content' => esc_html(__('An error occurred while removing the BaseCPT.', 'userspn')), 
            ]);

            exit;
          }
          break;
        case 'userspn_basecpt_share':
          $plugin_post_type_userspn = new USERSPN_Post_Type_BaseCPT();
          echo wp_json_encode([
            'error_key' => '', 
            'html' => $plugin_post_type_userspn->userspn_basecpt_share(), 
          ]);

          exit;
          break;
        case 'userspn_calendar_view':
          $calendar_view = !empty($_POST['calendar_view']) ? sanitize_text_field(wp_unslash($_POST['calendar_view'])) : 'month';
          $calendar_year = !empty($_POST['calendar_year']) ? absint(wp_unslash($_POST['calendar_year'])) : gmdate('Y');
          $calendar_month = !empty($_POST['calendar_month']) ? absint(wp_unslash($_POST['calendar_month'])) : gmdate('m');
          $calendar_day = !empty($_POST['calendar_day']) ? absint(wp_unslash($_POST['calendar_day'])) : gmdate('d');
          
          $plugin_calendar = new USERSPN_Calendar();
          $calendar_html = $plugin_calendar->userspn_calendar_render_view_content($calendar_view, $calendar_year, $calendar_month, $calendar_day);
          
          echo wp_json_encode([
            'error_key' => '',
            'html' => $calendar_html,
            'view' => $calendar_view,
            'year' => $calendar_year,
            'month' => $calendar_month,
            'day' => $calendar_day
          ]);

          exit;
          break;

        case 'userspn_wc_endpoint':
          if (!is_user_logged_in()) {
            echo wp_json_encode([
              'error_key' => 'userspn_wc_not_logged_in',
              'error_content' => esc_html(__('You must be logged in.', 'userspn')),
            ]);
            exit;
          }

          if (!class_exists('WooCommerce') || get_option('userspn_woocommerce_tab') != 'on') {
            echo wp_json_encode([
              'error_key' => 'userspn_wc_not_active',
              'error_content' => esc_html(__('WooCommerce is not available.', 'userspn')),
            ]);
            exit;
          }

          $wc_endpoint = !empty($_POST['wc_endpoint']) ? sanitize_text_field(wp_unslash($_POST['wc_endpoint'])) : '';
          $allowed_endpoints = ['orders'];
          $wc_endpoint_options = [
            'downloads'       => 'userspn_wc_downloads',
            'edit-address'    => 'userspn_wc_edit_address',
            'payment-methods' => 'userspn_wc_payment_methods',
            'edit-account'    => 'userspn_wc_edit_account',
          ];
          foreach ($wc_endpoint_options as $ep => $option_key) {
            if (get_option($option_key) === 'on') {
              $allowed_endpoints[] = $ep;
            }
          }

          if (!in_array($wc_endpoint, $allowed_endpoints, true)) {
            echo wp_json_encode([
              'error_key' => 'userspn_wc_invalid_endpoint',
              'error_content' => esc_html(__('Invalid endpoint.', 'userspn')),
            ]);
            exit;
          }

          ob_start();
          USERSPN_Functions_User::userspn_render_wc_endpoint($wc_endpoint);
          $wc_html = ob_get_clean();

          echo wp_json_encode([
            'error_key' => '',
            'html' => $wc_html,
          ]);

          exit;
          break;
        case 'userspn_hide_banner':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'permission_denied']);
            exit;
          }
          update_option('userspn_show_banner', '');
          echo wp_json_encode(['error_key' => '']);
          exit;
          break;

        case 'userspn_settings_export':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'permission_denied']);
            exit;
          }

          $settings  = new USERSPN_Settings();
          $options   = $settings->get_options();
          $export    = [];

          foreach ($options as $key => $config) {
            if (!isset($config['input']) || in_array($config['input'], ['html_multi'])) continue;
            if (isset($config['type']) && in_array($config['type'], ['nonce', 'submit'])) continue;
            if (isset($config['section'])) continue;
            // P0: secrets are never exported
            if (USERSPN_Security::is_secret_option($key)) continue;

            $value = get_option($key, '');
            if ($value !== '') {
              $export[$key] = $value;
            }
          }

          echo wp_json_encode(['error_key' => '', 'settings' => $export]);
          exit;
          break;

        case 'userspn_settings_import':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'permission_denied']);
            exit;
          }

          // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- settings JSON is unslashed and decoded; keys are allowlisted and values sanitized below.
          $raw = isset($_POST['settings']) ? wp_unslash($_POST['settings']) : '';
          $import = json_decode($raw, true);

          if (!is_array($import) || empty($import)) {
            echo wp_json_encode(['error_key' => 'invalid_data', 'error_content' => __('Invalid settings data.', 'userspn')]);
            exit;
          }

          $settings  = new USERSPN_Settings();
          $options   = $settings->get_options();
          $allowed   = array_keys($options);
          $count     = 0;

          foreach ($import as $key => $value) {
            if (in_array($key, $allowed)) {
              if (USERSPN_Security::is_secret_option($key)) {
                $prepared = USERSPN_Security::prepare_secret_for_storage($key, is_string($value) ? trim($value) : '');
                if ($prepared === null) {
                  continue;
                }
                update_option($key, $prepared);
              } else {
                update_option($key, sanitize_text_field($value));
              }
              $count++;
            }
          }

          echo wp_json_encode(['error_key' => '', 'count' => $count]);
          exit;
          break;

        case 'userspn_install_plugin':
          if (!current_user_can('install_plugins')) {
            echo wp_json_encode(['error_key' => 'permission_denied']);
            exit;
          }

          $slug = isset($_POST['slug']) ? sanitize_key(wp_unslash($_POST['slug'])) : '';
          $allowed_slugs = ['pn-customers-manager', 'mailpn', 'pn-tasks-manager', 'pn-cookies-manager', 'pn-learning-manager'];

          if (!in_array($slug, $allowed_slugs, true)) {
            echo wp_json_encode(['error_key' => 'invalid_slug']);
            exit;
          }

          include_once ABSPATH . 'wp-admin/includes/plugin-install.php';
          include_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
          include_once ABSPATH . 'wp-admin/includes/plugin.php';

          $api = plugins_api('plugin_information', [
            'slug'   => $slug,
            'fields' => ['sections' => false],
          ]);

          if (is_wp_error($api)) {
            echo wp_json_encode(['error_key' => 'api_error', 'error_content' => $api->get_error_message()]);
            exit;
          }

          $upgrader = new Plugin_Upgrader(new WP_Ajax_Upgrader_Skin());
          $result   = $upgrader->install($api->download_link);

          if (is_wp_error($result)) {
            echo wp_json_encode(['error_key' => 'install_error', 'error_content' => $result->get_error_message()]);
            exit;
          }

          if ($result === false) {
            echo wp_json_encode(['error_key' => 'install_failed', 'error_content' => 'Installation failed.']);
            exit;
          }

          echo wp_json_encode(['error_key' => '']);
          exit;
          break;

        case 'userspn_activate_plugin':
          if (!current_user_can('activate_plugins')) {
            echo wp_json_encode(['error_key' => 'permission_denied']);
            exit;
          }

          $slug = isset($_POST['slug']) ? sanitize_key(wp_unslash($_POST['slug'])) : '';
          $plugin_files = [
            'pn-customers-manager' => 'pn-customers-manager/pn-customers-manager.php',
            'mailpn'               => 'mailpn/mailpn.php',
            'pn-tasks-manager'     => 'pn-tasks-manager/pn-tasks-manager.php',
            'pn-cookies-manager'   => 'pn-cookies-manager/pn-cookies-manager.php',
            'pn-learning-manager'  => 'pn-learning-manager/pn-learning-manager.php',
          ];

          if (!isset($plugin_files[$slug])) {
            echo wp_json_encode(['error_key' => 'invalid_slug']);
            exit;
          }

          $plugin_file = $plugin_files[$slug];
          $result = activate_plugin($plugin_file);

          if (is_wp_error($result)) {
            echo wp_json_encode(['error_key' => 'activate_error', 'error_content' => $result->get_error_message()]);
            exit;
          }

          echo wp_json_encode(['error_key' => '']);
          exit;
          break;

        // 2FA Cases
        case 'userspn_2fa_generate_secret':
          if (!is_user_logged_in()) {
            echo wp_json_encode(['error' => __('You must be logged in.', 'userspn')]);
            exit;
          }

          $user_id = get_current_user_id();
          $secret = USERSPN_2FA::generate_secret();
          // P0: QR is generated locally in the browser from the
          // otpauth:// URL; the secret is never sent to Google Charts.
          $otpauth_url = USERSPN_2FA::get_otpauth_url($user_id, $secret);

          // Temporarily store secret (not enabled yet)
          update_user_meta($user_id, 'userspn_2fa_temp_secret', $secret);

          echo wp_json_encode([
            'success' => true,
            'secret' => $secret,
            'otpauth_url' => $otpauth_url,
          ]);
          exit;
          break;

        case 'userspn_2fa_enable_totp':
          if (!is_user_logged_in()) {
            echo wp_json_encode(['error' => __('You must be logged in.', 'userspn')]);
            exit;
          }

          $user_id = get_current_user_id();
          $code = isset($_POST['code']) ? sanitize_text_field(wp_unslash($_POST['code'])) : '';

          // Get temporary secret
          $secret = get_user_meta($user_id, 'userspn_2fa_temp_secret', true);

          if (empty($secret)) {
            echo wp_json_encode(['error' => __('No secret found. Please generate a new QR code.', 'userspn')]);
            exit;
          }

          // Verify the code
          if (!USERSPN_2FA::verify_totp($secret, $code)) {
            echo wp_json_encode(['error' => __('Invalid verification code. Please try again.', 'userspn')]);
            exit;
          }

          // Enable 2FA
          USERSPN_2FA::enable_totp_for_user($user_id, $secret);

          // Clean up temp secret
          delete_user_meta($user_id, 'userspn_2fa_temp_secret');

          // Get backup codes to show to user
          $backup_codes = get_user_meta($user_id, 'userspn_2fa_backup_codes', true);
          $plain_backup_codes = USERSPN_2FA::generate_backup_codes();

          // Send notification email
          $userspn_mailing = new USERSPN_Mailing();
          $userspn_mailing->userspn_send_2fa_enabled_email($user_id, 'app');

          echo wp_json_encode([
            'success' => true,
            'message' => __('Two-factor authentication has been enabled successfully.', 'userspn'),
            'backup_codes' => $plain_backup_codes,
          ]);
          exit;
          break;

        case 'userspn_2fa_enable_email':
          if (!is_user_logged_in()) {
            echo wp_json_encode(['error' => __('You must be logged in.', 'userspn')]);
            exit;
          }

          $user_id = get_current_user_id();
          USERSPN_2FA::enable_email_2fa_for_user($user_id);

          // Get backup codes to show to user
          $plain_backup_codes = USERSPN_2FA::generate_backup_codes();

          // Send notification email
          $userspn_mailing = new USERSPN_Mailing();
          $userspn_mailing->userspn_send_2fa_enabled_email($user_id, 'email');

          echo wp_json_encode([
            'success' => true,
            'message' => __('Two-factor authentication via email has been enabled successfully.', 'userspn'),
            'backup_codes' => $plain_backup_codes,
          ]);
          exit;
          break;

        case 'userspn_2fa_disable':
          if (!is_user_logged_in()) {
            echo wp_json_encode(['error' => __('You must be logged in.', 'userspn')]);
            exit;
          }

          $user_id = get_current_user_id();
          // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- passwords are only unslashed; sanitizing would alter the credential.
          $password = isset($_POST['password']) && is_scalar($_POST['password']) ? wp_unslash($_POST['password']) : '';

          // Verify password before disabling
          $user = wp_get_current_user();
          if (!wp_check_password($password, $user->user_pass, $user_id)) {
            echo wp_json_encode(['error' => __('Invalid password. Please try again.', 'userspn')]);
            exit;
          }

          // Check if 2FA is required for this user
          if (USERSPN_2FA::is_2fa_required_for_user($user_id)) {
            echo wp_json_encode(['error' => __('Two-factor authentication is required for your role and cannot be disabled.', 'userspn')]);
            exit;
          }

          USERSPN_2FA::disable_2fa_for_user($user_id);

          // Send notification email
          $userspn_mailing = new USERSPN_Mailing();
          $userspn_mailing->userspn_send_2fa_disabled_email($user_id);

          echo wp_json_encode([
            'success' => true,
            'message' => __('Two-factor authentication has been disabled.', 'userspn'),
          ]);
          exit;
          break;

        case 'userspn_2fa_generate_backup_codes':
          if (!is_user_logged_in()) {
            echo wp_json_encode(['error' => __('You must be logged in.', 'userspn')]);
            exit;
          }

          $user_id = get_current_user_id();

          if (!USERSPN_2FA::user_has_2fa_enabled($user_id)) {
            echo wp_json_encode(['error' => __('Two-factor authentication is not enabled.', 'userspn')]);
            exit;
          }

          // Generate new backup codes
          $backup_codes = USERSPN_2FA::generate_backup_codes();
          USERSPN_2FA::save_backup_codes($user_id, $backup_codes);

          echo wp_json_encode([
            'success' => true,
            'backup_codes' => $backup_codes,
            'message' => __('New backup codes have been generated. Previous codes are no longer valid.', 'userspn'),
          ]);
          exit;
          break;

        case 'userspn_2fa_get_status':
          if (!is_user_logged_in()) {
            echo wp_json_encode(['error' => __('You must be logged in.', 'userspn')]);
            exit;
          }

          $user_id = get_current_user_id();
          $is_enabled = USERSPN_2FA::user_has_2fa_enabled($user_id);
          $method = get_user_meta($user_id, 'userspn_2fa_method', true);
          $backup_codes_count = USERSPN_2FA::get_backup_codes_count($user_id);
          $is_required = USERSPN_2FA::is_2fa_required_for_user($user_id);
          $is_in_grace = USERSPN_2FA::is_in_grace_period($user_id);
          $grace_days = USERSPN_2FA::get_grace_period_remaining_days($user_id);

          echo wp_json_encode([
            'success' => true,
            'enabled' => $is_enabled,
            'method' => $method ?: 'none',
            'backup_codes_count' => $backup_codes_count,
            'is_required' => $is_required,
            'is_in_grace_period' => $is_in_grace,
            'grace_days_remaining' => $grace_days,
          ]);
          exit;
          break;

        case 'userspn_get_posts_by_type':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'permission_denied']);
            exit;
          }

          $post_type = !empty($_POST['post_type']) ? sanitize_text_field(wp_unslash($_POST['post_type'])) : 'page';
          $post_type_obj = get_post_type_object($post_type);

          if (!$post_type_obj || !$post_type_obj->public) {
            echo wp_json_encode(['error_key' => 'invalid_post_type']);
            exit;
          }

          // userspn-html-multi-selector-fix-20261220: include drafts/private so entries/pages are selectable
          $posts = get_posts([
            'post_type' => $post_type,
            'posts_per_page' => -1,
            'post_status' => ['publish', 'draft', 'pending', 'private'],
            'orderby' => 'title',
            'order' => 'ASC',
            'suppress_filters' => false,
          ]);

          $options = [];
          foreach ($posts as $p) {
            /* translators: %d: post ID. */
            $title = $p->post_title !== '' ? html_entity_decode($p->post_title, ENT_QUOTES, 'UTF-8') : sprintf(__('(no title) #%d', 'userspn'), $p->ID);
            if ($p->post_status !== 'publish') {
              $title .= ' (' . $p->post_status . ')';
            }
            $options[] = ['id' => $p->ID, 'title' => $title];
          }

          echo wp_json_encode(['error_key' => '', 'options' => $options]);
          exit;
          break;

        case 'userspn_revoke_session':
          if (!is_user_logged_in()) {
            wp_send_json_error(__('You must be logged in.', 'userspn'));
          }

          $target_user_id = !empty($_POST['target_user_id']) ? absint(wp_unslash($_POST['target_user_id'])) : get_current_user_id();
          $token_hash = !empty($_POST['token_hash']) ? sanitize_text_field(wp_unslash($_POST['token_hash'])) : '';

          // Only admins can revoke other users' sessions
          if ($target_user_id !== get_current_user_id() && !current_user_can('manage_options')) {
            wp_send_json_error(__('Insufficient permissions.', 'userspn'));
          }

          if (empty($token_hash)) {
            wp_send_json_error(__('Invalid session token.', 'userspn'));
          }

          USERSPN_Sessions::revoke_session($target_user_id, $token_hash);
          wp_send_json_success(__('Session revoked.', 'userspn'));
          break;

        case 'userspn_revoke_all_sessions':
          if (!is_user_logged_in()) {
            wp_send_json_error(__('You must be logged in.', 'userspn'));
          }

          $target_user_id = !empty($_POST['target_user_id']) ? absint(wp_unslash($_POST['target_user_id'])) : get_current_user_id();
          $except_current = !empty($_POST['except_current']) && sanitize_text_field(wp_unslash($_POST['except_current'])) === 'true';

          // Only admins can revoke other users' sessions
          if ($target_user_id !== get_current_user_id() && !current_user_can('manage_options')) {
            wp_send_json_error(__('Insufficient permissions.', 'userspn'));
          }

          USERSPN_Sessions::revoke_all_sessions($target_user_id, $except_current);
          wp_send_json_success(__('All sessions revoked.', 'userspn'));
          break;

        case 'userspn_get_user_sessions':
          if (!is_user_logged_in()) {
            wp_send_json_error(__('You must be logged in.', 'userspn'));
          }

          $target_user_id = !empty($_POST['target_user_id']) ? absint(wp_unslash($_POST['target_user_id'])) : get_current_user_id();

          // Only admins can see other users' sessions
          if ($target_user_id !== get_current_user_id() && !current_user_can('manage_options')) {
            wp_send_json_error(__('Insufficient permissions.', 'userspn'));
          }

          $sessions = USERSPN_Sessions::get_user_sessions($target_user_id);
          $current_hash = USERSPN_Sessions::get_current_token_hash();
          wp_send_json_success(['sessions' => $sessions, 'current_token_hash' => $current_hash]);
          break;

        case 'userspn_passkey_register_options':
          if (!is_user_logged_in()) {
            wp_send_json_error(__('You must be logged in.', 'userspn'));
          }
          if (get_option('userspn_passkeys_enabled') !== 'on') {
            wp_send_json_error(__('Passkeys are not enabled.', 'userspn'));
          }
          $passkeys = new USERSPN_Passkeys();
          $options = $passkeys->create_registration_options(get_current_user_id());
          if (is_wp_error($options)) {
            wp_send_json_error($options->get_error_message());
          }
          wp_send_json_success($options);
          break;

        case 'userspn_passkey_register_verify':
          if (!is_user_logged_in()) {
            wp_send_json_error(__('You must be logged in.', 'userspn'));
          }
          if (get_option('userspn_passkeys_enabled') !== 'on') {
            wp_send_json_error(__('Passkeys are not enabled.', 'userspn'));
          }
          // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- WebAuthn credential is JSON; it is unslashed, decoded and validated field by field in USERSPN_Passkeys.
          $credential = isset($_POST['credential']) ? wp_unslash($_POST['credential']) : '';
          if (is_string($credential)) {
            $credential = json_decode($credential, true);
          }
          $device_name = !empty($_POST['device_name']) ? sanitize_text_field(wp_unslash($_POST['device_name'])) : '';
          $passkeys = new USERSPN_Passkeys();
          $result = $passkeys->verify_registration(get_current_user_id(), $credential, $device_name);
          if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
          }
          wp_send_json_success(__('Passkey registered successfully.', 'userspn'));
          break;

        case 'userspn_passkey_delete':
          if (!is_user_logged_in()) {
            wp_send_json_error(__('You must be logged in.', 'userspn'));
          }
          $passkey_id = !empty($_POST['passkey_id']) ? absint(wp_unslash($_POST['passkey_id'])) : 0;
          if (empty($passkey_id)) {
            wp_send_json_error(__('Invalid passkey ID.', 'userspn'));
          }
          $passkeys = new USERSPN_Passkeys();
          $result = $passkeys->delete_passkey(get_current_user_id(), $passkey_id);
          if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
          }
          wp_send_json_success(__('Passkey deleted.', 'userspn'));
          break;

        case 'userspn_passkey_get_list':
          if (!is_user_logged_in()) {
            wp_send_json_error(__('You must be logged in.', 'userspn'));
          }
          $passkeys = new USERSPN_Passkeys();
          $list = $passkeys->get_user_passkeys(get_current_user_id());
          wp_send_json_success($list);
          break;

        case 'userspn_reset_tutorial':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'permission_denied']);
            exit;
          }
          USERSPN_Tutorial::reset();
          echo wp_json_encode([
            'success' => true,
          ]);
          exit;
          break;

        case 'userspn_complete_tutorial':
          $completed = isset($_POST['completed']) && absint(wp_unslash($_POST['completed'])) === 1;
          USERSPN_Tutorial::mark_completed($completed);
          echo wp_json_encode([
            'success' => true,
          ]);
          exit;
          break;
      }

      echo wp_json_encode([
        'error_key' => 'userspn_save_error',
      ]);

      exit;
    }
  }
}