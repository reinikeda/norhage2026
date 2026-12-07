<?php
/**
 * Whole-krone gross rounding for NOK, SEK and DKK.
 *
 * Run: php public/wp-content/themes/astra-custom-for-norhage/tests/test-integer-gross.php
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', '/tmp/' );
}

if ( ! function_exists( 'add_filter' ) ) {
	function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
		unset( $hook, $callback, $priority, $accepted_args );
	}
}

if ( ! function_exists( 'add_action' ) ) {
	function add_action( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
		unset( $hook, $callback, $priority, $accepted_args );
	}
}

require_once dirname( __DIR__ ) . '/inc/integer-gross.php';

$failures = 0;

function nh_ig_assert( $label, $ok ) {
	global $failures;
	if ( $ok ) {
		echo "ok  {$label}\n";
		return;
	}
	$failures++;
	echo "FAIL  {$label}\n";
}

function nh_ig_rate( $percent ) {
	return array(
		1 => array(
			'rate'     => $percent,
			'compound' => 'no',
		),
	);
}

nh_ig_assert( 'NOK, SEK and DKK are whole-unit currencies', nh_ig_currency_is_whole( 'nok' ) && nh_ig_currency_is_whole( 'SEK' ) && nh_ig_currency_is_whole( 'DKK' ) );
nh_ig_assert( 'EUR stays on normal decimals', ! nh_ig_currency_is_whole( 'EUR' ) );

$split = nh_ig_adjust_net( 99.00, nh_ig_rate( 25 ) );
nh_ig_assert( '99.00 before 25% VAT becomes 124 to pay', abs( $split['gross'] - 124 ) < 0.001 );
nh_ig_assert( 'invoice net is 99.20', abs( $split['net'] - 99.20 ) < 0.001 );
nh_ig_assert( 'invoice VAT is 24.80', abs( $split['tax'] - 24.80 ) < 0.001 );
nh_ig_assert( 'net plus VAT equals the gross', abs( ( $split['net'] + $split['tax'] ) - $split['gross'] ) < 0.001 );

$exact = nh_ig_adjust_net( 80.00, nh_ig_rate( 25 ) );
nh_ig_assert( '80.00 before 25% VAT stays 100', abs( $exact['net'] - 80 ) < 0.001 && abs( $exact['gross'] - 100 ) < 0.001 );

$half = nh_ig_adjust_net( 10.50, nh_ig_rate( 25 ) );
nh_ig_assert( '10.50 before VAT rounds 13.13 up to 13', abs( $half['gross'] - 13 ) < 0.001 );
nh_ig_assert( '13 is 10.40 plus 2.60 VAT', abs( $half['net'] - 10.40 ) < 0.001 && abs( $half['tax'] - 2.60 ) < 0.001 );

foreach ( array( 25, 12 ) as $percent ) {
	$miss = 0;
	for ( $target = 1; $target <= 2000; $target++ ) {
		$row = nh_ig_split_for_gross( $target, nh_ig_rate( $percent ), $target );
		if ( abs( $row['gross'] - $target ) >= 0.001 || abs( ( $row['net'] + $row['tax'] ) - $row['gross'] ) >= 0.001 ) {
			$miss++;
		}
	}
	nh_ig_assert( $percent . '% can invoice every whole amount from 1 to 2000', 0 === $miss );
}

foreach ( array( 15, 6 ) as $percent ) {
	$unbalanced = 0;
	$far        = 0;
	for ( $target = 1; $target <= 2000; $target++ ) {
		$row = nh_ig_split_for_gross( $target, nh_ig_rate( $percent ), $target );
		if ( abs( ( $row['net'] + $row['tax'] ) - $row['gross'] ) >= 0.001 ) {
			$unbalanced++;
		}
		if ( abs( $row['gross'] - $target ) > 0.011 ) {
			$far++;
		}
	}
	nh_ig_assert( $percent . '% invoices still add up when a whole krone is impossible', 0 === $unbalanced && 0 === $far );
}

$targets = nh_ig_line_targets( 124, 3, 37.20 );
nh_ig_assert( 'three units of 124 stay 372 before the discount', abs( $targets['subtotal_gross'] - 372 ) < 0.001 );
nh_ig_assert( '10% of 372 rounds the discount to 37', abs( $targets['discount_gross'] - 37 ) < 0.001 );
nh_ig_assert( 'the customer pays 335', abs( $targets['total_gross'] - 335 ) < 0.001 );

$paid = nh_ig_split_for_gross( $targets['total_gross'], nh_ig_rate( 25 ) );
nh_ig_assert( '335 splits into net plus 25% VAT', abs( $paid['gross'] - 335 ) < 0.001 && abs( $paid['net'] + $paid['tax'] - 335 ) < 0.001 );

$shares = nh_ig_distribute_total( array( 'a' => 10, 'b' => 20 ), 37 );
nh_ig_assert( 'coupon shares add up to the rounded discount', abs( array_sum( $shares ) - 37 ) < 0.001 );

$shipping = nh_ig_round_cost_with_taxes( 39.60, array( 1 => 9.90 ), nh_ig_rate( 25 ) );
nh_ig_assert( 'shipping 49.50 becomes a whole krone', abs( $shipping['gross'] - round( $shipping['gross'] ) ) < 0.001 );
nh_ig_assert( 'shipping net plus VAT equals the gross', abs( ( $shipping['cost'] + array_sum( $shipping['taxes'] ) ) - $shipping['gross'] ) < 0.001 );

$untaxed = nh_ig_round_cost_with_taxes( 49.40, array(), array() );
nh_ig_assert( 'shipping without VAT rounds to 49', abs( $untaxed['cost'] - 49 ) < 0.001 );

$GLOBALS['nh_ig_test_currency'] = 'NOK';
if ( ! function_exists( 'get_woocommerce_currency' ) ) {
	function get_woocommerce_currency() {
		return isset( $GLOBALS['nh_ig_test_currency'] ) ? $GLOBALS['nh_ig_test_currency'] : 'NOK';
	}
}

$pair = nh_ig_round_display_pair( 39.60, 49.50 );
nh_ig_assert( 'a 49.50 krone line becomes 50', abs( $pair['inc'] - 50 ) < 0.001 && abs( $pair['ex'] - $pair['inc'] ) < 0.001 );

// 3 391 kr including VAT, then 20% off, is 2 712,80. The shop must show 2 713.
$sale_net = nh_ig_adjust_net( 2170.24, nh_ig_rate( 25 ) );
nh_ig_assert( '20% sale of 3391 kr is paid as 2713', abs( $sale_net['gross'] - 2713 ) < 0.001 );
nh_ig_assert( 'that sale invoice still adds up', abs( ( $sale_net['net'] + $sale_net['tax'] ) - $sale_net['gross'] ) < 0.001 );

nh_ig_assert( 'a shown price of 2712.80 becomes 2713', abs( nh_ig_filter_including_tax( 2712.80, 1 ) - 2713 ) < 0.001 );
nh_ig_assert( 'three of those units are 8139, not 8138', abs( nh_ig_filter_including_tax( 2712.80 * 3, 3 ) - 8139 ) < 0.001 );

$metres = nh_ig_line_targets( 100, 2.4, 0 );
nh_ig_assert( '2.4 metres of a 100 kr unit is 240, not 200', abs( $metres['subtotal_gross'] - 240 ) < 0.001 );
$half_metre = nh_ig_line_targets( 124, 0.5, 0 );
nh_ig_assert( 'half a metre of 124 is 62, not a full unit', abs( $half_metre['subtotal_gross'] - 62 ) < 0.001 );
$odd_metres = nh_ig_line_targets( 2713, 2.4, 0 );
nh_ig_assert( '2.4 metres of 2713 pays 6511', abs( $odd_metres['subtotal_gross'] - 6511 ) < 0.001 );
nh_ig_assert(
	'the shown line for those metres matches the subtotal',
	abs( nh_ig_round_paid_amount( 2713 * 2.4, 2.4 ) - $odd_metres['subtotal_gross'] ) < 0.001
);

if ( ! function_exists( 'get_option' ) ) {
	function get_option( $key, $default = false ) {
		if ( 'woocommerce_tax_display_shop' === $key ) {
			return 'incl';
		}
		return $default;
	}
}

$cached = array(
	'price'         => array( 10 => '2712.80', 11 => '3391' ),
	'regular_price' => array( 10 => '3391', 11 => '3391' ),
	'sale_price'    => array( 10 => '2712.80', 11 => '' ),
);
$shown = nh_ig_filter_variation_prices( $cached, null, true );
nh_ig_assert( 'cached sale price with VAT becomes 2713', abs( (float) $shown['price'][10] - 2713 ) < 0.001 );
nh_ig_assert( 'cached regular price that is already whole stays 3391', abs( (float) $shown['regular_price'][10] - 3391 ) < 0.001 );
nh_ig_assert( 'an empty cached sale price stays empty', '' === $shown['sale_price'][11] );

$source = file_get_contents( dirname( __DIR__ ) . '/inc/integer-gross.php' );
nh_ig_assert(
	'variable catalog prices use the same rounding',
	false !== strpos( $source, "nh_ig_register_price_filter( 'woocommerce_variation_prices_price' )" )
	&& false !== strpos( $source, "add_filter( 'woocommerce_get_price_including_tax', 'nh_ig_filter_including_tax', 9999, 3 )" )
	&& false !== strpos( $source, "add_filter( 'woocommerce_variation_prices', 'nh_ig_filter_variation_prices', 9999, 3 )" )
);
nh_ig_assert(
	'shipping is rounded after the size calculator',
	false !== strpos( $source, "add_filter( 'woocommerce_package_rates', 'nh_ig_filter_package_rates', PHP_INT_MAX )" )
);
nh_ig_assert(
	'an empty cart rate uses the shop VAT',
	false !== strpos( $source, 'get_base_tax_rates' )
);
nh_ig_assert(
	'the catalog switcher still owns product pages',
	false !== strpos( $source, "add_filter( 'pre_option_woocommerce_tax_display_cart', 'nh_ig_frontend_cart_tax_display', 20 )" )
);

$sheet = nh_ig_adjust_net( 136.80 + 28.00, nh_ig_rate( 25 ) );
$material = nh_ig_adjust_net( 136.80, nh_ig_rate( 25 ) );
nh_ig_assert( 'a 1 m² custom cut is 206, which is 171 plus the 35 kr cutting fee', abs( $sheet['gross'] - 206 ) < 0.001 && abs( $material['gross'] - 171 ) < 0.001 );
nh_ig_assert( 'the cutting fee is not taken off the sheet', $sheet['gross'] > $material['gross'] );
nh_ig_assert( 'custom-cut sheet net plus VAT still balances', abs( ( $sheet['net'] + $sheet['tax'] ) - $sheet['gross'] ) < 0.001 );

$two = nh_ig_adjust_net( ( 2 * 136.80 ) + 28.00, nh_ig_rate( 25 ) );
nh_ig_assert( '2 m² is 377, not 342 and not 307', abs( $two['gross'] - 377 ) < 0.001 );

$plain = nh_ig_adjust_net( 99.00, nh_ig_rate( 25 ) );
$basket = nh_ig_inclusive_lines_gross(
	array(
		array(
			'line_subtotal'     => $sheet['net'],
			'line_subtotal_tax' => $sheet['tax'],
		),
		array(
			'line_subtotal'     => $plain['net'],
			'line_subtotal_tax' => $plain['tax'],
		),
	)
);
$before_vat = $sheet['net'] + $plain['net'];
nh_ig_assert( 'basket subtotal is the sum of the prices with VAT', abs( $basket - 330 ) < 0.001 );
nh_ig_assert( 'basket subtotal is not the before-VAT sum', abs( $basket - $before_vat ) > 1 );

nh_ig_assert( 'basket and checkout show prices with VAT', nh_ig_frontend_cart_tax_display( 'excl' ) === 'incl' );
nh_ig_assert( 'cart amounts stay with VAT when Woo would show the net', nh_ig_cart_amounts_include_vat( false ) === true );
nh_ig_assert( '206 with VAT is not printed as 164.80', abs( nh_ig_amount_with_vat( 164.80, 41.20 ) - 206 ) < 0.001 );

if ( ! function_exists( 'wc_price' ) ) {
	function wc_price( $amount ) {
		return 'PRICE:' . number_format( (float) $amount, 2, '.', '' );
	}
}

class NH_IG_Test_Cart {
	public $lines;
	public $ship;
	public $ship_tax;

	public function __construct( $lines, $ship = 0.0, $ship_tax = 0.0 ) {
		$this->lines     = $lines;
		$this->ship      = $ship;
		$this->ship_tax  = $ship_tax;
	}

	public function get_cart() {
		return $this->lines;
	}

	public function get_shipping_total() {
		return $this->ship;
	}

	public function get_shipping_tax() {
		return $this->ship_tax;
	}

	public function get_fee_total() {
		return 0.0;
	}

	public function get_fee_tax() {
		return 0.0;
	}
}

$with_vat = new NH_IG_Test_Cart(
	array(
		array(
			'line_subtotal'     => 164.80,
			'line_subtotal_tax' => 41.20,
			'line_total'        => 164.80,
			'line_tax'          => 41.20,
		),
	),
	80.00,
	20.00
);
nh_ig_assert(
	'subtotal HTML is the price with VAT',
	'PRICE:206.00' === nh_ig_filter_cart_subtotal( 'PRICE:164.80', false, $with_vat )
);
nh_ig_assert(
	'a line with VAT is shown with VAT',
	'PRICE:206.00' === nh_ig_filter_visible_line_subtotal( 'PRICE:164.80', $with_vat->lines[0], 'k' )
);
nh_ig_assert(
	'shipping HTML is the price with VAT',
	'PRICE:100.00' === nh_ig_filter_visible_shipping_total( 'PRICE:80.00', $with_vat )
);
$sale_line = array(
	'line_subtotal'     => 2170.24,
	'line_subtotal_tax' => 542.56,
	'line_total'        => 2170.24,
	'line_tax'          => 542.56,
	'quantity'          => 1,
);
nh_ig_assert(
	'a 2712.80 line is shown as 2713',
	'PRICE:2713.00' === nh_ig_filter_visible_line_subtotal( 'PRICE:2712.80', $sale_line, 'k' )
);
nh_ig_assert(
	'the basket subtotal rounds that line to 2713',
	'PRICE:2713.00' === nh_ig_filter_cart_subtotal( 'PRICE:2712.80', false, new NH_IG_Test_Cart( array( $sale_line ) ) )
);
$ship_ore = new NH_IG_Test_Cart( array(), 49.60, 12.38 );
nh_ig_assert(
	'shipping 61.98 is shown as 62',
	'PRICE:62.00' === nh_ig_filter_visible_shipping_total( 'PRICE:61.98', $ship_ore )
);
nh_ig_assert( 'euro cart amounts keep cents', abs( nh_ig_visible_gross( 10.20, 0.29, 1, 'EUR' ) - 10.49 ) < 0.001 );
nh_ig_assert(
	'order emails and the PDF use the same rounding',
	false !== strpos( $source, "add_filter( 'woocommerce_order_formatted_line_subtotal', 'nh_ig_filter_order_line_subtotal', 15, 3 )" )
	&& false !== strpos( $source, "add_filter( 'wpo_wcpdf_order_item_data', 'nh_ig_filter_pdf_item', 20, 3 )" )
);

// Order documents must print the stored line, not unit × qty again.
// 8 × 527.50 was paid as 4 220; rebuilding as 8 × 528 would wrongly show 4 224.
nh_ig_assert(
	'order documents keep the paid line of 4220, not 4224',
	abs( nh_ig_order_document_line_gross( 3376, 844, 'NOK' ) - 4220 ) < 0.001
);
nh_ig_assert(
	'order documents keep the paid line of 5630, not 5632',
	abs( nh_ig_order_document_line_gross( 4504, 1126, 'NOK' ) - 5630 ) < 0.001
);
nh_ig_assert(
	'basket still rounds unit × qty (8 × 527.50 becomes 4224)',
	abs( nh_ig_visible_gross( 3376, 844, 8, 'NOK' ) - 4224 ) < 0.001
);
nh_ig_assert(
	'order document helpers are used for thank-you, email and PDF lines',
	false !== strpos( $source, 'nh_ig_order_document_line_gross( $item->get_subtotal()' )
	&& substr_count( $source, 'nh_ig_order_document_line_gross(' ) >= 3
);

// WC_Tax is a class. function_exists( 'WC_Tax' ) is always false, which left
// every cart line on the catalogue net (4 220) while the basket painted 4 224.
nh_ig_assert(
	'VAT rates look up WC_Tax with class_exists',
	false !== strpos( $source, "class_exists( 'WC_Tax' )" )
	&& false === strpos( $source, "function_exists( 'WC_Tax' )" )
);
nh_ig_assert(
	'8 sheets at 527.50 become a paid line of 4224 when rates are missing',
	abs( nh_ig_round_paid_amount( 4220, 8, 'NOK' ) - 4224 ) < 0.001
);
nh_ig_assert(
	'8 sheets at 703.75 become a paid line of 5632 when rates are missing',
	abs( nh_ig_round_paid_amount( 5630, 8, 'NOK' ) - 5632 ) < 0.001
);
$scaled_trap = nh_ig_scale_to_gross( 3376, 844, nh_ig_round_paid_amount( 4220, 8, 'NOK' ), 2 );
nh_ig_assert(
	'cart snap without rates still charges 4224 for those sheets',
	abs( ( $scaled_trap['net'] + $scaled_trap['tax'] ) - 4224 ) < 0.001
);
nh_ig_assert(
	'order total is lines, shipping and their VAT',
	abs( nh_ig_charged_gross( $with_vat ) - 306 ) < 0.001
);

$without_vat = new NH_IG_Test_Cart(
	array(
		array(
			'line_subtotal'     => 164.80,
			'line_subtotal_tax' => 0,
			'line_total'        => 164.80,
			'line_tax'          => 0,
		),
	)
);
nh_ig_assert(
	'missing VAT is not painted onto a before-VAT line',
	'BEFORE' === nh_ig_filter_cart_subtotal( 'BEFORE', false, $without_vat )
);

$js = file_get_contents( dirname( __DIR__ ) . '/assets/js/custom-cutting.js' );
nh_ig_assert(
	'the selection box adds the shown cutting fee when the raw fee is missing',
	false !== strpos( $js, 'withFee - material' ) && false !== strpos( $js, 'shownFee * 0.5' )
);

function nh_ig_tax_row( $label, $amount, $percent ) {
	$row                 = new stdClass();
	$row->label          = $label;
	$row->amount         = $amount;
	$row->rate_percent   = $percent;
	$row->formatted_amount = (string) $amount;
	return $row;
}

$one_vat = nh_ig_merge_tax_rows(
	array(
		'goods'    => nh_ig_tax_row( 'MVA', 94.80, 25 ),
		'shipping' => nh_ig_tax_row( 'MVA', 96, 25 ),
	)
);
nh_ig_assert( 'two MVA rows at 25% become one row', 1 === count( $one_vat ) );
$only = reset( $one_vat );
nh_ig_assert( 'the single MVA is 190.80', abs( $only->amount - 190.80 ) < 0.001 );
nh_ig_assert( 'the MVA amount is not rounded to a whole krone', abs( $only->amount - 191 ) > 0.1 );

$two_rates = nh_ig_merge_tax_rows(
	array(
		'standard' => nh_ig_tax_row( 'MVA', 94.80, 25 ),
		'reduced'  => nh_ig_tax_row( 'MVA', 15.00, 15 ),
	)
);
nh_ig_assert( '25% MVA and 15% MVA stay separate', 2 === count( $two_rates ) );

$remapped = nh_ig_remap_tax_array(
	array(
		5 => 94.80,
		8 => 96.00,
	),
	array( '8' => 5 )
);
nh_ig_assert( 'shipping VAT is filed on the product VAT rate', isset( $remapped[5] ) && ! isset( $remapped[8] ) );
nh_ig_assert( 'filed VAT is still 190.80', abs( $remapped[5] - 190.80 ) < 0.001 );

$fitted = nh_ig_fit_tax_split( array( 3 => 10.00, 4 => 10.00 ), 20.01, 2 );
nh_ig_assert( 'a VAT split still adds up to the VAT', abs( array_sum( $fitted ) - 20.01 ) < 0.001 );

if ( ! function_exists( 'wc_prices_include_tax' ) ) {
	function wc_prices_include_tax() {
		return false;
	}
}

if ( ! function_exists( 'wc_format_decimal' ) ) {
	function wc_format_decimal( $number, $decimals = 2 ) {
		return number_format( (float) $number, (int) $decimals, '.', '' );
	}
}

nh_ig_assert( 'save rounding is on for whole currencies before VAT', nh_ig_should_round_prices_on_save() );
nh_ig_assert( 'NOK save mode is whole', 'whole' === nh_ig_save_rounding_mode( 'NOK' ) );
nh_ig_assert( 'EUR save mode is euro9', 'euro9' === nh_ig_save_rounding_mode( 'EUR' ) );

$saved = nh_ig_round_net_price_for_save( 99.00, nh_ig_rate( 25 ), 2 );
nh_ig_assert( '99.00 is stored as 99.20 so 124 is paid', abs( (float) $saved - 99.20 ) < 0.001 );
$saved_exact = nh_ig_round_net_price_for_save( 80.00, nh_ig_rate( 25 ), 2 );
nh_ig_assert( 'an exact whole gross keeps its net', abs( (float) $saved_exact - 80.00 ) < 0.001 );
$saved_sale = nh_ig_round_net_price_for_save( 2170.24, nh_ig_rate( 25 ), 2 );
nh_ig_assert( 'sale 2170.24 is stored for a 2713 gross', abs( (float) $saved_sale - $sale_net['net'] ) < 0.001 );
nh_ig_assert( 'empty prices stay empty on save', '' === nh_ig_round_net_price_for_save( '', nh_ig_rate( 25 ), 2 ) );

nh_ig_assert( '19.40 with VAT becomes 19.49', abs( nh_ig_ceil_gross_to_x9( 19.40 ) - 19.49 ) < 0.001 );
nh_ig_assert( '19.49 with VAT stays 19.49', abs( nh_ig_ceil_gross_to_x9( 19.49 ) - 19.49 ) < 0.001 );
nh_ig_assert( '20.00 with VAT becomes 20.09', abs( nh_ig_ceil_gross_to_x9( 20.00 ) - 20.09 ) < 0.001 );
nh_ig_assert( '12.91 with VAT becomes 12.99', abs( nh_ig_ceil_gross_to_x9( 12.91 ) - 12.99 ) < 0.001 );

$euro = nh_ig_adjust_net_euro9( 15.52, nh_ig_rate( 21 ), 2 );
nh_ig_assert( 'EUR 15.52 before 21% VAT pays a *.x9 gross', nh_ig_gross_ends_with_x9( $euro['gross'] ) );
nh_ig_assert( 'EUR charm gross is at least the raw VAT gross', $euro['gross'] + 0.001 >= nh_ig_gross_from_net( 15.52, nh_ig_rate( 21 ), 2 ) );
nh_ig_assert( 'EUR charm net plus VAT equals the *.x9 gross', abs( ( $euro['net'] + $euro['tax'] ) - $euro['gross'] ) < 0.001 );

// 1.99 is often impossible at 21% with 2-decimal nets; must walk to an achievable *.x9.
$impossible = nh_ig_adjust_net_euro9( 1.64, nh_ig_rate( 21 ), 2 );
nh_ig_assert( 'impossible 1.99 walks to an achievable *.x9', nh_ig_gross_ends_with_x9( $impossible['gross'] ) );
nh_ig_assert( 'that walk stays at or above the raw gross', $impossible['gross'] + 0.001 >= nh_ig_gross_from_net( 1.64, nh_ig_rate( 21 ), 2 ) );
nh_ig_assert( 'walked EUR net plus VAT still balances', abs( ( $impossible['net'] + $impossible['tax'] ) - $impossible['gross'] ) < 0.001 );

$eur_miss = 0;
for ( $cents = 100; $cents <= 5000; $cents++ ) {
	$row = nh_ig_adjust_net_euro9( $cents / 100, nh_ig_rate( 21 ), 2 );
	if ( ! nh_ig_gross_ends_with_x9( $row['gross'] ) ) {
		$eur_miss++;
	}
}
nh_ig_assert( 'every EUR net from 1.00 to 50.00 can store a *.x9 gross', 0 === $eur_miss );

$GLOBALS['nh_ig_test_currency'] = 'EUR';
nh_ig_assert( 'save rounding is on for EUR before VAT', nh_ig_should_round_prices_on_save() );
$eur_saved = nh_ig_round_net_price_for_save( 15.52, nh_ig_rate( 21 ), 2 );
$eur_check = nh_ig_adjust_net_euro9( 15.52, nh_ig_rate( 21 ), 2 );
nh_ig_assert( 'EUR save stores the charm net', abs( (float) $eur_saved - $eur_check['net'] ) < 0.001 );
$GLOBALS['nh_ig_test_currency'] = 'NOK';

// Custom-cut dimension calculator must keep normal EUR cents (no *.x9 charm).
$customize = file_get_contents( dirname( __DIR__ ) . '/inc/product-customize.php' );
nh_ig_assert(
	'custom-cut only enables whole-gross rounding for NOK/SEK/DKK',
	false !== strpos( $customize, "'round_gross'     => nh_ig_currency_is_whole( get_woocommerce_currency() )" )
	|| false !== strpos( $customize, "'round_gross' => nh_ig_currency_is_whole( get_woocommerce_currency() )" )
	|| ( false !== strpos( $customize, 'nh_cc_round_gross' ) && false !== strpos( $customize, 'nh_ig_currency_is_whole' ) )
);

class NH_IG_Test_Product {
	public $regular = '';
	public $sale    = '';
	public $price   = '';
	public $type    = 'simple';

	public function is_type( $type ) {
		return $this->type === $type;
	}

	public function get_regular_price( $context = 'view' ) {
		unset( $context );
		return $this->regular;
	}

	public function set_regular_price( $value ) {
		$this->regular = $value;
	}

	public function get_sale_price( $context = 'view' ) {
		unset( $context );
		return $this->sale;
	}

	public function set_sale_price( $value ) {
		$this->sale = $value;
	}

	public function get_price( $context = 'view' ) {
		unset( $context );
		return $this->price;
	}

	public function set_price( $value ) {
		$this->price = $value;
	}

	public function is_taxable() {
		return true;
	}

	public function get_tax_class( $context = 'view' ) {
		unset( $context );
		return '';
	}
}

$product = new NH_IG_Test_Product();
$product->regular = '99.40';
$product->sale    = '2170.24';
$product->price   = '2170.24';

// No WC_Tax in this CLI test, so rates are empty and the net itself becomes whole.
nh_ig_round_product_prices_on_save( $product );
nh_ig_assert( 'without rates a 99.40 regular becomes 99', abs( (float) $product->regular - 99 ) < 0.001 );
nh_ig_assert( 'without rates a 2170.24 sale becomes 2170', abs( (float) $product->sale - 2170 ) < 0.001 );
nh_ig_assert( 'active price follows the rounded sale', abs( (float) $product->price - 2170 ) < 0.001 );

$variable = new NH_IG_Test_Product();
$variable->type    = 'variable';
$variable->regular = '99.40';
nh_ig_assert( 'variable parents are not rounded in-place', false === nh_ig_round_product_prices_on_save( $variable ) );
nh_ig_assert( 'variable parent price stays untouched', '99.40' === $variable->regular );

class NH_IG_Test_Variation extends NH_IG_Test_Product {
	public $type = 'variation';
	public $saved = false;

	public function save() {
		$this->saved = true;
	}
}

class NH_IG_Test_Variable extends NH_IG_Test_Product {
	public $type = 'variable';
	public $children = array();
	public $id = 500;

	public function get_id() {
		return $this->id;
	}

	public function get_children() {
		return array_keys( $this->children );
	}
}

$child_a = new NH_IG_Test_Variation();
$child_a->regular = '99.40';
$child_a->sale    = '80.40';
$child_a->price   = '80.40';
$child_b = new NH_IG_Test_Variation();
$child_b->regular = '80.00';
$child_b->price   = '80.00';

$parent = new NH_IG_Test_Variable();
$parent->children = array(
	11 => $child_a,
	12 => $child_b,
);

if ( ! function_exists( 'wc_get_product' ) ) {
	function wc_get_product( $id ) {
		global $nh_ig_test_products;
		return isset( $nh_ig_test_products[ $id ] ) ? $nh_ig_test_products[ $id ] : false;
	}
}
$GLOBALS['nh_ig_test_products'] = array(
	11 => $child_a,
	12 => $child_b,
);

$updated = nh_ig_round_variable_children_on_save( $parent );
nh_ig_assert( 'variable save rewrites variation prices that need rounding', 1 === $updated );
nh_ig_assert( 'child regular is rounded and saved', abs( (float) $child_a->regular - 99 ) < 0.001 && $child_a->saved );
nh_ig_assert( 'child sale is rounded and saved', abs( (float) $child_a->sale - 80 ) < 0.001 );
nh_ig_assert( 'already-whole child is left unsaved', ! $child_b->saved && abs( (float) $child_b->regular - 80 ) < 0.001 );

$bear = nh_ig_filter_woobe_price_field( 99.40, 0, 'regular_price' );
nh_ig_assert( 'BEAR regular_price is rounded when rates are missing', abs( (float) $bear - 99 ) < 0.001 );
$bear_other = nh_ig_filter_woobe_price_field( 99.40, 0, 'post_title' );
nh_ig_assert( 'BEAR non-price fields are left alone', abs( (float) $bear_other - 99.40 ) < 0.001 );

$with_vat = nh_ig_filter_woobe_price_field( 99.00, 0, 'regular_price' );
// Still no WC_Tax here, so this path cannot apply 25%. Direct helper covers that case above.
nh_ig_assert( 'BEAR leaves an already-whole net unchanged without rates', abs( (float) $with_vat - 99 ) < 0.001 );

nh_ig_assert(
	'save rounding hooks Woo and BEAR',
	false !== strpos( $source, "add_action( 'woocommerce_admin_process_product_object', 'nh_ig_round_product_prices_on_save', 20 )" )
	&& false !== strpos( $source, "add_action( 'woocommerce_admin_process_variation_object', 'nh_ig_round_product_prices_on_save', 20, 1 )" )
	&& false !== strpos( $source, "add_action( 'woocommerce_before_product_object_save', 'nh_ig_round_product_prices_on_save', 20 )" )
	&& false !== strpos( $source, "add_action( 'woocommerce_after_product_object_save', 'nh_ig_after_product_object_save_round_children', 20 )" )
	&& false !== strpos( $source, "add_action( 'woocommerce_product_quick_edit_save', 'nh_ig_quick_edit_round_prices', 20 )" )
	&& false !== strpos( $source, "add_filter( 'woobe_before_update_product_field', 'nh_ig_filter_woobe_price_field', 20, 3 )" )
	&& false !== strpos( $source, "add_filter( 'woobe_number_field_manipulation', 'nh_ig_filter_woobe_number_field', 20, 3 )" )
);

if ( $failures > 0 ) {
	fwrite( STDERR, "{$failures} failed\n" );
	exit( 1 );
}

echo "all passed\n";
