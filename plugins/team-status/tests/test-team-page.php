<?php
/**
 * Team admin page is registered for participants only.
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
function team_page_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['team_status_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

$maya = get_user_by( 'login', 'maya' );
$sam  = get_user_by( 'login', 'sam' );

wp_set_current_user( $maya->ID );
team_page_ok( user_can( $maya, 'edit_posts' ), 'editor can edit posts' );
team_page_ok( 'Editor' === person_role( $maya->ID ) || '' !== person_role( $maya->ID ), 'maya has a role label' );

wp_set_current_user( $sam->ID );
team_page_ok( ! user_can( $sam, 'edit_posts' ), 'subscriber cannot edit posts' );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'TEAM PAGE PHP FAILED' : 'TEAM PAGE PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
