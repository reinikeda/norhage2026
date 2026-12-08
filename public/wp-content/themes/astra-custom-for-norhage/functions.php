<?php
/**
 * Astra Custom for Norhage Theme functions and definitions
 *
 * @package Astra Custom for Norhage
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'CHILD_THEME_ASTRA_CUSTOM_FOR_NORHAGE_VERSION', '1.0.0' );

/* --------------------------------------------------------------------------
 * Core setup
 * ----------------------------------------------------------------------- */

/** Load textdomain, including fi ↔ fi_FI fallbacks. */
add_action( 'after_setup_theme', function () {
	$domain = 'nh-theme';
	$dir    = get_stylesheet_directory() . '/languages';
	load_theme_textdomain( $domain, $dir );

	$locale = function_exists( 'determine_locale' ) ? determine_locale() : get_locale();
	$try    = array( $locale );
	if ( strpos( $locale, '_' ) !== false ) {
		$try[] = substr( $locale, 0, strpos( $locale, '_' ) );
	} elseif ( 'fi' === $locale ) {
		$try[] = 'fi_FI';
	}

	foreach ( array_unique( $try ) as $code ) {
		$mofile = $dir . '/' . $code . '.mo';
		if ( is_readable( $mofile ) ) {
			load_textdomain( $domain, $mofile );
			return;
		}
	}
} );

/**
 * Scroll to top is useful on long pages. Astra's own switch is off in the
 * customizer, and the default corner sits under the filter pill and the
 * sticky add-to-cart, cart, and checkout bars.
 */
add_filter( 'astra_get_option_scroll-to-top-enable', '__return_true' );
add_filter( 'astra_get_option_scroll-to-top-on-devices', function () {
	return 'both';
} );
add_filter( 'gettext', function ( $translated, $text, $domain ) {
	if ( 'astra' === $domain && 'Scroll to Top' === $text ) {
		return __( 'Scroll to Top', 'nh-theme' );
	}
	return $translated;
}, 10, 3 );

/** Register menus */
function norhage_register_menus() {
	register_nav_menus( array(
		'primary'         => __( 'Primary Menu', 'nh-theme' ),
		'secondary'       => __( 'Secondary Menu', 'nh-theme' ),
		'footer_explore'  => __( 'Footer — Explore', 'nh-theme' ),
		'footer_bottom'   => __( 'Footer — Bottom Bar', 'nh-theme' ),
	) );
}
add_action( 'after_setup_theme', 'norhage_register_menus' );

/**
 * Locale-aware "Services" slug + URL helper.
 * Adjust the $map values to match the actual slugs you use per site.
 */
function nh_get_services_slug() {
	$locale = get_locale(); // e.g. 'lt_LT', 'nb_NO', 'sv_SE', 'de_DE', 'fi'

	$map = [
		// Lithuanian
		'lt_LT' => 'paslaugos',

		// Norwegian (Bokmål) – example, change if needed
		'nb_NO' => 'tjenester',

		// Swedish – example
		'sv_SE' => 'tjanster',

		// Finnish – example
		'fi' => 'palvelut',

		// German – example
		'de_DE' => 'leistungen',

		// Danis – example
		'da_DK' => 'tjenester',
	];

	$slug = isset( $map[ $locale ] ) ? $map[ $locale ] : 'services';

	/**
	 * Filter to allow per-site override without editing theme files.
	 *
	 * @param string $slug   The resolved slug (without slashes).
	 * @param string $locale Current site locale, e.g. 'lt_LT'.
	 */
	return apply_filters( 'nh_services_slug', $slug, $locale );
}

/**
 * Convenience helper: full URL to the Services page.
 */
function nh_get_services_url() {
	$slug = nh_get_services_slug();
	return home_url( '/' . trim( $slug, '/' ) . '/' );
}

if ( ! function_exists( 'nh_get_faq_url' ) ) {
	/**
	 * Get FAQ page URL in a translatable way.
	 *
	 * Default: looks for a page with slug "frequently-asked-questions-faq"
	 * (translated via .po). If the page is not found, falls back to home_url() with that slug.
	 *
	 * You can override via the `nh_get_faq_url` filter for WPML/Polylang, etc.
	 */
	function nh_get_faq_url() {
		// Translatable/default slug
		$slug = sanitize_title(
			_x( 'frequently-asked-questions-faq', 'Default FAQ page slug', 'nh-theme' )
		);

		$page = get_page_by_path( $slug );
		if ( $page ) {
			$url = get_permalink( $page );
		} else {
			// Fallback if page doesn’t exist (yet)
			$url = home_url( '/' . $slug . '/' );
		}

		return apply_filters( 'nh_get_faq_url', $url, $page, $slug );
	}
}

/* --------------------------------------------------------------------------
 * Assets
 * ----------------------------------------------------------------------- */

function norhage_asset_version( $relative_path ) {
	$path = get_stylesheet_directory() . $relative_path;
	return file_exists( $path ) ? filemtime( $path ) : wp_get_theme()->get( 'Version' );
}

require_once get_stylesheet_directory() . '/inc/performance.php';

