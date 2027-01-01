<?php
/**
 * Bundled QR encoder has finder patterns and grows with payload.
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
function qr_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['pocket_tools_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

$short = qr_matrix( 'HI' );
qr_ok( ! is_wp_error( $short ), 'short text encodes' );
qr_ok( is_array( $short ) && 21 === $short['size'], 'version 1 size' );
qr_ok( 1 === $short['modules'][0][0], 'finder top-left' );
qr_ok( 1 === $short['modules'][0][20], 'finder top-right' );
qr_ok( 1 === $short['modules'][20][0], 'finder bottom-left' );
qr_ok( 1 === $short['modules'][3][3], 'finder core' );

$long = qr_matrix( str_repeat( 'WordPress Pocket Tools QR ', 4 ) );
qr_ok( ! is_wp_error( $long ), 'longer text encodes' );
qr_ok( is_array( $long ) && $long['size'] > 21, 'version grows' );

$huge = qr_matrix( str_repeat( 'x', 200 ) );
qr_ok( is_wp_error( $huge ), 'too long is an error' );

$failed = (int) $GLOBALS['pocket_tools_test_failures'];
echo esc_html( $failed ? 'QR PHP FAILED' : 'QR PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
