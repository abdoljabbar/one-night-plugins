<?php
/**
 * Front-end tracker. Stays off for admins, DNT, and the customizer.
 *
 * @package OneNight\ScrollMeter
 */

namespace OneNight\ScrollMeter;

defined( 'ABSPATH' ) || exit;

/**
 * True when this request may load the beacon script.
 */
function visitor_is_trackable(): bool {
	if ( is_customize_preview() ) {
		return false;
	}
	return ! should_skip_tracking();
}

/**
 * Localize a nonce and the REST URL. No visitor identifier.
 */
function enqueue_front(): void {
	if ( is_admin() || is_customize_preview() ) {
		return;
	}

	$settings = settings();
	$track    = visitor_is_trackable();
	$progress = ! empty( $settings['progress'] ) && is_singular();
	$tall     = ! empty( $settings['tall'] ) && is_singular();
	if ( ! $track && ! $progress && ! $tall ) {
		return;
	}

	wp_enqueue_script(
		'scroll-meter',
		plugins_url( 'assets/scroll-meter.js', PLUGIN_FILE ),
		array(),
		VERSION,
		true
	);
	wp_enqueue_style(
		'scroll-meter',
		plugins_url( 'assets/scroll-meter.css', PLUGIN_FILE ),
		array(),
		VERSION
	);
	wp_localize_script(
		'scroll-meter',
		'scrollMeter',
		array(
			'endpoint' => esc_url_raw( rest_url( REST_NAMESPACE . '/beacon' ) ),
			'nonce'    => wp_create_nonce( NONCE_ACTION ),
			'postId'   => is_singular() ? (int) get_queried_object_id() : 0,
			'track'    => $track,
			'toast'    => $track && ! empty( $settings['toast'] ),
			'progress' => $progress,
			'tall'     => $tall,
			'strings'  => array(
				'toast'    => __( 'You scrolled %s', 'scroll-meter' ),
				'progress' => __( 'Reading progress', 'scroll-meter' ),
				'tall'     => __( 'This page is %s tall.', 'scroll-meter' ),
			),
		)
	);
}
