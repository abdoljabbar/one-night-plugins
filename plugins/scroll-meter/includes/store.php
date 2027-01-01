<?php
/**
 * Options and post meta. Totals only — no visitor identity.
 *
 * @package OneNight\ScrollMeter
 */

namespace OneNight\ScrollMeter;

defined( 'ABSPATH' ) || exit;

/**
 * @return array{toast: bool, progress: bool, tall: bool, badge: bool}
 */
function settings(): array {
	$saved = get_option( OPTION_SETTINGS, array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}
	return array(
		'toast'    => ! empty( $saved['toast'] ),
		'progress' => ! empty( $saved['progress'] ),
		'tall'     => ! empty( $saved['tall'] ),
		'badge'    => ! empty( $saved['badge'] ),
	);
}

/**
 * @param array{toast?: bool, progress?: bool, tall?: bool, badge?: bool} $next Settings to keep.
 */
function save_settings( array $next ): void {
	update_option(
		OPTION_SETTINGS,
		array(
			'toast'    => ! empty( $next['toast'] ),
			'progress' => ! empty( $next['progress'] ),
			'tall'     => ! empty( $next['tall'] ),
			'badge'    => ! empty( $next['badge'] ),
		),
		false
	);
}

/**
 * Editors can pause the beacon on one post or page. Distinct from DNT.
 *
 * @param int $post_id Post.
 */
function post_is_paused( int $post_id ): bool {
	if ( $post_id <= 0 ) {
		return false;
	}
	return '1' === (string) get_post_meta( $post_id, META_OFF, true );
}

/**
 * @param int  $post_id Post.
 * @param bool $paused  True to skip the beacon on this post.
 */
function set_post_paused( int $post_id, bool $paused ): void {
	if ( $post_id <= 0 ) {
		return;
	}
	if ( $paused ) {
		update_post_meta( $post_id, META_OFF, '1' );
		return;
	}
	delete_post_meta( $post_id, META_OFF );
}

/**
 * Plain lead copy for a reading experiment. No HTML, no visitor data.
 *
 * @param string $raw Raw textarea.
 */
function lab_text( string $raw ): string {
	$text = sanitize_textarea_field( $raw );
	if ( function_exists( 'mb_substr' ) ) {
		return (string) mb_substr( $text, 0, LAB_TEXT );
	}
	return substr( $text, 0, LAB_TEXT );
}

/**
 * Only a or b. Anything else is ignored so a beacon cannot invent an identity.
 *
 * @param mixed $raw Raw arm.
 */
function sanitize_lab_arm( $raw ): string {
	$key = sanitize_key( (string) $raw );
	return in_array( $key, array( 'a', 'b' ), true ) ? $key : '';
}

/**
 * Stored experiment for one post. Totals only.
 *
 * @param int $post_id Post.
 * @return array{on: bool, a: string, b: string, a_px: int, a_hits: int, b_px: int, b_hits: int, a_depth: array<int, int>, b_depth: array<int, int>}
 */
function lab_get( int $post_id ): array {
	$empty = array(
		'on'      => false,
		'a'       => '',
		'b'       => '',
		'a_px'    => 0,
		'a_hits'  => 0,
		'b_px'    => 0,
		'b_hits'  => 0,
		'a_depth' => empty_depth(),
		'b_depth' => empty_depth(),
	);
	if ( $post_id <= 0 ) {
		return $empty;
	}
	$saved = get_post_meta( $post_id, META_LAB, true );
	if ( ! is_array( $saved ) ) {
		return $empty;
	}
	$empty['on']      = ! empty( $saved['on'] );
	$empty['a']       = lab_text( isset( $saved['a'] ) ? (string) $saved['a'] : '' );
	$empty['b']       = lab_text( isset( $saved['b'] ) ? (string) $saved['b'] : '' );
	$empty['a_px']    = isset( $saved['a_px'] ) ? absint( $saved['a_px'] ) : 0;
	$empty['a_hits']  = isset( $saved['a_hits'] ) ? absint( $saved['a_hits'] ) : 0;
	$empty['b_px']    = isset( $saved['b_px'] ) ? absint( $saved['b_px'] ) : 0;
	$empty['b_hits']  = isset( $saved['b_hits'] ) ? absint( $saved['b_hits'] ) : 0;
	$empty['a_depth'] = sanitize_depth_buckets( isset( $saved['a_depth'] ) ? $saved['a_depth'] : array() );
	$empty['b_depth'] = sanitize_depth_buckets( isset( $saved['b_depth'] ) ? $saved['b_depth'] : array() );
	return $empty;
}

/**
 * Two distinct leads and the switch on. Still no people.
 *
 * @param array<string, mixed> $lab Stored row.
 */
function lab_is_live( array $lab ): bool {
	$a = isset( $lab['a'] ) ? (string) $lab['a'] : '';
	$b = isset( $lab['b'] ) ? (string) $lab['b'] : '';
	return ! empty( $lab['on'] ) && '' !== $a && '' !== $b && $a !== $b;
}

/**
 * @param int $post_id Post.
 */
function post_has_lab( int $post_id ): bool {
	return lab_is_live( lab_get( $post_id ) );
}

/**
 * Coin-flip for this request. Not a cookie, not an IP, not a person.
 *
 * @param int $post_id Post.
 */
function lab_view_arm( int $post_id ): string {
	static $arms = array();
	if ( $post_id <= 0 ) {
		return '';
	}
	if ( isset( $arms[ $post_id ] ) ) {
		return $arms[ $post_id ];
	}
	if ( ! post_has_lab( $post_id ) ) {
		$arms[ $post_id ] = '';
		return '';
	}
	$arms[ $post_id ] = ( 1 === wp_rand( 0, 1 ) ) ? 'b' : 'a';
	return $arms[ $post_id ];
}

/**
 * Write the leads. Stats already stored stay put.
 *
 * @param int    $post_id Post.
 * @param bool   $on      Switch.
 * @param string $a       Version A.
 * @param string $b       Version B.
 */
function save_lab( int $post_id, bool $on, string $a, string $b ): void {
	if ( $post_id <= 0 ) {
		return;
	}
	$a   = lab_text( $a );
	$b   = lab_text( $b );
	$lab = lab_get( $post_id );

	$live      = $on && '' !== $a && '' !== $b && $a !== $b;
	$lab['on'] = $live;
	$lab['a']  = $a;
	$lab['b']  = $b;
	if ( ! $live && '' === $a && '' === $b && $lab['a_hits'] < 1 && $lab['b_hits'] < 1 ) {
		delete_post_meta( $post_id, META_LAB );
		return;
	}
	update_post_meta( $post_id, META_LAB, $lab );
}

/**
 * One line. Tags come off. Length is capped so the chip stays a chip.
 *
 * @param string $raw Editor copy.
 */
function notes_text( string $raw ): string {
	$text = sanitize_text_field( $raw );
	if ( function_exists( 'mb_substr' ) ) {
		return (string) mb_substr( $text, 0, NOTE_TEXT );
	}
	return substr( $text, 0, NOTE_TEXT );
}

/**
 * @return array<int, string>
 */
function empty_notes(): array {
	return array(
		25  => '',
		50  => '',
		75  => '',
		100 => '',
	);
}

/**
 * @param int $post_id Post.
 * @return array<int, string>
 */
function notes_get( int $post_id ): array {
	$empty = empty_notes();
	if ( $post_id <= 0 ) {
		return $empty;
	}
	$saved = get_post_meta( $post_id, META_NOTES, true );
	if ( ! is_array( $saved ) ) {
		return $empty;
	}
	foreach ( array_keys( $empty ) as $step ) {
		$raw = '';
		if ( isset( $saved[ $step ] ) ) {
			$raw = (string) $saved[ $step ];
		} elseif ( isset( $saved[ (string) $step ] ) ) {
			$raw = (string) $saved[ (string) $step ];
		}
		$empty[ $step ] = notes_text( $raw );
	}
	return $empty;
}

/**
 * @param int $post_id Post.
 */
function post_has_notes( int $post_id ): bool {
	foreach ( notes_get( $post_id ) as $line ) {
		if ( '' !== $line ) {
			return true;
		}
	}
	return false;
}

/**
 * Write the four depth lines. Empty means delete.
 *
 * @param int                  $post_id Post.
 * @param array<int|string, mixed> $raw Editor copy keyed by 25/50/75/100.
 */
function save_notes( int $post_id, array $raw ): void {
	if ( $post_id <= 0 ) {
		return;
	}
	$notes = empty_notes();
	$live  = false;
	foreach ( array_keys( $notes ) as $step ) {
		$line = '';
		if ( isset( $raw[ $step ] ) ) {
			$line = (string) $raw[ $step ];
		} elseif ( isset( $raw[ (string) $step ] ) ) {
			$line = (string) $raw[ (string) $step ];
		}
		$notes[ $step ] = notes_text( $line );
		if ( '' !== $notes[ $step ] ) {
			$live = true;
		}
	}
	if ( ! $live ) {
		delete_post_meta( $post_id, META_NOTES );
		return;
	}
	update_post_meta( $post_id, META_NOTES, $notes );
}

/**
 * Payload for the front script. String keys so JSON stays stable.
 *
 * @param int $post_id Post.
 * @return array<string, string>
 */
function notes_front( int $post_id ): array {
	$out = array();
	foreach ( notes_get( $post_id ) as $step => $line ) {
		if ( '' !== $line ) {
			$out[ (string) $step ] = $line;
		}
	}
	return $out;
}

/**
 * A published post or page, never the origin, never a draft.
 *
 * @param int $from_id Origin post.
 * @param int $next_id Candidate.
 */
function next_choice_valid( int $from_id, int $next_id ): int {
	if ( $from_id <= 0 || $next_id <= 0 || $from_id === $next_id ) {
		return 0;
	}
	$next = get_post( $next_id );
	if ( ! $next instanceof \WP_Post ) {
		return 0;
	}
	if ( 'publish' !== $next->post_status ) {
		return 0;
	}
	if ( ! in_array( $next->post_type, array( 'post', 'page' ), true ) ) {
		return 0;
	}
	return (int) $next->ID;
}

/**
 * @param int $post_id Origin post.
 * @param int $next_id Next stop, or 0 to clear.
 */
function save_next_stop( int $post_id, int $next_id ): void {
	if ( $post_id <= 0 ) {
		return;
	}
	$next_id = next_choice_valid( $post_id, $next_id );
	if ( $next_id < 1 ) {
		delete_post_meta( $post_id, META_NEXT );
		return;
	}
	update_post_meta( $post_id, META_NEXT, $next_id );
}

/**
 * @param int $post_id Origin post.
 */
function next_stop_id( int $post_id ): int {
	if ( $post_id <= 0 ) {
		return 0;
	}
	return next_choice_valid( $post_id, (int) get_post_meta( $post_id, META_NEXT, true ) );
}

/**
 * Front payload. Empty id means end of the line.
 *
 * @param int $post_id Origin post.
 * @return array{id: int, title: string, url: string}
 */
function next_stop_front( int $post_id ): array {
	$empty = array(
		'id'    => 0,
		'title' => '',
		'url'   => '',
	);
	$id    = next_stop_id( $post_id );
	if ( $id < 1 ) {
		return $empty;
	}
	$url = get_permalink( $id );
	if ( ! is_string( $url ) || '' === $url ) {
		return $empty;
	}
	return array(
		'id'    => $id,
		'title' => ticket_text( get_the_title( $id ) ),
		'url'   => $url,
	);
}

/**
 * Recent published writing an editor can point this post at.
 *
 * @param int $post_id Origin post.
 * @return list<array{id: int, title: string}>
 */
function next_stop_choices( int $post_id ): array {
	$current = next_stop_id( $post_id );
	$out     = array();
	$seen    = array();
	if ( $current > 0 ) {
		$out[]            = array(
			'id'    => $current,
			'title' => get_the_title( $current ),
		);
		$seen[ $current ] = true;
	}
	$query = new \WP_Query(
		array(
			'post_type'              => array( 'post', 'page' ),
			'post_status'            => 'publish',
			'orderby'                => 'date',
			'order'                  => 'DESC',
			'posts_per_page'         => NEXT_PICK,
			'post__not_in'           => $post_id > 0 ? array( $post_id ) : array(),
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		)
	);
	foreach ( $query->posts as $post ) {
		if ( ! $post instanceof \WP_Post ) {
			continue;
		}
		$id = (int) $post->ID;
		if ( isset( $seen[ $id ] ) ) {
			continue;
		}
		$out[]       = array(
			'id'    => $id,
			'title' => get_the_title( $post ),
		);
		$seen[ $id ] = true;
	}
	return $out;
}

/**
 * @param array{title?: string, next_title?: string} $item Row.
 */
function line_note( array $item ): string {
	return sprintf(
		/* translators: 1: origin title, 2: next title */
		__( '%1$s finishes into %2$s.', 'scroll-meter' ),
		isset( $item['title'] ) ? (string) $item['title'] : '',
		isset( $item['next_title'] ) ? (string) $item['next_title'] : ''
	);
}

/**
 * @param list<array{id: int}> $rows Line.
 */
function line_story( array $rows ): string {
	$n = count( $rows );
	if ( $n < 1 ) {
		return __( 'No next stops yet. Pick one in the editor so a finish recap can send people on.', 'scroll-meter' );
	}
	return sprintf(
		/* translators: %s: how many posts */
		_n( '%s post points at a next stop. Click a row.', '%s posts point at a next stop. Click a row.', $n, 'scroll-meter' ),
		number_format_i18n( $n )
	);
}

/**
 * Editorial next stops. Derived from post meta, never visitors.
 *
 * @return list<array{id: int, title: string, next_id: int, next_title: string, note: string}>
 */
function line_board( int $limit = 8 ): array {
	$limit = max( 1, min( LINE_MAX, $limit ) );
	$query = new \WP_Query(
		array(
			'post_type'              => array( 'post', 'page' ),
			'post_status'            => 'publish',
			'orderby'                => 'modified',
			'order'                  => 'DESC',
			'posts_per_page'         => LINE_SCAN,
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		)
	);
	$items = array();
	foreach ( $query->posts as $post ) {
		if ( ! $post instanceof \WP_Post ) {
			continue;
		}
		$id = (int) $post->ID;
		if ( ! current_user_can( 'edit_post', $id ) ) {
			continue;
		}
		$next = next_stop_front( $id );
		if ( $next['id'] < 1 ) {
			continue;
		}
		$item         = array(
			'id'         => $id,
			'title'      => get_the_title( $post ),
			'next_id'    => (int) $next['id'],
			'next_title' => (string) $next['title'],
			'note'       => '',
		);
		$item['note'] = line_note( $item );
		$items[]      = $item;
		if ( count( $items ) >= $limit ) {
			break;
		}
	}
	return $items;
}

/**
 * Next-stop list. Escapes every text node. Editorial only.
 *
 * @param list<array{id: int, title: string, next_title: string, note: string}> $rows Board.
 */
function line_markup( array $rows = array() ): string {
	if ( array() === $rows ) {
		$rows = line_board();
	}
	$html = '<ul class="sm-silent sm-line-list" id="scroll-meter-line-list">';
	foreach ( $rows as $item ) {
		$id = isset( $item['id'] ) ? (int) $item['id'] : 0;
		if ( $id <= 0 ) {
			continue;
		}
		$title = isset( $item['title'] ) ? (string) $item['title'] : '';
		$next  = isset( $item['next_title'] ) ? (string) $item['next_title'] : '';
		$note  = isset( $item['note'] ) ? (string) $item['note'] : line_note( $item );
		$html .= sprintf(
			'<li><button type="button" class="sm-topic" data-sm-line="%1$s" data-sm-line-title="%2$s" data-sm-line-note="%3$s"><span>%4$s</span><span>%5$s</span></button></li>',
			esc_attr( (string) $id ),
			esc_attr( $title ),
			esc_attr( $note ),
			esc_html( $title ),
			esc_html( $next )
		);
	}
	$html .= '</ul>';
	return $html;
}

/**
 * Ride titles. Tags come off. Length is capped so the HUD stays a HUD.
 *
 * @param string $raw Name or pitch.
 * @param int    $max Max characters.
 */
function ride_text( string $raw, int $max ): string {
	$text = trim( (string) preg_replace( '/\s+/', ' ', wp_strip_all_tags( $raw ) ) );
	$max  = max( 1, $max );
	if ( function_exists( 'mb_substr' ) ) {
		if ( function_exists( 'mb_strlen' ) && mb_strlen( $text ) > $max ) {
			return (string) mb_substr( $text, 0, $max - 1 ) . '…';
		}
		return $text;
	}
	if ( strlen( $text ) > $max ) {
		return substr( $text, 0, $max - 1 ) . '…';
	}
	return $text;
}

/**
 * @return array{name: string, pitch: string, stops: list<int>}
 */
function empty_ride(): array {
	return array(
		'name'  => '',
		'pitch' => '',
		'stops' => array(),
	);
}

/**
 * A published post or page. Duplicates are dropped by the saver.
 *
 * @param int $post_id Candidate.
 */
function ride_stop_valid( int $post_id ): int {
	if ( $post_id <= 0 || ! post_is_public( $post_id ) ) {
		return 0;
	}
	return $post_id;
}

/**
 * Named reading tour. Editorial only — never a visitor.
 *
 * @return array{name: string, pitch: string, stops: list<int>}
 */
function ride_get(): array {
	$empty = empty_ride();
	$saved = get_option( OPTION_RIDE, array() );
	if ( ! is_array( $saved ) ) {
		return $empty;
	}
	$empty['name']  = ride_text( isset( $saved['name'] ) ? (string) $saved['name'] : '', RIDE_NAME );
	$empty['pitch'] = ride_text( isset( $saved['pitch'] ) ? (string) $saved['pitch'] : '', RIDE_PITCH );
	$raw            = isset( $saved['stops'] ) && is_array( $saved['stops'] ) ? $saved['stops'] : array();
	$stops          = array();
	$seen           = array();
	foreach ( $raw as $id ) {
		$id = ride_stop_valid( (int) $id );
		if ( $id < 1 || isset( $seen[ $id ] ) ) {
			continue;
		}
		$stops[]     = $id;
		$seen[ $id ] = true;
		if ( count( $stops ) >= RIDE_MAX ) {
			break;
		}
	}
	$empty['stops'] = $stops;
	return $empty;
}

/**
 * A live ride has a name and at least two stations.
 */
function ride_is_live(): bool {
	$ride = ride_get();
	return '' !== $ride['name'] && count( $ride['stops'] ) >= 2;
}

/**
 * @param string     $name  Ride name.
 * @param string     $pitch One-line pitch.
 * @param list<mixed> $ids  Ordered post IDs.
 */
function save_ride( string $name, string $pitch, array $ids ): void {
	$name  = ride_text( $name, RIDE_NAME );
	$pitch = ride_text( $pitch, RIDE_PITCH );
	$stops = array();
	$seen  = array();
	foreach ( $ids as $id ) {
		$id = ride_stop_valid( (int) $id );
		if ( $id < 1 || isset( $seen[ $id ] ) ) {
			continue;
		}
		$stops[]     = $id;
		$seen[ $id ] = true;
		if ( count( $stops ) >= RIDE_MAX ) {
			break;
		}
	}
	if ( '' === $name && array() === $stops ) {
		delete_option( OPTION_RIDE );
		return;
	}
	update_option(
		OPTION_RIDE,
		array(
			'name'  => $name,
			'pitch' => $pitch,
			'stops' => $stops,
		),
		false
	);
}

/**
 * Published writing an editor can put on the ride.
 *
 * @return list<array{id: int, title: string}>
 */
function ride_choices(): array {
	$ride = ride_get();
	$out  = array();
	$seen = array();
	foreach ( $ride['stops'] as $id ) {
		$id = ride_stop_valid( (int) $id );
		if ( $id < 1 ) {
			continue;
		}
		$out[]       = array(
			'id'    => $id,
			'title' => get_the_title( $id ),
		);
		$seen[ $id ] = true;
	}
	$query = new \WP_Query(
		array(
			'post_type'              => array( 'post', 'page' ),
			'post_status'            => 'publish',
			'orderby'                => 'date',
			'order'                  => 'DESC',
			'posts_per_page'         => NEXT_PICK,
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		)
	);
	foreach ( $query->posts as $post ) {
		if ( ! $post instanceof \WP_Post ) {
			continue;
		}
		$id = (int) $post->ID;
		if ( isset( $seen[ $id ] ) ) {
			continue;
		}
		$out[]       = array(
			'id'    => $id,
			'title' => get_the_title( $post ),
		);
		$seen[ $id ] = true;
	}
	return $out;
}

/**
 * Front payload. Empty name means the HUD stays off.
 *
 * @param int $post_id Current post, or 0.
 * @return array{name: string, pitch: string, here: int, stops: list<array{id: int, title: string, url: string, index: int, words: int, minutes: int}>}
 */
function ride_front( int $post_id ): array {
	$empty = array(
		'name'  => '',
		'pitch' => '',
		'here'  => -1,
		'stops' => array(),
	);
	if ( ! ride_is_live() ) {
		return $empty;
	}
	$ride  = ride_get();
	$here  = -1;
	$stops = array();
	foreach ( $ride['stops'] as $i => $id ) {
		$url = get_permalink( $id );
		if ( ! is_string( $url ) || '' === $url ) {
			continue;
		}
		$words   = post_word_count( (int) $id );
		$stops[] = array(
			'id'      => (int) $id,
			'title'   => ticket_text( get_the_title( $id ) ),
			'url'     => $url,
			'index'   => (int) $i,
			'words'   => $words,
			'minutes' => ferry_minutes( $words ),
		);
		if ( (int) $id === $post_id ) {
			$here = count( $stops ) - 1;
		}
	}
	if ( count( $stops ) < 2 ) {
		return $empty;
	}
	return array(
		'name'  => $ride['name'],
		'pitch' => $ride['pitch'],
		'here'  => $here,
		'stops' => $stops,
	);
}

/**
 * @param int $post_id Post.
 */
function ride_index( int $post_id ): int {
	if ( $post_id <= 0 || ! ride_is_live() ) {
		return -1;
	}
	foreach ( ride_get()['stops'] as $i => $id ) {
		if ( (int) $id === $post_id ) {
			return (int) $i;
		}
	}
	return -1;
}

/**
 * @param array{title?: string, index?: int, ending?: int} $item Station.
 * @param string                                           $name Ride name.
 */
function ride_note( array $item, string $name ): string {
	$n = (int) ( isset( $item['index'] ) ? $item['index'] : 0 ) + 1;
	return sprintf(
		/* translators: 1: station number, 2: ride name, 3: post title, 4: finish percent */
		__( 'Station %1$s on %2$s: %3$s. %4$s%% finished. Totals only.', 'scroll-meter' ),
		number_format_i18n( $n ),
		$name,
		isset( $item['title'] ) ? (string) $item['title'] : '',
		number_format_i18n( isset( $item['ending'] ) ? (int) $item['ending'] : 0 )
	);
}

/**
 * @param list<array{id: int}> $rows Stations.
 */
function ride_story( array $rows ): string {
	$n = count( $rows );
	if ( $n < 1 ) {
		return __( 'No night ride yet. Name one with at least two published posts on the Share tab.', 'scroll-meter' );
	}
	return sprintf(
		/* translators: 1: how many stations, 2: ride name */
		_n( '%1$s station on %2$s. Click a stop.', '%1$s stations on %2$s. Click a stop.', $n, 'scroll-meter' ),
		number_format_i18n( $n ),
		ride_get()['name']
	);
}

/**
 * Stations with stored metres. Derived, never stored as a board. Never visitors.
 *
 * @return list<array{id: int, index: int, title: string, px: int, hits: int, ending: int, note: string}>
 */
function ride_board(): array {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return array();
	}
	if ( ! ride_is_live() ) {
		return array();
	}
	$ride = ride_get();
	$out  = array();
	foreach ( $ride['stops'] as $i => $id ) {
		$id = (int) $id;
		if ( $id <= 0 || ! current_user_can( 'edit_post', $id ) ) {
			continue;
		}
		$px           = (int) get_post_meta( $id, META_PX, true );
		$hits         = (int) get_post_meta( $id, META_HITS, true );
		$item         = array(
			'id'     => $id,
			'index'  => (int) $i,
			'title'  => get_the_title( $id ),
			'px'     => $px,
			'hits'   => $hits,
			'ending' => depth_rate( post_depth( $id ), $hits, 100 ),
			'note'   => '',
		);
		$item['note'] = ride_note( $item, $ride['name'] );
		$out[]        = $item;
	}
	return $out;
}

/**
 * Station list. Escapes every text node. Editorial only.
 *
 * @param list<array{id: int, title: string, px: int, note: string}> $rows Board.
 */
function ride_markup( array $rows = array() ): string {
	if ( array() === $rows ) {
		$rows = ride_board();
	}
	$html = '<ol class="sm-silent sm-ride-list" id="scroll-meter-ride-list">';
	foreach ( $rows as $item ) {
		$id = isset( $item['id'] ) ? (int) $item['id'] : 0;
		if ( $id <= 0 ) {
			continue;
		}
		$title = isset( $item['title'] ) ? (string) $item['title'] : '';
		$dist  = format_px( (float) ( isset( $item['px'] ) ? (int) $item['px'] : 0 ) );
		$note  = isset( $item['note'] ) ? (string) $item['note'] : '';
		$html .= sprintf(
			'<li><button type="button" class="sm-topic" data-sm-ride="%1$s" data-sm-ride-title="%2$s" data-sm-ride-note="%3$s"><span>%4$s</span><span>%5$s</span></button></li>',
			esc_attr( (string) $id ),
			esc_attr( $title ),
			esc_attr( $note ),
			esc_html( $title ),
			esc_html( $dist )
		);
	}
	$html .= '</ol>';
	return $html;
}

/**
 * Metro map of the named ride. Totals only.
 *
 * @param list<array{id: int, title: string, px: int, index?: int}> $rows Stations.
 * @param string                                                   $name Ride name.
 */
