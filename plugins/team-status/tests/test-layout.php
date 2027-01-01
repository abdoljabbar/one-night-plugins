<?php
/**
 * Team boards stay visible, grouped, and off team() / get_status().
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
function layout_ok( bool $ok, string $msg ): void {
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

layout_ok( true === set_status( $maya, 'around', 'desk' ), 'base status saves' );
layout_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( get_status( $maya ) ), 'get_status stays five keys' );
layout_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

wp_set_current_user( $jabbar );
ob_start();
render_team_clusters( 'hub' );
$hub_html = (string) ob_get_clean();
layout_ok( false !== strpos( $hub_html, 'id="team-status-hub-now"' ), 'hub now cluster renders' );
layout_ok( false !== strpos( $hub_html, 'id="team-status-hub-together"' ), 'hub together cluster renders' );
layout_ok( false !== strpos( $hub_html, 'id="team-status-hub-around"' ), 'hub around cluster renders' );
layout_ok( false !== strpos( $hub_html, 'id="team-status-hub-help"' ), 'hub help strip stays' );
layout_ok( false !== strpos( $hub_html, 'id="team-status-hub-rooms"' ), 'hub rooms strip stays' );
layout_ok( false !== strpos( $hub_html, 'id="team-status-hub-where"' ), 'hub where strip stays' );
layout_ok( false === strpos( $hub_html, 'data-team-status' ), 'clusters do not add locked status buttons' );

ob_start();
render_team_page();
$page_html = (string) ob_get_clean();
layout_ok( false !== strpos( $page_html, 'id="team-status-page-now"' ), 'team page now cluster renders' );
layout_ok( false !== strpos( $page_html, 'id="team-status-page-together"' ), 'team page together cluster renders' );
layout_ok( false !== strpos( $page_html, 'id="team-status-page-around"' ), 'team page around cluster renders' );
layout_ok( false !== strpos( $page_html, 'id="team-status-grid"' ), 'team page grid stays' );
layout_ok( false !== strpos( $page_html, 'id="team-status-sort"' ), 'team page sort stays' );
layout_ok( false === strpos( $page_html, 'data-team-status' ), 'team page does not add locked status buttons' );
$grid_at = strpos( $page_html, 'id="team-status-grid"' );
$help_at = strpos( $page_html, 'id="team-status-page-help"' );
layout_ok( false !== $grid_at && false !== $help_at && $grid_at < $help_at, 'team page roster comes before the boards' );

delete_user_meta( $maya, META_SEEN );
$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
layout_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'LAYOUT PHP FAILED' : 'LAYOUT PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
