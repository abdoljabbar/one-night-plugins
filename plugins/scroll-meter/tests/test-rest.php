<?php
/**
 * Beacon nonce, caps, and rate limit.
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
function rest_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['scroll_meter_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

/**
 * @param array<string, mixed>  $params  Body.
 * @param array<string, string> $headers Headers.
 * @return array{0: int, 1: mixed}
 */
function sm_beacon( array $params, array $headers = array() ): array {
	$request = new \WP_REST_Request( 'POST', '/scroll-meter/v1/beacon' );
	foreach ( $params as $key => $value ) {
		$request->set_param( $key, $value );
	}
	foreach ( $headers as $key => $value ) {
		$request->set_header( $key, $value );
	}
	$response = rest_do_request( $request );
	return array( $response->get_status(), $response->get_data() );
}

wipe();
wp_set_current_user( 0 );
unset( $_SERVER['HTTP_DNT'], $_SERVER['HTTP_SEC_GPC'] );

$denied = sm_beacon( array( 'px' => 1200 ) );
rest_ok( 401 === $denied[0] || 403 === $denied[0], 'missing nonce is rejected' );

$bad = sm_beacon( array( 'px' => 1200, 'nonce' => 'nope' ) );
rest_ok( 401 === $bad[0] || 403 === $bad[0], 'bad nonce is rejected' );

$nonce  = wp_create_nonce( NONCE_ACTION );
$ok     = sm_beacon( array( 'px' => 1200, 'post_id' => 0, 'depth' => 0.3, 'nonce' => $nonce ) );
rest_ok( 200 === $ok[0], 'valid nonce records' );
rest_ok( is_array( $ok[1] ) && ! empty( $ok[1]['ok'] ) && empty( $ok[1]['skipped'] ), 'recorded payload' );
rest_ok( 1200 === state()['total_px'], 'pixels landed' );

$again = sm_beacon( array( 'px' => 800, 'nonce' => $nonce ) );
rest_ok( 429 === $again[0], 'second ping is rate-limited' );
rest_ok( 1200 === state()['total_px'], 'rate limit records nothing' );

clear_rate();
$capped = sm_beacon( array( 'px' => PX_PER_REQUEST + 900, 'nonce' => $nonce ) );
rest_ok( 200 === $capped[0], 'oversize ping is accepted' );
rest_ok( ( 1200 + PX_PER_REQUEST ) === state()['total_px'], 'REST caps pixels per request' );

clear_rate();
$header = sm_beacon(
	array(
		'px'      => 400,
		'nonce'   => $nonce,
	),
	array( 'X-WP-Nonce' => $nonce )
);
rest_ok( 200 === $header[0], 'header nonce also works' );
rest_ok( ( 1200 + PX_PER_REQUEST + 400 ) === state()['total_px'], 'header nonce added pixels' );

clear_rate();
$phone = sm_beacon(
	array(
		'px'    => 300,
		'vw'    => 375,
		'nonce' => $nonce,
	)
);
rest_ok( 200 === $phone[0], 'viewport ping' );
rest_ok( 300 === state()['viewports']['phone']['px'], 'phone pixels from inner width' );
rest_ok( 0 === state()['viewports']['desktop']['px'], 'desktop untouched by a phone ping' );

$lab_id = wp_insert_post(
	array(
		'post_title'   => 'Meter Lab Rest',
		'post_status'  => 'publish',
		'post_content' => 'A lead is coming.',
	)
);
rest_ok( $lab_id > 0, 'published a lab post' );
save_lab( (int) $lab_id, true, 'Alpha rest lead.', 'Beta rest lead.' );
clear_rate();
$armed = sm_beacon(
	array(
		'px'      => 500,
		'post_id' => (int) $lab_id,
		'depth'   => 0.5,
		'arm'     => 'a',
		'nonce'   => $nonce,
	)
);
rest_ok( 200 === $armed[0], 'lab ping is accepted' );
rest_ok( 500 === lab_get( (int) $lab_id )['a_px'], 'REST records arm A' );
rest_ok( 0 === lab_get( (int) $lab_id )['b_px'], 'arm B stays empty' );
clear_rate();
$other = sm_beacon(
	array(
		'px'      => 200,
		'post_id' => (int) $lab_id,
		'depth'   => 1,
		'arm'     => 'nope',
		'nonce'   => $nonce,
	)
);
rest_ok( 200 === $other[0], 'junk arm ping is accepted' );
rest_ok( 500 === lab_get( (int) $lab_id )['a_px'] && 0 === lab_get( (int) $lab_id )['b_px'], 'junk arm stores no lab miles' );
wp_delete_post( (int) $lab_id, true );

wipe();

$failed = (int) $GLOBALS['scroll_meter_test_failures'];
echo esc_html( $failed ? 'REST PHP FAILED' : 'REST PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