function ride_map_svg( array $rows = array(), string $name = '' ): string {
	if ( array() === $rows ) {
		$rows = ride_board();
	}
	if ( '' === $name ) {
		$name = ride_get()['name'];
	}
	$n = count( $rows );
	if ( $n < 1 ) {
		return '';
	}
	$width   = 960;
	$height  = 220;
	$pad     = 72;
	$inner   = $width - ( 2 * $pad );
	$y       = 96;
	$kicker  = esc_html__( 'Night ride', 'scroll-meter' );
	$title   = esc_html( ticket_text( $name ) );
	$parts   = array();
	$parts[] = '<line x1="' . esc_attr( (string) $pad ) . '" y1="' . esc_attr( (string) $y ) . '" x2="' . esc_attr( (string) ( $width - $pad ) ) . '" y2="' . esc_attr( (string) $y ) . '" stroke="#2ee6c8" stroke-width="7" stroke-linecap="round"/>';
	foreach ( $rows as $i => $item ) {
		$t       = 1 === $n ? 0.5 : ( $i / max( 1, $n - 1 ) );
		$x       = $pad + ( $t * $inner );
		$id      = isset( $item['id'] ) ? (int) $item['id'] : 0;
		$label   = esc_html( ride_text( isset( $item['title'] ) ? (string) $item['title'] : '', 18 ) );
		$dist    = esc_html( format_px( (float) ( isset( $item['px'] ) ? (int) $item['px'] : 0 ) ) );
		$num     = esc_html( (string) ( $i + 1 ) );
		$x_s     = esc_attr( number_format( $x, 2, '.', '' ) );
		$parts[] = '<g data-sm-ride-stop="' . esc_attr( (string) $id ) . '">';
		$parts[] = '<circle cx="' . $x_s . '" cy="' . esc_attr( (string) $y ) . '" r="16" fill="#10182a" stroke="#ffb020" stroke-width="4"/>';
		$parts[] = '<text x="' . $x_s . '" y="' . esc_attr( (string) ( $y + 5 ) ) . '" fill="#ffd27a" font-size="13" font-family="system-ui,sans-serif" font-weight="800" text-anchor="middle">' . $num . '</text>';
		$parts[] = '<text x="' . $x_s . '" y="' . esc_attr( (string) ( $y + 42 ) ) . '" fill="#e8fbff" font-size="14" font-family="system-ui,sans-serif" font-weight="700" text-anchor="middle">' . $label . '</text>';
		$parts[] = '<text x="' . $x_s . '" y="' . esc_attr( (string) ( $y + 62 ) ) . '" fill="#2ee6c8" font-size="12" font-family="system-ui,sans-serif" font-weight="700" text-anchor="middle">' . $dist . '</text>';
		$parts[] = '</g>';
	}
	return '<svg xmlns="http://www.w3.org/2000/svg" id="scroll-meter-ride-svg" class="sm-ride-svg" viewBox="0 0 960 220" width="100%" role="img"><title>'
		. esc_html__( 'Night ride map', 'scroll-meter' )
		. '</title><rect width="960" height="220" rx="24" fill="#10182a"/>'
		. '<text x="72" y="36" fill="#ffd27a" font-size="12" font-family="system-ui,sans-serif" font-weight="700" letter-spacing="3">' . $kicker . '</text>'
		. '<text x="200" y="38" fill="#e8fbff" font-size="18" font-family="system-ui,sans-serif" font-weight="700">' . $title . '</text>'
		. implode( '', $parts )
		. '</svg>';
}

/**
 * Fixed seats for a constellation of up to eight stations.
 *
 * @param int $n How many stars.
 * @return list<array{0: int, 1: int}>
 */
function sky_star_points( int $n ): array {
	$all = array(
		array( 168, 268 ),
		array( 268, 148 ),
		array( 388, 210 ),
		array( 508, 118 ),
		array( 628, 198 ),
		array( 748, 142 ),
		array( 838, 248 ),
		array( 438, 312 ),
	);
	if ( $n < 1 ) {
		return array();
	}
	return array_slice( $all, 0, min( 8, $n ) );
}

/**
 * @param array{title?: string, index?: int, px?: int} $item Station.
 * @param string                                       $name Ride name.
 */
function sky_note( array $item, string $name ): string {
	$n = (int) ( isset( $item['index'] ) ? $item['index'] : 0 ) + 1;
	return sprintf(
		/* translators: 1: station number, 2: ride name, 3: post title, 4: formatted distance */
		__( 'Star %1$s on %2$s: %3$s. %4$s of stored miles. Totals only.', 'scroll-meter' ),
		number_format_i18n( $n ),
		$name,
		isset( $item['title'] ) ? (string) $item['title'] : '',
		format_px( (float) ( isset( $item['px'] ) ? (int) $item['px'] : 0 ) )
	);
}

/**
 * @param list<array{id: int}> $rows Stations.
 */
function sky_story( array $rows ): string {
	$n = count( $rows );
	if ( $n < 1 ) {
		return __( 'No night sky yet. Name a ride, then stored miles on those posts become stars. Never people.', 'scroll-meter' );
	}
	return sprintf(
		/* translators: 1: how many stars, 2: ride name */
		_n( '%1$s star on %2$s. Stored miles, never people. Click a star.', '%1$s stars on %2$s. Stored miles, never people. Click a star.', $n, 'scroll-meter' ),
		number_format_i18n( $n ),
		ride_get()['name']
	);
}

/**
 * Constellation of stored ride miles. Derived, never a visitor.
 *
 * @param list<array{id: int, title: string, px: int, index?: int}> $rows Stations.
 * @param string                                                   $name Ride name.
 */
function sky_svg( array $rows = array(), string $name = '' ): string {
	if ( array() === $rows ) {
		$rows = ride_board();
	}
	if ( '' === $name ) {
		$name = ride_get()['name'];
	}
	$n = count( $rows );
	if ( $n < 1 ) {
		return '';
	}
	$max_px = 1;
	foreach ( $rows as $item ) {
		$px = isset( $item['px'] ) ? (int) $item['px'] : 0;
		if ( $px > $max_px ) {
			$max_px = $px;
		}
	}
	$points = sky_star_points( $n );
	$kicker = esc_html__( 'Night sky', 'scroll-meter' );
	$title  = esc_html( ticket_text( $name ) );
	$poly   = array();
	$parts  = array();
	$dust   = array(
		array( 92, 88 ),
		array( 140, 176 ),
		array( 220, 64 ),
		array( 310, 96 ),
		array( 360, 300 ),
		array( 470, 72 ),
		array( 560, 310 ),
		array( 670, 64 ),
		array( 720, 300 ),
		array( 800, 88 ),
		array( 880, 180 ),
		array( 900, 320 ),
	);
	foreach ( $dust as $speck ) {
		$parts[] = '<circle cx="' . esc_attr( (string) $speck[0] ) . '" cy="' . esc_attr( (string) $speck[1] ) . '" r="1.6" fill="#e8fbff" fill-opacity="0.35"/>';
	}
	foreach ( $rows as $i => $item ) {
		if ( ! isset( $points[ $i ] ) ) {
			continue;
		}
		$x       = (int) $points[ $i ][0];
		$y       = (int) $points[ $i ][1];
		$poly[]  = $x . ',' . $y;
		$id      = isset( $item['id'] ) ? (int) $item['id'] : 0;
		$px      = isset( $item['px'] ) ? (int) $item['px'] : 0;
		$r       = 8.0 + ( ( $px / $max_px ) * 10.0 );
		$label   = esc_html( ride_text( isset( $item['title'] ) ? (string) $item['title'] : '', 18 ) );
		$dist    = esc_html( format_px( (float) $px ) );
		$num     = esc_html( (string) ( $i + 1 ) );
		$note    = sky_note( $item, $name );
		$x_s     = esc_attr( (string) $x );
		$y_s     = esc_attr( (string) $y );
		$r_s     = esc_attr( number_format( $r, 2, '.', '' ) );
		$g_s     = esc_attr( number_format( $r + 10, 2, '.', '' ) );
		$parts[] = '<g data-sm-sky-star="' . esc_attr( (string) $id ) . '" data-sm-post="' . esc_attr( (string) $id ) . '" data-sm-sky-note="' . esc_attr( $note ) . '">';
		$parts[] = '<circle class="sm-sky-glow" cx="' . $x_s . '" cy="' . $y_s . '" r="' . $g_s . '" fill="#2ee6c8" fill-opacity="0.16"/>';
		$parts[] = '<circle class="sm-sky-core" cx="' . $x_s . '" cy="' . $y_s . '" r="' . $r_s . '" fill="#ffd27a" stroke="#ffb020" stroke-width="2"/>';
		$parts[] = '<text x="' . $x_s . '" y="' . esc_attr( (string) ( $y + 4 ) ) . '" fill="#201808" font-size="11" font-family="system-ui,sans-serif" font-weight="800" text-anchor="middle">' . $num . '</text>';
		$parts[] = '<text x="' . $x_s . '" y="' . esc_attr( (string) ( $y + (int) round( $r ) + 18 ) ) . '" fill="#e8fbff" font-size="13" font-family="system-ui,sans-serif" font-weight="700" text-anchor="middle">' . $label . '</text>';
		$parts[] = '<text x="' . $x_s . '" y="' . esc_attr( (string) ( $y + (int) round( $r ) + 34 ) ) . '" fill="#2ee6c8" font-size="11" font-family="system-ui,sans-serif" font-weight="700" text-anchor="middle">' . $dist . '</text>';
		$parts[] = '</g>';
	}
	$line = '';
	if ( count( $poly ) >= 2 ) {
		$line = '<polyline points="' . esc_attr( implode( ' ', $poly ) ) . '" fill="none" stroke="#2ee6c8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" stroke-opacity="0.55"/>';
	}
	return '<svg xmlns="http://www.w3.org/2000/svg" id="scroll-meter-sky-svg" class="sm-sky-svg" viewBox="0 0 960 420" width="100%" role="img"><title>'
		. esc_html__( 'Night sky of stored miles', 'scroll-meter' )
		. '</title><defs><linearGradient id="smSkyBg" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#10182a"/><stop offset="1" stop-color="#1a2744"/></linearGradient></defs>'
		. '<rect width="960" height="420" rx="28" fill="url(#smSkyBg)"/>'
		. '<circle cx="860" cy="70" r="36" fill="#e8fbff" fill-opacity="0.12"/>'
		. '<circle cx="848" cy="62" r="28" fill="#10182a"/>'
		. '<text x="72" y="48" fill="#ffd27a" font-size="12" font-family="system-ui,sans-serif" font-weight="700" letter-spacing="3">' . $kicker . '</text>'
		. '<text x="200" y="50" fill="#e8fbff" font-size="22" font-family="system-ui,sans-serif" font-weight="700">' . $title . '</text>'
		. $line
		. implode( '', $parts )
		. '</svg>';
}

/**
 * Last station of a live ride. Zero when there is no harbour yet.
 */
function harbour_id(): int {
	if ( ! ride_is_live() ) {
		return 0;
	}
	$stops = ride_get()['stops'];
	$n     = count( $stops );
	if ( $n < 2 ) {
		return 0;
	}
	return (int) $stops[ $n - 1 ];
}

/**
 * Dock seats. The last station is always the lighthouse on the right.
 *
 * @param int $n How many stations.
 * @return list<array{0: int, 1: int}> x, lighthouse flag.
 */
function harbour_dock_points( int $n ): array {
	$n = max( 0, min( 8, $n ) );
	if ( $n < 1 ) {
		return array();
	}
	$out   = array();
	$left  = 130;
	$right = 828;
	for ( $i = 0; $i < $n; $i++ ) {
		$t     = ( 1 === $n ) ? 1.0 : ( $i / ( $n - 1 ) );
		$out[] = array( $left + (int) round( ( $right - $left ) * $t ), $i === $n - 1 ? 1 : 0 );
	}
	return $out;
}

/**
 * @param array{title?: string, index?: int, ending?: int} $item Station.
 * @param string                                           $name Ride name.
 * @param bool                                             $is_harbour Last station.
 */
function harbour_note( array $item, string $name, bool $is_harbour = false ): string {
	$title = isset( $item['title'] ) ? (string) $item['title'] : '';
	$rate  = number_format_i18n( isset( $item['ending'] ) ? (int) $item['ending'] : 0 );
	if ( $is_harbour ) {
		return sprintf(
			/* translators: 1: ride name, 2: post title, 3: finish percent */
			__( 'Harbour of %1$s: %2$s. %3$s%% finished. Totals only.', 'scroll-meter' ),
			$name,
			$title,
			$rate
		);
	}
	$n = (int) ( isset( $item['index'] ) ? $item['index'] : 0 ) + 1;
	return sprintf(
		/* translators: 1: dock number, 2: ride name, 3: post title, 4: finish percent */
		__( 'Dock %1$s on %2$s: %3$s. %4$s%% finished. Totals only.', 'scroll-meter' ),
		number_format_i18n( $n ),
		$name,
		$title,
		$rate
	);
}

/**
 * @param list<array{id: int}> $rows Stations.
 */
function harbour_story( array $rows ): string {
	$n = count( $rows );
	if ( $n < 1 ) {
		return __( 'No harbour yet. Name a night ride; the last station is the harbour. Stored finish rates, never people.', 'scroll-meter' );
	}
	return sprintf(
		/* translators: 1: how many docks, 2: ride name */
		_n( '%1$s dock on %2$s. The last station is the harbour. Stored finish rates, never people. Click a dock.', '%1$s docks on %2$s. The last station is the harbour. Stored finish rates, never people. Click a dock.', $n, 'scroll-meter' ),
		number_format_i18n( $n ),
		ride_get()['name']
	);
}

/**
 * Line shown on the editor metabox. Ride posts only.
 *
 * @param int $post_id Current post.
 */
function harbour_meta_text( int $post_id ): string {
	if ( $post_id <= 0 || ! ride_is_live() ) {
		return '';
	}
	$ride = ride_get();
	$hid  = harbour_id();
	if ( $hid < 1 ) {
		return '';
	}
	if ( $post_id === $hid ) {
		return sprintf(
			/* translators: %s: ride name */
			__( 'This post is the harbour of %s. Stamp every station in a browser to light the docks.', 'scroll-meter' ),
			$ride['name']
		);
	}
	if ( ride_index( $post_id ) < 0 ) {
		return '';
	}
	return sprintf(
		/* translators: 1: ride name, 2: harbour post title */
		__( 'The harbour of %1$s is %2$s. Stamp every station in a browser to make harbour.', 'scroll-meter' ),
		$ride['name'],
		get_the_title( $hid )
	);
}

/**
 * Harbour chart of stored finish rates. Derived, never a visitor.
 *
 * @param list<array{id: int, title: string, px: int, index?: int, ending?: int}> $rows Stations.
 * @param string                                                                 $name Ride name.
 */
function harbour_svg( array $rows = array(), string $name = '' ): string {
	if ( array() === $rows ) {
		$rows = ride_board();
	}
	if ( '' === $name ) {
		$name = ride_get()['name'];
	}
	$n = count( $rows );
	if ( $n < 1 ) {
		return '';
	}
	$points = harbour_dock_points( $n );
	$kicker = esc_html__( 'Night harbour', 'scroll-meter' );
	$title  = esc_html( ticket_text( $name ) );
	$parts  = array();
	$dust   = array(
		array( 86, 72 ),
		array( 160, 118 ),
		array( 240, 54 ),
		array( 318, 96 ),
		array( 410, 44 ),
		array( 520, 78 ),
		array( 610, 36 ),
		array( 700, 88 ),
		array( 880, 48 ),
		array( 930, 110 ),
	);
	foreach ( $dust as $speck ) {
		$parts[] = '<circle cx="' . esc_attr( (string) $speck[0] ) . '" cy="' . esc_attr( (string) $speck[1] ) . '" r="1.5" fill="#e8fbff" fill-opacity="0.38"/>';
	}
	$last = $n - 1;
	foreach ( $rows as $i => $item ) {
		if ( ! isset( $points[ $i ] ) ) {
			continue;
		}
		$x        = (int) $points[ $i ][0];
		$is_light = 1 === (int) $points[ $i ][1] || $i === $last;
		$id       = isset( $item['id'] ) ? (int) $item['id'] : 0;
		$ending   = isset( $item['ending'] ) ? max( 0, min( 100, (int) $item['ending'] ) ) : 0;
		$glow     = number_format( 0.12 + ( $ending / 100 ) * 0.55, 2, '.', '' );
		$lamp     = $ending >= 50 ? '#ffd27a' : '#7f93ad';
		$label    = esc_html( ride_text( isset( $item['title'] ) ? (string) $item['title'] : '', 16 ) );
		$rate     = esc_html( number_format_i18n( $ending ) . '%' );
		$num      = esc_html( (string) ( $i + 1 ) );
		$note     = harbour_note( $item, $name, $is_light );
		$x_s      = esc_attr( (string) $x );
		$parts[]  = '<g data-sm-harbour-dock="' . esc_attr( (string) $id ) . '" data-sm-post="' . esc_attr( (string) $id ) . '" data-sm-harbour-note="' . esc_attr( $note ) . '" pointer-events="all">';
		if ( $is_light ) {
			$beam    = number_format( 0.08 + ( $ending / 100 ) * 0.22, 2, '.', '' );
			$parts[] = '<polygon points="828,118 960,168 960,268" fill="#ffd27a" fill-opacity="' . esc_attr( $beam ) . '" pointer-events="none"/>';
			$parts[] = '<ellipse cx="828" cy="278" rx="58" ry="20" fill="#1a2744"/>';
			$parts[] = '<rect x="812" y="132" width="32" height="138" rx="4" fill="#152238" stroke="#ffb020" stroke-width="3"/>';
			$parts[] = '<rect x="806" y="118" width="44" height="22" rx="4" fill="#10182a" stroke="#ffd27a" stroke-width="2"/>';
			$parts[] = '<circle class="sm-harbour-lamp" cx="828" cy="128" r="11" fill="' . esc_attr( $lamp ) . '" fill-opacity="' . esc_attr( $glow ) . '"/>';
			$parts[] = '<circle cx="828" cy="128" r="6" fill="' . esc_attr( $lamp ) . '"/>';
			$parts[] = '<text x="828" y="248" fill="#ffd27a" font-size="12" font-family="system-ui,sans-serif" font-weight="800" text-anchor="middle">' . $num . '</text>';
		} else {
			$parts[] = '<line x1="' . $x_s . '" y1="268" x2="' . $x_s . '" y2="318" stroke="#2ee6c8" stroke-width="4" stroke-linecap="round" stroke-opacity="0.45"/>';
			$parts[] = '<rect x="' . esc_attr( (string) ( $x - 18 ) ) . '" y="258" width="36" height="12" rx="3" fill="#1a2744" stroke="#2ee6c8" stroke-width="2"/>';
			$parts[] = '<rect x="' . esc_attr( (string) ( $x - 3 ) ) . '" y="228" width="6" height="32" fill="#c9d7ea"/>';
			$parts[] = '<circle class="sm-harbour-lamp" cx="' . $x_s . '" cy="224" r="9" fill="' . esc_attr( $lamp ) . '" fill-opacity="' . esc_attr( $glow ) . '"/>';
			$parts[] = '<circle cx="' . $x_s . '" cy="224" r="5" fill="' . esc_attr( $lamp ) . '"/>';
			$parts[] = '<text x="' . $x_s . '" y="254" fill="#e8fbff" font-size="11" font-family="system-ui,sans-serif" font-weight="800" text-anchor="middle">' . $num . '</text>';
		}
		$parts[] = '<text x="' . $x_s . '" y="348" fill="#e8fbff" font-size="13" font-family="system-ui,sans-serif" font-weight="700" text-anchor="middle">' . $label . '</text>';
		$parts[] = '<text x="' . $x_s . '" y="368" fill="#2ee6c8" font-size="12" font-family="system-ui,sans-serif" font-weight="700" text-anchor="middle">' . $rate . '</text>';
		$parts[] = '</g>';
	}
	return '<svg xmlns="http://www.w3.org/2000/svg" id="scroll-meter-harbour-svg" class="sm-harbour-svg" viewBox="0 0 960 420" width="100%" role="img"><title>'
		. esc_html__( 'Night harbour of stored finish rates', 'scroll-meter' )
		. '</title><defs><linearGradient id="smHarbourSky" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#10182a"/><stop offset="1" stop-color="#15284a"/></linearGradient><linearGradient id="smHarbourWater" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#12344c"/><stop offset="1" stop-color="#0b1c2e"/></linearGradient></defs>'
		. '<rect width="960" height="420" rx="28" fill="url(#smHarbourSky)" pointer-events="none"/>'
		. '<circle cx="88" cy="78" r="34" fill="#e8fbff" fill-opacity="0.16"/>'
		. '<circle cx="76" cy="70" r="26" fill="#10182a"/>'
		. '<path d="M0 292 C 160 276, 320 310, 480 288 S 800 270, 960 300 L 960 420 L 0 420 Z" fill="url(#smHarbourWater)"/>'
		. '<path d="M0 268 C 200 250, 420 278, 640 256 S 860 248, 960 262 L 960 292 L 0 292 Z" fill="#152238"/>'
		. '<path d="M0 304 C 180 322, 360 290, 540 312 S 820 296, 960 320" fill="none" stroke="#2ee6c8" stroke-width="2" stroke-opacity="0.22"/>'
		. '<text x="72" y="44" fill="#ffd27a" font-size="12" font-family="system-ui,sans-serif" font-weight="700" letter-spacing="3">' . $kicker . '</text>'
		. '<text x="232" y="46" fill="#e8fbff" font-size="22" font-family="system-ui,sans-serif" font-weight="700">' . $title . '</text>'
		. implode( '', $parts )
		. '</svg>';
}

/**
 * Silent-reading minutes from the writing, never from a visitor.
 *
 * @param int $words Token count of the post.
 */
function ferry_minutes( int $words ): int {
	if ( $words < 1 ) {
		return 0;
	}
	return (int) max( 1, (int) ceil( $words / (float) FERRY_WPM ) );
}

/**
 * Crossing time on a board row. Derived on the fly so a visitor is never stored.
 *
 * @param array{id?: int, minutes?: int} $item Station.
 */
function ferry_row_minutes( array $item ): int {
	if ( isset( $item['minutes'] ) ) {
		return max( 0, (int) $item['minutes'] );
	}
	$id = isset( $item['id'] ) ? (int) $item['id'] : 0;
	return $id > 0 ? ferry_minutes( post_word_count( $id ) ) : 0;
}

/**
 * @param list<array{id?: int, minutes?: int}> $rows Stations.
 */
function ferry_minutes_total( array $rows ): int {
	$sum = 0;
	foreach ( $rows as $item ) {
		$sum += ferry_row_minutes( $item );
	}
	return $sum;
}

/**
 * @param array{title?: string, index?: int, ending?: int, minutes?: int, id?: int} $item Station.
 * @param string                                                                     $name Ride name.
 */
function ferry_note( array $item, string $name ): string {
	$n   = (int) ( isset( $item['index'] ) ? $item['index'] : 0 ) + 1;
	$min = ferry_row_minutes( $item );
	return sprintf(
		/* translators: 1: station number, 2: ride name, 3: post title, 4: minutes, 5: finish percent */
		__( 'Crossing %1$s on %2$s: %3$s. %4$s min from the writing. %5$s%% finished. Totals only.', 'scroll-meter' ),
		number_format_i18n( $n ),
		$name,
		isset( $item['title'] ) ? (string) $item['title'] : '',
		number_format_i18n( $min ),
		number_format_i18n( isset( $item['ending'] ) ? (int) $item['ending'] : 0 )
	);
}

/**
 * @param list<array{id: int}> $rows Stations.
 */
function ferry_story( array $rows ): string {
	$n = count( $rows );
	if ( $n < 1 ) {
		return __( 'No ferry yet. Name a night ride; word counts become crossing times. Stored miles, never people.', 'scroll-meter' );
	}
	return sprintf(
		/* translators: 1: total minutes, 2: ride name, 3: how many stations */
		_n( '%1$s min on %2$s (%3$s crossing). Stored miles, never people. Click a berth.', '%1$s min on %2$s (%3$s crossings). Stored miles, never people. Click a berth.', $n, 'scroll-meter' ),
		number_format_i18n( ferry_minutes_total( $rows ) ),
		ride_get()['name'],
		number_format_i18n( $n )
	);
}

/**
 * Line shown on the editor metabox. Ride posts only.
 *
 * @param int $post_id Current post.
 */
function ferry_meta_text( int $post_id ): string {
	if ( $post_id <= 0 || ! ride_is_live() ) {
		return '';
	}
	$at = ride_index( $post_id );
	if ( $at < 0 ) {
		return '';
	}
	$ride  = ride_get();
	$here  = ferry_minutes( post_word_count( $post_id ) );
	$total = 0;
	foreach ( $ride['stops'] as $id ) {
		$total += ferry_minutes( post_word_count( (int) $id ) );
	}
	return sprintf(
		/* translators: 1: minutes for this post, 2: station number, 3: how many stations, 4: ride name, 5: total minutes */
		__( 'This crossing is %1$s min (station %2$s of %3$s on %4$s). The whole ferry is %5$s min from the writing, never from a visitor.', 'scroll-meter' ),
		number_format_i18n( $here ),
		number_format_i18n( $at + 1 ),
		number_format_i18n( count( $ride['stops'] ) ),
		$ride['name'],
		number_format_i18n( $total )
	);
}

/**
 * Stations with crossing minutes. Derived, never stored as a board. Never visitors.
 *
 * @return list<array{id: int, index: int, title: string, px: int, hits: int, ending: int, words: int, minutes: int, note: string}>
 */
function ferry_board(): array {
	$out = array();
	foreach ( ride_board() as $item ) {
		$id              = isset( $item['id'] ) ? (int) $item['id'] : 0;
		$words           = $id > 0 ? post_word_count( $id ) : 0;
		$item['words']   = $words;
		$item['minutes'] = ferry_minutes( $words );
		$item['note']    = ferry_note( $item, ride_get()['name'] );
		$out[]           = $item;
	}
	return $out;
}

/**
 * Timetable list. Escapes every text node. Totals only.
 *
 * @param list<array{id: int, title: string, minutes?: int, note: string}> $rows Board.
 */
function ferry_markup( array $rows = array() ): string {
	if ( array() === $rows ) {
		$rows = ferry_board();
	}
	$html = '<ol class="sm-silent sm-ferry-list" id="scroll-meter-ferry-list">';
	foreach ( $rows as $item ) {
		$id = isset( $item['id'] ) ? (int) $item['id'] : 0;
		if ( $id <= 0 ) {
			continue;
		}
		$title = isset( $item['title'] ) ? (string) $item['title'] : '';
		$min   = sprintf(
			/* translators: %s: minutes */
			__( '%s min', 'scroll-meter' ),
			number_format_i18n( ferry_row_minutes( $item ) )
		);
		$note  = isset( $item['note'] ) ? (string) $item['note'] : ferry_note( $item, ride_get()['name'] );
		$html .= sprintf(
			'<li><button type="button" class="sm-topic" data-sm-ferry="%1$s" data-sm-ferry-title="%2$s" data-sm-ferry-note="%3$s"><span>%4$s</span><span>%5$s</span></button></li>',
			esc_attr( (string) $id ),
			esc_attr( $title ),
			esc_attr( $note ),
			esc_html( $title ),
			esc_html( $min )
		);
	}
	$html .= '</ol>';
	return $html;
}

