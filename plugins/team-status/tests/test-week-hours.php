<?php
/**
 * Week-board working hours stay off team() and get_status().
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
function week_hours_ok( bool $ok, string $msg ): void {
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

week_hours_ok( true === set_status( $maya, 'around', 'desk' ), 'base status saves' );
week_hours_ok( array() === team_week_hours(), 'no hours stay off the week board' );

set_hours( $maya, '', '09:00', '17:00' );
$mine = array();
foreach ( team_week_hours() as $row ) {
	if ( $maya === (int) $row['id'] ) {
		$mine = $row;
		break;
	}
}
week_hours_ok( '09:00' === $mine['from'] && '17:00' === $mine['to'], 'hours land on the week board' );
week_hours_ok( false === $mine['split'] && false !== strpos( (string) $mine['hours'], 'left:' ), 'daytime hours are one band' );

set_hours( $maya, '', '22:00', '06:00' );
$mine = array();
foreach ( team_week_hours() as $row ) {
	if ( $maya === (int) $row['id'] ) {
		$mine = $row;
		break;
	}
}
week_hours_ok( true === $mine['split'] && '' !== $mine['hours2'], 'overnight hours split into two bands' );

$live = get_status( $maya );
week_hours_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( $live ), 'get_status stays five keys' );
week_hours_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
week_hours_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'WEEK HOURS PHP FAILED' : 'WEEK HOURS PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
