<?php
/**
 * First-run setup stays inside _team_status_choice and off team() / get_status().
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
function setup_ok( bool $ok, string $msg ): void {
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
global $wpdb;

$fresh = setup_state( $maya );
setup_ok( false === $fresh['hours'] && false === $fresh['status'] && false === $fresh['place'] && false === $fresh['done'], 'unset setup is incomplete' );

set_hours( $maya, 'UTC', '09:00', '17:00' );
$after_hours = setup_state( $maya );
setup_ok( true === $after_hours['hours'], 'hours step completes' );
setup_ok( false === $after_hours['done'], 'hours alone is not done' );

setup_ok( true === set_status( $maya, 'lunch', 'canteen' ), 'status saves' );
$after_status = setup_state( $maya );
setup_ok( true === $after_status['status'], 'status step completes' );
setup_ok( true === $after_status['hours'], 'saving a status keeps hours' );
setup_ok( false === $after_status['done'], 'two steps are not done' );

setup_ok( true === set_place( $maya, 'home' ), 'place saves' );
$after_place = setup_state( $maya );
setup_ok( true === $after_place['place'] && true === $after_place['done'], 'three steps mark setup done' );

$live = get_status( $maya );
setup_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( $live ), 'get_status stays five keys' );
setup_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

delete_user_meta( $maya, META_CHOICE );
set_setup( $maya, true );
$skipped = setup_state( $maya );
setup_ok( true === $skipped['done'], 'skip marks setup done' );
setup_ok( true === set_status( $maya, 'around', 'desk' ), 'status after skip saves' );
setup_ok( true === setup_state( $maya )['done'], 'saving a status keeps the skip' );

set_setup( $maya, false );
setup_ok( false === setup_state( $maya )['done'], 'clearing skip reopens setup' );

wp_set_current_user( $jabbar );
ob_start();
render_setup();
$html = (string) ob_get_clean();
setup_ok( false !== strpos( $html, 'id="team-status-setup"' ), 'setup strip renders' );
setup_ok( false !== strpos( $html, 'id="team-status-setup-status"' ), 'status step stays visible' );
setup_ok( false !== strpos( $html, 'id="team-status-setup-hours"' ), 'hours step stays visible' );
setup_ok( false !== strpos( $html, 'id="team-status-setup-place"' ), 'place step stays visible' );
setup_ok( false !== strpos( $html, 'id="team-status-setup-skip"' ), 'skip stays in the markup' );
setup_ok( false === strpos( $html, 'data-team-status' ), 'setup strip does not add locked status buttons' );

ob_start();
render_panel();
$panel = (string) ob_get_clean();
setup_ok( 6 === substr_count( $panel, 'data-team-status="' ), 'six locked status buttons' );
setup_ok( false !== strpos( $panel, 'id="team-status-save"' ), 'save control stays' );

$beat = apply_filters( 'heartbeat_received', array(), array( 'team_status' => array( 'ping' => 1 ) ), 'dashboard' );
setup_ok( isset( $beat['team_status']['setup'] ) && is_object( $beat['team_status']['setup'] ), 'heartbeat has setup object' );

delete_user_meta( $maya, META_SEEN );
delete_user_meta( $jabbar, META_SEEN );
$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
setup_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'SETUP PHP FAILED' : 'SETUP PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
