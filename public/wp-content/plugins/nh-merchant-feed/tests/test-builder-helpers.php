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
	function wp_strip_all_tags( $string, $remove_breaks = false ) {
		$text = trim( strip_tags( (string) $string ) );
		if ( $remove_breaks ) {
			$text = preg_replace( '/[\r\n\t ]+/', ' ', $text );
		}
		return $text;
	}
}

if ( ! function_exists( 'wp_timezone' ) ) {
	function wp_timezone() {
		return new DateTimeZone( 'UTC' );
	}
}

if ( ! function_exists( 'get_locale' ) ) {
	function get_locale() {
		return 'de_DE';
	}
}

if ( ! function_exists( 'determine_locale' ) ) {
	function determine_locale() {
		return 'de_DE';
	}
}

require_once dirname( __DIR__ ) . '/includes/class-nh-mf-builder.php';
require_once dirname( __DIR__ ) . '/includes/class-nh-mf-reviews-builder.php';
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

nh_mf_assert( 'five-star accepts 5', NH_MF_Reviews_Builder::is_five_star( '5' ) );
nh_mf_assert( 'five-star accepts 5.0', NH_MF_Reviews_Builder::is_five_star( 5.0 ) );
nh_mf_assert( 'five-star rejects 4', ! NH_MF_Reviews_Builder::is_five_star( '4' ) );
nh_mf_assert( 'five-star rejects empty', ! NH_MF_Reviews_Builder::is_five_star( '' ) );

nh_mf_assert(
	'plain_text strips tags and collapses space',
	NH_MF_Reviews_Builder::plain_text( "  Great<br>product  &amp; solid  " ) === 'Great product & solid'
);

nh_mf_assert(
	'plain_text skips rating-only empty body',
	NH_MF_Reviews_Builder::plain_text( '   ' ) === ''
);

$comment = (object) array(
	'comment_date_gmt' => '2024-06-15 09:30:00',
);
nh_mf_assert(
	'review_timestamp formats UTC ISO-8601',
	NH_MF_Reviews_Builder::review_timestamp( $comment ) === '2024-06-15T09:30:00Z'
);

nh_mf_assert(
	'review_language from de_DE locale',
	NH_MF_Reviews_Builder::review_language() === 'de'
);

if ( $failures > 0 ) {
	fwrite( STDERR, "\n{$failures} test(s) failed\n" );
	exit( 1 );
}

echo "\nAll tests passed\n";
exit( 0 );
