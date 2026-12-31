<?php
/**
 * Coming up stays off team() and get_status().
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
function upcoming_ok( bool $ok, string $msg ): void {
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
$tz   = wp_timezone();
$days = week_day_keys();
global $wpdb;

upcoming_ok( true === set_status( $maya, 'around', 'desk' ), 'base status saves' );

$slot = time() + 3600;
$day  = wp_date( 'Y-m-d', $slot );
if ( ! in_array( $day, $days, true ) ) {
	$slot = ( new \DateTimeImmutable( $days[ count( $days ) - 1 ] . ' 23:50:00', $tz ) )->getTimestamp();
	if ( $slot <= time() ) {
		$slot = time() + 120;
	}
}
upcoming_ok( true === set_plan( $maya, 'lunch', 'Canteen', $slot, 30 ), 'future plan saves' );

$hit = false;
foreach ( team_upcoming() as $row ) {
	if ( $maya === (int) $row['id'] && 'lunch' === $row['key'] ) {
		$hit = true;
	}
}
upcoming_ok( $hit, 'this week plan is on coming up' );

$live = get_status( $maya );
upcoming_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( $live ), 'get_status stays five keys' );
upcoming_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

$end   = $days[ count( $days ) - 1 ];
$after = ( new \DateTimeImmutable( $end . ' 12:00:00', $tz ) )->modify( '+1 day' )->getTimestamp();
upcoming_ok( true === set_plan( $maya, 'call', 'next stretch', $after, 30 ), 'later plan saves' );
$skip = false;
foreach ( team_upcoming() as $row ) {
	if ( $maya === (int) $row['id'] ) {
		$skip = true;
	}
}
upcoming_ok( false === $skip, 'plan after this week stays off coming up' );

$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
upcoming_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'UPCOMING PHP FAILED' : 'UPCOMING PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
