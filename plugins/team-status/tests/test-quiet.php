<?php
/**
 * Quiet after hours stays off team() / get_status() and does not add locked buttons.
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
function quiet_ok( bool $ok, string $msg ): void {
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
global $wpdb;

quiet_ok( true === set_status( $maya, 'around', 'desk' ), 'base status saves' );
mark_seen( $maya );
quiet_ok( false === wants_quiet( $maya ), 'unset quiet is off' );
quiet_ok( false === is_quiet( $maya ), 'quiet stays off without the flag' );

set_quiet( $maya, true );
quiet_ok( true === wants_quiet( $maya ), 'quiet preference is on' );
quiet_ok( false === is_quiet( $maya ), 'quiet stays off during hours' );
quiet_ok( false === is_dnd( $maya ), 'quiet does not turn on dnd' );
quiet_ok( array() === team_quiet(), 'quiet map empty while in hours' );

$now      = new \DateTimeImmutable( 'now', new \DateTimeZone( 'UTC' ) );
$now_mins = ( (int) $now->format( 'G' ) * 60 ) + (int) $now->format( 'i' );
$from     = ( $now_mins + 180 ) % 1440;
$to       = ( $now_mins + 240 ) % 1440;
set_hours(
	$maya,
	'UTC',
	sprintf( '%02d:%02d', intdiv( $from, 60 ), $from % 60 ),
	sprintf( '%02d:%02d', intdiv( $to, 60 ), $to % 60 )
);
quiet_ok( true === person_off_hours( $maya ), 'a window three hours ahead is off hours' );
quiet_ok( true === is_quiet( $maya ), 'quiet is on after hours' );
quiet_ok( false === is_dnd( $maya ), 'quiet still does not turn on dnd' );
quiet_ok( isset( team_quiet()[ (string) $maya ] ), 'quiet map includes maya' );

quiet_ok( true === set_status( $maya, 'lunch', 'canteen' ), 'lunch saves' );
quiet_ok( true === wants_quiet( $maya ), 'saving a status keeps quiet' );
quiet_ok( true === is_quiet( $maya ), 'quiet stays on after a status save' );

$live = get_status( $maya );
quiet_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( $live ), 'get_status stays five keys' );
quiet_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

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
quiet_ok( false !== strpos( $card, 'class="ts-quiet-badge"' ), 'card has a quiet badge' );
quiet_ok( false === strpos( $card, 'ts-quiet-badge" hidden' ), 'quiet badge is visible after hours' );
quiet_ok( false === strpos( $card, 'data-team-status' ), 'card does not add locked status buttons' );

$users = users_column_content( '', 'team_status', $maya );
quiet_ok( false !== strpos( $users, 'class="ts-quiet-badge">' ), 'users column shows quiet without replacing the status' );

set_quiet( $maya, false );
quiet_ok( false === wants_quiet( $maya ), 'cleared quiet is off' );
quiet_ok( false === is_quiet( $maya ), 'cleared quiet is not active' );

delete_user_meta( $maya, META_SEEN );
$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
quiet_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'QUIET PHP FAILED' : 'QUIET PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