/**
 * Seats along the water. Kept even so a two-stop ferry still has room for the hull.
 *
 * @param int $n How many stations.
 * @return list<int> x positions.
 */
function ferry_berth_points( int $n ): array {
	$n = max( 0, min( 8, $n ) );
	if ( $n < 1 ) {
		return array();
	}
	$out   = array();
	$left  = 120;
	$right = 840;
	for ( $i = 0; $i < $n; $i++ ) {
		$t     = ( 1 === $n ) ? 0.5 : ( $i / ( $n - 1 ) );
		$out[] = $left + (int) round( ( $right - $left ) * $t );
	}
	return $out;
}

/**
 * Ferry timetable of stored miles and word-count minutes. Derived, never a visitor.
 *
 * @param list<array{id: int, title: string, px: int, index?: int, ending?: int, minutes?: int}> $rows Stations.
 * @param string                                                                                  $name Ride name.
 */
function ferry_svg( array $rows = array(), string $name = '' ): string {
	if ( array() === $rows ) {
		$rows = ferry_board();
	}
	if ( '' === $name ) {
		$name = ride_get()['name'];
	}
	$n = count( $rows );
	if ( $n < 1 ) {
		return '';
	}
	$points = ferry_berth_points( $n );
	$kicker = esc_html__( 'Night ferry', 'scroll-meter' );
	$title  = esc_html( ticket_text( $name ) );
	$total  = ferry_minutes_total( $rows );
	$time   = esc_html(
		sprintf(
			/* translators: %s: minutes */
			__( '%s min on the water', 'scroll-meter' ),
			number_format_i18n( $total )
		)
	);
	$sum_end = 0;
	foreach ( $rows as $item ) {
		$sum_end += isset( $item['ending'] ) ? max( 0, min( 100, (int) $item['ending'] ) ) : 0;
	}
	$progress = $n > 0 ? ( $sum_end / ( $n * 100 ) ) : 0;
	$boat_x   = 160 + (int) round( $progress * 640 );
	$parts    = array();
	$dust     = array(
		array( 70, 58 ),
		array( 150, 96 ),
		array( 230, 40 ),
		array( 340, 78 ),
		array( 470, 36 ),
		array( 590, 88 ),
		array( 720, 44 ),
		array( 850, 70 ),
		array( 910, 28 ),
	);
	foreach ( $dust as $speck ) {
		$parts[] = '<circle cx="' . esc_attr( (string) $speck[0] ) . '" cy="' . esc_attr( (string) $speck[1] ) . '" r="1.5" fill="#e8fbff" fill-opacity="0.4"/>';
	}
	$wake_x  = esc_attr( (string) $boat_x );
	$parts[] = '<ellipse cx="' . $wake_x . '" cy="318" rx="92" ry="16" fill="#2ee6c8" fill-opacity="0.12"/>';
	$parts[] = '<path d="M' . esc_attr( (string) ( $boat_x - 74 ) ) . ' 292 L ' . esc_attr( (string) ( $boat_x + 86 ) ) . ' 292 L ' . esc_attr( (string) ( $boat_x + 54 ) ) . ' 328 L ' . esc_attr( (string) ( $boat_x - 50 ) ) . ' 328 Z" fill="#15284a" stroke="#2ee6c8" stroke-width="3"/>';
	$parts[] = '<rect x="' . esc_attr( (string) ( $boat_x - 18 ) ) . '" y="262" width="42" height="30" rx="5" fill="#10182a" stroke="#ffd27a" stroke-width="2"/>';
	$parts[] = '<polygon points="' . esc_attr( (string) $boat_x ) . ',232 ' . esc_attr( (string) ( $boat_x + 16 ) ) . ',262 ' . esc_attr( (string) ( $boat_x - 16 ) ) . ',262" fill="#ffd27a"/>';
	foreach ( $rows as $i => $item ) {
		if ( ! isset( $points[ $i ] ) ) {
			continue;
		}
		$x      = (int) $points[ $i ];
		$id     = isset( $item['id'] ) ? (int) $item['id'] : 0;
		$ending = isset( $item['ending'] ) ? max( 0, min( 100, (int) $item['ending'] ) ) : 0;
		$min    = ferry_row_minutes( $item );
		$lamp   = $ending >= 50 ? '#2ee6c8' : '#7f93ad';
		$glow   = number_format( 0.14 + ( $ending / 100 ) * 0.6, 2, '.', '' );
		$label  = esc_html( ride_text( isset( $item['title'] ) ? (string) $item['title'] : '', 16 ) );
		$clock  = esc_html(
			sprintf(
				/* translators: %s: minutes */
				__( '%s min', 'scroll-meter' ),
				number_format_i18n( $min )
			)
		);
		$num     = esc_html( (string) ( $i + 1 ) );
		$note    = ferry_note( $item, $name );
		$x_s     = esc_attr( (string) $x );
		$bar     = 28 + (int) round( ( $ending / 100 ) * 86 );
		$parts[] = '<g data-sm-ferry-stop="' . esc_attr( (string) $id ) . '" data-sm-post="' . esc_attr( (string) $id ) . '" data-sm-ferry-note="' . esc_attr( $note ) . '" pointer-events="all">';
		$parts[] = '<line x1="' . $x_s . '" y1="' . esc_attr( (string) ( 248 - $bar ) ) . '" x2="' . $x_s . '" y2="248" stroke="#2ee6c8" stroke-width="4" stroke-linecap="round" stroke-opacity="0.55"/>';
		$parts[] = '<rect x="' . esc_attr( (string) ( $x - 22 ) ) . '" y="236" width="44" height="14" rx="4" fill="#1a2744" stroke="#2ee6c8" stroke-width="2"/>';
		$parts[] = '<circle class="sm-ferry-lamp" cx="' . $x_s . '" cy="' . esc_attr( (string) ( 248 - $bar ) ) . '" r="16" fill="' . esc_attr( $lamp ) . '" fill-opacity="' . esc_attr( $glow ) . '"/>';
		$parts[] = '<circle cx="' . $x_s . '" cy="' . esc_attr( (string) ( 248 - $bar ) ) . '" r="11" fill="#10182a" stroke="' . esc_attr( $lamp ) . '" stroke-width="2"/>';
		$parts[] = '<text x="' . $x_s . '" y="' . esc_attr( (string) ( 248 - $bar + 4 ) ) . '" fill="#e8fbff" font-size="11" font-family="system-ui,sans-serif" font-weight="800" text-anchor="middle">' . $num . '</text>';
		$parts[] = '<text x="' . $x_s . '" y="348" fill="#e8fbff" font-size="13" font-family="system-ui,sans-serif" font-weight="700" text-anchor="middle">' . $label . '</text>';
		$parts[] = '<text x="' . $x_s . '" y="368" fill="#2ee6c8" font-size="12" font-family="system-ui,sans-serif" font-weight="700" text-anchor="middle">' . $clock . '</text>';
		$parts[] = '</g>';
	}
	return '<svg xmlns="http://www.w3.org/2000/svg" id="scroll-meter-ferry-svg" class="sm-ferry-svg" viewBox="0 0 960 420" width="100%" role="img"><title>'
		. esc_html__( 'Night ferry of stored miles and crossing times', 'scroll-meter' )
		. '</title><defs><linearGradient id="smFerrySky" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#0e1a2e"/><stop offset="1" stop-color="#12344c"/></linearGradient><linearGradient id="smFerryWater" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#0f3a4c"/><stop offset="1" stop-color="#0b1c2e"/></linearGradient></defs>'
		. '<rect width="960" height="420" rx="28" fill="url(#smFerrySky)" pointer-events="none"/>'
		. '<circle cx="872" cy="64" r="36" fill="#e8fbff" fill-opacity="0.14"/>'
		. '<circle cx="860" cy="56" r="28" fill="#0e1a2e"/>'
		. '<path d="M0 300 C 180 278, 360 318, 540 292 S 820 270, 960 304 L 960 420 L 0 420 Z" fill="url(#smFerryWater)"/>'
		. '<path d="M0 312 C 200 334, 400 300, 600 322 S 840 308, 960 330" fill="none" stroke="#2ee6c8" stroke-width="2" stroke-opacity="0.22"/>'
		. '<text x="72" y="44" fill="#ffd27a" font-size="12" font-family="system-ui,sans-serif" font-weight="700" letter-spacing="3">' . $kicker . '</text>'
		. '<text x="220" y="46" fill="#e8fbff" font-size="22" font-family="system-ui,sans-serif" font-weight="700">' . $title . '</text>'
		. '<text x="72" y="72" fill="#2ee6c8" font-size="14" font-family="system-ui,sans-serif" font-weight="700">' . $time . '</text>'
		. implode( '', $parts )
		. '</svg>';
}

/**
 * Add miles to one arm. Never stores who scrolled.
 *
 * @param int    $post_id Post.
 * @param string $arm     a or b.
 * @param int    $px      CSS pixels.
 * @param float  $depth   0–1.
 */
function record_lab( int $post_id, string $arm, int $px, float $depth ): void {
	$arm = sanitize_lab_arm( $arm );
	if ( '' === $arm || $post_id <= 0 || $px <= 0 ) {
		return;
	}
	if ( ! post_is_public( $post_id ) ) {
		return;
	}
	$lab = lab_get( $post_id );
	if ( ! lab_is_live( $lab ) ) {
		return;
	}
	$key_px   = $arm . '_px';
	$key_hits = $arm . '_hits';
	$key_dep  = $arm . '_depth';

	$lab[ $key_px ]   = (int) $lab[ $key_px ] + $px;
	$lab[ $key_hits ] = (int) $lab[ $key_hits ] + 1;
	$lab[ $key_dep ]  = bump_depth( $lab[ $key_dep ], $depth );
	update_post_meta( $post_id, META_LAB, $lab );
}

/**
 * @param array<string, mixed> $lab Stored row.
 */
function lab_note( array $lab ): string {
	$title = isset( $lab['title'] ) ? (string) $lab['title'] : '';
	$a     = format_px( (float) ( isset( $lab['a_px'] ) ? (int) $lab['a_px'] : 0 ) );
	$b     = format_px( (float) ( isset( $lab['b_px'] ) ? (int) $lab['b_px'] : 0 ) );
	return sprintf(
		/* translators: 1: post title, 2: version A distance, 3: version B distance */
		__( '%1$s · A %2$s · B %3$s. Totals only.', 'scroll-meter' ),
		$title,
		$a,
		$b
	);
}

/**
 * @param list<array{id: int}> $rows Experiments.
 */
function lab_story( array $rows ): string {
	$n = count( $rows );
	if ( $n < 1 ) {
		return __( 'No reading experiments yet. Write two leads on a post to compare them.', 'scroll-meter' );
	}
	return sprintf(
		/* translators: %s: how many experiments */
		_n( '%s post is running a two-lead experiment. Click a row.', '%s posts are running a two-lead experiment. Click a row.', $n, 'scroll-meter' ),
		number_format_i18n( $n )
	);
}

/**
 * Live experiments the current user can edit. Titles and totals, never the lead, never a visitor.
 *
 * @return list<array{id: int, title: string, a_px: int, b_px: int, a_hits: int, b_hits: int, a_pct: int, b_pct: int, note: string}>
 */
function lab_board( int $limit = 8 ): array {
	$limit = max( 1, min( LAB_BOARD, $limit ) );
	$query = new \WP_Query(
		array(
			'post_type'              => array( 'post', 'page' ),
			'post_status'            => 'publish',
			'orderby'                => 'modified',
			'order'                  => 'DESC',
			'posts_per_page'         => LAB_SCAN,
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		)
	);
	$items = array();
	foreach ( $query->posts as $post ) {
		if ( ! $post instanceof \WP_Post ) {
			continue;
		}
		$id = (int) $post->ID;
		if ( ! current_user_can( 'edit_post', $id ) ) {
			continue;
		}
		$lab = lab_get( $id );
		if ( ! lab_is_live( $lab ) ) {
			continue;
		}

		$total        = (int) $lab['a_px'] + (int) $lab['b_px'];
		$a_pct        = ( $total > 0 ) ? (int) round( ( (int) $lab['a_px'] / $total ) * 100 ) : 50;
		$item         = array(
			'id'     => $id,
			'title'  => get_the_title( $post ),
			'a_px'   => (int) $lab['a_px'],
			'b_px'   => (int) $lab['b_px'],
			'a_hits' => (int) $lab['a_hits'],
			'b_hits' => (int) $lab['b_hits'],
			'a_pct'  => $a_pct,
			'b_pct'  => 100 - $a_pct,
			'note'   => '',
		);
		$item['note'] = lab_note( $item );
		$items[]      = $item;
		if ( count( $items ) >= $limit ) {
			break;
		}
	}
	return $items;
}

/**
 * Experiment list. Escapes every text node. Never quotes the lead.
 *
 * @param list<array{id: int, title: string, a_pct: int, b_pct: int, note: string}> $rows Board.
 */
function lab_markup( array $rows = array() ): string {
	if ( array() === $rows ) {
		$rows = lab_board();
	}
	$html = '<ul class="sm-silent sm-lab-list" id="scroll-meter-lab-list">';
	foreach ( $rows as $item ) {
		$id = isset( $item['id'] ) ? (int) $item['id'] : 0;
		if ( $id <= 0 ) {
			continue;
		}
		$title = isset( $item['title'] ) ? (string) $item['title'] : '';
		$note  = isset( $item['note'] ) ? (string) $item['note'] : lab_note( $item );
		$a_pct = isset( $item['a_pct'] ) ? (int) $item['a_pct'] : 50;
		$b_pct = isset( $item['b_pct'] ) ? (int) $item['b_pct'] : 50;
		$html .= sprintf(
			'<li><button type="button" class="sm-topic" data-sm-lab="%1$s" data-sm-lab-note="%2$s"><span>%3$s</span><span class="sm-lab-split" aria-hidden="true"><span class="sm-lab-a" style="width:%4$s%%">A</span><span class="sm-lab-b" style="width:%5$s%%">B</span></span></button></li>',
			esc_attr( (string) $id ),
			esc_attr( $note ),
			esc_html( $title ),
			esc_attr( (string) max( 0, min( 100, $a_pct ) ) ),
			esc_attr( (string) max( 0, min( 100, $b_pct ) ) )
		);
	}
	$html .= '</ul>';
	return $html;
}

/**
 * Public aside for the assigned lead. One version only.
 *
 * @param int $post_id Post.
 */
function lab_html( int $post_id ): string {
	$lab = lab_get( $post_id );
	if ( ! lab_is_live( $lab ) ) {
		return '';
	}
	$arm  = lab_view_arm( $post_id );
	$copy = ( 'b' === $arm ) ? (string) $lab['b'] : (string) $lab['a'];
	if ( '' === $copy ) {
		return '';
	}
	return '<aside id="scroll-meter-lab" class="scroll-meter-lab" data-sm-lab-arm="' . esc_attr( $arm ) . '" role="note"><p class="scroll-meter-lab-kicker">' . esc_html__( 'Reading experiment', 'scroll-meter' ) . '</p><p class="scroll-meter-lab-copy">' . esc_html( $copy ) . '</p></aside>';
}

/**
 * Depth checkpoints. The last one is 98% of the document so a sticky footer does not steal “the ending”.
 *
 * @return list<int>
 */
function depth_steps(): array {
	return array( 25, 50, 75, 100 );
}

/**
 * @return array<int, int>
 */
function empty_depth(): array {
	return array(
		25  => 0,
		50  => 0,
		75  => 0,
		100 => 0,
	);
}

/**
 * @param mixed $saved Raw option or meta.
 * @return array<int, int>
 */
function sanitize_depth_buckets( $saved ): array {
	$base = empty_depth();
	if ( ! is_array( $saved ) ) {
		return $base;
	}
	foreach ( array_keys( $base ) as $step ) {
		if ( isset( $saved[ $step ] ) ) {
			$base[ $step ] = max( 0, (int) $saved[ $step ] );
		} elseif ( isset( $saved[ (string) $step ] ) ) {
			$base[ $step ] = max( 0, (int) $saved[ (string) $step ] );
		}
	}
	return $base;
}

/**
 * Count a ping against every checkpoint it actually reached.
 *
 * @param array<int, int> $buckets Counts.
 * @param float           $depth   0–1.
 * @return array<int, int>
 */
function bump_depth( array $buckets, float $depth ): array {
	$buckets = sanitize_depth_buckets( $buckets );
	if ( $depth >= 0.25 ) {
		++$buckets[25];
	}
	if ( $depth >= 0.5 ) {
		++$buckets[50];
	}
	if ( $depth >= 0.75 ) {
		++$buckets[75];
	}
	if ( $depth >= 0.98 ) {
		++$buckets[100];
	}
	return $buckets;
}

/**
 * @param array<int, int> $buckets Counts.
 * @param int             $hits    Ping count.
 * @param int             $step    25, 50, 75 or 100.
 */
function depth_rate( array $buckets, int $hits, int $step ): int {
	if ( $hits <= 0 ) {
		return 0;
	}
	$n   = isset( $buckets[ $step ] ) ? (int) $buckets[ $step ] : 0;
	$pct = (int) round( ( $n / $hits ) * 100 );
	if ( $pct < 0 ) {
		return 0;
	}
	if ( $pct > 100 ) {
		return 100;
	}
	return $pct;
}

/**
 * Short labels for the four checkpoints.
 *
 * @param int $step 25, 50, 75 or 100.
 */
function depth_label( int $step ): string {
	if ( 100 === $step ) {
		return __( 'The ending', 'scroll-meter' );
	}
	if ( 75 === $step ) {
		return __( 'Nearly there', 'scroll-meter' );
	}
	if ( 50 === $step ) {
		return __( 'Halfway', 'scroll-meter' );
	}
	return __( 'A glance', 'scroll-meter' );
}

/**
 * Checkpoint rates for a post's heat strip. Totals, never people.
 *
 * @param array<int, int> $buckets Depth counts.
 * @param int             $hits    Ping count.
 * @return array<int, int>
 */
function heat_rates( array $buckets, int $hits ): array {
	$out = array();
	foreach ( depth_steps() as $step ) {
		$out[ $step ] = depth_rate( $buckets, $hits, $step );
	}
	return $out;
}

/**
 * Heat colour for a 0–100 rate. Generated, not user input.
 *
 * @param int $rate Percent.
 */
function heat_color( int $rate ): string {
	$rate = max( 0, min( 100, $rate ) );
	if ( $rate >= 80 ) {
		return '#ff6b4a';
	}
	if ( $rate >= 60 ) {
		return '#fbb020';
	}
	if ( $rate >= 40 ) {
		return '#2ee6c8';
	}
	if ( $rate >= 20 ) {
		return '#1a6b78';
	}
	return '#1c2a44';
}

/**
 * The steepest drop between checkpoints, including “first ping” as 100%.
 *
 * @param array<int, int> $rates heat_rates() output.
 * @return array{from: int, to: int, lost: int}
 */
function heat_drop( array $rates ): array {
	$chain = array(
		0   => 100,
		25  => isset( $rates[25] ) ? (int) $rates[25] : 0,
		50  => isset( $rates[50] ) ? (int) $rates[50] : 0,
		75  => isset( $rates[75] ) ? (int) $rates[75] : 0,
		100 => isset( $rates[100] ) ? (int) $rates[100] : 0,
	);
	$keys  = array( 0, 25, 50, 75, 100 );
	$from  = 0;
	$to    = 25;
	$lost  = -1;
	for ( $i = 0; $i < 4; $i++ ) {
		$a    = $keys[ $i ];
		$b    = $keys[ $i + 1 ];
		$drop = $chain[ $a ] - $chain[ $b ];
		if ( $drop > $lost ) {
			$lost = $drop;
			$from = $a;
			$to   = $b;
		}
	}
	return array(
		'from' => $from,
		'to'   => $to,
		'lost' => max( 0, $lost ),
	);
}

/**
 * @param int $step 0 for the first ping, else a depth checkpoint.
 */
function heat_gate_label( int $step ): string {
	if ( 0 === $step ) {
		return __( 'the first ping', 'scroll-meter' );
	}
	return depth_label( $step );
}

/**
 * One sentence about where the page goes cold.
 *
 * @param array<int, int> $rates heat_rates() output.
 */
function heat_story( array $rates ): string {
	$drop = heat_drop( $rates );
	if ( $drop['lost'] <= 0 ) {
		return __( 'Almost every ping kept going to the ending.', 'scroll-meter' );
	}
	return sprintf(
		/* translators: 1: percent of pings lost, 2: earlier checkpoint, 3: later checkpoint */
		__( '%1$s%% of pings fade between %2$s and %3$s.', 'scroll-meter' ),
		number_format_i18n( $drop['lost'] ),
		heat_gate_label( (int) $drop['from'] ),
		heat_gate_label( (int) $drop['to'] )
	);
}

/**
 * Four-band SVG. Fills are plugin colours, not visitor text.
 *
 * @param array<int, int> $rates heat_rates() output.
 */
function heat_strip_svg( array $rates ): string {
	$svg = '<svg xmlns="http://www.w3.org/2000/svg" class="sm-heat-svg" viewBox="0 0 400 36" width="100%" height="36" role="img"><title>' . esc_html__( 'Reading heat by checkpoint', 'scroll-meter' ) . '</title>';
	$i   = 0;
	foreach ( depth_steps() as $step ) {
		$rate = isset( $rates[ $step ] ) ? (int) $rates[ $step ] : 0;
		$svg .= '<rect data-sm-heat-band="' . esc_attr( (string) $step ) . '" x="' . esc_attr( (string) ( $i * 100 ) ) . '" y="0" width="100" height="36" fill="' . esc_attr( heat_color( $rate ) ) . '"/>';
		++$i;
	}
	return $svg . '</svg>';
}

/**
 * Vertical page silhouette for the editor. Band width is the finish rate, never a person.
 *
 * @param array<int, int> $rates heat_rates() output.
 */
function drop_atlas_svg( array $rates ): string {
	$title = esc_html__( 'Where this page goes cold', 'scroll-meter' );
	$svg   = '<svg xmlns="http://www.w3.org/2000/svg" id="scroll-meter-drop-svg" class="sm-drop-svg" viewBox="0 0 88 248" width="88" height="248" role="img"><title>' . $title . '</title>';
	$svg  .= '<rect x="0.5" y="0.5" width="87" height="247" rx="14" fill="#0c1220" stroke="rgba(255,255,255,0.14)"/>';
	$svg  .= '<path d="M62 0.5 L87.5 22 L62 22 Z" fill="rgba(46,230,200,0.2)"/>';
	$y     = 28.0;
	foreach ( depth_steps() as $step ) {
		$rate = isset( $rates[ $step ] ) ? (int) $rates[ $step ] : 0;
		$w    = 12.0 + ( 54.0 * ( $rate / 100.0 ) );
		$svg .= '<rect data-sm-drop-band="' . esc_attr( (string) $step ) . '" x="10" y="' . esc_attr( (string) round( $y, 1 ) ) . '" width="' . esc_attr( (string) round( $w, 1 ) ) . '" height="44" rx="8" fill="' . esc_attr( heat_color( $rate ) ) . '"/>';
		$y   += 52.0;
	}
	return $svg . '</svg>';
}

/**
 * Metabox atlas plus the heat story. Totals only.
 * HTML bars, not SVG: Gutenberg's sidebar parser drops inline SVG in metaboxes.
 *
 * @param array<int, int> $rates heat_rates() output.
 */
function drop_atlas_html( array $rates ): string {
	$label = esc_attr__( 'Where readers leave this page', 'scroll-meter' );
	$html  = '<div id="scroll-meter-drop" class="sm-drop" aria-label="' . $label . '">';
	$html .= '<div class="sm-drop-page">';
	foreach ( depth_steps() as $step ) {
		$band  = isset( $rates[ $step ] ) ? (int) $rates[ $step ] : 0;
		$wide  = 18 + (int) round( 82 * ( $band / 100.0 ) );
		$html .= '<span data-sm-drop-band="' . esc_attr( (string) $step ) . '" data-sm-drop-rate="' . esc_attr( (string) $band ) . '" style="width:' . esc_attr( (string) $wide ) . '%;background:' . esc_attr( heat_color( $band ) ) . '"></span>';
	}
	$html .= '</div>';
	$html .= '<p id="scroll-meter-drop-note">' . esc_html( heat_story( $rates ) ) . '</p>';
	$html .= '</div>';
	return $html;
}

/**
 * H2 landmarks in the writing, never a visitor. Uses the per-request heading map.
 *
 * @param int $post_id Post.
 */
function post_heading_count( int $post_id ): int {
	return count( post_heading_map( $post_id ) );
}

/**
 * Stable rewrite key from a drop and the writing, never a person.
 *
 * @param array{from: int, to: int, lost: int, ending: int, words: int, heads: int, notes: bool, next: bool, length: string} $item Brief fields.
 */
function brief_fix( array $item ): string {
	$lost   = isset( $item['lost'] ) ? (int) $item['lost'] : 0;
	$ending = isset( $item['ending'] ) ? (int) $item['ending'] : 0;
	$from   = isset( $item['from'] ) ? (int) $item['from'] : 0;
	$words  = isset( $item['words'] ) ? (int) $item['words'] : 0;
	$heads  = isset( $item['heads'] ) ? (int) $item['heads'] : 0;
	$notes  = ! empty( $item['notes'] );
	$next   = ! empty( $item['next'] );
	$length = isset( $item['length'] ) ? (string) $item['length'] : '';
	if ( $lost < BRIEF_KEEP && $ending >= 50 ) {
		return 'keep';
	}
	if ( 0 === $from ) {
		return ( 'long' === $length ) ? 'split' : 'open';
	}
	if ( 25 === $from ) {
		if ( $heads < 1 && $words >= 80 ) {
			return 'headings';
		}
		return 'middle';
	}
	if ( 50 === $from ) {
		return $notes ? 'sag' : 'notes';
	}
	if ( 75 === $from ) {
		return $next ? 'close' : 'next';
	}
	return 'open';
}

