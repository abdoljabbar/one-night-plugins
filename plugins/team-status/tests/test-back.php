<?php
/**
 * Return times stay off team() / get_status() and do not add locked buttons.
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
function back_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['team_status_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

/**
 * @param array $rows team_back_rows() rows.
 * @param int   $id   User ID.
 */
function back_has( array $rows, int $id ): bool {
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
$tz     = wp_timezone();
$today  = ( new \DateTimeImmutable( 'today', $tz ) )->format( 'Y-m-d' );
$next   = ( new \DateTimeImmutable( 'tomorrow', $tz ) )->format( 'Y-m-d' );
global $wpdb;

back_ok( true === set_status( $maya, 'lunch', '', 120 ), 'lunch with two hours saves' );
$timed = person_back( $maya );
back_ok( 'time' === $timed['kind'], 'duration uses a clock return' );
back_ok( 0 === strpos( $timed['label'], 'Back at ' ), 'duration label starts with Back at' );
back_ok( true === back_has( team_back_rows(), $maya ), 'back list includes maya' );

back_ok( true === set_ooo( $maya, $today, $today, 'conference' ), 'out of office today saves' );
$away = person_back( $maya );
back_ok( 'day' === $away['kind'], 'out of office uses a calendar return' );
back_ok( 'Back on ' . $next === $away['label'], 'out of office is back the next morning' );

$live = get_status( $maya );
back_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( $live ), 'get_status stays five keys' );
back_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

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
back_ok( false !== strpos( $card, 'class="ts-card-back"' ), 'card has a return line' );
back_ok( false === strpos( $card, 'data-team-status' ), 'card does not add locked status buttons' );

$users = users_column_content( '', 'team_status', $maya );
back_ok( false !== strpos( $users, 'class="ts-user-back"' ), 'users column has a return line' );

ob_start();
render_backs( 'team-status-hub-back' );
$html = (string) ob_get_clean();
back_ok( false !== strpos( $html, 'id="team-status-hub-back"' ), 'hub back strip renders' );
back_ok( false === strpos( $html, 'data-team-status' ), 'back strip does not add locked status buttons' );

delete_user_meta( $maya, META_SEEN );
$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
back_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'BACK PHP FAILED' : 'BACK PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
