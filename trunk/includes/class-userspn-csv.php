<?php
if (!defined('ABSPATH')) {
    exit;
}
/**
 * Load the plugin mailing functions.
 *
 * Loads the plugin mailing functions getting email types and auxiliar features.
 *
 * @link       padresenlanube.com/
 * @since      1.0.0
 * @package    USERSPN
 * @subpackage USERSPN/includes
 * @author     Padres en la Nube <info@padresenlanube.com>
 */
class USERSPN_CSV {
	public function userspn_csv_template_creator($userspn_file) {
    $row = 0;
    $array = [];

    global $wp_filesystem;

    if (!is_a($wp_filesystem, 'WP_Filesystem_Base')) {
      include_once(ABSPATH . 'wp-admin/includes/file.php');
      $credentials = request_filesystem_credentials( site_url() );
      wp_filesystem($credentials);
    }

    if (($handle = $wp_filesystem->put_contents($userspn_file)) !== false) {
      while (($data = fgetcsv($handle, 0, ',')) !== false) {
        $num = count($data);
        for ($c = 0; $c < $num; $c++) {
          $array[$row][] = $data[$c];
        }

        $row++;
      }
    }

    if (!empty($array)) {
      foreach ($array as $index_row => $row) {
        if ($index_row != 0) {
          if (!empty($row[0])) {
            $userspn_email = sanitize_email($row[0]);
            if (!is_email($userspn_email)) {
              continue;
            }
            // P0: role allowlist; 'administrator' may only be imported
            // by a super admin (on multisite, site admins cannot).
            $userspn_role = !empty($row[1]) ? sanitize_key($row[1]) : 'subscriber';
            if (function_exists('get_editable_roles')) {
              $editable_roles = get_editable_roles();
            } else {
              global $wp_roles;
              $editable_roles = isset($wp_roles) && is_object($wp_roles) ? $wp_roles->roles : [];
            }
            if (!isset($editable_roles[$userspn_role])
                || ($userspn_role === 'administrator' && !is_super_admin())) {
              $userspn_role = 'subscriber';
            }
            $userspn_login = USERSPN_Functions_User::generate_unique_login($userspn_email);
            $userspn_password = bin2hex(openssl_random_pseudo_bytes(12));

            $user_id = USERSPN_Functions_User::userspn_user_insert($userspn_login, $userspn_password, $userspn_email, '', '', $userspn_login, $userspn_login, $userspn_login, '', [$userspn_role]);
            $plugin_user = new USERSPN_Functions_User();
            $userspn_user_register_fields = $plugin_user->userspn_user_register_get_fields([]);

            if (!empty($userspn_user_register_fields)) {
              $field_counter = 2;

              foreach ($userspn_user_register_fields as $field) {
                if (!empty($field)) {
                  update_user_meta($user_id, $field['id'], USERSPN_Forms::userspn_sanitizer(wp_strip_all_tags($row[$field_counter]), $field['input'], $field['type']));
                }

                $field_counter++;
              }
            }
          }
        }
      }
    }
  }
}