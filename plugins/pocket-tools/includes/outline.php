<?php
/**
 * Heading outline desk. Local markup only — never fetches URLs.
 *
 * @package OneNight\PocketTools
 */

namespace OneNight\PocketTools;

defined( 'ABSPATH' ) || exit;

/**
 * Issue keys the desk can preview and apply.
 *
 * @return array<string, string>
 */
function outline_issue_labels(): array {
	return array(
		'lift' => __( 'Outline does not start at heading 1', 'pocket-tools' ),
		'skip' => __( 'Skipped a heading level', 'pocket-tools' ),
		'many' => __( 'More than one heading 1', 'pocket-tools' ),
	);
}

/**
 * Unique known issue keys.
 *
 * @param mixed $value Raw REST value.
 * @return list<string>
 */
function sanitize_outline_codes( $value ): array {
	if ( is_string( $value ) ) {
		$value = preg_split( '/[\s,]+/', $value, -1, PREG_SPLIT_NO_EMPTY );
	}
	if ( ! is_array( $value ) ) {
		return array();
	}
	$known = outline_issue_labels();
	$out   = array();
	foreach ( $value as $code ) {
		$code = sanitize_key( (string) $code );
		if ( '' === $code || ! isset( $known[ $code ] ) || in_array( $code, $out, true ) ) {
			continue;
		}
		$out[] = $code;
		if ( count( $out ) >= 3 ) {
			break;
		}
	}
	return $out;
}

/**
 * Headings in document order.
 *
 * @param string $html Post content.
 * @return list<array{level: int, text: string}>
 */
function outline_headings( string $html ): array {
	if ( ! preg_match_all( '/<h([1-6])\b[^>]*>(.*?)<\/h\1>/is', $html, $found, PREG_SET_ORDER ) ) {
		return array();
	}
	$out = array();
	foreach ( $found as $row ) {
		$text  = trim( wp_strip_all_tags( html_entity_decode( (string) $row[2], ENT_QUOTES, 'UTF-8' ) ) );
		$out[] = array(
			'level' => (int) $row[1],
			'text'  => $text,
		);
	}
	return $out;
}

/**
 * Map current levels onto a consecutive outline starting at 1.
 *
 * @param list<array{level: int, text: string}> $heads Headings.
 * @return array<int, int>
 */
function outline_straight_map( array $heads ): array {
	$uniq = array();
	foreach ( $heads as $head ) {
		$uniq[ (int) $head['level'] ] = true;
	}
	$levels = array_map( 'intval', array_keys( $uniq ) );
	sort( $levels, SORT_NUMERIC );
	$map = array();
	$n   = 1;
	foreach ( $levels as $level ) {
		$map[ $level ] = min( 6, $n );
		++$n;
	}
	return $map;
}

/**
 * @param list<array{level: int, text: string}> $heads Headings.
 * @return list<array{code: string, label: string, n: int}>
 */
function outline_issues_from( array $heads ): array {
	$labels = outline_issue_labels();
	$out    = array();
	if ( ! $heads ) {
		return $out;
	}
	$min = 6;
	$h1  = 0;
	foreach ( $heads as $head ) {
		$level = (int) $head['level'];
		if ( $level < $min ) {
			$min = $level;
		}
		if ( 1 === $level ) {
			++$h1;
		}
	}
	if ( $min > 1 ) {
		$out[] = array(
			'code'  => 'lift',
			'label' => $labels['lift'],
			'n'     => 1,
		);
	}
	$skip = 0;
	$prev = 0;
	foreach ( $heads as $head ) {
		$level = (int) $head['level'];
		if ( $prev > 0 && ( $level - $prev ) > 1 ) {
			++$skip;
		}
		$prev = $level;
	}
	if ( $skip > 0 ) {
		$out[] = array(
			'code'  => 'skip',
			'label' => $labels['skip'],
			'n'     => $skip,
		);
	}
	if ( $h1 > 1 ) {
		$out[] = array(
			'code'  => 'many',
			'label' => $labels['many'],
			'n'     => $h1 - 1,
		);
	}
	return $out;
}

/**
 * @param int $post_id Post or page.
 * @return array{id: int, title: string, edit: string, heads: list<array{level: int, text: string}>, issues: list<array{code: string, label: string, n: int}>}|\WP_Error
 */
