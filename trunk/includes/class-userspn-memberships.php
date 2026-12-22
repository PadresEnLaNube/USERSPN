<?php
/**
 * Paid memberships for UsersPN, powered by Stripe Checkout.
 *
 * Everything in this class is additive and opt-in: without a Stripe secret
 * key in UsersPN > Memberships the feature is fully disabled — the
 * [userspn_membership] shortcode renders nothing, checkout and the billing
 * portal refuse to run and the webhook endpoint rejects every request.
 * The admin screen stays reachable for administrators so the keys can be
 * entered in the first place.
 *
 * How it works:
 * - Administrators define plans (name, price, billing interval, role
 *   granted, access duration in days, optional drip delay in days).
 * - Members pay through a Stripe Checkout Session created with the Stripe
 *   API over wp_remote_post() — no SDK, no card data ever touches this
 *   site, so there is nothing card-related to store or leak.
 * - Access is granted only by the signed Stripe webhook
 *   (POST /wp-json/userspn/v1/stripe-webhook), never by the browser
 *   returning to the success URL. Events are deduplicated by event ID in
 *   a small table, so Stripe retries are idempotent.
 * - Granting a membership adds the plan role to the user, which is what
 *   the existing role-based content restriction (USERSPN_Features)
 *   checks, and stores an expiry timestamp in user meta. An hourly cron
 *   (plus a lazy check for the current user) removes the role once the
 *   membership expires, and activates drip-delayed memberships when
 *   their start date arrives.
 * - Members manage payment method, invoices and cancellation in the
 *   Stripe-hosted billing portal (must be enabled in the Stripe
 *   dashboard under Settings > Billing > Customer portal).
 *
 * Secrets (Stripe secret key and webhook signing secret) are stored with
 * the suite-wide enc:v1: encryption via USERSPN_Security, are masked in
 * the admin screen and excluded from settings exports. Audit log entries
 * contain plan IDs and statuses only — no emails, names or card data.
 *
 * Known limits (documented in README.txt as well): one membership per
 * user (a second subscription checkout is blocked while one is active;
 * plan changes happen in the Stripe billing portal and take effect on
 * the next renewal event, keeping the role stored at purchase time),
 * prices are created inline per checkout (no Stripe Product/Price
 * catalogue sync), no taxes/VAT calculation, no trials, no proration
 * handling beyond what Stripe does in the portal, and refunds do not
 * revoke access automatically (revoke manually from the members list).
 *
 * @link       padresenlanube.com/
 * @since      1.1.84
 * @package    USERSPN
 * @subpackage USERSPN/includes
 * @author     Padres en la Nube <info@padresenlanube.com>
 */

if (!defined('ABSPATH')) {
	exit;
}

class USERSPN_Memberships {

	const OPTION_SECRET_KEY = 'userspn_stripe_secret_key';
	const OPTION_WEBHOOK_SECRET = 'userspn_stripe_webhook_secret';
	const OPTION_CURRENCY = 'userspn_membership_currency';
	const OPTION_PLANS = 'userspn_membership_plans';
	const OPTION_PORTAL_URL = 'userspn_membership_portal_url';
	const OPTION_SUCCESS_URL = 'userspn_membership_success_url';
	const OPTION_CANCEL_URL = 'userspn_membership_cancel_url';
	const OPTION_DB_VERSION = 'userspn_memberships_db_version';

	const META_PLAN_ID = 'userspn_membership_plan_id';
	const META_PLAN_NAME = 'userspn_membership_plan_name';
	const META_STATUS = 'userspn_membership_status';
	const META_ROLE = 'userspn_membership_role';
	const META_ROLE_GRANTED = 'userspn_membership_role_granted';
	const META_STARTS_AT = 'userspn_membership_starts_at';
	const META_EXPIRES_AT = 'userspn_membership_expires_at';
	const META_CUSTOMER_ID = 'userspn_stripe_customer_id';
	const META_SUBSCRIPTION_ID = 'userspn_stripe_subscription_id';

	const PAGE_SLUG = 'userspn_memberships';
	const CRON_HOOK = 'userspn_memberships_cron';
	const WEBHOOK_TOLERANCE = 300;
	const API_BASE = 'https://api.stripe.com/v1/';

	/**
	 * Hook everything up. Called from USERSPN::userspn_define_common_hooks()
	 * (which runs on `init` priority 0), so `admin_menu`, `rest_api_init`
	 * and later `init` priorities are still ahead.
	 */
	public function register_hooks() {
		add_action('admin_menu', [$this, 'admin_menu'], 20);
		add_action('admin_init', [$this, 'maybe_create_events_table']);
		add_action('admin_post_userspn_memberships_save_settings', [$this, 'handle_save_settings']);
		add_action('admin_post_userspn_memberships_save_plan', [$this, 'handle_save_plan']);
		add_action('admin_post_userspn_memberships_delete_plan', [$this, 'handle_delete_plan']);
		add_action('admin_post_userspn_memberships_revoke_member', [$this, 'handle_revoke_member']);
		add_action('admin_post_userspn_memberships_test_connection', [$this, 'handle_test_connection']);

		// Member-facing actions (logged-in users only; there is no nopriv
		// variant, guests are sent to the login page by admin-post.php).
		add_action('admin_post_userspn_membership_checkout', [$this, 'handle_checkout']);
		add_action('admin_post_userspn_membership_billing_portal', [$this, 'handle_billing_portal']);

		add_action('rest_api_init', [$this, 'register_webhook_route']);
		add_shortcode('userspn_membership', [$this, 'shortcode_membership']);

		// Expiry/drip processing. The event is scheduled even while no key
		// is configured so access granted earlier still expires on time if
		// the key is removed later; the callback is a cheap no-op when
		// there are no members.
		add_action(self::CRON_HOOK, [$this, 'cron_process']);
		add_action('init', [$this, 'maybe_schedule_cron'], 20);
		add_action('init', [$this, 'maybe_expire_current_user'], 21);

		// Point restricted-content visitors at the plans page.
		add_filter('userspn_restricted_message', [$this, 'append_plans_link'], 10, 2);

		// GDPR export/erase for membership data.
		add_filter('wp_privacy_personal_data_exporters', [$this, 'register_exporter']);
		add_filter('wp_privacy_personal_data_erasers', [$this, 'register_eraser']);
	}

	/* ---------------------------------------------------------------------
	 * Settings and plans
	 * ------------------------------------------------------------------- */

	public function secret_key() {
		return class_exists('USERSPN_Security')
			? USERSPN_Security::get_secret_option(self::OPTION_SECRET_KEY)
			: '';
	}

	public function webhook_secret() {
		return class_exists('USERSPN_Security')
			? USERSPN_Security::get_secret_option(self::OPTION_WEBHOOK_SECRET)
			: '';
	}

	/** The whole feature is off until a secret key is saved. */
	public function is_enabled() {
		return $this->secret_key() !== '';
	}

	public function currency() {
		$currency = strtolower((string) get_option(self::OPTION_CURRENCY, 'eur'));
		return preg_match('/^[a-z]{3}$/', $currency) ? $currency : 'eur';
	}

	/** Currencies Stripe charges without minor units (amount = whole units). */
	private function is_zero_decimal_currency($currency) {
		return in_array(strtolower($currency), [
			'bif', 'clp', 'djf', 'gnf', 'jpy', 'kmf', 'krw', 'mga',
			'pyg', 'rwf', 'ugx', 'vnd', 'vuv', 'xaf', 'xof', 'xpf',
		], true);
	}

	/**
	 * All plans, keyed by plan ID. Each plan:
	 * id, name, amount (minor units), interval (once|day|week|month|year),
	 * interval_count, role, access_days (0 = until the subscription period
	 * ends; for one-time plans 0 = lifetime), drip_days (delay before the
	 * role is granted), active.
	 */
	public function plans() {
		$plans = get_option(self::OPTION_PLANS, []);
		return is_array($plans) ? $plans : [];
	}

	public function plan($plan_id) {
		$plans = $this->plans();
		return isset($plans[$plan_id]) && is_array($plans[$plan_id]) ? $plans[$plan_id] : null;
	}

	public function active_plans() {
		return array_filter($this->plans(), function ($plan) {
			return !empty($plan['active']);
		});
	}

	/** Roles a plan may grant: anything without manage_options. */
	private function grantable_roles() {
		global $wp_roles;
		$options = [];
		if (!isset($wp_roles) || !is_array($wp_roles->roles)) {
			return $options;
		}
		foreach ($wp_roles->roles as $slug => $role) {
			$wp_role = get_role($slug);
			if (!$wp_role || !empty($wp_role->capabilities['manage_options'])) {
				continue;
			}
			$options[] = [
				'slug' => $slug,
				'label' => function_exists('translate_user_role') ? translate_user_role($role['name']) : $role['name'],
			];
		}
		return $options;
	}

	private function is_grantable_role($slug) {
		foreach ($this->grantable_roles() as $role) {
			if ($role['slug'] === $slug) {
				return true;
			}
		}
		return false;
	}

