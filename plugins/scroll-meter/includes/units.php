<?php
/**
 * CSS-pixel geometry, the joke interest index, and landmark comparisons.
 *
 * @package OneNight\ScrollMeter
 */

namespace OneNight\ScrollMeter;

defined( 'ABSPATH' ) || exit;

/**
 * CSS reference pixel is 1/96 of an inch. An inch is 2.54 cm.
 *
 * @param float $px CSS pixels.
 */
function px_to_cm( float $px ): float {
	return $px * 2.54 / 96.0;
}

/**
 * @param float $px CSS pixels.
 */
function px_to_meters( float $px ): float {
	return px_to_cm( $px ) / 100.0;
}

/**
 * Inverse of px_to_meters, for pace math.
 *
 * @param float $meters Distance in meters.
 */
function meters_to_px( float $meters ): float {
	return max( 0.0, $meters ) * 100.0 * 96.0 / 2.54;
}

/**
 * Tongue-in-cheek 0–100 score: depth of the page plus how far they actually travelled.
 *
 * @param float $meters Distance scrolled this session, in meters.
 * @param float $depth  Max scroll depth, 0–1.
 */
function interest_index( float $meters, float $depth ): int {
	$depth   = max( 0.0, min( 1.0, $depth ) );
	$meters  = max( 0.0, $meters );
	$score   = ( $depth * 55.0 ) + min( 45.0, $meters * 8.0 );
	$rounded = (int) round( $score );
	if ( $rounded < 0 ) {
		return 0;
	}
	if ( $rounded > 100 ) {
		return 100;
	}
	return $rounded;
}

/**
 * Short label for a Scroll Interest Index.
 *
 * @param int $index 0–100.
 */
function interest_label( int $index ): string {
	if ( $index >= 90 ) {
		return __( 'Scroll scholar', 'scroll-meter' );
	}
	if ( $index >= 70 ) {
		return __( 'Cannot stop', 'scroll-meter' );
	}
	if ( $index >= 45 ) {
		return __( 'Hooked', 'scroll-meter' );
	}
	if ( $index >= 20 ) {
		return __( 'Mildly curious', 'scroll-meter' );
	}
	return __( 'Just browsing', 'scroll-meter' );
}

/**
 * Landmarks used for the “you scrolled the Eiffel Tower” jokes.
 *
 * Heights in meters. Marathon is a distance, still a fair joke.
 *
 * @return array<string, array{meters: float, label: string}>
 */
function landmarks(): array {
	return array(
		'eiffel'   => array(
			'meters' => 330.0,
			'kind'   => 'height',
			'label'  => __( 'Eiffel Tower', 'scroll-meter' ),
		),
		'milad'    => array(
			'meters' => 435.0,
			'kind'   => 'height',
			'label'  => __( 'Milad Tower', 'scroll-meter' ),
		),
		'everest'  => array(
			'meters' => 8849.0,
			'kind'   => 'height',
			'label'  => __( 'Everest', 'scroll-meter' ),
		),
		'marathon' => array(
			'meters' => 42195.0,
			'kind'   => 'distance',
			'label'  => __( 'a marathon', 'scroll-meter' ),
		),
	);
}

/**
 * @param float $meters Site-wide total.
 * @param array{meters: float, label: string, kind?: string} $landmark Landmark.
 */
function comparison_line( float $meters, array $landmark ): string {
	$height = (float) $landmark['meters'];
	$label  = (string) $landmark['label'];
	$kind   = isset( $landmark['kind'] ) ? (string) $landmark['kind'] : 'height';
	if ( $height <= 0.0 ) {
		return '';
	}
	$times = $meters / $height;
	if ( $times >= 1.0 ) {
		if ( 'distance' === $kind ) {
			return sprintf(
				/* translators: 1: named distance, 2: how many times */
				__( 'Your visitors scrolled %1$s %2$s×', 'scroll-meter' ),
				$label,
				number_format_i18n( $times, 1 )
			);
		}
		return sprintf(
			/* translators: 1: landmark name, 2: how many times */
			__( 'Your visitors scrolled the height of the %1$s %2$s×', 'scroll-meter' ),
			$label,
			number_format_i18n( $times, 1 )
		);
	}
	$percent = (int) round( $times * 100 );
	if ( 'distance' === $kind ) {
		return sprintf(
			/* translators: 1: percent, 2: named distance */
			__( '%1$s%% of %2$s', 'scroll-meter' ),
			number_format_i18n( $percent ),
			$label
		);
	}
	return sprintf(
		/* translators: 1: percent, 2: landmark name */
		__( '%1$s%% of the way to the top of the %2$s', 'scroll-meter' ),
		number_format_i18n( $percent ),
		$label
	);
}

/**
 * First landmark still ahead of the site total.
 *
 * @param float $meters Site-wide metres.
 * @return array{key: string, label: string, remain: float, progress: int}
 */
