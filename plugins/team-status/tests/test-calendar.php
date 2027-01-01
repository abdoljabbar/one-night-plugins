<?php
/**
 * Team calendar stays off team() / get_status() and does not add locked buttons.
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
function calendar_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['team_status_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );
delete_option( OPTION_HOLIDAYS );
delete_option( OPTION_DUTY );

$maya   = (int) get_user_by( 'login', 'maya' )->ID;
$jabbar = (int) get_user_by( 'login', 'jabbar' )->ID;
global $wpdb;

calendar_ok( true === set_status( $maya, 'around', 'desk' ), 'base status saves' );
$empty = calendar_ics();
calendar_ok( false !== strpos( $empty, 'BEGIN:VCALENDAR' ), 'empty calendar is still iCalendar' );
calendar_ok( false === strpos( $empty, 'BEGIN:VEVENT' ), 'no events stay off the empty calendar' );

$today = ( new \DateTimeImmutable( 'today', wp_timezone() ) )->format( 'Y-m-d' );
$until = ( new \DateTimeImmutable( '+2 days', wp_timezone() ) )->format( 'Y-m-d' );
calendar_ok( true === set_ooo( $maya, $today, $until, 'Off-site', $jabbar ), 'out of office saves' );
$ics = calendar_ics();
calendar_ok( false !== strpos( $ics, 'BEGIN:VEVENT' ), 'out of office becomes an event' );
calendar_ok( false !== strpos( $ics, 'VALUE=DATE:' ), 'out of office is an all-day event' );
calendar_ok( false !== strpos( $ics, 'Maya' ), 'calendar names the teammate' );
calendar_ok( false !== strpos( $ics, 'ooo-' . $maya . '-' ), 'out of office has a stable uid' );
calendar_ok( false !== stripos( $ics, 'jabbar' ), 'cover name is in the description' );

$slot = time() + ( 4 * HOUR_IN_SECONDS );
calendar_ok( true === set_plan( $maya, 'lunch', 'Canteen', $slot, 30 ), 'future plan saves' );
$ics = calendar_ics();
calendar_ok( false !== strpos( $ics, 'DTSTART:' ), 'scheduled status is a timed event' );
calendar_ok( false !== strpos( $ics, 'plan-' . $maya . '-' . $slot ), 'scheduled status has a stable uid' );
calendar_ok( false !== strpos( $ics, 'Lunch' ) || false !== strpos( $ics, 'Canteen' ), 'scheduled status keeps its label or note' );

$live = get_status( $maya );
calendar_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( $live ), 'get_status stays five keys' );
calendar_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

wp_set_current_user( $jabbar );
ob_start();
render_calendar_button( 'team-status-hub-ics' );
$html = (string) ob_get_clean();
calendar_ok( false !== strpos( $html, 'id="team-status-hub-ics"' ), 'hub calendar button renders' );
calendar_ok( false === strpos( $html, 'data-team-status' ), 'calendar button does not add locked status buttons' );

ob_start();
render_calendar_button( 'team-status-ics' );
$page_html = (string) ob_get_clean();
calendar_ok( false !== strpos( $page_html, 'id="team-status-ics"' ), 'team page calendar button uses a distinct id' );

$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
calendar_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );
delete_option( OPTION_HOLIDAYS );
delete_option( OPTION_DUTY );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'CALENDAR PHP FAILED' : 'CALENDAR PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
