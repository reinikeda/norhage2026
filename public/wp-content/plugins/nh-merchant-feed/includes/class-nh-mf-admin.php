<?php
/**
 * Admin UI for NH Merchant Feed.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class NH_MF_Admin {

	/**
	 * Wire hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_post_nh_mf_generate', array( __CLASS__, 'handle_generate' ) );
	}

	/**
	 * Settings page under WooCommerce.
	 */
	public static function menu() {
		add_submenu_page(
			'woocommerce',
			__( 'Merchant Feed', 'nh-merchant-feed' ),
			__( 'Merchant Feed', 'nh-merchant-feed' ),
			'manage_woocommerce',
			'nh-merchant-feed',
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Register option.
	 */
	public static function register() {
		register_setting(
			'nh_merchant_feed',
			NH_MF_OPT,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'NH_MF_Settings', 'sanitize' ),
				'default'           => NH_MF_Settings::defaults(),
			)
		);
	}

	/**
	 * Manual generate.
	 */
	public static function handle_generate() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Forbidden', 'nh-merchant-feed' ) );
		}
		check_admin_referer( 'nh_mf_generate' );

		$result = NH_MF_Builder::generate();
		$args   = array( 'page' => 'nh-merchant-feed' );
		if ( ! empty( $result['ok'] ) ) {
			$args['nh_mf_done'] = 1;
			$args['items']      = (int) $result['items'];
		} else {
			$args['nh_mf_error'] = 1;
		}

		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Render settings.
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$s      = NH_MF_Settings::get();
		$status = get_option( NH_MF_STATUS_OPT, array() );
		$next   = wp_next_scheduled( NH_MF_CRON_HOOK );
		$url    = NH_MF_Settings::feed_public_url();
		$country = NH_MF_Settings::target_country( $s );
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'Google Merchant Feed', 'nh-merchant-feed' ); ?></h1>
			<p><?php echo esc_html__( 'One nightly XML feed for this shop. Point Google Merchant Center at the feed URL below. Deactivate Product Feed PRO after switching.', 'nh-merchant-feed' ); ?></p>

			<?php if ( ! empty( $_GET['nh_mf_done'] ) ) : ?>
				<div class="notice notice-success is-dismissible"><p>
					<?php
					printf(
						/* translators: %d: item count */
						esc_html__( 'Feed generated (%d items).', 'nh-merchant-feed' ),
						isset( $_GET['items'] ) ? (int) $_GET['items'] : 0
					);
					?>
				</p></div>
			<?php endif; ?>
			<?php if ( ! empty( $_GET['nh_mf_error'] ) ) : ?>
				<div class="notice notice-error is-dismissible"><p><?php echo esc_html__( 'Feed generation failed. Check that uploads are writable.', 'nh-merchant-feed' ); ?></p></div>
			<?php endif; ?>

			<table class="widefat striped" style="max-width:720px;margin:1em 0;">
				<tbody>
					<tr>
						<th><?php echo esc_html__( 'Feed URL (use in Merchant Center)', 'nh-merchant-feed' ); ?></th>
						<td><code><?php echo esc_html( $url ); ?></code></td>
					</tr>
					<tr>
						<th><?php echo esc_html__( 'Detected target country', 'nh-merchant-feed' ); ?></th>
						<td><code><?php echo esc_html( $country ); ?></code> / <?php echo esc_html( get_woocommerce_currency() ); ?></td>
					</tr>
					<tr>
						<th><?php echo esc_html__( 'Last generated', 'nh-merchant-feed' ); ?></th>
						<td>
							<?php
							if ( ! empty( $status['generated_at'] ) ) {
								echo esc_html( wp_date( 'Y-m-d H:i:s', (int) $status['generated_at'] ) );
								echo ' — ';
								printf(
									/* translators: 1: items, 2: skipped */
									esc_html__( '%1$d items (%2$d skipped)', 'nh-merchant-feed' ),
									(int) ( $status['items'] ?? 0 ),
									(int) ( $status['skipped'] ?? 0 )
								);
							} else {
								echo esc_html__( 'Never — click Generate now', 'nh-merchant-feed' );
							}
							?>
						</td>
					</tr>
					<tr>
						<th><?php echo esc_html__( 'Next scheduled run', 'nh-merchant-feed' ); ?></th>
						<td><?php echo $next ? esc_html( wp_date( 'Y-m-d H:i:s', (int) $next ) ) : esc_html__( 'Not scheduled', 'nh-merchant-feed' ); ?></td>
					</tr>
				</tbody>
			</table>

			<p>
				<a class="button button-primary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=nh_mf_generate' ), 'nh_mf_generate' ) ); ?>">
					<?php echo esc_html__( 'Generate now', 'nh-merchant-feed' ); ?>
				</a>
			</p>

			<form method="post" action="options.php">
				<?php settings_fields( 'nh_merchant_feed' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php echo esc_html__( 'Enable nightly feed', 'nh-merchant-feed' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( NH_MF_OPT ); ?>[enabled]" value="1" <?php checked( ! empty( $s['enabled'] ) ); ?> />
								<?php echo esc_html__( 'Generate XML every night for this shop', 'nh-merchant-feed' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="nh_mf_hour"><?php echo esc_html__( 'Run at hour (site timezone)', 'nh-merchant-feed' ); ?></label></th>
						<td>
							<input type="number" min="0" max="23" id="nh_mf_hour" name="<?php echo esc_attr( NH_MF_OPT ); ?>[cron_hour]" value="<?php echo esc_attr( (string) (int) $s['cron_hour'] ); ?>" />
							<p class="description"><?php echo esc_html( wp_timezone_string() ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Variations', 'nh-merchant-feed' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( NH_MF_OPT ); ?>[include_variations]" value="1" <?php checked( ! empty( $s['include_variations'] ) ); ?> />
								<?php echo esc_html__( 'Export each variation as its own offer (item_group_id = parent)', 'nh-merchant-feed' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Out of stock', 'nh-merchant-feed' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( NH_MF_OPT ); ?>[include_out_of_stock]" value="1" <?php checked( ! empty( $s['include_out_of_stock'] ) ); ?> />
								<?php echo esc_html__( 'Include out-of-stock products', 'nh-merchant-feed' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="nh_mf_brand"><?php echo esc_html__( 'Brand fallback', 'nh-merchant-feed' ); ?></label></th>
						<td>
							<input type="text" class="regular-text" id="nh_mf_brand" name="<?php echo esc_attr( NH_MF_OPT ); ?>[brand_fallback]" value="<?php echo esc_attr( (string) $s['brand_fallback'] ); ?>" />
							<p class="description"><?php echo esc_html__( 'Used when product_brand is empty. Otherwise the product brand term is used.', 'nh-merchant-feed' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="nh_mf_gpc"><?php echo esc_html__( 'Google product category', 'nh-merchant-feed' ); ?></label></th>
						<td>
							<input type="text" class="regular-text" id="nh_mf_gpc" name="<?php echo esc_attr( NH_MF_OPT ); ?>[google_product_category]" value="<?php echo esc_attr( (string) $s['google_product_category'] ); ?>" placeholder="e.g. 632" />
							<p class="description"><?php echo esc_html__( 'Optional taxonomy ID or path from Google’s product taxonomy. Leave empty to omit.', 'nh-merchant-feed' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="nh_mf_ship_country"><?php echo esc_html__( 'Shipping country override', 'nh-merchant-feed' ); ?></label></th>
						<td>
							<input type="text" class="small-text" maxlength="2" id="nh_mf_ship_country" name="<?php echo esc_attr( NH_MF_OPT ); ?>[shipping_country]" value="<?php echo esc_attr( (string) $s['shipping_country'] ); ?>" placeholder="<?php echo esc_attr( $country ); ?>" />
							<p class="description"><?php echo esc_html__( 'ISO country (DE, NO, …). Empty = auto from this shop domain / Woo base.', 'nh-merchant-feed' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="nh_mf_ship_price"><?php echo esc_html__( 'Flat shipping price in feed', 'nh-merchant-feed' ); ?></label></th>
						<td>
							<input type="text" class="small-text" id="nh_mf_ship_price" name="<?php echo esc_attr( NH_MF_OPT ); ?>[shipping_price]" value="<?php echo esc_attr( (string) $s['shipping_price'] ); ?>" placeholder="" />
							<p class="description"><?php echo esc_html__( 'Optional. Leave empty if shipping is configured in Merchant Center instead.', 'nh-merchant-feed' ); ?></p>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>

			<hr />
			<h2><?php echo esc_html__( 'What the feed includes', 'nh-merchant-feed' ); ?></h2>
			<p><?php echo esc_html__( 'RSS 2.0 with Google namespace attributes: id, title, description, link, image_link, additional_image_link, availability, condition, price, sale_price, brand, gtin, mpn, identifier_exists, item_group_id, color, size, product_type, google_product_category, shipping.', 'nh-merchant-feed' ); ?></p>
			<p><?php echo esc_html__( 'GTIN from WooCommerce global unique ID when set; otherwise MPN falls back to SKU. Prices use the shop display tax setting and currency.', 'nh-merchant-feed' ); ?></p>
		</div>
		<?php
	}
}