/**
 * Short chip for a rewrite key.
 *
 * @param string $fix brief_fix() output.
 */
function brief_label( string $fix ): string {
	if ( 'keep' === $fix ) {
		return __( 'Keep this', 'scroll-meter' );
	}
	if ( 'split' === $fix ) {
		return __( 'Split this', 'scroll-meter' );
	}
	if ( 'open' === $fix ) {
		return __( 'Fix the opening', 'scroll-meter' );
	}
	if ( 'headings' === $fix ) {
		return __( 'Add headings', 'scroll-meter' );
	}
	if ( 'middle' === $fix ) {
		return __( 'Raise the hook', 'scroll-meter' );
	}
	if ( 'notes' === $fix ) {
		return __( 'Add a mile note', 'scroll-meter' );
	}
	if ( 'sag' === $fix ) {
		return __( 'Cut the middle', 'scroll-meter' );
	}
	if ( 'next' === $fix ) {
		return __( 'Pick a next post', 'scroll-meter' );
	}
	if ( 'close' === $fix ) {
		return __( 'Tighten the ending', 'scroll-meter' );
	}
	return __( 'Rewrite this', 'scroll-meter' );
}

/**
 * One editorial action. Totals and the writing, never a visitor.
 *
 * @param string $fix brief_fix() output.
 */
function brief_advice( string $fix ): string {
	if ( 'keep' === $fix ) {
		return __( 'Readers stay to the ending. Keep this shape and copy the opening into weaker posts.', 'scroll-meter' );
	}
	if ( 'split' === $fix ) {
		return __( 'The opening loses readers on a long piece. Cut the first screen or split this into two posts.', 'scroll-meter' );
	}
	if ( 'open' === $fix ) {
		return __( 'Readers bounce before a glance. Put the payoff in the first two sentences.', 'scroll-meter' );
	}
	if ( 'headings' === $fix ) {
		return __( 'They stall after a glance. Add H2 headings so the page has landmarks.', 'scroll-meter' );
	}
	if ( 'middle' === $fix ) {
		return __( 'The first quarter is a cliff. Shorten the lead or add a heading around 25%.', 'scroll-meter' );
	}
	if ( 'notes' === $fix ) {
		return __( 'The middle sags. Add a mile note at 50% or move the best paragraph up.', 'scroll-meter' );
	}
	if ( 'sag' === $fix ) {
		return __( 'The middle loses readers. Split that section or cut about 200 words around halfway.', 'scroll-meter' );
	}
	if ( 'next' === $fix ) {
		return __( 'They almost finish. Pick a next post so the last screen has somewhere to go.', 'scroll-meter' );
	}
	if ( 'close' === $fix ) {
		return __( 'The last quarter is a drop. Tighten the ending or move the conclusion up.', 'scroll-meter' );
	}
	return __( 'Rewrite the cold stretch named in the heat map.', 'scroll-meter' );
}

/**
 * @param array{title?: string, lost?: int, fix?: string, advice?: string} $item Row.
 */
function brief_note( array $item ): string {
	$title  = isset( $item['title'] ) ? (string) $item['title'] : '';
	$lost   = isset( $item['lost'] ) ? (int) $item['lost'] : 0;
	$advice = isset( $item['advice'] ) ? (string) $item['advice'] : brief_advice( isset( $item['fix'] ) ? (string) $item['fix'] : '' );
	$from   = isset( $item['from'] ) ? (int) $item['from'] : 0;
	$to     = isset( $item['to'] ) ? (int) $item['to'] : 25;
	return sprintf(
		/* translators: 1: post title, 2: percent lost, 3: earlier checkpoint, 4: later checkpoint, 5: editorial action */
		__( '%1$s · %2$s%% fade between %3$s and %4$s. %5$s', 'scroll-meter' ),
		$title,
		number_format_i18n( $lost ),
		heat_gate_label( $from ),
		heat_gate_label( $to ),
		$advice
	);
}

/**
 * One post's rewrite card. Empty when there are not enough pings. Totals only.
 *
 * @param int             $post_id Post.
 * @param string          $title   Title.
 * @param int             $px      Stored pixels.
 * @param int             $hits    Ping count.
 * @param array<int, int> $depth   Depth buckets.
 * @param string          $url     Permalink.
 * @return array<string, mixed>
 */
function brief_item( int $post_id, string $title, int $px, int $hits, array $depth, string $url ): array {
	if ( $post_id < 1 || $hits < 2 ) {
		return array();
	}
	$rates          = heat_rates( $depth, $hits );
	$drop           = heat_drop( $rates );
	$words          = post_word_count( $post_id );
	$edit_link      = get_edit_post_link( $post_id, 'raw' );
	$item           = array(
		'id'     => $post_id,
		'title'  => $title,
		'px'     => $px,
		'hits'   => $hits,
		'url'    => $url,
		'words'  => $words,
		'heads'  => post_heading_count( $post_id ),
		'length' => length_from_words( $words ),
		'notes'  => post_has_notes( $post_id ),
		'next'   => next_stop_id( $post_id ) > 0,
		'rates'  => $rates,
		'from'   => (int) $drop['from'],
		'to'     => (int) $drop['to'],
		'lost'   => (int) $drop['lost'],
		'ending' => depth_rate( $depth, $hits, 100 ),
		'edit'   => is_string( $edit_link ) ? $edit_link : '',
	);
	$item['fix']    = brief_fix( $item );
	$item['advice'] = brief_advice( (string) $item['fix'] );
	$item['note']   = brief_note( $item );
	$item['score']  = (int) $item['lost'] * (int) $item['hits'];
	return $item;
}

/**
 * @param int $post_id Public post or page.
 * @return array<string, mixed>
 */
function brief_for_post( int $post_id ): array {
	if ( $post_id <= 0 || ! post_is_public( $post_id ) ) {
		return array();
	}
	return brief_item(
		$post_id,
		get_the_title( $post_id ),
		(int) get_post_meta( $post_id, META_PX, true ),
		(int) get_post_meta( $post_id, META_HITS, true ),
		post_depth( $post_id ),
		(string) get_permalink( $post_id )
	);
}

/**
 * Metabox rewrite note. Totals only. HTML bars stay in drop_atlas_html().
 *
 * @param array<string, mixed> $item brief_for_post() output.
 */
function brief_box_html( array $item ): string {
	$empty = __( 'Two pings on this post and this names a rewrite. Until then, the atlas is the map.', 'scroll-meter' );
	if ( array() === $item ) {
		return '<div id="scroll-meter-brief-box" class="sm-brief-box" data-sm-brief-fix=""><p id="scroll-meter-brief-fix">' . esc_html( $empty ) . '</p></div>';
	}
	$fix   = isset( $item['fix'] ) ? (string) $item['fix'] : '';
	$html  = '<div id="scroll-meter-brief-box" class="sm-brief-box" data-sm-brief-fix="' . esc_attr( $fix ) . '" data-sm-brief-from="' . esc_attr( (string) (int) $item['from'] ) . '" data-sm-brief-to="' . esc_attr( (string) (int) $item['to'] ) . '">';
	$html .= '<p class="sm-brief-kicker">' . esc_html( brief_label( $fix ) ) . '</p>';
	$html .= '<p id="scroll-meter-brief-fix">' . esc_html( (string) $item['advice'] ) . '</p>';
	$html .= '</div>';
	return $html;
}

/**
 * @param list<array{fix?: string}> $rows Board.
 */
function brief_story( array $rows ): string {
	$n = 0;
	foreach ( $rows as $item ) {
		if ( 'keep' !== ( isset( $item['fix'] ) ? (string) $item['fix'] : '' ) ) {
			++$n;
		}
	}
	if ( $n < 1 ) {
		return __( 'No rewrite queue. Either nobody has scrolled, or the writing is holding readers.', 'scroll-meter' );
	}
	$top = isset( $rows[0]['title'] ) ? (string) $rows[0]['title'] : '';
	return sprintf(
		/* translators: 1: how many posts, 2: title of the worst drop */
		_n( '%1$s post needs a rewrite. Start with %2$s.', '%1$s posts need a rewrite. Start with %2$s.', $n, 'scroll-meter' ),
		number_format_i18n( $n ),
		$top
	);
}

/**
 * Site-wide cold stretch from stored depth rates. Never people.
 *
 * @param mixed $buckets Site depth buckets.
 * @param int   $hits    Site pings.
 */
function brief_mix_story( $buckets, int $hits ): string {
	$buckets = sanitize_depth_buckets( $buckets );
	if ( $hits < 2 ) {
		return __( 'Site-wide depth is still a rumour. Two pings and this names the cold stretch.', 'scroll-meter' );
	}
	$drop = heat_drop( heat_rates( $buckets, $hits ) );
	if ( (int) $drop['lost'] < BRIEF_KEEP ) {
		return __( 'Site-wide, pings hold to the ending. Copy the posts that already work.', 'scroll-meter' );
	}
	return sprintf(
		/* translators: 1: percent of pings lost, 2: earlier checkpoint, 3: later checkpoint */
		__( 'Site-wide, %1$s%% of pings fade between %2$s and %3$s. The briefing below names the writing to fix first.', 'scroll-meter' ),
		number_format_i18n( (int) $drop['lost'] ),
		heat_gate_label( (int) $drop['from'] ),
		heat_gate_label( (int) $drop['to'] )
	);
}

/**
 * Posts ranked by how hard they drop, with a rewrite. Derived, never stored, never visitors.
 *
 * @return list<array<string, mixed>>
 */
function brief_posts( int $limit = 8, bool $reset = false ): array {
	static $all = null;
	if ( $reset ) {
		$all = null;
		return array();
	}
	$limit = max( 1, min( BRIEF_MAX, $limit ) );
	if ( is_array( $all ) ) {
		return array_slice( $all, 0, $limit );
	}
	$items = array();
	foreach ( scrolled_query_posts() as $post ) {
		if ( ! $post instanceof \WP_Post ) {
			continue;
		}
		$id   = (int) $post->ID;
		$px   = (int) get_post_meta( $id, META_PX, true );
		$hits = (int) get_post_meta( $id, META_HITS, true );
		$row  = brief_item( $id, get_the_title( $post ), $px, $hits, post_depth( $id ), (string) get_permalink( $post ) );
		if ( array() === $row ) {
			continue;
		}
		$items[] = $row;
	}
	usort(
		$items,
		static function ( $a, $b ) {
			$as = isset( $a['score'] ) ? (int) $a['score'] : 0;
			$bs = isset( $b['score'] ) ? (int) $b['score'] : 0;
			if ( $as !== $bs ) {
				return $bs <=> $as;
			}
			$al = isset( $a['lost'] ) ? (int) $a['lost'] : 0;
			$bl = isset( $b['lost'] ) ? (int) $b['lost'] : 0;
			if ( $al !== $bl ) {
				return $bl <=> $al;
			}
			return (int) $b['hits'] <=> (int) $a['hits'];
		}
	);
	$all = $items;
	return array_slice( $all, 0, $limit );
}

/**
 * Rewrite list. Escapes every text node. Totals only.
 *
 * @param list<array<string, mixed>> $rows Board.
 */
function brief_markup( array $rows = array() ): string {
	if ( array() === $rows ) {
		$rows = brief_posts();
	}
	$html = '<ul class="sm-silent sm-brief-list" id="scroll-meter-brief-list">';
	foreach ( $rows as $item ) {
		$id = isset( $item['id'] ) ? (int) $item['id'] : 0;
		if ( $id <= 0 ) {
			continue;
		}
		$fix   = isset( $item['fix'] ) ? (string) $item['fix'] : '';
		$title = isset( $item['title'] ) ? (string) $item['title'] : '';
		$lost  = isset( $item['lost'] ) ? (int) $item['lost'] : 0;
		$note  = isset( $item['note'] ) ? (string) $item['note'] : brief_note( $item );
		$edit  = isset( $item['edit'] ) ? (string) $item['edit'] : '';
		$html .= sprintf(
			'<li><button type="button" class="sm-topic" data-sm-brief="%1$s" data-sm-brief-fix="%2$s" data-sm-brief-from="%3$s" data-sm-brief-to="%4$s" data-sm-brief-lost="%5$s" data-sm-brief-title="%6$s" data-sm-brief-note="%7$s" data-sm-brief-edit="%8$s"><span>%9$s</span><span>%10$s</span></button></li>',
			esc_attr( (string) $id ),
			esc_attr( $fix ),
			esc_attr( (string) (int) $item['from'] ),
			esc_attr( (string) (int) $item['to'] ),
			esc_attr( (string) $lost ),
			esc_attr( $title ),
			esc_attr( $note ),
			esc_attr( $edit ),
			esc_html( $title ),
			esc_html(
				sprintf(
					/* translators: 1: percent lost, 2: short rewrite chip */
					__( '%1$s%% · %2$s', 'scroll-meter' ),
					number_format_i18n( $lost ),
					brief_label( $fix )
				)
			)
		);
	}
	$html .= '</ul>';
	return $html;
}

/**
 * Heading titles on the desk. Tags come off. Length is capped so the row stays a row.
 *
 * @param string $raw Heading inner HTML.
 */
function desk_text( string $raw ): string {
	$text = trim( (string) preg_replace( '/\s+/', ' ', wp_strip_all_tags( $raw ) ) );
	if ( function_exists( 'mb_substr' ) && function_exists( 'mb_strlen' ) ) {
		if ( mb_strlen( $text ) > DESK_HEAD ) {
			return (string) mb_substr( $text, 0, DESK_HEAD - 1 ) . '…';
		}
		return $text;
	}
	if ( strlen( $text ) > DESK_HEAD ) {
		return substr( $text, 0, DESK_HEAD - 1 ) . '…';
	}
	return $text;
}

/**
 * Whitespace tokens after stripping tags. Works for English and Persian.
 *
 * @param string $html Markup or plain text.
 */
