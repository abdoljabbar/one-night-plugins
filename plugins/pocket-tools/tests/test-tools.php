<?php
/**
 * Catalog, favorites, and the REST list.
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
function tools_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['pocket_tools_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

$jabbar = get_user_by( 'login', 'jabbar' );
$maya   = get_user_by( 'login', 'maya' );
$sam    = get_user_by( 'login', 'sam' );

wp_set_current_user( (int) $jabbar->ID );
delete_user_meta( (int) $jabbar->ID, META_FAVS );
$admin_cat = tools_catalog();
tools_ok( isset( $admin_cat['json'] ) && isset( $admin_cat['pulse'] ), 'admin catalog has json and pulse' );
tools_ok( isset( $admin_cat['exif'] ) && isset( $admin_cat['reshape'] ) && isset( $admin_cat['rotate'] ) && isset( $admin_cat['where'] ) && isset( $admin_cat['weight'] ) && isset( $admin_cat['missing'] ) && isset( $admin_cat['sizes'] ) && isset( $admin_cat['rebuild'] ) && isset( $admin_cat['ladder'] ) && isset( $admin_cat['jpeg'] ) && isset( $admin_cat['gray'] ) && isset( $admin_cat['paste'] ) && isset( $admin_cat['replace'] ) && isset( $admin_cat['recipe'] ) && isset( $admin_cat['pin'] ) && isset( $admin_cat['place'] ) && isset( $admin_cat['swap'] ) && isset( $admin_cat['twins'] ) && isset( $admin_cat['audit'] ) && isset( $admin_cat['outline'] ) && isset( $admin_cat['stitch'] ) && isset( $admin_cat['pantry'] ) && isset( $admin_cat['revisions'] ), 'admin catalog has exif, reshape, rotate, where, weight, missing, sizes, rebuild, ladder, jpeg, gray, paste, replace, recipe, pin, place, swap, twins, audit, outline, stitch, pantry, and revisions' );
$saved = save_favorites( array( 'json', 'pulse', 'nope', 'json' ) );
tools_ok( array( 'json', 'pulse' ) === $saved, 'admin favorites keep known tools once' );
tools_ok( array( 'json', 'pulse' ) === favorites(), 'admin favorites persist' );

$get = rest_do_request( new \WP_REST_Request( 'GET', '/pocket-tools/v1/favorites' ) );
tools_ok( 200 === $get->get_status(), 'admin can read favorites' );
tools_ok( array( 'json', 'pulse' ) === $get->get_data()['tools'], 'admin REST returns saved tools' );

wp_set_current_user( (int) $maya->ID );
delete_user_meta( (int) $maya->ID, META_FAVS );
$editor_cat = tools_catalog();
tools_ok( isset( $editor_cat['json'] ) && ! isset( $editor_cat['pulse'] ) && ! isset( $editor_cat['pantry'] ), 'editor catalog hides pulse and pantry' );
tools_ok( array( 'json' ) === sanitize_tool_slugs( array( 'json', 'pulse', 'cron', '??' ) ), 'editor cannot favorite admin tools' );

$post = new \WP_REST_Request( 'POST', '/pocket-tools/v1/favorites' );
$post->set_param( 'tools', array( 'json', 'pulse' ) );
$maya_save = rest_do_request( $post );
tools_ok( 200 === $maya_save->get_status(), 'editor can save favorites' );
tools_ok( array( 'json' ) === $maya_save->get_data()['tools'], 'saved favorites drop pulse' );
tools_ok( array( 'json' ) === favorites(), 'editor favorites persist without pulse' );

wp_set_current_user( (int) $sam->ID );
$deny = rest_do_request( new \WP_REST_Request( 'GET', '/pocket-tools/v1/favorites' ) );
tools_ok( $deny->get_status() >= 400, 'subscriber cannot read favorites' );

delete_metadata( 'user', 0, META_FAVS, '', true );
wp_set_current_user( (int) $jabbar->ID );
tools_ok( array() === favorites(), 'deleting the user meta clears favorites' );

$failed = (int) $GLOBALS['pocket_tools_test_failures'];
echo esc_html( $failed ? 'TOOLS PHP FAILED' : 'TOOLS PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
