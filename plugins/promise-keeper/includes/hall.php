<?php
/**
 * Public hall of kept promises. Titles only — never the sentence.
 *
 * @package OneNight\PromiseKeeper
 */

namespace OneNight\PromiseKeeper;

defined( 'ABSPATH' ) || exit;

/**
 * Pretty path when permalinks are on; query-string always works on php -S.
 */
function hall_url(): string {
	$plain  = home_url( '/index.php?pk_hall=1' );
	$pretty = (string) get_option( 'permalink_structure' );
	if ( '' === $pretty ) {
		return $plain;
	}
	return home_url( '/kept-promises/' );
}

/**
 * Query-string URL that the built-in server can always serve.
 */
function hall_plain_url(): string {
	return home_url( '/index.php?pk_hall=1' );
}

/**
 * @param mixed $vars Public query vars.
 * @return mixed
 */
function hall_query_vars( $vars ) {
	if ( ! is_array( $vars ) ) {
		return $vars;
	}
	$vars[] = 'pk_hall';
	return $vars;
}

/**
 * Pretty permalink for the hall. Query-string still works without a flush.
 */
function register_hall_rewrite(): void {
	add_rewrite_rule( '^kept-promises/?$', 'index.php?pk_hall=1', 'top' );
}

/**
 * Flush pretty rules on activate.
 */
function activate(): void {
	register_hall_rewrite();
	flush_rewrite_rules( false );
}

/**
 * True on the public hall request.
 */
function hall_is_request(): bool {
	if ( is_admin() ) {
		return false;
	}
	$raw = get_query_var( 'pk_hall' );
	if ( '' === $raw || false === $raw ) {
		$raw = isset( $_GET['pk_hall'] ) ? wp_unslash( (string) $_GET['pk_hall'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public read-only page flag.
	}
	return ( '1' === (string) $raw || 1 === (int) $raw );
}

/**
 * Published posts that already kept at least one promise. Newest keep first.
 *
 * @return list<array{id: int, title: string, url: string, when: int, day: string}>
 */
function hall_items(): array {
	$out  = array();
	$seen = array();
	foreach ( promises_by_status( 'kept', HALL_SCAN ) as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$id = isset( $row['post_id'] ) ? (int) $row['post_id'] : 0;
		if ( $id <= 0 || isset( $seen[ $id ] ) ) {
			continue;
		}
		$post = get_post( $id );
		if ( ! $post instanceof \WP_Post || 'publish' !== $post->post_status ) {
			continue;
		}
		if ( ! in_array( $post->post_type, array( 'post', 'page' ), true ) ) {
			continue;
		}
		$link = get_permalink( $post );
		$when = isset( $row['acted'] ) ? (int) $row['acted'] : 0;
		if ( $when <= 0 && isset( $row['when'] ) ) {
			$when = (int) $row['when'];
		}
		$seen[ $id ] = true;
		$out[]       = array(
			'id'    => $id,
			'title' => get_the_title( $post ),
			'url'   => is_string( $link ) ? $link : '',
			'when'  => $when,
			'day'   => $when > 0 ? (string) wp_date( 'Y-m-d', $when ) : '',
		);
		if ( count( $out ) >= HALL_LIST ) {
			break;
		}
	}
	return $out;
}

/**
 * One-line joke about the public pile. Never quotes a sentence.
 *
 * @param list<array{id: int, title: string, url: string, when: int, day: string}> $items Hall cards.
 */
function hall_story( array $items ): string {
	$n = count( $items );
	if ( 0 === $n ) {
		return __( 'Nothing kept in public yet. Keep one, then this hall lights up.', 'promise-keeper' );
	}
	return sprintf(
		/* translators: %s: how many posts kept a promise */
		_n( '%s post kept a promise in public.', '%s posts kept a promise in public.', $n, 'promise-keeper' ),
		number_format_i18n( $n )
	);
}

/**
 * Public payload. Titles only.
 *
 * @return array{items: list<array{id: int, title: string, url: string, when: int, day: string}>, story: string, url: string}
 */
function hall_payload(): array {
	$items = hall_items();
	return array(
		'items' => $items,
		'story' => hall_story( $items ),
		'url'   => hall_url(),
	);
}

/**
 * Standalone public document. Escapes every text node.
 */
function hall_document(): string {
	$payload = hall_payload();
	$items   = $payload['items'];
	$home    = home_url( '/' );
	$lang    = get_bloginfo( 'language' );
	$dir     = is_rtl() ? 'rtl' : 'ltr';
	$title   = __( 'Promises we kept', 'promise-keeper' );
	wp_enqueue_style(
		'promise-keeper-hall',
		plugins_url( 'assets/hall.css', PLUGIN_FILE ),
		array(),
		VERSION
	);
	ob_start();
	wp_print_styles( array( 'promise-keeper-hall' ) );
	$css   = (string) ob_get_clean();
	$html  = '<!DOCTYPE html><html lang="' . esc_attr( $lang ) . '" dir="' . esc_attr( $dir ) . '"><head>';
	$html .= '<meta charset="' . esc_attr( get_bloginfo( 'charset' ) ) . '">';
	$html .= '<meta name="viewport" content="width=device-width, initial-scale=1">';
	$html .= '<title>' . esc_html( $title ) . '</title>';
	$html .= $css;
	$html .= '</head><body class="pk-hall-body">';
	$html .= '<main id="pk-hall-page" class="pk-hall-page">';
	$html .= '<p class="pk-hall-kicker">' . esc_html__( 'Public hall', 'promise-keeper' ) . '</p>';
	$html .= '<h1>' . esc_html( $title ) . '</h1>';
	$html .= '<p class="pk-hall-story" id="pk-hall-story">' . esc_html( $payload['story'] ) . '</p>';
	$html .= '<p class="pk-hall-count" id="pk-hall-count">' . esc_html( number_format_i18n( count( $items ) ) ) . '</p>';
	if ( ! $items ) {
		$html .= '<p class="pk-hall-empty">' . esc_html__( 'The hall is waiting for a keep.', 'promise-keeper' ) . '</p>';
	} else {
		$html .= '<ul id="pk-hall-list" class="pk-hall-list">';
		foreach ( $items as $item ) {
			$when = '';
			if ( $item['when'] > 0 ) {
				$when = (string) wp_date( (string) get_option( 'date_format' ), $item['when'] );
			}
			$html .= '<li class="pk-hall-card" data-pk-hall-id="' . esc_attr( (string) $item['id'] ) . '">';
			$html .= '<p class="pk-hall-mark">' . esc_html__( 'Kept', 'promise-keeper' ) . '</p>';
			$html .= '<a href="' . esc_url( $item['url'] ) . '">' . esc_html( $item['title'] ) . '</a>';
			if ( '' !== $when ) {
				$html .= '<p class="pk-hall-day">' . esc_html( $when ) . '</p>';
			}
			$html .= '</li>';
		}
		$html .= '</ul>';
	}
	$html .= '<p class="pk-hall-home"><a href="' . esc_url( $home ) . '">' . esc_html__( 'Back to the site', 'promise-keeper' ) . '</a></p>';
	$html .= '</main></body></html>';
	return $html;
}

/**
 * Serve the hall instead of a theme template.
 */
function maybe_render_hall(): void {
	if ( ! hall_is_request() ) {
		return;
	}
	status_header( 200 );
	nocache_headers();
	header( 'Content-Type: text/html; charset=' . get_bloginfo( 'charset' ) );
	echo hall_document(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hall_document() escapes every text node.
	exit;
}
