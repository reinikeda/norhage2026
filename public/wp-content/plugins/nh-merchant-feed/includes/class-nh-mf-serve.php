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
		add_action( 'init', array( __CLASS__, 'maybe_flush_rewrites' ), 99 );
	}

	/**
	 * Activation helper.
	 */
	public static function activate() {
		self::add_rewrite();
		flush_rewrite_rules();
		update_option( 'nh_mf_rewrite_ver', NH_MF_VERSION, false );
	}

	/**
	 * Register rewrite.
	 */
	public static function add_rewrite() {
		add_rewrite_rule( '^google-merchant-feed\.xml$', 'index.php?nh_merchant_feed=1', 'top' );
		add_rewrite_rule( '^google-product-reviews-feed\.xml$', 'index.php?nh_merchant_reviews=1', 'top' );
	}

	/**
	 * Flush once after plugin updates that add rewrite rules.
	 */
	public static function maybe_flush_rewrites() {
		$stored = (string) get_option( 'nh_mf_rewrite_ver', '' );
		if ( $stored === NH_MF_VERSION ) {
			return;
		}
		self::add_rewrite();
		flush_rewrite_rules( false );
		update_option( 'nh_mf_rewrite_ver', NH_MF_VERSION, false );
	}

	/**
	 * @param string[] $vars Vars.
	 * @return string[]
	 */
	public static function query_vars( $vars ) {
		$vars[] = 'nh_merchant_feed';
		$vars[] = 'nh_merchant_reviews';
		return $vars;
	}

	/**
	 * Stream the XML file.
	 */
	public static function maybe_serve() {
		if ( get_query_var( 'nh_merchant_reviews' ) ) {
			self::stream_file(
				NH_MF_Settings::reviews_filepath(),
				! empty( NH_MF_Settings::get()['reviews_enabled'] )
			);
			return;
		}

		if ( ! get_query_var( 'nh_merchant_feed' ) ) {
			return;
		}

		self::stream_file(
			NH_MF_Settings::feed_filepath(),
			! empty( NH_MF_Settings::get()['enabled'] )
		);
	}

	/**
	 * @param string $path    Absolute file path.
	 * @param bool   $enabled Whether this feed is enabled.
	 */
	private static function stream_file( $path, $enabled ) {
		if ( ! $enabled || ! file_exists( $path ) ) {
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
