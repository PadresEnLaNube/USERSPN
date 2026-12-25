<?php
/**
 * Membership features for UsersPN: role-based content restriction,
 * registration approval and invitation links.
 *
 * Everything in this class is additive and opt-in:
 * - Content restriction only applies to posts where an editor explicitly
 *   selected allowed roles in the "UsersPN content access" meta box, to the
 *   [userspn_restrict] shortcode and to the userspn/restrict block.
 * - Registration approval is off by default
 *   (option `userspn_registration_approval`).
 * - Invitations only exist when an administrator creates them; tokens are
 *   stored as HMAC hashes and compared with hash_equals().
 *
 * Known limits (documented in README.txt as well): post titles stay visible
 * in listings/search, media library files attached to a restricted post are
 * not protected, the raw post_content is still present in REST responses for
 * users who can edit the post (edit context), and full-page caches must not
 * serve a cached copy of restricted content to the wrong audience (this
 * class sends no-cache headers on singular restricted posts and defines
 * DONOTCACHEPAGE, but cache plugins that ignore both need excluding).
 *
 * @link       padresenlanube.com/
 * @since      1.1.79
 * @package    USERSPN
 * @subpackage USERSPN/includes
 * @author     Padres en la Nube <info@padresenlanube.com>
 */

if (!defined('ABSPATH')) {
	exit;
}

class USERSPN_Features {

	const META_RESTRICT_ROLES = '_userspn_restrict_roles';
	const META_APPROVAL_STATUS = 'userspn_approval_status';
	const OPTION_APPROVAL = 'userspn_registration_approval';
	const OPTION_MESSAGE = 'userspn_restricted_message';
	const OPTION_LOGIN_URL = 'userspn_restricted_login_url';
	const OPTION_REGISTER_URL = 'userspn_restricted_register_url';
	const OPTION_INVITE_URL = 'userspn_invitation_url';
	const OPTION_DB_VERSION = 'userspn_features_db_version';
	const LOGGED_IN_MARKER = '__logged_in__';
	const INVITE_COOKIE = 'userspn_invite';
	const NOTICE_COOKIE = 'userspn_features_notice';
	const PAGE_SLUG = 'userspn_access';

	/** @var string Notice to print in the footer of this request. */
	private $footer_notice = '';

	/**
	 * Hook everything up. Called from USERSPN::userspn_define_common_hooks()
	 * (which runs on `init` priority 0), so later `init` priorities,
	 * `admin_menu`, `rest_api_init` and `template_redirect` are still ahead.
	 */
	public function register_hooks() {
		// --- Registration approval: block sign-in for pending/rejected users.
		// Priority 25 runs after password authentication (20) and before the
		// 2FA interceptor (30), so the pending state is only revealed to
		// someone who already proved the account password.
		add_filter('authenticate', [$this, 'block_pending_authentication'], 25, 1);
		// Social login, email-code login, passkeys and the admin auto-login
		// tool set the auth cookie directly and then fire wp_login; clearing
		// the cookie there stops those flows from signing a pending user in.
		add_action('wp_login', [$this, 'block_pending_wp_login'], 1, 2);
		// Belt and braces for cookies issued before approval was switched on
		// or by other plugins: a pending/rejected account never resolves as
		// the current user (covers REST cookie auth and app passwords too).
		add_filter('determine_current_user', [$this, 'block_pending_current_user'], 99);
		$this->maybe_block_already_determined_user();

		add_action('user_register', [$this, 'handle_user_register'], 5, 1);
		add_action('register_form', [$this, 'render_register_invite_field']);

		// --- Content restriction.
		add_action('init', [$this, 'register_restriction_meta_and_block'], 10);
		add_action('add_meta_boxes', [$this, 'add_restriction_meta_box']);
		add_action('save_post', [$this, 'save_restriction_meta_box'], 10, 2);
		add_filter('the_content', [$this, 'filter_the_content'], 1000);
		add_filter('get_the_excerpt', [$this, 'filter_the_excerpt'], 1000, 2);
		add_filter('the_excerpt_rss', [$this, 'filter_feed_excerpt'], 1000);
		add_filter('the_content_feed', [$this, 'filter_feed_content'], 1000);
		add_filter('comments_array', [$this, 'filter_comments_array'], 1000, 2);
		add_filter('comments_open', [$this, 'filter_comments_open'], 1000, 2);
		add_filter('oembed_response_data', [$this, 'filter_oembed_data'], 1000, 2);
		add_action('rest_api_init', [$this, 'register_rest_filters']);
		add_shortcode('userspn_restrict', [$this, 'shortcode_restrict']);
		add_action('enqueue_block_editor_assets', [$this, 'enqueue_block_editor_assets']);

		// --- Invitation landing + one-shot footer notices.
		add_action('template_redirect', [$this, 'handle_invitation_landing'], 1);
		add_action('template_redirect', [$this, 'prepare_footer_notice'], 2);
		add_action('template_redirect', [$this, 'nocache_restricted_singular'], 3);
		add_action('wp_footer', [$this, 'print_footer_notice']);

		// --- Admin screen (settings, approvals, invitations).
		add_action('admin_menu', [$this, 'admin_menu'], 20);
		add_action('admin_init', [$this, 'maybe_create_invitations_table']);
		add_action('admin_post_userspn_features_save_settings', [$this, 'handle_save_settings']);
		add_action('admin_post_userspn_features_approve_user', [$this, 'handle_approve_user']);
		add_action('admin_post_userspn_features_reject_user', [$this, 'handle_reject_user']);
		add_action('admin_post_userspn_features_create_invitation', [$this, 'handle_create_invitation']);
		add_action('admin_post_userspn_features_revoke_invitation', [$this, 'handle_revoke_invitation']);
	}

	/* ---------------------------------------------------------------------
	 * Approval state helpers
	 * ------------------------------------------------------------------- */

	public function approval_enabled() {
		return get_option(self::OPTION_APPROVAL, '') === 'on';
	}

	/**
	 * Approval status of a user. Accounts created before this feature (no
	 * meta) are treated as approved.
	 */
	public function approval_status($user_id) {
		$status = get_user_meta((int) $user_id, self::META_APPROVAL_STATUS, true);
		return in_array($status, ['pending', 'approved', 'rejected'], true) ? $status : 'approved';
	}

	/**
	 * Whether this account must be kept signed out. Administrators
	 * (manage_options) are never blocked, so an admin can never lock
	 * themselves out by enabling approval.
	 */
	public function user_is_blocked($user_id) {
		$user_id = (int) $user_id;
		if ($user_id <= 0) {
			return false;
		}
		if (!in_array($this->approval_status($user_id), ['pending', 'rejected'], true)) {
			return false;
		}
		return !user_can($user_id, 'manage_options');
	}

	public function block_pending_authentication($user) {
		if ($user instanceof WP_User && $this->user_is_blocked($user->ID)) {
			return new WP_Error(
				'userspn_pending_approval',
				$this->blocked_message($user->ID)
			);
		}
		return $user;
	}

	public function block_pending_wp_login($user_login, $user) {
		if (!($user instanceof WP_User) || !$this->user_is_blocked($user->ID)) {
			return;
		}
		if (get_current_user_id() === (int) $user->ID) {
			wp_destroy_current_session();
		}
		wp_clear_auth_cookie();
		wp_set_current_user(0);
		$this->set_notice_cookie('pending');
		$this->audit('login_blocked_pending', 'Sign-in blocked: account awaiting approval', [], $user->ID);
	}

	public function block_pending_current_user($user_id) {
		if ($user_id && $this->user_is_blocked((int) $user_id)) {
			return 0;
		}
		return $user_id;
	}

