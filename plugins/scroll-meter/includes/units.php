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
 * Landmarks for the front-end recap. Labels are translated here, then drawn with textContent.
 *
 * @return list<array{meters: float, kind: string, label: string}>
 */
function landmark_front(): array {
	$out = array();
	foreach ( landmarks() as $item ) {
		$out[] = array(
			'meters' => (float) $item['meters'],
			'kind'   => isset( $item['kind'] ) ? (string) $item['kind'] : 'height',
			'label'  => (string) $item['label'],
		);
	}
	return $out;
}

/**
 * One visitor's session versus a landmark. Not the site-wide joke.
 *
 * @param float $meters Session metres on this page.
 * @param array{meters: float, label: string, kind?: string} $landmark Landmark.
 */
function session_line( float $meters, array $landmark ): string {
	$height = (float) $landmark['meters'];
	$label  = (string) $landmark['label'];
	$kind   = isset( $landmark['kind'] ) ? (string) $landmark['kind'] : 'height';
	if ( $height <= 0.0 ) {
		return '';
	}
	$times = max( 0.0, $meters ) / $height;
	if ( $times >= 1.0 ) {
		if ( 'distance' === $kind ) {
			return sprintf(
				/* translators: 1: named distance, 2: how many times */
				__( 'You scrolled %1$s %2$s×', 'scroll-meter' ),
				$label,
				number_format_i18n( $times, 1 )
			);
		}
		return sprintf(
			/* translators: 1: landmark name, 2: how many times */
			__( 'You scrolled the height of the %1$s %2$s×', 'scroll-meter' ),
			$label,
			number_format_i18n( $times, 1 )
		);
	}
	$percent = (int) round( $times * 100 );
	if ( 'distance' === $kind ) {
		return sprintf(
			/* translators: 1: percent, 2: named distance */
			__( 'You are %1$s%% of %2$s', 'scroll-meter' ),
			number_format_i18n( $percent ),
			$label
		);
	}
	return sprintf(
		/* translators: 1: percent, 2: landmark name */
		__( 'You are %1$s%% of the way to the top of the %2$s', 'scroll-meter' ),
		number_format_i18n( $percent ),
		$label
	);
}

/**
 * Punchiest unlocked session joke, or an Eiffel percent.
 *
 * @param float $meters Session metres.
 */
