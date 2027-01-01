<?php
/**
 * World clocks stay off team() / get_status() and do not add locked buttons.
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
function world_ok( bool $ok, string $msg ): void {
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

world_ok( true === set_status( $maya, 'around', 'desk' ), 'base status saves' );
set_hours( $maya, 'Asia/Tehran', '09:00', '17:00' );

$tehran = null;
foreach ( team_world() as $row ) {
	if ( 'Asia/Tehran' === $row['tz'] ) {
		$tehran = $row;
		break;
	}
}
world_ok( is_array( $tehran ), 'tehran is on the world strip' );
world_ok( is_array( $tehran ) && in_array( 'Maya', $tehran['names'], true ), 'tehran names maya' );
world_ok( is_array( $tehran ) && (bool) preg_match( '/^\d{2}:\d{2}$/', $tehran['clock'] ), 'tehran has a clock' );
world_ok( is_array( $tehran ) && 'Tehran' === $tehran['city'], 'city label is the last segment' );

wp_set_current_user( $jabbar );
ob_start();
render_world( 'team-status-hub-world' );
$html = (string) ob_get_clean();
world_ok( false !== strpos( $html, 'id="team-status-hub-world"' ), 'hub world strip renders' );
world_ok( false !== strpos( $html, 'data-ts-tz="Asia/Tehran"' ), 'hub world strip keeps the timezone' );
world_ok( false === strpos( $html, 'data-team-status' ), 'world strip does not add locked status buttons' );

$live = get_status( $maya );
world_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( $live ), 'get_status stays five keys' );
world_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
world_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'WORLD PHP FAILED' : 'WORLD PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
