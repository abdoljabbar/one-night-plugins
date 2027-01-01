<?php
/**
 * Content-link and SEO desk. Local markup only — never fetches URLs.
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
function audit_issue_labels(): array {
	return array(
		'alt'     => __( 'Images without alternative text', 'pocket-tools' ),
		'href'    => __( 'Empty or hash-only links', 'pocket-tools' ),
		'excerpt' => __( 'Missing excerpt', 'pocket-tools' ),
		'thumb'   => __( 'No featured image', 'pocket-tools' ),
	);
}

/**
 * Unique known issue keys, capped so a run cannot stall the toolbox.
 *
 * @param mixed $value Raw REST value.
 * @return list<string>
 */
function sanitize_audit_codes( $value ): array {
	if ( is_string( $value ) ) {
		$value = preg_split( '/[\s,]+/', $value, -1, PREG_SPLIT_NO_EMPTY );
	}
	if ( ! is_array( $value ) ) {
		return array();
	}
	$known = audit_issue_labels();
	$out   = array();
	foreach ( $value as $code ) {
		$code = sanitize_key( (string) $code );
		if ( '' === $code || ! isset( $known[ $code ] ) || in_array( $code, $out, true ) ) {
			continue;
		}
		$out[] = $code;
		if ( count( $out ) >= 4 ) {
			break;
		}
	}
	return $out;
}

/**
 * @param string $tag One img tag.
 */
function audit_img_needs_alt( string $tag ): bool {
	if ( preg_match( '/\balt\s*=\s*(["\'])(.*?)\1/is', $tag, $found ) ) {
		$alt = html_entity_decode( (string) $found[2], ENT_QUOTES, 'UTF-8' );
		return '' === trim( $alt );
	}
	return true;
}

/**
 * @param string $tag One img tag.
 */
function audit_img_id( string $tag ): int {
	if ( preg_match( '/wp-image-(\d+)/', $tag, $found ) ) {
		return (int) $found[1];
	}
	return 0;
}

/**
 * @param string $html Post content.
 * @return list<string>
 */
function audit_img_tags( string $html ): array {
	if ( ! preg_match_all( '/<img\b[^>]*>/i', $html, $found ) ) {
		return array();
	}
	return is_array( $found[0] ) ? $found[0] : array();
}

/**
 * First library image referenced in the content.
 *
 * @param string $html Post content.
 */
function audit_first_image_id( string $html ): int {
	foreach ( audit_img_tags( $html ) as $tag ) {
		$id = audit_img_id( $tag );
		if ( $id > 0 && wp_attachment_is_image( $id ) ) {
			return $id;
		}
	}
	return 0;
}

/**
 * href missing, empty, or only a hash. Never fetches the URL.
 *
 * @param string $attrs Opening-tag attributes.
 */
function audit_href_is_empty( string $attrs ): bool {
	if ( ! preg_match( '/\bhref\s*=\s*(["\'])(.*?)\1/i', $attrs, $found ) ) {
		return true;
	}
	$href = trim( html_entity_decode( (string) $found[2], ENT_QUOTES, 'UTF-8' ) );
	return ( '' === $href || '#' === $href );
}

/**
 * @param string $html Post content.
 */
function audit_empty_link_count( string $html ): int {
	if ( ! preg_match_all( '/<a\b([^>]*)>(.*?)<\/a>/is', $html, $found, PREG_SET_ORDER ) ) {
		return 0;
	}
	$n = 0;
	foreach ( $found as $row ) {
		if ( audit_href_is_empty( (string) $row[1] ) ) {
			++$n;
		}
	}
	return $n;
}

/**
 * @param int $post_id Post or page.
 * @return array{id: int, title: string, edit: string, type: string, issues: list<array{code: string, label: string, n: int}>}|\WP_Error
 */
