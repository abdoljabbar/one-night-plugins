<?php
/**
 * Optional kept and owed notices on published posts and pages. Off by default.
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
	if ( ! is_singular( array( 'post', 'page' ) ) ) {
		return;
	}
	$settings = settings();
	$post_id  = (int) get_queried_object_id();
	if ( empty( $settings['notice'] ) && empty( $settings['owed'] ) && '' === fulfil_markup( $post_id ) && '' === point_markup( $post_id ) ) {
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

/**
 * Prepend the owed notice. No sentence, no visitor data.
 *
 * @param string $content Post content.
 */
function filter_owed_notice( $content ) {
	static $done = array();
	if ( ! is_string( $content ) ) {
		return $content;
	}
	if ( empty( settings()['owed'] ) ) {
		return $content;
	}
	if ( ! is_singular( array( 'post', 'page' ) ) ) {
		return $content;
	}
	$post = get_post();
	if ( ! $post instanceof \WP_Post ) {
		return $content;
	}
	$post_id = (int) $post->ID;
	if ( isset( $done[ $post_id ] ) ) {
		return $content;
	}
	$note = owed_notice_markup( $post_id );
	if ( '' === $note ) {
		return $content;
	}
	$done[ $post_id ] = true;
	return $note . $content;
}

/**
 * Append public keep stamps. No original sentence, no visitor data.
 *
 * @param string $content Post content.
 */
function filter_fulfil_note( $content ) {
	static $done = array();
	if ( ! is_string( $content ) ) {
		return $content;
	}
	if ( ! is_singular( array( 'post', 'page' ) ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	$post = get_post();
	if ( ! $post instanceof \WP_Post ) {
		return $content;
	}
	$post_id = (int) $post->ID;
	if ( isset( $done[ $post_id ] ) ) {
		return $content;
	}
	$note = fulfil_markup( $post_id );
	if ( '' === $note ) {
		return $content;
	}
	$done[ $post_id ] = true;
	return $content . $note;
}

/**
 * Append answer pointers. No original sentence, no visitor data.
 *
 * @param string $content Post content.
 */
function filter_point_note( $content ) {
	static $done = array();
	if ( ! is_string( $content ) ) {
		return $content;
	}
	if ( ! is_singular( array( 'post', 'page' ) ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	$post = get_post();
	if ( ! $post instanceof \WP_Post ) {
		return $content;
	}
	$post_id = (int) $post->ID;
	if ( isset( $done[ $post_id ] ) ) {
		return $content;
	}
	$note = point_markup( $post_id );
	if ( '' === $note ) {
		return $content;
	}
	$done[ $post_id ] = true;
	return $content . $note;
}
