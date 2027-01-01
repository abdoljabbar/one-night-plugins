<?php
/**
 * Week boards stay visible, grouped, and off team() / get_status().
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
function week_pane_ok( bool $ok, string $msg ): void {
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

week_pane_ok( true === set_status( $maya, 'around', 'desk' ), 'base status saves' );
week_pane_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( get_status( $maya ) ), 'get_status stays five keys' );
week_pane_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

wp_set_current_user( $jabbar );
ob_start();
render_week_clusters( 'hub' );
$hub_html = (string) ob_get_clean();
week_pane_ok( false !== strpos( $hub_html, 'id="team-status-hub-week-now"' ), 'hub now cluster renders' );
week_pane_ok( false !== strpos( $hub_html, 'id="team-status-hub-week-together"' ), 'hub together cluster renders' );
week_pane_ok( false !== strpos( $hub_html, 'id="team-status-hub-week-around"' ), 'hub around cluster renders' );
week_pane_ok( false !== strpos( $hub_html, 'id="team-status-hub-today"' ), 'hub today strip stays' );
week_pane_ok( false !== strpos( $hub_html, 'id="team-status-hub-feed"' ), 'hub feed strip stays' );
week_pane_ok( false !== strpos( $hub_html, 'id="team-status-hub-days"' ), 'hub days strip stays' );
week_pane_ok( false !== strpos( $hub_html, 'id="team-status-hub-meet"' ), 'hub meet strip stays' );
week_pane_ok( false !== strpos( $hub_html, 'id="team-status-hub-avail"' ), 'hub avail strip stays' );
week_pane_ok( false !== strpos( $hub_html, 'id="team-status-hub-holidays"' ), 'hub holidays strip stays' );
week_pane_ok( false !== strpos( $hub_html, 'id="team-status-hub-month"' ), 'hub month board stays' );
week_pane_ok( false === strpos( $hub_html, 'data-team-status' ), 'clusters do not add locked status buttons' );

ob_start();
render_panel();
$panel_html = (string) ob_get_clean();
$week_at    = strpos( $panel_html, 'id="team-status-hub-week"' );
$today_at   = strpos( $panel_html, 'id="team-status-hub-today"' );
week_pane_ok( false !== strpos( $panel_html, 'id="team-status-hub-ics"' ), 'calendar download stays' );
week_pane_ok( false !== $week_at && false !== $today_at && $week_at < $today_at, 'week board comes before today briefing' );
week_pane_ok( 6 === substr_count( $panel_html, 'data-team-status="' ), 'six locked status buttons' );

ob_start();
render_team_page();
$page_html = (string) ob_get_clean();
week_pane_ok( false !== strpos( $page_html, 'id="team-status-page-week-now"' ), 'team page now cluster renders' );
week_pane_ok( false !== strpos( $page_html, 'id="team-status-page-week-together"' ), 'team page together cluster renders' );
week_pane_ok( false !== strpos( $page_html, 'id="team-status-page-week-around"' ), 'team page around cluster renders' );
week_pane_ok( false !== strpos( $page_html, 'id="team-status-week"' ), 'team page week board stays' );
week_pane_ok( false !== strpos( $page_html, 'id="team-status-page-today"' ), 'team page today strip stays' );
week_pane_ok( false !== strpos( $page_html, 'id="team-status-sort"' ), 'team page sort stays' );
$board_at = strpos( $page_html, 'id="team-status-week"' );
$feed_at  = strpos( $page_html, 'id="team-status-page-feed"' );
week_pane_ok( false !== $board_at && false !== $feed_at && $board_at < $feed_at, 'team page week board comes before the feed' );
week_pane_ok( false === strpos( $page_html, 'data-team-status' ), 'team page does not add locked status buttons' );

delete_user_meta( $maya, META_SEEN );
$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
week_pane_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'WEEK PANE PHP FAILED' : 'WEEK PANE PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
