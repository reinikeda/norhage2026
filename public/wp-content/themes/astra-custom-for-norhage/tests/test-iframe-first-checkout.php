<?php
/**
 * CLI tests: iframe-first default gateway helpers.
 *
 * Run: php public/wp-content/themes/astra-custom-for-norhage/tests/test-iframe-first-checkout.php
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', '/tmp/' );
}

if ( ! function_exists( 'add_action' ) ) {
	function add_action( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
		unset( $hook, $callback, $priority, $accepted_args );
	}
}

if ( ! function_exists( 'add_filter' ) ) {
	function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
		unset( $hook, $callback, $priority, $accepted_args );
	}
}

if ( ! function_exists( '__' ) ) {
	function __( $text, $domain = 'default' ) {
		unset( $domain );
		return (string) $text;
	}
}

if ( ! function_exists( 'translate' ) ) {
	function translate( $text, $domain = 'default' ) {
		unset( $domain );
		return (string) $text;
	}
}

if ( ! function_exists( 'wp_strip_all_tags' ) ) {
	function wp_strip_all_tags( $string ) {
		return trim( strip_tags( (string) $string ) );
	}
}

if ( ! function_exists( 'esc_html' ) ) {
	function esc_html( $text ) {
		return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
	}
}

if ( ! function_exists( 'sanitize_text_field' ) ) {
	function sanitize_text_field( $text ) {
		return trim( (string) $text );
	}
}

if ( ! function_exists( 'wp_unslash' ) ) {
	function wp_unslash( $value ) {
		return $value;
	}
}

require_once dirname( __DIR__ ) . '/inc/checkout-ux.php';

$failures = 0;

function nh_iframe_first_assert( $label, $ok ) {
	global $failures;
	if ( $ok ) {
		echo "OK $label\n";
		return;
	}
	$failures++;
	fwrite( STDERR, "FAIL $label\n" );
}

$kco              = new stdClass();
$bacs             = new stdClass();
$svea             = new stdClass();
$gateways         = array(
	'kco'  => $kco,
	'bacs' => $bacs,
);

nh_iframe_first_assert( 'first gateway is Woo settings order', nh_checkout_first_gateway_id( $gateways ) === 'kco' );
nh_iframe_first_assert( 'empty list has no first gateway', nh_checkout_first_gateway_id( array() ) === '' );
nh_iframe_first_assert( 'kco is a snippet gateway', nh_checkout_is_snippet_gateway( 'kco' ) );
nh_iframe_first_assert( 'svea_checkout is a snippet gateway', nh_checkout_is_snippet_gateway( 'svea_checkout' ) );
nh_iframe_first_assert( 'bacs is not a snippet gateway', ! nh_checkout_is_snippet_gateway( 'bacs' ) );

$svea_first = array(
	'svea_checkout' => $svea,
	'bacs'          => $bacs,
);
nh_iframe_first_assert( 'svea-first shop defaults to svea', nh_checkout_first_gateway_id( $svea_first ) === 'svea_checkout' );

$bacs_only = array( 'bacs' => $bacs );
nh_iframe_first_assert( 'bacs-only shop defaults to bacs', nh_checkout_first_gateway_id( $bacs_only ) === 'bacs' );

$paypal = new stdClass();
$eu_like = array(
	'ppcp-axo-gateway' => $paypal,
	'kco'              => $kco,
	'ppcp-gateway'     => $paypal,
	'bacs'             => $bacs,
);
nh_iframe_first_assert( 'eu-like list first gateway is Fastlane', nh_checkout_first_gateway_id( $eu_like ) === 'ppcp-axo-gateway' );
nh_iframe_first_assert( 'eu-like preferred default is Kustom', nh_checkout_preferred_default_gateway_id( $eu_like ) === 'kco' );
nh_iframe_first_assert( 'preferred default falls back to first when no snippet', nh_checkout_preferred_default_gateway_id( $bacs_only ) === 'bacs' );
nh_iframe_first_assert( 'Fastlane is treated as auto PayPal default', nh_checkout_is_auto_paypal_default( 'ppcp-axo-gateway', 'kco' ) );
nh_iframe_first_assert( 'regular PayPal is not auto-replaced', ! nh_checkout_is_auto_paypal_default( 'ppcp-gateway', 'kco' ) );
nh_iframe_first_assert( 'terms helper is registered', function_exists( 'nh_checkout_render_terms' ) );
nh_iframe_first_assert( 'terms restore helper is registered', function_exists( 'nh_checkout_restore_woo_terms_hooks' ) );

$ship_html = nh_checkout_format_shipping_summary_html( 'Flat sats (Medium):', '<span class="woocommerce-Price-amount">99&nbsp;kr</span>' );
nh_iframe_first_assert( 'shipping summary keeps the method name', strpos( $ship_html, 'Flat sats (Medium)' ) !== false && strpos( $ship_html, 'Flat sats (Medium):' ) === false );
nh_iframe_first_assert( 'shipping summary keeps the price html', strpos( $ship_html, 'woocommerce-Price-amount' ) !== false && strpos( $ship_html, '99' ) !== false );

$copied = nh_checkout_copy_billing_to_shipping_if_empty(
	array(
		'billing_first_name' => 'Ola',
		'billing_last_name'  => 'Nordmann',
		'billing_postcode'   => '0150',
		'billing_city'       => 'Oslo',
		'shipping_city'      => '',
	)
);
nh_iframe_first_assert( 'empty shipping first name is copied from billing', $copied['shipping_first_name'] === 'Ola' );
nh_iframe_first_assert( 'empty shipping postcode is copied from billing', $copied['shipping_postcode'] === '0150' );

$posted = nh_checkout_posted_data_prefer_iframe(
	array(
		'payment_method'            => 'svea_checkout',
		'ship_to_different_address' => 1,
		'billing_first_name'        => 'Kari',
		'billing_address_1'         => 'Karl Johans gate 1',
	)
);
nh_iframe_first_assert( 'snippet checkout does not ship to a different address', empty( $posted['ship_to_different_address'] ) );
nh_iframe_first_assert( 'snippet checkout copies billing street to shipping', $posted['shipping_address_1'] === 'Karl Johans gate 1' );

nh_iframe_first_assert( 'live kustom order id is kept', ! nh_checkout_kustom_should_drop_session_order( 'abc123' ) );
nh_iframe_first_assert( 'empty kustom order id may be created', nh_checkout_kustom_should_drop_session_order( '' ) );
nh_iframe_first_assert( 'leaving kustom resets the iframe session', nh_checkout_should_reset_snippet_sessions( true, 'bacs' ) );
nh_iframe_first_assert( 'staying on kustom keeps the iframe session', ! nh_checkout_should_reset_snippet_sessions( true, 'kco' ) );
nh_iframe_first_assert( 'bacs checkout does not reset a kustom session that was never ready', ! nh_checkout_should_reset_snippet_sessions( false, 'bacs' ) );
nh_iframe_first_assert( 'kustom sync helper exists', function_exists( 'nh_checkout_kustom_sync_live_order' ) );
nh_iframe_first_assert( 'kustom sync without Woo session is a no-op', nh_checkout_kustom_sync_live_order() === false );

$_REQUEST['wc-ajax'] = 'nh_snippet_apply_zip';
nh_iframe_first_assert( 'zip ajax is treated as checkout for kustom', nh_checkout_kustom_ajax_is_checkout( false ) === true );
$_REQUEST['wc-ajax'] = 'update_order_review';
nh_iframe_first_assert( 'other ajax does not fake checkout', nh_checkout_kustom_ajax_is_checkout( false ) === false );
unset( $_REQUEST['wc-ajax'] );

$js = file_get_contents( dirname( __DIR__ ) . '/assets/js/checkout-ux.js' );
nh_iframe_first_assert( 'kustom zip does not replace complete-address handlers', strpos( $js, 'shipping_address_change: onKlarnaAddr' ) === false && strpos( $js, 'shipping_address_change:' ) === false );
nh_iframe_first_assert( 'kustom zip listens to klarna change', strpos( $js, 'change: onKustomPostalChange' ) !== false );
nh_iframe_first_assert( 'kustom zip suspends the iframe before the order patch', strpos( $js, 'api.suspend({ autoResume: { enabled: false } })' ) !== false );
nh_iframe_first_assert( 'kustom zip resumes the iframe after the order patch', strpos( $js, 'api.resume()' ) !== false );
nh_iframe_first_assert( 'svea zip still refreshes the svea snippet', strpos( $js, "trigger('sco_refresh_data')" ) !== false );
nh_iframe_first_assert( 'leaving kustom tears down the iframe before reload', strpos( $js, 'function teardownSnippetIframe' ) !== false );
nh_iframe_first_assert( 'snippet mode exits when a non-snippet method is chosen', strpos( $js, 'if (id && !paymentIdIsSnippet(id))' ) !== false );

// Turning Kustom OFF must clear snippet_ready (not force it back on).
$_POST['kco'] = 'false';
$fake_session = new class {
	public $data = array( 'nh_checkout_snippet_ready' => '1', 'kco_wc_order_id' => 'abc' );
	public function set( $k, $v ) { $this->data[ $k ] = $v; }
	public function get( $k, $default = null ) { return array_key_exists( $k, $this->data ) ? $this->data[ $k ] : $default; }
	public function __unset( $k ) { unset( $this->data[ $k ] ); }
};
if ( ! class_exists( 'NH_MF_Fake_WC_Leave', false ) ) {
	class NH_MF_Fake_WC_Leave {
		public $session;
		public function __construct( $session ) { $this->session = $session; }
	}
}
$GLOBALS['nh_iframe_fake_wc'] = new NH_MF_Fake_WC_Leave( $fake_session );
if ( ! function_exists( 'WC' ) ) {
	function WC() {
		return $GLOBALS['nh_iframe_fake_wc'];
	}
} else {
	// WC() already stubbed by another test include — reuse session injection via filter-less assign when possible.
	$existing = WC();
	if ( is_object( $existing ) && isset( $existing->session ) ) {
		$existing->session = $fake_session;
		$GLOBALS['nh_iframe_fake_wc'] = $existing;
	}
}
nh_checkout_keep_payment_step_on_snippet_ajax();
nh_iframe_first_assert( 'turning kustom off clears snippet_ready', (string) $fake_session->get( 'nh_checkout_snippet_ready' ) === '' );
nh_iframe_first_assert( 'turning kustom off drops kco order id', ! isset( $fake_session->data['kco_wc_order_id'] ) );
unset( $_POST['kco'] );

$_POST['kco'] = 'true';
$fake_session->data['nh_checkout_snippet_ready'] = '';
nh_checkout_keep_payment_step_on_snippet_ajax();
nh_iframe_first_assert( 'turning kustom on sets snippet_ready', (string) $fake_session->get( 'nh_checkout_snippet_ready' ) === '1' );
unset( $_POST['kco'] );

if ( $failures > 0 ) {
	exit( 1 );
}

echo "All tests passed.\n";
