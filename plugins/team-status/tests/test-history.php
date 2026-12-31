<?php
/**
 * Status history stays inside _team_status_choice and never changes get_status().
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
function history_ok( bool $ok, string $msg ): void {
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
global $wpdb;

history_ok( true === set_status( $maya, 'around' ), 'first save' );
history_ok( array() === status_history( $maya ), 'first save has no previous row' );

history_ok( true === set_status( $maya, 'shipping', 'v1' ), 'second save' );
$recent = status_history( $maya );
history_ok( 1 === count( $recent ) && 'around' === $recent[0]['key'], 'previous around is remembered' );

history_ok( true === set_status( $maya, 'shipping', 'v1' ), 'same status again' );
history_ok( 1 === count( status_history( $maya ) ), 'unchanged status is not recorded' );

$got = get_status( $maya );
history_ok( 5 === count( $got ) && 'shipping' === $got['key'], 'get_status shape unchanged' );

go_idle( $maya );
leave_idle( $maya );
history_ok( 1 === count( status_history( $maya ) ), 'idle away is not recorded' );
history_ok( 'shipping' === get_status( $maya )['key'], 'resume still shipping' );

$keys = array( 'brb', 'focus', 'call', 'lunch', 'deepwork', 'writing', 'oncall', 'meeting', 'vacation' );
foreach ( $keys as $key ) {
	set_status( $maya, $key );
}
history_ok( HISTORY_MAX === count( status_history( $maya ) ), 'history is capped' );

$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
history_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'HISTORY PHP FAILED' : 'HISTORY PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
