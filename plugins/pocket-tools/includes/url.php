<?php
/**
 * Split a URL into parts. Nothing is stored, nothing is fetched.
 *
 * @package OneNight\PocketTools
 */

namespace OneNight\PocketTools;

defined( 'ABSPATH' ) || exit;

/**
 * @param mixed $value Raw REST value.
 */
function sanitize_url_value( $value ): string {
	$value = is_string( $value ) ? $value : '';
	$value = preg_replace( '/[\x00-\x1F\x7F]/', '', $value );
	$value = trim( (string) $value );
	if ( strlen( $value ) > 500 ) {
		$value = substr( $value, 0, 500 );
	}
	return $value;
}

/**
 * Query pairs, capped so a giant string cannot flood the card.
 *
 * @param string $query Raw query without ?.
 * @return list<array{key: string, value: string}>
 */
function url_query_pairs( string $query ): array {
	if ( '' === $query ) {
		return array();
	}
	$parsed = array();
	wp_parse_str( $query, $parsed );
	$out = array();
	foreach ( $parsed as $key => $val ) {
		if ( count( $out ) >= 40 ) {
			break;
		}
		if ( is_array( $val ) ) {
			$val = wp_json_encode( $val );
		}
		$out[] = array(
			'key'   => sanitize_text_field( (string) $key ),
			'value' => sanitize_text_field( (string) $val ),
		);
	}
	return $out;
}

/**
 * Parse a URL. Userinfo is dropped so a password never leaves the request.
 *
 * @param string $raw Input.
 * @return array{scheme: string, host: string, port: string, path: string, query: string, fragment: string, pairs: list<array{key: string, value: string}>}|\WP_Error
 */
function parse_url_lab( string $raw ) {
	$raw = trim( $raw );
	if ( '' === $raw ) {
		return new \WP_Error( 'pocket_tools_url', __( 'Paste a URL first.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$parts = wp_parse_url( $raw );
	if ( ! is_array( $parts ) ) {
		return new \WP_Error( 'pocket_tools_url', __( 'That is not a URL this site understands.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$scheme = isset( $parts['scheme'] ) ? strtolower( (string) $parts['scheme'] ) : '';
	$host   = isset( $parts['host'] ) ? (string) $parts['host'] : '';
	$path   = isset( $parts['path'] ) ? (string) $parts['path'] : '';
	if ( '' === $scheme && '' === $host && ( '' === $path || '/' !== $path[0] ) ) {
		return new \WP_Error( 'pocket_tools_url', __( 'That is not a URL this site understands.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$query = isset( $parts['query'] ) ? (string) $parts['query'] : '';
	return array(
		'scheme'   => sanitize_text_field( $scheme ),
		'host'     => sanitize_text_field( $host ),
		'port'     => isset( $parts['port'] ) ? (string) absint( $parts['port'] ) : '',
		'path'     => sanitize_text_field( $path ),
		'query'    => sanitize_text_field( $query ),
		'fragment' => isset( $parts['fragment'] ) ? sanitize_text_field( (string) $parts['fragment'] ) : '',
		'pairs'    => url_query_pairs( $query ),
	);
}
