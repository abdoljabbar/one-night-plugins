<?php
/**
 * Match a local path against rewrite rules. Nothing is stored, nothing is fetched.
 *
 * @package OneNight\PocketTools
 */

namespace OneNight\PocketTools;

defined( 'ABSPATH' ) || exit;

/**
 * @param mixed $value Raw REST value.
 */
function sanitize_rewrite_value( $value ): string {
	$value = is_string( $value ) ? $value : '';
	$value = preg_replace( '/[\x00-\x1F\x7F]/', '', $value );
	$value = trim( (string) $value );
	if ( strlen( $value ) > 500 ) {
		$value = substr( $value, 0, 500 );
	}
	return $value;
}

/**
 * Only this site's host. A foreign host is refused so this lab never looks elsewhere.
 *
 * @param string $host Hostname from the paste.
 */
function rewrite_host_is_local( string $host ): bool {
	$host = strtolower( $host );
	if ( '' === $host ) {
		return true;
	}
	$allowed = array();
	foreach ( array( home_url(), site_url() ) as $url ) {
		$found = wp_parse_url( $url, PHP_URL_HOST );
		if ( is_string( $found ) && '' !== $found ) {
			$allowed[] = strtolower( $found );
		}
	}
	return in_array( $host, $allowed, true );
}

/**
 * @param string $query Raw query without ?.
 * @return list<array{key: string, value: string}>
 */
function rewrite_query_vars( string $query ): array {
	if ( '' === $query ) {
		return array();
	}
	$parsed = array();
	wp_parse_str( $query, $parsed );
	$out = array();
	foreach ( $parsed as $key => $val ) {
		if ( count( $out ) >= 20 ) {
			break;
		}
		if ( is_array( $val ) ) {
			$val = wp_json_encode( $val );
		}
		$out[] = array(
			'key'   => sanitize_key( (string) $key ),
			'value' => sanitize_text_field( (string) $val ),
		);
	}
	return $out;
}

/**
 * Query-string pairs win when the same key also came from a rewrite rule.
 *
 * @param list<array{key: string, value: string}> $vars  Rewrite vars.
 * @param string                                  $query Raw query without ?.
 * @return list<array{key: string, value: string}>
 */
function merge_rewrite_vars( array $vars, string $query ): array {
	$from_query = rewrite_query_vars( $query );
	if ( array() === $from_query ) {
		return $vars;
	}
	if ( array() === $vars ) {
		return $from_query;
	}
	$seen = array();
	foreach ( $from_query as $pair ) {
		$seen[ $pair['key'] ] = $pair;
	}
	$out = array();
	foreach ( $vars as $pair ) {
		$key = $pair['key'];
		if ( isset( $seen[ $key ] ) ) {
			$out[] = $seen[ $key ];
			unset( $seen[ $key ] );
		} else {
			$out[] = $pair;
		}
	}
	foreach ( $seen as $pair ) {
		$out[] = $pair;
	}
	return $out;
}

/**
 * Walk pretty-permalink rules. The paste is the subject, never the pattern.
 *
 * @param string $request Path without a leading slash.
 * @return array{matched: bool, rule: string, query: string, vars: list<array{key: string, value: string}>}
 */
function match_rewrite_rule( string $request ): array {
	$empty = array(
		'matched' => false,
		'rule'    => '',
		'query'   => '',
		'vars'    => array(),
	);
	global $wp_rewrite;
	if ( ! $wp_rewrite instanceof \WP_Rewrite ) {
		return $empty;
	}
	$rules = $wp_rewrite->wp_rewrite_rules();
	if ( ! is_array( $rules ) || array() === $rules ) {
		return $empty;
	}

	$subjects = array( $request );
	$decoded  = rawurldecode( $request );
	if ( $decoded !== $request ) {
		$subjects[] = $decoded;
	}

	foreach ( $rules as $match => $query ) {
		if ( ! is_string( $match ) || ! is_string( $query ) || '' === $match ) {
			continue;
		}
		$hits = array();
		foreach ( $subjects as $subject ) {
			$ok = preg_match( '#^' . $match . '#', $subject, $hits );
			if ( 1 === $ok ) {
				break;
			}
			$hits = array();
		}
		if ( array() === $hits ) {
			continue;
		}
		$query_body = (string) preg_replace( '!^.+\?!', '', $query );
		if ( class_exists( '\WP_MatchesMapRegex' ) ) {
			$query_body = \WP_MatchesMapRegex::apply( $query_body, $hits );
		}
		return array(
			'matched' => true,
			'rule'    => sanitize_text_field( $match ),
			'query'   => sanitize_text_field( $query_body ),
			'vars'    => rewrite_query_vars( $query_body ),
		);
	}

	return $empty;
}

