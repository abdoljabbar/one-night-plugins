<?php
/**
 * Line-level diff. Nothing is stored.
 *
 * @package OneNight\PocketTools
 */

namespace OneNight\PocketTools;

defined( 'ABSPATH' ) || exit;

const DIFF_MAX_LINES = 400;
const DIFF_MAX_CHARS = 80000;

/**
 * Cap pasted text without turning it into HTML.
 *
 * @param mixed $value Raw REST value.
 */
function sanitize_diff_text( $value ): string {
	$value = is_string( $value ) ? $value : '';
	$value = wp_unslash( $value );
	$value = str_replace( "\0", '', $value );
	if ( strlen( $value ) > DIFF_MAX_CHARS ) {
		$value = substr( $value, 0, DIFF_MAX_CHARS );
	}
	return $value;
}

/**
 * @param string $text Raw text.
 * @param bool   $trim Strip trailing spaces per line.
 * @return array{lines: list<string>, truncated: bool}
 */
function split_diff_lines( string $text, bool $trim ): array {
	$text  = str_replace( array( "\r\n", "\r" ), "\n", $text );
	$lines = explode( "\n", $text );
	$cut   = count( $lines ) > DIFF_MAX_LINES;
	if ( $cut ) {
		$lines = array_slice( $lines, 0, DIFF_MAX_LINES );
	}
	if ( $trim ) {
		foreach ( $lines as $i => $line ) {
			$lines[ $i ] = rtrim( $line );
		}
	}
	return array(
		'lines'     => $lines,
		'truncated' => $cut,
	);
}

/**
 * Longest-common-subsequence line diff. Caps at DIFF_MAX_LINES.
 *
 * @param string $left  Before.
 * @param string $right After.
 * @param bool   $trim  Ignore trailing spaces.
 * @return array{rows: list<array{op: string, text: string}>, added: int, removed: int, same: int, truncated: bool}
 */
function line_diff( string $left, string $right, bool $trim = false ): array {
	$left_split  = split_diff_lines( $left, $trim );
	$right_split = split_diff_lines( $right, $trim );
	$a           = $left_split['lines'];
	$b           = $right_split['lines'];
	$n           = count( $a );
	$m           = count( $b );
	$dp          = array();
	for ( $i = 0; $i <= $n; $i++ ) {
		$dp[ $i ] = array_fill( 0, $m + 1, 0 );
	}
	for ( $i = $n - 1; $i >= 0; $i-- ) {
		for ( $j = $m - 1; $j >= 0; $j-- ) {
			if ( $a[ $i ] === $b[ $j ] ) {
				$dp[ $i ][ $j ] = 1 + $dp[ $i + 1 ][ $j + 1 ];
			} else {
				$dp[ $i ][ $j ] = max( $dp[ $i + 1 ][ $j ], $dp[ $i ][ $j + 1 ] );
			}
		}
	}

	$rows    = array();
	$added   = 0;
	$removed = 0;
	$same    = 0;
	$i       = 0;
	$j       = 0;
	while ( $i < $n && $j < $m ) {
		if ( $a[ $i ] === $b[ $j ] ) {
			$rows[] = array(
				'op'   => 'same',
				'text' => $a[ $i ],
			);
			++$same;
			++$i;
			++$j;
		} elseif ( $dp[ $i + 1 ][ $j ] >= $dp[ $i ][ $j + 1 ] ) {
			$rows[] = array(
				'op'   => 'del',
				'text' => $a[ $i ],
			);
			++$removed;
			++$i;
		} else {
			$rows[] = array(
				'op'   => 'add',
				'text' => $b[ $j ],
			);
			++$added;
			++$j;
		}
	}
	while ( $i < $n ) {
		$rows[] = array(
			'op'   => 'del',
			'text' => $a[ $i ],
		);
		++$removed;
		++$i;
	}
	while ( $j < $m ) {
		$rows[] = array(
			'op'   => 'add',
			'text' => $b[ $j ],
		);
		++$added;
		++$j;
	}

	return array(
		'rows'      => $rows,
		'added'     => $added,
		'removed'   => $removed,
		'same'      => $same,
		'truncated' => $left_split['truncated'] || $right_split['truncated'],
	);
}

/**
 * Parent post for a revision, or the post itself.
 *
 * @param int $post_id Post or revision.
 */
function revision_parent_id( int $post_id ): int {
	$post = get_post( $post_id );
	if ( ! $post instanceof \WP_Post ) {
		return 0;
	}
	if ( 'revision' === $post->post_type ) {
		return (int) $post->post_parent;
	}
	if ( in_array( $post->post_type, array( 'post', 'page' ), true ) ) {
		return (int) $post->ID;
	}
	return 0;
}

/**
 * @param int $post_id Post or revision.
 */
function revision_can_edit( int $post_id ): bool {
	$parent = revision_parent_id( $post_id );
	return $parent > 0 && current_user_can( 'edit_post', $parent );
}

/**
 * Stored revision posts for a parent. Bypasses the “revisions enabled” gate so
 * a compare still works on copies that already exist.
 *
 * @param int $post_id Parent post.
 * @return list<\WP_Post>
 */
