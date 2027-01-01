<?php
/**
 * KSES lab. Nothing is stored. The result is text, never injected.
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
function kses_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['pocket_tools_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

$clean = parse_kses_lab( '<p>Hello</p>' );
kses_ok( ! is_wp_error( $clean ), 'paragraph parses' );
kses_ok( ! is_wp_error( $clean ) && false !== strpos( $clean['kept'], 'Hello' ), 'keeps text' );
kses_ok( ! is_wp_error( $clean ) && in_array( 'p', $clean['tags'], true ), 'keeps p' );

$nasty = parse_kses_lab( '<script>alert(1)</script><p>Hi</p>' );
kses_ok( ! is_wp_error( $nasty ), 'script paste parses' );
kses_ok( ! is_wp_error( $nasty ) && false === strpos( $nasty['kept'], 'script' ), 'script tag is gone' );
kses_ok( ! is_wp_error( $nasty ) && false !== strpos( $nasty['kept'], 'Hi' ), 'safe text remains' );
kses_ok( ! is_wp_error( $nasty ) && in_array( 'script', $nasty['dropped'], true ), 'script is listed as dropped' );

kses_ok( is_wp_error( parse_kses_lab( '' ) ), 'empty is rejected' );
kses_ok( is_wp_error( parse_kses_lab( '   ' ) ), 'whitespace is rejected' );

$maya = get_user_by( 'login', 'maya' );
wp_set_current_user( (int) $maya->ID );
ob_start();
render_page();
$html = ob_get_clean();
kses_ok( false !== strpos( $html, 'id="pt-kses"' ), 'kses card' );

$request = new \WP_REST_Request( 'POST', '/pocket-tools/v1/kses' );
$request->set_param( 'value', '<p>Ok</p>' );
$rest = rest_do_request( $request );
kses_ok( 200 === $rest->get_status(), 'editor can filter' );
kses_ok( false !== strpos( (string) $rest->get_data()['kept'], 'Ok' ), 'rest keeps the paragraph' );

wp_set_current_user( 0 );
$guest = rest_do_request( $request );
kses_ok( 401 === $guest->get_status() || 403 === $guest->get_status(), 'guest cannot filter' );

$failed = (int) $GLOBALS['pocket_tools_test_failures'];
echo esc_html( $failed ? 'KSES PHP FAILED' : 'KSES PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
