<?php
/**
 * Settings for NH Merchant Feed.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class NH_MF_Settings {

	/**
	 * @return array<string,mixed>
	 */
	public static function defaults() {
		return array(
			'enabled'                   => 1,
			'cron_hour'                 => 2,
			'include_out_of_stock'      => 0,
			'include_variations'        => 1,
			'brand_fallback'            => 'Norhage',
			'google_product_category'   => '',
			'shipping_price'            => '',
			'shipping_country'          => '',
			'batch_size'                => 100,
		);
	}

	/**
	 * @return array<string,mixed>
	 */
	public static function get() {
		$saved = get_option( NH_MF_OPT, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return array_merge( self::defaults(), $saved );
	}

	/**
	 * @param mixed $input Raw.
	 * @return array<string,mixed>
	 */
	public static function sanitize( $input ) {
		$out = self::defaults();
		if ( ! is_array( $input ) ) {
			return $out;
		}

		$out['enabled']              = empty( $input['enabled'] ) ? 0 : 1;
		$out['include_out_of_stock'] = empty( $input['include_out_of_stock'] ) ? 0 : 1;
		$out['include_variations']   = empty( $input['include_variations'] ) ? 0 : 1;

		$hour = isset( $input['cron_hour'] ) ? (int) $input['cron_hour'] : 2;
		$out['cron_hour'] = max( 0, min( 23, $hour ) );

		$out['brand_fallback'] = isset( $input['brand_fallback'] )
			? sanitize_text_field( $input['brand_fallback'] )
			: 'Norhage';

		$gpc = isset( $input['google_product_category'] ) ? trim( (string) $input['google_product_category'] ) : '';
		$out['google_product_category'] = preg_match( '/^\d+$/', $gpc ) ? $gpc : sanitize_text_field( $gpc );

		$ship = isset( $input['shipping_price'] ) ? trim( (string) $input['shipping_price'] ) : '';
		$out['shipping_price'] = ( $ship !== '' && is_numeric( $ship ) ) ? wc_format_decimal( $ship, 2 ) : '';

		$country = isset( $input['shipping_country'] ) ? strtoupper( sanitize_text_field( $input['shipping_country'] ) ) : '';
		$out['shipping_country'] = preg_match( '/^[A-Z]{2}$/', $country ) ? $country : '';

		$batch = isset( $input['batch_size'] ) ? (int) $input['batch_size'] : 100;
		$out['batch_size'] = max( 20, min( 500, $batch ) );

		return $out;
	}

	/**
	 * Target country for this shop (ISO 3166-1 alpha-2).
	 *
	 * @param array<string,mixed> $settings Settings.
	 * @return string
	 */
	public static function target_country( array $settings ) {
		if ( ! empty( $settings['shipping_country'] ) ) {
			return (string) $settings['shipping_country'];
		}
		if ( function_exists( 'nh_seo_current_shop' ) ) {
			$shop = nh_seo_current_shop();
			if ( is_array( $shop ) && ! empty( $shop['country'] ) ) {
				return (string) $shop['country'];
			}
		}
		$base = function_exists( 'wc_get_base_location' ) ? wc_get_base_location() : array();
		if ( ! empty( $base['country'] ) ) {
			return (string) $base['country'];
		}
		return 'DE';
	}

	/**
	 * Absolute path to the generated XML file.
	 *
	 * @return string
	 */
	public static function feed_filepath() {
		$uploads = wp_upload_dir();
		$dir     = trailingslashit( $uploads['basedir'] ) . 'nh-merchant-feed';
		return $dir . '/google-merchant.xml';
	}

	/**
	 * Public URL for the feed file in uploads (fallback).
	 *
	 * @return string
	 */
	public static function feed_file_url() {
		$uploads = wp_upload_dir();
		return trailingslashit( $uploads['baseurl'] ) . 'nh-merchant-feed/google-merchant.xml';
	}

	/**
	 * Pretty feed URL for Merchant Center.
	 *
	 * @return string
	 */
	public static function feed_public_url() {
		return home_url( '/google-merchant-feed.xml' );
	}
}
