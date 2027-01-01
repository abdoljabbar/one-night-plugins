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
 * True when this view may send a beacon. Paused posts stay silent.
 */
function current_view_is_trackable(): bool {
	if ( ! visitor_is_trackable() ) {
		return false;
	}
	if ( is_singular() && post_is_paused( (int) get_queried_object_id() ) ) {
		return false;
	}
	return true;
}

/**
 * Localize a nonce and the REST URL. No visitor identifier.
 */
function enqueue_front(): void {
	if ( is_admin() || is_customize_preview() ) {
		return;
	}

	$settings = settings();
	$post_id  = is_singular() ? (int) get_queried_object_id() : 0;
	$track    = current_view_is_trackable();
	$progress = ! empty( $settings['progress'] ) && is_singular();
	$tall     = ! empty( $settings['tall'] ) && is_singular();
	$badge    = ! empty( $settings['badge'] ) && is_singular();
	$lab      = $post_id > 0 && post_has_lab( $post_id );
	$notes    = $post_id > 0 && post_has_notes( $post_id );
	if ( ! $track && ! $progress && ! $tall && ! $badge && ! $lab && ! $notes ) {
		return;
	}

	wp_enqueue_style(
		'scroll-meter',
		plugins_url( 'assets/scroll-meter.css', PLUGIN_FILE ),
		array(),
		VERSION
	);
	if ( ! $track && ! $progress && ! $tall && ! $notes ) {
		return;
	}

	wp_enqueue_script(
		'scroll-meter',
		plugins_url( 'assets/scroll-meter.js', PLUGIN_FILE ),
		array(),
		VERSION,
		true
	);
	wp_localize_script(
		'scroll-meter',
		'scrollMeter',
		array(
			'endpoint'   => esc_url_raw( rest_url( REST_NAMESPACE . '/beacon' ) ),
			'nonce'      => wp_create_nonce( NONCE_ACTION ),
			'postId'     => $post_id,
			'labArm'     => ( $track && $lab ) ? lab_view_arm( $post_id ) : '',
			'track'      => $track,
			'toast'      => $track && ! empty( $settings['toast'] ),
			'progress'   => $progress,
			'tall'       => $tall,
			'notes'      => $notes ? notes_front( $post_id ) : array(),
			'headsMax'   => HEAD_MAX,
			'lanternMax' => LANTERN_MAX,
			'marks'      => landmark_front(),
			'postTitle'  => $post_id > 0 ? ticket_text( get_the_title( $post_id ) ) : '',
			'next'       => $post_id > 0 ? next_stop_front( $post_id ) : array(
				'id'    => 0,
				'title' => '',
				'url'   => '',
			),
			'ride'       => $post_id > 0 ? ride_front( $post_id ) : array(
				'name'  => '',
				'pitch' => '',
				'here'  => -1,
				'stops' => array(),
			),
			'strings'    => array(
				'toast'           => __( 'You scrolled %s', 'scroll-meter' ),
				'progress'        => __( 'Reading progress', 'scroll-meter' ),
				'tall'            => __( 'This page is %s tall.', 'scroll-meter' ),
				'remain'          => __( '%s left on this page', 'scroll-meter' ),
				'ending'          => __( 'You reached the ending.', 'scroll-meter' ),
				'resume'          => __( 'Continue from %s', 'scroll-meter' ),
				'resumeGo'        => __( 'Continue', 'scroll-meter' ),
				'resumeSkip'      => __( 'Stay here', 'scroll-meter' ),
				'heads'           => __( 'On this page', 'scroll-meter' ),
				'atlas'           => __( 'Page map', 'scroll-meter' ),
				'eta'             => __( 'About %s left', 'scroll-meter' ),
				'etaSec'          => __( '%s s', 'scroll-meter' ),
				'etaMin'          => __( '%s min', 'scroll-meter' ),
				'etaWait'         => __( 'Keep scrolling to estimate the rest', 'scroll-meter' ),
				'doneWalk'        => __( 'This visit walked %s', 'scroll-meter' ),
				'doneClose'       => __( 'Close', 'scroll-meter' ),
				'sessionOver'     => __( 'You scrolled the height of the %s %s×', 'scroll-meter' ),
				'sessionOverDist' => __( 'You scrolled %s %s×', 'scroll-meter' ),
				'sessionPct'      => __( 'You are %s%% of the way to the top of the %s', 'scroll-meter' ),
				'sessionPctDist'  => __( 'You are %s%% of %s', 'scroll-meter' ),
				'moodBrowse'      => __( 'Just browsing', 'scroll-meter' ),
				'moodCurious'     => __( 'Mildly curious', 'scroll-meter' ),
				'moodHooked'      => __( 'Hooked', 'scroll-meter' ),
				'moodStop'        => __( 'Cannot stop', 'scroll-meter' ),
				'moodScholar'     => __( 'Scroll scholar', 'scroll-meter' ),
				'ticket'          => __( 'Boarding pass', 'scroll-meter' ),
				'ticketSvg'       => __( 'Download SVG', 'scroll-meter' ),
				'ticketPng'       => __( 'Download PNG', 'scroll-meter' ),
				'nextStop'        => __( 'Next stop', 'scroll-meter' ),
				'endLine'         => __( 'End of the line', 'scroll-meter' ),
				'thisPage'        => __( 'This page', 'scroll-meter' ),
				'brand'           => __( 'Scroll Meter', 'scroll-meter' ),
				'ride'            => __( 'Night ride', 'scroll-meter' ),
				/* translators: 1: station number, 2: how many stations, 3: ride name */
				'rideStation'     => __( 'Station %1$s of %2$s · %3$s', 'scroll-meter' ),
				'lantern'         => __( 'Night sky', 'scroll-meter' ),
				'lanternOpen'     => __( 'Open the night sky', 'scroll-meter' ),
				'lanternEmpty'    => __( 'Walk to the ending to light a star in this browser.', 'scroll-meter' ),
				'lanternTotal'    => __( 'This browser walked %s', 'scroll-meter' ),
				'lanternClear'    => __( 'Forget this sky', 'scroll-meter' ),
				'harbour'         => __( 'Night harbour', 'scroll-meter' ),
				'harbourOpen'     => __( 'Open the harbour', 'scroll-meter' ),
				'harbourEmpty'    => __( 'Stamp every station of the night ride to make harbour in this browser.', 'scroll-meter' ),
				'harbourStory'    => __( '%1$s of %2$s docks lit', 'scroll-meter' ),
				'harbourDone'     => __( 'You made harbour.', 'scroll-meter' ),
				'harbourClear'    => __( 'Reset this voyage', 'scroll-meter' ),
				'harbourLast'     => __( 'Harbour', 'scroll-meter' ),
				'ferry'           => __( 'Night ferry', 'scroll-meter' ),
				'ferryOpen'       => __( 'Open the ferry timetable', 'scroll-meter' ),
				'ferryEmpty'      => __( 'Stamp stations of the night ride to fill tonight\'s timetable in this browser.', 'scroll-meter' ),
				/* translators: 1: remaining minutes, 2: total minutes */
				'ferryStory'      => __( '%1$s min left of %2$s', 'scroll-meter' ),
				'ferryDone'       => __( 'Last crossing. You made the timetable.', 'scroll-meter' ),
				'ferryNext'       => __( 'Your crossing', 'scroll-meter' ),
				/* translators: %s: minutes */
				'ferryLeft'       => __( '%s min left', 'scroll-meter' ),
				/* translators: %s: minutes */
				'ferryMin'        => __( '%s min', 'scroll-meter' ),
				'dock'            => __( 'Reading extras', 'scroll-meter' ),
			),
		)
	);
}