function norhage_enqueue_assets() {
	wp_enqueue_style(
		'astra-custom-for-norhage-theme-css',
		get_stylesheet_directory_uri() . '/style.css',
		array( 'astra-theme-css' ),
		norhage_asset_version( '/style.css' )
	);

	wp_enqueue_style(
		'norhage-header-style',
		get_stylesheet_directory_uri() . '/assets/css/header.css',
		array( 'astra-custom-for-norhage-theme-css' ),
		norhage_asset_version( '/assets/css/header.css' )
	);

	$is_product = function_exists( 'is_product' ) && is_product();
	$is_cartish = function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() );
	$is_service = is_singular( 'service' ) || is_post_type_archive( 'service' );
	$is_blog    = is_home() || is_singular( 'post' ) || ( is_archive() && ! $is_service && ! is_post_type_archive( 'product' ) && ! ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() ) );

	if ( $is_product ) {
		wp_enqueue_style(
			'norhage-custom-style',
			get_stylesheet_directory_uri() . '/assets/css/product-page.css',
			array( 'astra-custom-for-norhage-theme-css' ),
			norhage_asset_version( '/assets/css/product-page.css' )
		);

		wp_enqueue_script(
			'nh-product-help-modal',
			get_stylesheet_directory_uri() . '/assets/js/nh-product-help-modal.js',
			array(),
			norhage_asset_version( '/assets/js/nh-product-help-modal.js' ),
			norhage_script_args()
		);

		wp_enqueue_script(
			'nh-product-gallery-note',
			get_stylesheet_directory_uri() . '/assets/js/product-gallery-note.js',
			array( 'jquery', 'wc-single-product' ),
			norhage_asset_version( '/assets/js/product-gallery-note.js' ),
			norhage_script_args()
		);

		wp_localize_script(
			'nh-product-gallery-note',
			'nhGallery',
			array(
				'imagesLabel' => __( 'Product images', 'nh-theme' ),
				'imageLabel'  => __( 'Image %1$d of %2$d', 'nh-theme' ),
				'videoLabel'  => __( 'Product video', 'nh-theme' ),
			)
		);
	}

	if ( $is_blog || is_singular( 'service' ) ) {
		wp_enqueue_style(
			'blog-custom-style',
			get_stylesheet_directory_uri() . '/assets/css/blog-style.css',
			array( 'astra-custom-for-norhage-theme-css' ),
			norhage_asset_version( '/assets/css/blog-style.css' )
		);
	}

	if ( $is_blog ) {
		wp_enqueue_style(
			'norhage-blog-reading',
			get_stylesheet_directory_uri() . '/assets/css/blog-reading.css',
			array( 'astra-custom-for-norhage-theme-css', 'blog-custom-style' ),
			norhage_asset_version( '/assets/css/blog-reading.css' )
		);
	}

	if ( $is_service ) {
		$service_deps = array( 'astra-custom-for-norhage-theme-css' );
		if ( is_singular( 'service' ) ) {
			$service_deps[] = 'blog-custom-style';
		}
		wp_enqueue_style(
			'norhage-services',
			get_stylesheet_directory_uri() . '/assets/css/services.css',
			$service_deps,
			norhage_asset_version( '/assets/css/services.css' )
		);
	}

	if ( function_exists( 'nh_contact_is_contact_page' ) && nh_contact_is_contact_page() ) {
		wp_enqueue_style(
			'norhage-contact',
			get_stylesheet_directory_uri() . '/assets/css/contact.css',
			array( 'astra-custom-for-norhage-theme-css' ),
			norhage_asset_version( '/assets/css/contact.css' )
		);
	}

	if ( function_exists( 'nh_about_is_about_page' ) && nh_about_is_about_page() ) {
		wp_enqueue_style(
			'norhage-about',
			get_stylesheet_directory_uri() . '/assets/css/about.css',
			array( 'astra-custom-for-norhage-theme-css' ),
			norhage_asset_version( '/assets/css/about.css' )
		);
	}

	if ( $is_cartish ) {
		wp_enqueue_style(
			'custom-basket-css',
			get_stylesheet_directory_uri() . '/assets/css/basket.css',
			array( 'astra-custom-for-norhage-theme-css' ),
			norhage_asset_version( '/assets/css/basket.css' )
		);
	}

	wp_enqueue_script(
		'nh-crisp',
		get_stylesheet_directory_uri() . '/assets/js/nh-crisp.js',
		array(),
		norhage_asset_version( '/assets/js/nh-crisp.js' ),
		norhage_script_args()
	);

	wp_enqueue_script(
		'norhage-header-dynamic',
		get_stylesheet_directory_uri() . '/assets/js/header-dynamic.js',
		array(),
		norhage_asset_version( '/assets/js/header-dynamic.js' ),
		norhage_script_args()
	);

	if ( is_front_page() ) {
		wp_enqueue_script(
			'nh-home-hero-slider',
			get_stylesheet_directory_uri() . '/assets/js/home-hero-slider.js',
			array(),
			norhage_asset_version( '/assets/js/home-hero-slider.js' ),
			norhage_script_args()
		);
	}
}
add_action( 'wp_enqueue_scripts', 'norhage_enqueue_assets', 15 );

/* --------------------------------------------------------------------------
 * Header: utility bar + compact header include
 * ----------------------------------------------------------------------- */
add_action( 'astra_masthead_bottom', function () {
    locate_template( 'template-parts/headers/header-main.php', true, false );
}, 12 );

/* Woo cart badge fragment */
add_filter( 'woocommerce_add_to_cart_fragments', function ( $fragments ) {
    $count = ( function_exists( 'WC' ) && WC()->cart ) ? (int) WC()->cart->get_cart_contents_count() : 0;
    $fragments['span.nh-cart-badge'] =
        '<span class="nh-cart-badge" aria-hidden="true" data-count="' . esc_attr( $count ) . '">' .
            esc_html( $count ) .
        '</span>';
    return $fragments;
} );

/* --------------------------------------------------------------------------
 * HERO injection (templates live in template-parts/headers/*)
 * Helpers come from /inc/hero.php
 * ----------------------------------------------------------------------- */
add_action( 'astra_header_after', function () {
	if ( function_exists( 'is_shop' ) && ( is_shop() || is_product_category() || is_product_tag() || is_product() ) ) {
		return; // no hero on shop/product surfaces
	}
	if ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() ) ) {
		return; // keep cart/checkout above the fold on mobile
	}

	$data = array(
		'bg'    => function_exists('nhhb_get_hero_image_url') ? nhhb_get_hero_image_url() : '',
		'title' => function_exists('nhhb_get_hero_title') ? nhhb_get_hero_title() : get_bloginfo('name'),
	);

	set_query_var( 'nhhb_hero', $data );

	if ( is_front_page() ) {
		locate_template( 'template-parts/headers/hero-home.php', true, false );
	} else {
		locate_template( 'template-parts/headers/hero-page.php', true, false );
	}
}, 20 );

/* --------------------------------------------------------------------------
 * Woo: subcategory grid on product category
 * ----------------------------------------------------------------------- */
