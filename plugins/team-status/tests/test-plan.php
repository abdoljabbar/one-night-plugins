<?php
/**
 * Scheduled statuses stay inside _team_status_choice.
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
function plan_ok( bool $ok, string $msg ): void {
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

plan_ok( true === set_status( $maya, 'around', 'desk' ), 'base status saves' );
$queued = set_plan( $maya, 'lunch', 'Canteen', time() + 3600, 30, '', false );
plan_ok( true === $queued, 'future plan saves' );
$plan = current_plan( $maya );
plan_ok( 'lunch' === $plan['key'] && $plan['at'] > time(), 'plan is queued' );
$live = get_status( $maya );
plan_ok( 'around' === $live['key'] && 5 === count( $live ), 'get_status stays current until due' );
plan_ok( false === apply_due_plan( $maya ), 'future plan is not applied yet' );
plan_ok( 'around' === get_status( $maya )['key'], 'live status unchanged before due' );

$stored               = read_choice( $maya );
$stored['plan']['at'] = time() - 5;
update_user_meta( $maya, META_CHOICE, $stored );
plan_ok( true === apply_due_plan( $maya ), 'due plan applies' );
plan_ok( 'lunch' === get_status( $maya )['key'], 'due plan becomes the live status' );
plan_ok( array() === current_plan( $maya ), 'applied plan is cleared' );

$bad = set_plan( $maya, 'lunch', '', time() + 60, 7, '', false );
plan_ok( is_wp_error( $bad ) && 400 === (int) $bad->get_error_data()['status'], 'plan minutes 7 is 400' );

set_plan( $maya, 'shipping', 'tonight', time() + 7200, 60, '', true );
set_status( $maya, 'focus', 'heads down' );
$kept = current_plan( $maya );
plan_ok( 'shipping' === $kept['key'], 'saving a status keeps the scheduled one' );
plan_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
plan_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'PLAN PHP FAILED' : 'PLAN PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
