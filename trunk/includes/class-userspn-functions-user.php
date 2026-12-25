<?php
if (!defined('ABSPATH')) {
    exit;
}
/**
 * Define the users management functionality.
 *
 * Loads and defines the users management files for this plugin so that it is ready for user creation, edition or removal.
 *  
 * @link       padresenlanube.com/
 * @since      1.0.0
 * @package    userspn
 * @subpackage userspn/includes
 * @author     Padres en la Nube <info@padresenlanube.com>
 */
class USERSPN_Functions_User
{
  public static $last_insert_error = null;

  public static function userspn_user_is_admin($user_id)
  {
    // USERSPN_Functions_User::userspn_user_is_admin($user_id)
    return user_can($user_id, 'administrator');
  }

  public static function userspn_user_get_name($user_id)
  {
    // USERSPN_Functions_User::userspn_user_get_name($user_id)
    if (!empty($user_id)) {
      $user_info = get_userdata($user_id);

      if (!empty($user_info->first_name) && !empty($user_info->last_name)) {
        return $user_info->first_name . ' ' . $user_info->last_name;
      } elseif (!empty($user_info->first_name)) {
        return $user_info->first_name;
      } else if (!empty($user_info->last_name)) {
        return $user_info->last_name;
      } else if (!empty($user_info->user_nicename)) {
        return $user_info->user_nicename;
      } else if (!empty($user_info->user_login)) {
        return $user_info->user_login;
      } else {
        return $user_info->user_email;
      }
    }
  }

  public static function userspn_user_get_age($user_id)
  {
    // USERSPN_Functions_User::userspn_user_get_age($user_id)
    $timestamp = get_user_meta($user_id, 'userspn_child_birthdate', true);

    if (!empty($timestamp) && is_string($timestamp)) {
      $timestamp = strtotime($timestamp);

      $year = gmdate('Y', $timestamp);
      $age = gmdate('Y') - $year;

      if (strtotime('+' . $age . ' years', $timestamp) > time()) {
        $age--;
      }

      return $age;
    }

    return false;
  }

  /**
   * Generate a unique user login from an email, using memorable word combinations.
   * Result: prefix-adjective-noun (e.g. martinez-bright-oak / martinez-gran-roble)
   * Uses Spanish words when the site locale is es_*.
   * Falls back to adding a numeric suffix if collisions occur.
   */
  public static function generate_unique_login($email)
  {
    $locale = get_locale();
    $is_spanish = (strpos($locale, 'es_') === 0);

    if ($is_spanish) {
      $adjectives = [
        'gran', 'alto', 'buen', 'claro', 'vivo', 'noble', 'firme', 'veloz',
        'libre', 'feliz', 'gentil', 'bravo', 'sabio', 'justo', 'fiel', 'dulce',
        'puro', 'leal', 'sereno', 'audaz', 'calido', 'fuerte', 'agil', 'suave',
        'diestro', 'amable', 'lucido', 'alegre', 'dorado', 'celeste', 'austral',
        'boreal', 'polar', 'lunar', 'solar', 'coral', 'breve', 'amplio',
        'fino', 'manso', 'habil', 'astuto', 'tenaz', 'pleno',
      ];

      $nouns = [
        'roble', 'olmo', 'pino', 'cedro', 'arce', 'rio', 'lago', 'monte',
        'cielo', 'sol', 'luna', 'mar', 'ola', 'alba', 'viento', 'nube',
        'halcon', 'lobo', 'oso', 'zorro', 'buho', 'garza', 'ciervo', 'lince',
        'jade', 'rubi', 'ambar', 'perla', 'coral', 'musgo', 'helecho', 'sauce',
        'valle', 'cumbre', 'bahia', 'isla', 'costa', 'bosque', 'selva', 'prado',
        'duna', 'roca', 'piedra', 'fuente', 'sendero', 'puerto',
      ];
    } else {
      $adjectives = [
        'bright', 'calm', 'cool', 'bold', 'fair', 'keen', 'warm', 'swift',
        'kind', 'wise', 'glad', 'fine', 'pure', 'soft', 'deep', 'clear',
        'fresh', 'light', 'noble', 'vivid', 'gentle', 'golden', 'silver',
        'coral', 'amber', 'ivory', 'azure', 'lunar', 'solar', 'polar',
        'rapid', 'quiet', 'brave', 'lively', 'happy', 'lucky', 'merry',
        'steady', 'strong', 'clever', 'sharp', 'smooth', 'grand', 'agile',
      ];

      $nouns = [
        'oak', 'elm', 'fox', 'owl', 'bay', 'sky', 'sun', 'star',
        'lake', 'hill', 'reef', 'pine', 'wolf', 'bear', 'hawk', 'dove',
        'jade', 'ruby', 'iris', 'sage', 'fern', 'moss', 'wave', 'wind',
        'peak', 'dale', 'glen', 'cove', 'dune', 'brook', 'cliff', 'crane',
        'robin', 'maple', 'cedar', 'aspen', 'river', 'stone', 'coast',
        'meadow', 'forest', 'island', 'harbor', 'garden', 'summit',
      ];
    }

    $prefix = sanitize_title(substr($email, 0, strpos($email, '@')));
    $adj = $adjectives[array_rand($adjectives)];
    $noun = $nouns[array_rand($nouns)];
    $login = sanitize_title($prefix . '-' . $adj . '-' . $noun);

    // Ensure uniqueness
    if (!username_exists($login)) {
      return $login;
    }

    // Add numeric suffix on collision
    for ($i = 2; $i <= 99; $i++) {
      $candidate = $login . '-' . $i;
      if (!username_exists($candidate)) {
        return $candidate;
      }
    }

    // Ultimate fallback
    return sanitize_title($prefix . '-' . wp_generate_password(8, false));
  }

  public static function userspn_user_insert($userspn_user_login, $userspn_user_password, $userspn_user_email = '', $userspn_first_name = '', $userspn_last_name = '', $userspn_display_name = '', $userspn_user_nicename = '', $userspn_user_nickname = '', $userspn_user_description = '', $userspn_user_role = [], $userspn_array_usermeta = [/*['userspn_key' => 'userspn_value'], */])
  {
    /* $this->userspn_user_insert($userspn_user_login, $userspn_user_password, $userspn_user_email = '', $userspn_first_name = '', $userspn_last_name = '', $userspn_display_name = '', $userspn_user_nicename = '', $userspn_user_nickname = '', $userspn_user_description = '', $userspn_user_role = [], $userspn_array_usermeta = [['userspn_key' => 'userspn_value'], ],); */

    $userspn_user_array = [
      'first_name' => $userspn_first_name,
      'last_name' => $userspn_last_name,
      'display_name' => $userspn_display_name,
      'user_nicename' => $userspn_user_nicename,
      'nickname' => $userspn_user_nickname,
      'description' => $userspn_user_description,
    ];

    if (!empty($userspn_user_email)) {
      if (!email_exists($userspn_user_email)) {
        if (username_exists($userspn_user_login)) {
          $user_id = wp_create_user($userspn_user_email, $userspn_user_password, $userspn_user_email);
        } else {
          $user_id = wp_create_user($userspn_user_login, $userspn_user_password, $userspn_user_email);
        }
      } else {
        $user_id = get_user_by('email', $userspn_user_email)->ID;
      }
    } else {
      if (!username_exists($userspn_user_login)) {
        $user_id = wp_create_user($userspn_user_login, $userspn_user_password);
      } else {
        $user_id = get_user_by('login', $userspn_user_login)->ID;
      }
    }

    if ($user_id && !is_wp_error($user_id)) {
      wp_update_user(array_merge(['ID' => $user_id], $userspn_user_array));
    } else {
      // Store and log the actual error for debugging
      if (is_wp_error($user_id)) {
        self::$last_insert_error = $user_id;
        if (class_exists('USERSPN_Security')) {
          USERSPN_Security::log_security_event('wp_create_user_error', $user_id->get_error_message(), [
            'login' => $userspn_user_login,
            'email' => $userspn_user_email,
            'error_code' => $user_id->get_error_code(),
          ]);
        }
      }
      return false;
    }

    $user = new WP_User($user_id);
    if (!empty($userspn_user_role)) {
      foreach ($userspn_user_role as $new_role) {
        $user->add_role($new_role);
      }
    }

    if (!empty($userspn_array_usermeta)) {
      foreach ($userspn_array_usermeta as $userspn_usermeta) {
        foreach ($userspn_usermeta as $meta_key => $meta_value) {
          if ((!empty($meta_value) || !empty(get_user_meta($user_id, $meta_key, true))) && !is_null($meta_value)) {
            update_user_meta($user_id, $meta_key, $meta_value);
          }
        }
      }
    }

    return $user_id;
  }

  public function userspn_user_wp_login($login)
  {
    $user = get_user_by('login', $login);
    $user_id = $user->ID;
    $current_login_time = get_user_meta($user_id, 'userspn_user_current_login', true);

    if (!empty($current_login_time)) {
      update_user_meta($user_id, 'userspn_user_last_login', $current_login_time);
      update_user_meta($user_id, 'userspn_user_current_login', current_time('timestamp'));
    } else {
      update_user_meta($user_id, 'userspn_user_current_login', current_time('timestamp'));
      update_user_meta($user_id, 'userspn_user_last_login', current_time('timestamp'));
    }

    // Reset inactive warning flag on login so it can be sent again in a future inactivity period
    delete_user_meta($user_id, 'userspn_inactive_warning_sent');

    // Audit log: login success
    if (class_exists('USERSPN_Security')) {
      USERSPN_Security::log_audit_event('login_success', 'User logged in successfully', [
        'email' => $user->user_email,
      ], $user_id);
    }
  }

  public function userspn_profile_fields($user)
  {
    $user_id = ($user instanceof WP_User) ? $user->ID : 0;

    $userspn_profile_fields_nonce = [];
    $userspn_profile_fields_nonce['userspn_ajax_nopriv_nonce'] = [
      'id' => 'userspn_ajax_nopriv_nonce',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'nonce',
    ];

    if (get_option('userspn_user_register_fields_dashboard') == 'on') {
      $userspn_user_register_fields = self::userspn_user_register_get_fields([]);
      $userspn_field_groups = self::userspn_user_register_group_fields($userspn_user_register_fields);
      $userspn_show_section_titles = self::userspn_user_register_show_section_titles($userspn_field_groups);
      ?>
      <?php if (!empty($userspn_user_register_fields)): ?>
        <h3><?php esc_html_e('User management - PN Extra profile fields', 'userspn'); ?></h3>

        <?php $userspn_group_index = 0; ?>
        <?php foreach ($userspn_field_groups as $userspn_field_group): ?>
          <?php if ($userspn_show_section_titles): ?>
            <?php self::userspn_profile_fields_section_start($userspn_field_group, $userspn_group_index === 0); ?>
          <?php endif ?>

          <?php foreach ($userspn_field_group['fields'] as $profile_field): ?>
            <table class="form-table">
              <tr>
                <th>
                  <?php if (array_key_exists('label', $profile_field)): ?>
                    <label
                      for="<?php echo esc_attr($profile_field['id']); ?>"><?php echo esc_html($profile_field['label']); ?></label>
                  <?php endif ?>
                </th>
                <td>
                  <?php USERSPN_Forms::userspn_input_builder($profile_field, 'user', $user_id); ?>
                </td>
              </tr>
            </table>
          <?php endforeach ?>

          <?php if ($userspn_show_section_titles): ?>
            <?php self::userspn_profile_fields_section_end(); ?>
          <?php endif ?>
          <?php $userspn_group_index++; ?>
        <?php endforeach ?>

        <?php foreach ($userspn_profile_fields_nonce as $nonce_field): ?>
          <?php USERSPN_Forms::userspn_input_builder($nonce_field, 'user', $user_id); ?>
        <?php endforeach ?>
      <?php endif ?>
    <?php
    }

    if ($user_id && get_option('userspn_auto_login') == 'on' && current_user_can('administrator')) {
      ?>
      <h3><?php esc_html_e('Auto-login tool', 'userspn'); ?></h3>
      <p>
        <?php esc_html_e('This option will allow you to login the platform as the current user profile. This won´t work for administrator profiles, but any other contact all across the website.', 'userspn'); ?>
        <?php esc_html_e('As you login with a new account, you will lose access to yours, so it´s better if you open this link in a private window or other browser.', 'userspn'); ?>
      </p>
      <div class="userspn-text-align-center">
        <a class="userspn-btn userspn-btn-mini" target="_blank"
          href="<?php echo esc_url(self::userspn_link_magic($user_id, home_url())); ?>"><?php esc_html_e('Login as', 'userspn'); ?>
          <?php echo esc_html(self::userspn_user_get_name($user_id)); ?></a>
      </div>
      <?php
    }
  }

  public function userspn_link_magic($user_id, $base_url)
  {
    $user_info = get_userdata($user_id);
    if (!$user_info) {
      return $base_url;
    }

    $secret_token = get_user_meta($user_id, 'userspn_secret_token', true);
    if (empty($secret_token)) {
      // Users created before UsersPN (or imported) may not have a token yet.
      $secret_token = bin2hex(random_bytes(32));
      update_user_meta($user_id, 'userspn_secret_token', $secret_token);
    }

    // Signed, expiring link. A WordPress nonce cannot be used here: it is
    // bound to the administrator session that generated the link, so it
    // never verifies in the private/logged-out window where auto-login
    // links are meant to be opened. Links are also single-use: redeeming
    // one rotates the user's secret and invalidates every other
    // outstanding link for that user (see userspn_auto_login()).
    $ttl = (int) apply_filters('userspn_auto_login_link_ttl', 7 * DAY_IN_SECONDS, $user_id);
    $expires = time() + max(HOUR_IN_SECONDS, $ttl);
    $token = hash_hmac('sha256', $user_id . '|' . $expires, $secret_token);

    return add_query_arg(
      [
        'userspn_auto_login' => 1,
        'userspn_user_id' => $user_id,
        'userspn_expires' => $expires,
        'userspn_token' => $token,
      ],
      $base_url,
    );
  }

