<?php
/**
 * Hub helpers: initials, colours, online count. Leaves no extra meta keys.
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
function test_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['team_status_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

test_ok( array( 'around', 'brb', 'focus', 'call', 'shipping', 'lunch' ) === array_keys( statuses() ), 'locked status keys stay six' );
test_ok( '?' === initials( '' ), 'empty name' );
test_ok( 'MA' === initials( 'Maya' ), 'single word initials' );
test_ok( 'JB' === initials( 'Jabbar Bakhshande' ), 'two word initials' );
test_ok( 'سش' === initials( 'سارا شفیعی' ), 'multibyte initials' );
test_ok( 47 === avatar_hue( 1 ), 'stable hue' );
test_ok( 0 === online_count(), 'nobody online after reset' );

$maya = (int) get_user_by( 'login', 'maya' )->ID;
mark_seen( $maya );
test_ok( 1 === online_count(), 'one person online' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'HUB PHP FAILED' : 'HUB PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
