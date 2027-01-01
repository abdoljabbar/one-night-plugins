<?php
/**
 * Pairing stays inside _team_status_choice and off team() / get_status().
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
function pair_ok( bool $ok, string $msg ): void {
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
$sam    = (int) get_user_by( 'login', 'sam' )->ID;
global $wpdb;

pair_ok( 0 === current_pair( $maya ), 'unset pair is empty' );
pair_ok( true === set_status( $maya, 'around', 'desk' ), 'base status saves' );
pair_ok( true === set_pair( $maya, $jabbar ), 'pair saves' );
pair_ok( current_pair( $maya ) === $jabbar, 'pair reads back' );

$paired = team_pairs();
pair_ok( isset( $paired[ (string) $maya ] ) && $jabbar === (int) $paired[ (string) $maya ]['id'], 'team pairs lists jabbar' );

$live = get_status( $maya );
pair_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( $live ), 'get_status stays five keys' );
pair_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

$own = set_pair( $maya, $maya );
pair_ok( is_wp_error( $own ) && 400 === (int) $own->get_error_data()['status'], 'self pair is 400' );
$sub = set_pair( $maya, $sam );
pair_ok( is_wp_error( $sub ) && 400 === (int) $sub->get_error_data()['status'], 'subscriber pair is 400' );
pair_ok( current_pair( $maya ) === $jabbar, 'rejected pair leaves the saved one' );

set_status( $maya, 'lunch', 'canteen' );
pair_ok( current_pair( $maya ) === $jabbar, 'saving a status keeps the pair' );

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
pair_ok( false !== strpos( $card, 'class="ts-pair-badge"' ), 'card has a pair badge' );
pair_ok( false !== stripos( $card, 'With' ) && false !== stripos( $card, 'jabbar' ), 'card names the pair' );
pair_ok( false === strpos( $card, 'data-team-status' ), 'card does not add locked status buttons' );

$users = users_column_content( '', 'team_status', $maya );
pair_ok( false !== strpos( $users, 'class="ts-pair-badge"' ), 'users column keeps a pair badge' );
pair_ok( false !== strpos( $users, 'With' ), 'users column names the pair' );

ob_start();
render_pairs( 'team-status-hub-pairs' );
$html = (string) ob_get_clean();
pair_ok( false !== strpos( $html, 'id="team-status-hub-pairs"' ), 'hub pairs strip renders' );
pair_ok( false !== strpos( $html, 'class="ts-pair-chip"' ), 'pairs chips render' );
pair_ok( false === strpos( $html, 'data-team-status' ), 'pairs strip does not add locked status buttons' );

pair_ok( true === set_pair( $maya, 0 ), 'empty pair clears' );
pair_ok( 0 === current_pair( $maya ), 'cleared pair is empty' );

delete_user_meta( $maya, META_SEEN );
$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
pair_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'PAIR PHP FAILED' : 'PAIR PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