add_action( 'woocommerce_before_shop_loop', 'show_subcategories_grid', 10 );
function show_subcategories_grid() {
	if ( ! is_product_category() ) return;

	$category = get_queried_object();
	$args = array(
		'taxonomy'   => 'product_cat',
		'child_of'   => $category->term_id,
		'hide_empty' => false,
		'parent'     => $category->term_id,
	);
	$subcategories = get_terms( $args );

	if ( ! empty( $subcategories ) ) {
		echo '<div class="subcategory-grid" data-nh-subcats>';
		echo '<div class="subcategory-head">';
		echo '<h2 class="subcategory-title">' . esc_html__( 'Shop by Category', 'nh-theme' ) . '</h2>';
		echo '<div class="subcategory-arrows is-idle" role="group" aria-label="' . esc_attr__( 'Scroll categories', 'nh-theme' ) . '">';
		echo '<button type="button" class="subcategory-prev" aria-label="' . esc_attr__( 'Previous categories', 'nh-theme' ) . '" aria-disabled="true">';
		echo '<span aria-hidden="true">&#8249;</span></button>';
		echo '<button type="button" class="subcategory-next" aria-label="' . esc_attr__( 'Next categories', 'nh-theme' ) . '" aria-disabled="true">';
		echo '<span aria-hidden="true">&#8250;</span></button>';
		echo '</div></div>';
		echo '<div class="subcategory-items">';

		foreach ( $subcategories as $subcategory ) {
			$thumbnail_id = get_term_meta( $subcategory->term_id, 'thumbnail_id', true );

			echo '<div class="subcategory-item">';
			echo '<a href="' . esc_url( get_term_link( $subcategory ) ) . '">';
			if ( $thumbnail_id ) {
				echo wp_get_attachment_image(
					(int) $thumbnail_id,
					'woocommerce_thumbnail',
					false,
					array(
						'alt'      => $subcategory->name,
						'loading'  => 'lazy',
						'decoding' => 'async',
						'sizes'    => '(max-width: 768px) 42vw, 160px',
					)
				);
			} else {
				echo '<img src="' . esc_url( wc_placeholder_img_src( 'woocommerce_thumbnail' ) ) . '" alt="' . esc_attr( $subcategory->name ) . '" loading="lazy" decoding="async" width="300" height="300" />';
			}
			echo '<span>' . esc_html( $subcategory->name ) . '</span>';
			echo '</a></div>';
		}

		echo '</div></div>';
	}
}

/* --------------------------------------------------------------------------
 * Woo: Product category "Long description" field (term meta) + output after loop
 * ----------------------------------------------------------------------- */

/** Admin: add field (Create new category) */
add_action( 'product_cat_add_form_fields', function () { ?>
	<div class="form-field term-long-description-wrap">
		<label for="nh_long_description"><?php esc_html_e( 'Long description', 'nh-theme' ); ?></label>
		<textarea name="nh_long_description" id="nh_long_description" rows="8" cols="40"></textarea>
		<p class="description"><?php esc_html_e( 'Shown after the product list and pagination on the category page.', 'nh-theme' ); ?></p>
	</div>
<?php } );

/** Admin: edit field (Edit category) */
add_action( 'product_cat_edit_form_fields', function ( $term ) {
	$value = get_term_meta( $term->term_id, 'nh_long_description', true );
	?>
	<tr class="form-field term-long-description-wrap">
		<th scope="row">
			<label for="nh_long_description"><?php esc_html_e( 'Long description', 'nh-theme' ); ?></label>
		</th>
		<td>
			<?php
			// Use editor to allow formatting and links.
			wp_editor(
				(string) $value,
				'nh_long_description_editor',
				[
					'textarea_name' => 'nh_long_description',
					'textarea_rows' => 10,
					'media_buttons' => true,
					'teeny'         => false,
					'quicktags'     => true,
				]
			);
			?>
			<p class="description"><?php esc_html_e( 'Shown after the product list and pagination on the category page.', 'nh-theme' ); ?></p>
		</td>
	</tr>
	<?php
} );

/** Save term meta */
add_action( 'created_product_cat', 'nh_save_product_cat_long_description' );
add_action( 'edited_product_cat',  'nh_save_product_cat_long_description' );

function nh_save_product_cat_long_description( $term_id ) {
	if ( ! isset( $_POST['nh_long_description'] ) ) {
		return;
	}

	$value = wp_kses_post( $_POST['nh_long_description'] );

	if ( $value === '' ) {
		delete_term_meta( $term_id, 'nh_long_description' );
	} else {
		update_term_meta( $term_id, 'nh_long_description', $value );
	}
}

/** Frontend output: AFTER products + pagination */
add_action( 'woocommerce_after_shop_loop', function () {
	if ( ! is_product_category() ) return;

	$term = get_queried_object();
	if ( empty( $term ) || empty( $term->term_id ) ) return;

	$long = trim( (string) get_term_meta( $term->term_id, 'nh_long_description', true ) );
	if ( $long === '' ) return;

	echo '<section class="nh-cat-long-description" aria-label="' . esc_attr__( 'Category long description', 'nh-theme' ) . '">';
	echo wpautop( $long );
	echo '</section>';
}, 20 ); // 20 = after pagination (pagination is usually priority 10)

/* --------------------------------------------------------------------------
 * Feature modules (keep functions.php light)
 * ----------------------------------------------------------------------- */