	/** Human-readable price, e.g. "9.99 EUR / month". */
	public function format_price($plan) {
		$currency = strtoupper($this->currency());
		$amount = isset($plan['amount']) ? (int) $plan['amount'] : 0;
		$price = $this->is_zero_decimal_currency($currency)
			? number_format_i18n($amount)
			: number_format_i18n($amount / 100, 2);
		$text = $price . ' ' . $currency;
		$interval = isset($plan['interval']) ? $plan['interval'] : 'once';
		if ($interval !== 'once') {
			$count = max(1, isset($plan['interval_count']) ? (int) $plan['interval_count'] : 1);
			$labels = [
				'day' => _n('day', 'days', $count, 'userspn'),
				'week' => _n('week', 'weeks', $count, 'userspn'),
				'month' => _n('month', 'months', $count, 'userspn'),
				'year' => _n('year', 'years', $count, 'userspn'),
			];
			$text .= ' / ' . ($count > 1 ? $count . ' ' : '') . $labels[$interval];
		}
		return $text;
	}

	public function webhook_url() {
		return rest_url('userspn/v1/stripe-webhook');
	}

	private function portal_url() {
		$url = (string) get_option(self::OPTION_PORTAL_URL, '');
		return $url !== '' ? $this->absolute_url($url) : home_url('/');
	}

	private function absolute_url($url) {
		return wp_parse_url($url, PHP_URL_SCHEME) ? $url : home_url($url);
	}

	private function return_url($option, $notice) {
		$url = (string) get_option($option, '');
		$url = $url === '' ? $this->portal_url() : $this->absolute_url($url);
		return add_query_arg('userspn_membership', $notice, $url);
	}

	/* ---------------------------------------------------------------------
	 * Stripe API (no SDK)
	 * ------------------------------------------------------------------- */

	/**
	 * Call the Stripe API with form-encoded parameters, the way Stripe
	 * expects them (nested arrays become bracketed keys via
	 * http_build_query). Returns the decoded response array, or WP_Error
	 * with a PII-free message (Stripe error code/type only).
	 */
	private function stripe_request($method, $path, $params = [], $idempotency_key = '') {
		$key = $this->secret_key();
		if ($key === '') {
			return new WP_Error('userspn_stripe_disabled', __('Stripe is not configured.', 'userspn'));
		}
		$headers = [
			'Authorization' => 'Bearer ' . $key,
			'Stripe-Version' => '2024-06-20',
		];
		if ($idempotency_key !== '') {
			$headers['Idempotency-Key'] = $idempotency_key;
		}
		$args = [
			'method' => $method,
			'headers' => $headers,
			'timeout' => 20,
		];
		$url = self::API_BASE . ltrim($path, '/');
		if ($method === 'GET') {
			if (!empty($params)) {
				$url = add_query_arg($params, $url);
			}
		} else {
			$args['headers']['Content-Type'] = 'application/x-www-form-urlencoded';
			$args['body'] = http_build_query($params, '', '&');
		}
		$response = wp_remote_request($url, $args);
		if (is_wp_error($response)) {
			return new WP_Error('userspn_stripe_http', $response->get_error_message());
		}
		$code = (int) wp_remote_retrieve_response_code($response);
		$data = json_decode(wp_remote_retrieve_body($response), true);
		if ($code < 200 || $code >= 300 || !is_array($data)) {
			$error_code = isset($data['error']['code']) ? sanitize_key($data['error']['code']) : 'http_' . $code;
			$error_type = isset($data['error']['type']) ? sanitize_key($data['error']['type']) : '';
			$this->audit('membership_stripe_error', 'Stripe API request failed', [
				'path' => sanitize_text_field($path),
				'error_code' => $error_code,
				'error_type' => $error_type,
			]);
			return new WP_Error('userspn_stripe_api', sprintf(
				/* translators: %s: Stripe error code */
				__('Stripe rejected the request (%s).', 'userspn'),
				$error_code
			));
		}
		return $data;
	}

	/** Only ever redirect the browser to Stripe's own hosted pages. */
	private function is_stripe_url($url) {
		$host = wp_parse_url((string) $url, PHP_URL_HOST);
		return is_string($host) && ($host === 'stripe.com' || substr($host, -11) === '.stripe.com');
	}

	/* ---------------------------------------------------------------------
	 * Checkout and billing portal (member actions)
	 * ------------------------------------------------------------------- */

	public function handle_checkout() {
		if (!is_user_logged_in()) {
			wp_safe_redirect(wp_login_url($this->portal_url()));
			exit;
		}
		$plan_id = isset($_POST['plan_id']) ? sanitize_key(wp_unslash($_POST['plan_id'])) : '';
		check_admin_referer('userspn_membership_checkout_' . $plan_id);
		$user_id = get_current_user_id();

		if (!$this->is_enabled()) {
			$this->redirect_to_portal('disabled');
		}
		$plan = $this->plan($plan_id);
		if (!$plan || empty($plan['active'])) {
			$this->redirect_to_portal('plan_unavailable');
		}
		// Pending/rejected accounts cannot sign in anyway; this also stops
		// a session issued before approval was switched on from paying.
		if (get_user_meta($user_id, 'userspn_approval_status', true) === 'pending'
			|| get_user_meta($user_id, 'userspn_approval_status', true) === 'rejected') {
			$this->redirect_to_portal('pending_approval');
		}
		// One subscription at a time: plan changes and cancellation happen
		// in the Stripe billing portal, not by stacking subscriptions.
		$membership = $this->membership($user_id);
		if ($membership['subscription_id'] !== ''
			&& in_array($membership['status'], ['active', 'canceling', 'past_due'], true)) {
			$this->redirect_to_portal('already_member');
		}

		$user = get_userdata($user_id);
		$metadata = [
			'userspn_user_id' => (string) $user_id,
			'userspn_plan_id' => $plan_id,
		];
		$line_item = [
			'quantity' => 1,
			'price_data' => [
				'currency' => $this->currency(),
				'unit_amount' => (int) $plan['amount'],
				'product_data' => ['name' => $plan['name']],
			],
		];
		$params = [
			'mode' => $plan['interval'] === 'once' ? 'payment' : 'subscription',
			'line_items' => [$line_item],
			'client_reference_id' => (string) $user_id,
			'metadata' => $metadata,
			'allow_promotion_codes' => 'true',
			'success_url' => $this->return_url(self::OPTION_SUCCESS_URL, 'success'),
			'cancel_url' => $this->return_url(self::OPTION_CANCEL_URL, 'cancelled'),
		];
		if ($plan['interval'] !== 'once') {
			$params['line_items'][0]['price_data']['recurring'] = [
				'interval' => $plan['interval'],
				'interval_count' => max(1, (int) $plan['interval_count']),
			];
			$params['subscription_data'] = ['metadata' => $metadata];
		} else {
			$params['payment_intent_data'] = ['metadata' => $metadata];
		}
		$customer_id = (string) get_user_meta($user_id, self::META_CUSTOMER_ID, true);
		if ($customer_id !== '') {
			$params['customer'] = $customer_id;
		} elseif ($user) {
			$params['customer_email'] = $user->user_email;
		}

		$session = $this->stripe_request(
			'POST',
			'checkout/sessions',
			$params,
			'userspn-checkout-' . $user_id . '-' . $plan_id . '-' . wp_generate_uuid4()
		);
		if (is_wp_error($session) || empty($session['url']) || !$this->is_stripe_url($session['url'])) {
			$this->redirect_to_portal('checkout_error');
		}
		$this->audit('membership_checkout_started', 'Membership checkout started', [
			'plan_id' => $plan_id,
		], $user_id);
		// External redirect to Stripe's hosted checkout (host checked above).
		wp_redirect(esc_url_raw($session['url'])); // phpcs:ignore WordPress.Security.SafeRedirect
		exit;
	}

	public function handle_billing_portal() {
		if (!is_user_logged_in()) {
			wp_safe_redirect(wp_login_url($this->portal_url()));
			exit;
		}
		check_admin_referer('userspn_membership_billing_portal');
		$user_id = get_current_user_id();
		if (!$this->is_enabled()) {
			$this->redirect_to_portal('disabled');
		}
		$customer_id = (string) get_user_meta($user_id, self::META_CUSTOMER_ID, true);
		if ($customer_id === '') {
			$this->redirect_to_portal('no_billing_account');
		}
		$session = $this->stripe_request('POST', 'billing_portal/sessions', [
			'customer' => $customer_id,
			'return_url' => $this->portal_url(),
		]);
		if (is_wp_error($session) || empty($session['url']) || !$this->is_stripe_url($session['url'])) {
			// Most common cause: the customer portal is not enabled yet in
			// the Stripe dashboard (Settings > Billing > Customer portal).
			$this->redirect_to_portal('portal_error');
		}
		wp_redirect(esc_url_raw($session['url'])); // phpcs:ignore WordPress.Security.SafeRedirect
		exit;
	}

	private function redirect_to_portal($notice) {
		wp_safe_redirect(add_query_arg('userspn_membership', $notice, $this->portal_url()));
		exit;
	}

	/* ---------------------------------------------------------------------
	 * Membership state
	 * ------------------------------------------------------------------- */

	/** Current membership of a user, from user meta. */
	public function membership($user_id) {
		$user_id = (int) $user_id;
		return [
			'plan_id' => (string) get_user_meta($user_id, self::META_PLAN_ID, true),
			'plan_name' => (string) get_user_meta($user_id, self::META_PLAN_NAME, true),
			'status' => (string) get_user_meta($user_id, self::META_STATUS, true),
			'role' => (string) get_user_meta($user_id, self::META_ROLE, true),
			'role_granted' => get_user_meta($user_id, self::META_ROLE_GRANTED, true) === '1',
			'starts_at' => (int) get_user_meta($user_id, self::META_STARTS_AT, true),
			'expires_at' => (int) get_user_meta($user_id, self::META_EXPIRES_AT, true),
			'customer_id' => (string) get_user_meta($user_id, self::META_CUSTOMER_ID, true),
			'subscription_id' => (string) get_user_meta($user_id, self::META_SUBSCRIPTION_ID, true),
		];
	}

