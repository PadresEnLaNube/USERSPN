<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Two-Factor Authentication Login Integration for USERSPN plugin.
 *
 * This class handles the integration of 2FA with WordPress login flow.
 *
 * @link       padresenlanube.com/
 * @since      1.1.50
 * @package    USERSPN
 * @subpackage USERSPN/includes
 * @author     Padres en la Nube <info@padresenlanube.com>
 */

class USERSPN_2FA_Login {

    /**
     * Cookie holding the random token for the pending 2FA login. The
     * pending state itself (user ID, username, attempt count) lives in a
     * short-lived transient keyed by an HMAC of the token, so no PHP
     * session is ever started: starting one on every request breaks page
     * caching and is flagged by Site Health / Plugin Check.
     */
    const PENDING_COOKIE = 'userspn_2fa_pending';

    /** Seconds a pending 2FA login stays valid (matches the email code). */
    const PENDING_TTL = 600;

    /**
     * Initialize the class and set up hooks
     */
    public function __construct() {
        // Intercept login process
        add_filter('authenticate', [$this, 'intercept_login'], 30, 3);

        // Handle login page display
        add_action('login_form', [$this, 'maybe_show_2fa_form']);
        add_action('login_enqueue_scripts', [$this, 'enqueue_login_scripts']);

        // Handle 2FA verification
        add_action('login_form_userspn_2fa_verify', [$this, 'handle_2fa_verification']);

        // AJAX handlers for login page
        add_action('wp_ajax_nopriv_userspn_2fa_resend_login_code', [$this, 'ajax_resend_login_code']);

        // Handle 2FA cancellation
        add_action('login_init', [$this, 'handle_2fa_cancellation']);
    }

    /**
     * Kept for backwards compatibility: pending 2FA state no longer uses
     * a PHP session (see PENDING_COOKIE), so there is nothing to start.
     */
    public function maybe_start_session() {
    }

    private static function pending_transient_key($token) {
        return 'userspn_2fa_pending_' . hash_hmac('sha256', $token, wp_salt());
    }

