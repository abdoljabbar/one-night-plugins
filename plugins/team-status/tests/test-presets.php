<?php
/**
 * Extra status presets and custom statuses.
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
function presets_ok( bool $ok, string $msg ): void {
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

presets_ok( 6 === count( statuses() ), 'locked catalogue stays six' );
presets_ok( isset( extra_statuses()['vacation'] ), 'vacation is extra' );
presets_ok( true === set_status( $maya, 'vacation', 'Bali' ), 'extra preset saves' );

$got = get_status( $maya );
presets_ok( 'vacation' === $got['key'] && '🌴' === $got['emoji'] && 'Vacation' === $got['label'] && 'Bali' === $got['note'], 'extra preset round-trip' );
presets_ok( 5 === count( $got ), 'get_status still returns five keys' );

presets_ok( true === set_status( $maya, 'custom', 'On a train', 0, '🚂', 'Commuting north' ), 'custom saves' );
$got = get_status( $maya );
presets_ok( 'custom' === $got['key'] && '🚂' === $got['emoji'] && 'Commuting north' === $got['label'], 'custom emoji and label' );

$bad = set_status( $maya, 'nope' );
presets_ok( is_wp_error( $bad ) && 'team_status_bad_status' === $bad->get_error_code(), 'unknown still 400' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'PRESETS PHP FAILED' : 'PRESETS PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
