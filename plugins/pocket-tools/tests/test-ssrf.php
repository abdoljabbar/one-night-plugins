<?php
/**
 * Sideload URL policy.
 *
 * @package OneNight\PocketTools
 */

namespace OneNight\PocketTools;

defined( 'ABSPATH' ) || exit;

$GLOBALS['pocket_tools_test_failures'] = 0;

/**
 * @param bool   $ok  Condition.
 * @param string $msg Label.
 */
function ssrf_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['pocket_tools_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

ssrf_ok( is_wp_error( public_url( 'file:///etc/passwd' ) ), 'file scheme' );
ssrf_ok( is_wp_error( public_url( 'ftp://example.com/a' ) ), 'ftp scheme' );
ssrf_ok( is_wp_error( public_url( 'http://127.0.0.1/secret' ) ), 'loopback ipv4' );
ssrf_ok( is_wp_error( public_url( 'http://localhost/x' ) ), 'localhost' );
ssrf_ok( is_wp_error( public_url( 'http://10.0.0.4/x' ) ), 'rfc1918' );
ssrf_ok( is_wp_error( public_url( 'http://192.168.1.9/x' ) ), 'rfc1918 b' );
ssrf_ok( is_wp_error( public_url( 'http://169.254.169.254/latest' ) ), 'link local metadata' );
ssrf_ok( is_wp_error( public_url( 'http://[::1]/x' ) ), 'loopback ipv6' );
ssrf_ok( is_wp_error( public_url( 'https://user:pass@example.com/a.png' ) ), 'credentials' );
ssrf_ok( ! is_wp_error( public_url( 'https://example.com/photo.jpg' ) ), 'public https' );

$failed = (int) $GLOBALS['pocket_tools_test_failures'];
echo esc_html( $failed ? 'SSRF PHP FAILED' : 'SSRF PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
