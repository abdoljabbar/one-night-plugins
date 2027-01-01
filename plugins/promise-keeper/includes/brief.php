<?php
/**
 * Private editorial huddle. Titles only — never the sentence.
 *
 * @package OneNight\PromiseKeeper
 */

namespace OneNight\PromiseKeeper;

defined( 'ABSPATH' ) || exit;

/**
 * Query-string URL that the built-in server can always serve.
 */
function brief_plain_url(): string {
	return home_url( '/index.php?pk_brief=1' );
}

/**
 * @param mixed $vars Public query vars.
 * @return mixed
 */
function brief_query_vars( $vars ) {
	if ( ! is_array( $vars ) ) {
		return $vars;
	}
	$vars[] = 'pk_brief';
	return $vars;
}

/**
 * True on the private huddle request.
 */
function brief_is_request(): bool {
	if ( is_admin() ) {
		return false;
	}
	$raw = get_query_var( 'pk_brief' );
	if ( '' === $raw || false === $raw ) {
		$raw = isset( $_GET['pk_brief'] ) ? wp_unslash( (string) $_GET['pk_brief'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- private page flag, capability checked later.
	}
	return ( '1' === (string) $raw || 1 === (int) $raw );
}

/**
 * Ordered unique picks. Caps at BRIEF_MAX.
 *
 * @param mixed $value Raw REST value.
 * @return list<array{post_id: int, hash: string}>
 */
function sanitize_brief_picks( $value ): array {
	if ( is_string( $value ) ) {
		$decoded = json_decode( $value, true );
		if ( is_array( $decoded ) ) {
			$value = $decoded;
		}
	}
	if ( ! is_array( $value ) ) {
		return array();
	}
	$out  = array();
	$seen = array();
	foreach ( $value as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$post = 0;
		if ( isset( $row['post_id'] ) ) {
			$post = absint( $row['post_id'] );
		} elseif ( isset( $row['post'] ) ) {
			$post = absint( $row['post'] );
		} elseif ( isset( $row['id'] ) ) {
			$post = absint( $row['id'] );
		}
		$hash = isset( $row['hash'] ) ? sanitize_text_field( (string) $row['hash'] ) : '';
		if ( $post <= 0 || '' === $hash ) {
			continue;
		}
		$key = $post . ':' . $hash;
		if ( isset( $seen[ $key ] ) ) {
			continue;
		}
		$seen[ $key ] = true;
		$out[]        = array(
			'post_id' => $post,
			'hash'    => $hash,
		);
		if ( count( $out ) >= BRIEF_MAX ) {
			break;
		}
	}
	return $out;
}

/**
 * Title-only card for an open promise. Never the sentence.
 *
 * @param array<string, mixed> $row Index row.
 * @return array{id: int, hash: string, title: string, age: string, who: string, who_id: int, edit: string, when: int}|null
 */
function brief_card( array $row ) {
	$post_id = isset( $row['post_id'] ) ? (int) $row['post_id'] : 0;
	$hash    = isset( $row['hash'] ) ? sanitize_text_field( (string) $row['hash'] ) : '';
	if ( $post_id <= 0 || '' === $hash || ! current_user_can( 'edit_post', $post_id ) ) {
		return null;
	}
	if ( 'open' !== board_lane_of( $row ) ) {
		return null;
	}
	$who  = row_who( $row );
	$name = who_name( $who );
	if ( '' === $name ) {
		$name = __( 'Unassigned', 'promise-keeper' );
	}
	$title = isset( $row['title'] ) ? (string) $row['title'] : get_the_title( $post_id );
	$edit  = get_edit_post_link( $post_id, 'raw' );
	$when  = isset( $row['when'] ) ? (int) $row['when'] : 0;
	return array(
		'id'     => $post_id,
		'hash'   => $hash,
		'title'  => $title,
		'age'    => age_line( $when ),
		'who'    => $name,
		'who_id' => $who,
		'edit'   => is_string( $edit ) ? $edit : '',
		'when'   => $when,
	);
}

/**
 * Open promises the current editor can still keep, oldest first.
 *
 * @param int $limit Slice for the on-screen pool. 0 means every open card.
 * @return list<array{id: int, hash: string, title: string, age: string, who: string, who_id: int, edit: string}>|\WP_Error
 */
function brief_cards( int $limit = 0 ) {
	if ( ! can_view() ) {
		return new \WP_Error( 'promise_keeper_cap', __( 'You cannot see those promises.', 'promise-keeper' ), array( 'status' => 403 ) );
	}
	$pack = array();
	foreach ( index_rows() as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$card = brief_card( $row );
		if ( null === $card ) {
			continue;
		}
		$pack[] = $card;
	}
	usort(
		$pack,
		static function ( $a, $b ) {
			$aw = (int) $a['when'];
			$bw = (int) $b['when'];
			if ( $aw === $bw ) {
				return ( (int) $a['id'] ) <=> ( (int) $b['id'] );
			}
			return $aw <=> $bw;
		}
	);
	if ( $limit > 0 ) {
		$pack = array_slice( $pack, 0, $limit );
	}
	$out = array();
	foreach ( $pack as $card ) {
		unset( $card['when'] );
		$out[] = $card;
	}
	return $out;
}

/**
 * Oldest open titles for the People-tab pool.
 *
 * @return list<array{id: int, hash: string, title: string, age: string, who: string, who_id: int, edit: string}>|\WP_Error
 */
function brief_pool() {
	return brief_cards( BRIEF_POOL );
}

/**
 * Map every open card by post:hash, not only the on-screen slice.
 *
 * @return array<string, array{id: int, hash: string, title: string, age: string, who: string, who_id: int, edit: string}>|\WP_Error
 */
function brief_open_map() {
	$pool = brief_cards( 0 );
	if ( is_wp_error( $pool ) ) {
		return $pool;
	}
	$map = array();
	foreach ( $pool as $card ) {
		$map[ (int) $card['id'] . ':' . (string) $card['hash'] ] = $card;
	}
	return $map;
}

/**
 * @return array{run: list<array{post_id: int, hash: string, title: string}>, prev: list<array{post_id: int, hash: string, title: string}>}
 */
function brief_saved(): array {
	$empty = array(
		'run'  => array(),
		'prev' => array(),
	);
	if ( ! can_view() ) {
		return $empty;
	}
	$saved = get_user_meta( get_current_user_id(), META_BRIEF, true );
	if ( ! is_array( $saved ) ) {
		return $empty;
	}
	$run  = isset( $saved['run'] ) ? sanitize_brief_picks( $saved['run'] ) : array();
	$prev = isset( $saved['prev'] ) ? sanitize_brief_picks( $saved['prev'] ) : array();
	return array(
		'run'  => brief_named_picks( $run ),
		'prev' => brief_named_picks( $prev ),
	);
}

/**
 * @param list<array{post_id: int, hash: string}> $picks Picks.
 * @return list<array{post_id: int, hash: string, title: string}>
 */
function brief_named_picks( array $picks ): array {
	$out = array();
	foreach ( $picks as $pick ) {
		$title = get_the_title( (int) $pick['post_id'] );
		$out[] = array(
			'post_id' => (int) $pick['post_id'],
			'hash'    => (string) $pick['hash'],
			'title'   => is_string( $title ) ? $title : '',
		);
	}
	return $out;
}

/**
 * Resolve ordered picks against the open pool.
 *
 * @param list<array{post_id: int, hash: string}> $picks Picks.
 * @return list<array{id: int, hash: string, title: string, age: string, who: string, who_id: int, edit: string}>|\WP_Error
 */
function brief_resolve( array $picks ) {
	$map = brief_open_map();
	if ( is_wp_error( $map ) ) {
		return $map;
	}
	$out = array();
	foreach ( $picks as $pick ) {
		$key = (int) $pick['post_id'] . ':' . (string) $pick['hash'];
		if ( ! isset( $map[ $key ] ) ) {
			return new \WP_Error( 'promise_keeper_brief', __( 'That promise is not on the huddle list.', 'promise-keeper' ), array( 'status' => 400 ) );
		}
		$out[] = $map[ $key ];
	}
	return $out;
}

/**
 * Speaking list as plain text. Titles only.
 *
 * @param list<array{id: int, hash: string, title: string, age: string, who: string}> $items Cards.
 */
function brief_copy( array $items ): string {
	$lines = array();
	$n     = 1;
	foreach ( $items as $item ) {
		$lines[] = sprintf(
			/* translators: 1: order, 2: post title, 3: age line, 4: assignee */
			__( '%1$s. %2$s · %3$s · %4$s', 'promise-keeper' ),
			number_format_i18n( $n ),
			(string) $item['title'],
			(string) $item['age'],
			(string) $item['who']
		);
		++$n;
	}
	return implode( "\n", $lines );
}

/**
 * @param list<array{id?: int, title?: string}> $items Cards.
 */
function brief_story( array $items ): string {
	$n = count( $items );
	if ( $n < 1 ) {
		return __( 'No huddle yet. Pick open titles, preview the speaking order, then save it.', 'promise-keeper' );
	}
	return sprintf(
		/* translators: %s: number of promises on the huddle */
		_n( '%s open promise on today’s huddle.', '%s open promises on today’s huddle.', $n, 'promise-keeper' ),
		number_format_i18n( $n )
	);
}

/**
 * Public REST/admin payload. Never the sentence.
 *
 * @return array{pool: list<array{id: int, hash: string, title: string, age: string, who: string, who_id: int, edit: string}>, run: list<array{id: int, hash: string, title: string, age: string, who: string, who_id: int, edit: string}>, copy: string, story: string, url: string, undo: bool}|\WP_Error
 */
function brief_payload() {
	if ( ! can_view() ) {
		return new \WP_Error( 'promise_keeper_cap', __( 'You cannot see those promises.', 'promise-keeper' ), array( 'status' => 403 ) );
	}
	$pool = brief_pool();
	if ( is_wp_error( $pool ) ) {
		return $pool;
	}
	$saved = brief_saved();
	$picks = array();
	foreach ( $saved['run'] as $row ) {
		$picks[] = array(
			'post_id' => (int) $row['post_id'],
			'hash'    => (string) $row['hash'],
		);
	}
	$run = array();
	if ( $picks ) {
		$resolved = brief_resolve( $picks );
		if ( ! is_wp_error( $resolved ) ) {
			$run = $resolved;
		}
	}
	return array(
		'pool'  => $pool,
		'run'   => $run,
		'copy'  => brief_copy( $run ),
		'story' => brief_story( $run ),
		'url'   => brief_plain_url(),
		'undo'  => is_array( get_user_meta( get_current_user_id(), META_BRIEF, true ) ),
	);
}

/**
 * Dry-run a speaking order. Nothing is written.
 *
 * @param list<array{post_id: int, hash: string}> $picks Ordered picks.
 * @return array{copy: string, story: string, note: string, n: int, run: list<array{id: int, hash: string, title: string, age: string, who: string, who_id: int, edit: string}>}|\WP_Error
 */
function brief_preview( array $picks ) {
	if ( ! can_view() ) {
		return new \WP_Error( 'promise_keeper_cap', __( 'You cannot see those promises.', 'promise-keeper' ), array( 'status' => 403 ) );
	}
	$picks = sanitize_brief_picks( $picks );
	if ( ! $picks ) {
		return new \WP_Error( 'promise_keeper_brief', __( 'Pick at least one open promise.', 'promise-keeper' ), array( 'status' => 400 ) );
	}
	$run = brief_resolve( $picks );
	if ( is_wp_error( $run ) ) {
		return $run;
	}
	$copy = brief_copy( $run );
	return array(
		'copy'  => $copy,
		'story' => brief_story( $run ),
		'n'     => count( $run ),
		'run'   => $run,
		'note'  => sprintf(
			/* translators: %s: number of promises */
			__( 'Preview: would call %s promise(s) in that order.', 'promise-keeper' ),
			number_format_i18n( count( $run ) )
		),
	);
}

/**
 * Save the huddle. Undo pointer lives in user meta.
 *
 * @param list<array{post_id: int, hash: string}> $picks Ordered picks.
 * @return array{copy: string, story: string, note: string, n: int, run: list<array{id: int, hash: string, title: string, age: string, who: string, who_id: int, edit: string}>, undo: bool}|\WP_Error
 */
function brief_keep( array $picks ) {
	$prep = brief_preview( $picks );
	if ( is_wp_error( $prep ) ) {
		return $prep;
	}
	$saved = brief_saved();
	$prev  = array();
	foreach ( $saved['run'] as $row ) {
		$prev[] = array(
			'post_id' => (int) $row['post_id'],
			'hash'    => (string) $row['hash'],
		);
	}
	$next = array();
	foreach ( $prep['run'] as $card ) {
		$next[] = array(
			'post_id' => (int) $card['id'],
			'hash'    => (string) $card['hash'],
			'title'   => (string) $card['title'],
		);
	}
	update_user_meta(
		get_current_user_id(),
		META_BRIEF,
		array(
			'run'  => $next,
			'prev' => $prev,
		)
	);
	return array(
		'copy'  => (string) $prep['copy'],
		'story' => (string) $prep['story'],
		'n'     => (int) $prep['n'],
		'run'   => $prep['run'],
		'undo'  => true,
		'note'  => sprintf(
			/* translators: %s: number of promises */
			__( 'Saved a huddle of %s promise(s).', 'promise-keeper' ),
			number_format_i18n( (int) $prep['n'] )
		),
	);
}

/**
 * Restore the previous huddle for this user.
 *
 * @return array{copy: string, story: string, note: string, n: int, run: list<array{id: int, hash: string, title: string, age: string, who: string, who_id: int, edit: string}>, undo: bool}|\WP_Error
 */
function brief_undo() {
	if ( ! can_view() ) {
		return new \WP_Error( 'promise_keeper_cap', __( 'You cannot see those promises.', 'promise-keeper' ), array( 'status' => 403 ) );
	}
	$uid   = get_current_user_id();
	$saved = get_user_meta( $uid, META_BRIEF, true );
	if ( ! is_array( $saved ) || ! array_key_exists( 'prev', $saved ) ) {
		return new \WP_Error( 'promise_keeper_brief', __( 'No huddle to undo.', 'promise-keeper' ), array( 'status' => 400 ) );
	}
	$prev = sanitize_brief_picks( $saved['prev'] );
	if ( ! $prev ) {
		delete_user_meta( $uid, META_BRIEF );
		return array(
			'copy'  => '',
			'story' => brief_story( array() ),
			'n'     => 0,
			'run'   => array(),
			'undo'  => false,
			'note'  => __( 'Cleared today’s huddle.', 'promise-keeper' ),
		);
	}
	$run = brief_resolve( $prev );
	if ( is_wp_error( $run ) ) {
		$run = array();
	}
	$named = array();
	foreach ( $prev as $pick ) {
		$named[] = array(
			'post_id' => (int) $pick['post_id'],
			'hash'    => (string) $pick['hash'],
			'title'   => get_the_title( (int) $pick['post_id'] ),
		);
	}
	update_user_meta(
		$uid,
		META_BRIEF,
		array(
			'run'  => $named,
			'prev' => array(),
		)
	);
	return array(
		'copy'  => brief_copy( $run ),
		'story' => brief_story( $run ),
		'n'     => count( $run ),
		'run'   => $run,
		'undo'  => false,
		'note'  => __( 'Restored the previous huddle.', 'promise-keeper' ),
	);
}

/**
 * Standalone private document. Escapes every text node.
 */
function brief_document(): string {
	$payload = brief_payload();
	if ( is_wp_error( $payload ) ) {
		$payload = array(
			'run'   => array(),
			'story' => '',
			'copy'  => '',
		);
	}
	$items = isset( $payload['run'] ) ? $payload['run'] : array();
	$home  = home_url( '/' );
	$lang  = get_bloginfo( 'language' );
	$dir   = is_rtl() ? 'rtl' : 'ltr';
	$title = __( 'Today’s huddle', 'promise-keeper' );
	wp_enqueue_style(
		'promise-keeper-brief',
		plugins_url( 'assets/brief.css', PLUGIN_FILE ),
		array(),
		VERSION
	);
	ob_start();
	wp_print_styles( array( 'promise-keeper-brief' ) );
	$css   = (string) ob_get_clean();
	$html  = '<!DOCTYPE html><html lang="' . esc_attr( $lang ) . '" dir="' . esc_attr( $dir ) . '"><head>';
	$html .= '<meta charset="' . esc_attr( get_bloginfo( 'charset' ) ) . '">';
	$html .= '<meta name="viewport" content="width=device-width, initial-scale=1">';
	$html .= '<title>' . esc_html( $title ) . '</title>';
	$html .= $css;
	$html .= '</head><body class="pk-brief-body">';
	$html .= '<main id="pk-brief-page" class="pk-brief-page">';
	$html .= '<p class="pk-brief-kicker">' . esc_html__( 'Editorial huddle', 'promise-keeper' ) . '</p>';
	$html .= '<h1>' . esc_html( $title ) . '</h1>';
	$html .= '<p class="pk-brief-story" id="pk-brief-story">' . esc_html( (string) $payload['story'] ) . '</p>';
	$html .= '<p class="pk-brief-count" id="pk-brief-count">' . esc_html( number_format_i18n( count( $items ) ) ) . '</p>';
	if ( ! $items ) {
		$html .= '<p class="pk-brief-empty">' . esc_html__( 'The huddle is empty. Save a speaking order from Promises.', 'promise-keeper' ) . '</p>';
	} else {
		$html .= '<ol id="pk-brief-list" class="pk-brief-list">';
		$n     = 1;
		foreach ( $items as $item ) {
			$html .= '<li class="pk-brief-card" data-pk-brief-id="' . esc_attr( (string) $item['id'] ) . '">';
			$html .= '<p class="pk-brief-mark">' . esc_html( number_format_i18n( $n ) ) . '</p>';
			$html .= '<p class="pk-brief-title">' . esc_html( (string) $item['title'] ) . '</p>';
			$html .= '<p class="pk-brief-who">' . esc_html( (string) $item['who'] ) . '</p>';
			$html .= '<p class="pk-brief-age">' . esc_html( (string) $item['age'] ) . '</p>';
			$html .= '</li>';
			++$n;
		}
		$html .= '</ol>';
	}
	$html .= '<p class="pk-brief-home"><a href="' . esc_url( $home ) . '">' . esc_html__( 'Back to the site', 'promise-keeper' ) . '</a></p>';
	$html .= '</main></body></html>';
	return $html;
}

/**
 * Serve the huddle instead of a theme template. Editors only.
 */
function maybe_render_brief(): void {
	if ( ! brief_is_request() ) {
		return;
	}
	if ( ! can_view() ) {
		auth_redirect();
	}
	status_header( 200 );
	nocache_headers();
	header( 'Content-Type: text/html; charset=' . get_bloginfo( 'charset' ) );
	echo brief_document(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- brief_document() escapes every text node.
	exit;
}
