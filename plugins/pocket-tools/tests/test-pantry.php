<?php
/**
 * Site pantry, including caps and a guest REST denial.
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
function pantry_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['pocket_tools_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

$jabbar = get_user_by( 'login', 'jabbar' );
$maya   = get_user_by( 'login', 'maya' );
wp_set_current_user( (int) $jabbar->ID );

$key   = 'pocket_tools_pantry_php';
$value = str_repeat( 'Quiet leftover jar. ', 240 );
delete_transient( $key );
delete_user_meta( (int) $jabbar->ID, META_PANTRY );
set_transient( $key, $value, DAY_IN_SECONDS );

ob_start();
render_page();
$html = ob_get_clean();
pantry_ok( false !== strpos( $html, 'id="pt-pantry"' ), 'pantry card' );
pantry_ok( false !== strpos( $html, 'data-pt-pantry-key="' . $key . '"' ), 'seed jar is on the shelf' );

pantry_ok( false === pantry_can_empty( 'update_core', 12 ), 'core update cache stays' );
pantry_ok( true === pantry_can_empty( $key, 80 ), 'plugin leftover can empty' );

$board = pantry_jars();
pantry_ok( ! is_wp_error( $board ), 'pantry shelf works' );
$hit = 0;
if ( is_array( $board ) ) {
	foreach ( $board['jars'] as $jar ) {
		if ( $key === $jar['key'] && ! empty( $jar['open'] ) ) {
			$hit = 1;
		}
	}
}
pantry_ok( 1 === $hit, 'board lists the leftover jar' );

$dry = pantry_preview( array( $key ) );
pantry_ok( ! is_wp_error( $dry ), 'pantry preview works' );
pantry_ok( is_array( $dry ) && false !== strpos( (string) $dry['note'], 'Preview' ), 'preview note names the dry-run' );
pantry_ok( is_array( $dry ) && false !== strpos( (string) $dry['copy'], $key ), 'preview names the leftover' );
pantry_ok( $value === get_transient( $key ), 'preview leaves the leftover' );

$core = pantry_preview( array( 'update_core' ) );
pantry_ok( is_wp_error( $core ), 'core cache is rejected' );

$emptied = pantry_empty( array( $key ) );
pantry_ok( ! is_wp_error( $emptied ), 'pantry empty works' );
pantry_ok( false === get_transient( $key ), 'empty deletes the leftover' );
$meta = get_user_meta( (int) $jabbar->ID, META_PANTRY, true );
pantry_ok( is_array( $meta ) && ! empty( $meta ), 'empty stores undo meta' );

$again = pantry_empty( array( $key ) );
pantry_ok( is_wp_error( $again ), 'missing leftover is rejected' );

$undo = pantry_undo();
pantry_ok( ! is_wp_error( $undo ), 'pantry undo works' );
pantry_ok( $value === get_transient( $key ), 'undo restores the leftover' );
pantry_ok( '' === get_user_meta( (int) $jabbar->ID, META_PANTRY, true ), 'undo deletes pantry meta' );

$preview_req = new \WP_REST_Request( 'POST', '/pocket-tools/v1/pantry-preview' );
$preview_req->set_param( 'keys', array( $key ) );
$keep_req = new \WP_REST_Request( 'POST', '/pocket-tools/v1/pantry' );
$keep_req->set_param( 'keys', array( $key ) );
$undo_req = new \WP_REST_Request( 'POST', '/pocket-tools/v1/pantry-undo' );
$list_req = new \WP_REST_Request( 'GET', '/pocket-tools/v1/pantry' );

wp_set_current_user( (int) $maya->ID );
$editor_list = rest_do_request( $list_req );
pantry_ok( $editor_list->get_status() >= 401, 'editor cannot hit pantry route' );
$editor_preview = rest_do_request( $preview_req );
pantry_ok( $editor_preview->get_status() >= 401, 'editor cannot hit pantry-preview route' );
$editor_keep = rest_do_request( $keep_req );
pantry_ok( $editor_keep->get_status() >= 401, 'editor cannot hit pantry empty route' );
$editor_undo = rest_do_request( $undo_req );
pantry_ok( $editor_undo->get_status() >= 401, 'editor cannot hit pantry-undo route' );
$editor_fn = pantry_jars();
pantry_ok( is_wp_error( $editor_fn ), 'editor cannot scan the pantry' );

wp_set_current_user( 0 );
$guest_list = rest_do_request( $list_req );
pantry_ok( $guest_list->get_status() >= 401, 'guest cannot hit pantry route' );
$guest_preview = rest_do_request( $preview_req );
pantry_ok( $guest_preview->get_status() >= 401, 'guest cannot hit pantry-preview route' );
$guest_keep = rest_do_request( $keep_req );
pantry_ok( $guest_keep->get_status() >= 401, 'guest cannot hit pantry empty route' );
$guest_undo = rest_do_request( $undo_req );
pantry_ok( $guest_undo->get_status() >= 401, 'guest cannot hit pantry-undo route' );

wp_set_current_user( (int) $jabbar->ID );
delete_transient( $key );
delete_user_meta( (int) $jabbar->ID, META_PANTRY );

$failed = (int) $GLOBALS['pocket_tools_test_failures'];
echo esc_html( $failed ? 'PANTRY PHP FAILED' : 'PANTRY PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
