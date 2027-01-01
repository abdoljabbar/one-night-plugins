<?php
/**
 * URL checks that run before any HTTP request.
 *
 * @package OneNight\PocketTools
 */

namespace OneNight\PocketTools;

defined( 'ABSPATH' ) || exit;

/**
 * Only public http(s) URLs. Private, loopback, link-local, and credentialed URLs are refused.
 *
 * @param string $url Raw URL.
 * @return string|\WP_Error Sanitized URL or error.
 */
function public_url( $url ) {
	if ( ! is_string( $url ) ) {
		return new \WP_Error( 'pocket_tools_url', __( 'That is not a URL.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$url = esc_url_raw( trim( $url ) );
	if ( '' === $url ) {
		return new \WP_Error( 'pocket_tools_url', __( 'That is not a URL.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$parts = wp_parse_url( $url );
	if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
		return new \WP_Error( 'pocket_tools_url', __( 'That is not a URL.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$scheme = strtolower( (string) $parts['scheme'] );
	if ( ! in_array( $scheme, array( 'http', 'https' ), true ) ) {
		return new \WP_Error( 'pocket_tools_url', __( 'Only http and https URLs can be fetched.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	if ( isset( $parts['user'] ) || isset( $parts['pass'] ) ) {
		return new \WP_Error( 'pocket_tools_url', __( 'URLs with credentials are not allowed.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$host = strtolower( (string) $parts['host'] );
	$host = trim( $host, '[]' );
	if ( '' === $host ) {
		return new \WP_Error( 'pocket_tools_url', __( 'That is not a URL.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	if ( is_blocked_host( $host ) ) {
		return new \WP_Error( 'pocket_tools_url', __( 'That host stays on this machine. Pick a public URL.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	return $url;
}

/**
 * Loopback, private, link-local, and a few metadata names.
 *
 * @param string $host Hostname or IP.
 */
function is_blocked_host( string $host ): bool {
	if ( in_array( $host, array( 'localhost', 'localhost.localdomain', 'metadata.google.internal' ), true ) ) {
		return true;
	}
	if ( preg_match( '/\.(local|localhost|internal|lan|home)$/', $host ) ) {
		return true;
	}
	if ( 0 === strpos( $host, '127.' ) ) {
		return true;
	}
	if ( filter_var( $host, FILTER_VALIDATE_IP ) ) {
		$flags = FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE;
		return ! filter_var( $host, FILTER_VALIDATE_IP, $flags );
	}
	return false;
}

/**
 * MIME types the media library will accept from a sideload.
 *
 * @return list<string>
 */
function allowed_mimes(): array {
	return array(
		'image/jpeg',
		'image/png',
		'image/gif',
		'image/webp',
		'application/pdf',
	);
}
