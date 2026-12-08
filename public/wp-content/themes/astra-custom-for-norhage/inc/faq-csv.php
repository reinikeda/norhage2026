<?php
/**
 * FAQ topics and Q&A CSV import/export.
 *
 * Text domain: nh-theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * @return array{custom:int,topics:array,items:array}
 */
function nh_theme_faq_editable_content() {
	return array(
		'custom' => 1,
		'topics' => nh_theme_faq_topics(),
		'items'  => nh_theme_faq_items(),
	);
}

/**
 * @param array $topics Topic registry.
 * @return array
 */
function nh_theme_faq_topics_to_raw( $topics ) {
	$raw = array();

	if ( ! is_array( $topics ) ) {
		return $raw;
	}

	foreach ( $topics as $topic_id => $topic ) {
		if ( ! is_array( $topic ) ) {
			continue;
		}

		$raw[] = array(
			'id'    => (string) $topic_id,
			'label' => isset( $topic['label'] ) ? (string) $topic['label'] : '',
			'order' => isset( $topic['order'] ) ? (int) $topic['order'] : 0,
		);
	}

	return $raw;
}

/**
 * @param array $items FAQ items.
 * @return array
 */
function nh_theme_faq_items_to_raw( $items ) {
	$raw = array();

	if ( ! is_array( $items ) ) {
		return $raw;
	}

	foreach ( $items as $faq_id => $item ) {
		if ( ! is_array( $item ) ) {
			continue;
		}

		$raw[] = array(
			'id'       => (string) $faq_id,
			'question' => isset( $item['question'] ) ? (string) $item['question'] : '',
			'answer'   => isset( $item['answer'] ) ? (string) $item['answer'] : '',
			'topics'   => ! empty( $item['topics'] ) && is_array( $item['topics'] ) ? $item['topics'] : array(),
		);
	}

	return $raw;
}

/**
 * @param array $prepared Result from nh_theme_faq_prepare_content().
 */
function nh_theme_faq_persist_prepared( $prepared ) {
	$skipped = isset( $prepared['skipped'] ) ? (int) $prepared['skipped'] : 0;
	unset( $prepared['skipped'] );
	update_option( 'nh_theme_faq_content', $prepared, true );

	return $skipped;
}

/**
 * @return string[]
 */
function nh_theme_faq_topics_csv_headers() {
	return array( 'id', 'label', 'order' );
}

/**
 * @return string[]
 */
function nh_theme_faq_items_csv_headers() {
	return array( 'id', 'question', 'answer', 'topics' );
}

/**
 * @param string $topics Pipe, comma, or semicolon separated topic ids/labels.
 * @return string[]
 */
function nh_theme_faq_csv_split_topics( $topics ) {
	$topics = trim( (string) $topics );

	if ( '' === $topics ) {
		return array();
	}

	$parts = preg_split( '/[|,;]+/', $topics );
	$out   = array();

	foreach ( $parts as $part ) {
		$part = trim( (string) $part );

		if ( '' !== $part && ! in_array( $part, $out, true ) ) {
			$out[] = $part;
		}
	}

	return $out;
}

/**
 * Map CSV topic values to known topic ids (by id, then by label).
 *
 * @param string[] $values Topic ids or labels from CSV.
 * @param array    $topics Topic registry.
 * @return string[]
 */
function nh_theme_faq_csv_resolve_topic_ids( $values, $topics ) {
	$ids        = array();
	$label_map  = array();

	foreach ( $topics as $topic_id => $topic ) {
		$label = isset( $topic['label'] ) ? (string) $topic['label'] : '';

		if ( '' !== $label ) {
			$label_map[ strtolower( $label ) ] = (string) $topic_id;
		}
	}

	foreach ( (array) $values as $value ) {
		$value = trim( (string) $value );

		if ( '' === $value ) {
			continue;
		}

		$id = sanitize_title( $value );

		if ( isset( $topics[ $id ] ) ) {
			if ( ! in_array( $id, $ids, true ) ) {
				$ids[] = $id;
			}
			continue;
		}

		$key = strtolower( $value );

		if ( isset( $label_map[ $key ] ) && ! in_array( $label_map[ $key ], $ids, true ) ) {
			$ids[] = $label_map[ $key ];
		}
	}

	return $ids;
}

