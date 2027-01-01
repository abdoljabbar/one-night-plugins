<?php
/**
 * Focus rooms stay off team() / get_status() and do not add locked buttons.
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
function room_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['team_status_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );
delete_option( OPTION_ROOMS );

$maya   = (int) get_user_by( 'login', 'maya' )->ID;
$jabbar = (int) get_user_by( 'login', 'jabbar' )->ID;
$sam    = (int) get_user_by( 'login', 'sam' )->ID;
global $wpdb;

room_ok( true === set_status( $maya, 'around', 'desk' ), 'base status saves' );
room_ok( '' === current_room( $maya ), 'unset room is empty' );
room_ok( true === join_room( $maya, 'Launch' ), 'room saves' );
room_ok( 'Launch' === current_room( $maya ), 'room reads back' );
room_ok( true === join_room( $jabbar, 'launch' ), 'joining is case-insensitive' );

$listed = team_rooms();
room_ok( 1 === count( $listed ), 'one named room' );
room_ok( isset( $listed[0]['name'] ) && 'Launch' === $listed[0]['name'], 'keeps the first spelling' );
room_ok( 2 === count( $listed[0]['people'] ), 'both teammates share the room' );

$live = get_status( $maya );
room_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( $live ), 'get_status stays five keys' );
room_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

$sub = join_room( $sam, 'Launch' );
room_ok( is_wp_error( $sub ) && 400 === (int) $sub->get_error_data()['status'], 'subscriber is 400' );
room_ok( 'Launch' === current_room( $maya ), 'rejected join leaves the saved room' );

$long = join_room( $maya, 'abcdefghijklmnopqrstuvwxyz' );
room_ok( true === $long, 'a long name is clipped, not rejected' );
room_ok( 'abcdefghijklmnopqrstuvwx' === current_room( $maya ), 'room name is cut to 24 characters' );

wp_set_current_user( $jabbar );
$maya_row = array();
foreach ( team() as $row ) {
	if ( $maya === (int) $row['id'] ) {
		$maya_row = $row;
		break;
	}
}
ob_start();
render_person_card( $maya_row );
$card = (string) ob_get_clean();
room_ok( false !== strpos( $card, 'class="ts-room-badge"' ), 'card has a room badge' );
room_ok( false !== strpos( $card, 'ts-room-card' ), 'card marks the room' );
room_ok( false === strpos( $card, 'data-team-status' ), 'card does not add locked status buttons' );

$users = users_column_content( '', 'team_status', $maya );
room_ok( false !== strpos( $users, 'class="ts-room-badge">' ), 'users column shows the room without replacing the status' );

ob_start();
render_rooms( 'team-status-hub-rooms', 'team-status-hub-room-name', 'team-status-hub-room-join' );
$hub_html = (string) ob_get_clean();
room_ok( false !== strpos( $hub_html, 'id="team-status-hub-rooms"' ), 'hub rooms strip renders' );
room_ok( false !== strpos( $hub_html, 'data-team-user="' . (string) $maya . '"' ), 'hub lists the room chip' );
room_ok( false === strpos( $hub_html, 'data-team-status' ), 'rooms strip does not add locked status buttons' );

ob_start();
render_rooms( 'team-status-page-rooms', 'team-status-page-room-name', 'team-status-page-room-join' );
$page_html = (string) ob_get_clean();
room_ok( false !== strpos( $page_html, 'id="team-status-page-rooms"' ), 'team page rooms strip uses a distinct id' );

room_ok( true === join_room( $maya, '' ), 'empty name leaves' );
room_ok( '' === current_room( $maya ), 'cleared room is gone' );
room_ok( 'Launch' === current_room( $jabbar ), 'leaving does not take the other person out' );

$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
room_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );
delete_option( OPTION_ROOMS );

if ( $GLOBALS['team_status_test_failures'] > 0 ) {
	echo "ROOM PHP FAILED\n";
	exit( 1 );
}
echo "ROOM PHP PASSED\n";
