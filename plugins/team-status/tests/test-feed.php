<?php
/**
 * Activity feed stays off team() / get_status() and does not add locked buttons.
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
function feed_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['team_status_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

/**
 * @param array  $rows  team_feed() rows.
 * @param int    $id    User ID.
 * @param string $label Status label.
 */
function feed_has( array $rows, int $id, string $label ): bool {
	foreach ( $rows as $row ) {
		if ( $id === (int) $row['id'] && $label === (string) $row['label'] ) {
			return true;
		}
	}
	return false;
}

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$maya   = (int) get_user_by( 'login', 'maya' )->ID;
$jabbar = (int) get_user_by( 'login', 'jabbar' )->ID;
global $wpdb;

feed_ok( true === set_status( $maya, 'around', 'desk' ), 'around saves' );
feed_ok( true === set_status( $maya, 'lunch', 'canteen' ), 'lunch saves' );

$listed = team_feed();
feed_ok( FEED_MAX >= count( $listed ), 'feed is capped' );
feed_ok( true === feed_has( $listed, $maya, 'Lunch' ), 'lunch is on the feed' );
feed_ok( true === feed_has( $listed, $maya, 'Around' ), 'previous around stays on the feed' );
feed_ok( (int) $listed[0]['at'] >= (int) $listed[ count( $listed ) - 1 ]['at'], 'newest first' );

wp_set_current_user( $jabbar );
ob_start();
render_feed( 'team-status-hub-feed' );
$html = (string) ob_get_clean();
feed_ok( false !== strpos( $html, 'id="team-status-hub-feed"' ), 'hub feed renders' );
feed_ok( false !== strpos( $html, 'class="ts-feed-row"' ), 'feed rows render' );
feed_ok( false === strpos( $html, 'data-team-status' ), 'feed does not add locked status buttons' );
feed_ok( false !== strpos( $html, 'canteen' ), 'note is on the feed' );

$live = get_status( $maya );
feed_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( $live ), 'get_status stays five keys' );
feed_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

delete_user_meta( $maya, META_SEEN );
$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
feed_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'FEED PHP FAILED' : 'FEED PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