	/**
	 * The current user may already have been determined before `init`
	 * priority 0 (another plugin calling get_current_user_id() early). If so
	 * and the account is blocked, end that session now.
	 */
	private function maybe_block_already_determined_user() {
		global $current_user;
		if (!isset($current_user) || !($current_user instanceof WP_User) || !$current_user->ID) {
			return;
		}
		if (!$this->user_is_blocked($current_user->ID)) {
			return;
		}
		wp_destroy_current_session();
		wp_clear_auth_cookie();
		wp_set_current_user(0);
		$this->set_notice_cookie('pending');
	}

	private function blocked_message($user_id) {
		if ($this->approval_status($user_id) === 'rejected') {
			return __('Your account registration was not approved. Please contact the site administrator if you think this is a mistake.', 'userspn');
		}
		return __('Your account is awaiting administrator approval. You will receive an email once it has been approved.', 'userspn');
	}

	/* ---------------------------------------------------------------------
	 * Registration: approval + invitation redemption
	 * ------------------------------------------------------------------- */

	/**
	 * Runs for every new account (UsersPN form, wp-login.php registration,
	 * social sign-up, newsletter, WooCommerce, ...). Idempotent: social
	 * flows in this plugin fire user_register a second time after
	 * wp_create_user(), and the stored status makes the second run a no-op,
	 * so invitations are never consumed twice and emails never duplicated.
	 */
	public function handle_user_register($user_id) {
		$user_id = (int) $user_id;
		if ($user_id <= 0 || get_user_meta($user_id, self::META_APPROVAL_STATUS, true) !== '') {
			return;
		}

		// A valid invitation grants its role and skips approval. Accounts an
		// administrator creates manually never consume an invitation (the
		// admin may simply have the landing cookie in their own browser).
		$token = current_user_can('create_users') ? '' : $this->extract_invite_token();
		if ($token !== '') {
			$invitation = $this->redeem_invitation($token, $user_id);
			$this->clear_invite_cookie();
			if ($invitation) {
				$user = new WP_User($user_id);
				if (get_role($invitation->role)) {
					$user->add_role($invitation->role);
				}
				update_user_meta($user_id, self::META_APPROVAL_STATUS, 'approved');
				update_user_meta($user_id, 'userspn_invitation_id', (int) $invitation->id);
				$this->audit('invitation_redeemed', 'Invitation redeemed at registration', [
					'invitation_id' => (int) $invitation->id,
					'role' => $invitation->role,
				], $user_id);
				return;
			}
			// Invalid/expired/exhausted token: fall through to the normal
			// flow without revealing anything about the token.
		}

		$requires_approval = $this->approval_enabled()
			&& !current_user_can('create_users') // Admin-created accounts (incl. CSV import) are approved.
			&& !user_can($user_id, 'manage_options');
		/**
		 * Filter whether a new registration needs administrator approval.
		 *
		 * @param bool $requires_approval Default decision.
		 * @param int  $user_id           New user ID.
		 */
		$requires_approval = (bool) apply_filters('userspn_registration_requires_approval', $requires_approval, $user_id);

		if (!$requires_approval) {
			update_user_meta($user_id, self::META_APPROVAL_STATUS, 'approved');
			return;
		}

		update_user_meta($user_id, self::META_APPROVAL_STATUS, 'pending');
		update_user_meta($user_id, 'userspn_approval_requested_at', current_time('mysql', true));
		$this->audit('registration_pending', 'New registration awaiting approval', [], $user_id);
		$this->send_pending_emails($user_id);
	}

	private function send_pending_emails($user_id) {
		$user = get_userdata($user_id);
		if (!$user) {
			return;
		}
		$site_name = wp_specialchars_decode(get_option('blogname'), ENT_QUOTES);
		$review_url = admin_url('admin.php?page=' . self::PAGE_SLUG . '&tab=approvals');

		$admin_email = apply_filters('userspn_approval_admin_email', get_option('admin_email'), $user_id);
		if ($admin_email && is_email($admin_email)) {
			wp_mail(
				$admin_email,
				sprintf(
					/* translators: %s: site name */
					__('[%s] New user registration awaiting approval', 'userspn'),
					$site_name
				),
				sprintf(
					/* translators: 1: user login, 2: user email, 3: review URL */
					__("A new user has registered and is awaiting approval.\n\nUsername: %1\$s\nEmail: %2\$s\n\nReview pending registrations: %3\$s\n", 'userspn'),
					$user->user_login,
					$user->user_email,
					$review_url
				)
			);
		}

		if ($user->user_email && is_email($user->user_email)) {
			wp_mail(
				$user->user_email,
				sprintf(
					/* translators: %s: site name */
					__('[%s] Your account is awaiting approval', 'userspn'),
					$site_name
				),
				sprintf(
					/* translators: %s: site name */
					__("Thanks for registering on %s. Your account is awaiting administrator approval and you will receive another email once it has been approved. Until then you cannot sign in.\n", 'userspn'),
					$site_name
				)
			);
		}
	}

	/** Keep the invite token in the core registration form as a fallback. */
	public function render_register_invite_field() {
		$token = $this->extract_invite_token();
		if ($token !== '') {
			echo '<input type="hidden" name="userspn_invite_token" value="' . esc_attr($token) . '" />';
		}
	}

	/* ---------------------------------------------------------------------
	 * Content restriction
	 * ------------------------------------------------------------------- */

	/** Public post types that can carry a restriction (attachments excluded). */
	private function restrictable_post_types() {
		$types = get_post_types(['public' => true], 'names');
		unset($types['attachment']);
		return array_values($types);
	}

	public function register_restriction_meta_and_block() {
		foreach ($this->restrictable_post_types() as $post_type) {
			register_post_meta($post_type, self::META_RESTRICT_ROLES, [
				'type' => 'array',
				'single' => true,
				'show_in_rest' => false,
				'auth_callback' => function ($allowed, $meta_key, $post_id) {
					return current_user_can('edit_post', $post_id);
				},
			]);
		}

		if (function_exists('register_block_type')) {
			wp_register_script(
				'userspn-restrict-block',
				USERSPN_URL . 'assets/js/blocks/userspn-restrict-block.js',
				['wp-blocks', 'wp-element', 'wp-i18n', 'wp-components', 'wp-block-editor'],
				defined('USERSPN_VERSION') ? USERSPN_VERSION : '1.1.80',
				true
			);
			wp_localize_script('userspn-restrict-block', 'userspnRestrictBlock', [
				'roles' => $this->role_options(),
			]);
			if (function_exists('wp_set_script_translations')) {
				wp_set_script_translations('userspn-restrict-block', 'userspn', USERSPN_DIR . 'languages');
			}
			register_block_type('userspn/restrict', [
				'editor_script' => 'userspn-restrict-block',
				'render_callback' => [$this, 'render_restrict_block'],
				'attributes' => [
					'roles' => ['type' => 'array', 'items' => ['type' => 'string'], 'default' => []],
					'loggedInOnly' => ['type' => 'boolean', 'default' => false],
					'message' => ['type' => 'string', 'default' => ''],
				],
				'supports' => ['html' => false],
			]);
		}
	}

