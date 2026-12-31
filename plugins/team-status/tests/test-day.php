<?php
/**
 * Your-day strip stays off team() and get_status().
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
function day_ok( bool $ok, string $msg ): void {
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

day_ok( true === set_status( $maya, 'around', 'desk' ), 'base status saves' );
set_hours( $maya, '', '09:00', '17:00' );
$strip = viewer_day( $maya );
day_ok( '09:00' === $strip['from'] && '17:00' === $strip['to'], 'hours land on the day strip' );

$slot = ( new \DateTimeImmutable( $today . ' 23:50:00', $tz ) )->getTimestamp();
if ( $slot <= time() ) {
	$slot = time() + 120;
}
day_ok( true === set_plan( $maya, 'lunch', 'Canteen', $slot, 30 ), 'future plan saves' );
$strip    = viewer_day( $maya );
$plan_day = ( new \DateTimeImmutable( '@' . $slot ) )->setTimezone( $tz )->format( 'Y-m-d' );
if ( $today === $plan_day ) {
	day_ok( ! empty( $strip['plan'] ) && 'lunch' === $strip['plan']['key'], 'today plan is on the strip' );
} else {
	day_ok( empty( $strip['plan'] ), 'plan after midnight stays off the strip' );
}

day_ok( true === set_ooo( $maya, $today, $today, 'conference' ), 'out of office saves' );
$strip = viewer_day( $maya );
day_ok( ! empty( $strip['ooo'] ), 'out of office is on the strip' );

day_ok( 0.0 === minutes_percent( 0 ), 'midnight is the start of the track' );
day_ok( 50.0 === minutes_percent( 720 ), 'noon is halfway' );

$live = get_status( $maya );
day_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( $live ), 'get_status stays five keys' );
day_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

global $wpdb;
$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
day_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'DAY PHP FAILED' : 'DAY PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
