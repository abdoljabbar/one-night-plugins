<?php
/**
 * Duration whitelist, today/week helpers, clocks.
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
function duration_ok( bool $ok, string $msg ): void {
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

duration_ok( true === allowed_minutes( 0 ), 'zero is allowed' );
duration_ok( true === allowed_minutes( 15 ), 'fifteen is allowed' );
duration_ok( true === allowed_minutes( 240 ), 'four hours still allowed' );
duration_ok( true === allowed_minutes( 45 ), 'forty-five is allowed' );
duration_ok( false === allowed_minutes( 7 ), 'seven still rejected' );

$bad = set_status( $maya, 'lunch', '', 7 );
duration_ok( is_wp_error( $bad ) && 'team_status_bad_minutes' === $bad->get_error_code(), 'set_status 7 is 400' );

duration_ok( true === set_status( $maya, 'lunch', 'Pizza', 15 ), 'fifteen minutes saves' );
$got = get_status( $maya );
duration_ok( $got['expires'] > time() && $got['expires'] <= time() + 16 * 60, 'expires about 15 minutes out' );

$today = minutes_until_label( 'today' );
duration_ok( $today >= 15 && $today <= 1440, 'today is a sane remaining window' );
$week = minutes_until_label( 'week' );
duration_ok( $week >= 15 && $week <= 10080, 'week is a sane remaining window' );

duration_ok( '0' === minutes_select_value( 0 ), 'no expiry maps to zero' );
$fifteen = minutes_select_value( time() + 15 * 60 + 5 );
if ( abs( 15 - $today ) <= 3 ) {
	duration_ok( 'today' === $fifteen, 'fifteen minutes maps to 15' );
} else {
	duration_ok( '15' === $fifteen, 'fifteen minutes maps to 15' );
}
$preset = 240;
foreach ( array( 60, 120, 240, 30 ) as $candidate ) {
	if ( abs( $candidate - $today ) > 3 && abs( $candidate - $week ) > 10 ) {
		$preset = $candidate;
		break;
	}
}
duration_ok( minutes_select_value( time() + $preset * 60 + 5 ) === (string) $preset, 'a numeric duration preset maps to itself' );
duration_ok( 'today' === minutes_select_value( time() + $today * 60 ), 'today remaining maps to today' );
duration_ok( true === set_status( $maya, 'lunch', 'Three hours', 180 ), 'one hundred eighty minutes saves' );
$got = get_status( $maya );
duration_ok( 'custom' === minutes_select_value( (int) $got['expires'] ), 'non-preset minutes map to custom' );

mark_seen( $maya );
$clocks = team_clocks();
duration_ok( isset( $clocks[ (string) $maya ] ) && $clocks[ (string) $maya ] === $got['expires'], 'clocks expose expiry' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'DURATION PHP FAILED' : 'DURATION PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
