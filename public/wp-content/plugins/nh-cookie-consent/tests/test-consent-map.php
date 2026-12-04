<?php
/**
 * CLI tests: Consent Mode v2 category mapping and cookie codec.
 *
 * Run: php public/wp-content/plugins/nh-cookie-consent/tests/test-consent-map.php
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', '/tmp/' );
}

if ( ! function_exists( 'wp_json_encode' ) ) {
	function wp_json_encode( $data ) {
		return json_encode( $data );
	}
}

require_once dirname( __DIR__ ) . '/includes/class-nh-cc-consent.php';

$failures = 0;

function nh_cc_assert( $label, $ok ) {
	global $failures;
	if ( $ok ) {
		echo "ok  {$label}\n";
		return;
	}
	$failures++;
	echo "FAIL  {$label}\n";
}

$denied = NH_CC_Consent::denied_signals();
nh_cc_assert( 'default denies ad_storage', $denied['ad_storage'] === 'denied' );
nh_cc_assert( 'default denies ad_user_data', $denied['ad_user_data'] === 'denied' );
nh_cc_assert( 'default denies ad_personalization', $denied['ad_personalization'] === 'denied' );
nh_cc_assert( 'default denies analytics_storage', $denied['analytics_storage'] === 'denied' );
nh_cc_assert( 'default grants security_storage', $denied['security_storage'] === 'granted' );
nh_cc_assert( 'default grants functionality_storage', $denied['functionality_storage'] === 'granted' );

$accept = NH_CC_Consent::signals_from_categories( NH_CC_Consent::accept_all() );
nh_cc_assert( 'accept grants analytics_storage', $accept['analytics_storage'] === 'granted' );
nh_cc_assert( 'accept grants ad_storage', $accept['ad_storage'] === 'granted' );
nh_cc_assert( 'accept grants ad_user_data', $accept['ad_user_data'] === 'granted' );
nh_cc_assert( 'accept grants ad_personalization', $accept['ad_personalization'] === 'granted' );
nh_cc_assert( 'accept grants personalization_storage', $accept['personalization_storage'] === 'granted' );

$reject = NH_CC_Consent::signals_from_categories( NH_CC_Consent::reject_all() );
nh_cc_assert( 'reject keeps analytics denied', $reject['analytics_storage'] === 'denied' );
nh_cc_assert( 'reject keeps ads denied', $reject['ad_storage'] === 'denied' && $reject['ad_user_data'] === 'denied' );

$analytics_only = NH_CC_Consent::signals_from_categories(
	array(
		'necessary'   => 1,
		'preferences' => 0,
		'analytics'   => 1,
		'marketing'   => 0,
	)
);
nh_cc_assert( 'analytics-only grants analytics_storage', $analytics_only['analytics_storage'] === 'granted' );
nh_cc_assert( 'analytics-only keeps ads denied', $analytics_only['ad_storage'] === 'denied' );

$encoded = NH_CC_Consent::encode_cookie(
	array(
		'preferences' => 1,
		'analytics'   => 1,
		'marketing'   => 0,
	),
	3
);
$parsed = NH_CC_Consent::parse_cookie( $encoded, 3 );
nh_cc_assert( 'cookie round-trip keeps revision', is_array( $parsed ) && (int) $parsed['v'] === 3 );
nh_cc_assert( 'cookie round-trip keeps analytics', is_array( $parsed ) && (int) $parsed['categories']['analytics'] === 1 );
nh_cc_assert( 'cookie round-trip keeps marketing off', is_array( $parsed ) && (int) $parsed['categories']['marketing'] === 0 );
nh_cc_assert( 'cookie maps analytics signal', is_array( $parsed ) && $parsed['signals']['analytics_storage'] === 'granted' );
nh_cc_assert( 'cookie maps marketing denied', is_array( $parsed ) && $parsed['signals']['ad_storage'] === 'denied' );

$stale = NH_CC_Consent::parse_cookie( $encoded, 4 );
nh_cc_assert( 'stale revision is ignored', null === $stale );

$csv = NH_CC_Consent::parse_cookie( '1,0,1', 2 );
nh_cc_assert( 'csv fallback parses preferences', is_array( $csv ) && (int) $csv['categories']['preferences'] === 1 );
nh_cc_assert( 'csv fallback parses analytics off', is_array( $csv ) && (int) $csv['categories']['analytics'] === 0 );
nh_cc_assert( 'csv fallback parses marketing on', is_array( $csv ) && (int) $csv['categories']['marketing'] === 1 );

$normalized = NH_CC_Consent::normalize_categories( array( 'analytics' => 'yes', 'marketing' => 0 ) );
nh_cc_assert( 'normalize forces necessary on', (int) $normalized['necessary'] === 1 );
nh_cc_assert( 'normalize treats truthy analytics as on', (int) $normalized['analytics'] === 1 );
nh_cc_assert( 'normalize treats missing preferences as off', (int) $normalized['preferences'] === 0 );

if ( $failures > 0 ) {
	fwrite( STDERR, "\n{$failures} test(s) failed\n" );
	exit( 1 );
}

echo "\nAll tests passed\n";
exit( 0 );
