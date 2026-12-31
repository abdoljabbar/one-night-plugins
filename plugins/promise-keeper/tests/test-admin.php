<?php
/**
 * Caps, markup, uninstall file.
 *
 * @package OneNight\PromiseKeeper
 */

namespace OneNight\PromiseKeeper;

defined( 'ABSPATH' ) || exit;

$GLOBALS['promise_keeper_test_failures'] = 0;

/**
 * @param bool   $ok  Condition.
 * @param string $msg Label.
 */
function admin_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['promise_keeper_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

$jabbar = get_user_by( 'login', 'jabbar' );
$maya   = get_user_by( 'login', 'maya' );
$sam    = get_user_by( 'login', 'sam' );

wp_set_current_user( (int) $jabbar->ID );
admin_ok( can_view(), 'admin can view' );
admin_ok( can_manage(), 'admin can manage phrases' );
ob_start();
render_page();
$html = ob_get_clean();
admin_ok( false !== strpos( $html, 'id="promise-keeper-app"' ), 'app shell' );
admin_ok( false !== strpos( $html, 'id="pk-scan"' ), 'scan button' );
admin_ok( false !== strpos( $html, 'id="pk-phrases"' ), 'phrase list' );

wp_set_current_user( (int) $maya->ID );
admin_ok( can_view(), 'editor can view' );
admin_ok( ! can_manage(), 'editor cannot edit phrases' );
ob_start();
render_page();
$editor = ob_get_clean();
admin_ok( false !== strpos( $editor, 'id="promise-keeper-app"' ), 'editor page' );
admin_ok( false === strpos( $editor, 'id="pk-phrases"' ), 'editor has no phrase form' );

wp_set_current_user( (int) $sam->ID );
admin_ok( ! can_view(), 'subscriber is out' );

$uninstall = dirname( __DIR__ ) . '/uninstall.php';
admin_ok( is_readable( $uninstall ), 'uninstall exists' );
$src = (string) file_get_contents( $uninstall ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file.
admin_ok( false !== strpos( $src, 'promise_keeper_index' ), 'uninstall deletes index' );

wp_set_current_user( 0 );

$failed = (int) $GLOBALS['promise_keeper_test_failures'];
echo esc_html( $failed ? 'ADMIN PHP FAILED' : 'ADMIN PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
