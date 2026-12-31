<?php
/**
 * Hub theme stays inside _team_status_choice and off team() / get_status().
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
function theme_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['team_status_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$maya = (int) get_user_by( 'login', 'maya' )->ID;
global $wpdb;

theme_ok( 'dark' === current_theme( $maya ), 'unset theme defaults to dark' );
theme_ok( true === set_status( $maya, 'around', 'desk' ), 'base status saves' );
theme_ok( 'dark' === current_theme( $maya ), 'saved status still defaults to dark' );
theme_ok( true === set_theme( $maya, 'light' ), 'light theme saves' );
theme_ok( 'light' === current_theme( $maya ), 'light theme reads back' );

$live = get_status( $maya );
theme_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( $live ), 'get_status stays five keys' );
theme_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

$bad = set_theme( $maya, 'neon' );
theme_ok( is_wp_error( $bad ) && 400 === (int) $bad->get_error_data()['status'], 'unknown theme is 400' );
theme_ok( 'light' === current_theme( $maya ), 'rejected theme leaves the saved one' );

set_status( $maya, 'lunch', 'canteen' );
theme_ok( 'light' === current_theme( $maya ), 'saving a status keeps the theme' );

theme_ok( true === set_theme( $maya, 'dark' ), 'dark theme saves' );
theme_ok( 'dark' === current_theme( $maya ), 'dark theme reads back' );

$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
theme_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'THEME PHP FAILED' : 'THEME PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
