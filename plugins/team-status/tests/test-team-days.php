<?php
/**
 * Team-day board stays off team() and get_status().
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
function days_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['team_status_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$maya  = (int) get_user_by( 'login', 'maya' )->ID;
$tz    = person_timezone( $maya );
$today = ( new \DateTimeImmutable( 'today', $tz ) )->format( 'Y-m-d' );

days_ok( true === set_status( $maya, 'around', 'desk' ), 'base status saves' );
set_hours( $maya, '', '09:00', '17:00' );

$mine = null;
foreach ( team_days() as $row ) {
	if ( $maya === (int) $row['id'] ) {
		$mine = $row;
	}
}
days_ok( is_array( $mine ) && '09:00' === $mine['from'] && '17:00' === $mine['to'], 'hours land on the team day board' );

set_hours( $maya, '', '22:00', '06:00' );
$layout = day_hours_layout( parse_hhmm( '22:00' ), parse_hhmm( '06:00' ) );
days_ok( true === $layout['split'] && '' !== $layout['hours2'], 'overnight hours split into two bands' );

$slot = ( new \DateTimeImmutable( $today . ' 23:50:00', $tz ) )->getTimestamp();
if ( $slot <= time() ) {
	$slot = time() + 120;
}
days_ok( true === set_plan( $maya, 'lunch', 'Canteen', $slot, 30 ), 'future plan saves' );
$mine     = null;
$plan_day = ( new \DateTimeImmutable( '@' . $slot ) )->setTimezone( $tz )->format( 'Y-m-d' );
foreach ( team_days() as $row ) {
	if ( $maya === (int) $row['id'] ) {
		$mine = $row;
	}
}
if ( $today === $plan_day ) {
	days_ok( ! empty( $mine['plan'] ) && 'lunch' === $mine['plan']['key'], 'today plan is on the team day board' );
} else {
	days_ok( empty( $mine['plan'] ), 'plan after midnight stays off the team day board' );
}

days_ok( true === set_ooo( $maya, $today, $today, 'conference' ), 'out of office saves' );
$mine = null;
foreach ( team_days() as $row ) {
	if ( $maya === (int) $row['id'] ) {
		$mine = $row;
	}
}
days_ok( ! empty( $mine['ooo'] ), 'out of office is on the team day board' );

$live = get_status( $maya );
days_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( $live ), 'get_status stays five keys' );
days_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

global $wpdb;
$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
days_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'TEAM DAYS PHP FAILED' : 'TEAM DAYS PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
