<?php
/**
 * Plugin Name: NH Merchant Feed
 * Description: Nightly Google Merchant Center product feed plus optional 5-star product reviews XML for each Norhage shop.
 * Version: 1.1.0
 * Author: Daiva Reinike
 * Requires Plugins: woocommerce
 * Text Domain: nh-merchant-feed
 * Domain Path: /languages
 * License: GPLv2 or later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'NH_MF_VERSION', '1.1.0' );
define( 'NH_MF_PATH', plugin_dir_path( __FILE__ ) );
define( 'NH_MF_URL', plugin_dir_url( __FILE__ ) );
define( 'NH_MF_OPT', 'nh_merchant_feed_settings' );
define( 'NH_MF_STATUS_OPT', 'nh_merchant_feed_status' );
define( 'NH_MF_REVIEWS_STATUS_OPT', 'nh_merchant_reviews_status' );
define( 'NH_MF_CRON_HOOK', 'nh_mf_generate_feed' );

require_once NH_MF_PATH . 'includes/class-nh-mf-settings.php';
require_once NH_MF_PATH . 'includes/class-nh-mf-builder.php';
require_once NH_MF_PATH . 'includes/class-nh-mf-reviews-builder.php';
require_once NH_MF_PATH . 'includes/class-nh-mf-cron.php';
require_once NH_MF_PATH . 'includes/class-nh-mf-serve.php';
require_once NH_MF_PATH . 'includes/class-nh-mf-admin.php';

/**
 * Load translations.
 */
function nh_mf_load_textdomain() {
	load_plugin_textdomain(
		'nh-merchant-feed',
		false,
		dirname( plugin_basename( __FILE__ ) ) . '/languages'
	);
}
add_action( 'plugins_loaded', 'nh_mf_load_textdomain' );

register_activation_hook(
	__FILE__,
	static function () {
		if ( null === get_option( NH_MF_OPT, null ) ) {
			update_option( NH_MF_OPT, NH_MF_Settings::defaults() );
		}
		NH_MF_Cron::schedule();
		NH_MF_Serve::activate();
	}
);

register_deactivation_hook(
	__FILE__,
	static function () {
		NH_MF_Cron::unschedule();
		flush_rewrite_rules();
	}
);

add_action(
	'plugins_loaded',
	static function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		NH_MF_Admin::init();
		NH_MF_Cron::init();
		NH_MF_Serve::init();
	}
);
