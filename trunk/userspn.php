<?php

/**
 * The plugin bootstrap file
 *
 * This file is read by WordPress to generate the plugin information in the plugin admin area. This file also includes all of the dependencies used by the plugin, registers the activation and deactivation functions, and defines a function that starts the plugin.
 *
 * @link              padresenlanube.com/
 * @since             1.0.0
 * @package           USERSPN
 *
 * @wordpress-plugin
 * Plugin Name:       UsersPN – Login, Registration & 2FA
 * Plugin URI:        https://padresenlanube.com/plugins/userspn/
 * Description:       Login and registration for WordPress: social login (Google, Meta, X, GitHub, Apple), two-factor authentication, passkeys, sequential login, custom forms with field sections, role-based content restriction, paid memberships with Stripe, registration approval, invitation links, AI abilities and full session control.
 * Version:           1.1.143
 * Requires at least: 5.9.0
 * Requires PHP:      7.2
 * Author:            Padres en la Nube
 * Author URI:        https://padresenlanube.com/
 * License:           GPL-2.0+
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain:       userspn
 * Domain Path:       /languages
 */

// If this file is called directly, abort.
if (!defined('WPINC')) {
	die;
}

/**
 * Currently plugin version.
 * Start at version 1.0.0 and use SemVer - https://semver.org
 * Rename this for your plugin and update it as you release new versions.
 */
define('USERSPN_VERSION', '1.1.143');
define('USERSPN_DIR', plugin_dir_path(__FILE__));
define('USERSPN_URL', plugin_dir_url(__FILE__));

/**
 * Plugin KSES allowed HTML elements and attributes
 */
define('USERSPN_KSES', [
	// Basic text elements
	'p' => ['id' => [], 'class' => []],
	// 'title' on span since 1.1.130: the field editor list reaches the
	// settings screen through the wp_kses(..., USERSPN_KSES) pass of the
	// 'html' field, and the drag handle of each field is a span whose
	// tooltip lives in its title; without it the tooltip was stripped.
	'span' => ['id' => [], 'class' => [], 'title' => []],
	'small' => ['id' => [], 'class' => []],
	'em' => [],
	'strong' => [],
	'br' => [],

	// Headings
	'h1' => ['id' => [], 'class' => []],
	'h2' => ['id' => [], 'class' => []],
	'h3' => ['id' => [], 'class' => []],
	'h4' => ['id' => [], 'class' => []],
	'h5' => ['id' => [], 'class' => []],
	'h6' => ['id' => [], 'class' => []],

	// Lists
	'ul' => ['id' => [], 'class' => []],
	'ol' => ['id' => [], 'class' => []],
	'li' => ['id' => [], 'class' => []],

	// Links and media
	'a' => [
		'id' => [],
		'class' => [],
		'href' => [],
		'title' => [],
		'target' => [],
		'data-userspn-meta' => [],
		'data-userspn-popup-id' => [],
		'data-userspn-post-id' => []
	],
	'img' => [
		'id' => [],
		'class' => [],
		'src' => [],
		'alt' => [],
		'title' => []
	],
	'i' => ['id' => [], 'class' => [], 'title' => []],

	// Forms and inputs
	'form' => [
		'id' => [],
		'class' => [],
		'action' => [],
		'method' => []
	],
	'input' => [
		'name' => [],
		'id' => [],
		'class' => [],
		'type' => [],
		'checked' => [],
		'multiple' => [],
		'disabled' => [],
		'value' => [],
		'placeholder' => [],
		'data-userspn-parent' => [],
		'data-userspn-parent-option' => [],
		'data-userspn-type' => [],
		'data-userspn-subtype' => [],
		'data-userspn-user-id' => [],
		'data-userspn-post-id' => []
	],
	'button' => [
		'type' => [],
		'name' => [],
		'id' => [],
		'class' => [],
		'disabled' => [],
		'aria-label' => [],
		'tabindex' => [],
		'title' => [],
		'data-userspn-action' => []
	],
	'select' => [
		'name' => [],
		'id' => [],
		'class' => [],
		'type' => [],
		'checked' => [],
		'multiple' => [],
		'disabled' => [],
		'value' => [],
		'placeholder' => [],
		'data-placeholder' => [],
		'data-userspn-parent' => [],
		'data-userspn-parent-option' => []
	],
	'option' => [
		'name' => [],
		'id' => [],
		'class' => [],
		'disabled' => [],
		'selected' => [],
		'value' => [],
		'placeholder' => []
	],
	'textarea' => [
		'name' => [],
		'id' => [],
		'class' => [],
		'type' => [],
		'multiple' => [],
		'disabled' => [],
		'value' => [],
		'placeholder' => [],
		'data-userspn-parent' => [],
		'data-userspn-parent-option' => []
	],
	'label' => [
		'id' => [],
		'class' => [],
		'for' => []
	],

	// Container elements
	'div' => [
		'id' => [],
		'class' => [],
		'data-userspn-section-id' => [],
		'data-userspn-form-type' => [],
		'data-userspn-meta' => [],
		'data-userspn-input-id' => [],
		'data-userspn-input-type' => []
	]
]);

