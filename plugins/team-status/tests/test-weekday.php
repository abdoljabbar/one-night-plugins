<?php
/**
 * Per-weekday hours stay inside _team_status_choice and off team() / get_status().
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
function weekday_ok( bool $ok, string $msg ): void {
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
function weekday_key( int $weekday ): string {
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
 * @param array  $rows team_week_hours() rows.
 * @param int    $id   User ID.
 * @param string $day  Y-m-d.
 */
function weekday_row( array $rows, int $id, string $day ): array {
	foreach ( $rows as $row ) {
		if ( $id === (int) $row['id'] && $day === (string) $row['day'] ) {
			return $row;
		}
	}
	return array();
}

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$maya = (int) get_user_by( 'login', 'maya' )->ID;
global $wpdb;

weekday_ok( true === set_status( $maya, 'around', 'desk' ), 'base status saves' );
set_hours( $maya, '', '09:00', '17:00' );
$tue = person_hours_window( $maya, 2 );
weekday_ok( $tue['has'] && '09:00' === $tue['from'], 'unset weekdays inherit the default window' );

set_week_days(
	$maya,
	array(
		'6' => 'off',
		'1' => array(
			'from' => '10:00',
			'to'   => '18:00',
		),
	)
);

$sat = person_hours_window( $maya, 6 );
$mon = person_hours_window( $maya, 1 );
$wed = person_hours_window( $maya, 3 );
weekday_ok( true === $sat['off_all_day'], 'saturday is a day off' );
weekday_ok( $mon['has'] && '10:00' === $mon['from'] && '18:00' === $mon['to'], 'monday uses its own window' );
weekday_ok( $wed['has'] && '09:00' === $wed['from'], 'other days still inherit' );

$sat_key = weekday_key( 6 );
$mon_key = weekday_key( 1 );
$listed  = team_week_hours();
weekday_ok( '' !== $sat_key && array() === weekday_row( $listed, $maya, $sat_key ), 'saturday off stays off the week board' );
$mon_row = weekday_row( $listed, $maya, $mon_key );
weekday_ok( '' !== $mon_key && isset( $mon_row['from'] ) && '10:00' === $mon_row['from'], 'monday hours land on the week board' );

weekday_ok( true === set_status( $maya, 'lunch', 'canteen' ), 'lunch saves' );
$sat = person_hours_window( $maya, 6 );
weekday_ok( true === $sat['off_all_day'], 'saving a status keeps weekday hours' );

$live = get_status( $maya );
weekday_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( $live ), 'get_status stays five keys' );
weekday_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

ob_start();
render_week_board( 'team-status-hub-week' );
$html = (string) ob_get_clean();
weekday_ok( false !== strpos( $html, 'id="team-status-hub-week"' ), 'hub week board still renders' );
weekday_ok( false === strpos( $html, 'data-team-status' ), 'week hours do not add locked status buttons' );

set_week_days( $maya, array() );
$sat = person_hours_window( $maya, 6 );
weekday_ok( $sat['has'] && '09:00' === $sat['from'], 'clearing weekdays restores the default window' );

$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
weekday_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'WEEKDAY PHP FAILED' : 'WEEKDAY PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