function outline_post_report( int $post_id ) {
	if ( ! current_user_can( 'upload_files' ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot upload files.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	if ( $post_id <= 0 || ! current_user_can( 'edit_post', $post_id ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot edit that post.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	$post = get_post( $post_id );
	if ( ! $post instanceof \WP_Post || ! in_array( $post->post_type, array( 'post', 'page' ), true ) ) {
		return new \WP_Error( 'pocket_tools_outline', __( 'Pick a post or page.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	if ( in_array( $post->post_status, array( 'trash', 'auto-draft' ), true ) ) {
		return new \WP_Error( 'pocket_tools_outline', __( 'Pick a post or page.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$heads  = outline_headings( (string) $post->post_content );
	$issues = outline_issues_from( $heads );
	$edit   = get_edit_post_link( $post_id, 'raw' );
	return array(
		'id'     => $post_id,
		'title'  => get_the_title( $post ),
		'edit'   => is_string( $edit ) ? $edit : '',
		'heads'  => $heads,
		'issues' => $issues,
	);
}

/**
 * Recent posts with a crooked outline.
 *
 * @return array{items: list<array{id: int, title: string, edit: string, n: int, heads: list<array{level: int, text: string}>, issues: list<array{code: string, label: string, n: int}>}>, scanned: int}|\WP_Error
 */
function outline_posts() {
	if ( ! current_user_can( 'upload_files' ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot upload files.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	$query = new \WP_Query(
		array(
			'post_type'              => array( 'post', 'page' ),
			'post_status'            => 'publish',
			'posts_per_page'         => OUTLINE_SCAN,
			'orderby'                => array(
				'date' => 'DESC',
				'ID'   => 'DESC',
			),
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		)
	);
	$ids   = is_array( $query->posts ) ? $query->posts : array();
	$items = array();
	foreach ( $ids as $post_id ) {
		$post_id = (int) $post_id;
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			continue;
		}
		$report = outline_post_report( $post_id );
		if ( is_wp_error( $report ) || empty( $report['issues'] ) ) {
			continue;
		}
		$items[] = array(
			'id'     => $report['id'],
			'title'  => $report['title'],
			'edit'   => $report['edit'],
			'n'      => count( $report['issues'] ),
			'heads'  => $report['heads'],
			'issues' => $report['issues'],
		);
		if ( count( $items ) >= OUTLINE_LIST ) {
			break;
		}
	}
	return array(
		'items'   => $items,
		'scanned' => count( $ids ),
	);
}

/**
 * Rewrite heading tags. Never fetches URLs.
 *
 * @param string           $html    Post content.
 * @param array<int, int>  $map     Old level → new level.
 * @param bool             $one_h1  Extra H1s become H2.
 * @return array{html: string, lines: list<string>, n: int}
 */
function outline_rewrite( string $html, array $map, bool $one_h1 ): array {
	$lines   = array();
	$n       = 0;
	$seen_h1 = false;
	$out     = preg_replace_callback(
		'/<h([1-6])(\b[^>]*)>(.*?)<\/h\1>/is',
		static function ( $m ) use ( $map, $one_h1, &$seen_h1, &$lines, &$n ) {
			$from = (int) $m[1];
			$to   = isset( $map[ $from ] ) ? (int) $map[ $from ] : $from;
			if ( $one_h1 && 1 === $to ) {
				if ( $seen_h1 ) {
					$to = 2;
				} else {
					$seen_h1 = true;
				}
			} elseif ( 1 === $to ) {
				$seen_h1 = true;
			}
			$text = trim( wp_strip_all_tags( html_entity_decode( (string) $m[3], ENT_QUOTES, 'UTF-8' ) ) );
			if ( $to !== $from ) {
				++$n;
				$lines[] = sprintf(
					/* translators: 1: old heading level, 2: heading text, 3: new heading level */
					__( 'H%1$s %2$s → H%3$s', 'pocket-tools' ),
					(string) $from,
					'' !== $text ? $text : __( 'Heading', 'pocket-tools' ),
					(string) $to
				);
			}
			return '<h' . $to . $m[2] . '>' . $m[3] . '</h' . $to . '>';
		},
		$html
	);
	return array(
		'html'  => is_string( $out ) ? $out : $html,
		'lines' => $lines,
		'n'     => $n,
	);
}

/**
 * @param string $content Post content.
 */
function outline_hash( string $content ): string {
	return md5( $content );
}

/**
 * Dry-run selected outline fixes. Nothing is written.
 *
 * @param int          $post_id Post.
 * @param list<string> $codes   Issue keys.
 * @return array{post: int, title: string, copy: string, note: string, n: int}|\WP_Error
 */
function outline_preview( int $post_id, array $codes ) {
	$report = outline_post_report( $post_id );
	if ( is_wp_error( $report ) ) {
		return $report;
	}
	$codes = sanitize_outline_codes( $codes );
	if ( ! $codes ) {
		return new \WP_Error( 'pocket_tools_outline', __( 'Choose outline fixes first.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$have = array();
	foreach ( $report['issues'] as $issue ) {
		$have[ $issue['code'] ] = $issue;
	}
	$want = array();
	foreach ( $codes as $code ) {
		if ( isset( $have[ $code ] ) ) {
			$want[] = $code;
		}
	}
	if ( ! $want ) {
		return new \WP_Error( 'pocket_tools_outline', __( 'Those outline issues are not on that post.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$post = get_post( $post_id );
	if ( ! $post instanceof \WP_Post ) {
		return new \WP_Error( 'pocket_tools_outline', __( 'Pick a post or page.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$straight = in_array( 'lift', $want, true ) || in_array( 'skip', $want, true );
	$map      = $straight ? outline_straight_map( $report['heads'] ) : array();
	$fixed    = outline_rewrite( (string) $post->post_content, $map, in_array( 'many', $want, true ) );
	if ( $fixed['n'] < 1 ) {
		return new \WP_Error( 'pocket_tools_outline', __( 'Those outline issues are not on that post.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	return array(
		'post'  => $post_id,
		'title' => $report['title'],
		'copy'  => implode( "\n", $fixed['lines'] ),
		'n'     => $fixed['n'],
		'note'  => sprintf(
			/* translators: 1: heading change count, 2: post title */
			__( 'Preview: would move %1$s heading(s) on %2$s.', 'pocket-tools' ),
			number_format_i18n( $fixed['n'] ),
			$report['title']
		),
	);
}

/**
 * Apply selected outline fixes. Undo pointer lives in post meta.
 *
 * @param int          $post_id Post.
 * @param list<string> $codes   Issue keys.
 * @return array{post: int, title: string, note: string}|\WP_Error
 */
function outline_keep( int $post_id, array $codes ) {
	$prep = outline_preview( $post_id, $codes );
	if ( is_wp_error( $prep ) ) {
		return $prep;
	}
	$post = get_post( $post_id );
	if ( ! $post instanceof \WP_Post ) {
		return new \WP_Error( 'pocket_tools_outline', __( 'Pick a post or page.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$codes    = sanitize_outline_codes( $codes );
	$content  = (string) $post->post_content;
	$report   = outline_post_report( $post_id );
	$heads    = ( is_array( $report ) && isset( $report['heads'] ) ) ? $report['heads'] : array();
	$straight = in_array( 'lift', $codes, true ) || in_array( 'skip', $codes, true );
	$map      = $straight ? outline_straight_map( $heads ) : array();
	$fixed    = outline_rewrite( $content, $map, in_array( 'many', $codes, true ) );
	$ok       = wp_update_post(
		wp_slash(
			array(
				'ID'           => $post_id,
				'post_content' => $fixed['html'],
			)
		),
		true
	);
	if ( is_wp_error( $ok ) || (int) $ok < 1 ) {
		return new \WP_Error( 'pocket_tools_outline', __( 'WordPress would not keep that outline.', 'pocket-tools' ), array( 'status' => 500 ) );
	}
	$fresh = get_post( $post_id );
	$now_c = ( $fresh instanceof \WP_Post ) ? (string) $fresh->post_content : $fixed['html'];
	update_post_meta(
		$post_id,
		META_OUTLINE,
		array(
			'content' => $content,
			'hash'    => outline_hash( $now_c ),
		)
	);
	return array(
		'post'  => $post_id,
		'title' => (string) $prep['title'],
		'note'  => sprintf(
			/* translators: 1: heading change count, 2: post title */
			__( 'Moved %1$s heading(s) on %2$s.', 'pocket-tools' ),
			number_format_i18n( (int) $prep['n'] ),
			(string) $prep['title']
		),
	);
}

/**
 * Restore the previous heading outline.
 *
 * @param int $post_id Post.
 * @return array{post: int, title: string, note: string}|\WP_Error
 */
function outline_undo( int $post_id ) {
	if ( ! current_user_can( 'upload_files' ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot upload files.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	if ( $post_id <= 0 || ! current_user_can( 'edit_post', $post_id ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot edit that post.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	$saved = get_post_meta( $post_id, META_OUTLINE, true );
	if ( ! is_array( $saved ) || ! array_key_exists( 'content', $saved ) ) {
		return new \WP_Error( 'pocket_tools_outline', __( 'That post has no outline to undo.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$post = get_post( $post_id );
	if ( ! $post instanceof \WP_Post ) {
		return new \WP_Error( 'pocket_tools_outline', __( 'Pick a post or page.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$hash = isset( $saved['hash'] ) ? (string) $saved['hash'] : '';
	if ( '' === $hash || outline_hash( (string) $post->post_content ) !== $hash ) {
		return new \WP_Error( 'pocket_tools_outline', __( 'The post changed since this outline.', 'pocket-tools' ), array( 'status' => 409 ) );
	}
	$ok = wp_update_post(
		wp_slash(
			array(
				'ID'           => $post_id,
				'post_content' => (string) $saved['content'],
			)
		),
		true
	);
	if ( is_wp_error( $ok ) || (int) $ok < 1 ) {
		return new \WP_Error( 'pocket_tools_outline', __( 'WordPress would not move that outline.', 'pocket-tools' ), array( 'status' => 500 ) );
	}
	delete_post_meta( $post_id, META_OUTLINE );
	return array(
		'post'  => $post_id,
		'title' => get_the_title( $post_id ),
		'note'  => sprintf(
			/* translators: %s: post title */
			__( 'Moved the outline off %s.', 'pocket-tools' ),
			get_the_title( $post_id )
		),
	);
}
