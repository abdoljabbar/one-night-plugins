<?php
/**
 * Optional kept notice on published posts and pages. Off by default.
 *
 * @package OneNight\PromiseKeeper
 */

namespace OneNight\PromiseKeeper;

defined( 'ABSPATH' ) || exit;

/**
 * Front CSS only when the notice is on and this is a post or page.
 */
function enqueue_front(): void {
	if ( is_admin() ) {
		return;
	}
	if ( empty( settings()['notice'] ) ) {
		return;
	}
	if ( ! is_singular( array( 'post', 'page' ) ) ) {
		return;
	}
	wp_enqueue_style(
		'promise-keeper-front',
		plugins_url( 'assets/front.css', PLUGIN_FILE ),
		array(),
		VERSION
	);
}

/**
 * Prepend the kept notice. No sentence, no visitor data.
 *
 * @param string $content Post content.
 */
function filter_kept_notice( $content ) {
	if ( ! is_string( $content ) ) {
		return $content;
	}
	if ( empty( settings()['notice'] ) ) {
		return $content;
	}
	if ( ! is_singular( array( 'post', 'page' ) ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	$post = get_post();
	if ( ! $post instanceof \WP_Post ) {
		return $content;
	}
	$note = kept_notice_markup( (int) $post->ID );
	if ( '' === $note ) {
		return $content;
	}
	return $note . $content;
}