	public function enqueue_block_editor_assets() {
		if (!wp_script_is('userspn-restrict-block', 'registered')) {
			return;
		}
		// Plugin selector styles for the role multi-select in the inspector
		// (same handle the common bundle uses, so it is never loaded twice),
		// plus the small block-editor adaptation. Editor only: the front end
		// renders no selector markup for this block.
		wp_enqueue_style(
			'userspn-selector',
			USERSPN_URL . 'assets/css/userspn-selector.css',
			[],
			defined('USERSPN_DIR') && file_exists(USERSPN_DIR . 'assets/css/userspn-selector.css')
				? filemtime(USERSPN_DIR . 'assets/css/userspn-selector.css')
				: (defined('USERSPN_VERSION') ? USERSPN_VERSION : '1.1.103')
		);
		wp_enqueue_style(
			'userspn-restrict-block',
			USERSPN_URL . 'assets/css/blocks/userspn-restrict-block.css',
			['userspn-selector'],
			defined('USERSPN_DIR') && file_exists(USERSPN_DIR . 'assets/css/blocks/userspn-restrict-block.css')
				? filemtime(USERSPN_DIR . 'assets/css/blocks/userspn-restrict-block.css')
				: (defined('USERSPN_VERSION') ? USERSPN_VERSION : '1.1.103')
		);
		wp_enqueue_script('userspn-restrict-block');
	}

	/** Roles offered in the meta box / block / invitations (no administrator). */
	private function role_options() {
		global $wp_roles;
		$options = [];
		if (!isset($wp_roles) || !is_array($wp_roles->roles)) {
			return $options;
		}
		foreach ($wp_roles->roles as $slug => $role) {
			if ($slug === 'administrator') {
				continue;
			}
			$options[] = [
				'slug' => $slug,
				'label' => function_exists('translate_user_role') ? translate_user_role($role['name']) : $role['name'],
			];
		}
		return $options;
	}

	/** Sanitized restriction list for a post ([] means public). */
	public function post_restriction($post_id) {
		$roles = get_post_meta((int) $post_id, self::META_RESTRICT_ROLES, true);
		if (!is_array($roles)) {
			return [];
		}
		return array_values(array_filter(array_map('sanitize_key', $roles)));
	}

	/**
	 * Whether a user satisfies a restriction list. Administrators
	 * (manage_options) always have access.
	 */
	public function user_satisfies_restriction($roles, $user_id = null) {
		if (empty($roles)) {
			return true;
		}
		$user_id = $user_id === null ? get_current_user_id() : (int) $user_id;
		if ($user_id <= 0) {
			return false;
		}
		if (user_can($user_id, 'manage_options')) {
			return true;
		}
		if (in_array(self::LOGGED_IN_MARKER, $roles, true)) {
			return true;
		}
		$user = get_userdata($user_id);
		if (!$user) {
			return false;
		}
		return (bool) array_intersect((array) $user->roles, $roles);
	}

	/**
	 * Whether the current visitor may read a post's content. Users who can
	 * edit the post keep access so authors/editors can preview their work.
	 */
	public function current_user_can_read_post($post) {
		$post = get_post($post);
		if (!$post) {
			return true;
		}
		$roles = $this->post_restriction($post->ID);
		if (empty($roles)) {
			return true;
		}
		if ($this->user_satisfies_restriction($roles)) {
			return true;
		}
		return is_user_logged_in() && current_user_can('edit_post', $post->ID);
	}

	public function restricted_message($post_id = 0, $custom = '') {
		$login_url = get_option(self::OPTION_LOGIN_URL, '');
		if (!$login_url) {
			$login_url = wp_login_url($post_id ? get_permalink($post_id) : home_url('/'));
		}
		$register_url = get_option(self::OPTION_REGISTER_URL, '');
		if (!$register_url) {
			$register_url = wp_registration_url();
		}
		$login_url = apply_filters('userspn_restricted_login_url', $login_url, $post_id);
		$register_url = apply_filters('userspn_restricted_register_url', $register_url, $post_id);

		$message = $custom !== '' ? $custom : get_option(self::OPTION_MESSAGE, '');
		if ($message === '') {
			$message = sprintf(
				/* translators: 1: login URL, 2: register URL */
				__('This content is available to members only. <a href="%1$s">Log in</a> or <a href="%2$s">create an account</a> to continue reading.', 'userspn'),
				esc_url($login_url),
				esc_url($register_url)
			);
		} else {
			$has_placeholder = strpos($message, '{login_url}') !== false || strpos($message, '{register_url}') !== false;
			$message = str_replace(
				['{login_url}', '{register_url}'],
				[esc_url($login_url), esc_url($register_url)],
				$message
			);
			if (!$has_placeholder) {
				$message .= ' ' . sprintf(
					/* translators: 1: login URL, 2: register URL */
					__('<a href="%1$s">Log in</a> or <a href="%2$s">create an account</a>.', 'userspn'),
					esc_url($login_url),
					esc_url($register_url)
				);
			}
		}
		$message = apply_filters('userspn_restricted_message', $message, $post_id);
		return '<div class="userspn-restricted-message">' . wp_kses_post(wpautop($message)) . '</div>';
	}

	public function filter_the_content($content) {
		global $post;
		if (defined('REST_REQUEST') && REST_REQUEST) {
			return $content;
		}
		if (is_admin() && !wp_doing_ajax()) {
			return $content;
		}
		if (!($post instanceof WP_Post) || $this->current_user_can_read_post($post)) {
			return $content;
		}
		return $this->restricted_message($post->ID);
	}

	public function filter_the_excerpt($excerpt, $post = null) {
		$post = get_post($post);
		if (!$post || $this->current_user_can_read_post($post)) {
			return $excerpt;
		}
		return wp_strip_all_tags($this->restricted_message($post->ID));
	}

	public function filter_feed_excerpt($excerpt) {
		global $post;
		if (!($post instanceof WP_Post) || $this->current_user_can_read_post($post)) {
			return $excerpt;
		}
		return wp_strip_all_tags($this->restricted_message($post->ID));
	}

	public function filter_feed_content($content) {
		global $post;
		if (!($post instanceof WP_Post) || $this->current_user_can_read_post($post)) {
			return $content;
		}
		return $this->restricted_message($post->ID);
	}

	public function filter_comments_array($comments, $post_id) {
		if ($this->current_user_can_read_post($post_id)) {
			return $comments;
		}
		return [];
	}

	public function filter_comments_open($open, $post_id) {
		if (!$this->current_user_can_read_post($post_id)) {
			return false;
		}
		return $open;
	}

	public function filter_oembed_data($data, $post) {
		if ($post instanceof WP_Post && !$this->current_user_can_read_post($post)) {
			$data['html'] = $this->restricted_message($post->ID);
			if (isset($data['excerpt'])) {
				$data['excerpt'] = wp_strip_all_tags($this->restricted_message($post->ID));
			}
		}
		return $data;
	}

	/**
	 * REST: blank content/excerpt (raw and rendered) for restricted posts
	 * the requester cannot read. Users who can edit the post keep the raw
	 * content, which the block editor needs.
	 */
	public function register_rest_filters() {
		foreach (get_post_types(['public' => true, 'show_in_rest' => true], 'names') as $post_type) {
			add_filter('rest_prepare_' . $post_type, [$this, 'filter_rest_prepare'], 1000, 3);
		}
	}

	public function filter_rest_prepare($response, $post, $request) {
		if (!($post instanceof WP_Post) || $this->current_user_can_read_post($post)) {
			return $response;
		}
		$data = $response->get_data();
		if (isset($data['content']) && is_array($data['content'])) {
			$data['content']['rendered'] = $this->restricted_message($post->ID);
			if (isset($data['content']['raw'])) {
				$data['content']['raw'] = '';
			}
			$data['content']['protected'] = true;
		}
		if (isset($data['excerpt']) && is_array($data['excerpt'])) {
			$data['excerpt']['rendered'] = wpautop(wp_strip_all_tags($this->restricted_message($post->ID)));
			if (isset($data['excerpt']['raw'])) {
				$data['excerpt']['raw'] = '';
			}
			$data['excerpt']['protected'] = true;
		}
		$response->set_data($data);
		return $response;
	}

