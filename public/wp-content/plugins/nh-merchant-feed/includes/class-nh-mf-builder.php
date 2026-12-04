<?php
/**
 * Build Google Merchant Center RSS 2.0 XML from WooCommerce products.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class NH_MF_Builder {

	/**
	 * Generate the feed file. Returns status array.
	 *
	 * @return array{ok:bool,items:int,skipped:int,path:string,error?:string}
	 */
	public static function generate() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return array(
				'ok'      => false,
				'items'   => 0,
				'skipped' => 0,
				'path'    => '',
				'error'   => 'WooCommerce not active',
			);
		}

		$settings = NH_MF_Settings::get();
		$path     = NH_MF_Settings::feed_filepath();
		$dir      = dirname( $path );

		if ( ! wp_mkdir_p( $dir ) ) {
			return array(
				'ok'      => false,
				'items'   => 0,
				'skipped' => 0,
				'path'    => $path,
				'error'   => 'Could not create feed directory',
			);
		}

		$tmp = $path . '.tmp';
		$fh  = fopen( $tmp, 'wb' );
		if ( ! $fh ) {
			return array(
				'ok'      => false,
				'items'   => 0,
				'skipped' => 0,
				'path'    => $path,
				'error'   => 'Could not open temp feed file',
			);
		}

		$currency = get_woocommerce_currency();
		$country  = NH_MF_Settings::target_country( $settings );
		$title    = wp_strip_all_tags( get_bloginfo( 'name' ) ) . ' Google Merchant Feed';
		$link     = home_url( '/' );
		$desc     = sprintf(
			/* translators: %s: shop country code */
			'Product feed for Google Merchant Center (%s)',
			$country
		);

		fwrite( $fh, '<?xml version="1.0" encoding="UTF-8"?>' . "\n" );
		fwrite( $fh, '<rss version="2.0" xmlns:g="http://base.google.com/ns/1.0">' . "\n" );
		fwrite( $fh, "  <channel>\n" );
		fwrite( $fh, '    <title>' . self::esc_text( $title ) . "</title>\n" );
		fwrite( $fh, '    <link>' . self::esc_text( $link ) . "</link>\n" );
		fwrite( $fh, '    <description>' . self::esc_text( $desc ) . "</description>\n" );

		$items   = 0;
		$skipped = 0;
		$page    = 1;
		$batch   = (int) $settings['batch_size'];

		do {
			$query = new WP_Query(
				array(
					'post_type'              => 'product',
					'post_status'            => 'publish',
					'posts_per_page'         => $batch,
					'paged'                  => $page,
					'fields'                 => 'ids',
					'orderby'                => 'ID',
					'order'                  => 'ASC',
					'no_found_rows'          => false,
					'update_post_meta_cache' => true,
					'update_post_term_cache' => true,
				)
			);

			foreach ( $query->posts as $product_id ) {
				$product = wc_get_product( $product_id );
				if ( ! $product instanceof WC_Product ) {
					$skipped++;
					continue;
				}

				if ( 'variable' === $product->get_type() && ! empty( $settings['include_variations'] ) ) {
					$children = $product->get_children();
					if ( empty( $children ) ) {
						$skipped++;
						continue;
					}
					foreach ( $children as $variation_id ) {
						$variation = wc_get_product( $variation_id );
						if ( ! $variation instanceof WC_Product_Variation || 'publish' !== $variation->get_status() ) {
							$skipped++;
							continue;
						}
						$xml = self::item_xml( $variation, $product, $settings, $currency, $country );
						if ( $xml === '' ) {
							$skipped++;
							continue;
						}
						fwrite( $fh, $xml );
						$items++;
					}
					continue;
				}

				if ( $product->is_type( 'variable' ) ) {
					// Variations disabled: skip parent (no purchasable single offer).
					$skipped++;
					continue;
				}

				$xml = self::item_xml( $product, null, $settings, $currency, $country );
				if ( $xml === '' ) {
					$skipped++;
					continue;
				}
				fwrite( $fh, $xml );
				$items++;
			}

			$found = (int) $query->max_num_pages;
			wp_reset_postdata();
			$page++;
		} while ( $page <= $found );

		fwrite( $fh, "  </channel>\n</rss>\n" );
		fclose( $fh );

		if ( ! rename( $tmp, $path ) ) {
			@unlink( $tmp );
			return array(
				'ok'      => false,
				'items'   => $items,
				'skipped' => $skipped,
				'path'    => $path,
				'error'   => 'Could not move temp feed into place',
			);
		}

		$status = array(
			'generated_at' => time(),
			'items'        => $items,
			'skipped'      => $skipped,
			'path'         => $path,
			'url'          => NH_MF_Settings::feed_public_url(),
			'file_url'     => NH_MF_Settings::feed_file_url(),
			'bytes'        => file_exists( $path ) ? filesize( $path ) : 0,
		);
		update_option( NH_MF_STATUS_OPT, $status, false );

		return array(
			'ok'      => true,
			'items'   => $items,
			'skipped' => $skipped,
			'path'    => $path,
		);
	}

	/**
	 * One <item> block, or empty string if the offer should be skipped.
	 *
	 * @param WC_Product      $product   Product or variation.
	 * @param WC_Product|null $parent    Parent for variations.
	 * @param array           $settings  Settings.
	 * @param string          $currency  Currency code.
	 * @param string          $country   Target country.
	 * @return string
	 */
	public static function item_xml( $product, $parent, array $settings, $currency, $country ) {
		if ( ! $product instanceof WC_Product ) {
			return '';
		}

		$visibility = $product->get_catalog_visibility();
		if ( 'hidden' === $visibility ) {
			return '';
		}

		$availability = self::availability( $product );
		if ( 'out_of_stock' === $availability && empty( $settings['include_out_of_stock'] ) ) {
			return '';
		}

		$image = self::image_url( $product, $parent );
		if ( $image === '' ) {
			return '';
		}

		$price = self::price_amount( $product );
		if ( $price === null || $price < 0 ) {
			return '';
		}

		$id = self::offer_id( $product );
		if ( $id === '' ) {
			return '';
		}

		$title = self::title( $product, $parent );
		$desc  = self::description( $product, $parent );
		$link  = get_permalink( $parent ? $parent->get_id() : $product->get_id() );
		if ( $product->is_type( 'variation' ) && $parent ) {
			$link = $product->get_permalink();
		}

		$brand = self::brand( $parent ? $parent : $product, $settings );
		$gtin  = self::gtin( $product );
		$mpn   = self::mpn( $product );

		$lines   = array();
		$lines[] = '    <item>';
		$lines[] = '      <g:id>' . self::esc_text( $id ) . '</g:id>';
		$lines[] = '      <g:title>' . self::esc_text( $title ) . '</g:title>';
		$lines[] = '      <g:description>' . self::esc_text( $desc ) . '</g:description>';
		$lines[] = '      <g:link>' . self::esc_text( $link ) . '</g:link>';
		$lines[] = '      <g:image_link>' . self::esc_text( $image ) . '</g:image_link>';

		foreach ( self::additional_images( $product, $parent ) as $extra ) {
			$lines[] = '      <g:additional_image_link>' . self::esc_text( $extra ) . '</g:additional_image_link>';
		}

		$lines[] = '      <g:availability>' . self::esc_text( $availability ) . '</g:availability>';
		$lines[] = '      <g:condition>new</g:condition>';

		// Google: price = regular (or current); sale_price = discounted amount when on sale.
		$regular = self::regular_price_amount( $product );
		$sale    = $product->get_sale_price();
		if ( $sale !== '' && $regular !== null && (float) $regular > (float) $price ) {
			$lines[] = '      <g:price>' . self::esc_text( self::format_price( $regular, $currency ) ) . '</g:price>';
			$lines[] = '      <g:sale_price>' . self::esc_text( self::format_price( $price, $currency ) ) . '</g:sale_price>';
		} else {
			$lines[] = '      <g:price>' . self::esc_text( self::format_price( $price, $currency ) ) . '</g:price>';
		}

		if ( $brand !== '' ) {
			$lines[] = '      <g:brand>' . self::esc_text( $brand ) . '</g:brand>';
		}

		if ( $gtin !== '' ) {
			$lines[] = '      <g:gtin>' . self::esc_text( $gtin ) . '</g:gtin>';
		}
		if ( $mpn !== '' ) {
			$lines[] = '      <g:mpn>' . self::esc_text( $mpn ) . '</g:mpn>';
		}
		if ( $gtin === '' && $mpn === '' ) {
			$lines[] = '      <g:identifier_exists>no</g:identifier_exists>';
		}

		if ( $product->is_type( 'variation' ) && $parent ) {
			$group = self::offer_id( $parent );
			if ( $group === '' ) {
				$group = (string) $parent->get_id();
			}
			$lines[] = '      <g:item_group_id>' . self::esc_text( $group ) . '</g:item_group_id>';

			$color = self::attribute_value( $product, array( 'color', 'colour', 'pa_color', 'pa_colour' ) );
			$size  = self::attribute_value( $product, array( 'size', 'pa_size' ) );
			if ( $color !== '' ) {
				$lines[] = '      <g:color>' . self::esc_text( $color ) . '</g:color>';
			}
			if ( $size !== '' ) {
				$lines[] = '      <g:size>' . self::esc_text( $size ) . '</g:size>';
			}
		}

		$product_type = self::product_type_path( $parent ? $parent : $product );
		if ( $product_type !== '' ) {
			$lines[] = '      <g:product_type>' . self::esc_text( $product_type ) . '</g:product_type>';
		}

		if ( ! empty( $settings['google_product_category'] ) ) {
			$lines[] = '      <g:google_product_category>' . self::esc_text( (string) $settings['google_product_category'] ) . '</g:google_product_category>';
		}

		if ( $settings['shipping_price'] !== '' ) {
			$ship_country = $country;
			$lines[]      = '      <g:shipping>';
			$lines[]      = '        <g:country>' . self::esc_text( $ship_country ) . '</g:country>';
			$lines[]      = '        <g:price>' . self::esc_text( self::format_price( (float) $settings['shipping_price'], $currency ) ) . '</g:price>';
			$lines[]      = '      </g:shipping>';
		}

		$lines[] = '    </item>';

		return implode( "\n", $lines ) . "\n";
	}

	/**
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public static function offer_id( $product ) {
		$sku = trim( (string) $product->get_sku() );
		if ( $sku !== '' ) {
			return $sku;
		}
		return (string) $product->get_id();
	}

	/**
	 * @param WC_Product      $product Product.
	 * @param WC_Product|null $parent Parent.
	 * @return string
	 */
	public static function title( $product, $parent ) {
		$name = $product->get_name();
		$name = wp_strip_all_tags( $name );
		$name = preg_replace( '/\s+/u', ' ', $name );
		$name = trim( (string) $name );
		if ( function_exists( 'mb_substr' ) ) {
			return mb_substr( $name, 0, 150 );
		}
		return substr( $name, 0, 150 );
	}

	/**
	 * @param WC_Product      $product Product.
	 * @param WC_Product|null $parent Parent.
	 * @return string
	 */
	public static function description( $product, $parent ) {
		$source = $product;
		if ( $product->is_type( 'variation' ) && $parent ) {
			$short = $product->get_description();
			if ( trim( wp_strip_all_tags( (string) $short ) ) === '' ) {
				$source = $parent;
			}
		}

		$text = $source->get_short_description();
		if ( trim( wp_strip_all_tags( (string) $text ) ) === '' ) {
			$text = $source->get_description();
		}
		$text = wp_strip_all_tags( (string) $text );
		$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$text = preg_replace( '/\s+/u', ' ', $text );
		$text = trim( (string) $text );
		if ( $text === '' ) {
			$text = self::title( $product, $parent );
		}
		if ( function_exists( 'mb_substr' ) ) {
			return mb_substr( $text, 0, 5000 );
		}
		return substr( $text, 0, 5000 );
	}

	/**
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public static function availability( $product ) {
		$status = $product->get_stock_status();
		if ( 'instock' === $status ) {
			return 'in_stock';
		}
		if ( 'onbackorder' === $status ) {
			return 'backorder';
		}
		return 'out_of_stock';
	}

	/**
	 * Display price amount (tax as configured for the shop).
	 *
	 * @param WC_Product $product Product.
	 * @return float|null
	 */
	public static function price_amount( $product ) {
		$raw = $product->get_price();
		if ( $raw === '' || $raw === null ) {
			return null;
		}
		$amount = (float) wc_get_price_to_display( $product, array( 'price' => $raw ) );
		return round( $amount, wc_get_price_decimals() );
	}

	/**
	 * @param WC_Product $product Product.
	 * @return float|null
	 */
	public static function regular_price_amount( $product ) {
		$raw = $product->get_regular_price();
		if ( $raw === '' || $raw === null ) {
			return null;
		}
		$amount = (float) wc_get_price_to_display( $product, array( 'price' => $raw ) );
		return round( $amount, wc_get_price_decimals() );
	}

	/**
	 * @param float  $amount Amount.
	 * @param string $currency Currency.
	 * @return string
	 */
	public static function format_price( $amount, $currency ) {
		return number_format( (float) $amount, 2, '.', '' ) . ' ' . $currency;
	}

	/**
	 * @param WC_Product      $product Product.
	 * @param WC_Product|null $parent Parent.
	 * @return string
	 */
	public static function image_url( $product, $parent ) {
		$id = $product->get_image_id();
		if ( ! $id && $parent ) {
			$id = $parent->get_image_id();
		}
		if ( ! $id ) {
			return '';
		}
		$url = wp_get_attachment_url( $id );
		return $url ? (string) $url : '';
	}

	/**
	 * @param WC_Product      $product Product.
	 * @param WC_Product|null $parent Parent.
	 * @return string[]
	 */
	public static function additional_images( $product, $parent ) {
		$ids = $product->get_gallery_image_ids();
		if ( empty( $ids ) && $parent ) {
			$ids = $parent->get_gallery_image_ids();
		}
		$out   = array();
		$count = 0;
		foreach ( (array) $ids as $id ) {
			if ( $count >= 10 ) {
				break;
			}
			$url = wp_get_attachment_url( $id );
			if ( $url ) {
				$out[] = (string) $url;
				$count++;
			}
		}
		return $out;
	}

	/**
	 * @param WC_Product          $product Product.
	 * @param array<string,mixed> $settings Settings.
	 * @return string
	 */
	public static function brand( $product, array $settings ) {
		$terms = get_the_terms( $product->get_id(), 'product_brand' );
		if ( is_array( $terms ) ) {
			foreach ( $terms as $term ) {
				$name = trim( wp_strip_all_tags( $term->name ) );
				if ( $name !== '' ) {
					return $name;
				}
			}
		}
		$fallback = isset( $settings['brand_fallback'] ) ? trim( (string) $settings['brand_fallback'] ) : 'Norhage';
		return $fallback !== '' ? $fallback : 'Norhage';
	}

	/**
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public static function gtin( $product ) {
		if ( is_callable( array( $product, 'get_global_unique_id' ) ) ) {
			$gtin = trim( (string) $product->get_global_unique_id() );
			if ( $gtin !== '' ) {
				return preg_replace( '/\D+/', '', $gtin );
			}
		}
		foreach ( array( '_gtin', 'gtin', '_ean', 'ean', '_barcode' ) as $key ) {
			$val = $product->get_meta( $key, true );
			$val = is_string( $val ) ? preg_replace( '/\D+/', '', $val ) : '';
			if ( $val !== '' ) {
				return $val;
			}
		}
		return '';
	}

	/**
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public static function mpn( $product ) {
		foreach ( array( '_mpn', 'mpn' ) as $key ) {
			$val = $product->get_meta( $key, true );
			if ( is_string( $val ) && trim( $val ) !== '' ) {
				return trim( $val );
			}
		}
		$sku = trim( (string) $product->get_sku() );
		return $sku;
	}

	/**
	 * @param WC_Product $product Product.
	 * @param string[]   $keys Attribute keys.
	 * @return string
	 */
	public static function attribute_value( $product, array $keys ) {
		foreach ( $keys as $key ) {
			$val = $product->get_attribute( $key );
			if ( is_string( $val ) && trim( $val ) !== '' ) {
				return trim( wp_strip_all_tags( $val ) );
			}
		}
		return '';
	}

	/**
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public static function product_type_path( $product ) {
		$terms = get_the_terms( $product->get_id(), 'product_cat' );
		if ( ! is_array( $terms ) || empty( $terms ) ) {
			return '';
		}
		$term = $terms[0];
		$names = array();
		$walk  = $term;
		$guard = 0;
		while ( $walk && $guard < 8 ) {
			array_unshift( $names, $walk->name );
			if ( ! $walk->parent ) {
				break;
			}
			$walk = get_term( $walk->parent, 'product_cat' );
			if ( ! $walk || is_wp_error( $walk ) ) {
				break;
			}
			$guard++;
		}
		return implode( ' > ', $names );
	}

	/**
	 * Escape text for XML element content.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public static function esc_text( $text ) {
		return htmlspecialchars( (string) $text, ENT_XML1 | ENT_QUOTES, 'UTF-8' );
	}
}
