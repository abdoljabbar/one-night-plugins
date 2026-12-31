<?php
/**
 * Playground week seeds stay inside choice meta and off team() / get_status().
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
function week_demo_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['team_status_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$jabbar = (int) get_user_by( 'login', 'jabbar' )->ID;
$maya   = (int) get_user_by( 'login', 'maya' )->ID;
$leo    = (int) get_user_by( 'login', 'leo' )->ID;
$tz     = wp_timezone();
$today  = ( new \DateTimeImmutable( 'today', $tz ) )->format( 'Y-m-d' );
global $wpdb;

week_demo_ok( true === set_status( $jabbar, 'shipping', 'v1 tonight' ), 'lead status saves' );
week_demo_ok( true === set_status( $maya, 'deepwork', 'editor' ), 'maya status saves' );
week_demo_ok( true === set_status( $leo, 'lunch', 'cafe' ), 'leo status saves' );
seed_demo_week( $jabbar, $maya, $leo );

$past = array();
foreach ( week_day_keys() as $day ) {
	if ( $day < $today ) {
		$past[] = $day;
	}
}

$days_with = array();
foreach ( team_week() as $event ) {
	$day               = wp_date( 'Y-m-d', (int) $event['at'] );
	$days_with[ $day ] = true;
}

if ( $past ) {
	week_demo_ok( count( $days_with ) >= 2, 'events span more than one day' );
	foreach ( $past as $day ) {
		week_demo_ok( isset( $days_with[ $day ] ), 'past day ' . $day . ' has activity' );
	}
} else {
	week_demo_ok( true, 'no past days this week to seed' );
}

$live = get_status( $maya );
week_demo_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( $live ), 'get_status stays five keys' );
week_demo_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
week_demo_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'WEEK DEMO PHP FAILED' : 'WEEK DEMO PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
