<?php
/**
 * Repeating schedules stay inside _team_status_choice.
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
function repeat_ok( bool $ok, string $msg ): void {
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

repeat_ok( true === set_status( $maya, 'around', 'desk' ), 'base status saves' );

$bad = set_plan( $maya, 'lunch', 'Canteen', time() + 3600, 30, '', false, '', '', 'monthly' );
repeat_ok( is_wp_error( $bad ) && 400 === (int) $bad->get_error_data()['status'], 'unknown repeat is 400' );

$due = time() - 5;
repeat_ok( true === set_plan( $maya, 'lunch', 'Canteen', $due + 3600, 30, '', false, '', '', 'daily' ), 'daily plan saves' );
$plan = current_plan( $maya );
repeat_ok( 'lunch' === $plan['key'] && 'daily' === $plan['repeat'], 'daily repeat is stored' );

$stored               = read_choice( $maya );
$stored['plan']['at'] = $due;
update_user_meta( $maya, META_CHOICE, $stored );
repeat_ok( true === apply_due_plan( $maya ), 'due repeating plan applies' );
repeat_ok( 'lunch' === get_status( $maya )['key'], 'due plan becomes the live status' );

$next = current_plan( $maya );
repeat_ok( 'lunch' === $next['key'] && 'daily' === $next['repeat'], 'next daily plan is queued' );
repeat_ok( $next['at'] > time(), 'next daily plan is still in the future' );
try {
	$expect = ( new \DateTimeImmutable( '@' . $due ) )->setTimezone( wp_timezone() )->modify( '+1 day' )->getTimestamp();
} catch ( \Exception $e ) {
	$expect = 0;
}
repeat_ok( $expect === (int) $next['at'], 'next daily plan is one day later' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );
set_status( $maya, 'around', 'desk' );
$due = time() - 5;
set_plan( $maya, 'shipping', 'tonight', $due + 7200, 60, '', true, '', '', 'weekly' );
$stored               = read_choice( $maya );
$stored['plan']['at'] = $due;
update_user_meta( $maya, META_CHOICE, $stored );
apply_due_plan( $maya );
$week = current_plan( $maya );
repeat_ok( 'shipping' === $week['key'] && 'weekly' === $week['repeat'], 'weekly plan rolls forward' );
try {
	$week_expect = ( new \DateTimeImmutable( '@' . $due ) )->setTimezone( wp_timezone() )->modify( '+1 week' )->getTimestamp();
} catch ( \Exception $e ) {
	$week_expect = 0;
}
repeat_ok( $week_expect === (int) $week['at'], 'next weekly plan is one week later' );

$live = get_status( $maya );
repeat_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( $live ), 'get_status stays five keys' );
repeat_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
repeat_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'REPEAT PHP FAILED' : 'REPEAT PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
