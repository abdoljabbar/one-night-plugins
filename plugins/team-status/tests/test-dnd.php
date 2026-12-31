<?php
/**
 * DND and idle flags stay inside _team_status_choice.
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
function dnd_ok( bool $ok, string $msg ): void {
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

dnd_ok( true === set_status( $maya, 'shipping', 'v1' ), 'base status saves' );
set_dnd( $maya, true );
dnd_ok( true === is_dnd( $maya ), 'dnd flag is on' );
$got = get_status( $maya );
dnd_ok( 'shipping' === $got['key'] && 5 === count( $got ), 'get_status shape unchanged with dnd' );

go_idle( $maya );
dnd_ok( true === is_idle( $maya ), 'idle flag is on' );
dnd_ok( 'afk' === get_status( $maya )['key'], 'idle shows away' );

leave_idle( $maya );
dnd_ok( false === is_idle( $maya ), 'leave idle clears flag' );
dnd_ok( 'shipping' === get_status( $maya )['key'], 'resume restores shipping' );
dnd_ok( true === is_dnd( $maya ), 'dnd survived idle' );

mark_seen( $maya );
$jabbar = (int) get_user_by( 'login', 'jabbar' )->ID;
wp_set_current_user( $jabbar );
$html = users_column_content( '', 'team_status', $maya );
dnd_ok( false !== strpos( $html, 'ts-dnd-badge' ) && false === strpos( $html, ' hidden' ), 'users column shows dnd while online' );
dnd_ok( false === strpos( $html, 'Offline' ), 'users column keeps stored status' );
delete_user_meta( $maya, META_SEEN );

$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
dnd_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'DND PHP FAILED' : 'DND PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
