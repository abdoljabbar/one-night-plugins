<?php
/**
 * Internal stitch desk. Local markup only — never fetches URLs.
 *
 * @package OneNight\PocketTools
 */

namespace OneNight\PocketTools;

defined( 'ABSPATH' ) || exit;

/**
 * Query-string permalink that php -S can always resolve.
 *
 * @param int $post_id Post.
 */
function stitch_plain_url( int $post_id ): string {
	return home_url( '/index.php?p=' . $post_id );
}

/**
 * Same-site href → post id. Foreign hosts and hashes are ignored. Never fetches.
 *
 * @param string $href Raw href.
 */
function stitch_href_target( string $href ): int {
	$href = trim( html_entity_decode( $href, ENT_QUOTES, 'UTF-8' ) );
	if ( '' === $href || '#' === $href[0] ) {
		return 0;
	}
	if ( preg_match( '/^(mailto:|javascript:|tel:|data:)/i', $href ) ) {
		return 0;
	}
	$parts = wp_parse_url( $href );
	if ( ! is_array( $parts ) ) {
		return 0;
	}
	$host = isset( $parts['host'] ) ? (string) $parts['host'] : '';
	if ( ! rewrite_host_is_local( $host ) ) {
		return 0;
	}
	$query = isset( $parts['query'] ) ? (string) $parts['query'] : '';
	if ( '' !== $query ) {
		$q = array();
		wp_parse_str( $query, $q );
		if ( ! empty( $q['p'] ) ) {
			return absint( $q['p'] );
		}
		if ( ! empty( $q['page_id'] ) ) {
			return absint( $q['page_id'] );
		}
	}
	$path = isset( $parts['path'] ) ? (string) $parts['path'] : '';
	if ( '' === $host && 0 !== strpos( $href, '?' ) && ( '' === $path || '/' !== $path[0] ) ) {
		return 0;
	}
	$full = $href;
	if ( '' === $host ) {
		$full = ( 0 === strpos( $href, '?' ) ) ? home_url( '/' . ltrim( $href, '/' ) ) : home_url( $href );
	}
	$id = url_to_postid( $full );
	return $id > 0 ? $id : 0;
}

/**
 * Outbound same-site post ids from content. Self-links are dropped.
 *
 * @param string $html    Post content.
 * @param int    $post_id Source post.
 * @return list<int>
 */
function stitch_outbound( string $html, int $post_id ): array {
	if ( ! preg_match_all( '/<a\b([^>]*)>/i', $html, $found, PREG_SET_ORDER ) ) {
		return array();
	}
	$out  = array();
	$seen = array();
	foreach ( $found as $row ) {
		$attrs = (string) $row[1];
		if ( ! preg_match( '/href\s*=\s*(["\'])(.*?)\\1/i', $attrs, $href ) ) {
			continue;
		}
		$target = stitch_href_target( (string) $href[2] );
		if ( $target <= 0 || $target === $post_id || isset( $seen[ $target ] ) ) {
			continue;
		}
		$seen[ $target ] = true;
		$out[]           = $target;
	}
	return $out;
}

/**
 * @param string $content Post content.
 */
function stitch_hash( string $content ): string {
	return md5( $content );
}

/**
 * Scan recent posts. Hubs are the newest; unlinked posts have no inbound mention.
 *
 * @return array{hubs: list<array{id: int, title: string, inbound: int, outbound: int, edit: string}>, orphans: list<array{id: int, title: string, inbound: int, outbound: int, edit: string}>, scanned: int}|\WP_Error
 */
