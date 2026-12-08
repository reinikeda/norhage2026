<?php
/**
 * CLI tests: FAQ topics / Q&A CSV import helpers.
 *
 * Run: php public/wp-content/themes/astra-custom-for-norhage/tests/test-faq-csv.php
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', '/tmp/' );
}

if ( ! function_exists( '__' ) ) {
	function __( $text, $domain = 'default' ) {
		unset( $domain );
		return $text;
	}
}

if ( ! function_exists( '_n' ) ) {
	function _n( $single, $plural, $number, $domain = 'default' ) {
		unset( $domain );
		return 1 === (int) $number ? $single : $plural;
	}
}

if ( ! function_exists( 'add_action' ) ) {
	function add_action( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
		unset( $hook, $callback, $priority, $accepted_args );
	}
}

if ( ! function_exists( 'sanitize_text_field' ) ) {
	function sanitize_text_field( $text ) {
		return trim( preg_replace( '/\s+/', ' ', strip_tags( (string) $text ) ) );
	}
}

if ( ! function_exists( 'sanitize_title' ) ) {
	function sanitize_title( $title ) {
		$title = strtolower( trim( (string) $title ) );
		$title = preg_replace( '/[^a-z0-9_-]+/', '-', $title );
		return trim( $title, '-' );
	}
}

if ( ! function_exists( 'wp_kses' ) ) {
	function wp_kses( $content, $allowed ) {
		unset( $allowed );
		return strip_tags( (string) $content, '<a><strong><em><br>' );
	}
}

if ( ! function_exists( 'wp_strip_all_tags' ) ) {
	function wp_strip_all_tags( $text ) {
		return trim( strip_tags( (string) $text ) );
	}
}

if ( ! function_exists( 'absint' ) ) {
	function absint( $value ) {
		return abs( (int) $value );
	}
}

$GLOBALS['nh_faq_option']       = null;
$GLOBALS['nh_faq_wplang']       = '';
$GLOBALS['nh_faq_is_admin']     = false;
$GLOBALS['nh_faq_admin_locale'] = 'en_US';

if ( ! function_exists( 'get_option' ) ) {
	function get_option( $key, $default = false ) {
		if ( 'nh_theme_faq_content' === $key && null !== $GLOBALS['nh_faq_option'] ) {
			return $GLOBALS['nh_faq_option'];
		}

		if ( 'WPLANG' === $key ) {
			return $GLOBALS['nh_faq_wplang'];
		}

		return $default;
	}
}

if ( ! function_exists( 'update_option' ) ) {
	function update_option( $key, $value, $autoload = null ) {
		unset( $autoload );

		if ( 'nh_theme_faq_content' === $key ) {
			$GLOBALS['nh_faq_option'] = $value;
		}

		return true;
	}
}

if ( ! function_exists( 'is_admin' ) ) {
	function is_admin() {
		return ! empty( $GLOBALS['nh_faq_is_admin'] );
	}
}

if ( ! function_exists( 'determine_locale' ) ) {
	function determine_locale() {
		return (string) $GLOBALS['nh_faq_admin_locale'];
	}
}

require_once dirname( __DIR__ ) . '/inc/faq-data.php';
require_once dirname( __DIR__ ) . '/inc/faq-admin.php';
require_once dirname( __DIR__ ) . '/inc/faq-csv.php';

$failures = 0;

function nh_faq_csv_assert( $label, $ok ) {
	global $failures;

	if ( $ok ) {
		echo "ok  {$label}\n";
		return;
	}

	$failures++;
	echo "FAIL  {$label}\n";
}

$parsed = nh_theme_faq_csv_read_string(
	"id,label,order\n" .
	"ordering,Ordering & Delivery,10\n" .
	"returns,Returns,20\n"
);

nh_faq_csv_assert( 'topics csv keeps headers', array( 'id', 'label', 'order' ) === $parsed['headers'] );
nh_faq_csv_assert( 'topics csv reads two rows', 2 === count( $parsed['rows'] ) );
nh_faq_csv_assert(
	'topics csv keeps labels',
	'Ordering & Delivery' === $parsed['rows'][0]['label'] && 'Returns' === $parsed['rows'][1]['label']
);

$bom_parsed = nh_theme_faq_csv_read_string( "\xEF\xBB\xBFid,label,order\nshipping,Shipping,5\n" );
nh_faq_csv_assert( 'bom is stripped from id header', 'id' === $bom_parsed['headers'][0] );

$GLOBALS['nh_faq_option'] = array(
	'custom' => 1,
	'topics' => array(
		'ordering' => array(
			'label' => 'Old Ordering',
			'order' => 10,
		),
		'returns'  => array(
			'label' => 'Old Returns',
			'order' => 20,
		),
	),
	'items'  => array(
		'keep-q' => array(
			'question' => 'Kept question?',
			'answer'   => 'Kept answer.',
			'topics'   => array( 'ordering', 'returns' ),
		),
	),
);

$blank_id_rows = nh_theme_faq_csv_topics_to_raw(
	array(
		array(
			'id'    => '',
			'label' => 'Test topic',
			'order' => '40',
		),
		array(
			'id'    => '   ',
			'label' => 'Another Topic',
			'order' => '50',
		),
		array(
			'id'    => 'auto',
			'label' => 'Auto Topic',
			'order' => '60',
		),
		array(
			// Missing empty id cell: values shifted into id,label.
			'id'    => 'Shifted Topic',
			'label' => '70',
			'order' => '',
		),
	)
);

nh_faq_csv_assert( 'empty id becomes slug from label', 'test-topic' === $blank_id_rows[0]['id'] );
nh_faq_csv_assert( 'whitespace id becomes slug from label', 'another-topic' === $blank_id_rows[1]['id'] );
nh_faq_csv_assert( 'auto placeholder id becomes slug from label', 'auto-topic' === $blank_id_rows[2]['id'] );
nh_faq_csv_assert( 'shifted topic row recovers label and id', 'shifted-topic' === $blank_id_rows[3]['id'] && 'Shifted Topic' === $blank_id_rows[3]['label'] && 70 === (int) $blank_id_rows[3]['order'] );

$semicolon = nh_theme_faq_csv_read_string( "id;label;order\n;Test topic;40\n" );
$semi_raw  = nh_theme_faq_csv_topics_to_raw( $semicolon['rows'] );
nh_faq_csv_assert( 'semicolon csv blank id uses topic name', isset( $semi_raw[0]['id'] ) && 'test-topic' === $semi_raw[0]['id'] );

$topic_import = nh_theme_faq_import_topics_rows(
	array(
		array(
			'id'    => 'ordering',
			'label' => 'Ordering',
			'order' => '5',
		),
		array(
			'id'    => '',
			'label' => 'Warranty',
			'order' => '15',
		),
	)
);

nh_theme_faq_persist_prepared( $topic_import['prepared'] );

$saved = nh_theme_faq_saved_content();

nh_faq_csv_assert( 'topics import replaces topic list', array( 'ordering', 'warranty' ) === array_keys( $saved['topics'] ) );
nh_faq_csv_assert( 'topics import keeps questions', isset( $saved['items']['keep-q'] ) );
nh_faq_csv_assert(
	'topics import drops removed topic links',
	array( 'ordering' ) === $saved['items']['keep-q']['topics']
);

$item_csv = nh_theme_faq_csv_read_string(
	"id,question,answer,topics\n" .
	"new-q,\"What is warranty?\",\"See <a href=\"\"https://example.com\"\">policy</a>\",Warranty|missing\n" .
	"blank-q,Only question,,ordering\n"
);

$item_import = nh_theme_faq_import_items_rows( $item_csv['rows'] );
nh_theme_faq_persist_prepared( $item_import['prepared'] );
$saved = nh_theme_faq_saved_content();

nh_faq_csv_assert( 'questions import replaces question list', array( 'new-q' ) === array_keys( $saved['items'] ) );
nh_faq_csv_assert( 'questions import keeps topics', isset( $saved['topics']['ordering'] ) && isset( $saved['topics']['warranty'] ) );
nh_faq_csv_assert(
	'questions import resolves topic labels',
	array( 'warranty' ) === $saved['items']['new-q']['topics']
);
nh_faq_csv_assert( 'incomplete question rows are skipped', 1 === (int) $item_import['skipped'] );
nh_faq_csv_assert(
	'answer keeps html link from csv',
	false !== strpos( $saved['items']['new-q']['answer'], '<a href="https://example.com">policy</a>' )
);

$export_topics = nh_theme_faq_topics_export_rows();
$export_items  = nh_theme_faq_items_export_rows();

nh_faq_csv_assert( 'topics export includes current topics', 2 === count( $export_topics ) );
nh_faq_csv_assert( 'questions export uses pipe topics', 'warranty' === $export_items[0]['topics'] );

$csv_file = file_get_contents( dirname( __DIR__ ) . '/inc/faq-csv.php' );
$admin    = file_get_contents( dirname( __DIR__ ) . '/inc/faq-admin.php' );

nh_faq_csv_assert( 'topics export action exists', false !== strpos( $csv_file, 'admin_post_nh_theme_faq_export_topics' ) );
nh_faq_csv_assert( 'questions export action exists', false !== strpos( $csv_file, 'admin_post_nh_theme_faq_export_items' ) );
nh_faq_csv_assert( 'topics import action exists', false !== strpos( $csv_file, 'admin_post_nh_theme_faq_import_topics' ) );
nh_faq_csv_assert( 'questions import action exists', false !== strpos( $csv_file, 'admin_post_nh_theme_faq_import_items' ) );
nh_faq_csv_assert( 'admin shows topics csv controls', false !== strpos( $admin, 'Export topics CSV' ) && false !== strpos( $admin, 'Import topics CSV' ) );
nh_faq_csv_assert( 'admin shows questions csv controls', false !== strpos( $admin, 'Export questions CSV' ) && false !== strpos( $admin, 'Import questions CSV' ) );

if ( $failures > 0 ) {
	echo "{$failures} failed\n";
	exit( 1 );
}

echo "all passed\n";
