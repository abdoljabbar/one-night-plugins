<?php
/**
 * Timezone and working hours stay inside _team_status_choice.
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
function hours_ok( bool $ok, string $msg ): void {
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

set_status( $maya, 'around' );
$site_clock = ( new \DateTimeImmutable( 'now', wp_timezone() ) )->format( 'H:i' );
hours_ok( person_clock( $maya ) === $site_clock, 'default clock uses the site timezone' );

set_hours( $maya, 'Asia/Tehran', '', '' );
$tehran = ( new \DateTimeImmutable( 'now', new \DateTimeZone( 'Asia/Tehran' ) ) )->format( 'H:i' );
hours_ok( person_clock( $maya ) === $tehran, 'Asia/Tehran clock' );
hours_ok( 'Asia/Tehran' === person_timezone_name( $maya ), 'timezone name stored' );

set_hours( $maya, 'Not/AZone', '', '' );
hours_ok( 'Not/AZone' !== person_timezone_name( $maya ) && 'Asia/Tehran' !== person_timezone_name( $maya ), 'invalid timezone falls back' );

set_hours( $maya, 'UTC', '00:00', '00:00' );
hours_ok( false === person_off_hours( $maya ), 'identical from/to is not off hours' );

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
hours_ok( true === person_off_hours( $maya ), 'a window three hours ahead is off hours' );

set_status( $maya, 'shipping', 'v1' );
hours_ok( 'UTC' === person_timezone_name( $maya ), 'saving a status keeps the timezone' );

$got = get_status( $maya );
hours_ok( 5 === count( $got ) && 'shipping' === $got['key'], 'get_status shape unchanged' );
hours_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
hours_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'HOURS PHP FAILED' : 'HOURS PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
