<?php
/**
 * Status filter chips stay off team() and get_status().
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
function chips_ok( bool $ok, string $msg ): void {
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
$today  = ( new \DateTimeImmutable( 'today', wp_timezone() ) )->format( 'Y-m-d' );

chips_ok( true === set_status( $maya, 'lunch', 'desk' ), 'stored lunch saves' );
delete_user_meta( $maya, META_SEEN );
chips_ok( true === set_status( $jabbar, 'around', '' ), 'online around saves' );
update_user_meta( $jabbar, META_SEEN, time() );

$ids    = array_column( team_chips(), 'id' );
$labels = array();
foreach ( team_chips() as $chip ) {
	if ( 0 === strpos( (string) $chip['id'], 'label:' ) ) {
		$labels[] = $chip['label'];
	}
}

chips_ok( in_array( 'all', $ids, true ), 'all chip is present' );
chips_ok( in_array( 'online', $ids, true ), 'online chip is present' );
chips_ok( in_array( 'Offline', $labels, true ), 'offline people chip as Offline' );
chips_ok( ! in_array( 'Lunch', $labels, true ), 'offline stored lunch stays off chips' );

chips_ok( true === set_ooo( $maya, $today, $today, 'conference' ), 'out of office saves' );
chips_ok( in_array( 'ooo', array_column( team_chips(), 'id' ), true ), 'ooo chip appears while someone is out' );

$live = get_status( $maya );
chips_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( $live ), 'get_status stays five keys' );
chips_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

global $wpdb;
$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
chips_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'CHIPS PHP FAILED' : 'CHIPS PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
