<?php
require __DIR__ . '/lib.php';

use function OneNight\TeamStatus\{get_status, team};

$maya = ts_user( 'maya' );
$leo  = ts_user( 'leo' );

function ts_call( string $method, string $route, array $body = array() ): array {
	$request = new WP_REST_Request( $method, '/team-status/v1' . $route );
	$request->set_body_params( $body );
	$response = rest_do_request( $request );
	return array( $response->get_status(), $response->get_data() );
}

foreach ( array( 0 => 401, ts_user( 'sam' ) => 403 ) as $user => $code ) {
	wp_set_current_user( $user );
	ts_same( $code, ts_call( 'GET', '/team' )[0], "GET /team as user $user" );
	ts_same( $code, ts_call( 'POST', '/status', array( 'status' => 'focus' ) )[0], "POST /status as user $user" );
}

wp_set_current_user( $maya );
ts_same( array( 200, team() ), ts_call( 'GET', '/team' ), 'GET /team' );
$answer = ts_call( 'POST', '/status', array( 'status' => 'shipping', 'note' => 'v1', 'minutes' => 60, 'user_id' => $leo, 'id' => $leo ) );
ts_same( array( 200, get_status( $maya ) ), $answer, 'POST /status answers with the saved status' );
ts_same( 'shipping', get_status( $maya )['key'], 'saved for the current user' );
ts_same( 'around', get_status( $leo )['key'], 'nobody else can be changed' );
ts_same( 400, ts_call( 'POST', '/status', array( 'status' => 'nope' ) )[0], 'unknown status' );
ts_same( 400, ts_call( 'POST', '/status', array( 'status' => 'brb', 'minutes' => 7 ) )[0], 'unknown duration' );
ts_same( 400, ts_call( 'POST', '/status' )[0], 'missing status' );

ts_finish();
