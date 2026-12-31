<?php
/**
 * Today briefing stays off team() and get_status().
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
function today_ok( bool $ok, string $msg ): void {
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
$tz     = wp_timezone();
$today  = ( new \DateTimeImmutable( 'today', $tz ) )->format( 'Y-m-d' );
$days   = week_day_keys();
global $wpdb;

today_ok( true === set_status( $maya, 'around', 'desk' ), 'base status saves' );
$to = ( new \DateTimeImmutable( 'today', $tz ) )->modify( '+1 day' )->format( 'Y-m-d' );
today_ok( true === set_ooo( $maya, $today, $to, 'conference', $jabbar ), 'out of office saves' );

$slot = ( new \DateTimeImmutable( $today . ' 23:50:00', $tz ) )->getTimestamp();
if ( $slot <= time() ) {
	$slot = time() + 120;
}
today_ok( true === set_plan( $maya, 'lunch', 'Canteen', $slot, 30 ), 'future plan saves' );

$brief = team_today();
today_ok( isset( $brief['online'], $brief['ooo'], $brief['plans'] ), 'today has the three buckets' );

$ooo_hit = false;
foreach ( $brief['ooo'] as $row ) {
	if ( (string) $maya === (string) $row['id'] && (string) $jabbar === (string) $row['cover'] ) {
		$ooo_hit = true;
	}
}
today_ok( $ooo_hit, 'today lists the out of office cover' );

$plan_day = wp_date( 'Y-m-d', $slot );
$plan_hit = false;
foreach ( $brief['plans'] as $row ) {
	if ( (string) $maya === (string) $row['id'] && 'lunch' === $row['key'] ) {
		$plan_hit = true;
	}
}
if ( $today === $plan_day ) {
	today_ok( $plan_hit, 'today lists the scheduled status' );
} else {
	today_ok( ! $plan_hit, 'plan after midnight stays off today' );
}

$live = get_status( $maya );
today_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( $live ), 'get_status stays five keys' );
today_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

$end   = $days[ count( $days ) - 1 ];
$after = ( new \DateTimeImmutable( $end . ' 12:00:00', $tz ) )->modify( '+1 day' )->getTimestamp();
today_ok( true === set_plan( $maya, 'call', 'next stretch', $after, 30 ), 'later plan saves' );
$skip = false;
foreach ( team_today()['plans'] as $row ) {
	if ( (string) $maya === (string) $row['id'] ) {
		$skip = true;
	}
}
today_ok( false === $skip, 'plan after this week stays off today' );

$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
today_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'TODAY PHP FAILED' : 'TODAY PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
