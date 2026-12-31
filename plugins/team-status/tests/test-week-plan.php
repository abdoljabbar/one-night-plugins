<?php
/**
 * Scheduled statuses on the week board stay off team() and get_status().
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
function week_plan_ok( bool $ok, string $msg ): void {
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
$tz    = wp_timezone();
$today = ( new \DateTimeImmutable( 'today', $tz ) )->format( 'Y-m-d' );
$days  = week_day_keys();
global $wpdb;

week_plan_ok( 7 === count( $days ), 'seven day keys' );
week_plan_ok( in_array( $today, $days, true ), 'this week includes today' );

week_plan_ok( true === set_status( $maya, 'around', 'desk' ), 'base status saves' );
$slot = ( new \DateTimeImmutable( $today . ' 23:50:00', $tz ) )->getTimestamp();
if ( $slot <= time() ) {
	$slot = time() + 120;
}
week_plan_ok( true === set_plan( $maya, 'lunch', 'Canteen', $slot, 30 ), 'future plan saves' );

$mine = array();
foreach ( team_week_plans() as $row ) {
	if ( (int) $row['id'] === $maya ) {
		$mine = $row;
		break;
	}
}
$day = wp_date( 'Y-m-d', $slot );
if ( in_array( $day, $days, true ) ) {
	week_plan_ok( array() !== $mine, 'plan this week is on the board' );
	week_plan_ok( 'lunch' === $mine['key'] && 'Canteen' === $mine['note'] && $slot === (int) $mine['at'], 'week board keeps the plan' );
} else {
	week_plan_ok( array() === $mine, 'plan after midnight still maps off this week' );
}

$live = get_status( $maya );
week_plan_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( $live ), 'get_status stays five keys' );
week_plan_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

$end   = $days[ count( $days ) - 1 ];
$after = ( new \DateTimeImmutable( $end . ' 12:00:00', $tz ) )->modify( '+1 day' )->getTimestamp();
week_plan_ok( true === set_plan( $maya, 'call', 'next stretch', $after, 30 ), 'later plan saves' );
$skip = array();
foreach ( team_week_plans() as $row ) {
	if ( (int) $row['id'] === $maya ) {
		$skip = $row;
		break;
	}
}
week_plan_ok( array() === $skip, 'plan after this week stays off the board' );

$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
week_plan_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'WEEK PLAN PHP FAILED' : 'WEEK PLAN PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
