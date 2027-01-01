<?php
/**
 * Shared hours stay off team() / get_status() and do not add locked buttons.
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
function overlap_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['team_status_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

/**
 * @param array $people team_overlap() people.
 * @param int   $id     User ID.
 */
function overlap_has( array $people, int $id ): bool {
	foreach ( $people as $row ) {
		if ( $id === (int) $row['id'] ) {
			return true;
		}
	}
	return false;
}

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );
delete_option( OPTION_HOLIDAYS );

$maya   = (int) get_user_by( 'login', 'maya' )->ID;
$jabbar = (int) get_user_by( 'login', 'jabbar' )->ID;
$leo    = (int) get_user_by( 'login', 'leo' )->ID;
global $wpdb;

overlap_ok( true === set_status( $maya, 'around', 'desk' ), 'maya status saves' );
overlap_ok( true === set_status( $jabbar, 'around', 'desk' ), 'jabbar status saves' );
overlap_ok( array() === team_overlap()['people'], 'no hours means no overlap' );

set_hours( $maya, '', '09:00', '17:00' );
overlap_ok( array() === team_overlap()['people'], 'one window is not enough' );

set_hours( $jabbar, '', '12:00', '20:00' );
$hit = team_overlap();
overlap_ok( '12:00' === $hit['from'] && '17:00' === $hit['to'], 'intersecting windows share the middle' );
overlap_ok( true === overlap_has( $hit['people'], $maya ), 'overlap lists maya' );
overlap_ok( true === overlap_has( $hit['people'], $jabbar ), 'overlap lists jabbar' );

set_hours( $leo, '', '13:00', '16:00' );
$hit = team_overlap();
overlap_ok( '13:00' === $hit['from'] && '16:00' === $hit['to'], 'a third window can shrink the shared span' );

set_hours( $leo, '', '', '' );
set_hours( $maya, '', '09:00', '12:00' );
set_hours( $jabbar, '', '14:00', '18:00' );
overlap_ok( '' === team_overlap()['from'], 'disjoint windows have no overlap' );

set_hours( $maya, '', '09:00', '17:00' );
set_hours( $jabbar, '', '12:00', '20:00' );
set_week_days( $maya, array( (string) (int) ( new \DateTimeImmutable( 'now', wp_timezone() ) )->format( 'w' ) => 'off' ) );
$hit = team_overlap();
overlap_ok( '' === $hit['from'], 'a lone remaining window is not shared hours' );

set_week_days( $maya, array() );
$today = ( new \DateTimeImmutable( 'today', wp_timezone() ) )->format( 'Y-m-d' );
overlap_ok( true === set_ooo( $leo, $today, $today, 'conference' ), 'leo out of office saves' );
set_hours( $leo, '', '08:00', '09:00' );
$hit = team_overlap();
overlap_ok( '12:00' === $hit['from'] && '17:00' === $hit['to'], 'out of office does not shrink the rest' );

$live = get_status( $maya );
overlap_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( $live ), 'get_status stays five keys' );
overlap_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

wp_set_current_user( $jabbar );
ob_start();
render_overlap( 'team-status-hub-overlap' );
$html = (string) ob_get_clean();
overlap_ok( false !== strpos( $html, 'id="team-status-hub-overlap"' ), 'hub overlap strip renders' );
overlap_ok( false !== strpos( $html, 'class="ts-overlap-range"' ), 'hub overlap shows the shared span' );
overlap_ok( false === strpos( $html, 'data-team-status' ), 'overlap strip does not add locked status buttons' );

delete_user_meta( $maya, META_SEEN );
$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
overlap_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'OVERLAP PHP FAILED' : 'OVERLAP PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
