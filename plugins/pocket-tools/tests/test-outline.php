<?php
/**
 * Heading outline desk, including caps and a guest REST denial.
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
function outline_ok( bool $ok, string $msg ): void {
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
outline_ok( false !== strpos( $html, 'id="pt-copy-desk"' ), 'copy desk wraps the outline' );
outline_ok( false !== strpos( $html, 'id="pt-outline"' ), 'outline card' );

$body = '<h3>Quiet start</h3><p>A quiet paragraph for the outline.</p><h5>Too deep</h5>';
$post = wp_insert_post(
	array(
		'post_title'   => 'Pocket Tools Outline Target PHP',
		'post_status'  => 'publish',
		'post_name'    => 'pocket-tools-outline-target-php',
		'post_content' => $body,
	)
);
outline_ok( $post > 0, 'published an outline target' );

$report = outline_post_report( (int) $post );
outline_ok( ! is_wp_error( $report ), 'outline report works' );
$codes = array();
if ( is_array( $report ) ) {
	foreach ( $report['issues'] as $issue ) {
		$codes[] = (string) $issue['code'];
	}
}
outline_ok( array( 'lift', 'skip' ) === $codes, 'report lists outline issues' );
outline_ok( is_array( $report ) && 2 === count( $report['heads'] ), 'report lists both headings' );

$listed = outline_posts();
$hit    = 0;
if ( is_array( $listed ) ) {
	foreach ( $listed['items'] as $item ) {
		if ( (int) $item['id'] === (int) $post ) {
			$hit = 1;
		}
	}
}
outline_ok( 1 === $hit, 'outline board lists the target' );

$dry = outline_preview( (int) $post, array( 'lift', 'skip' ) );
outline_ok( ! is_wp_error( $dry ), 'outline preview works' );
outline_ok( is_array( $dry ) && false !== strpos( (string) $dry['note'], 'Preview' ), 'preview note names the dry-run' );
outline_ok( is_array( $dry ) && false !== strpos( (string) $dry['copy'], 'H3 Quiet start' ), 'preview names the first heading' );
outline_ok( is_array( $dry ) && false !== strpos( (string) $dry['copy'], 'H5 Too deep' ), 'preview names the skipped heading' );
outline_ok( false !== strpos( (string) get_post_field( 'post_content', (int) $post ), '<h3>Quiet start</h3>' ), 'preview leaves the old outline' );

$kept = outline_keep( (int) $post, array( 'lift', 'skip' ) );
outline_ok( ! is_wp_error( $kept ), 'outline save works' );
$fixed = (string) get_post_field( 'post_content', (int) $post );
outline_ok( false !== strpos( $fixed, '<h1>Quiet start</h1>' ), 'save lifts the first heading' );
outline_ok( false !== strpos( $fixed, '<h2>Too deep</h2>' ), 'save closes the skipped level' );
outline_ok( false === strpos( $fixed, '<h3>' ), 'save removes the late start' );
outline_ok( false === strpos( $fixed, '<h5>' ), 'save removes the deep heading' );
$meta = get_post_meta( (int) $post, META_OUTLINE, true );
outline_ok( is_array( $meta ) && isset( $meta['hash'] ), 'save stores undo meta' );

$again = outline_keep( (int) $post, array( 'lift', 'skip' ) );
outline_ok( is_wp_error( $again ), 'already straight is rejected' );

$undo = outline_undo( (int) $post );
outline_ok( ! is_wp_error( $undo ), 'outline undo works' );
outline_ok( false !== strpos( (string) get_post_field( 'post_content', (int) $post ), '<h3>Quiet start</h3>' ), 'undo restores the late start' );
outline_ok( false !== strpos( (string) get_post_field( 'post_content', (int) $post ), '<h5>Too deep</h5>' ), 'undo restores the deep heading' );
outline_ok( '' === get_post_meta( (int) $post, META_OUTLINE, true ), 'undo deletes outline meta' );

$many = wp_insert_post(
	array(
		'post_title'   => 'Pocket Tools Outline Many PHP',
		'post_status'  => 'publish',
		'post_name'    => 'pocket-tools-outline-many-php',
		'post_content' => '<h1>First banner</h1><p>Quiet.</p><h1>Second banner</h1>',
	)
);
outline_ok( $many > 0, 'published a two-h1 target' );
$many_report = outline_post_report( (int) $many );
$many_codes  = array();
if ( is_array( $many_report ) ) {
	foreach ( $many_report['issues'] as $issue ) {
		$many_codes[] = (string) $issue['code'];
	}
}
outline_ok( array( 'many' ) === $many_codes, 'two h1s are reported' );
$many_keep = outline_keep( (int) $many, array( 'many' ) );
outline_ok( ! is_wp_error( $many_keep ), 'one-h1 save works' );
$many_fixed = (string) get_post_field( 'post_content', (int) $many );
outline_ok( false !== strpos( $many_fixed, '<h1>First banner</h1>' ), 'first h1 stays' );
outline_ok( false !== strpos( $many_fixed, '<h2>Second banner</h2>' ), 'extra h1 becomes h2' );

$preview_req = new \WP_REST_Request( 'POST', '/pocket-tools/v1/outline-preview' );
$preview_req->set_param( 'post', (int) $post );
$preview_req->set_param( 'codes', array( 'lift', 'skip' ) );
$keep_req = new \WP_REST_Request( 'POST', '/pocket-tools/v1/outline' );
$keep_req->set_param( 'post', (int) $post );
$keep_req->set_param( 'codes', array( 'lift', 'skip' ) );
$undo_req = new \WP_REST_Request( 'POST', '/pocket-tools/v1/outline-undo' );
$undo_req->set_param( 'post', (int) $post );
$list_req = new \WP_REST_Request( 'GET', '/pocket-tools/v1/outline-posts' );

wp_set_current_user( (int) $maya->ID );
$editor_list = rest_do_request( $list_req );
outline_ok( 200 === $editor_list->get_status(), 'editor can list outline posts over rest' );
$editor_preview = rest_do_request( $preview_req );
outline_ok( 200 === $editor_preview->get_status(), 'editor can preview an outline over rest' );
$editor_keep = rest_do_request( $keep_req );
outline_ok( 200 === $editor_keep->get_status(), 'editor can straighten over rest' );
$editor_undo = rest_do_request( $undo_req );
outline_ok( 200 === $editor_undo->get_status(), 'editor can undo an outline over rest' );

wp_set_current_user( 0 );
$guest_list = rest_do_request( $list_req );
outline_ok( $guest_list->get_status() >= 401, 'guest cannot hit outline-posts route' );
$guest_preview = rest_do_request( $preview_req );
outline_ok( $guest_preview->get_status() >= 401, 'guest cannot hit outline-preview route' );
$guest_keep = rest_do_request( $keep_req );
outline_ok( $guest_keep->get_status() >= 401, 'guest cannot hit outline route' );
$guest_undo = rest_do_request( $undo_req );
outline_ok( $guest_undo->get_status() >= 401, 'guest cannot hit outline-undo route' );
$guest_fn = outline_posts();
outline_ok( is_wp_error( $guest_fn ), 'guest cannot scan the outline desk' );

wp_set_current_user( (int) $jabbar->ID );
wp_delete_post( (int) $post, true );
wp_delete_post( (int) $many, true );

$failed = (int) $GLOBALS['pocket_tools_test_failures'];
echo esc_html( $failed ? 'OUTLINE PHP FAILED' : 'OUTLINE PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
