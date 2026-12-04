<?php
/**
 * Public feed URL rewrite → stream generated XML.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class NH_MF_Serve {

	/**
	 * Wire hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'add_rewrite' ) );
		add_filter( 'query_vars', array( __CLASS__, 'query_vars' ) );
		add_action( 'template_redirect', array( __CLASS__, 'maybe_serve' ), 0 );
	}

	/**
	 * Activation helper.
	 */
	public static function activate() {
		self::add_rewrite();
		flush_rewrite_rules();
	}

	/**
	 * Register rewrite.
	 */
	public static function add_rewrite() {
		add_rewrite_rule( '^google-merchant-feed\.xml$', 'index.php?nh_merchant_feed=1', 'top' );
	}

	/**
	 * @param string[] $vars Vars.
	 * @return string[]
	 */
	public static function query_vars( $vars ) {
		$vars[] = 'nh_merchant_feed';
		return $vars;
	}

	/**
	 * Stream the XML file.
	 */
	public static function maybe_serve() {
		if ( ! get_query_var( 'nh_merchant_feed' ) ) {
			return;
		}

		$settings = NH_MF_Settings::get();
		$path     = NH_MF_Settings::feed_filepath();

		if ( empty( $settings['enabled'] ) || ! file_exists( $path ) ) {
			status_header( 404 );
			header( 'Content-Type: text/plain; charset=UTF-8' );
			echo 'Feed not available. Generate it from WooCommerce → Merchant Feed.';
			exit;
		}

		status_header( 200 );
		header( 'Content-Type: application/xml; charset=UTF-8' );
		header( 'X-Robots-Tag: noindex' );
		header( 'Cache-Control: public, max-age=3600' );
		header( 'Last-Modified: ' . gmdate( 'D, d M Y H:i:s', filemtime( $path ) ) . ' GMT' );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
		readfile( $path );
		exit;
	}
}