require_once get_stylesheet_directory() . '/inc/attachment-alt.php';
require_once get_stylesheet_directory() . '/inc/search.php';
require_once get_stylesheet_directory() . '/inc/meta-boxes.php';
require_once get_stylesheet_directory() . '/inc/downloads-csv.php';
require_once get_stylesheet_directory() . '/inc/integer-gross.php';
require_once get_stylesheet_directory() . '/inc/eur-superscript.php';
require_once get_stylesheet_directory() . '/inc/product-customize.php';
require_once get_stylesheet_directory() . '/inc/variable-price.php';
require_once get_stylesheet_directory() . '/inc/product-brand.php';
require_once get_stylesheet_directory() . '/inc/sticky-atc.php';
require_once get_stylesheet_directory() . '/inc/bundle-box.php';
require_once get_stylesheet_directory() . '/inc/bundle-box-csv.php';
require_once get_stylesheet_directory() . '/inc/sale-category-sync.php';
require_once get_stylesheet_directory() . '/inc/basket-customize.php';
require_once get_stylesheet_directory() . '/inc/cart-ux.php';
require_once get_stylesheet_directory() . '/inc/checkout-ux.php';
require_once get_stylesheet_directory() . '/inc/checkout-newsletter.php';
require_once get_stylesheet_directory() . '/inc/order-attributes.php';
require_once get_stylesheet_directory() . '/inc/hero.php';
require_once get_stylesheet_directory() . '/inc/blog.php';
require_once get_stylesheet_directory() . '/inc/services.php';
require_once get_stylesheet_directory() . '/inc/contact-page.php';
require_once get_stylesheet_directory() . '/inc/about-page.php';
require_once get_stylesheet_directory() . '/inc/important-notes.php';
require_once get_stylesheet_directory() . '/inc/important-notes-admin.php';
require_once get_stylesheet_directory() . '/inc/important-notes-output.php';
require_once get_stylesheet_directory() . '/inc/feature-box.php';
require_once get_stylesheet_directory() . '/inc/feature-box-admin.php';
require_once get_stylesheet_directory() . '/inc/feature-box-output.php';
require_once get_stylesheet_directory() . '/inc/product-breadcrumb.php';
require_once get_stylesheet_directory() . '/inc/product-summary-order.php';
require_once get_stylesheet_directory() . '/inc/product-content-sections.php';
require_once get_stylesheet_directory() . '/inc/delivery-time.php';
require_once get_stylesheet_directory() . '/inc/faq-data.php';
require_once get_stylesheet_directory() . '/inc/faq.php';
require_once get_stylesheet_directory() . '/inc/faq-admin.php';
require_once get_stylesheet_directory() . '/inc/faq-csv.php';
require_once get_stylesheet_directory() . '/inc/sample-order.php';
require_once get_stylesheet_directory() . '/inc/seo.php';
require_once get_stylesheet_directory() . '/inc/catalog-nofollow.php';
require_once get_stylesheet_directory() . '/inc/catalog-button.php';
require_once get_stylesheet_directory() . '/inc/catalog-highlight.php';
require_once get_stylesheet_directory() . '/inc/404.php';
require_once get_stylesheet_directory() . '/inc/product-gallery-video.php';

/* --------------------------------------------------------------------------
 * Secondary product title + optional logo
 * ----------------------------------------------------------------------- */

// Enqueue WP media uploader on product edit screen
add_action( 'admin_enqueue_scripts', function( $hook ) {
    if ( ! in_array( $hook, [ 'post.php', 'post-new.php' ] ) ) return;
    $screen = get_current_screen();
    if ( ! $screen || $screen->post_type !== 'product' ) return;
    wp_enqueue_media();
} );

// Editor field
add_action( 'edit_form_after_title', function( $post ) {
    if ( $post->post_type !== 'product' ) return;

    $title = get_post_meta( $post->ID, '_secondary_product_title', true );
    $logo  = get_post_meta( $post->ID, '_secondary_product_title_logo', true );
    wp_nonce_field( 'secondary_product_title_nonce', 'secondary_product_title_nonce' );

    echo '<div style="margin:12px 0;padding:10px 12px;border:1px solid #dcdcde;background:#fff;border-radius:4px;">';
    echo '<label style="font-weight:600;display:block;margin-bottom:6px;">' . esc_html__( 'Secondary product title', 'nh-theme' ) . '</label>';

    echo '<div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">';

    // Logo preview + upload
    echo '<div style="display:flex;align-items:center;gap:8px;">';
    $preview_style = $logo ? '' : 'display:none;';
    echo '<img id="spt_logo_preview" src="' . esc_url( $logo ? wp_get_attachment_image_url( $logo, 'thumbnail' ) : '' ) . '" style="' . $preview_style . 'height:36px;width:auto;border:1px solid #dcdcde;border-radius:3px;padding:2px;" />';
    echo '<input type="hidden" id="spt_logo_id" name="secondary_product_title_logo" value="' . esc_attr( $logo ) . '" />';
    echo '<button type="button" id="spt_logo_upload" class="button">' . esc_html__( 'Logo', 'nh-theme' ) . '</button>';
    if ( $logo ) {
        echo '<button type="button" id="spt_logo_remove" class="button" style="color:#b32d2e;">✕</button>';
    } else {
        echo '<button type="button" id="spt_logo_remove" class="button" style="color:#b32d2e;display:none;">✕</button>';
    }
    echo '</div>';

    // Title text input
    echo '<input type="text" id="secondary_product_title" name="secondary_product_title" value="' . esc_attr( $title ) . '" class="widefat" style="flex:1;min-width:200px;" />';

    echo '</div>'; // flex row
    echo '</div>'; // wrapper

    ?>
    <script>
    jQuery(function($){
        var frame;
        $('#spt_logo_upload').on('click', function(e){
            e.preventDefault();
            if ( frame ) { frame.open(); return; }
            frame = wp.media({ title: '<?php echo esc_js( __( 'Select Logo', 'nh-theme' ) ); ?>', button: { text: '<?php echo esc_js( __( 'Use this logo', 'nh-theme' ) ); ?>' }, multiple: false, library: { type: 'image' } });
            frame.on('select', function(){
                var att = frame.state().get('selection').first().toJSON();
                $('#spt_logo_id').val( att.id );
                $('#spt_logo_preview').attr('src', att.sizes && att.sizes.thumbnail ? att.sizes.thumbnail.url : att.url ).show();
                $('#spt_logo_remove').show();
            });
            frame.open();
        });
        $('#spt_logo_remove').on('click', function(e){
            e.preventDefault();
            $('#spt_logo_id').val('');
            $('#spt_logo_preview').hide().attr('src','');
            $(this).hide();
        });
    });
    </script>
    <?php
} );

// Save
add_action( 'save_post_product', function( $post_id ) {
    if ( ! isset( $_POST['secondary_product_title_nonce'] ) || ! wp_verify_nonce( $_POST['secondary_product_title_nonce'], 'secondary_product_title_nonce' ) ) return;
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
    if ( ! current_user_can( 'edit_post', $post_id ) ) return;

    $val  = isset( $_POST['secondary_product_title'] ) ? sanitize_text_field( $_POST['secondary_product_title'] ) : '';
    $logo = isset( $_POST['secondary_product_title_logo'] ) ? absint( $_POST['secondary_product_title_logo'] ) : 0;

    update_post_meta( $post_id, '_secondary_product_title', $val );
    if ( $logo ) {
        update_post_meta( $post_id, '_secondary_product_title_logo', $logo );
    } else {
        delete_post_meta( $post_id, '_secondary_product_title_logo' );
    }
} );

