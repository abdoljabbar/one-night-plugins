<?php
/**
 * Scenes stay off statuses() / team() / get_status() and do not add locked buttons.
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
function scene_ok( bool $ok, string $msg ): void {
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

scene_ok( 6 === count( statuses() ), 'locked catalogue stays six' );
scene_ok( ! isset( statuses()['deep'] ), 'scene keys stay off the locked six' );
scene_ok( isset( scenes()['deep'] ), 'deep scene is in the catalogue' );

scene_ok( true === apply_scene( $maya, 'deep' ), 'deep scene saves' );
$live = get_status( $maya );
scene_ok( 'deepwork' === $live['key'], 'deep scene is deep work' );
scene_ok( true === is_dnd( $maya ), 'deep scene turns on dnd' );
$left = minutes_remaining( (int) $live['expires'] );
scene_ok( abs( $left - 120 ) <= 2, 'deep scene lasts about 2 hours' );

scene_ok( true === apply_scene( $maya, 'lunch' ), 'lunch scene saves' );
scene_ok( 'lunch' === get_status( $maya )['key'], 'lunch scene is lunch' );
scene_ok( false === is_dnd( $maya ), 'lunch scene clears dnd' );

scene_ok( true === apply_scene( $maya, 'back' ), 'back scene saves' );
scene_ok( 'around' === get_status( $maya )['key'], 'back scene is around' );
scene_ok( 0 === (int) get_status( $maya )['expires'], 'back scene does not expire' );
scene_ok( false === is_dnd( $maya ), 'back scene keeps dnd off' );

$bad = apply_scene( $maya, 'nope' );
scene_ok( is_wp_error( $bad ) && 400 === (int) $bad->get_error_data()['status'], 'unknown scene is 400' );

wp_set_current_user( $jabbar );
ob_start();
render_scenes();
$html = (string) ob_get_clean();
scene_ok( false !== strpos( $html, 'id="team-status-scenes"' ), 'hub scenes render' );
scene_ok( false !== strpos( $html, 'data-ts-scene="deep"' ), 'deep scene button renders' );
scene_ok( false === strpos( $html, 'data-team-status' ), 'scenes do not add locked status buttons' );

$live = get_status( $maya );
scene_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( $live ), 'get_status stays five keys' );
scene_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

delete_user_meta( $maya, META_SEEN );
$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
scene_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'SCENE PHP FAILED' : 'SCENE PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
