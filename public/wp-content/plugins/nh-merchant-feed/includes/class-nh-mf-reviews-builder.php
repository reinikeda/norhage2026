<?php
/**
 * Build Google Product Reviews feed (schema 2.4) from 5-star WooCommerce reviews.
 *
 * Full feeds replace previous content in Merchant Center — always export every
 * eligible review. Rating-only comments (no written text) are skipped.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class NH_MF_Reviews_Builder {

	/**
	 * Generate the reviews XML file.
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
		$path     = NH_MF_Settings::reviews_filepath();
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
				'error'   => 'Could not open temp reviews feed file',
			);
		}

		$publisher = self::publisher_name( $settings );
		$favicon   = self::favicon_url();
		$country   = NH_MF_Settings::target_country( $settings );
		$language  = self::review_language();

		fwrite( $fh, '<?xml version="1.0" encoding="UTF-8"?>' . "\n" );
		fwrite(
			$fh,
			'<feed xmlns:vc="http://www.w3.org/2007/XMLSchema-versioning"'
			. ' xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"'
			. ' xsi:noNamespaceSchemaLocation="http://www.google.com/shopping/reviews/schema/product/2.4/product_reviews.xsd">'
			. "\n"
		);
		fwrite( $fh, "  <version>2.4</version>\n" );
		fwrite( $fh, "  <publisher>\n" );
		fwrite( $fh, '    <name>' . NH_MF_Builder::esc_text( $publisher ) . "</name>\n" );
		if ( $favicon !== '' ) {
			fwrite( $fh, '    <favicon>' . NH_MF_Builder::esc_text( $favicon ) . "</favicon>\n" );
		}
		fwrite( $fh, "  </publisher>\n" );
		fwrite( $fh, "  <reviews>\n" );

		$items   = 0;
		$skipped = 0;
		$page    = 1;
		$batch   = max( 50, min( 200, (int) $settings['batch_size'] ) );

		do {
			$comments = get_comments(
				array(
					'status'                     => 'approve',
					'type'                       => 'review',
					'post_type'                  => 'product',
					'meta_key'                   => 'rating',
					'meta_value'                 => '5',
					'number'                     => $batch,
					'offset'                     => ( $page - 1 ) * $batch,
					'orderby'                    => 'comment_ID',
					'order'                      => 'ASC',
					'no_found_rows'              => true,
					'update_comment_meta_cache'  => true,
					'update_comment_post_cache'  => true,
				)
			);

			$count = is_array( $comments ) ? count( $comments ) : 0;
			if ( $count === 0 ) {
				break;
			}

			foreach ( $comments as $comment ) {
				$xml = self::review_xml( $comment, $settings, $country, $language );
				if ( $xml === '' ) {
					$skipped++;
					continue;
				}
				fwrite( $fh, $xml );
				$items++;
			}

			$page++;
		} while ( $count >= $batch );

		fwrite( $fh, "  </reviews>\n</feed>\n" );
		fclose( $fh );

		if ( ! rename( $tmp, $path ) ) {
			@unlink( $tmp );
			return array(
				'ok'      => false,
				'items'   => $items,
				'skipped' => $skipped,
				'path'    => $path,
				'error'   => 'Could not move temp reviews feed into place',
			);
		}

		$status = array(
			'generated_at' => time(),
			'items'        => $items,
			'skipped'      => $skipped,
			'path'         => $path,
			'url'          => NH_MF_Settings::reviews_public_url(),
			'file_url'     => NH_MF_Settings::reviews_file_url(),
			'bytes'        => file_exists( $path ) ? filesize( $path ) : 0,
		);
		update_option( NH_MF_REVIEWS_STATUS_OPT, $status, false );

		return array(
			'ok'      => true,
			'items'   => $items,
			'skipped' => $skipped,
			'path'    => $path,
		);
	}

	/**
	 * One <review> block, or empty string when the review should be skipped.
	 *
	 * @param WP_Comment|object   $comment  Comment.
	 * @param array<string,mixed> $settings Settings.
	 * @param string              $country  ISO country.
	 * @param string              $language BCP-47 / ISO language.
	 * @return string
	 */
	public static function review_xml( $comment, array $settings, $country, $language ) {
		if ( ! is_object( $comment ) || empty( $comment->comment_ID ) ) {
			return '';
		}

		$rating = get_comment_meta( (int) $comment->comment_ID, 'rating', true );
		if ( ! self::is_five_star( $rating ) ) {
			return '';
		}

		$content = self::plain_text( isset( $comment->comment_content ) ? $comment->comment_content : '' );
		if ( $content === '' ) {
			return '';
		}

		$product_id = isset( $comment->comment_post_ID ) ? (int) $comment->comment_post_ID : 0;
		if ( $product_id <= 0 || get_post_status( $product_id ) !== 'publish' ) {
			return '';
		}

		$product = wc_get_product( $product_id );
		if ( ! $product instanceof WC_Product ) {
			return '';
		}

		$product_url = get_permalink( $product_id );
		if ( ! is_string( $product_url ) || $product_url === '' ) {
			return '';
		}

		$author_raw = isset( $comment->comment_author ) ? wp_strip_all_tags( (string) $comment->comment_author ) : '';
		$author_raw = trim( $author_raw );
		$anonymous  = ( $author_raw === '' || 0 === strcasecmp( $author_raw, 'Anonymous' ) );
		$author     = $anonymous ? 'Anonymous' : $author_raw;

		$timestamp = self::review_timestamp( $comment );
		if ( $timestamp === '' ) {
			return '';
		}

		$verified = false;
		if ( function_exists( 'wc_review_is_from_verified_owner' ) ) {
			$verified = (bool) wc_review_is_from_verified_owner( (int) $comment->comment_ID );
		} else {
			$verified = (bool) get_comment_meta( (int) $comment->comment_ID, 'verified', true );
		}

		$brand = NH_MF_Builder::brand( $product, $settings );
		$gtin  = NH_MF_Builder::gtin( $product );
		$mpn   = NH_MF_Builder::mpn( $product );
		$sku   = trim( (string) $product->get_sku() );
		$name  = trim( wp_strip_all_tags( $product->get_name() ) );

		$lines   = array();
		$lines[] = '    <review>';
		$lines[] = '      <review_id>' . NH_MF_Builder::esc_text( (string) (int) $comment->comment_ID ) . '</review_id>';
		$lines[] = '      <reviewer>';
		if ( $anonymous ) {
			$lines[] = '        <name is_anonymous="true">' . NH_MF_Builder::esc_text( $author ) . '</name>';
		} else {
			$lines[] = '        <name>' . NH_MF_Builder::esc_text( $author ) . '</name>';
		}
		$lines[] = '      </reviewer>';
		if ( $verified ) {
			$lines[] = '      <is_verified_purchase>true</is_verified_purchase>';
		}
		$lines[] = '      <review_timestamp>' . NH_MF_Builder::esc_text( $timestamp ) . '</review_timestamp>';
		$lines[] = '      <content>' . NH_MF_Builder::esc_text( $content ) . '</content>';
		if ( $language !== '' ) {
			$lines[] = '      <review_language>' . NH_MF_Builder::esc_text( $language ) . '</review_language>';
		}
		if ( $country !== '' ) {
			$lines[] = '      <review_country>' . NH_MF_Builder::esc_text( $country ) . '</review_country>';
		}
		$lines[] = '      <review_url type="group">' . NH_MF_Builder::esc_text( $product_url ) . '</review_url>';
		$lines[] = '      <ratings>';
		$lines[] = '        <overall min="1" max="5">5</overall>';
		$lines[] = '      </ratings>';
		$lines[] = '      <products>';
		$lines[] = '        <product>';
		$lines[] = '          <product_ids>';
		if ( $gtin !== '' ) {
			$lines[] = '            <gtins>';
			$lines[] = '              <gtin>' . NH_MF_Builder::esc_text( $gtin ) . '</gtin>';
			$lines[] = '            </gtins>';
		}
		if ( $mpn !== '' ) {
			$lines[] = '            <mpns>';
			$lines[] = '              <mpn>' . NH_MF_Builder::esc_text( $mpn ) . '</mpn>';
			$lines[] = '            </mpns>';
		}
		if ( $sku !== '' ) {
			$lines[] = '            <skus>';
			$lines[] = '              <sku>' . NH_MF_Builder::esc_text( $sku ) . '</sku>';
			$lines[] = '            </skus>';
		}
		if ( $brand !== '' ) {
			$lines[] = '            <brands>';
			$lines[] = '              <brand>' . NH_MF_Builder::esc_text( $brand ) . '</brand>';
			$lines[] = '            </brands>';
		}
		$lines[] = '          </product_ids>';
		if ( $name !== '' ) {
			$lines[] = '          <product_name>' . NH_MF_Builder::esc_text( $name ) . '</product_name>';
		}
		$lines[] = '          <product_url>' . NH_MF_Builder::esc_text( $product_url ) . '</product_url>';
		$lines[] = '        </product>';
		$lines[] = '      </products>';
		$lines[] = '    </review>';

		return implode( "\n", $lines ) . "\n";
	}

	/**
	 * @param mixed $rating Comment meta.
	 * @return bool
	 */
	public static function is_five_star( $rating ) {
		if ( $rating === '' || $rating === null ) {
			return false;
		}
		return (int) round( (float) $rating ) === 5;
	}

	/**
	 * Strip HTML / collapse whitespace for review content.
	 *
	 * @param mixed $content Comment content.
	 * @return string
	 */
	public static function plain_text( $content ) {
		$text = (string) $content;
		if ( $text === '' ) {
			return '';
		}
		$text = preg_replace( '/<br\s*\/?>/i', ' ', $text );
		$text = wp_strip_all_tags( $text, true );
		$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$text = str_replace( "\xC2\xA0", ' ', $text );
		$text = preg_replace( '/\s+/u', ' ', $text );
		return trim( (string) $text );
	}

	/**
	 * ISO-8601 timestamp in UTC.
	 *
	 * @param WP_Comment|object $comment Comment.
	 * @return string
	 */
	public static function review_timestamp( $comment ) {
		$gmt = '';
		if ( ! empty( $comment->comment_date_gmt ) && $comment->comment_date_gmt !== '0000-00-00 00:00:00' ) {
			$gmt = (string) $comment->comment_date_gmt;
		} elseif ( ! empty( $comment->comment_date ) && $comment->comment_date !== '0000-00-00 00:00:00' ) {
			try {
				$tz  = wp_timezone();
				$dt  = new DateTimeImmutable( (string) $comment->comment_date, $tz );
				$gmt = $dt->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' );
			} catch ( Exception $e ) {
				return '';
			}
		}
		if ( $gmt === '' ) {
			return '';
		}
		$gmt = str_replace( ' ', 'T', $gmt ) . 'Z';
		return $gmt;
	}

	/**
	 * @param array<string,mixed> $settings Settings.
	 * @return string
	 */
	public static function publisher_name( array $settings ) {
		$name = wp_strip_all_tags( get_bloginfo( 'name' ) );
		$name = trim( (string) $name );
		if ( $name !== '' ) {
			return $name;
		}
		$fallback = isset( $settings['brand_fallback'] ) ? trim( (string) $settings['brand_fallback'] ) : 'Norhage';
		return $fallback !== '' ? $fallback : 'Norhage';
	}

	/**
	 * @return string
	 */
	public static function favicon_url() {
		$icon_id = (int) get_option( 'site_icon' );
		if ( $icon_id > 0 ) {
			$url = wp_get_attachment_image_url( $icon_id, 'full' );
			if ( is_string( $url ) && $url !== '' ) {
				return $url;
			}
		}
		return '';
	}

	/**
	 * Two-letter language from the site locale (e.g. de_DE → de).
	 *
	 * @return string
	 */
	public static function review_language() {
		$locale = function_exists( 'determine_locale' ) ? determine_locale() : get_locale();
		$locale = strtolower( str_replace( '-', '_', (string) $locale ) );
		if ( preg_match( '/^([a-z]{2})/', $locale, $m ) ) {
			return $m[1];
		}
		return '';
	}
}
