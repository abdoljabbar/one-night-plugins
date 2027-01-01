<?php
/**
 * Block editor sidebar and classic meta box.
 *
 * @package OneNight\PromiseKeeper
 */

namespace OneNight\PromiseKeeper;

defined( 'ABSPATH' ) || exit;

/**
 * Gutenberg sidebar. Phrases are localized so the script can warn while typing.
 */
function enqueue_editor(): void {
	if ( ! can_view() ) {
		return;
	}
	wp_enqueue_style(
		'promise-keeper-editor',
		plugins_url( 'assets/admin.css', PLUGIN_FILE ),
		array(),
		VERSION
	);
	wp_enqueue_script(
		'promise-keeper-editor',
		plugins_url( 'assets/editor.js', PLUGIN_FILE ),
		array( 'wp-plugins', 'wp-edit-post', 'wp-element', 'wp-data', 'wp-i18n' ),
		VERSION,
		true
	);
	wp_localize_script(
		'promise-keeper-editor',
		'promiseKeeperEditor',
		array(
			'phrases' => phrases(),
			'rest'    => esc_url_raw( rest_url( REST_NS ) ),
			'nonce'   => wp_create_nonce( 'wp_rest' ),
			'strings' => array(
				'title'   => __( 'Promise Keeper', 'promise-keeper' ),
				'ok'      => __( 'No promises spotted in this draft. Suspicious.', 'promise-keeper' ),
				'warn'    => __( 'This post still contains a promise.', 'promise-keeper' ),
				'unknown' => __( 'Unknown age (drafts have not happened yet).', 'promise-keeper' ),
			),
		)
	);
}

/**
 * Classic editor fallback.
 */
function register_metabox(): void {
	if ( ! can_view() ) {
		return;
	}
	add_meta_box(
		'promise_keeper_box',
		__( 'Promise Keeper', 'promise-keeper' ),
		__NAMESPACE__ . '\\render_metabox',
		array( 'post', 'page' ),
		'side',
		'high'
	);
}

/**
 * @param \WP_Post $post Post.
 */
function render_metabox( $post ): void {
	if ( ! $post instanceof \WP_Post ) {
		return;
	}
	$hits = find_promises( (string) $post->post_content, phrases() );
	echo '<div id="promise-keeper-box" class="pk-box">';
	if ( ! $hits ) {
		echo '<p>' . esc_html__( 'No promises spotted in this draft. Suspicious.', 'promise-keeper' ) . '</p>';
	} else {
		$when = (int) get_post_time( 'U', true, $post );
		echo '<p>' . esc_html__( 'This post still contains a promise.', 'promise-keeper' ) . '</p>';
		echo '<ul>';
		foreach ( $hits as $hit ) {
			echo '<li><strong>' . esc_html( $hit['phrase'] ) . '</strong> — ' . esc_html( $when > 0 ? age_line( $when ) : __( 'Unknown age (drafts have not happened yet).', 'promise-keeper' ) ) . '</li>';
		}
		echo '</ul>';
	}
	echo '</div>';
}
