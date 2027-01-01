<?php
/**
 * Permalink lab. Nothing is fetched.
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
function rewrite_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['pocket_tools_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

$maya = get_user_by( 'login', 'maya' );
wp_set_current_user( (int) $maya->ID );

$post_id = wp_insert_post(
	array(
		'post_title'  => 'Pocket Tools Rewrite Post',
		'post_status' => 'publish',
		'post_name'   => 'pocket-tools-rewrite-post',
		'post_type'   => 'post',
		'post_author' => (int) $maya->ID,
	)
);
rewrite_ok( $post_id > 0, 'published a post' );

$by_query = parse_rewrite_lab( '?p=' . (int) $post_id );
rewrite_ok( ! is_wp_error( $by_query ), 'query string parses' );
rewrite_ok( ! is_wp_error( $by_query ) && isset( $by_query['post']['id'] ) && (int) $post_id === (int) $by_query['post']['id'], 'query finds the post' );
$qkeys = array();
if ( ! is_wp_error( $by_query ) ) {
	foreach ( $by_query['vars'] as $pair ) {
		$qkeys[] = $pair['key'];
	}
}
rewrite_ok( in_array( 'p', $qkeys, true ), 'p var' );

$by_id = parse_rewrite_lab( (string) (int) $post_id );
rewrite_ok( ! is_wp_error( $by_id ) && (int) $post_id === (int) $by_id['post']['id'], 'numeric id finds the post' );

$permalink = get_permalink( (int) $post_id );
$by_link   = parse_rewrite_lab( (string) $permalink );
rewrite_ok( ! is_wp_error( $by_link ), 'permalink parses' );
rewrite_ok( ! is_wp_error( $by_link ) && (int) $post_id === (int) $by_link['post']['id'], 'permalink finds the post' );

$host   = (string) wp_parse_url( home_url(), PHP_URL_HOST );
$secret = parse_rewrite_lab( 'https://alice:secret@' . $host . '/?p=' . (int) $post_id );
rewrite_ok( ! is_wp_error( $secret ) && (int) $post_id === (int) $secret['post']['id'], 'same-host URL still matches' );
$blob = wp_json_encode( $secret );
rewrite_ok( false === strpos( (string) $blob, 'secret' ) && false === strpos( (string) $blob, 'alice' ), 'userinfo is dropped' );

rewrite_ok( is_wp_error( parse_rewrite_lab( '' ) ), 'empty is rejected' );
rewrite_ok( is_wp_error( parse_rewrite_lab( 'https://evil.example/nope' ) ), 'foreign host is refused' );

$draft = wp_insert_post(
	array(
		'post_title'  => 'Pocket Tools Hidden Draft',
		'post_status' => 'draft',
		'post_name'   => 'pocket-tools-hidden-draft',
		'post_type'   => 'post',
		'post_author' => (int) $maya->ID,
	)
);
wp_set_current_user( 0 );
$as_guest = parse_rewrite_lab( '?p=' . (int) $draft );
rewrite_ok( ! is_wp_error( $as_guest ) && null === $as_guest['post'], 'guest does not see a draft' );
$missing = parse_rewrite_lab( '?p=99999999' );
rewrite_ok( ! is_wp_error( $missing ) && null === $missing['post'], 'missing post is empty' );
wp_set_current_user( (int) $maya->ID );

ob_start();
render_page();
$html = ob_get_clean();
rewrite_ok( false !== strpos( $html, 'id="pt-rewrite"' ), 'rewrite card' );

$request = new \WP_REST_Request( 'POST', '/pocket-tools/v1/rewrite' );
$request->set_param( 'value', '?p=' . (int) $post_id );
$rest = rest_do_request( $request );
rewrite_ok( 200 === $rest->get_status(), 'editor can match' );
rewrite_ok( (int) $post_id === (int) $rest->get_data()['post']['id'], 'rest post id' );

wp_set_current_user( 0 );
$guest = rest_do_request( $request );
rewrite_ok( 401 === $guest->get_status() || 403 === $guest->get_status(), 'guest cannot match' );

wp_delete_post( (int) $post_id, true );
wp_delete_post( (int) $draft, true );
wp_set_current_user( 0 );

$failed = (int) $GLOBALS['pocket_tools_test_failures'];
echo esc_html( $failed ? 'REWRITE PHP FAILED' : 'REWRITE PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