/**
 * The code that runs during plugin activation.
 * This action is documented in includes/class-userspn-activator.php
 */
function userspn_activate()
{
	require_once plugin_dir_path(__FILE__) . 'includes/class-userspn-activator.php';
	USERSPN_Activator::userspn_activate();
}
register_activation_hook(__FILE__, 'userspn_activate');

/**
 * The code that runs during plugin deactivation.
 * This action is documented in includes/class-userspn-deactivator.php
 */
function userspn_deactivate()
{
	require_once plugin_dir_path(__FILE__) . 'includes/class-userspn-deactivator.php';
	USERSPN_Deactivator::userspn_deactivate();
}
register_deactivation_hook(__FILE__, 'userspn_deactivate');

/**
 * The core plugin class that is used to define internationalization, admin-specific hooks, and public-facing site hooks.
 */
require plugin_dir_path(__FILE__) . 'includes/class-userspn.php';

/**
 * Begins execution of the plugin.
 *
 * Since everything within the plugin is registered via hooks, then kicking off the plugin from this point in the file does not affect the page life cycle.
 *
 * @since    1.0.0
 */
function userspn_run()
{
	$plugin = new USERSPN();
	$plugin->userspn_run();
}

// Initialize the plugin on init hook instead of plugins_loaded to ensure WooCommerce functions are available
// Register the AI layer at plugin load: this plugin boots on init 0,
// after wp_abilities_api_init has already fired, so hooking the
// Abilities API from the constructor would miss it entirely.
require_once plugin_dir_path(__FILE__) . 'includes/class-userspn-ai.php';
$userspn_ai_early = new USERSPN_AI();
$userspn_ai_early->register_hooks();
unset($userspn_ai_early);

add_action('init', 'userspn_run', 0);

/**
 * Hide developer-only admin links (devtools / OpenSpecs / API reference)
 * in production. They make no sense for site administrators and should
 * not ship visible; with WP_DEBUG enabled they stay available for
 * development. Defensive: matches by slug/title, so it also covers
 * menus registered by newer/older builds of this plugin.
 */
if (!function_exists('userspn_hide_dev_admin_links')) {
    function userspn_hide_dev_admin_links() {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            return;
        }
        global $submenu;
        if (!is_array($submenu)) {
            return;
        }
        $needles = array('openspecs', 'open-specs', 'devtools', 'api-reference', 'api reference');
        foreach ($submenu as $parent => $items) {
            if (!is_array($items)) {
                continue;
            }
            foreach ($items as $item) {
                $title = isset($item[0]) ? wp_strip_all_tags((string) $item[0]) : '';
                $slug = isset($item[2]) ? (string) $item[2] : '';
                $haystack = strtolower($title . ' ' . $slug);
                foreach ($needles as $needle) {
                    if (false !== strpos($haystack, $needle)) {
                        remove_submenu_page($parent, $slug);
                        break;
                    }
                }
            }
        }
    }
    add_action('admin_menu', 'userspn_hide_dev_admin_links', 999);

    function userspn_hide_dev_plugin_links($links) {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            return $links;
        }
        $needles = array('openspecs', 'open-specs', 'devtools', 'api-reference', 'api reference');
        foreach ((array) $links as $key => $link) {
            $haystack = strtolower((string) $key . ' ' . (string) $link);
            foreach ($needles as $needle) {
                if (false !== strpos($haystack, $needle)) {
                    unset($links[$key]);
                    break;
                }
            }
        }
        return $links;
    }
    add_filter('plugin_action_links_' . plugin_basename(__FILE__), 'userspn_hide_dev_plugin_links');
    add_filter('plugin_row_meta', function ($links, $file) {
        if (plugin_basename(__FILE__) !== $file) {
            return $links;
        }
        return userspn_hide_dev_plugin_links($links);
    }, 10, 2);
}