	public function is_active_member($user_id) {
		$membership = $this->membership($user_id);
		if (!in_array($membership['status'], ['active', 'canceling', 'past_due'], true)) {
			return false;
		}
		return $membership['expires_at'] === 0 || $membership['expires_at'] > time();
	}

	/**
	 * Grant (or renew) a membership. $expires_at is the candidate expiry
	 * computed by the caller from the Stripe event; an existing later
	 * expiry for the same plan is never shortened, which makes duplicate
	 * and out-of-order events harmless. 0 means lifetime (one-time plans
	 * without an access duration).
	 */
	private function grant($user_id, $plan, $expires_at, $status = 'active') {
		$user_id = (int) $user_id;
		$user = get_userdata($user_id);
		if (!$user || !$plan) {
			return false;
		}
		$now = time();
		$existing = $this->membership($user_id);
		$same_plan = $existing['plan_id'] === $plan['id']
			&& in_array($existing['status'], ['active', 'canceling', 'past_due'], true);

		// Drip delay only applies to a fresh membership, not to renewals.
		$drip_days = isset($plan['drip_days']) ? (int) $plan['drip_days'] : 0;
		$starts_at = $same_plan && $existing['starts_at'] > 0
			? $existing['starts_at']
			: $now + $drip_days * DAY_IN_SECONDS;

		if ($expires_at > 0 && $same_plan && $existing['expires_at'] > $expires_at) {
			$expires_at = $existing['expires_at'];
		}

		// Switching plans: drop the previous plan role if we granted it.
		if (!$same_plan && $existing['role'] !== '' && $existing['role'] !== $plan['role']
			&& $existing['role_granted']) {
			$user->remove_role($existing['role']);
		}

		update_user_meta($user_id, self::META_PLAN_ID, $plan['id']);
		update_user_meta($user_id, self::META_PLAN_NAME, $plan['name']);
		update_user_meta($user_id, self::META_STATUS, $status);
		update_user_meta($user_id, self::META_ROLE, $plan['role']);
		update_user_meta($user_id, self::META_STARTS_AT, $starts_at);
		update_user_meta($user_id, self::META_EXPIRES_AT, (int) $expires_at);

		if ($starts_at <= $now) {
			$this->apply_role($user_id, $plan['role']);
		} else {
			// Role arrives via cron when the drip delay ends.
			update_user_meta($user_id, self::META_ROLE_GRANTED, '0');
		}

		$this->audit('membership_granted', 'Membership granted or renewed', [
			'plan_id' => $plan['id'],
			'status' => $status,
			'expires_at' => (int) $expires_at,
		], $user_id);
		do_action('userspn_membership_granted', $user_id, $plan, (int) $expires_at);
		return true;
	}

	/**
	 * Add the plan role, remembering whether we added it. A role the user
	 * already had for other reasons is never removed on expiry.
	 */
	private function apply_role($user_id, $role) {
		$user = get_userdata((int) $user_id);
		if (!$user || $role === '' || user_can($user_id, 'manage_options')) {
			return;
		}
		// The role comes from user meta (META_ROLE), which must never
		// be able to name a privileged role: only roles without
		// manage_options — the same allowlist enforced when a plan is
		// created — may ever be granted from stored state.
		if (!$this->is_grantable_role($role)) {
			return;
		}
		$already = in_array($role, (array) $user->roles, true);
		$was_granted = get_user_meta($user_id, self::META_ROLE_GRANTED, true) === '1'
			&& get_user_meta($user_id, self::META_ROLE, true) === $role;
		if (!$already) {
			$user->add_role($role);
		}
		update_user_meta($user_id, self::META_ROLE_GRANTED, (!$already || $was_granted) ? '1' : '0');
	}

	/** End a membership now: remove the granted role, keep the history. */
	private function revoke($user_id, $status = 'expired') {
		$user_id = (int) $user_id;
		$user = get_userdata($user_id);
		if (!$user) {
			return;
		}
		$membership = $this->membership($user_id);
		if ($membership['role'] !== '' && $membership['role_granted']
			&& !user_can($user_id, 'manage_options')) {
			$user->remove_role($membership['role']);
		}
		update_user_meta($user_id, self::META_ROLE_GRANTED, '0');
		update_user_meta($user_id, self::META_STATUS, $status);
		if ($membership['expires_at'] === 0 || $membership['expires_at'] > time()) {
			update_user_meta($user_id, self::META_EXPIRES_AT, time());
		}
		$this->audit('membership_revoked', 'Membership ended', [
			'plan_id' => $membership['plan_id'],
			'status' => $status,
		], $user_id);
		do_action('userspn_membership_revoked', $user_id, $membership['plan_id'], $status);
	}

	/* ---------------------------------------------------------------------
	 * Stripe webhook
	 * ------------------------------------------------------------------- */

	public function register_webhook_route() {
		register_rest_route('userspn/v1', '/stripe-webhook', [
			'methods' => 'POST',
			'callback' => [$this, 'handle_webhook'],
			// Public by design: Stripe cannot log in. Authenticity is the
			// HMAC signature verified in handle_webhook() before anything
			// is read from the payload.
			'permission_callback' => '__return_true',
		]);
	}

	public function handle_webhook($request) {
		$secret = $this->webhook_secret();
		if (!$this->is_enabled() || $secret === '') {
			return new WP_REST_Response(['error' => 'memberships_disabled'], 503);
		}
		$payload = $request->get_body();
		$signature = (string) $request->get_header('stripe-signature');
		if (!$this->verify_signature($payload, $signature, $secret)) {
			$this->audit('membership_webhook_rejected', 'Stripe webhook signature verification failed', []);
			return new WP_REST_Response(['error' => 'invalid_signature'], 400);
		}
		$event = json_decode($payload, true);
		if (!is_array($event) || empty($event['id']) || empty($event['type'])) {
			return new WP_REST_Response(['error' => 'invalid_event'], 400);
		}
		$event_id = sanitize_text_field($event['id']);
		$type = sanitize_text_field($event['type']);

		// Idempotency: claim the event ID first. A duplicate delivery is
		// acknowledged without re-processing; if processing fails the
		// claim is released so Stripe's retry can succeed.
		$claim = $this->claim_event($event_id, $type);
		if ($claim === false) {
			return new WP_REST_Response(['error' => 'storage_failed'], 500);
		}
		if ($claim === 0) {
			return new WP_REST_Response(['received' => true, 'duplicate' => true], 200);
		}
		$object = isset($event['data']['object']) && is_array($event['data']['object'])
			? $event['data']['object'] : [];
		try {
			switch ($type) {
				case 'checkout.session.completed':
					$this->on_checkout_completed($object);
					break;
				case 'invoice.paid':
					$this->on_invoice_paid($object, isset($event['created']) ? (int) $event['created'] : time());
					break;
				case 'customer.subscription.updated':
					$this->on_subscription_updated($object);
					break;
				case 'customer.subscription.deleted':
					$this->on_subscription_deleted($object);
					break;
				default:
					// Unhandled event types are acknowledged so Stripe
					// does not retry them.
					break;
			}
		} catch (Exception $e) {
			$this->release_event($event_id);
			$this->audit('membership_webhook_error', 'Stripe webhook processing failed', [
				'event_type' => $type,
			]);
			return new WP_REST_Response(['error' => 'processing_failed'], 500);
		}
		return new WP_REST_Response(['received' => true], 200);
	}

	/**
	 * Verify the Stripe-Signature header: HMAC-SHA256 of "timestamp.payload"
	 * with the webhook signing secret, constant-time comparison, and a
	 * timestamp tolerance against replay.
	 */
	private function verify_signature($payload, $header, $secret) {
		if (!is_string($payload) || $payload === '' || $header === '') {
			return false;
		}
		$timestamp = 0;
		$signatures = [];
		foreach (explode(',', $header) as $part) {
			$pair = explode('=', trim($part), 2);
			if (count($pair) !== 2) {
				continue;
			}
			if ($pair[0] === 't') {
				$timestamp = (int) $pair[1];
			} elseif ($pair[0] === 'v1') {
				$signatures[] = $pair[1];
			}
		}
		if ($timestamp <= 0 || empty($signatures)) {
			return false;
		}
		if (abs(time() - $timestamp) > self::WEBHOOK_TOLERANCE) {
			return false;
		}
		$expected = hash_hmac('sha256', $timestamp . '.' . $payload, $secret);
		foreach ($signatures as $signature) {
			if (hash_equals($expected, $signature)) {
				return true;
			}
		}
		return false;
	}

	private function events_table() {
		global $wpdb;
		return $wpdb->prefix . 'userspn_stripe_events';
	}

	public function maybe_create_events_table() {
		if (get_option(self::OPTION_DB_VERSION, '') === '1') {
			return;
		}
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table = $this->events_table();
		$charset_collate = $wpdb->get_charset_collate();
		dbDelta("CREATE TABLE $table (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			event_id varchar(255) NOT NULL,
			event_type varchar(100) NOT NULL DEFAULT '',
			processed_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY event_id (event_id)
		) $charset_collate;");
		update_option(self::OPTION_DB_VERSION, '1');
	}

