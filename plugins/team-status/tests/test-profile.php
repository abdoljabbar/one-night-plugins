<?php
/**
 * Profile presence stays off team() / get_status() and does not add locked buttons.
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
function profile_ok( bool $ok, string $msg ): void {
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
$today  = ( new \DateTimeImmutable( 'today', $tz ) )->format( 'Y-m-d' );
global $wpdb;

profile_ok( true === set_status( $maya, 'lunch', 'Canteen' ), 'base status saves' );
set_hours( $maya, '', '09:00', '17:00' );
profile_ok( true === set_ooo( $maya, $today, $today, 'conference' ), 'out of office saves' );

wp_set_current_user( $jabbar );
ob_start();
render_profile_status( get_userdata( $maya ) );
$html = (string) ob_get_clean();
profile_ok( false !== strpos( $html, 'id="team-status-profile"' ), 'editor sees a profile card' );
profile_ok( false !== strpos( $html, 'Lunch' ), 'profile card shows the stored status' );
profile_ok( false !== strpos( $html, '09:00' ), 'profile card shows working hours' );
profile_ok( false !== strpos( $html, 'class="ts-profile-ooo"' ), 'profile card shows out of office' );
profile_ok( false === strpos( $html, 'data-team-status' ), 'profile card does not add locked status buttons' );

wp_set_current_user( $sam );
ob_start();
render_profile_status( get_userdata( $maya ) );
$hidden = (string) ob_get_clean();
profile_ok( '' === $hidden, 'subscriber sees no profile card' );

wp_set_current_user( $jabbar );
ob_start();
render_profile_status( get_userdata( $sam ) );
$skip = (string) ob_get_clean();
profile_ok( '' === $skip, 'non-teammate profile stays empty' );

$live = get_status( $maya );
profile_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( $live ), 'get_status stays five keys' );
profile_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
profile_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'PROFILE PHP FAILED' : 'PROFILE PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
