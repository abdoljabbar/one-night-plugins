<?php
/**
 * Shared hours this week stay off team() / get_status() and do not add locked buttons.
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
function meet_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['team_status_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

/**
 * @param array<int, array<string, mixed>> $rows team_week_overlap() rows.
 * @param string                           $day  Y-m-d.
 * @return array<string, mixed>
 */
function meet_row_for( array $rows, string $day ): array {
	foreach ( $rows as $row ) {
		if ( isset( $row['day'] ) && $day === (string) $row['day'] ) {
			return $row;
		}
	}
	return array();
}

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );
delete_option( OPTION_HOLIDAYS );

$maya   = (int) get_user_by( 'login', 'maya' )->ID;
$jabbar = (int) get_user_by( 'login', 'jabbar' )->ID;
$leo    = (int) get_user_by( 'login', 'leo' )->ID;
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

meet_ok( true === set_status( $maya, 'around', 'desk' ), 'maya status saves' );
meet_ok( true === set_status( $jabbar, 'around', 'desk' ), 'jabbar status saves' );
meet_ok( 7 === count( team_week_overlap() ), 'the week board has seven days' );

set_hours( $maya, '', '09:00', '17:00' );
set_hours( $jabbar, '', '12:00', '20:00' );
$today_row = meet_row_for( team_week_overlap(), $today );
meet_ok( '12:00' === $today_row['from'] && '17:00' === $today_row['to'], 'today still shares the middle' );

$picked_row = meet_row_for( team_week_overlap(), $picked );
meet_ok( '12:00' === $picked_row['from'] && '17:00' === $picked_row['to'], 'another weekday inherits the same window' );

meet_ok( true === add_holiday( $picked ), 'holiday saves' );
$picked_row = meet_row_for( team_week_overlap(), $picked );
meet_ok( '' === $picked_row['from'], 'a holiday pauses that day’s shared hours' );
$today_row = meet_row_for( team_week_overlap(), $today );
meet_ok( '12:00' === $today_row['from'] && '17:00' === $today_row['to'], 'a holiday does not clear the other days' );
meet_ok( true === remove_holiday( $picked ), 'holiday clears' );

$stamp = ( new \DateTimeImmutable( $picked . ' 12:00:00', wp_timezone() ) )->getTimestamp();
$w     = (int) wp_date( 'w', $stamp );
set_week_days( $maya, array( (string) $w => 'off' ) );
$picked_row = meet_row_for( team_week_overlap(), $picked );
meet_ok( '' === $picked_row['from'], 'a day off pauses that day’s shared hours' );
set_week_days( $maya, array() );

set_hours( $leo, '', '08:00', '09:00' );
meet_ok( true === set_ooo( $leo, $picked, $picked, 'conference' ), 'leo out of office saves' );
$picked_row = meet_row_for( team_week_overlap(), $picked );
meet_ok( '12:00' === $picked_row['from'] && '17:00' === $picked_row['to'], 'out of office that day does not shrink the rest' );

$live = get_status( $maya );
meet_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( $live ), 'get_status stays five keys' );
meet_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

wp_set_current_user( $jabbar );
ob_start();
render_meet( 'team-status-hub-meet' );
$hub_html = (string) ob_get_clean();
meet_ok( false !== strpos( $hub_html, 'id="team-status-hub-meet"' ), 'hub meet strip renders' );
meet_ok( false !== strpos( $hub_html, 'class="ts-meet-day"' ), 'hub meet has day columns' );
meet_ok( false !== strpos( $hub_html, '12:00' ), 'hub meet shows the shared span' );
meet_ok( false === strpos( $hub_html, 'data-team-status' ), 'meet strip does not add locked status buttons' );

ob_start();
render_meet( 'team-status-page-meet' );
$page_html = (string) ob_get_clean();
meet_ok( false !== strpos( $page_html, 'id="team-status-page-meet"' ), 'team page meet strip uses a distinct id' );

$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
meet_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );
delete_option( OPTION_HOLIDAYS );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'MEET PHP FAILED' : 'MEET PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