    private static function set_pending_cookie($token, $expires) {
        if (headers_sent()) {
            return;
        }
        $path = defined('COOKIEPATH') && COOKIEPATH ? COOKIEPATH : '/';
        if (PHP_VERSION_ID >= 70300) {
            setcookie(self::PENDING_COOKIE, $token, [
                'expires' => $expires,
                'path' => $path,
                'secure' => is_ssl(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        } else {
            setcookie(self::PENDING_COOKIE, $token, $expires, $path, '', is_ssl(), true);
        }
    }

    private static function pending_token_from_cookie() {
        $token = isset($_COOKIE[self::PENDING_COOKIE])
            ? sanitize_text_field(wp_unslash($_COOKIE[self::PENDING_COOKIE])) : '';
        return preg_match('/^[a-f0-9]{64}$/', $token) ? $token : '';
    }

    /**
     * Start a pending 2FA login for a user whose password already
     * verified. Any previous pending login in this browser is revoked
     * (token rotation), and the cookie only carries the random token:
     * the user ID never leaves the server.
     */
    public static function start_pending_login($user_id, $username = '') {
        self::clear_pending_login();
        $token = bin2hex(random_bytes(32));
        $expires = time() + self::PENDING_TTL;
        set_transient(self::pending_transient_key($token), [
            'user_id' => (int) $user_id,
            'username' => (string) $username,
            'attempts' => 0,
            'expires' => $expires,
        ], self::PENDING_TTL);
        self::set_pending_cookie($token, $expires);
        $_COOKIE[self::PENDING_COOKIE] = $token;
        return $token;
    }

    /**
     * The pending 2FA login for this browser, or null when there is
     * none (no cookie, unknown/expired token).
     *
     * @return array{user_id:int,username:string,attempts:int,expires:int}|null
     */
    public static function get_pending_login() {
        $token = self::pending_token_from_cookie();
        if ($token === '') {
            return null;
        }
        $pending = get_transient(self::pending_transient_key($token));
        if (!is_array($pending) || empty($pending['user_id'])) {
            return null;
        }
        return $pending;
    }

    /** Record a failed verification attempt without extending the TTL. */
    public static function record_pending_attempt($attempts) {
        $token = self::pending_token_from_cookie();
        $pending = self::get_pending_login();
        if ($token === '' || $pending === null) {
            return;
        }
        $remaining = (int) $pending['expires'] - time();
        if ($remaining <= 0) {
            self::clear_pending_login();
            return;
        }
        $pending['attempts'] = (int) $attempts;
        set_transient(self::pending_transient_key($token), $pending, $remaining);
    }

    /** End the pending 2FA login (success, cancellation or lockout). */
    public static function clear_pending_login() {
        $token = self::pending_token_from_cookie();
        if ($token !== '') {
            delete_transient(self::pending_transient_key($token));
        }
        if (isset($_COOKIE[self::PENDING_COOKIE])) {
            self::set_pending_cookie('', time() - HOUR_IN_SECONDS);
            unset($_COOKIE[self::PENDING_COOKIE]);
        }
    }

    /**
     * Intercept login after username/password validation
     *
     * @param WP_User|WP_Error|null $user
     * @param string $username
     * @param string $password
     * @return WP_User|WP_Error
     */
    public function intercept_login($user, $username, $password) {
        // If already an error, pass it through
        if (is_wp_error($user)) {
            return $user;
        }

        // If no user object, pass through
        if (!$user instanceof WP_User) {
            return $user;
        }

        // Check if 2FA is globally enabled
        if (!USERSPN_2FA::is_2fa_enabled()) {
            return $user;
        }

        // Check if user has 2FA enabled
        if (!USERSPN_2FA::user_has_2fa_enabled($user->ID)) {
            // Check if 2FA is required for this user
            if (USERSPN_2FA::is_2fa_required_for_user($user->ID)) {
                // Check if in grace period
                if (!USERSPN_2FA::is_in_grace_period($user->ID)) {
                    // 2FA is required but not enabled, and grace period expired
                    return new WP_Error(
                        'userspn_2fa_required',
                        sprintf(
                            __('Two-factor authentication is required for your account. Please contact an administrator or set up 2FA in your profile.', 'userspn')
                        )
                    );
                }
            }
            // User doesn't have 2FA or is in grace period, allow login
            return $user;
        }

        // User has 2FA enabled - park the login as pending (transient +
        // HttpOnly cookie, no PHP session) until the code is verified.
        self::start_pending_login($user->ID, $username);

        // Send email code if method is email
        $method = get_user_meta($user->ID, 'userspn_2fa_method', true);
        if ($method === 'email') {
            USERSPN_2FA::send_email_2fa_code($user->ID);
        }

        // Return error to prevent immediate login
        // The error message will be replaced by the 2FA form
        $error = new WP_Error(
            'userspn_2fa_required',
            __('Two-factor authentication required.', 'userspn')
        );

        return $error;
    }

    /**
     * Show 2FA verification form on login page
     */
    public function maybe_show_2fa_form() {
        $pending = self::get_pending_login();
        if ($pending === null) {
            return;
        }

        $user_id = (int) $pending['user_id'];
        $user = get_userdata($user_id);

        if (!$user) {
            return;
        }

        $method = get_user_meta($user_id, 'userspn_2fa_method', true);

        // Hide the default login form
        ?>
        <style>
            #loginform > p:not(.userspn-2fa-verification),
            #loginform > .user-pass-wrap,
            #loginform > p.forgetmenot,
            #loginform > p.submit {
                display: none !important;
            }
        </style>

        <div class="userspn-2fa-verification">
            <p class="userspn-2fa-info">
                <strong><?php echo esc_html($user->display_name); ?></strong><br>
                <small><?php echo esc_html($user->user_email); ?></small>
            </p>

            <?php if ($method === 'email'): ?>
                <p class="message">
                    <i class="dashicons dashicons-email" style="vertical-align: middle;"></i>
                    <?php echo esc_html__('A verification code has been sent to your email address.', 'userspn'); ?>
                </p>
            <?php else: ?>
                <p class="message">
                    <i class="dashicons dashicons-smartphone" style="vertical-align: middle;"></i>
                    <?php echo esc_html__('Enter the verification code from your authenticator app.', 'userspn'); ?>
                </p>
            <?php endif; ?>

            <p>
                <label for="userspn_2fa_code">
                    <?php echo esc_html__('Verification Code', 'userspn'); ?>
                </label>
                <input
                    type="text"
                    name="userspn_2fa_code"
                    id="userspn_2fa_code"
                    class="input"
                    value=""
                    size="20"
                    maxlength="<?php echo $method === 'email' ? '6' : '8'; ?>"
                    autocomplete="off"
                    placeholder="<?php echo $method === 'email' ? '000000' : 'XXXX-XXXX'; ?>"
                    style="text-align: center; font-size: 18px; letter-spacing: 2px; font-family: monospace;"
                    autofocus
                />
            </p>

            <p class="submit">
                <input
                    type="submit"
                    name="wp-submit"
                    id="wp-submit"
                    class="button button-primary button-large"
                    value="<?php echo esc_attr__('Verify', 'userspn'); ?>"
                />
            </p>

            <p class="userspn-2fa-options">
                <?php if ($method === 'email'): ?>
                    <a href="#" id="userspn-2fa-resend-code" class="userspn-2fa-link">
                        <i class="dashicons dashicons-email-alt" style="vertical-align: middle;"></i>
                        <?php echo esc_html__('Resend code', 'userspn'); ?>
                    </a>
                    <br>
                <?php endif; ?>
                <a href="#" id="userspn-2fa-use-backup" class="userspn-2fa-link">
                    <i class="dashicons dashicons-backup" style="vertical-align: middle;"></i>
                    <?php echo esc_html__('Use backup code', 'userspn'); ?>
                </a>
                <br>
                <a href="<?php echo esc_url( wp_nonce_url( add_query_arg( 'userspn_2fa_cancel', '1', wp_login_url() ), 'userspn_2fa_cancel' ) ); ?>" class="userspn-2fa-link">
                    <i class="dashicons dashicons-arrow-left-alt" style="vertical-align: middle;"></i>
                    <?php echo esc_html__('Back to login', 'userspn'); ?>
                </a>
            </p>

            <div id="userspn-2fa-backup-section" style="display: none;">
                <p>
                    <label for="userspn_2fa_backup_code">
                        <?php echo esc_html__('Backup Code', 'userspn'); ?>
                    </label>
                    <input
                        type="text"
                        name="userspn_2fa_backup_code"
                        id="userspn_2fa_backup_code"
                        class="input"
                        value=""
                        size="20"
                        maxlength="9"
                        autocomplete="off"
                        placeholder="XXXX-XXXX"
                        style="text-align: center; font-size: 18px; letter-spacing: 2px; font-family: monospace;"
                    />
                </p>
                <p class="submit">
                    <input
                        type="submit"
                        name="wp-submit-backup"
                        id="wp-submit-backup"
                        class="button button-primary button-large"
                        value="<?php echo esc_attr__('Verify Backup Code', 'userspn'); ?>"
                    />
                </p>
                <p>
                    <a href="#" id="userspn-2fa-cancel-backup" class="userspn-2fa-link">
                        <?php echo esc_html__('Cancel', 'userspn'); ?>
                    </a>
                </p>
            </div>

            <input type="hidden" name="action" value="userspn_2fa_verify">
            <input type="hidden" name="userspn_2fa_nonce" value="<?php echo esc_attr( wp_create_nonce('userspn_2fa_verify') ); ?>">
        </div>
        <?php
    }

    /**
     * Enqueue scripts for login page
     */
    public function enqueue_login_scripts() {
        $pending = self::get_pending_login();
        if ($pending === null) {
            return;
        }

        ?>
        <style>
            .userspn-2fa-verification {
                margin-top: 20px;
            }
            .userspn-2fa-info {
                text-align: center;
                padding: 15px;
                background: #f0f0f1;
                border-radius: 4px;
                margin-bottom: 20px;
            }
            .userspn-2fa-info strong {
                font-size: 16px;
            }
            .userspn-2fa-info small {
                color: #646970;
            }
            .userspn-2fa-options {
                text-align: center;
                margin-top: 15px;
            }
            .userspn-2fa-link {
                text-decoration: none;
                color: #2271b1;
                font-size: 13px;
            }
            .userspn-2fa-link:hover {
                color: #135e96;
            }
            .userspn-2fa-link .dashicons {
                font-size: 16px;
                width: 16px;
                height: 16px;
            }
            #userspn_2fa_code::-webkit-inner-spin-button,
            #userspn_2fa_code::-webkit-outer-spin-button {
                -webkit-appearance: none;
                margin: 0;
            }
            #userspn_2fa_code[type=number] {
                -moz-appearance: textfield;
            }
        </style>

        <script type="text/javascript">
            document.addEventListener('DOMContentLoaded', function() {
                var useBackupBtn = document.getElementById('userspn-2fa-use-backup');
                var cancelBackupBtn = document.getElementById('userspn-2fa-cancel-backup');
                var backupSection = document.getElementById('userspn-2fa-backup-section');
                var normalInput = document.getElementById('userspn_2fa_code');
                var normalSubmit = document.getElementById('wp-submit');
                var resendBtn = document.getElementById('userspn-2fa-resend-code');

                if (useBackupBtn) {
                    useBackupBtn.addEventListener('click', function(e) {
                        e.preventDefault();
                        normalInput.closest('p').style.display = 'none';
                        normalSubmit.closest('p').style.display = 'none';
                        backupSection.style.display = 'block';
                        document.getElementById('userspn_2fa_backup_code').focus();
                    });
                }

                if (cancelBackupBtn) {
                    cancelBackupBtn.addEventListener('click', function(e) {
                        e.preventDefault();
                        backupSection.style.display = 'none';
                        normalInput.closest('p').style.display = 'block';
                        normalSubmit.closest('p').style.display = 'block';
                        normalInput.focus();
                    });
                }

                if (resendBtn) {
                    resendBtn.addEventListener('click', function(e) {
                        e.preventDefault();
                        var btn = this;
                        var originalText = btn.innerHTML;
                        btn.innerHTML = '<i class="dashicons dashicons-update spin" style="vertical-align: middle;"></i> <?php echo esc_js(__('Sending...', 'userspn')); ?>';
                        btn.style.pointerEvents = 'none';

                        fetch('<?php echo esc_url( admin_url('admin-ajax.php') ); ?>', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/x-www-form-urlencoded',
                            },
                            body: new URLSearchParams({
                                action: 'userspn_2fa_resend_login_code',
                                user_id: '<?php echo esc_attr( (int) $pending['user_id'] ); ?>',
                                nonce: '<?php echo esc_attr( wp_create_nonce('userspn_2fa_resend') ); ?>'
                            })
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                alert('<?php echo esc_js(__('A new code has been sent to your email.', 'userspn')); ?>');
                            } else {
                                alert(data.data || '<?php echo esc_js(__('Failed to send code. Please try again.', 'userspn')); ?>');
                            }
                            btn.innerHTML = originalText;
                            btn.style.pointerEvents = '';
                        })
                        .catch(error => {
                            alert('<?php echo esc_js(__('An error occurred. Please try again.', 'userspn')); ?>');
                            btn.innerHTML = originalText;
                            btn.style.pointerEvents = '';
                        });
                    });
                }

