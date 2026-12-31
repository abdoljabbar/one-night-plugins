<?php
/**
 * Out of office on the week board stays off team() and get_status().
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
function week_ooo_ok( bool $ok, string $msg ): void {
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

week_ooo_ok( 7 === count( $days ), 'seven day keys' );
week_ooo_ok( in_array( $today, $days, true ), 'this week includes today' );
$first = new \DateTimeImmutable( $days[0] . ' 12:00:00', $tz );
week_ooo_ok( (int) get_option( 'start_of_week' ) === (int) $first->format( 'w' ), 'week starts on the site start_of_week' );

week_ooo_ok( true === set_status( $maya, 'around', 'desk' ), 'base status saves' );
$to = ( new \DateTimeImmutable( 'today', $tz ) )->modify( '+2 days' )->format( 'Y-m-d' );
week_ooo_ok( true === set_ooo( $maya, $today, $to, 'conference' ), 'out of office saves' );

$mine = array();
foreach ( team_week_ooo() as $row ) {
	if ( (int) $row['id'] === $maya ) {
		$mine = $row;
		break;
	}
}
week_ooo_ok( array() !== $mine, 'range overlapping this week is on the board' );
week_ooo_ok( $today === $mine['from'] && $to === $mine['to'] && 'conference' === $mine['note'], 'week board keeps the range' );
week_ooo_ok( ooo_covers_day( $mine, $today ), 'today is covered' );

$live = get_status( $maya );
week_ooo_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( $live ), 'get_status stays five keys' );
week_ooo_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

$end   = $days[ count( $days ) - 1 ];
$after = ( new \DateTimeImmutable( $end . ' 12:00:00', $tz ) )->modify( '+1 day' )->format( 'Y-m-d' );
$later = ( new \DateTimeImmutable( $end . ' 12:00:00', $tz ) )->modify( '+3 days' )->format( 'Y-m-d' );
week_ooo_ok( true === set_ooo( $maya, $after, $later, 'next stretch' ), 'later range saves' );
$skip = array();
foreach ( team_week_ooo() as $row ) {
	if ( (int) $row['id'] === $maya ) {
		$skip = $row;
		break;
	}
}
week_ooo_ok( array() === $skip, 'range after this week stays off the board' );

$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
week_ooo_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'WEEK OOO PHP FAILED' : 'WEEK OOO PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
