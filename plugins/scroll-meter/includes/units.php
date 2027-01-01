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