/**
 * @param string $value Raw CSV cell.
 * @return string
 */
function nh_theme_faq_csv_normalize_cell( $value ) {
	$value = str_replace( "\xC2\xA0", ' ', (string) $value );

	return trim( $value );
}

/**
 * Build a stable FAQ id. Blank/placeholder ids become a slug of the fallback text.
 *
 * @param string $id            CSV id cell.
 * @param string $fallback_text Topic label or question text.
 * @return string
 */
function nh_theme_faq_csv_make_id( $id, $fallback_text ) {
	$id = nh_theme_faq_csv_normalize_cell( $id );

	if ( '' === $id || in_array( strtolower( $id ), array( '-', '--', 'new', 'auto', 'n/a', 'na', 'none' ), true ) ) {
		$id = '';
	}

	if ( '' === $id ) {
		$id = sanitize_title( nh_theme_faq_csv_normalize_cell( $fallback_text ) );
	} else {
		$id = sanitize_title( $id );
	}

	return $id;
}

/**
 * @param string $value Candidate order cell.
 * @return bool
 */
function nh_theme_faq_csv_looks_like_order( $value ) {
	$value = nh_theme_faq_csv_normalize_cell( $value );

	return '' !== $value && (string) absint( $value ) === $value;
}

/**
 * @param string $value Candidate id cell.
 * @return bool
 */
function nh_theme_faq_csv_looks_like_slug( $value ) {
	$value = nh_theme_faq_csv_normalize_cell( $value );

	return '' !== $value && (bool) preg_match( '/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $value );
}

/**
 * Detect comma vs semicolon CSV delimiters from the header line.
 *
 * @param string $line First CSV line.
 * @return string
 */
function nh_theme_faq_csv_detect_delimiter( $line ) {
	$line       = (string) $line;
	$commas     = substr_count( $line, ',' );
	$semicolons = substr_count( $line, ';' );

	return $semicolons > $commas ? ';' : ',';
}

/**
 * @param resource $handle Open file handle.
 * @return array{headers:string[],rows:array<int,array<string,string>>,error?:string}
 */
function nh_theme_faq_csv_read_handle( $handle ) {
	$start = ftell( $handle );
	$first = fgets( $handle );

	if ( false === $first ) {
		return array(
			'headers' => array(),
			'rows'    => array(),
			'error'   => 'empty',
		);
	}

	$delimiter = nh_theme_faq_csv_detect_delimiter( $first );
	fseek( $handle, $start );

	$headers = fgetcsv( $handle, 0, $delimiter );

	if ( ! is_array( $headers ) || empty( $headers ) ) {
		return array(
			'headers' => array(),
			'rows'    => array(),
			'error'   => 'empty',
		);
	}

	$headers = array_map(
		function( $header ) {
			$header = (string) $header;
			$header = preg_replace( '/^\xEF\xBB\xBF/', '', $header );
			return strtolower( nh_theme_faq_csv_normalize_cell( $header ) );
		},
		$headers
	);

	$rows = array();

	while ( ( $data = fgetcsv( $handle, 0, $delimiter ) ) !== false ) {
		if ( ! is_array( $data ) ) {
			continue;
		}

		$all_empty = true;

		foreach ( $data as $cell ) {
			if ( '' !== nh_theme_faq_csv_normalize_cell( $cell ) ) {
				$all_empty = false;
				break;
			}
		}

		if ( $all_empty ) {
			continue;
		}

		$row = array();

		foreach ( $headers as $index => $header ) {
			if ( '' === $header ) {
				continue;
			}

			$row[ $header ] = isset( $data[ $index ] ) ? nh_theme_faq_csv_normalize_cell( $data[ $index ] ) : '';
		}

		$rows[] = $row;
	}

	return array(
		'headers' => $headers,
		'rows'    => $rows,
	);
}

/**
 * @param string $path Absolute path.
 * @return array{headers:string[],rows:array<int,array<string,string>>,error?:string}
 */
function nh_theme_faq_csv_read_file( $path ) {
	$handle = fopen( $path, 'rb' );

	if ( ! $handle ) {
		return array(
			'headers' => array(),
			'rows'    => array(),
			'error'   => 'open',
		);
	}

	$result = nh_theme_faq_csv_read_handle( $handle );
	fclose( $handle );

	return $result;
}

/**
 * @param string $csv CSV text.
 * @return array{headers:string[],rows:array<int,array<string,string>>,error?:string}
 */
function nh_theme_faq_csv_read_string( $csv ) {
	$handle = fopen( 'php://temp', 'r+' );

	if ( ! $handle ) {
		return array(
			'headers' => array(),
			'rows'    => array(),
			'error'   => 'open',
		);
	}

	fwrite( $handle, (string) $csv );
	rewind( $handle );
	$result = nh_theme_faq_csv_read_handle( $handle );
	fclose( $handle );

	return $result;
}

/**
 * @param array $rows Associative CSV rows.
 * @return array Form-shaped topic rows.
 */
function nh_theme_faq_csv_topics_to_raw( $rows ) {
	$raw   = array();
	$order = 10;

	foreach ( (array) $rows as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}

		$id_raw = isset( $row['id'] ) ? nh_theme_faq_csv_normalize_cell( $row['id'] ) : '';
		$label  = isset( $row['label'] ) ? nh_theme_faq_csv_normalize_cell( $row['label'] ) : '';

		if ( '' === $label && isset( $row['topic'] ) ) {
			$label = nh_theme_faq_csv_normalize_cell( $row['topic'] );
		}

		if ( '' === $label && isset( $row['name'] ) ) {
			$label = nh_theme_faq_csv_normalize_cell( $row['name'] );
		}

		$order_raw = isset( $row['order'] ) ? nh_theme_faq_csv_normalize_cell( $row['order'] ) : '';

		// Common mistake: "Test topic,40" under id,label,order (missing empty id cell).
		if (
			'' !== $id_raw
			&& ! nh_theme_faq_csv_looks_like_slug( $id_raw )
			&& nh_theme_faq_csv_looks_like_order( $label )
			&& '' === $order_raw
		) {
			$order_raw = $label;
			$label     = $id_raw;
			$id_raw    = '';
		}

		$label = sanitize_text_field( $label );

		if ( '' === $label ) {
			continue;
		}

		$id = nh_theme_faq_csv_make_id( $id_raw, $label );

		if ( '' === $id ) {
			$id = 'topic';
		}

		$row_order = $order;

		if ( '' !== $order_raw ) {
			$row_order = absint( $order_raw );
		}

		$raw[] = array(
			'id'    => $id,
			'label' => $label,
			'order' => $row_order,
		);

		$order = $row_order + 10;
	}

	return $raw;
}