function stitch_board() {
	if ( ! current_user_can( 'upload_files' ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot upload files.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	$query = new \WP_Query(
		array(
			'post_type'              => array( 'post', 'page' ),
			'post_status'            => 'publish',
			'posts_per_page'         => STITCH_SCAN,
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
	$set   = array();
	foreach ( $ids as $post_id ) {
		$set[ (int) $post_id ] = true;
	}
	$inbound = array();
	$cards   = array();
	foreach ( $ids as $post_id ) {
		$post_id = (int) $post_id;
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			continue;
		}
		$post = get_post( $post_id );
		if ( ! $post instanceof \WP_Post ) {
			continue;
		}
		$out = stitch_outbound( (string) $post->post_content, $post_id );
		foreach ( $out as $target ) {
			if ( ! isset( $set[ $target ] ) ) {
				continue;
			}
			if ( ! isset( $inbound[ $target ] ) ) {
				$inbound[ $target ] = 0;
			}
			++$inbound[ $target ];
		}
		$edit    = get_edit_post_link( $post_id, 'raw' );
		$cards[] = array(
			'id'       => $post_id,
			'title'    => get_the_title( $post ),
			'outbound' => count( $out ),
			'edit'     => is_string( $edit ) ? $edit : '',
		);
	}
	$hubs    = array();
	$orphans = array();
	foreach ( $cards as $card ) {
		$n    = isset( $inbound[ $card['id'] ] ) ? (int) $inbound[ $card['id'] ] : 0;
		$item = array(
			'id'       => $card['id'],
			'title'    => $card['title'],
			'inbound'  => $n,
			'outbound' => (int) $card['outbound'],
			'edit'     => $card['edit'],
		);
		if ( count( $hubs ) < STITCH_LIST ) {
			$hubs[] = $item;
		}
		if ( 0 === $n && count( $orphans ) < STITCH_LIST ) {
			$orphans[] = $item;
		}
	}
	return array(
		'hubs'    => $hubs,
		'orphans' => $orphans,
		'scanned' => count( $ids ),
	);
}

/**
 * Load a post the current user can stitch.
 *
 * @param int $post_id Post.
 * @return \WP_Post|\WP_Error
 */
function stitch_post( int $post_id ) {
	if ( ! current_user_can( 'upload_files' ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot upload files.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	if ( $post_id <= 0 || ! current_user_can( 'edit_post', $post_id ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot edit that post.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	$post = get_post( $post_id );
	if ( ! $post instanceof \WP_Post || ! in_array( $post->post_type, array( 'post', 'page' ), true ) ) {
		return new \WP_Error( 'pocket_tools_stitch', __( 'Pick a post or page.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	if ( in_array( $post->post_status, array( 'trash', 'auto-draft' ), true ) ) {
		return new \WP_Error( 'pocket_tools_stitch', __( 'Pick a post or page.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	return $post;
}

/**
 * Markup appended to the hub. Titles only.
 *
 * @param int    $orphan_id Orphan post.
 * @param string $title     Orphan title.
 */
function stitch_markup( int $orphan_id, string $title ): string {
	return '<p class="pt-stitch"><a class="pt-stitch-link" href="' . esc_url( stitch_plain_url( $orphan_id ) ) . '">' . esc_html( $title ) . '</a></p>';
}

/**
 * Dry-run a mention. Nothing is written. Never fetches URLs.
 *
 * @param int $hub_id    Hub post.
 * @param int $orphan_id Unlinked post.
 * @return array{hub: int, orphan: int, hub_title: string, orphan_title: string, copy: string, note: string}|\WP_Error
 */
function stitch_preview( int $hub_id, int $orphan_id ) {
	$hub = stitch_post( $hub_id );
	if ( is_wp_error( $hub ) ) {
		return $hub;
	}
	$orphan = stitch_post( $orphan_id );
	if ( is_wp_error( $orphan ) ) {
		return $orphan;
	}
	if ( $hub_id === $orphan_id ) {
		return new \WP_Error( 'pocket_tools_stitch', __( 'Pick two different posts.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$hub_title    = get_the_title( $hub );
	$orphan_title = get_the_title( $orphan );
	if ( false !== strpos( (string) $hub->post_content, 'class="pt-stitch-link"' ) && false !== strpos( (string) $hub->post_content, stitch_plain_url( $orphan_id ) ) ) {
		return new \WP_Error( 'pocket_tools_stitch', __( 'That hub already mentions that post.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	return array(
		'hub'          => $hub_id,
		'orphan'       => $orphan_id,
		'hub_title'    => $hub_title,
		'orphan_title' => $orphan_title,
		'copy'         => $hub_title . ' → ' . $orphan_title,
		'note'         => sprintf(
			/* translators: 1: hub title, 2: unlinked title */
			__( 'Preview: would mention %2$s on %1$s.', 'pocket-tools' ),
			$hub_title,
			$orphan_title
		),
	);
}

/**
 * Append a title link on the hub. Undo pointer lives in post meta.
 *
 * @param int $hub_id    Hub post.
 * @param int $orphan_id Unlinked post.
 * @return array{hub: int, orphan: int, hub_title: string, orphan_title: string, note: string}|\WP_Error
 */
function stitch_keep( int $hub_id, int $orphan_id ) {
	$prep = stitch_preview( $hub_id, $orphan_id );
	if ( is_wp_error( $prep ) ) {
		return $prep;
	}
	$hub = get_post( $hub_id );
	if ( ! $hub instanceof \WP_Post ) {
		return new \WP_Error( 'pocket_tools_stitch', __( 'Pick a post or page.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$content = (string) $hub->post_content;
	$next    = $content . "\n\n" . stitch_markup( $orphan_id, (string) $prep['orphan_title'] );
	$ok      = wp_update_post(
		wp_slash(
			array(
				'ID'           => $hub_id,
				'post_content' => $next,
			)
		),
		true
	);
	if ( is_wp_error( $ok ) || (int) $ok < 1 ) {
		return new \WP_Error( 'pocket_tools_stitch', __( 'WordPress would not keep that stitch.', 'pocket-tools' ), array( 'status' => 500 ) );
	}
	$fresh = get_post( $hub_id );
	$now_c = ( $fresh instanceof \WP_Post ) ? (string) $fresh->post_content : $next;
	update_post_meta(
		$hub_id,
		META_STITCH,
		array(
			'content' => $content,
			'orphan'  => $orphan_id,
			'hash'    => stitch_hash( $now_c ),
		)
	);
	return array(
		'hub'          => $hub_id,
		'orphan'       => $orphan_id,
		'hub_title'    => (string) $prep['hub_title'],
		'orphan_title' => (string) $prep['orphan_title'],
		'note'         => sprintf(
			/* translators: 1: hub title, 2: unlinked title */
			__( 'Mentioned %2$s on %1$s.', 'pocket-tools' ),
			(string) $prep['hub_title'],
			(string) $prep['orphan_title']
		),
	);
}

/**
 * Restore the previous hub content.
 *
 * @param int $hub_id Hub post.
 * @return array{hub: int, title: string, note: string}|\WP_Error
 */
function stitch_undo( int $hub_id ) {
	if ( ! current_user_can( 'upload_files' ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot upload files.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	if ( $hub_id <= 0 || ! current_user_can( 'edit_post', $hub_id ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot edit that post.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	$saved = get_post_meta( $hub_id, META_STITCH, true );
	if ( ! is_array( $saved ) || ! array_key_exists( 'content', $saved ) ) {
		return new \WP_Error( 'pocket_tools_stitch', __( 'That post has no stitch to undo.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$post = get_post( $hub_id );
	if ( ! $post instanceof \WP_Post ) {
		return new \WP_Error( 'pocket_tools_stitch', __( 'Pick a post or page.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$hash = isset( $saved['hash'] ) ? (string) $saved['hash'] : '';
	if ( '' === $hash || stitch_hash( (string) $post->post_content ) !== $hash ) {
		return new \WP_Error( 'pocket_tools_stitch', __( 'The post changed since this stitch.', 'pocket-tools' ), array( 'status' => 409 ) );
	}
	$ok = wp_update_post(
		wp_slash(
			array(
				'ID'           => $hub_id,
				'post_content' => (string) $saved['content'],
			)
		),
		true
	);
	if ( is_wp_error( $ok ) || (int) $ok < 1 ) {
		return new \WP_Error( 'pocket_tools_stitch', __( 'WordPress would not move that stitch.', 'pocket-tools' ), array( 'status' => 500 ) );
	}
	delete_post_meta( $hub_id, META_STITCH );
	return array(
		'hub'   => $hub_id,
		'title' => get_the_title( $hub_id ),
		'note'  => sprintf(
			/* translators: %s: hub title */
			__( 'Moved the stitch off %s.', 'pocket-tools' ),
			get_the_title( $hub_id )
		),
	);
}
