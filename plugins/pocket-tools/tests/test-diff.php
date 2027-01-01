<?php
/**
 * Line diff, including caps and a guest REST denial.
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
function diff_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['pocket_tools_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

$diff = line_diff( "alpha\nbeta\ngamma", "alpha\nxray\ngamma" );
$ops  = array();
foreach ( $diff['rows'] as $row ) {
	$ops[] = $row['op'] . ':' . $row['text'];
}
diff_ok( array( 'same:alpha', 'del:beta', 'add:xray', 'same:gamma' ) === $ops, 'middle line replaced' );
diff_ok( 1 === (int) $diff['added'] && 1 === (int) $diff['removed'] && 2 === (int) $diff['same'], 'counts' );

$trim = line_diff( 'keep  ', 'keep', true );
diff_ok( 1 === count( $trim['rows'] ) && 'same' === $trim['rows'][0]['op'], 'trailing spaces ignored' );

$long = implode( "\n", range( 1, DIFF_MAX_LINES + 20 ) );
$cut  = line_diff( $long, $long );
diff_ok( ! empty( $cut['truncated'] ) && DIFF_MAX_LINES === count( $cut['rows'] ), 'line cap' );

$jabbar = get_user_by( 'login', 'jabbar' );
wp_set_current_user( (int) $jabbar->ID );
ob_start();
render_page();
$html = ob_get_clean();
diff_ok( false !== strpos( $html, 'id="pt-diff"' ), 'diff card' );

$request = new \WP_REST_Request( 'POST', '/pocket-tools/v1/diff' );
$request->set_param( 'left', "one\ntwo" );
$request->set_param( 'right', "one\nthree" );
$rest = rest_do_request( $request );
diff_ok( 200 === $rest->get_status(), 'editor can diff' );
diff_ok( 1 === (int) $rest->get_data()['added'], 'rest added line' );

wp_set_current_user( 0 );
$guest = rest_do_request( $request );
diff_ok( 401 === $guest->get_status() || 403 === $guest->get_status(), 'guest cannot diff' );

$failed = (int) $GLOBALS['pocket_tools_test_failures'];
echo esc_html( $failed ? 'DIFF PHP FAILED' : 'DIFF PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
