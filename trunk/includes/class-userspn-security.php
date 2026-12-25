<?php
if (!defined('ABSPATH')) {
    exit;
}
/**
 * Security handler for USERSPN plugin.
 *
 * This class handles security validations including reCAPTCHA, Akismet, honeypot, and rate limiting.
 *
 * @link       padresenlanube.com/
 * @since      1.0.0
 * @package    USERSPN
 * @subpackage USERSPN/includes
 * @author     Padres en la Nube <info@padresenlanube.com>
 */

class USERSPN_Security {

    /**
     * Verify Google reCAPTCHA v3 token
     *
     * @param string $token The reCAPTCHA token
     * @param string $action The action name
     * @return array|WP_Error Array with success status and score, or WP_Error if invalid
     */
    /**
     * Raw call to Google's siteverify endpoint.
     *
     * @param string $secret_key The reCAPTCHA secret key.
     * @param string $token The token to verify.
     * @return array|WP_Error Decoded Google response, or WP_Error when the
     *                        request itself could not be completed.
     */
    private static function recaptcha_siteverify($secret_key, $token) {
        $response = wp_remote_post('https://www.google.com/recaptcha/api/siteverify', [
            'timeout' => 15,
            'body' => [
                'secret' => $secret_key,
                'response' => $token,
                'remoteip' => self::get_user_ip()
            ]
        ]);

        if (is_wp_error($response)) {
            return new WP_Error('recaptcha_request_failed', __('reCAPTCHA verification failed: Unable to connect to Google.', 'userspn'));
        }

        $result = json_decode(wp_remote_retrieve_body($response), true);
        if (!is_array($result) || !isset($result['success'])) {
            return new WP_Error('recaptcha_request_failed', __('reCAPTCHA verification failed: Unexpected response from Google.', 'userspn'));
        }

        return $result;
    }

    /**
     * Plain-language explanation of each error code Google's siteverify
     * endpoint can return, so admins can tell a misconfigured key apart
     * from a blocked bot.
     *
     * @return array Map of error code => translated explanation.
     */
    public static function recaptcha_error_code_messages() {
        return [
            'missing-input-secret'   => __('The Secret Key is missing: no secret was sent to Google.', 'userspn'),
            'invalid-input-secret'   => __('The Secret Key is invalid: Google does not recognize it. This usually means the saved value is not the real key from the Google reCAPTCHA console (for example, the masked value shown in the settings was saved by mistake).', 'userspn'),
            'missing-input-response' => __('The verification token is missing: the reCAPTCHA script did not provide one.', 'userspn'),
            'invalid-input-response' => __('The verification token is invalid or has already been used.', 'userspn'),
            'bad-request'            => __('The verification request was malformed.', 'userspn'),
            'timeout-or-duplicate'   => __('The verification token timed out or was already used. Run the test again to get a fresh token.', 'userspn'),
            'internal-error'         => __('Google reported an internal error. Try again in a few minutes.', 'userspn'),
        ];
    }

    /**
     * Translate a list of Google error codes into plain-language strings.
     * Unknown codes are returned verbatim so nothing is hidden.
     *
     * @param array $codes Error codes returned by Google.
     * @return array Plain-language explanations, one per code.
     */
    public static function describe_recaptcha_error_codes($codes) {
        $messages = self::recaptcha_error_code_messages();
        $described = [];
        foreach ((array) $codes as $code) {
            $code = (string) $code;
            $described[] = isset($messages[$code]) ? $messages[$code] : $code;
        }
        return $described;
    }

    /**
     * Sanity check of the stored reCAPTCHA Secret Key. A real Google
     * secret is 40 characters long and never looks like the masked value
     * the settings screen displays; if what is stored IS its own mask,
     * an old save wrote the mask as if it were the key and Google will
     * reject every verification (the PN incident of 2026-12-24).
     *
     * @return array ['state' => 'missing'|'suspicious'|'ok', 'reason' => string]
     */
    public static function recaptcha_secret_status() {
        $secret = self::get_secret_option('userspn_recaptcha_secret_key');
        if ($secret === '') {
            return ['state' => 'missing', 'reason' => __('No Secret Key is saved.', 'userspn')];
        }
        if (hash_equals(self::mask_secret($secret), $secret)) {
            return ['state' => 'suspicious', 'reason' => __('The saved Secret Key is the masked value itself, not a real key.', 'userspn')];
        }
        if (strlen($secret) < 20) {
            return ['state' => 'suspicious', 'reason' => __('The saved Secret Key is too short to be a real Google key (real keys are 40 characters long).', 'userspn')];
        }
        return ['state' => 'ok', 'reason' => ''];
    }

    /**
     * End-to-end reCAPTCHA check for the settings screen test button:
     * verifies a fresh token (action "settings_test") against Google
     * with the SAVED secret key and reports the verdict in plain
     * language, including Google's own error codes when it fails.
     *
     * @param string $token Fresh token generated in the admin's browser.
     * @return array Structured result for the settings UI.
     */
    public static function test_recaptcha($token) {
        $site_key = get_option('userspn_recaptcha_site_key', '');
        $secret_key = self::get_secret_option('userspn_recaptcha_secret_key');
        $secret_status = self::recaptcha_secret_status();

        $result = [
            'configured' => !empty($site_key) && !empty($secret_key),
            'success' => false,
            'score' => null,
            'threshold' => floatval(get_option('userspn_recaptcha_threshold', 0.5)),
            'error_codes' => [],
            'messages' => [],
            'secret_status' => $secret_status['state'],
        ];

        if (empty($site_key) || empty($secret_key)) {
            $result['messages'][] = __('reCAPTCHA keys are not configured yet: save a Site Key and a Secret Key first, then run the test.', 'userspn');
            return $result;
        }

        if ($secret_status['state'] === 'suspicious') {
            $result['messages'][] = $secret_status['reason'];
        }

        if (empty($token)) {
            $result['messages'][] = __('No token was generated in the browser: the reCAPTCHA script could not run with the configured Site Key. Check that the Site Key belongs to this domain.', 'userspn');
            return $result;
        }

        $verify = self::recaptcha_siteverify($secret_key, $token);
        if (is_wp_error($verify)) {
            $result['messages'][] = $verify->get_error_message();
            return $result;
        }

        if (empty($verify['success'])) {
            $result['error_codes'] = isset($verify['error-codes']) && is_array($verify['error-codes']) ? array_map('strval', $verify['error-codes']) : [];
            $result['messages'] = array_merge($result['messages'], self::describe_recaptcha_error_codes($result['error_codes']));
            if (empty($result['messages'])) {
                $result['messages'][] = __('Google rejected the verification but returned no error code.', 'userspn');
            }
            return $result;
        }

        if (!isset($verify['action']) || $verify['action'] !== 'settings_test') {
            $result['messages'][] = __('Google answered for a different action than the test sent, so the check is not valid. Run the test again.', 'userspn');
            return $result;
        }

        $result['success'] = true;
        $result['score'] = isset($verify['score']) ? floatval($verify['score']) : null;
        // translators: %s is the reCAPTCHA v3 score between 0.0 and 1.0.
        $result['messages'][] = $result['score'] !== null
            // translators: %s is the reCAPTCHA v3 score between 0.0 and 1.0.
            ? sprintf(__('reCAPTCHA is working: Google verified the test token and returned a score of %s.', 'userspn'), number_format($result['score'], 2))
            : __('reCAPTCHA is working: Google verified the test token.', 'userspn');
        return $result;
    }

