<?php
/**
 * Out of office stays inside _team_status_choice and off team() / get_status().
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
function ooo_ok( bool $ok, string $msg ): void {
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
$tz   = wp_timezone();
$from = ( new \DateTimeImmutable( 'today', $tz ) )->format( 'Y-m-d' );
$to   = ( new \DateTimeImmutable( 'tomorrow', $tz ) )->format( 'Y-m-d' );
global $wpdb;

ooo_ok( true === set_status( $maya, 'around', 'desk' ), 'base status saves' );
ooo_ok( true === set_ooo( $maya, $from, $to, 'long weekend' ), 'out of office saves' );
ooo_ok( true === is_ooo( $maya ), 'today is inside the range' );
$got = current_ooo( $maya );
ooo_ok( $from === $got['from'] && $to === $got['to'] && 'long weekend' === $got['note'], 'range reads back' );

$live = get_status( $maya );
ooo_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( $live ), 'get_status stays five keys' );
ooo_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

$bad = set_ooo( $maya, $to, $from, '' );
ooo_ok( is_wp_error( $bad ) && 400 === (int) $bad->get_error_data()['status'], 'inverted range is 400' );
$bad_day = set_ooo( $maya, 'nope', $to, '' );
ooo_ok( is_wp_error( $bad_day ) && 400 === (int) $bad_day->get_error_data()['status'], 'invalid day is 400' );

$far = ( new \DateTimeImmutable( 'today', $tz ) )->modify( '+400 days' )->format( 'Y-m-d' );
$too = set_ooo( $maya, $from, $far, '' );
ooo_ok( is_wp_error( $too ) && 400 === (int) $too->get_error_data()['status'], 'range over a year is 400' );
ooo_ok( true === is_ooo( $maya ), 'rejected range leaves the saved one' );

set_status( $maya, 'vacation', 'beach' );
ooo_ok( true === is_ooo( $maya ) && 'long weekend' === current_ooo( $maya )['note'], 'saving a status keeps out of office' );

$jabbar = (int) get_user_by( 'login', 'jabbar' )->ID;
wp_set_current_user( $jabbar );
mark_seen( $maya );
$html = users_column_content( '', 'team_status', $maya );
ooo_ok( false !== strpos( $html, 'class="ts-ooo-badge">' ), 'users column shows OOO while online' );
ooo_ok( false === strpos( $html, 'Offline' ), 'users column keeps stored status with OOO' );

delete_user_meta( $maya, META_SEEN );
$html_off = users_column_content( '', 'team_status', $maya );
ooo_ok( false !== strpos( $html_off, 'class="ts-ooo-badge">' ), 'users column shows OOO while offline' );
ooo_ok( false === strpos( $html_off, 'Offline' ), 'offline OOO still keeps the stored status' );

$ended              = read_choice( $maya );
$ended['ooo']['to'] = ( new \DateTimeImmutable( 'yesterday', $tz ) )->format( 'Y-m-d' );
update_user_meta( $maya, META_CHOICE, $ended );
ooo_ok( true === apply_due_ooo( $maya ), 'expired range is cleared' );
ooo_ok( array() === current_ooo( $maya ), 'expired range is gone' );

$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
ooo_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'OOO PHP FAILED' : 'OOO PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