	public function nocache_restricted_singular() {
		if (!is_singular()) {
			return;
		}
		$post = get_queried_object();
		if ($post instanceof WP_Post && !empty($this->post_restriction($post->ID))) {
			if (!defined('DONOTCACHEPAGE')) {
				define('DONOTCACHEPAGE', true);
			}
			nocache_headers();
		}
	}

	/* --- Meta box ------------------------------------------------------- */

	public function add_restriction_meta_box() {
		foreach ($this->restrictable_post_types() as $post_type) {
			add_meta_box(
				'userspn-content-access',
				__('UsersPN content access', 'userspn'),
				[$this, 'render_restriction_meta_box'],
				$post_type,
				'side',
				'default'
			);
		}
	}

	public function render_restriction_meta_box($post) {
		$selected = $this->post_restriction($post->ID);
		wp_nonce_field('userspn_restrict_' . $post->ID, 'userspn_restrict_nonce');
		echo '<p>' . esc_html__('Leave everything unchecked to keep this content public. Administrators always have access.', 'userspn') . '</p>';
		echo '<p><label><input type="checkbox" name="userspn_restrict_roles[]" value="' . esc_attr(self::LOGGED_IN_MARKER) . '"'
			. checked(in_array(self::LOGGED_IN_MARKER, $selected, true), true, false) . ' /> '
			. esc_html__('Any logged-in user', 'userspn') . '</label></p>';
		foreach ($this->role_options() as $role) {
			echo '<p><label><input type="checkbox" name="userspn_restrict_roles[]" value="' . esc_attr($role['slug']) . '"'
				. checked(in_array($role['slug'], $selected, true), true, false) . ' /> '
				. esc_html($role['label']) . '</label></p>';
		}
		echo '<p class="description">' . esc_html__('Restricted content is replaced by the members-only message (UsersPN > Access & approvals) in the page, excerpts, feeds and the REST API. Titles remain visible in listings.', 'userspn') . '</p>';
	}

