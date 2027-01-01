<?php
/**
 * Who's-in-this-week stays off team() / get_status() and does not add locked buttons.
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
function avail_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['team_status_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

/**
 * First Y-m-d on the current week board with this PHP weekday.
 *
 * @param int $weekday 0–6.
 */
function avail_weekday( int $weekday ): string {
	$tz = wp_timezone();
	foreach ( week_day_keys() as $day ) {
		$when = \DateTimeImmutable::createFromFormat( 'Y-m-d H:i:s', $day . ' 12:00:00', $tz );
		if ( $when && $weekday === (int) $when->format( 'w' ) ) {
			return $day;
		}
	}
	return '';
}

/**
 * @param array<int, array<string, mixed>> $rows team_avail() rows.
 * @param int                              $id   User ID.
 * @param string                           $day  Y-m-d.
 * @return array<string, mixed>
 */
function avail_cell( array $rows, int $id, string $day ): array {
	foreach ( $rows as $listed ) {
		if ( $id !== (int) $listed['id'] ) {
			continue;
		}
		foreach ( $listed['days'] as $cell ) {
			if ( $day === (string) $cell['day'] ) {
				return $cell;
			}
		}
	}
	return array();
}

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );
delete_option( OPTION_HOLIDAYS );
delete_option( OPTION_DUTY );

$maya   = (int) get_user_by( 'login', 'maya' )->ID;
$jabbar = (int) get_user_by( 'login', 'jabbar' )->ID;
$sat    = avail_weekday( 6 );
$tue    = avail_weekday( 2 );
$wed    = avail_weekday( 3 );
$today  = site_day();
global $wpdb;

avail_ok( true === set_status( $maya, 'around', 'desk' ), 'base status saves' );
set_hours( $maya, '', '09:00', '17:00' );
set_week_days(
	$maya,
	array(
		'6' => 'off',
	)
);
avail_ok( true === set_ooo( $maya, $tue, $tue, 'Clinic' ), 'out of office saves' );
avail_ok( true === add_holiday( $wed ), 'holiday saves' );
avail_ok( true === add_duty( $maya, $today, $today ), 'on-call saves' );

$grid = team_avail();
$work = avail_cell( $grid, $maya, avail_weekday( 1 ) );
$off  = avail_cell( $grid, $maya, $sat );
$away = avail_cell( $grid, $maya, $tue );
$hol  = avail_cell( $grid, $maya, $wed );
$now  = avail_cell( $grid, $maya, $today );

avail_ok( 'work' === $work['kind'] && '09:00–17:00' === $work['label'], 'working hours land on the grid' );
avail_ok( 'off' === $off['kind'], 'a day off stays off the grid' );
avail_ok( 'ooo' === $away['kind'], 'out of office lands on the grid' );
avail_ok( 'holiday' === $hol['kind'], 'a holiday lands on the grid' );
avail_ok( true === $now['duty'], 'on-call marks today' );

$live = get_status( $maya );
avail_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( $live ), 'get_status stays five keys' );
avail_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

wp_set_current_user( $jabbar );
ob_start();
render_avail( 'team-status-hub-avail' );
$hub_html = (string) ob_get_clean();
avail_ok( false !== strpos( $hub_html, 'id="team-status-hub-avail"' ), 'hub availability board renders' );
avail_ok( false !== strpos( $hub_html, 'data-team-user="' . (string) $maya . '"' ), 'hub lists maya on the grid' );
avail_ok( false !== strpos( $hub_html, 'is-off' ), 'hub marks a day off' );
avail_ok( false === strpos( $hub_html, 'data-team-status' ), 'availability board does not add locked status buttons' );

ob_start();
render_avail( 'team-status-page-avail' );
$page_html = (string) ob_get_clean();
avail_ok( false !== strpos( $page_html, 'id="team-status-page-avail"' ), 'team page availability board uses a distinct id' );

$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
avail_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );
delete_option( OPTION_HOLIDAYS );
delete_option( OPTION_DUTY );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'AVAIL PHP FAILED' : 'AVAIL PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
