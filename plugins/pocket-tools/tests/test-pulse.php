<?php
/**
 * Site pulse sizes, transients, and capability.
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
function pulse_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['pocket_tools_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

pulse_ok( '1.5 KB' === format_bytes( 1536 ) || false !== strpos( format_bytes( 1536 ), 'KB' ), 'formats kilobytes' );
pulse_ok( false !== strpos( format_bytes( 12 ), 'B' ), 'formats bytes' );

$jabbar = get_user_by( 'login', 'jabbar' );
$maya   = get_user_by( 'login', 'maya' );
wp_set_current_user( (int) $maya->ID );
$editor = site_pulse();
pulse_ok( 0 === $editor['autoload_bytes'] && array() === $editor['autoload'], 'editor pulse is empty' );

wp_set_current_user( (int) $jabbar->ID );
add_option( 'pt_pulse_test_blob', str_repeat( 'a', 4000 ), '', 'yes' );
set_transient( 'pt_pulse_test_t', '1', HOUR_IN_SECONDS );

$pulse = site_pulse();
pulse_ok( $pulse['autoload_bytes'] >= 4000, 'autoload total includes the blob' );
$names = array();
foreach ( $pulse['autoload'] as $row ) {
	$names[] = $row['name'];
}
pulse_ok( in_array( 'pt_pulse_test_blob', $names, true ), 'heavy option is listed' );
pulse_ok( $pulse['transients'] >= 1, 'counts transients' );
pulse_ok( $pulse['rewrites'] >= 0, 'rewrite count is a number' );
pulse_ok( $pulse['cron'] >= 0, 'cron count is a number' );

ob_start();
render_page();
$html = ob_get_clean();
pulse_ok( false !== strpos( $html, 'id="pt-pulse"' ), 'pulse card on the page' );
pulse_ok( false !== strpos( $html, 'data-pt-filter="site"' ), 'site chip for admins' );
pulse_ok( false !== strpos( $html, 'pt_pulse_test_blob' ), 'option name in the table' );

delete_option( 'pt_pulse_test_blob' );
delete_transient( 'pt_pulse_test_t' );

$failed = (int) $GLOBALS['pocket_tools_test_failures'];
echo esc_html( $failed ? 'PULSE PHP FAILED' : 'PULSE PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
