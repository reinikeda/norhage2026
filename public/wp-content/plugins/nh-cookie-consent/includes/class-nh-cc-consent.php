<?php
/**
 * Consent category ↔ Consent Mode v2 signal mapping.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class NH_CC_Consent {

	/**
	 * Category keys controlled by the visitor.
	 *
	 * @return string[]
	 */
	public static function categories() {
		return array( 'necessary', 'preferences', 'analytics', 'marketing' );
	}

	/**
	 * Denied Consent Mode v2 baseline (plus always-on security/functionality).
	 *
	 * @return array<string,string>
	 */
	public static function denied_signals() {
		return array(
			'ad_storage'              => 'denied',
			'ad_user_data'            => 'denied',
			'ad_personalization'      => 'denied',
			'analytics_storage'       => 'denied',
			'functionality_storage'   => 'granted',
			'personalization_storage' => 'denied',
			'security_storage'        => 'granted',
		);
	}

	/**
	 * Map category booleans to Consent Mode signals.
	 *
	 * @param array<string,bool|int> $cats Category flags.
	 * @return array<string,string>
	 */
	public static function signals_from_categories( array $cats ) {
		$prefs     = ! empty( $cats['preferences'] );
		$analytics = ! empty( $cats['analytics'] );
		$marketing = ! empty( $cats['marketing'] );

		$signals = self::denied_signals();

		// Preferences can also cover non-essential functionality storage.
		$signals['functionality_storage']   = 'granted';
		$signals['personalization_storage'] = $prefs ? 'granted' : 'denied';
		$signals['analytics_storage']       = $analytics ? 'granted' : 'denied';

		// Marketing drives all advertising-related Consent Mode v2 signals together.
		// Granular ad_* splits in the UI are unusual for EU retail banners and confuse visitors;
		// GTM can still branch on the nh_consent object if needed later.
		$ad = $marketing ? 'granted' : 'denied';
		$signals['ad_storage']         = $ad;
		$signals['ad_user_data']       = $ad;
		$signals['ad_personalization'] = $ad;

		return $signals;
	}

	/**
	 * Normalize a stored/posted category payload.
	 *
	 * @param mixed $raw Raw categories.
	 * @return array{necessary:int,preferences:int,analytics:int,marketing:int}
	 */
	public static function normalize_categories( $raw ) {
		$raw = is_array( $raw ) ? $raw : array();
		return array(
			'necessary'   => 1,
			'preferences' => empty( $raw['preferences'] ) ? 0 : 1,
			'analytics'   => empty( $raw['analytics'] ) ? 0 : 1,
			'marketing'   => empty( $raw['marketing'] ) ? 0 : 1,
		);
	}

	/**
	 * Accept-all category set.
	 *
	 * @return array{necessary:int,preferences:int,analytics:int,marketing:int}
	 */
	public static function accept_all() {
		return array(
			'necessary'   => 1,
			'preferences' => 1,
			'analytics'   => 1,
			'marketing'   => 1,
		);
	}

	/**
	 * Reject non-essential category set.
	 *
	 * @return array{necessary:int,preferences:int,analytics:int,marketing:int}
	 */
	public static function reject_all() {
		return array(
			'necessary'   => 1,
			'preferences' => 0,
			'analytics'   => 0,
			'marketing'   => 0,
		);
	}

	/**
	 * Decode the consent cookie into a structured choice, or null.
	 *
	 * @param string               $raw Cookie value.
	 * @param int                  $revision Current consent revision.
	 * @return array<string,mixed>|null
	 */
	public static function parse_cookie( $raw, $revision ) {
		$raw = trim( (string) $raw );
		if ( $raw === '' ) {
			return null;
		}

		$decoded = json_decode( rawurldecode( $raw ), true );
		if ( ! is_array( $decoded ) ) {
			// Legacy / compact fallback: preferences,analytics,marketing as 0/1 CSV.
			$parts = array_map( 'trim', explode( ',', $raw ) );
			if ( count( $parts ) === 3 && preg_match( '/^[01]{3}$/', $parts[0] . $parts[1] . $parts[2] ) === 1 ) {
				$decoded = array(
					'v'           => (int) $revision,
					'preferences' => (int) $parts[0],
					'analytics'   => (int) $parts[1],
					'marketing'   => (int) $parts[2],
				);
			} else {
				return null;
			}
		}

		$cookie_rev = isset( $decoded['v'] ) ? (int) $decoded['v'] : 0;
		if ( $cookie_rev !== (int) $revision ) {
			return null;
		}

		$cats = self::normalize_categories( $decoded );
		return array(
			'v'          => (int) $revision,
			'categories' => $cats,
			'signals'    => self::signals_from_categories( $cats ),
			'ts'         => isset( $decoded['ts'] ) ? (int) $decoded['ts'] : 0,
		);
	}

	/**
	 * Encode categories for the consent cookie.
	 *
	 * @param array<string,int> $cats Categories.
	 * @param int               $revision Revision.
	 * @return string
	 */
	public static function encode_cookie( array $cats, $revision ) {
		$cats = self::normalize_categories( $cats );
		$payload = array(
			'v'           => (int) $revision,
			'preferences' => $cats['preferences'],
			'analytics'   => $cats['analytics'],
			'marketing'   => $cats['marketing'],
			'ts'          => time(),
		);
		return rawurlencode( wp_json_encode( $payload ) );
	}
}
