<?php
/**
 * Private editorial huddle, including a guest REST denial.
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
function brief_ok( bool $ok, string $msg ): void {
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
delete_user_meta( (int) $jabbar->ID, META_BRIEF );

ob_start();
render_page();
$html = ob_get_clean();
brief_ok( false !== strpos( $html, 'id="pk-newsroom"' ), 'newsroom wraps the huddle' );
brief_ok( false !== strpos( $html, 'id="pk-brief"' ), 'brief card' );
brief_ok( false !== strpos( $html, 'id="pk-brief-link"' ), 'brief private link' );
brief_ok( false !== strpos( $html, 'pk_brief=1' ), 'brief link uses the query flag' );

$post = wp_insert_post(
	array(
		'post_title'    => 'Promise Keeper Brief Source',
		'post_status'   => 'publish',
		'post_name'     => 'promise-keeper-brief-source',
		'post_content'  => 'Stay tuned for the editorial huddle.',
		'post_date'     => '2018-01-02 09:00:00',
		'post_date_gmt' => '2018-01-02 09:00:00',
	)
);
brief_ok( $post > 0, 'published a huddle source' );
$open = array();
foreach ( open_promises() as $row ) {
	if ( (int) $row['post_id'] === (int) $post ) {
		$open[] = $row;
	}
}
brief_ok( isset( $open[0]['hash'] ), 'scan indexed the huddle source' );
$hash  = isset( $open[0]['hash'] ) ? (string) $open[0]['hash'] : '';
$picks = array(
	array(
		'post_id' => (int) $post,
		'hash'    => $hash,
	),
);

$pool = brief_pool();
$hit  = 0;
if ( is_array( $pool ) ) {
	foreach ( $pool as $item ) {
		if ( (int) $item['id'] === (int) $post ) {
			$hit = 1;
			brief_ok( 'Promise Keeper Brief Source' === $item['title'], 'pool uses the post title' );
			brief_ok( false === strpos( strtolower( wp_json_encode( $item ) ), 'stay tuned' ), 'pool does not quote the promise' );
		}
	}
}
brief_ok( 1 === $hit, 'pool lists the open fixture' );

$dry = brief_preview( $picks );
brief_ok( ! is_wp_error( $dry ), 'brief preview works' );
brief_ok( is_array( $dry ) && false !== strpos( (string) $dry['note'], 'Preview' ), 'preview note names the dry-run' );
brief_ok( is_array( $dry ) && false !== strpos( (string) $dry['copy'], 'Promise Keeper Brief Source' ), 'preview copy names the post' );
brief_ok( is_array( $dry ) && false === strpos( strtolower( (string) $dry['copy'] ), 'stay tuned' ), 'preview does not quote' );
brief_ok( '' === (string) get_user_meta( (int) $jabbar->ID, META_BRIEF, true ), 'preview leaves user meta empty' );

$kept = brief_keep( $picks );
brief_ok( ! is_wp_error( $kept ), 'brief save works' );
$meta = get_user_meta( (int) $jabbar->ID, META_BRIEF, true );
brief_ok( is_array( $meta ) && isset( $meta['run'] ), 'save stores huddle meta' );

$doc = brief_document();
brief_ok( false !== strpos( $doc, 'id="pk-brief-page"' ), 'brief document has a page id' );
brief_ok( false !== strpos( $doc, 'Promise Keeper Brief Source' ), 'brief document names the title' );
brief_ok( false === strpos( strtolower( $doc ), 'stay tuned' ), 'brief document does not quote the promise' );
brief_ok( false === strpos( $doc, $hash ), 'brief document does not leak the hash' );
brief_ok( false !== strpos( brief_plain_url(), 'pk_brief=1' ), 'plain brief url uses the query flag' );

$undone = brief_undo();
brief_ok( ! is_wp_error( $undone ), 'brief undo works' );
brief_ok( '' === get_user_meta( (int) $jabbar->ID, META_BRIEF, true ) || array() === get_user_meta( (int) $jabbar->ID, META_BRIEF, true ), 'undo clears huddle meta' );
$empty_doc = brief_document();
brief_ok( false === strpos( $empty_doc, 'Promise Keeper Brief Source' ), 'undo drops the title from the page' );

$list_req = new \WP_REST_Request( 'GET', '/promise-keeper/v1/brief' );
$preview_req = new \WP_REST_Request( 'POST', '/promise-keeper/v1/brief-preview' );
$preview_req->set_param( 'picks', $picks );
$keep_req = new \WP_REST_Request( 'POST', '/promise-keeper/v1/brief' );
$keep_req->set_param( 'picks', $picks );
$undo_req = new \WP_REST_Request( 'POST', '/promise-keeper/v1/brief-undo' );

wp_set_current_user( (int) $maya->ID );
delete_user_meta( (int) $maya->ID, META_BRIEF );
$editor_list = rest_do_request( $list_req );
brief_ok( 200 === $editor_list->get_status(), 'editor can read the huddle over rest' );
$editor_preview = rest_do_request( $preview_req );
brief_ok( 200 === $editor_preview->get_status(), 'editor can preview a huddle over rest' );
$editor_keep = rest_do_request( $keep_req );
brief_ok( 200 === $editor_keep->get_status(), 'editor can save a huddle over rest' );
$editor_undo = rest_do_request( $undo_req );
brief_ok( 200 === $editor_undo->get_status(), 'editor can undo a huddle over rest' );

wp_set_current_user( 0 );
$guest_pool = brief_pool();
brief_ok( is_wp_error( $guest_pool ), 'guest cannot scan the huddle' );
$guest_preview = brief_preview( $picks );
brief_ok( is_wp_error( $guest_preview ), 'guest cannot preview a huddle' );
$guest_keep = brief_keep( $picks );
brief_ok( is_wp_error( $guest_keep ), 'guest cannot save a huddle' );
$guest_undo = brief_undo();
brief_ok( is_wp_error( $guest_undo ), 'guest cannot undo a huddle' );
$guest_list = rest_do_request( $list_req );
brief_ok( $guest_list->get_status() >= 401, 'guest cannot hit brief route' );
$guest_preview_rest = rest_do_request( $preview_req );
brief_ok( $guest_preview_rest->get_status() >= 401, 'guest cannot hit brief-preview route' );
$guest_keep_rest = rest_do_request( $keep_req );
brief_ok( $guest_keep_rest->get_status() >= 401, 'guest cannot hit brief save route' );
$guest_undo_rest = rest_do_request( $undo_req );
brief_ok( $guest_undo_rest->get_status() >= 401, 'guest cannot hit brief-undo route' );

wp_set_current_user( (int) $jabbar->ID );
delete_user_meta( (int) $jabbar->ID, META_BRIEF );
delete_user_meta( (int) $maya->ID, META_BRIEF );
wp_delete_post( (int) $post, true );

$failed = (int) $GLOBALS['promise_keeper_test_failures'];
echo esc_html( $failed ? 'BRIEF PHP FAILED' : 'BRIEF PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