// Helper to render the title block
function nh_secondary_title_html( $post_id ) {
    $secondary = get_post_meta( $post_id, '_secondary_product_title', true );
    if ( ! $secondary ) return;

    $logo_id = get_post_meta( $post_id, '_secondary_product_title_logo', true );
    $logo_html = '';
    if ( $logo_id ) {
        $logo_html = wp_get_attachment_image( $logo_id, [ 999, 36 ], false, [
            'class' => 'product-secondary-title__logo',
            'alt'   => nh_get_attachment_alt( $logo_id, $secondary ),
        ] );
    }

    echo '<h2 class="product-secondary-title' . ( $logo_html ? ' has-logo' : '' ) . '">'
        . $logo_html
        . '<span>' . esc_html( $secondary ) . '</span>'
        . '</h2>';
}

add_action( 'astra_woo_shop_title_after',   function() { nh_secondary_title_html( get_the_ID() ); }, 10 );
add_action( 'astra_woo_single_title_after', function() { nh_secondary_title_html( get_the_ID() ); }, 10 );

/* --------------------------------------------------------------------------
 * Footer
 * ----------------------------------------------------------------------- */
add_action('after_setup_theme', function () {
	register_nav_menus([
		'footer_shop'      => __('Footer — Shop Categories', 'nh-theme'),
		'footer_secondary' => __('Footer — Secondary (Services, Blog, Contact)', 'nh-theme'),
		'footer_legal'     => __('Footer — Legal/Policies', 'nh-theme'),
	]);
});

add_filter('astra_enable_footer_widget', '__return_false');
add_filter('astra_footer_copyright', '__return_false');

add_action('astra_footer', function () {
	get_template_part('template-parts/footer/footer');
}, 5);

/* --------------------------------------------------------------------------
 * Misc
 * ----------------------------------------------------------------------- */
function astra_child_enqueue_scripts() {
	if ( ! function_exists( 'is_shop' ) ) {
		return;
	}
	if ( ! ( is_shop() || is_product_taxonomy() ) ) {
		return;
	}

	wp_enqueue_script(
		'category-toggle',
		get_stylesheet_directory_uri() . '/assets/js/category-toggle.js',
		array(),
		norhage_asset_version( '/assets/js/category-toggle.js' ),
		norhage_script_args()
	);

	if ( is_product_category() ) {
		wp_enqueue_script(
			'nh-subcategory-scroll',
			get_stylesheet_directory_uri() . '/assets/js/subcategory-scroll.js',
			array(),
			norhage_asset_version( '/assets/js/subcategory-scroll.js' ),
			norhage_script_args()
		);
	}
}
add_action( 'wp_enqueue_scripts', 'astra_child_enqueue_scripts' );

add_filter( 'woocommerce_product_categories_widget_args', function( $args ) {
	$uncategorized_id = get_option( 'default_product_cat' );
	$args['exclude']  = array( $uncategorized_id );
	return $args;
} );

/**
 * Disable Astra Header Builder (we use our own header).
 *
 * Astra 4 hooks these as class methods, so the string callbacks often no-op.
 * The leftover CSS-hidden mobile nav then falls back to listing every page
 * (including Checkout). nh_seo_disable_page_list_menu_fallback() stops that.
 */
add_action( 'wp', function() {
	remove_action( 'astra_header', 'astra_header_builder_markup' );
	remove_action( 'astra_header', 'astra_mobile_header_markup' );
	remove_action( 'astra_masthead', 'astra_masthead_primary_template' );
} );

/** Hide page title/featured image on Pages so hero owns them */
add_action( 'wp', function () {
	if ( ! is_page() ) return;

	if ( function_exists( 'astra_entry_title' ) ) {
		remove_action( 'astra_entry_content_before', 'astra_entry_title', 10 );
	}
	if ( function_exists( 'astra_post_thumbnail' ) ) {
		remove_action( 'astra_entry_content_before', 'astra_post_thumbnail', 8 );
		remove_action( 'astra_entry_top',            'astra_post_thumbnail', 8 );
	}
} );

/* --------------------------------------------------------------------------
 * Order number
 * ----------------------------------------------------------------------- */

function nh_get_order_number_country_settings() {
    $language = get_locale();

    $language_settings = [
        'lt_LT' => [ 'prefix' => 'LT-', 'start' => 1000 ],
        'nb_NO' => [ 'prefix' => 'NO-', 'start' => 3000 ],
        'sv_SE' => [ 'prefix' => 'SE-', 'start' => 3000 ],
        'de_DE' => [ 'prefix' => 'DE-', 'start' => 3000 ],
        'fi' => [ 'prefix' => 'FI-', 'start' => 3000 ],
        'en_US' => [ 'prefix' => 'EU-', 'start' => 1000 ],
        'da_DK' => [ 'prefix' => 'DK-', 'start' => 0001 ],
    ];

    return isset($language_settings[$language]) ? $language_settings[$language] : [];
}

/**
 * Get this shop's base country (WooCommerce → Settings → General).
 */
function nh_get_shop_country_code() {
    if ( function_exists( 'wc_get_base_location' ) ) {
        $base_location = wc_get_base_location();
        return isset( $base_location['country'] ) ? strtoupper( $base_location['country'] ) : '';
    }
    return '';
}

/**
 * Assign a NEW permanent sequential number when the order is created.
 * This runs once per order and stores number in meta _nh_custom_seq_number.
 */
