<?php
/**
 * Saved routines stay inside _team_status_choice and off team() / get_status().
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
function routine_ok( bool $ok, string $msg ): void {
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

routine_ok( array() === current_routines( $maya ), 'unset routines are empty' );
routine_ok( true === set_status( $maya, 'lunch', '', 60 ), 'lunch with an hour saves' );
set_dnd( $maya, true );
routine_ok( true === save_routine( $maya, 0, 'Noon break' ), 'routine saves' );

$listed = current_routines( $maya );
routine_ok( isset( $listed[0] ) && 'lunch' === $listed[0]['status'], 'slot 0 stores lunch' );
routine_ok( 'Noon break' === $listed[0]['name'], 'slot 0 keeps the name' );
routine_ok( true === $listed[0]['dnd'], 'slot 0 stores dnd' );

routine_ok( true === set_status( $maya, 'around', 'desk' ), 'around restores' );
set_dnd( $maya, false );
routine_ok( true === apply_routine( $maya, 0 ), 'routine applies' );
routine_ok( 'lunch' === get_status( $maya )['key'], 'applied routine is lunch' );
routine_ok( true === is_dnd( $maya ), 'applied routine turns on dnd' );

$bad_slot = save_routine( $maya, 3, 'Nope' );
routine_ok( is_wp_error( $bad_slot ) && 400 === (int) $bad_slot->get_error_data()['status'], 'slot 3 is 400' );
$bad_empty = apply_routine( $maya, 1 );
routine_ok( is_wp_error( $bad_empty ) && 400 === (int) $bad_empty->get_error_data()['status'], 'empty slot apply is 400' );

routine_ok( true === set_status( $maya, 'focus', 'heads down' ), 'focus saves' );
routine_ok( isset( current_routines( $maya )[0] ) && 'lunch' === current_routines( $maya )[0]['status'], 'saving a status keeps the routine' );

$live = get_status( $maya );
routine_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( $live ), 'get_status stays five keys' );
routine_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

wp_set_current_user( $jabbar );
ob_start();
render_routines();
$html = (string) ob_get_clean();
routine_ok( false !== strpos( $html, 'id="team-status-routines"' ), 'hub routines render' );
routine_ok( false !== strpos( $html, 'data-ts-routine-save="0"' ), 'empty slot offers save here' );
routine_ok( false === strpos( $html, 'data-team-status' ), 'routines do not add locked status buttons' );

wp_set_current_user( $maya );
ob_start();
render_routines();
$mine = (string) ob_get_clean();
routine_ok( false !== strpos( $mine, 'data-ts-routine="0"' ), 'filled slot renders an apply button' );
routine_ok( false !== strpos( $mine, 'Noon break' ), 'filled slot names the routine' );

routine_ok( true === clear_routine( $maya, 0 ), 'routine clears' );
routine_ok( array() === current_routines( $maya ), 'cleared routines are empty' );

delete_user_meta( $maya, META_SEEN );
$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
routine_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'ROUTINE PHP FAILED' : 'ROUTINE PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