	/** 1 when this delivery claimed the event, 0 when duplicate, false on error. */
	private function claim_event($event_id, $type) {
		global $wpdb;
		$this->maybe_create_events_table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$result = $wpdb->query($wpdb->prepare(
			"INSERT IGNORE INTO {$this->events_table()} (event_id, event_type, processed_at) VALUES (%s, %s, %s)",
			$event_id,
			$type,
			current_time('mysql', true)
		));
		return $result === false ? false : (int) $result;
	}

	private function release_event($event_id) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->delete($this->events_table(), ['event_id' => $event_id], ['%s']);
	}

	/** Find the WordPress user behind a Stripe customer/subscription ID. */
	private function user_by_meta($meta_key, $value) {
		if (!is_string($value) || $value === '') {
			return 0;
		}
		$users = get_users([
			'meta_key' => $meta_key,
			'meta_value' => $value,
			'fields' => 'ID',
			'number' => 1,
		]);
		return !empty($users) ? (int) $users[0] : 0;
	}

	/** Candidate expiry for a plan paid at $paid_at with period end $period_end. */
	private function candidate_expiry($plan, $paid_at, $period_end) {
		$access_days = isset($plan['access_days']) ? (int) $plan['access_days'] : 0;
		if ($access_days > 0) {
			return $paid_at + $access_days * DAY_IN_SECONDS;
		}
		if ($plan['interval'] === 'once') {
			return 0; // Lifetime.
		}
		if ($period_end > 0) {
			return $period_end;
		}
		// Fallback estimate if Stripe did not send a period end.
		$count = max(1, (int) $plan['interval_count']);
		$seconds = ['day' => DAY_IN_SECONDS, 'week' => WEEK_IN_SECONDS,
			'month' => MONTH_IN_SECONDS, 'year' => YEAR_IN_SECONDS];
		return $paid_at + $count * $seconds[$plan['interval']];
	}

	private function on_checkout_completed($session) {
		$metadata = isset($session['metadata']) && is_array($session['metadata']) ? $session['metadata'] : [];
		$user_id = isset($metadata['userspn_user_id']) ? (int) $metadata['userspn_user_id'] : 0;
		if ($user_id <= 0 && !empty($session['client_reference_id'])) {
			$user_id = (int) $session['client_reference_id'];
		}
		$plan = isset($metadata['userspn_plan_id']) ? $this->plan(sanitize_key($metadata['userspn_plan_id'])) : null;
		if ($user_id <= 0 || !$plan || !get_userdata($user_id)) {
			return;
		}
		$mode = isset($session['mode']) ? $session['mode'] : '';
		$payment_status = isset($session['payment_status']) ? $session['payment_status'] : '';
		if ($mode === 'payment' && !in_array($payment_status, ['paid', 'no_payment_required'], true)) {
			return; // Asynchronous payment still pending; invoice.paid follows.
		}

		if (!empty($session['customer'])) {
			update_user_meta($user_id, self::META_CUSTOMER_ID, sanitize_text_field($session['customer']));
		}
		$period_end = 0;
		if (!empty($session['subscription'])) {
			$subscription_id = sanitize_text_field($session['subscription']);
			update_user_meta($user_id, self::META_SUBSCRIPTION_ID, $subscription_id);
			$subscription = $this->stripe_request('GET', 'subscriptions/' . $subscription_id);
			if (!is_wp_error($subscription) && !empty($subscription['current_period_end'])) {
				$period_end = (int) $subscription['current_period_end'];
			}
		}
		$this->grant($user_id, $plan, $this->candidate_expiry($plan, time(), $period_end));
	}

	private function on_invoice_paid($invoice, $event_created) {
		$subscription_id = '';
		if (!empty($invoice['subscription'])) {
			$subscription_id = sanitize_text_field($invoice['subscription']);
		} elseif (!empty($invoice['parent']['subscription_details']['subscription'])) {
			// Newer Stripe API versions nest the subscription here.
			$subscription_id = sanitize_text_field($invoice['parent']['subscription_details']['subscription']);
		}
		$user_id = $this->user_by_meta(self::META_SUBSCRIPTION_ID, $subscription_id);
		if ($user_id <= 0 && !empty($invoice['customer'])) {
			$user_id = $this->user_by_meta(self::META_CUSTOMER_ID, sanitize_text_field($invoice['customer']));
		}
		if ($user_id <= 0) {
			return;
		}
		$membership = $this->membership($user_id);
		$plan = $this->plan($membership['plan_id']);
		if (!$plan || in_array($membership['status'], ['expired', 'canceled'], true)) {
			return;
		}
		if ($subscription_id !== '' && $membership['subscription_id'] !== ''
			&& $membership['subscription_id'] !== $subscription_id) {
			return; // Invoice for a different (older) subscription.
		}
		$period_end = 0;
		if (!empty($invoice['lines']['data'][0]['period']['end'])) {
			$period_end = (int) $invoice['lines']['data'][0]['period']['end'];
		}
		$paid_at = !empty($invoice['created']) ? (int) $invoice['created'] : $event_created;
		$this->grant($user_id, $plan, $this->candidate_expiry($plan, $paid_at, $period_end));
	}

	private function on_subscription_updated($subscription) {
		if (empty($subscription['id'])) {
			return;
		}
		$subscription_id = sanitize_text_field($subscription['id']);
		$user_id = $this->user_by_meta(self::META_SUBSCRIPTION_ID, $subscription_id);
		if ($user_id <= 0 && !empty($subscription['metadata']['userspn_user_id'])) {
			$user_id = (int) $subscription['metadata']['userspn_user_id'];
		}
		if ($user_id <= 0 || !get_userdata($user_id)) {
			return;
		}
		$membership = $this->membership($user_id);
		$plan = $this->plan($membership['plan_id']);
		if (!$plan && !empty($subscription['metadata']['userspn_plan_id'])) {
			$plan = $this->plan(sanitize_key($subscription['metadata']['userspn_plan_id']));
		}
		if (!$plan) {
			return;
		}
		if (!empty($subscription['customer'])) {
			update_user_meta($user_id, self::META_CUSTOMER_ID, sanitize_text_field($subscription['customer']));
		}
		update_user_meta($user_id, self::META_SUBSCRIPTION_ID, $subscription_id);

		$status = isset($subscription['status']) ? $subscription['status'] : '';
		$period_end = !empty($subscription['current_period_end']) ? (int) $subscription['current_period_end'] : 0;
		if (in_array($status, ['active', 'trialing'], true)) {
			$canceling = !empty($subscription['cancel_at_period_end']);
			$expires = (int) $plan['access_days'] > 0
				? $membership['expires_at']
				: $this->candidate_expiry($plan, time(), $period_end);
			$this->grant($user_id, $plan, $expires, $canceling ? 'canceling' : 'active');
		} elseif (in_array($status, ['past_due', 'unpaid'], true)) {
			// Keep access until the paid period ends; cron expires it then.
			// Stripe retries the payment in the meantime (dunning).
			update_user_meta($user_id, self::META_STATUS, 'past_due');
			$this->audit('membership_past_due', 'Membership payment past due', [
				'plan_id' => $plan['id'],
			], $user_id);
		} elseif (in_array($status, ['canceled', 'incomplete_expired'], true)) {
			$this->revoke($user_id, 'canceled');
		}
		// 'incomplete'/'paused' need no action: access follows the expiry.
	}

	private function on_subscription_deleted($subscription) {
		if (empty($subscription['id'])) {
			return;
		}
		$user_id = $this->user_by_meta(self::META_SUBSCRIPTION_ID, sanitize_text_field($subscription['id']));
		if ($user_id <= 0 && !empty($subscription['metadata']['userspn_user_id'])) {
			$user_id = (int) $subscription['metadata']['userspn_user_id'];
		}
		if ($user_id > 0 && get_userdata($user_id)) {
			$this->revoke($user_id, 'canceled');
		}
	}

	/* ---------------------------------------------------------------------
	 * Expiry and drip processing
	 * ------------------------------------------------------------------- */

	public function maybe_schedule_cron() {
		if (!wp_next_scheduled(self::CRON_HOOK)) {
			wp_schedule_event(time() + HOUR_IN_SECONDS, 'hourly', self::CRON_HOOK);
		}
	}

	public function cron_process() {
		$now = time();

		// Expire memberships whose paid access has ended.
		$expired = get_users([
			'fields' => 'ID',
			'number' => 500,
			'meta_query' => [
				'relation' => 'AND',
				['key' => self::META_STATUS, 'value' => ['active', 'canceling', 'past_due'], 'compare' => 'IN'],
				['key' => self::META_EXPIRES_AT, 'value' => 0, 'compare' => '>', 'type' => 'NUMERIC'],
				['key' => self::META_EXPIRES_AT, 'value' => $now, 'compare' => '<=', 'type' => 'NUMERIC'],
			],
		]);
		foreach ($expired as $user_id) {
			$this->revoke((int) $user_id, 'expired');
		}

		// Activate drip-delayed memberships whose start date arrived.
		$starting = get_users([
			'fields' => 'ID',
			'number' => 500,
			'meta_query' => [
				'relation' => 'AND',
				['key' => self::META_STATUS, 'value' => ['active', 'canceling', 'past_due'], 'compare' => 'IN'],
				['key' => self::META_ROLE_GRANTED, 'value' => '0'],
				['key' => self::META_STARTS_AT, 'value' => $now, 'compare' => '<=', 'type' => 'NUMERIC'],
			],
		]);
		foreach ($starting as $user_id) {
			$membership = $this->membership((int) $user_id);
			if ($membership['expires_at'] > 0 && $membership['expires_at'] <= $now) {
				continue;
			}
			$user = get_userdata((int) $user_id);
			if ($user && $membership['role'] !== ''
				&& !in_array($membership['role'], (array) $user->roles, true)) {
				$this->apply_role((int) $user_id, $membership['role']);
				$this->audit('membership_drip_activated', 'Drip-delayed membership activated', [
					'plan_id' => $membership['plan_id'],
				], (int) $user_id);
			}
		}

		// Webhook deduplication rows are only needed for Stripe's retry
		// window (a few days); keep 90 days for troubleshooting.
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->query($wpdb->prepare(
			"DELETE FROM {$this->events_table()} WHERE processed_at < DATE_SUB(NOW(), INTERVAL %d DAY)",
			90
		));
	}

	/** Do not wait for cron to cut off the person browsing right now. */
	public function maybe_expire_current_user() {
		$user_id = get_current_user_id();
		if ($user_id <= 0) {
			return;
		}
		$membership = $this->membership($user_id);
		if (in_array($membership['status'], ['active', 'canceling', 'past_due'], true)
			&& $membership['expires_at'] > 0 && $membership['expires_at'] <= time()) {
			$this->revoke($user_id, 'expired');
		}
	}

	/* ---------------------------------------------------------------------
	 * Member portal shortcode
	 * ------------------------------------------------------------------- */

	/**
	 * [userspn_membership] — status, plans and billing portal link.
	 * Attributes: show="both|status|plans", plan="plan_id" (single plan).
	 * Renders nothing while Stripe is not configured.
	 */
	public function shortcode_membership($atts) {
		if (!$this->is_enabled()) {
			return '';
		}
		$atts = shortcode_atts(['show' => 'both', 'plan' => ''], $atts, 'userspn_membership');
		$show = in_array($atts['show'], ['both', 'status', 'plans'], true) ? $atts['show'] : 'both';

		ob_start();
		echo '<div class="userspn-membership">';
		$this->render_portal_notice();

		if (!is_user_logged_in()) {
			echo '<p>' . esc_html__('Log in to manage your membership.', 'userspn')
				. ' <a href="' . esc_url(wp_login_url(get_permalink() ? get_permalink() : home_url('/'))) . '">'
				. esc_html__('Log in', 'userspn') . '</a> '
				. esc_html__('or', 'userspn')
				. ' <a href="' . esc_url(wp_registration_url()) . '">'
				. esc_html__('create an account', 'userspn') . '</a>.</p>';
			if ($show !== 'status') {
				$this->render_plans($atts['plan'], false);
			}
			echo '</div>';
			return ob_get_clean();
		}

		$user_id = get_current_user_id();
		$membership = $this->membership($user_id);
		if ($show !== 'plans') {
			$this->render_status($membership);
		}
		if ($show !== 'status') {
			$this->render_plans($atts['plan'], true, $membership);
		}
		echo '</div>';
		return ob_get_clean();
	}

	private function render_portal_notice() {
		$notice = isset($_GET['userspn_membership']) ? sanitize_key(wp_unslash($_GET['userspn_membership'])) : '';
		$messages = [
			'success' => __('Payment received. Your membership activates as soon as Stripe confirms it, usually within a few seconds — refresh this page if it does not show yet.', 'userspn'),
			'cancelled' => __('Checkout cancelled. No charge was made.', 'userspn'),
			'already_member' => __('You already have an active subscription. Use "Manage billing" to change or cancel it.', 'userspn'),
			'plan_unavailable' => __('That plan is not available right now.', 'userspn'),
			'checkout_error' => __('We could not start the checkout. Please try again in a moment.', 'userspn'),
			'portal_error' => __('We could not open the billing portal. Please contact the site administrator.', 'userspn'),
			'no_billing_account' => __('There is no billing account for your user yet.', 'userspn'),
			'pending_approval' => __('Your account is awaiting administrator approval, so memberships are not available yet.', 'userspn'),
			'disabled' => __('Memberships are currently unavailable.', 'userspn'),
		];
		if (isset($messages[$notice])) {
			echo '<p class="userspn-membership-notice" role="status">' . esc_html($messages[$notice]) . '</p>';
		}
	}

	private function render_status($membership) {
		echo '<div class="userspn-membership-status">';
		if ($membership['plan_id'] === '' || $membership['status'] === '') {
			echo '<p>' . esc_html__('You do not have a membership yet.', 'userspn') . '</p>';
			echo '</div>';
			return;
		}
		$plan_name = $membership['plan_name'] !== '' ? $membership['plan_name'] : $membership['plan_id'];
		$status_labels = [
			'active' => __('Active', 'userspn'),
			'canceling' => __('Active, cancels at the end of the paid period', 'userspn'),
			'past_due' => __('Payment past due — please update your payment method', 'userspn'),
			'expired' => __('Expired', 'userspn'),
			'canceled' => __('Cancelled', 'userspn'),
		];
		$status = isset($status_labels[$membership['status']]) ? $status_labels[$membership['status']] : $membership['status'];
		echo '<p><strong>' . esc_html($plan_name) . '</strong> — ' . esc_html($status) . '</p>';

		$now = time();
		if ($membership['starts_at'] > $now
			&& in_array($membership['status'], ['active', 'canceling', 'past_due'], true)) {
			echo '<p>' . sprintf(
				/* translators: %s: date access starts */
				esc_html__('Your access starts on %s.', 'userspn'),
				esc_html(date_i18n(get_option('date_format'), $membership['starts_at']))
			) . '</p>';
		}
		if ($membership['expires_at'] > 0) {
			$label = in_array($membership['status'], ['active', 'canceling', 'past_due'], true)
				/* translators: %s: date until which the membership access is active. */
				? __('Access until %s.', 'userspn')
				/* translators: %s: date on which the membership access ended. */
				: __('Access ended on %s.', 'userspn');
			echo '<p>' . sprintf(
				/* translators: %s: expiry date */
				esc_html($label),
				esc_html(date_i18n(get_option('date_format'), $membership['expires_at']))
			) . '</p>';
		} elseif (in_array($membership['status'], ['active', 'canceling', 'past_due'], true)) {
			echo '<p>' . esc_html__('Lifetime access.', 'userspn') . '</p>';
		}

		if ($membership['customer_id'] !== '') {
			echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
			echo '<input type="hidden" name="action" value="userspn_membership_billing_portal" />';
			wp_nonce_field('userspn_membership_billing_portal');
			echo '<button type="submit" class="button">' . esc_html__('Manage billing', 'userspn') . '</button>';
			echo '</form>';
			echo '<p class="description">' . esc_html__('Update your payment method, download invoices or cancel in the secure Stripe portal.', 'userspn') . '</p>';
		}
		echo '</div>';
	}

	private function render_plans($only_plan_id, $logged_in, $membership = null) {
		$plans = $this->active_plans();
		if ($only_plan_id !== '') {
			$plans = isset($plans[$only_plan_id]) ? [$only_plan_id => $plans[$only_plan_id]] : [];
		}
		if (empty($plans)) {
			return;
		}
		echo '<div class="userspn-membership-plans">';
		foreach ($plans as $plan) {
			echo '<div class="userspn-membership-plan">';
			echo '<h3>' . esc_html($plan['name']) . '</h3>';
			echo '<p class="userspn-membership-price">' . esc_html($this->format_price($plan)) . '</p>';
			if ((int) $plan['access_days'] > 0) {
				echo '<p>' . sprintf(
					/* translators: %d: number of days of access */
					esc_html(_n('%d day of access per payment.', '%d days of access per payment.', (int) $plan['access_days'], 'userspn')),
					(int) $plan['access_days']
				) . '</p>';
			} elseif ($plan['interval'] === 'once') {
				echo '<p>' . esc_html__('Lifetime access.', 'userspn') . '</p>';
			}
			if ((int) $plan['drip_days'] > 0) {
				echo '<p>' . sprintf(
					/* translators: %d: number of days before access starts */
					esc_html(_n('Access starts %d day after payment.', 'Access starts %d days after payment.', (int) $plan['drip_days'], 'userspn')),
					(int) $plan['drip_days']
				) . '</p>';
			}
			$is_current = $logged_in && $membership
				&& $membership['plan_id'] === $plan['id']
				&& in_array($membership['status'], ['active', 'canceling', 'past_due'], true);
			if ($is_current) {
				echo '<p><strong>' . esc_html__('Your current plan', 'userspn') . '</strong></p>';
			} elseif ($logged_in) {
				echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
				echo '<input type="hidden" name="action" value="userspn_membership_checkout" />';
				echo '<input type="hidden" name="plan_id" value="' . esc_attr($plan['id']) . '" />';
				wp_nonce_field('userspn_membership_checkout_' . $plan['id']);
				echo '<button type="submit" class="button">' . esc_html__('Subscribe', 'userspn') . '</button>';
				echo '</form>';
			} else {
				echo '<p><a class="button" href="' . esc_url(wp_login_url($this->portal_url())) . '">'
					. esc_html__('Log in to subscribe', 'userspn') . '</a></p>';
			}
			echo '</div>';
		}
		echo '</div>';
	}

	/** Append a plans link to the restricted-content message. */
	public function append_plans_link($message, $post_id) {
		if (!$this->is_enabled() || empty($this->active_plans())) {
			return $message;
		}
		$portal_url = (string) get_option(self::OPTION_PORTAL_URL, '');
		if ($portal_url === '' || strpos($message, $portal_url) !== false) {
			return $message;
		}
		return $message . ' ' . sprintf(
			/* translators: %s: membership plans URL */
			__('Already a member, or want to join? <a href="%s">See membership plans</a>.', 'userspn'),
			esc_url($portal_url)
		);
	}

	/* ---------------------------------------------------------------------
	 * Admin screen
	 * ------------------------------------------------------------------- */

	public function admin_menu() {
		add_submenu_page(
			'userspn_options',
			__('UsersPN Memberships', 'userspn'),
			__('Memberships', 'userspn'),
			'manage_options',
			self::PAGE_SLUG,
			[$this, 'render_admin_page']
		);
	}

	private function admin_notices() {
		$notices = [
			'settings_saved' => ['success', __('Membership settings saved.', 'userspn')],
			'plan_saved' => ['success', __('Plan saved.', 'userspn')],
			'plan_deleted' => ['success', __('Plan deleted. Existing members keep their access until it expires.', 'userspn')],
			'member_revoked' => ['success', __('Membership revoked. The role was removed; cancel the subscription in Stripe too if it is still billing.', 'userspn')],
			'connection_ok' => ['success', __('Stripe connection works.', 'userspn')],
			'connection_failed' => ['error', __('Stripe rejected the secret key. Check the key and, for restricted keys, its permissions.', 'userspn')],
			'invalid_key' => ['error', __('That does not look like a Stripe secret key (sk_… or rk_…) or webhook signing secret (whsec_…). Nothing was changed for that field.', 'userspn')],
			'invalid_plan' => ['error', __('The plan needs a name, a price above zero and a role that can be granted.', 'userspn')],
			'error' => ['error', __('Something went wrong. Please try again.', 'userspn')],
		];
		$key = isset($_GET['userspn_notice']) ? sanitize_key(wp_unslash($_GET['userspn_notice'])) : '';
		if (isset($notices[$key])) {
			echo '<div class="notice notice-' . esc_attr($notices[$key][0]) . ' is-dismissible"><p>'
				. esc_html($notices[$key][1]) . '</p></div>';
		}
	}

	public function render_admin_page() {
		if (!current_user_can('manage_options')) {
			wp_die(esc_html__('You do not have permission to access this page.', 'userspn'));
		}
		echo '<div class="wrap">';
		echo '<h1>' . esc_html__('UsersPN Memberships', 'userspn') . '</h1>';
		$this->admin_notices();
		if (!$this->is_enabled()) {
			echo '<div class="notice notice-info"><p>'
				. esc_html__('Paid memberships are off. Add your Stripe secret key below to switch them on; until then the member portal shortcode renders nothing and checkout is disabled.', 'userspn')
				. '</p></div>';
		} elseif ($this->webhook_secret() === '') {
			echo '<div class="notice notice-warning"><p>'
				. esc_html__('A secret key is saved but the webhook signing secret is missing, so payments cannot activate memberships yet. Create the webhook endpoint in Stripe (URL below) and paste its signing secret.', 'userspn')
				. '</p></div>';
		}
		$this->render_settings_form();
		$this->render_plans_section();
		$this->render_members_section();
		echo '</div>';
	}

	private function render_settings_form() {
		$secret_mask = class_exists('USERSPN_Security')
			? USERSPN_Security::mask_secret($this->secret_key()) : '';
		$webhook_mask = class_exists('USERSPN_Security')
			? USERSPN_Security::mask_secret($this->webhook_secret()) : '';
		?>
		<h2><?php esc_html_e('Stripe settings', 'userspn'); ?></h2>
		<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
			<input type="hidden" name="action" value="userspn_memberships_save_settings" />
			<?php wp_nonce_field('userspn_memberships_save_settings'); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="userspn_stripe_secret_key"><?php esc_html_e('Stripe secret key', 'userspn'); ?></label></th>
					<td>
						<input type="password" id="userspn_stripe_secret_key" name="userspn_stripe_secret_key" class="regular-text" autocomplete="off" value="<?php echo esc_attr($secret_mask); ?>" placeholder="sk_live_…" />
						<p class="description"><?php esc_html_e('From Stripe > Developers > API keys. Stored encrypted (enc:v1:) and never shown again; leave the masked value untouched to keep the current key, clear the field and save to switch memberships off. Use a test key (sk_test_…) while setting up.', 'userspn'); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="userspn_stripe_webhook_secret"><?php esc_html_e('Webhook signing secret', 'userspn'); ?></label></th>
					<td>
						<input type="password" id="userspn_stripe_webhook_secret" name="userspn_stripe_webhook_secret" class="regular-text" autocomplete="off" value="<?php echo esc_attr($webhook_mask); ?>" placeholder="whsec_…" />
						<p class="description">
							<?php esc_html_e('In Stripe > Developers > Webhooks add an endpoint with this URL:', 'userspn'); ?>
							<code><?php echo esc_html($this->webhook_url()); ?></code><br />
							<?php esc_html_e('Enable these events: checkout.session.completed, invoice.paid, customer.subscription.updated, customer.subscription.deleted. Then paste the endpoint signing secret here. Memberships activate only through this signed webhook, never from the browser return.', 'userspn'); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="userspn_membership_currency"><?php esc_html_e('Currency', 'userspn'); ?></label></th>
					<td>
						<input type="text" id="userspn_membership_currency" name="userspn_membership_currency" class="small-text" maxlength="3" value="<?php echo esc_attr(strtoupper($this->currency())); ?>" />
						<p class="description"><?php esc_html_e('Three-letter ISO code for all plans, e.g. EUR or USD. Changing it does not convert existing plan prices.', 'userspn'); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="userspn_membership_portal_url"><?php esc_html_e('Member portal URL', 'userspn'); ?></label></th>
					<td>
						<input type="url" id="userspn_membership_portal_url" name="userspn_membership_portal_url" class="regular-text" value="<?php echo esc_attr(get_option(self::OPTION_PORTAL_URL, '')); ?>" placeholder="<?php echo esc_attr(home_url('/')); ?>" />
						<p class="description"><?php esc_html_e('Page holding the [userspn_membership] shortcode. Used as the return address after checkout and the billing portal, and linked from restricted-content messages.', 'userspn'); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="userspn_membership_success_url"><?php esc_html_e('Checkout success URL', 'userspn'); ?></label></th>
					<td>
						<input type="url" id="userspn_membership_success_url" name="userspn_membership_success_url" class="regular-text" value="<?php echo esc_attr(get_option(self::OPTION_SUCCESS_URL, '')); ?>" />
						<p class="description"><?php esc_html_e('Optional. Defaults to the member portal URL.', 'userspn'); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="userspn_membership_cancel_url"><?php esc_html_e('Checkout cancel URL', 'userspn'); ?></label></th>
					<td>
						<input type="url" id="userspn_membership_cancel_url" name="userspn_membership_cancel_url" class="regular-text" value="<?php echo esc_attr(get_option(self::OPTION_CANCEL_URL, '')); ?>" />
						<p class="description"><?php esc_html_e('Optional. Defaults to the member portal URL.', 'userspn'); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button(__('Save settings', 'userspn')); ?>
		</form>
		<?php if ($this->is_enabled()) : ?>
		<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
			<input type="hidden" name="action" value="userspn_memberships_test_connection" />
			<?php wp_nonce_field('userspn_memberships_test_connection'); ?>
			<?php submit_button(__('Test Stripe connection', 'userspn'), 'secondary', 'submit', false); ?>
		</form>
		<?php endif; ?>
		<p class="description"><?php esc_html_e('Members manage payment methods, invoices and cancellation in the Stripe-hosted billing portal; enable it once in Stripe under Settings > Billing > Customer portal. Card data never reaches this site.', 'userspn'); ?></p>
		<?php
	}

	private function render_plans_section() {
		$plans = $this->plans();
		$edit_id = isset($_GET['edit_plan']) ? sanitize_key(wp_unslash($_GET['edit_plan'])) : '';
		$editing = $edit_id !== '' ? $this->plan($edit_id) : null;
		$roles = $this->grantable_roles();
		?>
		<h2 id="userspn-membership-plans"><?php esc_html_e('Membership plans', 'userspn'); ?></h2>
		<p class="description"><?php esc_html_e('A plan grants its role while the membership is active, which is what the "UsersPN content access" restriction and the [userspn_restrict] shortcode check. Editing a plan does not change existing subscriptions or the role already granted; new checkouts use the new values.', 'userspn'); ?></p>
		<?php if (!empty($plans)) : ?>
		<table class="widefat striped">
			<thead><tr>
				<th><?php esc_html_e('Name', 'userspn'); ?></th>
				<th><?php esc_html_e('Price', 'userspn'); ?></th>
				<th><?php esc_html_e('Role granted', 'userspn'); ?></th>
				<th><?php esc_html_e('Access days', 'userspn'); ?></th>
				<th><?php esc_html_e('Drip days', 'userspn'); ?></th>
				<th><?php esc_html_e('Active', 'userspn'); ?></th>
				<th><?php esc_html_e('Actions', 'userspn'); ?></th>
			</tr></thead>
			<tbody>
			<?php foreach ($plans as $plan) : ?>
				<tr>
					<td><strong><?php echo esc_html($plan['name']); ?></strong><br /><code><?php echo esc_html($plan['id']); ?></code></td>
					<td><?php echo esc_html($this->format_price($plan)); ?></td>
					<td><?php echo esc_html($plan['role']); ?></td>
					<td><?php echo (int) $plan['access_days'] > 0 ? esc_html(number_format_i18n((int) $plan['access_days'])) : esc_html__('Subscription period / lifetime', 'userspn'); ?></td>
					<td><?php echo esc_html(number_format_i18n((int) $plan['drip_days'])); ?></td>
					<td><?php echo !empty($plan['active']) ? esc_html__('Yes', 'userspn') : esc_html__('No', 'userspn'); ?></td>
					<td>
						<a href="<?php echo esc_url(admin_url('admin.php?page=' . self::PAGE_SLUG . '&edit_plan=' . $plan['id'])); ?>"><?php esc_html_e('Edit', 'userspn'); ?></a>
						<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:inline" onsubmit="return confirm('<?php echo esc_js(__('Delete this plan? Existing members keep access until it expires.', 'userspn')); ?>');">
							<input type="hidden" name="action" value="userspn_memberships_delete_plan" />
							<input type="hidden" name="plan_id" value="<?php echo esc_attr($plan['id']); ?>" />
							<?php wp_nonce_field('userspn_memberships_delete_plan_' . $plan['id']); ?>
							<button type="submit" class="button-link button-link-delete"><?php esc_html_e('Delete', 'userspn'); ?></button>
						</form>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php endif; ?>

		<h3><?php echo $editing ? esc_html__('Edit plan', 'userspn') : esc_html__('Add plan', 'userspn'); ?></h3>
		<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
			<input type="hidden" name="action" value="userspn_memberships_save_plan" />
			<input type="hidden" name="plan_id" value="<?php echo esc_attr($editing ? $editing['id'] : ''); ?>" />
			<?php wp_nonce_field('userspn_memberships_save_plan'); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="userspn_plan_name"><?php esc_html_e('Name', 'userspn'); ?></label></th>
					<td><input type="text" id="userspn_plan_name" name="plan_name" class="regular-text" required value="<?php echo esc_attr($editing ? $editing['name'] : ''); ?>" placeholder="<?php esc_attr_e('e.g. Premium', 'userspn'); ?>" /></td>
				</tr>
				<tr>
					<th scope="row"><label for="userspn_plan_price"><?php esc_html_e('Price', 'userspn'); ?></label></th>
					<td>
						<input type="text" id="userspn_plan_price" name="plan_price" class="small-text" required inputmode="decimal" value="<?php echo esc_attr($editing ? $this->amount_to_input($editing['amount']) : ''); ?>" placeholder="9.99" />
						<?php echo esc_html(strtoupper($this->currency())); ?>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="userspn_plan_interval"><?php esc_html_e('Billing interval', 'userspn'); ?></label></th>
					<td>
						<?php $interval = $editing ? $editing['interval'] : 'month'; ?>
						<select id="userspn_plan_interval" name="plan_interval">
							<option value="once" <?php selected($interval, 'once'); ?>><?php esc_html_e('One-time payment', 'userspn'); ?></option>
							<option value="day" <?php selected($interval, 'day'); ?>><?php esc_html_e('Daily', 'userspn'); ?></option>
							<option value="week" <?php selected($interval, 'week'); ?>><?php esc_html_e('Weekly', 'userspn'); ?></option>
							<option value="month" <?php selected($interval, 'month'); ?>><?php esc_html_e('Monthly', 'userspn'); ?></option>
							<option value="year" <?php selected($interval, 'year'); ?>><?php esc_html_e('Yearly', 'userspn'); ?></option>
						</select>
						<label><?php esc_html_e('every', 'userspn'); ?>
							<input type="number" name="plan_interval_count" class="small-text" min="1" max="365" value="<?php echo esc_attr($editing ? (int) $editing['interval_count'] : 1); ?>" />
						</label>
						<p class="description"><?php esc_html_e('Interval count multiplies the interval (e.g. monthly every 3 = quarterly). Stripe caps it per interval; values above the cap are reduced when saving.', 'userspn'); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="userspn_plan_role"><?php esc_html_e('Role granted', 'userspn'); ?></label></th>
					<td>
						<select id="userspn_plan_role" name="plan_role">
							<?php foreach ($roles as $role) : ?>
								<option value="<?php echo esc_attr($role['slug']); ?>" <?php selected($editing ? $editing['role'] : '', $role['slug']); ?>><?php echo esc_html($role['label']); ?></option>
							<?php endforeach; ?>
						</select>
						<p class="description"><?php esc_html_e('Roles with administrator capabilities cannot be sold. Create a dedicated role (e.g. "Member") and restrict content to it.', 'userspn'); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="userspn_plan_access_days"><?php esc_html_e('Access duration (days)', 'userspn'); ?></label></th>
					<td>
						<input type="number" id="userspn_plan_access_days" name="plan_access_days" class="small-text" min="0" value="<?php echo esc_attr($editing ? (int) $editing['access_days'] : 0); ?>" />
						<p class="description"><?php esc_html_e('Days of access each payment buys. 0 = until the subscription period ends (recurring plans) or lifetime (one-time plans). Set it when access should differ from the billing period, e.g. pay monthly, access 45 days.', 'userspn'); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="userspn_plan_drip_days"><?php esc_html_e('Drip delay (days)', 'userspn'); ?></label></th>
					<td>
						<input type="number" id="userspn_plan_drip_days" name="plan_drip_days" class="small-text" min="0" value="<?php echo esc_attr($editing ? (int) $editing['drip_days'] : 0); ?>" />
						<p class="description"><?php esc_html_e('Days to wait after the first payment before the role (and therefore restricted content) is granted. 0 = immediate. Renewals are never delayed.', 'userspn'); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e('Active', 'userspn'); ?></th>
					<td><label><input type="checkbox" name="plan_active" value="1" <?php checked(!$editing || !empty($editing['active'])); ?> /> <?php esc_html_e('Offer this plan in the member portal', 'userspn'); ?></label></td>
				</tr>
			</table>
			<?php submit_button($editing ? __('Save plan', 'userspn') : __('Add plan', 'userspn')); ?>
			<?php if ($editing) : ?>
				<a href="<?php echo esc_url(admin_url('admin.php?page=' . self::PAGE_SLUG)); ?>"><?php esc_html_e('Cancel editing', 'userspn'); ?></a>
			<?php endif; ?>
		</form>
		<?php
	}

	/** Stored minor units back to an editable decimal string. */
	private function amount_to_input($amount) {
		$amount = (int) $amount;
		if ($this->is_zero_decimal_currency($this->currency())) {
			return (string) $amount;
		}
		return number_format($amount / 100, 2, '.', '');
	}

	/** Editable decimal string ("9.99" or "9,99") to minor units. */
	private function input_to_amount($input) {
		$input = str_replace(',', '.', trim((string) $input));
		if (!is_numeric($input)) {
			return 0;
		}
		$value = (float) $input;
		if ($this->is_zero_decimal_currency($this->currency())) {
			return (int) round($value);
		}
		return (int) round($value * 100);
	}

	private function render_members_section() {
		$members = get_users([
			'number' => 100,
			'orderby' => 'registered',
			'order' => 'DESC',
			'meta_query' => [
				['key' => self::META_PLAN_ID, 'compare' => 'EXISTS'],
			],
		]);
		?>
		<h2><?php esc_html_e('Members', 'userspn'); ?></h2>
		<?php if (empty($members)) : ?>
			<p><?php esc_html_e('No memberships yet.', 'userspn'); ?> <a href="#userspn-membership-plans"><?php esc_html_e('Review membership plans', 'userspn'); ?></a></p>
		<?php else : ?>
		<table class="widefat striped">
			<thead><tr>
				<th><?php esc_html_e('User', 'userspn'); ?></th>
				<th><?php esc_html_e('Plan', 'userspn'); ?></th>
				<th><?php esc_html_e('Status', 'userspn'); ?></th>
				<th><?php esc_html_e('Access until', 'userspn'); ?></th>
				<th><?php esc_html_e('Stripe subscription', 'userspn'); ?></th>
				<th><?php esc_html_e('Actions', 'userspn'); ?></th>
			</tr></thead>
			<tbody>
			<?php foreach ($members as $member) :
				$membership = $this->membership($member->ID);
				?>
				<tr>
					<td><a href="<?php echo esc_url(get_edit_user_link($member->ID)); ?>"><?php echo esc_html($member->display_name); ?></a><br /><?php echo esc_html($member->user_email); ?></td>
					<td><?php echo esc_html($membership['plan_name'] !== '' ? $membership['plan_name'] : $membership['plan_id']); ?></td>
					<td><?php echo esc_html($membership['status']); ?></td>
					<td><?php echo $membership['expires_at'] > 0
						? esc_html(date_i18n(get_option('date_format'), $membership['expires_at']))
						: esc_html__('Lifetime', 'userspn'); ?></td>
					<td><?php echo $membership['subscription_id'] !== '' ? '<code>' . esc_html($membership['subscription_id']) . '</code>' : '—'; ?></td>
					<td>
						<?php if (in_array($membership['status'], ['active', 'canceling', 'past_due'], true)) : ?>
						<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" onsubmit="return confirm('<?php echo esc_js(__('Revoke this membership now? The role is removed immediately. This does not cancel billing in Stripe.', 'userspn')); ?>');">
							<input type="hidden" name="action" value="userspn_memberships_revoke_member" />
							<input type="hidden" name="user_id" value="<?php echo esc_attr($member->ID); ?>" />
							<?php wp_nonce_field('userspn_memberships_revoke_member_' . $member->ID); ?>
							<button type="submit" class="button-link button-link-delete"><?php esc_html_e('Revoke', 'userspn'); ?></button>
						</form>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<p class="description"><?php esc_html_e('Showing the 100 most recently registered members. Revoking removes access here; cancel the subscription in Stripe as well if it should stop billing (refunds in Stripe do not revoke access automatically).', 'userspn'); ?></p>
		<?php endif; ?>
		<?php
	}

	/* --- Admin POST handlers -------------------------------------------- */

	private function redirect_admin($notice) {
		wp_safe_redirect(admin_url('admin.php?page=' . self::PAGE_SLUG . '&userspn_notice=' . $notice));
		exit;
	}

	private function require_admin($nonce_action) {
		if (!current_user_can('manage_options')) {
			wp_die(esc_html__('You do not have permission to change these settings.', 'userspn'));
		}
		check_admin_referer($nonce_action);
	}

	public function handle_save_settings() {
		$this->require_admin('userspn_memberships_save_settings');
		$invalid = false;
		foreach ([
			'userspn_stripe_secret_key' => [self::OPTION_SECRET_KEY, '/^(sk|rk)_(test|live)_/'],
			'userspn_stripe_webhook_secret' => [self::OPTION_WEBHOOK_SECRET, '/^whsec_/'],
		] as $field => $config) {
			list($option, $pattern) = $config;
			$value = isset($_POST[$field]) ? trim(wp_unslash($_POST[$field])) : '';
			if ($value === '') {
				update_option($option, '');
				continue;
			}
			$prepared = class_exists('USERSPN_Security')
				? USERSPN_Security::prepare_secret_for_storage($option, $value)
				: $value;
			if ($prepared === null) {
				continue; // Unchanged mask: keep the stored secret.
			}
			if (!preg_match($pattern, $value)) {
				$invalid = true;
				continue;
			}
			update_option($option, $prepared);
		}
		$currency = isset($_POST['userspn_membership_currency'])
			? strtolower(sanitize_text_field(wp_unslash($_POST['userspn_membership_currency']))) : 'eur';
		update_option(self::OPTION_CURRENCY, preg_match('/^[a-z]{3}$/', $currency) ? $currency : 'eur');
		foreach ([
			'userspn_membership_portal_url' => self::OPTION_PORTAL_URL,
			'userspn_membership_success_url' => self::OPTION_SUCCESS_URL,
			'userspn_membership_cancel_url' => self::OPTION_CANCEL_URL,
		] as $field => $option) {
			update_option($option, isset($_POST[$field]) ? esc_url_raw(wp_unslash($_POST[$field])) : '');
		}
		$this->audit('membership_settings_changed', 'Membership settings updated', [
			'enabled' => $this->is_enabled() ? 1 : 0,
		], get_current_user_id());
		$this->redirect_admin($invalid ? 'invalid_key' : 'settings_saved');
	}

	public function handle_save_plan() {
		$this->require_admin('userspn_memberships_save_plan');
		$plan_id = isset($_POST['plan_id']) ? sanitize_key(wp_unslash($_POST['plan_id'])) : '';
		$name = isset($_POST['plan_name']) ? sanitize_text_field(wp_unslash($_POST['plan_name'])) : '';
		$amount = $this->input_to_amount(isset($_POST['plan_price']) ? wp_unslash($_POST['plan_price']) : '');
		$interval = isset($_POST['plan_interval']) ? sanitize_key(wp_unslash($_POST['plan_interval'])) : 'month';
		if (!in_array($interval, ['once', 'day', 'week', 'month', 'year'], true)) {
			$interval = 'month';
		}
		// Stripe caps interval_count per interval.
		$caps = ['once' => 1, 'day' => 365, 'week' => 52, 'month' => 12, 'year' => 1];
		$interval_count = isset($_POST['plan_interval_count']) ? absint(wp_unslash($_POST['plan_interval_count'])) : 1;
		$interval_count = max(1, min($caps[$interval], $interval_count));
		$role = isset($_POST['plan_role']) ? sanitize_key(wp_unslash($_POST['plan_role'])) : '';
		if ($name === '' || $amount <= 0 || !$this->is_grantable_role($role)) {
			$this->redirect_admin('invalid_plan');
		}
		$plans = $this->plans();
		if ($plan_id === '' || !isset($plans[$plan_id])) {
			$plan_id = 'plan_' . strtolower(wp_generate_password(8, false, false));
		}
		$plans[$plan_id] = [
			'id' => $plan_id,
			'name' => $name,
			'amount' => $amount,
			'interval' => $interval,
			'interval_count' => $interval_count,
			'role' => $role,
			'access_days' => isset($_POST['plan_access_days']) ? absint(wp_unslash($_POST['plan_access_days'])) : 0,
			'drip_days' => isset($_POST['plan_drip_days']) ? absint(wp_unslash($_POST['plan_drip_days'])) : 0,
			'active' => isset($_POST['plan_active']) ? 1 : 0,
		];
		update_option(self::OPTION_PLANS, $plans);
		$this->audit('membership_plan_saved', 'Membership plan saved', [
			'plan_id' => $plan_id,
		], get_current_user_id());
		$this->redirect_admin('plan_saved');
	}

	public function handle_delete_plan() {
		$plan_id = isset($_POST['plan_id']) ? sanitize_key(wp_unslash($_POST['plan_id'])) : '';
		$this->require_admin('userspn_memberships_delete_plan_' . $plan_id);
		$plans = $this->plans();
		unset($plans[$plan_id]);
		update_option(self::OPTION_PLANS, $plans);
		$this->audit('membership_plan_deleted', 'Membership plan deleted', [
			'plan_id' => $plan_id,
		], get_current_user_id());
		$this->redirect_admin('plan_deleted');
	}

	public function handle_revoke_member() {
		$user_id = isset($_POST['user_id']) ? absint(wp_unslash($_POST['user_id'])) : 0;
		$this->require_admin('userspn_memberships_revoke_member_' . $user_id);
		if ($user_id > 0 && get_userdata($user_id)) {
			$this->revoke($user_id, 'canceled');
		}
		$this->redirect_admin('member_revoked');
	}

	public function handle_test_connection() {
		$this->require_admin('userspn_memberships_test_connection');
		$account = $this->stripe_request('GET', 'account');
		$this->redirect_admin(is_wp_error($account) ? 'connection_failed' : 'connection_ok');
	}

	/* ---------------------------------------------------------------------
	 * GDPR export / erase
	 * ------------------------------------------------------------------- */

	public function register_exporter($exporters) {
		$exporters['userspn-membership'] = [
			'exporter_friendly_name' => __('UsersPN membership', 'userspn'),
			'callback' => [$this, 'export_membership'],
		];
		return $exporters;
	}

	public function export_membership($email, $page = 1) {
		$user = get_user_by('email', $email);
		$data = [];
		if ($user) {
			$membership = $this->membership($user->ID);
			if ($membership['plan_id'] !== '') {
				$items = [
					__('Plan', 'userspn') => $membership['plan_name'] !== '' ? $membership['plan_name'] : $membership['plan_id'],
					__('Status', 'userspn') => $membership['status'],
					__('Access starts', 'userspn') => $membership['starts_at'] > 0 ? gmdate('Y-m-d H:i:s', $membership['starts_at']) . ' UTC' : '',
					__('Access expires', 'userspn') => $membership['expires_at'] > 0 ? gmdate('Y-m-d H:i:s', $membership['expires_at']) . ' UTC' : __('Lifetime', 'userspn'),
					__('Stripe customer ID', 'userspn') => $membership['customer_id'],
					__('Stripe subscription ID', 'userspn') => $membership['subscription_id'],
				];
				$group_data = [];
				foreach ($items as $name => $value) {
					$group_data[] = ['name' => $name, 'value' => $value];
				}
				$data[] = [
					'group_id' => 'userspn-membership',
					'group_label' => __('UsersPN membership', 'userspn'),
					'item_id' => 'userspn-membership-' . $user->ID,
					'data' => $group_data,
				];
			}
		}
		return ['data' => $data, 'done' => true];
	}

	public function register_eraser($erasers) {
		$erasers['userspn-membership'] = [
			'eraser_friendly_name' => __('UsersPN membership', 'userspn'),
			'callback' => [$this, 'erase_membership'],
		];
		return $erasers;
	}

	public function erase_membership($email, $page = 1) {
		$user = get_user_by('email', $email);
		$removed = false;
		if ($user) {
			$membership = $this->membership($user->ID);
			if ($membership['plan_id'] !== '' || $membership['customer_id'] !== '') {
				$this->revoke($user->ID, 'canceled');
				foreach ([
					self::META_PLAN_ID, self::META_PLAN_NAME, self::META_STATUS,
					self::META_ROLE, self::META_ROLE_GRANTED, self::META_STARTS_AT,
					self::META_EXPIRES_AT, self::META_CUSTOMER_ID, self::META_SUBSCRIPTION_ID,
				] as $meta_key) {
					delete_user_meta($user->ID, $meta_key);
				}
				$removed = true;
			}
		}
		return [
			'items_removed' => $removed,
			'items_retained' => false,
			// Billing data held by Stripe is outside this site; the
			// subscription must be cancelled there separately.
			'messages' => $removed ? [__('Membership data erased locally. Any Stripe subscription must be cancelled in Stripe separately.', 'userspn')] : [],
			'done' => true,
		];
	}

	private function audit($event, $message, $data = [], $user_id = 0) {
		if (class_exists('USERSPN_Security')) {
			USERSPN_Security::log_audit_event($event, $message, $data, $user_id);
		}
	}
}