/**
 * Public post the current user may read. Drafts stay hidden.
 *
 * @param int $post_id Post ID.
 * @return array{id: int, title: string, type: string, status: string, slug: string}|null
 */
function rewrite_post_payload( int $post_id ) {
	if ( $post_id <= 0 ) {
		return null;
	}
	$post = get_post( $post_id );
	if ( ! $post instanceof \WP_Post ) {
		return null;
	}
	if ( ! current_user_can( 'read_post', $post_id ) ) {
		return null;
	}
	return array(
		'id'     => (int) $post->ID,
		'title'  => sanitize_text_field( get_the_title( $post ) ),
		'type'   => sanitize_key( (string) $post->post_type ),
		'status' => sanitize_key( (string) $post->post_status ),
		'slug'   => sanitize_title( (string) $post->post_name ),
	);
}

/**
 * Split a pasted path or same-site URL. Userinfo is dropped. Nothing is fetched.
 *
 * @param string $raw Input.
 * @return array{path: string, query: string, matched: bool, rule: string, rewrite: string, vars: list<array{key: string, value: string}>, post: array{id: int, title: string, type: string, status: string, slug: string}|null}|\WP_Error
 */
function parse_rewrite_lab( string $raw ) {
	$raw = trim( $raw );
	if ( '' === $raw ) {
		return new \WP_Error( 'pocket_tools_rewrite', __( 'Paste a path or a URL on this site first.', 'pocket-tools' ), array( 'status' => 400 ) );
	}

	$path  = '';
	$query = '';

	if ( preg_match( '/^\d+$/', $raw ) ) {
		$path  = '/';
		$query = 'p=' . absint( $raw );
	} elseif ( preg_match( '#^[a-z][a-z0-9+.-]*://#i', $raw ) || 0 === strpos( $raw, '//' ) ) {
		$parts = wp_parse_url( $raw );
		if ( ! is_array( $parts ) ) {
			return new \WP_Error( 'pocket_tools_rewrite', __( 'That is not a path this site understands.', 'pocket-tools' ), array( 'status' => 400 ) );
		}
		$host = isset( $parts['host'] ) ? (string) $parts['host'] : '';
		if ( ! rewrite_host_is_local( $host ) ) {
			return new \WP_Error( 'pocket_tools_rewrite', __( 'Only paths on this site. Nothing is fetched.', 'pocket-tools' ), array( 'status' => 400 ) );
		}
		$path  = isset( $parts['path'] ) ? (string) $parts['path'] : '/';
		$query = isset( $parts['query'] ) ? (string) $parts['query'] : '';
	} elseif ( isset( $raw[0] ) && '?' === $raw[0] ) {
		$path  = '/';
		$query = substr( $raw, 1 );
	} else {
		$cut = strpos( $raw, '?' );
		if ( false === $cut ) {
			$path = $raw;
		} else {
			$path  = substr( $raw, 0, $cut );
			$query = substr( $raw, $cut + 1 );
		}
	}

	if ( '' === $path ) {
		$path = '/';
	}
	if ( isset( $path[0] ) && '/' !== $path[0] ) {
		$path = '/' . $path;
	}

	$home_path = wp_parse_url( home_url( '/' ), PHP_URL_PATH );
	$home_path = is_string( $home_path ) ? untrailingslashit( $home_path ) : '';
	if ( '' !== $home_path && '/' !== $home_path && 0 === strpos( $path, $home_path ) ) {
		$path = substr( $path, strlen( $home_path ) );
		if ( '' === $path || ( isset( $path[0] ) && '/' !== $path[0] ) ) {
			$path = '/' . ltrim( $path, '/' );
		}
	}

	$request = ltrim( $path, '/' );
	$hit     = match_rewrite_rule( $request );
	$vars    = merge_rewrite_vars( $hit['vars'], $query );

	$url = home_url( $path );
	if ( '' !== $query ) {
		$url .= ( false === strpos( $url, '?' ) ? '?' : '&' ) . $query;
	}
	$post_id = url_to_postid( $url );
	if ( $post_id <= 0 && preg_match( '/^\d+$/', $raw ) ) {
		$post_id = absint( $raw );
	}

	return array(
		'path'    => sanitize_text_field( $path ),
		'query'   => sanitize_text_field( $query ),
		'matched' => (bool) $hit['matched'],
		'rule'    => (string) $hit['rule'],
		'rewrite' => (string) $hit['query'],
		'vars'    => $vars,
		'post'    => rewrite_post_payload( (int) $post_id ),
	);
}
