<?php
/**
 * URL lab. Nothing is fetched.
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
function url_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['pocket_tools_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

$parsed = parse_url_lab( 'https://example.com:8443/a/b?x=1&y=two#frag' );
url_ok( ! is_wp_error( $parsed ), 'https parses' );
url_ok( ! is_wp_error( $parsed ) && 'https' === $parsed['scheme'], 'scheme' );
url_ok( ! is_wp_error( $parsed ) && 'example.com' === $parsed['host'], 'host' );
url_ok( ! is_wp_error( $parsed ) && '8443' === $parsed['port'], 'port' );
url_ok( ! is_wp_error( $parsed ) && '/a/b' === $parsed['path'], 'path' );
url_ok( ! is_wp_error( $parsed ) && 'frag' === $parsed['fragment'], 'fragment' );
url_ok( ! is_wp_error( $parsed ) && 2 === count( $parsed['pairs'] ), 'two query pairs' );
url_ok( ! is_wp_error( $parsed ) && 'x' === $parsed['pairs'][0]['key'] && '1' === $parsed['pairs'][0]['value'], 'first pair' );

$secret = parse_url_lab( 'https://alice:secret@example.com/hidden' );
url_ok( ! is_wp_error( $secret ) && 'example.com' === $secret['host'], 'userinfo host still parses' );
$blob = wp_json_encode( $secret );
url_ok( false === strpos( (string) $blob, 'secret' ) && false === strpos( (string) $blob, 'alice' ), 'userinfo is dropped' );

url_ok( is_wp_error( parse_url_lab( '' ) ), 'empty is rejected' );
url_ok( is_wp_error( parse_url_lab( 'definitely not a url' ) ), 'garbage is rejected' );

$maya = get_user_by( 'login', 'maya' );
wp_set_current_user( (int) $maya->ID );
ob_start();
render_page();
$html = ob_get_clean();
url_ok( false !== strpos( $html, 'id="pt-url"' ), 'url card' );

$request = new \WP_REST_Request( 'POST', '/pocket-tools/v1/url' );
$request->set_param( 'value', 'https://example.com/path?x=1' );
$rest = rest_do_request( $request );
url_ok( 200 === $rest->get_status(), 'editor can parse' );
url_ok( 'example.com' === $rest->get_data()['host'], 'rest host' );

wp_set_current_user( 0 );
$guest = rest_do_request( $request );
url_ok( 401 === $guest->get_status() || 403 === $guest->get_status(), 'guest cannot parse' );

$failed = (int) $GLOBALS['pocket_tools_test_failures'];
echo esc_html( $failed ? 'URL PHP FAILED' : 'URL PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
