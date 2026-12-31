<?php
/**
 * Current post stays inside _team_status_choice and off team() / get_status().
 *
 * @package OneNight\TeamStatus
 */

namespace OneNight\TeamStatus;

defined( 'ABSPATH' ) || exit;

$GLOBALS['team_status_test_failures'] = 0;

/**
 * @param bool   $ok  Condition.
 * @param string $msg Label.
 */
function editing_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['team_status_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$maya = (int) get_user_by( 'login', 'maya' )->ID;
$leo  = (int) get_user_by( 'login', 'leo' )->ID;
global $wpdb;

wp_set_current_user( $maya );
$draft_id = wp_insert_post(
	array(
		'post_title'  => 'Secret draft',
		'post_status' => 'draft',
		'post_author' => $maya,
		'post_type'   => 'post',
	)
);
editing_ok( $draft_id > 0, 'draft exists' );

set_status( $maya, 'shipping', 'v1' );
set_screen( $maya, (int) $draft_id );
mark_seen( $maya );

$got = get_status( $maya );
editing_ok( 5 === count( $got ) && 'shipping' === $got['key'], 'get_status shape unchanged' );

$row = team()[0];
editing_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( $row ), 'team row keys unchanged' );

wp_set_current_user( $maya );
$screens = team_screens();
editing_ok( isset( $screens[ (string) $maya ] ) && 'Secret draft' === $screens[ (string) $maya ]['title'], 'author sees the title' );

wp_set_current_user( $leo );
mark_seen( $leo );
$screens = team_screens();
editing_ok( isset( $screens[ (string) $maya ] ) && 'a post' === $screens[ (string) $maya ]['title'], 'other authors do not see the draft title' );

set_status( $maya, 'lunch', 'Pizza' );
wp_set_current_user( $maya );
$screens = team_screens();
editing_ok( isset( $screens[ (string) $maya ] ) && 'Secret draft' === $screens[ (string) $maya ]['title'], 'saving a status keeps the screen' );

wp_set_current_user( $maya );
apply_filters( 'heartbeat_received', array(), array( 'team_status' => 1 ), 'dashboard' );
$screens = team_screens();
editing_ok( isset( $screens[ (string) $maya ] ), 'integer heartbeat payload does not clear the screen' );

apply_filters(
	'heartbeat_received',
	array(),
	array(
		'team_status' => array(
			'ping' => 1,
			'post' => 0,
		),
	),
	'dashboard'
);
$screens = team_screens();
editing_ok( ! isset( $screens[ (string) $maya ] ), 'post 0 clears the screen' );

$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
editing_ok( '2' === $count, 'still only choice and seen meta keys' );

wp_delete_post( (int) $draft_id, true );
delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'EDITING PHP FAILED' : 'EDITING PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
