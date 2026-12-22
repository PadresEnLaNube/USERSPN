<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * The public-facing functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to enqueue the public-facing stylesheet and JavaScript.
 *
 * @link       padresenlanube.com/
 * @since      1.0.0
 * @package    USERSPN
 * @subpackage USERSPN/public
 * @author     Padres en la Nube <info@padresenlanube.com>
 */
class USERSPN_Public {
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
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 * @param      string    $plugin_name       The name of the plugin.
	 * @param      string    $version    The version of this plugin.
	 */
	public function __construct($plugin_name, $version) {
		$this->plugin_name = $plugin_name;
		$this->version = $version;
	}

	/**
	 * Register the stylesheets for the public-facing side of the site.
	 *
	 * @since    1.0.0
	 */
	public function userspn_enqueue_styles() {
		if (class_exists('USERSPN_Common') && !USERSPN_Common::userspn_frontend_assets_needed()) {
			return;
		}
		wp_enqueue_style($this->plugin_name . '-public', USERSPN_URL . 'assets/css/public/userspn-public.css', [], $this->version, 'all');
		if (self::userspn_hide_woocommerce_account_icon()) {
			// Classic themes / menu links fallback: the WooCommerce
			// customer-account block itself is removed server-side in
			// userspn_add_profile_icon_to_navigation_block().
			wp_add_inline_style($this->plugin_name . '-public', 'header .wp-block-woocommerce-customer-account,header .wc-block-customer-account,.site-header .wp-block-woocommerce-customer-account,.storefront-handheld-footer-bar .my-account,header li:has(> a[href*="/my-account"]),header li:has(> a[href*="/mi-cuenta"]),nav li:has(> a[href*="/my-account"]),nav li:has(> a[href*="/mi-cuenta"]){display:none!important}');
		}
	}

	/**
	 * Whether the WooCommerce My Account icon should be hidden because
	 * the UsersPN profile icon already lives in the navigation menu.
	 */
	public static function userspn_hide_woocommerce_account_icon() {
		return get_option('userspn_bubble_position_type', 'default') === 'menu'
			&& get_option('userspn_hide_woocommerce_account_icon') === 'on';
	}

	/**
	 * Expose the profile-icon placement settings to the REST API
	 * (administrators only, via the core settings endpoint capability).
	 */
	public function userspn_register_profile_icon_settings() {
		register_setting('userspn', 'userspn_bubble_position_type', [
			'type' => 'string',
			'default' => 'default',
			'sanitize_callback' => function ($value) {
				return in_array($value, ['default', 'menu', 'custom'], true) ? $value : 'default';
			},
			'show_in_rest' => true,
		]);
		register_setting('userspn', 'userspn_menu_profile_icon_location', [
			'type' => 'string',
			'default' => '',
			'sanitize_callback' => 'sanitize_text_field',
			'show_in_rest' => true,
		]);
		register_setting('userspn', 'userspn_hide_woocommerce_account_icon', [
			'type' => 'string',
			'default' => '',
			'sanitize_callback' => function ($value) {
				return $value === 'on' ? 'on' : '';
			},
			'show_in_rest' => true,
		]);
	}

