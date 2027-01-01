<?php
/**
 * Internal stitch desk, including caps and a guest REST denial.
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
function stitch_ok( bool $ok, string $msg ): void {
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

ob_start();
render_page();
$html = ob_get_clean();
stitch_ok( false !== strpos( $html, 'id="pt-copy-desk"' ), 'copy desk wraps the stitch' );
stitch_ok( false !== strpos( $html, 'id="pt-stitch"' ), 'stitch card' );

$hub = wp_insert_post(
	array(
		'post_title'   => 'Pocket Tools Stitch Hub PHP',
		'post_status'  => 'publish',
		'post_name'    => 'pocket-tools-stitch-hub-php',
		'post_content' => '<p>A quiet paragraph for the hub.</p><p><a href="https://example.com/elsewhere">away</a></p>',
	)
);
$orphan = wp_insert_post(
	array(
		'post_title'   => 'Pocket Tools Stitch Orphan PHP',
		'post_status'  => 'publish',
		'post_name'    => 'pocket-tools-stitch-orphan-php',
		'post_content' => '<p>A quiet paragraph waiting for a mention.</p>',
	)
);
stitch_ok( $hub > 0 && $orphan > 0, 'published a hub and an unlinked post' );

$board = stitch_board();
stitch_ok( ! is_wp_error( $board ), 'stitch board works' );
$hub_hit     = 0;
$orphan_hit  = 0;
$orphan_open = 0;
if ( is_array( $board ) ) {
	foreach ( $board['hubs'] as $item ) {
		if ( (int) $item['id'] === (int) $hub ) {
			$hub_hit = 1;
		}
	}
	foreach ( $board['orphans'] as $item ) {
		if ( (int) $item['id'] === (int) $orphan ) {
			$orphan_hit  = 1;
			$orphan_open = 0 === (int) $item['inbound'] ? 1 : 0;
		}
	}
}
stitch_ok( 1 === $hub_hit, 'board lists the hub' );
stitch_ok( 1 === $orphan_hit, 'board lists the unlinked post' );
stitch_ok( 1 === $orphan_open, 'unlinked post has no inbound mention' );
stitch_ok( array() === stitch_outbound( (string) get_post_field( 'post_content', (int) $hub ), (int) $hub ), 'foreign href is ignored' );

$dry = stitch_preview( (int) $hub, (int) $orphan );
stitch_ok( ! is_wp_error( $dry ), 'stitch preview works' );
stitch_ok( is_array( $dry ) && false !== strpos( (string) $dry['note'], 'Preview' ), 'preview note names the dry-run' );
stitch_ok( is_array( $dry ) && false !== strpos( (string) $dry['copy'], 'Stitch Hub PHP' ), 'preview names the hub' );
stitch_ok( is_array( $dry ) && false !== strpos( (string) $dry['copy'], 'Stitch Orphan PHP' ), 'preview names the unlinked post' );
stitch_ok( false === strpos( (string) get_post_field( 'post_content', (int) $hub ), 'pt-stitch-link' ), 'preview leaves the hub alone' );

$same = stitch_preview( (int) $hub, (int) $hub );
stitch_ok( is_wp_error( $same ), 'same post is rejected' );

$kept = stitch_keep( (int) $hub, (int) $orphan );
stitch_ok( ! is_wp_error( $kept ), 'stitch save works' );
$fixed = (string) get_post_field( 'post_content', (int) $hub );
stitch_ok( false !== strpos( $fixed, 'class="pt-stitch-link"' ), 'save writes the stitch link' );
stitch_ok( false !== strpos( $fixed, 'index.php?p=' . (int) $orphan ), 'save uses a query permalink' );
stitch_ok( false !== strpos( $fixed, 'Stitch Orphan PHP' ), 'save uses the unlinked title' );
stitch_ok( false === strpos( strtolower( $fixed ), 'stay tuned' ), 'save does not quote stay tuned' );
$meta = get_post_meta( (int) $hub, META_STITCH, true );
stitch_ok( is_array( $meta ) && isset( $meta['hash'] ), 'save stores undo meta' );

$again = stitch_keep( (int) $hub, (int) $orphan );
stitch_ok( is_wp_error( $again ), 'already mentioned is rejected' );

$linked = stitch_outbound( $fixed, (int) $hub );
stitch_ok( in_array( (int) $orphan, $linked, true ), 'outbound resolver finds the stitch' );
$foreign = stitch_outbound( (string) get_post_field( 'post_content', (int) $hub ), (int) $hub );
stitch_ok( ! in_array( 0, $foreign, true ), 'foreign hrefs are not local targets' );

$after = stitch_board();
$still_open = 0;
if ( is_array( $after ) ) {
	foreach ( $after['orphans'] as $item ) {
		if ( (int) $item['id'] === (int) $orphan ) {
			$still_open = 1;
		}
	}
}
stitch_ok( 0 === $still_open, 'mentioned post leaves the unlinked lane' );

$undo = stitch_undo( (int) $hub );
stitch_ok( ! is_wp_error( $undo ), 'stitch undo works' );
$restored = (string) get_post_field( 'post_content', (int) $hub );
stitch_ok( false === strpos( $restored, 'pt-stitch-link' ), 'undo removes the stitch' );
stitch_ok( false !== strpos( $restored, 'A quiet paragraph for the hub.' ), 'undo keeps the hub copy' );
stitch_ok( '' === get_post_meta( (int) $hub, META_STITCH, true ), 'undo deletes stitch meta' );

$preview_req = new \WP_REST_Request( 'POST', '/pocket-tools/v1/stitch-preview' );
$preview_req->set_param( 'hub', (int) $hub );
$preview_req->set_param( 'orphan', (int) $orphan );
$keep_req = new \WP_REST_Request( 'POST', '/pocket-tools/v1/stitch' );
$keep_req->set_param( 'hub', (int) $hub );
$keep_req->set_param( 'orphan', (int) $orphan );
$undo_req = new \WP_REST_Request( 'POST', '/pocket-tools/v1/stitch-undo' );
$undo_req->set_param( 'hub', (int) $hub );
$list_req = new \WP_REST_Request( 'GET', '/pocket-tools/v1/stitch-posts' );

wp_set_current_user( (int) $maya->ID );
$editor_list = rest_do_request( $list_req );
stitch_ok( 200 === $editor_list->get_status(), 'editor can list stitch posts over rest' );
$editor_preview = rest_do_request( $preview_req );
stitch_ok( 200 === $editor_preview->get_status(), 'editor can preview a stitch over rest' );
$editor_keep = rest_do_request( $keep_req );
stitch_ok( 200 === $editor_keep->get_status(), 'editor can stitch over rest' );
$editor_undo = rest_do_request( $undo_req );
stitch_ok( 200 === $editor_undo->get_status(), 'editor can undo a stitch over rest' );

wp_set_current_user( 0 );
$guest_list = rest_do_request( $list_req );
stitch_ok( $guest_list->get_status() >= 401, 'guest cannot hit stitch-posts route' );
$guest_preview = rest_do_request( $preview_req );
stitch_ok( $guest_preview->get_status() >= 401, 'guest cannot hit stitch-preview route' );
$guest_keep = rest_do_request( $keep_req );
stitch_ok( $guest_keep->get_status() >= 401, 'guest cannot hit stitch route' );
$guest_undo = rest_do_request( $undo_req );
stitch_ok( $guest_undo->get_status() >= 401, 'guest cannot hit stitch-undo route' );
$guest_fn = stitch_board();
stitch_ok( is_wp_error( $guest_fn ), 'guest cannot scan the stitch desk' );

wp_set_current_user( (int) $jabbar->ID );
wp_delete_post( (int) $hub, true );
wp_delete_post( (int) $orphan, true );

$failed = (int) $GLOBALS['pocket_tools_test_failures'];
echo esc_html( $failed ? 'STITCH PHP FAILED' : 'STITCH PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
