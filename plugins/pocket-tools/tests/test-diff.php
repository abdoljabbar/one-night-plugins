<?php
/**
 * Line diff, including caps and a guest REST denial.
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
function diff_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['pocket_tools_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

$diff = line_diff( "alpha\nbeta\ngamma", "alpha\nxray\ngamma" );
$ops  = array();
foreach ( $diff['rows'] as $row ) {
	$ops[] = $row['op'] . ':' . $row['text'];
}
diff_ok( array( 'same:alpha', 'del:beta', 'add:xray', 'same:gamma' ) === $ops, 'middle line replaced' );
diff_ok( 1 === (int) $diff['added'] && 1 === (int) $diff['removed'] && 2 === (int) $diff['same'], 'counts' );

$trim = line_diff( 'keep  ', 'keep', true );
diff_ok( 1 === count( $trim['rows'] ) && 'same' === $trim['rows'][0]['op'], 'trailing spaces ignored' );

$long = implode( "\n", range( 1, DIFF_MAX_LINES + 20 ) );
$cut  = line_diff( $long, $long );
diff_ok( ! empty( $cut['truncated'] ) && DIFF_MAX_LINES === count( $cut['rows'] ), 'line cap' );

$jabbar = get_user_by( 'login', 'jabbar' );
wp_set_current_user( (int) $jabbar->ID );
ob_start();
render_page();
$html = ob_get_clean();
diff_ok( false !== strpos( $html, 'id="pt-diff"' ), 'diff card' );
diff_ok( false !== strpos( $html, 'id="pt-revisions"' ), 'revisions card' );

$rev_id = wp_insert_post(
	array(
		'post_title'   => 'Pocket Tools Revision Draft',
		'post_status'  => 'publish',
		'post_content' => "Alpha line.\nGamma new.",
	)
);
diff_ok( $rev_id > 0, 'published a revision parent' );
$rev_old = wp_insert_post(
	array(
		'post_type'    => 'revision',
		'post_parent'  => (int) $rev_id,
		'post_status'  => 'inherit',
		'post_title'   => 'Pocket Tools Revision Draft',
		'post_name'    => (int) $rev_id . '-pt-rev-test',
		'post_content' => "Alpha line.\nBeta stays.",
	)
);
diff_ok( $rev_old > 0, 'stored a revision' );
$listed = revision_posts();
$hit    = 0;
if ( ! is_wp_error( $listed ) ) {
	foreach ( $listed['items'] as $item ) {
		if ( (int) $item['id'] === (int) $rev_id ) {
			$hit = 1;
		}
	}
}
diff_ok( 1 === $hit, 'revision board lists the post' );
$vers = revision_versions( (int) $rev_id );
diff_ok( ! is_wp_error( $vers ) && count( $vers['items'] ) >= 2, 'versions include current and a revision' );
$compared = revision_diff( (int) $rev_old, (int) $rev_id );
diff_ok( ! is_wp_error( $compared ), 'revision compare works' );
$rev_ops = array();
if ( is_array( $compared ) ) {
	foreach ( $compared['rows'] as $row ) {
		$rev_ops[] = $row['op'] . ':' . $row['text'];
	}
}
diff_ok( in_array( 'del:Beta stays.', $rev_ops, true ), 'old revision drops Beta' );
diff_ok( in_array( 'add:Gamma new.', $rev_ops, true ), 'current adds Gamma' );
$same_err = revision_diff( (int) $rev_id, (int) $rev_id );
diff_ok( is_wp_error( $same_err ), 'same revision is rejected' );
$rev_req = new \WP_REST_Request( 'POST', '/pocket-tools/v1/revision-diff' );
$rev_req->set_param( 'left', (int) $rev_old );
$rev_req->set_param( 'right', (int) $rev_id );
$rev_rest = rest_do_request( $rev_req );
diff_ok( 200 === $rev_rest->get_status(), 'editor can compare revisions over rest' );
$list_rest = rest_do_request( new \WP_REST_Request( 'GET', '/pocket-tools/v1/revision-list' ) );
diff_ok( 200 === $list_rest->get_status(), 'editor can list revision posts' );

$request = new \WP_REST_Request( 'POST', '/pocket-tools/v1/diff' );
$request->set_param( 'left', "one\ntwo" );
$request->set_param( 'right', "one\nthree" );
$rest = rest_do_request( $request );
diff_ok( 200 === $rest->get_status(), 'editor can diff' );
diff_ok( 1 === (int) $rest->get_data()['added'], 'rest added line' );

wp_set_current_user( 0 );
$guest = rest_do_request( $request );
diff_ok( 401 === $guest->get_status() || 403 === $guest->get_status(), 'guest cannot diff' );
$guest_rev = revision_diff( (int) $rev_old, (int) $rev_id );
diff_ok( is_wp_error( $guest_rev ), 'guest cannot compare revisions' );
$guest_rev_rest = rest_do_request( $rev_req );
diff_ok( 401 === $guest_rev_rest->get_status() || 403 === $guest_rev_rest->get_status(), 'guest cannot hit revision-diff route' );
$guest_list = revision_posts();
diff_ok( is_wp_error( $guest_list ), 'guest cannot list revision posts' );
$guest_list_rest = rest_do_request( new \WP_REST_Request( 'GET', '/pocket-tools/v1/revision-list' ) );
diff_ok( 401 === $guest_list_rest->get_status() || 403 === $guest_list_rest->get_status(), 'guest cannot hit revision-list route' );
$vers_req = new \WP_REST_Request( 'POST', '/pocket-tools/v1/revisions' );
$vers_req->set_param( 'id', (int) $rev_id );
$guest_vers_rest = rest_do_request( $vers_req );
diff_ok( 401 === $guest_vers_rest->get_status() || 403 === $guest_vers_rest->get_status(), 'guest cannot hit revisions route' );

wp_delete_post( (int) $rev_id, true );

$failed = (int) $GLOBALS['pocket_tools_test_failures'];
echo esc_html( $failed ? 'DIFF PHP FAILED' : 'DIFF PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