function next_landmark( float $meters ): array {
	$meters = max( 0.0, $meters );
	foreach ( landmarks() as $key => $item ) {
		$need = (float) $item['meters'];
		if ( $meters < $need ) {
			$progress = (int) round( ( $meters / $need ) * 100 );
			if ( $progress < 0 ) {
				$progress = 0;
			}
			if ( $progress > 99 ) {
				$progress = 99;
			}
			return array(
				'key'      => (string) $key,
				'label'    => (string) $item['label'],
				'remain'   => $need - $meters,
				'progress' => $progress,
			);
		}
	}
	return array(
		'key'      => '',
		'label'    => '',
		'remain'   => 0.0,
		'progress' => 100,
	);
}

/**
 * Human distance for a pixel total.
 *
 * @param float $px CSS pixels.
 */
function format_px( float $px ): string {
	return format_meters( px_to_meters( $px ) );
}

/**
 * @param float $meters Distance in meters.
 */
function format_meters( float $meters ): string {
	$meters = max( 0.0, $meters );
	if ( $meters >= 1000.0 ) {
		return sprintf(
			/* translators: %s: kilometers, already formatted */
			__( '%s km', 'scroll-meter' ),
			number_format_i18n( $meters / 1000.0, 2 )
		);
	}
	if ( $meters >= 1.0 ) {
		return sprintf(
			/* translators: %s: meters, already formatted */
			__( '%s m', 'scroll-meter' ),
			number_format_i18n( $meters, 1 )
		);
	}
	return sprintf(
		/* translators: %s: centimetres, already formatted */
		__( '%s cm', 'scroll-meter' ),
		number_format_i18n( $meters * 100.0, 0 )
	);
}

/**
 * Milestone badges keyed by the meters needed to unlock them.
 *
 * @return array<string, array{meters: float, label: string, hint: string}>
 */
function badges(): array {
	return array(
		'first'    => array(
			'meters' => 1.0,
			'label'  => __( 'First steps', 'scroll-meter' ),
			'hint'   => __( 'One whole meter of scrolling.', 'scroll-meter' ),
		),
		'eiffel'   => array(
			'meters' => 330.0,
			'label'  => __( 'Paris, apparently', 'scroll-meter' ),
			'hint'   => __( 'The height of the Eiffel Tower.', 'scroll-meter' ),
		),
		'milad'    => array(
			'meters' => 435.0,
			'label'  => __( 'Tehran skyline', 'scroll-meter' ),
			'hint'   => __( 'The height of Milad Tower.', 'scroll-meter' ),
		),
		'kilo'     => array(
			'meters' => 1000.0,
			'label'  => __( 'Kilometre club', 'scroll-meter' ),
			'hint'   => __( 'A full kilometre of viewport travel.', 'scroll-meter' ),
		),
		'everest'  => array(
			'meters' => 8849.0,
			'label'  => __( 'Base camp', 'scroll-meter' ),
			'hint'   => __( 'The height of Everest.', 'scroll-meter' ),
		),
		'marathon' => array(
			'meters' => 42195.0,
			'label'  => __( 'Marathon thumbs', 'scroll-meter' ),
			'hint'   => __( 'A marathon, if a thumb were a foot.', 'scroll-meter' ),
		),
	);
}

/**
 * First unearned badge. Counts meters, not people.
 *
 * @param float $meters Site-wide metres.
 * @return array{key: string, label: string, remain: float, need: float}
 */
function next_badge( float $meters ): array {
	$meters = max( 0.0, $meters );
	foreach ( badges() as $key => $item ) {
		$need = (float) $item['meters'];
		if ( $meters < $need ) {
			return array(
				'key'    => (string) $key,
				'label'  => (string) $item['label'],
				'remain' => $need - $meters,
				'need'   => $need,
			);
		}
	}
	return array(
		'key'    => '',
		'label'  => '',
		'remain' => 0.0,
		'need'   => 0.0,
	);
}

/**
 * How far the site is along the marathon joke, 0–100.
 *
 * @param float $meters Site-wide metres.
 */
function journey_percent( float $meters ): int {
	$marks = landmarks();
	$end   = (float) $marks['marathon']['meters'];
	if ( $end <= 0.0 ) {
		return 0;
	}
	$pct = (int) round( ( max( 0.0, $meters ) / $end ) * 100 );
	if ( $pct < 0 ) {
		return 0;
	}
	if ( $pct > 100 ) {
		return 100;
	}
	return $pct;
}

/**
 * X position on the 1200-wide postcard track.
 *
 * @param float $meters Site-wide metres.
 * @param float $start  Left of the track.
 * @param float $span   Track width.
 */
function journey_x( float $meters, float $start = 80.0, float $span = 1040.0 ): float {
	$marks = landmarks();
	$end   = (float) $marks['marathon']['meters'];
	$t     = ( $end <= 0.0 ) ? 0.0 : max( 0.0, $meters ) / $end;
	if ( $t > 1.0 ) {
		$t = 1.0;
	}
	return $start + ( $t * $span );
}

/**
 * The punchiest unlocked comparison, or the Eiffel percent.
 *
 * @param float $meters Site-wide metres.
 */