function revision_children( int $post_id ): array {
	if ( $post_id <= 0 ) {
		return array();
	}
	$found = get_posts(
		array(
			'post_type'              => 'revision',
			'post_parent'            => $post_id,
			'post_status'            => 'inherit',
			'posts_per_page'         => REV_MAX,
			'orderby'                => 'date',
			'order'                  => 'DESC',
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);
	$out   = array();
	foreach ( $found as $rev ) {
		if ( $rev instanceof \WP_Post ) {
			$out[] = $rev;
		}
	}
	return $out;
}

/**
 * One-line label. Dates and names only — the body stays off the list.
 *
 * @param \WP_Post $post Post or revision.
 * @param bool     $current True when this is the live copy.
 */
function revision_note( \WP_Post $post, bool $current = false ): string {
	$when = (int) get_post_modified_time( 'U', true, $post );
	$date = $when > 0 ? (string) wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $when ) : '';
	$name = (string) get_the_author_meta( 'display_name', (int) $post->post_author );
	if ( $current ) {
		return sprintf(
			/* translators: 1: datetime, 2: author */
			__( 'Current · %1$s · %2$s', 'pocket-tools' ),
			$date,
			$name
		);
	}
	return sprintf(
		/* translators: 1: datetime, 2: author */
		__( 'Revision · %1$s · %2$s', 'pocket-tools' ),
		$date,
		$name
	);
}

/**
 * Recent posts the current user can edit, with a revision count.
 *
 * @return array{items: list<array{id: int, title: string, n: int, edit: string}>, scanned: int}|\WP_Error
 */
function revision_posts() {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot compare revisions.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	$query = new \WP_Query(
		array(
			'post_type'              => array( 'post', 'page' ),
			'post_status'            => array( 'publish', 'draft', 'pending', 'future', 'private' ),
			'posts_per_page'         => REV_SCAN,
			'orderby'                => 'modified',
			'order'                  => 'DESC',
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		)
	);
	$ids   = is_array( $query->posts ) ? $query->posts : array();
	$items = array();
	foreach ( $ids as $post_id ) {
		$post_id = (int) $post_id;
		if ( $post_id <= 0 || ! current_user_can( 'edit_post', $post_id ) ) {
			continue;
		}
		$revs = revision_children( $post_id );
		$n    = count( $revs );
		if ( $n < 1 ) {
			continue;
		}
		$edit    = get_edit_post_link( $post_id, 'raw' );
		$items[] = array(
			'id'    => $post_id,
			'title' => get_the_title( $post_id ),
			'n'     => $n,
			'edit'  => is_string( $edit ) ? $edit : '',
		);
		if ( count( $items ) >= REV_LIST ) {
			break;
		}
	}
	return array(
		'items'   => $items,
		'scanned' => count( $ids ),
	);
}

/**
 * Current copy plus stored revisions. Bodies stay off this list.
 *
 * @param int $post_id Parent post.
 * @return array{id: int, title: string, items: list<array{id: int, current: bool, note: string}>}|\WP_Error
 */
function revision_versions( int $post_id ) {
	if ( ! revision_can_edit( $post_id ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot edit that post.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	$post = get_post( $post_id );
	if ( ! $post instanceof \WP_Post || ! in_array( $post->post_type, array( 'post', 'page' ), true ) ) {
		return new \WP_Error( 'pocket_tools_post', __( 'That post was not found.', 'pocket-tools' ), array( 'status' => 404 ) );
	}
	$items   = array();
	$items[] = array(
		'id'      => (int) $post->ID,
		'current' => true,
		'note'    => revision_note( $post, true ),
	);
	foreach ( revision_children( (int) $post->ID ) as $rev ) {
		$items[] = array(
			'id'      => (int) $rev->ID,
			'current' => false,
			'note'    => revision_note( $rev, false ),
		);
	}
	return array(
		'id'    => (int) $post->ID,
		'title' => get_the_title( $post ),
		'items' => $items,
	);
}

/**
 * Line-diff two revisions of the same post. Nothing is stored.
 *
 * @param int $left_id  First post or revision.
 * @param int $right_id Second post or revision.
 * @return array<string, mixed>|\WP_Error
 */
function revision_diff( int $left_id, int $right_id ) {
	if ( $left_id <= 0 || $right_id <= 0 ) {
		return new \WP_Error( 'pocket_tools_rev', __( 'Pick two revisions first.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	if ( $left_id === $right_id ) {
		return new \WP_Error( 'pocket_tools_rev', __( 'Pick two different revisions.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$left_parent  = revision_parent_id( $left_id );
	$right_parent = revision_parent_id( $right_id );
	if ( $left_parent <= 0 || $left_parent !== $right_parent ) {
		return new \WP_Error( 'pocket_tools_rev', __( 'Those revisions do not belong to the same post.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	if ( ! current_user_can( 'edit_post', $left_parent ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot edit that post.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	$left  = get_post( $left_id );
	$right = get_post( $right_id );
	if ( ! $left instanceof \WP_Post || ! $right instanceof \WP_Post ) {
		return new \WP_Error( 'pocket_tools_post', __( 'That revision was not found.', 'pocket-tools' ), array( 'status' => 404 ) );
	}
	$out         = line_diff( (string) $left->post_content, (string) $right->post_content, false );
	$out['note'] = sprintf(
		/* translators: %s: post title */
		__( 'Compared two revisions of %s.', 'pocket-tools' ),
		get_the_title( $left_parent )
	);
	$out['id'] = $left_parent;
	return $out;
}
