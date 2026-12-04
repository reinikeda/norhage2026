<?php
/**
 * CLI tests: merchant feed helper formatting.
 *
 * Run: php public/wp-content/plugins/nh-merchant-feed/tests/test-builder-helpers.php
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', '/tmp/' );
}

if ( ! function_exists( 'wp_strip_all_tags' ) ) {
	function wp_strip_all_tags( $string ) {
		return trim( strip_tags( (string) $string ) );
	}
}

if ( ! function_exists( 'wp_timezone' ) ) {
	function wp_timezone() {
		return new DateTimeZone( 'UTC' );
	}
}

require_once dirname( __DIR__ ) . '/includes/class-nh-mf-builder.php';
require_once dirname( __DIR__ ) . '/includes/class-nh-mf-cron.php';

$failures = 0;

function nh_mf_assert( $label, $ok ) {
	global $failures;
	if ( $ok ) {
		echo "ok  {$label}\n";
		return;
	}
	$failures++;
	echo "FAIL  {$label}\n";
}

nh_mf_assert(
	'esc_text escapes ampersand',
	NH_MF_Builder::esc_text( 'A & B' ) === 'A &amp; B'
);

nh_mf_assert(
	'esc_text escapes angles',
	NH_MF_Builder::esc_text( '<b>' ) === '&lt;b&gt;'
);

nh_mf_assert(
	'format_price uses currency suffix',
	NH_MF_Builder::format_price( 19.5, 'EUR' ) === '19.50 EUR'
);

nh_mf_assert(
	'format_price keeps two decimals',
	NH_MF_Builder::format_price( 10, 'NOK' ) === '10.00 NOK'
);

$ts = NH_MF_Cron::next_run_timestamp( 2 );
$dt = ( new DateTimeImmutable( '@' . $ts ) )->setTimezone( new DateTimeZone( 'UTC' ) );
nh_mf_assert( 'next run is unix timestamp', $ts > time() - 10 );
nh_mf_assert( 'next run hour is 2 UTC in this test TZ', (int) $dt->format( 'G' ) === 2 );

if ( $failures > 0 ) {
	fwrite( STDERR, "\n{$failures} test(s) failed\n" );
	exit( 1 );
}

echo "\nAll tests passed\n";
exit( 0 );