function plain_word_count( string $html ): int {
	$text = trim( wp_strip_all_tags( $html ) );
	if ( '' === $text ) {
		return 0;
	}
	$parts = preg_split( '/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY );
	return is_array( $parts ) ? count( $parts ) : 0;
}

/**
 * H2 landmarks in the writing, with a word-share percent. Cached per request. Never a visitor.
 *
 * @param int  $post_id Post.
 * @param bool $reset   True to forget the cached maps.
 * @return list<array{text: string, words: int, at: int, index: int}>
 */
function post_heading_map( int $post_id, bool $reset = false ): array {
	static $cache = array();
	if ( $reset ) {
		$cache = array();
		return array();
	}
	if ( isset( $cache[ $post_id ] ) ) {
		return $cache[ $post_id ];
	}
	$post = get_post( $post_id );
	if ( ! $post instanceof \WP_Post ) {
		$cache[ $post_id ] = array();
		return array();
	}
	$content = (string) $post->post_content;
	$total   = post_word_count( $post_id );
	if ( $total < 1 ) {
		$cache[ $post_id ] = array();
		return array();
	}
	$chunks = preg_split( '/(<h2\b[^>]*>.*?<\/h2>)/is', $content, -1, PREG_SPLIT_DELIM_CAPTURE );
	if ( ! is_array( $chunks ) ) {
		$cache[ $post_id ] = array();
		return array();
	}
	$before = 0;
	$heads  = array();
	foreach ( $chunks as $chunk ) {
		if ( 1 === preg_match( '/^<h2\b/i', $chunk ) ) {
			$text = desk_text( html_entity_decode( wp_strip_all_tags( $chunk ), ENT_QUOTES, 'UTF-8' ) );
			if ( '' !== $text && count( $heads ) < HEAD_MAX ) {
				$heads[] = array(
					'text'  => $text,
					'words' => $before,
					'at'    => (int) min( 100, round( 100 * $before / $total ) ),
					'index' => count( $heads ),
				);
			}
		}
		$before += plain_word_count( $chunk );
	}
	$cache[ $post_id ] = $heads;
	return $heads;
}

/**
 * Heading inside the fade, or the last heading before it. Empty means the opening.
 *
 * @param list<array{text: string, words: int, at: int, index: int}> $heads post_heading_map() output.
 * @param int                                                         $from  Drop start percent.
 * @param int                                                         $to    Drop end percent.
 * @return array{text: string, words: int, at: int, index: int}|array{}
 */
function desk_pick( array $heads, int $from, int $to ): array {
	foreach ( $heads as $head ) {
		$at = isset( $head['at'] ) ? (int) $head['at'] : 0;
		if ( $at > $from && $at <= $to ) {
			return $head;
		}
	}
	$prev = array();
	foreach ( $heads as $head ) {
		$at = isset( $head['at'] ) ? (int) $head['at'] : 0;
		if ( $at <= $from ) {
			$prev = $head;
		}
	}
	return $prev;
}

/**
 * Chip for the named heading, or the opening.
 *
 * @param array{head?: string, keep?: bool} $item Desk row.
 */
function desk_label( array $item ): string {
	if ( ! empty( $item['keep'] ) ) {
		return __( 'Keep this', 'scroll-meter' );
	}
	$head = isset( $item['head'] ) ? (string) $item['head'] : '';
	if ( '' === $head ) {
		return __( 'Fix the opening', 'scroll-meter' );
	}
	return __( 'Rewrite after this heading', 'scroll-meter' );
}

/**
 * One editorial action. The writing and stored rates, never a person.
 *
 * @param array{head?: string, keep?: bool, at?: int, from?: int, to?: int, lost?: int} $item Desk row.
 */
function desk_advice( array $item ): string {
	$head = isset( $item['head'] ) ? (string) $item['head'] : '';
	if ( ! empty( $item['keep'] ) ) {
		if ( '' === $head ) {
			return __( 'Readers stay to the ending. Keep this shape.', 'scroll-meter' );
		}
		return sprintf(
			/* translators: %s: heading text from the writing */
			__( 'Readers stay past “%s”. Keep this section and copy it into weaker posts.', 'scroll-meter' ),
			$head
		);
	}
	if ( '' === $head ) {
		return __( 'Readers leave before the first heading. Put the payoff in the first two sentences.', 'scroll-meter' );
	}
	return sprintf(
		/* translators: %s: heading text from the writing */
		__( 'Rewrite after “%s”. That is where stored pings fade. Cut, split, or move the payoff up.', 'scroll-meter' ),
		$head
	);
}

/**
 * @param array{title?: string, head?: string, lost?: int, from?: int, to?: int, advice?: string} $item Row.
 */
function desk_note( array $item ): string {
	$title  = isset( $item['title'] ) ? (string) $item['title'] : '';
	$head   = isset( $item['head'] ) ? (string) $item['head'] : '';
	$lost   = isset( $item['lost'] ) ? (int) $item['lost'] : 0;
	$advice = isset( $item['advice'] ) ? (string) $item['advice'] : desk_advice( $item );
	$place  = '' === $head ? __( 'the opening', 'scroll-meter' ) : $head;
	if ( ! empty( $item['keep'] ) && '' === $head ) {
		$place = __( 'the ending', 'scroll-meter' );
	}
	return sprintf(
		/* translators: 1: post title, 2: heading or opening, 3: percent lost, 4: editorial action */
		__( '%1$s · after %2$s · %3$s%% fade. %4$s', 'scroll-meter' ),
		$title,
		$place,
		number_format_i18n( $lost ),
		$advice
	);
}

/**
 * One post's heading desk. Empty when there are not enough pings. Totals only.
 *
 * @param int             $post_id Post.
 * @param string          $title   Title.
 * @param int             $px      Stored pixels.
 * @param int             $hits    Ping count.
 * @param array<int, int> $depth   Depth buckets.
 * @param string          $url     Permalink.
 * @return array<string, mixed>
 */
function desk_item( int $post_id, string $title, int $px, int $hits, array $depth, string $url ): array {
	if ( $post_id < 1 || $hits < 2 ) {
		return array();
	}
	$rates     = heat_rates( $depth, $hits );
	$drop      = heat_drop( $rates );
	$heads     = post_heading_map( $post_id );
	$pick      = desk_pick( $heads, (int) $drop['from'], (int) $drop['to'] );
	$ending    = depth_rate( $depth, $hits, 100 );
	$lost      = (int) $drop['lost'];
	$edit_link = get_edit_post_link( $post_id, 'raw' );
	$item      = array(
		'id'     => $post_id,
		'title'  => $title,
		'px'     => $px,
		'hits'   => $hits,
		'url'    => $url,
		'heads'  => $heads,
		'head'   => isset( $pick['text'] ) ? (string) $pick['text'] : '',
		'at'     => isset( $pick['at'] ) ? (int) $pick['at'] : 0,
		'index'  => isset( $pick['index'] ) ? (int) $pick['index'] : -1,
		'from'   => (int) $drop['from'],
		'to'     => (int) $drop['to'],
		'lost'   => $lost,
		'ending' => $ending,
		'keep'   => ( $lost < DESK_KEEP && $ending >= 50 ),
		'edit'   => is_string( $edit_link ) ? $edit_link : '',
	);

	$item['advice'] = desk_advice( $item );
	$item['note']   = desk_note( $item );
	$item['score']  = $lost * $hits;
	return $item;
}

/**
 * @param int $post_id Public post or page.
 * @return array<string, mixed>
 */
function desk_for_post( int $post_id ): array {
	if ( $post_id <= 0 || ! post_is_public( $post_id ) ) {
		return array();
	}
	return desk_item(
		$post_id,
		get_the_title( $post_id ),
		(int) get_post_meta( $post_id, META_PX, true ),
		(int) get_post_meta( $post_id, META_HITS, true ),
		post_depth( $post_id ),
		(string) get_permalink( $post_id )
	);
}

/**
 * Heading map in the metabox. HTML, not SVG: Gutenberg's sidebar parser drops inline SVG.
 *
 * @param list<array{text?: string, at?: int, index?: int}> $heads  Landmarks.
 * @param int                                               $from   Drop start.
 * @param int                                               $to     Drop end.
 * @param int                                               $active Active heading index, or -1.
 */
function desk_map_html( array $heads, int $from, int $to, int $active = -1 ): string {
	$from = max( 0, min( 100, $from ) );
	$to   = max( $from, min( 100, $to ) );

	$html  = '<div id="scroll-meter-desk-map" class="sm-desk-map">';
	$html .= '<span class="sm-desk-fade" data-sm-desk-from="' . esc_attr( (string) $from ) . '" data-sm-desk-to="' . esc_attr( (string) $to ) . '" style="inset-block-start:' . esc_attr( (string) $from ) . '%;height:' . esc_attr( (string) max( 4, $to - $from ) ) . '%"></span>';
	foreach ( $heads as $head ) {
		$index = isset( $head['index'] ) ? (int) $head['index'] : -1;
		$at    = isset( $head['at'] ) ? max( 0, min( 100, (int) $head['at'] ) ) : 0;
		$text  = isset( $head['text'] ) ? (string) $head['text'] : '';
		if ( '' === $text ) {
			continue;
		}
		$on    = ( $index === $active ) ? '1' : '0';
		$html .= '<span data-sm-desk-mark="' . esc_attr( (string) $index ) . '" data-sm-desk-at="' . esc_attr( (string) $at ) . '" data-sm-on="' . esc_attr( $on ) . '" style="inset-block-start:' . esc_attr( (string) $at ) . '%">' . esc_html( $text ) . '</span>';
	}
	$html .= '</div>';
	return $html;
}

/**
 * Metabox heading note. Totals and the writing. HTML bars stay in desk_map_html().
 *
 * @param array<string, mixed> $item desk_for_post() output.
 */
function desk_box_html( array $item ): string {
	$empty = __( 'Two pings and a heading, and this names the cold stretch in the writing.', 'scroll-meter' );
	if ( array() === $item ) {
		return '<div id="scroll-meter-desk-box" class="sm-desk-box" data-sm-desk-head=""><p id="scroll-meter-desk-fix">' . esc_html( $empty ) . '</p></div>';
	}
	$head  = isset( $item['head'] ) ? (string) $item['head'] : '';
	$heads = isset( $item['heads'] ) && is_array( $item['heads'] ) ? $item['heads'] : array();
	$html  = '<div id="scroll-meter-desk-box" class="sm-desk-box" data-sm-desk-head="' . esc_attr( $head ) . '" data-sm-desk-at="' . esc_attr( (string) (int) $item['at'] ) . '" data-sm-desk-from="' . esc_attr( (string) (int) $item['from'] ) . '" data-sm-desk-to="' . esc_attr( (string) (int) $item['to'] ) . '">';
	$html .= desk_map_html( $heads, (int) $item['from'], (int) $item['to'], (int) $item['index'] );
	$html .= '<p class="sm-brief-kicker">' . esc_html( desk_label( $item ) ) . '</p>';
	$html .= '<p id="scroll-meter-desk-fix">' . esc_html( (string) $item['advice'] ) . '</p>';
	$html .= '</div>';
	return $html;
}

/**
 * @param list<array{keep?: bool, title?: string}> $rows Board.
 */
function desk_story( array $rows ): string {
	$n = 0;
	foreach ( $rows as $item ) {
		if ( empty( $item['keep'] ) ) {
			++$n;
		}
	}
	if ( $n < 1 ) {
		return __( 'No heading to rewrite. Either nobody has scrolled, or the writing is holding readers.', 'scroll-meter' );
	}
	$top  = '';
	$head = '';
	foreach ( $rows as $item ) {
		if ( empty( $item['keep'] ) ) {
			$top  = isset( $item['title'] ) ? (string) $item['title'] : '';
			$head = isset( $item['head'] ) ? (string) $item['head'] : '';
			break;
		}
	}
	$place = '' === $head ? __( 'the opening', 'scroll-meter' ) : $head;
	return sprintf(
		/* translators: 1: how many posts, 2: post title, 3: heading or opening */
		_n( '%1$s post names a heading to rewrite. Start %2$s after %3$s.', '%1$s posts name a heading to rewrite. Start %2$s after %3$s.', $n, 'scroll-meter' ),
		number_format_i18n( $n ),
		$top,
		$place
	);
}

/**
 * First rewrite on the desk, skipping keep rows.
 *
 * @param list<array<string, mixed>> $rows Board.
 * @return array<string, mixed>
 */
function desk_top_row( array $rows ): array {
	foreach ( $rows as $item ) {
		if ( empty( $item['keep'] ) ) {
			return $item;
		}
	}
	return $rows ? $rows[0] : array();
}

/**
 * Posts ranked by how hard they drop, with the heading that sits in the fade. Derived, never stored.
 *
 * @return list<array<string, mixed>>
 */
function desk_posts( int $limit = 8, bool $reset = false ): array {
	static $all = null;
	if ( $reset ) {
		$all = null;
		return array();
	}
	$limit = max( 1, min( DESK_MAX, $limit ) );
	if ( is_array( $all ) ) {
		return array_slice( $all, 0, $limit );
	}
	$items = array();
	foreach ( scrolled_query_posts() as $post ) {
		if ( ! $post instanceof \WP_Post ) {
			continue;
		}
		$id   = (int) $post->ID;
		$px   = (int) get_post_meta( $id, META_PX, true );
		$hits = (int) get_post_meta( $id, META_HITS, true );
		$row  = desk_item( $id, get_the_title( $post ), $px, $hits, post_depth( $id ), (string) get_permalink( $post ) );
		if ( array() === $row ) {
			continue;
		}
		$items[] = $row;
	}
	usort(
		$items,
		static function ( $a, $b ) {
			$as = isset( $a['score'] ) ? (int) $a['score'] : 0;
			$bs = isset( $b['score'] ) ? (int) $b['score'] : 0;
			if ( $as !== $bs ) {
				return $bs <=> $as;
			}
			$al = isset( $a['lost'] ) ? (int) $a['lost'] : 0;
			$bl = isset( $b['lost'] ) ? (int) $b['lost'] : 0;
			if ( $al !== $bl ) {
				return $bl <=> $al;
			}
			return (int) $b['hits'] <=> (int) $a['hits'];
		}
	);
	$all = $items;
	return array_slice( $all, 0, $limit );
}

/**
 * Heading list. Escapes every text node. Totals only.
 *
 * @param list<array<string, mixed>> $rows Board.
 */
function desk_markup( array $rows = array() ): string {
	if ( array() === $rows ) {
		$rows = desk_posts();
	}
	$html = '<ul class="sm-silent sm-brief-list" id="scroll-meter-desk-list">';
	foreach ( $rows as $item ) {
		$id = isset( $item['id'] ) ? (int) $item['id'] : 0;
		if ( $id <= 0 ) {
			continue;
		}
		$head  = isset( $item['head'] ) ? (string) $item['head'] : '';
		$title = isset( $item['title'] ) ? (string) $item['title'] : '';
		$lost  = isset( $item['lost'] ) ? (int) $item['lost'] : 0;
		$place = '' === $head ? __( 'the opening', 'scroll-meter' ) : $head;
		if ( ! empty( $item['keep'] ) && '' === $head ) {
			$place = __( 'the ending', 'scroll-meter' );
		}
		$note  = isset( $item['note'] ) ? (string) $item['note'] : desk_note( $item );
		$edit  = isset( $item['edit'] ) ? (string) $item['edit'] : '';
		$html .= sprintf(
			'<li><button type="button" class="sm-topic" data-sm-desk="%1$s" data-sm-desk-head="%2$s" data-sm-desk-at="%3$s" data-sm-desk-from="%4$s" data-sm-desk-to="%5$s" data-sm-desk-lost="%6$s" data-sm-desk-title="%7$s" data-sm-desk-note="%8$s" data-sm-desk-edit="%9$s"><span>%10$s</span><span>%11$s</span></button></li>',
			esc_attr( (string) $id ),
			esc_attr( $head ),
			esc_attr( (string) (int) $item['at'] ),
			esc_attr( (string) (int) $item['from'] ),
			esc_attr( (string) (int) $item['to'] ),
			esc_attr( (string) $lost ),
			esc_attr( $title ),
			esc_attr( $note ),
			esc_attr( $edit ),
			esc_html( $title ),
			esc_html(
				sprintf(
					/* translators: 1: heading or opening, 2: percent lost */
					__( '%1$s · %2$s%%', 'scroll-meter' ),
					$place,
					number_format_i18n( $lost )
				)
			)
		);
	}
	$html .= '</ul>';
	return $html;
}

/**
 * CSV cells for the heading desk. Totals and heading text, never a visitor.
 *
 * @param list<array<string, mixed>> $rows Board.
 * @return list<list<string>>
 */
function desk_csv_rows( array $rows ): array {
	$out = array();
	foreach ( $rows as $item ) {
		$out[] = array(
			'desk',
			isset( $item['title'] ) ? (string) $item['title'] : '',
			(string) (int) $item['from'],
			(string) (int) $item['lost'],
			(string) (int) $item['hits'],
		);
		$out[] = array(
			'desk-head',
			isset( $item['title'] ) ? (string) $item['title'] : '',
			isset( $item['head'] ) ? (string) $item['head'] : '',
			(string) (int) $item['at'],
			(string) (int) $item['hits'],
		);
	}
	return $out;
}

/**
 * Stored pings that fade in the steepest drop. Totals only, never a visitor.
 *
 * @param int $hits Ping count.
 * @param int $lost Lost percent from heat_drop().
 */
function lost_pings( int $hits, int $lost ): int {
	$hits = max( 0, $hits );
	$lost = max( 0, min( 100, $lost ) );
	return (int) round( $hits * $lost / 100 );
}

/**
 * Chip for a work row: heading, opening, or keep.
 *
 * @param array{head?: string, keep?: bool} $item Work row.
 */
function work_place( array $item ): string {
	if ( ! empty( $item['keep'] ) && '' === ( isset( $item['head'] ) ? (string) $item['head'] : '' ) ) {
		return __( 'the ending', 'scroll-meter' );
	}
	$head = isset( $item['head'] ) ? (string) $item['head'] : '';
	return '' === $head ? __( 'the opening', 'scroll-meter' ) : $head;
}

/**
 * One editorial action with a ping count. Totals and the writing, never a person.
 *
 * @param array<string, mixed> $item Work row.
 */
function work_advice( array $item ): string {
	$pings = isset( $item['pings'] ) ? (int) $item['pings'] : 0;
	$head  = isset( $item['head'] ) ? (string) $item['head'] : '';
	$fix   = isset( $item['fix'] ) ? (string) $item['fix'] : '';
	if ( ! empty( $item['keep'] ) ) {
		return brief_advice( 'keep' );
	}
	if ( '' === $head ) {
		return sprintf(
			/* translators: 1: how many stored pings fade, 2: rewrite advice */
			_n( 'About %1$s stored ping fades before a heading. %2$s', 'About %1$s stored pings fade before a heading. %2$s', $pings, 'scroll-meter' ),
			number_format_i18n( $pings ),
			brief_advice( $fix )
		);
	}
	return sprintf(
		/* translators: 1: how many stored pings fade, 2: heading text, 3: rewrite advice */
		_n( 'About %1$s stored ping fades after “%2$s”. %3$s', 'About %1$s stored pings fade after “%2$s”. %3$s', $pings, 'scroll-meter' ),
		number_format_i18n( $pings ),
		$head,
		brief_advice( $fix )
	);
}

/**
 * @param array{title?: string, pings?: int, advice?: string} $item Row.
 */
function work_note( array $item ): string {
	$title  = isset( $item['title'] ) ? (string) $item['title'] : '';
	$pings  = isset( $item['pings'] ) ? (int) $item['pings'] : 0;
	$advice = isset( $item['advice'] ) ? (string) $item['advice'] : work_advice( $item );
	$place  = work_place( $item );
	return sprintf(
		/* translators: 1: post title, 2: heading or opening, 3: how many stored pings fade, 4: editorial action */
		_n( '%1$s · after %2$s · %3$s stored ping fades. %4$s', '%1$s · after %2$s · %3$s stored pings fade. %4$s', $pings, 'scroll-meter' ),
		$title,
		$place,
		number_format_i18n( $pings ),
		$advice
	);
}

/**
 * Pair a briefing with a heading desk. Empty when there are not enough pings.
 *
 * @param array<string, mixed> $brief brief_item() output.
 * @param array<string, mixed> $desk  desk_item() output.
 * @return array<string, mixed>
 */
function work_from_pair( array $brief, array $desk ): array {
	if ( array() === $brief ) {
		return array();
	}
	$hits  = isset( $brief['hits'] ) ? (int) $brief['hits'] : 0;
	$lost  = isset( $brief['lost'] ) ? (int) $brief['lost'] : 0;
	$pings = lost_pings( $hits, $lost );
	$keep  = ( isset( $brief['fix'] ) && 'keep' === (string) $brief['fix'] ) || ! empty( $desk['keep'] );
	$item  = array(
		'id'    => isset( $brief['id'] ) ? (int) $brief['id'] : 0,
		'title' => isset( $brief['title'] ) ? (string) $brief['title'] : '',
		'px'    => isset( $brief['px'] ) ? (int) $brief['px'] : 0,
		'hits'  => $hits,
		'url'   => isset( $brief['url'] ) ? (string) $brief['url'] : '',
		'from'  => isset( $brief['from'] ) ? (int) $brief['from'] : 0,
		'to'    => isset( $brief['to'] ) ? (int) $brief['to'] : 25,
		'lost'  => $lost,
		'fix'   => isset( $brief['fix'] ) ? (string) $brief['fix'] : '',
		'head'  => isset( $desk['head'] ) ? (string) $desk['head'] : '',
		'at'    => isset( $desk['at'] ) ? (int) $desk['at'] : 0,
		'keep'  => $keep,
		'edit'  => isset( $brief['edit'] ) ? (string) $brief['edit'] : '',
		'pings' => $pings,
	);

	$item['advice'] = work_advice( $item );
	$item['note']   = work_note( $item );
	return $item;
}

/**
 * @param int $post_id Public post or page.
 * @return array<string, mixed>
 */
function work_for_post( int $post_id ): array {
	return work_from_pair( brief_for_post( $post_id ), desk_for_post( $post_id ) );
}

/**
 * Kept versus faded pings. HTML bars, not SVG, so the metabox parser keeps them.
 *
 * @param int  $pings   Lost ping count.
 * @param int  $hits    Ping count.
 * @param bool $with_id True for the one stable id on a screen.
 */
function work_bar_html( int $pings, int $hits, bool $with_id = false ): string {
	$hits  = max( 0, $hits );
	$pings = max( 0, min( $hits, $pings ) );
	$lost  = ( $hits > 0 ) ? (int) round( 100 * $pings / $hits ) : 0;
	$kept  = 100 - $lost;
	$id    = $with_id ? ' id="scroll-meter-work-bar"' : '';
	$html  = '<div' . $id . ' class="sm-work-bar" data-sm-work-pings="' . esc_attr( (string) $pings ) . '" data-sm-work-hits="' . esc_attr( (string) $hits ) . '">';
	$html .= '<span data-sm-work-kept="' . esc_attr( (string) $kept ) . '" style="width:' . esc_attr( (string) $kept ) . '%"></span>';
	$html .= '<span data-sm-work-lost="' . esc_attr( (string) $lost ) . '" style="width:' . esc_attr( (string) $lost ) . '%"></span>';
	$html .= '</div>';
	return $html;
}

/**
 * Metabox lost-ping note. Totals and the writing.
 *
 * @param array<string, mixed> $item work_for_post() output.
 */
function work_box_html( array $item ): string {
	$empty = __( 'Two pings on this post and this names how many stored pings fade, and which heading to rewrite.', 'scroll-meter' );
	if ( array() === $item ) {
		return '<div id="scroll-meter-work-box" class="sm-work-box" data-sm-work-pings=""><p id="scroll-meter-work-fix">' . esc_html( $empty ) . '</p></div>';
	}
	$head  = isset( $item['head'] ) ? (string) $item['head'] : '';
	$fix   = isset( $item['fix'] ) ? (string) $item['fix'] : '';
	$pings = isset( $item['pings'] ) ? (int) $item['pings'] : 0;
	$hits  = isset( $item['hits'] ) ? (int) $item['hits'] : 0;
	$html  = '<div id="scroll-meter-work-box" class="sm-work-box" data-sm-work-pings="' . esc_attr( (string) $pings ) . '" data-sm-work-head="' . esc_attr( $head ) . '" data-sm-work-fix="' . esc_attr( $fix ) . '">';
	$html .= work_bar_html( $pings, $hits, true );
	$html .= '<p class="sm-brief-kicker">' . esc_html(
		sprintf(
			/* translators: %s: how many stored pings fade */
			_n( '%s stored ping fades', '%s stored pings fade', $pings, 'scroll-meter' ),
			number_format_i18n( $pings )
		)
	) . '</p>';
	$html .= '<p id="scroll-meter-work-fix">' . esc_html( (string) $item['advice'] ) . '</p>';
	$html .= '</div>';
	return $html;
}

/**
 * @param list<array{keep?: bool, title?: string, pings?: int}> $rows Board.
 */
function work_story( array $rows ): string {
	$n = 0;
	foreach ( $rows as $item ) {
		if ( empty( $item['keep'] ) ) {
			++$n;
		}
	}
	if ( $n < 1 ) {
		return __( 'No stored pings fade hard enough to name a rewrite. Either nobody has scrolled, or the writing is holding readers.', 'scroll-meter' );
	}
	$top = work_top_row( $rows );
	if ( array() === $top ) {
		return __( 'No stored pings fade hard enough to name a rewrite. Either nobody has scrolled, or the writing is holding readers.', 'scroll-meter' );
	}
	$title = isset( $top['title'] ) ? (string) $top['title'] : '';
	$pings = isset( $top['pings'] ) ? (int) $top['pings'] : 0;
	$place = work_place( $top );
	return sprintf(
		/* translators: 1: how many posts, 2: post title, 3: how many stored pings fade, 4: heading or opening */
		_n( '%1$s post to rewrite. Start with %2$s — about %3$s stored pings fade after %4$s.', '%1$s posts to rewrite. Start with %2$s — about %3$s stored pings fade after %4$s.', $n, 'scroll-meter' ),
		number_format_i18n( $n ),
		$title,
		number_format_i18n( $pings ),
		$place
	);
}

/**
 * First rewrite on the queue, skipping keep rows.
 *
 * @param list<array<string, mixed>> $rows Board.
 * @return array<string, mixed>
 */
function work_top_row( array $rows ): array {
	foreach ( $rows as $item ) {
		if ( empty( $item['keep'] ) ) {
			return $item;
		}
	}
	return $rows ? $rows[0] : array();
}

/**
 * Posts ranked by how many stored pings fade, with a heading and a rewrite. Derived, never stored.
 *
 * @param int  $limit How many rows.
 * @param bool $reset True to forget the cached rows.
 * @return list<array<string, mixed>>
 */
function work_posts( int $limit = 8, bool $reset = false ): array {
	static $all = null;
	if ( $reset ) {
		$all = null;
		return array();
	}
	$limit = max( 1, min( WORK_MAX, $limit ) );
	if ( is_array( $all ) ) {
		return array_slice( $all, 0, $limit );
	}
	$desk_by = array();
	foreach ( desk_posts( DESK_MAX ) as $desk ) {
		$id = isset( $desk['id'] ) ? (int) $desk['id'] : 0;
		if ( $id > 0 ) {
			$desk_by[ $id ] = $desk;
		}
	}
	$items = array();
	foreach ( brief_posts( BRIEF_MAX ) as $brief ) {
		$id = isset( $brief['id'] ) ? (int) $brief['id'] : 0;
		if ( $id <= 0 ) {
			continue;
		}
		$desk = isset( $desk_by[ $id ] ) && is_array( $desk_by[ $id ] ) ? $desk_by[ $id ] : array();
		$row  = work_from_pair( $brief, $desk );
		if ( array() === $row ) {
			continue;
		}
		$items[] = $row;
	}
	usort(
		$items,
		static function ( $a, $b ) {
			$ak = ! empty( $a['keep'] );
			$bk = ! empty( $b['keep'] );
			if ( $ak !== $bk ) {
				return $ak <=> $bk;
			}
			$ap = isset( $a['pings'] ) ? (int) $a['pings'] : 0;
			$bp = isset( $b['pings'] ) ? (int) $b['pings'] : 0;
			if ( $ap !== $bp ) {
				return $bp <=> $ap;
			}
			$al = isset( $a['lost'] ) ? (int) $a['lost'] : 0;
			$bl = isset( $b['lost'] ) ? (int) $b['lost'] : 0;
			if ( $al !== $bl ) {
				return $bl <=> $al;
			}
			return (int) $b['hits'] <=> (int) $a['hits'];
		}
	);
	$all = $items;
	return array_slice( $all, 0, $limit );
}

/**
 * Lost-ping list. Escapes every text node. Totals only.
 *
 * @param list<array<string, mixed>> $rows Board.
 */
function work_markup( array $rows = array() ): string {
	if ( array() === $rows ) {
		$rows = work_posts();
	}
	$html = '<ul class="sm-silent sm-brief-list" id="scroll-meter-work-list">';
	foreach ( $rows as $item ) {
		$id = isset( $item['id'] ) ? (int) $item['id'] : 0;
		if ( $id <= 0 ) {
			continue;
		}
		$head  = isset( $item['head'] ) ? (string) $item['head'] : '';
		$title = isset( $item['title'] ) ? (string) $item['title'] : '';
		$pings = isset( $item['pings'] ) ? (int) $item['pings'] : 0;
		$fix   = isset( $item['fix'] ) ? (string) $item['fix'] : '';
		$note  = isset( $item['note'] ) ? (string) $item['note'] : work_note( $item );
		$edit  = isset( $item['edit'] ) ? (string) $item['edit'] : '';
		$place = work_place( $item );
		$html .= sprintf(
			'<li><button type="button" class="sm-topic" data-sm-work="%1$s" data-sm-work-pings="%2$s" data-sm-work-fix="%3$s" data-sm-work-head="%4$s" data-sm-work-from="%5$s" data-sm-work-to="%6$s" data-sm-work-title="%7$s" data-sm-work-note="%8$s" data-sm-work-edit="%9$s"><span>%10$s</span><span>%11$s</span></button></li>',
			esc_attr( (string) $id ),
			esc_attr( (string) $pings ),
			esc_attr( $fix ),
			esc_attr( $head ),
			esc_attr( (string) (int) $item['from'] ),
			esc_attr( (string) (int) $item['to'] ),
			esc_attr( $title ),
			esc_attr( $note ),
			esc_attr( $edit ),
			esc_html( $title ),
			esc_html(
				sprintf(
					/* translators: 1: how many stored pings fade, 2: heading or opening */
					_n( '%1$s ping · %2$s', '%1$s pings · %2$s', $pings, 'scroll-meter' ),
					number_format_i18n( $pings ),
					$place
				)
			)
		);
	}
	$html .= '</ul>';
	return $html;
}

/**
 * CSV cells for the lost-ping queue. Totals and heading text, never a visitor.
 *
 * @param list<array<string, mixed>> $rows Board.
 * @return list<list<string>>
 */
function work_csv_rows( array $rows ): array {
	$out = array();
	foreach ( $rows as $item ) {
		$out[] = array(
			'work',
			isset( $item['title'] ) ? (string) $item['title'] : '',
			(string) (int) $item['pings'],
			(string) (int) $item['lost'],
			(string) (int) $item['hits'],
		);
		$out[] = array(
			'work-head',
			isset( $item['title'] ) ? (string) $item['title'] : '',
			isset( $item['head'] ) ? (string) $item['head'] : '',
			(string) (int) $item['at'],
			(string) (int) $item['pings'],
		);
		$out[] = array(
			'work-fix',
			isset( $item['title'] ) ? (string) $item['title'] : '',
			isset( $item['fix'] ) ? (string) $item['fix'] : '',
			isset( $item['advice'] ) ? (string) $item['advice'] : '',
			(string) (int) $item['pings'],
		);
	}
	return $out;
}

/**
 * One line about how this dashboard was built. Numbers only.
 *
 * @param int $ms      Milliseconds.
 * @param int $queries Query count.
 * @param int $posts   Scanned posts.
 */
function load_story( int $ms, int $queries, int $posts ): string {
	return sprintf(
		/* translators: 1: scanned posts, 2: milliseconds, 3: query count */
		__( 'One post scan · %1$s posts · %2$s ms · %3$s queries', 'scroll-meter' ),
		number_format_i18n( max( 0, $posts ) ),
		number_format_i18n( max( 0, $ms ) ),
		number_format_i18n( max( 0, $queries ) )
	);
}

/**
 * @param int $post_id Post.
 * @return array<int, int>
 */
function post_depth( int $post_id ): array {
	return sanitize_depth_buckets( get_post_meta( $post_id, META_DEPTH, true ) );
}

/**
 * Twenty-four hour-of-day ping counts. Site timezone, no visitor identity.
 *
 * @return array<int, int>
 */
function empty_hours(): array {
	$hours = array();
	for ( $i = 0; $i < 24; $i++ ) {
		$hours[ $i ] = 0;
	}
	return $hours;
}

/**
 * @param mixed $saved Raw option.
 * @return array<int, int>
 */
function sanitize_hours( $saved ): array {
	$base = empty_hours();
	if ( ! is_array( $saved ) ) {
		return $base;
	}
	foreach ( array_keys( $base ) as $hour ) {
		if ( isset( $saved[ $hour ] ) ) {
			$base[ $hour ] = max( 0, (int) $saved[ $hour ] );
		} elseif ( isset( $saved[ (string) $hour ] ) ) {
			$base[ $hour ] = max( 0, (int) $saved[ (string) $hour ] );
		}
	}
	return $base;
}

/**
 * Site-local hour 0–23.
 */
function current_hour(): int {
	$hour = (int) wp_date( 'G' );
	if ( $hour < 0 ) {
		return 0;
	}
	if ( $hour > 23 ) {
		return 23;
	}
	return $hour;
}

/**
 * Seven weekday buckets. Site timezone, Sunday = 0. No visitor identity.
 *
 * @return array<int, array{px: int, hits: int}>
 */
function empty_weekdays(): array {
	$days = array();
	for ( $i = 0; $i < 7; $i++ ) {
		$days[ $i ] = array(
			'px'   => 0,
			'hits' => 0,
		);
	}
	return $days;
}

/**
 * @param mixed $saved Raw option.
 * @return array<int, array{px: int, hits: int}>
 */
function sanitize_weekdays( $saved ): array {
	$base = empty_weekdays();
	if ( ! is_array( $saved ) ) {
		return $base;
	}
	foreach ( array_keys( $base ) as $day ) {
		$item = null;
		if ( isset( $saved[ $day ] ) && is_array( $saved[ $day ] ) ) {
			$item = $saved[ $day ];
		} elseif ( isset( $saved[ (string) $day ] ) && is_array( $saved[ (string) $day ] ) ) {
			$item = $saved[ (string) $day ];
		}
		if ( ! is_array( $item ) ) {
			continue;
		}
		$base[ $day ]['px']   = isset( $item['px'] ) ? max( 0, (int) $item['px'] ) : 0;
		$base[ $day ]['hits'] = isset( $item['hits'] ) ? max( 0, (int) $item['hits'] ) : 0;
	}
	return $base;
}

/**
 * Site-local weekday 0 (Sunday) through 6 (Saturday).
 */
function current_weekday(): int {
	$day = (int) wp_date( 'w' );
	if ( $day < 0 ) {
		return 0;
	}
	if ( $day > 6 ) {
		return 6;
	}
	return $day;
}

/**
 * @param int $day 0–6.
 */
function weekday_label( int $day ): string {
	switch ( $day ) {
		case 0:
			return __( 'Sunday', 'scroll-meter' );
		case 1:
			return __( 'Monday', 'scroll-meter' );
		case 2:
			return __( 'Tuesday', 'scroll-meter' );
		case 3:
			return __( 'Wednesday', 'scroll-meter' );
		case 4:
			return __( 'Thursday', 'scroll-meter' );
		case 5:
			return __( 'Friday', 'scroll-meter' );
		case 6:
			return __( 'Saturday', 'scroll-meter' );
		default:
			return '';
	}
}

/**
 * Share of site pixels on one weekday.
 *
 * @param array<int, array{px: int, hits: int}> $weekdays Buckets.
 * @param int                                   $day      0–6.
 */
function weekday_share( array $weekdays, int $day ): int {
	$weekdays = sanitize_weekdays( $weekdays );
	$total    = 0;
	foreach ( $weekdays as $row ) {
		$total += (int) $row['px'];
	}
	if ( $total <= 0 ) {
		return 0;
	}
	$px  = isset( $weekdays[ $day ]['px'] ) ? (int) $weekdays[ $day ]['px'] : 0;
	$pct = (int) round( ( $px / $total ) * 100 );
	if ( $pct < 0 ) {
		return 0;
	}
	if ( $pct > 100 ) {
		return 100;
	}
	return $pct;
}

/**
 * Hour with the most pings. Ties go to the earlier hour.
 *
 * @param array<int, int> $hours Counts.
 */
function peak_hour( array $hours ): int {
	$hours = sanitize_hours( $hours );
	$peak  = 0;
	$max   = -1;
	foreach ( $hours as $hour => $n ) {
		if ( (int) $n > $max ) {
			$max  = (int) $n;
			$peak = (int) $hour;
		}
	}
	return $peak;
}

/**
 * Coarse parts of the day. Site timezone, pings only, never people.
 *
 * @return list<string>
 */
function daypart_keys(): array {
	return array( 'night', 'morning', 'afternoon', 'evening' );
}

/**
 * @param int $hour 0–23.
 */
function daypart_from_hour( int $hour ): string {
	if ( $hour < 0 || $hour > 23 ) {
		return '';
	}
	if ( $hour < 6 ) {
		return 'night';
	}
	if ( $hour < 12 ) {
		return 'morning';
	}
	if ( $hour < 18 ) {
		return 'afternoon';
	}
	return 'evening';
}

/**
 * @return array<string, array{hits: int}>
 */
function empty_dayparts(): array {
	$out = array();
	foreach ( daypart_keys() as $key ) {
		$out[ $key ] = array(
			'hits' => 0,
		);
	}
	return $out;
}

/**
 * Fold 24 hour buckets into four dayparts.
 *
 * @param array<int, int> $hours Hour => ping count.
 * @return array<string, array{hits: int}>
 */
function dayparts_from_hours( array $hours ): array {
	$out   = empty_dayparts();
	$hours = sanitize_hours( $hours );
	foreach ( $hours as $hour => $n ) {
		$key = daypart_from_hour( (int) $hour );
		if ( '' === $key ) {
			continue;
		}
		$out[ $key ]['hits'] += max( 0, (int) $n );
	}
	return $out;
}

/**
 * @param string $key night, morning, afternoon, evening.
 */
function daypart_label( string $key ): string {
	switch ( $key ) {
		case 'night':
			return __( 'Night', 'scroll-meter' );
		case 'morning':
			return __( 'Morning', 'scroll-meter' );
		case 'afternoon':
			return __( 'Afternoon', 'scroll-meter' );
		case 'evening':
			return __( 'Evening', 'scroll-meter' );
		default:
			return '';
	}
}

/**
 * Share of pings in one daypart.
 *
 * @param array<string, array{hits: int}> $parts Buckets.
 * @param string                          $key   night, morning, afternoon, evening.
 */
function daypart_share( array $parts, string $key ): int {
	$total = 0;
	foreach ( daypart_keys() as $item ) {
		$total += isset( $parts[ $item ]['hits'] ) ? (int) $parts[ $item ]['hits'] : 0;
	}
	if ( $total <= 0 ) {
		return 0;
	}
	$hits = isset( $parts[ $key ]['hits'] ) ? (int) $parts[ $key ]['hits'] : 0;
	$pct  = (int) round( ( $hits / $total ) * 100 );
	if ( $pct < 0 ) {
		return 0;
	}
	if ( $pct > 100 ) {
		return 100;
	}
	return $pct;
}

/**
 * Pixel total between two offsets from today, inclusive.
 *
 * @param array<string, int> $daily     Day => pixels.
 * @param int                $start_ago Older offset (7 = a week ago).
 * @param int                $end_ago   Newer offset (0 = today).
 */
function range_px( array $daily, int $start_ago, int $end_ago ): int {
	$sum = 0;
	$now = time();
	for ( $i = $start_ago; $i >= $end_ago; $i-- ) {
		$key  = wp_date( 'Y-m-d', $now - ( $i * DAY_IN_SECONDS ) );
		$sum += isset( $daily[ $key ] ) ? (int) $daily[ $key ] : 0;
	}
	return $sum;
}

/**
 * Last seven site-local days versus the seven before that.
 *
 * @param array<string, int> $daily Day => pixels.
 * @return array{this: int, last: int, delta: int}
 */
function week_compare( array $daily ): array {
	$this_week = range_px( $daily, 6, 0 );
	$last_week = range_px( $daily, 13, 7 );
	$delta     = 0;
	if ( $last_week > 0 ) {
		$delta = (int) round( ( ( $this_week - $last_week ) / $last_week ) * 100 );
	} elseif ( $this_week > 0 ) {
		$delta = 100;
	}
	return array(
		'this'  => $this_week,
		'last'  => $last_week,
		'delta' => $delta,
	);
}

/**
 * CSS-width buckets. innerWidth only — never a user-agent string.
 *
 * @return list<string>
 */
function viewport_keys(): array {
	return array( 'phone', 'tablet', 'desktop' );
}

/**
 * @return array<string, array{px: int, hits: int}>
 */
function empty_viewports(): array {
	$out = array();
	foreach ( viewport_keys() as $key ) {
		$out[ $key ] = array(
			'px'   => 0,
			'hits' => 0,
		);
	}
	return $out;
}

/**
 * @param mixed $saved Raw option.
 * @return array<string, array{px: int, hits: int}>
 */
function sanitize_viewports( $saved ): array {
	$base = empty_viewports();
	if ( ! is_array( $saved ) ) {
		return $base;
	}
	foreach ( array_keys( $base ) as $key ) {
		if ( ! isset( $saved[ $key ] ) || ! is_array( $saved[ $key ] ) ) {
			continue;
		}
		$base[ $key ]['px']   = isset( $saved[ $key ]['px'] ) ? max( 0, (int) $saved[ $key ]['px'] ) : 0;
		$base[ $key ]['hits'] = isset( $saved[ $key ]['hits'] ) ? max( 0, (int) $saved[ $key ]['hits'] ) : 0;
	}
	return $base;
}

/**
 * Map a CSS innerWidth to a coarse bucket. Zero or unknown stays empty.
 *
 * @param int $width CSS pixels.
 */
function viewport_from_width( int $width ): string {
	if ( $width <= 0 ) {
		return '';
	}
	if ( $width < 600 ) {
		return 'phone';
	}
	if ( $width < 1024 ) {
		return 'tablet';
	}
	return 'desktop';
}

/**
 * @param string $key phone, tablet, desktop.
 */
function viewport_label( string $key ): string {
	if ( 'phone' === $key ) {
		return __( 'Phone', 'scroll-meter' );
	}
	if ( 'tablet' === $key ) {
		return __( 'Tablet', 'scroll-meter' );
	}
	if ( 'desktop' === $key ) {
		return __( 'Desktop', 'scroll-meter' );
	}
	return '';
}

/**
 * Share of site pixels in one viewport bucket.
 *
 * @param array<string, array{px: int, hits: int}> $viewports Buckets.
 * @param string                                   $key       phone, tablet, desktop.
 */
function viewport_share( array $viewports, string $key ): int {
	$viewports = sanitize_viewports( $viewports );
	$total     = 0;
	foreach ( $viewports as $row ) {
		$total += (int) $row['px'];
	}
	if ( $total <= 0 ) {
		return 0;
	}
	$px  = isset( $viewports[ $key ]['px'] ) ? (int) $viewports[ $key ]['px'] : 0;
	$pct = (int) round( ( $px / $total ) * 100 );
	if ( $pct < 0 ) {
		return 0;
	}
	if ( $pct > 100 ) {
		return 100;
	}
	return $pct;
}

/**
 * Post / page / other pixel buckets. No extra identity.
 *
 * @return list<string>
 */
function kind_keys(): array {
	return array( 'post', 'page', 'other' );
}

/**
 * @return array<string, array{px: int, hits: int}>
 */
function empty_kinds(): array {
	$out = array();
	foreach ( kind_keys() as $key ) {
		$out[ $key ] = array(
			'px'   => 0,
			'hits' => 0,
		);
	}
	return $out;
}

/**
 * @param mixed $saved Raw option.
 * @return array<string, array{px: int, hits: int}>
 */
function sanitize_kinds( $saved ): array {
	$base = empty_kinds();
	if ( ! is_array( $saved ) ) {
		return $base;
	}
	foreach ( array_keys( $base ) as $key ) {
		if ( ! isset( $saved[ $key ] ) || ! is_array( $saved[ $key ] ) ) {
			continue;
		}
		$base[ $key ]['px']   = isset( $saved[ $key ]['px'] ) ? max( 0, (int) $saved[ $key ]['px'] ) : 0;
		$base[ $key ]['hits'] = isset( $saved[ $key ]['hits'] ) ? max( 0, (int) $saved[ $key ]['hits'] ) : 0;
	}
	return $base;
}

/**
 * @param int $post_id Post ID or 0.
 */
function kind_from_post( int $post_id ): string {
	if ( $post_id <= 0 ) {
		return 'other';
	}
	$post = get_post( $post_id );
	if ( ! $post instanceof \WP_Post ) {
		return 'other';
	}
	if ( 'post' === $post->post_type ) {
		return 'post';
	}
	if ( 'page' === $post->post_type ) {
		return 'page';
	}
	return 'other';
}

/**
 * @param string $key post, page, other.
 */
function kind_label( string $key ): string {
	if ( 'post' === $key ) {
		return __( 'Posts', 'scroll-meter' );
	}
	if ( 'page' === $key ) {
		return __( 'Pages', 'scroll-meter' );
	}
	return __( 'Elsewhere', 'scroll-meter' );
}

/**
 * Consecutive days with any scrolling, ending today (or yesterday if today is still quiet).
 *
 * @param array<string, int> $daily Day => pixels.
 */
function scroll_streak( array $daily ): int {
	$start = 0;
	$today = wp_date( 'Y-m-d' );
	if ( ! isset( $daily[ $today ] ) || (int) $daily[ $today ] <= 0 ) {
		$start = 1;
	}
	$n = 0;
	for ( $i = $start; $i < DAILY_KEEP; $i++ ) {
		$key = wp_date( 'Y-m-d', time() - ( $i * DAY_IN_SECONDS ) );
		$px  = isset( $daily[ $key ] ) ? (int) $daily[ $key ] : 0;
		if ( $px <= 0 ) {
			break;
		}
		++$n;
	}
	return $n;
}

/**
 * Day with the most pixels. Ties keep the later date.
 *
 * @param array<string, int> $daily Day => pixels.
 * @return array{day: string, px: int}
 */
function busiest_day( array $daily ): array {
	$best = '';
	$max  = 0;
	foreach ( $daily as $day => $px ) {
		$px = (int) $px;
		if ( $px >= $max ) {
			$max  = $px;
			$best = (string) $day;
		}
	}
	return array(
		'day' => $best,
		'px'  => $max,
	);
}

/**
 * How many of the last N site-timezone days recorded no pixels.
 *
 * @param array<string, int> $daily  Day => pixels.
 * @param int                $window Days to look back, including today.
 */
function quiet_days( array $daily, int $window = 30 ): int {
	if ( $window < 1 ) {
		$window = 1;
	}
	if ( $window > 30 ) {
		$window = 30;
	}
	$n = 0;
	for ( $i = 0; $i < $window; $i++ ) {
		$key = wp_date( 'Y-m-d', time() - ( $i * DAY_IN_SECONDS ) );
		$px  = isset( $daily[ $key ] ) ? (int) $daily[ $key ] : 0;
		if ( $px <= 0 ) {
			++$n;
		}
	}
	return $n;
}

/**
 * Consecutive quiet days ending today. A ping today resets the run to zero.
 *
 * @param array<string, int> $daily Day => pixels.
 */
function quiet_run( array $daily ): int {
	$n = 0;
	for ( $i = 0; $i < 30; $i++ ) {
		$key = wp_date( 'Y-m-d', time() - ( $i * DAY_IN_SECONDS ) );
		$px  = isset( $daily[ $key ] ) ? (int) $daily[ $key ] : 0;
		if ( $px > 0 ) {
			break;
		}
		++$n;
	}
	return $n;
}

/**
 * Last N site-timezone days, oldest first. Totals only.
 *
 * @param array<string, int> $daily  Day => pixels.
 * @param int                $window Days to look back, including today.
 * @return list<array{day: string, px: int, dow: int, label: string}>
 */
function cal_days( array $daily, int $window = 30 ): array {
	if ( $window < 1 ) {
		$window = 1;
	}
	if ( $window > 30 ) {
		$window = 30;
	}
	$out = array();
	for ( $i = $window - 1; $i >= 0; $i-- ) {
		$stamp = time() - ( $i * DAY_IN_SECONDS );
		$key   = wp_date( 'Y-m-d', $stamp );
		$out[] = array(
			'day'   => $key,
			'px'    => isset( $daily[ $key ] ) ? max( 0, (int) $daily[ $key ] ) : 0,
			'dow'   => (int) wp_date( 'w', $stamp ),
			'label' => (string) wp_date( 'j', $stamp ),
		);
	}
	return $out;
}

/**
 * @param list<array{px: int}> $days Calendar cells.
 */
function cal_max( array $days ): int {
	$max = 0;
	foreach ( $days as $cell ) {
		$px = (int) $cell['px'];
		if ( $px > $max ) {
			$max = $px;
		}
	}
	return $max;
}

/**
 * Heat 0–4 relative to the busiest day in the window.
 */
function cal_level( int $px, int $max ): int {
	if ( $px <= 0 || $max <= 0 ) {
		return 0;
	}
	$t = $px / $max;
	if ( $t >= 0.75 ) {
		return 4;
	}
	if ( $t >= 0.5 ) {
		return 3;
	}
	if ( $t >= 0.25 ) {
		return 2;
	}
	return 1;
}

/**
 * Dashboard fill for a heat level. Not a people map.
 */
function cal_color( int $level ): string {
	switch ( $level ) {
		case 4:
			return '#2ee6c8';
		case 3:
			return '#1bb89e';
		case 2:
			return '#1a6b78';
		case 1:
			return '#163447';
		default:
			return '#10182a';
	}
}

/**
 * @param array{day: string, px: int} $cell One day.
 */
function cal_note( array $cell ): string {
	$day = (string) $cell['day'];
	$px  = (int) $cell['px'];
	if ( $px <= 0 ) {
		return sprintf(
			/* translators: %s: Y-m-d */
			__( '%s was quiet. No pixels.', 'scroll-meter' ),
			$day
		);
	}
	return sprintf(
		/* translators: 1: Y-m-d, 2: formatted meters */
		__( '%1$s · %2$s', 'scroll-meter' ),
		$day,
		format_meters( px_to_meters( (float) $px ) )
	);
}

/**
 * @param list<array{px: int}> $days Calendar cells.
 */
function cal_story( array $days ): string {
	$busy = 0;
	foreach ( $days as $cell ) {
		if ( (int) $cell['px'] > 0 ) {
			++$busy;
		}
	}
	return sprintf(
		/* translators: %s: number of days with pixels */
		_n( '%s busy day in the last thirty. Click a square.', '%s busy days in the last thirty. Click a square.', $busy, 'scroll-meter' ),
		number_format_i18n( $busy )
	);
}

/**
 * Grid of the last thirty days. Escapes every text node.
 *
 * @param array<string, int> $daily Day => pixels.
 */
function cal_markup( array $daily ): string {
	$days  = cal_days( $daily );
	$max   = cal_max( $days );
	$start = (int) get_option( 'start_of_week', 0 );
	if ( $start < 0 || $start > 6 ) {
		$start = 0;
	}
	$today = wp_date( 'Y-m-d' );
	$html  = '<div class="sm-cal-weekdays" aria-hidden="true">';
	for ( $i = 0; $i < 7; $i++ ) {
		$dow   = ( $start + $i ) % 7;
		$html .= '<span>' . esc_html( weekday_label( $dow ) ) . '</span>';
	}
	$html .= '</div><div class="sm-cal" role="grid">';
	$first = isset( $days[0]['dow'] ) ? (int) $days[0]['dow'] : $start;
	$pad   = ( $first - $start + 7 ) % 7;
	for ( $p = 0; $p < $pad; $p++ ) {
		$html .= '<span class="sm-cal-pad" aria-hidden="true"></span>';
	}
	foreach ( $days as $cell ) {
		$level = cal_level( (int) $cell['px'], $max );
		$note  = cal_note( $cell );
		$on    = $cell['day'] === $today ? ' is-on' : '';
		$html .= sprintf(
			'<button type="button" class="sm-cal-day%s" data-sm-cal-day="%s" data-sm-cal-level="%s" data-sm-cal-note="%s" style="background:%s"><span>%s</span></button>',
			$on,
			esc_attr( $cell['day'] ),
			esc_attr( (string) $level ),
			esc_attr( $note ),
			esc_attr( cal_color( $level ) ),
			esc_html( $cell['label'] )
		);
	}
	$html .= '</div>';
	return $html;
}

/**
 * Site-timezone year-month, Y-m.
 */
function current_month(): string {
	return (string) wp_date( 'Y-m' );
}

/**
 * Oldest-first year-month keys, ending with this month.
 *
 * @param int $window How many months, including this one.
 * @param int $now    Unix now. 0 means time().
 * @return list<string>
 */
function month_keys( int $window = 12, int $now = 0 ): array {
	if ( $window < 1 ) {
		$window = 1;
	}
	if ( $window > MONTH_KEEP ) {
		$window = MONTH_KEEP;
	}
	$now    = $now > 0 ? $now : time();
	$cursor = ( new \DateTimeImmutable( '@' . $now ) )->setTimezone( wp_timezone() )->modify( 'first day of this month' )->setTime( 12, 0, 0 );
	$out    = array();
	for ( $i = $window - 1; $i >= 0; $i-- ) {
		$out[] = $cursor->modify( '-' . $i . ' months' )->format( 'Y-m' );
	}
	return $out;
}

/**
 * @param mixed $saved Raw option.
 * @return array<string, int>
 */
function sanitize_months( $saved ): array {
	$out = array();
	if ( ! is_array( $saved ) ) {
		return $out;
	}
	foreach ( $saved as $month => $px ) {
		if ( ! is_string( $month ) || ! preg_match( '/^\d{4}-\d{2}$/', $month ) ) {
			continue;
		}
		$out[ $month ] = max( 0, (int) $px );
	}
	ksort( $out );
	return $out;
}

/**
 * Keep only the last MONTH_KEEP calendar months.
 *
 * @param array<string, int> $months Month => pixels.
 * @return array<string, int>
 */
function prune_months( array $months ): array {
	$keep = array_fill_keys( month_keys( MONTH_KEEP ), true );
	$out  = array();
	foreach ( $months as $month => $px ) {
		if ( isset( $keep[ $month ] ) ) {
			$out[ $month ] = max( 0, (int) $px );
		}
	}
	ksort( $out );
	return $out;
}

/**
 * Last twelve site-timezone months, oldest first. Totals only.
 *
 * @param array<string, int> $months Month => pixels.
 * @param int                $window Months to look back, including this one.
 * @return list<array{month: string, px: int, label: string}>
 */
function year_months( array $months, int $window = 12 ): array {
	$out = array();
	foreach ( month_keys( $window ) as $key ) {
		$when  = new \DateTimeImmutable( $key . '-01 12:00:00', wp_timezone() );
		$out[] = array(
			'month' => $key,
			'px'    => isset( $months[ $key ] ) ? max( 0, (int) $months[ $key ] ) : 0,
			'label' => (string) wp_date( 'M', $when->getTimestamp() ),
		);
	}
	return $out;
}

/**
 * @param list<array{px: int}> $months Year cells.
 */
function year_max( array $months ): int {
	$max = 0;
	foreach ( $months as $cell ) {
		$px = (int) $cell['px'];
		if ( $px > $max ) {
			$max = $px;
		}
	}
	return $max;
}

/**
 * @param array{month: string, px: int} $cell One month.
 */
function year_note( array $cell ): string {
	$month = (string) $cell['month'];
	$px    = (int) $cell['px'];
	if ( $px <= 0 ) {
		return sprintf(
			/* translators: %s: Y-m */
			__( '%s was quiet. No pixels.', 'scroll-meter' ),
			$month
		);
	}
	return sprintf(
		/* translators: 1: Y-m, 2: formatted meters */
		__( '%1$s · %2$s', 'scroll-meter' ),
		$month,
		format_meters( px_to_meters( (float) $px ) )
	);
}

/**
 * @param list<array{px: int}> $months Year cells.
 */
function year_story( array $months ): string {
	$busy = 0;
	foreach ( $months as $cell ) {
		if ( (int) $cell['px'] > 0 ) {
			++$busy;
		}
	}
	return sprintf(
		/* translators: %s: number of months with pixels */
		_n( '%s busy month in the last year. Click a bar.', '%s busy months in the last year. Click a bar.', $busy, 'scroll-meter' ),
		number_format_i18n( $busy )
	);
}

/**
 * Twelve-month strip. Escapes every text node.
 *
 * @param array<string, int> $months Month => pixels.
 */
function year_markup( array $months ): string {
	$cells = year_months( $months );
	$max   = year_max( $cells );
	$now   = current_month();
	$html  = '<div class="sm-year" role="group" aria-label="' . esc_attr__( 'Pixels by month this year', 'scroll-meter' ) . '">';
	foreach ( $cells as $cell ) {
		$n     = (int) $cell['px'];
		$pct   = ( $max > 0 && $n > 0 ) ? max( 8, (int) round( ( $n / $max ) * 100 ) ) : 0;
		$on    = ( $cell['month'] === $now ) ? ' is-on' : '';
		$note  = year_note( $cell );
		$html .= sprintf(
			'<button type="button" class="sm-year-cell%s" data-sm-year-month="%s" data-sm-year-note="%s"><span class="sm-year-bar" aria-hidden="true"><span class="sm-year-fill" style="height:%s%%"></span></span><span class="sm-year-label">%s</span></button>',
			$on,
			esc_attr( $cell['month'] ),
			esc_attr( $note ),
			esc_attr( (string) $pct ),
			esc_html( (string) $cell['label'] )
		);
	}
	$html .= '</div>';
	return $html;
}

/**
 * Bounce = pings that never reached a glance. Ending uses the 98% checkpoint.
 *
 * @param array<int, int> $depth Checkpoints.
 * @param int             $hits  Ping count.
 * @return array{bounce: int, glance: int, ending: int}
 */
function engagement_mix( array $depth, int $hits ): array {
	$depth  = sanitize_depth_buckets( $depth );
	$hits   = max( 0, $hits );
	$glance = min( $hits, (int) $depth[25] );
	$ending = min( $hits, (int) $depth[100] );
	return array(
		'bounce' => max( 0, $hits - $glance ),
		'glance' => $glance,
		'ending' => $ending,
	);
}

/**
 * Quiet refusals. Counts only — never who was skipped.
 *
 * @return list<string>
 */
function skip_keys(): array {
	return array( 'dnt', 'gpc', 'admin', 'empty', 'pause' );
}

/**
 * @return array<string, int>
 */
function empty_skips(): array {
	$out = array();
	foreach ( skip_keys() as $key ) {
		$out[ $key ] = 0;
	}
	return $out;
}

/**
 * @param mixed $saved Raw option.
 * @return array<string, int>
 */
function sanitize_skips( $saved ): array {
	$base = empty_skips();
	if ( ! is_array( $saved ) ) {
		return $base;
	}
	foreach ( array_keys( $base ) as $key ) {
		if ( isset( $saved[ $key ] ) ) {
			$base[ $key ] = max( 0, (int) $saved[ $key ] );
		}
	}
	return $base;
}

/**
 * @param string $key dnt, gpc, admin, empty, pause.
 */
function skip_label( string $key ): string {
	switch ( $key ) {
		case 'dnt':
			return __( 'Do Not Track', 'scroll-meter' );
		case 'gpc':
			return __( 'Global Privacy Control', 'scroll-meter' );
		case 'admin':
			return __( 'Administrators', 'scroll-meter' );
		case 'empty':
			return __( 'Empty pings', 'scroll-meter' );
		case 'pause':
			return __( 'Paused posts', 'scroll-meter' );
		default:
			return '';
	}
}

/**
 * Count a skipped beacon without storing a visitor.
 *
 * @param string $reason dnt, gpc, admin, empty, pause.
 */
function note_skip( string $reason ): void {
	$reason = sanitize_key( $reason );
	$row    = state();
	$skips  = sanitize_skips( $row['skips'] );
	if ( ! isset( $skips[ $reason ] ) ) {
		return;
	}
	++$skips[ $reason ];
	$row['skips'] = $skips;
	update_option( OPTION_STATE, $row, false );
}

/**
 * Post authors whose writing was scrolled. Not visitor identity.
 *
 * @param mixed $saved Raw option.
 * @return array<int, array{px: int, hits: int, name: string}>
 */
function sanitize_authors( $saved ): array {
	$out = array();
	if ( ! is_array( $saved ) ) {
		return $out;
	}
	foreach ( $saved as $id => $item ) {
		$id = absint( $id );
		if ( $id <= 0 || ! is_array( $item ) ) {
			continue;
		}
		$out[ $id ] = array(
			'px'   => isset( $item['px'] ) ? max( 0, (int) $item['px'] ) : 0,
			'hits' => isset( $item['hits'] ) ? max( 0, (int) $item['hits'] ) : 0,
			'name' => isset( $item['name'] ) ? sanitize_text_field( (string) $item['name'] ) : '',
		);
		if ( count( $out ) >= 40 ) {
			break;
		}
	}
	return $out;
}

/**
 * @param array<int, array{px: int, hits: int, name: string}> $authors Board.
 * @param int                                                 $post_id Post.
 * @param int                                                 $px      Pixels.
 * @return array<int, array{px: int, hits: int, name: string}>
 */
function bump_author( array $authors, int $post_id, int $px ): array {
	if ( $post_id <= 0 || ! post_is_public( $post_id ) ) {
		return $authors;
	}
	$post = get_post( $post_id );
	$aid  = $post instanceof \WP_Post ? (int) $post->post_author : 0;
	if ( $aid <= 0 ) {
		return $authors;
	}
	if ( ! isset( $authors[ $aid ] ) ) {
		$authors[ $aid ] = array(
			'px'   => 0,
			'hits' => 0,
			'name' => '',
		);
	}
	$authors[ $aid ]['px']   += $px;
	$authors[ $aid ]['hits'] += 1;
	$display                  = (string) get_the_author_meta( 'display_name', $aid );
	if ( '' !== $display ) {
		$authors[ $aid ]['name'] = sanitize_text_field( $display );
	}
	return $authors;
}

/**
 * @param array<int, array{px: int, hits: int, name: string}> $authors Board.
 * @return list<array{id: int, px: int, hits: int, name: string}>
 */
function author_board( array $authors, int $limit = 8 ): array {
	$rows = array();
	foreach ( sanitize_authors( $authors ) as $id => $item ) {
		$item['id'] = (int) $id;
		$rows[]     = $item;
	}
	usort(
		$rows,
		static function ( $a, $b ) {
			return (int) $b['px'] <=> (int) $a['px'];
		}
	);
	return array_slice( $rows, 0, $limit );
}

/**
 * Public category IDs on a published post. Pages stay empty.
 *
 * @param int $post_id Post.
 * @return list<int>
 */
function post_topic_ids( int $post_id ): array {
	if ( $post_id <= 0 || ! post_is_public( $post_id ) ) {
		return array();
	}
	$post = get_post( $post_id );
	if ( ! $post instanceof \WP_Post || 'post' !== $post->post_type ) {
		return array();
	}
	$terms = get_the_terms( $post_id, 'category' );
	if ( ! is_array( $terms ) ) {
		return array();
	}
	$out = array();
	foreach ( $terms as $term ) {
		if ( ! $term instanceof \WP_Term ) {
			continue;
		}
		$id = (int) $term->term_id;
		if ( $id <= 0 || in_array( $id, $out, true ) ) {
			continue;
		}
		$out[] = $id;
	}
	return $out;
}

/**
 * Comma list for a leaderboard data attribute.
 *
 * @param int $post_id Post.
 */
function post_topic_attr( int $post_id ): string {
	$ids = post_topic_ids( $post_id );
	if ( ! $ids ) {
		return '';
	}
	return implode( ',', array_map( 'strval', $ids ) );
}

/**
 * @param array{name: string, px: int, n: int} $item Topic row.
 */
function topic_note( array $item ): string {
	$name = isset( $item['name'] ) ? (string) $item['name'] : '';
	$n    = isset( $item['n'] ) ? (int) $item['n'] : 0;
	$px   = isset( $item['px'] ) ? (int) $item['px'] : 0;
	return sprintf(
		/* translators: 1: category name, 2: post count, 3: formatted distance */
		_n( '%1$s · %2$s post · %3$s', '%1$s · %2$s posts · %3$s', $n, 'scroll-meter' ),
		$name,
		number_format_i18n( $n ),
		format_px( (float) $px )
	);
}

/**
 * @param list<array{name: string}> $rows Topic rows.
 */
function topic_story( array $rows ): string {
	$n = count( $rows );
	if ( $n < 1 ) {
		return __( 'No categories on scrolled posts yet. Assign one, then wait.', 'scroll-meter' );
	}
	return sprintf(
		/* translators: %s: how many categories */
		_n( '%s category people actually travelled. Click to filter.', '%s categories people actually travelled. Click to filter.', $n, 'scroll-meter' ),
		number_format_i18n( $n )
	);
}

/**
 * Public categories on recent scrolled posts. Derived, never stored, never visitors.
 *
 * @return list<array{id: int, name: string, slug: string, px: int, hits: int, n: int}>
 */
function topic_board( int $limit = 8 ): array {
	$limit = max( 1, min( TOPIC_MAX, $limit ) );
	$query = new \WP_Query(
		array(
			'post_type'              => 'post',
			'post_status'            => 'publish',
			'meta_key'               => META_PX, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- category board is a small meta lookup on the admin page.
			'orderby'                => 'meta_value_num',
			'order'                  => 'DESC',
			'posts_per_page'         => TOPIC_SCAN,
			'no_found_rows'          => true,
			'update_post_term_cache' => true,
		)
	);
	$by    = array();
	foreach ( $query->posts as $post ) {
		if ( ! $post instanceof \WP_Post ) {
			continue;
		}
		$px = (int) get_post_meta( $post->ID, META_PX, true );
		if ( $px <= 0 ) {
			continue;
		}
		$hits = (int) get_post_meta( $post->ID, META_HITS, true );
		foreach ( post_topic_ids( (int) $post->ID ) as $tid ) {
			if ( ! isset( $by[ $tid ] ) ) {
				$term       = get_term( $tid, 'category' );
				$by[ $tid ] = array(
					'id'   => $tid,
					'name' => ( $term instanceof \WP_Term ) ? sanitize_text_field( $term->name ) : (string) $tid,
					'slug' => ( $term instanceof \WP_Term ) ? sanitize_title( $term->slug ) : '',
					'px'   => 0,
					'hits' => 0,
					'n'    => 0,
				);
			}
			$by[ $tid ]['px']   += $px;
			$by[ $tid ]['hits'] += max( 0, $hits );
			++$by[ $tid ]['n'];
		}
	}
	$rows = array_values( $by );
	usort(
		$rows,
		static function ( $a, $b ) {
			return (int) $b['px'] <=> (int) $a['px'];
		}
	);
	return array_slice( $rows, 0, $limit );
}

/**
 * Age buckets of the writing, never of the reader.
 *
 * @return list<string>
 */
function written_keys(): array {
	return array( 'week', 'month', 'year', 'older' );
}

/**
 * @param string $key Bucket.
 */
function written_label( string $key ): string {
	switch ( $key ) {
		case 'week':
			return __( 'This week', 'scroll-meter' );
		case 'month':
			return __( 'This month', 'scroll-meter' );
		case 'year':
			return __( 'This year', 'scroll-meter' );
		case 'older':
			return __( 'The archive', 'scroll-meter' );
		default:
			return '';
	}
}

/**
 * How old the writing is. Empty when the post is not public.
 *
 * @param int $post_id Post.
 */
function post_written_bucket( int $post_id ): string {
	if ( $post_id <= 0 || ! post_is_public( $post_id ) ) {
		return '';
	}
	$stamp = (int) get_post_timestamp( $post_id );
	if ( $stamp <= 0 ) {
		return '';
	}
	$age = time() - $stamp;
	if ( $age < 0 ) {
		$age = 0;
	}
	if ( $age < ( 7 * DAY_IN_SECONDS ) ) {
		return 'week';
	}
	if ( $age < ( 30 * DAY_IN_SECONDS ) ) {
		return 'month';
	}
	if ( $age < ( 365 * DAY_IN_SECONDS ) ) {
		return 'year';
	}
	return 'older';
}

/**
 * @param array{key: string, px: int, n: int} $item Bucket.
 */
function written_note( array $item ): string {
	$key = isset( $item['key'] ) ? (string) $item['key'] : '';
	$n   = isset( $item['n'] ) ? (int) $item['n'] : 0;
	$px  = isset( $item['px'] ) ? (int) $item['px'] : 0;
	return sprintf(
		/* translators: 1: age label, 2: post count, 3: formatted distance */
		_n( '%1$s · %2$s post · %3$s', '%1$s · %2$s posts · %3$s', $n, 'scroll-meter' ),
		written_label( $key ),
		number_format_i18n( $n ),
		format_px( (float) $px )
	);
}

/**
 * @param list<array{n: int, px: int}> $rows Buckets.
 */
function written_story( array $rows ): string {
	$n = 0;
	foreach ( $rows as $item ) {
		$n += isset( $item['n'] ) ? (int) $item['n'] : 0;
	}
	if ( $n < 1 ) {
		return __( 'No dated writing has been scrolled yet. Publish, then wait.', 'scroll-meter' );
	}
	return __( 'Age of the writing people travelled, not of the visitor. Click to filter.', 'scroll-meter' );
}

/**
 * Age of recent scrolled writing. Derived from post_date, never stored, never visitors.
 *
 * @return list<array{key: string, name: string, px: int, hits: int, n: int}>
 */
function written_board(): array {
	$by = array();
	foreach ( written_keys() as $key ) {
		$by[ $key ] = array(
			'key'  => $key,
			'name' => written_label( $key ),
			'px'   => 0,
			'hits' => 0,
			'n'    => 0,
		);
	}
	$query = new \WP_Query(
		array(
			'post_type'              => array( 'post', 'page' ),
			'post_status'            => 'publish',
			'meta_key'               => META_PX, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- writing-age board is a small meta lookup on the admin page.
			'orderby'                => 'meta_value_num',
			'order'                  => 'DESC',
			'posts_per_page'         => WRITTEN_SCAN,
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		)
	);
	foreach ( $query->posts as $post ) {
		if ( ! $post instanceof \WP_Post ) {
			continue;
		}
		$px = (int) get_post_meta( $post->ID, META_PX, true );
		if ( $px <= 0 ) {
			continue;
		}
		$key = post_written_bucket( (int) $post->ID );
		if ( ! isset( $by[ $key ] ) ) {
			continue;
		}
		$hits                = (int) get_post_meta( $post->ID, META_HITS, true );
		$by[ $key ]['px']   += $px;
		$by[ $key ]['hits'] += max( 0, $hits );
		++$by[ $key ]['n'];
	}
	return array_values( $by );
}

/**
 * Horizontal slot on the scatter. Words grow to the right.
 *
 * @param int $words     Word count.
 * @param int $max_words Largest word count on the board.
 */
function plot_x( int $words, int $max_words ): int {
	$max_words = max( 1, $max_words );
	$words     = max( 0, min( $words, $max_words ) );
	return 56 + (int) round( ( $words / $max_words ) * 560 );
}

/**
 * Vertical slot on the scatter. More pixels sit higher.
 *
 * @param int $px     Stored CSS pixels.
 * @param int $max_px Largest pixel total on the board.
 */
function plot_y( int $px, int $max_px ): int {
	$max_px = max( 1, $max_px );
	$px     = max( 0, min( $px, $max_px ) );
	return 232 - (int) round( ( $px / $max_px ) * 200 );
}

/**
 * @param array{title?: string, words?: int, px?: int} $item Dot.
 */
function plot_note( array $item ): string {
	$title = isset( $item['title'] ) ? (string) $item['title'] : '';
	$words = isset( $item['words'] ) ? (int) $item['words'] : 0;
	$px    = isset( $item['px'] ) ? (int) $item['px'] : 0;
	return sprintf(
		/* translators: 1: post title, 2: word count, 3: formatted distance */
		_n( '%1$s · %2$s word · %3$s', '%1$s · %2$s words · %3$s', $words, 'scroll-meter' ),
		$title,
		number_format_i18n( $words ),
		format_px( (float) $px )
	);
}

/**
 * @param list<array{id: int}> $rows Dots.
 */
function plot_story( array $rows ): string {
	$n = count( $rows );
	if ( $n < 1 ) {
		return __( 'No scrolled writing to plot yet. Publish, then wait.', 'scroll-meter' );
	}
	return sprintf(
		/* translators: %s: how many posts */
		_n( '%s post on a words-versus-metres map. Click a dot to filter.', '%s posts on a words-versus-metres map. Click a dot to filter.', $n, 'scroll-meter' ),
		number_format_i18n( $n )
	);
}

/**
 * Recent scrolled posts as words vs metres. Derived, never stored, never visitors.
 *
 * @return list<array{id: int, title: string, words: int, px: int, x: int, y: int, note: string}>
 */
function plot_points( int $limit = 12 ): array {
	$limit = max( 1, min( PLOT_MAX, $limit ) );
	$query = new \WP_Query(
		array(
			'post_type'              => array( 'post', 'page' ),
			'post_status'            => 'publish',
			'meta_key'               => META_PX, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- scatter is a small meta lookup on the admin page.
			'orderby'                => 'meta_value_num',
			'order'                  => 'DESC',
			'posts_per_page'         => PLOT_SCAN,
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		)
	);
	$raw   = array();
	$max_w = 1;
	$max_p = 1;
	foreach ( $query->posts as $post ) {
		if ( ! $post instanceof \WP_Post ) {
			continue;
		}
		$px = (int) get_post_meta( $post->ID, META_PX, true );
		if ( $px <= 0 ) {
			continue;
		}
		$words = post_word_count( (int) $post->ID );
		if ( $words < 1 ) {
			continue;
		}
		$raw[] = array(
			'id'    => (int) $post->ID,
			'title' => get_the_title( $post ),
			'words' => $words,
			'px'    => $px,
		);
		if ( $words > $max_w ) {
			$max_w = $words;
		}
		if ( $px > $max_p ) {
			$max_p = $px;
		}
		if ( count( $raw ) >= $limit ) {
			break;
		}
	}
	$out = array();
	foreach ( $raw as $item ) {
		$item['x']    = plot_x( (int) $item['words'], $max_w );
		$item['y']    = plot_y( (int) $item['px'], $max_p );
		$item['note'] = plot_note( $item );
		$out[]        = $item;
	}
	return $out;
}

/**
 * Scatter SVG. Escapes every text node. Totals only.
 *
 * @param list<array{id: int, title: string, words: int, px: int, x: int, y: int, note: string}> $rows Dots.
 */
function plot_svg( array $rows = array() ): string {
	if ( array() === $rows ) {
		$rows = plot_points();
	}
	$svg  = '<svg class="sm-plot" id="scroll-meter-plot-svg" viewBox="0 0 640 260" width="100%" height="260" role="img">';
	$svg .= '<title>' . esc_html__( 'Words versus metres', 'scroll-meter' ) . '</title>';
	$svg .= '<line x1="56" y1="232" x2="616" y2="232" stroke="rgba(255,255,255,0.18)" />';
	$svg .= '<line x1="56" y1="32" x2="56" y2="232" stroke="rgba(255,255,255,0.18)" />';
	$svg .= '<line x1="56" y1="132" x2="616" y2="132" stroke="rgba(255,255,255,0.06)" />';
	$svg .= '<text x="320" y="252" text-anchor="middle" fill="#93a4bb" font-size="12">' . esc_html__( 'Words →', 'scroll-meter' ) . '</text>';
	$svg .= '<text x="18" y="40" fill="#93a4bb" font-size="12">' . esc_html__( '↑ m', 'scroll-meter' ) . '</text>';
	foreach ( $rows as $item ) {
		$id = isset( $item['id'] ) ? (int) $item['id'] : 0;
		if ( $id <= 0 ) {
			continue;
		}
		$title = isset( $item['title'] ) ? (string) $item['title'] : '';
		$note  = isset( $item['note'] ) ? (string) $item['note'] : plot_note( $item );
		$cx    = isset( $item['x'] ) ? (int) $item['x'] : 56;
		$cy    = isset( $item['y'] ) ? (int) $item['y'] : 232;
		$svg  .= sprintf(
			'<circle class="sm-plot-dot" r="9" cx="%1$s" cy="%2$s" data-sm-plot="%3$s" data-sm-plot-title="%4$s" data-sm-plot-note="%5$s"><title>%6$s</title></circle>',
			esc_attr( (string) $cx ),
			esc_attr( (string) $cy ),
			esc_attr( (string) $id ),
			esc_attr( $title ),
			esc_attr( $note ),
			esc_html( $note )
		);
	}
	$svg .= '</svg>';
	return $svg;
}

/**
 * True when a published post has no stored miles yet.
 *
 * @param int $post_id Post.
 */
function post_is_silent( int $post_id ): bool {
	if ( $post_id <= 0 ) {
		return false;
	}
	$px   = (int) get_post_meta( $post_id, META_PX, true );
	$hits = (int) get_post_meta( $post_id, META_HITS, true );
	return $px < 1 && $hits < 1;
}

/**
 * @param array{title?: string, when?: string, words?: int} $item Row.
 */
function silent_note( array $item ): string {
	$title = isset( $item['title'] ) ? (string) $item['title'] : '';
	$when  = isset( $item['when'] ) ? (string) $item['when'] : '';
	$words = isset( $item['words'] ) ? (int) $item['words'] : 0;
	return sprintf(
		/* translators: 1: post title, 2: publish date, 3: word count */
		_n( '%1$s · published %2$s · %3$s word · still 0 m.', '%1$s · published %2$s · %3$s words · still 0 m.', $words, 'scroll-meter' ),
		$title,
		$when,
		number_format_i18n( $words )
	);
}

/**
 * @param list<array{id: int}> $rows Silent posts.
 */
function silent_story( array $rows ): string {
	$n = count( $rows );
	if ( $n < 1 ) {
		return __( 'Every recent post already has miles. Either they read, or you have not published.', 'scroll-meter' );
	}
	return sprintf(
		/* translators: %s: how many posts */
		_n( '%s published post still has no stored miles. Click a row.', '%s published posts still have no stored miles. Click a row.', $n, 'scroll-meter' ),
		number_format_i18n( $n )
	);
}

/**
 * Recent published writing with no stored miles. Derived, never stored, never visitors.
 *
 * @return list<array{id: int, title: string, when: string, words: int, note: string}>
 */
function silent_posts( int $limit = 8 ): array {
	$limit = max( 1, min( SILENT_MAX, $limit ) );
	$query = new \WP_Query(
		array(
			'post_type'              => array( 'post', 'page' ),
			'post_status'            => 'publish',
			'orderby'                => 'date',
			'order'                  => 'DESC',
			'posts_per_page'         => SILENT_SCAN,
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		)
	);
	$items = array();
	foreach ( $query->posts as $post ) {
		if ( ! $post instanceof \WP_Post ) {
			continue;
		}
		$id = (int) $post->ID;
		if ( ! current_user_can( 'edit_post', $id ) || ! post_is_silent( $id ) ) {
			continue;
		}
		$words        = post_word_count( $id );
		$stamp        = (int) get_post_timestamp( $id );
		$when         = $stamp > 0 ? (string) wp_date( get_option( 'date_format' ), $stamp ) : '';
		$item         = array(
			'id'    => $id,
			'title' => get_the_title( $post ),
			'when'  => $when,
			'words' => $words,
			'note'  => '',
		);
		$item['note'] = silent_note( $item );
		$items[]      = $item;
		if ( count( $items ) >= $limit ) {
			break;
		}
	}
	return $items;
}

/**
 * Silent list. Escapes every text node. Totals only.
 *
 * @param list<array{id: int, title: string, when: string, note: string}> $rows Board.
 */
function silent_markup( array $rows = array() ): string {
	if ( array() === $rows ) {
		$rows = silent_posts();
	}
	$html = '<ul class="sm-silent" id="scroll-meter-silent-list">';
	foreach ( $rows as $item ) {
		$id = isset( $item['id'] ) ? (int) $item['id'] : 0;
		if ( $id <= 0 ) {
			continue;
		}
		$title = isset( $item['title'] ) ? (string) $item['title'] : '';
		$when  = isset( $item['when'] ) ? (string) $item['when'] : '';
		$note  = isset( $item['note'] ) ? (string) $item['note'] : silent_note( $item );
		$html .= sprintf(
			'<li><button type="button" class="sm-topic" data-sm-silent="%1$s" data-sm-silent-title="%2$s" data-sm-silent-note="%3$s"><span>%4$s</span><span>%5$s</span></button></li>',
			esc_attr( (string) $id ),
			esc_attr( $title ),
			esc_attr( $note ),
			esc_html( $title ),
			esc_html( $when )
		);
	}
	$html .= '</ul>';
	return $html;
}

/**
 * Average stored pixels in one ping. Totals, never people.
 *
 * @param int $px   Stored pixels.
 * @param int $hits Stored pings.
 */
function stick_px_per_hit( int $px, int $hits ): int {
	if ( $px < 1 || $hits < 1 ) {
		return 0;
	}
	return (int) floor( $px / $hits );
}

/**
 * @param array{title?: string, hits?: int, each?: int} $item Row.
 */
function stick_note( array $item ): string {
	$title = isset( $item['title'] ) ? (string) $item['title'] : '';
	$hits  = isset( $item['hits'] ) ? (int) $item['hits'] : 0;
	$each  = isset( $item['each'] ) ? (int) $item['each'] : 0;
	return sprintf(
		/* translators: 1: post title, 2: metres per ping, 3: ping count */
		_n( '%1$s · %2$s per ping · %3$s ping.', '%1$s · %2$s per ping · %3$s pings.', $hits, 'scroll-meter' ),
		$title,
		format_px( (float) $each ),
		number_format_i18n( $hits )
	);
}

/**
 * @param list<array{id: int}> $rows Board.
 */
function stick_story( array $rows ): string {
	$n = count( $rows );
	if ( $n < 1 ) {
		return __( 'No pings on recent writing yet. When they travel, this ranks how far each ping went.', 'scroll-meter' );
	}
	return sprintf(
		/* translators: %s: how many posts */
		_n( '%s post ranked by metres per ping. Click a row.', '%s posts ranked by metres per ping. Click a row.', $n, 'scroll-meter' ),
		number_format_i18n( $n )
	);
}

/**
 * Recent scrolled writing ranked by stored metres per ping. Derived, never stored, never visitors.
 *
 * @return list<array{id: int, title: string, px: int, hits: int, each: int, note: string}>
 */
function stick_posts( int $limit = 8 ): array {
	$limit = max( 1, min( STICK_MAX, $limit ) );
	$items = array();
	foreach ( scrolled_query_posts() as $post ) {
		if ( ! $post instanceof \WP_Post ) {
			continue;
		}
		$id = (int) $post->ID;
		if ( ! current_user_can( 'edit_post', $id ) ) {
			continue;
		}
		$px   = (int) get_post_meta( $id, META_PX, true );
		$hits = (int) get_post_meta( $id, META_HITS, true );
		$each = stick_px_per_hit( $px, $hits );
		if ( $each < 1 ) {
			continue;
		}
		$item         = array(
			'id'    => $id,
			'title' => get_the_title( $post ),
			'px'    => $px,
			'hits'  => $hits,
			'each'  => $each,
			'note'  => '',
		);
		$item['note'] = stick_note( $item );
		$items[]      = $item;
	}
	usort(
		$items,
		static function ( $a, $b ) {
			$cmp = (int) $b['each'] <=> (int) $a['each'];
			if ( 0 !== $cmp ) {
				return $cmp;
			}
			return (int) $b['px'] <=> (int) $a['px'];
		}
	);
	return array_slice( $items, 0, $limit );
}

/**
 * Stickiness list. Escapes every text node. Totals only.
 *
 * @param list<array{id: int, title: string, each: int, note: string}> $rows Board.
 */
function stick_markup( array $rows = array() ): string {
	if ( array() === $rows ) {
		$rows = stick_posts();
	}
	$html = '<ul class="sm-silent" id="scroll-meter-stick-list">';
	foreach ( $rows as $item ) {
		$id = isset( $item['id'] ) ? (int) $item['id'] : 0;
		if ( $id <= 0 ) {
			continue;
		}
		$title = isset( $item['title'] ) ? (string) $item['title'] : '';
		$each  = isset( $item['each'] ) ? (int) $item['each'] : 0;
		$note  = isset( $item['note'] ) ? (string) $item['note'] : stick_note( $item );
		$html .= sprintf(
			'<li><button type="button" class="sm-topic" data-sm-stick="%1$s" data-sm-stick-title="%2$s" data-sm-stick-note="%3$s"><span>%4$s</span><span>%5$s</span></button></li>',
			esc_attr( (string) $id ),
			esc_attr( $title ),
			esc_attr( $note ),
			esc_html( $title ),
			esc_html(
				sprintf(
					/* translators: %s: metres per ping */
					__( '%s / ping', 'scroll-meter' ),
					format_px( (float) $each )
				)
			)
		);
	}
	$html .= '</ul>';
	return $html;
}

/**
 * Stored pixels per thousand words. Totals, never people.
 *
 * @param int $px    Stored pixels.
 * @param int $words Word count of the writing.
 */
function density_px_per_k( int $px, int $words ): int {
	if ( $px < 1 || $words < 1 ) {
		return 0;
	}
	return (int) floor( ( $px * 1000 ) / $words );
}

/**
 * @param array{title?: string, words?: int, each?: int} $item Row.
 */
function density_note( array $item ): string {
	$title = isset( $item['title'] ) ? (string) $item['title'] : '';
	$words = isset( $item['words'] ) ? (int) $item['words'] : 0;
	$each  = isset( $item['each'] ) ? (int) $item['each'] : 0;
	return sprintf(
		/* translators: 1: post title, 2: metres per thousand words, 3: word count */
		_n( '%1$s · %2$s per 1k words · %3$s word.', '%1$s · %2$s per 1k words · %3$s words.', $words, 'scroll-meter' ),
		$title,
		format_px( (float) $each ),
		number_format_i18n( $words )
	);
}

/**
 * @param list<array{id: int}> $rows Board.
 */
function density_story( array $rows ): string {
	$n = count( $rows );
	if ( $n < 1 ) {
		return __( 'No scrolled writing with words yet. When they travel, this ranks metres per thousand words.', 'scroll-meter' );
	}
	return sprintf(
		/* translators: %s: how many posts */
		_n( '%s post ranked by metres per thousand words. Click a row.', '%s posts ranked by metres per thousand words. Click a row.', $n, 'scroll-meter' ),
		number_format_i18n( $n )
	);
}

/**
 * Recent scrolled writing ranked by stored metres per thousand words. Derived, never stored, never visitors.
 *
 * @return list<array{id: int, title: string, px: int, words: int, each: int, note: string}>
 */
function density_posts( int $limit = 8 ): array {
	$limit = max( 1, min( DENSE_MAX, $limit ) );
	$items = array();
	foreach ( scrolled_query_posts() as $post ) {
		if ( ! $post instanceof \WP_Post ) {
			continue;
		}
		$id = (int) $post->ID;
		if ( ! current_user_can( 'edit_post', $id ) ) {
			continue;
		}
		$px    = (int) get_post_meta( $id, META_PX, true );
		$words = post_word_count( $id );
		$each  = density_px_per_k( $px, $words );
		if ( $each < 1 ) {
			continue;
		}
		$item         = array(
			'id'    => $id,
			'title' => get_the_title( $post ),
			'px'    => $px,
			'words' => $words,
			'each'  => $each,
			'note'  => '',
		);
		$item['note'] = density_note( $item );
		$items[]      = $item;
	}
	usort(
		$items,
		static function ( $a, $b ) {
			$cmp = (int) $b['each'] <=> (int) $a['each'];
			if ( 0 !== $cmp ) {
				return $cmp;
			}
			return (int) $b['px'] <=> (int) $a['px'];
		}
	);
	return array_slice( $items, 0, $limit );
}

/**
 * Density list. Escapes every text node. Totals only.
 *
 * @param list<array{id: int, title: string, each: int, note: string}> $rows Board.
 */
function density_markup( array $rows = array() ): string {
	if ( array() === $rows ) {
		$rows = density_posts();
	}
	$html = '<ul class="sm-silent" id="scroll-meter-dense-list">';
	foreach ( $rows as $item ) {
		$id = isset( $item['id'] ) ? (int) $item['id'] : 0;
		if ( $id <= 0 ) {
			continue;
		}
		$title = isset( $item['title'] ) ? (string) $item['title'] : '';
		$each  = isset( $item['each'] ) ? (int) $item['each'] : 0;
		$note  = isset( $item['note'] ) ? (string) $item['note'] : density_note( $item );
		$html .= sprintf(
			'<li><button type="button" class="sm-topic" data-sm-dense="%1$s" data-sm-dense-title="%2$s" data-sm-dense-note="%3$s"><span>%4$s</span><span>%5$s</span></button></li>',
			esc_attr( (string) $id ),
			esc_attr( $title ),
			esc_attr( $note ),
			esc_html( $title ),
			esc_html(
				sprintf(
					/* translators: %s: metres per thousand words */
					__( '%s / 1k words', 'scroll-meter' ),
					format_px( (float) $each )
				)
			)
		);
	}
	$html .= '</ul>';
	return $html;
}

/**
 * Depth checkpoints a post actually reached. Totals, never people.
 *
 * @param int $post_id Post.
 * @return list<int>
 */
function post_depth_reached( int $post_id ): array {
	$buckets = post_depth( $post_id );
	$out     = array();
	foreach ( depth_steps() as $step ) {
		if ( (int) $buckets[ $step ] > 0 ) {
			$out[] = $step;
		}
	}
	return $out;
}

/**
 * Space-separated checkpoints for the leaderboard filter.
 *
 * @param int $post_id Post.
 */
function funnel_attr( int $post_id ): string {
	$parts = array();
	foreach ( post_depth_reached( $post_id ) as $step ) {
		$parts[] = (string) (int) $step;
	}
	return implode( ' ', $parts );
}

/**
 * Bar width as a percent of how many posts started the funnel.
 *
 * @param int $count  Posts that reached this step.
 * @param int $starts Posts in the funnel.
 */
function funnel_width( int $count, int $starts ): int {
	if ( $starts < 1 || $count < 1 ) {
		return 8;
	}
	$pct = (int) round( ( $count / $starts ) * 100 );
	if ( $pct < 8 ) {
		return 8;
	}
	if ( $pct > 100 ) {
		return 100;
	}
	return $pct;
}

/**
 * @param array{step?: int, n?: int, starts?: int} $item Rung.
 */
function funnel_note( array $item ): string {
	$step   = isset( $item['step'] ) ? (int) $item['step'] : 25;
	$n      = isset( $item['n'] ) ? (int) $item['n'] : 0;
	$starts = isset( $item['starts'] ) ? (int) $item['starts'] : 0;
	return sprintf(
		/* translators: 1: checkpoint label, 2: posts that reached it, 3: posts in the funnel */
		_n( '%1$s · %2$s of %3$s travelled post got this far.', '%1$s · %2$s of %3$s travelled posts got this far.', $starts, 'scroll-meter' ),
		depth_label( $step ),
		number_format_i18n( $n ),
		number_format_i18n( $starts )
	);
}

/**
 * @param array{n?: int} $tally Funnel.
 */
function funnel_story( array $tally ): string {
	$n = isset( $tally['n'] ) ? (int) $tally['n'] : 0;
	if ( $n < 1 ) {
		return __( 'No scrolled writing to funnel yet. Publish, then wait.', 'scroll-meter' );
	}
	return sprintf(
		/* translators: %s: how many posts */
		_n( '%s travelled post in the funnel. Click a rung to filter.', '%s travelled posts in the funnel. Click a rung to filter.', $n, 'scroll-meter' ),
		number_format_i18n( $n )
	);
}

/**
 * How many recent scrolled posts reached each checkpoint. Derived, never stored.
 *
 * @return array{n: int, steps: array<int, int>}
 */
function funnel_tally( int $scan = 40 ): array {
	$scan  = max( 1, min( FUNNEL_SCAN, $scan ) );
	$n     = 0;
	$steps = empty_depth();
	foreach ( scrolled_query_posts() as $post ) {
		if ( $n >= $scan ) {
			break;
		}
		if ( ! $post instanceof \WP_Post ) {
			continue;
		}
		$id = (int) $post->ID;
		if ( ! current_user_can( 'edit_post', $id ) ) {
			continue;
		}
		$px   = (int) get_post_meta( $id, META_PX, true );
		$hits = (int) get_post_meta( $id, META_HITS, true );
		if ( $px < 1 && $hits < 1 ) {
			continue;
		}
		++$n;
		foreach ( post_depth_reached( $id ) as $step ) {
			$steps[ $step ] = (int) $steps[ $step ] + 1;
		}
	}
	return array(
		'n'     => $n,
		'steps' => $steps,
	);
}

/**
 * Funnel rungs. Escapes every text node. Totals only.
 *
 * @param array{n?: int, steps?: array<int, int>} $tally Funnel.
 */
function funnel_markup( array $tally = array() ): string {
	if ( array() === $tally ) {
		$tally = funnel_tally();
	}
	$starts = isset( $tally['n'] ) ? (int) $tally['n'] : 0;
	$raw    = isset( $tally['steps'] ) && is_array( $tally['steps'] ) ? $tally['steps'] : array();
	$steps  = sanitize_depth_buckets( $raw );
	$html   = '<ul class="sm-funnel" id="scroll-meter-funnel-list">';
	foreach ( depth_steps() as $step ) {
		$count = isset( $steps[ $step ] ) ? (int) $steps[ $step ] : 0;
		$item  = array(
			'step'   => $step,
			'n'      => $count,
			'starts' => $starts,
		);
		$note  = funnel_note( $item );
		$width = funnel_width( $count, $starts );
		$html .= sprintf(
			'<li><button type="button" class="sm-topic" data-sm-funnel="%1$s" data-sm-funnel-note="%2$s"><div class="sm-depth-top"><strong>%3$s</strong><span>%4$s</span></div><span class="sm-funnel-bar" style="width:%5$s%%"></span></button></li>',
			esc_attr( (string) $step ),
			esc_attr( $note ),
			esc_html( depth_label( $step ) ),
			esc_html( number_format_i18n( $count ) ),
			esc_attr( (string) $width )
		);
	}
	$html .= '</ul>';
	return $html;
}

/**
 * Word-count buckets of the writing, never of the reader.
 *
 * @return list<string>
 */
function length_keys(): array {
	return array( 'short', 'medium', 'long' );
}

/**
 * Whitespace tokens after stripping tags. Cached per request. Works for English and Persian.
 *
 * @param int  $post_id Post.
 * @param bool $reset   True to forget the cached counts.
 */
function post_word_count( int $post_id, bool $reset = false ): int {
	static $cache = array();
	if ( $reset ) {
		$cache = array();
		return 0;
	}
	if ( isset( $cache[ $post_id ] ) ) {
		return $cache[ $post_id ];
	}
	$post = get_post( $post_id );
	if ( ! $post instanceof \WP_Post ) {
		$cache[ $post_id ] = 0;
		return 0;
	}
	$cache[ $post_id ] = plain_word_count( (string) $post->post_content );
	return $cache[ $post_id ];
}

/**
 * @param int $words Token count.
 */
function length_from_words( int $words ): string {
	if ( $words <= 0 ) {
		return '';
	}
	if ( $words < 80 ) {
		return 'short';
	}
	if ( $words < 400 ) {
		return 'medium';
	}
	return 'long';
}

/**
 * @param int $post_id Public post or page.
 */
function length_from_post( int $post_id ): string {
	if ( $post_id <= 0 || ! post_is_public( $post_id ) ) {
		return '';
	}
	return length_from_words( post_word_count( $post_id ) );
}

/**
 * @return array<string, array{px: int, hits: int, ending: int}>
 */
function empty_lengths(): array {
	$out = array();
	foreach ( length_keys() as $key ) {
		$out[ $key ] = array(
			'px'     => 0,
			'hits'   => 0,
			'ending' => 0,
		);
	}
	return $out;
}

/**
 * @param mixed $saved Raw option.
 * @return array<string, array{px: int, hits: int, ending: int}>
 */
function sanitize_lengths( $saved ): array {
	$base = empty_lengths();
	if ( ! is_array( $saved ) ) {
		return $base;
	}
	foreach ( array_keys( $base ) as $key ) {
		if ( ! isset( $saved[ $key ] ) || ! is_array( $saved[ $key ] ) ) {
			continue;
		}
		$base[ $key ]['px']     = isset( $saved[ $key ]['px'] ) ? max( 0, (int) $saved[ $key ]['px'] ) : 0;
		$base[ $key ]['hits']   = isset( $saved[ $key ]['hits'] ) ? max( 0, (int) $saved[ $key ]['hits'] ) : 0;
		$base[ $key ]['ending'] = isset( $saved[ $key ]['ending'] ) ? max( 0, (int) $saved[ $key ]['ending'] ) : 0;
	}
	return $base;
}

/**
 * @param string $key short, medium, long.
 */
function length_label( string $key ): string {
	if ( 'short' === $key ) {
		return __( 'A postcard', 'scroll-meter' );
	}
	if ( 'medium' === $key ) {
		return __( 'An essay', 'scroll-meter' );
	}
	if ( 'long' === $key ) {
		return __( 'A novel', 'scroll-meter' );
	}
	return '';
}

/**
 * @param array{px: int, hits: int, ending: int} $item Bucket.
 */
function length_finish( array $item ): int {
	$hits = isset( $item['hits'] ) ? (int) $item['hits'] : 0;
	if ( $hits <= 0 ) {
		return 0;
	}
	$pct = (int) round( ( (int) $item['ending'] / $hits ) * 100 );
	if ( $pct < 0 ) {
		return 0;
	}
	if ( $pct > 100 ) {
		return 100;
	}
	return $pct;
}

/**
 * Average daily pixels over the last seven site-timezone days that actually moved.
 *
 * @param array<string, int> $daily Day => pixels.
 */
function week_pace( array $daily ): int {
	$sum = 0;
	$n   = 0;
	for ( $i = 0; $i < 7; $i++ ) {
		$key = wp_date( 'Y-m-d', time() - ( $i * DAY_IN_SECONDS ) );
		$px  = isset( $daily[ $key ] ) ? (int) $daily[ $key ] : 0;
		if ( $px <= 0 ) {
			continue;
		}
		$sum += $px;
		++$n;
	}
	if ( $n <= 0 ) {
		return 0;
	}
	return (int) round( $sum / $n );
}

/**
 * Days until the next landmark at this week's pace. Counts pixels, not people.
 *
 * @param array<string, mixed> $row State.
 * @return array{avg_px: int, days: int, key: string, label: string, remain: float}
 */
function landmark_forecast( array $row ): array {
	$meters = px_to_meters( isset( $row['total_px'] ) ? (float) $row['total_px'] : 0.0 );
	$next   = next_landmark( $meters );
	$daily  = isset( $row['daily'] ) && is_array( $row['daily'] ) ? $row['daily'] : array();
	$avg    = week_pace( $daily );
	$days   = 0;
	if ( $avg > 0 && $next['remain'] > 0.0 && '' !== $next['key'] ) {
		$days = (int) ceil( meters_to_px( (float) $next['remain'] ) / $avg );
		if ( $days < 1 ) {
			$days = 1;
		}
		if ( $days > 9999 ) {
			$days = 9999;
		}
	}
	return array(
		'avg_px' => $avg,
		'days'   => $days,
		'key'    => (string) $next['key'],
		'label'  => (string) $next['label'],
		'remain' => (float) $next['remain'],
	);
}

/**
 * @return array{total_px: int, hits: int, since: int, daily: array<string, int>, interest_sum: int, interest_n: int, depth: array<int, int>, hours: array<int, int>, viewports: array<string, array{px: int, hits: int}>, kinds: array<string, array{px: int, hits: int}>, weekdays: array<int, array{px: int, hits: int}>, skips: array<string, int>, authors: array<int, array{px: int, hits: int, name: string}>, lengths: array<string, array{px: int, hits: int, ending: int}>}
 */
function empty_state(): array {
	return array(
		'total_px'     => 0,
		'hits'         => 0,
		'since'        => time(),
		'daily'        => array(),
		'months'       => array(),
		'interest_sum' => 0,
		'interest_n'   => 0,
		'depth'        => empty_depth(),
		'hours'        => empty_hours(),
		'viewports'    => empty_viewports(),
		'kinds'        => empty_kinds(),
		'weekdays'     => empty_weekdays(),
		'skips'        => empty_skips(),
		'authors'      => array(),
		'lengths'      => empty_lengths(),
	);
}

/**
 * @return array{total_px: int, hits: int, since: int, daily: array<string, int>, interest_sum: int, interest_n: int, depth: array<int, int>, hours: array<int, int>, viewports: array<string, array{px: int, hits: int}>, kinds: array<string, array{px: int, hits: int}>, weekdays: array<int, array{px: int, hits: int}>, skips: array<string, int>, authors: array<int, array{px: int, hits: int, name: string}>, lengths: array<string, array{px: int, hits: int, ending: int}>}
 */
function state(): array {
	$saved = get_option( OPTION_STATE, array() );
	$base  = empty_state();
	if ( ! is_array( $saved ) ) {
		return $base;
	}
	$daily = array();
	if ( isset( $saved['daily'] ) && is_array( $saved['daily'] ) ) {
		foreach ( $saved['daily'] as $day => $px ) {
			if ( is_string( $day ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $day ) ) {
				$daily[ $day ] = max( 0, (int) $px );
			}
		}
	}
	$since = isset( $saved['since'] ) ? (int) $saved['since'] : 0;
	if ( $since <= 0 ) {
		$since = time();
	}
	$depth = empty_depth();
	if ( isset( $saved['depth'] ) ) {
		$depth = sanitize_depth_buckets( $saved['depth'] );
	}
	$hours = empty_hours();
	if ( isset( $saved['hours'] ) ) {
		$hours = sanitize_hours( $saved['hours'] );
	}
	$viewports = empty_viewports();
	if ( isset( $saved['viewports'] ) ) {
		$viewports = sanitize_viewports( $saved['viewports'] );
	}
	$kinds = empty_kinds();
	if ( isset( $saved['kinds'] ) ) {
		$kinds = sanitize_kinds( $saved['kinds'] );
	}
	$weekdays = empty_weekdays();
	if ( isset( $saved['weekdays'] ) ) {
		$weekdays = sanitize_weekdays( $saved['weekdays'] );
	}
	$skips = empty_skips();
	if ( isset( $saved['skips'] ) ) {
		$skips = sanitize_skips( $saved['skips'] );
	}
	$authors = array();
	if ( isset( $saved['authors'] ) ) {
		$authors = sanitize_authors( $saved['authors'] );
	}
	$lengths = empty_lengths();
	if ( isset( $saved['lengths'] ) ) {
		$lengths = sanitize_lengths( $saved['lengths'] );
	}
	$months = array();
	if ( isset( $saved['months'] ) ) {
		$months = sanitize_months( $saved['months'] );
	}

	return array(
		'total_px'     => isset( $saved['total_px'] ) ? max( 0, (int) $saved['total_px'] ) : 0,
		'hits'         => isset( $saved['hits'] ) ? max( 0, (int) $saved['hits'] ) : 0,
		'since'        => $since,
		'daily'        => $daily,
		'months'       => $months,
		'interest_sum' => isset( $saved['interest_sum'] ) ? max( 0, (int) $saved['interest_sum'] ) : 0,
		'interest_n'   => isset( $saved['interest_n'] ) ? max( 0, (int) $saved['interest_n'] ) : 0,
		'depth'        => $depth,
		'hours'        => $hours,
		'viewports'    => $viewports,
		'kinds'        => $kinds,
		'weekdays'     => $weekdays,
		'skips'        => $skips,
		'authors'      => $authors,
		'lengths'      => $lengths,
	);
}

/**
 * Site-wide Scroll Interest Index from the running average of beacons.
 *
 * @param array{interest_sum: int, interest_n: int} $row State.
 */
function site_interest( array $row ): int {
	$n = isset( $row['interest_n'] ) ? (int) $row['interest_n'] : 0;
	if ( $n <= 0 ) {
		return 0;
	}
	$sum = isset( $row['interest_sum'] ) ? (int) $row['interest_sum'] : 0;
	return (int) round( $sum / $n );
}

/**
 * HMAC of the request IP so rate limits can work without storing an address.
 */
function client_hash(): string {
	$ip = '';
	if ( isset( $_SERVER['REMOTE_ADDR'] ) && is_string( $_SERVER['REMOTE_ADDR'] ) ) {
		$ip = $_SERVER['REMOTE_ADDR'];
	}
	return substr( hash_hmac( 'sha256', $ip, wp_salt( 'nonce' ) ), 0, 16 );
}

/**
 * One beacon every few seconds, and a daily pixel budget per hashed client.
 *
 * @param int $px Incoming pixels already capped.
 */
function rate_allows( int $px ): bool {
	$key = 'scroll_meter_rl_' . client_hash();
	$row = get_transient( $key );
	if ( ! is_array( $row ) ) {
		$row = array(
			't'   => 0,
			'day' => '',
			'px'  => 0,
		);
	}
	$now  = time();
	$last = isset( $row['t'] ) ? (int) $row['t'] : 0;
	if ( $last > 0 && ( $now - $last ) < RATE_GAP ) {
		return false;
	}
	$today = wp_date( 'Y-m-d' );
	$day   = isset( $row['day'] ) && is_string( $row['day'] ) ? $row['day'] : '';
	$used  = isset( $row['px'] ) ? (int) $row['px'] : 0;
	if ( $day !== $today ) {
		$day  = $today;
		$used = 0;
	}
	if ( ( $used + $px ) > DAILY_PX_CAP ) {
		return false;
	}
	set_transient(
		$key,
		array(
			't'   => $now,
			'day' => $day,
			'px'  => $used + $px,
		),
		DAY_IN_SECONDS
	);
	return true;
}

/**
 * Drop rate-limit transients so tests start from a clean hashed client.
 */
function clear_rate(): void {
	delete_transient( 'scroll_meter_rl_' . client_hash() );
}

/**
 * Add pixels to the site total, today's bucket, and the post if it is public.
 *
 * @param int    $px       CSS pixels (already non-negative).
 * @param int    $post_id  Post ID or 0.
 * @param float  $depth    Max depth 0–1.
 * @param string $viewport phone, tablet, desktop, or empty.
 * @return array{total_px: int, hits: int, since: int, daily: array<string, int>, interest_sum: int, interest_n: int, depth: array<int, int>, hours: array<int, int>, viewports: array<string, array{px: int, hits: int}>, kinds: array<string, array{px: int, hits: int}>, weekdays: array<int, array{px: int, hits: int}>, skips: array<string, int>, authors: array<int, array{px: int, hits: int, name: string}>, lengths: array<string, array{px: int, hits: int, ending: int}>}
 */
function record( int $px, int $post_id, float $depth, string $viewport = '' ): array {
	$px               = max( 0, $px );
	$row              = state();
	$today            = wp_date( 'Y-m-d' );
	$daily            = $row['daily'];
	$current          = isset( $daily[ $today ] ) ? (int) $daily[ $today ] : 0;
	$daily[ $today ]  = $current + $px;
	$daily            = prune_daily( $daily );
	$month            = current_month();
	$months           = sanitize_months( isset( $row['months'] ) ? $row['months'] : array() );
	$months[ $month ] = ( isset( $months[ $month ] ) ? (int) $months[ $month ] : 0 ) + $px;
	$months           = prune_months( $months );

	$index          = interest_index( px_to_meters( (float) $px ), $depth );
	$hour           = current_hour();
	$hours          = $row['hours'];
	$hours[ $hour ] = ( isset( $hours[ $hour ] ) ? (int) $hours[ $hour ] : 0 ) + 1;
	$viewports      = sanitize_viewports( $row['viewports'] );
	$viewport       = sanitize_key( $viewport );
	if ( isset( $viewports[ $viewport ] ) ) {
		$viewports[ $viewport ]['px']   += $px;
		$viewports[ $viewport ]['hits'] += 1;
	}
	$kinds = sanitize_kinds( $row['kinds'] );
	$kind  = kind_from_post( $post_id );
	if ( isset( $kinds[ $kind ] ) ) {
		$kinds[ $kind ]['px']   += $px;
		$kinds[ $kind ]['hits'] += 1;
	}
	$weekdays = sanitize_weekdays( $row['weekdays'] );
	$weekday  = current_weekday();
	if ( isset( $weekdays[ $weekday ] ) ) {
		$weekdays[ $weekday ]['px']   += $px;
		$weekdays[ $weekday ]['hits'] += 1;
	}

	$row['total_px']     = $row['total_px'] + $px;
	$row['hits']         = $row['hits'] + 1;
	$row['daily']        = $daily;
	$row['months']       = $months;
	$row['interest_sum'] = $row['interest_sum'] + $index;
	$row['interest_n']   = $row['interest_n'] + 1;
	$row['depth']        = bump_depth( $row['depth'], $depth );
	$row['hours']        = sanitize_hours( $hours );
	$row['viewports']    = $viewports;
	$row['kinds']        = $kinds;
	$row['weekdays']     = $weekdays;
	$row['authors']      = bump_author( sanitize_authors( $row['authors'] ), $post_id, $px );
	$lengths             = sanitize_lengths( $row['lengths'] );
	$length              = length_from_post( $post_id );
	if ( isset( $lengths[ $length ] ) ) {
		$lengths[ $length ]['px']   += $px;
		$lengths[ $length ]['hits'] += 1;
		if ( $depth >= 0.98 ) {
			++$lengths[ $length ]['ending'];
		}
	}
	$row['lengths'] = $lengths;
	update_option( OPTION_STATE, $row, false );

	if ( $post_id > 0 && post_is_public( $post_id ) ) {
		$prev = (int) get_post_meta( $post_id, META_PX, true );
		update_post_meta( $post_id, META_PX, $prev + $px );
		$hits = (int) get_post_meta( $post_id, META_HITS, true );
		update_post_meta( $post_id, META_HITS, $hits + 1 );
		update_post_meta( $post_id, META_DEPTH, bump_depth( post_depth( $post_id ), $depth ) );
		clear_scrolled_cache();
	}

	return $row;
}

/**
 * @param array<string, int> $daily Day => pixels.
 * @return array<string, int>
 */
function prune_daily( array $daily ): array {
	$cutoff = wp_date( 'Y-m-d', time() - ( DAILY_KEEP * DAY_IN_SECONDS ) );
	foreach ( array_keys( $daily ) as $day ) {
		if ( $day < $cutoff ) {
			unset( $daily[ $day ] );
		}
	}
	ksort( $daily );
	return $daily;
}

/**
 * Drop the per-request scan of scrolled posts. record() and wipe() call this.
 */
function clear_scrolled_cache(): void {
	scrolled_query_posts( true );
	brief_posts( 1, true );
	desk_posts( 1, true );
	work_posts( 1, true );
}

/**
 * Drop word-count and heading maps. wipe() calls this so tests do not leak.
 */
function clear_content_cache(): void {
	post_word_count( 0, true );
	post_heading_map( 0, true );
}

/**
 * Warm meta, word counts, and heading maps for the shared scrolled scan.
 */
function prime_scrolled_cache(): void {
	$posts = scrolled_query_posts();
	$ids   = array();
	foreach ( $posts as $post ) {
		if ( $post instanceof \WP_Post ) {
			$ids[] = (int) $post->ID;
		}
	}
	if ( $ids ) {
		update_meta_cache( 'post', $ids );
	}
	foreach ( $ids as $id ) {
		post_heading_map( $id );
	}
}

/**
 * One WP_Query per request for recent scrolled posts. Boards slice this.
 *
 * @param bool $reset True to forget the cached posts.
 * @return list<\WP_Post>
 */
function scrolled_query_posts( bool $reset = false ): array {
	static $posts = null;
	if ( $reset ) {
		$posts = null;
		return array();
	}
	if ( is_array( $posts ) ) {
		return $posts;
	}
	$scan  = max( BOARD_SIZE, TOPIC_SCAN, STICK_SCAN, DENSE_SCAN, FUNNEL_SCAN, BRIEF_SCAN, DESK_SCAN );
	$query = new \WP_Query(
		array(
			'post_type'              => array( 'post', 'page' ),
			'post_status'            => 'publish',
			'meta_key'               => META_PX, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one shared lookup for the admin boards.
			'orderby'                => 'meta_value_num',
			'order'                  => 'DESC',
			'posts_per_page'         => $scan,
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		)
	);
	$posts = array();
	foreach ( $query->posts as $post ) {
		if ( $post instanceof \WP_Post ) {
			$posts[] = $post;
		}
	}
	return $posts;
}

/**
 * Only published posts and pages get a leaderboard row.
 *
 * @param int $post_id Post ID.
 */
function post_is_public( int $post_id ): bool {
	$post = get_post( $post_id );
	if ( ! $post instanceof \WP_Post ) {
		return false;
	}
	if ( ! in_array( $post->post_type, array( 'post', 'page' ), true ) ) {
		return false;
	}
	return 'publish' === $post->post_status;
}

/**
 * @return list<array{id: int, title: string, px: int, hits: int, depth: array<int, int>, url: string}>
 */
function leaderboard( int $limit = BOARD_SIZE ): array {
	$limit = max( 1, $limit );
	$rows  = array();
	foreach ( scrolled_query_posts() as $post ) {
		$px = (int) get_post_meta( $post->ID, META_PX, true );
		if ( $px <= 0 ) {
			continue;
		}
		$hits   = (int) get_post_meta( $post->ID, META_HITS, true );
		$rows[] = array(
			'id'    => (int) $post->ID,
			'title' => get_the_title( $post ),
			'px'    => $px,
			'hits'  => $hits,
			'depth' => post_depth( (int) $post->ID ),
			'url'   => (string) get_permalink( $post ),
		);
		if ( count( $rows ) >= $limit ) {
			break;
		}
	}
	return $rows;
}

/**
 * Posts people started but rarely finished. Hits ≥ 2 and ending rate under 50%.
 *
 * @return list<array{id: int, title: string, px: int, hits: int, depth: array<int, int>, url: string, ending: int}>
 */
function abandoned_posts( int $limit = 5 ): array {
	$out = array();
	foreach ( leaderboard( 40 ) as $item ) {
		$hits = (int) $item['hits'];
		if ( $hits < 2 ) {
			continue;
		}
		$rate = depth_rate( $item['depth'], $hits, 100 );
		if ( $rate >= 50 ) {
			continue;
		}
		$item['ending'] = $rate;
		$out[]          = $item;
	}
	usort(
		$out,
		static function ( $a, $b ) {
			if ( (int) $a['ending'] !== (int) $b['ending'] ) {
				return (int) $a['ending'] <=> (int) $b['ending'];
			}
			return (int) $b['hits'] <=> (int) $a['hits'];
		}
	);
	return array_slice( $out, 0, $limit );
}

/**
 * Posts people actually finished. Hits ≥ 2 and ending rate at least 50%.
 *
 * @return list<array{id: int, title: string, px: int, hits: int, depth: array<int, int>, url: string, ending: int}>
 */
function finishers_posts( int $limit = 5 ): array {
	$out = array();
	foreach ( leaderboard( 40 ) as $item ) {
		$hits = (int) $item['hits'];
		if ( $hits < 2 ) {
			continue;
		}
		$rate = depth_rate( $item['depth'], $hits, 100 );
		if ( $rate < 50 ) {
			continue;
		}
		$item['ending'] = $rate;
		$out[]          = $item;
	}
	usort(
		$out,
		static function ( $a, $b ) {
			if ( (int) $a['ending'] !== (int) $b['ending'] ) {
				return (int) $b['ending'] <=> (int) $a['ending'];
			}
			return (int) $b['hits'] <=> (int) $a['hits'];
		}
	);
	return array_slice( $out, 0, $limit );
}

/**
 * Wipe plugin data. Used by uninstall and tests.
 */
function wipe(): void {
	delete_option( OPTION_STATE );
	delete_option( OPTION_SETTINGS );
	delete_option( OPTION_RIDE );
	delete_metadata( 'post', 0, META_PX, '', true );
	delete_metadata( 'post', 0, META_HITS, '', true );
	delete_metadata( 'post', 0, META_DEPTH, '', true );
	delete_metadata( 'post', 0, META_LAB, '', true );
	delete_metadata( 'post', 0, META_NOTES, '', true );
	delete_metadata( 'post', 0, META_NEXT, '', true );
	clear_rate();
	clear_scrolled_cache();
	clear_content_cache();
}
