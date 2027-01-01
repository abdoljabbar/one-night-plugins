<?php
/**
 * Free now stays off team() / get_status() and does not add locked buttons.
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
function free_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['team_status_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

/**
 * @param array $rows team_free() rows.
 * @param int   $id   User ID.
 */
function free_has( array $rows, int $id ): bool {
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

free_ok( true === set_status( $maya, 'around', 'desk' ), 'base status saves' );
mark_seen( $maya );
free_ok( true === is_free_now( $maya ), 'around and online is free' );
free_ok( true === free_has( team_free(), $maya ), 'free list includes maya' );

set_dnd( $maya, true );
free_ok( false === is_free_now( $maya ), 'dnd is not free' );
free_ok( false === free_has( team_free(), $maya ), 'dnd stays off the free list' );

set_dnd( $maya, false );
free_ok( true === set_status( $maya, 'focus', 'heads down' ), 'focus saves' );
free_ok( false === is_free_now( $maya ), 'do not disturb status is not free' );

free_ok( true === set_status( $maya, 'around', 'desk' ), 'around restores' );
$today = ( new \DateTimeImmutable( 'today', wp_timezone() ) )->format( 'Y-m-d' );
free_ok( true === set_ooo( $maya, $today, $today, 'conference' ), 'out of office saves' );
free_ok( false === is_free_now( $maya ), 'out of office is not free' );

wp_set_current_user( $jabbar );
ob_start();
render_free( 'team-status-hub-free' );
$html = (string) ob_get_clean();
free_ok( false !== strpos( $html, 'id="team-status-hub-free"' ), 'hub free strip renders' );
free_ok( false === strpos( $html, 'data-team-status' ), 'free strip does not add locked status buttons' );

$live = get_status( $maya );
free_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( $live ), 'get_status stays five keys' );
free_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

delete_user_meta( $maya, META_SEEN );
$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
free_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'FREE PHP FAILED' : 'FREE PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