add_action( 'woocommerce_new_order', 'nh_assign_custom_seq_on_new_order', 10, 2 );
function nh_assign_custom_seq_on_new_order( $order_id, $order = null ) {

    if ( ! $order instanceof WC_Order ) {
        $order = wc_get_order( $order_id );
    }
    if ( ! $order ) {
        return;
    }

    if ( $order->get_meta( '_nh_custom_seq_number', true ) ) {
        return;
    }

    $language = get_locale();
    $settings = nh_get_order_number_country_settings();

    // If this language is not configured – skip.
    if ( empty( $settings ) ) {
        return;
    }

    $prefix = $settings['prefix'];
    $start  = (int) $settings['start'];
    $option_key = 'nh_last_seq_' . $language;

    global $wpdb;
    $lock_name = 'nh_order_seq_' . preg_replace( '/[^a-zA-Z0-9_]/', '_', $language );
    $got_lock  = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 10)', $lock_name ) );

    try {
        // Another concurrent request may have written the meta while we waited.
        $order = wc_get_order( $order_id );
        if ( ! $order || $order->get_meta( '_nh_custom_seq_number', true ) ) {
            return;
        }

        wp_cache_delete( $option_key, 'options' );
        $last_used = (int) get_option( $option_key, $start - 1 );
        $next      = $last_used + 1;

        update_option( $option_key, $next, false );

        $order->update_meta_data( '_nh_custom_seq_number', $next );
        $order->update_meta_data( '_nh_custom_seq_prefix', $prefix );
        $order->save();
    } finally {
        if ( $got_lock ) {
            $wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock_name ) );
        }
    }
}

/**
 * Display custom order number: PREFIX + 4-digit sequence (XX-0001).
 */
add_filter( 'woocommerce_order_number', 'nh_display_custom_order_number', 10, 2 );
function nh_display_custom_order_number( $order_number, $order ) {

    if ( ! $order instanceof WC_Order ) {
        return $order_number;
    }

    $seq    = $order->get_meta( '_nh_custom_seq_number', true );
    $prefix = $order->get_meta( '_nh_custom_seq_prefix', true );

    // If there is no stored sequence, fallback to default WooCommerce number.
    if ( ! $seq || ! $prefix ) {
        return $order_number;
    }

    // Always 4 digits: 0001, 0200, 2000, etc.
    $formatted = str_pad( (int) $seq, 4, '0', STR_PAD_LEFT );

    return $prefix . $formatted;
}

// Force country to always display
add_filter( 'woocommerce_formatted_address_force_country_display', '__return_true' );

/* --------------------------------------------------------------------------
 * Newsletters connection to sender.net
 * ----------------------------------------------------------------------- */

// === 1) Register + enqueue JS (footer form is site-wide; home section also uses it) ===
add_action( 'wp_enqueue_scripts', function () {
	wp_register_script(
		'nh-sender-newsletter',
		get_stylesheet_directory_uri() . '/assets/js/nh-sender-newsletter.js',
		[ 'jquery' ],
		norhage_asset_version( '/assets/js/nh-sender-newsletter.js' ),
		norhage_script_args()
	);

	wp_localize_script(
		'nh-sender-newsletter',
		'nhSenderNewsletter',
		[
			'ajax_url' => admin_url( 'admin-ajax.php' ),
			'nonce'    => wp_create_nonce( 'nh_sender_subscribe' ),
		]
	);

	if ( ! is_admin() ) {
		wp_enqueue_script( 'nh-sender-newsletter' );
	}
} );

// === 2) AJAX endpoint: called by BOTH forms =========================
add_action( 'wp_ajax_nopriv_nh_sender_subscribe', 'nh_sender_subscribe' );
add_action( 'wp_ajax_nh_sender_subscribe',        'nh_sender_subscribe' );

/**
 * Subscribe an email via Sender.net (shared by forms + checkout).
 *
 * @param string $email Email address.
 * @return true|\WP_Error True on success / already subscribed, WP_Error otherwise.
 */
function nh_sender_subscribe_email( $email ) {
	$email = sanitize_email( (string) $email );
	if ( ! is_email( $email ) ) {
		return new WP_Error( 'nh_sender_invalid_email', __( 'Please enter a valid email address.', 'nh-theme' ) );
	}

	$api_key  = defined( 'NH_SENDER_API_KEY' ) ? NH_SENDER_API_KEY : '';
	$group_id = defined( 'NH_SENDER_GROUP_ID' ) ? NH_SENDER_GROUP_ID : '';

	if ( ! $api_key || ! $group_id ) {
		return new WP_Error(
			'nh_sender_missing_config',
			__( 'Subscription is temporarily unavailable. Please contact site administrator.', 'nh-theme' )
		);
	}

	$body = [
		'email'              => $email,
		'groups'             => [ $group_id ],
		'trigger_automation' => true,
	];

	$response = wp_remote_post(
		'https://api.sender.net/v2/subscribers',
		[
			'headers' => [
				'Authorization' => 'Bearer ' . $api_key,
				'Content-Type'  => 'application/json',
				'Accept'        => 'application/json',
			],
			'body'    => wp_json_encode( $body ),
			'timeout' => 10,
		]
	);

	if ( is_wp_error( $response ) ) {
		return new WP_Error(
			'nh_sender_http',
			__( 'Could not connect to email service. Please try again.', 'nh-theme' )
		);
	}

	$status    = wp_remote_retrieve_response_code( $response );
	$resp_body = json_decode( wp_remote_retrieve_body( $response ), true );

	// 200/201 – OK; 409 is typically "already subscribed".
	if ( in_array( (int) $status, [ 200, 201, 409 ], true ) ) {
		return true;
	}

	$public_error = '';
	if ( is_array( $resp_body ) ) {
		if ( ! empty( $resp_body['message'] ) ) {
			$public_error = (string) $resp_body['message'];
		} elseif ( ! empty( $resp_body['errors'] ) ) {
			$error_list = [];
			foreach ( $resp_body['errors'] as $field => $msg ) {
				$error_list[] = $field . ': ' . implode( ', ', (array) $msg );
			}
			$public_error = implode( ' | ', $error_list );
		}
	}

	if ( $public_error === '' ) {
		$public_error = 'Unknown error.';
	}

	return new WP_Error( 'nh_sender_api', 'Subscription failed: ' . $public_error );
}

function nh_sender_subscribe() {
	check_ajax_referer( 'nh_sender_subscribe', 'nonce' );

	$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';

	// Simple honeypot support for the homepage newsletter form
	if ( ! empty( $_POST['nhhb_hp'] ) ) {
		wp_send_json_success( [
			'message' => __( 'Thank you!', 'nh-theme' ),
		] );
	}

	$result = nh_sender_subscribe_email( $email );
	if ( is_wp_error( $result ) ) {
		wp_send_json_error( [
			'message' => $result->get_error_message(),
		] );
	}

	wp_send_json_success( [
		'message' => __( 'Thank you! You are subscribed.', 'nh-theme' ),
	] );
}

