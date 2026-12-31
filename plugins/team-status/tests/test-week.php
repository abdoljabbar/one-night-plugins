<?php
/**
 * Weekly activity stays off team() and get_status() shapes.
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
function week_ok( bool $ok, string $msg ): void {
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

week_ok( 7 === count( week_day_keys() ), 'seven day keys' );
week_ok( true === set_status( $maya, 'around', 'desk' ), 'first status saves' );
week_ok( true === set_status( $maya, 'lunch', 'canteen' ), 'second status saves' );

$stored = read_choice( $maya );
week_ok( ! empty( $stored['since'] ) && (int) $stored['since'] <= time(), 'since is stored on the choice' );

$live = get_status( $maya );
week_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( $live ), 'get_status stays five keys' );
week_ok( 'lunch' === $live['key'], 'live status is lunch' );

$mine = array();
foreach ( team_week() as $event ) {
	if ( (int) $event['id'] === $maya ) {
		$mine[] = $event['key'];
	}
}
week_ok( in_array( 'lunch', $mine, true ), 'current status is on the week board' );
week_ok( in_array( 'around', $mine, true ), 'previous status is on the week board' );
week_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
week_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'WEEK PHP FAILED' : 'WEEK PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
