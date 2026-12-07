<?php
/**
 * CLI tests: basket & checkout redesign (Dec 2026 audit).
 *
 * Run: php public/wp-content/themes/astra-custom-for-norhage/tests/test-basket-checkout-redesign.php
 */

$failures = 0;

function nh_bcr_assert( $label, $ok ) {
	global $failures;
	if ( $ok ) {
		echo "ok  {$label}\n";
		return;
	}
	$failures++;
	echo "FAIL  {$label}\n";
}

$theme = dirname( __DIR__ );
$nl    = file_get_contents( $theme . '/inc/checkout-newsletter.php' );
$cart  = file_get_contents( $theme . '/inc/cart-ux.php' );
$co    = file_get_contents( $theme . '/inc/checkout-ux.php' );
$css_c = file_get_contents( $theme . '/assets/css/checkout.css' );
$css_b = file_get_contents( $theme . '/assets/css/basket.css' );
$js    = file_get_contents( $theme . '/assets/js/checkout-ux.js' );
$form  = file_get_contents( $theme . '/woocommerce/checkout/form-checkout.php' );
$ship  = file_get_contents( $theme . '/woocommerce/cart/shipping-calculator.php' );

nh_bcr_assert(
	'newsletter defaults unchecked',
	(bool) preg_match( '/function nh_checkout_newsletter_is_checked[\s\S]*return false;/s', $nl )
);
nh_bcr_assert( 'newsletter session key is v3', false !== strpos( $nl, 'nh_newsletter_optin_v3' ) );

nh_bcr_assert(
	'payment methods hide Woo clearfix',
	false !== strpos( $css_c, 'ul.wc_payment_methods::before' )
	&& false !== strpos( $css_c, 'display: none !important' )
);
nh_bcr_assert(
	'payment methods are a stacked flex list',
	false !== strpos( $css_c, 'flex-direction: column' )
	&& false === strpos( $css_c, 'repeat(auto-fit, minmax(220px, 1fr))' )
);
nh_bcr_assert(
	'payment blurb only when selected',
	false !== strpos( $css_c, 'li.wc_payment_method.is-selected .nh-pay-card__blurb' )
);

nh_bcr_assert(
	'DE binding CTA helper exists',
	false !== strpos( $co, 'function nh_checkout_requires_binding_order_cta' )
	&& false !== strpos( $co, "return __( 'Place order', 'nh-theme' )" )
);

nh_bcr_assert(
	'phone options no empty + default',
	false === strpos( $co, "'' => '+'" )
);
nh_bcr_assert(
	'phone field prefills shop calling code',
	false !== strpos( $co, 'nh_checkout_default_calling_code' )
);

nh_bcr_assert(
	'no shipping error before postcode (classic too)',
	false !== strpos( $co, 'Enter your postcode to see the shipping cost.' )
	&& false === strpos( $co, 'if ( ! nh_checkout_is_snippet_gateway()' )
);

nh_bcr_assert(
	'minimal checkout header rendered',
	false !== strpos( $co, 'function nh_checkout_render_minimal_header' )
	&& false !== strpos( $co, 'nh-checkout-chrome' )
);
nh_bcr_assert(
	'checkout CSS hides shop header for minimal chrome',
	false !== strpos( $css_c, 'nh-checkout-minimal-header' )
	&& false !== strpos( $css_c, '.nhhb-header-main' )
);

nh_bcr_assert(
	'snippet checkout does not render shop terms gate',
	false === strpos( $form, 'nh-checkout-terms-block' )
	|| false !== strpos( $form, 'Svea/Kustom collect their own' )
);
nh_bcr_assert(
	'JS removes terms overlay gate',
	false !== strpos( $js, 'Never overlay Svea/Kustom' )
	&& false !== strpos( $js, 'gate.remove()' )
);
nh_bcr_assert(
	'optional apartment toggle reattached after reorder',
	false !== strpos( $js, 'placeOptionalToggle' )
	&& false !== strpos( $js, 'enhanceOptionalRows();' )
);

nh_bcr_assert(
	'cart has heading and progress steps',
	false !== strpos( $cart, 'nh_cart_ux_progress_and_heading' )
	&& false !== strpos( $cart, 'Your basket (%d item)' )
	&& false !== strpos( $css_b, 'nh-cart-progress' )
);
nh_bcr_assert(
	'cart shipping calculator is one-line estimate',
	false !== strpos( $ship, 'nh-shipping-calc--inline' )
	&& false !== strpos( $ship, 'Estimate' )
	&& false === strpos( $ship, 'Calculate shipping' )
);
nh_bcr_assert(
	'cart localizes wrong-language size words',
	false !== strpos( $cart, 'nh_cart_localize_product_name' )
	&& false !== strpos( $cart, 'Storlek' )
);
nh_bcr_assert(
	'cart totals hide duplicate data-title labels',
	false !== strpos( $css_b, 'cart_totals table.shop_table td::before' )
);
nh_bcr_assert(
	'create-account checkbox hidden on checkout',
	false !== strpos( $css_c, '.woocommerce-account-fields' )
	&& false !== strpos( $css_c, 'display: none !important' )
);
nh_bcr_assert(
	'makecommerce bank list full width styles',
	false !== strpos( $css_c, 'makecommerce-banklink-picker' )
	&& false !== strpos( $css_c, 'flex-wrap: wrap' )
);
nh_bcr_assert(
	'gateway map fixes Später Bezahlen / PayPal copy',
	false !== strpos( $co, 'Später Bezahlen' )
	&& false !== strpos( $co, 'Pay quickly with Apple Pay' )
);

$de = file_get_contents( $theme . '/languages/de_DE.po' );
$da = file_get_contents( $theme . '/languages/da_DK.po' );
nh_bcr_assert(
	'de_DE Place order is Zahlungspflichtig bestellen',
	(bool) preg_match( '/msgid "Place order"\s*\nmsgstr "Zahlungspflichtig bestellen"/', $de )
);
nh_bcr_assert(
	'da_DK phone uses Swedish support line (DK shop shares SE company)',
	false !== strpos( $da, 'msgstr "+46 728 380 058"' )
	&& false !== strpos( $da, 'msgstr "+46728380058"' )
);
nh_bcr_assert(
	'da_DK Pay/Place order uses Afgiv bestilling',
	(bool) preg_match( '/msgid "Place order"\s*\nmsgstr "Afgiv bestilling"/', $da )
);

if ( $failures ) {
	echo "\n{$failures} test(s) failed\n";
	exit( 1 );
}

echo "\nAll tests passed\n";
exit( 0 );