// no index order received pages
add_action( 'wp_head', function() {
    // WooCommerce "Order Received" (Thank You) page
    if ( is_wc_endpoint_url( 'order-received' ) ) {
        echo '<meta name="robots" content="noindex,nofollow" />' . "\n";
    }
});

/**
 * Shorten WooCommerce "Lisää ostoskoriin" to "Lisää koriin" for Finnish shops.
 * Uses the Woo button filters instead of gettext (which runs on every translated string).
 */
function nh_shorten_finnish_add_to_cart_text( $text ) {
	$locale = function_exists( 'determine_locale' ) ? determine_locale() : get_locale();
	if ( strpos( $locale, 'fi' ) !== 0 ) {
		return $text;
	}
	if ( $text === 'Lisää ostoskoriin' ) {
		return 'Lisää koriin';
	}
	return $text;
}
add_filter( 'woocommerce_product_single_add_to_cart_text', 'nh_shorten_finnish_add_to_cart_text' );
add_filter( 'woocommerce_product_add_to_cart_text', 'nh_shorten_finnish_add_to_cart_text' );


/**
 * Ask an expert (WPForms) — CTA under add-to-cart + modal in footer (prevents Woo validation on submit)
 * Prefills 2 hidden-by-CSS fields via JS:
 * - Product field row class: nh_wpf_product
 * - URL field row class: nh_wpf_url
 */

function nh_get_help_form_id_by_host() : int {
	$host = strtolower( $_SERVER['HTTP_HOST'] ?? '' );
	$host = preg_replace( '/^www\./', '', $host );

	$form_map = array(
		'norhage.fi' => 7852,
		'norhage.lt' => 903,
		'norhage.no' => 3625,
		'norhage.se' => 3613,
		'norhage.de' => 3837,
		'norhage.eu' => 103,
		'norhage.dk' => 3625,		
	);

	return isset( $form_map[ $host ] ) ? (int) $form_map[ $host ] : 1151;
}

/**
 * Ask an expert sits under the feature chips and above the bundle box.
 * Sample strip is 5, features are 8, this block is 12, bundle is 20.
 */
add_action( 'woocommerce_after_add_to_cart_form', function () {

	if ( ! function_exists( 'is_product' ) || ! is_product() ) return;

	global $product;
	if ( ! $product ) return;

	$form_id      = nh_get_help_form_id_by_host();
	$product_name = $product->get_name();
	$product_url  = get_permalink( $product->get_id() );

	?>
	<div class="nh-help-accordion" data-nh-help>
		<div class="nh-help-accordion__trigger-wrap">
			<svg class="nh-help-accordion__icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
			<div class="nh-help-accordion__hint">
				<?php echo esc_html__( 'Need help choosing or sizing? We can help.', 'nh-theme' ); ?>
			</div>
			<button
				type="button"
				class="button nh-help-accordion__btn"
				aria-expanded="false"
				aria-controls="nh-help-panel"
				data-nh-help-toggle
				data-nh-product="<?php echo esc_attr( $product_name ); ?>"
				data-nh-url="<?php echo esc_url( $product_url ); ?>"
			>
				<?php echo esc_html__( 'Ask an expert', 'nh-theme' ); ?>
				<svg class="nh-help-accordion__chevron" xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"></polyline></svg>
			</button>
		</div>

		<div id="nh-help-panel" class="nh-help-accordion__panel" hidden>
			<?php echo do_shortcode( '[wpforms id="' . (int) $form_id . '" title="false" description="false" ajax="true"]' ); ?>
		</div>

		<div class="nh-help-accordion__status" aria-live="polite" aria-atomic="true"></div>
	</div>
	<?php

}, 12 );

/**
 * One short description, below the bundle.
 *
 * Astra ignores WooCommerce's excerpt hook and prints short_desc from
 * its product structure, under the price. Delivery is then moved under
 * that price, so the Astra copy sits under the delivery line. Strip
 * that copy and print the description once after the bundle.
 */
add_filter( 'astra_woo_single_product_structure', 'nh_strip_short_desc_from_astra_structure' );
add_action( 'wp', function () {
	if ( ! function_exists( 'is_product' ) || ! is_product() ) {
		return;
	}

	remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_excerpt', 20 );
	add_action( 'woocommerce_after_add_to_cart_form', 'woocommerce_template_single_excerpt', 25 );
} );

/**
 * Fix /page/1/ pagination URLs for archives and WooCommerce
 */

/* 1) Clean generated pagination links */
add_filter('paginate_links', function ($link) {
    if (!is_string($link) || $link === '') {
        return $link;
    }

    $link = preg_replace('#/page/1/?(?=($|\?))#', '/', $link);
    $link = preg_replace('#(?<!:)//+#', '/', $link);
    $link = str_replace(':/', '://', $link);

    return $link;
});

/* 2) Clean WooCommerce pagination base — preserve query args separately */
add_filter('woocommerce_pagination_args', function ($args) {
    // Strip query string from base URL so /page/2/ goes into the PATH, not the query string
    $base_url = strtok(get_pagenum_link(1), '?');

    $args['base']   = trailingslashit($base_url) . '%_%';
    $args['format'] = 'page/%#%/';

    // Re-attach allowed WooCommerce query params via add_args
    $allowed = ['orderby', 'min_price', 'max_price', 'rating_filter', 'product_cat'];
    $add_args = [];
    foreach ($allowed as $key) {
        if (isset($_GET[$key])) {
            $add_args[$key] = wc_clean(wp_unslash($_GET[$key]));
        }
    }
    if (!empty($add_args)) {
        $args['add_args'] = $add_args;
    }

    return $args;
});

/* 3) Redirect direct /page/1/ requests to canonical URL */
add_action('template_redirect', function () {
    if (is_admin() || wp_doing_ajax()) {
        return;
    }

    $request_uri = $_SERVER['REQUEST_URI'] ?? '';

    if (!preg_match('#/page/1/?(\?.*)?$#', $request_uri)) {
        return;
    }

    $path  = parse_url($request_uri, PHP_URL_PATH);
    $query = parse_url($request_uri, PHP_URL_QUERY);

    $clean_path = preg_replace('#/page/1/?$#', '/', $path);
    $target_url = home_url($clean_path);

    if (!empty($query)) {
        $target_url .= '?' . $query;
    }

    wp_redirect($target_url, 301);
    exit;
});

