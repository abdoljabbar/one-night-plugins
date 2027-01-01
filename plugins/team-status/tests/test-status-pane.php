<?php
/**
 * Status pane keeps Save next to the status, with extras grouped and visible.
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
function status_pane_ok( bool $ok, string $msg ): void {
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

status_pane_ok( true === set_status( $maya, 'around', 'desk' ), 'base status saves' );
status_pane_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( get_status( $maya ) ), 'get_status stays five keys' );
status_pane_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

wp_set_current_user( $jabbar );
ob_start();
render_panel();
$html = (string) ob_get_clean();
status_pane_ok( false !== strpos( $html, 'id="team-status-you-now"' ), 'now cluster renders' );
status_pane_ok( false !== strpos( $html, 'id="team-status-you-away"' ), 'away cluster renders' );
status_pane_ok( false !== strpos( $html, 'id="team-status-you-work"' ), 'work cluster renders' );
status_pane_ok( false !== strpos( $html, 'id="team-status-save"' ), 'save control stays' );
status_pane_ok( false !== strpos( $html, 'id="team-status-dnd"' ), 'dnd control stays' );
status_pane_ok( false !== strpos( $html, 'id="team-status-place"' ), 'place control stays' );
status_pane_ok( false !== strpos( $html, 'id="team-status-scenes"' ), 'scenes stay' );
status_pane_ok( 1 === substr_count( $html, 'id="team-status-save"' ), 'save is unique' );
status_pane_ok( 6 === substr_count( $html, 'data-team-status="' ), 'six locked status buttons' );

$save_at  = strpos( $html, 'id="team-status-save"' );
$place_at = strpos( $html, 'id="team-status-place"' );
$dnd_at   = strpos( $html, 'id="team-status-dnd"' );
status_pane_ok( false !== $save_at && false !== $place_at && $save_at < $place_at, 'save comes before identity fields' );
status_pane_ok( false !== $save_at && false !== $dnd_at && $save_at < $dnd_at, 'save comes before do not disturb' );

delete_user_meta( $maya, META_SEEN );
$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
status_pane_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'STATUS PANE PHP FAILED' : 'STATUS PANE PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
