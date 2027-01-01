<?php
/**
 * Working-from stays inside _team_status_choice and off team() / get_status().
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
function place_ok( bool $ok, string $msg ): void {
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

place_ok( '' === current_place( $maya ), 'unset place is empty' );
place_ok( true === set_status( $maya, 'around', 'desk' ), 'base status saves' );
place_ok( true === set_place( $maya, 'home' ), 'home saves' );
place_ok( 'home' === current_place( $maya ), 'home reads back' );

$listed = team_places();
place_ok( isset( $listed[ (string) $maya ] ) && 'home' === $listed[ (string) $maya ]['key'], 'team places lists home' );

$live = get_status( $maya );
place_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( $live ), 'get_status stays five keys' );
place_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

$bad = set_place( $maya, 'spaceship' );
place_ok( is_wp_error( $bad ) && 400 === (int) $bad->get_error_data()['status'], 'unknown place is 400' );
place_ok( 'home' === current_place( $maya ), 'rejected place leaves the saved one' );

set_status( $maya, 'lunch', 'canteen' );
place_ok( 'home' === current_place( $maya ), 'saving a status keeps the place' );

wp_set_current_user( $jabbar );
$card = '';
foreach ( team() as $person ) {
	if ( $maya === (int) $person['id'] ) {
		ob_start();
		render_person_card( $person );
		$card = (string) ob_get_clean();
		break;
	}
}
place_ok( false !== strpos( $card, 'class="ts-place-badge"' ), 'card has a place badge' );
place_ok( false !== strpos( $card, 'Home' ), 'card names the place' );
place_ok( false === strpos( $card, 'data-team-status' ), 'card does not add locked status buttons' );

$users = users_column_content( '', 'team_status', $maya );
place_ok( false !== strpos( $users, 'Home' ), 'users column shows the place' );
place_ok( false !== strpos( $users, 'class="ts-place-badge"' ), 'users column keeps a place badge' );

place_ok( true === set_place( $maya, '' ), 'empty place clears' );
place_ok( '' === current_place( $maya ), 'cleared place is empty' );

$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
place_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'PLACE PHP FAILED' : 'PLACE PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
