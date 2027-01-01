<?php
/**
 * Team holidays stay off team() / get_status() and do not add locked buttons.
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
function holiday_ok( bool $ok, string $msg ): void {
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

$maya   = (int) get_user_by( 'login', 'maya' )->ID;
$jabbar = (int) get_user_by( 'login', 'jabbar' )->ID;
$days   = week_day_keys();
$today  = site_day();
$picked = $today;
foreach ( $days as $day ) {
	if ( $today !== $day ) {
		$picked = $day;
		break;
	}
}
global $wpdb;

holiday_ok( true === set_status( $maya, 'around', 'desk' ), 'base status saves' );
holiday_ok( array() === holidays(), 'no holidays to start' );
holiday_ok( true === add_holiday( $picked ), 'holiday saves' );
holiday_ok( true === is_holiday( $picked ), 'holiday reads back' );
holiday_ok( in_array( $picked, holidays(), true ), 'holiday list includes the day' );

$ics = calendar_ics();
holiday_ok( false !== strpos( $ics, 'BEGIN:VEVENT' ), 'holiday becomes a calendar event' );
holiday_ok( false !== strpos( $ics, 'holiday-' . str_replace( '-', '', $picked ) ), 'holiday has a stable uid' );
holiday_ok( false !== strpos( $ics, 'Team holiday' ), 'calendar names the holiday' );

$bad = add_holiday( 'not-a-day' );
holiday_ok( is_wp_error( $bad ) && 400 === (int) $bad->get_error_data()['status'], 'invalid day is 400' );
holiday_ok( true === is_holiday( $picked ), 'rejected day leaves the saved one' );

holiday_ok( true === add_holiday( $today ), 'today can be a holiday' );
set_hours( $maya, '', '09:00', '17:00' );
set_hours( $jabbar, '', '12:00', '20:00' );
holiday_ok( array() === team_overlap()['people'], 'a holiday pauses shared hours' );
holiday_ok( true === remove_holiday( $today ), 'today holiday clears' );

$live = get_status( $maya );
holiday_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( $live ), 'get_status stays five keys' );
holiday_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

wp_set_current_user( $jabbar );
ob_start();
render_holidays( 'team-status-hub-holidays', 'team-status-hub-holiday-day', 'team-status-hub-holiday-add' );
$hub_html = (string) ob_get_clean();
holiday_ok( false !== strpos( $hub_html, 'id="team-status-hub-holidays"' ), 'hub holidays strip renders' );
holiday_ok( false !== strpos( $hub_html, 'data-ts-day="' . $picked . '"' ), 'hub lists the holiday chip' );
holiday_ok( false === strpos( $hub_html, 'data-team-status' ), 'holidays strip does not add locked status buttons' );

ob_start();
render_week_board( 'team-status-hub-week' );
$week_html = (string) ob_get_clean();
holiday_ok( false !== strpos( $week_html, 'is-holiday' ), 'week board marks the holiday' );
holiday_ok( false !== strpos( $week_html, 'class="ts-week-holiday"' ), 'week board has a holiday badge' );

ob_start();
render_month_board( 'team-status-hub-month' );
$month_html = (string) ob_get_clean();
holiday_ok( false !== strpos( $month_html, 'is-holiday' ), 'month board marks the holiday' );

ob_start();
render_holidays( 'team-status-page-holidays', 'team-status-page-holiday-day', 'team-status-page-holiday-add' );
$page_html = (string) ob_get_clean();
holiday_ok( false !== strpos( $page_html, 'id="team-status-page-holidays"' ), 'team page holidays strip uses a distinct id' );

holiday_ok( true === remove_holiday( $picked ), 'holiday clears' );
holiday_ok( false === is_holiday( $picked ), 'cleared holiday is gone' );

$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
holiday_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );
delete_option( OPTION_HOLIDAYS );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'HOLIDAY PHP FAILED' : 'HOLIDAY PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