	public function save_restriction_meta_box($post_id, $post) {
		if (wp_is_post_autosave($post_id) || wp_is_post_revision($post_id)) {
			return;
		}
		if (!isset($_POST['userspn_restrict_nonce'])
			|| !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['userspn_restrict_nonce'])), 'userspn_restrict_' . $post_id)) {
			return;
		}
		if (!current_user_can('edit_post', $post_id)) {
			return;
		}
		if (!in_array($post->post_type, $this->restrictable_post_types(), true)) {
			return;
		}
		$submitted = isset($_POST['userspn_restrict_roles']) && is_array($_POST['userspn_restrict_roles'])
			? array_map('sanitize_key', wp_unslash($_POST['userspn_restrict_roles']))
			: [];
		$valid = array_merge([self::LOGGED_IN_MARKER], wp_list_pluck($this->role_options(), 'slug'));
		$roles = array_values(array_intersect($submitted, $valid));
		if (empty($roles)) {
			delete_post_meta($post_id, self::META_RESTRICT_ROLES);
		} else {
			update_post_meta($post_id, self::META_RESTRICT_ROLES, $roles);
		}
	}

	/* --- Shortcode + block ---------------------------------------------- */

	/**
	 * [userspn_restrict roles="editor,subscriber"]...[/userspn_restrict]
	 * [userspn_restrict logged_in="yes"]...[/userspn_restrict]
	 * Optional message="..." overrides the site-wide restricted message.
	 * The inner content is only rendered for visitors with access, so it is
	 * never present in the HTML sent to anyone else. (Nested shortcodes of
	 * the same name are a WordPress limitation and are not supported.)
	 */
	public function shortcode_restrict($atts, $content = '') {
		$atts = shortcode_atts([
			'roles' => '',
			'logged_in' => '',
			'message' => '',
		], $atts, 'userspn_restrict');
		$roles = array_filter(array_map('sanitize_key', array_map('trim', explode(',', (string) $atts['roles']))));
		if (in_array(strtolower((string) $atts['logged_in']), ['yes', 'true', '1', 'on'], true) || empty($roles)) {
			$roles[] = self::LOGGED_IN_MARKER;
		}
		if ($this->user_satisfies_restriction($roles)) {
			return do_shortcode((string) $content);
		}
		global $post;
		return $this->restricted_message($post instanceof WP_Post ? $post->ID : 0, (string) $atts['message']);
	}

	public function render_restrict_block($attributes, $content = '') {
		$roles = isset($attributes['roles']) && is_array($attributes['roles'])
			? array_filter(array_map('sanitize_key', $attributes['roles']))
			: [];
		if (!empty($attributes['loggedInOnly']) || empty($roles)) {
			$roles[] = self::LOGGED_IN_MARKER;
		}
		if ($this->user_satisfies_restriction($roles)) {
			return $content;
		}
		// Inner blocks were rendered server-side into $content; discarding it
		// here means restricted markup never reaches the response.
		global $post;
		$message = isset($attributes['message']) ? sanitize_textarea_field($attributes['message']) : '';
		return $this->restricted_message($post instanceof WP_Post ? $post->ID : 0, $message);
	}

	/* ---------------------------------------------------------------------
	 * Invitations
	 * ------------------------------------------------------------------- */

	private function invitations_table() {
		global $wpdb;
		return $wpdb->prefix . 'userspn_invitations';
	}

	public function maybe_create_invitations_table() {
		if ((int) get_option(self::OPTION_DB_VERSION, 0) >= 1) {
			return;
		}
		global $wpdb;
		$table = $this->invitations_table();
		$charset_collate = $wpdb->get_charset_collate();
		$sql = "CREATE TABLE $table (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			token_hash char(64) NOT NULL,
			role varchar(64) NOT NULL DEFAULT 'subscriber',
			label varchar(190) NOT NULL DEFAULT '',
			max_uses int(11) NOT NULL DEFAULT 1,
			uses int(11) NOT NULL DEFAULT 0,
			expires_at datetime DEFAULT NULL,
			revoked tinyint(1) NOT NULL DEFAULT 0,
			created_by bigint(20) NOT NULL DEFAULT 0,
			created_at datetime DEFAULT NULL,
			last_used_at datetime DEFAULT NULL,
			PRIMARY KEY  (id),
			KEY token_hash (token_hash)
		) $charset_collate;";
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta($sql);
		update_option(self::OPTION_DB_VERSION, 1, false);
	}

	private function invitations_table_exists() {
		global $wpdb;
		$table = $this->invitations_table();
		// phpcs:ignore WordPress.DB.PreparedSQL -- table name from $wpdb->prefix.
		return $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table)) === $table;
	}

	private function hash_invite_secret($secret) {
		return hash_hmac('sha256', $secret, wp_salt());
	}

	/** Parse "id.secret" tokens; returns [id, secret] or null. */
	private function parse_invite_token($token) {
		if (!is_string($token) || !preg_match('/^(\d+)\.([A-Za-z0-9_-]{32,128})$/', $token, $matches)) {
			return null;
		}
		return [(int) $matches[1], $matches[2]];
	}

	/**
	 * Look an invitation up by token without consuming it. Returns the row
	 * only when the token hash matches (hash_equals) and the invitation is
	 * still usable; otherwise null, with no distinction between causes.
	 */
	private function find_usable_invitation($token) {
		$parsed = $this->parse_invite_token($token);
		if (!$parsed || !$this->invitations_table_exists()) {
			return null;
		}
		global $wpdb;
		$table = $this->invitations_table();
		// phpcs:ignore WordPress.DB.PreparedSQL -- table name from $wpdb->prefix.
		$row = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d", $parsed[0]));
		if (!$row || !hash_equals($row->token_hash, $this->hash_invite_secret($parsed[1]))) {
			return null;
		}
		if ((int) $row->revoked === 1 || (int) $row->uses >= (int) $row->max_uses) {
			return null;
		}
		if (!empty($row->expires_at) && strtotime($row->expires_at . ' UTC') <= time()) {
			return null;
		}
		return $row;
	}

	/**
	 * Consume one use of an invitation atomically (the conditional UPDATE
	 * makes max_uses hold under concurrent registrations). Returns the row
	 * on success, null otherwise. Failed attempts are rate limited per IP.
	 */
	private function redeem_invitation($token, $user_id) {
		if ($this->invite_attempts_exceeded()) {
			return null;
		}
		$row = $this->find_usable_invitation($token);
		if (!$row) {
			$this->record_invite_failure();
			return null;
		}
		global $wpdb;
		$table = $this->invitations_table();
		// phpcs:ignore WordPress.DB.PreparedSQL -- table name from $wpdb->prefix.
		$updated = $wpdb->query($wpdb->prepare(
			"UPDATE $table SET uses = uses + 1, last_used_at = %s
			 WHERE id = %d AND token_hash = %s AND revoked = 0 AND uses < max_uses
			 AND (expires_at IS NULL OR expires_at > %s)",
			current_time('mysql', true),
			(int) $row->id,
			$row->token_hash,
			current_time('mysql', true)
		));
		if ($updated !== 1) {
			$this->record_invite_failure();
			return null;
		}
		return $row;
	}

	private function invite_rate_limit_key() {
		$ip = class_exists('USERSPN_Security') ? USERSPN_Security::get_user_ip() : '0.0.0.0';
		return 'userspn_invite_fail_' . hash('sha256', $ip);
	}

	private function invite_attempts_exceeded() {
		return (int) get_transient($this->invite_rate_limit_key()) >= 20;
	}

	private function record_invite_failure() {
		$key = $this->invite_rate_limit_key();
		set_transient($key, (int) get_transient($key) + 1, HOUR_IN_SECONDS);
	}

	/** Token from the registration request or the landing cookie. */
	private function extract_invite_token() {
		foreach (['userspn_invite_token', 'userspn_invite'] as $field) {
			if (isset($_POST[$field])) {
				$token = sanitize_text_field(wp_unslash($_POST[$field]));
				if ($this->parse_invite_token($token)) {
					return $token;
				}
			}
		}
		if (isset($_GET['userspn_invite'])) {
			$token = sanitize_text_field(wp_unslash($_GET['userspn_invite']));
			if ($this->parse_invite_token($token)) {
				return $token;
			}
		}
		if (isset($_COOKIE[self::INVITE_COOKIE])) {
			$token = sanitize_text_field(wp_unslash($_COOKIE[self::INVITE_COOKIE]));
			if ($this->parse_invite_token($token)) {
				return $token;
			}
		}
		return '';
	}

	private function set_invite_cookie($token, $expires) {
		if (headers_sent()) {
			return;
		}
		setcookie(self::INVITE_COOKIE, $token, $expires, COOKIEPATH, COOKIE_DOMAIN, is_ssl(), true);
		$_COOKIE[self::INVITE_COOKIE] = $token;
	}

	private function clear_invite_cookie() {
		if (!headers_sent()) {
			setcookie(self::INVITE_COOKIE, '', time() - HOUR_IN_SECONDS, COOKIEPATH, COOKIE_DOMAIN, is_ssl(), true);
		}
		unset($_COOKIE[self::INVITE_COOKIE]);
	}

	/**
	 * Invitation links land here: validate (without consuming), keep the
	 * token in an HttpOnly cookie so it survives opening the registration
	 * popup / social sign-up, then redirect to the same URL without the
	 * token so it does not leak through referers or browser history.
	 * Valid and invalid tokens get the identical redirect. No nonce can
	 * apply to a shared invitation link; the hashed, expiring token
	 * itself is the credential, and failures are rate limited.
	 */
	public function handle_invitation_landing() {
		if (!isset($_GET['userspn_invite']) || is_admin()) {
			return;
		}
		$token = sanitize_text_field(wp_unslash($_GET['userspn_invite']));
		$row = $this->invite_attempts_exceeded() ? null : $this->find_usable_invitation($token);
		if ($row) {
			$expires = time() + 7 * DAY_IN_SECONDS;
			if (!empty($row->expires_at)) {
				$expires = min($expires, strtotime($row->expires_at . ' UTC'));
			}
			$this->set_invite_cookie($token, $expires);
			$this->set_notice_cookie('invite');
		} else {
			$this->record_invite_failure();
		}
		wp_safe_redirect(remove_query_arg('userspn_invite'));
		exit;
	}

	/* --- One-shot footer notices ---------------------------------------- */

	private function set_notice_cookie($notice) {
		if (!headers_sent()) {
			setcookie(self::NOTICE_COOKIE, $notice, time() + 10 * MINUTE_IN_SECONDS, COOKIEPATH, COOKIE_DOMAIN, is_ssl(), true);
		}
	}

	public function prepare_footer_notice() {
		if (!isset($_COOKIE[self::NOTICE_COOKIE])) {
			return;
		}
		$notice = sanitize_key(wp_unslash($_COOKIE[self::NOTICE_COOKIE]));
		if (in_array($notice, ['pending', 'invite'], true)) {
			$this->footer_notice = $notice;
		}
		if (!headers_sent()) {
			setcookie(self::NOTICE_COOKIE, '', time() - HOUR_IN_SECONDS, COOKIEPATH, COOKIE_DOMAIN, is_ssl(), true);
		}
	}

	public function print_footer_notice() {
		if ($this->footer_notice === '') {
			return;
		}
		$text = $this->footer_notice === 'invite'
			? __('Your invitation has been applied. Create your account and it will be approved automatically with the invited role.', 'userspn')
			: __('Your account is awaiting administrator approval, so you cannot sign in yet. You will receive an email once it has been approved.', 'userspn');
		echo '<div class="userspn-features-notice" role="alert" style="position:fixed;left:50%;transform:translateX(-50%);bottom:24px;z-index:99999;max-width:min(92vw,560px);background:#1d2327;color:#fff;padding:14px 18px;border-radius:8px;box-shadow:0 8px 30px rgba(0,0,0,.35);font-size:15px;line-height:1.45;">'
			. esc_html($text) . '</div>';
	}

	/* ---------------------------------------------------------------------
	 * Admin screen: settings, approvals, invitations
	 * ------------------------------------------------------------------- */

	public function admin_menu() {
		$pending = $this->pending_count();
		$label = __('Access & approvals', 'userspn');
		if ($pending > 0) {
			$label .= ' <span class="awaiting-mod count-' . $pending . '"><span class="pending-count">'
				. number_format_i18n($pending) . '</span></span>';
		}
		add_submenu_page(
			'userspn_options',
			__('UsersPN Access & approvals', 'userspn'),
			$label,
			'create_users',
			self::PAGE_SLUG,
			[$this, 'render_admin_page']
		);
	}

	private function pending_count() {
		$query = new WP_User_Query([
			'meta_key' => self::META_APPROVAL_STATUS,
			'meta_value' => 'pending',
			'fields' => 'ID',
			'number' => 1,
			'count_total' => true,
		]);
		return (int) $query->get_total();
	}

	private function admin_notices() {
		$notices = [
			'settings_saved' => __('Settings saved.', 'userspn'),
			'user_approved' => __('User approved. They have been emailed and can now sign in.', 'userspn'),
			'user_rejected' => __('Registration rejected. The account stays blocked and can still be approved later.', 'userspn'),
			'invitation_created' => __('Invitation created. Copy the link below now: for security it cannot be shown again.', 'userspn'),
			'invitation_revoked' => __('Invitation revoked.', 'userspn'),
			'invalid_role' => __('That role cannot be assigned by invitation.', 'userspn'),
			'error' => __('Something went wrong. Please try again.', 'userspn'),
		];
		$key = isset($_GET['userspn_notice']) ? sanitize_key(wp_unslash($_GET['userspn_notice'])) : '';
		if (isset($notices[$key])) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html($notices[$key]) . '</p></div>';
		}
	}

	public function render_admin_page() {
		if (!current_user_can('create_users')) {
			wp_die(esc_html__('You do not have permission to access this page.', 'userspn'));
		}
		$tab = isset($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : 'approvals';
		if (!in_array($tab, ['approvals', 'invitations', 'settings'], true)) {
			$tab = 'approvals';
		}
		$can_manage = current_user_can('manage_options');
		if (($tab === 'invitations' || $tab === 'settings') && !$can_manage) {
			$tab = 'approvals';
		}
		echo '<div class="wrap">';
		echo '<h1>' . esc_html__('UsersPN Access & approvals', 'userspn') . '</h1>';
		$this->admin_notices();
		echo '<nav class="nav-tab-wrapper">';
		$tabs = ['approvals' => __('Registration approvals', 'userspn')];
		if ($can_manage) {
			$tabs['invitations'] = __('Invitations', 'userspn');
			$tabs['settings'] = __('Settings', 'userspn');
		}
		foreach ($tabs as $slug => $label) {
			printf(
				'<a href="%s" class="nav-tab%s">%s</a>',
				esc_url(admin_url('admin.php?page=' . self::PAGE_SLUG . '&tab=' . $slug)),
				$tab === $slug ? ' nav-tab-active' : '',
				esc_html($label)
			);
		}
		echo '</nav>';

		if ($tab === 'invitations') {
			$this->render_invitations_tab();
		} elseif ($tab === 'settings') {
			$this->render_settings_tab();
		} else {
			$this->render_approvals_tab();
		}
		echo '</div>';
	}

	private function render_settings_tab() {
		?>
		<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
			<input type="hidden" name="action" value="userspn_features_save_settings" />
			<?php wp_nonce_field('userspn_features_save_settings'); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e('Registration approval', 'userspn'); ?></th>
					<td>
						<label>
							<input type="checkbox" name="userspn_registration_approval" value="on" <?php checked($this->approval_enabled()); ?> />
							<?php esc_html_e('Require administrator approval for new registrations', 'userspn'); ?>
						</label>
						<p class="description"><?php esc_html_e('Off by default. When on, new accounts (UsersPN form, WordPress registration and social sign-up) stay pending and cannot sign in until approved under Registration approvals. Accounts created by an administrator and registrations with a valid invitation skip approval. The administrator and the new user are emailed.', 'userspn'); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="userspn_restricted_message"><?php esc_html_e('Restricted content message', 'userspn'); ?></label></th>
					<td>
						<textarea id="userspn_restricted_message" name="userspn_restricted_message" rows="4" class="large-text"><?php echo esc_textarea(get_option(self::OPTION_MESSAGE, '')); ?></textarea>
						<p class="description"><?php esc_html_e('Shown instead of role-restricted content. HTML is allowed. Use {login_url} and {register_url} as link placeholders; if you use neither, login/register links are appended. Leave empty for the default message.', 'userspn'); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="userspn_restricted_login_url"><?php esc_html_e('Login URL', 'userspn'); ?></label></th>
					<td>
						<input type="url" id="userspn_restricted_login_url" name="userspn_restricted_login_url" class="regular-text" value="<?php echo esc_attr(get_option(self::OPTION_LOGIN_URL, '')); ?>" placeholder="<?php echo esc_attr(wp_login_url()); ?>" />
						<p class="description"><?php esc_html_e('Optional. Point this to the page holding your UsersPN login form. Defaults to the WordPress login page, returning to the restricted content after sign-in.', 'userspn'); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="userspn_restricted_register_url"><?php esc_html_e('Registration URL', 'userspn'); ?></label></th>
					<td>
						<input type="url" id="userspn_restricted_register_url" name="userspn_restricted_register_url" class="regular-text" value="<?php echo esc_attr(get_option(self::OPTION_REGISTER_URL, '')); ?>" placeholder="<?php echo esc_attr(wp_registration_url()); ?>" />
						<p class="description"><?php esc_html_e('Optional. Point this to the page holding your UsersPN registration form.', 'userspn'); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="userspn_invitation_url"><?php esc_html_e('Invitation landing URL', 'userspn'); ?></label></th>
					<td>
						<input type="url" id="userspn_invitation_url" name="userspn_invitation_url" class="regular-text" value="<?php echo esc_attr(get_option(self::OPTION_INVITE_URL, '')); ?>" placeholder="<?php echo esc_attr(home_url('/')); ?>" />
						<p class="description"><?php esc_html_e('Page invitation links point to, ideally the page with your registration form. The invite token is moved into a secure cookie and removed from the URL on arrival.', 'userspn'); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button(__('Save settings', 'userspn')); ?>
		</form>
		<p class="description"><?php esc_html_e('Content restriction itself is configured per post in the "UsersPN content access" meta box, or inline with the [userspn_restrict] shortcode and the "Restricted content" block.', 'userspn'); ?></p>
		<?php
	}

	private function render_approvals_tab() {
		if (!$this->approval_enabled()) {
			echo '<div class="notice notice-info"><p>'
				. esc_html__('Registration approval is currently off, so new accounts can sign in immediately. Enable it under Settings if you want to review registrations first. Accounts already pending or rejected stay blocked until approved here.', 'userspn')
				. '</p></div>';
		}
		$this->render_user_status_table('pending', __('Pending registrations', 'userspn'), true);
		$this->render_user_status_table('rejected', __('Rejected registrations', 'userspn'), false);
	}

	private function render_user_status_table($status, $title, $allow_reject) {
		$users = get_users([
			'meta_key' => self::META_APPROVAL_STATUS,
			'meta_value' => $status,
			'orderby' => 'registered',
			'order' => 'ASC',
			'number' => 200,
		]);
		echo '<h2>' . esc_html($title) . ' (' . count($users) . ')</h2>';
		if (empty($users)) {
			echo '<p>' . esc_html__('None.', 'userspn') . '</p>';
			return;
		}
		echo '<table class="widefat striped"><thead><tr>'
			. '<th>' . esc_html__('User', 'userspn') . '</th>'
			. '<th>' . esc_html__('Email', 'userspn') . '</th>'
			. '<th>' . esc_html__('Roles', 'userspn') . '</th>'
			. '<th>' . esc_html__('Registered', 'userspn') . '</th>'
			. '<th>' . esc_html__('Actions', 'userspn') . '</th>'
			. '</tr></thead><tbody>';
		foreach ($users as $user) {
			echo '<tr>';
			echo '<td><a href="' . esc_url(get_edit_user_link($user->ID)) . '">' . esc_html($user->user_login) . '</a></td>';
			echo '<td>' . esc_html($user->user_email) . '</td>';
			echo '<td>' . esc_html(implode(', ', (array) $user->roles)) . '</td>';
			echo '<td>' . esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($user->user_registered . ' UTC'))) . '</td>';
			echo '<td>';
			$this->render_user_action_form('userspn_features_approve_user', $user->ID, __('Approve', 'userspn'), 'button-primary');
			if ($allow_reject) {
				echo ' ';
				$this->render_user_action_form('userspn_features_reject_user', $user->ID, __('Reject', 'userspn'), 'button-secondary');
			}
			echo '</td></tr>';
		}
		echo '</tbody></table>';
	}

	private function render_user_action_form($action, $user_id, $label, $class) {
		echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="display:inline;">';
		echo '<input type="hidden" name="action" value="' . esc_attr($action) . '" />';
		echo '<input type="hidden" name="user_id" value="' . (int) $user_id . '" />';
		wp_nonce_field($action . '_' . (int) $user_id);
		echo '<button type="submit" class="button ' . esc_attr($class) . '">' . esc_html($label) . '</button>';
		echo '</form>';
	}

	private function render_invitations_tab() {
		$this->maybe_create_invitations_table();
		$link = get_transient('userspn_invite_link_' . get_current_user_id());
		if ($link) {
			delete_transient('userspn_invite_link_' . get_current_user_id());
			echo '<div class="notice notice-success"><p><strong>' . esc_html__('Invitation link (shown once):', 'userspn') . '</strong></p>'
				. '<p><input type="text" readonly class="large-text" aria-label="' . esc_attr__('Invitation link', 'userspn') . '" value="' . esc_attr($link) . '" onclick="this.select();" /></p></div>';
		}
		?>
		<h2 id="userspn-create-invitation"><?php esc_html_e('Create invitation link', 'userspn'); ?></h2>
		<p><?php esc_html_e('Whoever registers through the link receives the selected role and skips registration approval. The token is stored hashed, so the link is shown only once.', 'userspn'); ?></p>
		<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
			<input type="hidden" name="action" value="userspn_features_create_invitation" />
			<?php wp_nonce_field('userspn_features_create_invitation'); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="userspn_invite_label"><?php esc_html_e('Label', 'userspn'); ?></label></th>
					<td><input type="text" id="userspn_invite_label" name="label" class="regular-text" maxlength="190" placeholder="<?php esc_attr_e('e.g. Spring cohort', 'userspn'); ?>" /></td>
				</tr>
				<tr>
					<th scope="row"><label for="userspn_invite_role"><?php esc_html_e('Role granted', 'userspn'); ?></label></th>
					<td>
						<select id="userspn_invite_role" name="role">
							<?php foreach ($this->invitable_roles() as $role) : ?>
								<option value="<?php echo esc_attr($role['slug']); ?>" <?php selected($role['slug'], get_option('default_role', 'subscriber')); ?>><?php echo esc_html($role['label']); ?></option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="userspn_invite_max_uses"><?php esc_html_e('Maximum uses', 'userspn'); ?></label></th>
					<td><input type="number" id="userspn_invite_max_uses" name="max_uses" value="1" min="1" max="10000" /></td>
				</tr>
				<tr>
					<th scope="row"><label for="userspn_invite_expiry_days"><?php esc_html_e('Expires after (days)', 'userspn'); ?></label></th>
					<td>
						<input type="number" id="userspn_invite_expiry_days" name="expiry_days" value="30" min="0" max="3650" />
						<p class="description"><?php esc_html_e('Use 0 for no expiry.', 'userspn'); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button(__('Create invitation', 'userspn')); ?>
		</form>
		<?php
		global $wpdb;
		$table = $this->invitations_table();
		// phpcs:ignore WordPress.DB.PreparedSQL -- table name from $wpdb->prefix.
		$invitations = $wpdb->get_results("SELECT * FROM $table ORDER BY created_at DESC, id DESC LIMIT 200");
		echo '<h2>' . esc_html__('Invitations', 'userspn') . '</h2>';
		if (empty($invitations)) {
			echo '<p>' . esc_html__('No invitations yet.', 'userspn') . ' <a href="#userspn-create-invitation" class="button button-primary">' . esc_html__('Create your first invitation', 'userspn') . '</a></p>';
			return;
		}
		echo '<table class="widefat striped"><thead><tr>'
			. '<th>' . esc_html__('Label', 'userspn') . '</th>'
			. '<th>' . esc_html__('Role', 'userspn') . '</th>'
			. '<th>' . esc_html__('Uses', 'userspn') . '</th>'
			. '<th>' . esc_html__('Expires', 'userspn') . '</th>'
			. '<th>' . esc_html__('Status', 'userspn') . '</th>'
			. '<th>' . esc_html__('Created', 'userspn') . '</th>'
			. '<th>' . esc_html__('Actions', 'userspn') . '</th>'
			. '</tr></thead><tbody>';
		foreach ($invitations as $invitation) {
			$expired = !empty($invitation->expires_at) && strtotime($invitation->expires_at . ' UTC') <= time();
			$exhausted = (int) $invitation->uses >= (int) $invitation->max_uses;
			if ((int) $invitation->revoked === 1) {
				$status = __('Revoked', 'userspn');
			} elseif ($expired) {
				$status = __('Expired', 'userspn');
			} elseif ($exhausted) {
				$status = __('Used up', 'userspn');
			} else {
				$status = __('Active', 'userspn');
			}
			echo '<tr>';
			echo '<td>' . esc_html($invitation->label !== '' ? $invitation->label : '#' . (int) $invitation->id) . '</td>';
			echo '<td>' . esc_html($invitation->role) . '</td>';
			echo '<td>' . (int) $invitation->uses . ' / ' . (int) $invitation->max_uses . '</td>';
			echo '<td>' . esc_html($invitation->expires_at ? date_i18n(get_option('date_format'), strtotime($invitation->expires_at . ' UTC')) : __('Never', 'userspn')) . '</td>';
			echo '<td>' . esc_html($status) . '</td>';
			echo '<td>' . esc_html($invitation->created_at ? date_i18n(get_option('date_format'), strtotime($invitation->created_at . ' UTC')) : '') . '</td>';
			echo '<td>';
			if ((int) $invitation->revoked !== 1 && !$expired && !$exhausted) {
				echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="display:inline;">';
				echo '<input type="hidden" name="action" value="userspn_features_revoke_invitation" />';
				echo '<input type="hidden" name="invitation_id" value="' . (int) $invitation->id . '" />';
				wp_nonce_field('userspn_features_revoke_invitation_' . (int) $invitation->id);
				echo '<button type="submit" class="button button-secondary">' . esc_html__('Revoke', 'userspn') . '</button>';
				echo '</form>';
			}
			echo '</td></tr>';
		}
		echo '</tbody></table>';
	}

	/**
	 * Roles an invitation may grant. Roles with manage_options (including
	 * administrator) are only invitable by a super admin.
	 */
	private function invitable_roles() {
		$roles = $this->role_options();
		if (is_super_admin()) {
			$roles[] = ['slug' => 'administrator', 'label' => function_exists('translate_user_role') ? translate_user_role('Administrator') : 'Administrator'];
			return $roles;
		}
		return array_values(array_filter($roles, function ($role) {
			$wp_role = get_role($role['slug']);
			return $wp_role && empty($wp_role->capabilities['manage_options']);
		}));
	}

	/* --- Admin POST handlers -------------------------------------------- */

	private function redirect_to_tab($tab, $notice) {
		wp_safe_redirect(admin_url('admin.php?page=' . self::PAGE_SLUG . '&tab=' . $tab . '&userspn_notice=' . $notice));
		exit;
	}

	public function handle_save_settings() {
		if (!current_user_can('manage_options')) {
			wp_die(esc_html__('You do not have permission to change these settings.', 'userspn'));
		}
		check_admin_referer('userspn_features_save_settings');
		update_option(self::OPTION_APPROVAL, isset($_POST['userspn_registration_approval']) ? 'on' : '');
		update_option(self::OPTION_MESSAGE, isset($_POST['userspn_restricted_message'])
			? wp_kses_post(wp_unslash($_POST['userspn_restricted_message'])) : '');
		foreach ([
			'userspn_restricted_login_url' => self::OPTION_LOGIN_URL,
			'userspn_restricted_register_url' => self::OPTION_REGISTER_URL,
			'userspn_invitation_url' => self::OPTION_INVITE_URL,
		] as $field => $option) {
			update_option($option, isset($_POST[$field]) ? esc_url_raw(wp_unslash($_POST[$field])) : '');
		}
		$this->audit('settings_changed', 'Access & approvals settings updated', [], get_current_user_id());
		$this->redirect_to_tab('settings', 'settings_saved');
	}

	public function handle_approve_user() {
		$user_id = isset($_POST['user_id']) ? absint(wp_unslash($_POST['user_id'])) : 0;
		if (!current_user_can('create_users')) {
			wp_die(esc_html__('You do not have permission to approve users.', 'userspn'));
		}
		check_admin_referer('userspn_features_approve_user_' . $user_id);
		$user = get_userdata($user_id);
		if (!$user || user_can($user_id, 'manage_options')
			|| !in_array($this->approval_status($user_id), ['pending', 'rejected'], true)) {
			$this->redirect_to_tab('approvals', 'error');
		}
		update_user_meta($user_id, self::META_APPROVAL_STATUS, 'approved');
		update_user_meta($user_id, 'userspn_approval_decided_at', current_time('mysql', true));
		update_user_meta($user_id, 'userspn_approval_decided_by', get_current_user_id());
		$this->audit('registration_approved', 'Registration approved', [], $user_id);
		if ($user->user_email && is_email($user->user_email)) {
			$login_url = get_option(self::OPTION_LOGIN_URL, '');
			if (!$login_url) {
				$login_url = wp_login_url();
			}
			wp_mail(
				$user->user_email,
				sprintf(
					/* translators: %s: site name */
					__('[%s] Your account has been approved', 'userspn'),
					wp_specialchars_decode(get_option('blogname'), ENT_QUOTES)
				),
				sprintf(
					/* translators: 1: site name, 2: login URL */
					__("Good news: your account on %1\$s has been approved. You can now sign in here: %2\$s\n", 'userspn'),
					wp_specialchars_decode(get_option('blogname'), ENT_QUOTES),
					$login_url
				)
			);
		}
		$this->redirect_to_tab('approvals', 'user_approved');
	}

	public function handle_reject_user() {
		$user_id = isset($_POST['user_id']) ? absint(wp_unslash($_POST['user_id'])) : 0;
		if (!current_user_can('create_users')) {
			wp_die(esc_html__('You do not have permission to reject users.', 'userspn'));
		}
		check_admin_referer('userspn_features_reject_user_' . $user_id);
		$user = get_userdata($user_id);
		if (!$user || user_can($user_id, 'manage_options') || $this->approval_status($user_id) !== 'pending') {
			$this->redirect_to_tab('approvals', 'error');
		}
		update_user_meta($user_id, self::META_APPROVAL_STATUS, 'rejected');
		update_user_meta($user_id, 'userspn_approval_decided_at', current_time('mysql', true));
		update_user_meta($user_id, 'userspn_approval_decided_by', get_current_user_id());
		WP_Session_Tokens::get_instance($user_id)->destroy_all();
		$this->audit('registration_rejected', 'Registration rejected', [], $user_id);
		if ($user->user_email && is_email($user->user_email)) {
			wp_mail(
				$user->user_email,
				sprintf(
					/* translators: %s: site name */
					__('[%s] Your registration was not approved', 'userspn'),
					wp_specialchars_decode(get_option('blogname'), ENT_QUOTES)
				),
				sprintf(
					/* translators: %s: site name */
					__("Sorry, your registration on %s was not approved. Please contact the site administrator if you think this is a mistake.\n", 'userspn'),
					wp_specialchars_decode(get_option('blogname'), ENT_QUOTES)
				)
			);
		}
		$this->redirect_to_tab('approvals', 'user_rejected');
	}

	public function handle_create_invitation() {
		if (!current_user_can('manage_options')) {
			wp_die(esc_html__('You do not have permission to create invitations.', 'userspn'));
		}
		check_admin_referer('userspn_features_create_invitation');
		$this->maybe_create_invitations_table();

		$role = isset($_POST['role']) ? sanitize_key(wp_unslash($_POST['role'])) : '';
		if (!in_array($role, wp_list_pluck($this->invitable_roles(), 'slug'), true)) {
			$this->redirect_to_tab('invitations', 'invalid_role');
		}
		$label = isset($_POST['label']) ? sanitize_text_field(wp_unslash($_POST['label'])) : '';
		$max_uses = isset($_POST['max_uses']) ? absint(wp_unslash($_POST['max_uses'])) : 1;
		$max_uses = max(1, min(10000, $max_uses));
		$expiry_days = isset($_POST['expiry_days']) ? absint(wp_unslash($_POST['expiry_days'])) : 30;
		$expiry_days = max(0, min(3650, $expiry_days));
		$expires_at = $expiry_days > 0 ? gmdate('Y-m-d H:i:s', time() + $expiry_days * DAY_IN_SECONDS) : null;

		$secret = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
		global $wpdb;
		$invitation_data = [
			'token_hash' => $this->hash_invite_secret($secret),
			'role' => $role,
			'label' => $label,
			'max_uses' => $max_uses,
			'uses' => 0,
			'revoked' => 0,
			'created_by' => get_current_user_id(),
			'created_at' => current_time('mysql', true),
		];
		if ($expires_at !== null) {
			$invitation_data['expires_at'] = $expires_at;
		}
		$inserted = $wpdb->insert($this->invitations_table(), $invitation_data);
		if (!$inserted) {
			$this->redirect_to_tab('invitations', 'error');
		}
		$invitation_id = (int) $wpdb->insert_id;
		$base_url = get_option(self::OPTION_INVITE_URL, '');
		if (!$base_url) {
			$base_url = home_url('/');
		}
		$link = add_query_arg('userspn_invite', $invitation_id . '.' . $secret, $base_url);
		set_transient('userspn_invite_link_' . get_current_user_id(), $link, 5 * MINUTE_IN_SECONDS);
		$this->audit('invitation_created', 'Invitation link created', [
			'invitation_id' => $invitation_id,
			'role' => $role,
			'max_uses' => $max_uses,
		], get_current_user_id());
		$this->redirect_to_tab('invitations', 'invitation_created');
	}

	public function handle_revoke_invitation() {
		$invitation_id = isset($_POST['invitation_id']) ? absint(wp_unslash($_POST['invitation_id'])) : 0;
		if (!current_user_can('manage_options')) {
			wp_die(esc_html__('You do not have permission to revoke invitations.', 'userspn'));
		}
		check_admin_referer('userspn_features_revoke_invitation_' . $invitation_id);
		global $wpdb;
		$wpdb->update(
			$this->invitations_table(),
			['revoked' => 1],
			['id' => $invitation_id],
			['%d'],
			['%d']
		);
		$this->audit('invitation_revoked', 'Invitation revoked', ['invitation_id' => $invitation_id], get_current_user_id());
		$this->redirect_to_tab('invitations', 'invitation_revoked');
	}

	private function audit($event, $message, $data = [], $user_id = 0) {
		if (class_exists('USERSPN_Security')) {
			USERSPN_Security::log_audit_event($event, $message, $data, $user_id);
		}
	}
}
