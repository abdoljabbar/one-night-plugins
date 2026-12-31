<?php
/**
 * Reactions stay inside _team_status_choice and off team() / get_status().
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
function cheer_ok( bool $ok, string $msg ): void {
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
$leo  = (int) get_user_by( 'login', 'leo' )->ID;
global $wpdb;

cheer_ok( true === set_status( $maya, 'around', 'desk' ), 'base status saves' );
cheer_ok( true === set_cheer( $maya, $leo, 'thumb' ), 'reaction saves' );

$incoming = team_cheers();
$hit      = false;
if ( isset( $incoming[ (string) $leo ] ) ) {
	foreach ( $incoming[ (string) $leo ] as $row ) {
		if ( (int) $row['id'] === $maya && 'thumb' === $row['key'] ) {
			$hit = true;
		}
	}
}
cheer_ok( $hit, 'leo received maya thumb' );

$live = get_status( $maya );
cheer_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( $live ), 'get_status stays five keys' );
cheer_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

$bad = set_cheer( $maya, $leo, 'nope' );
cheer_ok( is_wp_error( $bad ) && 400 === (int) $bad->get_error_data()['status'], 'unknown reaction is 400' );

$own = set_cheer( $maya, $maya, 'party' );
cheer_ok( is_wp_error( $own ) && 400 === (int) $own->get_error_data()['status'], 'self reaction is 400' );

set_status( $maya, 'lunch', 'canteen' );
$kept = outgoing_cheers( $maya );
cheer_ok( isset( $kept[ (string) $leo ] ) && 'thumb' === $kept[ (string) $leo ]['key'], 'saving a status keeps the reaction' );

cheer_ok( true === set_cheer( $maya, $leo, 'thumb' ), 'same reaction toggles off' );
cheer_ok( array() === outgoing_cheers( $maya ), 'toggled reaction is cleared' );

$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
cheer_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'CHEER PHP FAILED' : 'CHEER PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