function session_headline( float $meters ): string {
	$line = '';
	foreach ( landmarks() as $item ) {
		if ( $meters >= (float) $item['meters'] ) {
			$line = session_line( $meters, $item );
		}
	}
	if ( '' !== $line ) {
		return $line;
	}
	$marks = landmarks();
	return session_line( $meters, $marks['eiffel'] );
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

/**
 * Ticket and next-stop titles. Tags come off. Length is capped so the pass stays a pass.
 *
 * @param string $raw Post title or site name.
 */
function ticket_text( string $raw ): string {
	$text = trim( (string) preg_replace( '/\s+/', ' ', wp_strip_all_tags( $raw ) ) );
	if ( function_exists( 'mb_substr' ) ) {
		if ( function_exists( 'mb_strlen' ) && mb_strlen( $text ) > TICKET_TEXT ) {
			return (string) mb_substr( $text, 0, TICKET_TEXT - 1 ) . '…';
		}
		return $text;
	}
	if ( strlen( $text ) > TICKET_TEXT ) {
		return substr( $text, 0, TICKET_TEXT - 1 ) . '…';
	}
	return $text;
}

/**
 * Copy for the boarding pass. Titles are stripped, then escaped on output.
 *
 * @param float  $meters Visit or site metres.
 * @param int    $index  Interest index.
 * @param string $title  Post title.
 * @param string $next   Next-stop title, empty for the end of the line.
 * @param string $site   Optional site title for tests.
 * @return array{site: string, title: string, distance: string, headline: string, index: int, label: string, next: string}
 */
function ticket_payload( float $meters, int $index, string $title = '', string $next = '', string $site = '' ): array {
	if ( '' === $site ) {
		$site = (string) get_bloginfo( 'name' );
	}
	$index = max( 0, min( 100, $index ) );
	$title = ticket_text( $title );
	$site  = ticket_text( $site );
	if ( '' === $title ) {
		$title = $site;
	}
	return array(
		'site'     => $site,
		'title'    => $title,
		'distance' => format_meters( $meters ),
		'headline' => share_headline( $meters ),
		'index'    => $index,
		'label'    => interest_label( $index ),
		'next'     => ticket_text( $next ),
	);
}

/**
 * 960×420 boarding pass. Text is escaped; geometry is numeric.
 *
 * @param array{site?: string, title?: string, distance?: string, headline?: string, index?: int, label?: string, next?: string} $payload Pass copy.
 */
function ticket_svg( array $payload ): string {
	$site      = esc_html( isset( $payload['site'] ) ? (string) $payload['site'] : '' );
	$title     = esc_html( isset( $payload['title'] ) ? (string) $payload['title'] : '' );
	$distance  = esc_html( isset( $payload['distance'] ) ? (string) $payload['distance'] : '' );
	$headline  = esc_html( isset( $payload['headline'] ) ? (string) $payload['headline'] : '' );
	$label     = esc_html( isset( $payload['label'] ) ? (string) $payload['label'] : '' );
	$index     = isset( $payload['index'] ) ? (int) $payload['index'] : 0;
	$next_raw  = isset( $payload['next'] ) ? (string) $payload['next'] : '';
	$has_next  = '' !== $next_raw;
	$dest      = esc_html( $has_next ? $next_raw : __( 'End of the line', 'scroll-meter' ) );
	$kicker    = esc_html__( 'Boarding pass', 'scroll-meter' );
	$from_l    = esc_html__( 'This page', 'scroll-meter' );
	$to_l      = esc_html__( 'Next stop', 'scroll-meter' );
	$brand     = esc_html__( 'Scroll Meter', 'scroll-meter' );
	$svg_title = esc_html__( 'Scroll Meter boarding pass', 'scroll-meter' );
	$flag      = $has_next ? '1' : '0';
	$holes     = '';
	for ( $i = 0; $i < 10; $i++ ) {
		$cy     = 36 + ( $i * 38 );
		$holes .= '<circle cx="178" cy="' . esc_attr( (string) $cy ) . '" r="7" fill="#0b1220"/>';
	}
	return '<svg xmlns="http://www.w3.org/2000/svg" id="scroll-meter-ticket-svg" class="sm-ticket-svg" viewBox="0 0 960 420" width="100%" role="img" data-sm-ticket-next="' . esc_attr( $flag ) . '"><title>'
		. $svg_title
		. '</title><defs><linearGradient id="smTicketBg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#10182a"/><stop offset="1" stop-color="#1a2744"/></linearGradient><linearGradient id="smTicketStub" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#2ee6c8"/><stop offset="1" stop-color="#ffb020"/></linearGradient></defs>'
		. '<rect width="960" height="420" rx="28" fill="url(#smTicketBg)"/>'
		. '<path d="M0 28a28 28 0 0 1 28-28h150v420H28a28 28 0 0 1-28-28z" fill="url(#smTicketStub)"/>'
		. '<text x="88" y="210" fill="#102018" font-size="22" font-family="system-ui,sans-serif" font-weight="800" letter-spacing="4" transform="rotate(-90 88 210)">' . $brand . '</text>'
		. $holes
		. '<text x="214" y="64" fill="#ffd27a" font-size="16" font-family="system-ui,sans-serif" font-weight="700" letter-spacing="4">' . $kicker . '</text>'
		. '<text x="214" y="118" fill="#e8fbff" font-size="28" font-family="system-ui,sans-serif" font-weight="700">' . $title . '</text>'
		. '<text x="214" y="188" fill="#ffffff" font-size="64" font-family="system-ui,sans-serif" font-weight="800">' . $distance . '</text>'
		. '<text x="214" y="236" fill="#9bb4c8" font-size="18" font-family="system-ui,sans-serif">' . $headline . '</text>'
		. '<circle cx="868" cy="86" r="46" fill="none" stroke="#2ee6c8" stroke-width="3"/>'
		. '<text x="868" y="82" fill="#2ee6c8" font-size="26" font-family="system-ui,sans-serif" font-weight="800" text-anchor="middle">' . esc_html( (string) $index ) . '</text>'
		. '<text x="868" y="104" fill="#ffd27a" font-size="11" font-family="system-ui,sans-serif" font-weight="700" text-anchor="middle">' . $label . '</text>'
		. '<text x="214" y="312" fill="#7f93ad" font-size="12" font-family="system-ui,sans-serif" font-weight="700" letter-spacing="2">' . $from_l . '</text>'
		. '<text x="214" y="342" fill="#e8fbff" font-size="18" font-family="system-ui,sans-serif" font-weight="700">' . $site . '</text>'
		. '<text x="560" y="312" fill="#7f93ad" font-size="12" font-family="system-ui,sans-serif" font-weight="700" letter-spacing="2">' . $to_l . '</text>'
		. '<text x="560" y="342" fill="#2ee6c8" font-size="18" font-family="system-ui,sans-serif" font-weight="700" data-sm-ticket-dest="1">' . $dest . '</text>'
		. '</svg>';
}

/**
 * Height on the winding dashboard path. Zero metres sits on the midline.
 *
 * @param float $meters Site-wide metres.
 * @param float $mid    Vertical centre.
 * @param float $amp    Wave amplitude.
 */
function journey_y( float $meters, float $mid = 150.0, float $amp = 56.0 ): float {
	$t = journey_percent( $meters ) / 100.0;
	return $mid + ( $amp * sin( $t * M_PI * 2.2 ) );
}

/**
 * 0–1 progress along the dashboard path, with equal space between landmarks.
 * The postcard still uses the linear marathon scale.
 *
 * @param float $meters Site-wide metres.
 */
function journey_lane_t( float $meters ): float {
	$meters = max( 0.0, $meters );
	$marks  = array( 0.0 );
	foreach ( landmarks() as $item ) {
		$marks[] = (float) $item['meters'];
	}
	$last = count( $marks ) - 1;
	if ( $last < 1 ) {
		return 0.0;
	}
	if ( $meters >= $marks[ $last ] ) {
		return 1.0;
	}
	for ( $i = 1; $i <= $last; $i++ ) {
		if ( $meters >= $marks[ $i ] ) {
			continue;
		}
		$span = $marks[ $i ] - $marks[ $i - 1 ];
		$frac = ( $span > 0.0 ) ? ( $meters - $marks[ $i - 1 ] ) / $span : 0.0;
		return ( ( $i - 1 ) + $frac ) / $last;
	}
	return 1.0;
}

/**
 * X on the dashboard journey. Landmarks sit equally apart.
 *
 * @param float $meters Site-wide metres.
 * @param float $start  Left of the track.
 * @param float $span   Track width.
 */
function journey_lane_x( float $meters, float $start = 80.0, float $span = 1040.0 ): float {
	return $start + ( journey_lane_t( $meters ) * $span );
}

/**
 * Y on the dashboard journey.
 *
 * @param float $meters Site-wide metres.
 * @param float $mid    Vertical centre.
 * @param float $amp    Wave amplitude.
 */
function journey_lane_y( float $meters, float $mid = 150.0, float $amp = 56.0 ): float {
	return $mid + ( $amp * sin( journey_lane_t( $meters ) * M_PI * 2.2 ) );
}

/**
 * Landmark (and start) pins on the dashboard journey.
 *
 * @param float $meters Site-wide metres.
 * @return list<array{key: string, label: string, meters: float, x: float, y: float, unlocked: bool, note: string}>
 */
function journey_stops( float $meters ): array {
	$meters = max( 0.0, $meters );
	$out    = array(
		array(
			'key'      => 'start',
			'label'    => __( 'Start', 'scroll-meter' ),
			'meters'   => 0.0,
			'x'        => journey_lane_x( 0.0 ),
			'y'        => journey_lane_y( 0.0 ),
			'unlocked' => true,
			'note'     => __( 'Every scroll starts here. Totals only — no visitors on the path.', 'scroll-meter' ),
		),
	);
	foreach ( landmarks() as $key => $item ) {
		$need  = (float) $item['meters'];
		$out[] = array(
			'key'      => (string) $key,
			'label'    => (string) $item['label'],
			'meters'   => $need,
			'x'        => journey_lane_x( $need ),
			'y'        => journey_lane_y( $need ),
			'unlocked' => $meters >= $need,
			'note'     => comparison_line( $meters, $item ),
		);
	}
	return $out;
}

/**
 * SVG path from a list of x/y points.
 *
 * @param list<array{x: float, y: float}> $points Points.
 */
function journey_path_d( array $points ): string {
	$d = '';
	foreach ( $points as $point ) {
		if ( ! is_array( $point ) ) {
			continue;
		}
		$x   = round( (float) $point['x'], 1 );
		$y   = round( (float) $point['y'], 1 );
		$cmd = '' === $d ? 'M' : 'L';
		$d  .= $cmd . ' ' . $x . ' ' . $y . ' ';
	}
	return trim( $d );
}

/**
 * One-line joke about the next pin on the path.
 *
 * @param float $meters Site-wide metres.
 */
function journey_story( float $meters ): string {
	$next = next_landmark( $meters );
	if ( '' === $next['key'] ) {
		return __( 'The marathon is behind you. Find a new planet.', 'scroll-meter' );
	}
	return sprintf(
		/* translators: 1: remaining distance, 2: landmark label */
		__( '%1$s to %2$s. The path keeps going.', 'scroll-meter' ),
		format_meters( (float) $next['remain'] ),
		(string) $next['label']
	);
}

/**
 * Animated 1200×320 path through the landmarks. Text is escaped.
 *
 * @param float $meters Site-wide metres.
 */
function journey_svg( float $meters ): string {
	$meters = max( 0.0, $meters );
	$stops  = journey_stops( $meters );
	$here   = array(
		'x' => journey_lane_x( $meters ),
		'y' => journey_lane_y( $meters ),
	);
	$walk   = array(
		array(
			'x' => journey_lane_x( 0.0 ),
			'y' => journey_lane_y( 0.0 ),
		),
	);
	foreach ( landmarks() as $item ) {
		$need = (float) $item['meters'];
		if ( $meters >= $need ) {
			$walk[] = array(
				'x' => journey_lane_x( $need ),
				'y' => journey_lane_y( $need ),
			);
		}
	}
	$walk[]   = $here;
	$full     = esc_attr( journey_path_d( $stops ) );
	$run      = esc_attr( journey_path_d( $walk ) );
	$pct      = (string) journey_percent( $meters );
	$hx       = esc_attr( (string) round( (float) $here['x'], 1 ) );
	$hy       = esc_attr( (string) round( (float) $here['y'], 1 ) );
	$title    = esc_html__( 'Site-wide scroll journey', 'scroll-meter' );
	$here_lbl = esc_html__( 'You are here', 'scroll-meter' );
	$pins     = '';
	foreach ( $stops as $stop ) {
		$cx    = esc_attr( (string) round( (float) $stop['x'], 1 ) );
		$cy    = esc_attr( (string) round( (float) $stop['y'], 1 ) );
		$on    = ! empty( $stop['unlocked'] ) ? '1' : '0';
		$fill  = '1' === $on ? '#fbb020' : 'rgba(255,255,255,0.18)';
		$pins .= '<g data-sm-journey-stop="' . esc_attr( (string) $stop['key'] ) . '" data-sm-journey-on="' . esc_attr( $on ) . '" data-sm-journey-note="' . esc_attr( (string) $stop['note'] ) . '">';
		$pins .= '<circle class="sm-journey-hit" cx="' . $cx . '" cy="' . $cy . '" r="22" fill="none" pointer-events="all"/>';
		$pins .= '<circle cx="' . $cx . '" cy="' . $cy . '" r="9" fill="' . esc_attr( $fill ) . '" stroke="#0c1220" stroke-width="2"/>';
		$pins .= '<text x="' . esc_attr( (string) round( (float) $stop['x'], 1 ) ) . '" y="' . esc_attr( (string) round( (float) $stop['y'] + 28.0, 1 ) ) . '" text-anchor="middle" fill="#9bb4c8" font-size="13" font-family="system-ui,sans-serif">' . esc_html( (string) $stop['label'] ) . '</text>';
		$pins .= '</g>';
	}
	return '<svg xmlns="http://www.w3.org/2000/svg" id="scroll-meter-journey-svg" class="sm-journey-svg" viewBox="0 0 1200 320" width="100%" role="img"><title>'
		. $title
		. '</title><defs><linearGradient id="smJourneyLine" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#2ee6c8"/><stop offset="1" stop-color="#ffb020"/></linearGradient></defs>'
		. '<rect width="1200" height="320" rx="22" fill="#10182a"/>'
		. '<path fill="none" stroke="rgba(255,255,255,0.14)" stroke-width="6" stroke-linecap="round" stroke-linejoin="round" d="' . $full . '"/>'
		. '<path class="sm-journey-run" fill="none" stroke="url(#smJourneyLine)" stroke-width="6" stroke-linecap="round" stroke-linejoin="round" pathLength="100" stroke-dasharray="' . esc_attr( $pct ) . ' 100" stroke-dashoffset="' . esc_attr( $pct ) . '" d="' . $run . '">'
		. '<animate attributeName="stroke-dashoffset" from="' . esc_attr( $pct ) . '" to="0" dur="1.25s" fill="freeze"/>'
		. '</path>'
		. $pins
		. '<circle class="sm-journey-dot" data-sm-journey-here="1" cx="' . $hx . '" cy="' . $hy . '" r="12" fill="#2ee6c8"><title>' . $here_lbl . '</title>'
		. '<animateMotion dur="1.25s" fill="freeze" path="' . $run . '"/>'
		. '</circle></svg>';
}
