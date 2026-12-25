<?php
if (!defined('ABSPATH')) {
    exit;
}
/**
 * Plugin menus manager.
 *
 * This class defines plugin menus, both in dashboard or in front-end.
 *
 * @link       padresenlanube.com/
 * @since      1.0.0
 * @package    USERSPN
 * @subpackage USERSPN/includes
 * @author     Padres en la Nube <info@padresenlanube.com>
 */
class USERSPN_Notifications {
  public function userspn_notifications_init() {
    // Process newsletter activation if requested
    $userspn_action = isset($_GET['userspn_action']) ? sanitize_key(wp_unslash($_GET['userspn_action'])) : '';
    if ($userspn_action === 'userspn_newsletter_activation') {
      $this->process_newsletter_activation();
    }
  }
  
  /**
   * Process newsletter activation
   */
  private function process_newsletter_activation() {
    // Check if newsletter activation is enabled
    if (get_option('userspn_newsletter_activation') !== 'on') {
      wp_safe_redirect(home_url('?userspn_notice=userspn_newsletter_activation_disabled'));exit();
    }
    
    // Validate and sanitize nonce
    if (isset($_GET['userspn_newsletter_activation_nonce']) && 
        wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['userspn_newsletter_activation_nonce'])), 'userspn_newsletter_activation')) {
      
      // Validate and sanitize user ID
      if (isset($_GET['user']) && is_numeric($_GET['user'])) {
        $user_id = absint(wp_unslash($_GET['user']));
        
        // Verify user exists
        $user = get_user_by('ID', $user_id);
        if ($user) {
          // Check if user is already activated
          $already_active = get_user_meta($user_id, 'userspn_newsletter_active', true);
          if ($already_active) {
            wp_safe_redirect(home_url('?userspn_notice=userspn_newsletter_activation_already'));exit();
          }
          
          update_user_meta($user_id, 'userspn_newsletter_active', current_time('timestamp'));
          update_user_meta($user_id, 'userspn_notifications', 'on');

          // Send welcome email after activation
          try {
            $plugin_user = new USERSPN_Functions_User();
            $plugin_user->userspn_send_newsletter_email($user_id);
          } catch (Exception $e) {
            // Silent fail for email sending
          }

          wp_safe_redirect(home_url('?userspn_notice=userspn_newsletter_activation_success'));exit();
        }
      }
    } else {
      // Check if nonce is expired
      if (isset($_GET['userspn_newsletter_activation_nonce'])) {
        $nonce_value = sanitize_text_field(wp_unslash($_GET['userspn_newsletter_activation_nonce']));
        $nonce_tick = wp_verify_nonce($nonce_value, 'userspn_newsletter_activation');
        if ($nonce_tick === false) {
          wp_safe_redirect(home_url('?userspn_notice=userspn_newsletter_activation_expired'));exit();
        }
      }
    }
    
    // If any validation fails, redirect to error
    wp_safe_redirect(home_url('?userspn_notice=userspn_newsletter_activation_error'));exit();
  }
  
  public function userspn_wp_body_open() {
    // Validate and sanitize login parameter
    $userspn_login = '';
    if (isset($_GET['userspn_login']) && !empty($_GET['userspn_login'])) {
      $userspn_login = sanitize_text_field(wp_unslash($_GET['userspn_login']));
    }
    
    // Validate and sanitize notice parameter
    $userspn_notice = '';
    if (isset($_GET['userspn_notice']) && !empty($_GET['userspn_notice'])) {
      $userspn_notice = sanitize_key(wp_unslash($_GET['userspn_notice']));
    }

    ?>

      <?php if (!empty($userspn_notice)): ?>
        <div id="userspn-popup-notice" class="userspn-popup userspn-popup-size-small userspn-display-none-soft" role="dialog" aria-modal="true">
          <?php
            switch ($userspn_notice) {
              case 'userspn_newsletter_activation_success':
                ?>
                  <div class="userspn-popup-content userspn-text-align-center">
                    <div class="userspn-p-30">
                      <p class="userspn-alert userspn-alert-success"><?php esc_html_e('Congratulations! Your email has been activated successfully.', 'userspn'); ?></p>
                    </div>
                  </div>
                <?php
                break;
              case 'userspn_newsletter_activation_already':
                ?>
                  <div class="userspn-popup-content userspn-text-align-center">
                    <div class="userspn-p-30">
                      <p class="userspn-alert userspn-alert-warning"><?php esc_html_e('Your email is already activated. No further action is needed.', 'userspn'); ?></p>
                    </div>
                  </div>
                <?php
                break;
              case 'userspn_newsletter_activation_expired':
                ?>
                  <div class="userspn-popup-content userspn-text-align-center">
                    <div class="userspn-p-30">
                      <p class="userspn-alert userspn-alert-error"><?php esc_html_e('The activation link has expired. Please request a new activation email.', 'userspn'); ?></p>
                    </div>
                  </div>
                <?php
                break;
              case 'userspn_newsletter_activation_disabled':
                ?>
                  <div class="userspn-popup-content userspn-text-align-center">
                    <div class="userspn-p-30">
                      <p class="userspn-alert userspn-alert-error"><?php esc_html_e('Newsletter activation is currently disabled. Please contact the administrator.', 'userspn'); ?></p>
                    </div>
                  </div>
                <?php
                break;
              case 'userspn_newsletter_activation_error':
                ?>
                  <div class="userspn-popup-content userspn-text-align-center">
                    <div class="userspn-p-30">
                      <p class="userspn-alert userspn-alert-error"><?php esc_html_e('Oppps! We are not able to verify your account. Please try to subscribe again or contact us.', 'userspn'); ?></p>
                    </div>
                  </div>
                <?php
                break;
            }
          ?>
        </div>
      <?php endif ?>
    <?php
  }
  
  /**
   * Debug method to show notification init status in footer
   */
  public function userspn_debug_footer() {
    // Method kept for potential future use
  }

  // =====================================================================
  // Suite notification preferences (since 1.1.92)
  //
  // Suite contract:
  // - Catalog: apply_filters('pn_notification_catalog', $default) returns
  //   [ plugin_slug => [ 'label' => string, 'events' => [
  //       event_slug => [ 'label' => string,
  //                       'default_channels' => ['email', ...],
  //                       // optional: 'description' => string,
  //                       // optional: 'channels' => subset of channels
  //                       //           this event can ever use ] ] ] ]
  // - Preferences: user meta 'pn_notification_preferences' =
  //   [plugin][event][channel] = bool. Missing entries fall back to the
  //   event default_channels (email on for transactional events, every
  //   other channel off until the user opts in).
  // - Destinations/consent: user meta 'pn_notification_destinations' =
  //   [ 'telegram_chat_id' => string, 'whatsapp_phone' => string,
  //     'sms_phone' => string, 'consent' => [channel => unix timestamp] ].
  // - Master opt-out: the legacy user meta 'userspn_notifications'
  //   ('on'/'off'); only an explicit 'off' blocks everything.
  // - Senders check userspn_notification_allowed($user_id, $plugin,
  //   $event, $channel) (or USERSPN_Notifications::is_allowed()) and read
  //   the destination with userspn_notification_destination().
  // =====================================================================

  const PREFS_META = 'pn_notification_preferences';
  const DEST_META = 'pn_notification_destinations';
  const INTEGRATIONS_OPTION = 'userspn_suite_notification_integrations';

  /** Channels supported by the whole suite, in display order. */
  public static function channels() {
    return [
      'email' => __('Email', 'userspn'),
      'telegram' => __('Telegram', 'userspn'),
      'whatsapp' => __('WhatsApp', 'userspn'),
      'sms' => __('SMS', 'userspn'),
    ];
  }

  private static function event($label, $default_channels, $description = '') {
    $event = ['label' => $label, 'default_channels' => $default_channels];
    if ($description !== '') {
      $event['description'] = $description;
    }
    return $event;
  }

  /**
   * Default catalog for the PN suite. Transactional events default to
   * email on; marketing/reminder events default to everything off.
   * Other plugins add or replace their own entries through the
   * 'pn_notification_catalog' filter.
   */
  public static function default_catalog() {
    return [
      'pn-customers-manager' => [
        'label' => __('Customers Manager (CRM)', 'userspn'),
        'events' => [
          'client_created' => self::event(__('New client created', 'userspn'), ['email']),
          'new_lead' => self::event(__('New lead received', 'userspn'), ['email']),
          'lead_assigned' => self::event(__('Lead assigned to you', 'userspn'), ['email']),
          'follow_up_reminder' => self::event(__('Follow-up reminder', 'userspn'), ['email']),
          'invoice_created' => self::event(__('Invoice created', 'userspn'), ['email']),
          'campaign_activity' => self::event(__('Campaign activity summary', 'userspn'), []),
        ],
      ],
      'mailpn' => [
        'label' => __('MailPN', 'userspn'),
        'events' => [
          'subscription_confirmed' => self::event(__('Subscription confirmed', 'userspn'), ['email']),
          'automation_alert' => self::event(__('Automation alert', 'userspn'), ['email']),
          'campaign_sent' => self::event(__('Campaign sent report', 'userspn'), []),
          'newsletter' => self::event(__('Newsletter and marketing emails', 'userspn'), [], __('Marketing messages. Off until you opt in.', 'userspn')),
        ],
      ],
      'pn-tasks-manager' => [
        'label' => __('Tasks Manager', 'userspn'),
        'events' => [
          'task_assigned' => self::event(__('Task assigned to you', 'userspn'), ['email']),
          'task_due_reminder' => self::event(__('Task due reminder', 'userspn'), ['email']),
          'booking_created' => self::event(__('Booking created', 'userspn'), ['email']),
          'booking_confirmed' => self::event(__('Appointment booked', 'userspn'), ['email']),
          'booking_reminder' => self::event(__('Appointment reminder', 'userspn'), ['email']),
          'booking_cancelled' => self::event(__('Appointment cancelled', 'userspn'), ['email']),
          'task_completed' => self::event(__('Task completed', 'userspn'), []),
        ],
      ],
      'pn-cookies-manager' => [
        'label' => __('Cookies Manager', 'userspn'),
        'events' => [
          'compliance_alert' => self::event(__('Compliance alert', 'userspn'), ['email']),
          'consent_recorded' => self::event(__('Consent recorded', 'userspn'), []),
          'scan_alert' => self::event(__('Cookie scan alert', 'userspn'), ['email']),
          'consent_report' => self::event(__('Consent report', 'userspn'), []),
        ],
      ],
      'pn-learning-manager' => [
        'label' => __('Learning Manager', 'userspn'),
        'events' => [
          'enrollment_created' => self::event(__('Course enrollment', 'userspn'), ['email']),
          'course_completed' => self::event(__('Course completed', 'userspn'), ['email']),
          'course_enrolled' => self::event(__('Course enrolment confirmed', 'userspn'), ['email']),
          'certificate_issued' => self::event(__('Certificate issued', 'userspn'), ['email']),
          'quiz_result' => self::event(__('Quiz result', 'userspn'), ['email']),
          'lesson_reminder' => self::event(__('Lesson reminder', 'userspn'), []),
        ],
      ],
      'userspn' => [
        'label' => __('Users Manager', 'userspn'),
        'events' => [
          'security_alert' => self::event(__('Security alert', 'userspn'), ['email'], __('Sign-in and account security notices.', 'userspn')),
          'account_updates' => self::event(__('Account updates', 'userspn'), ['email']),
          'login_alert' => self::event(__('New sign-in alert', 'userspn'), []),
        ],
      ],
      'pn-suite-pro' => [
        'label' => __('Suite Pro', 'userspn'),
        'events' => [
          'licence_expiring' => self::event(__('Licence expiring soon', 'userspn'), ['email']),
          'licence_renewed' => self::event(__('Licence renewed', 'userspn'), ['email']),
          'suite_updates' => self::event(__('Suite product updates', 'userspn'), []),
        ],
      ],
    ];
  }

  /**
   * Sanitized catalog after the 'pn_notification_catalog' filter.
   * Malformed entries from other plugins are dropped, never trusted.
   */
  public static function catalog() {
    $catalog = apply_filters('pn_notification_catalog', self::default_catalog());
    if (!is_array($catalog)) {
      return [];
    }
    $channels = array_keys(self::channels());
    $clean = [];
    foreach ($catalog as $plugin => $plugin_data) {
      $plugin = sanitize_key((string) $plugin);
      if ($plugin === '' || !is_array($plugin_data) || empty($plugin_data['events']) || !is_array($plugin_data['events'])) {
        continue;
      }
      $events = [];
      foreach ($plugin_data['events'] as $event_slug => $event_data) {
        $event_slug = sanitize_key((string) $event_slug);
        if ($event_slug === '' || !is_array($event_data)) {
          continue;
        }
        $defaults = [];
        if (!empty($event_data['default_channels']) && is_array($event_data['default_channels'])) {
          $defaults = array_values(array_intersect($channels, array_map('sanitize_key', $event_data['default_channels'])));
        }
        $event_channels = $channels;
        if (!empty($event_data['channels']) && is_array($event_data['channels'])) {
          $event_channels = array_values(array_intersect($channels, array_map('sanitize_key', $event_data['channels'])));
          if (empty($event_channels)) {
            continue;
          }
          $defaults = array_values(array_intersect($defaults, $event_channels));
        }
        $events[$event_slug] = [
          'label' => isset($event_data['label']) ? sanitize_text_field((string) $event_data['label']) : $event_slug,
          'description' => isset($event_data['description']) ? sanitize_text_field((string) $event_data['description']) : '',
          'default_channels' => $defaults,
          'channels' => $event_channels,
        ];
      }
      if (empty($events)) {
        continue;
      }
      $clean[$plugin] = [
        'label' => isset($plugin_data['label']) ? sanitize_text_field((string) $plugin_data['label']) : $plugin,
        'events' => $events,
      ];
    }
    return $clean;
  }

  /** Stored preferences for a user ([plugin][event][channel] = bool). */
  public static function preferences($user_id) {
    $prefs = get_user_meta((int) $user_id, self::PREFS_META, true);
    return is_array($prefs) ? $prefs : [];
  }

  /** Stored destinations + consent timestamps for a user. */
  public static function destinations($user_id) {
    $dest = get_user_meta((int) $user_id, self::DEST_META, true);
    if (!is_array($dest)) {
      $dest = [];
    }
    return [
      'telegram_chat_id' => isset($dest['telegram_chat_id']) ? (string) $dest['telegram_chat_id'] : '',
      'whatsapp_phone' => isset($dest['whatsapp_phone']) ? (string) $dest['whatsapp_phone'] : '',
      'sms_phone' => isset($dest['sms_phone']) ? (string) $dest['sms_phone'] : '',
      'consent' => isset($dest['consent']) && is_array($dest['consent']) ? $dest['consent'] : [],
    ];
  }

  /** Destination address for a channel ('' when not set). */
  public static function destination($user_id, $channel) {
    $user_id = (int) $user_id;
    $channel = sanitize_key((string) $channel);
    if ($channel === 'email') {
      $user = get_userdata($user_id);
      return $user ? (string) $user->user_email : '';
    }
    $dest = self::destinations($user_id);
    if ($channel === 'telegram') {
      return $dest['telegram_chat_id'];
    }
    if ($channel === 'whatsapp') {
      return $dest['whatsapp_phone'];
    }
    if ($channel === 'sms') {
      return $dest['sms_phone'];
    }
    return '';
  }

  public static function has_consent($user_id, $channel) {
    $channel = sanitize_key((string) $channel);
    if ($channel === 'email') {
      return true;
    }
    $dest = self::destinations($user_id);
    return !empty($dest['consent'][$channel]);
  }

  /**
   * Whether $channel may be used to notify $user_id about
   * $plugin/$event. Unknown plugin/event/channel returns false:
   * senders must register their events in the catalog filter.
   */
  public static function is_allowed($user_id, $plugin, $event, $channel) {
    $user_id = (int) $user_id;
    $plugin = sanitize_key((string) $plugin);
    $event = sanitize_key((string) $event);
    $channel = sanitize_key((string) $channel);
    if ($user_id <= 0 || !isset(self::channels()[$channel])) {
      return false;
    }
    $catalog = self::catalog();
    if (!isset($catalog[$plugin]['events'][$event])) {
      return false;
    }
    $event_data = $catalog[$plugin]['events'][$event];
    if (!in_array($channel, $event_data['channels'], true)) {
      return false;
    }
    // Master opt-out: only an explicit 'off' blocks (legacy users who
    // never saved the switch keep receiving transactional email).
    if (metadata_exists('user', $user_id, 'userspn_notifications')
        && get_user_meta($user_id, 'userspn_notifications', true) !== 'on') {
      return false;
    }
    $prefs = self::preferences($user_id);
    if (isset($prefs[$plugin][$event][$channel])) {
      $allowed = (bool) $prefs[$plugin][$event][$channel];
    } else {
      $allowed = in_array($channel, $event_data['default_channels'], true);
    }
    if (!$allowed) {
      return false;
    }
    if (!self::channel_available($plugin, $channel)) {
      return false;
    }
    if ($channel !== 'email') {
      if (self::destination($user_id, $channel) === '' || !self::has_consent($user_id, $channel)) {
        return false;
      }
    }
    return true;
  }

  /** Effective on/off shown in the profile tab (preference or default). */
  public static function effective_preference($user_id, $plugin, $event, $channel, $catalog = null) {
    if ($catalog === null) {
      $catalog = self::catalog();
    }
    if (!isset($catalog[$plugin]['events'][$event])) {
      return false;
    }
    $prefs = self::preferences($user_id);
    if (isset($prefs[$plugin][$event][$channel])) {
      return (bool) $prefs[$plugin][$event][$channel];
    }
    return in_array($channel, $catalog[$plugin]['events'][$event]['default_channels'], true);
  }

  // =====================================================================
  // Suite Integrations (admin): one shared API connection per channel
  // for the whole suite, plus a per-plugin on/off matrix for the
  // non-email channels. Secrets live in their own options, encrypted
  // with the suite enc:v1: pattern (USERSPN_Security), masked in the
  // UI and excluded from settings exports. Non-secret config lives in
  // self::INTEGRATIONS_OPTION and is never exported either (it is not
  // part of USERSPN_Settings::get_options()).
  // =====================================================================

  /** Secret option keys per channel (see USERSPN_Security). */
  public static function secret_option_keys() {
    return [
      'telegram' => ['userspn_suite_telegram_bot_token'],
      'whatsapp' => ['userspn_suite_whatsapp_access_token'],
      'sms' => ['userspn_suite_sms_twilio_account_sid', 'userspn_suite_sms_twilio_auth_token'],
    ];
  }

  public static function integrations_config() {
    $config = get_option(self::INTEGRATIONS_OPTION, []);
    if (!is_array($config)) {
      $config = [];
    }
    $defaults = [
      'channels' => [
        'telegram' => ['enabled' => false, 'bot_username' => '', 'status' => '', 'status_detail' => '', 'checked_at' => 0],
        'whatsapp' => ['enabled' => false, 'phone_number_id' => '', 'business_account_id' => '', 'status' => '', 'status_detail' => '', 'checked_at' => 0],
        'sms' => ['enabled' => false, 'from_number' => '', 'status' => '', 'status_detail' => '', 'checked_at' => 0],
      ],
      'plugins' => [],
    ];
    foreach ($defaults['channels'] as $channel => $channel_defaults) {
      $stored = isset($config['channels'][$channel]) && is_array($config['channels'][$channel]) ? $config['channels'][$channel] : [];
      $defaults['channels'][$channel] = array_merge($channel_defaults, array_intersect_key($stored, $channel_defaults));
      $defaults['channels'][$channel]['enabled'] = !empty($defaults['channels'][$channel]['enabled']);
    }
    if (!empty($config['plugins']) && is_array($config['plugins'])) {
      foreach ($config['plugins'] as $plugin => $plugin_channels) {
        if (!is_array($plugin_channels)) {
          continue;
        }
        foreach (['telegram', 'whatsapp', 'sms'] as $channel) {
          if (isset($plugin_channels[$channel])) {
            $defaults['plugins'][sanitize_key((string) $plugin)][$channel] = (bool) $plugin_channels[$channel];
          }
        }
      }
    }
    return $defaults;
  }

  private static function save_integrations_config($config) {
    update_option(self::INTEGRATIONS_OPTION, $config, false);
  }

  private static function secret_value($option_key) {
    if (class_exists('USERSPN_Security')) {
      return USERSPN_Security::get_secret_option($option_key);
    }
    $value = get_option($option_key, '');
    return is_string($value) ? $value : '';
  }

  /** Whether every credential/identifier a channel needs is present. */
  public static function channel_configured($channel) {
    $config = self::integrations_config();
    switch ($channel) {
      case 'email':
        return true;
      case 'telegram':
        return self::secret_value('userspn_suite_telegram_bot_token') !== '';
      case 'whatsapp':
        return self::secret_value('userspn_suite_whatsapp_access_token') !== ''
          && $config['channels']['whatsapp']['phone_number_id'] !== '';
      case 'sms':
        return self::secret_value('userspn_suite_sms_twilio_account_sid') !== ''
          && self::secret_value('userspn_suite_sms_twilio_auth_token') !== ''
          && $config['channels']['sms']['from_number'] !== '';
    }
    return false;
  }

  /**
   * Whether the site can send on $channel for $plugin right now:
   * email always; other channels need the admin switch on, complete
   * credentials and the per-plugin matrix allowing it.
   */
  public static function channel_available($plugin, $channel) {
    $channel = sanitize_key((string) $channel);
    if ($channel === 'email') {
      return true;
    }
    if (!in_array($channel, ['telegram', 'whatsapp', 'sms'], true)) {
      return false;
    }
    $config = self::integrations_config();
    if (empty($config['channels'][$channel]['enabled'])) {
      return false;
    }
    $plugin = sanitize_key((string) $plugin);
    if (isset($config['plugins'][$plugin][$channel]) && !$config['plugins'][$plugin][$channel]) {
      return false;
    }
    return self::channel_configured($channel);
  }

  /** not_configured | untested | connected | error */
  public static function channel_status($channel) {
    if ($channel === 'email') {
      return 'connected';
    }
    if (!self::channel_configured($channel)) {
      return 'not_configured';
    }
    $config = self::integrations_config();
    $status = isset($config['channels'][$channel]['status']) ? $config['channels'][$channel]['status'] : '';
    return in_array($status, ['connected', 'error'], true) ? $status : 'untested';
  }

  public static function channel_status_label($channel) {
    switch (self::channel_status($channel)) {
      case 'connected':
        return __('Connected', 'userspn');
      case 'error':
        return __('Connection error', 'userspn');
      case 'untested':
        return __('Configured, not tested yet', 'userspn');
      default:
        return __('Not configured', 'userspn');
    }
  }

  private static function store_channel_status($channel, $status, $detail) {
    $config = self::integrations_config();
    if (!isset($config['channels'][$channel])) {
      return;
    }
    $config['channels'][$channel]['status'] = $status;
    $config['channels'][$channel]['status_detail'] = sanitize_text_field((string) $detail);
    $config['channels'][$channel]['checked_at'] = time();
    self::save_integrations_config($config);
  }

  /**
   * Read-only connection check. Never sends a message; without
   * credentials it returns immediately without any network request.
   * Returns ['status' => ..., 'message' => ...].
   */
  public static function test_connection($channel) {
    $channel = sanitize_key((string) $channel);
    if (!current_user_can('manage_options')) {
      return ['status' => 'error', 'message' => __('You do not have permission to do this.', 'userspn')];
    }
    if ($channel === 'email') {
      $message = class_exists('MAILPN')
        ? __('Email is sent through MailPN.', 'userspn')
        : __('Email is sent through WordPress (wp_mail). Install MailPN for templates and tracking.', 'userspn');
      return ['status' => 'connected', 'message' => $message];
    }
    if (!in_array($channel, ['telegram', 'whatsapp', 'sms'], true)) {
      return ['status' => 'error', 'message' => __('Unknown channel.', 'userspn')];
    }
    if (!self::channel_configured($channel)) {
      self::store_channel_status($channel, 'not_configured', '');
      return ['status' => 'not_configured', 'message' => __('Add the credentials and save before testing. Nothing was sent.', 'userspn')];
    }

    $config = self::integrations_config();
    $secrets = [];
    foreach (self::secret_option_keys()[$channel] as $option_key) {
      $secrets[] = self::secret_value($option_key);
    }
    $response = null;
    if ($channel === 'telegram') {
      $response = wp_remote_get(
        'https://api.telegram.org/bot' . $secrets[0] . '/getMe',
        ['timeout' => 10]
      );
    } elseif ($channel === 'whatsapp') {
      $response = wp_remote_get(
        'https://graph.facebook.com/v21.0/' . rawurlencode($config['channels']['whatsapp']['phone_number_id']) . '?fields=display_phone_number,verified_name',
        ['timeout' => 10, 'headers' => ['Authorization' => 'Bearer ' . $secrets[0]]]
      );
    } else {
      $response = wp_remote_get(
        'https://api.twilio.com/2010-04-01/Accounts/' . rawurlencode($secrets[0]) . '.json',
        ['timeout' => 10, 'headers' => ['Authorization' => 'Basic ' . base64_encode($secrets[0] . ':' . $secrets[1])]]
      );
    }

    if (is_wp_error($response)) {
      $message = $response->get_error_message();
      foreach ($secrets as $secret) {
        if ($secret !== '') {
          $message = str_replace($secret, '***', $message);
        }
      }
      self::store_channel_status($channel, 'error', $message);
      return ['status' => 'error', 'message' => $message];
    }

    $code = (int) wp_remote_retrieve_response_code($response);
    $body = json_decode((string) wp_remote_retrieve_body($response), true);
    $ok = false;
    $detail = '';
    if ($channel === 'telegram' && $code === 200 && !empty($body['ok'])) {
      $ok = true;
      $detail = isset($body['result']['username']) ? '@' . sanitize_text_field($body['result']['username']) : '';
    } elseif ($channel === 'whatsapp' && $code === 200 && !empty($body['id'])) {
      $ok = true;
      $detail = isset($body['display_phone_number']) ? sanitize_text_field($body['display_phone_number']) : '';
      if (!empty($body['verified_name'])) {
        $detail = trim($detail . ' (' . sanitize_text_field($body['verified_name']) . ')');
      }
    } elseif ($channel === 'sms' && $code === 200 && !empty($body['sid'])) {
      $ok = true;
      $detail = isset($body['friendly_name']) ? sanitize_text_field($body['friendly_name']) : '';
    }

    if ($ok) {
      self::store_channel_status($channel, 'connected', $detail);
      return [
        'status' => 'connected',
        'message' => $detail !== ''
          /* translators: %s: account/bot name returned by the provider. */
          ? sprintf(__('Connected as %s. No message was sent.', 'userspn'), $detail)
          : __('Connected. No message was sent.', 'userspn'),
      ];
    }

    $provider_message = '';
    if (is_array($body)) {
      if (!empty($body['description'])) {
        $provider_message = (string) $body['description'];
      } elseif (!empty($body['error']['message'])) {
        $provider_message = (string) $body['error']['message'];
      } elseif (!empty($body['message'])) {
        $provider_message = (string) $body['message'];
      }
    }
    foreach ($secrets as $secret) {
      if ($secret !== '') {
        $provider_message = str_replace($secret, '***', $provider_message);
      }
    }
    $message = $provider_message !== ''
      ? sanitize_text_field($provider_message)
      /* translators: %d: HTTP status code returned by the provider. */
      : sprintf(__('The provider answered with HTTP %d.', 'userspn'), $code);
    self::store_channel_status($channel, 'error', $message);
    return ['status' => 'error', 'message' => $message];
  }


  /** Destination prefilled for an admin test message (never saved). */
  public static function default_test_destination($channel) {
    $channel = sanitize_key((string) $channel);
    $destination = self::destination(get_current_user_id(), $channel);
    if ($destination !== '' || $channel !== 'telegram') {
      return $destination;
    }
    // Fallback: the default chat configured for MailPN notifications.
    $raw = get_option('pn_suite_integrations', []);
    if (is_array($raw)) {
      foreach (['default_chat_id', 'telegram_chat_id', 'telegram_default_chat_id'] as $key) {
        if (!empty($raw['telegram'][$key]) && is_scalar($raw['telegram'][$key])) {
          return self::normalize_telegram_chat_id((string) $raw['telegram'][$key]);
        }
        if (!empty($raw[$key]) && is_scalar($raw[$key])) {
          return self::normalize_telegram_chat_id((string) $raw[$key]);
        }
      }
    }
    return '';
  }

  private static function masked_destination($destination) {
    $destination = (string) $destination;
    $length = strlen($destination);
    if ($length <= 4) {
      return $destination;
    }
    return str_repeat('•', min(6, $length - 4)) . substr($destination, -4);
  }

  /** Approved WhatsApp template configured for MailPN, if any. */
  private static function whatsapp_template_config() {
    $raw = get_option('pn_suite_integrations', []);
    $get = function ($key, $aliases = []) use ($raw) {
      if (is_array($raw) && isset($raw['whatsapp'][$key]) && is_scalar($raw['whatsapp'][$key])) {
        return (string) $raw['whatsapp'][$key];
      }
      foreach ($aliases as $alias) {
        if (is_array($raw) && isset($raw[$alias]) && is_scalar($raw[$alias])) {
          return (string) $raw[$alias];
        }
      }
      return '';
    };
    $language = $get('template_language', ['whatsapp_template_language']);
    $version = $get('api_version', ['whatsapp_api_version']);
    return [
      'template_name' => sanitize_text_field($get('template_name', ['whatsapp_template_name', 'whatsapp_template'])),
      'template_language' => preg_match('/^[a-z]{2,3}(_[A-Z]{2})?$/', $language) ? $language : 'en_US',
      'template_parameters' => $get('template_parameters', ['whatsapp_template_parameters']) ?: '{title},{body}',
      'api_version' => preg_match('/^v\d+\.\d+$/', $version) ? $version : 'v21.0',
    ];
  }

  /**
   * Send a real test message to $destination (or the current admin's
   * configured destination when empty) on Telegram or WhatsApp.
   * Administrators only; the AJAX handler also verifies the nonce.
   * Returns ['status' => ..., 'message' => ...].
   */
  /**
   * Decode HTML entities (&amp;, &euro;, &nbsp;, ...) before text
   * leaves WordPress: Telegram, WhatsApp and SMS are plain text and
   * would show the entity literally ("Reset &amp; Grow").
   * Guard: pn-external-channels-entity-decode-20261220.
   */
  private static function decode_entities($text) {
    return html_entity_decode((string) $text, ENT_QUOTES, 'UTF-8');
  }

  public static function send_test_message($channel, $destination = '') {
    $channel = sanitize_key((string) $channel);
    if (!current_user_can('manage_options')) {
      return ['status' => 'error', 'message' => __('You do not have permission to do this.', 'userspn')];
    }
    if (!in_array($channel, ['telegram', 'whatsapp'], true)) {
      return ['status' => 'error', 'message' => __('Unknown channel.', 'userspn')];
    }
    if (!self::channel_configured($channel)) {
      return ['status' => 'not_configured', 'message' => __('Add the credentials and save before sending a test message. Nothing was sent.', 'userspn')];
    }
    $destination = trim((string) $destination);
    if ($destination === '') {
      $destination = self::default_test_destination($channel);
    }
    if ($destination === '') {
      return ['status' => 'error', 'message' => __('Add a test destination first: your Telegram chat ID or WhatsApp phone, in your profile Notifications tab or in the test field here.', 'userspn')];
    }
    $normalized = $channel === 'telegram'
      ? self::normalize_telegram_chat_id($destination)
      : self::normalize_phone($destination);
    if ($normalized === '') {
      return ['status' => 'error', 'message' => $channel === 'telegram'
        ? __('Enter a valid Telegram chat ID (numbers, groups are negative) or @channel.', 'userspn')
        : __('Enter a valid WhatsApp phone in international format, for example +34600123456.', 'userspn')];
    }
    $destination = $normalized;

    // One test per admin and channel every 20 seconds.
    $rate_key = 'userspn_int_test_' . $channel . '_' . get_current_user_id();
    if (get_transient($rate_key)) {
      return ['status' => 'error', 'message' => __('Wait a few seconds before sending another test message.', 'userspn')];
    }
    set_transient($rate_key, 1, 20);

    $site_name = self::decode_entities(get_bloginfo('name'));
    $channel_label = self::channels()[$channel];
    /* translators: 1: site name, 2: channel name (Telegram or WhatsApp). */
    $text = sprintf(__('Test message from %1$s. If you can read this, %2$s notifications are working.', 'userspn'), $site_name, $channel_label);
    $config = self::integrations_config();
    $secret = self::secret_value(self::secret_option_keys()[$channel][0]);

    if ($channel === 'telegram') {
      $response = wp_remote_post(
        'https://api.telegram.org/bot' . $secret . '/sendMessage',
        [
          'timeout' => 15,
          'headers' => ['Content-Type' => 'application/json'],
          'body' => wp_json_encode([
            'chat_id' => $destination,
            'text' => $text,
            'disable_web_page_preview' => true,
          ]),
        ]
      );
    } else {
      $template = self::whatsapp_template_config();
      $to = preg_replace('/\D+/', '', $destination);
      if ($template['template_name'] !== '') {
        $user = wp_get_current_user();
        $values = [
          '{title}' => __('Test message', 'userspn'),
          '{body}' => $text,
          '{url}' => home_url('/'),
          '{site_name}' => $site_name,
          '{user_name}' => $user ? self::decode_entities($user->display_name) : '',
        ];
        $parameters = [];
        foreach (explode(',', $template['template_parameters']) as $placeholder) {
          $placeholder = trim($placeholder);
          if ($placeholder === '') {
            continue;
          }
          $value = isset($values[$placeholder]) ? $values[$placeholder] : $placeholder;
          $value = trim(preg_replace('/\s+/', ' ', (string) $value));
          $parameters[] = ['type' => 'text', 'text' => $value === '' ? '-' : $value];
        }
        $payload = [
          'messaging_product' => 'whatsapp',
          'to' => $to,
          'type' => 'template',
          'template' => [
            'name' => $template['template_name'],
            'language' => ['code' => $template['template_language']],
          ],
        ];
        if ($parameters) {
          $payload['template']['components'] = [['type' => 'body', 'parameters' => $parameters]];
        }
      } else {
        // Free-form text: Meta only delivers it inside an open
        // 24-hour customer window.
        $payload = [
          'messaging_product' => 'whatsapp',
          'to' => $to,
          'type' => 'text',
          'text' => ['body' => $text],
        ];
      }
      $response = wp_remote_post(
        'https://graph.facebook.com/' . $template['api_version'] . '/'
          . rawurlencode($config['channels']['whatsapp']['phone_number_id']) . '/messages',
        [
          'timeout' => 15,
          'headers' => [
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer ' . $secret,
          ],
          'body' => wp_json_encode($payload),
        ]
      );
    }

    $audit = function ($ok) use ($channel, $destination) {
      if (class_exists('USERSPN_Security') && method_exists('USERSPN_Security', 'log_audit_event')) {
        USERSPN_Security::log_audit_event(
          'suite_integration_test_message',
          'Suite integration test message ' . ($ok ? 'sent' : 'failed'),
          ['channel' => $channel, 'destination_hash' => hash('sha256', $destination)],
          get_current_user_id()
        );
      }
    };

    if (is_wp_error($response)) {
      $message = str_replace($secret, '***', $response->get_error_message());
      self::store_channel_status($channel, 'error', $message);
      $audit(false);
      return ['status' => 'error', 'message' => $message];
    }

    $code = (int) wp_remote_retrieve_response_code($response);
    $body = json_decode((string) wp_remote_retrieve_body($response), true);
    $ok = $channel === 'telegram'
      ? ($code === 200 && !empty($body['ok']))
      : ($code >= 200 && $code < 300 && !empty($body['messages'][0]['id']));
    if ($ok) {
      self::store_channel_status($channel, 'connected', self::masked_destination($destination));
      $audit(true);
      return [
        'status' => 'connected',
        /* translators: 1: masked destination, 2: channel name. */
        'message' => sprintf(__('Test message sent to %1$s. Check your %2$s app.', 'userspn'), self::masked_destination($destination), $channel_label),
      ];
    }

    $provider_message = '';
    if (is_array($body)) {
      if (!empty($body['description'])) {
        $provider_message = (string) $body['description'];
      } elseif (!empty($body['error']['message'])) {
        $provider_message = (string) $body['error']['message'];
      } elseif (!empty($body['message'])) {
        $provider_message = (string) $body['message'];
      }
    }
    $provider_message = str_replace($secret, '***', $provider_message);
    $message = $provider_message !== ''
      ? sanitize_text_field($provider_message)
      /* translators: %d: HTTP status code returned by the provider. */
      : sprintf(__('The provider answered with HTTP %d.', 'userspn'), $code);
    self::store_channel_status($channel, 'error', $message);
    $audit(false);
    return ['status' => 'error', 'message' => $message];
  }

  // =====================================================================
  // Saving (AJAX handlers live in USERSPN_Ajax; nonce + capability are
  // re-checked here so the methods are safe to call from anywhere).
  // =====================================================================

  /** Normalize a phone to E.164 (+34600123456) or return ''. */
  public static function normalize_phone($raw) {
    $phone = preg_replace('/[\s\-().]/', '', trim((string) $raw));
    return preg_match('/^\+[1-9]\d{7,14}$/', $phone) ? $phone : '';
  }

  /** Telegram chat ID (numeric, groups are negative) or @channel. */
  public static function normalize_telegram_chat_id($raw) {
    $chat_id = trim((string) $raw);
    if (preg_match('/^-?\d{5,20}$/', $chat_id) || preg_match('/^@[A-Za-z0-9_]{5,32}$/', $chat_id)) {
      return $chat_id;
    }
    return '';
  }

  /**
   * Save the profile Notifications tab for $user_id from $_POST.
   * Returns ['success' => bool, 'message' => string].
   */
  public static function save_preferences_from_request($user_id) {
    $user_id = (int) $user_id;
    if (!is_user_logged_in() || $user_id <= 0
        || ($user_id !== get_current_user_id() && !current_user_can('edit_user', $user_id))) {
      return ['success' => false, 'message' => __('You do not have permission to do this.', 'userspn')];
    }
    $nonce = isset($_POST['pn_notification_nonce']) ? sanitize_text_field(wp_unslash($_POST['pn_notification_nonce'])) : '';
    if (!wp_verify_nonce($nonce, 'userspn_notification_preferences_' . $user_id)) {
      return ['success' => false, 'message' => __('Security check failed. Reload the page and try again.', 'userspn')];
    }

    $catalog = self::catalog();
    $channels = array_keys(self::channels());

    // Destinations + consent first: invalid formats abort the save.
    $dest = self::destinations($user_id);
    $raw_telegram = isset($_POST['pn_dest_telegram']) ? sanitize_text_field(wp_unslash($_POST['pn_dest_telegram'])) : '';
    $raw_whatsapp = isset($_POST['pn_dest_whatsapp']) ? sanitize_text_field(wp_unslash($_POST['pn_dest_whatsapp'])) : '';
    $raw_sms = isset($_POST['pn_dest_sms']) ? sanitize_text_field(wp_unslash($_POST['pn_dest_sms'])) : '';

    $new_dest = $dest;
    if ($raw_telegram === '') {
      $new_dest['telegram_chat_id'] = '';
    } else {
      $new_dest['telegram_chat_id'] = self::normalize_telegram_chat_id($raw_telegram);
      if ($new_dest['telegram_chat_id'] === '') {
        return ['success' => false, 'message' => __('Enter a valid Telegram chat ID (numbers only, for example 123456789) or a public @channel name.', 'userspn')];
      }
    }
    foreach (['whatsapp' => $raw_whatsapp, 'sms' => $raw_sms] as $channel => $raw_phone) {
      $key = $channel . '_phone';
      if ($raw_phone === '') {
        $new_dest[$key] = '';
      } else {
        $new_dest[$key] = self::normalize_phone($raw_phone);
        if ($new_dest[$key] === '') {
          return ['success' => false, 'message' => __('Enter phone numbers in international format, for example +34600123456.', 'userspn')];
        }
      }
    }
    $destination_keys = ['telegram' => 'telegram_chat_id', 'whatsapp' => 'whatsapp_phone', 'sms' => 'sms_phone'];
    foreach ($destination_keys as $channel => $key) {
      $consent_given = !empty($_POST['pn_consent_' . $channel]);
      if ($consent_given && $new_dest[$key] !== '') {
        // Keep the original consent date unless the destination changed.
        if (empty($dest['consent'][$channel]) || $dest[$key] !== $new_dest[$key]) {
          $new_dest['consent'][$channel] = time();
        }
      } else {
        unset($new_dest['consent'][$channel]);
      }
    }

    // Preferences: only toggles actually rendered (pn_prefs_present)
    // are updated, so channels the admin has disabled keep the user's
    // previous choice instead of being silently reset.
    $prefs = self::preferences($user_id);
    $present = isset($_POST['pn_prefs_present']) && is_array($_POST['pn_prefs_present'])
      ? array_map('sanitize_text_field', wp_unslash($_POST['pn_prefs_present'])) : [];
    // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nested toggles are allowlisted against the catalog below.
    $submitted = isset($_POST['pn_prefs']) && is_array($_POST['pn_prefs']) ? wp_unslash($_POST['pn_prefs']) : [];
    foreach ($present as $entry) {
      $parts = explode('|', $entry);
      if (count($parts) !== 3) {
        continue;
      }
      list($plugin, $event, $channel) = array_map('sanitize_key', $parts);
      if (!isset($catalog[$plugin]['events'][$event]) || !in_array($channel, $channels, true)
          || !in_array($channel, $catalog[$plugin]['events'][$event]['channels'], true)) {
        continue;
      }
      $prefs[$plugin][$event][$channel] = !empty($submitted[$plugin][$event][$channel]);
    }

    // Per-plugin master switches: every rendered plugin sends a
    // pn_plugin_present marker. When its switch comes back off, every
    // preference of that plugin is forced off, whatever the individual
    // toggles say. When it comes back on, the individual toggles
    // submitted above are respected as they are (nothing is invented
    // for a section the user never opened).
    $plugins_present = isset($_POST['pn_plugin_present']) && is_array($_POST['pn_plugin_present'])
      ? array_map('sanitize_text_field', wp_unslash($_POST['pn_plugin_present'])) : [];
    // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- master switches are allowlisted against the catalog below.
    $plugins_enabled = isset($_POST['pn_plugin_enabled']) && is_array($_POST['pn_plugin_enabled']) ? wp_unslash($_POST['pn_plugin_enabled']) : [];
    foreach ($plugins_present as $plugin_key) {
      $plugin_key = sanitize_key($plugin_key);
      if (!isset($catalog[$plugin_key]['events'])) {
        continue;
      }
      if (!empty($plugins_enabled[$plugin_key])) {
        continue;
      }
      foreach ($catalog[$plugin_key]['events'] as $event_key => $event_item) {
        foreach ((array) $event_item['channels'] as $event_channel) {
          $prefs[$plugin_key][$event_key][$event_channel] = false;
        }
      }
    }

    update_user_meta($user_id, self::PREFS_META, $prefs);
    update_user_meta($user_id, self::DEST_META, $new_dest);

    if (isset($_POST['pn_master_present'])) {
      update_user_meta($user_id, 'userspn_notifications', !empty($_POST['pn_master']) ? 'on' : 'off');
    }
    if (class_exists('Polylang') && isset($_POST['pn_lang'])) {
      $lang = sanitize_key(wp_unslash($_POST['pn_lang']));
      $slugs = function_exists('pll_languages_list') ? pll_languages_list(['hide_empty' => false, 'fields' => 'slug']) : [];
      if (in_array($lang, (array) $slugs, true)) {
        update_user_meta($user_id, 'userspn_lang', $lang);
      }
    }

    // Warn (without blocking the save) when an enabled channel cannot
    // actually deliver yet: no destination, no consent, or the admin
    // has not connected that channel.
    $warnings = [];
    foreach (['telegram', 'whatsapp', 'sms'] as $channel) {
      $wants_channel = false;
      foreach ($catalog as $plugin => $plugin_data) {
        foreach ($plugin_data['events'] as $event => $event_data) {
          if (self::effective_preference($user_id, $plugin, $event, $channel, $catalog)) {
            $wants_channel = true;
            break 2;
          }
        }
      }
      if (!$wants_channel) {
        continue;
      }
      $label = self::channels()[$channel];
      if ($new_dest[$destination_keys[$channel]] === '' || empty($new_dest['consent'][$channel])) {
        /* translators: %s: channel name (Telegram, WhatsApp or SMS). */
        $warnings[] = sprintf(__('%s is switched on for some events, but you will not receive anything there until you add your destination and tick the consent box.', 'userspn'), $label);
      }
    }

    $message = __('Notification preferences saved.', 'userspn');
    if (!empty($warnings)) {
      $message .= ' ' . implode(' ', $warnings);
    }
    return ['success' => true, 'message' => $message];
  }

  /**
   * Save the admin Suite Integrations section from $_POST.
   * Returns ['success' => bool, 'message' => string].
   */
  public static function save_integrations_from_request() {
    if (!current_user_can('manage_options')) {
      return ['success' => false, 'message' => __('You do not have permission to do this.', 'userspn')];
    }
    $nonce = isset($_POST['pn_integrations_nonce']) ? sanitize_text_field(wp_unslash($_POST['pn_integrations_nonce'])) : '';
    if (!wp_verify_nonce($nonce, 'userspn_suite_integrations')) {
      return ['success' => false, 'message' => __('Security check failed. Reload the page and try again.', 'userspn')];
    }
    if (!class_exists('USERSPN_Security')) {
      return ['success' => false, 'message' => __('Security check failed. Reload the page and try again.', 'userspn')];
    }

    $config = self::integrations_config();
    $changed = ['telegram' => false, 'whatsapp' => false, 'sms' => false];

    // Non-secret fields, validated before anything is stored.
    $bot_username = isset($_POST['pn_int_telegram_bot_username']) ? sanitize_text_field(wp_unslash($_POST['pn_int_telegram_bot_username'])) : '';
    if ($bot_username !== '' && !preg_match('/^@?[A-Za-z0-9_]{5,32}$/', $bot_username)) {
      return ['success' => false, 'message' => __('Enter a valid Telegram bot username, for example @MySiteBot.', 'userspn')];
    }
    $phone_number_id = isset($_POST['pn_int_whatsapp_phone_number_id']) ? sanitize_text_field(wp_unslash($_POST['pn_int_whatsapp_phone_number_id'])) : '';
    if ($phone_number_id !== '' && !preg_match('/^\d{5,25}$/', $phone_number_id)) {
      return ['success' => false, 'message' => __('The WhatsApp phone number ID must contain digits only. You will find it in Meta for Developers, under WhatsApp > API Setup.', 'userspn')];
    }
    $business_account_id = isset($_POST['pn_int_whatsapp_business_account_id']) ? sanitize_text_field(wp_unslash($_POST['pn_int_whatsapp_business_account_id'])) : '';
    if ($business_account_id !== '' && !preg_match('/^\d{5,25}$/', $business_account_id)) {
      return ['success' => false, 'message' => __('The WhatsApp business account ID must contain digits only.', 'userspn')];
    }
    $from_raw = isset($_POST['pn_int_sms_from_number']) ? sanitize_text_field(wp_unslash($_POST['pn_int_sms_from_number'])) : '';
    $from_number = '';
    if ($from_raw !== '') {
      $from_number = self::normalize_phone($from_raw);
      if ($from_number === '' && preg_match('/^MG[0-9a-fA-F]{32}$/', trim($from_raw))) {
        $from_number = trim($from_raw);
      }
      if ($from_number === '') {
        return ['success' => false, 'message' => __('Enter the Twilio sender as an international number, for example +34600123456, or a Messaging Service SID (MG…).', 'userspn')];
      }
    }

    if ($config['channels']['telegram']['bot_username'] !== $bot_username) {
      $changed['telegram'] = true;
    }
    if ($config['channels']['whatsapp']['phone_number_id'] !== $phone_number_id
        || $config['channels']['whatsapp']['business_account_id'] !== $business_account_id) {
      $changed['whatsapp'] = true;
    }
    if ($config['channels']['sms']['from_number'] !== $from_number) {
      $changed['sms'] = true;
    }
    $config['channels']['telegram']['bot_username'] = $bot_username;
    $config['channels']['whatsapp']['phone_number_id'] = $phone_number_id;
    $config['channels']['whatsapp']['business_account_id'] = $business_account_id;
    $config['channels']['sms']['from_number'] = $from_number;
    foreach (['telegram', 'whatsapp', 'sms'] as $channel) {
      $config['channels'][$channel]['enabled'] = !empty($_POST['pn_int_' . $channel . '_enabled']);
    }

    // Secrets: masked values keep the stored secret; empty clears it.
    // They are only written after every validation below passes.
    $secret_fields = [
      'telegram' => ['userspn_suite_telegram_bot_token' => 'pn_int_telegram_bot_token'],
      'whatsapp' => ['userspn_suite_whatsapp_access_token' => 'pn_int_whatsapp_access_token'],
      'sms' => [
        'userspn_suite_sms_twilio_account_sid' => 'pn_int_sms_account_sid',
        'userspn_suite_sms_twilio_auth_token' => 'pn_int_sms_auth_token',
      ],
    ];
    $pending_secrets = [];
    $effective_secrets = [];
    foreach ($secret_fields as $channel => $fields) {
      foreach ($fields as $option_key => $field) {
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- secret values are only unslashed and trimmed; sanitizing would alter the credential.
        $value = isset($_POST[$field]) && is_scalar($_POST[$field]) ? trim(wp_unslash($_POST[$field])) : '';
        $prepared = USERSPN_Security::prepare_secret_for_storage($option_key, $value);
        if ($prepared === null) {
          $effective_secrets[$option_key] = self::secret_value($option_key);
        } else {
          $pending_secrets[$option_key] = $prepared;
          $effective_secrets[$option_key] = $value;
          $changed[$channel] = true;
        }
      }
    }

    // A channel can only be switched on with complete credentials.
    $complete = [
      'telegram' => $effective_secrets['userspn_suite_telegram_bot_token'] !== '',
      'whatsapp' => $effective_secrets['userspn_suite_whatsapp_access_token'] !== '' && $phone_number_id !== '',
      'sms' => $effective_secrets['userspn_suite_sms_twilio_account_sid'] !== ''
        && $effective_secrets['userspn_suite_sms_twilio_auth_token'] !== '' && $from_number !== '',
    ];
    foreach (['telegram', 'whatsapp', 'sms'] as $channel) {
      if ($config['channels'][$channel]['enabled'] && !$complete[$channel]) {
        /* translators: %s: channel name (Telegram, WhatsApp or SMS). */
        return ['success' => false, 'message' => sprintf(__('Add the %s credentials before switching the channel on. Nothing was saved.', 'userspn'), self::channels()[$channel])];
      }
    }

    foreach ($pending_secrets as $option_key => $prepared) {
      update_option($option_key, $prepared, false);
    }

    // Per-plugin matrix (non-email channels). Only rendered toggles
    // are updated; new catalog plugins default to allowed.
    $catalog = self::catalog();
    $present = isset($_POST['pn_int_matrix_present']) && is_array($_POST['pn_int_matrix_present'])
      ? array_map('sanitize_text_field', wp_unslash($_POST['pn_int_matrix_present'])) : [];
    // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- matrix toggles are allowlisted against the catalog below.
    $matrix = isset($_POST['pn_int_matrix']) && is_array($_POST['pn_int_matrix']) ? wp_unslash($_POST['pn_int_matrix']) : [];
    foreach ($present as $entry) {
      $parts = explode('|', $entry);
      if (count($parts) !== 2) {
        continue;
      }
      list($plugin, $channel) = array_map('sanitize_key', $parts);
      if (!isset($catalog[$plugin]) || !in_array($channel, ['telegram', 'whatsapp', 'sms'], true)) {
        continue;
      }
      $config['plugins'][$plugin][$channel] = !empty($matrix[$plugin][$channel]);
    }

    foreach (['telegram', 'whatsapp', 'sms'] as $channel) {
      if (!$complete[$channel]) {
        $config['channels'][$channel]['status'] = 'not_configured';
        $config['channels'][$channel]['status_detail'] = '';
      } elseif ($changed[$channel]) {
        $config['channels'][$channel]['status'] = '';
        $config['channels'][$channel]['status_detail'] = '';
        $config['channels'][$channel]['checked_at'] = 0;
      }
    }
    self::save_integrations_config($config);

    if (class_exists('USERSPN_Security') && method_exists('USERSPN_Security', 'log_audit_event')) {
      USERSPN_Security::log_audit_event('suite_integrations_changed', 'Suite notification integrations updated', [
        'enabled' => [
          'telegram' => $config['channels']['telegram']['enabled'],
          'whatsapp' => $config['channels']['whatsapp']['enabled'],
          'sms' => $config['channels']['sms']['enabled'],
        ],
      ], get_current_user_id());
    }
    return ['success' => true, 'message' => __('Suite integrations saved. Test the connection or send a test message to verify each channel.', 'userspn')];
  }

  // =====================================================================
  // Profile tab rendering ([userspn-notifications] shortcode)
  // =====================================================================

  private static function switch_html($name, $checked, $disabled, $label) {
    return '<label class="userspn-switch"><input type="checkbox" class="userspn-checkbox userspn-checkbox-switch" name="'
      . esc_attr($name) . '" value="1" ' . checked($checked, true, false) . ' ' . disabled($disabled, true, false)
      . ' aria-label="' . esc_attr($label) . '"><span class="userspn-slider userspn-round"></span></label>';
  }

  /**
   * The one central preferences form. Rendered identically in the
   * profile popup Notifications tab, in WordPress profile settings
   * (profile.php / user-edit.php) and via [userspn-notifications];
   * every copy reads and writes the same user meta through the same
   * AJAX save, so the places can never drift apart. $atts may carry
   * 'user_id' (own account, or another user with edit_user) and
   * 'embedded' => true when printed inside another <form> (the WP
   * profile screen), where a nested form would be invalid HTML.
   */
  public function userspn_notifications($atts = []) {
    $atts = is_array($atts) ? $atts : [];
    $user_id = !empty($atts['user_id']) ? (int) $atts['user_id'] : get_current_user_id();
    $embedded = !empty($atts['embedded']);
    if (!$user_id || !is_user_logged_in()
        || ($user_id !== get_current_user_id() && !current_user_can('edit_user', $user_id))) {
      return '<p class="userspn-alert">' . esc_html__('Log in to manage your notification preferences.', 'userspn') . '</p>';
    }
    $instance = function_exists('wp_unique_id') ? wp_unique_id('pn-notif-') : 'pn-notif-' . $user_id;

    $catalog = self::catalog();
    $channels = self::channels();
    $dest = self::destinations($user_id);
    $master_on = !metadata_exists('user', $user_id, 'userspn_notifications')
      || get_user_meta($user_id, 'userspn_notifications', true) === 'on';

    ob_start();
    // Apply filter to allow other plugins to add content before the notifications form
    echo wp_kses_post(apply_filters('userspn_notifications_before_form', '', $user_id));
    ?>
    <?php if ($embedded): ?>
    <div class="userspn-notification-preferences-form userspn-mt-30"
      data-ajax-url="<?php echo esc_url(admin_url('admin-ajax.php')); ?>"
      data-ajax-nonce="<?php echo esc_attr(wp_create_nonce('userspn-nonce')); ?>"
      data-user-id="<?php echo esc_attr($user_id); ?>">
    <?php else: ?>
    <form class="userspn-notification-preferences-form userspn-mt-30" method="post"
      data-ajax-url="<?php echo esc_url(admin_url('admin-ajax.php')); ?>"
      data-ajax-nonce="<?php echo esc_attr(wp_create_nonce('userspn-nonce')); ?>"
      data-user-id="<?php echo esc_attr($user_id); ?>">
    <?php endif; ?>
      <?php wp_nonce_field('userspn_notification_preferences_' . $user_id, 'pn_notification_nonce'); ?>
      <input type="hidden" name="pn_master_present" value="1">

      <div class="userspn-pn-notif-master">
        <div>
          <strong><?php esc_html_e('Receive notifications', 'userspn'); ?></strong>
          <p><small><?php esc_html_e('Master switch for the whole PN suite. Switch it off and we will not send you anything on any channel, whatever the options below say.', 'userspn'); ?></small></p>
        </div>
        <?php echo self::switch_html('pn_master', $master_on, false, __('Receive notifications', 'userspn')); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_attr/checked above. ?>
      </div>

      <?php if (class_exists('Polylang')): ?>
        <?php
        $current_lang = get_user_meta($user_id, 'userspn_lang', true);
        $languages = pll_languages_list(['hide_empty' => false, 'fields' => []]);
        ?>
        <div class="userspn-pn-notif-lang">
          <strong><?php esc_html_e('Notifications language', 'userspn'); ?></strong>
          <?php foreach ((array) $languages as $language): ?>
            <label>
              <input type="radio" name="pn_lang" value="<?php echo esc_attr($language->slug); ?>" <?php checked($current_lang, $language->slug); ?>>
              <?php echo esc_html($language->name . ' (' . $language->slug . ')'); ?>
            </label>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <h4><?php esc_html_e('Where we can reach you', 'userspn'); ?></h4>
      <p><small><?php esc_html_e('Email uses your account address. For Telegram, WhatsApp and SMS, add your destination and tick the consent box: without both, nothing is sent on that channel even if you switch events on below. Untick consent at any time to stop that channel.', 'userspn'); ?></small></p>

      <div class="userspn-pn-notif-destinations">
        <div class="userspn-pn-notif-destination">
          <label for="pn_dest_telegram-<?php echo esc_attr($instance); ?>"><strong><?php esc_html_e('Telegram chat ID', 'userspn'); ?></strong></label>
          <input type="text" id="pn_dest_telegram-<?php echo esc_attr($instance); ?>" name="pn_dest_telegram" class="userspn-input userspn-width-100-percent"
            value="<?php echo esc_attr($dest['telegram_chat_id']); ?>" placeholder="123456789" autocomplete="off">
          <small><?php esc_html_e('Open Telegram, message the site bot once, then paste the numeric chat ID it gives you (or a public @channel name).', 'userspn'); ?></small>
          <label class="userspn-pn-notif-consent">
            <input type="checkbox" name="pn_consent_telegram" value="1" <?php checked(!empty($dest['consent']['telegram'])); ?>>
            <?php esc_html_e('I agree to receive PN suite notifications on Telegram at this chat ID.', 'userspn'); ?>
          </label>
        </div>

        <div class="userspn-pn-notif-destination">
          <label for="pn_dest_whatsapp-<?php echo esc_attr($instance); ?>"><strong><?php esc_html_e('WhatsApp phone', 'userspn'); ?></strong></label>
          <input type="tel" id="pn_dest_whatsapp-<?php echo esc_attr($instance); ?>" name="pn_dest_whatsapp" class="userspn-input userspn-width-100-percent"
            value="<?php echo esc_attr($dest['whatsapp_phone']); ?>" placeholder="+34600123456" autocomplete="tel">
          <small><?php esc_html_e('International format with country code, for example +34600123456.', 'userspn'); ?></small>
          <label class="userspn-pn-notif-consent">
            <input type="checkbox" name="pn_consent_whatsapp" value="1" <?php checked(!empty($dest['consent']['whatsapp'])); ?>>
            <?php esc_html_e('I agree to receive PN suite notifications on WhatsApp at this number.', 'userspn'); ?>
          </label>
        </div>

        <div class="userspn-pn-notif-destination">
          <label for="pn_dest_sms-<?php echo esc_attr($instance); ?>"><strong><?php esc_html_e('SMS phone', 'userspn'); ?></strong></label>
          <input type="tel" id="pn_dest_sms-<?php echo esc_attr($instance); ?>" name="pn_dest_sms" class="userspn-input userspn-width-100-percent"
            value="<?php echo esc_attr($dest['sms_phone']); ?>" placeholder="+34600123456" autocomplete="tel">
          <small><?php esc_html_e('International format with country code, for example +34600123456. It can be the same number as WhatsApp.', 'userspn'); ?></small>
          <label class="userspn-pn-notif-consent">
            <input type="checkbox" name="pn_consent_sms" value="1" <?php checked(!empty($dest['consent']['sms'])); ?>>
            <?php esc_html_e('I agree to receive PN suite notifications by SMS at this number.', 'userspn'); ?>
          </label>
        </div>
      </div>

      <h4><?php esc_html_e('What you receive, per plugin and channel', 'userspn'); ?></h4>
      <p><small><?php esc_html_e('Transactional notices default to email on; everything else is off until you switch it on. Channels the site has not connected yet are shown disabled and keep your previous choice.', 'userspn'); ?> <?php esc_html_e('Each plugin starts collapsed: open it to see its events, or use its switch to turn all of its notifications on or off at once.', 'userspn'); ?></small></p>

      <?php foreach ($catalog as $plugin => $plugin_data): ?>
        <?php
        $plugin_body_id = $instance . '-plugin-' . sanitize_key($plugin);
        $plugin_any_on = false;
        foreach ($plugin_data['events'] as $event_key => $event_item) {
          foreach ((array) $event_item['channels'] as $event_channel) {
            if (self::effective_preference($user_id, $plugin, $event_key, $event_channel, $catalog)) {
              $plugin_any_on = true;
              break 2;
            }
          }
        }
        ?>
        <div class="userspn-pn-notif-plugin userspn-pn-notif-collapsed<?php echo $plugin_any_on ? '' : ' userspn-pn-notif-plugin-off'; ?>" data-plugin="<?php echo esc_attr($plugin); ?>">
          <input type="hidden" name="pn_plugin_present[]" value="<?php echo esc_attr($plugin); ?>">
          <div class="userspn-pn-notif-plugin-head">
            <button type="button" class="userspn-pn-notif-toggle" aria-expanded="false" aria-controls="<?php echo esc_attr($plugin_body_id); ?>" aria-label="<?php echo esc_attr(sprintf(/* translators: %s: plugin name. */ __('Notification settings for %s', 'userspn'), $plugin_data['label'])); ?>">
              <span class="userspn-pn-notif-chevron" aria-hidden="true"></span>
              <strong><?php echo esc_html($plugin_data['label']); ?></strong>
            </button>
            <?php echo self::switch_html('pn_plugin_enabled[' . $plugin . ']', $plugin_any_on, false, sprintf(/* translators: %s: plugin name. */ __('%s notifications', 'userspn'), $plugin_data['label'])); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_attr/checked above. ?>
          </div>
          <div class="userspn-pn-notif-plugin-body" id="<?php echo esc_attr($plugin_body_id); ?>" hidden>
          <div class="userspn-pn-notif-plugin-tools">
            <button type="button" class="userspn-btn userspn-btn-mini userspn-btn-transparent userspn-pn-notif-bulk" data-bulk="email"><?php esc_html_e('Email only', 'userspn'); ?></button>
            <button type="button" class="userspn-btn userspn-btn-mini userspn-btn-transparent userspn-pn-notif-bulk" data-bulk="off"><?php esc_html_e('All off', 'userspn'); ?></button>
          </div>
          <div class="userspn-pn-notif-table-wrap">
            <table class="userspn-pn-notif-table">
              <thead>
                <tr>
                  <th><?php esc_html_e('Event', 'userspn'); ?></th>
                  <?php foreach ($channels as $channel => $channel_label): ?>
                    <th><?php echo esc_html($channel_label); ?></th>
                  <?php endforeach; ?>
                </tr>
              </thead>
              <tbody>
              <?php foreach ($plugin_data['events'] as $event => $event_data): ?>
                <tr>
                  <td>
                    <?php echo esc_html($event_data['label']); ?>
                    <?php if ($event_data['description'] !== ''): ?>
                      <br><small><?php echo esc_html($event_data['description']); ?></small>
                    <?php endif; ?>
                  </td>
                  <?php foreach ($channels as $channel => $channel_label): ?>
                    <td>
                      <?php if (!in_array($channel, $event_data['channels'], true)): ?>
                        <span aria-hidden="true">—</span>
                      <?php else: ?>
                        <?php
                        $available = self::channel_available($plugin, $channel);
                        $checked = self::effective_preference($user_id, $plugin, $event, $channel, $catalog);
                        if ($available) {
                          echo '<input type="hidden" name="pn_prefs_present[]" value="' . esc_attr($plugin . '|' . $event . '|' . $channel) . '">';
                        }
                        /* translators: 1: event name, 2: channel name. */
                        $toggle_label = sprintf(__('%1$s by %2$s', 'userspn'), $event_data['label'], $channel_label);
                        echo self::switch_html('pn_prefs[' . $plugin . '][' . $event . '][' . $channel . ']', $checked, !$available, $toggle_label); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_attr/checked above.
                        if (!$available) {
                          echo '<br><small>' . esc_html__('Not connected yet', 'userspn') . '</small>';
                        }
                        ?>
                      <?php endif; ?>
                    </td>
                  <?php endforeach; ?>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          </div>
        </div>
      <?php endforeach; ?>

      <p class="userspn-pn-notif-feedback" role="status" aria-live="polite"></p>
      <div class="userspn-text-align-right">
        <?php if ($embedded): ?>
          <button type="button" class="userspn-btn userspn-pn-notif-save"><?php esc_html_e('Save options', 'userspn'); ?></button>
        <?php else: ?>
          <input type="submit" class="userspn-btn" value="<?php esc_attr_e('Save options', 'userspn'); ?>">
        <?php endif; ?>
      </div>
    <?php echo $embedded ? '</div>' : '</form>'; ?>
    <?php
    return ob_get_clean();
  }

  /**
   * Same central form in WordPress profile settings, so users (and
   * admins editing a user) can change preferences from settings or
   * from the profile popup indistinctly. Respects the existing
   * 'userspn_user_notifications' site switch.
   */
  public function render_profile_screen_section($user) {
    if (get_option('userspn_user_notifications') !== 'on' || !isset($user->ID)) {
      return;
    }
    wp_enqueue_script('userspn-notifications', USERSPN_URL . 'assets/js/userspn-notifications.js', ['jquery'], USERSPN_VERSION, true);
    wp_enqueue_style('userspn', USERSPN_URL . 'assets/css/userspn.css', [], ( defined( 'USERSPN_DIR' ) && file_exists( USERSPN_DIR . 'assets/css/userspn.css' ) ? filemtime( USERSPN_DIR . 'assets/css/userspn.css' ) : ( USERSPN_VERSION ) ));
    ?>
    <h2 id="userspn-notification-preferences"><?php esc_html_e('Suite notification preferences', 'userspn'); ?></h2>
    <p><?php esc_html_e('These are the same preferences as the Notifications tab in your profile popup: change them in either place and both stay in sync.', 'userspn'); ?></p>
    <?php
    echo $this->userspn_notifications(['user_id' => (int) $user->ID, 'embedded' => true]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- form markup escaped field by field.
  }

  // =====================================================================
  // Admin Suite Integrations rendering (UsersPN settings screen)
  // =====================================================================

  private static function masked_secret($option_key) {
    if (class_exists('USERSPN_Security')) {
      return USERSPN_Security::mask_secret(self::secret_value($option_key));
    }
    return '';
  }

  private static function status_badge($channel) {
    $status = self::channel_status($channel);
    $config = self::integrations_config();
    $detail = $channel !== 'email' && isset($config['channels'][$channel]['status_detail'])
      ? $config['channels'][$channel]['status_detail'] : '';
    $html = '<span class="userspn-pn-int-status userspn-pn-int-status-' . esc_attr($status) . '">'
      . esc_html(self::channel_status_label($channel)) . '</span>';
    if ($detail !== '') {
      $html .= ' <small>' . esc_html($detail) . '</small>';
    }
    if ($channel !== 'email' && !empty($config['channels'][$channel]['checked_at'])) {
      $html .= '<br><small>' . esc_html(sprintf(
        /* translators: %s: date and time of the last connection test. */
        __('Last tested: %s', 'userspn'),
        date_i18n(get_option('date_format') . ' ' . get_option('time_format'), (int) $config['channels'][$channel]['checked_at'])
      )) . '</small>';
    }
    return $html;
  }

  /**
   * Suite Integrations section for the UsersPN settings screen.
   * Administrators only; its own form/AJAX save, separate from the
   * generic settings form, so credentials never ride the generic
   * options save or the settings export.
   */
  public static function render_integrations_section() {
    if (!current_user_can('manage_options')) {
      return;
    }
    wp_enqueue_script('userspn-notifications', USERSPN_URL . 'assets/js/userspn-notifications.js', ['jquery'], USERSPN_VERSION, true);
    $config = self::integrations_config();
    $catalog = self::catalog();
    $channels = self::channels();
    ?>
    <?php // pn-suite-integrations-settings-section-20261220: a settings section, saved by the settings Save button ?>
    <div id="userspn-suite-integrations" class="userspn-toggle-wrapper userspn-section-wrapper userspn-position-relative userspn-suite-integrations"
      data-ajax-url="<?php echo esc_url(admin_url('admin-ajax.php')); ?>"
      data-ajax-nonce="<?php echo esc_attr(wp_create_nonce('userspn-nonce')); ?>">
      <a href="#" class="userspn-toggle userspn-width-100-percent userspn-text-decoration-none">
        <div class="userspn-display-table userspn-width-100-percent userspn-mb-20">
          <div class="userspn-display-inline-table userspn-width-90-percent">
            <label class="userspn-cursor-pointer userspn-mb-20 userspn-color-main-0"><?php esc_html_e('Suite Integrations', 'userspn'); ?></label>
          </div>
          <div class="userspn-display-inline-table userspn-width-10-percent userspn-text-align-right">
            <i class="material-icons-outlined userspn-cursor-pointer userspn-color-main-0">add</i>
          </div>
        </div>
      </a>
      <div class="userspn-content userspn-pl-10 userspn-toggle-content userspn-mb-20 userspn-display-none-soft">
      <p><?php esc_html_e('Your own notification preferences live in one central place: the Notifications tab of your profile popup, or your WordPress profile settings. Both edit the same data.', 'userspn'); ?>
        <a href="<?php echo esc_url(admin_url('profile.php#userspn-notification-preferences')); ?>"><?php esc_html_e('Open your notification preferences', 'userspn'); ?></a></p>
      <p><?php esc_html_e('Connect the notification channels shared by the whole PN suite. Users choose per plugin, event and channel in their profile Notifications tab; nothing is sent on Telegram, WhatsApp or SMS until the channel is connected here and the user has added a destination and given consent. API keys are stored encrypted, shown masked, and never included in settings exports.', 'userspn'); ?></p>

        <?php wp_nonce_field('userspn_suite_integrations', 'pn_integrations_nonce'); ?>

        <h3><?php esc_html_e('Email', 'userspn'); ?></h3>
        <p>
          <?php echo self::status_badge('email'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in status_badge(). ?>
          <br><small><?php echo class_exists('MAILPN')
            ? esc_html__('MailPN is active and sends suite email.', 'userspn')
            : esc_html__('MailPN is not active; suite email falls back to WordPress (wp_mail).', 'userspn'); ?></small>
          <button type="button" class="button userspn-pn-int-test" data-channel="email"><?php esc_html_e('Test connection', 'userspn'); ?></button>
          <span class="userspn-pn-int-test-result" data-channel="email" role="status" aria-live="polite"></span>
        </p>

        <h3><?php esc_html_e('Telegram bot', 'userspn'); ?></h3>
        <p><?php echo self::status_badge('telegram'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in status_badge(). ?></p>
        <p>
          <label>
            <input type="checkbox" name="pn_int_telegram_enabled" value="1" <?php checked(!empty($config['channels']['telegram']['enabled'])); ?>>
            <?php esc_html_e('Enable Telegram notifications for the suite', 'userspn'); ?>
          </label>
        </p>
        <p>
          <label for="pn_int_telegram_bot_token"><strong><?php esc_html_e('Bot token', 'userspn'); ?></strong></label><br>
          <input type="password" id="pn_int_telegram_bot_token" name="pn_int_telegram_bot_token" class="regular-text" autocomplete="new-password"
            value="<?php echo esc_attr(self::masked_secret('userspn_suite_telegram_bot_token')); ?>" placeholder="<?php esc_attr_e('123456789:AA…', 'userspn'); ?>">
          <br><small><?php esc_html_e('Create the bot with @BotFather and paste its token. Stored encrypted and never shown again; leave the masked value untouched to keep the current token, clear the field and save to remove it.', 'userspn'); ?></small>
        </p>
        <p>
          <label for="pn_int_telegram_bot_username"><strong><?php esc_html_e('Bot username (optional)', 'userspn'); ?></strong></label><br>
          <input type="text" id="pn_int_telegram_bot_username" name="pn_int_telegram_bot_username" class="regular-text"
            value="<?php echo esc_attr($config['channels']['telegram']['bot_username']); ?>" placeholder="@MySiteBot">
          <br><small><?php esc_html_e('Shown to users so they know which bot to message first to get their chat ID.', 'userspn'); ?></small>
        </p>
        <p>
          <button type="button" class="button userspn-pn-int-test" data-channel="telegram"><?php esc_html_e('Test connection', 'userspn'); ?></button>
          <span class="userspn-pn-int-test-result" data-channel="telegram" role="status" aria-live="polite"></span>
        </p>
        <p>
          <label for="pn_int_telegram_test_destination"><strong><?php esc_html_e('Test destination', 'userspn'); ?> — <?php esc_html_e('Telegram chat ID', 'userspn'); ?></strong></label><br>
          <input type="text" id="pn_int_telegram_test_destination" class="regular-text userspn-pn-int-test-destination" data-channel="telegram" autocomplete="off"
            value="<?php echo esc_attr(self::default_test_destination('telegram')); ?>" placeholder="123456789">
          <br><small><?php esc_html_e('Prefilled with your configured destination. Message the bot first, or Telegram will reject the test. The test destination is not saved.', 'userspn'); ?></small><br>
          <button type="button" class="button userspn-pn-int-send-test" data-channel="telegram"><?php esc_html_e('Send test message', 'userspn'); ?></button>
          <span class="userspn-pn-int-send-test-result" data-channel="telegram" role="status" aria-live="polite"></span>
        </p>

        <h3><?php esc_html_e('WhatsApp Cloud API', 'userspn'); ?></h3>
        <p><?php echo self::status_badge('whatsapp'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in status_badge(). ?></p>
        <p>
          <label>
            <input type="checkbox" name="pn_int_whatsapp_enabled" value="1" <?php checked(!empty($config['channels']['whatsapp']['enabled'])); ?>>
            <?php esc_html_e('Enable WhatsApp notifications for the suite', 'userspn'); ?>
          </label>
        </p>
        <p>
          <label for="pn_int_whatsapp_access_token"><strong><?php esc_html_e('Access token', 'userspn'); ?></strong></label><br>
          <input type="password" id="pn_int_whatsapp_access_token" name="pn_int_whatsapp_access_token" class="regular-text" autocomplete="new-password"
            value="<?php echo esc_attr(self::masked_secret('userspn_suite_whatsapp_access_token')); ?>">
          <br><small><?php esc_html_e('Permanent token of the Meta app / system user with whatsapp_business_messaging permission. Stored encrypted and never shown again; leave the masked value untouched to keep it, clear the field and save to remove it.', 'userspn'); ?></small>
        </p>
        <p>
          <label for="pn_int_whatsapp_phone_number_id"><strong><?php esc_html_e('Phone number ID', 'userspn'); ?></strong></label><br>
          <input type="text" id="pn_int_whatsapp_phone_number_id" name="pn_int_whatsapp_phone_number_id" class="regular-text" inputmode="numeric"
            value="<?php echo esc_attr($config['channels']['whatsapp']['phone_number_id']); ?>">
          <br><small><?php esc_html_e('From Meta for Developers, under WhatsApp > API Setup. Digits only; it is an ID, not the phone number itself.', 'userspn'); ?></small>
        </p>
        <p>
          <label for="pn_int_whatsapp_business_account_id"><strong><?php esc_html_e('WhatsApp Business account ID (optional)', 'userspn'); ?></strong></label><br>
          <input type="text" id="pn_int_whatsapp_business_account_id" name="pn_int_whatsapp_business_account_id" class="regular-text" inputmode="numeric"
            value="<?php echo esc_attr($config['channels']['whatsapp']['business_account_id']); ?>">
        </p>
        <p>
          <button type="button" class="button userspn-pn-int-test" data-channel="whatsapp"><?php esc_html_e('Test connection', 'userspn'); ?></button>
          <span class="userspn-pn-int-test-result" data-channel="whatsapp" role="status" aria-live="polite"></span>
        </p>
        <p>
          <label for="pn_int_whatsapp_test_destination"><strong><?php esc_html_e('Test destination', 'userspn'); ?> — <?php esc_html_e('WhatsApp phone', 'userspn'); ?></strong></label><br>
          <input type="tel" id="pn_int_whatsapp_test_destination" class="regular-text userspn-pn-int-test-destination" data-channel="whatsapp" autocomplete="off"
            value="<?php echo esc_attr(self::default_test_destination('whatsapp')); ?>" placeholder="+34600123456">
          <br><small><?php esc_html_e('Prefilled with your configured destination. Uses the approved template configured in MailPN when there is one; otherwise free-form text, which Meta only delivers inside an open 24-hour window. The test destination is not saved.', 'userspn'); ?></small><br>
          <button type="button" class="button userspn-pn-int-send-test" data-channel="whatsapp"><?php esc_html_e('Send test message', 'userspn'); ?></button>
          <span class="userspn-pn-int-send-test-result" data-channel="whatsapp" role="status" aria-live="polite"></span>
        </p>

        <h3><?php esc_html_e('SMS (Twilio)', 'userspn'); ?></h3>
        <p><?php echo self::status_badge('sms'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in status_badge(). ?></p>
        <p>
          <label>
            <input type="checkbox" name="pn_int_sms_enabled" value="1" <?php checked(!empty($config['channels']['sms']['enabled'])); ?>>
            <?php esc_html_e('Enable SMS notifications for the suite', 'userspn'); ?>
          </label>
        </p>
        <p>
          <label for="pn_int_sms_account_sid"><strong><?php esc_html_e('Twilio Account SID', 'userspn'); ?></strong></label><br>
          <input type="password" id="pn_int_sms_account_sid" name="pn_int_sms_account_sid" class="regular-text" autocomplete="new-password"
            value="<?php echo esc_attr(self::masked_secret('userspn_suite_sms_twilio_account_sid')); ?>" placeholder="AC…">
        </p>
        <p>
          <label for="pn_int_sms_auth_token"><strong><?php esc_html_e('Twilio Auth Token', 'userspn'); ?></strong></label><br>
          <input type="password" id="pn_int_sms_auth_token" name="pn_int_sms_auth_token" class="regular-text" autocomplete="new-password"
            value="<?php echo esc_attr(self::masked_secret('userspn_suite_sms_twilio_auth_token')); ?>">
          <br><small><?php esc_html_e('From the Twilio Console dashboard. Both values are stored encrypted and never shown again; leave masked values untouched to keep them, clear a field and save to remove it.', 'userspn'); ?></small>
        </p>
        <p>
          <label for="pn_int_sms_from_number"><strong><?php esc_html_e('Sender number or Messaging Service SID', 'userspn'); ?></strong></label><br>
          <input type="text" id="pn_int_sms_from_number" name="pn_int_sms_from_number" class="regular-text"
            value="<?php echo esc_attr($config['channels']['sms']['from_number']); ?>" placeholder="+34600123456">
        </p>
        <p>
          <button type="button" class="button userspn-pn-int-test" data-channel="sms"><?php esc_html_e('Test connection', 'userspn'); ?></button>
          <span class="userspn-pn-int-test-result" data-channel="sms" role="status" aria-live="polite"></span>
        </p>

        <h3><?php esc_html_e('Channels per plugin', 'userspn'); ?></h3>
        <p><small><?php esc_html_e('Which plugins may use each connected channel. Email is always available so transactional notices keep working; users still choose per event in their profile.', 'userspn'); ?></small></p>
        <div class="userspn-pn-notif-table-wrap">
          <table class="widefat striped userspn-pn-notif-table">
            <thead>
              <tr>
                <th><?php esc_html_e('Plugin', 'userspn'); ?></th>
                <?php foreach (['telegram', 'whatsapp', 'sms'] as $channel): ?>
                  <th><?php echo esc_html($channels[$channel]); ?></th>
                <?php endforeach; ?>
              </tr>
            </thead>
            <tbody>
            <?php foreach ($catalog as $plugin => $plugin_data): ?>
              <tr>
                <td><?php echo esc_html($plugin_data['label']); ?></td>
                <?php foreach (['telegram', 'whatsapp', 'sms'] as $channel): ?>
                  <td>
                    <input type="hidden" name="pn_int_matrix_present[]" value="<?php echo esc_attr($plugin . '|' . $channel); ?>">
                    <?php
                    $matrix_on = !isset($config['plugins'][$plugin][$channel]) || $config['plugins'][$plugin][$channel];
                    /* translators: 1: plugin name, 2: channel name. */
                    echo self::switch_html('pn_int_matrix[' . $plugin . '][' . $channel . ']', $matrix_on, false, sprintf(__('%1$s may use %2$s', 'userspn'), $plugin_data['label'], $channels[$channel])); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_attr/checked above.
                    ?>
                  </td>
                <?php endforeach; ?>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <p class="userspn-pn-int-feedback" role="status" aria-live="polite"></p>
        <p><small><?php esc_html_e('Save first, then test each connection. “Test connection” only reads account information; “Send test message” sends a real message to the test destination.', 'userspn'); ?></small></p>
      </div>
    </div>
    <?php
  }
}

if (!function_exists('userspn_notification_allowed')) {
  /**
   * Suite helper: may $channel notify $user_id about $plugin/$event?
   * Other PN plugins (MailPN included) call this before sending; it
   * applies the catalog defaults, the user's preferences, the master
   * opt-out, channel availability and destination/consent checks.
   */
  function userspn_notification_allowed($user_id, $plugin, $event, $channel) {
    return USERSPN_Notifications::is_allowed($user_id, $plugin, $event, $channel);
  }
}

if (!function_exists('userspn_notification_destination')) {
  /** Suite helper: destination address for a user/channel ('' if none). */
  function userspn_notification_destination($user_id, $channel) {
    return USERSPN_Notifications::destination($user_id, $channel);
  }
}

if (!function_exists('userspn_notification_catalog')) {
  /** Suite helper: sanitized notification catalog after the filter. */
  function userspn_notification_catalog() {
    return USERSPN_Notifications::catalog();
  }
}
