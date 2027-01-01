<?php
/**
 * Public hall of kept titles, including a guest REST read.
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
function hall_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['promise_keeper_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

$jabbar = get_user_by( 'login', 'jabbar' );
wp_set_current_user( (int) $jabbar->ID );

ob_start();
render_page();
$html = ob_get_clean();
hall_ok( false !== strpos( $html, 'id="pk-hall"' ), 'hall card' );
hall_ok( false !== strpos( $html, 'id="pk-hall-link"' ), 'hall public link' );

$post = wp_insert_post(
	array(
		'post_title'   => 'Promise Keeper Hall Keep',
		'post_status'  => 'publish',
		'post_name'    => 'promise-keeper-hall-keep',
		'post_content' => 'Stay tuned for the public hall.',
	)
);
hall_ok( $post > 0, 'published a hall keep' );
$open = array();
foreach ( open_promises() as $row ) {
	if ( (int) $row['post_id'] === (int) $post ) {
		$open[] = $row;
	}
}
hall_ok( isset( $open[0]['hash'] ), 'scan indexed the hall keep' );
$hash = isset( $open[0]['hash'] ) ? (string) $open[0]['hash'] : '';
$kept = apply_action( (int) $post, $hash, 'kept' );
hall_ok( ! is_wp_error( $kept ) && 'kept' === $kept['status'], 'mark the hall keep' );

$items = hall_items();
$hit   = 0;
foreach ( $items as $item ) {
	if ( (int) $item['id'] === (int) $post ) {
		$hit = 1;
		hall_ok( 'Promise Keeper Hall Keep' === $item['title'], 'hall uses the post title' );
	}
}
hall_ok( 1 === $hit, 'hall lists the kept post' );

$doc = hall_document();
hall_ok( false !== strpos( $doc, 'id="pk-hall-page"' ), 'hall document has a page id' );
hall_ok( false !== strpos( $doc, 'Promise Keeper Hall Keep' ), 'hall document names the title' );
hall_ok( false === strpos( strtolower( $doc ), 'stay tuned' ), 'hall document does not quote the promise' );
hall_ok( false === strpos( $doc, $hash ), 'hall document does not leak the hash' );
hall_ok( false !== strpos( hall_plain_url(), 'pk_hall=1' ), 'plain hall url uses the query flag' );

$list_req  = new \WP_REST_Request( 'GET', '/promise-keeper/v1/hall' );
$list_rest = rest_do_request( $list_req );
hall_ok( 200 === $list_rest->get_status(), 'editor can read the hall over rest' );
$payload = $list_rest->get_data();
$rest_hit = 0;
if ( is_array( $payload ) && isset( $payload['items'] ) && is_array( $payload['items'] ) ) {
	foreach ( $payload['items'] as $item ) {
		if ( is_array( $item ) && (int) $item['id'] === (int) $post ) {
			$rest_hit = 1;
		}
	}
}
hall_ok( 1 === $rest_hit, 'rest hall includes the kept post' );
hall_ok( is_array( $payload ) && false === strpos( strtolower( wp_json_encode( $payload ) ), 'stay tuned' ), 'rest hall does not quote the promise' );

wp_set_current_user( 0 );
$guest_rest = rest_do_request( $list_req );
hall_ok( 200 === $guest_rest->get_status(), 'guest can read the hall over rest' );
$guest_doc  = hall_document();
hall_ok( false !== strpos( $guest_doc, 'Promise Keeper Hall Keep' ), 'guest hall still names the title' );
hall_ok( false === strpos( strtolower( $guest_doc ), 'stay tuned' ), 'guest hall does not quote the promise' );

wp_set_current_user( (int) $jabbar->ID );
wp_delete_post( (int) $post, true );

$failed = (int) $GLOBALS['promise_keeper_test_failures'];
echo esc_html( $failed ? 'HALL PHP FAILED' : 'HALL PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
