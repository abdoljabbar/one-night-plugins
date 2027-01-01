<?php
/**
 * Where-we-work stays off team() / get_status() and does not add locked buttons.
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
function where_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['team_status_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

/**
 * @param array<int, array<string, mixed>> $rows team_where() rows.
 * @param string                           $key  Place key.
 * @return array<string, mixed>
 */
function where_group( array $rows, string $key ): array {
	foreach ( $rows as $row ) {
		if ( isset( $row['key'] ) && $key === (string) $row['key'] ) {
			return $row;
		}
	}
	return array();
}

/**
 * @param array<int, array<string, mixed>> $people Group people.
 * @param int                              $id     User ID.
 */
function where_has( array $people, int $id ): bool {
	foreach ( $people as $row ) {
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

where_ok( true === set_status( $maya, 'around', 'desk' ), 'maya status saves' );
where_ok( true === set_status( $jabbar, 'around', 'desk' ), 'jabbar status saves' );
where_ok( 4 === count( team_where() ), 'the board always has four place columns' );

where_ok( true === set_place( $maya, 'home' ), 'home saves' );
where_ok( true === set_place( $jabbar, 'office' ), 'office saves' );

$groups = team_where();
$home   = where_group( $groups, 'home' );
$office = where_group( $groups, 'office' );
$travel = where_group( $groups, 'travel' );
where_ok( 1 === (int) $home['count'] && true === where_has( $home['people'], $maya ), 'home lists maya' );
where_ok( 1 === (int) $office['count'] && true === where_has( $office['people'], $jabbar ), 'office lists jabbar' );
where_ok( 0 === (int) $travel['count'], 'empty places stay on the board' );

$live = get_status( $maya );
where_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( $live ), 'get_status stays five keys' );
where_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

wp_set_current_user( $jabbar );
ob_start();
render_where( 'team-status-hub-where' );
$hub_html = (string) ob_get_clean();
where_ok( false !== strpos( $hub_html, 'id="team-status-hub-where"' ), 'hub where board renders' );
where_ok( false !== strpos( $hub_html, 'data-ts-place="home"' ), 'hub where keeps the place key' );
where_ok( false !== strpos( $hub_html, 'data-team-user="' . (string) $maya . '"' ), 'hub where lists maya under a place' );
where_ok( false === strpos( $hub_html, 'data-team-status' ), 'where board does not add locked status buttons' );

ob_start();
render_where( 'team-status-page-where' );
$page_html = (string) ob_get_clean();
where_ok( false !== strpos( $page_html, 'id="team-status-page-where"' ), 'team page where board uses a distinct id' );

$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
where_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'WHERE PHP FAILED' : 'WHERE PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