	/**
	 * Register the JavaScript for the public-facing side of the site.
	 *
	 * @since    1.0.0
	 */
	public function userspn_enqueue_scripts() {
		if (class_exists('USERSPN_Common') && !USERSPN_Common::userspn_frontend_assets_needed()) {
			return;
		}
		wp_enqueue_script($this->plugin_name . '-public', USERSPN_URL . 'assets/js/public/userspn-public.js', ['jquery'], $this->version, false);
		
		// Enqueue profile menu script if feature is enabled
		if (get_option('userspn_bubble_position_type', 'default') === 'menu') {
			wp_enqueue_script('userspn-profile-menu', USERSPN_URL . 'assets/js/userspn-profile-menu.js', ['jquery'], $this->version, true);
			
			// Determine redirect settings
			$redirect_to_page = false;
			$redirect_url = '';
			if (!is_user_logged_in() && get_option('userspn_profile_redirect_page') === 'on') {
				$redirect_page_id = get_option('userspn_profile_redirect_page_id');
				if (!empty($redirect_page_id)) {
					$permalink = get_permalink($redirect_page_id);
					if ($permalink) {
						$redirect_to_page = true;
						$redirect_url = $permalink;
					}
				}
			}

			// Pass data to JavaScript
			wp_localize_script('userspn-profile-menu', 'userspnProfileMenu', [
				'enabled' => true,
				'selectedMenu' => get_option('userspn_menu_profile_icon_location'),
				'redirectToPage' => $redirect_to_page,
				'redirectUrl' => $redirect_url,
				// Since 1.1.126: let the menu script know the visitor state
				// so it can render a login bubble for guests when there is
				// no profile trigger on the page to clone.
				'isLoggedIn' => is_user_logged_in(),
				'loginTitle' => __('Your profile', 'userspn'),
				'loginAriaLabel' => __('Your profile link button', 'userspn'),
			]);
			
		}
	}

	/**
	 * Enqueue email code login scripts
	 *
	 * @since    1.1.31
	 */
	public function userspn_enqueue_email_code_login_scripts() {
		if (class_exists('USERSPN_Common') && !USERSPN_Common::userspn_frontend_assets_needed()) {
			return;
		}
		wp_enqueue_script(
			$this->plugin_name . '-email-code-login',
			USERSPN_URL . 'assets/js/userspn-email-code-login.js',
			array('jquery'),
			$this->version,
			false
		);
	}

	/**
	 * Enqueue social login scripts
	 *
	 * @since    1.1.33
	 */
	public function userspn_enqueue_social_login_scripts() {
		if (class_exists('USERSPN_Common') && !USERSPN_Common::userspn_frontend_assets_needed()) {
			return;
		}
		wp_enqueue_script(
			$this->plugin_name . '-social-login',
			USERSPN_URL . 'assets/js/userspn-social-login.js',
			array('jquery'),
			$this->version,
			false
		);

		$custom_classes = [];
		$providers = [
			'google' => 'userspn_google_custom_class',
			'facebook' => 'userspn_facebook_custom_class',
			'x' => 'userspn_x_custom_class',
			'github' => 'userspn_github_custom_class',
			'apple' => 'userspn_apple_custom_class',
		];
		foreach ($providers as $provider => $option_key) {
			$class = get_option($option_key);
			if (!empty($class)) {
				$custom_classes[$provider] = sanitize_html_class($class);
			}
		}
		if (!empty($custom_classes)) {
			wp_localize_script(
				$this->plugin_name . '-social-login',
				'userspn_social_custom_classes',
				$custom_classes
			);
		}
	}

	/**
	 * Enqueue passkeys scripts
	 *
	 * @since    1.1.61
	 */
	public function userspn_enqueue_passkeys_scripts() {
		if (class_exists('USERSPN_Common') && !USERSPN_Common::userspn_frontend_assets_needed()) {
			return;
		}
		wp_enqueue_script(
			$this->plugin_name . '-passkeys',
			USERSPN_URL . 'assets/js/userspn-passkeys.js',
			array('jquery'),
			$this->version,
			true
		);

		wp_localize_script($this->plugin_name . '-passkeys', 'userspnPasskeys', [
			'ajaxUrl' => admin_url('admin-ajax.php'),
			'nonce' => wp_create_nonce('userspn-nonce'),
			'i18n' => [
				'not_supported' => __('Passkeys are not supported in this browser.', 'userspn'),
				'device_name_prompt' => __('Enter a name for this passkey (e.g., "My MacBook"):', 'userspn'),
				'registering' => __('Registering...', 'userspn'),
				'register' => __('Add Passkey', 'userspn'),
				'registered' => __('Passkey registered successfully!', 'userspn'),
				'confirm_delete' => __('Delete this passkey?', 'userspn'),
			],
		]);
	}

