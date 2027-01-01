<?php
/**
 * Blockers stay inside _team_status_choice and off team() / get_status().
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
function block_ok( bool $ok, string $msg ): void {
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

block_ok( array() === current_blocks( $maya ), 'unset blockers are empty' );
block_ok( true === set_status( $maya, 'around', 'desk' ), 'base status saves' );
block_ok( true === set_blocks( $maya, array( 'Waiting on review' ) ), 'blocker saves' );
block_ok( array( 'Waiting on review' ) === current_blocks( $maya ), 'blocker reads back' );

$shown = team_blocks();
block_ok( isset( $shown[ (string) $maya ] ) && array( 'Waiting on review' ) === $shown[ (string) $maya ]['items'], 'team blockers list the line' );
block_ok( false !== strpos( $shown[ (string) $maya ]['text'], 'Waiting on review' ), 'team blockers name the line' );

$live = get_status( $maya );
block_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( $live ), 'get_status stays five keys' );
block_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

$bad = set_blocks( $maya, 'nope' );
block_ok( is_wp_error( $bad ) && 400 === (int) $bad->get_error_data()['status'], 'unknown blockers is 400' );
block_ok( array( 'Waiting on review' ) === current_blocks( $maya ), 'rejected blockers leave the saved ones' );

set_blocks( $maya, array( 'Review', 'review', 'Review ' ) );
block_ok( array( 'Review' ) === current_blocks( $maya ), 'duplicate blockers fold away' );

set_blocks( $maya, array( 'one', 'two', 'three', 'four' ) );
block_ok( array( 'one', 'two', 'three' ) === current_blocks( $maya ), 'a fourth blocker is dropped' );

$long = str_repeat( 'x', 70 );
set_blocks( $maya, array( $long ) );
block_ok( 60 === strlen( current_blocks( $maya )[0] ), 'blocker clips to 60' );

set_status( $maya, 'lunch', 'canteen' );
block_ok( 60 === strlen( current_blocks( $maya )[0] ), 'saving a status keeps the blockers' );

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
block_ok( false !== strpos( $card, 'class="ts-block-badge"' ), 'card has a blocker badge' );
block_ok( false !== strpos( $card, 'class="ts-card-block"' ), 'card has a blocker line' );
block_ok( false !== strpos( $card, 'Blocked' ), 'card names blocked' );
block_ok( false === strpos( $card, 'data-team-status' ), 'card does not add locked status buttons' );

$users = users_column_content( '', 'team_status', $maya );
block_ok( false !== strpos( $users, 'class="ts-block-badge"' ), 'users column keeps a blocker badge' );

ob_start();
render_blocks( 'team-status-hub-blocks' );
$hub_html = (string) ob_get_clean();
block_ok( false !== strpos( $hub_html, 'id="team-status-hub-blocks"' ), 'hub blocker strip renders' );
block_ok( false === strpos( $hub_html, 'data-team-status' ), 'blocker strip does not add locked status buttons' );

ob_start();
render_blocks( 'team-status-page-blocks' );
$page_html = (string) ob_get_clean();
block_ok( false !== strpos( $page_html, 'id="team-status-page-blocks"' ), 'team page blocker strip uses a distinct id' );

block_ok( true === set_blocks( $maya, array() ), 'empty blockers clear' );
block_ok( array() === current_blocks( $maya ), 'cleared blockers are empty' );

$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
block_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'BLOCK PHP FAILED' : 'BLOCK PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
