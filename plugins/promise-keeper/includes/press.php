<?php
/**
 * Private morning edition. Titles only — never the sentence.
 *
 * @package OneNight\PromiseKeeper
 */

namespace OneNight\PromiseKeeper;

defined( 'ABSPATH' ) || exit;

/**
 * Query-string URL that the built-in server can always serve.
 */
function press_plain_url(): string {
	return home_url( '/index.php?pk_press=1' );
}

/**
 * @param mixed $vars Public query vars.
 * @return mixed
 */
function press_query_vars( $vars ) {
	if ( ! is_array( $vars ) ) {
		return $vars;
	}
	$vars[] = 'pk_press';
	return $vars;
}

/**
 * True on the private morning-edition request.
 */
function press_is_request(): bool {
	if ( is_admin() ) {
		return false;
	}
	$raw = get_query_var( 'pk_press' );
	if ( '' === $raw || false === $raw ) {
		$raw = isset( $_GET['pk_press'] ) ? wp_unslash( (string) $_GET['pk_press'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- private page flag, capability checked later.
	}
	return ( '1' === (string) $raw || 1 === (int) $raw );
}

/**
 * One lead pick. Empty when the payload is junk.
 *
 * @param mixed $value Raw REST value.
 * @return array{post_id: int, hash: string}
 */
function sanitize_press_lead( $value ): array {
	if ( is_string( $value ) ) {
		$decoded = json_decode( $value, true );
		if ( is_array( $decoded ) ) {
			$value = $decoded;
		}
	}
	if ( ! is_array( $value ) ) {
		return array(
			'post_id' => 0,
			'hash'    => '',
		);
	}
	$post = 0;
	if ( isset( $value['post_id'] ) ) {
		$post = absint( $value['post_id'] );
	} elseif ( isset( $value['post'] ) ) {
		$post = absint( $value['post'] );
	} elseif ( isset( $value['id'] ) ) {
		$post = absint( $value['id'] );
	}
	$hash = isset( $value['hash'] ) ? sanitize_text_field( (string) $value['hash'] ) : '';
	if ( $post <= 0 || '' === $hash ) {
		return array(
			'post_id' => 0,
			'hash'    => '',
		);
	}
	return array(
		'post_id' => $post,
		'hash'    => $hash,
	);
}

/**
 * Newest kept titles for the late-city strip. Never the sentence.
 *
 * @return list<array{id: int, title: string, day: string}>
 */
function press_kept(): array {
	$out = array();
	foreach ( hall_items() as $item ) {
		$out[] = array(
			'id'    => (int) $item['id'],
			'title' => (string) $item['title'],
			'day'   => (string) $item['day'],
		);
		if ( count( $out ) >= PRESS_KEPT ) {
			break;
		}
	}
	return $out;
}

/**
 * Columns under the lead. Oldest remaining opens.
 *
 * @param list<array{id: int, hash: string, title: string, age: string, who: string, who_id: int, edit: string}> $opens Open cards.
 * @param int                                                                                                     $lead_id Lead post.
 * @return list<array{id: int, hash: string, title: string, age: string, who: string, who_id: int, edit: string}>
 */
function press_columns( array $opens, int $lead_id ): array {
	$out = array();
	foreach ( $opens as $card ) {
		if ( (int) $card['id'] === $lead_id ) {
			continue;
		}
		$out[] = $card;
		if ( count( $out ) >= PRESS_COLS ) {
			break;
		}
	}
	return $out;
}

/**
 * Resolve a lead against every open card, not only the on-screen pool.
 *
 * @param array{post_id: int, hash: string} $lead Lead pick.
 * @return array{id: int, hash: string, title: string, age: string, who: string, who_id: int, edit: string}|\WP_Error
 */
function press_resolve( array $lead ) {
	if ( $lead['post_id'] <= 0 || '' === $lead['hash'] ) {
		return new \WP_Error( 'promise_keeper_press', __( 'Pick a front-page title first.', 'promise-keeper' ), array( 'status' => 400 ) );
	}
	$map = brief_open_map();
	if ( is_wp_error( $map ) ) {
		return $map;
	}
	$key = (int) $lead['post_id'] . ':' . (string) $lead['hash'];
	if ( ! isset( $map[ $key ] ) ) {
		return new \WP_Error( 'promise_keeper_press', __( 'That promise is not on the morning edition.', 'promise-keeper' ), array( 'status' => 400 ) );
	}
	return $map[ $key ];
}

/**
 * @return array{lead: array{post_id: int, hash: string, title: string}, prev: array{post_id: int, hash: string, title: string}}
 */
function press_saved(): array {
	$empty = array(
		'lead' => array(
			'post_id' => 0,
			'hash'    => '',
			'title'   => '',
		),
		'prev' => array(
			'post_id' => 0,
			'hash'    => '',
			'title'   => '',
		),
	);
	if ( ! can_view() ) {
		return $empty;
	}
	$saved = get_user_meta( get_current_user_id(), META_PRESS, true );
	if ( ! is_array( $saved ) ) {
		return $empty;
	}
	$lead = sanitize_press_lead( isset( $saved['lead'] ) ? $saved['lead'] : array() );
	$prev = sanitize_press_lead( isset( $saved['prev'] ) ? $saved['prev'] : array() );
	return array(
		'lead' => array(
			'post_id' => $lead['post_id'],
			'hash'    => $lead['hash'],
			'title'   => isset( $saved['lead']['title'] ) ? sanitize_text_field( (string) $saved['lead']['title'] ) : '',
		),
		'prev' => array(
			'post_id' => $prev['post_id'],
			'hash'    => $prev['hash'],
			'title'   => isset( $saved['prev']['title'] ) ? sanitize_text_field( (string) $saved['prev']['title'] ) : '',
		),
	);
}

/**
 * Newspaper copy. Titles only.
 *
 * @param array{id: int, title: string, age: string, who: string}                                                 $lead Lead card.
 * @param list<array{id: int, title: string, age: string, who: string}>                                           $cols Columns.
 * @param list<array{id: int, title: string, day: string}>                                                        $kept Late city.
 */
function press_copy( array $lead, array $cols, array $kept ): string {
	$date  = (string) wp_date( get_option( 'date_format' ) );
	$lines = array(
		sprintf(
			/* translators: 1: site name, 2: date */
			__( '%1$s morning edition · %2$s', 'promise-keeper' ),
			get_bloginfo( 'name' ),
			$date
		),
		sprintf(
			/* translators: 1: post title, 2: age, 3: assignee */
			__( 'Lead: %1$s · %2$s · %3$s', 'promise-keeper' ),
			(string) $lead['title'],
			(string) $lead['age'],
			(string) $lead['who']
		),
	);
	foreach ( $cols as $card ) {
		$lines[] = sprintf(
			/* translators: 1: post title, 2: age */
			__( 'Also open: %1$s · %2$s', 'promise-keeper' ),
			(string) $card['title'],
			(string) $card['age']
		);
	}
	foreach ( $kept as $item ) {
		$lines[] = sprintf(
			/* translators: %s: kept post title */
			__( 'Late city: %s', 'promise-keeper' ),
			(string) $item['title']
		);
	}
	return implode( "\n", $lines );
}

/**
 * @param array{title?: string} $lead Lead card.
 */
function press_story( array $lead ): string {
	$title = isset( $lead['title'] ) ? (string) $lead['title'] : '';
	if ( '' === $title ) {
		return __( 'No edition yet. Pick a front-page title, preview the paper, then go to press.', 'promise-keeper' );
	}
	return sprintf(
		/* translators: %s: lead post title */
		__( 'Today’s paper leads with %s.', 'promise-keeper' ),
		$title
	);
}

/**
 * Compose a paper around a lead. Never the sentence.
 *
 * @param array{id: int, hash: string, title: string, age: string, who: string, who_id: int, edit: string} $lead Lead card.
 * @return array{lead: array{id: int, hash: string, title: string, age: string, who: string, who_id: int, edit: string}, columns: list<array{id: int, hash: string, title: string, age: string, who: string, who_id: int, edit: string}>, kept: list<array{id: int, title: string, day: string}>, copy: string, story: string, date: string, masthead: string}
 */
function press_layout( array $lead ): array {
	$opens = brief_cards( 0 );
	if ( is_wp_error( $opens ) ) {
		$opens = array();
	}
	$cols = press_columns( is_array( $opens ) ? $opens : array(), (int) $lead['id'] );
	$kept = press_kept();
	return array(
		'lead'     => $lead,
		'columns'  => $cols,
		'kept'     => $kept,
		'copy'     => press_copy( $lead, $cols, $kept ),
		'story'    => press_story( $lead ),
		'date'     => (string) wp_date( get_option( 'date_format' ) ),
		'masthead' => get_bloginfo( 'name' ),
	);
}

/**
 * Admin/REST payload. Never the sentence.
 *
 * @return array{pool: list<array{id: int, hash: string, title: string, age: string, who: string, who_id: int, edit: string}>, lead: array{id: int, hash: string, title: string, age: string, who: string, who_id: int, edit: string}|null, columns: list<array{id: int, hash: string, title: string, age: string, who: string, who_id: int, edit: string}>, kept: list<array{id: int, title: string, day: string}>, copy: string, story: string, url: string, undo: bool, date: string, masthead: string}|\WP_Error
 */
function press_payload() {
	if ( ! can_view() ) {
		return new \WP_Error( 'promise_keeper_cap', __( 'You cannot see those promises.', 'promise-keeper' ), array( 'status' => 403 ) );
	}
	$opens = brief_cards( 0 );
	if ( is_wp_error( $opens ) ) {
		return $opens;
	}
	$pool  = array_slice( $opens, 0, PRESS_POOL );
	$saved = press_saved();
	$lead  = null;
	if ( $saved['lead']['post_id'] > 0 ) {
		$found = press_resolve(
			array(
				'post_id' => $saved['lead']['post_id'],
				'hash'    => $saved['lead']['hash'],
			)
		);
		if ( ! is_wp_error( $found ) ) {
			$lead = $found;
		}
	}
	$layout = array(
		'lead'     => $lead,
		'columns'  => array(),
		'kept'     => press_kept(),
		'copy'     => '',
		'story'    => press_story( array() ),
		'date'     => (string) wp_date( get_option( 'date_format' ) ),
		'masthead' => get_bloginfo( 'name' ),
	);
	if ( is_array( $lead ) ) {
		$layout = press_layout( $lead );
	}
	return array(
		'pool'     => $pool,
		'lead'     => $layout['lead'],
		'columns'  => $layout['columns'],
		'kept'     => $layout['kept'],
		'copy'     => $layout['copy'],
		'story'    => $layout['story'],
		'url'      => press_plain_url(),
		'undo'     => is_array( get_user_meta( get_current_user_id(), META_PRESS, true ) ),
		'date'     => $layout['date'],
		'masthead' => $layout['masthead'],
	);
}

/**
 * Dry-run a front page. Nothing is written.
 *
 * @param int    $post_id Lead post.
 * @param string $hash    Promise hash.
 * @return array{copy: string, story: string, note: string, lead: array{id: int, hash: string, title: string, age: string, who: string, who_id: int, edit: string}, columns: list<array{id: int, hash: string, title: string, age: string, who: string, who_id: int, edit: string}>, kept: list<array{id: int, title: string, day: string}>, date: string, masthead: string}|\WP_Error
 */
function press_preview( int $post_id, string $hash ) {
	if ( ! can_view() ) {
		return new \WP_Error( 'promise_keeper_cap', __( 'You cannot see those promises.', 'promise-keeper' ), array( 'status' => 403 ) );
	}
	$lead = press_resolve(
		array(
			'post_id' => $post_id,
			'hash'    => $hash,
		)
	);
	if ( is_wp_error( $lead ) ) {
		return $lead;
	}
	$layout = press_layout( $lead );
	return array(
		'copy'     => $layout['copy'],
		'story'    => $layout['story'],
		'lead'     => $layout['lead'],
		'columns'  => $layout['columns'],
		'kept'     => $layout['kept'],
		'date'     => $layout['date'],
		'masthead' => $layout['masthead'],
		'note'     => sprintf(
			/* translators: %s: lead post title */
			__( 'Preview: would lead the morning edition with %s.', 'promise-keeper' ),
			(string) $lead['title']
		),
	);
}

/**
 * Save the edition. Undo pointer lives in user meta.
 *
 * @param int    $post_id Lead post.
 * @param string $hash    Promise hash.
 * @return array{copy: string, story: string, note: string, lead: array{id: int, hash: string, title: string, age: string, who: string, who_id: int, edit: string}, columns: list<array{id: int, hash: string, title: string, age: string, who: string, who_id: int, edit: string}>, kept: list<array{id: int, title: string, day: string}>, undo: bool, date: string, masthead: string}|\WP_Error
 */
function press_keep( int $post_id, string $hash ) {
	$prep = press_preview( $post_id, $hash );
	if ( is_wp_error( $prep ) ) {
		return $prep;
	}
	$saved = press_saved();
	update_user_meta(
		get_current_user_id(),
		META_PRESS,
		array(
			'lead' => array(
				'post_id' => (int) $prep['lead']['id'],
				'hash'    => (string) $prep['lead']['hash'],
				'title'   => (string) $prep['lead']['title'],
			),
			'prev' => array(
				'post_id' => $saved['lead']['post_id'],
				'hash'    => $saved['lead']['hash'],
				'title'   => $saved['lead']['title'],
			),
		)
	);
	return array(
		'copy'     => (string) $prep['copy'],
		'story'    => (string) $prep['story'],
		'lead'     => $prep['lead'],
		'columns'  => $prep['columns'],
		'kept'     => $prep['kept'],
		'date'     => (string) $prep['date'],
		'masthead' => (string) $prep['masthead'],
		'undo'     => true,
		'note'     => sprintf(
			/* translators: %s: lead post title */
			__( 'Went to press with %s.', 'promise-keeper' ),
			(string) $prep['lead']['title']
		),
	);
}

/**
 * Restore the previous edition for this user.
 *
 * @return array{copy: string, story: string, note: string, lead: array{id: int, hash: string, title: string, age: string, who: string, who_id: int, edit: string}|null, columns: list<array{id: int, hash: string, title: string, age: string, who: string, who_id: int, edit: string}>, kept: list<array{id: int, title: string, day: string}>, undo: bool, date: string, masthead: string}|\WP_Error
 */
function press_undo() {
	if ( ! can_view() ) {
		return new \WP_Error( 'promise_keeper_cap', __( 'You cannot see those promises.', 'promise-keeper' ), array( 'status' => 403 ) );
	}
	$uid   = get_current_user_id();
	$saved = get_user_meta( $uid, META_PRESS, true );
	if ( ! is_array( $saved ) || ! array_key_exists( 'prev', $saved ) ) {
		return new \WP_Error( 'promise_keeper_press', __( 'No edition to undo.', 'promise-keeper' ), array( 'status' => 400 ) );
	}
	$prev = sanitize_press_lead( $saved['prev'] );
	if ( $prev['post_id'] <= 0 ) {
		delete_user_meta( $uid, META_PRESS );
		$kept = press_kept();
		return array(
			'copy'     => '',
			'story'    => press_story( array() ),
			'lead'     => null,
			'columns'  => array(),
			'kept'     => $kept,
			'date'     => (string) wp_date( get_option( 'date_format' ) ),
			'masthead' => get_bloginfo( 'name' ),
			'undo'     => false,
			'note'     => __( 'Cleared today’s morning edition.', 'promise-keeper' ),
		);
	}
	$lead = press_resolve( $prev );
	if ( is_wp_error( $lead ) ) {
		delete_user_meta( $uid, META_PRESS );
		return array(
			'copy'     => '',
			'story'    => press_story( array() ),
			'lead'     => null,
			'columns'  => array(),
			'kept'     => press_kept(),
			'date'     => (string) wp_date( get_option( 'date_format' ) ),
			'masthead' => get_bloginfo( 'name' ),
			'undo'     => false,
			'note'     => __( 'Cleared today’s morning edition.', 'promise-keeper' ),
		);
	}
	update_user_meta(
		$uid,
		META_PRESS,
		array(
			'lead' => array(
				'post_id' => (int) $lead['id'],
				'hash'    => (string) $lead['hash'],
				'title'   => (string) $lead['title'],
			),
			'prev' => array(
				'post_id' => 0,
				'hash'    => '',
				'title'   => '',
			),
		)
	);
	$layout = press_layout( $lead );
	return array(
		'copy'     => $layout['copy'],
		'story'    => $layout['story'],
		'lead'     => $layout['lead'],
		'columns'  => $layout['columns'],
		'kept'     => $layout['kept'],
		'date'     => $layout['date'],
		'masthead' => $layout['masthead'],
		'undo'     => false,
		'note'     => __( 'Restored the previous morning edition.', 'promise-keeper' ),
	);
}

/**
 * Standalone private newspaper. Escapes every text node.
 */
function press_document(): string {
	$payload = press_payload();
	if ( is_wp_error( $payload ) ) {
		$payload = array(
			'lead'     => null,
			'columns'  => array(),
			'kept'     => array(),
			'story'    => '',
			'copy'     => '',
			'date'     => (string) wp_date( get_option( 'date_format' ) ),
			'masthead' => get_bloginfo( 'name' ),
		);
	}
	$lead  = isset( $payload['lead'] ) && is_array( $payload['lead'] ) ? $payload['lead'] : null;
	$cols  = isset( $payload['columns'] ) ? $payload['columns'] : array();
	$kept  = isset( $payload['kept'] ) ? $payload['kept'] : array();
	$home  = home_url( '/' );
	$lang  = get_bloginfo( 'language' );
	$dir   = is_rtl() ? 'rtl' : 'ltr';
	$title = __( 'Morning edition', 'promise-keeper' );
	wp_enqueue_style(
		'promise-keeper-press',
		plugins_url( 'assets/press.css', PLUGIN_FILE ),
		array(),
		VERSION
	);
	ob_start();
	wp_print_styles( array( 'promise-keeper-press' ) );
	$css   = (string) ob_get_clean();
	$html  = '<!DOCTYPE html><html lang="' . esc_attr( $lang ) . '" dir="' . esc_attr( $dir ) . '"><head>';
	$html .= '<meta charset="' . esc_attr( get_bloginfo( 'charset' ) ) . '">';
	$html .= '<meta name="viewport" content="width=device-width, initial-scale=1">';
	$html .= '<title>' . esc_html( $title ) . '</title>';
	$html .= $css;
	$html .= '</head><body class="pk-press-body">';
	$html .= '<main id="pk-press-page" class="pk-press-page">';
	$html .= '<header class="pk-press-mast">';
	$html .= '<p class="pk-press-kicker">' . esc_html__( 'Morning edition', 'promise-keeper' ) . '</p>';
	$html .= '<p class="pk-press-brand">' . esc_html( (string) $payload['masthead'] ) . '</p>';
	$html .= '<p class="pk-press-date" id="pk-press-date">' . esc_html( (string) $payload['date'] ) . '</p>';
	$html .= '</header>';
	$html .= '<p class="pk-press-story" id="pk-press-story">' . esc_html( (string) $payload['story'] ) . '</p>';
	if ( ! is_array( $lead ) ) {
		$html .= '<p class="pk-press-empty">' . esc_html__( 'The press is quiet. Save a front-page title from Promises.', 'promise-keeper' ) . '</p>';
	} else {
		$html .= '<article class="pk-press-lead" id="pk-press-lead" data-pk-press-id="' . esc_attr( (string) $lead['id'] ) . '">';
		$html .= '<p class="pk-press-flag">' . esc_html__( 'Above the fold', 'promise-keeper' ) . '</p>';
		$html .= '<h1>' . esc_html( (string) $lead['title'] ) . '</h1>';
		$html .= '<p class="pk-press-meta">' . esc_html( (string) $lead['who'] ) . ' · ' . esc_html( (string) $lead['age'] ) . '</p>';
		$html .= '</article>';
		$html .= '<div id="pk-press-cols" class="pk-press-cols">';
		foreach ( $cols as $card ) {
			$html .= '<section class="pk-press-col" data-pk-press-id="' . esc_attr( (string) $card['id'] ) . '">';
			$html .= '<p class="pk-press-flag">' . esc_html__( 'Also open', 'promise-keeper' ) . '</p>';
			$html .= '<h2>' . esc_html( (string) $card['title'] ) . '</h2>';
			$html .= '<p class="pk-press-meta">' . esc_html( (string) $card['who'] ) . ' · ' . esc_html( (string) $card['age'] ) . '</p>';
			$html .= '</section>';
		}
		$html .= '</div>';
		$html .= '<footer class="pk-press-late" id="pk-press-late">';
		$html .= '<p class="pk-press-flag">' . esc_html__( 'Late city', 'promise-keeper' ) . '</p>';
		if ( ! $kept ) {
			$html .= '<p class="pk-press-empty">' . esc_html__( 'Nothing kept for the late city yet.', 'promise-keeper' ) . '</p>';
		} else {
			$html .= '<ul class="pk-press-kept">';
			foreach ( $kept as $item ) {
				$html .= '<li data-pk-press-kept="' . esc_attr( (string) $item['id'] ) . '">' . esc_html( (string) $item['title'] ) . '</li>';
			}
			$html .= '</ul>';
		}
		$html .= '</footer>';
	}
	$html .= '<p class="pk-press-home"><a href="' . esc_url( $home ) . '">' . esc_html__( 'Back to the site', 'promise-keeper' ) . '</a></p>';
	$html .= '</main></body></html>';
	return $html;
}

/**
 * Serve the morning edition instead of a theme template. Editors only.
 */
function maybe_render_press(): void {
	if ( ! press_is_request() ) {
		return;
	}
	if ( ! can_view() ) {
		auth_redirect();
	}
	status_header( 200 );
	nocache_headers();
	header( 'Content-Type: text/html; charset=' . get_bloginfo( 'charset' ) );
	echo press_document(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- press_document() escapes every text node.
	exit;
}
