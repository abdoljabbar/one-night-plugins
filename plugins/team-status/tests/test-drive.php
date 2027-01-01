<?php
/**
 * Driving a post stays inside _team_status_choice and off team() / get_status().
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
function drive_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['team_status_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$maya   = (int) get_user_by( 'login', 'maya' )->ID;
$jabbar = (int) get_user_by( 'login', 'jabbar' )->ID;
$leo    = (int) get_user_by( 'login', 'leo' )->ID;
$sam    = (int) get_user_by( 'login', 'sam' )->ID;
global $wpdb;

wp_set_current_user( $maya );
$entry_id = wp_insert_post(
	array(
		'post_title'  => 'Editorial brief',
		'post_status' => 'publish',
		'post_author' => $maya,
		'post_type'   => 'post',
	)
);
drive_ok( $entry_id > 0, 'published post exists' );

$draft_id = wp_insert_post(
	array(
		'post_title'  => 'Secret brief',
		'post_status' => 'draft',
		'post_author' => $maya,
		'post_type'   => 'post',
	)
);
drive_ok( $draft_id > 0, 'draft exists' );

drive_ok( 0 === current_drive( $maya ), 'unset drive is empty' );
drive_ok( true === set_status( $maya, 'around', 'desk' ), 'base status saves' );
drive_ok( true === set_drive( $maya, (int) $entry_id ), 'drive saves' );
drive_ok( current_drive( $maya ) === (int) $entry_id, 'drive reads back' );

$shown = team_drives();
drive_ok( isset( $shown[ (string) $maya ] ) && 'Editorial brief' === $shown[ (string) $maya ]['title'], 'team drives lists the title' );
drive_ok( isset( $shown[ (string) $maya ]['id'] ) && (int) $entry_id === (int) $shown[ (string) $maya ]['id'], 'team drives lists the id' );

$live = get_status( $maya );
drive_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( $live ), 'get_status stays five keys' );
drive_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

$own = set_drive( $leo, (int) $entry_id );
drive_ok( is_wp_error( $own ) && 400 === (int) $own->get_error_data()['status'], 'author drive of someone else is 400' );
drive_ok( current_drive( $maya ) === (int) $entry_id, 'rejected drive leaves the saved one' );

set_status( $maya, 'lunch', 'canteen' );
drive_ok( current_drive( $maya ) === (int) $entry_id, 'saving a status keeps the drive' );

$long = str_repeat( 'x', DRIVE_NOTE_MAX + 12 );
drive_ok( true === send_handoff( $maya, $jabbar, $long ), 'handoff to an editor saves' );
drive_ok( 0 === current_drive( $maya ), 'handoff clears the sender drive' );
$waiting = current_inbox( $jabbar );
drive_ok( (int) $entry_id === (int) $waiting['id'], 'inbox holds the post' );
drive_ok( $maya === (int) $waiting['from'], 'inbox names the sender' );
drive_ok( DRIVE_NOTE_MAX === strlen( $waiting['note'] ), 'handoff note clips to 80' );

$to_leo = send_handoff( $maya, $leo, 'Nope' );
drive_ok( is_wp_error( $to_leo ) && 400 === (int) $to_leo->get_error_data()['status'], 'handoff without a drive is 400' );

drive_ok( true === set_drive( $maya, (int) $entry_id ), 'drive restores for permission checks' );
$to_leo = send_handoff( $maya, $leo, 'Nope' );
drive_ok( is_wp_error( $to_leo ) && 400 === (int) $to_leo->get_error_data()['status'], 'author handoff is 400' );
$to_sam = send_handoff( $maya, $sam, 'Nope' );
drive_ok( is_wp_error( $to_sam ) && 400 === (int) $to_sam->get_error_data()['status'], 'subscriber handoff is 400' );
drive_ok( current_drive( $maya ) === (int) $entry_id, 'rejected handoff leaves the drive' );

send_handoff( $maya, $jabbar, 'Finish the deck' );
wp_set_current_user( $jabbar );
drive_ok( true === take_inbox( $jabbar ), 'cover takes the inbox' );
drive_ok( current_drive( $jabbar ) === (int) $entry_id, 'taker starts driving' );
drive_ok( array() === current_inbox( $jabbar ), 'taken inbox is empty' );

set_drive( $maya, (int) $entry_id );
send_handoff( $maya, $jabbar, 'Skip this' );
pass_inbox( $jabbar );
drive_ok( array() === current_inbox( $jabbar ), 'passed inbox is empty' );
drive_ok( current_drive( $jabbar ) === (int) $entry_id, 'passing does not steal the previous drive' );

set_drive( $maya, (int) $draft_id );
wp_set_current_user( $maya );
$shown = team_drives();
drive_ok( isset( $shown[ (string) $maya ] ) && 'Secret brief' === $shown[ (string) $maya ]['title'], 'author sees the draft title' );

wp_set_current_user( $leo );
$shown = team_drives();
drive_ok( isset( $shown[ (string) $maya ] ) && 'a post' === $shown[ (string) $maya ]['title'], 'other authors do not see the draft title' );
drive_ok( ! isset( $shown[ (string) $maya ]['id'] ), 'draft id is not leaked' );

wp_set_current_user( $jabbar );
$card = '';
foreach ( team() as $person ) {
	if ( $maya === (int) $person['id'] ) {
		ob_start();
		render_person_card( $person );
		$card = (string) ob_get_clean();
		break;
	}
}
drive_ok( false !== strpos( $card, 'class="ts-card-drive"' ), 'card has a drive line' );
drive_ok( false !== strpos( $card, 'Driving a post' ) || false !== strpos( $card, 'Secret brief' ), 'card shows the drive' );
drive_ok( false === strpos( $card, 'data-team-status' ), 'card does not add locked status buttons' );

$users = users_column_content( '', 'team_status', $maya );
drive_ok( false === strpos( $users, 'ts-card-drive' ), 'users column skips the drive line' );

ob_start();
render_drives( 'team-status-hub-drive' );
$html = (string) ob_get_clean();
drive_ok( false !== strpos( $html, 'id="team-status-hub-drive"' ), 'hub drive strip renders' );
drive_ok( false !== strpos( $html, 'class="ts-drive-chip"' ), 'drive chips render' );
drive_ok( false === strpos( $html, 'data-team-status' ), 'drive strip does not add locked status buttons' );

ob_start();
render_inbox();
$inbox_html = (string) ob_get_clean();
drive_ok( false !== strpos( $inbox_html, 'id="team-status-inbox"' ), 'inbox strip renders' );
drive_ok( false !== strpos( $inbox_html, 'id="team-status-inbox-take"' ), 'inbox take stays visible' );

wp_set_current_user( $jabbar );
$beat = apply_filters( 'heartbeat_received', array(), array( 'team_status' => array( 'ping' => 1 ) ), 'dashboard' );
drive_ok( isset( $beat['team_status']['drives'] ) && is_object( $beat['team_status']['drives'] ), 'heartbeat has drives object' );
drive_ok( isset( $beat['team_status']['inbox'] ) && is_object( $beat['team_status']['inbox'] ), 'heartbeat has inbox object' );

drive_ok( true === set_drive( $maya, 0 ), 'empty drive clears' );
drive_ok( 0 === current_drive( $maya ), 'cleared drive is empty' );
pass_inbox( $jabbar );
set_drive( $jabbar, 0 );

delete_user_meta( $maya, META_SEEN );
delete_user_meta( $jabbar, META_SEEN );
$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
drive_ok( '1' === $count, 'still a single choice meta key' );

wp_delete_post( (int) $entry_id, true );
wp_delete_post( (int) $draft_id, true );
delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'DRIVE PHP FAILED' : 'DRIVE PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
