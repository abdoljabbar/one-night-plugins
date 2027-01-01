<?php
/**
 * team() reuses the roster inside a request and drops it after a write.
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
function cache_ok( bool $ok, string $msg ): void {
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

wp_set_current_user( $jabbar );
mark_seen( $jabbar );
mark_seen( $maya );
set_status( $maya, 'around', 'desk' );

$warm = team();
cache_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( $warm[0] ), 'team row keys unchanged' );

$t0 = microtime( true );
for ( $i = 0; $i < 80; $i++ ) {
	team();
}
$cached_ms = ( microtime( true ) - $t0 ) * 1000;

$t1 = microtime( true );
for ( $i = 0; $i < 80; $i++ ) {
	forget_team_list();
	team();
}
$rebuild_ms = ( microtime( true ) - $t1 ) * 1000;
cache_ok( $cached_ms < $rebuild_ms, 'remembered roster is cheaper than 80 rebuilds (' . (string) round( $cached_ms, 2 ) . 'ms vs ' . (string) round( $rebuild_ms, 2 ) . 'ms)' );

set_status( $maya, 'lunch', 'bowl' );
$after    = team();
$maya_row = null;
foreach ( $after as $person ) {
	if ( $maya === (int) $person['id'] ) {
		$maya_row = $person;
		break;
	}
}
cache_ok( is_array( $maya_row ) && 'Lunch' === $maya_row['label'], 'a status write drops the remembered roster' );
cache_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( get_status( $maya ) ), 'get_status stays five keys' );
cache_ok( 6 === count( statuses() ), 'six locked statuses' );

$beat = apply_filters( 'heartbeat_received', array(), array( 'team_status' => array( 'ping' => 1 ) ), 'dashboard' );
cache_ok( isset( $beat['team_status']['team'] ) && is_array( $beat['team_status']['team'] ), 'heartbeat still returns team' );
cache_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( $beat['team_status']['team'][0] ), 'heartbeat team row keys unchanged' );
cache_ok( isset( $beat['team_status']['week'], $beat['team_status']['avail'], $beat['team_status']['meet'] ), 'heartbeat siblings stay' );

delete_user_meta( $maya, META_SEEN );
$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
cache_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'TEAM CACHE PHP FAILED' : 'TEAM CACHE PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
