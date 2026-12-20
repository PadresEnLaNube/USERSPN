<?php
if (!defined('ABSPATH')) {
    exit;
}
/**
 * Load the plugin templates.
 *
 * Loads the plugin template files getting them from the templates folders inside common, public or admin, depending on access requirements.
 *
 * @link       padresenlanube.com/
 * @since      1.0.0
 * @package    USERSPN
 * @subpackage USERSPN/includes
 * @author     Padres en la Nube <info@padresenlanube.com>
 */
class USERSPN_Templates {
	/**
	 * Load the plugin templates.
	 *
	 * @since    1.0.0
	 */
	public function load_plugin_templates() {
		// Front end: when the conditional enqueue decided the assets
		// are not needed on this page, do not print the (hidden)
		// profile popup / newsletter / bot-analysis markup either:
		// without the CSS it would be visible and inert. The late
		// enqueue safety net flips the decision before wp_footer
		// whenever a UsersPN shortcode/block is rendered, so those
		// pages still get the popup markup. Admin is unchanged.
		if (!is_admin() && class_exists('USERSPN_Common') && !USERSPN_Common::userspn_frontend_assets_needed()) {
			return;
		}

		require_once USERSPN_DIR . 'templates/userspn-footer.php';
		require_once USERSPN_DIR . 'templates/userspn-popups.php';
		
		// Load bot analysis popup
		require_once USERSPN_DIR . 'templates/userspn-bot-analysis-popup.php';
	}
}