<?php
/**
 * USERSPN Custom Selector.
 *
 * A custom select plugin with multiple selection and search capabilities.
 *
 * @link       padresenlanube.com/
 * @since      1.0.0
 * @package    USERSPN
 * @subpackage USERSPN/includes
 * @author     Padres en la Nube <info@padresenlanube.com>
 */

if (!defined('ABSPATH')) {
    exit;
}

class USERSPN_Selector {
    private static $instance = null;

    public static function instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_scripts'));
    }

    public function enqueue_scripts($hook_suffix = '') {
        // Front end: follow the conditional enqueue decision.
        // Admin: only on UsersPN screens.
        if (is_admin()) {
            if (!class_exists('USERSPN_Common') || !USERSPN_Common::userspn_is_own_admin_screen(is_string($hook_suffix) ? $hook_suffix : '')) {
                return;
            }
        } elseif (class_exists('USERSPN_Common') && !USERSPN_Common::userspn_frontend_assets_needed()) {
            return;
        }

        wp_enqueue_style(
            'userspn-selector',
            ( defined( 'USERSPN_URL' ) ? USERSPN_URL : plugin_dir_url( __FILE__ ) ) . 'assets/css/userspn-selector.css',
            array(),
            ( defined( 'USERSPN_DIR' ) && file_exists( USERSPN_DIR . 'assets/css/userspn-selector.css' ) ? filemtime( USERSPN_DIR . 'assets/css/userspn-selector.css' ) : ( '1.0.0' ) )
        );

        wp_enqueue_script(
            'userspn-selector',
            ( defined( 'USERSPN_URL' ) ? USERSPN_URL : plugin_dir_url( __FILE__ ) ) . 'assets/js/userspn-selector.js',
            array('jquery'),
            ( defined( 'USERSPN_DIR' ) && file_exists( USERSPN_DIR . 'assets/js/userspn-selector.js' ) ? filemtime( USERSPN_DIR . 'assets/js/userspn-selector.js' ) : ( '1.0.0' ) ),
            true
        );

        wp_localize_script('userspn-selector', 'USERSPN_Selector', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('userspn-selector-nonce')
        ));
    }
}