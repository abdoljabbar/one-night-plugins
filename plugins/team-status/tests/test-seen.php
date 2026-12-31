<?php
/**
 * Last-seen labels stay off team() / get_status() and inside existing meta keys.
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
function seen_ok( bool $ok, string $msg ): void {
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

set_status( $maya, 'lunch', 'Back soon' );
mark_seen( $maya );
update_user_meta( $maya, META_SEEN, time() - 400 );
seen_ok( false === is_online( $maya ), 'stale last-seen is offline' );
$labels = team_seen();
seen_ok( isset( $labels[ (string) $maya ] ) && false !== strpos( $labels[ (string) $maya ], 'Last seen' ), 'offline card gets a last-seen label' );

$got = get_status( $maya );
seen_ok( 5 === count( $got ) && 'lunch' === $got['key'], 'get_status shape unchanged' );
seen_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

$jabbar = (int) get_user_by( 'login', 'jabbar' )->ID;
wp_set_current_user( $jabbar );
$html = users_column_content( '', 'team_status', $maya );
seen_ok( false !== strpos( $html, 'ts-user-seen' ) && false !== strpos( $html, 'Last seen' ), 'users column shows last seen while offline' );
seen_ok( false === strpos( $html, 'Offline' ), 'users column keeps stored status with last seen' );

mark_offline_on_logout( $maya );
seen_ok( false === is_online( $maya ), 'logout is offline at once' );
$after = team_seen();
seen_ok( isset( $after[ (string) $maya ] ) && false !== strpos( $after[ (string) $maya ], 'Last seen' ), 'logout still has last seen' );

set_status( $maya, 'shipping', 'v1' );
$kept = last_seen_stamp( $maya );
seen_ok( $kept > 0, 'saving a status keeps the logout stamp' );

$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
seen_ok( '1' === $count, 'logout leaves only the choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'SEEN PHP FAILED' : 'SEEN PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
