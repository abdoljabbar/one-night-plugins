<?php
/**
 * Admin page markup and uninstall file.
 *
 * @package OneNight\ScrollMeter
 */

namespace OneNight\ScrollMeter;

defined( 'ABSPATH' ) || exit;

$GLOBALS['scroll_meter_test_failures'] = 0;

/**
 * @param bool   $ok  Condition.
 * @param string $msg Label.
 */
function admin_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['scroll_meter_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

wipe();

$post_id = wp_insert_post(
	array(
		'post_title'   => 'A Very Long Read',
		'post_status'  => 'publish',
		'post_content' => 'Hello',
	)
);
record( 1500000, (int) $post_id, 0.9 );

$jabbar = get_user_by( 'login', 'jabbar' );
$maya   = get_user_by( 'login', 'maya' );
wp_set_current_user( (int) $jabbar->ID );
ob_start();
render_page();
$html = ob_get_clean();

admin_ok( false !== strpos( $html, 'id="scroll-meter-app"' ), 'app shell' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-total"' ), 'total' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-index"' ), 'index' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-chart"' ), 'chart' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-board"' ), 'board' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-toast"' ), 'toast setting for admin' );
admin_ok( false !== strpos( $html, 'Eiffel' ), 'Eiffel comparison' );
admin_ok( false !== strpos( $html, 'Milad' ), 'Milad comparison' );
admin_ok( false !== strpos( $html, 'A Very Long Read' ), 'leaderboard title' );
admin_ok( (bool) preg_match( '/data-sm-badge="eiffel"[^>]*data-sm-on="1"/', $html ), 'eiffel badge earned' );

ob_start();
render_widget();
$widget = ob_get_clean();
admin_ok( false !== strpos( $widget, 'id="scroll-meter-widget"' ), 'dashboard widget' );

wp_set_current_user( (int) $maya->ID );
ob_start();
render_page();
$editor = ob_get_clean();
admin_ok( false !== strpos( $editor, 'id="scroll-meter-app"' ), 'editor can view the page' );
admin_ok( false === strpos( $editor, 'id="scroll-meter-toast"' ), 'editor has no toast setting' );

$uninstall = dirname( __DIR__ ) . '/uninstall.php';
admin_ok( is_readable( $uninstall ), 'uninstall.php exists' );
$uninstall_src = (string) file_get_contents( $uninstall ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.
admin_ok( false !== strpos( $uninstall_src, 'scroll_meter_state' ), 'uninstall deletes state' );
admin_ok( false !== strpos( $uninstall_src, '_scroll_meter_px' ), 'uninstall deletes post meta' );

wp_delete_post( (int) $post_id, true );
wipe();
wp_set_current_user( 0 );

$failed = (int) $GLOBALS['scroll_meter_test_failures'];
echo esc_html( $failed ? 'ADMIN PHP FAILED' : 'ADMIN PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