    /**
     * How many registrations reCAPTCHA has blocked recently, from the
     * plugin's own security log, with the most recent block on top so
     * the settings screen can show whether a bad key is silently
     * rejecting real users.
     *
     * @param int $days Window in days (default 7).
     * @return array ['count' => int, 'last' => array|null]
     */
    public static function get_recaptcha_block_stats($days = 7) {
        global $wpdb;
        $stats = ['count' => 0, 'last' => null];
        $table_name = $wpdb->prefix . 'userspn_security_logs';
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Existence check for the plugin's own log table.
        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table_name)) !== $table_name) {
            return $stats;
        }
        // created_at is stored with current_time('mysql') (site time), so
        // the window is computed in site time too.
        $since = gmdate('Y-m-d H:i:s', current_time('timestamp') - (max(1, intval($days)) * DAY_IN_SECONDS));
        $where = "event = 'registration_blocked' AND (message LIKE %s OR data LIKE %s) AND created_at >= %s";
        $like = '%reCAPTCHA%';
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Aggregate over the plugin's own log table.
        $stats['count'] = intval($wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$table_name} WHERE {$where}", $like, '%recaptcha%', $since)));
        if ($stats['count'] > 0) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Latest row of the plugin's own log table.
            $row = $wpdb->get_row($wpdb->prepare("SELECT created_at, message, data FROM {$table_name} WHERE {$where} ORDER BY id DESC LIMIT 1", $like, '%recaptcha%', $since), ARRAY_A);
            if ($row) {
                $data = json_decode((string) $row['data'], true);
                $stats['last'] = [
                    'created_at' => $row['created_at'],
                    'message' => $row['message'],
                    'error_code' => is_array($data) && isset($data['error_code']) ? (string) $data['error_code'] : '',
                    'google_error_codes' => is_array($data) && isset($data['google_error_codes']) && is_array($data['google_error_codes']) ? array_map('strval', $data['google_error_codes']) : [],
                ];
            }
        }
        return $stats;
    }

    public static function verify_recaptcha($token, $action = 'register') {
        $secret_key = self::get_secret_option('userspn_recaptcha_secret_key');
        $threshold = floatval(get_option('userspn_recaptcha_threshold', 0.5));

        if (empty($secret_key) || empty($token)) {
            return new WP_Error('recaptcha_missing', __('reCAPTCHA verification failed: Missing credentials or token.', 'userspn'));
        }

        $result = self::recaptcha_siteverify($secret_key, $token);

        if (is_wp_error($result)) {
            return $result;
        }

        if (!$result['success']) {
            // Keep Google's error codes on the error so the security log
            // can show WHY the registration was blocked (bad key vs bot).
            $error_codes = isset($result['error-codes']) && is_array($result['error-codes']) ? array_map('strval', $result['error-codes']) : [];
            return new WP_Error('recaptcha_verification_failed', __('reCAPTCHA verification failed: Invalid token.', 'userspn'), ['google_error_codes' => $error_codes]);
        }

        if (!isset($result['action']) || $result['action'] !== $action) {
            return new WP_Error('recaptcha_action_mismatch', __('reCAPTCHA verification failed: Action mismatch.', 'userspn'));
        }

        // Return result with score information
        $is_suspicious = $result['score'] < $threshold;
        
        return [
            'success' => true,
            'score' => floatval($result['score']),
            'threshold' => $threshold,
            'is_suspicious' => $is_suspicious
        ];
    }

    /**
     * Check if Akismet is available and verify content
     *
     * @param array $data User registration data (must include 'email', optionally 'first_name', 'last_name', 'description')
     * @return bool|WP_Error True if not spam, WP_Error if spam
     */
    public static function verify_akismet($data) {
        // Check if Akismet plugin is active
        if (!function_exists('akismet_http_post')) {
            return new WP_Error('akismet_not_available', __('Akismet plugin is not active.', 'userspn'));
        }

        // Get Akismet API key
        $akismet_key = get_option('wordpress_api_key');
        if (empty($akismet_key)) {
            return new WP_Error('akismet_no_key', __('Akismet API key not found.', 'userspn'));
        }

        // Prepare data for Akismet
        $comment_author = '';
        if (!empty($data['first_name']) || !empty($data['last_name'])) {
            $comment_author = trim(($data['first_name'] ?? '') . ' ' . ($data['last_name'] ?? ''));
        }
        if (empty($comment_author) && !empty($data['email'])) {
            // Use email username as fallback
            $comment_author = substr($data['email'], 0, strpos($data['email'], '@'));
        }

        $akismet_data = [
            'blog' => get_option('home'),
            'user_ip' => self::get_user_ip(),
            'user_agent' => isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'])) : '',
            'referrer' => isset($_SERVER['HTTP_REFERER']) ? esc_url_raw(wp_unslash($_SERVER['HTTP_REFERER'])) : '',
            'permalink' => get_permalink(),
            'comment_type' => isset($data['comment_type']) ? $data['comment_type'] : 'registration',
            'comment_author' => $comment_author,
            'comment_author_email' => $data['email'] ?? '',
            'comment_content' => $data['description'] ?? $data['comment_content'] ?? '',
        ];

        // Use http_build_query instead of build_query
        $query_string = http_build_query($akismet_data);
        $response = akismet_http_post($query_string, 'comment-check', $akismet_key);
        
        if (is_array($response) && isset($response[1]) && $response[1] === 'true') {
            return new WP_Error('akismet_spam', __('Registration blocked: Content appears to be spam.', 'userspn'));
        }

        return true;
    }

    /**
     * Check honeypot field
     *
     * @param array $post_data POST data
     * @return bool|WP_Error True if valid, WP_Error if bot detected
     */
    public static function verify_honeypot($post_data) {
        $honeypot_field = 'userspn_honeypot_field';
        
        if (isset($post_data[$honeypot_field]) && !empty($post_data[$honeypot_field])) {
            return new WP_Error('honeypot_triggered', __('Registration blocked: Bot detected by honeypot.', 'userspn'));
        }

        return true;
    }

    /**
     * Check rate limiting
     *
     * @param string $ip_address IP address
     * @param string $context Context for rate limiting (e.g., 'register', 'newsletter')
     * @return bool|WP_Error True if within limits, WP_Error if rate limited
     */
    public static function check_rate_limit($ip_address, $context = 'register') {
        $max_attempts = intval(get_option('userspn_rate_limit_attempts', 5));
        $window_hours = intval(get_option('userspn_rate_limit_window', 1));
        
        // Newsletter-specific rate limiting (more strict)
        if ($context === 'newsletter') {
            $newsletter_max_attempts = intval(get_option('userspn_newsletter_rate_limit_attempts', 3));
            $newsletter_window_hours = intval(get_option('userspn_newsletter_rate_limit_window', 1));
            
            if ($newsletter_max_attempts > 0) {
                $max_attempts = $newsletter_max_attempts;
                $window_hours = $newsletter_window_hours;
            }
        }
        
        if ($max_attempts <= 0) {
            return true; // Rate limiting disabled
        }

        $cache_key = 'userspn_rate_limit_' . $context . '_' . md5($ip_address);
        $attempts = get_transient($cache_key);
        
        if ($attempts === false) {
            $attempts = 0;
        }

        if ($attempts >= $max_attempts) {
            // translators: %d: number of hours until the user can try again.
            return new WP_Error('rate_limit_exceeded', sprintf(__('Registration blocked: Too many attempts. Please try again in %d hour(s).', 'userspn'), $window_hours));
        }

        // Increment attempts
        set_transient($cache_key, $attempts + 1, $window_hours * HOUR_IN_SECONDS);

        return true;
    }

    /**
     * Perform comprehensive security validation
     *
     * @param array $post_data POST data from registration form
     * @param array $user_data User data array
     * @return bool|WP_Error True if all validations pass, WP_Error if any fail
     */
    public static function validate_registration_security($post_data, $user_data) {
        $ip_address = self::get_user_ip();
        
        // Check rate limiting first
        if (get_option('userspn_rate_limiting_enabled') === 'on') {
            $rate_limit_result = self::check_rate_limit($ip_address, 'register');
            if (is_wp_error($rate_limit_result)) {
                return $rate_limit_result;
            }
        }

        // Validate email if present
        if (!empty($user_data['email'])) {
            $email_validation = self::validate_email_suspicious($user_data['email']);
            if (is_wp_error($email_validation)) {
                // Block temp emails and sequential patterns
                if (in_array($email_validation->get_error_code(), ['suspicious_email_temp', 'suspicious_email_sequential'])) {
                    return $email_validation;
                }
            }
        }

        // Check honeypot
        if (get_option('userspn_honeypot_enabled') === 'on') {
            $honeypot_result = self::verify_honeypot($post_data);
            if (is_wp_error($honeypot_result)) {
                return $honeypot_result;
            }
        }

        // Check reCAPTCHA (only if both keys are configured)
        $recaptcha_site_key = get_option('userspn_recaptcha_site_key', '');
        $recaptcha_secret_key = self::get_secret_option('userspn_recaptcha_secret_key');
        if (get_option('userspn_recaptcha_enabled') === 'on' && !empty($recaptcha_site_key) && !empty($recaptcha_secret_key)) {
            $recaptcha_token = $post_data['g-recaptcha-response'] ?? '';
            if (empty($recaptcha_token)) {
                // Token missing (reCAPTCHA script may not have loaded on frontend)
                // Log warning but allow registration - post-creation scoring handles flagging
                self::log_security_event('recaptcha_token_missing', 'reCAPTCHA token was not provided during registration', [
                    'email' => $user_data['email'] ?? '',
                    'ip' => $ip_address,
                ]);
            } else {
                $recaptcha_result = self::verify_recaptcha($recaptcha_token, 'register');
                if (is_wp_error($recaptcha_result)) {
                    return $recaptcha_result;
                }
                // Block suspicious scores if enabled
                if (isset($recaptcha_result['is_suspicious']) && $recaptcha_result['is_suspicious']) {
                    $block_suspicious = get_option('userspn_recaptcha_block_suspicious', 'on');
                    if ($block_suspicious === 'on') {
                        return new WP_Error('recaptcha_suspicious', __('Registration blocked: Suspicious activity detected.', 'userspn'));
                    }
                }
            }
        }

        // Check Akismet (only if plugin is actually active)
        if (get_option('userspn_akismet_enabled') === 'on' && function_exists('akismet_http_post')) {
            $akismet_result = self::verify_akismet($user_data);
            if (is_wp_error($akismet_result)) {
                return $akismet_result;
            }
        }

        return true;
    }

    /**
     * Get user's IP address
     *
     * @return string IP address
     */
    public static function get_user_ip() {
        // Only trust REMOTE_ADDR to prevent IP spoofing via headers.
        // If behind a trusted reverse proxy, configure the web server to set REMOTE_ADDR correctly.
        $ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '0.0.0.0';
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
    }

    /**
     * Log security events
     *
     * @param string $event Event type
     * @param string $message Event message
     * @param array $data Additional data
     * @param int $user_id Optional user ID
     */
    public static function log_security_event($event, $message, $data = [], $user_id = 0) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'userspn_security_logs';

        // Extract email from data if available
        $email = '';
        if (!empty($data['email'])) {
            $email = sanitize_email($data['email']);
        } elseif (!empty($data['user_email'])) {
            $email = sanitize_email($data['user_email']);
        }

        // Auto-detect user_id if not provided
        if (empty($user_id) && !empty($data['user_id'])) {
            $user_id = intval($data['user_id']);
        }
        if (empty($user_id) && is_user_logged_in()) {
            $user_id = get_current_user_id();
        }

        $wpdb->insert(
            $table_name,
            [
                'user_id'     => intval($user_id),
                'created_at'  => current_time('mysql'),
                'ip_address'  => self::get_user_ip(),
                'user_agent'  => isset($_SERVER['HTTP_USER_AGENT']) ? substr(sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'])), 0, 500) : '',
                'event'       => $event,
                'message'     => $message,
                'data'        => wp_json_encode($data),
                'email'       => $email,
                'resolved'    => 0,
            ],
            ['%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d']
        );
    }

    /**
     * Log audit event (convenience wrapper)
     *
     * @param string $event Event type
     * @param string $message Event message
     * @param array $data Additional context data
     * @param int $user_id Actor user ID
     */
    public static function log_audit_event($event, $message, $data = [], $user_id = 0) {
        self::log_security_event($event, $message, $data, $user_id);
    }

    /**
     * Analyze existing users for bot patterns
     *
     * @param int $limit Number of users to analyze
     * @return array Analysis results
     */
    public static function analyze_existing_users_for_bots($limit = 100) {
        global $wpdb;
        
        $results = [
            'total_analyzed' => 0,
            'suspicious_users' => [],
            'bot_patterns' => [],
            'analysis_summary' => []
        ];

        // Get users with basic info
        $users = get_users([
            'number' => $limit,
            'orderby' => 'registered',
            'order' => 'DESC',
            'meta_query' => [
                'relation' => 'OR',
                [
                    'key' => 'userspn_bot_analysis_status',
                    'compare' => 'NOT EXISTS'
                ],
                [
                    'key' => 'userspn_bot_analysis_status',
                    'value' => 'pending',
                    'compare' => '='
                ]
            ]
        ]);

        $results['total_analyzed'] = count($users);

        foreach ($users as $user) {
            $suspicion_score = 0;
            $bot_patterns = [];
            $user_data = [
                'id' => $user->ID,
                'login' => $user->user_login,
                'email' => $user->user_email,
                'registered' => $user->user_registered,
                'display_name' => $user->display_name,
                'first_name' => get_user_meta($user->ID, 'first_name', true),
                'last_name' => get_user_meta($user->ID, 'last_name', true),
                'description' => get_user_meta($user->ID, 'description', true),
                'suspicion_score' => 0,
                'bot_patterns' => []
            ];

            // Pattern 1: Suspicious email patterns
            if (self::is_suspicious_email($user->user_email)) {
                // Lower score for common email providers
                if (preg_match('/@(gmail|yahoo|hotmail)\.com$/', $user->user_email)) {
                    $suspicion_score += 10;
                    $bot_patterns[] = 'Common email provider';
                } else {
                    $suspicion_score += 30;
                    $bot_patterns[] = 'Suspicious email pattern';
                }
            }

            // Pattern 2: Generic or bot-like usernames
            if (self::is_bot_username($user->user_login)) {
                $suspicion_score += 25;
                $bot_patterns[] = 'Bot-like username';
            }

            // Pattern 3: Empty or generic profile data
            if (self::has_empty_profile($user_data)) {
                $suspicion_score += 20;
                $bot_patterns[] = 'Empty profile data';
            }

            // Pattern 4: Rapid registration (multiple users from same IP)
            $ip_registrations = self::count_registrations_from_ip($user->ID);
            if ($ip_registrations > 3) {
                $suspicion_score += 35;
                $bot_patterns[] = "Multiple registrations from same IP ({$ip_registrations})";
            }

            // Pattern 5: Suspicious user agent patterns
            $user_agent = get_user_meta($user->ID, 'userspn_registration_user_agent', true);
            if ($user_agent && self::is_suspicious_user_agent($user_agent)) {
                $suspicion_score += 25;
                $bot_patterns[] = 'Suspicious user agent';
            }

            // Pattern 6: No activity since registration
            if (self::has_no_activity($user->ID)) {
                $suspicion_score += 15;
                $bot_patterns[] = 'No activity since registration';
            }

            // Pattern 7: Sequential or pattern-based emails
            if (self::is_sequential_email($user->user_email)) {
                $suspicion_score += 40;
                $bot_patterns[] = 'Sequential email pattern';
            }
            
            // Pattern 8: Generic display names
            if (in_array(strtolower($user->display_name), ['user', 'admin', 'test', 'demo', 'guest', 'anonymous', 'unknown'])) {
                $suspicion_score += 20;
                $bot_patterns[] = 'Generic display name';
            }
            
            // Pattern 9: Very recent registration (potential bot)
            $registration_time = strtotime($user->user_registered);
            $current_time = current_time('timestamp');
            $days_since_registration = ($current_time - $registration_time) / (24 * 60 * 60);
            
            if ($days_since_registration < 1) {
                $suspicion_score += 15;
                $bot_patterns[] = 'Very recent registration';
            }

            $user_data['suspicion_score'] = $suspicion_score;
            $user_data['bot_patterns'] = $bot_patterns;

            // Always add user to results for comprehensive analysis
            $results['suspicious_users'][] = $user_data;
            $results['bot_patterns'] = array_merge($results['bot_patterns'], $bot_patterns);

            // Update analysis status
            update_user_meta($user->ID, 'userspn_bot_analysis_status', 'analyzed');
            update_user_meta($user->ID, 'userspn_bot_suspicion_score', $suspicion_score);
            update_user_meta($user->ID, 'userspn_bot_patterns', $bot_patterns);
        }

        // Generate summary
        $high_suspicion_users = array_filter($results['suspicious_users'], function($user) {
            return $user['suspicion_score'] >= 30;
        });
        
        $results['analysis_summary'] = [
            'total_users' => $results['total_analyzed'],
            'suspicious_count' => count($high_suspicion_users),
            'suspicion_rate' => $results['total_analyzed'] > 0 ? round((count($high_suspicion_users) / $results['total_analyzed']) * 100, 2) : 0,
            'common_patterns' => array_count_values($results['bot_patterns']),
            'analysis_date' => current_time('mysql'),
            'all_users' => $results['suspicious_users'] // Include all users for charts
        ];

        // Store analysis results
        update_option('userspn_last_bot_analysis', $results);

        return $results;
    }

    /**
     * Check if email has suspicious patterns
     */
    private static function is_suspicious_email($email) {
        $suspicious_patterns = [
            '/^\d+[a-z]+@/', // number+letter pattern (e.g. 123abc@)
            '/@(tempmail|10minutemail|guerrillamail|mailinator|temp-mail|throwaway)\./', // temp email services
            '/^[a-z]{1,3}\d{1,3}@/', // very short patterns (e.g. ab1@)
            '/^(test|demo|example|sample|fake|dummy)\d*@/', // test patterns
        ];

        foreach ($suspicious_patterns as $pattern) {
            if (preg_match($pattern, $email)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Validate email for suspicious patterns (public method)
     *
     * @param string $email Email address to validate
     * @return bool|WP_Error True if email is valid, WP_Error if suspicious
     */
    public static function validate_email_suspicious($email) {
        if (empty($email) || !is_email($email)) {
            return new WP_Error('invalid_email', __('Invalid email address.', 'userspn'));
        }

        // Check for temp email services (high suspicion)
        $temp_email_patterns = [
            '/@(tempmail|10minutemail|guerrillamail|mailinator|temp-mail|throwaway|mohmal|yopmail|getnada|maildrop|sharklasers|guerrillamailblock|pokemail|spam4|bccto|dispostable|mintemail|mytrashmail|tempail|tempr|throwawayemail|trashmail|meltmail|emailondeck|fakeinbox|getairmail|mailcatch|moburl|mytemp|tempinbox|tempmailo|throwawaymail|tmpmail|yopmail)\./i',
        ];

        foreach ($temp_email_patterns as $pattern) {
            if (preg_match($pattern, $email)) {
                return new WP_Error('suspicious_email_temp', __('Registration blocked: Temporary email addresses are not allowed.', 'userspn'));
            }
        }

        // Check for sequential patterns (high suspicion)
        if (self::is_sequential_email($email)) {
            return new WP_Error('suspicious_email_sequential', __('Registration blocked: Email address appears to be automatically generated.', 'userspn'));
        }

        // Check for suspicious patterns (medium suspicion - log but allow)
        if (self::is_suspicious_email($email)) {
            // Log but don't block - let other filters handle it
            self::log_security_event('suspicious_email_pattern', 'Suspicious email pattern detected', [
                'email' => $email,
            ]);
        }

        return true;
    }

    /**
     * Check if username looks bot-like
     */
    private static function is_bot_username($username) {
        $bot_patterns = [
            '/^[a-z]+\d+$/', // letter+number pattern
            '/^\d+[a-z]+$/', // number+letter pattern
            '/^user\d+$/', // user123 pattern
            '/^test\d+$/', // test123 pattern
            '/^bot\d+$/', // bot123 pattern
            '/^[a-z]{1,3}\d{1,3}$/', // very short patterns
            '/^[a-z]+\d+[a-z]*$/', // abc123def
            '/^\d+[a-z]+\d*$/', // 123abc456
            '/^(admin|guest|demo|temp|spam|fake|dummy)\d*$/', // common bot prefixes
            '/^[a-z]{2,4}\d{2,4}$/', // ab12, xyz1234
        ];

        foreach ($bot_patterns as $pattern) {
            if (preg_match($pattern, $username)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if user has empty profile
     */
    private static function has_empty_profile($user_data) {
        $empty_fields = 0;
        $total_fields = 0;

        $fields_to_check = ['first_name', 'last_name', 'description', 'display_name'];
        
        foreach ($fields_to_check as $field) {
            $total_fields++;
            if (empty($user_data[$field])) {
                $empty_fields++;
            }
        }

        return ($empty_fields / $total_fields) >= 0.75; // 75% empty fields
    }

    /**
     * Count registrations from same IP
     */
    private static function count_registrations_from_ip($user_id) {
        global $wpdb;
        
        $registration_ip = get_user_meta($user_id, 'userspn_registration_ip', true);
        if (!$registration_ip) {
            return 0;
        }

        $count = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->usermeta} 
             WHERE meta_key = 'userspn_registration_ip' 
             AND meta_value = %s",
            $registration_ip
        ));

        return intval($count);
    }

    /**
     * Check if user agent is suspicious
     */
    private static function is_suspicious_user_agent($user_agent) {
        $suspicious_patterns = [
            '/bot/i',
            '/crawler/i',
            '/spider/i',
            '/scraper/i',
            '/curl/i',
            '/wget/i',
            '/python/i',
            '/java/i',
            '/php/i'
        ];

        foreach ($suspicious_patterns as $pattern) {
            if (preg_match($pattern, $user_agent)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if user has no activity
     */
    private static function has_no_activity($user_id) {
        global $wpdb;
        
        // Check for comments, posts, or other activity
        $comment_count = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->comments} WHERE user_id = %d",
            $user_id
        ));

        $post_count = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_author = %d",
            $user_id
        ));

        return ($comment_count == 0 && $post_count == 0);
    }

    /**
     * Check if email follows sequential pattern
     */
    private static function is_sequential_email($email) {
        $username = substr($email, 0, strpos($email, '@'));
        
        // Check for sequential numbers (6+ consecutive digits, e.g. user123456@)
        if (preg_match('/\d{6,}/', $username)) {
            return true;
        }

        // Check for repeated patterns (4+ same character, e.g. aaaa)
        if (preg_match('/(.)\1{3,}/', $username)) {
            return true;
        }

        return false;
    }

    /**
     * Get bot analysis results
     */
    public static function get_bot_analysis_results() {
        return get_option('userspn_last_bot_analysis', []);
    }

    /**
     * Mark user as confirmed bot
     */
    public static function mark_user_as_bot($user_id) {
        update_user_meta($user_id, 'userspn_bot_status', 'confirmed_bot');
        update_user_meta($user_id, 'userspn_bot_confirmed_date', current_time('mysql'));
        
        // Log the action
        self::log_security_event('bot_confirmed', "User {$user_id} marked as confirmed bot", [
            'user_id' => $user_id,
            'action' => 'mark_as_bot'
        ]);
    }

    /**
     * Mark user as confirmed human
     */
    public static function mark_user_as_human($user_id) {
        update_user_meta($user_id, 'userspn_bot_status', 'confirmed_human');
        update_user_meta($user_id, 'userspn_bot_confirmed_date', current_time('mysql'));
        
        // Log the action
        self::log_security_event('human_confirmed', "User {$user_id} marked as confirmed human", [
            'user_id' => $user_id,
            'action' => 'mark_as_human'
        ]);
    }

    /**
     * Delete confirmed bot users
     */
    public static function delete_confirmed_bots() {
        global $wpdb;
        
        $bot_users = $wpdb->get_results(
            "SELECT user_id FROM {$wpdb->usermeta} 
             WHERE meta_key = 'userspn_bot_status' 
             AND meta_value = 'confirmed_bot'"
        );

        $deleted_count = 0;
        foreach ($bot_users as $bot_user) {
            if (wp_delete_user($bot_user->user_id)) {
                $deleted_count++;
            }
        }

        // Log the action
        self::log_security_event('bots_deleted', "Deleted {$deleted_count} confirmed bot users", [
            'deleted_count' => $deleted_count
        ]);

        return $deleted_count;
    }

    /**
     * Send suspicious registration notification email
     *
     * @param int $user_id User ID
     * @param array $recaptcha_data reCAPTCHA data
     * @param array $user_data User registration data
     * @return bool True if email sent successfully
     */
    public static function send_suspicious_registration_notification($user_id, $recaptcha_data, $user_data) {
        $admin_email = get_option('admin_email');
        if (empty($admin_email)) {
            return false;
        }

        $user = get_user_by('ID', $user_id);
        if (!$user) {
            return false;
        }

        $site_name = get_bloginfo('name');
        $site_url = get_site_url();
        
        // translators: %s: site name.
        $subject = sprintf(__('[%s] Possible fraudulent registration detected', 'userspn'), $site_name);
        
        // Create delete user URL with nonce
        $delete_nonce = wp_create_nonce('userspn_delete_suspicious_user_' . $user_id);
        $delete_url = add_query_arg([
            'action' => 'userspn_delete_suspicious_user',
            'user_id' => $user_id,
            'nonce' => $delete_nonce
        ], admin_url('admin-ajax.php'));

        $message = sprintf(
            // translators: %s: site name.
            __("A possible fraudulent registration was detected on %s:\n\n", 'userspn') .
            // translators: %s: username.
            __("User: %s\n", 'userspn') .
            // translators: %s: email address.
            __("Email: %s\n", 'userspn') .
            // translators: %1$.2f: reCAPTCHA score, %2$.2f: threshold value.
            __("reCAPTCHA score: %1$.2f (Threshold: %2$.2f)\n", 'userspn') .
            // translators: %s: IP address.
            __("IP: %s\n", 'userspn') .
            // translators: %s: user agent string.
            __("User Agent: %s\n", 'userspn') .
            // translators: %s: date and time.
            __("Date: %s\n\n", 'userspn') .
            __("The user has been registered but flagged as suspicious.\n\n", 'userspn') .
            __("To delete this user directly, click the following link:\n", 'userspn') .
            "%s\n\n" .
            __("If you do nothing, the user will be able to access the site normally.", 'userspn'),
            $site_name,
            $user->user_login,
            $user->user_email,
            $recaptcha_data['score'],
            $recaptcha_data['threshold'],
            $user_data['ip'] ?? __('Unknown', 'userspn'),
            $user_data['user_agent'] ?? __('Unknown', 'userspn'),
            current_time('mysql'),
            $delete_url
        );

        $headers = [
            'Content-Type: text/plain; charset=UTF-8',
            'From: ' . $site_name . ' <' . $admin_email . '>'
        ];

        return wp_mail($admin_email, $subject, $message, $headers);
    }

    /**
     * Handle suspicious user deletion via email link
     *
     * @return void
     */
    public static function handle_suspicious_user_deletion() {
        $action = isset($_GET['action']) ? sanitize_key(wp_unslash($_GET['action'])) : '';
        if ($action !== 'userspn_delete_suspicious_user') {
            return;
        }

        if (!isset($_GET['user_id']) || !isset($_GET['nonce'])) {
            wp_die(esc_html__('Invalid parameters.', 'userspn'));
        }

        $user_id = absint(wp_unslash($_GET['user_id']));
        $nonce = sanitize_text_field(wp_unslash($_GET['nonce']));

        if (!wp_verify_nonce($nonce, 'userspn_delete_suspicious_user_' . $user_id)) {
            wp_die(esc_html__('Security check failed.', 'userspn'));
        }

        $user = get_user_by('ID', $user_id);
        if (!$user) {
            wp_die(esc_html__('User not found.', 'userspn'));
        }

        // Check if user is marked as suspicious
        $is_suspicious = get_user_meta($user_id, 'userspn_recaptcha_suspicious', true);
        if (!$is_suspicious) {
            wp_die(esc_html__('This user is not flagged as suspicious.', 'userspn'));
        }

        // Delete the user
        if (wp_delete_user($user_id)) {
            // Log the action
            self::log_security_event('suspicious_user_deleted', 'Suspicious user deleted via email link', [
                'user_id' => $user_id,
                'user_email' => $user->user_email,
                'deleted_by' => 'admin_email'
            ]);

            wp_die(
                // translators: %s: username of the deleted user.
                sprintf(esc_html__('User %s deleted successfully.', 'userspn'), esc_html($user->user_login)),
                esc_html__('User deleted', 'userspn'),
                ['response' => 200]
            );
        } else {
            wp_die(esc_html__('Error deleting the user.', 'userspn'));
        }
    }

    // ===================== Internal user meta guard =====================

    /**
     * Whether a user meta key names plugin-internal or WordPress-core
     * state that a request must never write directly: membership
     * status/role (trusted by the memberships cron to grant roles),
     * payment, approval, invitation, 2FA/passkey, social-link and
     * reCAPTCHA state, the core capability keys (derived from the
     * real table prefix, never a hardcoded one) and the session
     * token store. Profile extra fields (userspn_user_*) and
     * standard profile keys (first_name, last_name, ...) are NOT
     * internal and keep saving exactly as before.
     *
     * Single canonical implementation: the AJAX dispatchers keep
     * thin private wrappers delegating here, and the REST API calls
     * this directly, so the three write paths can never drift apart.
     *
     * @since    1.1.148 (promoted from the AJAX dispatchers, 1.1.139)
     */
    public static function is_internal_meta_key($key) {
        $key = (string) $key;
        $prefixes = [
            'userspn_membership_',
            'userspn_stripe_',
            'userspn_approval_',
            'userspn_invitation_',
            'userspn_2fa_',
            'userspn_totp_',
            'userspn_passkey_',
            'userspn_social_',
            'userspn_recaptcha_',
            'userspn_pending_link_',
            'session_tokens',
        ];
        foreach ($prefixes as $prefix) {
            if (strpos($key, $prefix) === 0) {
                return true;
            }
        }
        global $wpdb;
        $exact = [
            $wpdb->prefix . 'capabilities',
            $wpdb->prefix . 'user_level',
            'userspn_approval_status',
            'userspn_role',
            'rich_editing',
            'admin_color',
        ];
        return in_array($key, $exact, true);
    }

    // ===================== P0: encrypted secrets =====================

    /**
     * Option keys that hold secrets and must be encrypted at rest,
     * masked in settings and excluded from exports.
     */
    public static function secret_option_keys() {
        return [
            'userspn_google_client_secret',
            'userspn_facebook_app_secret',
            'userspn_x_client_secret',
            'userspn_github_client_secret',
            'userspn_apple_private_key',
            'userspn_recaptcha_secret_key',
            'userspn_stripe_secret_key',
            'userspn_stripe_webhook_secret',
            // Suite Integrations notification channel credentials
            'userspn_suite_telegram_bot_token',
            'userspn_suite_whatsapp_access_token',
            'userspn_suite_sms_twilio_account_sid',
            'userspn_suite_sms_twilio_auth_token',
        ];
    }

    public static function is_secret_option($key) {
        return in_array($key, self::secret_option_keys(), true);
    }

    public static function sodium_available() {
        return function_exists('sodium_crypto_secretbox')
            && function_exists('sodium_crypto_secretbox_open')
            && defined('SODIUM_CRYPTO_SECRETBOX_NONCEBYTES')
            && defined('SODIUM_CRYPTO_SECRETBOX_KEYBYTES');
    }

    private static function secret_encryption_key() {
        $material = '';
        if (defined('SECURE_AUTH_KEY') && defined('SECURE_AUTH_SALT')) {
            $material = SECURE_AUTH_KEY . SECURE_AUTH_SALT;
        } elseif (function_exists('wp_salt')) {
            $material = wp_salt('secure_auth');
        }
        return hash('sha256', $material, true);
    }

    /**
     * Encrypt a secret for storage. Already-encrypted and empty values
     * pass through. Without sodium the plain value is returned and an
     * admin notice warns about it (see maybe_sodium_admin_notice()).
     */
    public static function encrypt_secret($plain) {
        if (!is_string($plain) || $plain === '' || strpos($plain, 'enc:v1:') === 0) {
            return $plain;
        }
        if (!self::sodium_available()) {
            return $plain;
        }
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $cipher = sodium_crypto_secretbox($plain, $nonce, self::secret_encryption_key());
        return 'enc:v1:' . base64_encode($nonce . $cipher);
    }

    public static function decrypt_secret($stored) {
        if (!is_string($stored) || strpos($stored, 'enc:v1:') !== 0) {
            return is_string($stored) ? $stored : '';
        }
        if (!self::sodium_available()) {
            return '';
        }
        $raw = base64_decode(substr($stored, 7), true);
        if ($raw === false || strlen($raw) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
            return '';
        }
        $nonce = substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $cipher = substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $plain = sodium_crypto_secretbox_open($cipher, $nonce, self::secret_encryption_key());
        return $plain === false ? '' : $plain;
    }

    /**
     * Read a secret option, transparently migrating legacy plain-text
     * values to encrypted storage on first read.
     */
    public static function get_secret_option($key) {
        $stored = get_option($key, '');
        if (!is_string($stored) || $stored === '') {
            return '';
        }
        if (strpos($stored, 'enc:v1:') === 0) {
            return self::decrypt_secret($stored);
        }
        if (self::sodium_available()) {
            update_option($key, self::encrypt_secret($stored));
        }
        return $stored;
    }

    /**
     * Masked representation for settings screens. Uses asterisks (not
     * bullets) so the value survives the password-field sanitizer;
     * the last 4 characters are shown only when they are in the
     * sanitizer's allowed charset.
     */
    public static function mask_secret($plain) {
        if (!is_string($plain) || $plain === '') {
            return '';
        }
        $suffix = '';
        if (strlen($plain) > 4) {
            $last4 = substr($plain, -4);
            if (preg_match('/^[A-Za-z0-9!@#$%^&*()_+\-=\[\]{}|;:,.<>?]{4}$/', $last4)) {
                $suffix = $last4;
            }
        }
        return '********' . $suffix;
    }

    /**
     * Prepare a submitted secret value for storage.
     * Returns null when the submitted value is the unchanged mask
     * (caller must keep the existing stored value).
     */
    public static function prepare_secret_for_storage($key, $value) {
        if (!is_string($value)) {
            return null;
        }
        // userspn-secret-mask-guard-20261224: a submitted value that is
        // only asterisks, or that IS its own mask, can never be a real
        // secret (a mask is what the settings screen displays instead of
        // the value). Never store it: keep the existing secret. This
        // closes the root cause of the PN incident in which the mask
        // itself ended up saved as the reCAPTCHA secret and Google then
        // rejected every registration.
        if ($value !== '' && (preg_match('/^\*+$/', $value) === 1 || hash_equals(self::mask_secret($value), $value))) {
            return null;
        }
        $current_plain = self::get_secret_option($key);
        if ($current_plain !== '' && hash_equals(self::mask_secret($current_plain), $value)) {
            return null;
        }
        return self::encrypt_secret($value);
    }

    /**
     * Warn admins when sodium is missing and secrets would be stored
     * in plain text, instead of doing so silently.
     */
    public function maybe_sodium_admin_notice() {
        if (self::sodium_available() || !current_user_can('manage_options')) {
            return;
        }
        echo '<div class="notice notice-warning"><p>' .
            esc_html__('UsersPN: the PHP sodium extension is not available, so OAuth client secrets cannot be encrypted at rest. Please enable sodium on your server.', 'userspn') .
            '</p></div>';
    }

    // ===================== P0: generic rate limiting =====================

    private static function rate_limit_key($context, $identifier) {
        return 'userspn_rl_' . hash('sha256', $context . '|' . self::get_user_ip() . '|' . strtolower((string) $identifier));
    }

    /**
     * Register one attempt for IP+identifier. Returns true when the
     * limit has been reached (caller must block), false otherwise.
     */
    public static function rate_limit_hit($context, $identifier, $limit, $window_seconds) {
        $key = self::rate_limit_key($context, $identifier);
        $attempts = (int) get_transient($key);
        if ($attempts >= $limit) {
            return true;
        }
        set_transient($key, $attempts + 1, $window_seconds);
        return false;
    }

    public static function rate_limit_clear($context, $identifier) {
        delete_transient(self::rate_limit_key($context, $identifier));
    }

    // ===================== P0: safe social account linking =====================

    /**
     * Decide whether a social identity may log in as an existing user
     * found by email. Already-linked identities pass; a different
     * linked identity is rejected; a first-time link never logs in
     * directly and instead requires confirmation via a link emailed
     * to the account address (30 minutes, single use, stored hashed).
     *
     * @return true|WP_Error
     */
    public static function social_login_link_check($user, $provider, $provider_id) {
        $providers = ['google', 'facebook', 'github', 'apple', 'x'];
        if (!in_array($provider, $providers, true) || empty($provider_id)) {
            return new WP_Error('identity_missing', __('Could not verify your identity with the provider.', 'userspn'));
        }
        $linked_id = get_user_meta($user->ID, 'userspn_' . $provider . '_id', true);
        if (!empty($linked_id)) {
            if (hash_equals((string) $linked_id, (string) $provider_id)) {
                return true;
            }
            return new WP_Error('identity_mismatch', __('This account is linked to a different identity.', 'userspn'));
        }
        return self::require_social_link_confirmation($user, $provider, $provider_id);
    }

    private static function require_social_link_confirmation($user, $provider, $provider_id) {
        $meta_key = 'userspn_' . $provider . '_link_pending';
        $pending = get_user_meta($user->ID, $meta_key, true);
        // Do not resend more than once a minute (anti-spam).
        if (is_array($pending) && !empty($pending['sent_at']) && (time() - (int) $pending['sent_at']) < 60) {
            return new WP_Error('link_confirmation_sent', __('We sent a confirmation link to your email address. Please use it to link this account.', 'userspn'));
        }
        $token = bin2hex(random_bytes(32));
        update_user_meta($user->ID, $meta_key, [
            'provider_id' => (string) $provider_id,
            'token_hash' => hash('sha256', $token),
            'expires' => time() + 1800,
            'sent_at' => time(),
        ]);
        $confirm_url = add_query_arg([
            'userspn_link_confirm' => $token,
            'userspn_link_provider' => $provider,
            'userspn_link_user' => $user->ID,
        ], home_url('/'));
        $site_name = get_bloginfo('name');
        $subject = sprintf(
            // translators: %s is the site name.
            __('[%s] Confirm linking your account', 'userspn'),
            $site_name
        );
        $message = sprintf(
            // translators: 1: provider name, 2: confirmation URL, 3: site name.
            __("Hello,\n\nSomeone tried to sign in with %1\$s using your email address. If this was you, confirm linking that identity to your account:\n\n%2\$s\n\nThe link expires in 30 minutes. If this was not you, ignore this email; no changes were made.\n\n%3\$s", 'userspn'),
            ucfirst($provider),
            $confirm_url,
            $site_name
        );
        wp_mail($user->user_email, $subject, $message);
        return new WP_Error('link_confirmation_required', __('We sent a confirmation link to your email address. Please use it to link this account.', 'userspn'));
    }

    /**
     * Handle the emailed link-confirmation. GET only shows a confirm
     * button (so mail scanners cannot burn the token); POST consumes
     * the token, links the identity and logs the user in. No WordPress
     * nonce can apply (the link arrives by email); the single-use,
     * expiring, hash-compared token is the CSRF credential.
     */
    public function handle_social_link_confirmation() {
        if (empty($_GET['userspn_link_confirm']) && empty($_POST['userspn_link_confirm'])) {
            return;
        }
        $token = isset($_REQUEST['userspn_link_confirm']) ? sanitize_text_field(wp_unslash($_REQUEST['userspn_link_confirm'])) : '';
        $provider = isset($_REQUEST['userspn_link_provider']) ? sanitize_key(wp_unslash($_REQUEST['userspn_link_provider'])) : '';
        $user_id = isset($_REQUEST['userspn_link_user']) ? absint(wp_unslash($_REQUEST['userspn_link_user'])) : 0;
        $providers = ['google', 'facebook', 'github', 'apple', 'x'];
        if (!in_array($provider, $providers, true) || !$user_id || $token === '') {
            return;
        }
        if (!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            $form = '<form method="post" action="' . esc_url(home_url('/')) . '">' .
                '<input type="hidden" name="userspn_link_confirm" value="' . esc_attr($token) . '">' .
                '<input type="hidden" name="userspn_link_provider" value="' . esc_attr($provider) . '">' .
                '<input type="hidden" name="userspn_link_user" value="' . esc_attr($user_id) . '">' .
                '<p>' . esc_html__('Confirm linking this sign-in method to your account?', 'userspn') . '</p>' .
                '<p><button type="submit">' . esc_html__('Confirm and sign in', 'userspn') . '</button></p>' .
                '</form>';
            // $form is intentional HTML (its URL, attributes and text are
            // escaped above), so escape it for the HTML context with the
            // plugin allowlist; esc_html() would print the markup as text
            // and break the confirmation button.
            wp_die(wp_kses($form, USERSPN_KSES), esc_html__('Confirm account linking', 'userspn'), ['response' => 200]);
        }
        $user = get_userdata($user_id);
        $meta_key = 'userspn_' . $provider . '_link_pending';
        $pending = $user ? get_user_meta($user_id, $meta_key, true) : null;
        $valid = $user && is_array($pending)
            && !empty($pending['token_hash']) && !empty($pending['provider_id'])
            && !empty($pending['expires']) && (int) $pending['expires'] >= time()
            && hash_equals((string) $pending['token_hash'], hash('sha256', $token));
        if (!$valid) {
            wp_safe_redirect(add_query_arg('userspn_link_error', '1', home_url('/')));
            exit;
        }
        $linked_id = get_user_meta($user_id, 'userspn_' . $provider . '_id', true);
        if (!empty($linked_id) && !hash_equals((string) $linked_id, (string) $pending['provider_id'])) {
            delete_user_meta($user_id, $meta_key);
            wp_safe_redirect(add_query_arg('userspn_link_error', '1', home_url('/')));
            exit;
        }
        update_user_meta($user_id, 'userspn_' . $provider . '_id', $pending['provider_id']);
        delete_user_meta($user_id, $meta_key);
        wp_set_current_user($user_id);
        wp_set_auth_cookie($user_id, true);
        do_action('wp_login', $user->user_login, $user);
        wp_safe_redirect(add_query_arg('userspn_link_success', '1', home_url('/')));
        exit;
    }

    /**
     * Anti-enumeration helper for registration: when the email already
     * has an account, notify the account owner (at most once an hour)
     * while the public response stays identical to a new registration.
     */
    public static function send_existing_account_notice($email) {
        $user = get_user_by('email', $email);
        if (!$user) {
            return;
        }
        $key = 'userspn_existing_notice_' . hash('sha256', strtolower($email));
        if (get_transient($key)) {
            return;
        }
        set_transient($key, 1, HOUR_IN_SECONDS);
        $site_name = get_bloginfo('name');
        $subject = sprintf(
            // translators: %s is the site name.
            __('[%s] You already have an account', 'userspn'),
            $site_name
        );
        $message = sprintf(
            // translators: 1: site name, 2: login URL, 3: password reset URL.
            __("Hello,\n\nSomeone tried to register on %1\$s with your email address, but you already have an account. You can sign in here:\n\n%2\$s\n\nIf you forgot your password, reset it here:\n\n%3\$s\n\nIf this was not you, ignore this email.\n\n%1\$s", 'userspn'),
            $site_name,
            wp_login_url(),
            wp_lostpassword_url()
        );
        wp_mail($user->user_email, $subject, $message);
    }
}
