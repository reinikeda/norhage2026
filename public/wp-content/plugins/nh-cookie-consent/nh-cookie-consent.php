<?php
/**
 * Plugin Name: NH Cookie Consent
 * Description: Lightweight cookie banner with Google Consent Mode v2 defaults/updates and GTM-friendly dataLayer signals. Replaces Complianz for multi-site GTM setups.
 * Version: 1.0.5
 * Author: Daiva Reinike
 * Text Domain: nh-cookie-consent
 * Domain Path: /languages
 * License: GPLv2 or later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'NH_CC_VERSION', '1.0.5' );
define( 'NH_CC_PATH', plugin_dir_path( __FILE__ ) );
define( 'NH_CC_URL', plugin_dir_url( __FILE__ ) );
define( 'NH_CC_OPT', 'nh_cookie_consent_settings' );
define( 'NH_CC_COOKIE', 'nh_cc' );

require_once NH_CC_PATH . 'includes/class-nh-cc-settings.php';
require_once NH_CC_PATH . 'includes/class-nh-cc-consent.php';
require_once NH_CC_PATH . 'includes/class-nh-cc-admin.php';
require_once NH_CC_PATH . 'includes/class-nh-cc-front.php';

/**
 * Load translations.
 */
function nh_cc_load_textdomain() {
	load_plugin_textdomain(
		'nh-cookie-consent',
		false,
		dirname( plugin_basename( __FILE__ ) ) . '/languages'
	);
}
add_action( 'plugins_loaded', 'nh_cc_load_textdomain' );

register_activation_hook(
	__FILE__,
	static function () {
		$current = get_option( NH_CC_OPT, null );
		if ( null === $current ) {
			update_option( NH_CC_OPT, NH_CC_Settings::defaults() );
		}
	}
);

add_action(
	'plugins_loaded',
	static function () {
		NH_CC_Admin::init();
		NH_CC_Front::init();
	}
);