/**
 * @param array $rows   Associative CSV rows.
 * @param array $topics Topic registry used to resolve topic columns.
 * @return array Form-shaped item rows.
 */
function nh_theme_faq_csv_items_to_raw( $rows, $topics ) {
	$raw = array();

	foreach ( (array) $rows as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}

		$question = isset( $row['question'] ) ? sanitize_text_field( $row['question'] ) : '';
		$answer   = isset( $row['answer'] ) ? (string) $row['answer'] : '';

		if ( '' === $question && '' === trim( wp_strip_all_tags( $answer ) ) ) {
			continue;
		}

		$id = nh_theme_faq_csv_make_id(
			isset( $row['id'] ) ? $row['id'] : '',
			$question
		);

		$topic_values = array();

		if ( isset( $row['topics'] ) ) {
			$topic_values = nh_theme_faq_csv_split_topics( $row['topics'] );
		} elseif ( isset( $row['topic'] ) ) {
			$topic_values = nh_theme_faq_csv_split_topics( $row['topic'] );
		}

		$raw[] = array(
			'id'       => $id,
			'question' => $question,
			'answer'   => $answer,
			'topics'   => nh_theme_faq_csv_resolve_topic_ids( $topic_values, $topics ),
		);
	}

	return $raw;
}

/**
 * Replace topics from CSV rows; keep current questions.
 *
 * @param array $rows Associative CSV rows.
 * @return array{imported:int,skipped:int,prepared:array}
 */
