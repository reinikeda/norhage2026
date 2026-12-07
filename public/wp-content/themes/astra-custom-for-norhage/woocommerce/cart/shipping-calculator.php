<?php
/**
 * Cart shipping calculator — one-line postcode (+ country when needed).
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 9.7.0
 */

defined( 'ABSPATH' ) || exit;

$countries        = function_exists( 'nh_cart_shipping_countries' ) ? nh_cart_shipping_countries() : WC()->countries->get_shipping_countries();
$show_country     = count( $countries ) > 1;
$current_country  = function_exists( 'nh_cart_default_shipping_country' ) ? nh_cart_default_shipping_country() : WC()->customer->get_shipping_country();
$current_postcode = WC()->customer ? (string) WC()->customer->get_shipping_postcode() : '';

do_action( 'woocommerce_before_shipping_calculator' );
?>

<form class="woocommerce-shipping-calculator nh-shipping-calc nh-shipping-calc--inline" action="<?php echo esc_url( wc_get_cart_url() ); ?>" method="post">
	<section class="shipping-calculator-form nh-shipping-calc__form" id="nh-shipping-calculator-form">
		<div class="nh-shipping-calc__inline">
			<?php if ( $show_country ) : ?>
				<label class="screen-reader-text" for="calc_shipping_country"><?php esc_html_e( 'Country / region', 'woocommerce' ); ?></label>
				<select name="calc_shipping_country" id="calc_shipping_country" class="country_to_state country_select nh-shipping-calc__country" rel="calc_shipping_state">
					<?php
					foreach ( $countries as $key => $value ) {
						echo '<option value="' . esc_attr( $key ) . '"' . selected( $current_country, $key, false ) . '>' . esc_html( $value ) . '</option>';
					}
					?>
				</select>
			<?php else : ?>
				<input type="hidden" name="calc_shipping_country" value="<?php echo esc_attr( $current_country ); ?>" />
			<?php endif; ?>

			<?php if ( apply_filters( 'woocommerce_shipping_calculator_enable_postcode', true ) ) : ?>
				<label class="screen-reader-text" for="calc_shipping_postcode"><?php esc_html_e( 'Postcode / ZIP', 'woocommerce' ); ?></label>
				<input
					type="text"
					class="input-text nh-shipping-calc__postcode"
					value="<?php echo esc_attr( $current_postcode ); ?>"
					placeholder="<?php esc_attr_e( 'Postcode', 'nh-theme' ); ?>"
					name="calc_shipping_postcode"
					id="calc_shipping_postcode"
					autocomplete="postal-code"
					inputmode="text"
					enterkeyhint="done"
				/>
			<?php endif; ?>

			<?php
			$button_class = 'button nh-shipping-calc__estimate';
			if ( function_exists( 'wc_wp_theme_get_element_class_name' ) ) {
				$theme_btn = wc_wp_theme_get_element_class_name( 'button' );
				if ( $theme_btn ) {
					$button_class .= ' ' . $theme_btn;
				}
			}
			?>
			<button type="submit" name="calc_shipping" value="1" class="<?php echo esc_attr( $button_class ); ?>">
				<?php esc_html_e( 'Estimate', 'nh-theme' ); ?>
			</button>
		</div>
		<?php wp_nonce_field( 'woocommerce-shipping-calculator', 'woocommerce-shipping-calculator-nonce' ); ?>
	</section>
</form>

<?php do_action( 'woocommerce_after_shipping_calculator' ); ?>
