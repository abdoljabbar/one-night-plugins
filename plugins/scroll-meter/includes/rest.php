<?php
/**
 * Public beacon. Nonce + rate limit; never stores who sent it.
 *
 * @package OneNight\ScrollMeter
 */

namespace OneNight\ScrollMeter;

defined( 'ABSPATH' ) || exit;

/**
 * Register POST /beacon under scroll-meter/v1.
 */
function register_routes(): void {
	register_rest_route(
		REST_NAMESPACE,
		'/beacon',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_beacon',
			'permission_callback' => __NAMESPACE__ . '\\rest_can_beacon',
			'args'                => array(
				'px'      => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
				'post_id' => array(
					'type'              => 'integer',
					'default'           => 0,
					'sanitize_callback' => 'absint',
				),
				'depth'   => array(
					'type'    => 'number',
					'default' => 0,
				),
				'nonce'   => array(
					'type'              => 'string',
					'default'           => '',
					'sanitize_callback' => 'sanitize_text_field',
				),
				'vw'      => array(
					'type'              => 'integer',
					'default'           => 0,
					'sanitize_callback' => 'absint',
				),
				'arm'     => array(
					'type'              => 'string',
					'default'           => '',
					'sanitize_callback' => __NAMESPACE__ . '\\sanitize_lab_arm',
				),
			),
		)
	);
}

/**
 * Nonce in the REST header or the body. sendBeacon cannot set headers.
 *
 * @param \WP_REST_Request $request Request.
 */
function rest_can_beacon( \WP_REST_Request $request ): bool {
	$nonce = $request->get_header( 'X-WP-Nonce' );
	if ( ! is_string( $nonce ) || '' === $nonce ) {
		$nonce = (string) $request->get_param( 'nonce' );
	}
	if ( '' === $nonce ) {
		return false;
	}
	return (bool) wp_verify_nonce( $nonce, NONCE_ACTION );
}

/**
 * Skip recording when the visitor asked not to be measured, or is an admin.
 */
function should_skip_tracking(): bool {
	if ( isset( $_SERVER['HTTP_DNT'] ) && '1' === (string) $_SERVER['HTTP_DNT'] ) {
		return true;
	}
	if ( isset( $_SERVER['HTTP_SEC_GPC'] ) && '1' === (string) $_SERVER['HTTP_SEC_GPC'] ) {
		return true;
	}
	if ( is_user_logged_in() && current_user_can( 'manage_options' ) ) {
		return true;
	}
	return false;
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_beacon( \WP_REST_Request $request ) {
	if ( should_skip_tracking() ) {
		$reason = 'admin';
		if ( isset( $_SERVER['HTTP_DNT'] ) && '1' === (string) $_SERVER['HTTP_DNT'] ) {
			$reason = 'dnt';
		} elseif ( isset( $_SERVER['HTTP_SEC_GPC'] ) && '1' === (string) $_SERVER['HTTP_SEC_GPC'] ) {
			$reason = 'gpc';
		}
		note_skip( $reason );
		return rest_ensure_response(
			array(
				'ok'      => true,
				'skipped' => true,
			)
		);
	}

	$px      = (int) $request->get_param( 'px' );
	$post_id = (int) $request->get_param( 'post_id' );
	$depth   = (float) $request->get_param( 'depth' );
	if ( $post_id > 0 && post_is_paused( $post_id ) ) {
		note_skip( 'pause' );
		return rest_ensure_response(
			array(
				'ok'      => true,
				'skipped' => true,
			)
		);
	}
	if ( $depth < 0.0 ) {
		$depth = 0.0;
	}
	if ( $depth > 1.0 ) {
		$depth = 1.0;
	}
	if ( $px <= 0 ) {
		note_skip( 'empty' );
		return rest_ensure_response(
			array(
				'ok'      => true,
				'skipped' => true,
			)
		);
	}
	if ( $px > PX_PER_REQUEST ) {
		$px = PX_PER_REQUEST;
	}
	if ( ! rate_allows( $px ) ) {
		return new \WP_Error(
			'scroll_meter_slow',
			__( 'Easy. The meter already heard you.', 'scroll-meter' ),
			array( 'status' => 429 )
		);
	}

	record( $px, $post_id, $depth, viewport_from_width( (int) $request->get_param( 'vw' ) ) );
	record_lab( $post_id, sanitize_lab_arm( $request->get_param( 'arm' ) ), $px, $depth );

	return rest_ensure_response(
		array(
			'ok'      => true,
			'skipped' => false,
		)
	);
}