	/**
	 * Add profile icon container to navigation menu
	 *
	 * On block themes the container is injected server-side by
	 * userspn_add_profile_icon_to_navigation_block(). On classic
	 * themes it used to be created only by JavaScript, whose classic
	 * branch cannot find Astra-style menus (a <ul> with classes like
	 * "main-header-menu ast-nav-menu", with no .menu/.nav-menu
	 * ancestor inside the header), so on those themes the container
	 * never existed and guests never got the menu bubble. Since
	 * 1.1.130 the container is also added server-side on classic
	 * themes, but only to the menu chosen in the "Select menu
	 * location" setting (userspn_menu_profile_icon_location): the
	 * stored value is a theme location slug on classic themes (or a
	 * menu term id when it was saved under a block theme), and only
	 * an exact match on $args->theme_location or on the menu term id
	 * counts. With an empty, "default" or otherwise ambiguous value
	 * nothing is added and the JavaScript fallback still applies.
	 * The script never duplicates the container: its
	 * addContainerToMenu() returns early when the container already
	 * exists, and it only fills it.
	 *
	 * @since    1.0.0
	 */
	public function userspn_add_profile_icon_to_menu($items, $args) {
		static $userspn_container_added = false;

		if ($userspn_container_added) {
			return $items;
		}

		// Only when the bubble position is "In menu"
		if (get_option('userspn_bubble_position_type', 'default') !== 'menu') {
			return $items;
		}

		$userspn_location = get_option('userspn_menu_profile_icon_location');
		if (!is_string($userspn_location) || $userspn_location === '' || $userspn_location === 'default') {
			return $items;
		}

		$userspn_matches = false;
		if (!empty($args->theme_location) && $args->theme_location === $userspn_location) {
			$userspn_matches = true;
		} elseif (is_numeric($userspn_location) && !empty($args->menu) && is_object($args->menu) && isset($args->menu->term_id) && (int) $args->menu->term_id === (int) $userspn_location) {
			$userspn_matches = true;
		}

		if (!$userspn_matches) {
			return $items;
		}

		$userspn_container_added = true;

		return $items . $this->get_profile_container_html();
	}

	/**
	 * Add profile icon container to navigation block (for block themes)
	 * Injects the container server-side so JavaScript can copy the profile button into it.
	 *
	 * @since    1.0.0
	 */
	public function userspn_add_profile_icon_to_navigation_block($block_content, $block) {
		static $already_added = false;

		// Only the UsersPN profile icon in the navigation bar: drop the
		// WooCommerce customer-account (My Account) icon block entirely.
		if (isset($block['blockName']) && $block['blockName'] === 'woocommerce/customer-account' && self::userspn_hide_woocommerce_account_icon()) {
			return '';
		}

		// Only process the first navigation block
		if ($already_added) {
			return $block_content;
		}

		// Only process navigation blocks
		if (!isset($block['blockName']) || $block['blockName'] !== 'core/navigation') {
			return $block_content;
		}

		// Check if the feature is enabled
		if (get_option('userspn_bubble_position_type', 'default') !== 'menu') {
			return $block_content;
		}

		$already_added = true;

		// Find the last </ul> before </nav> to inject the container as the last navigation item
		$nav_close_pos = strrpos($block_content, '</nav>');
		if ($nav_close_pos === false) {
			return $block_content;
		}

		$before_nav = substr($block_content, 0, $nav_close_pos);
		$last_ul_pos = strrpos($before_nav, '</ul>');

		if ($last_ul_pos !== false) {
			// Navigation uses <ul>/<li> structure - insert <li> before closing </ul>
			$container = '<li class="wp-block-navigation-item menu-item userspn-profile-container" id="userspn-profile-menu-container"></li>';
			$block_content = substr_replace($block_content, $container, $last_ul_pos, 0);
		}

		return $block_content;
	}

	/**
	 * Get profile container HTML (where existing profile element will be moved)
	 *
	 * @return string
	 */
	private function get_profile_container_html() {
		$profile_container_html = '<li class="menu-item userspn-profile-container" id="userspn-profile-menu-container">';
		$profile_container_html .= '</li>';

		return $profile_container_html;
	}
}