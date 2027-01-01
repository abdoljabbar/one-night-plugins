<?php
/**
 * Squads stay inside _team_status_choice and off team() / get_status().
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
function squad_ok( bool $ok, string $msg ): void {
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

squad_ok( '' === current_squad( $maya ), 'unset squad is empty' );
squad_ok( true === set_status( $maya, 'around', 'desk' ), 'base status saves' );
squad_ok( true === set_squad( $maya, 'eng' ), 'engineering saves' );
squad_ok( 'eng' === current_squad( $maya ), 'engineering reads back' );

$listed = team_squads();
squad_ok( isset( $listed[ (string) $maya ] ) && 'eng' === $listed[ (string) $maya ]['key'], 'team squads lists engineering' );

$live = get_status( $maya );
squad_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( $live ), 'get_status stays five keys' );
squad_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

$bad = set_squad( $maya, 'spaceship' );
squad_ok( is_wp_error( $bad ) && 400 === (int) $bad->get_error_data()['status'], 'unknown squad is 400' );
squad_ok( 'eng' === current_squad( $maya ), 'rejected squad leaves the saved one' );

set_status( $maya, 'lunch', 'canteen' );
squad_ok( 'eng' === current_squad( $maya ), 'saving a status keeps the squad' );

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
squad_ok( false !== strpos( $card, 'class="ts-squad-badge"' ), 'card has a squad badge' );
squad_ok( false !== strpos( $card, 'Engineering' ), 'card names the squad' );
squad_ok( false !== strpos( $card, 'data-ts-squad="eng"' ), 'card keeps the squad key' );
squad_ok( false === strpos( $card, 'data-team-status' ), 'card does not add locked status buttons' );

$users = users_column_content( '', 'team_status', $maya );
squad_ok( false !== strpos( $users, 'Engineering' ), 'users column shows the squad' );
squad_ok( false !== strpos( $users, 'class="ts-squad-badge"' ), 'users column keeps a squad badge' );

ob_start();
render_squad_chips( 'team-status-hub-squads' );
$hub_html = (string) ob_get_clean();
squad_ok( false !== strpos( $hub_html, 'id="team-status-hub-squads"' ), 'hub squad chips render' );
squad_ok( false !== strpos( $hub_html, 'data-ts-squad-chip="eng"' ), 'hub lists engineering' );
squad_ok( false === strpos( $hub_html, 'data-team-status' ), 'squad chips do not add locked status buttons' );

ob_start();
render_squad_chips( 'team-status-page-squads' );
$page_html = (string) ob_get_clean();
squad_ok( false !== strpos( $page_html, 'id="team-status-page-squads"' ), 'team page squad chips use a distinct id' );

squad_ok( true === set_squad( $maya, '' ), 'empty squad clears' );
squad_ok( '' === current_squad( $maya ), 'cleared squad is empty' );

$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
squad_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'SQUAD PHP FAILED' : 'SQUAD PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