function nh_theme_faq_import_topics_rows( $rows ) {
	$current   = nh_theme_faq_editable_content();
	$raw_topics = nh_theme_faq_csv_topics_to_raw( $rows );
	$prepared  = nh_theme_faq_prepare_content( $raw_topics, nh_theme_faq_items_to_raw( $current['items'] ) );

	return array(
		'imported' => count( $prepared['topics'] ),
		'skipped'  => isset( $prepared['skipped'] ) ? (int) $prepared['skipped'] : 0,
		'prepared' => $prepared,
	);
}

/**
 * Replace questions from CSV rows; keep current topics.
 *
 * @param array $rows Associative CSV rows.
 * @return array{imported:int,skipped:int,prepared:array}
 */
function nh_theme_faq_import_items_rows( $rows ) {
	$current  = nh_theme_faq_editable_content();
	$raw_items = nh_theme_faq_csv_items_to_raw( $rows, $current['topics'] );
	$prepared = nh_theme_faq_prepare_content( nh_theme_faq_topics_to_raw( $current['topics'] ), $raw_items );

	return array(
		'imported' => count( $prepared['items'] ),
		'skipped'  => isset( $prepared['skipped'] ) ? (int) $prepared['skipped'] : 0,
		'prepared' => $prepared,
	);
}

/**
 * @param string   $filename Download basename.
 * @param string[] $headers  CSV headers.
 * @param array    $rows     List of row arrays matching headers.
 */
function nh_theme_faq_csv_stream_download( $filename, $headers, $rows ) {
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="' . $filename . '"' );

	$out = fopen( 'php://output', 'w' );

	if ( ! $out ) {
		exit;
	}

	// Excel-friendly UTF-8.
	fwrite( $out, "\xEF\xBB\xBF" );
	fputcsv( $out, $headers );

	foreach ( $rows as $row ) {
		$line = array();

		foreach ( $headers as $header ) {
			$line[] = isset( $row[ $header ] ) ? (string) $row[ $header ] : '';
		}

		fputcsv( $out, $line );
	}

	fclose( $out );
	exit;
}

/**
 * @return array<int,array{id:string,label:string,order:string}>
 */
function nh_theme_faq_topics_export_rows() {
	$rows = array();

	foreach ( nh_theme_faq_topics() as $topic_id => $topic ) {
		$rows[] = array(
			'id'    => (string) $topic_id,
			'label' => isset( $topic['label'] ) ? (string) $topic['label'] : '',
			'order' => isset( $topic['order'] ) ? (string) (int) $topic['order'] : '0',
		);
	}

	return $rows;
}

/**
 * @return array<int,array{id:string,question:string,answer:string,topics:string}>
 */
function nh_theme_faq_items_export_rows() {
	$rows = array();

	foreach ( nh_theme_faq_items() as $faq_id => $item ) {
		$topics = ! empty( $item['topics'] ) && is_array( $item['topics'] ) ? $item['topics'] : array();

		$rows[] = array(
			'id'       => (string) $faq_id,
			'question' => isset( $item['question'] ) ? (string) $item['question'] : '',
			'answer'   => isset( $item['answer'] ) ? (string) $item['answer'] : '',
			'topics'   => implode( '|', $topics ),
		);
	}

	return $rows;
}

add_action( 'admin_post_nh_theme_faq_export_topics', 'nh_theme_faq_handle_export_topics' );
function nh_theme_faq_handle_export_topics() {
	if ( ! nh_theme_faq_user_can_edit() ) {
		wp_die( esc_html__( 'You do not have permission to edit FAQs.', 'nh-theme' ), '', array( 'response' => 403 ) );
	}

	check_admin_referer( 'nh_theme_faq_export_topics' );
	nh_theme_faq_csv_stream_download(
		'faq-topics.csv',
		nh_theme_faq_topics_csv_headers(),
		nh_theme_faq_topics_export_rows()
	);
}

add_action( 'admin_post_nh_theme_faq_export_items', 'nh_theme_faq_handle_export_items' );
function nh_theme_faq_handle_export_items() {
	if ( ! nh_theme_faq_user_can_edit() ) {
		wp_die( esc_html__( 'You do not have permission to edit FAQs.', 'nh-theme' ), '', array( 'response' => 403 ) );
	}

	check_admin_referer( 'nh_theme_faq_export_items' );
	nh_theme_faq_csv_stream_download(
		'faq-questions.csv',
		nh_theme_faq_items_csv_headers(),
		nh_theme_faq_items_export_rows()
	);
}

