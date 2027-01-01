<?php
/**
 * Preview what wp_kses_post keeps. Nothing is stored.
 *
 * @package OneNight\PocketTools
 */

namespace OneNight\PocketTools;

defined( 'ABSPATH' ) || exit;

const KSES_MAX_CHARS = 20000;

/**
 * Cap pasted HTML without stripping tags first — KSES is the point.
 *
 * @param mixed $value Raw REST value.
 */
function sanitize_kses_value( $value ): string {
	$value = is_string( $value ) ? $value : '';
	$value = str_replace( "\0", '', $value );
	if ( strlen( $value ) > KSES_MAX_CHARS ) {
		$value = substr( $value, 0, KSES_MAX_CHARS );
	}
	return $value;
}

/**
 * Distinct tag names in a fragment, lowercased, capped.
 *
 * @param string $html Markup.
 * @return list<string>
 */
function html_tag_names( string $html ): array {
	$names = array();
	if ( ! preg_match_all( '/<\s*\/?\s*([a-zA-Z][a-zA-Z0-9:-]*)/', $html, $matches ) ) {
		return $names;
	}
	foreach ( $matches[1] as $tag ) {
		$key = sanitize_key( strtolower( (string) $tag ) );
		if ( '' === $key || in_array( $key, $names, true ) ) {
			continue;
		}
		$names[] = $key;
		if ( count( $names ) >= 40 ) {
			break;
		}
	}
	return $names;
}

/**
 * Run the post KSES set. The result is text to display, never HTML to inject.
 *
 * @param string $raw Pasted markup.
 * @return array{kept: string, tags: list<string>, dropped: list<string>, in: int, out: int}|\WP_Error
 */
function parse_kses_lab( string $raw ) {
	$raw = trim( $raw );
	if ( '' === $raw ) {
		return new \WP_Error( 'pocket_tools_kses', __( 'Paste some HTML first.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$kept    = wp_kses_post( $raw );
	$before  = html_tag_names( $raw );
	$after   = html_tag_names( $kept );
	$dropped = array_values( array_diff( $before, $after ) );
	return array(
		'kept'    => $kept,
		'tags'    => $after,
		'dropped' => $dropped,
		'in'      => strlen( $raw ),
		'out'     => strlen( $kept ),
	);
}
