<?php
/**
 * OOO cover stays inside _team_status_choice and off team() / get_status().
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
function cover_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['team_status_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$maya   = (int) get_user_by( 'login', 'maya' )->ID;
$jabbar = (int) get_user_by( 'login', 'jabbar' )->ID;
$sam    = (int) get_user_by( 'login', 'sam' )->ID;
$tz     = wp_timezone();
$from   = ( new \DateTimeImmutable( 'today', $tz ) )->format( 'Y-m-d' );
$to     = ( new \DateTimeImmutable( 'tomorrow', $tz ) )->format( 'Y-m-d' );
global $wpdb;

wp_set_current_user( $jabbar );
cover_ok( true === set_status( $maya, 'around', 'desk' ), 'base status saves' );
cover_ok( true === set_ooo( $maya, $from, $to, 'conference', $jabbar ), 'cover saves' );
$got = current_ooo( $maya );
cover_ok( (string) $jabbar === $got['cover'], 'cover id is stored' );
cover_ok( true === is_ooo( $maya ), 'today is still inside the range' );

$live = get_status( $maya );
cover_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( $live ), 'get_status stays five keys' );
cover_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

$own = set_ooo( $maya, $from, $to, 'conference', $maya );
cover_ok( is_wp_error( $own ) && 400 === (int) $own->get_error_data()['status'], 'self cover is 400' );
$sub = set_ooo( $maya, $from, $to, 'conference', $sam );
cover_ok( is_wp_error( $sub ) && 400 === (int) $sub->get_error_data()['status'], 'subscriber cover is 400' );
cover_ok( current_ooo( $maya )['cover'] === (string) $jabbar, 'rejected cover leaves the saved one' );

set_status( $maya, 'vacation', 'beach' );
cover_ok( current_ooo( $maya )['cover'] === (string) $jabbar, 'saving a status keeps the cover' );

$html = users_column_content( '', 'team_status', $maya );
cover_ok( false !== strpos( $html, 'class="ts-user-cover">' ), 'users column shows covered by' );
cover_ok( false !== strpos( $html, 'Covered by' ), 'users column names the cover' );

$html_cover = users_column_content( '', 'team_status', $jabbar );
cover_ok( false !== strpos( $html_cover, 'Covering' ), 'coverer users column shows covering' );

$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
cover_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'COVER PHP FAILED' : 'COVER PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