function share_headline( float $meters ): string {
	$line = '';
	foreach ( landmarks() as $item ) {
		if ( $meters >= (float) $item['meters'] ) {
			$line = comparison_line( $meters, $item );
		}
	}
	if ( '' !== $line ) {
		return $line;
	}
	$marks = landmarks();
	return comparison_line( $meters, $marks['eiffel'] );
}

/**
 * Copy for the shareable postcard. Site name is stripped, then escaped on output.
 *
 * @param float  $meters Site-wide metres.
 * @param int    $index  Interest index.
 * @param string $site   Optional site title for tests.
 * @return array{site: string, distance: string, headline: string, index: int, label: string, percent: int, x: float}
 */
function share_card_payload( float $meters, int $index, string $site = '' ): array {
	if ( '' === $site ) {
		$site = wp_strip_all_tags( (string) get_bloginfo( 'name' ) );
	}
	$index = max( 0, min( 100, $index ) );
	return array(
		'site'     => $site,
		'distance' => format_meters( $meters ),
		'headline' => share_headline( $meters ),
		'index'    => $index,
		'label'    => interest_label( $index ),
		'percent'  => journey_percent( $meters ),
		'x'        => journey_x( $meters ),
	);
}

/**
 * 1200×630 postcard. Text is escaped; the journey dots are numeric.
 *
 * @param array{site?: string, distance?: string, headline?: string, index?: int, label?: string, percent?: int, x?: float} $payload Card copy.
 */
function share_card_svg( array $payload ): string {
	$site     = esc_html( isset( $payload['site'] ) ? (string) $payload['site'] : '' );
	$distance = esc_html( isset( $payload['distance'] ) ? (string) $payload['distance'] : '' );
	$headline = esc_html( isset( $payload['headline'] ) ? (string) $payload['headline'] : '' );
	$index    = isset( $payload['index'] ) ? (int) $payload['index'] : 0;
	$x        = isset( $payload['x'] ) ? (float) $payload['x'] : 80.0;
	$kicker   = esc_html__( 'Scroll Meter', 'scroll-meter' );
	$interest = esc_html(
		sprintf(
			/* translators: 1: interest index, 2: interest label */
			__( 'Scroll Interest Index %1$s · %2$s', 'scroll-meter' ),
			number_format_i18n( $index ),
			isset( $payload['label'] ) ? (string) $payload['label'] : ''
		)
	);
	$dots = '';
	foreach ( landmarks() as $key => $item ) {
		$dx    = journey_x( (float) $item['meters'] );
		$dots .= '<circle data-sm-share-stop="' . esc_attr( (string) $key ) . '" cx="' . esc_attr( (string) round( $dx, 1 ) ) . '" cy="478" r="7" fill="#fbb020"/>';
	}
	$x_attr = esc_attr( (string) round( $x, 1 ) );
	$run    = esc_attr( (string) round( max( 0.0, $x - 80.0 ), 1 ) );
	$title  = esc_html__( 'Shareable Scroll Meter card', 'scroll-meter' );
	return '<svg xmlns="http://www.w3.org/2000/svg" id="scroll-meter-share-svg" class="sm-share-svg" viewBox="0 0 1200 630" width="100%" role="img"><title>'
		. $title
		. '</title><defs><linearGradient id="smShareBg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#10182a"/><stop offset="1" stop-color="#16233d"/></linearGradient><linearGradient id="smShareLine" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#2ee6c8"/><stop offset="1" stop-color="#ffb020"/></linearGradient></defs>'
		. '<rect width="1200" height="630" rx="28" fill="url(#smShareBg)"/>'
		. '<text x="80" y="88" fill="#2ee6c8" font-size="22" font-family="system-ui,sans-serif" font-weight="700" letter-spacing="3">' . $kicker . '</text>'
		. '<text x="80" y="150" fill="#e8fbff" font-size="36" font-family="system-ui,sans-serif" font-weight="700">' . $site . '</text>'
		. '<text x="80" y="250" fill="#ffffff" font-size="72" font-family="system-ui,sans-serif" font-weight="800">' . $distance . '</text>'
		. '<text x="80" y="320" fill="#ffd58a" font-size="28" font-family="system-ui,sans-serif" font-weight="650">' . $headline . '</text>'
		. '<text x="80" y="380" fill="#9bb4c8" font-size="22" font-family="system-ui,sans-serif">' . $interest . '</text>'
		. '<line x1="80" y1="478" x2="1120" y2="478" stroke="rgba(255,255,255,0.16)" stroke-width="6" stroke-linecap="round"/>'
		. '<line class="sm-share-run" x1="80" y1="478" x2="' . $x_attr . '" y2="478" stroke="url(#smShareLine)" stroke-width="6" stroke-linecap="round" stroke-dasharray="' . $run . '" stroke-dashoffset="' . $run . '">'
		. '<animate attributeName="stroke-dashoffset" from="' . $run . '" to="0" dur="1.15s" fill="freeze"/>'
		. '</line>'
		. $dots
		. '<circle class="sm-share-dot" cx="' . $x_attr . '" cy="478" r="12" fill="#2ee6c8"/></svg>';
}
