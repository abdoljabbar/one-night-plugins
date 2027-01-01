<?php
/**
 * Need help stays off team() / get_status() and does not add locked buttons.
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
function help_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['team_status_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

/**
 * @param array $rows team_help() rows.
 * @param int   $id   User ID.
 */
function help_has( array $rows, int $id ): bool {
	foreach ( $rows as $row ) {
		if ( $id === (int) $row['id'] ) {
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

help_ok( true === set_status( $maya, 'around', 'desk' ), 'base status saves' );
help_ok( false === needs_help( $maya ), 'unset help is off' );
set_help( $maya, true );
help_ok( true === needs_help( $maya ), 'help flag is on' );
help_ok( false === is_dnd( $maya ), 'help clears dnd' );
help_ok( true === help_has( team_help(), $maya ), 'help list includes maya' );

set_dnd( $maya, true );
help_ok( true === is_dnd( $maya ), 'dnd turns on' );
help_ok( false === needs_help( $maya ), 'dnd clears help' );
help_ok( false === help_has( team_help(), $maya ), 'dnd stays off the help list' );

set_help( $maya, true );
help_ok( true === set_status( $maya, 'lunch', 'canteen' ), 'lunch saves' );
help_ok( true === needs_help( $maya ), 'saving a status keeps help' );

$live = get_status( $maya );
help_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( $live ), 'get_status stays five keys' );
help_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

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
help_ok( false !== strpos( $card, 'class="ts-help-badge"' ), 'card has a help badge' );
help_ok( false === strpos( $card, 'data-team-status' ), 'card does not add locked status buttons' );

$users = users_column_content( '', 'team_status', $maya );
help_ok( false !== strpos( $users, 'class="ts-help-badge">' ), 'users column shows help without replacing the status' );

ob_start();
render_help( 'team-status-hub-help' );
$html = (string) ob_get_clean();
help_ok( false !== strpos( $html, 'id="team-status-hub-help"' ), 'hub help strip renders' );
help_ok( false === strpos( $html, 'data-team-status' ), 'help strip does not add locked status buttons' );

set_help( $maya, false );
help_ok( false === needs_help( $maya ), 'cleared help is off' );

delete_user_meta( $maya, META_SEEN );
$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
help_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'HELP PHP FAILED' : 'HELP PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
