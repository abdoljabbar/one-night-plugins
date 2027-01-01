<?php
/**
 * Extra scheduled statuses stay inside _team_status_choice.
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
function queue_ok( bool $ok, string $msg ): void {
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

queue_ok( true === set_status( $maya, 'around', 'desk' ), 'base status saves' );
$first = add_queue( $maya, 'lunch', 'Canteen', time() + 3600, 30 );
queue_ok( is_wp_error( $first ) && 400 === (int) $first->get_error_data()['status'], 'queue without a next plan is 400' );

queue_ok( true === set_plan( $maya, 'lunch', 'Canteen', time() + 3600, 30 ), 'next plan saves' );
queue_ok( true === add_queue( $maya, 'shipping', 'tonight', time() + 7200, 60 ), 'extra plan saves' );
$plan  = current_plan( $maya );
$extra = current_queue( $maya );
queue_ok( 'lunch' === $plan['key'], 'next plan stays lunch' );
queue_ok( 1 === count( $extra ) && 'shipping' === $extra[0]['key'], 'shipping sits in the queue' );

$dup = add_queue( $maya, 'focus', 'same slot', (int) $plan['at'], 15 );
queue_ok( is_wp_error( $dup ) && 400 === (int) $dup->get_error_data()['status'], 'duplicate time is 400' );

$bad = add_queue( $maya, 'lunch', '', time() + 10800, 7 );
queue_ok( is_wp_error( $bad ) && 400 === (int) $bad->get_error_data()['status'], 'queue minutes 7 is 400' );

set_status( $maya, 'focus', 'heads down' );
queue_ok( 'lunch' === current_plan( $maya )['key'], 'saving a status keeps the next plan' );
queue_ok( 'shipping' === current_queue( $maya )[0]['key'], 'saving a status keeps the queue' );

$stored               = read_choice( $maya );
$stored['plan']['at'] = time() - 5;
update_user_meta( $maya, META_CHOICE, $stored );
queue_ok( true === apply_due_plan( $maya ), 'due plan applies and promotes the queue' );
queue_ok( 'lunch' === get_status( $maya )['key'], 'due plan becomes the live status' );
queue_ok( 'shipping' === current_plan( $maya )['key'], 'queued shipping becomes the next plan' );
queue_ok( array() === current_queue( $maya ), 'promoted queue is empty' );

$live = get_status( $maya );
queue_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( $live ), 'get_status stays five keys' );
queue_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
queue_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'QUEUE PHP FAILED' : 'QUEUE PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
