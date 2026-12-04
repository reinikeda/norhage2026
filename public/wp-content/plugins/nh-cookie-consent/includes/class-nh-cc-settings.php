<?php
/**
 * Settings storage and defaults for NH Cookie Consent.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class NH_CC_Settings {

	/**
	 * English source strings for front copy (used as option defaults + gettext msgids).
	 *
	 * @return array<string,string>
	 */
	public static function english_copy() {
		return array(
			'title'             => 'We value your privacy',
			'description'       => 'We use cookies to run the shop, measure traffic, and improve ads. You can accept all, reject non-essential cookies, or choose categories.',
			'btn_accept'        => 'Accept all',
			'btn_reject'        => 'Reject all',
			'btn_customize'     => 'Customize',
			'btn_save'          => 'Save preferences',
			'btn_reopen'        => 'Cookie settings',
			'prefs_title'       => 'Cookie preferences',
			'necessary_label'   => 'Necessary',
			'necessary_desc'    => 'Required for security, checkout, cart, and core shop features. Always on.',
			'preferences_label' => 'Preferences',
			'preferences_desc'  => 'Remembers choices such as language, VAT display, and similar convenience settings.',
			'analytics_label'   => 'Analytics',
			'analytics_desc'    => 'Helps us understand how visitors use the site (for example Google Analytics via GTM).',
			'marketing_label'   => 'Marketing',
			'marketing_desc'    => 'Used for advertising measurement, remarketing, and personalized ads (Google Ads and similar tags via GTM).',
			'policy_link_label' => 'Privacy policy',
		);
	}

	/**
	 * Default option values (English copy stored so each locale can translate via .mo).
	 *
	 * @return array<string,mixed>
	 */
	public static function defaults() {
		return array_merge(
			array(
				'enabled'            => 1,
				'gtm_id'             => '',
				'inject_gtm'         => 0,
				'mode'               => 'advanced', // advanced | basic
				'update_via'         => 'gtm', // gtm | plugin — gtm required for Microsoft Consent Mode tag
				'wait_for_update'    => 500,
				'url_passthrough'    => 1,
				'ads_data_redaction' => 1,
				'cookie_expiry_days' => 182,
				'consent_revision'   => 1,
				'show_reopen_button' => 1,
				'privacy_policy_url' => '',
				'cookie_policy_url'  => '',
			),
			self::english_copy()
		);
	}

	/**
	 * Merged settings (raw option values; English when unset).
	 *
	 * @return array<string,mixed>
	 */
	public static function get() {
		$saved = get_option( NH_CC_OPT, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return array_merge( self::defaults(), $saved );
	}

	/**
	 * Front-end copy: translate English defaults; keep custom admin overrides as-is.
	 *
	 * @param string $key Copy key.
	 * @return string
	 */
	public static function copy( $key ) {
		$english = self::english_copy();
		if ( ! isset( $english[ $key ] ) ) {
			return '';
		}

		$saved_all = get_option( NH_CC_OPT, array() );
		$saved     = is_array( $saved_all ) && isset( $saved_all[ $key ] ) ? (string) $saved_all[ $key ] : '';

		if ( $saved === '' || $saved === $english[ $key ] ) {
			return __( $english[ $key ], 'nh-cookie-consent' );
		}

		return $saved;
	}

	/**
	 * All translated front copy keys.
	 *
	 * @return array<string,string>
	 */
	public static function front_copy() {
		$out = array();
		foreach ( array_keys( self::english_copy() ) as $key ) {
			$out[ $key ] = self::copy( $key );
		}
		return $out;
	}

	/**
	 * Single setting.
	 *
	 * @param string $key Setting key.
	 * @param mixed  $fallback Fallback.
	 * @return mixed
	 */
	public static function get_value( $key, $fallback = null ) {
		$all = self::get();
		if ( array_key_exists( $key, $all ) ) {
			return $all[ $key ];
		}
		return $fallback;
	}

	/**
	 * Sanitize posted settings.
	 *
	 * @param mixed $input Raw input.
	 * @return array<string,mixed>
	 */
	public static function sanitize( $input ) {
		$defaults = self::defaults();
		$out      = $defaults;

		if ( ! is_array( $input ) ) {
			return $out;
		}

		$out['enabled']            = empty( $input['enabled'] ) ? 0 : 1;
		$out['inject_gtm']         = empty( $input['inject_gtm'] ) ? 0 : 1;
		$out['url_passthrough']    = empty( $input['url_passthrough'] ) ? 0 : 1;
		$out['ads_data_redaction'] = empty( $input['ads_data_redaction'] ) ? 0 : 1;
		$out['show_reopen_button'] = empty( $input['show_reopen_button'] ) ? 0 : 1;

		$gtm = isset( $input['gtm_id'] ) ? strtoupper( sanitize_text_field( $input['gtm_id'] ) ) : '';
		$out['gtm_id'] = preg_match( '/^GTM-[A-Z0-9]+$/', $gtm ) ? $gtm : '';

		$mode = isset( $input['mode'] ) ? sanitize_key( $input['mode'] ) : 'advanced';
		$out['mode'] = in_array( $mode, array( 'advanced', 'basic' ), true ) ? $mode : 'advanced';

		$via = isset( $input['update_via'] ) ? sanitize_key( $input['update_via'] ) : 'gtm';
		$out['update_via'] = in_array( $via, array( 'gtm', 'plugin' ), true ) ? $via : 'gtm';

		$wait = isset( $input['wait_for_update'] ) ? (int) $input['wait_for_update'] : 500;
		$out['wait_for_update'] = max( 0, min( 5000, $wait ) );

		$days = isset( $input['cookie_expiry_days'] ) ? (int) $input['cookie_expiry_days'] : 182;
		$out['cookie_expiry_days'] = max( 1, min( 730, $days ) );

		$rev = isset( $input['consent_revision'] ) ? (int) $input['consent_revision'] : 1;
		$out['consent_revision'] = max( 1, $rev );

		$url_keys = array( 'privacy_policy_url', 'cookie_policy_url' );
		foreach ( $url_keys as $key ) {
			$raw = isset( $input[ $key ] ) ? trim( (string) $input[ $key ] ) : '';
			$out[ $key ] = $raw !== '' ? esc_url_raw( $raw ) : '';
		}

		$text_keys = array_keys( self::english_copy() );
		foreach ( $text_keys as $key ) {
			if ( ! isset( $input[ $key ] ) ) {
				continue;
			}
			if ( in_array( $key, array( 'description', 'necessary_desc', 'preferences_desc', 'analytics_desc', 'marketing_desc' ), true ) ) {
				$out[ $key ] = sanitize_textarea_field( $input[ $key ] );
			} else {
				$out[ $key ] = sanitize_text_field( $input[ $key ] );
			}
		}

		return $out;
	}

	/**
	 * Resolve privacy policy URL (custom or WP privacy page).
	 *
	 * @param array<string,mixed> $settings Settings.
	 * @return string
	 */
	public static function privacy_url( array $settings ) {
		if ( ! empty( $settings['privacy_policy_url'] ) ) {
			return (string) $settings['privacy_policy_url'];
		}
		$page_id = (int) get_option( 'wp_page_for_privacy_policy' );
		if ( $page_id > 0 ) {
			$url = get_permalink( $page_id );
			return $url ? (string) $url : '';
		}
		return '';
	}
}
