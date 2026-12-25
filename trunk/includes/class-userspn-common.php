<?php
if (!defined('ABSPATH')) {
    exit;
}
/**
 * The-global functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to enqueue the-global stylesheet and JavaScript.
 *
 * @link       padresenlanube.com/
 * @since      1.0.0
 * @package    USERSPN
 * @subpackage USERSPN/includes
 * @author     Padres en la Nube <info@padresenlanube.com>
 */
class USERSPN_Common {

	/**
	 * The ID of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $plugin_name    The ID of this plugin.
	 */
	private $plugin_name;

	/**
	 * The version of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $version    The current version of this plugin.
	 */
	private $version;

	/**
	 * Cached front-end asset decision (null = not decided yet).
	 *
	 * @var bool|null
	 */
	private static $frontend_assets_needed = null;

	/**
	 * Explicit site decision from the userspn_enqueue_frontend_assets
	 * filter (null = no override, the automatic detection applies).
	 *
	 * @var bool|null
	 */
	private static $frontend_assets_override = null;

	/**
	 * Set when a UsersPN shortcode/block is rendered somewhere the
	 * up-front detection cannot see (widget, menu, template part...),
	 * so the assets are enqueued late instead of not at all.
	 *
	 * @var bool
	 */
	private static $frontend_assets_forced = false;

