<?php
/**
 * Site-timezone clock.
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
function clock_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['pocket_tools_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

$unix = parse_clock( '1609459200' );
clock_ok( ! is_wp_error( $unix ) && 1609459200 === (int) $unix['unix'], 'unix seconds' );
clock_ok( ! is_wp_error( $unix ) && '2021-01-01 00:00:00' === $unix['utc'], 'utc from unix' );

$ms = parse_clock( '1609459200000' );
clock_ok( ! is_wp_error( $ms ) && 1609459200 === (int) $ms['unix'], 'unix milliseconds' );

$bad = parse_clock( 'definitely-not-a-time' );
clock_ok( is_wp_error( $bad ), 'garbage is rejected' );

$now = parse_clock( '' );
clock_ok( ! is_wp_error( $now ) && abs( (int) $now['unix'] - time() ) < 2, 'empty is now' );

$jabbar = get_user_by( 'login', 'jabbar' );
wp_set_current_user( (int) $jabbar->ID );
ob_start();
render_page();
$html = ob_get_clean();
clock_ok( false !== strpos( $html, 'id="pt-clock"' ), 'clock card' );

$request = new \WP_REST_Request( 'POST', '/pocket-tools/v1/clock' );
$request->set_param( 'value', '1609459200' );
$rest = rest_do_request( $request );
clock_ok( 200 === $rest->get_status(), 'editor can convert' );
clock_ok( '2021-01-01 00:00:00' === $rest->get_data()['utc'], 'rest utc' );

wp_set_current_user( 0 );
$guest = rest_do_request( $request );
clock_ok( 401 === $guest->get_status() || 403 === $guest->get_status(), 'guest cannot convert' );

$failed = (int) $GLOBALS['pocket_tools_test_failures'];
echo esc_html( $failed ? 'CLOCK PHP FAILED' : 'CLOCK PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
