<?php
/**
 * On-call rotation stays off team() / get_status() and does not add locked buttons.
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
function duty_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['team_status_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );
delete_option( OPTION_DUTY );

$maya   = (int) get_user_by( 'login', 'maya' )->ID;
$jabbar = (int) get_user_by( 'login', 'jabbar' )->ID;
$sam    = (int) get_user_by( 'login', 'sam' )->ID;
$today  = site_day();
global $wpdb;

duty_ok( true === set_status( $maya, 'around', 'desk' ), 'base status saves' );
duty_ok( array() === duty_shifts(), 'no shifts to start' );
duty_ok( true === add_duty( $maya, $today, $today ), 'on-call saves' );
duty_ok( true === is_on_duty( $maya ), 'maya is on call today' );
duty_ok( 1 === count( duty_shifts() ), 'shift list includes the range' );

$ics = calendar_ics();
duty_ok( false !== strpos( $ics, 'BEGIN:VEVENT' ), 'on-call becomes an event' );
duty_ok( false !== strpos( $ics, 'duty-' . $maya . '-' . str_replace( '-', '', $today ) ), 'on-call has a stable uid' );
duty_ok( false !== stripos( $ics, 'On call' ), 'calendar names the on-call shift' );

$bad = add_duty( $maya, 'not-a-day', $today );
duty_ok( is_wp_error( $bad ) && 400 === (int) $bad->get_error_data()['status'], 'invalid day is 400' );
duty_ok( true === is_on_duty( $maya ), 'rejected day leaves the saved one' );

$overlap = add_duty( $maya, $today, $today );
duty_ok( true === $overlap, 'the same first day replaces the range' );
$prior = parse_day( $today )->modify( '-1 day' )->format( 'Y-m-d' );
$clash = add_duty( $maya, $prior, $today );
duty_ok( is_wp_error( $clash ) && 400 === (int) $clash->get_error_data()['status'], 'an overlapping shift is 400' );

$sub = add_duty( $sam, $today, $today );
duty_ok( is_wp_error( $sub ) && 400 === (int) $sub->get_error_data()['status'], 'subscriber is 400' );

$live = get_status( $maya );
duty_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( $live ), 'get_status stays five keys' );
duty_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

wp_set_current_user( $jabbar );
$maya_row = array();
foreach ( team() as $row ) {
	if ( $maya === (int) $row['id'] ) {
		$maya_row = $row;
		break;
	}
}
ob_start();
render_person_card( $maya_row );
$card = (string) ob_get_clean();
duty_ok( false !== strpos( $card, 'class="ts-duty-badge"' ), 'card has an on-call badge' );
duty_ok( false === strpos( $card, 'data-team-status' ), 'card does not add locked status buttons' );

$users = users_column_content( '', 'team_status', $maya );
duty_ok( false !== strpos( $users, 'class="ts-duty-badge">' ), 'users column shows on-call without replacing the status' );

ob_start();
render_duty( 'team-status-hub-duty', 'team-status-hub-duty-user', 'team-status-hub-duty-from', 'team-status-hub-duty-to', 'team-status-hub-duty-add' );
$hub_html = (string) ob_get_clean();
duty_ok( false !== strpos( $hub_html, 'id="team-status-hub-duty"' ), 'hub on-call strip renders' );
duty_ok( false !== strpos( $hub_html, 'data-team-user="' . (string) $maya . '"' ), 'hub lists the on-call chip' );
duty_ok( false === strpos( $hub_html, 'data-team-status' ), 'on-call strip does not add locked status buttons' );

ob_start();
render_week_board( 'team-status-hub-week' );
$week_html = (string) ob_get_clean();
duty_ok( false !== strpos( $week_html, 'is-duty' ), 'week board marks on-call' );
duty_ok( false !== strpos( $week_html, 'class="ts-week-duty"' ), 'week board has an on-call badge' );

ob_start();
render_month_board( 'team-status-hub-month' );
$month_html = (string) ob_get_clean();
duty_ok( false !== strpos( $month_html, 'is-duty' ), 'month board marks on-call' );

ob_start();
render_duty( 'team-status-page-duty', 'team-status-page-duty-user', 'team-status-page-duty-from', 'team-status-page-duty-to', 'team-status-page-duty-add' );
$page_html = (string) ob_get_clean();
duty_ok( false !== strpos( $page_html, 'id="team-status-page-duty"' ), 'team page on-call strip uses a distinct id' );

duty_ok( true === remove_duty( $maya, $today ), 'on-call clears' );
duty_ok( false === is_on_duty( $maya ), 'cleared on-call is gone' );

$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
duty_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );
delete_option( OPTION_DUTY );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'DUTY PHP FAILED' : 'DUTY PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
