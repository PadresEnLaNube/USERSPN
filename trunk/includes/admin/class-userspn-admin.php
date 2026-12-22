<?php
if (!defined('ABSPATH')) {
    exit;
}
/**
 * The admin-specific functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to enqueue the admin-specific stylesheet and JavaScript.
 *
 * @link       padresenlanube.com/
 * @since      1.0.0
 * @package    USERSPN
 * @subpackage USERSPN/admin
 * @author     Padres en la Nube <info@padresenlanube.com>
 */
class USERSPN_Admin {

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
	 * @param      string    $plugin_name       The name of this plugin.
	 * @param      string    $version    The version of this plugin.
	 */
	public function __construct($plugin_name, $version) {
		$this->plugin_name = $plugin_name;
		$this->version = $version;
	}

	/**
	 * Register the stylesheets for the admin area.
	 *
	 * @since    1.0.0
	 */
	public function userspn_enqueue_styles($hook_suffix = '') {
		if (!USERSPN_Common::userspn_is_own_admin_screen(is_string($hook_suffix) ? $hook_suffix : '')) {
			return;
		}
		wp_enqueue_style($this->plugin_name . '-admin', USERSPN_URL . 'assets/css/admin/userspn-admin.css', [], ( defined( 'USERSPN_DIR' ) && file_exists( USERSPN_DIR . 'assets/css/admin/userspn-admin.css' ) ? filemtime( USERSPN_DIR . 'assets/css/admin/userspn-admin.css' ) : ( $this->version ) ), 'all');
	}

	/**
	 * Register the JavaScript for the admin area.
	 *
	 * @since    1.0.0
	 */
	public function userspn_enqueue_scripts($hook_suffix = '') {
		if (!USERSPN_Common::userspn_is_own_admin_screen(is_string($hook_suffix) ? $hook_suffix : '')) {
			return;
		}
		$screen = get_current_screen();
		if ($screen && $screen->id === 'toplevel_page_userspn_options') {
			wp_enqueue_media();
		}
		wp_enqueue_script('jquery-ui-draggable');
		wp_enqueue_script($this->plugin_name . '-admin', USERSPN_URL . 'assets/js/admin/userspn-admin.js', ['jquery', 'jquery-ui-draggable'], $this->version, false);

		// Enqueue tutorial assets if on settings page
		$screen = get_current_screen();
		if ($screen && $screen->id === 'toplevel_page_userspn_options') {
			USERSPN_Tutorial::enqueue_assets();
		}
	}
}