/**
 * @param string $type topics|items
 * @param array  $file $_FILES entry.
 * @return array{ok:bool,message?:string,imported?:int,skipped?:int}
 */
function nh_theme_faq_import_uploaded_csv( $type, $file ) {
	if ( ! is_array( $file ) || empty( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
		return array(
			'ok'      => false,
			'message' => 'missing',
		);
	}

	if ( ! empty( $file['error'] ) ) {
		return array(
			'ok'      => false,
			'message' => 'upload',
		);
	}

	$parsed = nh_theme_faq_csv_read_file( $file['tmp_name'] );

	if ( ! empty( $parsed['error'] ) || empty( $parsed['rows'] ) ) {
		return array(
			'ok'      => false,
			'message' => 'empty',
		);
	}

	$headers = $parsed['headers'];

	if ( 'topics' === $type ) {
		if ( ! in_array( 'label', $headers, true ) && ! in_array( 'topic', $headers, true ) && ! in_array( 'name', $headers, true ) ) {
			return array(
				'ok'      => false,
				'message' => 'headers',
			);
		}

		$result = nh_theme_faq_import_topics_rows( $parsed['rows'] );
	} else {
		if ( ! in_array( 'question', $headers, true ) || ! in_array( 'answer', $headers, true ) ) {
			return array(
				'ok'      => false,
				'message' => 'headers',
			);
		}

		$result = nh_theme_faq_import_items_rows( $parsed['rows'] );
	}

	if ( empty( $result['imported'] ) ) {
		return array(
			'ok'      => false,
			'message' => 'empty',
		);
	}

	nh_theme_faq_persist_prepared( $result['prepared'] );

	return array(
		'ok'       => true,
		'imported' => (int) $result['imported'],
		'skipped'  => (int) $result['skipped'],
	);
}

add_action( 'admin_post_nh_theme_faq_import_topics', 'nh_theme_faq_handle_import_topics' );
function nh_theme_faq_handle_import_topics() {
	if ( ! nh_theme_faq_user_can_edit() ) {
		wp_die( esc_html__( 'You do not have permission to edit FAQs.', 'nh-theme' ), '', array( 'response' => 403 ) );
	}

	check_admin_referer( 'nh_theme_faq_import_topics' );

	$file   = isset( $_FILES['nh_faq_topics_csv'] ) ? $_FILES['nh_faq_topics_csv'] : array();
	$result = nh_theme_faq_import_uploaded_csv( 'topics', $file );
	$args   = array(
		'page' => 'nh-theme-faqs',
		'tab'  => 'topics',
	);

	if ( ! empty( $result['ok'] ) ) {
		$args['imported'] = 'topics';
		$args['count']    = (int) $result['imported'];
		$args['skipped']  = (int) $result['skipped'];
	} else {
		$args['import_error'] = isset( $result['message'] ) ? $result['message'] : 'upload';
	}

	wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
	exit;
}

add_action( 'admin_post_nh_theme_faq_import_items', 'nh_theme_faq_handle_import_items' );
function nh_theme_faq_handle_import_items() {
	if ( ! nh_theme_faq_user_can_edit() ) {
		wp_die( esc_html__( 'You do not have permission to edit FAQs.', 'nh-theme' ), '', array( 'response' => 403 ) );
	}

	check_admin_referer( 'nh_theme_faq_import_items' );

	$file   = isset( $_FILES['nh_faq_items_csv'] ) ? $_FILES['nh_faq_items_csv'] : array();
	$result = nh_theme_faq_import_uploaded_csv( 'items', $file );
	$args   = array(
		'page' => 'nh-theme-faqs',
		'tab'  => 'questions',
	);

	if ( ! empty( $result['ok'] ) ) {
		$args['imported'] = 'items';
		$args['count']    = (int) $result['imported'];
		$args['skipped']  = (int) $result['skipped'];
	} else {
		$args['import_error'] = isset( $result['message'] ) ? $result['message'] : 'upload';
	}

	wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
	exit;
}
