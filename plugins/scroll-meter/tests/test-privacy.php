<?php
/**
 * Admins, Do Not Track, and Global Privacy Control skip the meter.
 *
 * @package OneNight\ScrollMeter
 */

namespace OneNight\ScrollMeter;

defined( 'ABSPATH' ) || exit;

$GLOBALS['scroll_meter_test_failures'] = 0;

/**
 * @param bool   $ok  Condition.
 * @param string $msg Label.
 */
function privacy_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['scroll_meter_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

/**
 * @param array<string, mixed> $params Body.
 * @return array{0: int, 1: mixed}
 */
function sm_privacy_beacon( array $params ): array {
	$request = new \WP_REST_Request( 'POST', '/scroll-meter/v1/beacon' );
	foreach ( $params as $key => $value ) {
		$request->set_param( $key, $value );
	}
	$response = rest_do_request( $request );
	return array( $response->get_status(), $response->get_data() );
}

wipe();
unset( $_SERVER['HTTP_DNT'], $_SERVER['HTTP_SEC_GPC'] );

$jabbar = get_user_by( 'login', 'jabbar' );
$maya   = get_user_by( 'login', 'maya' );
$sam    = get_user_by( 'login', 'sam' );
privacy_ok( $jabbar && $maya && $sam, 'sandbox users exist' );

wp_set_current_user( (int) $jabbar->ID );
privacy_ok( true === should_skip_tracking(), 'admin is skipped' );
privacy_ok( false === visitor_is_trackable(), 'admin is not trackable' );
$nonce = wp_create_nonce( NONCE_ACTION );
$admin = sm_privacy_beacon( array( 'px' => 9000, 'nonce' => $nonce ) );
privacy_ok( 200 === $admin[0], 'admin beacon is a quiet 200' );
privacy_ok( is_array( $admin[1] ) && ! empty( $admin[1]['skipped'] ), 'admin beacon skipped' );
privacy_ok( 0 === state()['total_px'], 'admin pixels are not stored' );
privacy_ok( state()['skips']['admin'] >= 1, 'admin skip counted' );

wp_set_current_user( (int) $maya->ID );
privacy_ok( false === should_skip_tracking(), 'editor is tracked unless DNT' );

$paused_id = wp_insert_post(
	array(
		'post_title'   => 'Paused privacy post',
		'post_status'  => 'publish',
		'post_content' => 'This is coming from a paused page.',
	)
);
privacy_ok( $paused_id > 0, 'published a pause fixture' );
privacy_ok( false === post_is_paused( (int) $paused_id ), 'posts start unpaused' );
$_POST['scroll_meter_pause_nonce'] = wp_create_nonce( 'scroll_meter_pause_' . (int) $paused_id );
$_POST['scroll_meter_pause']       = '1';
save_post_pause( (int) $paused_id, get_post( $paused_id ), true );
unset( $_POST['scroll_meter_pause_nonce'], $_POST['scroll_meter_pause'] );
privacy_ok( true === post_is_paused( (int) $paused_id ), 'pause flag sticks' );
wp_set_current_user( 0 );
unset( $_SERVER['HTTP_DNT'], $_SERVER['HTTP_SEC_GPC'] );
$nonce = wp_create_nonce( NONCE_ACTION );
$pause = sm_privacy_beacon(
	array(
		'px'      => 9000,
		'post_id' => (int) $paused_id,
		'nonce'   => $nonce,
	)
);
privacy_ok( 200 === $pause[0], 'paused beacon is a quiet 200' );
privacy_ok( is_array( $pause[1] ) && ! empty( $pause[1]['skipped'] ), 'paused beacon skipped' );
privacy_ok( 0 === state()['total_px'], 'paused pixels are not stored' );
privacy_ok( state()['skips']['pause'] >= 1, 'pause skip counted' );
set_post_paused( (int) $paused_id, false );
privacy_ok( false === post_is_paused( (int) $paused_id ), 'pause can clear' );
wp_delete_post( (int) $paused_id, true );

wp_set_current_user( 0 );
$_SERVER['HTTP_DNT'] = '1';
privacy_ok( true === should_skip_tracking(), 'DNT skips' );
$nonce = wp_create_nonce( NONCE_ACTION );
$dnt   = sm_privacy_beacon( array( 'px' => 9000, 'nonce' => $nonce ) );
privacy_ok( is_array( $dnt[1] ) && ! empty( $dnt[1]['skipped'] ), 'DNT beacon skipped' );
privacy_ok( 0 === state()['total_px'], 'DNT pixels are not stored' );
privacy_ok( state()['skips']['dnt'] >= 1, 'DNT skip counted' );
unset( $_SERVER['HTTP_DNT'] );

$_SERVER['HTTP_SEC_GPC'] = '1';
privacy_ok( true === should_skip_tracking(), 'GPC skips' );
unset( $_SERVER['HTTP_SEC_GPC'] );

wp_set_current_user( (int) $sam->ID );
privacy_ok( false === should_skip_tracking(), 'subscriber is not an admin skip' );
privacy_ok( false === can_view(), 'subscriber cannot view the dashboard' );

wp_set_current_user( (int) $maya->ID );
privacy_ok( true === can_view(), 'editor can view' );
privacy_ok( false === can_manage(), 'editor cannot change settings' );

wp_set_current_user( (int) $jabbar->ID );
privacy_ok( true === can_manage(), 'admin can change settings' );

wp_set_current_user( 0 );
wipe();

$failed = (int) $GLOBALS['scroll_meter_test_failures'];
echo esc_html( $failed ? 'PRIVACY PHP FAILED' : 'PRIVACY PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