                // Auto-format backup code input
                var backupInput = document.getElementById('userspn_2fa_backup_code');
                if (backupInput) {
                    backupInput.addEventListener('input', function(e) {
                        var value = e.target.value.replace(/[^A-Za-z0-9]/g, '').toUpperCase();
                        if (value.length > 4) {
                            value = value.substring(0, 4) + '-' + value.substring(4, 8);
                        }
                        e.target.value = value;
                    });
                }

                // Handle form submission
                var loginForm = document.getElementById('loginform');
                if (loginForm) {
                    loginForm.addEventListener('submit', function(e) {
                        var backupInput = document.getElementById('userspn_2fa_backup_code');
                        var normalInput = document.getElementById('userspn_2fa_code');

                        // If backup section is visible, use backup code
                        if (backupSection.style.display !== 'none') {
                            normalInput.value = backupInput.value;
                        }
                    });
                }
            });
        </script>
        <?php
    }

    /**
     * Handle 2FA verification submission
     */
    public function handle_2fa_verification() {
        // Check if this is a 2FA verification request
        $action = isset($_POST['action']) ? sanitize_key(wp_unslash($_POST['action'])) : '';
        if ($action !== 'userspn_2fa_verify') {
            return;
        }

        // Verify nonce
        $nonce = isset($_POST['userspn_2fa_nonce']) ? sanitize_text_field(wp_unslash($_POST['userspn_2fa_nonce'])) : '';
        if (!wp_verify_nonce($nonce, 'userspn_2fa_verify')) {
            wp_die( esc_html__('Security check failed.', 'userspn') );
        }

        // The pending login must belong to this browser (cookie token).
        $pending = self::get_pending_login();
        if ($pending === null) {
            wp_safe_redirect(wp_login_url());
            exit;
        }

        $user_id = (int) $pending['user_id'];
        $user = get_userdata($user_id);

        if (!$user) {
            wp_safe_redirect(wp_login_url());
            exit;
        }

        // Rate limiting: max 5 attempts
        $attempts = isset($pending['attempts']) ? (int) $pending['attempts'] : 0;
        if ($attempts >= 5) {
            // Clear the pending login and force re-login
            self::clear_pending_login();
            $this->login_error(__('Too many failed attempts. Please log in again.', 'userspn'));
            return;
        }

        // Get verification code
        $code = isset($_POST['userspn_2fa_code']) ? sanitize_text_field(wp_unslash($_POST['userspn_2fa_code'])) : '';

        if (empty($code)) {
            $this->login_error(__('Please enter a verification code.', 'userspn'));
            return;
        }

        // Verify the code
        $verified = USERSPN_2FA::verify_2fa_code($user_id, $code);

        if (!$verified) {
            self::record_pending_attempt($attempts + 1);
            $this->login_error(__('Invalid verification code. Please try again.', 'userspn'));
            return;
        }

        // Code verified - complete the login
        $this->complete_login($user);
    }

    /**
     * Complete the login process
     *
     * @param WP_User $user
     */
    private function complete_login($user) {
        // The pending token is single-use: revoke it before logging in.
        self::clear_pending_login();

        // Set auth cookie
        wp_set_auth_cookie($user->ID, true);

        // Fire login action
        do_action('wp_login', $user->user_login, $user);

        // Determine redirect URL
        $redirect_to = isset($_REQUEST['redirect_to']) && is_scalar($_REQUEST['redirect_to'])
            ? esc_url_raw(wp_unslash($_REQUEST['redirect_to'])) : admin_url();
        $redirect_to = apply_filters('login_redirect', $redirect_to, '', $user);

        // Redirect
        wp_safe_redirect($redirect_to);
        exit;
    }

    /**
     * Show login error
     *
     * @param string $message
     */
    private function login_error($message) {
        $login_url = wp_login_url();
        $login_url = add_query_arg('userspn_2fa_error', urlencode($message), $login_url);

        wp_safe_redirect($login_url);
        exit;
    }

    /**
     * AJAX handler to resend login code
     */
    public function ajax_resend_login_code() {
        // Verify nonce
        $nonce = isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';
        if (!wp_verify_nonce($nonce, 'userspn_2fa_resend')) {
            wp_send_json_error(__('Security check failed.', 'userspn'));
        }

        $pending = self::get_pending_login();
        if ($pending === null) {
            wp_send_json_error(__('Session expired. Please log in again.', 'userspn'));
        }

        $user_id = (int) $pending['user_id'];
        $user = get_userdata($user_id);

        if (!$user) {
            wp_send_json_error(__('User not found.', 'userspn'));
        }

        // Check if method is email
        $method = get_user_meta($user_id, 'userspn_2fa_method', true);
        if ($method !== 'email') {
            wp_send_json_error(__('This method does not support resending codes.', 'userspn'));
        }

        // Send new code
        $result = USERSPN_2FA::send_email_2fa_code($user_id);

        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        }

        wp_send_json_success(__('A new verification code has been sent to your email.', 'userspn'));
    }

    /**
     * Handle 2FA cancellation
     */
    public function handle_2fa_cancellation() {
        $cancel = isset($_GET['userspn_2fa_cancel']) ? sanitize_text_field(wp_unslash($_GET['userspn_2fa_cancel'])) : '';
        if ($cancel !== '1') {
            return;
        }
        // State-changing link: require the nonce from the 2FA form so a
        // third-party page cannot cancel someone's pending login (CSRF).
        $nonce = isset($_GET['_wpnonce']) ? sanitize_text_field(wp_unslash($_GET['_wpnonce'])) : '';
        if (!wp_verify_nonce($nonce, 'userspn_2fa_cancel')) {
            return;
        }
        self::clear_pending_login();
        wp_safe_redirect(wp_login_url());
        exit;
    }
}

// Initialize the class
new USERSPN_2FA_Login();
