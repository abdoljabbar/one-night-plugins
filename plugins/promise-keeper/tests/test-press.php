<?php
/**
 * Private morning edition, including a guest REST denial.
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
function press_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['promise_keeper_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

$jabbar = get_user_by( 'login', 'jabbar' );
$maya   = get_user_by( 'login', 'maya' );
wp_set_current_user( (int) $jabbar->ID );
delete_user_meta( (int) $jabbar->ID, META_PRESS );

ob_start();
render_page();
$html = ob_get_clean();
press_ok( false !== strpos( $html, 'id="pk-newsroom"' ), 'newsroom wraps the edition' );
press_ok( false !== strpos( $html, 'id="pk-press"' ), 'press card' );
press_ok( false !== strpos( $html, 'id="pk-press-link"' ), 'press private link' );
press_ok( false !== strpos( $html, 'pk_press=1' ), 'press link uses the query flag' );

$lead = wp_insert_post(
	array(
		'post_title'    => 'Promise Keeper Press Lead',
		'post_status'   => 'publish',
		'post_name'     => 'promise-keeper-press-lead',
		'post_content'  => 'Stay tuned for the morning edition.',
		'post_date'     => '2018-01-03 09:00:00',
		'post_date_gmt' => '2018-01-03 09:00:00',
	)
);
$col = wp_insert_post(
	array(
		'post_title'    => 'Promise Keeper Press Column',
		'post_status'   => 'publish',
		'post_name'     => 'promise-keeper-press-column',
		'post_content'  => 'Stay tuned for the column.',
		'post_date'     => '2018-06-04 09:00:00',
		'post_date_gmt' => '2018-06-04 09:00:00',
	)
);
$kept_id = wp_insert_post(
	array(
		'post_title'   => 'Promise Keeper Press Kept',
		'post_status'  => 'publish',
		'post_name'    => 'promise-keeper-press-kept',
		'post_content' => 'Stay tuned for the late city.',
	)
);
press_ok( $lead > 0 && $col > 0 && $kept_id > 0, 'published edition fixtures' );

$lead_hash = '';
$col_hash  = '';
$kept_hash = '';
foreach ( open_promises() as $row ) {
	if ( (int) $row['post_id'] === (int) $lead ) {
		$lead_hash = (string) $row['hash'];
	}
	if ( (int) $row['post_id'] === (int) $col ) {
		$col_hash = (string) $row['hash'];
	}
	if ( (int) $row['post_id'] === (int) $kept_id ) {
		$kept_hash = (string) $row['hash'];
	}
}
press_ok( '' !== $lead_hash, 'scan indexed the lead' );
press_ok( '' !== $col_hash, 'scan indexed the column' );
press_ok( '' !== $kept_hash, 'scan indexed the kept fixture' );
$marked = apply_action( (int) $kept_id, $kept_hash, 'kept' );
press_ok( ! is_wp_error( $marked ) && 'kept' === $marked['status'], 'mark the late-city keep' );

$pool = brief_cards( 0 );
$hit  = 0;
if ( is_array( $pool ) ) {
	foreach ( $pool as $item ) {
		if ( (int) $item['id'] === (int) $lead ) {
			$hit = 1;
			press_ok( 'Promise Keeper Press Lead' === $item['title'], 'pool uses the post title' );
			press_ok( false === strpos( strtolower( wp_json_encode( $item ) ), 'stay tuned' ), 'pool does not quote the promise' );
		}
	}
}
press_ok( 1 === $hit, 'open list includes the lead' );

$dry = press_preview( (int) $lead, $lead_hash );
press_ok( ! is_wp_error( $dry ), 'press preview works' );
press_ok( is_array( $dry ) && false !== strpos( (string) $dry['note'], 'Preview' ), 'preview note names the dry-run' );
press_ok( is_array( $dry ) && false !== strpos( (string) $dry['copy'], 'Promise Keeper Press Lead' ), 'preview copy names the lead' );
press_ok( is_array( $dry ) && false !== strpos( (string) $dry['copy'], 'Promise Keeper Press Column' ), 'preview copy names a column' );
press_ok( is_array( $dry ) && false !== strpos( (string) $dry['copy'], 'Promise Keeper Press Kept' ), 'preview copy names a kept title' );
press_ok( is_array( $dry ) && false === strpos( strtolower( (string) $dry['copy'] ), 'stay tuned' ), 'preview does not quote' );
press_ok( '' === (string) get_user_meta( (int) $jabbar->ID, META_PRESS, true ), 'preview leaves user meta empty' );

$same = press_preview( (int) $lead, 'nope' );
press_ok( is_wp_error( $same ), 'unknown hash is rejected' );

$saved = press_keep( (int) $lead, $lead_hash );
press_ok( ! is_wp_error( $saved ), 'press save works' );
$meta = get_user_meta( (int) $jabbar->ID, META_PRESS, true );
press_ok( is_array( $meta ) && isset( $meta['lead'] ), 'save stores edition meta' );

$doc = press_document();
press_ok( false !== strpos( $doc, 'id="pk-press-page"' ), 'press document has a page id' );
press_ok( false !== strpos( $doc, 'id="pk-press-lead"' ), 'press document has a lead' );
press_ok( false !== strpos( $doc, 'Promise Keeper Press Lead' ), 'press document names the lead' );
press_ok( false !== strpos( $doc, 'Promise Keeper Press Column' ), 'press document names a column' );
press_ok( false !== strpos( $doc, 'Promise Keeper Press Kept' ), 'press document names a kept title' );
press_ok( false === strpos( strtolower( $doc ), 'stay tuned' ), 'press document does not quote the promise' );
press_ok( false === strpos( $doc, $lead_hash ), 'press document does not leak the hash' );
press_ok( false !== strpos( press_plain_url(), 'pk_press=1' ), 'plain press url uses the query flag' );

$undone = press_undo();
press_ok( ! is_wp_error( $undone ), 'press undo works' );
press_ok( '' === get_user_meta( (int) $jabbar->ID, META_PRESS, true ) || array() === get_user_meta( (int) $jabbar->ID, META_PRESS, true ), 'undo clears edition meta' );
$empty_doc = press_document();
press_ok( false === strpos( $empty_doc, 'Promise Keeper Press Lead' ), 'undo drops the lead from the page' );

$list_req = new \WP_REST_Request( 'GET', '/promise-keeper/v1/press' );
$preview_req = new \WP_REST_Request( 'POST', '/promise-keeper/v1/press-preview' );
$preview_req->set_param( 'post', (int) $lead );
$preview_req->set_param( 'hash', $lead_hash );
$keep_req = new \WP_REST_Request( 'POST', '/promise-keeper/v1/press' );
$keep_req->set_param( 'post', (int) $lead );
$keep_req->set_param( 'hash', $lead_hash );
$undo_req = new \WP_REST_Request( 'POST', '/promise-keeper/v1/press-undo' );

wp_set_current_user( (int) $maya->ID );
delete_user_meta( (int) $maya->ID, META_PRESS );
$editor_list = rest_do_request( $list_req );
press_ok( 200 === $editor_list->get_status(), 'editor can read the edition over rest' );
$editor_preview = rest_do_request( $preview_req );
press_ok( 200 === $editor_preview->get_status(), 'editor can preview an edition over rest' );
$editor_keep = rest_do_request( $keep_req );
press_ok( 200 === $editor_keep->get_status(), 'editor can go to press over rest' );
$editor_undo = rest_do_request( $undo_req );
press_ok( 200 === $editor_undo->get_status(), 'editor can undo an edition over rest' );

wp_set_current_user( 0 );
$guest_payload = press_payload();
press_ok( is_wp_error( $guest_payload ), 'guest cannot scan the edition' );
$guest_preview = press_preview( (int) $lead, $lead_hash );
press_ok( is_wp_error( $guest_preview ), 'guest cannot preview an edition' );
$guest_keep = press_keep( (int) $lead, $lead_hash );
press_ok( is_wp_error( $guest_keep ), 'guest cannot go to press' );
$guest_undo = press_undo();
press_ok( is_wp_error( $guest_undo ), 'guest cannot undo an edition' );
$guest_list = rest_do_request( $list_req );
press_ok( $guest_list->get_status() >= 401, 'guest cannot hit press route' );
$guest_preview_rest = rest_do_request( $preview_req );
press_ok( $guest_preview_rest->get_status() >= 401, 'guest cannot hit press-preview route' );
$guest_keep_rest = rest_do_request( $keep_req );
press_ok( $guest_keep_rest->get_status() >= 401, 'guest cannot hit press save route' );
$guest_undo_rest = rest_do_request( $undo_req );
press_ok( $guest_undo_rest->get_status() >= 401, 'guest cannot hit press-undo route' );

wp_set_current_user( (int) $jabbar->ID );
delete_user_meta( (int) $jabbar->ID, META_PRESS );
delete_user_meta( (int) $maya->ID, META_PRESS );
wp_delete_post( (int) $lead, true );
wp_delete_post( (int) $col, true );
wp_delete_post( (int) $kept_id, true );

$failed = (int) $GLOBALS['promise_keeper_test_failures'];
echo esc_html( $failed ? 'PRESS PHP FAILED' : 'PRESS PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