/**
 * Single product image note
 * Shows right after gallery / main product image.
 */
add_action( 'woocommerce_before_single_product_summary', 'nh_single_product_image_note', 25 );

function nh_single_product_image_note() {
	if ( ! is_product() ) {
		return;
	}

	echo '<div class="nh-product-image-note" role="note" aria-label="Product image note">';
	echo '<p>' . esc_html__( 'Photo is a guide. Color and shape may vary.', 'nh-theme' ) . '</p>';	echo '</div>';
}

/**
 * Fail-safe: unwrap /author/ links on single posts so the name stays visible
 * without a link that 301s. The author name itself is left in the HTML.
 */
add_action( 'template_redirect', 'norhage_start_buffer_strip_author', 1 );

function norhage_start_buffer_strip_author() {
    if ( is_singular( 'post' ) ) {
        ob_start( 'norhage_strip_author_links' );
    }
}

function norhage_strip_author_links( $html ) {
    $pattern = '/<a[^>]+href=[^>]+author\/[^>]+>(.*?)<\/a>/is';
    $html = preg_replace( $pattern, '$1', $html );
    
    return $html;
}

// Remove Astra's page/archive title when our hero is active
add_filter( 'astra_the_title_enabled', '__return_false' );

add_filter( 'woocommerce_show_page_title', function( $show ) {
    if ( is_tax( 'product_brand' ) ) {
        return false;
    }
    return $show;
} );

/**
 * Sort WooCommerce products to show out-of-stock items at the end of the catalog.
 */
add_filter( 'posts_clauses', 'push_out_of_stock_to_end', 2000, 2 );

function push_out_of_stock_to_end( $posts_clauses, $query ) {
    if ( is_admin() || ! $query->is_main_query() ) {
        return $posts_clauses;
    }
    if ( ! ( is_shop() || is_product_category() || is_product_tag() || is_product_taxonomy() ) ) {
        return $posts_clauses;
    }

    global $wpdb;
    return norhage_append_outofstock_sort_clauses( $posts_clauses, $wpdb );
}

/**
 * Ensure ORDER BY uses alias nh_stock even when Woo already joined
 * wc_product_meta_lookup (popularity / price / rating sorts).
 *
 * Skipping our JOIN just because the table name is present left
 * `ORDER BY nh_stock.stock_status` invalid, so category archives
 * returned zero products on shops that sort by popularity.
 *
 * @param array  $posts_clauses Query clauses.
 * @param object $wpdb         WordPress DB.
 * @return array
 */
function norhage_append_outofstock_sort_clauses( $posts_clauses, $wpdb ) {
    $lookup = $wpdb->prefix . 'wc_product_meta_lookup';
    $join   = isset( $posts_clauses['join'] ) ? (string) $posts_clauses['join'] : '';

    if ( ! preg_match( '/\bnh_stock\b/', $join ) ) {
        $posts_clauses['join'] = $join . " LEFT JOIN {$lookup} AS nh_stock ON ({$wpdb->posts}.ID = nh_stock.product_id) ";
    }

    $orderby = isset( $posts_clauses['orderby'] ) ? (string) $posts_clauses['orderby'] : '';
    if ( ! preg_match( '/nh_stock\.stock_status/', $orderby ) ) {
        $posts_clauses['orderby'] = " CASE nh_stock.stock_status WHEN 'outofstock' THEN 1 ELSE 0 END ASC, " . $orderby;
    }

    return $posts_clauses;
}

add_filter( 'woocommerce_ajax_variation_threshold', 'custom_variation_threshold', 10, 2 );
function custom_variation_threshold( $threshold, $product ) {
    return 100; // Increase this to a number higher than your variation count
}

/**
 * Add "Bundle Name" field to Simple Products and Variations
 */

// 1. Simple Product Field
add_action( 'woocommerce_product_options_general_product_data', 'nh_add_bundle_name_field' );
function nh_add_bundle_name_field() {
    woocommerce_wp_text_input( array(
        'id'          => '_bundle_box_name',
        'label'       => __( 'Bundle Box Name', 'nh-theme' ),
        'placeholder' => 'Custom name for bundle display',
        'desc_tip'    => 'true',
        'description' => __( 'If set, this name will be used in the bundle box instead of the product title.', 'nh-theme' ),
    ) );
}

// 2. Variation Field
add_action( 'woocommerce_product_after_variable_attributes', 'nh_add_variation_bundle_name_field', 10, 3 );
function nh_add_variation_bundle_name_field( $loop, $variation_data, $variation ) {
    woocommerce_wp_text_input( array(
        'id'            => '_bundle_box_name[' . $loop . ']',
        'label'         => __( 'Bundle Box Name', 'nh-theme' ),
        'placeholder'   => 'Custom name for variation in bundle',
        'value'         => get_post_meta( $variation->ID, '_bundle_box_name', true ),
        'wrapper_class' => 'form-row form-row-full',
    ) );
}

// 3. Save Fields
add_action( 'woocommerce_process_product_meta', 'nh_save_bundle_name_fields' );
add_action( 'woocommerce_save_product_variation', 'nh_save_variation_bundle_name_fields', 10, 2 );

function nh_save_bundle_name_fields( $post_id ) {
    $bundle_name = isset( $_POST['_bundle_box_name'] ) ? sanitize_text_field( $_POST['_bundle_box_name'] ) : '';
    update_post_meta( $post_id, '_bundle_box_name', $bundle_name );
}

function nh_save_variation_bundle_name_fields( $variation_id, $i ) {
    $bundle_name = isset( $_POST['_bundle_box_name'][$i] ) ? sanitize_text_field( $_POST['_bundle_box_name'][$i] ) : '';
    update_post_meta( $variation_id, '_bundle_box_name', $bundle_name );
}

/**
 * Temporarily remove Related Products from single product pages.
 */
function norhage_remove_related_products_for_test() {
    if ( ! is_product() ) {
        return;
    }

    remove_action(
        'woocommerce_after_single_product_summary',
        'woocommerce_output_related_products',
        20
    );
}
add_action( 'wp', 'norhage_remove_related_products_for_test', 20 );
