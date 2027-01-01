<?php
/**
 * The team wall is a kiosk board off team() / get_status(), without extra meta.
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
function wall_ok( bool $ok, string $msg ): void {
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
$sam    = get_user_by( 'login', 'sam' );
global $wpdb;

wall_ok( true === set_status( $maya, 'around', 'desk' ), 'base status saves' );

$live = get_status( $maya );
wall_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( $live ), 'get_status stays five keys' );
wall_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

wp_set_current_user( $jabbar );
ob_start();
render_wall_page();
$html = (string) ob_get_clean();
wall_ok( false !== strpos( $html, 'id="team-status-wall"' ), 'wall root renders' );
wall_ok( false !== strpos( $html, 'id="team-status-wall-grid"' ), 'wall grid renders' );
wall_ok( false !== strpos( $html, 'id="team-status-wall-clock"' ), 'wall clock renders' );
wall_ok( false !== strpos( $html, 'id="team-status-wall-bulletin"' ), 'wall bulletin uses a distinct id' );
wall_ok( false !== strpos( $html, 'id="team-status-wall-back"' ), 'wall has a back link' );
wall_ok( false === strpos( $html, 'id="team-status-grid"' ), 'wall does not reuse the team page grid' );
wall_ok( false === strpos( $html, 'id="team-status-sort"' ), 'wall does not reuse the team page sort' );
wall_ok( false === strpos( $html, 'id="team-status-search"' ), 'wall does not reuse the team page search' );
wall_ok( false === strpos( $html, 'data-team-status' ), 'wall does not add locked status buttons' );

wp_set_current_user( (int) $sam->ID );
wall_ok( ! user_can( $sam, 'edit_posts' ), 'subscriber cannot open the wall' );

delete_user_meta( $maya, META_SEEN );
$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
wall_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'WALL PHP FAILED' : 'WALL PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