function audit_post_report( int $post_id ) {
	if ( ! current_user_can( 'upload_files' ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot upload files.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	if ( $post_id <= 0 || ! current_user_can( 'edit_post', $post_id ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot edit that post.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	$post = get_post( $post_id );
	if ( ! $post instanceof \WP_Post || ! in_array( $post->post_type, array( 'post', 'page' ), true ) ) {
		return new \WP_Error( 'pocket_tools_audit', __( 'Pick a post or page.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	if ( in_array( $post->post_status, array( 'trash', 'auto-draft' ), true ) ) {
		return new \WP_Error( 'pocket_tools_audit', __( 'Pick a post or page.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$content = (string) $post->post_content;
	$labels  = audit_issue_labels();
	$issues  = array();
	$alt_n   = 0;
	foreach ( audit_img_tags( $content ) as $tag ) {
		if ( audit_img_needs_alt( $tag ) ) {
			++$alt_n;
		}
	}
	if ( $alt_n > 0 ) {
		$issues[] = array(
			'code'  => 'alt',
			'label' => $labels['alt'],
			'n'     => $alt_n,
		);
	}
	$href_n = audit_empty_link_count( $content );
	if ( $href_n > 0 ) {
		$issues[] = array(
			'code'  => 'href',
			'label' => $labels['href'],
			'n'     => $href_n,
		);
	}
	if ( '' === trim( (string) $post->post_excerpt ) ) {
		$issues[] = array(
			'code'  => 'excerpt',
			'label' => $labels['excerpt'],
			'n'     => 1,
		);
	}
	$thumb = (int) get_post_thumbnail_id( $post_id );
	if ( $thumb <= 0 && audit_first_image_id( $content ) > 0 ) {
		$issues[] = array(
			'code'  => 'thumb',
			'label' => $labels['thumb'],
			'n'     => 1,
		);
	}
	$edit = get_edit_post_link( $post_id, 'raw' );
	return array(
		'id'     => $post_id,
		'title'  => get_the_title( $post ),
		'edit'   => is_string( $edit ) ? $edit : '',
		'type'   => (string) $post->post_type,
		'issues' => $issues,
	);
}

/**
 * Recent posts and pages with at least one local issue. Never fetches URLs.
 *
 * @return array{items: list<array{id: int, title: string, edit: string, type: string, n: int, issues: list<array{code: string, label: string, n: int}>}>, scanned: int}|\WP_Error
 */
function audit_posts() {
	if ( ! current_user_can( 'upload_files' ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot upload files.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	$query = new \WP_Query(
		array(
			'post_type'              => array( 'post', 'page' ),
			'post_status'            => 'publish',
			'posts_per_page'         => AUDIT_SCAN,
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
		$report = audit_post_report( $post_id );
		if ( is_wp_error( $report ) || empty( $report['issues'] ) ) {
			continue;
		}
		$items[] = array(
			'id'     => $report['id'],
			'title'  => $report['title'],
			'edit'   => $report['edit'],
			'type'   => $report['type'],
			'n'      => count( $report['issues'] ),
			'issues' => $report['issues'],
		);
		if ( count( $items ) >= AUDIT_LIST ) {
			break;
		}
	}
	return array(
		'items'   => $items,
		'scanned' => count( $ids ),
	);
}

/**
 * Write alt onto one img tag.
 *
 * @param string $tag Original tag.
 * @param string $alt Plain alt text.
 */
function audit_img_with_alt( string $tag, string $alt ): string {
	$safe = esc_attr( $alt );
	if ( preg_match( '/\balt\s*=\s*(["\']).*?\1/is', $tag ) ) {
		$next = preg_replace_callback(
			'/\balt\s*=\s*(["\']).*?\1/is',
			static function () use ( $safe ) {
				return 'alt="' . $safe . '"';
			},
			$tag,
			1
		);
		return is_string( $next ) ? $next : $tag;
	}
	if ( preg_match( '/\/\s*>$/', $tag ) ) {
		$next = preg_replace_callback(
			'/\/\s*>$/',
			static function () use ( $safe ) {
				return ' alt="' . $safe . '" />';
			},
			$tag,
			1
		);
		return is_string( $next ) ? $next : $tag;
	}
	$next = preg_replace_callback(
		'/>$/',
		static function () use ( $safe ) {
			return ' alt="' . $safe . '">';
		},
		$tag,
		1
	);
	return is_string( $next ) ? $next : $tag;
}

/**
 * Fill empty alt attributes from the attachment or the post title.
 *
 * @param string $html  Post content.
 * @param string $title Post title fallback.
 * @return array{html: string, n: int}
 */
function audit_fix_alt( string $html, string $title ): array {
	$n   = 0;
	$out = preg_replace_callback(
		'/<img\b[^>]*>/i',
		static function ( $m ) use ( &$n, $title ) {
			$tag = (string) $m[0];
			if ( ! audit_img_needs_alt( $tag ) ) {
				return $tag;
			}
			$id  = audit_img_id( $tag );
			$alt = ( $id > 0 ) ? image_alt( $id ) : '';
			if ( '' === $alt ) {
				$alt = $title;
			}
			if ( '' === $alt ) {
				$alt = __( 'Image', 'pocket-tools' );
			}
			++$n;
			return audit_img_with_alt( $tag, $alt );
		},
		$html
	);
	return array(
		'html' => is_string( $out ) ? $out : $html,
		'n'    => $n,
	);
}

/**
 * Unwrap empty and hash-only links. Inner markup stays.
 *
 * @param string $html Post content.
 * @return array{html: string, n: int}
 */
function audit_fix_href( string $html ): array {
	$n   = 0;
	$out = preg_replace_callback(
		'/<a\b([^>]*)>(.*?)<\/a>/is',
		static function ( $m ) use ( &$n ) {
			if ( ! audit_href_is_empty( (string) $m[1] ) ) {
				return (string) $m[0];
			}
			++$n;
			return (string) $m[2];
		},
		$html
	);
	return array(
		'html' => is_string( $out ) ? $out : $html,
		'n'    => $n,
	);
}

/**
 * Fingerprint used to refuse undo after a later edit.
 *
 * @param string $content Post content.
 * @param string $excerpt Excerpt.
 * @param int    $thumb   Featured image id.
 */
function audit_hash( string $content, string $excerpt, int $thumb ): string {
	return md5( $content . "\n" . $excerpt . "\n" . (string) $thumb );
}

/**
 * Dry-run selected fixes. Nothing is written. Never fetches URLs.
 *
 * @param int          $post_id Post.
 * @param list<string> $codes   Issue keys.
 * @return array{post: int, title: string, copy: string, note: string, n: int}|\WP_Error
 */
function audit_preview( int $post_id, array $codes ) {
	$report = audit_post_report( $post_id );
	if ( is_wp_error( $report ) ) {
		return $report;
	}
	$codes = sanitize_audit_codes( $codes );
	if ( ! $codes ) {
		return new \WP_Error( 'pocket_tools_audit', __( 'Choose issues to fix.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$have = array();
	foreach ( $report['issues'] as $issue ) {
		$have[ $issue['code'] ] = $issue;
	}
	$lines = array();
	$n     = 0;
	foreach ( $codes as $code ) {
		if ( ! isset( $have[ $code ] ) ) {
			continue;
		}
		$n      += (int) $have[ $code ]['n'];
		$lines[] = (string) $have[ $code ]['label'];
	}
	if ( ! $lines ) {
		return new \WP_Error( 'pocket_tools_audit', __( 'Those issues are not on that post.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$copy = implode( "\n", $lines );
	return array(
		'post'  => $post_id,
		'title' => $report['title'],
		'copy'  => $copy,
		'n'     => $n,
		'note'  => sprintf(
			/* translators: 1: issue count, 2: post title */
			__( 'Preview: would fix %1$s issue(s) on %2$s.', 'pocket-tools' ),
			number_format_i18n( $n ),
			$report['title']
		),
	);
}

/**
 * Apply selected local fixes. Undo pointer lives in post meta.
 *
 * @param int          $post_id Post.
 * @param list<string> $codes   Issue keys.
 * @return array{post: int, title: string, note: string}|\WP_Error
 */
function audit_keep( int $post_id, array $codes ) {
	$prep = audit_preview( $post_id, $codes );
	if ( is_wp_error( $prep ) ) {
		return $prep;
	}
	$post = get_post( $post_id );
	if ( ! $post instanceof \WP_Post ) {
		return new \WP_Error( 'pocket_tools_audit', __( 'Pick a post or page.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$codes   = sanitize_audit_codes( $codes );
	$content = (string) $post->post_content;
	$excerpt = (string) $post->post_excerpt;
	$thumb   = (int) get_post_thumbnail_id( $post_id );
	$next_c  = $content;
	$next_e  = $excerpt;
	$next_t  = $thumb;
	if ( in_array( 'alt', $codes, true ) ) {
		$fixed  = audit_fix_alt( $next_c, (string) $prep['title'] );
		$next_c = $fixed['html'];
	}
	if ( in_array( 'href', $codes, true ) ) {
		$fixed  = audit_fix_href( $next_c );
		$next_c = $fixed['html'];
	}
	if ( in_array( 'excerpt', $codes, true ) && '' === trim( $excerpt ) ) {
		$next_e = wp_trim_words( wp_strip_all_tags( $content ), 24 );
	}
	if ( in_array( 'thumb', $codes, true ) && $thumb <= 0 ) {
		$first = audit_first_image_id( $content );
		if ( $first > 0 ) {
			$next_t = $first;
		}
	}
	$ok = wp_update_post(
		wp_slash(
			array(
				'ID'           => $post_id,
				'post_content' => $next_c,
				'post_excerpt' => $next_e,
			)
		),
		true
	);
	if ( is_wp_error( $ok ) || (int) $ok < 1 ) {
		return new \WP_Error( 'pocket_tools_audit', __( 'WordPress would not keep those fixes.', 'pocket-tools' ), array( 'status' => 500 ) );
	}
	if ( $next_t !== $thumb ) {
		$set = set_post_thumbnail( $post_id, $next_t );
		if ( ! $set ) {
			update_post_meta( $post_id, '_thumbnail_id', $next_t );
		}
	}
	$fresh = get_post( $post_id );
	$now_c = ( $fresh instanceof \WP_Post ) ? (string) $fresh->post_content : $next_c;
	$now_e = ( $fresh instanceof \WP_Post ) ? (string) $fresh->post_excerpt : $next_e;
	$now_t = (int) get_post_thumbnail_id( $post_id );
	if ( $now_t <= 0 && $next_t > 0 ) {
		$now_t = $next_t;
	}
	update_post_meta(
		$post_id,
		META_AUDIT,
		array(
			'content' => $content,
			'excerpt' => $excerpt,
			'thumb'   => $thumb,
			'hash'    => audit_hash( $now_c, $now_e, $now_t ),
		)
	);
	return array(
		'post'  => $post_id,
		'title' => (string) $prep['title'],
		'note'  => sprintf(
			/* translators: 1: issue count, 2: post title */
			__( 'Fixed %1$s issue(s) on %2$s.', 'pocket-tools' ),
			number_format_i18n( (int) $prep['n'] ),
			(string) $prep['title']
		),
	);
}

/**
 * Restore the previous content, excerpt, and featured image.
 *
 * @param int $post_id Post.
 * @return array{post: int, title: string, note: string}|\WP_Error
 */
function audit_undo( int $post_id ) {
	if ( ! current_user_can( 'upload_files' ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot upload files.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	if ( $post_id <= 0 || ! current_user_can( 'edit_post', $post_id ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot edit that post.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	$saved = get_post_meta( $post_id, META_AUDIT, true );
	if ( ! is_array( $saved ) || ! array_key_exists( 'content', $saved ) || ! array_key_exists( 'excerpt', $saved ) ) {
		return new \WP_Error( 'pocket_tools_audit', __( 'That post has no audit to undo.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$post = get_post( $post_id );
	if ( ! $post instanceof \WP_Post ) {
		return new \WP_Error( 'pocket_tools_audit', __( 'Pick a post or page.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$thumb = (int) get_post_thumbnail_id( $post_id );
	$hash  = isset( $saved['hash'] ) ? (string) $saved['hash'] : '';
	if ( '' === $hash || audit_hash( (string) $post->post_content, (string) $post->post_excerpt, $thumb ) !== $hash ) {
		return new \WP_Error( 'pocket_tools_audit', __( 'The post changed since this audit.', 'pocket-tools' ), array( 'status' => 409 ) );
	}
	$ok = wp_update_post(
		wp_slash(
			array(
				'ID'           => $post_id,
				'post_content' => (string) $saved['content'],
				'post_excerpt' => (string) $saved['excerpt'],
			)
		),
		true
	);
	if ( is_wp_error( $ok ) || (int) $ok < 1 ) {
		return new \WP_Error( 'pocket_tools_audit', __( 'WordPress would not move that audit.', 'pocket-tools' ), array( 'status' => 500 ) );
	}
	$prev = isset( $saved['thumb'] ) ? (int) $saved['thumb'] : 0;
	if ( $prev > 0 ) {
		$set = set_post_thumbnail( $post_id, $prev );
		if ( ! $set ) {
			update_post_meta( $post_id, '_thumbnail_id', $prev );
		}
	} else {
		delete_post_thumbnail( $post_id );
		delete_post_meta( $post_id, '_thumbnail_id' );
	}
	delete_post_meta( $post_id, META_AUDIT );
	return array(
		'post'  => $post_id,
		'title' => get_the_title( $post_id ),
		'note'  => sprintf(
			/* translators: %s: post title */
			__( 'Moved the audit off %s.', 'pocket-tools' ),
			get_the_title( $post_id )
		),
	);
}
