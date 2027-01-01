<?php
/**
 * Month board stays off team() / get_status() and does not add locked buttons.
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
function month_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['team_status_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

/**
 * @param array $rows team_month_ooo() rows.
 * @param int   $id   User ID.
 */
function month_has( array $rows, int $id ): bool {
	foreach ( $rows as $row ) {
		if ( $id === (int) $row['id'] ) {
			return true;
		}
	}
	return false;
}

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$maya   = (int) get_user_by( 'login', 'maya' )->ID;
$jabbar = (int) get_user_by( 'login', 'jabbar' )->ID;
$tz     = wp_timezone();
$from   = ( new \DateTimeImmutable( 'today', $tz ) )->format( 'Y-m-d' );
$to     = ( new \DateTimeImmutable( 'today', $tz ) )->modify( '+3 days' )->format( 'Y-m-d' );
global $wpdb;

month_ok( true === set_status( $maya, 'around', 'desk' ), 'base status saves' );
month_ok( true === set_ooo( $maya, $from, $to, 'conference' ), 'out of office saves' );
month_ok( true === month_has( team_month_ooo(), $maya ), 'month list includes maya' );
month_ok( count( month_day_keys() ) === (int) wp_date( 't' ), 'month has every calendar day' );

$in_month = 0;
foreach ( month_grid_cells() as $cell ) {
	if ( ! empty( $cell['in'] ) ) {
		++$in_month;
	}
}
month_ok( count( month_day_keys() ) === $in_month, 'grid keeps in-month days' );
month_ok( 0 === count( month_grid_cells() ) % 7, 'grid fills whole weeks' );

wp_set_current_user( $jabbar );
ob_start();
render_month_board( 'team-status-hub-month' );
$html = (string) ob_get_clean();
month_ok( false !== strpos( $html, 'id="team-status-hub-month"' ), 'hub month board renders' );
month_ok( false !== strpos( $html, 'class="ts-month-ooo"' ), 'month ooo rows render' );
month_ok( false !== strpos( $html, 'data-ts-day="' . $from . '"' ), 'today is on the month board' );
month_ok( false === strpos( $html, 'data-team-status' ), 'month board does not add locked status buttons' );

$live = get_status( $maya );
month_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( $live ), 'get_status stays five keys' );
month_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

delete_user_meta( $maya, META_SEEN );
$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
month_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'MONTH PHP FAILED' : 'MONTH PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