  public function userspn_auto_login()
  {
    if (!isset($_GET['userspn_auto_login']) || get_option('userspn_auto_login') !== 'on') {
      return;
    }

    $user_id = !empty($_GET['userspn_user_id']) ? absint(wp_unslash($_GET['userspn_user_id'])) : 0;
    $user = $user_id ? get_userdata($user_id) : false;
    $secret_token = $user_id ? get_user_meta($user_id, 'userspn_secret_token', true) : '';

    if (!$user || empty($secret_token) || user_can($user_id, 'administrator')) {
      return;
    }

    $valid = false;
    if (!empty($_GET['userspn_token']) && !empty($_GET['userspn_expires'])) {
      $expires = absint(wp_unslash($_GET['userspn_expires']));
      $token = sanitize_text_field(wp_unslash($_GET['userspn_token']));
      $expected = hash_hmac('sha256', $user_id . '|' . $expires, $secret_token);
      $valid = $expires >= time() && hash_equals($expected, $token);
    } elseif (!empty($_GET['userspn_secret_token']) && !empty($_GET['userspn_nonce'])) {
      // Legacy links only work with a nonce valid for the current session;
      // the raw long-lived secret alone is no longer enough.
      $valid = wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['userspn_nonce'])), 'userspn_nonce_action')
        && hash_equals($secret_token, sanitize_text_field(wp_unslash($_GET['userspn_secret_token'])));
    }

    if (!$valid) {
      return;
    }

    // Single use (1.1.158): every successful use of an auto-login
    // link rotates the user's secret, which invalidates the link
    // just used and every other outstanding link for that user,
    // including "Login as" links previously generated from the
    // admin. New links are minted against the fresh secret.
    update_user_meta($user_id, 'userspn_secret_token', bin2hex(openssl_random_pseudo_bytes(16)));

    wp_set_current_user($user_id, $user->user_login);
    wp_set_auth_cookie($user_id);
    do_action('wp_login', $user->user_login, $user);

    $request_uri = !empty($_SERVER['REQUEST_URI']) ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI'])) : home_url();
    wp_safe_redirect(strtok($request_uri, '?'));
    exit;
  }

  public function userspn_profile_fields_validation()
  {
    // Validation logic is now handled by userspn-profile-fields-validation.js
    // which is conditionally enqueued in class-userspn-common.php
  }

  public function userspn_add_auto_login_column($columns)
  {
    if (!current_user_can('administrator')) {
      return $columns;
    }
    $columns['userspn_auto_login'] = __('Auto-login', 'userspn');
    return $columns;
  }

  public function userspn_render_auto_login_column($output, $column_name, $user_id)
  {
    if ($column_name !== 'userspn_auto_login' || !current_user_can('administrator')) {
      return $output;
    }
    if (user_can($user_id, 'administrator')) {
      return '';
    }
    $url = self::userspn_link_magic($user_id, home_url());
    return '<a href="' . esc_url($url) . '" target="_blank" class="userspn-btn userspn-btn-mini userspn-btn-transparent">Login</a>';
  }

  /**
   * Add registration page column to users table
   */
  public function userspn_add_registration_page_column($columns)
  {
    if (!current_user_can('administrator')) {
      return $columns;
    }
    $columns['userspn_registration_page'] = __('Registration Page', 'userspn');
    return $columns;
  }

  /**
   * Render registration page column content
   */
  public function userspn_render_registration_page_column($output, $column_name, $user_id)
  {
    if ($column_name !== 'userspn_registration_page' || !current_user_can('administrator')) {
      return $output;
    }

    $registration_page = get_user_meta($user_id, 'userspn_registration_page', true);

    if (empty($registration_page)) {
      return '<span style="color: #999;">—</span>';
    }

    // Mostrar solo el path de la URL para ahorrar espacio
    $parsed_url = wp_parse_url($registration_page);
    $display_url = isset($parsed_url['path']) ? $parsed_url['path'] : '/';

    if (isset($parsed_url['query'])) {
      $display_url .= '?' . $parsed_url['query'];
    }

    return '<a href="' . esc_url($registration_page) . '" target="_blank" title="' . esc_attr($registration_page) . '" style="font-size: 12px;">' . esc_html($display_url) . '</a>';
  }

  /**
   * Make registration page column sortable
   */
  public function userspn_make_registration_page_sortable($columns)
  {
    $columns['userspn_registration_page'] = 'userspn_registration_page';
    return $columns;
  }

  /**
   * Handle sorting by registration page
   */
  public function userspn_sort_by_registration_page($query)
  {
    if (!is_admin() || !$query->is_main_query()) {
      return;
    }

    $orderby = $query->get('orderby');

    if ('userspn_registration_page' === $orderby) {
      $query->set('meta_key', 'userspn_registration_page');
      $query->set('orderby', 'meta_value');
    }
  }

  /**
   * Add filter dropdown for registration page in users list
   */
  public function userspn_add_registration_page_filter()
  {
    if (!is_admin() || !function_exists('get_current_screen')) {
      return;
    }

    $screen = get_current_screen();
    if (!$screen || $screen->id !== 'users') {
      return;
    }

    global $wpdb;

    // Obtener todas las páginas de registro únicas
    $registration_pages = $wpdb->get_col(
      "SELECT DISTINCT meta_value
       FROM {$wpdb->usermeta}
       WHERE meta_key = 'userspn_registration_page'
       AND meta_value != ''
       ORDER BY meta_value ASC"
    );

    if (empty($registration_pages)) {
      return;
    }

    $current_filter = isset($_GET['userspn_registration_page_filter']) ? sanitize_text_field(wp_unslash($_GET['userspn_registration_page_filter'])) : '';

    echo '<select name="userspn_registration_page_filter" aria-label="' . esc_attr__('Filter by registration page', 'userspn') . '" style="float: none; margin: 0 5px 0 0;">';
    echo '<option value="">' . esc_html__('All registration pages', 'userspn') . '</option>';

    foreach ($registration_pages as $page) {
      $parsed_url = wp_parse_url($page);
      $display_url = isset($parsed_url['path']) ? $parsed_url['path'] : $page;

      if (isset($parsed_url['query'])) {
        $display_url .= '?' . $parsed_url['query'];
      }

      $selected = selected($current_filter, $page, false);
      echo '<option value="' . esc_attr($page) . '" ' . esc_attr($selected) . '>' . esc_html($display_url) . '</option>';
    }

    echo '</select>';
  }

  /**
   * Filter users by registration page
   */
  public function userspn_filter_users_by_registration_page($query)
  {
    if (!is_admin() || !function_exists('get_current_screen')) {
      return;
    }

    $screen = get_current_screen();
    if (!$screen || $screen->id !== 'users') {
      return;
    }

    if (isset($_GET['userspn_registration_page_filter']) && !empty($_GET['userspn_registration_page_filter'])) {
      $registration_page = sanitize_text_field(wp_unslash($_GET['userspn_registration_page_filter']));

      $query->set('meta_key', 'userspn_registration_page');
      $query->set('meta_value', $registration_page);
      $query->set('meta_compare', '=');
    }
  }

  public function userspn_user_register($user_id)
  {
    // Hook callback (user_register), not an endpoint: the registration
    // request was already nonce-verified by its originating form; this
    // only records the sanitized registration page for the new user.
    update_user_meta($user_id, 'userspn_secret_token', bin2hex(openssl_random_pseudo_bytes(16)));
    update_user_meta($user_id, 'userspn_notifications', 'on');

    if (class_exists('Polylang')) {
      update_user_meta($user_id, 'userspn_lang', pll_current_language());
    }

    // Guardar la URL de la página de registro
    if (isset($_POST['userspn_registration_page']) && !empty($_POST['userspn_registration_page'])) {
      $registration_page = esc_url_raw(wp_unslash($_POST['userspn_registration_page']));
      update_user_meta($user_id, 'userspn_registration_page', $registration_page);
    } elseif (isset($_SERVER['HTTP_REFERER']) && !empty($_SERVER['HTTP_REFERER'])) {
      // Fallback: usar HTTP_REFERER si no viene el campo del formulario
      $registration_page = esc_url_raw(wp_unslash($_SERVER['HTTP_REFERER']));
      update_user_meta($user_id, 'userspn_registration_page', $registration_page);
    }

    // Guardar timestamp del registro
    update_user_meta($user_id, 'userspn_registration_date', current_time('timestamp'));

    // Audit log: user registered
    if (class_exists('USERSPN_Security')) {
      $user = get_userdata($user_id);
      USERSPN_Security::log_audit_event('user_registered', 'New user registered', [
        'email' => $user ? $user->user_email : '',
      ], $user_id);
    }
  }

  /**
   * Log email events to database
   * 
   * @param string $event_type Type of event (email_sent_success, email_send_failed, etc.)
   * @param int $user_id User ID (0 for system events)
   * @param string $message Log message
   * @param array $additional_data Additional data to store
   */
  private function userspn_log_email_event($event_type, $user_id, $message, $additional_data = [])
  {
    $logs = get_option('userspn_email_logs', []);

    $log_entry = [
      'timestamp' => current_time('timestamp'),
      'event_type' => $event_type,
      'user_id' => $user_id,
      'message' => $message,
      'additional_data' => $additional_data
    ];

    // Add to logs array (keep only last 1000 entries)
    $logs[] = $log_entry;
    if (count($logs) > 1000) {
      $logs = array_slice($logs, -1000);
    }

    update_option('userspn_email_logs', $logs, false);
  }

  /**
   * Get email logs with optional filtering
   * 
   * @param string $event_type Optional event type filter
   * @param int $limit Number of entries to return (default 50)
   * @return array Log entries
   */
  public function userspn_get_email_logs($event_type = '', $limit = 50)
  {
    $logs = get_option('userspn_email_logs', []);

    if (!empty($event_type)) {
      $logs = array_filter($logs, function ($log) use ($event_type) {
        return $log['event_type'] === $event_type;
      });
    }

    // Sort by timestamp (newest first) and limit
    usort($logs, function ($a, $b) {
      return $b['timestamp'] - $a['timestamp'];
    });

    return array_slice($logs, 0, $limit);
  }

  /**
   * Clear email logs
   */
  public function userspn_clear_email_logs()
  {
    delete_option('userspn_email_logs');
  }

  public function userspn_send_newsletter_email($user_id)
  {
    $user_info = get_userdata($user_id);

    if (!$user_info) {
      return false;
    }

    $user_roles = $user_info->roles;

    $is_newsletter_subscriber = in_array('userspn_newsletter_subscriber', $user_roles, true);

    if ($is_newsletter_subscriber) {
      $userspn_mailing = new USERSPN_Mailing();
      $userspn_emails_newsletter = $userspn_mailing->userspn_get_email_newsletter_welcome($user_id);

      if (class_exists('MAILPN') && !empty($userspn_emails_newsletter)) {
        foreach ($userspn_emails_newsletter as $mail_id) {
          do_shortcode('[mailpn-sender mailpn_type="newsletter_welcome" mailpn_user_to="' . $user_id . '" mailpn_subject="' . get_the_title($mail_id) . '" mailpn_id="' . $mail_id . '"]');
        }
        return true;
      }

      // Fallback: send a basic welcome email if MAILPN is not active or no templates found
      $user_info = get_userdata($user_id);
      if ($user_info && !empty($user_info->user_email)) {
        $subject = __('Welcome to our newsletter', 'userspn');
        $body = __('Hello', 'userspn') . ' ' . esc_html($user_info->user_email) . ".<br>" . __('You have been subscribed to our newsletter. Welcome aboard!', 'userspn');
        wp_mail($user_info->user_email, $subject, $body);
        return true;
      }
    }

    return false;
  }

  /**
   * One row of the profile field sections manager shown in the
   * settings field editor. With an empty section it renders the
   * blank row used to create a new section.
   */
  public static function userspn_profile_section_row($userspn_section = [])
  {
    $userspn_section_id = !empty($userspn_section['id']) ? $userspn_section['id'] : '';
    $userspn_section_label = !empty($userspn_section['label']) ? $userspn_section['label'] : '';
    $userspn_section_order = isset($userspn_section['order']) ? intval($userspn_section['order']) : '';
    $userspn_section_description = !empty($userspn_section['description']) ? $userspn_section['description'] : '';
    ?>
    <?php // Row order since 1.1.132 (Felix, from the phone): name, order,
    // description and the save/remove icon buttons LAST, in their own
    // right-aligned row under the description instead of sharing the
    // name/order line. The editor script only reads the fields by class
    // inside the row and clones this row for new sections, so the new
    // order needs no script change. The row margin grows from
    // userspn-mb-10 to userspn-mb-30 so section groups breathe; the
    // blank "new section" row uses this same builder, so the spacing
    // stays uniform across the list. ?>
    <div class="userspn-profile-section-row userspn-mb-30" data-userspn-section-id="<?php echo esc_attr($userspn_section_id); ?>">
      <div class="userspn-display-table userspn-width-100-percent">
        <div
          class="userspn-display-inline-table userspn-width-50-percent userspn-tablet-display-block userspn-tablet-width-100-percent userspn-vertical-align-top">
          <label class="userspn-display-block"><?php esc_html_e('Section name', 'userspn'); ?></label>
          <input type="text" class="userspn-input userspn-profile-section-name userspn-width-100-percent" aria-label="<?php esc_attr_e( 'Section name', 'userspn' ); ?>"
            value="<?php echo esc_attr($userspn_section_label); ?>"
            placeholder="<?php esc_attr_e('Section name', 'userspn'); ?>">
        </div>
        <div
          class="userspn-display-inline-table userspn-width-20-percent userspn-tablet-display-block userspn-tablet-width-100-percent userspn-vertical-align-top">
          <label class="userspn-display-block"><?php esc_html_e('Order', 'userspn'); ?></label>
          <input type="number" class="userspn-input userspn-profile-section-order userspn-width-100-percent" aria-label="<?php esc_attr_e( 'Order', 'userspn' ); ?>"
            value="<?php echo esc_attr($userspn_section_order); ?>" placeholder="10">
        </div>
      </div>
      <div class="userspn-mt-10">
        <label class="userspn-display-block"><?php esc_html_e('Description', 'userspn'); ?></label>
        <textarea class="userspn-input userspn-profile-section-description userspn-width-100-percent" rows="2" aria-label="<?php esc_attr_e( 'Description', 'userspn' ); ?>"
          placeholder="<?php esc_attr_e('Description', 'userspn'); ?>"><?php echo esc_textarea($userspn_section_description); ?></textarea>
      </div>
      <div class="userspn-mt-10 userspn-text-align-right">
        <a href="#" class="userspn-profile-section-btn-save userspn-tooltip"
          title="<?php esc_attr_e('Save section', 'userspn'); ?>"
          aria-label="<?php esc_attr_e('Save section', 'userspn'); ?>"><i
            class="material-icons-outlined userspn-cursor-pointer userspn-color-main-0" aria-hidden="true">save</i></a>
        <?php if (!empty($userspn_section_id)): ?>
          <a href="#" class="userspn-profile-section-btn-remove userspn-tooltip"
            title="<?php esc_attr_e('Remove section', 'userspn'); ?>"
            aria-label="<?php esc_attr_e('Remove section', 'userspn'); ?>"><i
              class="material-icons-outlined userspn-cursor-pointer" aria-hidden="true">delete</i></a>
        <?php endif ?>
      </div>
    </div>
    <?php
  }

  // userspn-deferred-field-editor-20261222: placeholder for the
  // settings page. The full editor below weighs ~290 KB of HTML
  // (sections manager, one editor per field and the "Current form"
  // viewer) and rendering it eagerly inside the settings page made
  // the page heavy enough that on a phone the load stalled when
  // expanding the "Extra fields in the user profile" subsection
  // (Felix, 2026-12-22). The settings page renders only this
  // placeholder; userspn-input-editor-builder.js fetches the real
  // editor (shortcode userspn-user-register-fields) through the
  // userspn_user_register_fields_load AJAX action the first time
  // the subsection is opened, showing the official Data loader
  // meanwhile. Every other use of the editor shortcode (post meta
  // editors) keeps rendering eagerly, exactly as before.
  public function userspn_user_register_fields_deferred($atts)
  {
    ob_start();
    ?>
    <div class="userspn-user-register-fields-deferred">
      <?php USERSPN_Data::userspn_loader(); ?>
    </div>
    <?php
    return ob_get_clean();
  }

  // userspn-viewer-save-first-20261222: the "Current form" viewer
  // content, shared by the eager render inside the editor
  // shortcode below and the userspn_user_register_fields_viewer
  // AJAX action. Since 1.1.135 the viewer button first saves the
  // editor's current configuration through the editor's own save
  // actions and then re-renders this HTML from what was just
  // stored, so the preview always shows every field exactly as
  // configured at click time (before, it rendered from whatever
  // was stored when the page or the deferred editor was built,
  // and unsaved edits never appeared). Same fields source the
  // shortcode itself uses: the stored option for the 'option'
  // form type, the post meta for the post surfaces.
  public static function userspn_user_register_fields_viewer_html($userspn_form_type = 'option', $userspn_meta = 'userspn_forum_form_fields', $post_id = 0)
  {
    $userspn_user_register_fields = ($userspn_form_type == 'option') ? get_option('userspn_user_register_fields') : get_post_meta($post_id, $userspn_meta, true);

    ob_start();
    if (!empty($userspn_user_register_fields)) {
      $userspn_viewer_groups = self::userspn_user_register_group_fields($userspn_user_register_fields);
      $userspn_viewer_show_titles = self::userspn_user_register_show_section_titles($userspn_viewer_groups);
      $userspn_viewer_group_index = 0;
      foreach ($userspn_viewer_groups as $userspn_viewer_group) {
        if ($userspn_viewer_show_titles) {
          self::userspn_profile_fields_section_start($userspn_viewer_group, $userspn_viewer_group_index === 0);
        }
        foreach ($userspn_viewer_group['fields'] as $userspn_user_register_field) {
          USERSPN_Forms::userspn_input_wrapper_builder($userspn_user_register_field, 'user', 0, 0, 'full');
        }
        if ($userspn_viewer_show_titles) {
          self::userspn_profile_fields_section_end();
        }
        $userspn_viewer_group_index++;
      }
    } else {
      ?>
      <p class="userspn-user-register-fields-empty">
        <?php esc_html_e('You have not registered any field yet', 'userspn'); ?>
      </p>
      <?php
    }
    return ob_get_clean();
  }

  public function userspn_user_register_fields($atts)
  {
    // echo do_shortcode('[userspn-user-register-fields]');
    $atts = shortcode_atts([
      'userspn_form_type' => 'option',
      'userspn_meta' => 'userspn_forum_form_fields',
      'post_id' => 0,
    ], $atts);
    $userspn_form_type = $atts['userspn_form_type'];
    $userspn_meta = $atts['userspn_meta'];

    $post_id = get_the_ID();
    $userspn_user_register_fields = ($userspn_form_type == 'option') ? get_option('userspn_user_register_fields') : get_post_meta($post_id, $userspn_meta, true);

    ob_start();
    ?>
    <div class="userspn-user-register-fields-wrapper" data-userspn-form-type="<?php echo esc_attr($userspn_form_type); ?>"
      data-userspn-meta="<?php echo esc_attr($userspn_meta); ?>">
      <div
        class="userspn-display-inline-table <?php echo ($userspn_form_type == 'option') ? 'userspn-width-100-percent' : 'userspn-width-50-percent'; ?>  userspn-tablet-display-block userspn-tablet-width-100-percent">
        <?php if ($userspn_form_type == 'option'): ?>
          <div class="userspn-user-register-field-sections userspn-mb-50">
            <h4><?php esc_html_e('Profile field sections', 'userspn'); ?></h4>
            <p><?php esc_html_e('Group the extra profile fields into sections. Create a section here, then choose it in the "Section" selector of each field. Fields without a section are shown in the default "General" section.', 'userspn'); ?></p>

            <div class="userspn-profile-sections-list">
              <?php foreach (self::userspn_user_register_get_sections() as $userspn_profile_section): ?>
                <?php self::userspn_profile_section_row($userspn_profile_section); ?>
              <?php endforeach ?>
              <?php self::userspn_profile_section_row([]); ?>
            </div>
          </div>
        <?php endif ?>

        <div class="userspn-user-register-fields-edition userspn-mb-50">
          <?php if (!empty($userspn_user_register_fields)): ?>
            <?php foreach ($userspn_user_register_fields as $userspn_user_register_field): ?>
              <?php USERSPN_Forms::userspn_input_editor_builder($userspn_user_register_field); ?>
            <?php endforeach ?>
          <?php endif ?>
        </div>

        <div class="userspn-text-align-right">
          <div class="userspn-display-table userspn-width-100-percent">
            <div
              class="userspn-display-inline-table userspn-width-50-percent userspn-tablet-display-block userspn-tablet-width-100-percent userspn-text-align-center">
              <a href="#" class="userspn-popup-open userspn-user-register-fields-viewer-open"
                data-userspn-popup-id="userspn-user-register-fields-viewer"><?php esc_html_e('Current form', 'userspn'); ?></a>
            </div>
            <div
              class="userspn-display-inline-table userspn-width-50-percent userspn-tablet-display-block userspn-tablet-width-100-percent userspn-text-align-center">
              <a href="#" class="userspn-btn userspn-input-editor-builder-btn-add userspn-pl-50 userspn-pr-50"
                data-userspn-meta="<?php echo esc_attr($userspn_meta); ?>"><?php esc_html_e('Add new field', 'userspn'); ?></a>
            </div>
          </div>
        </div>
      </div>

      <div id="userspn-user-register-fields-viewer" class="userspn-popup userspn-popup-size-medium userspn-display-none-soft" role="dialog" aria-modal="true">
        <div class="userspn-popup-content userspn-user-register-fields">
          <?php // userspn-viewer-save-first-20261222: rendered through the shared helper the AJAX viewer action uses; the eager copy only remains as the no-JS/first-paint fallback, the button always re-renders it fresh after saving. ?>
          <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The viewer helper returns internally built HTML; every dynamic value is escaped while it is built.
          echo self::userspn_user_register_fields_viewer_html($userspn_form_type, $userspn_meta, $post_id); ?>
        </div>
      </div>
    </div>
    <?php
    $userspn_return_string = ob_get_contents();
    ob_end_clean();
    return $userspn_return_string;
  }

  /**
   * Profile field sections.
   *
   * The extra profile fields stored in the option
   * userspn_user_register_fields can be grouped into sections.
   * Sections are stored in the option
   * userspn_user_register_field_sections as a keyed array:
   *   section_id => ['id' => section_id, 'label' => 'Name', 'order' => 10,
   *                  'description' => 'Optional text shown under the title']
   * The description key exists since 1.1.128; sections stored before
   * simply have no description and read back with an empty one.
   * Every field config can carry a 'section' key with a section id.
   * Fields without a valid section belong to the built-in default
   * section (id "general"), so installations with fields defined
   * before sections existed keep working untouched: normalization
   * happens at read time and is fully idempotent, no stored field
   * or user meta is rewritten by the upgrade.
   */

  public static function userspn_user_register_default_section_id()
  {
    return 'general';
  }

  public static function userspn_user_register_default_section()
  {
    return [
      'id' => self::userspn_user_register_default_section_id(),
      'label' => __('General', 'userspn'),
      'order' => 0,
      // The default section is built in code, so its description is
      // never editable in the sections manager; it stays empty.
      'description' => '',
    ];
  }

  /**
   * Sections defined by the admin, keyed by section id and sorted
   * by their order (then by definition order). The default section
   * is not part of this list.
   */
  public static function userspn_user_register_get_sections()
  {
    $userspn_sections = get_option('userspn_user_register_field_sections', []);
    if (!is_array($userspn_sections)) {
      $userspn_sections = [];
    }

    $userspn_normalized = [];
    $userspn_sequence = 0;
    foreach ($userspn_sections as $userspn_section_key => $userspn_section) {
      if (!is_array($userspn_section)) {
        continue;
      }
      $userspn_section_id = !empty($userspn_section['id']) ? sanitize_key($userspn_section['id']) : sanitize_key($userspn_section_key);
      if (empty($userspn_section_id) || $userspn_section_id === self::userspn_user_register_default_section_id()) {
        continue;
      }
      $userspn_normalized[$userspn_section_id] = [
        'id' => $userspn_section_id,
        'label' => !empty($userspn_section['label']) ? sanitize_text_field($userspn_section['label']) : $userspn_section_id,
        'order' => isset($userspn_section['order']) ? intval($userspn_section['order']) : 10,
        'description' => !empty($userspn_section['description']) ? sanitize_textarea_field($userspn_section['description']) : '',
        '_sequence' => $userspn_sequence++,
      ];
    }

    uasort($userspn_normalized, function ($a, $b) {
      if ($a['order'] === $b['order']) {
        return $a['_sequence'] < $b['_sequence'] ? -1 : 1;
      }
      return $a['order'] < $b['order'] ? -1 : 1;
    });

    foreach ($userspn_normalized as $userspn_section_id => $userspn_section) {
      unset($userspn_normalized[$userspn_section_id]['_sequence']);
    }

    return $userspn_normalized;
  }

  /**
   * Every section in display order: the default section first,
   * then the admin defined sections. Keyed by section id.
   */
  public static function userspn_user_register_get_all_sections()
  {
    $userspn_all_sections = [self::userspn_user_register_default_section_id() => self::userspn_user_register_default_section()];
    foreach (self::userspn_user_register_get_sections() as $userspn_section_id => $userspn_section) {
      $userspn_all_sections[$userspn_section_id] = $userspn_section;
    }
    return $userspn_all_sections;
  }

  /**
   * Resolve any value to a valid section id. Unknown, empty or
   * removed sections fall back to the default section.
   */
  public static function userspn_user_register_normalize_section_id($userspn_section_id)
  {
    $userspn_section_id = is_string($userspn_section_id) ? sanitize_key($userspn_section_id) : '';
    if (empty($userspn_section_id) || $userspn_section_id === self::userspn_user_register_default_section_id()) {
      return self::userspn_user_register_default_section_id();
    }
    $userspn_sections = self::userspn_user_register_get_sections();
    return isset($userspn_sections[$userspn_section_id]) ? $userspn_section_id : self::userspn_user_register_default_section_id();
  }

  /**
   * Group a list of field configs by section. Returns a sequential
   * list of groups in display order:
   *   ['id' => section_id, 'label' => 'Name', 'order' => 10, 'fields' => [field, ...]]
   * Groups without fields are omitted.
   */
  public static function userspn_user_register_group_fields($userspn_fields)
  {
    $userspn_groups = [];
    foreach (self::userspn_user_register_get_all_sections() as $userspn_section_id => $userspn_section) {
      $userspn_groups[$userspn_section_id] = $userspn_section + ['fields' => []];
    }

    if (is_array($userspn_fields)) {
      foreach ($userspn_fields as $userspn_field) {
        if (!is_array($userspn_field) || empty($userspn_field['id'])) {
          continue;
        }
        $userspn_section_id = self::userspn_user_register_normalize_section_id(isset($userspn_field['section']) ? $userspn_field['section'] : '');
        $userspn_groups[$userspn_section_id]['fields'][] = $userspn_field;
      }
    }

    return array_values(array_filter($userspn_groups, function ($userspn_group) {
      return !empty($userspn_group['fields']);
    }));
  }

  /**
   * Whether grouped fields should be rendered with section titles:
   * only when there is more than one group, or the single group is
   * not the default section. Installations that never defined a
   * section keep the previous flat rendering.
   */
  public static function userspn_user_register_show_section_titles($userspn_groups)
  {
    if (!is_array($userspn_groups) || empty($userspn_groups)) {
      return false;
    }
    if (count($userspn_groups) > 1) {
      return true;
    }
    return $userspn_groups[0]['id'] !== self::userspn_user_register_default_section_id();
  }

  /**
   * Opening markup of one collapsible profile field section group.
   * Since 1.1.123 it uses the plugin's own toggle component — the
   * one the settings pages and the field editor already use: a
   * .userspn-toggle-wrapper holding an a.userspn-toggle header
   * (section label plus the add/clear material icon) and a sibling
   * .userspn-toggle-content body, driven by the delegated click
   * handler for .userspn-toggle in userspn-forms.js, exactly like
   * the 'section' start/end markers of USERSPN_Forms. (1.1.121
   * shipped a bespoke button/chevron pattern with its own CSS and
   * handler; it was replaced so only one toggle system exists.)
   * A collapsed section only carries the userspn-display-none-soft
   * class: collapsing is purely presentational, the fields stay in
   * the DOM and stay enabled, so every form keeps submitting and
   * saving all of them exactly as before — the same guarantee every
   * other toggle of the plugin relies on. The first section starts
   * open (icon 'clear', no hiding class) and the rest closed (icon
   * 'add'), matching the initial state the official handler expects.
   * The default "general" section is rendered through this helper
   * too, like any other section. Used by every surface that renders
   * the fields grouped by section: the profile edit form (profile
   * popup and profile shortcode), the registration form, the
   * wp-admin user profile and the settings form viewer.
   */
  public static function userspn_profile_fields_section_start($userspn_group, $userspn_expanded)
  {
    ?>
    <div class="userspn-toggle-wrapper userspn-section-wrapper userspn-position-relative userspn-mb-10" data-userspn-section="<?php echo esc_attr($userspn_group['id']); ?>">

      <a href="#" class="userspn-toggle userspn-width-100-percent userspn-text-decoration-none">
        <div class="userspn-display-table userspn-width-100-percent userspn-mb-20">
          <div class="userspn-display-inline-table userspn-width-90-percent">
            <label class="userspn-cursor-pointer userspn-mb-20 userspn-color-main-0"><?php echo esc_html($userspn_group['label']); ?></label>
            <?php if (!empty($userspn_group['description'])): ?>
              <span class="userspn-display-block userspn-font-size-14"><?php echo esc_html($userspn_group['description']); ?></span>
            <?php endif ?>
          </div>
          <div class="userspn-display-inline-table userspn-width-10-percent userspn-text-align-right">
            <i class="material-icons-outlined userspn-cursor-pointer userspn-color-main-0"><?php echo $userspn_expanded ? 'clear' : 'add'; ?></i>
          </div>
        </div>
      </a>

      <div class="userspn-content userspn-pl-10 userspn-toggle-content userspn-mb-20<?php echo $userspn_expanded ? '' : ' userspn-display-none-soft'; ?>">
    <?php
  }

  /**
   * Closing markup for userspn_profile_fields_section_start().
   */
  public static function userspn_profile_fields_section_end()
  {
    ?>
      </div>
    </div>
    <?php
  }

  /**
   * Public API for the other PN suite plugins (for example the
   * PN Customers Manager chatbot): the full extra profile field
   * structure grouped by sections.
   *
   * Returns a sequential list of every section in display order,
   * including sections that hold no fields yet. Each section is:
   *   ['id' => string, 'label' => string, 'order' => int,
   *    'description' => string (empty when the section has none),
   *    'fields' => [field config, ...]]
   * Each field config is the full field array also returned by
   * userspn_user_register_get_fields(): 'id' is the user meta key,
   * 'label' the field label, 'input' the input kind ('input',
   * 'select' or 'textarea'), 'type' the input subtype when defined,
   * 'required' whether the field is required, and 'section',
   * 'section_label' and 'section_order' always describe the section
   * the field belongs to.
   *
   * The result can be filtered with the
   * 'userspn_register_field_sections' filter. There is also a
   * global userspn_get_profile_field_sections() wrapper function.
   */
  public static function userspn_user_register_get_field_sections()
  {
    $userspn_sections = [];
    foreach (self::userspn_user_register_get_all_sections() as $userspn_section_id => $userspn_section) {
      $userspn_sections[$userspn_section_id] = $userspn_section + ['fields' => []];
    }

    foreach (self::userspn_user_register_get_fields([]) as $userspn_field) {
      if (!is_array($userspn_field) || empty($userspn_field['id'])) {
        continue;
      }
      $userspn_section_id = self::userspn_user_register_normalize_section_id(isset($userspn_field['section']) ? $userspn_field['section'] : '');
      $userspn_sections[$userspn_section_id]['fields'][] = $userspn_field;
    }

    return apply_filters('userspn_register_field_sections', array_values($userspn_sections));
  }

  // Static since 1.1.115: this method never uses $this, and the
  // static userspn_user_register_get_field_sections() API calls it
  // with self::. Declared as an instance method it threw an Error
  // on PHP 8 for every static caller (it broke the PN Customers
  // Manager chatbot node popup). Existing instance calls
  // ($obj->userspn_user_register_get_fields()) keep working.
  public static function userspn_user_register_get_fields($base_fields)
  {
    $userspn_user_register_base_fields = [];

    if (get_option('userspn_user_name') == 'on') {
      $userspn_user_register_base_fields['first_name'] = [
        'id' => 'first_name',
        'class' => 'userspn-input userspn-width-100-percent',
        'input' => 'input',
        'type' => 'text',
        'required' => (get_option('userspn_user_name_compulsory')) ? true : false,
        'label' => __('Name', 'userspn'),
        'placeholder' => __('Name', 'userspn'),
      ];
      $userspn_user_register_base_fields['last_name'] = [
        'id' => 'last_name',
        'class' => 'userspn-input userspn-width-100-percent',
        'input' => 'input',
        'type' => 'text',
        'required' => (get_option('userspn_user_surname_compulsory')) ? true : false,
        'label' => __('Surname', 'userspn'),
        'placeholder' => __('Surname', 'userspn'),
      ];
    }

    $userspn_user_register_fields_filtered = apply_filters('userspn_register_fields', $base_fields);
    $userspn_user_option_register_fields = !empty(get_option('userspn_user_register_fields')) ? get_option('userspn_user_register_fields') : [];

    // Merge fields but avoid duplicates by using array keys
    $userspn_user_register_fields = $userspn_user_register_base_fields;

    // Add filtered fields, but skip if they already exist
    if (!empty($userspn_user_register_fields_filtered)) {
      foreach ($userspn_user_register_fields_filtered as $key => $field) {
        if (!array_key_exists($key, $userspn_user_register_fields)) {
          $userspn_user_register_fields[$key] = $field;
        }
      }
    }

    // Add option fields, but skip if they already exist
    if (!empty($userspn_user_option_register_fields)) {
      foreach ($userspn_user_option_register_fields as $key => $field) {
        if (!array_key_exists($key, $userspn_user_register_fields)) {
          $userspn_user_register_fields[$key] = $field;
        }
      }
    }

    // Profile field sections: normalize the section of every field,
    // so consumers always find the 'section', 'section_label' and
    // 'section_order' keys. Fields defined before sections existed
    // (or pointing to a removed section) fall back to the default
    // "General" section without rewriting any stored data.
    $userspn_all_sections = self::userspn_user_register_get_all_sections();
    foreach ($userspn_user_register_fields as $userspn_field_key => $userspn_field) {
      if (!is_array($userspn_field)) {
        continue;
      }
      $userspn_section_id = self::userspn_user_register_normalize_section_id(isset($userspn_field['section']) ? $userspn_field['section'] : '');
      $userspn_user_register_fields[$userspn_field_key]['section'] = $userspn_section_id;
      $userspn_user_register_fields[$userspn_field_key]['section_label'] = $userspn_all_sections[$userspn_section_id]['label'];
      $userspn_user_register_fields[$userspn_field_key]['section_order'] = $userspn_all_sections[$userspn_section_id]['order'];
    }

    return $userspn_user_register_fields;
  }

  public function userspn_profile($atts = [])
  {
    // echo do_shortcode('[userspn-profile]');
    // Extract shortcode attributes
    $a = shortcode_atts([
      'inline' => 'false',
    ], $atts);

    $is_inline = ($a['inline'] === 'true' || $a['inline'] === '1' || $a['inline'] === true);

    // Mark that the shortcode has been used on the page
    if (!isset($GLOBALS['userspn_profile_shortcode_used'])) {
      $GLOBALS['userspn_profile_shortcode_used'] = true;
    }

    $user_id = get_current_user_id();
    $functions_attachment = new USERSPN_Functions_Attachment();

    ob_start();
    ?>
    <?php if (!is_admin()): ?>
      <?php
        $userspn_profile_style = '';
        $userspn_position_type = get_option('userspn_bubble_position_type', 'default');
        if ($userspn_position_type === 'custom') {
          $bx = intval(get_option('userspn_bubble_position_x', 0));
          $by = intval(get_option('userspn_bubble_position_y', 0));
          if ($bx || $by) {
            $userspn_profile_style = 'left:' . $bx . 'px;top:' . $by . 'px;right:auto;';
          }
        }
      ?>
      <div
        style="<?php echo esc_attr($userspn_profile_style); ?>"
        class="userspn-profile<?php echo $is_inline ? ' userspn-profile-inline' : ''; ?> userspn-max-width-700 userspn-margin-auto">
        <?php if (is_user_logged_in()): ?>
          <?php if ($is_inline): ?>
            <div class="userspn-profile-wrapper" data-user-id="<?php echo esc_attr($user_id); ?>">
              <div class="userspn-tabs-wrapper">
                <div class="userspn-tabs">
                  <div class="userspn-tab-links active" data-userspn-id="userspn-tab-edit">
                    <?php esc_html_e('Profile', 'userspn'); ?>
                  </div>

                  <?php if (get_option('userspn_user_image') == 'on'): ?>
                    <div class="userspn-tab-links" data-userspn-id="userspn-tab-image"><?php esc_html_e('Image', 'userspn'); ?>
                    </div>
                  <?php endif ?>

                  <?php if (get_option('userspn_user_notifications') == 'on'): ?>
                    <div class="userspn-tab-links" data-userspn-id="userspn-tab-notifications">
                        <?php esc_html_e('Notifications', 'userspn'); ?>
                      </div>
                  <?php endif ?>

                  <?php if ($functions_attachment->userspn_user_files_allowed($user_id)): ?>
                    <div class="userspn-tab-links" data-userspn-id="userspn-tab-files"><?php esc_html_e('Files', 'userspn'); ?>
                    </div>
                  <?php endif ?>

                  <?php if (get_option('userspn_woocommerce_tab') == 'on' && class_exists('WooCommerce')): ?>
                    <div class="userspn-tab-links" data-userspn-id="userspn-tab-woocommerce">
                      <?php esc_html_e('Purchases', 'userspn'); ?>
                    </div>
                  <?php endif ?>

                  <?php if (get_option('userspn_user_advanced') == 'on'): ?>
                    <div class="userspn-tab-links" data-userspn-id="userspn-tab-advanced">
                      <?php esc_html_e('Advanced', 'userspn'); ?>
                    </div>
                  <?php endif ?>
                </div>

                <div id="userspn-tab-edit" class="userspn-tab-content">
                  <?php echo do_shortcode('[userspn-profile-edit]'); ?>
                </div>

                <?php if (get_option('userspn_user_image') == 'on'): ?>
                  <div id="userspn-tab-image" class="userspn-tab-content userspn-display-none">
                    <?php echo do_shortcode('[userspn-profile-image]'); ?>
                  </div>
                <?php endif ?>

                <?php if (get_option('userspn_user_notifications') == 'on'): ?>
                    <div id="userspn-tab-notifications" class="userspn-tab-content userspn-display-none">
                      <?php echo do_shortcode('[userspn-notifications]'); ?>
                    </div>
                <?php endif ?>

                <?php if ($functions_attachment->userspn_user_files_allowed($user_id)): ?>
                  <div id="userspn-tab-files" class="userspn-tab-content userspn-display-none">
                    <?php echo do_shortcode('[userspn-user-files]'); ?>
                  </div>
                <?php endif ?>

                <?php if (get_option('userspn_woocommerce_tab') == 'on' && class_exists('WooCommerce')): ?>
                  <div id="userspn-tab-woocommerce" class="userspn-tab-content userspn-display-none">
                    <?php self::userspn_render_wc_tab(); ?>
                  </div>
                <?php endif ?>

                <?php if (get_option('userspn_user_advanced') == 'on'): ?>
                  <div id="userspn-tab-advanced" class="userspn-tab-content userspn-display-none">
                    <div class="userspn-display-table userspn-width-100-percent userspn-mt-30 userspn-mb-30 userspn-p-10">
                      <div class="userspn-display-inline-table userspn-width-100-percent">
                        <div class="userspn-toggle-wrapper userspn-position-relative userspn-mb-10">
                          <a href="#" class="userspn-toggle userspn-width-100-percent userspn-text-decoration-none">
                            <div class="userspn-display-table userspn-width-100-percent">
                              <div class="userspn-display-inline-table userspn-width-80-percent userspn-vertical-align-middle">
                                <label class="userspn-display-block"><?php esc_html_e('Disconnect account', 'userspn'); ?></label>
                              </div>

                              <div
                                class="userspn-display-inline-table userspn-width-10-percent userspn-vertical-align-middle userspn-text-align-right">
                                <i
                                  class="material-icons-outlined userspn-cursor-pointer userspn-vertical-align-middle userspn-color-main-0">add</i>
                              </div>
                            </div>
                          </a>

                          <div class="userspn-toggle-content userspn-display-none-soft">
                            <small><?php esc_html_e('Disconnect your user from the system. You will need to log in again.', 'userspn'); ?></small>
                          </div>
                        </div>
                      </div>

                      <div class="userspn-display-inline-table userspn-width-100-percent userspn-text-align-right">
                        <a href="<?php echo esc_url(wp_logout_url(get_permalink())); ?>"
                          class="userspn-btn userspn-btn-transparent userspn-btn-mini"><?php esc_html_e('Log out', 'userspn'); ?></a>
                      </div>
                    </div>

                    <?php if (get_option('userspn_user_change_password') == 'on'): ?>
                      <?php echo do_shortcode('[userspn-user-change-password-btn]'); ?>
                    <?php endif ?>

                    <?php if (get_option('userspn_user_remove') == 'on'): ?>
                      <?php echo do_shortcode('[userspn-user-remove-form]'); ?>
                    <?php endif ?>
                  </div>
                <?php endif ?>
              </div>
            </div>
          <?php else: ?>
            <a href="#"
              class="userspn-text-align-right userspn-profile-popup-btn<?php echo (get_option('userspn_disabled') == 'on') ? ' userspn-display-none-soft' : ''; ?>"><?php echo do_shortcode('[userspn-get-avatar user_id="' . $user_id . '" size="50"]'); ?></a>

            <div id="userspn-profile-popup" class="userspn-popup userspn-popup-size-medium userspn-display-none-soft" role="dialog" aria-modal="true">
              <div class="userspn-popup-content">
                <div class="userspn-profile-wrapper" data-user-id="<?php echo esc_attr($user_id); ?>">
                  <div class="userspn-tabs-wrapper">
                    <div class="userspn-tabs">
                      <div class="userspn-tab-links active" data-userspn-id="userspn-tab-edit">
                        <?php esc_html_e('Profile', 'userspn'); ?>
                      </div>

                      <?php if (get_option('userspn_user_image') == 'on'): ?>
                        <div class="userspn-tab-links" data-userspn-id="userspn-tab-image"><?php esc_html_e('Image', 'userspn'); ?>
                        </div>
                      <?php endif ?>

                      <?php if (get_option('userspn_user_notifications') == 'on'): ?>
                          <div class="userspn-tab-links" data-userspn-id="userspn-tab-notifications">
                            <?php esc_html_e('Notifications', 'userspn'); ?>
                          </div>
                      <?php endif ?>

                      <?php if ($functions_attachment->userspn_user_files_allowed($user_id)): ?>
                        <div class="userspn-tab-links" data-userspn-id="userspn-tab-files"><?php esc_html_e('Files', 'userspn'); ?>
                        </div>
                      <?php endif ?>

                      <?php if (get_option('userspn_woocommerce_tab') == 'on' && class_exists('WooCommerce')): ?>
                        <div class="userspn-tab-links" data-userspn-id="userspn-tab-woocommerce">
                          <?php esc_html_e('Purchases', 'userspn'); ?>
                        </div>
                      <?php endif ?>

                      <?php if (get_option('userspn_user_advanced') == 'on'): ?>
                        <div class="userspn-tab-links" data-userspn-id="userspn-tab-advanced">
                          <?php esc_html_e('Advanced', 'userspn'); ?>
                        </div>
                      <?php endif ?>
                    </div>

                    <div id="userspn-tab-edit" class="userspn-tab-content">
                      <?php echo do_shortcode('[userspn-profile-edit]'); ?>
                    </div>

                    <?php if (get_option('userspn_user_image') == 'on'): ?>
                      <div id="userspn-tab-image" class="userspn-tab-content userspn-display-none">
                        <?php echo do_shortcode('[userspn-profile-image]'); ?>
                      </div>
                    <?php endif ?>

                    <?php if (get_option('userspn_user_notifications') == 'on'): ?>
                        <div id="userspn-tab-notifications" class="userspn-tab-content userspn-display-none">
                          <?php echo do_shortcode('[userspn-notifications]'); ?>
                        </div>
                    <?php endif ?>

                    <?php if ($functions_attachment->userspn_user_files_allowed($user_id)): ?>
                      <div id="userspn-tab-files" class="userspn-tab-content userspn-display-none">
                        <?php echo do_shortcode('[userspn-user-files]'); ?>
                      </div>
                    <?php endif ?>

                    <?php if (get_option('userspn_woocommerce_tab') == 'on' && class_exists('WooCommerce')): ?>
                      <div id="userspn-tab-woocommerce" class="userspn-tab-content userspn-display-none">
                        <?php self::userspn_render_wc_tab(); ?>
                      </div>
                    <?php endif ?>

                    <?php if (get_option('userspn_user_advanced') == 'on'): ?>
                      <div id="userspn-tab-advanced" class="userspn-tab-content userspn-display-none">
                        <div class="userspn-display-table userspn-width-100-percent userspn-mt-30 userspn-mb-30 userspn-p-10">
                          <div class="userspn-display-inline-table userspn-width-100-percent">
                            <div class="userspn-toggle-wrapper userspn-position-relative userspn-mb-10">
                              <a href="#" class="userspn-toggle userspn-width-100-percent userspn-text-decoration-none">
                                <div class="userspn-display-table userspn-width-100-percent">
                                  <div class="userspn-display-inline-table userspn-width-80-percent userspn-vertical-align-middle">
                                    <label
                                      class="userspn-display-block"><?php esc_html_e('Disconnect account', 'userspn'); ?></label>
                                  </div>

                                  <div
                                    class="userspn-display-inline-table userspn-width-10-percent userspn-vertical-align-middle userspn-text-align-right">
                                    <i
                                      class="material-icons-outlined userspn-cursor-pointer userspn-vertical-align-middle userspn-color-main-0">add</i>
                                  </div>
                                </div>
                              </a>

                              <div class="userspn-toggle-content userspn-display-none-soft">
                                <small><?php esc_html_e('Disconnect your user from the system. You will need to log in again.', 'userspn'); ?></small>
                              </div>
                            </div>
                          </div>

                          <div class="userspn-display-inline-table userspn-width-100-percent userspn-text-align-right">
                            <a href="<?php echo esc_url(wp_logout_url(get_permalink())); ?>"
                              class="userspn-btn userspn-btn-transparent userspn-btn-mini"><?php esc_html_e('Log out', 'userspn'); ?></a>
                          </div>
                        </div>

                        <?php if (get_option('userspn_user_change_password') == 'on'): ?>
                          <?php echo do_shortcode('[userspn-user-change-password-btn]'); ?>
                        <?php endif ?>

                        <?php if (get_option('userspn_user_remove') == 'on'): ?>
                          <?php echo do_shortcode('[userspn-user-remove-form]'); ?>
                        <?php endif ?>
                      </div>
                    <?php endif ?>
                  </div>
                </div>
              </div>
            </div>
          <?php endif ?>
        <?php else: ?>
          <?php
            $userspn_redirect_active = get_option('userspn_profile_redirect_page') === 'on';
            $userspn_redirect_url = '#';
            if ($userspn_redirect_active) {
              $redirect_page_id = get_option('userspn_profile_redirect_page_id');
              if (!empty($redirect_page_id)) {
                $userspn_redirect_url = get_permalink($redirect_page_id);
              }
              if (empty($userspn_redirect_url)) {
                $userspn_redirect_url = '#';
                $userspn_redirect_active = false;
              }
            }
          ?>
          <?php if (!$is_inline): ?>
            <?php if (get_option('userspn_image_custom') == 'on'): ?>
              <?php $custom_ids = get_option('userspn_image_custom_ids'); ?>

              <?php if (!empty($custom_ids)): ?>
                <?php $custom_ids = explode(',', $custom_ids); ?>
                <a href="<?php echo esc_url($userspn_redirect_url); ?>"
                  class="userspn-profile-popup-btn userspn-tooltip-left<?php echo (get_option('userspn_disabled') == 'on') ? ' userspn-display-none-soft' : ''; ?>"
                  title="<?php esc_html_e('Your profile', 'userspn'); ?>"><?php echo wp_get_attachment_image($custom_ids[array_rand($custom_ids)], [50, 50], false, ['class' => 'userspn-border-radius-50-percent userspn-m-10 userspn-display-block']); ?></a>
              <?php else: ?>
                <a href="<?php echo esc_url($userspn_redirect_url); ?>"
                  class="userspn-profile-popup-btn userspn-tooltip-left<?php echo (get_option('userspn_disabled') == 'on') ? ' userspn-display-none-soft' : ''; ?>"
                  title="<?php esc_html_e('Your profile', 'userspn'); ?>"><i
                    class="material-icons-outlined userspn-profile-icon userspn-color-main-0 userspn-vertical-align-middle userspn-font-size-50">account_circle</i></a>
              <?php endif ?>
            <?php else: ?>
              <a href="<?php echo esc_url($userspn_redirect_url); ?>"
                class="userspn-profile-popup-btn userspn-tooltip-left<?php echo (get_option('userspn_disabled') == 'on') ? ' userspn-display-none-soft' : ''; ?>"
                aria-label="<?php esc_html_e('Your profile link button', 'userspn'); ?>"
                title="<?php esc_html_e('Your profile', 'userspn'); ?>"><i
                  class="material-icons-outlined userspn-profile-icon userspn-color-main-0 userspn-vertical-align-middle userspn-font-size-50">account_circle</i></a>
            <?php endif ?>
          <?php endif ?>

          <?php if ($is_inline): ?>
            <div class="userspn-profile-wrapper">
              <div class="userspn-tabs-wrapper">
                <div class="userspn-tabs">
                  <div class="userspn-tab-links active" data-userspn-id="userspn-tab-login">
                    <?php esc_html_e('Login', 'userspn'); ?>
                  </div>

                  <?php if (get_option('userspn_user_register') == 'on'): ?>
                    <div class="userspn-tab-links" data-userspn-id="userspn-tab-register">
                      <?php esc_html_e('Register', 'userspn'); ?>
                    </div>
                  <?php endif ?>
                </div>

                <div id="userspn-tab-login" class="userspn-tab-content">
                  <?php echo do_shortcode('[userspn-login]'); ?>
                </div>

                <?php if (get_option('userspn_user_register') == 'on'): ?>
                  <div id="userspn-tab-register" class="userspn-tab-content userspn-display-none">
                    <?php echo do_shortcode('[userspn-user-register-form]'); ?>
                  </div>
                <?php endif ?>
              </div>
            </div>
          <?php elseif (!$userspn_redirect_active): ?>
            <div id="userspn-profile-popup" class="userspn-popup userspn-display-none-soft" role="dialog" aria-modal="true">
              <div class="userspn-popup-content">
                <div class="userspn-profile-wrapper">
                  <div class="userspn-tabs-wrapper">
                    <div class="userspn-tabs">
                      <div class="userspn-tab-links active" data-userspn-id="userspn-tab-login">
                        <?php esc_html_e('Login', 'userspn'); ?>
                      </div>

                      <?php if (get_option('userspn_user_register') == 'on'): ?>
                        <div class="userspn-tab-links" data-userspn-id="userspn-tab-register">
                          <?php esc_html_e('Register', 'userspn'); ?>
                        </div>
                      <?php endif ?>
                    </div>

                    <div id="userspn-tab-login" class="userspn-tab-content">
                      <?php echo do_shortcode('[userspn-login]'); ?>
                    </div>

                    <?php if (get_option('userspn_user_register') == 'on'): ?>
                      <div id="userspn-tab-register" class="userspn-tab-content userspn-display-none">
                        <?php echo do_shortcode('[userspn-user-register-form]'); ?>
                      </div>
                    <?php endif ?>
                  </div>
                </div>
              </div>
            </div>
          <?php endif ?>
        <?php endif ?>
      </div>
    <?php endif ?>
    <?php
    $userspn_return_string = ob_get_contents();
    ob_end_clean();

    // Apply filter to allow other plugins to modify the profile icon content
    $userspn_return_string = apply_filters('userspn_profile_content', $userspn_return_string, $user_id);

    return $userspn_return_string;
  }


  public function userspn_profile_edit()
  {
    /* echo do_shortcode('[userspn-profile-edit]'); */

    // add_filter('userspn_register_fields', [$this, 'userspn_userspn_register_fields'], 10, 2);
    // public function userspn_userspn_register_fields($register_fields) {
    // $register_fields['first_name'] = [
    //   'id' => 'first_name',
    //   'class' => 'userspn-input userspn-width-100-percent',
    //   'input' => 'input',
    //   'type' => 'text',
    //   'required' => true,
    //   'label' => esc_html(__('Name', 'userspn')),
    //   'placeholder' => esc_html(__('Name', 'userspn')),
    // ];
    // 
    // return $register_fields;
    // }

    $post_id = get_the_ID();
    $user_id = get_current_user_id();
    $userspn_fields = self::userspn_user_register_get_fields([]);
    $functions_attachment = new USERSPN_Functions_Attachment();

    // Calculate profile completion
    $total_fields = 0;
    $completed_fields = 0;
    $incomplete_fields = [];
    $all_fields = [];

    // Get profile completion fields configuration
    $page_ids = get_option('userspn_profile_completion_field_page_id', []);
    $meta_keys = get_option('userspn_profile_completion_field_meta_key', []);

    if (!empty($page_ids) && !empty($meta_keys)) {
      foreach ($page_ids as $index => $page_id) {
        if (!empty($meta_keys[$index])) {
          $meta_key = $meta_keys[$index];
          $total_fields++;

          $value = get_user_meta($user_id, $meta_key, true);
          $is_completed = !empty($value);

          // Get page info with Polylang support
          $plugin_i18n = new USERSPN_i18n();
          $page_info = $plugin_i18n->userspn_get_polylang_page_info($page_id);

          if ($is_completed) {
            $completed_fields++;
          } else {
            $incomplete_fields[] = [
              'meta_key' => $meta_key,
              'page_id' => $page_id,
              'page_link' => $page_info['link'],
              'available_languages' => $page_info['available_languages']
            ];
          }

          // Store all fields for detailed view
          $all_fields[] = [
            'meta_key' => $meta_key,
            'page_id' => $page_id,
            'page_link' => $page_info['link'],
            'page_title' => $page_info['title'],
            'is_completed' => $is_completed,
            'available_languages' => $page_info['available_languages']
          ];
        }
      }
    }

    // Calculate completion percentage
    $completion_percentage = $total_fields > 0 ? round(($completed_fields / $total_fields) * 100) : 0;

    ob_start();
    ?>
    <?php if ($total_fields > 0 && get_option('userspn_profile_completion') == 'on' && $completion_percentage < 100): ?>
      <div class="userspn-profile-completion userspn-mt-20 userspn-mb-30">
        <div class="userspn-profile-completion-header userspn-mb-10">
          <div class="userspn-display-table userspn-width-100-percent">
            <div class="userspn-display-inline-table userspn-width-80-percent">
              <h4><?php esc_html_e('Profile Completion', 'userspn'); ?></h4>
            </div>
            <div class="userspn-display-inline-table userspn-width-20-percent userspn-text-align-right">
              <span class="userspn-profile-completion-percentage"><?php echo esc_html($completion_percentage); ?>%</span>
            </div>
          </div>
        </div>

        <div class="userspn-profile-completion-bar">
          <div class="userspn-profile-completion-progress" style="width: <?php echo esc_attr($completion_percentage); ?>%">
          </div>
        </div>

        <div class="userspn-profile-completion-stats userspn-mt-10">
          <small><?php
          /* translators: 1: Number of completed fields, 2: Total number of fields */
          echo sprintf(esc_html__('%1$d of %2$d fields completed', 'userspn'), esc_html($completed_fields), esc_html($total_fields)); ?></small>
        </div>

        <div class="userspn-toggle-wrapper userspn-position-relative userspn-mt-10">
          <a href="#" class="userspn-toggle userspn-width-100-percent userspn-text-decoration-none">
            <div class="userspn-display-table userspn-width-100-percent">
              <div class="userspn-display-inline-table userspn-width-80-percent userspn-vertical-align-middle">
                <small class="userspn-display-block"><?php esc_html_e('View details', 'userspn'); ?></small>
              </div>
              <div
                class="userspn-display-inline-table userspn-width-20-percent userspn-vertical-align-middle userspn-text-align-right">
                <i class="material-icons-outlined userspn-cursor-pointer userspn-vertical-align-middle">add</i>
              </div>
            </div>
          </a>

          <div class="userspn-toggle-content userspn-display-none-soft">
            <div class="userspn-profile-completion-details userspn-mt-10">
              <ul class="userspn-profile-completion-fields-list">
                <?php foreach ($all_fields as $field): ?>
                  <li
                    class="userspn-profile-completion-field-item userspn-list-style-none <?php echo $field['is_completed'] ? 'completed' : 'incomplete'; ?>">
                    <div class="userspn-display-table userspn-width-100-percent">
                      <div class="userspn-display-inline-table userspn-width-90-percent userspn-vertical-align-middle">
                        <?php if (!empty($field['page_link'])): ?>
                          <a class="userspn-text-decoration-none" href="<?php echo esc_url($field['page_link']); ?>">
                            <?php echo esc_html($field['page_title']); ?>
                          </a>
                          <?php
                          // Languages list removed intentionally
                          ?>
                        <?php else: ?>
                          <?php echo esc_html($field['meta_key']); ?>
                        <?php endif; ?>
                      </div>

                      <div
                        class="userspn-display-inline-table userspn-width-10-percent userspn-vertical-align-middle userspn-text-align-right">
                        <a class="userspn-text-decoration-none" href="<?php echo esc_url($field['page_link']); ?>">
                          <i class="material-icons-outlined userspn-vertical-align-middle">
                            <?php echo $field['is_completed'] ? 'check' : 'radio_button_unchecked'; ?>
                          </i>
                        </a>
                      </div>
                    </div>
                  </li>
                <?php endforeach; ?>
              </ul>
            </div>
          </div>
        </div>
      </div>
    <?php endif ?>

    <form id="userspn-profile-edit" class="userspn-mt-30 userspn-form">
      <?php if (!empty($userspn_base_fields)): ?>
        <?php foreach ($userspn_base_fields as $userspn_base_field): ?>
          <?php USERSPN_Forms::userspn_input_wrapper_builder($userspn_base_field, 'user', $user_id, 0, 'full'); ?>
        <?php endforeach ?>
      <?php endif ?>

      <?php if (!empty($userspn_fields)): ?>
        <?php $userspn_field_groups = self::userspn_user_register_group_fields($userspn_fields); ?>
        <?php $userspn_show_section_titles = self::userspn_user_register_show_section_titles($userspn_field_groups); ?>
        <?php $userspn_group_index = 0; ?>
        <?php foreach ($userspn_field_groups as $userspn_field_group): ?>
          <?php if ($userspn_show_section_titles): ?>
            <?php self::userspn_profile_fields_section_start($userspn_field_group, $userspn_group_index === 0); ?>
          <?php endif ?>
          <?php foreach ($userspn_field_group['fields'] as $userspn_user_register_field): ?>
            <?php USERSPN_Forms::userspn_input_wrapper_builder($userspn_user_register_field, 'user', esc_html($user_id), 0, 'full'); ?>
          <?php endforeach ?>
          <?php if ($userspn_show_section_titles): ?>
            <?php self::userspn_profile_fields_section_end(); ?>
          <?php endif ?>
          <?php $userspn_group_index++; ?>
        <?php endforeach ?>
      <?php endif ?>

      <?php if (!empty($userspn_base_fields) || !empty($userspn_fields)): ?>
        <div class="userspn-text-align-right userspn-mt-30 userspn-mb-50">
          <input type="submit" value="<?php esc_html_e('Update profile', 'userspn'); ?>" name="userspn-profile-edit-btn"
            id="userspn-profile-edit-btn" class="userspn-btn" data-userspn-type="user"
            data-userspn-user-id="<?php echo esc_attr($user_id); ?>"
            data-userspn-post-id="<?php echo esc_attr($post_id); ?>" /><?php echo esc_html(USERSPN_Data::userspn_loader()); ?>
        </div>
      <?php else: ?>
        <p class="userspn-alert"><?php esc_html_e('There are no extra fields in the profile', 'userspn'); ?></p>
      <?php endif ?>
    </form>
    <?php
    $userspn_return_string = ob_get_contents();
    ob_end_clean();
    return $userspn_return_string;
  }

  public function userspn_profile_image()
  {
    ?>
    <form action="" method="post">
      <div class="userspn-mt-30 userspn-p-10">
        <label><?php esc_html_e('User avatar (recommended square images)', 'userspn'); ?></label>

        <div class="userspn-text-align-center userspn-mt-30 userspn-mb-30">
          <?php echo do_shortcode('[userspn-get-avatar user_id="' . get_current_user_id() . '" size="50"]'); ?>
        </div>

        <input type="file" id="userspn-user-file" class="width-100-percent border-radius-20" aria-label="<?php esc_attr_e( 'Select a file to upload', 'userspn' ); ?>">

        <div class="userspn-width-100-percent userspn-text-align-right userspn-mt-30 userspn-mb-30">
          <?php if (!empty(get_user_meta(get_current_user_id(), 'userspn_user_image', true))): ?>
            <a href="#" class="userspn-remove-avatar-btn userspn-font-size-12 userspn-text-decoration-none userspn-mr-10"
              data-userspn-user-id="<?php echo esc_attr(get_current_user_id()); ?>"><?php esc_html_e('Remove avatar', 'userspn'); ?></a><?php echo esc_html(USERSPN_Data::userspn_loader()); ?>
          <?php endif ?>

          <input type="submit" name="userspn-upload-files-btn" value="<?php esc_html_e('Upload avatar', 'userspn'); ?>"
            class="userspn-upload-files-btn userspn-btn"
            data-userspn-user-id="<?php echo esc_attr(get_current_user_id()); ?>"><?php echo esc_html(USERSPN_Data::userspn_loader()); ?>
        </div>
      </div>
    </form>
    <?php
  }

  public function userspn_validate_gravatar($user_id)
  {
    /* self::userspn_validate_gravatar($user_id); */
    $hash = md5(strtolower(trim(get_userdata($user_id)->user_email)));
    $uri = 'https://www.gravatar.com/avatar/' . $hash . '?d=404';
    $headers = @get_headers($uri);

    if (!preg_match("|200|", $headers[0])) {
      $has_valid_avatar = FALSE;
    } else {
      $has_valid_avatar = TRUE;
    }

    return $has_valid_avatar;
  }

  public function userspn_get_color_random($username)
  {
    /* self::userspn_get_color_random($username); */
    $col_min_avg = 64;
    $col_max_avg = 192;
    $col_step = 16;

    $range = $col_max_avg - $col_min_avg;
    $factor = $range / 256;
    $offset = $col_min_avg;

    $base_hash = substr(md5($username), 0, 6);
    $b_R = hexdec(substr($base_hash, 0, 2));
    $b_G = hexdec(substr($base_hash, 2, 2));
    $b_B = hexdec(substr($base_hash, 4, 2));

    $f_R = floor((floor($b_R * $factor) + $offset) / $col_step) * $col_step;
    $f_G = floor((floor($b_G * $factor) + $offset) / $col_step) * $col_step;
    $f_B = floor((floor($b_B * $factor) + $offset) / $col_step) * $col_step;

    return sprintf('#%02x%02x%02x', $f_R, $f_G, $f_B);
  }

  public function userspn_get_avatar($atts)
  {
    /* echo do_shortcode('[userspn-get-avatar user_id="1" size="36"]'); */
    $shortcode_atts = shortcode_atts([
      'user_id' => get_current_user_id(),
      'size' => '36',
    ], $atts);

    $user_id = $shortcode_atts['user_id'];
    $size = $shortcode_atts['size'];

    ob_start();

    $avatar_params = apply_filters('userspn_get_avatar', [
      'user_identity' => self::userspn_user_get_name($user_id),
      'tooltip' => self::userspn_user_get_name($user_id),
      'html_extra' => '',
    ], $user_id);

    $random = bin2hex(openssl_random_pseudo_bytes(4));
    $user_image = get_user_meta($user_id, 'userspn_user_image', true);

    ?>
    <div
      class="userspn-avatar <?php echo (!empty($user_image) && !empty(wp_get_attachment_image_src($user_image, 'full')[0])) || self::userspn_validate_gravatar($user_id) ? 'userspn-avatar-image' : 'userspn-avatar-empty'; ?> userspn-position-relative userspn-display-inline-block userspn-vertical-align-middle userspn-tooltip"
      data-tooltip-content="#userspn-avatar-<?php echo esc_attr($random); ?>">
      <?php if (!empty($avatar_params['html_extra'])): ?>
        <?php echo wp_kses($avatar_params['html_extra'], USERSPN_KSES); ?>
      <?php endif ?>

      <?php if ((!empty($user_image) && !empty(wp_get_attachment_image_src($user_image, 'thumbnail')[0]))): ?>
        <img alt="<?php esc_html_e('Profile picture', 'userspn'); ?>"
          description="<?php esc_html_e('Profile picture of', 'userspn'); ?> <?php echo esc_attr(self::userspn_user_get_name($user_id)); ?>"
          src="<?php echo esc_url(wp_get_attachment_image_src($user_image, 'thumbnail')[0]); ?>"
          class="avatar avatar-<?php echo esc_attr($size); ?> photo userspn-border-radius-50-percent userspn-m-10"
          height="<?php echo esc_attr($size); ?>" width="<?php echo esc_attr($size); ?>">
      <?php elseif (self::userspn_validate_gravatar($user_id)): ?>
        <?php if (!empty(get_avatar($user_id))): ?>
          <?php echo get_avatar($user_id, $size, '', '', ['class' => 'userspn-border-radius-50-percent userspn-m-10']); ?>
        <?php else: ?>
          <div
            class="userspn-avatar-blank userspn-m-10 userspn-text-align-center userspn-display-inline-block userspn-vertical-align-middle"
            style="background-color:<?php echo esc_attr(self::userspn_get_color_random($avatar_params['user_identity'])); ?>;">
            <span
              class="userspn-avatar-first-char userspn-color-white userspn-font-size-25 userspn-line-height-50 userspn-text-transform-uppercase userspn-vertical-align-top"><?php echo esc_html($avatar_params['user_identity'][0]); ?></span>
          </div>
        <?php endif ?>
      <?php else: ?>
        <div
          class="userspn-avatar-blank userspn-m-10 userspn-text-align-center userspn-display-inline-block userspn-vertical-align-middle"
          style="background-color:<?php echo esc_attr(self::userspn_get_color_random($avatar_params['user_identity'])); ?>;">
          <span
            class="userspn-avatar-first-char userspn-color-white userspn-font-size-25 userspn-line-height-50 userspn-text-transform-uppercase userspn-vertical-align-top"><?php echo esc_html($avatar_params['user_identity'][0]); ?></span>
        </div>
      <?php endif ?>
    </div>

    <div class="tooltip_templates userspn-display-none-soft">
      <span id="userspn-avatar-<?php echo esc_attr($random); ?>">
        <?php echo esc_html($avatar_params['tooltip']); ?>
      </span>
    </div>
    <?php

    $userspn_return_string = ob_get_contents();
    ob_end_clean();
    return $userspn_return_string;
  }

  public function userspn_get_avatar_hook($avatar, $id_or_email, $size, $default, $alt)
  {
    if (is_numeric($id_or_email)) {
      $id = (int) $id_or_email;
      $user = get_user_by('id', $id);
    } elseif (is_object($id_or_email)) {
      if (!empty($id_or_email->user_id)) {
        $id = (int) $id_or_email->user_id;
        $user = get_user_by('id', $id);
      }
    } else {
      $user = get_user_by('email', $id_or_email);
    }

    if (!empty($user) && $user && is_object($user)) {
      if (!empty(get_user_meta($user->ID, 'userspn_user_image', true))) {
        $avatar = wp_get_attachment_image(get_user_meta($user->ID, 'userspn_user_image', true), [$size, $size], false, ['class' => 'avatar avatar-' . $size . ' photo userspn-border-radius-50-percent']);
      }
    }

    return $avatar;
  }

  public function userspn_get_avatar_url_hook($url, $id_or_email, $args)
  {
    if (is_numeric($id_or_email)) {
      $user = get_user_by('id', (int) $id_or_email);
    } elseif (is_object($id_or_email)) {
      if (!empty($id_or_email->user_id)) {
        $user = get_user_by('id', (int) $id_or_email->user_id);
      }
    } else {
      $user = get_user_by('email', $id_or_email);
    }

    if (!empty($user) && is_object($user)) {
      $image_id = get_user_meta($user->ID, 'userspn_user_image', true);
      if (!empty($image_id)) {
        $image_url = wp_get_attachment_image_url($image_id, [$args['size'], $args['size']]);
        if ($image_url) {
          $url = $image_url;
        }
      }
    }

    return $url;
  }

  public function userspn_user_remove_form()
  {
    // echo do_shortcode('[userspn-user-remove-form]');
    $user_id = get_current_user_id();

    ob_start();
    ?>
    <div class="userspn-display-table userspn-width-100-percent userspn-mt-30 userspn-mb-30 userspn-p-10">
      <div class="userspn-display-inline-table userspn-width-100-percent">
        <div class="userspn-toggle-wrapper userspn-position-relative userspn-mb-10">
          <a href="#" class="userspn-toggle userspn-width-100-percent userspn-text-decoration-none">
            <div class="userspn-display-table userspn-width-100-percent">
              <div class="userspn-display-inline-table userspn-width-80-percent userspn-vertical-align-middle">
                <label class="userspn-display-block"><?php esc_html_e('Remove user', 'userspn'); ?></label>
              </div>

              <div
                class="userspn-display-inline-table userspn-width-10-percent userspn-vertical-align-middle userspn-text-align-right">
                <i
                  class="material-icons-outlined userspn-cursor-pointer userspn-vertical-align-middle userspn-color-main-0">add</i>
              </div>
            </div>
          </a>

          <div class="userspn-toggle-content userspn-display-none-soft">
            <small><?php esc_html_e('Remove your user from the system. This action cannot be undone.', 'userspn'); ?></small>
          </div>
        </div>
      </div>

      <div class="userspn-display-inline-table userspn-width-100-percent userspn-text-align-right">
        <a href="#" class="userspn-popup-open userspn-btn userspn-btn-transparent userspn-btn-mini"
          data-userspn-popup-id="userspn-user-remove-popup"><?php esc_html_e('Remove user', 'userspn'); ?></a>
      </div>

      <div id="userspn-user-remove-popup" class="userspn-popup userspn-display-none-soft" role="dialog" aria-modal="true" aria-labelledby="userspn-user-remove-popup-title">
        <div class="userspn-popup-content">
          <div class="userspn-p-30">
            <div class="userspn-width-100-percent userspn-text-align-center">
              <i class="material-icons-outlined userspn-color-main-0 userspn-font-size-75">report_problem</i>
            </div>

            <h2 id="userspn-user-remove-popup-title" class="userspn-mt-10 userspn-mb-10 userspn-text-align-center">
              <?php esc_html_e('Account deletion!', 'userspn'); ?>
            </h2>
            <p class="userspn-alert userspn-mb-30">
              <?php esc_html_e('Your account removal will be permanent. This action cannot be undone!', 'userspn'); ?>
            </p>

            <label class="userspn-display-block userspn-toggle" for="userspn_password">
              <?php esc_html_e('Include your password to confirm deletion', 'userspn'); ?>
              <i class="material-icons-outlined userspn-cursor-pointer userspn-float-right">clear</i>
            </label>

            <div class="userspn-toggle-content userspn-display-none-soft" style="display: block;">
              <small><?php esc_html_e('Only letters, numbers and these symbols: !@#$%^&*()_+-=[]{}|;:,.<>?', 'userspn'); ?></small>
            </div>


            <input type="password" name="userspn_password" id="userspn_password"
              class="userspn-input userspn-width-100-percent" placeholder="<?php esc_html_e('Password', 'userspn'); ?>">

            <div class="userspn-width-100-percent userspn-text-align-right">
              <a href="#" class="userspn-btn userspn-user-remove-btn"
                data-userspn-user-id="<?php echo esc_attr(get_current_user_id()); ?>"><?php esc_html_e('Remove user', 'userspn'); ?></a><?php echo esc_html(USERSPN_Data::userspn_loader()); ?>
            </div>
          </div>
        </div>
      </div>
    </div>
    <?php
    $userspn_return_string = ob_get_contents();
    ob_end_clean();
    return $userspn_return_string;
  }

  public function userspn_check_password($user_id, $password)
  {
    $user = get_user_by('id', $user_id);

    if ($user && wp_check_password($password, $user->data->user_pass, $user->ID)) {
      return true;
    }

    return false;
  }

  public function userspn_user_change_password_btn()
  {
    // echo do_shortcode('[userspn-user-change-password-btn]');
    ob_start();
    ?>
    <div class="userspn-display-table userspn-width-100-percent userspn-mt-30 userspn-mb-30 userspn-p-10">
      <div class="userspn-display-inline-table userspn-width-100-percent">
        <div class="userspn-toggle-wrapper userspn-position-relative userspn-mb-10">
          <a href="#" class="userspn-toggle userspn-width-100-percent userspn-text-decoration-none">
            <div class="userspn-display-table userspn-width-100-percent">
              <div class="userspn-display-inline-table userspn-width-80-percent userspn-vertical-align-middle">
                <label class="userspn-display-block"><?php esc_html_e('Change password', 'userspn'); ?></label>
              </div>

              <div
                class="userspn-display-inline-table userspn-width-10-percent userspn-vertical-align-middle userspn-text-align-right">
                <i
                  class="material-icons-outlined userspn-cursor-pointer userspn-vertical-align-middle userspn-color-main-0">add</i>
              </div>
            </div>
          </a>

          <div class="userspn-toggle-content userspn-display-none-soft">
            <small><?php esc_html_e('Change your profile access password. The process will send you an email to your account to secure the process.', 'userspn'); ?></small>
          </div>
        </div>
      </div>

      <div class="userspn-display-inline-table userspn-width-100-percent userspn-text-align-right">
        <a href="<?php echo esc_url(wp_lostpassword_url(home_url())); ?>"
          class="userspn-btn userspn-btn-transparent userspn-btn-mini"><?php esc_html_e('Change password', 'userspn'); ?></a>
      </div>
    </div>
    <?php
    $userspn_return_string = ob_get_contents();
    ob_end_clean();
    return $userspn_return_string;
  }

  /**
   * Render social login icons
   * Private helper function to display social login options
   */
  private function userspn_render_social_login_icons()
  {
    // Check which social login providers are enabled and configured
    $social_providers = [];

    // Google
    if (get_option('userspn_google_login_enabled') == 'on' &&
        !empty(get_option('userspn_google_client_id')) &&
        !empty(USERSPN_Security::get_secret_option('userspn_google_client_secret'))) {
      $social_providers[] = 'google';
    }

    // Meta (Facebook)
    if (get_option('userspn_facebook_login_enabled') == 'on' &&
        !empty(get_option('userspn_facebook_app_id')) &&
        !empty(USERSPN_Security::get_secret_option('userspn_facebook_app_secret'))) {
      $social_providers[] = 'facebook';
    }

    // X
    if (get_option('userspn_x_login_enabled') == 'on' &&
        !empty(get_option('userspn_x_client_id')) &&
        !empty(USERSPN_Security::get_secret_option('userspn_x_client_secret'))) {
      $social_providers[] = 'x';
    }

    // GitHub
    if (get_option('userspn_github_login_enabled') == 'on' &&
        !empty(get_option('userspn_github_client_id')) &&
        !empty(USERSPN_Security::get_secret_option('userspn_github_client_secret'))) {
      $social_providers[] = 'github';
    }

    // Apple
    if (get_option('userspn_apple_login_enabled') == 'on' &&
        !empty(get_option('userspn_apple_service_id')) &&
        !empty(get_option('userspn_apple_team_id')) &&
        !empty(get_option('userspn_apple_key_id')) &&
        !empty(USERSPN_Security::get_secret_option('userspn_apple_private_key'))) {
      $social_providers[] = 'apple';
    }

    if (empty($social_providers)) {
      return;
    }

    ?>
    <!-- Social Login Section -->
    <div class="userspn-social-login-section userspn-mt-20 userspn-mb-20">
      <h5 class="userspn-text-align-center userspn-mb-15" style="font-size: 14px; font-weight: 600; color: #666; margin: 0 0 15px 0;">
        <?php esc_html_e('Social Login', 'userspn'); ?>
      </h5>

      <!-- Social Icons Container -->
      <div class="userspn-social-icons-container" style="display: flex; justify-content: center; gap: 15px; flex-wrap: wrap;">

        <?php if (in_array('google', $social_providers)): ?>
          <button type="button" class="userspn-social-icon-btn userspn-google-login-btn" data-provider="google" title="<?php esc_attr_e('Continue with Google', 'userspn'); ?>">
            <svg width="24" height="24" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48">
              <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/>
              <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/>
              <path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/>
              <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/>
            </svg>
          </button>
        <?php endif; ?>

        <?php if (in_array('facebook', $social_providers)): ?>
          <button type="button" class="userspn-social-icon-btn userspn-facebook-login-btn" data-provider="facebook" title="<?php esc_attr_e('Continue with Meta', 'userspn'); ?>">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="#1877F2">
              <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
            </svg>
          </button>
        <?php endif; ?>

        <?php if (in_array('x', $social_providers)): ?>
          <button type="button" class="userspn-social-icon-btn userspn-x-login-btn" data-provider="x" title="<?php esc_attr_e('Continue with X', 'userspn'); ?>">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="#000">
              <path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/>
            </svg>
          </button>
        <?php endif; ?>

        <?php if (in_array('github', $social_providers)): ?>
          <button type="button" class="userspn-social-icon-btn userspn-github-login-btn" data-provider="github" title="<?php esc_attr_e('Continue with GitHub', 'userspn'); ?>">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="#24292e">
              <path d="M12 0c-6.626 0-12 5.373-12 12 0 5.302 3.438 9.8 8.207 11.387.599.111.793-.261.793-.577v-2.234c-3.338.726-4.033-1.416-4.033-1.416-.546-1.387-1.333-1.756-1.333-1.756-1.089-.745.083-.729.083-.729 1.205.084 1.839 1.237 1.839 1.237 1.07 1.834 2.807 1.304 3.492.997.107-.775.418-1.305.762-1.604-2.665-.305-5.467-1.334-5.467-5.931 0-1.311.469-2.381 1.236-3.221-.124-.303-.535-1.524.117-3.176 0 0 1.008-.322 3.301 1.23.957-.266 1.983-.399 3.003-.404 1.02.005 2.047.138 3.006.404 2.291-1.552 3.297-1.23 3.297-1.23.653 1.653.242 2.874.118 3.176.77.84 1.235 1.911 1.235 3.221 0 4.609-2.807 5.624-5.479 5.921.43.372.823 1.102.823 2.222v3.293c0 .319.192.694.801.576 4.765-1.589 8.199-6.086 8.199-11.386 0-6.627-5.373-12-12-12z"/>
            </svg>
          </button>
        <?php endif; ?>

        <?php if (in_array('apple', $social_providers)): ?>
          <button type="button" class="userspn-social-icon-btn userspn-apple-login-btn" data-provider="apple" title="<?php esc_attr_e('Continue with Apple', 'userspn'); ?>">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="#000">
              <path d="M17.05 20.28c-.98.95-2.05.8-3.08.35-1.09-.46-2.09-.48-3.24 0-1.44.62-2.2.44-3.06-.35C2.79 15.25 3.51 7.59 9.05 7.31c1.35.07 2.29.74 3.08.8 1.18-.24 2.31-.93 3.57-.84 1.51.12 2.65.72 3.4 1.8-3.12 1.87-2.38 5.98.48 7.13-.57 1.5-1.31 2.99-2.54 4.09l.01-.01zM12.03 7.25c-.15-2.23 1.66-4.07 3.74-4.25.29 2.58-2.34 4.5-3.74 4.25z"/>
            </svg>
          </button>
        <?php endif; ?>

      </div>
    </div>
    <?php
  }

  public function userspn_login($atts)
  {
    /* echo do_shortcode('[userspn-login]'); */
    ob_start();

    if (!is_user_logged_in()) {
      ?>
      <div id="userspn-login" class="userspn-login userspn-p-20 userspn-margin-auto userspn-mb-30 userspn-position-relative">
        <div class="userspn-text-align-center userspn-mb-30">
          <a href="<?php echo esc_url(home_url()); ?>"><?php echo wp_get_attachment_image(310, 'full'); ?></a>
        </div>
        <?php echo wp_login_form(['echo' => false, 'label_remember' => __('Remember Me', 'userspn'), 'label_log_in' => __('Log In', 'userspn'),]); ?>

        <div class="userspn-text-align-center userspn-mt-10 userspn-pb-30 userspn-font-size-12">
          <a href="<?php echo esc_url(wp_lostpassword_url(home_url())); ?>">
            <p class="font-weight-bold"><?php esc_html_e('Forgot your password?', 'userspn'); ?></p>
          </a>
        </div>

        <?php if (get_option('userspn_email_code_login_enabled') == 'on'): ?>
          <!-- Botón principal para login con código -->
          <div class="userspn-text-align-center userspn-mt-10">
            <button type="button" class="userspn-btn userspn-btn-transparent userspn-btn-mini userspn-email-code-login-btn">
              <?php esc_html_e('Login with email code', 'userspn'); ?>
            </button>
          </div>

          <!-- Formulario de solicitud de código -->
          <div id="userspn-email-code-request-form" class="userspn-display-none">
            <div class="userspn-mb-20">
              <label for="userspn-email-code-email" class="userspn-label">
                <?php esc_html_e('Email address', 'userspn'); ?>
              </label>
              <input
                type="email"
                id="userspn-email-code-email"
                class="userspn-input userspn-width-100-percent"
                placeholder="<?php esc_attr_e('Enter your email', 'userspn'); ?>"
                autocomplete="email"
                required
              />
            </div>
            <div class="userspn-text-align-center">
              <button type="button" class="userspn-btn userspn-btn-main userspn-width-100-percent userspn-send-code-btn">
                <?php esc_html_e('Send verification code', 'userspn'); ?>
              </button>
            </div>
            <div class="userspn-text-align-center userspn-mt-10">
              <button type="button" class="userspn-btn userspn-btn-transparent userspn-btn-mini userspn-back-to-login-btn">
                <?php esc_html_e('Back to login', 'userspn'); ?>
              </button>
            </div>
          </div>

          <!-- Formulario de verificación de código -->
          <div id="userspn-email-code-verify-form" class="userspn-display-none">
            <div class="userspn-mb-20">
              <label class="userspn-label userspn-text-align-center userspn-display-block">
                <?php esc_html_e('Enter the 6-digit code sent to your email', 'userspn'); ?>
              </label>
              <div class="userspn-code-inputs-wrapper">
                <input type="text" maxlength="1" class="userspn-code-digit" data-index="0" autocomplete="one-time-code" inputmode="numeric" aria-label="<?php esc_attr_e( 'Code digit 1', 'userspn' ); ?>" />
                <input type="text" maxlength="1" class="userspn-code-digit" data-index="1" autocomplete="one-time-code" inputmode="numeric" aria-label="<?php esc_attr_e( 'Code digit 2', 'userspn' ); ?>" />
                <input type="text" maxlength="1" class="userspn-code-digit" data-index="2" autocomplete="one-time-code" inputmode="numeric" aria-label="<?php esc_attr_e( 'Code digit 3', 'userspn' ); ?>" />
                <input type="text" maxlength="1" class="userspn-code-digit" data-index="3" autocomplete="one-time-code" inputmode="numeric" aria-label="<?php esc_attr_e( 'Code digit 4', 'userspn' ); ?>" />
                <input type="text" maxlength="1" class="userspn-code-digit" data-index="4" autocomplete="one-time-code" inputmode="numeric" aria-label="<?php esc_attr_e( 'Code digit 5', 'userspn' ); ?>" />
                <input type="text" maxlength="1" class="userspn-code-digit" data-index="5" autocomplete="one-time-code" inputmode="numeric" aria-label="<?php esc_attr_e( 'Code digit 6', 'userspn' ); ?>" />
              </div>
            </div>
            <div class="userspn-text-align-center">
              <button type="button" class="userspn-btn userspn-btn-main userspn-width-100-percent userspn-verify-code-btn">
                <?php esc_html_e('Verify code', 'userspn'); ?>
              </button>
            </div>
            <div class="userspn-text-align-center userspn-mt-10">
              <button type="button" class="userspn-btn userspn-btn-transparent userspn-btn-mini userspn-resend-code-btn">
                <?php esc_html_e('Resend code', 'userspn'); ?>
              </button>
            </div>
            <div class="userspn-text-align-center userspn-mt-10">
              <button type="button" class="userspn-btn userspn-btn-transparent userspn-btn-mini userspn-back-to-login-btn">
                <?php esc_html_e('Back to login', 'userspn'); ?>
              </button>
            </div>
          </div>
        <?php endif; ?>

        <?php $this->userspn_render_social_login_icons(); ?>
      </div>
      <?php
    }

    $userspn_return_string = ob_get_contents();
    ob_end_clean();
    return $userspn_return_string;
  }

  /**
   * Sequential login form shortcode / renderer.
   *
   * @since 1.1.71
   * @param array $atts Shortcode attributes.
   * @return string HTML output.
   */
  public function userspn_sequential_login($atts = [])
  {
    /* echo do_shortcode('[userspn-sequential-login]'); */
    $atts = shortcode_atts([
      'redirect_page_id'   => '',
      'redirect_to'        => '',
      'button_text'        => __('Continue', 'userspn'),
      'login_button_text'  => __('Log In', 'userspn'),
      'placeholder_email'  => __('Email address or username', 'userspn'),
      'placeholder_pass'   => __('Password', 'userspn'),
      'show_remember'      => 'true',
      'show_lost_password' => 'true',
      'class'              => '',
    ], $atts, 'userspn-sequential-login');

    if (!wp_style_is('userspn-sequential-login', 'enqueued')) {
      wp_enqueue_style('userspn-sequential-login');
    }
    if (!wp_script_is('userspn-sequential-login', 'enqueued')) {
      wp_enqueue_script('userspn-sequential-login');
    }

    // Resolve destination page if redirect_page_id is provided
    $redirect_page_id = !empty($atts['redirect_page_id']) ? (int) $atts['redirect_page_id'] : 0;
    $redirect_to = !empty($atts['redirect_to']) ? esc_url($atts['redirect_to']) : '';
    if ($redirect_page_id > 0) {
      $destination_url = get_permalink($redirect_page_id);
      if ($destination_url) {
        $redirect_to = $destination_url;
      }
    }

    ob_start();

    if (is_user_logged_in()) {
      $is_admin_or_editor = is_admin() || wp_is_json_request() || (defined('REST_REQUEST') && REST_REQUEST);
      $current_page_id = get_queried_object_id();

      // Automatically redirect logged-in user if destination is configured and not in admin/editor
      if (!$is_admin_or_editor && !empty($redirect_to)) {
        // Prevent infinite redirect loop if current page is the destination page
        $is_same_page = ($redirect_page_id > 0 && (int) $current_page_id === $redirect_page_id);

        if (!$is_same_page) {
          if (!headers_sent()) {
            wp_safe_redirect($redirect_to);
            exit;
          }

          // Fallback via immediate JavaScript replace & meta refresh
          ?>
          <script type="text/javascript">
            window.location.replace("<?php echo esc_url_raw($redirect_to); ?>");
          </script>
          <noscript>
            <meta http-equiv="refresh" content="0;url=<?php echo esc_url($redirect_to); ?>">
          </noscript>
          <div class="userspn-sequential-login userspn-login userspn-p-20 userspn-margin-auto userspn-text-align-center">
            <p><?php esc_html_e('Redirecting...', 'userspn'); ?> <a href="<?php echo esc_url($redirect_to); ?>"><?php esc_html_e('Click here if you are not redirected', 'userspn'); ?></a></p>
          </div>
          <?php
          $userspn_return_string = ob_get_contents();
          ob_end_clean();
          return $userspn_return_string;
        }
      }

      $current_user = wp_get_current_user();
      ?>
      <div class="userspn-sequential-login userspn-login userspn-p-20 userspn-margin-auto userspn-mb-30 userspn-text-align-center <?php echo esc_attr($atts['class']); ?>">
        <div class="userspn-seq-logged-in-badge userspn-mb-15">
          <?php echo get_avatar($current_user->ID, 64, '', '', ['class' => 'userspn-border-radius-50-percent userspn-mb-10']); ?>
          <h4 class="userspn-mt-10 userspn-mb-5"><?php echo esc_html($current_user->display_name); ?></h4>
          <p class="userspn-font-size-13 userspn-mb-15" style="color:#666;"><?php echo esc_html($current_user->user_email); ?></p>
        </div>
        <div class="userspn-alert-success userspn-mb-20">
          <?php esc_html_e('You are already logged in.', 'userspn'); ?>
        </div>
        <div class="userspn-display-flex userspn-justify-content-center">
          <a href="<?php echo esc_url(wp_logout_url(get_permalink() ?: home_url())); ?>" class="userspn-btn userspn-btn-transparent userspn-btn-mini">
            <?php esc_html_e('Log Out', 'userspn'); ?>
          </a>
        </div>
      </div>
      <?php
      $userspn_return_string = ob_get_contents();
      ob_end_clean();
      return $userspn_return_string;
    }

    $unique_id = wp_generate_uuid4();
    $email_input_id = 'userspn-seq-email-' . $unique_id;
    $pass_input_id = 'userspn-seq-pass-' . $unique_id;
    $show_remember = ($atts['show_remember'] === 'true' || $atts['show_remember'] === true || $atts['show_remember'] === '1' || $atts['show_remember'] === 1);
    $show_lost_password = ($atts['show_lost_password'] === 'true' || $atts['show_lost_password'] === true || $atts['show_lost_password'] === '1' || $atts['show_lost_password'] === 1);

    ?>
    <div class="userspn-sequential-login userspn-login userspn-p-20 userspn-margin-auto userspn-mb-30 userspn-position-relative <?php echo esc_attr($atts['class']); ?>" data-redirect-to="<?php echo esc_attr($redirect_to); ?>">
      
      <!-- Alert notification container -->
      <div class="userspn-seq-alert userspn-display-none"></div>

      <!-- STEP 1: Email / Username -->
      <div class="userspn-seq-step userspn-seq-step-email">
        <div class="userspn-seq-header userspn-text-align-center userspn-mb-20">
          <h4 class="userspn-mt-0 userspn-mb-5"><?php esc_html_e('Sign In', 'userspn'); ?></h4>
          <p class="userspn-font-size-13"><?php esc_html_e('Enter your email to continue', 'userspn'); ?></p>
        </div>

        <div class="userspn-mb-15">
          <label for="<?php echo esc_attr($email_input_id); ?>" class="userspn-label userspn-display-block userspn-font-weight-bold userspn-mb-5">
            <?php echo esc_html($atts['placeholder_email']); ?>
          </label>
          <input
            type="text"
            id="<?php echo esc_attr($email_input_id); ?>"
            class="userspn-input userspn-width-100-percent userspn-seq-email-input"
            placeholder="<?php echo esc_attr($atts['placeholder_email']); ?>"
            required
            autocomplete="username"
          />
        </div>

        <!-- Stacked Button -->
        <div class="userspn-seq-action-wrapper userspn-mt-10 userspn-mb-15">
          <button type="button" class="userspn-btn userspn-width-100-percent userspn-seq-btn-next">
            <span class="userspn-seq-btn-text"><?php echo esc_html($atts['button_text']); ?></span>
            <span class="userspn-waiting userspn-display-inline userspn-display-none">
              <span class="userspn-loader-circle-waiting"><span></span><span></span><span></span><span></span></span>
            </span>
          </button>
        </div>
      </div>

      <!-- STEP 2: Password -->
      <div class="userspn-seq-step userspn-seq-step-password userspn-display-none">
        
        <!-- User identity chip with change button -->
        <div class="userspn-seq-user-badge userspn-mb-20 userspn-display-flex userspn-justify-content-space-between">
          <div class="userspn-seq-user-info userspn-display-flex">
            <span class="material-icons-outlined userspn-font-size-20 userspn-vertical-align-middle userspn-mr-10">account_circle</span>
            <span class="userspn-seq-current-identifier userspn-font-weight-bold userspn-font-size-14"></span>
          </div>
          <button type="button" class="userspn-seq-btn-back userspn-btn-link userspn-font-size-13" title="<?php esc_attr_e('Change account', 'userspn'); ?>">
            <?php esc_html_e('Change', 'userspn'); ?>
          </button>
        </div>

        <div class="userspn-mb-15">
          <label for="<?php echo esc_attr($pass_input_id); ?>" class="userspn-label userspn-display-block userspn-font-weight-bold userspn-mb-5">
            <?php echo esc_html($atts['placeholder_pass']); ?>
          </label>
          <div class="userspn-seq-password-wrapper userspn-position-relative">
            <input
              type="password"
              id="<?php echo esc_attr($pass_input_id); ?>"
              class="userspn-input userspn-width-100-percent userspn-seq-password-input"
              placeholder="<?php echo esc_attr($atts['placeholder_pass']); ?>"
              required
              autocomplete="current-password"
            />
            <button type="button" class="userspn-seq-toggle-password" aria-label="<?php esc_attr_e('Toggle password visibility', 'userspn'); ?>" tabindex="-1">
              <span class="material-icons-outlined userspn-font-size-18">visibility</span>
            </button>
          </div>
        </div>

        <?php if ($show_remember): ?>
          <div class="userspn-seq-remember-wrapper userspn-mb-15">
            <label class="userspn-display-flex userspn-cursor-pointer">
              <input type="checkbox" name="userspn_remember" class="userspn-seq-remember-checkbox userspn-mr-10" value="1" />
              <span class="userspn-font-size-13"><?php esc_html_e('Remember Me', 'userspn'); ?></span>
            </label>
          </div>
        <?php endif; ?>

        <!-- Stacked Button -->
        <div class="userspn-seq-action-wrapper userspn-mt-10 userspn-mb-15">
          <button type="button" class="userspn-btn userspn-width-100-percent userspn-seq-btn-login">
            <span class="userspn-seq-btn-text"><?php echo esc_html($atts['login_button_text']); ?></span>
            <span class="userspn-waiting userspn-display-inline userspn-display-none">
              <span class="userspn-loader-circle-waiting"><span></span><span></span><span></span><span></span></span>
            </span>
          </button>
        </div>

        <?php if ($show_lost_password): ?>
          <div class="userspn-text-align-center userspn-mt-15 userspn-font-size-12">
            <a href="<?php echo esc_url(wp_lostpassword_url()); ?>" class="userspn-color-main userspn-text-decoration-underline" target="_blank">
              <?php esc_html_e('Forgot your password?', 'userspn'); ?>
            </a>
          </div>
        <?php endif; ?>
      </div>

      <?php
      if (method_exists($this, 'userspn_render_social_login_icons')) {
        $this->userspn_render_social_login_icons();
      }
      ?>
    </div>
    <?php

    $userspn_return_string = ob_get_contents();
    ob_end_clean();
    return $userspn_return_string;
  }

  /**
   * Redirect logged-in users who visit a page containing the sequential login block/shortcode.
   *
   * @since 1.1.71
   */
  public function userspn_maybe_redirect_logged_in_user()
  {
    if (!is_user_logged_in() || is_admin() || wp_is_json_request() || (defined('REST_REQUEST') && REST_REQUEST)) {
      return;
    }

    if (!is_singular()) {
      return;
    }

    $post = get_queried_object();
    if (!$post instanceof WP_Post || empty($post->post_content)) {
      return;
    }

    $redirect_url = '';
    $redirect_page_id = 0;

    // Check for Gutenberg block
    if (function_exists('has_block') && has_block('userspn/sequential-login', $post)) {
      $blocks = parse_blocks($post->post_content);
      $redirect_info = $this->userspn_find_block_redirect($blocks, 'userspn/sequential-login');
      if (!empty($redirect_info['redirect_url'])) {
        $redirect_url = $redirect_info['redirect_url'];
        $redirect_page_id = $redirect_info['redirect_page_id'];
      }
    }

    // Check for shortcode
    if (empty($redirect_url) && (has_shortcode($post->post_content, 'userspn-sequential-login') || has_shortcode($post->post_content, 'userspn_sequential_login'))) {
      if (preg_match('/\[userspn[-_]sequential[-_]login[^\]]*redirect_page_id=["\'](\d+)["\']/i', $post->post_content, $matches)) {
        $redirect_page_id = (int) $matches[1];
        $page_url = get_permalink($redirect_page_id);
        if ($page_url) {
          $redirect_url = $page_url;
        }
      } elseif (preg_match('/\[userspn[-_]sequential[-_]login[^\]]*redirect_to=["\']([^"\']+)["\']/i', $post->post_content, $matches)) {
        $redirect_url = esc_url_raw($matches[1]);
      }
    }

    if (!empty($redirect_url)) {
      // Prevent infinite redirect loop if destination is the current page itself
      if ($redirect_page_id > 0 && (int) $post->ID === $redirect_page_id) {
        return;
      }

      wp_safe_redirect($redirect_url);
      exit;
    }
  }

  /**
   * Helper to recursively find redirect attribute in blocks (including nested/reusable blocks).
   *
   * @since 1.1.71
   * @param array $blocks Array of parsed blocks.
   * @param string $block_name Block name to search.
   * @return array Array with 'redirect_url' and 'redirect_page_id'.
   */
  private function userspn_find_block_redirect($blocks, $block_name)
  {
    foreach ($blocks as $block) {
      if ($block['blockName'] === $block_name) {
        $attrs = $block['attrs'] ?? [];
        if (!empty($attrs['redirectPageId'])) {
          $page_id = (int) $attrs['redirectPageId'];
          $page_url = get_permalink($page_id);
          if ($page_url) {
            return [
              'redirect_url' => $page_url,
              'redirect_page_id' => $page_id,
            ];
          }
        } elseif (!empty($attrs['redirectTo'])) {
          return [
            'redirect_url' => esc_url_raw($attrs['redirectTo']),
            'redirect_page_id' => 0,
          ];
        }
      }

      if (!empty($block['innerBlocks'])) {
        $found = $this->userspn_find_block_redirect($block['innerBlocks'], $block_name);
        if (!empty($found['redirect_url'])) {
          return $found;
        }
      }
    }

    return ['redirect_url' => '', 'redirect_page_id' => 0];
  }

  public function userspn_user_register_form()
  {
    $extended = get_option('userspn_extended_registration', 'on');

    $userspn_user_register_base_fields = [];
    $userspn_user_register_base_fields['userspn_email'] = [
      'id' => 'userspn_email',
      'class' => 'userspn-input userspn-width-100-percent',
      'input' => 'input',
      'type' => 'email',
      'required' => 'true',
      'label' => __('Email', 'userspn'),
      'placeholder' => __('Email', 'userspn'),
      // userspn-autocomplete-20261222: declare the field's role to
      // browsers/password managers so autofill anchors here.
      'autocomplete' => 'email',
    ];

    if ($extended === 'on') {
      $userspn_user_register_base_fields['userspn_password'] = [
        'id' => 'userspn_password',
        'class' => 'userspn-input userspn-width-100-percent',
        'input' => 'input',
        'type' => 'password',
        'required' => 'true',
        'label' => __('Password', 'userspn'),
        'placeholder' => __('Password', 'userspn'),
        'description' => __('Only letters, numbers and these symbols: !@#$%^&*()_+-=[]{}|;:,.<>?', 'userspn'),
        // userspn-autocomplete-20261222: a registration password is a
        // new password, never the current one.
        'autocomplete' => 'new-password',
      ];
    }

    // Add honeypot field if enabled
    if (get_option('userspn_honeypot_enabled') === 'on') {
      $userspn_user_register_base_fields['userspn_honeypot_field'] = [
        'id' => 'userspn_honeypot_field',
        'class' => 'userspn-input userspn-width-100-percent userspn-honeypot-field',
        'input' => 'input',
        'type' => 'text',
        'style' => 'position: absolute !important; left: -9999px !important; opacity: 0 !important; visibility: hidden !important; height: 0 !important; width: 0 !important;',
        'label' => '',
        'placeholder' => '',
        'tabindex' => '-1',
        'autocomplete' => 'off',
      ];
    }

    if ($extended === 'on') {
      $userspn_user_register_fields = self::userspn_user_register_get_fields($userspn_user_register_base_fields);
    } else {
      $userspn_user_register_fields = $userspn_user_register_base_fields;
    }

    $submit_label = ($extended === 'on') ? __('Create user', 'userspn') : __('Register', 'userspn');

    ob_start();
    ?>
    <?php if (!is_user_logged_in()): ?>
      <form id="userspn-user-register-fields" class="userspn-mt-30">
        <?php $userspn_register_groups = self::userspn_user_register_group_fields($userspn_user_register_fields); ?>
        <?php $userspn_register_show_titles = self::userspn_user_register_show_section_titles($userspn_register_groups); ?>
        <?php $userspn_register_group_index = 0; ?>
        <?php foreach ($userspn_register_groups as $userspn_register_group): ?>
          <?php if ($userspn_register_show_titles): ?>
            <?php self::userspn_profile_fields_section_start($userspn_register_group, $userspn_register_group_index === 0); ?>
          <?php endif ?>
          <?php foreach ($userspn_register_group['fields'] as $userspn_user_register_field): ?>
            <?php USERSPN_Forms::userspn_input_wrapper_builder($userspn_user_register_field, 'user', 0, 0, 'full'); ?>
          <?php endforeach ?>
          <?php if ($userspn_register_show_titles): ?>
            <?php self::userspn_profile_fields_section_end(); ?>
          <?php endif ?>
          <?php $userspn_register_group_index++; ?>
        <?php endforeach ?>

        <!-- Campo oculto para capturar URL de registro -->
        <input type="hidden" name="userspn_registration_page" id="userspn_registration_page" value="<?php echo esc_url(home_url(add_query_arg(null, null))); ?>" />

        <div class="userspn-text-align-right userspn-mt-30 userspn-mb-30">
          <input type="submit" value="<?php echo esc_attr($submit_label); ?>" name="userspn-user-registration-btn"
            id="userspn-user-registration-btn"
            class="userspn-btn userspn-btn" /><?php echo esc_html(USERSPN_Data::userspn_loader()); ?>
        </div>

        <?php $this->userspn_render_social_login_icons(); ?>
      </form>
    <?php else: ?>
      <?php echo do_shortcode('[userspn-call-to-action userspn_call_to_action_icon="emoji_people" userspn_call_to_action_title="' . esc_html(__('You are registered', 'userspn')) . '" userspn_call_to_action_content="' . esc_html(__('You are already registered and logged in the system. So you cannot create a new user. Please close your session to register a new account.', 'userspn')) . '"]'); ?>
    <?php endif ?>
    <?php
    $userspn_return_string = ob_get_contents();
    ob_end_clean();
    return $userspn_return_string;
  }

  public function userspn_profile_save_fields($user_id)
  {
    // Hook callback (user_register/profile_update), not an endpoint:
    // nonce verification belongs to the originating form (UsersPN AJAX
    // dispatcher or wp-admin user screens); the capability check below
    // gates the actual writes.
    // CRITICAL: Skip entirely if this is a userspn AJAX request
    // The AJAX handler already processes and saves all fields correctly
    // This prevents the hook from overwriting the correctly saved data
    $is_userspn_ajax = array_key_exists('userspn_ajax_type', $_POST) || array_key_exists('userspn_ajax_nopriv_type', $_POST);
    if ($is_userspn_ajax) {
      return true; // Exit early - AJAX handler already processed everything
    }

    // No ejecutar durante el checkout de WooCommerce
    if (function_exists('is_checkout') && is_checkout()) {
      return;
    }

    // Skip validation if this is a password reset request (check both POST and GET parameters)
    $userspn_get_action = isset($_GET['action']) ? sanitize_key(wp_unslash($_GET['action'])) : '';
    if ($userspn_get_action === 'resetpassword' || $userspn_get_action === 'lostpassword') {
      return true;
    }

    if (!current_user_can('manage_options') || get_option('userspn_user_register_fields_dashboard') != 'on') {
      return false;
    }

    $userspn_user_register_fields = self::userspn_user_register_get_fields([]);

    foreach ($userspn_user_register_fields as $userspn_user_register_field) {
      $field_id = $userspn_user_register_field['id'];
      $field_id_clear = str_replace('[]', '', $field_id);

      // Check if field exists in POST (try both with and without [])
      $field_value = null;
      if (array_key_exists($field_id, $_POST)) {
        $field_value = wp_unslash($_POST[$field_id]);
      } elseif (array_key_exists($field_id_clear, $_POST)) {
        $field_value = wp_unslash($_POST[$field_id_clear]);
      } else {
        // CRITICAL: For select-multiple fields, if they're not in $_POST, 
        // don't overwrite existing values (they were likely saved by AJAX handler)
        $is_select_multiple = isset($userspn_user_register_field['input']) &&
          $userspn_user_register_field['input'] === 'select' &&
          isset($userspn_user_register_field['multiple']) &&
          $userspn_user_register_field['multiple'] === true;

        if ($is_select_multiple) {
          $field_key = USERSPN_Forms::userspn_sanitizer(wp_unslash($field_id_clear));
          $existing_value = get_user_meta($user_id, $field_key, true);
          if (is_array($existing_value) && !empty($existing_value)) {
            continue; // Skip this field, preserve existing value
          }
        }
      }

      if ($field_value !== null) {
        $field_key = USERSPN_Forms::userspn_sanitizer(wp_unslash($field_id_clear));

        // Handle multiple fields (arrays) - especially select-multiple
        $is_select_multiple = isset($userspn_user_register_field['input']) &&
          $userspn_user_register_field['input'] === 'select' &&
          isset($userspn_user_register_field['multiple']) &&
          $userspn_user_register_field['multiple'] === true;

        // CRITICAL: If select-multiple field is in $_POST but is empty, 
        // and there's an existing value, preserve the existing value
        if ($is_select_multiple && is_array($field_value)) {
          $filtered_value = array_filter($field_value, function ($v) {
            return $v !== '' && $v !== null;
          });
          if (empty($filtered_value)) {
            $existing_value = get_user_meta($user_id, $field_key, true);
            if (is_array($existing_value) && !empty($existing_value)) {
              continue; // Skip this field, preserve existing value
            }
          }
        }

        if ($is_select_multiple && is_array($field_value)) {
          // For select-multiple, sanitize as array
          $sanitized_value = USERSPN_Forms::userspn_sanitizer(
            $field_value,
            'select',
            'select-multiple',
            $userspn_user_register_field
          );
          if (!is_array($sanitized_value)) {
            $sanitized_value = [];
          }
          // Filter empty values and normalize
          $sanitized_value = array_filter($sanitized_value, function ($v) {
            return $v !== '' && $v !== null;
          });
          $all_numeric = !empty($sanitized_value) && count(array_filter($sanitized_value, 'is_numeric')) === count($sanitized_value);
          if ($all_numeric) {
            $sanitized_value = array_map('intval', $sanitized_value);
          }
          $sanitized_value = array_values(array_unique($sanitized_value));
          update_user_meta($user_id, $field_key, $sanitized_value);
        } elseif (is_array($field_value)) {
          // For other array fields (like html_multi), preserve as array
          $sanitized_value = array_map(function ($value) use ($userspn_user_register_field) {
            return USERSPN_Forms::userspn_sanitizer(
              $value,
              $userspn_user_register_field['input'] ?? 'input',
              $userspn_user_register_field['type'] ?? 'text',
              $userspn_user_register_field
            );
          }, $field_value);
          update_user_meta($user_id, $field_key, $sanitized_value);
        } else {
          // For single values, use sanitize_text_field as before
          $sanitized_value = sanitize_text_field($field_value);
          update_user_meta($user_id, $field_key, $sanitized_value);
        }
      }
    }

    // Audit log: profile updated
    if (class_exists('USERSPN_Security')) {
      USERSPN_Security::log_audit_event('profile_updated', 'User profile updated from admin', [
        'target_user_id' => $user_id,
      ], get_current_user_id());
    }
  }

  public function userspn_csv_template($file_name, $header, $body_rows)
  {
    /* echo do_shortcode('[userspn-csv-template]'); */
    $file_name = esc_html(__('Contacts upload template', 'userspn'));
    $header = [esc_html(__('Required', 'userspn')) . ' ' . esc_html(__('Email', 'userspn')), esc_html(__('Role', 'userspn')) . ' ' . 'Please include EXACTLY one of the values shown in the example row separated by the symbol |.'];
    $body_rows = [[esc_html(__('email@test.com', 'userspn')), '[administrator|editor|author|subscriber' . (class_exists('vle_init') ? '|vle_admin|vle_master_trainer|vle_leader|vle_participant' : '') . ']']];

    $userspn_register_fields = self::userspn_user_register_get_fields([]);

    if (!empty($userspn_register_fields)) {
      foreach ($userspn_register_fields as $profile_field) {
        $header_label = ((array_key_exists('required', $profile_field) && $profile_field['required']) ? esc_html(__('Required', 'userspn')) . ': ' : '') . $profile_field['label'];

        switch ($profile_field['input']) {
          case 'input':
            switch ($profile_field['type']) {
              case 'date':
                $header_label .= ' - ' . esc_html(__('Please include data in YEAR-MONTH-DAY format as today is shown in the example.', 'userspn'));
                break;
            }

            break;
          case 'select':
            $header_label .= ' - ' . esc_html(__('Please include EXACTLY one of the values shown in the example row separated by the symbol |.', 'userspn'));
            break;
        }

        $header[] = $header_label;

        switch ($profile_field['input']) {
          case 'input':
            switch ($profile_field['type']) {
              case 'text':
                $body_rows[0][] = esc_html(__('Text for', 'userspn')) . ' ' . $profile_field['label'];
                break;
              case 'number':
                $body_rows[0][] = esc_html(__('Number for', 'userspn')) . ' ' . $profile_field['label'];
                break;
              case 'date':
                $body_rows[0][] = gmdate('Y-m-d');
                break;
              case 'checkbox':
                $body_rows[0][] = '[on|emtpy]';
                break;
              case 'checkbox':
                $body_rows[0][] = esc_html(__('Include "on" for checked of leave the cell empty for unchecked', 'userspn')) . ' ' . $profile_field['label'];
                break;
              default:
                $body_rows[0][] = esc_html(__('Text for', 'userspn')) . ' ' . $profile_field['label'];
                break;
            }

            break;
          case 'select':
            $body_rows[0][] = '[' . implode('|', array_keys($profile_field['options'])) . ']';
            break;
        }
      }
    }

    $path = wp_upload_dir();
    $file_path = $path['path'] . '/' . $file_name . '.csv';

    // Use WP_Filesystem instead of direct PHP filesystem calls
    global $wp_filesystem;
    if (empty($wp_filesystem)) {
      require_once(ABSPATH . '/wp-admin/includes/file.php');
      WP_Filesystem();
    }

    $csv_content = '';
    $csv_content .= $this->array_to_csv_line($header);

    foreach ($body_rows as $body_row) {
      $csv_content .= $this->array_to_csv_line($body_row);
    }

    $wp_filesystem->put_contents($file_path, $csv_content);

    ob_start();
    ?>
    <a href="<?php echo esc_url($path['url'] . '/' . $file_name . '.csv'); ?>"
      class="userspn-csv-template-btn userspn-btn userspn-btn-transparent userspn-btn-mini"><?php esc_html_e('Download CSV template', 'userspn'); ?></a>
    <?php
    $userspn_return_string = ob_get_contents();
    ob_end_clean();
    return $userspn_return_string;
  }

  /**
   * Helper function to convert array to CSV line
   */
  private function array_to_csv_line($array)
  {
    // Use pure PHP implementation without direct filesystem calls
    $output = '';

    foreach ($array as $index => $field) {
      // Escape double quotes and wrap in quotes if needed
      $field = str_replace('"', '""', $field);
      if (strpos($field, ',') !== false || strpos($field, '"') !== false || strpos($field, "\n") !== false) {
        $field = '"' . $field . '"';
      }

      $output .= $field;

      // Add comma separator except for the last element
      if ($index < count($array) - 1) {
        $output .= ',';
      }
    }

    return $output . "\n";
  }

  public function userspn_csv_template_upload()
  {
    /* echo do_shortcode('[userspn-csv-template-upload]'); */
    ?>
    <div class="userspn-p-10">
      <div class="userspn-mb-50">
        <h4><?php esc_html_e('01 - Download a CSV template with the platform specifications.', 'userspn'); ?></h4>
        <div class="userspn-text-align-center"><?php echo do_shortcode('[userspn-csv-template]'); ?></div>
      </div>

      <form action="" method="post">
        <h4><?php esc_html_e('02 - Upload the CSV with the new contacts information.', 'userspn'); ?></h4>
        <input type="file" id="userspn-csv-template-file-upload"
          class="userspn-display-block userspn-csv-template-upload-form"
          aria-label="<?php esc_attr_e('Upload CSV file', 'userspn'); ?>"
          value="<?php esc_html_e('Upload', 'userspn'); ?>" />

        <div class="userspn-text-align-center userspn-mt-30">
          <input type="submit" name="<?php esc_html_e('Upload', 'userspn'); ?>"
            class="userspn-csv-template-upload-btn userspn-btn userspn-btn-transparent userspn-btn-mini" />
        </div>
      </form>
    </div>

    <div id="userspn-csv-template-table" class="userspn-display-none-soft"></div>
    <?php
  }

  public function userspn_csv_template_reader($userspn_file)
  {
    $row = 0;
    $array = [];

    // Use WP_Filesystem instead of direct PHP filesystem calls
    global $wp_filesystem;
    if (empty($wp_filesystem)) {
      require_once(ABSPATH . '/wp-admin/includes/file.php');
      WP_Filesystem();
    }

    $file_content = $wp_filesystem->get_contents($userspn_file);

    if ($file_content !== false) {
      $lines = explode("\n", $file_content);

      foreach ($lines as $line) {
        if (empty(trim($line))) {
          continue;
        }

        $data = str_getcsv($line, ',');
        $num = count($data);

        for ($c = 0; $c < $num; $c++) {
          $array[$row][] = $data[$c] . "<br/>\n";
        }

        $row++;
      }
    }

    if (!empty($array)) {
      ob_start();
      ?>
      <div class="userspn-text-align-center userspn-mt-30 userspn-mb-50">
        <h4><?php esc_html_e('Add contacts', 'userspn'); ?></h4>
        <p><?php esc_html_e('Are you sure to process this contacts and add them to the system?', 'userspn'); ?></p>

        <div class="userspn-display-table userspn-width-100-percent">
          <div
            class="userspn-display-inline-table userspn-width-50-percent userspn-tablet-display-block userspn-tablet-width-100-percent userspn-text-align-center">
            <a href="#" class="userspn-popup-close"><?php esc_html_e('Cancel', 'userspn'); ?></a>
          </div>

          <div
            class="userspn-display-inline-table userspn-width-50-percent userspn-tablet-display-block userspn-tablet-width-100-percent userspn-text-align-center">
            <a href="#" class="userspn-btn userspn-csv-add-contacts"><?php esc_html_e('Add contacts', 'userspn'); ?></a><img
              class="userspn-waiting userspn-display-none-soft"
              src="<?php echo esc_url(plugin_dir_url(__FILE__) . 'assets/ajax-loader.gif'); ?>"
              alt="<?php esc_html_e('Loading...', 'userspn'); ?>" />
          </div>
        </div>
      </div>

      <div class="userspn-mobile-scrollable userspn-mb-50">
        <table class="userspn-data-table">
          <thead>
            <tr>
              <?php foreach ($array[0] as $header_cell): ?>
                <th><?php echo esc_html($header_cell); ?></th>
              <?php endforeach ?>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($array as $index => $body_row): ?>
              <?php if ($index > 0): ?>
                <tr>
                  <?php foreach ($body_row as $body_cell): ?>
                    <td><?php echo esc_html($body_cell); ?></td>
                  <?php endforeach ?>
                </tr>
              <?php endif ?>
            <?php endforeach ?>
          </tbody>
        </table>
      </div>
      <?php
      $userspn_return_string = ob_get_contents();
      ob_end_clean();
      return $userspn_return_string;
    }
  }

  /**
   * Render the WooCommerce tab content with sub-tabs.
   *
   * @since 1.2.0
   */
  public static function userspn_render_wc_tab() {
    if (!class_exists('WooCommerce') || !is_user_logged_in()) {
      return;
    }

    $menu_items = wc_get_account_menu_items();
    unset($menu_items['dashboard'], $menu_items['customer-logout']);

    $wc_endpoint_options = [
      'downloads'       => 'userspn_wc_downloads',
      'edit-address'    => 'userspn_wc_edit_address',
      'payment-methods' => 'userspn_wc_payment_methods',
      'edit-account'    => 'userspn_wc_edit_account',
    ];
    foreach ($wc_endpoint_options as $endpoint => $option_key) {
      if (get_option($option_key) !== 'on') {
        unset($menu_items[$endpoint]);
      }
    }

    if (empty($menu_items)) {
      return;
    }

    $first_endpoint = key($menu_items);
    ?>
    <div class="userspn-wc-wrapper">
      <div class="userspn-wc-subtabs">
        <?php foreach ($menu_items as $endpoint => $label): ?>
          <div class="userspn-wc-subtab-link<?php echo ($endpoint === $first_endpoint) ? ' active' : ''; ?>"
            data-userspn-wc-endpoint="<?php echo esc_attr($endpoint); ?>">
            <?php echo esc_html($label); ?>
          </div>
        <?php endforeach; ?>
      </div>

      <div class="userspn-wc-subtab-content">
        <?php self::userspn_render_wc_endpoint($first_endpoint); ?>
      </div>
    </div>
    <?php
  }

  /**
   * Render a WooCommerce My Account endpoint content.
   *
   * @since 1.2.0
   * @param string $endpoint The WooCommerce endpoint slug.
   */
  public static function userspn_render_wc_endpoint($endpoint) {
    if (!class_exists('WooCommerce') || !is_user_logged_in()) {
      return;
    }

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
    if (!in_array($endpoint, $allowed_endpoints, true)) {
      return;
    }

    echo '<div class="woocommerce userspn-wc-endpoint-content">';

    switch ($endpoint) {
      case 'orders':
        woocommerce_account_orders(1);
        break;

      case 'downloads':
        woocommerce_account_downloads();
        break;

      case 'edit-address':
        WC_Shortcode_My_Account::edit_address();
        break;

      case 'payment-methods':
        woocommerce_account_payment_methods();
        break;

      case 'edit-account':
        WC_Shortcode_My_Account::edit_account();
        break;
    }

    echo '</div>';
  }
}


if (!function_exists('userspn_get_profile_field_sections')) {
  /**
   * Public API for the other PN suite plugins: the extra profile
   * fields grouped by sections. Wrapper of
   * USERSPN_Functions_User::userspn_user_register_get_field_sections();
   * see that method for the exact return structure.
   *
   * @return array List of sections, each with 'id', 'label', 'order'
   *               and 'fields' (field configs with 'id' as the user
   *               meta key, 'label', 'input', 'type', 'required' and
   *               'section' keys).
   */
  function userspn_get_profile_field_sections()
  {
    if (!class_exists('USERSPN_Functions_User')) {
      return [];
    }
    return USERSPN_Functions_User::userspn_user_register_get_field_sections();
  }
}