	/**
	 * Whether this wp-admin screen needs the UsersPN assets.
	 *
	 * Since 1.1.89 the common/admin/selector assets load only here:
	 * UsersPN menu pages, the user screens carrying UsersPN profile
	 * fields / the auto-login column (users.php, user-new.php,
	 * user-edit.php, profile.php), the post editor (content-access
	 * meta box and restrict block on public post types) and the
	 * widgets screen (UsersPN blocks). Other wp-admin screens
	 * (dashboard, plugins, settings...) no longer pay for the
	 * bundle; admin notices use core notice markup. Force the
	 * assets on another screen with the userspn_force_admin_assets
	 * filter (receives the decision and the hook suffix).
	 *
	 * @param string $hook_suffix admin_enqueue_scripts hook suffix.
	 * @return bool
	 */
	public static function userspn_is_own_admin_screen($hook_suffix = '') {
		$pages = ['userspn_options', 'userspn_dashboard', 'userspn_security_logs', 'userspn_access', 'userspn_memberships'];
		$hooks = ['users.php', 'user-new.php', 'user-edit.php', 'profile.php', 'post.php', 'post-new.php', 'widgets.php'];
		$needed = false;
		if (is_string($hook_suffix) && '' !== $hook_suffix) {
			if (in_array($hook_suffix, $hooks, true)) {
				$needed = true;
			} else {
				foreach ($pages as $page) {
					if (false !== strpos($hook_suffix, $page)) {
						$needed = true;
						break;
					}
				}
			}
		}
		if (!$needed && isset($_GET['page']) && is_string($_GET['page']) && in_array(sanitize_key(wp_unslash($_GET['page'])), $pages, true)) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only routing check.
			$needed = true;
		}
		return (bool) apply_filters('userspn_force_admin_assets', $needed, $hook_suffix);
	}

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 * @param      string    $plugin_name       The name of this plugin.
	 * @param      string    $version    The version of this plugin.
	 */
	public function __construct($plugin_name, $version) {
		$this->plugin_name = $plugin_name;
		$this->version = $version;

		// Safety net for conditional front-end enqueuing: if a UsersPN
		// shortcode or block is rendered outside the queried content
		// (widget, menu, block template part, page builder...), enqueue
		// the assets late (in the footer) instead of leaving the markup
		// unstyled and inert. Admin and REST rendering are untouched.
		if (!is_admin() && !(defined('REST_REQUEST') && REST_REQUEST)) {
			add_filter('do_shortcode_tag', [$this, 'userspn_late_enqueue_for_shortcode'], 10, 2);
			add_filter('render_block', [$this, 'userspn_late_enqueue_for_block'], 10, 2);
		}
	}

	/**
	 * Shortcodes whose front-end output needs the UsersPN assets.
	 *
	 * @return string[]
	 */
	public static function userspn_frontend_shortcodes() {
		return [
			'userspn-get-avatar',
			'userspn-profile-edit',
			'userspn-profile-image',
			'userspn-user-change-password-btn',
			'userspn-user-remove-form',
			'userspn-notifications',
			'userspn-host',
			'userspn-test',
			'userspn-call-to-action',
			'userspn-profile',
			'userspn-user-register-fields',
			'userspn-user-register-form',
			'userspn-login',
			'userspn-sequential-login',
			'userspn_sequential_login',
			'userspn-csv-template',
			'userspn-csv-template-upload',
			'userspn-user-files',
			'userspn-newsletter',
			'userspn_restrict',
			'userspn_membership',
		];
	}

	/**
	 * Blocks whose front-end output needs the UsersPN assets.
	 *
	 * @return string[]
	 */
	public static function userspn_frontend_blocks() {
		return [
			'userspn/profile',
			'userspn/sequential-login',
			'userspn/restrict',
		];
	}

	/**
	 * Whether the current front-end request needs the UsersPN assets.
	 *
	 * The assets (popups, selector, tooltips, Trumbowyg, DataTables and
	 * the main CSS/JS) used to be enqueued on every page. They are now
	 * only loaded when something on the page can actually use them:
	 *
	 * - the profile/login popup (bubble or menu icon) is enabled in the
	 *   settings, i.e. "Disable Profile popup" (userspn_disabled) is
	 *   not checked: the modal can be opened from any page, so the
	 *   assets keep loading site-wide exactly as before;
	 * - the newsletter exit popup is enabled;
	 * - a shared link asks to open a popup / show a notice
	 *   (userspn_action, userspn_popup, userspn_tab, userspn_login or
	 *   userspn_notice query parameters);
	 * - the WooCommerce My Account page, or the account page selected
	 *   in the settings (userspn_profile_redirect_page_id);
	 * - a singular post restricted with the role restriction meta;
	 * - a UsersPN shortcode/block (login, registration, profile...)
	 *   in the queried content or in the posts listed by the main
	 *   query (e.g. a blog home). Shortcodes/blocks rendered elsewhere
	 *   (widgets, menus, template parts) are covered by the late
	 *   enqueue safety net in the constructor.
	 *
	 * Sites that trigger the popup from hard-coded theme markup can
	 * force the assets on (or off) with the
	 * 'userspn_enqueue_frontend_assets' filter: return true/false to
	 * override the detection, or null (the default) to keep it.
	 *
	 * Admin requests always return true here; the admin enqueue is
	 * gated separately by userspn_is_own_admin_screen().
	 *
	 * @return bool
	 */
	public static function userspn_frontend_assets_needed() {
		if (is_admin() || self::$frontend_assets_forced) {
			return true;
		}

		if (self::$frontend_assets_needed !== null) {
			return self::$frontend_assets_needed;
		}

		$needed = self::userspn_detect_frontend_assets_needed();

		/**
		 * Override whether UsersPN front-end assets are enqueued.
		 *
		 * @param bool|null $override Null keeps the automatic detection.
		 */
		$override = apply_filters('userspn_enqueue_frontend_assets', null);
		if ($override !== null) {
			self::$frontend_assets_override = (bool) $override;
			$needed = self::$frontend_assets_override;
		}

		self::$frontend_assets_needed = $needed;
		return $needed;
	}

	/**
	 * Automatic detection behind userspn_frontend_assets_needed().
	 *
	 * @return bool
	 */
	private static function userspn_detect_frontend_assets_needed() {
		// Profile/login popup: enabled unless explicitly disabled in
		// the settings ("Disable Profile popup"). While it is enabled
		// the bubble/menu icon and the modal markup are present on
		// every page, so the assets must keep loading everywhere.
		if (get_option('userspn_disabled') !== 'on') {
			return true;
		}

		// Profile icon injected into the navigation menu.
		if (get_option('userspn_bubble_position_type', 'default') === 'menu') {
			return true;
		}

		// Newsletter exit-intent popup can appear on any page.
		if (get_option('userspn_newsletter_exit_popup') === 'on') {
			return true;
		}

		// Shared links that open a popup or show a notice on arrival.
		// Display-only parameters; no state is changed by them.
		foreach (['userspn_action', 'userspn_popup', 'userspn_tab', 'userspn_login', 'userspn_notice'] as $userspn_param) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only popup parameters.
			if (!empty($_GET[$userspn_param])) {
				return true;
			}
		}

		// WooCommerce My Account page.
		if (function_exists('is_account_page') && is_account_page()) {
			return true;
		}

		$queried_id = function_exists('get_queried_object_id') ? (int) get_queried_object_id() : 0;

		// Account page selected in the settings (the page the profile
		// icon redirects to instead of opening the popup).
		$account_page_id = (int) get_option('userspn_profile_redirect_page_id', 0);
		if ($queried_id > 0 && $account_page_id > 0 && $queried_id === $account_page_id) {
			return true;
		}

		// Role-restricted singular content shows the restricted
		// message with login/register actions.
		if ($queried_id > 0 && function_exists('is_singular') && is_singular()) {
			$restrict_roles = get_post_meta($queried_id, '_userspn_restrict_roles', true);
			if (!empty($restrict_roles)) {
				return true;
			}
		}

		foreach (self::userspn_frontend_content_candidates() as $content) {
			if (self::userspn_content_needs_assets($content)) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Post contents worth scanning for UsersPN shortcodes/blocks: the
	 * queried post and the posts listed by the main query (archives,
	 * blog home), deduplicated by post ID.
	 *
	 * @return string[]
	 */
	private static function userspn_frontend_content_candidates() {
		$contents = [];
		$seen = [];

		$candidates = [];
		if (function_exists('get_queried_object')) {
			$candidates[] = get_queried_object();
		}
		if (!empty($GLOBALS['post'])) {
			$candidates[] = $GLOBALS['post'];
		}
		if (!empty($GLOBALS['wp_query']) && !empty($GLOBALS['wp_query']->posts) && is_array($GLOBALS['wp_query']->posts)) {
			$candidates = array_merge($candidates, $GLOBALS['wp_query']->posts);
		}

		foreach ($candidates as $candidate) {
			if (!($candidate instanceof WP_Post)) {
				continue;
			}
			if (isset($seen[$candidate->ID])) {
				continue;
			}
			$seen[$candidate->ID] = true;
			$contents[] = (string) $candidate->post_content . "\n" . (string) $candidate->post_excerpt;
		}

		return $contents;
	}

	/**
	 * Whether a chunk of content contains a UsersPN shortcode, block
	 * or a hard-coded profile popup trigger.
	 *
	 * @param string $content Post content to scan.
	 * @return bool
	 */
	private static function userspn_content_needs_assets($content) {
		if (!is_string($content) || strpos($content, 'userspn') === false) {
			return false;
		}

		if (strpos($content, 'userspn-profile-popup-btn') !== false) {
			return true;
		}

		foreach (self::userspn_frontend_shortcodes() as $shortcode) {
			if (has_shortcode($content, $shortcode)) {
				return true;
			}
		}

		if (function_exists('has_block')) {
			foreach (self::userspn_frontend_blocks() as $block) {
				if (has_block($block, $content)) {
					return true;
				}
			}
		}

		return false;
	}

	/**
	 * Late-enqueue safety net for shortcodes rendered outside the
	 * queried content (widgets, menus, template parts...).
	 *
	 * @param string $output Shortcode output.
	 * @param string $tag    Shortcode tag.
	 * @return string Unchanged shortcode output.
	 */
	public function userspn_late_enqueue_for_shortcode($output, $tag) {
		if (in_array($tag, self::userspn_frontend_shortcodes(), true)) {
			$this->userspn_enqueue_frontend_assets_late();
		}
		return $output;
	}

	/**
	 * Late-enqueue safety net for blocks rendered outside the queried
	 * content, and for hard-coded profile popup triggers.
	 *
	 * @param string $block_content Rendered block HTML.
	 * @param array  $block         Parsed block.
	 * @return string Unchanged block HTML.
	 */
	public function userspn_late_enqueue_for_block($block_content, $block) {
		$block_name = isset($block['blockName']) ? $block['blockName'] : '';
		if (in_array($block_name, self::userspn_frontend_blocks(), true)
			|| (is_string($block_content) && strpos($block_content, 'userspn-profile-popup-btn') !== false)) {
			$this->userspn_enqueue_frontend_assets_late();
		}
		return $block_content;
	}

	/**
	 * Enqueue every front-end asset late (footer) because a UsersPN
	 * shortcode/block turned up somewhere the up-front detection
	 * could not see. No-op when the assets were already enqueued in
	 * the head, or when the site explicitly forced them off with the
	 * userspn_enqueue_frontend_assets filter.
	 */
	public function userspn_enqueue_frontend_assets_late() {
		if (is_admin() || self::$frontend_assets_forced || self::$frontend_assets_override !== null) {
			return;
		}
		if (defined('REST_REQUEST') && REST_REQUEST) {
			return;
		}
		if (wp_script_is($this->plugin_name, 'enqueued')) {
			return;
		}

		self::$frontend_assets_forced = true;

		$this->userspn_enqueue_styles();
		$this->userspn_enqueue_scripts();

		// The selector localize data normally rides on the
		// wp_enqueue_scripts hook registered when the selector is
		// instantiated; that hook has already run, so attach it now.
		if (class_exists('USERSPN_Selector')) {
			USERSPN_Selector::instance()->enqueue_scripts();
		}

		if (class_exists('USERSPN_Public')) {
			$plugin_public = new USERSPN_Public($this->plugin_name, $this->version);
			$plugin_public->userspn_enqueue_styles();
			$plugin_public->userspn_enqueue_scripts();
			if (get_option('userspn_email_code_login_enabled') == 'on') {
				$plugin_public->userspn_enqueue_email_code_login_scripts();
			}
			if (get_option('userspn_google_login_enabled') == 'on'
				|| get_option('userspn_facebook_login_enabled') == 'on'
				|| get_option('userspn_x_login_enabled') == 'on'
				|| get_option('userspn_github_login_enabled') == 'on'
				|| get_option('userspn_apple_login_enabled') == 'on') {
				$plugin_public->userspn_enqueue_social_login_scripts();
			}
			if (get_option('userspn_passkeys_enabled') === 'on') {
				$plugin_public->userspn_enqueue_passkeys_scripts();
			}
		}

		if (class_exists('USERSPN_2FA_Profile') && method_exists('USERSPN_2FA_Profile', 'userspn_instance')) {
			$plugin_2fa_profile = USERSPN_2FA_Profile::userspn_instance();
			if ($plugin_2fa_profile) {
				$plugin_2fa_profile->enqueue_scripts();
			}
		}
	}

	/**
	 * Register the stylesheets.
	 *
	 * @since    1.0.0
	 */
	public function userspn_enqueue_styles($hook_suffix = '') {
		// Front end: only load where the assets can be used (see
		// userspn_frontend_assets_needed()). In wp-admin $hook_suffix
		// is the admin_enqueue_scripts suffix and assets load only
		// on UsersPN screens (userspn_is_own_admin_screen()).
		if ((is_admin() && !self::userspn_is_own_admin_screen(is_string($hook_suffix) ? $hook_suffix : '')) || (!is_admin() && !self::userspn_frontend_assets_needed())) {
			return;
		}

		if (!wp_style_is('wph-material-icons-outlined', 'enqueued')) {
			wp_enqueue_style('wph-material-icons-outlined', USERSPN_URL . 'assets/css/material-icons-outlined.min.css', [], $this->version, 'all');
		}

		if (!wp_style_is('wph-trumbowyg', 'enqueued')) {
			wp_enqueue_style('wph-trumbowyg', USERSPN_URL . 'assets/css/trumbowyg.min.css', [], $this->version, 'all');
		}

		if (!wp_style_is($this->plugin_name . '-selector', 'enqueued')) {
			wp_enqueue_style($this->plugin_name . '-selector', USERSPN_URL . 'assets/css/userspn-selector.css', [], ( defined( 'USERSPN_DIR' ) && file_exists( USERSPN_DIR . 'assets/css/userspn-selector.css' ) ? filemtime( USERSPN_DIR . 'assets/css/userspn-selector.css' ) : ( $this->version ) ), 'all');
    	}

		if (!wp_style_is($this->plugin_name . '-popups', 'enqueued')) {
			wp_enqueue_style($this->plugin_name . '-popups', USERSPN_URL . 'assets/css/userspn-popups.css', [], $this->version, 'all');
		}

		if (!wp_style_is('userspn-tooltips', 'enqueued')) {
			wp_enqueue_style('userspn-tooltips', USERSPN_URL . 'assets/css/userspn-tooltips.css', [], $this->version, 'all');
		}

		if (!wp_style_is('wph-owl', 'enqueued')) {
			wp_enqueue_style('wph-owl', USERSPN_URL . 'assets/css/owl.min.css', [], $this->version, 'all');
		}

		if (!wp_style_is($this->plugin_name . '-datatables', 'enqueued')) {
			wp_enqueue_style($this->plugin_name . '-datatables', USERSPN_URL . 'assets/css/datatables.min.css', [], $this->version, 'all');
		}

		wp_enqueue_style($this->plugin_name, USERSPN_URL . 'assets/css/userspn.css', [], ( defined( 'USERSPN_DIR' ) && file_exists( USERSPN_DIR . 'assets/css/userspn.css' ) ? filemtime( USERSPN_DIR . 'assets/css/userspn.css' ) : ( $this->version ) ), 'all');
		wp_enqueue_style('userspn-profile-completion', USERSPN_URL . 'assets/css/userspn-profile-completion.css', [], $this->version, 'all');
		wp_enqueue_style('userspn-sequential-login', USERSPN_URL . 'assets/css/userspn-sequential-login.css', [$this->plugin_name], $this->version, 'all');

		if (get_option('userspn_woocommerce_tab') == 'on' && class_exists('WooCommerce')) {
			wp_enqueue_style('woocommerce-general');
			wp_enqueue_style('woocommerce-layout');
			wp_enqueue_style('woocommerce-smallscreen');
		}

		// Add dynamic CSS variables for design customization
		$this->userspn_add_dynamic_css_variables();
	}

	/**
	 * Add dynamic CSS variables based on settings.
	 *
	 * @since    1.0.0
	 */
	private function userspn_add_dynamic_css_variables() {
		// Get color values from options, with defaults
		$color_main = get_option('userspn_color_main', '#00aa44');
		$bg_color_main = get_option('userspn_bg_color_main', '#00aa44');
		$border_color_main = get_option('userspn_border_color_main', '#00aa44');
		$color_main_alt = get_option('userspn_color_main_alt', '#232323');
		$bg_color_main_alt = get_option('userspn_bg_color_main_alt', '#232323');
		$border_color_main_alt = get_option('userspn_border_color_main_alt', '#232323');
		$color_main_blue = get_option('userspn_color_main_blue', '#6e6eff');

		// Build CSS with custom variables
		$custom_css = ':root {';
		$custom_css .= '--userspn-color-main:' . esc_attr($color_main) . ';';
		$custom_css .= '--userspn-bg-color-main:' . esc_attr($bg_color_main) . ';';
		$custom_css .= '--userspn-border-color-main:' . esc_attr($border_color_main) . ';';
		$custom_css .= '--userspn-color-main-alt:' . esc_attr($color_main_alt) . ';';
		$custom_css .= '--userspn-bg-color-main-alt:' . esc_attr($bg_color_main_alt) . ';';
		$custom_css .= '--userspn-border-color-main-alt:' . esc_attr($border_color_main_alt) . ';';
		$custom_css .= '--userspn-color-main-blue:' . esc_attr($color_main_blue) . ';';
		$custom_css .= '}';

		// Add inline style after the main CSS
		wp_add_inline_style($this->plugin_name, $custom_css);
	}

	/**
	 * Register the JavaScript.
	 *
	 * @since    1.0.0
	 */
	public function userspn_enqueue_scripts($hook_suffix = '') {
		// Front end: only load where the assets can be used (see
		// userspn_frontend_assets_needed()). In wp-admin $hook_suffix
		// is the admin_enqueue_scripts suffix and assets load only
		// on UsersPN screens (userspn_is_own_admin_screen()).
		if ((is_admin() && !self::userspn_is_own_admin_screen(is_string($hook_suffix) ? $hook_suffix : '')) || (!is_admin() && !self::userspn_frontend_assets_needed())) {
			return;
		}

		if(!wp_script_is('jquery-ui-sortable', 'enqueued')) {
				wp_enqueue_script('jquery-ui-sortable');
		}

		if(!wp_script_is($this->plugin_name . '-selector', 'enqueued')) {
			wp_enqueue_script($this->plugin_name . '-selector', USERSPN_URL . 'assets/js/userspn-selector.js', ['jquery'], $this->version, false);
		}

		if(!wp_script_is('wph-trumbowyg', 'enqueued')) {
			wp_enqueue_script('wph-trumbowyg', USERSPN_URL . 'assets/js/trumbowyg.min.js', ['jquery'], $this->version, false);
		}

		if(!wp_script_is($this->plugin_name . '-popups', 'enqueued')) {
			wp_enqueue_script($this->plugin_name . '-popups', USERSPN_URL . 'assets/js/userspn-popups.js', ['jquery'], $this->version, false);
		}

		if(!wp_script_is('userspn-tooltips', 'enqueued')) {
			wp_enqueue_script('userspn-tooltips', USERSPN_URL . 'assets/js/userspn-tooltips.js', ['jquery'], $this->version, false);
		}

		if(!wp_script_is('wph-owl', 'enqueued')) {
			wp_enqueue_script('wph-owl', USERSPN_URL . 'assets/js/owl.min.js', ['jquery'], $this->version, false);
		}

		if(!wp_script_is($this->plugin_name . '-datatables', 'enqueued')) {
			wp_enqueue_script($this->plugin_name . '-datatables', USERSPN_URL . 'assets/js/datatables.min.js', ['jquery'], $this->version, false);
		}

		// Add cache-busting for private windows and ensure proper loading
		$script_version = $this->version;

		wp_enqueue_script($this->plugin_name, USERSPN_URL . 'assets/js/userspn.js', ['jquery'], $script_version, true);
		wp_enqueue_script($this->plugin_name . '-ajax', USERSPN_URL . 'assets/js/userspn-ajax.js', ['jquery'], $this->version, true);
		wp_enqueue_script($this->plugin_name . '-aux', USERSPN_URL . 'assets/js/userspn-aux.js', ['jquery'], $this->version, true);
		// jquery-touch-punch since 1.1.132: jQuery UI widgets only
		// listen to mouse events, so without this WordPress core bridge
		// none of the plugin's sortables (the multi rows here, the
		// field list and the select options in the editor builder)
		// can be dragged on touch screens.
		wp_enqueue_script($this->plugin_name . '-forms', USERSPN_URL . 'assets/js/userspn-forms.js', ['jquery', 'jquery-ui-sortable', 'jquery-touch-punch'], $this->version, true);
		// Since 1.1.130 jquery-ui-sortable is a declared dependency
		// (the field list drag-order uses it): before, the script only
		// relied on the library having been enqueued earlier in this
		// same function, with no dependency guarantee.
		wp_enqueue_script($this->plugin_name . '-input-editor-builder', USERSPN_URL . 'assets/js/userspn-input-editor-builder.js', ['jquery', 'jquery-ui-sortable', 'jquery-touch-punch'], $this->version, true);
		wp_enqueue_script($this->plugin_name . '-profile-progress', USERSPN_URL . 'assets/js/userspn-profile-progress.js', ['jquery'], $this->version, true);

		// Load bot analysis script and Chart.js only on plugin admin pages
		if (is_admin()) {
			$screen = get_current_screen();
			if ($screen && strpos($screen->id, 'userspn') !== false) {
				// Chart.js is bundled locally (assets/js/vendor/chart-4.min.js,
				// v4.4.7, MIT) instead of loaded from the jsDelivr CDN.
				wp_enqueue_script('chart-js', USERSPN_URL . 'assets/js/vendor/chart-4.min.js', [], '4.4.7', true);
				wp_enqueue_script($this->plugin_name . '-bot-analysis', USERSPN_URL . 'assets/js/userspn-bot-analysis.js', ['jquery', 'chart-js', $this->plugin_name . '-popups'], $this->version, true);
				// userspn-recaptcha-settings-test-20261224: "Test
				// reCAPTCHA" button handler for the Security settings.
				wp_enqueue_script($this->plugin_name . '-recaptcha-test', USERSPN_URL . 'assets/js/userspn-recaptcha-test.js', ['jquery'], $this->version, true);
				wp_localize_script($this->plugin_name . '-recaptcha-test', 'userspn_recaptcha_test_i18n', [
					'not_configured' => __('reCAPTCHA keys are not configured yet: save a Site Key and a Secret Key first, then run the test.', 'userspn'),
					'success_headline' => __('reCAPTCHA test passed.', 'userspn'),
					'failure_headline' => __('reCAPTCHA test failed.', 'userspn'),
					'load_failed' => __('Google reCAPTCHA could not run with the configured Site Key. Check that the Site Key belongs to this domain.', 'userspn'),
					'request_failed' => __('The test request could not be completed. Please try again.', 'userspn'),
				]);
			}
		}

		// Scripts previously enqueued inside shortcodes/render methods - moved here for FSE/block theme compatibility
		if (!is_admin()) {
			wp_enqueue_script('userspn-user-profile-image', USERSPN_URL . 'assets/js/userspn-user-profile-image.js', ['jquery'], $this->version, false);
			wp_enqueue_script('userspn-user-register-form', USERSPN_URL . 'assets/js/userspn-user-register-form.js', ['jquery'], $this->version, false);
			wp_enqueue_script('userspn-sequential-login', USERSPN_URL . 'assets/js/userspn-sequential-login.js', ['jquery', $this->plugin_name], $this->version, false);
			wp_localize_script('userspn-sequential-login', 'userspn_seq_login_i18n', [
				'empty_email'     => __('Please enter your email or username.', 'userspn'),
				'invalid_email'   => __('Please enter a valid email address.', 'userspn'),
				'empty_password'  => __('Please enter your password.', 'userspn'),
				'logging_in'      => __('Signing in...', 'userspn'),
				'verifying'       => __('Verifying...', 'userspn'),
				'generic_error'   => __('An error occurred. Please try again.', 'userspn'),
			]);
			wp_enqueue_script('userspn-upload-private-files-btn', USERSPN_URL . 'assets/js/userspn-upload-private-files-btn.js', ['jquery'], $this->version, false);
			wp_enqueue_script('userspn-notifications', USERSPN_URL . 'assets/js/userspn-notifications.js', ['jquery'], $this->version, false);

			// Enqueue profile fields validation script if user is logged in and has pending required fields
			if (is_user_logged_in()) {
				$plugin_user = new USERSPN_Functions_User();
				$userspn_fields = $plugin_user->userspn_user_register_get_fields([]);
				$user_id = get_current_user_id();
				$has_pending = false;
				$pending_fields = [];

				if (!empty($userspn_fields)) {
					foreach ($userspn_fields as $field) {
						// Skip if not required
						if (empty($field['required']) || !$field['required']) {
							continue;
						}

						// Check if field is visible based on parent dependencies
						$is_visible = $this->userspn_is_field_visible($field, $userspn_fields, $user_id);
						$field_value = get_user_meta($user_id, $field['id'], true);

						// Only check if field is empty when it's actually visible
						if ($is_visible && empty($field_value)) {
							$has_pending = true;
							$field_id = isset($field['id']) ? $field['id'] : 'unknown';
							$field_label = isset($field['label']) ? $field['label'] : $field_id;
							$pending_fields[] = $field_label . ' (' . $field_id . ')';
						}
					}
				}

				// Pass pending fields info to JavaScript for validation message
				if ($has_pending) {
					wp_localize_script($this->plugin_name, 'userspn_validation_debug', [
						'pending_fields' => $pending_fields,
					]);
					wp_enqueue_script($this->plugin_name . '-profile-fields-validation', USERSPN_URL . 'assets/js/userspn-profile-fields-validation.js', ['jquery', $this->plugin_name . '-popups', $this->plugin_name], $this->version, false);
				}

		}
		}

		$nonce = wp_create_nonce('userspn-nonce');
		wp_localize_script($this->plugin_name, 'userspn_ajax', [
			'ajax_url' => admin_url('admin-ajax.php'),
			'userspn_ajax_nonce' => $nonce,
			'home_url' => home_url('/'),
		]);

		// Add CPTs data to JavaScript
		$userspn_cpts = defined('USERSPN_CPTS') ? USERSPN_CPTS : [];
		wp_localize_script($this->plugin_name . '-ajax', 'userspn_cpts', $userspn_cpts);

		// Verify nonce for GET parameters
		$nonce_verified = false;
		if (!empty($_GET['userspn_nonce'])) {
			$nonce_verified = wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['userspn_nonce'])), 'userspn-get-nonce');
		}

		// Allow bypass via explicit GET parameter
		// Display-only popup parameters; the skip flags only pre-open a popup
		// from a shared link and never change state.
		$bypass_nonce = (!empty($_GET['userspn_nonce_skip']) && sanitize_text_field(wp_unslash($_GET['userspn_nonce_skip'])) === '1') || (!empty($_GET['userspn_skip_nonce']) && sanitize_text_field(wp_unslash($_GET['userspn_skip_nonce'])) === '1');

		$userspn_action = '';
		$userspn_btn_id = '';
		$userspn_popup = '';
		$userspn_tab = '';

		if ($nonce_verified || $bypass_nonce) {
			$userspn_action = !empty($_GET['userspn_action']) ? sanitize_key(wp_unslash($_GET['userspn_action'])) : '';
			$userspn_btn_id = !empty($_GET['userspn_btn_id']) ? sanitize_text_field(wp_unslash($_GET['userspn_btn_id'])) : '';
			$userspn_popup = !empty($_GET['userspn_popup']) ? sanitize_key(wp_unslash($_GET['userspn_popup'])) : '';
			$userspn_tab = !empty($_GET['userspn_tab']) ? sanitize_key(wp_unslash($_GET['userspn_tab'])) : '';
		}

		wp_localize_script($this->plugin_name, 'userspn_action', [
			'action' => $userspn_action,
			'btn_id' => $userspn_btn_id,
			'popup' => $userspn_popup,
			'tab' => $userspn_tab,
			'userspn_get_nonce' => wp_create_nonce('userspn-get-nonce'),
		]);

		wp_localize_script($this->plugin_name, 'userspn_path', [
			'main' => USERSPN_URL,
			'assets' => USERSPN_URL . 'assets/',
			'css' => USERSPN_URL . 'assets/css/',
			'js' => USERSPN_URL . 'assets/js/',
			'media' => USERSPN_URL . 'assets/media/',
		]);

		if (class_exists('MAILPN')) {
			wp_localize_script($this->plugin_name, 'mailpn_ajax', [
				'mailpn_class' => class_exists('MAILPN_Ajax') ? true : false,
				'ajax_url' => admin_url('admin-ajax.php'),
				'mailpn_ajax_nonce' => wp_create_nonce('mailpn-nonce'),
			]);
		}

		wp_localize_script($this->plugin_name, 'userspn_path', [
			'main' => USERSPN_URL,
			'assets' => USERSPN_URL . 'assets/',
			'css' => USERSPN_URL . 'assets/css/',
			'js' => USERSPN_URL . 'assets/js/',
			'media' => USERSPN_URL . 'assets/media/',
		]);

		wp_localize_script($this->plugin_name, 'userspn_newsletter', [
			'exit_popup' => (get_option('userspn_newsletter_exit_popup') == 'on') ? true : false,
			'is_user_logged_in' => is_user_logged_in(),
			'exit_popup_empty' => (get_option('userspn_newsletter_exit_popup_empty') == 'on') ? true : false,
		]);

		wp_localize_script($this->plugin_name, 'userspn_trumbowyg', [
			'path' => USERSPN_URL . 'assets/media/trumbowyg-icons.svg',
		]);

		wp_localize_script($this->plugin_name, 'userspn_i18n', [
			'complete_required_fields' => __('Please complete all required fields', 'userspn'),
			'completed' => __('Completed', 'userspn'),
			'pending' => __('Pending', 'userspn'),
			'get_locale' => get_locale(),
			'an_error_has_occurred' => esc_html(__('An error has occurred. Please try again in a few minutes.', 'userspn')),
			'user_unlogged' => esc_html(__('Please create a new user or login to save the information.', 'userspn')),
			'saved_successfully' => esc_html(__('Saved successfully', 'userspn')),
			'edit_image' => esc_html(__('Edit image', 'userspn')),
			'edit_images' => esc_html(__('Edit images', 'userspn')),
			'select_image' => esc_html(__('Select image', 'userspn')),
			'select_images' => esc_html(__('Select images', 'userspn')),
			'edit_video' => esc_html(__('Edit video', 'userspn')),
			'edit_videos' => esc_html(__('Edit videos', 'userspn')),
			'select_video' => esc_html(__('Select video', 'userspn')),
			'select_videos' => esc_html(__('Select videos', 'userspn')),
			'edit_audio' => esc_html(__('Edit audio', 'userspn')),
			'edit_audios' => esc_html(__('Edit audios', 'userspn')),
			'select_audio' => esc_html(__('Select audio', 'userspn')),
			'select_audios' => esc_html(__('Select audios', 'userspn')),
			'edit_file' => esc_html(__('Edit file', 'userspn')),
			'edit_files' => esc_html(__('Edit files', 'userspn')),
			'select_file' => esc_html(__('Select file', 'userspn')),
			'select_files' => esc_html(__('Select files', 'userspn')),
			'upload_remove' => esc_html(__('Remove', 'userspn')),
			'ordered_element' => esc_html(__('Ordered element', 'userspn')),
			'password_not_correct' => esc_html(__('The password is not correct. Please try again', 'userspn')),
			'include_password' => esc_html(__('Please, include your account password to complete the operation', 'userspn')),
			'user_removed' => esc_html(__('The user has been successfully removed from the system. Reloading...', 'userspn')),
			'user_existing' => esc_html(__('Existing user. Please login.', 'userspn')),
			'user_created' => esc_html(__('User created. Please login.', 'userspn')),
			'user_created_check_email' => esc_html(__('Your account has been created. Please check your email to set your password.', 'userspn')),
			'user_pending_approval' => esc_html(__('Your account has been created and is awaiting administrator approval. You will receive an email once it has been approved.', 'userspn')),
			'file_uploaded' => esc_html(__('The file has been uploaded successfully.', 'userspn')),
			'file_removed' => esc_html(__('The file has been removed.', 'userspn')),
			'confirm_remove_avatar' => esc_html(__('Are you sure you want to remove your avatar?', 'userspn')),
			'no_file_selected' => esc_html(__('Please select a file to upload.', 'userspn')),
			'field_removed' => esc_html(__('The field has been removed.', 'userspn')),
			'field_saved' => esc_html(__('The field has been saved successfully.', 'userspn')),
			'section_saved' => esc_html(__('The section has been saved successfully.', 'userspn')),
			'section_removed' => esc_html(__('The section has been removed.', 'userspn')),
			'section_remove' => esc_html(__('Remove section', 'userspn')),
			'section_provide' => esc_html(__('Please provide a section name.', 'userspn')),
			'field_provide' => esc_html(__('Please provide at least field name and type.', 'userspn')),
			'option_placeholder' => esc_html(__('Option', 'userspn')),
			'order_option' => esc_html(__('Order option', 'userspn')),
			'move_up' => esc_html(__('Move up', 'userspn')),
			'move_down' => esc_html(__('Move down', 'userspn')),
			'remove_option' => esc_html(__('Remove option', 'userspn')),
			'options_duplicate' => esc_html(__('Options must have unique labels: two options with the same label would save the same value. Please rename or remove the highlighted options.', 'userspn')),
			'options_paste_empty' => esc_html(__('Please write or paste at least one option first.', 'userspn')),
			'activation_email' => esc_html(__('We have sent you an activation email. Please check your inbox or spam folder.', 'userspn')),
			'email_too_many' => esc_html(__('Your email has received too many emails. Please contact us.', 'userspn')),
			'newsletter_subscribed' => esc_html(__('Congratulations! You have been successfully subscribed to our newsletter.', 'userspn')),
			'email_sent' => esc_html(__('We have sent you an email. Please check your inbox or spam folder.', 'userspn')),
			'security_error' => esc_html(__('Security validation failed. Please try again.', 'userspn')),
			'save_before_preview' => esc_html(__('Please save your settings before previewing. The preview will show the last saved configuration. Continue?', 'userspn')),
			'confirm_bubble_position' => esc_html(__('Position saved successfully', 'userspn')),
			'confirm_position' => esc_html(__('Confirm position', 'userspn')),
			'cancel' => esc_html(__('Cancel', 'userspn')),
			'drag_bubble_instruction' => esc_html(__('Drag the bubble to the desired position', 'userspn')),
		]);

		// Security settings for JavaScript
		$recaptcha_site_key = get_option('userspn_recaptcha_site_key', '');
		$recaptcha_enabled = (get_option('userspn_recaptcha_enabled') === 'on') && !empty($recaptcha_site_key);
		wp_localize_script($this->plugin_name, 'userspn_security', [
			'recaptcha_enabled' => $recaptcha_enabled,
			'recaptcha_site_key' => $recaptcha_enabled ? $recaptcha_site_key : '',
			'honeypot_enabled' => (get_option('userspn_honeypot_enabled') === 'on'),
		]);

		$userspn_login = !empty($_GET['userspn_login']) ? sanitize_text_field(wp_unslash($_GET['userspn_login'])) : '';
		$userspn_notice = !empty($_GET['userspn_notice']) ? sanitize_key(wp_unslash($_GET['userspn_notice'])) : '';

		wp_localize_script($this->plugin_name, 'userspn_get', [
			'userspn_login' => $userspn_login,
			'userspn_notice' => $userspn_notice,
		]);

		// Initialize popups
		USERSPN_Popups::instance();

		// Initialize selectors
		USERSPN_Selector::instance();
		// Seasonal is instantiated while the enqueue hook is already
		// running, so the callback it registers for that hook would
		// never fire in this request; enqueue its stylesheet
		// directly, the same way Common attaches the selector assets.
		USERSPN_Seasonal::instance()->enqueue_scripts($hook_suffix);
	}

	/**
	 * Check if a field is visible based on parent dependencies.
	 *
	 * @since    1.0.0
	 * @param    array    $field          The field configuration
	 * @param    array    $all_fields     All available fields
	 * @param    int      $user_id        The user ID
	 * @return   bool                     True if field is visible, false otherwise
	 */
	private function userspn_is_field_visible($field, $all_fields, $user_id) {
		// Special case: hostpn_surname_alt is only required when identity type is NIF or NIE
		if (isset($field['id']) && $field['id'] === 'hostpn_surname_alt') {
			$identity_type = get_user_meta($user_id, 'hostpn_identity', true);
			// Only consider this field required if identity is NIF or NIE
			if ($identity_type !== 'nif' && $identity_type !== 'nie') {
				return false; // Field is hidden/not required for other identity types
			}
		}

		// If field has no parent dependency, it's always visible
		if (empty($field['parent']) || $field['parent'] === 'this') {
			return true;
		}

		$parent_field_id = $field['parent'];
		$parent_option = !empty($field['parent_option']) ? $field['parent_option'] : '';

		// Get parent field's current value
		$parent_value = get_user_meta($user_id, $parent_field_id, true);

		// Find parent field configuration
		$parent_field_config = null;
		foreach ($all_fields as $pf) {
			if ($pf['id'] === $parent_field_id) {
				$parent_field_config = $pf;
				break;
			}
		}

		// If parent field itself is hidden, child is also hidden (recursive check)
		if ($parent_field_config && !$this->userspn_is_field_visible($parent_field_config, $all_fields, $user_id)) {
			return false;
		}

		// Check if parent value matches the required option for this field to be visible
		if (!empty($parent_option)) {
			// For checkboxes, parent_option is 'on'
			if ($parent_option === 'on') {
				return ($parent_value === 'on' || $parent_value === '1' || $parent_value === 1 || $parent_value === true);
			} else {
				// For other fields, exact match
				return ($parent_value === $parent_option);
			}
		}

		return true;
	}

  	public function userspn_body_classes($classes) {
		$classes[] = 'userspn-body';

		if (!is_user_logged_in()) {
			$classes[] = 'userspn-body-unlogged';
		}else{
		$classes[] = 'userspn-body-logged-in';

		$user = new WP_User(get_current_user_id());
		foreach ($user->roles as $role) {
			$classes[] = 'userspn-body-' . $role;
		}
		}

	  return $classes;
  }
}