/**
 * Totals-only joke for how far this page has already been travelled.
 *
 * @param int $px   Stored CSS pixels.
 * @param int $hits Stored pings.
 */
function mileage_story( int $px, int $hits ): string {
	if ( $px < 1 ) {
		return __( 'This page has not been travelled yet. The sofa is winning.', 'scroll-meter' );
	}
	$hits = max( 0, $hits );
	return sprintf(
		/* translators: 1: formatted distance, 2: ping count */
		_n( 'Readers have travelled %1$s here, in %2$s visit.', 'Readers have travelled %1$s here, in %2$s visits.', $hits, 'scroll-meter' ),
		format_px( (float) $px ),
		number_format_i18n( $hits )
	);
}

/**
 * Escaped aside. Totals only — never a visitor, never a sentence from the post.
 *
 * @param int $px   Stored CSS pixels.
 * @param int $hits Stored pings.
 */
function mileage_html( int $px, int $hits ): string {
	return '<aside id="scroll-meter-miles" class="scroll-meter-miles" role="note">' . esc_html( mileage_story( $px, $hits ) ) . '</aside>';
}

/**
 * Append the mileage badge. Stored totals only, no extra beacon.
 *
 * @param mixed $content Post content.
 * @return mixed
 */
function filter_mileage_note( $content ) {
	if ( ! is_string( $content ) ) {
		return $content;
	}
	if ( empty( settings()['badge'] ) ) {
		return $content;
	}
	if ( ! is_singular( array( 'post', 'page' ) ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	$post = get_post();
	if ( ! $post instanceof \WP_Post ) {
		return $content;
	}
	$px   = (int) get_post_meta( (int) $post->ID, META_PX, true );
	$hits = (int) get_post_meta( (int) $post->ID, META_HITS, true );
	return $content . mileage_html( $px, $hits );
}

/**
 * Prepend the assigned lead. One version per view. No visitor identity.
 *
 * @param mixed $content Post content.
 * @return mixed
 */
function filter_lab_note( $content ) {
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
	$html = lab_html( (int) $post->ID );
	if ( '' === $html ) {
		return $content;
	}
	return $html . $content;
}
