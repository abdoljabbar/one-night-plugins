<?php
/**
 * The viewer's card stays first. team() row keys stay frozen.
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
function you_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['team_status_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

$jabbar = (int) get_user_by( 'login', 'jabbar' )->ID;
$maya   = (int) get_user_by( 'login', 'maya' )->ID;
$leo    = (int) get_user_by( 'login', 'leo' )->ID;

mark_seen( $jabbar );
mark_seen( $maya );
mark_seen( $leo );

wp_set_current_user( $maya );
$maya_team = team();
you_ok( $maya === (int) $maya_team[0]['id'], 'maya is first when she is the viewer' );
you_ok(
	array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( $maya_team[0] ),
	'team row keys unchanged'
);

wp_set_current_user( $jabbar );
$jabbar_team = team();
you_ok( $jabbar === (int) $jabbar_team[0]['id'], 'jabbar is first when he is the viewer' );

$got = get_status( $maya );
you_ok(
	array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( $got ),
	'get_status shape unchanged'
);

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'YOU PHP FAILED' : 'YOU PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
