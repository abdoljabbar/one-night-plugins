<?php
/**
 * Per-post action state and the site-wide index used by the dashboard.
 *
 * @package OneNight\PromiseKeeper
 */

namespace OneNight\PromiseKeeper;

defined( 'ABSPATH' ) || exit;

/**
 * @param int $post_id Post.
 * @return array<string, array{status: string, snooze: int, follow: int, acted: int, who: int}>
 */
function post_state( int $post_id ): array {
	$saved = get_post_meta( $post_id, META_STATE, true );
	if ( ! is_array( $saved ) ) {
		return array();
	}
	$out = array();
	foreach ( $saved as $hash => $row ) {
		if ( ! is_string( $hash ) || ! is_array( $row ) ) {
			continue;
		}
		$status = isset( $row['status'] ) ? sanitize_key( (string) $row['status'] ) : 'open';
		if ( ! in_array( $status, array( 'open', 'kept', 'dismissed', 'snoozed' ), true ) ) {
			$status = 'open';
		}
		$out[ $hash ] = array(
			'status' => $status,
			'snooze' => isset( $row['snooze'] ) ? (int) $row['snooze'] : 0,
			'follow' => isset( $row['follow'] ) ? absint( $row['follow'] ) : 0,
			'acted'  => isset( $row['acted'] ) ? (int) $row['acted'] : 0,
			'who'    => isset( $row['who'] ) ? absint( $row['who'] ) : 0,
		);
	}
	return $out;
}

/**
 * @param int                                          $post_id Post.
 * @param array<string, array{status: string, snooze: int, follow: int}> $state State.
 */
function save_post_state( int $post_id, array $state ): void {
	update_post_meta( $post_id, META_STATE, $state );
}

/**
 * @return list<array<string, mixed>>
 */
function index_rows(): array {
	$saved = get_option( OPTION_INDEX, array() );
	return is_array( $saved ) ? $saved : array();
}

/**
 * @param int $post_id Post to drop from the index.
 */
function index_remove_post( int $post_id ): void {
	$keep = array();
	foreach ( index_rows() as $row ) {
		if ( ! is_array( $row ) || (int) $row['post_id'] === $post_id ) {
			continue;
		}
		$keep[] = $row;
	}
	update_option( OPTION_INDEX, $keep, false );
}

/**
 * @param array<string, mixed> $row Index row.
 */
function index_upsert( array $row ): void {
	$rows = index_rows();
	$out  = array();
	$done = false;
	foreach ( $rows as $existing ) {
		if ( ! is_array( $existing ) ) {
			continue;
		}
		if ( (int) $existing['post_id'] === (int) $row['post_id'] && (string) $existing['hash'] === (string) $row['hash'] ) {
			$out[] = $row;
			$done  = true;
			continue;
		}
		$out[] = $existing;
	}
	if ( ! $done ) {
		$out[] = $row;
	}
	update_option( OPTION_INDEX, $out, false );
}

/**
 * Seconds until a snooze wakes up. Unknown lengths fall back to a week.
 *
 * @param int $days 1, 7, or 30.
 */
function snooze_seconds( int $days ): int {
	if ( 1 === $days ) {
		return DAY_IN_SECONDS;
	}
	if ( 30 === $days ) {
		return 30 * DAY_IN_SECONDS;
	}
	return SNOOZE_SECONDS;
}

/**
 * Site-timezone date as Y-m-d, or empty when the value is not a real day.
 *
 * @param string $until Raw date.
 */
function sanitize_until( string $until ): string {
	$until = trim( $until );
	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $until ) ) {
		return '';
	}
	$parts = explode( '-', $until );
	if ( ! checkdate( (int) $parts[1], (int) $parts[2], (int) $parts[0] ) ) {
		return '';
	}
	return $until;
}

/**
 * First day a picked snooze may land (tomorrow in the site timezone).
 */
function snooze_min_day(): string {
	return ( new \DateTimeImmutable( 'tomorrow', wp_timezone() ) )->format( 'Y-m-d' );
}

/**
 * Last day a picked snooze may land (a year out).
 */
function snooze_max_day(): string {
	return ( new \DateTimeImmutable( 'today', wp_timezone() ) )->modify( '+366 days' )->format( 'Y-m-d' );
}

/**
 * Unix time for a site-timezone morning on $until, or 0 when empty.
 *
 * @param string $until Y-m-d or empty.
 * @return int|\WP_Error
 */
function snooze_until_ts( string $until ) {
	$until = sanitize_until( $until );
	if ( '' === $until ) {
		return 0;
	}
	$dt = date_create( $until . ' 09:00:00', wp_timezone() );
	if ( ! $dt ) {
		return new \WP_Error( 'promise_keeper_until', __( 'Pick a day after today.', 'promise-keeper' ), array( 'status' => 400 ) );
	}
	if ( $until < snooze_min_day() ) {
		return new \WP_Error( 'promise_keeper_until', __( 'Pick a day after today.', 'promise-keeper' ), array( 'status' => 400 ) );
	}
	if ( $until > snooze_max_day() ) {
		return new \WP_Error( 'promise_keeper_until', __( 'Snooze at most one year ahead.', 'promise-keeper' ), array( 'status' => 400 ) );
	}
	return $dt->getTimestamp();
}

/**
 * Apply kept / dismiss / snooze. Returns the updated row or WP_Error.
 *
 * @param int    $post_id Post.
 * @param string $hash    Finding hash.
 * @param string $action  kept, dismiss, snooze.
 * @param int    $days    Snooze length when the action is snooze and $until is empty.
 * @param string $until   Optional site-timezone Y-m-d to wake on.
 * @return array<string, mixed>|\WP_Error
 */
function apply_action( int $post_id, string $hash, string $action, int $days = 7, string $until = '' ) {
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return new \WP_Error( 'promise_keeper_cap', __( 'You cannot edit that post.', 'promise-keeper' ), array( 'status' => 403 ) );
	}
	$action = sanitize_key( $action );
	$map    = array(
		'kept'    => 'kept',
		'dismiss' => 'dismissed',
		'snooze'  => 'snoozed',
		'reopen'  => 'open',
	);
	if ( ! isset( $map[ $action ] ) ) {
		return new \WP_Error( 'promise_keeper_action', __( 'Unknown action.', 'promise-keeper' ), array( 'status' => 400 ) );
	}
	$until_ts = 0;
	if ( 'snooze' === $action ) {
		$until_ts = snooze_until_ts( $until );
		if ( is_wp_error( $until_ts ) ) {
			return $until_ts;
		}
	}
	$state          = post_state( $post_id );
	$now            = time();
	$row            = isset( $state[ $hash ] ) ? $state[ $hash ] : array(
		'status' => 'open',
		'snooze' => 0,
		'follow' => 0,
		'acted'  => 0,
		'who'    => 0,
	);
	$row['status']  = $map[ $action ];
	$row['snooze']  = ( 'snoozed' === $row['status'] ) ? ( $until_ts > 0 ? $until_ts : ( $now + snooze_seconds( $days ) ) ) : 0;
	$row['follow']  = isset( $row['follow'] ) ? absint( $row['follow'] ) : 0;
	$row['acted']   = $now;
	$row['who']     = isset( $row['who'] ) ? absint( $row['who'] ) : 0;
	$state[ $hash ] = $row;
	save_post_state( $post_id, $state );

	$index = index_rows();
	foreach ( $index as $i => $item ) {
		if ( ! is_array( $item ) ) {
			continue;
		}
		if ( (int) $item['post_id'] === $post_id && (string) $item['hash'] === $hash ) {
			$index[ $i ]['status'] = $row['status'];
			$index[ $i ]['snooze'] = $row['snooze'];
			$index[ $i ]['acted']  = $now;
			$index[ $i ]['who']    = $row['who'];
		}
	}
	update_option( OPTION_INDEX, $index, false );
	return $row;
}

/**
 * Editors who can take a promise on this site.
 *
 * @return list<array{id: int, name: string}>
 */
function editors_for_assign(): array {
	static $list = null;
	if ( null !== $list ) {
		return $list;
	}
	$list = array();
	if ( ! can_view() ) {
		return $list;
	}
	$users = get_users(
		array(
			'capability' => 'edit_posts',
			'orderby'    => 'display_name',
			'order'      => 'ASC',
			'number'     => 24,
		)
	);
	foreach ( $users as $user ) {
		if ( ! $user instanceof \WP_User ) {
			continue;
		}
		$list[] = array(
			'id'   => (int) $user->ID,
			'name' => (string) $user->display_name,
		);
	}
	return $list;
}

/**
 * Display name for an assignee. Empty means nobody.
 *
 * @param int $who User ID.
 */
function who_name( int $who ): string {
	if ( $who <= 0 ) {
		return '';
	}
	$user = get_userdata( $who );
	if ( ! $user instanceof \WP_User ) {
		return '';
	}
	return (string) $user->display_name;
}

/**
 * Assignee stored on an index row.
 *
 * @param array<string, mixed> $row Index row.
 */
function row_who( array $row ): int {
	return isset( $row['who'] ) ? absint( $row['who'] ) : 0;
}

/**
 * One-line status. Never quotes the sentence.
 *
 * @param int $who User ID.
 */
function assign_note( int $who ): string {
	if ( $who <= 0 ) {
		return __( 'Nobody is on this promise.', 'promise-keeper' );
	}
	$name = who_name( $who );
	if ( '' === $name ) {
		return __( 'Nobody is on this promise.', 'promise-keeper' );
	}
	return sprintf(
		/* translators: %s: assignee display name */
		__( '%s is on this promise.', 'promise-keeper' ),
		$name
	);
}

/**
 * Hand a promise to an editor, or clear the name. 0 means nobody.
 *
 * @param int    $post_id Post.
 * @param string $hash    Finding hash.
 * @param int    $who     User ID or 0.
 * @return array{who: int, name: string, note: string}|\WP_Error
 */
function assign_promise( int $post_id, string $hash, int $who ) {
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return new \WP_Error( 'promise_keeper_cap', __( 'You cannot edit that post.', 'promise-keeper' ), array( 'status' => 403 ) );
	}
	$hash = sanitize_text_field( $hash );
	if ( '' === $hash ) {
		return new \WP_Error( 'promise_keeper_hash', __( 'That promise was not found.', 'promise-keeper' ), array( 'status' => 404 ) );
	}
	$who = absint( $who );
	if ( $who > 0 ) {
		$user = get_userdata( $who );
		if ( ! $user instanceof \WP_User || ! user_can( $user, 'edit_post', $post_id ) ) {
			return new \WP_Error( 'promise_keeper_who', __( 'That person cannot edit this post.', 'promise-keeper' ), array( 'status' => 400 ) );
		}
	}
	$found = false;
	foreach ( index_rows() as $item ) {
		if ( ! is_array( $item ) ) {
			continue;
		}
		if ( (int) $item['post_id'] === $post_id && (string) $item['hash'] === $hash ) {
			$found = true;
			break;
		}
	}
	if ( ! $found ) {
		return new \WP_Error( 'promise_keeper_hash', __( 'That promise was not found.', 'promise-keeper' ), array( 'status' => 404 ) );
	}
	$state          = post_state( $post_id );
	$row            = isset( $state[ $hash ] ) ? $state[ $hash ] : array(
		'status' => 'open',
		'snooze' => 0,
		'follow' => 0,
		'acted'  => 0,
		'who'    => 0,
	);
	$row['who']     = $who;
	$state[ $hash ] = $row;
	save_post_state( $post_id, $state );
	$index = index_rows();
	foreach ( $index as $i => $item ) {
		if ( ! is_array( $item ) ) {
			continue;
		}
		if ( (int) $item['post_id'] === $post_id && (string) $item['hash'] === $hash ) {
			$index[ $i ]['who'] = $who;
		}
	}
	update_option( OPTION_INDEX, $index, false );
	return array(
		'who'  => $who,
		'name' => who_name( $who ),
		'note' => assign_note( $who ),
	);
}

/**
 * Open promises grouped by who is supposed to keep them. Unassigned is id 0.
 *
 * @param list<array<string, mixed>>|null $rows Open rows.
 * @param int                             $limit Cap.
 * @return list<array{id: int, name: string, n: int, note: string}>
 */
function who_board( $rows = null, int $limit = 8 ): array {
	if ( ! can_view() ) {
		return array();
	}
	if ( $limit < 1 || $limit > WHO_MAX ) {
		$limit = WHO_MAX;
	}
	if ( null === $rows ) {
		$rows = open_promises( 80 );
	}
	$by = array(
		0 => array(
			'id'   => 0,
			'name' => __( 'Unassigned', 'promise-keeper' ),
			'n'    => 0,
			'note' => '',
		),
	);
	foreach ( $rows as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$id = row_who( $row );
		if ( ! isset( $by[ $id ] ) ) {
			$name      = who_name( $id );
			$by[ $id ] = array(
				'id'   => $id,
				'name' => '' !== $name ? $name : (string) $id,
				'n'    => 0,
				'note' => '',
			);
		}
		++$by[ $id ]['n'];
	}
	$out = array();
	foreach ( $by as $item ) {
		if ( 0 === (int) $item['n'] ) {
			continue;
		}
		$item['note'] = who_note( $item );
		$out[]        = $item;
	}
	usort(
		$out,
		static function ( $a, $b ) {
			$cmp = (int) $b['n'] <=> (int) $a['n'];
			if ( 0 !== $cmp ) {
				return $cmp;
			}
			return (int) $a['id'] <=> (int) $b['id'];
		}
	);
	return array_slice( $out, 0, $limit );
}

/**
 * @param array{name?: string, n?: int} $item Board row.
 */
function who_note( array $item ): string {
	$name = isset( $item['name'] ) ? (string) $item['name'] : '';
	$n    = isset( $item['n'] ) ? (int) $item['n'] : 0;
	return sprintf(
		/* translators: 1: assignee or Unassigned, 2: open count */
		_n( '%1$s holds %2$s open promise.', '%1$s holds %2$s open promises.', $n, 'promise-keeper' ),
		$name,
		number_format_i18n( $n )
	);
}

/**
 * @param list<array{id: int, name: string, n: int}> $rows Board.
 */
function who_story( array $rows ): string {
	if ( array() === $rows ) {
		return __( 'Nobody is holding an open promise yet. Scan, then hand one over.', 'promise-keeper' );
	}
	return __( 'Who is supposed to keep these. Click a name to filter. Titles only, never the sentence.', 'promise-keeper' );
}

/**
 * Assignee bars. Escapes every text node. Never quotes a sentence.
 *
 * @param list<array{id: int, name: string, n: int, note: string}> $rows Board.
 */
function who_markup( array $rows = array() ): string {
	if ( array() === $rows ) {
		$rows = who_board();
	}
	if ( array() === $rows ) {
		return '';
	}
	$max = 1;
	foreach ( $rows as $item ) {
		$n = isset( $item['n'] ) ? (int) $item['n'] : 0;
		if ( $n > $max ) {
			$max = $n;
		}
	}
	$html = '<div class="pk-week pk-who-bars" id="pk-who-bars" role="group" aria-label="' . esc_attr__( 'Open promises by who is supposed to keep them', 'promise-keeper' ) . '">';
	foreach ( $rows as $item ) {
		$id    = isset( $item['id'] ) ? (int) $item['id'] : 0;
		$name  = isset( $item['name'] ) ? (string) $item['name'] : (string) $id;
		$n     = isset( $item['n'] ) ? (int) $item['n'] : 0;
		$note  = isset( $item['note'] ) ? (string) $item['note'] : who_note( $item );
		$pct   = timeline_height( $n, $max );
		$html .= sprintf(
			'<button type="button" class="pk-time" data-pk-who-bar="%1$s" data-pk-who-note="%2$s"><span class="pk-time-bar" style="height: %3$s%%"></span><span class="pk-time-n">%4$s</span><span class="pk-time-label">%5$s</span></button>',
			esc_attr( (string) $id ),
			esc_attr( $note ),
			esc_attr( (string) $pct ),
			esc_html( number_format_i18n( $n ) ),
			esc_html( $name )
		);
	}
	$html .= '</div>';
	return $html;
}

/**
 * Public shape of a follow-up post.
 *
 * @param int $id Follow-up post ID.
 * @return array{id: int, edit: string, status: string, title: string, when: string}
 */
function follow_payload( int $id ): array {
	$post = get_post( $id );
	$edit = ( $post instanceof \WP_Post ) ? (string) get_edit_post_link( $id, 'raw' ) : '';
	return array(
		'id'     => $id,
		'edit'   => $edit,
		'status' => ( $post instanceof \WP_Post ) ? (string) $post->post_status : '',
		'title'  => ( $post instanceof \WP_Post ) ? get_the_title( $post ) : '',
		'when'   => follow_plan_day( $id ),
	);
}

/**
 * First day a follow-up may be scheduled (tomorrow in the site timezone).
 */
function plan_min_day(): string {
	return snooze_min_day();
}

/**
 * Last day a follow-up may be scheduled (the end of the thirty-day board).
 */
function plan_max_day(): string {
	return ( new \DateTimeImmutable( 'today', wp_timezone() ) )->modify( '+29 days' )->format( 'Y-m-d' );
}

/**
 * Site-timezone day a follow-up is scheduled to publish. Empty unless it is future.
 *
 * @param int $follow_id Follow-up post.
 */
function follow_plan_day( int $follow_id ): string {
	$post = get_post( $follow_id );
	if ( ! $post instanceof \WP_Post || 'future' !== $post->post_status ) {
		return '';
	}
	$when = (int) get_post_time( 'U', true, $post );
	if ( $when <= 0 ) {
		return '';
	}
	return (string) wp_date( 'Y-m-d', $when );
}

/**
 * @param array<string, mixed> $row Index row.
 */
function row_plan_day( array $row ): string {
	$follow = isset( $row['follow'] ) ? absint( $row['follow'] ) : 0;
	if ( $follow <= 0 ) {
		return '';
	}
	return follow_plan_day( $follow );
}

/**
 * Open (or reuse) a follow-up and schedule it for a morning in the site timezone.
 * Distinct from snooze: the original promise stays open.
 *
 * @param int    $post_id Original post.
 * @param string $hash    Finding hash.
 * @param string $day     Y-m-d in the site timezone.
 * @return array{id: int, edit: string, status: string, title: string, when: string}|\WP_Error
 */
function schedule_follow_up( int $post_id, string $hash, string $day ) {
	$day = sanitize_until( $day );
	if ( '' === $day || $day < plan_min_day() || $day > plan_max_day() ) {
		return new \WP_Error( 'promise_keeper_plan', __( 'Pick a day on the next thirty-day calendar.', 'promise-keeper' ), array( 'status' => 400 ) );
	}
	$created = create_follow_up( $post_id, $hash );
	if ( is_wp_error( $created ) ) {
		return $created;
	}
	$follow_id = isset( $created['id'] ) ? (int) $created['id'] : 0;
	$post      = get_post( $follow_id );
	if ( ! $post instanceof \WP_Post ) {
		return new \WP_Error( 'promise_keeper_follow', __( 'That follow-up was not found.', 'promise-keeper' ), array( 'status' => 404 ) );
	}
	if ( 'publish' === $post->post_status ) {
		return new \WP_Error( 'promise_keeper_plan', __( 'That follow-up is already published.', 'promise-keeper' ), array( 'status' => 400 ) );
	}
	if ( ! current_user_can( 'edit_post', $follow_id ) ) {
		return new \WP_Error( 'promise_keeper_cap', __( 'You cannot schedule that follow-up.', 'promise-keeper' ), array( 'status' => 403 ) );
	}
	$local = $day . ' 09:00:00';
	$gmt   = get_gmt_from_date( $local );
	$saved = wp_update_post(
		array(
			'ID'            => $follow_id,
			'post_status'   => 'future',
			'post_date'     => $local,
			'post_date_gmt' => $gmt,
			'edit_date'     => true,
		),
		true
	);
	if ( is_wp_error( $saved ) ) {
		return $saved;
	}
	$fresh = get_post( $follow_id );
	if ( ! $fresh instanceof \WP_Post || 'future' !== $fresh->post_status ) {
		return new \WP_Error( 'promise_keeper_plan', __( 'Could not schedule that follow-up.', 'promise-keeper' ), array( 'status' => 500 ) );
	}
	return follow_payload( $follow_id );
}

/**
 * Heat fill for a plan cell. Distinct from the snooze calendar.
 *
 * @param int $level 0–4.
 */
function plan_color( int $level ): string {
	switch ( $level ) {
		case 4:
			return '#67e8f9';
		case 3:
			return '#22d3ee';
		case 2:
			return '#0e7490';
		case 1:
			return '#164e63';
		default:
			return '#0b1220';
	}
}

/**
 * @param array{day: string, n: int} $cell One day.
 */
function plan_note( array $cell ): string {
	$day = (string) $cell['day'];
	$n   = (int) $cell['n'];
	if ( $n <= 0 ) {
		return sprintf(
			/* translators: %s: Y-m-d */
			__( '%s is clear. Nothing is scheduled to publish.', 'promise-keeper' ),
			$day
		);
	}
	return sprintf(
		/* translators: 1: Y-m-d, 2: scheduled follow-up count */
		_n( '%1$s · %2$s follow-up is scheduled.', '%1$s · %2$s follow-ups are scheduled.', $n, 'promise-keeper' ),
		$day,
		number_format_i18n( $n )
	);
}

/**
 * @param list<array{n: int}> $days Calendar cells.
 */
function plan_story( array $days ): string {
	$busy = 0;
	$n    = 0;
	foreach ( $days as $cell ) {
		$count = (int) $cell['n'];
		$n    += $count;
		if ( $count > 0 ) {
			++$busy;
		}
	}
	if ( $n < 1 ) {
		return __( 'No follow-ups are scheduled in the next thirty days. Pick a day on an open promise.', 'promise-keeper' );
	}
	return sprintf(
		/* translators: 1: days with a scheduled follow-up */
		_n( '%s busy day on the editorial calendar. Click a square.', '%s busy days on the editorial calendar. Click a square.', $busy, 'promise-keeper' ),
		number_format_i18n( $busy )
	);
}

/**
 * Scheduled follow-ups for open promises the current user can edit, next thirty days.
 *
 * @param int $now Unix now. 0 means time().
 * @return list<array{day: string, n: int, dow: int, label: string}>
 */
function plan_days( int $now = 0 ): array {
	$now    = $now > 0 ? $now : time();
	$keys   = wake_day_keys( PLAN_DAYS, $now );
	$counts = array_fill_keys( $keys, 0 );
	foreach ( open_promises( 80 ) as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$origin = isset( $row['post_id'] ) ? (int) $row['post_id'] : 0;
		if ( $origin <= 0 || ! current_user_can( 'edit_post', $origin ) ) {
			continue;
		}
		$day = row_plan_day( $row );
		if ( isset( $counts[ $day ] ) ) {
			++$counts[ $day ];
		}
	}
	$out = array();
	$tz  = wp_timezone();
	foreach ( $keys as $key ) {
		$stamp = ( new \DateTimeImmutable( $key . ' 12:00:00', $tz ) )->getTimestamp();
		$out[] = array(
			'day'   => $key,
			'n'     => (int) $counts[ $key ],
			'dow'   => (int) wp_date( 'w', $stamp ),
			'label' => (string) wp_date( 'j', $stamp ),
		);
	}
	return $out;
}

/**
 * Grid of the next thirty days. Escapes every text node. Never quotes a sentence.
 *
 * @param list<array{day: string, n: int, dow: int, label: string}> $days Cells. Empty means compute.
 */
function plan_markup( array $days = array() ): string {
	if ( array() === $days ) {
		$days = plan_days();
	}
	$max = 0;
	foreach ( $days as $cell ) {
		$n = (int) $cell['n'];
		if ( $n > $max ) {
			$max = $n;
		}
	}
	$start = (int) get_option( 'start_of_week', 0 );
	if ( $start < 0 || $start > 6 ) {
		$start = 0;
	}
	$today = (string) wp_date( 'Y-m-d' );
	$html  = '<div class="pk-cal-weekdays" aria-hidden="true">';
	for ( $i = 0; $i < 7; $i++ ) {
		$html .= '<span>' . esc_html( wake_weekday( ( $start + $i ) % 7 ) ) . '</span>';
	}
	$html .= '</div><div class="pk-cal" id="pk-plan-cal" role="grid">';
	$first = isset( $days[0]['dow'] ) ? (int) $days[0]['dow'] : $start;
	$pad   = ( $first - $start + 7 ) % 7;
	for ( $p = 0; $p < $pad; $p++ ) {
		$html .= '<span class="pk-cal-pad" aria-hidden="true"></span>';
	}
	foreach ( $days as $cell ) {
		$level = wake_level( (int) $cell['n'], $max );
		$note  = plan_note( $cell );
		$on    = ( $cell['day'] === $today ) ? ' is-on' : '';
		$html .= sprintf(
			'<button type="button" class="pk-cal-day%s" data-pk-plan-day="%s" data-pk-plan-n="%s" data-pk-plan-level="%s" data-pk-plan-note="%s" style="background:%s"><span>%s</span></button>',
			$on,
			esc_attr( (string) $cell['day'] ),
			esc_attr( (string) (int) $cell['n'] ),
			esc_attr( (string) $level ),
			esc_attr( $note ),
			esc_attr( plan_color( $level ) ),
			esc_html( (string) $cell['label'] )
		);
	}
	$html .= '</div>';
	return $html;
}

/**
 * Open a draft that answers one promise. Publishing it later marks the promise kept.
 *
 * @param int    $post_id Original post.
 * @param string $hash    Finding hash.
 * @return array{id: int, edit: string, status: string, title: string}|\WP_Error
 */
function create_follow_up( int $post_id, string $hash ) {
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return new \WP_Error( 'promise_keeper_cap', __( 'You cannot edit that post.', 'promise-keeper' ), array( 'status' => 403 ) );
	}
	$post = get_post( $post_id );
	if ( ! $post instanceof \WP_Post ) {
		return new \WP_Error( 'promise_keeper_post', __( 'Post not found.', 'promise-keeper' ), array( 'status' => 404 ) );
	}
	if ( ! in_array( $post->post_type, array( 'post', 'page' ), true ) ) {
		return new \WP_Error( 'promise_keeper_follow', __( 'Follow-ups are only for posts and pages.', 'promise-keeper' ), array( 'status' => 400 ) );
	}
	$origin_meta = get_post_meta( $post_id, META_FOLLOW, true );
	if ( is_array( $origin_meta ) && ! empty( $origin_meta['post_id'] ) ) {
		return new \WP_Error( 'promise_keeper_follow', __( 'That post is already a follow-up.', 'promise-keeper' ), array( 'status' => 400 ) );
	}
	$create_cap = ( 'page' === $post->post_type ) ? 'edit_pages' : 'edit_posts';
	if ( ! current_user_can( $create_cap ) ) {
		return new \WP_Error( 'promise_keeper_cap', __( 'You cannot create that follow-up.', 'promise-keeper' ), array( 'status' => 403 ) );
	}
	$hash     = sanitize_text_field( $hash );
	$state    = post_state( $post_id );
	$row      = isset( $state[ $hash ] ) ? $state[ $hash ] : array(
		'status' => 'open',
		'snooze' => 0,
		'follow' => 0,
		'acted'  => 0,
		'who'    => 0,
	);
	$existing = isset( $row['follow'] ) ? absint( $row['follow'] ) : 0;
	if ( $existing > 0 ) {
		$alive = get_post( $existing );
		if ( $alive instanceof \WP_Post && 'trash' !== $alive->post_status ) {
			return follow_payload( $existing );
		}
	}
	$sentence = '';
	foreach ( index_rows() as $item ) {
		if ( ! is_array( $item ) ) {
			continue;
		}
		if ( (int) $item['post_id'] === $post_id && (string) $item['hash'] === $hash ) {
			$sentence = isset( $item['sentence'] ) ? (string) $item['sentence'] : '';
			break;
		}
	}
	if ( '' === $sentence ) {
		foreach ( find_promises( (string) $post->post_content, phrases() ) as $hit ) {
			if ( (string) $hit['hash'] === $hash ) {
				$sentence = (string) $hit['sentence'];
				break;
			}
		}
	}
	if ( '' === $sentence ) {
		return new \WP_Error( 'promise_keeper_follow', __( 'That promise was not found.', 'promise-keeper' ), array( 'status' => 404 ) );
	}
	$title = sprintf(
		/* translators: %s: original post title */
		__( 'Follow-up: %s', 'promise-keeper' ),
		get_the_title( $post )
	);
	$content  = '<p>' . esc_html__( 'This draft answers a promise on the original post. Publishing it marks that promise kept.', 'promise-keeper' ) . '</p>';
	$content .= '<blockquote><p>' . esc_html( $sentence ) . '</p></blockquote>';
	$content .= '<p><a href="' . esc_url( (string) get_permalink( $post ) ) . '">' . esc_html( get_the_title( $post ) ) . '</a></p>';
	$new_id   = wp_insert_post(
		array(
			'post_type'    => $post->post_type,
			'post_status'  => 'draft',
			'post_title'   => $title,
			'post_content' => $content,
			'post_author'  => get_current_user_id(),
		),
		true
	);
	if ( is_wp_error( $new_id ) ) {
		return $new_id;
	}
	$new_id = (int) $new_id;
	if ( $new_id <= 0 ) {
		return new \WP_Error( 'promise_keeper_follow', __( 'Could not open a follow-up draft.', 'promise-keeper' ), array( 'status' => 500 ) );
	}
	update_post_meta(
		$new_id,
		META_FOLLOW,
		array(
			'post_id' => $post_id,
			'hash'    => $hash,
		)
	);
	$row['follow']  = $new_id;
	$state[ $hash ] = array(
		'status' => isset( $row['status'] ) ? (string) $row['status'] : 'open',
		'snooze' => isset( $row['snooze'] ) ? (int) $row['snooze'] : 0,
		'follow' => $new_id,
		'acted'  => isset( $row['acted'] ) ? (int) $row['acted'] : 0,
		'who'    => isset( $row['who'] ) ? absint( $row['who'] ) : 0,
	);
	save_post_state( $post_id, $state );
	$index = index_rows();
	foreach ( $index as $i => $item ) {
		if ( ! is_array( $item ) ) {
			continue;
		}
		if ( (int) $item['post_id'] === $post_id && (string) $item['hash'] === $hash ) {
			$index[ $i ]['follow'] = $new_id;
		}
	}
	update_option( OPTION_INDEX, $index, false );
	return follow_payload( $new_id );
}

/**
 * Publishing a follow-up keeps the promise it was written for.
 *
 * @param string   $new_status New status.
 * @param string   $old_status Old status.
 * @param \WP_Post $post       Post.
 */
function keep_on_follow_publish( $new_status, $old_status, $post ): void {
	if ( 'publish' !== $new_status || 'publish' === $old_status ) {
		return;
	}
	if ( ! $post instanceof \WP_Post || wp_is_post_revision( $post ) ) {
		return;
	}
	$meta = get_post_meta( (int) $post->ID, META_FOLLOW, true );
	if ( ! is_array( $meta ) || empty( $meta['post_id'] ) || empty( $meta['hash'] ) ) {
		return;
	}
	$origin = absint( $meta['post_id'] );
	$hash   = sanitize_text_field( (string) $meta['hash'] );
	if ( $origin <= 0 || '' === $hash ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $origin ) ) {
		return;
	}
	apply_action( $origin, $hash, 'kept' );
}

/**
 * Apply the same action to many findings. Each row still needs edit_post.
 *
 * @param list<array{post_id?: int, hash?: string}> $items  Rows.
 * @param string                                    $action kept, dismiss, snooze, reopen.
 * @param int                                       $days   Snooze length.
 * @return array{ok: int, errors: int}
 */
function bulk_actions( array $items, string $action, int $days = 7 ): array {
	$ok     = 0;
	$errors = 0;
	$n      = 0;
	foreach ( $items as $item ) {
		if ( $n >= 40 ) {
			break;
		}
		if ( ! is_array( $item ) ) {
			++$errors;
			continue;
		}
		++$n;
		$result = apply_action(
			isset( $item['post_id'] ) ? (int) $item['post_id'] : 0,
			isset( $item['hash'] ) ? (string) $item['hash'] : '',
			$action,
			$days
		);
		if ( is_wp_error( $result ) ) {
			++$errors;
			continue;
		}
		++$ok;
	}
	return array(
		'ok'     => $ok,
		'errors' => $errors,
	);
}

/**
 * Open promises, oldest first. Snoozed ones stay hidden until the alarm rings.
 *
 * @param int $limit Max rows.
 * @return list<array<string, mixed>>
 */
function open_promises( int $limit = 50 ): array {
	$now  = time();
	$open = array();
	foreach ( index_rows() as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$status = isset( $row['status'] ) ? (string) $row['status'] : 'open';
		$snooze = isset( $row['snooze'] ) ? (int) $row['snooze'] : 0;
		if ( 'kept' === $status || 'dismissed' === $status ) {
			continue;
		}
		if ( 'snoozed' === $status && $snooze > $now ) {
			continue;
		}
		$open[] = $row;
	}
	usort(
		$open,
		static function ( $a, $b ) {
			return ( (int) $a['when'] ) <=> ( (int) $b['when'] );
		}
	);
	return array_slice( $open, 0, $limit );
}

/**
 * Kept, dismissed, or snoozed findings. Kept/dismissed newest first; snoozed by alarm.
 *
 * @param string $status kept, dismissed, or snoozed.
 * @param int    $limit  Max rows.
 * @return list<array<string, mixed>>
 */
function promises_by_status( string $status, int $limit = 50 ): array {
	$status = sanitize_key( $status );
	if ( ! in_array( $status, array( 'kept', 'dismissed', 'snoozed' ), true ) ) {
		return array();
	}
	$out = array();
	foreach ( index_rows() as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$item_status = isset( $row['status'] ) ? sanitize_key( (string) $row['status'] ) : 'open';
		if ( $item_status !== $status ) {
			continue;
		}
		$out[] = $row;
	}
	usort(
		$out,
		static function ( $a, $b ) {
			if ( 'snoozed' === ( isset( $a['status'] ) ? sanitize_key( (string) $a['status'] ) : '' ) ) {
				return ( (int) $a['snooze'] ) <=> ( (int) $b['snooze'] );
			}
			return ( (int) $b['when'] ) <=> ( (int) $a['when'] );
		}
	);
	return array_slice( $out, 0, $limit );
}

/**
 * Snoozed promises that wake within a week. Already-open ones are not listed.
 *
 * @param int $limit Max rows.
 * @return list<array<string, mixed>>
 */
function waking_snoozes( int $limit = 8 ): array {
	$now  = time();
	$stop = $now + ( 7 * DAY_IN_SECONDS );
	$out  = array();
	foreach ( index_rows() as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$status = isset( $row['status'] ) ? sanitize_key( (string) $row['status'] ) : 'open';
		$snooze = isset( $row['snooze'] ) ? (int) $row['snooze'] : 0;
		if ( 'snoozed' !== $status ) {
			continue;
		}
		if ( $snooze <= $now || $snooze > $stop ) {
			continue;
		}
		$out[] = $row;
	}
	usort(
		$out,
		static function ( $a, $b ) {
			return ( (int) $a['snooze'] ) <=> ( (int) $b['snooze'] );
		}
	);
	return array_slice( $out, 0, $limit );
}

/**
 * Next thirty site-timezone days, today first.
 *
 * @param int $window How many days, including today.
 * @param int $now    Unix now. 0 means time().
 * @return list<string> Y-m-d keys.
 */
function wake_day_keys( int $window = 30, int $now = 0 ): array {
	if ( $window < 1 ) {
		$window = 1;
	}
	if ( $window > WAKE_DAYS ) {
		$window = WAKE_DAYS;
	}
	$now  = $now > 0 ? $now : time();
	$tz   = wp_timezone();
	$noon = ( new \DateTimeImmutable( '@' . $now ) )->setTimezone( $tz )->setTime( 12, 0, 0 );
	$out  = array();
	for ( $i = 0; $i < $window; $i++ ) {
		$out[] = $noon->modify( '+' . $i . ' days' )->format( 'Y-m-d' );
	}
	return $out;
}

/**
 * Site-timezone day a snooze is set to wake. Empty when it is not snoozed.
 *
 * @param array<string, mixed> $row Index row.
 */
function row_wake_day( array $row ): string {
	$status = isset( $row['status'] ) ? sanitize_key( (string) $row['status'] ) : '';
	if ( 'snoozed' !== $status ) {
		return '';
	}
	$snooze = isset( $row['snooze'] ) ? (int) $row['snooze'] : 0;
	if ( $snooze <= 0 ) {
		return '';
	}
	return (string) wp_date( 'Y-m-d', $snooze );
}

/**
 * Short weekday for the calendar header. 0 is Sunday.
 *
 * @param int $day 0–6.
 */
function wake_weekday( int $day ): string {
	switch ( $day ) {
		case 0:
			return __( 'Sun', 'promise-keeper' );
		case 1:
			return __( 'Mon', 'promise-keeper' );
		case 2:
			return __( 'Tue', 'promise-keeper' );
		case 3:
			return __( 'Wed', 'promise-keeper' );
		case 4:
			return __( 'Thu', 'promise-keeper' );
		case 5:
			return __( 'Fri', 'promise-keeper' );
		case 6:
			return __( 'Sat', 'promise-keeper' );
		default:
			return '';
	}
}

/**
 * Heat 0–4 relative to the busiest wake day in the window.
 *
 * @param int $n   Count.
 * @param int $max Peak count.
 */
function wake_level( int $n, int $max ): int {
	if ( $n <= 0 || $max <= 0 ) {
		return 0;
	}
	$t = $n / $max;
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
 * Dashboard fill for a wake heat level.
 *
 * @param int $level 0–4.
 */
function wake_color( int $level ): string {
	switch ( $level ) {
		case 4:
			return '#fb7185';
		case 3:
			return '#e11d48';
		case 2:
			return '#9f1239';
		case 1:
			return '#4c0519';
		default:
			return '#1c1014';
	}
}

/**
 * @param array{day: string, n: int} $cell One day.
 */
function wake_note( array $cell ): string {
	$day = (string) $cell['day'];
	$n   = (int) $cell['n'];
	if ( $n <= 0 ) {
		return sprintf(
			/* translators: %s: Y-m-d */
			__( '%s is clear. Nothing wakes.', 'promise-keeper' ),
			$day
		);
	}
	return sprintf(
		/* translators: 1: Y-m-d, 2: snooze count */
		_n( '%1$s · %2$s snooze wakes.', '%1$s · %2$s snoozes wake.', $n, 'promise-keeper' ),
		$day,
		number_format_i18n( $n )
	);
}

/**
 * @param list<array{n: int}> $days Calendar cells.
 */
function wake_story( array $days ): string {
	$busy = 0;
	$n    = 0;
	foreach ( $days as $cell ) {
		$count = (int) $cell['n'];
		$n    += $count;
		if ( $count > 0 ) {
			++$busy;
		}
	}
	if ( $n < 1 ) {
		return __( 'Nothing is snoozed for the next thirty days. Either you are brave, or you never snooze.', 'promise-keeper' );
	}
	return sprintf(
		/* translators: 1: days with a wake, 2: snooze count */
		_n( '%1$s busy day in the next thirty. Click a square.', '%1$s busy days in the next thirty. Click a square.', $busy, 'promise-keeper' ),
		number_format_i18n( $busy )
	);
}

/**
 * Snoozes still sleeping, bucketed into the next thirty days. Capability-checked.
 *
 * @param int $now Unix now. 0 means time().
 * @return list<array{day: string, n: int, dow: int, label: string}>
 */
function wake_days( int $now = 0 ): array {
	$now    = $now > 0 ? $now : time();
	$keys   = wake_day_keys( WAKE_DAYS, $now );
	$counts = array_fill_keys( $keys, 0 );
	foreach ( index_rows() as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$status = isset( $row['status'] ) ? sanitize_key( (string) $row['status'] ) : '';
		$snooze = isset( $row['snooze'] ) ? (int) $row['snooze'] : 0;
		if ( 'snoozed' !== $status || $snooze <= $now ) {
			continue;
		}
		$id = isset( $row['post_id'] ) ? (int) $row['post_id'] : 0;
		if ( $id <= 0 || ! current_user_can( 'edit_post', $id ) ) {
			continue;
		}
		$day = row_wake_day( $row );
		if ( isset( $counts[ $day ] ) ) {
			++$counts[ $day ];
		}
	}
	$out = array();
	$tz  = wp_timezone();
	foreach ( $keys as $key ) {
		$stamp = ( new \DateTimeImmutable( $key . ' 12:00:00', $tz ) )->getTimestamp();
		$out[] = array(
			'day'   => $key,
			'n'     => (int) $counts[ $key ],
			'dow'   => (int) wp_date( 'w', $stamp ),
			'label' => (string) wp_date( 'j', $stamp ),
		);
	}
	return $out;
}

/**
 * Grid of the next thirty days. Escapes every text node. Never quotes a sentence.
 *
 * @param list<array{day: string, n: int, dow: int, label: string}> $days Cells. Empty means compute.
 */
function wake_markup( array $days = array() ): string {
	if ( array() === $days ) {
		$days = wake_days();
	}
	$max = 0;
	foreach ( $days as $cell ) {
		$n = (int) $cell['n'];
		if ( $n > $max ) {
			$max = $n;
		}
	}
	$start = (int) get_option( 'start_of_week', 0 );
	if ( $start < 0 || $start > 6 ) {
		$start = 0;
	}
	$today = (string) wp_date( 'Y-m-d' );
	$html  = '<div class="pk-cal-weekdays" aria-hidden="true">';
	for ( $i = 0; $i < 7; $i++ ) {
		$html .= '<span>' . esc_html( wake_weekday( ( $start + $i ) % 7 ) ) . '</span>';
	}
	$html .= '</div><div class="pk-cal" id="pk-wake-cal" role="grid">';
	$first = isset( $days[0]['dow'] ) ? (int) $days[0]['dow'] : $start;
	$pad   = ( $first - $start + 7 ) % 7;
	for ( $p = 0; $p < $pad; $p++ ) {
		$html .= '<span class="pk-cal-pad" aria-hidden="true"></span>';
	}
	foreach ( $days as $cell ) {
		$level = wake_level( (int) $cell['n'], $max );
		$note  = wake_note( $cell );
		$on    = ( $cell['day'] === $today ) ? ' is-on' : '';
		$html .= sprintf(
			'<button type="button" class="pk-cal-day%s" data-pk-wake-day="%s" data-pk-wake-n="%s" data-pk-wake-level="%s" data-pk-wake-note="%s" style="background:%s"><span>%s</span></button>',
			$on,
			esc_attr( (string) $cell['day'] ),
			esc_attr( (string) (int) $cell['n'] ),
			esc_attr( (string) $level ),
			esc_attr( $note ),
			esc_attr( wake_color( $level ) ),
			esc_html( (string) $cell['label'] )
		);
	}
	$html .= '</div>';
	return $html;
}

/**
 * Last thirty site-timezone days, oldest first, today last.
 *
 * @param int $window How many days, including today.
 * @param int $now    Unix now. 0 means time().
 * @return list<string> Y-m-d keys.
 */
function kept_day_keys( int $window = 30, int $now = 0 ): array {
	if ( $window < 1 ) {
		$window = 1;
	}
	if ( $window > KEPT_DAYS ) {
		$window = KEPT_DAYS;
	}
	$now  = $now > 0 ? $now : time();
	$tz   = wp_timezone();
	$noon = ( new \DateTimeImmutable( '@' . $now ) )->setTimezone( $tz )->setTime( 12, 0, 0 );
	$out  = array();
	for ( $i = $window - 1; $i >= 0; $i-- ) {
		$out[] = $noon->modify( '-' . $i . ' days' )->format( 'Y-m-d' );
	}
	return $out;
}

/**
 * Site-timezone day a promise was marked kept. Empty otherwise.
 *
 * @param array<string, mixed> $row Index row.
 */
function row_kept_day( array $row ): string {
	$status = isset( $row['status'] ) ? sanitize_key( (string) $row['status'] ) : '';
	if ( 'kept' !== $status ) {
		return '';
	}
	return row_acted_day( $row );
}

/**
 * Dashboard fill for a kept heat level.
 *
 * @param int $level 0–4.
 */
function kept_color( int $level ): string {
	switch ( $level ) {
		case 4:
			return '#2ee6c8';
		case 3:
			return '#14b8a6';
		case 2:
			return '#0f766e';
		case 1:
			return '#134e4a';
		default:
			return '#101c1c';
	}
}

/**
 * @param array{day: string, n: int} $cell One day.
 */
function kept_note( array $cell ): string {
	$day = (string) $cell['day'];
	$n   = (int) $cell['n'];
	if ( $n <= 0 ) {
		return sprintf(
			/* translators: %s: Y-m-d */
			__( '%s is quiet. Nothing kept.', 'promise-keeper' ),
			$day
		);
	}
	return sprintf(
		/* translators: 1: Y-m-d, 2: kept count */
		_n( '%1$s · %2$s promise kept.', '%1$s · %2$s promises kept.', $n, 'promise-keeper' ),
		$day,
		number_format_i18n( $n )
	);
}

/**
 * @param list<array{n: int}> $days Calendar cells.
 */
function kept_story( array $days ): string {
	$busy = 0;
	$n    = 0;
	foreach ( $days as $cell ) {
		$count = (int) $cell['n'];
		$n    += $count;
		if ( $count > 0 ) {
			++$busy;
		}
	}
	if ( $n < 1 ) {
		return __( 'Nothing kept in the last thirty days. The archive is waiting.', 'promise-keeper' );
	}
	return sprintf(
		/* translators: 1: days with a keep */
		_n( '%s busy day in the last thirty. Click a square.', '%s busy days in the last thirty. Click a square.', $busy, 'promise-keeper' ),
		number_format_i18n( $busy )
	);
}

/**
 * Keeps in the last thirty days. Capability-checked. Never quotes the sentence.
 *
 * @param int $now Unix now. 0 means time().
 * @return list<array{day: string, n: int, dow: int, label: string}>
 */
function kept_days( int $now = 0 ): array {
	$now    = $now > 0 ? $now : time();
	$keys   = kept_day_keys( KEPT_DAYS, $now );
	$counts = array_fill_keys( $keys, 0 );
	foreach ( index_rows() as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$id = isset( $row['post_id'] ) ? (int) $row['post_id'] : 0;
		if ( $id <= 0 || ! current_user_can( 'edit_post', $id ) ) {
			continue;
		}
		$day = row_kept_day( $row );
		if ( isset( $counts[ $day ] ) ) {
			++$counts[ $day ];
		}
	}
	$out = array();
	$tz  = wp_timezone();
	foreach ( $keys as $key ) {
		$stamp = ( new \DateTimeImmutable( $key . ' 12:00:00', $tz ) )->getTimestamp();
		$out[] = array(
			'day'   => $key,
			'n'     => (int) $counts[ $key ],
			'dow'   => (int) wp_date( 'w', $stamp ),
			'label' => (string) wp_date( 'j', $stamp ),
		);
	}
	return $out;
}

/**
 * Grid of the last thirty days. Escapes every text node. Never quotes a sentence.
 *
 * @param list<array{day: string, n: int, dow: int, label: string}> $days Cells. Empty means compute.
 */
function kept_markup( array $days = array() ): string {
	if ( array() === $days ) {
		$days = kept_days();
	}
	$max = 0;
	foreach ( $days as $cell ) {
		$n = (int) $cell['n'];
		if ( $n > $max ) {
			$max = $n;
		}
	}
	$start = (int) get_option( 'start_of_week', 0 );
	if ( $start < 0 || $start > 6 ) {
		$start = 0;
	}
	$today = (string) wp_date( 'Y-m-d' );
	$html  = '<div class="pk-cal-weekdays" aria-hidden="true">';
	for ( $i = 0; $i < 7; $i++ ) {
		$html .= '<span>' . esc_html( wake_weekday( ( $start + $i ) % 7 ) ) . '</span>';
	}
	$html .= '</div><div class="pk-cal" id="pk-kept-cal" role="grid">';
	$first = isset( $days[0]['dow'] ) ? (int) $days[0]['dow'] : $start;
	$pad   = ( $first - $start + 7 ) % 7;
	for ( $p = 0; $p < $pad; $p++ ) {
		$html .= '<span class="pk-cal-pad" aria-hidden="true"></span>';
	}
	foreach ( $days as $cell ) {
		$level = wake_level( (int) $cell['n'], $max );
		$note  = kept_note( $cell );
		$on    = ( $cell['day'] === $today ) ? ' is-today' : '';
		$html .= sprintf(
			'<button type="button" class="pk-cal-day%s" data-pk-kept-day="%s" data-pk-kept-n="%s" data-pk-kept-level="%s" data-pk-kept-note="%s" style="background:%s"><span>%s</span></button>',
			$on,
			esc_attr( (string) $cell['day'] ),
			esc_attr( (string) (int) $cell['n'] ),
			esc_attr( (string) $level ),
			esc_attr( $note ),
			esc_attr( kept_color( $level ) ),
			esc_html( (string) $cell['label'] )
		);
	}
	$html .= '</div>';
	return $html;
}

/**
 * Public category slugs on a post. Pages stay empty.
 *
 * @param int $post_id Post.
 * @return list<string>
 */
function post_topic_slugs( int $post_id ): array {
	if ( $post_id <= 0 ) {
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
		$slug = sanitize_title( (string) $term->slug );
		if ( '' === $slug || in_array( $slug, $out, true ) ) {
			continue;
		}
		$out[] = $slug;
	}
	return $out;
}

/**
 * Comma list for a row data attribute.
 *
 * @param int $post_id Post.
 */
function post_topic_attr( int $post_id ): string {
	$slugs = post_topic_slugs( $post_id );
	if ( ! $slugs ) {
		return '';
	}
	return implode( ',', $slugs );
}

/**
 * @param array{name: string, n: int, days: int} $item Topic row.
 */
function topic_note( array $item ): string {
	$name = isset( $item['name'] ) ? (string) $item['name'] : '';
	$n    = isset( $item['n'] ) ? (int) $item['n'] : 0;
	$days = isset( $item['days'] ) ? (int) $item['days'] : 0;
	return sprintf(
		/* translators: 1: category name, 2: open count, 3: overdue days */
		_n( '%1$s · %2$s open promise · %3$s days late.', '%1$s · %2$s open promises · %3$s days late.', $n, 'promise-keeper' ),
		$name,
		number_format_i18n( $n ),
		number_format_i18n( $days )
	);
}

/**
 * @param list<array{name: string}> $rows Topic rows.
 */
function topic_story( array $rows ): string {
	$n = count( $rows );
	if ( $n < 1 ) {
		return __( 'No categories on open promises yet. Tag a post, then scan.', 'promise-keeper' );
	}
	return sprintf(
		/* translators: %s: how many categories */
		_n( '%s category still owes a sequel. Click a bar.', '%s categories still owe a sequel. Click a bar.', $n, 'promise-keeper' ),
		number_format_i18n( $n )
	);
}

/**
 * Public categories on open promises the current user can edit. Derived, never stored.
 *
 * @return list<array{slug: string, name: string, n: int, days: int, note: string}>
 */
function topic_board( int $limit = 8 ): array {
	$limit = max( 1, min( TOPIC_MAX, $limit ) );
	$now   = time();
	$by    = array();
	foreach ( open_promises( 80 ) as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$id = isset( $row['post_id'] ) ? (int) $row['post_id'] : 0;
		if ( $id <= 0 || ! current_user_can( 'edit_post', $id ) ) {
			continue;
		}
		$when = isset( $row['when'] ) ? (int) $row['when'] : 0;
		$late = debt_days( $when, $now );
		foreach ( post_topic_slugs( $id ) as $slug ) {
			if ( ! isset( $by[ $slug ] ) ) {
				$term        = get_term_by( 'slug', $slug, 'category' );
				$by[ $slug ] = array(
					'slug' => $slug,
					'name' => ( $term instanceof \WP_Term ) ? sanitize_text_field( $term->name ) : $slug,
					'n'    => 0,
					'days' => 0,
					'note' => '',
				);
			}
			++$by[ $slug ]['n'];
			$by[ $slug ]['days'] += $late;
		}
	}
	$rows = array_values( $by );
	foreach ( $rows as $i => $item ) {
		$rows[ $i ]['note'] = topic_note( $item );
	}
	usort(
		$rows,
		static function ( $a, $b ) {
			$cmp = (int) $b['days'] <=> (int) $a['days'];
			if ( 0 !== $cmp ) {
				return $cmp;
			}
			return (int) $b['n'] <=> (int) $a['n'];
		}
	);
	return array_slice( $rows, 0, $limit );
}

/**
 * Horizontal bars of overdue days. Escapes every text node. Never quotes a sentence.
 *
 * @param list<array{slug: string, name: string, n: int, days: int, note: string}> $rows Board.
 */
function topic_markup( array $rows = array() ): string {
	if ( array() === $rows ) {
		$rows = topic_board();
	}
	$max = 1;
	foreach ( $rows as $item ) {
		$days = isset( $item['days'] ) ? (int) $item['days'] : 0;
		if ( $days > $max ) {
			$max = $days;
		}
	}
	$html = '<div class="pk-week pk-topics-bars" role="group" aria-label="' . esc_attr__( 'Open promises by category', 'promise-keeper' ) . '">';
	foreach ( $rows as $item ) {
		$slug = isset( $item['slug'] ) ? sanitize_title( (string) $item['slug'] ) : '';
		if ( '' === $slug ) {
			continue;
		}
		$name  = isset( $item['name'] ) ? (string) $item['name'] : $slug;
		$n     = isset( $item['n'] ) ? (int) $item['n'] : 0;
		$days  = isset( $item['days'] ) ? (int) $item['days'] : 0;
		$note  = isset( $item['note'] ) ? (string) $item['note'] : topic_note( $item );
		$pct   = timeline_height( $days, $max );
		$html .= sprintf(
			'<button type="button" class="pk-time" data-pk-topic="%1$s" data-pk-topic-note="%2$s"><span class="pk-time-bar" style="height: %3$s%%"></span><span class="pk-time-n">%4$s</span><span class="pk-time-label">%5$s</span></button>',
			esc_attr( $slug ),
			esc_attr( $note ),
			esc_attr( (string) $pct ),
			esc_html( number_format_i18n( $n ) ),
			esc_html( $name )
		);
	}
	$html .= '</div>';
	return $html;
}

/**
 * How long a keep took after the writing was published.
 *
 * @return list<string>
 */
function lag_keys(): array {
	return array( 'week', 'month', 'year', 'ancient' );
}

/**
 * @param int $days Days from publish to keep.
 */
function lag_from_days( int $days ): string {
	if ( $days < 7 ) {
		return 'week';
	}
	if ( $days < 30 ) {
		return 'month';
	}
	if ( $days < 365 ) {
		return 'year';
	}
	return 'ancient';
}

/**
 * Days between publish and keep. -1 when this row was not kept.
 *
 * @param array<string, mixed> $row Index row.
 */
function row_lag_days( array $row ): int {
	$status = isset( $row['status'] ) ? sanitize_key( (string) $row['status'] ) : '';
	if ( 'kept' !== $status ) {
		return -1;
	}
	$when  = isset( $row['when'] ) ? (int) $row['when'] : 0;
	$acted = isset( $row['acted'] ) ? (int) $row['acted'] : 0;
	if ( $when < 1 || $acted < 1 ) {
		return -1;
	}
	return max( 0, (int) floor( ( $acted - $when ) / DAY_IN_SECONDS ) );
}

/**
 * @param array<string, mixed> $row Index row.
 */
function row_lag_bucket( array $row ): string {
	$days = row_lag_days( $row );
	if ( $days < 0 ) {
		return '';
	}
	return lag_from_days( $days );
}

/**
 * @param string $key week, month, year, ancient.
 */
function lag_label( string $key ): string {
	switch ( $key ) {
		case 'month':
			return __( 'A month', 'promise-keeper' );
		case 'year':
			return __( 'A year', 'promise-keeper' );
		case 'ancient':
			return __( 'Years', 'promise-keeper' );
		default:
			return __( 'A week', 'promise-keeper' );
	}
}

/**
 * @param array{key?: string, n?: int, days?: int} $item Bucket.
 */
function lag_note( array $item ): string {
	$key  = isset( $item['key'] ) ? sanitize_key( (string) $item['key'] ) : 'week';
	$n    = isset( $item['n'] ) ? (int) $item['n'] : 0;
	$days = isset( $item['days'] ) ? (int) $item['days'] : 0;
	return sprintf(
		/* translators: 1: lag label, 2: kept count, 3: total days waited */
		_n( '%1$s · %2$s keep · %3$s days from writing to kept.', '%1$s · %2$s keeps · %3$s days from writing to kept.', $n, 'promise-keeper' ),
		lag_label( $key ),
		number_format_i18n( $n ),
		number_format_i18n( $days )
	);
}

/**
 * @param list<array{n?: int}> $rows Board.
 */
function lag_story( array $rows ): string {
	$n = 0;
	foreach ( $rows as $item ) {
		$n += isset( $item['n'] ) ? (int) $item['n'] : 0;
	}
	if ( $n < 1 ) {
		return __( 'No kept promises yet. Keep one, then see how long it took.', 'promise-keeper' );
	}
	return sprintf(
		/* translators: %s: how many kept promises */
		_n( '%s keep on the lag board. Click a bar to filter.', '%s keeps on the lag board. Click a bar to filter.', $n, 'promise-keeper' ),
		number_format_i18n( $n )
	);
}

/**
 * Kept promises grouped by how long they sat open. Derived, never stored, never the sentence.
 *
 * @return list<array{key: string, n: int, days: int, note: string}>
 */
function lag_board(): array {
	$by = array();
	foreach ( lag_keys() as $key ) {
		$by[ $key ] = array(
			'key'  => $key,
			'n'    => 0,
			'days' => 0,
			'note' => '',
		);
	}
	foreach ( index_rows() as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$id = isset( $row['post_id'] ) ? (int) $row['post_id'] : 0;
		if ( $id <= 0 || ! current_user_can( 'edit_post', $id ) ) {
			continue;
		}
		$key = row_lag_bucket( $row );
		if ( '' === $key || ! isset( $by[ $key ] ) ) {
			continue;
		}
		++$by[ $key ]['n'];
		$by[ $key ]['days'] += row_lag_days( $row );
	}
	$out = array();
	foreach ( lag_keys() as $key ) {
		if ( $by[ $key ]['n'] < 1 ) {
			continue;
		}
		$by[ $key ]['note'] = lag_note( $by[ $key ] );
		$out[]              = $by[ $key ];
	}
	return $out;
}

/**
 * Lag bars. Escapes every text node. Never quotes a sentence.
 *
 * @param list<array{key: string, n: int, days: int, note: string}> $rows Board.
 */
function lag_markup( array $rows = array() ): string {
	if ( array() === $rows ) {
		$rows = lag_board();
	}
	$max = 1;
	foreach ( $rows as $item ) {
		$n = isset( $item['n'] ) ? (int) $item['n'] : 0;
		if ( $n > $max ) {
			$max = $n;
		}
	}
	$html = '<div class="pk-week pk-lag-bars" id="pk-lag-bars" role="group" aria-label="' . esc_attr__( 'Kept promises by how long they waited', 'promise-keeper' ) . '">';
	foreach ( $rows as $item ) {
		$key = isset( $item['key'] ) ? sanitize_key( (string) $item['key'] ) : '';
		if ( ! in_array( $key, lag_keys(), true ) ) {
			continue;
		}
		$n     = isset( $item['n'] ) ? (int) $item['n'] : 0;
		$note  = isset( $item['note'] ) ? (string) $item['note'] : lag_note( $item );
		$pct   = timeline_height( $n, $max );
		$html .= sprintf(
			'<button type="button" class="pk-time" data-pk-lag-bar="%1$s" data-pk-lag-note="%2$s"><span class="pk-time-bar" style="height: %3$s%%"></span><span class="pk-time-n">%4$s</span><span class="pk-time-label">%5$s</span></button>',
			esc_attr( $key ),
			esc_attr( $note ),
			esc_attr( (string) $pct ),
			esc_html( number_format_i18n( $n ) ),
			esc_html( lag_label( $key ) )
		);
	}
	$html .= '</div>';
	return $html;
}

/**
 * Average days from writing to kept.
 *
 * @param int $days Sum of lag days.
 * @param int $n    How many keeps.
 */
function speed_avg( int $days, int $n ): int {
	if ( $n < 1 ) {
		return 0;
	}
	return (int) floor( $days / $n );
}

/**
 * @param array{name?: string, n?: int, avg?: int} $item Author row.
 */
function speed_note( array $item ): string {
	$name = isset( $item['name'] ) ? (string) $item['name'] : '';
	$n    = isset( $item['n'] ) ? (int) $item['n'] : 0;
	$avg  = isset( $item['avg'] ) ? (int) $item['avg'] : 0;
	return sprintf(
		/* translators: 1: author name, 2: keep count, 3: average days */
		_n( '%1$s · %2$s keep · %3$s days on average.', '%1$s · %2$s keeps · %3$s days on average.', $n, 'promise-keeper' ),
		$name,
		number_format_i18n( $n ),
		number_format_i18n( $avg )
	);
}

/**
 * @param list<array{n?: int}> $rows Board.
 */
function speed_story( array $rows ): string {
	$n = count( $rows );
	if ( $n < 1 ) {
		return __( 'No kept promises yet. Keep one, then see who is fast.', 'promise-keeper' );
	}
	return sprintf(
		/* translators: %s: how many authors */
		_n( '%s byline on the keep-speed board. Click a bar.', '%s bylines on the keep-speed board. Click a bar.', $n, 'promise-keeper' ),
		number_format_i18n( $n )
	);
}

/**
 * Kept promises grouped by byline and average lag. Derived, never stored, never the sentence.
 *
 * @return list<array{id: int, name: string, n: int, days: int, avg: int, note: string}>
 */
function speed_board( int $limit = 8 ): array {
	$limit = max( 1, min( SPEED_MAX, $limit ) );
	$by    = array();
	foreach ( index_rows() as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$post_id = isset( $row['post_id'] ) ? (int) $row['post_id'] : 0;
		if ( $post_id <= 0 || ! current_user_can( 'edit_post', $post_id ) ) {
			continue;
		}
		$days = row_lag_days( $row );
		if ( $days < 0 ) {
			continue;
		}
		$author = row_author( $row );
		$id     = (int) $author['id'];
		if ( $id <= 0 ) {
			continue;
		}
		if ( ! isset( $by[ $id ] ) ) {
			$by[ $id ] = array(
				'id'   => $id,
				'name' => '' !== $author['name'] ? $author['name'] : (string) $id,
				'n'    => 0,
				'days' => 0,
				'avg'  => 0,
				'note' => '',
			);
		}
		++$by[ $id ]['n'];
		$by[ $id ]['days'] += $days;
	}
	$out = array();
	foreach ( $by as $item ) {
		$item['avg']  = speed_avg( (int) $item['days'], (int) $item['n'] );
		$item['note'] = speed_note( $item );
		$out[]        = $item;
	}
	usort(
		$out,
		static function ( $a, $b ) {
			$cmp = (int) $b['avg'] <=> (int) $a['avg'];
			if ( 0 !== $cmp ) {
				return $cmp;
			}
			return (int) $b['n'] <=> (int) $a['n'];
		}
	);
	return array_slice( $out, 0, $limit );
}

/**
 * Keep-speed bars. Escapes every text node. Never quotes a sentence.
 *
 * @param list<array{id: int, name: string, n: int, avg: int, note: string}> $rows Board.
 */
function speed_markup( array $rows = array() ): string {
	if ( array() === $rows ) {
		$rows = speed_board();
	}
	$max = 1;
	foreach ( $rows as $item ) {
		$avg = isset( $item['avg'] ) ? (int) $item['avg'] : 0;
		if ( $avg > $max ) {
			$max = $avg;
		}
	}
	$html = '<div class="pk-week pk-speed-bars" id="pk-speed-bars" role="group" aria-label="' . esc_attr__( 'Kept promises by how fast the byline kept them', 'promise-keeper' ) . '">';
	foreach ( $rows as $item ) {
		$id = isset( $item['id'] ) ? (int) $item['id'] : 0;
		if ( $id <= 0 ) {
			continue;
		}
		$name  = isset( $item['name'] ) ? (string) $item['name'] : (string) $id;
		$avg   = isset( $item['avg'] ) ? (int) $item['avg'] : 0;
		$note  = isset( $item['note'] ) ? (string) $item['note'] : speed_note( $item );
		$pct   = timeline_height( $avg, $max );
		$html .= sprintf(
			'<button type="button" class="pk-time" data-pk-speed="%1$s" data-pk-speed-note="%2$s"><span class="pk-time-bar" style="height: %3$s%%"></span><span class="pk-time-n">%4$s</span><span class="pk-time-label">%5$s</span></button>',
			esc_attr( (string) $id ),
			esc_attr( $note ),
			esc_attr( (string) $pct ),
			esc_html( number_format_i18n( $avg ) ),
			esc_html( $name )
		);
	}
	$html .= '</div>';
	return $html;
}

/**
 * @param array{title?: string, origin_title?: string} $item Draft row.
 */
function waiting_note( array $item ): string {
	$title  = isset( $item['title'] ) ? (string) $item['title'] : '';
	$origin = isset( $item['origin_title'] ) ? (string) $item['origin_title'] : '';
	return sprintf(
		/* translators: 1: follow-up title, 2: original post title */
		__( '%1$s is still a draft for %2$s.', 'promise-keeper' ),
		$title,
		$origin
	);
}

/**
 * @param list<array{title: string}> $rows Draft rows.
 */
function waiting_story( array $rows ): string {
	$n = count( $rows );
	if ( $n < 1 ) {
		return __( 'No follow-up drafts are waiting. Open one from an open promise.', 'promise-keeper' );
	}
	return sprintf(
		/* translators: %s: how many unpublished follow-ups */
		_n( '%s follow-up draft is still unpublished. Click a row.', '%s follow-up drafts are still unpublished. Click a row.', $n, 'promise-keeper' ),
		number_format_i18n( $n )
	);
}

/**
 * Unpublished follow-ups for open promises the current user can edit. Titles only.
 *
 * @return list<array{id: int, origin: int, title: string, origin_title: string, edit: string, status: string, note: string}>
 */
function waiting_drafts( int $limit = 8 ): array {
	$limit = max( 1, min( WAITING_MAX, $limit ) );
	$items = array();
	$seen  = array();
	foreach ( open_promises( 80 ) as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$origin = isset( $row['post_id'] ) ? (int) $row['post_id'] : 0;
		$follow = isset( $row['follow'] ) ? absint( $row['follow'] ) : 0;
		if ( $origin <= 0 || $follow <= 0 || isset( $seen[ $follow ] ) ) {
			continue;
		}
		if ( ! current_user_can( 'edit_post', $origin ) ) {
			continue;
		}
		$post = get_post( $follow );
		if ( ! $post instanceof \WP_Post ) {
			continue;
		}
		if ( ! in_array( $post->post_status, array( 'draft', 'pending', 'future' ), true ) ) {
			continue;
		}
		$seen[ $follow ] = true;
		$item            = array(
			'id'           => $follow,
			'origin'       => $origin,
			'title'        => get_the_title( $post ),
			'origin_title' => isset( $row['title'] ) ? (string) $row['title'] : get_the_title( $origin ),
			'edit'         => (string) get_edit_post_link( $follow, 'raw' ),
			'status'       => (string) $post->post_status,
			'note'         => '',
		);
		$item['note']    = waiting_note( $item );
		$items[]         = $item;
		if ( count( $items ) >= $limit ) {
			break;
		}
	}
	return $items;
}

/**
 * List of waiting drafts. Escapes every text node. Never quotes a sentence.
 *
 * @param list<array{id: int, title: string, origin_title: string, note: string}> $rows Board.
 */
function waiting_markup( array $rows = array() ): string {
	if ( array() === $rows ) {
		$rows = waiting_drafts();
	}
	$html = '<ul class="pk-score" id="pk-waiting-list">';
	foreach ( $rows as $item ) {
		$id = isset( $item['id'] ) ? (int) $item['id'] : 0;
		if ( $id <= 0 ) {
			continue;
		}
		$title  = isset( $item['title'] ) ? (string) $item['title'] : '';
		$origin = isset( $item['origin_title'] ) ? (string) $item['origin_title'] : '';
		$note   = isset( $item['note'] ) ? (string) $item['note'] : waiting_note( $item );
		$html  .= sprintf(
			'<li><button type="button" class="pk-score-btn" data-pk-waiting-id="%1$s" data-pk-waiting-note="%2$s"><span>%3$s</span><span>%4$s</span></button></li>',
			esc_attr( (string) $id ),
			esc_attr( $note ),
			esc_html( $title ),
			esc_html( $origin )
		);
	}
	$html .= '</ul>';
	return $html;
}

/**
 * Whitespace tokens after stripping tags. Works for English and Persian.
 *
 * @param int $post_id Post.
 */
function post_word_count( int $post_id ): int {
	$post = get_post( $post_id );
	if ( ! $post instanceof \WP_Post ) {
		return 0;
	}
	$text = trim( wp_strip_all_tags( (string) $post->post_content ) );
	if ( '' === $text ) {
		return 0;
	}
	$parts = preg_split( '/\s+/u', $text );
	if ( ! is_array( $parts ) ) {
		return 0;
	}
	return count( array_filter( $parts ) );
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
 * Vertical slot. More overdue days sit higher.
 *
 * @param int $days     Overdue days.
 * @param int $max_days Largest overdue total on the board.
 */
function plot_y( int $days, int $max_days ): int {
	$max_days = max( 1, $max_days );
	$days     = max( 0, min( $days, $max_days ) );
	return 232 - (int) round( ( $days / $max_days ) * 200 );
}

/**
 * @param array{title?: string, words?: int, days?: int, n?: int} $item Dot.
 */
function plot_note( array $item ): string {
	$title = isset( $item['title'] ) ? (string) $item['title'] : '';
	$words = isset( $item['words'] ) ? (int) $item['words'] : 0;
	$days  = isset( $item['days'] ) ? (int) $item['days'] : 0;
	$n     = isset( $item['n'] ) ? (int) $item['n'] : 0;
	return sprintf(
		/* translators: 1: post title, 2: open count, 3: word count, 4: overdue days */
		_n( '%1$s · %2$s open promise · %3$s words · %4$s days late.', '%1$s · %2$s open promises · %3$s words · %4$s days late.', $n, 'promise-keeper' ),
		$title,
		number_format_i18n( max( 1, $n ) ),
		number_format_i18n( $words ),
		number_format_i18n( $days )
	);
}

/**
 * @param list<array{id: int}> $rows Dots.
 */
function plot_story( array $rows ): string {
	$n = count( $rows );
	if ( $n < 1 ) {
		return __( 'No open writing to plot yet. Scan, then wait.', 'promise-keeper' );
	}
	return sprintf(
		/* translators: %s: how many posts */
		_n( '%s post on a words-versus-overdue map. Click a dot to filter.', '%s posts on a words-versus-overdue map. Click a dot to filter.', $n, 'promise-keeper' ),
		number_format_i18n( $n )
	);
}

/**
 * Open posts as words vs overdue days. One dot per post. Derived, never stored, never the sentence.
 *
 * @return list<array{id: int, title: string, words: int, days: int, n: int, x: int, y: int, note: string}>
 */
function plot_points( int $limit = 12 ): array {
	$limit = max( 1, min( PLOT_MAX, $limit ) );
	$now   = time();
	$by    = array();
	foreach ( open_promises( 80 ) as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$id = isset( $row['post_id'] ) ? (int) $row['post_id'] : 0;
		if ( $id <= 0 || ! current_user_can( 'edit_post', $id ) ) {
			continue;
		}
		$words = post_word_count( $id );
		if ( $words < 1 ) {
			continue;
		}
		$when = isset( $row['when'] ) ? (int) $row['when'] : 0;
		$days = debt_days( $when, $now );
		if ( ! isset( $by[ $id ] ) ) {
			$by[ $id ] = array(
				'id'    => $id,
				'title' => isset( $row['title'] ) ? (string) $row['title'] : get_the_title( $id ),
				'words' => $words,
				'days'  => $days,
				'n'     => 0,
			);
		}
		++$by[ $id ]['n'];
		if ( $days > (int) $by[ $id ]['days'] ) {
			$by[ $id ]['days'] = $days;
		}
	}
	$raw = array_values( $by );
	usort(
		$raw,
		static function ( $a, $b ) {
			$cmp = (int) $b['days'] <=> (int) $a['days'];
			if ( 0 !== $cmp ) {
				return $cmp;
			}
			return (int) $b['n'] <=> (int) $a['n'];
		}
	);
	$raw   = array_slice( $raw, 0, $limit );
	$max_w = 1;
	$max_d = 1;
	foreach ( $raw as $item ) {
		if ( (int) $item['words'] > $max_w ) {
			$max_w = (int) $item['words'];
		}
		if ( (int) $item['days'] > $max_d ) {
			$max_d = (int) $item['days'];
		}
	}
	$out = array();
	foreach ( $raw as $item ) {
		$item['x']    = plot_x( (int) $item['words'], $max_w );
		$item['y']    = plot_y( (int) $item['days'], $max_d );
		$item['note'] = plot_note( $item );
		$out[]        = $item;
	}
	return $out;
}

/**
 * Scatter SVG. Escapes every text node. Never quotes a sentence.
 *
 * @param list<array{id: int, title: string, words: int, days: int, x: int, y: int, note: string}> $rows Dots.
 */
function plot_svg( array $rows = array() ): string {
	if ( array() === $rows ) {
		$rows = plot_points();
	}
	$svg  = '<svg class="pk-plot" id="pk-plot-svg" viewBox="0 0 640 260" width="100%" height="260" role="img">';
	$svg .= '<title>' . esc_html__( 'Words versus overdue days', 'promise-keeper' ) . '</title>';
	$svg .= '<line x1="56" y1="232" x2="616" y2="232" stroke="rgba(255,255,255,0.18)" />';
	$svg .= '<line x1="56" y1="32" x2="56" y2="232" stroke="rgba(255,255,255,0.18)" />';
	$svg .= '<line x1="56" y1="132" x2="616" y2="132" stroke="rgba(255,255,255,0.06)" />';
	$svg .= '<text x="320" y="252" text-anchor="middle" fill="#c9a8b0" font-size="12">' . esc_html__( 'Words →', 'promise-keeper' ) . '</text>';
	$svg .= '<text x="18" y="40" fill="#c9a8b0" font-size="12">' . esc_html__( '↑ days', 'promise-keeper' ) . '</text>';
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
			'<circle class="pk-plot-dot" r="9" cx="%1$s" cy="%2$s" data-pk-plot-id="%3$s" data-pk-plot-title="%4$s" data-pk-plot-note="%5$s"><title>%6$s</title></circle>',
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
 * How often each phrase appears on the open list.
 *
 * @param list<array<string, mixed>> $rows Open rows.
 * @return array<string, int>
 */
function phrase_counts( array $rows ): array {
	$out = array();
	foreach ( $rows as $row ) {
		$phrase = isset( $row['phrase'] ) ? trim( (string) $row['phrase'] ) : '';
		if ( '' === $phrase ) {
			continue;
		}
		if ( ! isset( $out[ $phrase ] ) ) {
			$out[ $phrase ] = 0;
		}
		++$out[ $phrase ];
	}
	arsort( $out, SORT_NUMERIC );
	return $out;
}

/**
 * Author id and display name for an index row.
 *
 * @param array<string, mixed> $row Index row.
 * @return array{id: int, name: string}
 */
function row_author( array $row ): array {
	$id = isset( $row['author'] ) ? (int) $row['author'] : 0;
	if ( $id <= 0 ) {
		$post = get_post( (int) $row['post_id'] );
		$id   = $post instanceof \WP_Post ? (int) $post->post_author : 0;
	}
	$name = isset( $row['author_name'] ) ? trim( (string) $row['author_name'] ) : '';
	if ( '' === $name && $id > 0 ) {
		$name = (string) get_the_author_meta( 'display_name', $id );
	}
	return array(
		'id'   => $id,
		'name' => $name,
	);
}

/**
 * Distinct authors on the current open list.
 *
 * @param list<array<string, mixed>> $rows Open rows.
 * @return array<int, string> Author id => name.
 */
function authors_in_rows( array $rows ): array {
	$out = array();
	foreach ( $rows as $row ) {
		$author = row_author( $row );
		if ( $author['id'] <= 0 ) {
			continue;
		}
		$out[ $author['id'] ] = '' !== $author['name'] ? $author['name'] : (string) $author['id'];
	}
	asort( $out, SORT_NATURAL | SORT_FLAG_CASE );
	return $out;
}

/**
 * @param list<array<string, mixed>> $rows Open rows.
 * @return array{fresh: int, aging: int, ancient: int}
 */
function age_counts( array $rows ): array {
	$counts = array(
		'fresh'   => 0,
		'aging'   => 0,
		'ancient' => 0,
	);
	foreach ( $rows as $row ) {
		$bucket = age_bucket( (int) $row['when'] );
		if ( isset( $counts[ $bucket ] ) ) {
			++$counts[ $bucket ];
		}
	}
	return $counts;
}

/**
 * Post or page for an index row. Missing type falls back to the post object.
 *
 * @param array<string, mixed> $row Index row.
 */
function row_type( array $row ): string {
	$type = isset( $row['type'] ) ? sanitize_key( (string) $row['type'] ) : '';
	if ( in_array( $type, array( 'post', 'page' ), true ) ) {
		return $type;
	}
	$post = get_post( (int) $row['post_id'] );
	if ( $post instanceof \WP_Post && 'page' === $post->post_type ) {
		return 'page';
	}
	return 'post';
}

/**
 * @param string $type post or page.
 */
function type_label( string $type ): string {
	if ( 'page' === $type ) {
		return __( 'Pages', 'promise-keeper' );
	}
	return __( 'Posts', 'promise-keeper' );
}

/**
 * @param list<array<string, mixed>> $rows Open or archive rows.
 * @return array{post: int, page: int}
 */
function type_counts( array $rows ): array {
	$out = array(
		'post' => 0,
		'page' => 0,
	);
	foreach ( $rows as $row ) {
		$type = row_type( $row );
		if ( isset( $out[ $type ] ) ) {
			++$out[ $type ];
		}
	}
	return $out;
}

/**
 * Publication year in the site timezone.
 *
 * @param array<string, mixed> $row Index row.
 */
function row_year( array $row ): int {
	$when = isset( $row['when'] ) ? (int) $row['when'] : 0;
	if ( $when <= 0 ) {
		return 0;
	}
	return (int) wp_date( 'Y', $when );
}

/**
 * @param list<array<string, mixed>> $rows Open rows.
 * @return array<int, int> Year => count.
 */
function year_counts( array $rows ): array {
	$out = array();
	foreach ( $rows as $row ) {
		$year = row_year( $row );
		if ( $year < 1970 ) {
			continue;
		}
		if ( ! isset( $out[ $year ] ) ) {
			$out[ $year ] = 0;
		}
		++$out[ $year ];
	}
	ksort( $out, SORT_NUMERIC );
	return $out;
}

/**
 * Publication year-month in the site timezone, like 2019-03.
 *
 * @param array<string, mixed> $row Index row.
 */
function row_month( array $row ): string {
	$when = isset( $row['when'] ) ? (int) $row['when'] : 0;
	if ( $when <= 0 ) {
		return '';
	}
	$month = (string) wp_date( 'Y-m', $when );
	return preg_match( '/^\d{4}-\d{2}$/', $month ) ? $month : '';
}

/**
 * @param list<array<string, mixed>> $rows Open rows.
 * @return array<string, int> Year-month => count.
 */
function month_counts( array $rows ): array {
	$out = array();
	foreach ( $rows as $row ) {
		$month = row_month( $row );
		if ( '' === $month ) {
			continue;
		}
		if ( ! isset( $out[ $month ] ) ) {
			$out[ $month ] = 0;
		}
		++$out[ $month ];
	}
	ksort( $out, SORT_STRING );
	return $out;
}

/**
 * Tallest month on the timeline, so bars can scale.
 *
 * @param array<string, int> $counts Year-month => n.
 */
function timeline_max( array $counts ): int {
	$max = 0;
	foreach ( $counts as $n ) {
		$n = (int) $n;
		if ( $n > $max ) {
			$max = $n;
		}
	}
	return $max;
}

/**
 * Bar height 12–100 so a lonely promise still shows.
 *
 * @param int $n   Count.
 * @param int $max Peak count.
 */
function timeline_height( int $n, int $max ): int {
	if ( $n <= 0 || $max <= 0 ) {
		return 12;
	}
	$pct = (int) round( ( $n / $max ) * 100 );
	if ( $pct < 12 ) {
		return 12;
	}
	if ( $pct > 100 ) {
		return 100;
	}
	return $pct;
}

/**
 * Seven site-timezone calendar days, oldest first, ending today.
 *
 * @param int $now Unix now. 0 means time().
 * @return list<string> Y-m-d keys.
 */
function week_day_keys( int $now = 0 ): array {
	$now  = $now > 0 ? $now : time();
	$tz   = wp_timezone();
	$noon = ( new \DateTimeImmutable( '@' . $now ) )->setTimezone( $tz )->setTime( 12, 0, 0 );
	$out  = array();
	for ( $i = 6; $i >= 0; $i-- ) {
		$out[] = $noon->modify( '-' . $i . ' days' )->format( 'Y-m-d' );
	}
	return $out;
}

/**
 * Start of the oldest day on the week strip.
 *
 * @param int $now Unix now. 0 means time().
 */
function week_since( int $now = 0 ): int {
	$now   = $now > 0 ? $now : time();
	$keys  = week_day_keys( $now );
	$first = isset( $keys[0] ) ? (string) $keys[0] : '';
	if ( '' === $first ) {
		return $now - ( 7 * DAY_IN_SECONDS );
	}
	$start = new \DateTimeImmutable( $first . ' 00:00:00', wp_timezone() );
	return (int) $start->getTimestamp();
}

/**
 * Site-timezone day an action was taken.
 *
 * @param array<string, mixed> $row Index row.
 */
function row_acted_day( array $row ): string {
	$acted = isset( $row['acted'] ) ? (int) $row['acted'] : 0;
	if ( $acted <= 0 ) {
		return '';
	}
	return (string) wp_date( 'Y-m-d', $acted );
}

/**
 * Kept counts for each of the last seven days. Capability-checked.
 *
 * @param int $now Unix now. 0 means time().
 * @return array<string, int> Y-m-d => n.
 */
function week_kept_days( int $now = 0 ): array {
	$now    = $now > 0 ? $now : time();
	$keys   = week_day_keys( $now );
	$counts = array_fill_keys( $keys, 0 );
	foreach ( index_rows() as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$status = isset( $row['status'] ) ? sanitize_key( (string) $row['status'] ) : '';
		if ( 'kept' !== $status ) {
			continue;
		}
		$id = isset( $row['post_id'] ) ? (int) $row['post_id'] : 0;
		if ( $id <= 0 || ! current_user_can( 'edit_post', $id ) ) {
			continue;
		}
		$day = row_acted_day( $row );
		if ( isset( $counts[ $day ] ) ) {
			++$counts[ $day ];
		}
	}
	return $counts;
}

/**
 * Recent keep / dismiss / snooze / reopen the current user can still edit.
 *
 * @param int $limit Max rows.
 * @param int $now   Unix now. 0 means time().
 * @return list<array<string, mixed>>
 */
function week_actions( int $limit = 8, int $now = 0 ): array {
	$now   = $now > 0 ? $now : time();
	$since = week_since( $now );
	$out   = array();
	foreach ( index_rows() as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$acted = isset( $row['acted'] ) ? (int) $row['acted'] : 0;
		if ( $acted < $since || $acted > $now ) {
			continue;
		}
		$id = isset( $row['post_id'] ) ? (int) $row['post_id'] : 0;
		if ( $id <= 0 || ! current_user_can( 'edit_post', $id ) ) {
			continue;
		}
		$status = isset( $row['status'] ) ? sanitize_key( (string) $row['status'] ) : '';
		if ( ! in_array( $status, array( 'kept', 'dismissed', 'snoozed', 'open' ), true ) ) {
			continue;
		}
		$out[] = $row;
	}
	usort(
		$out,
		static function ( $a, $b ) {
			return ( (int) $b['acted'] ) <=> ( (int) $a['acted'] );
		}
	);
	return array_slice( $out, 0, $limit );
}

/**
 * One-line joke about how many promises were kept this week.
 *
 * @param array<string, int> $days Y-m-d => kept count.
 */
function week_story( array $days ): string {
	$n = 0;
	foreach ( $days as $count ) {
		$n += (int) $count;
	}
	if ( $n < 1 ) {
		return __( 'No promises marked kept this week. The archive is watching.', 'promise-keeper' );
	}
	return sprintf(
		/* translators: %s: how many promises were kept this week */
		_n( 'You kept %s promise this week. The archive noticed.', 'You kept %s promises this week. The archive noticed.', $n, 'promise-keeper' ),
		number_format_i18n( $n )
	);
}

/**
 * Open promises that crossed a year old in the last seven days.
 *
 * @param int $limit Max rows.
 * @param int $now   Unix now. 0 means time().
 * @return list<array<string, mixed>>
 */
function ancient_this_week( int $limit = 4, int $now = 0 ): array {
	$now   = $now > 0 ? $now : time();
	$young = $now - ( 365 * DAY_IN_SECONDS );
	$old   = $now - ( 372 * DAY_IN_SECONDS );
	$out   = array();
	foreach ( open_promises( 80 ) as $row ) {
		$when = isset( $row['when'] ) ? (int) $row['when'] : 0;
		if ( $when > $young || $when <= $old ) {
			continue;
		}
		$id = isset( $row['post_id'] ) ? (int) $row['post_id'] : 0;
		if ( $id <= 0 || ! current_user_can( 'edit_post', $id ) ) {
			continue;
		}
		$out[] = $row;
		if ( count( $out ) >= $limit ) {
			break;
		}
	}
	return $out;
}

/**
 * Oldest open promise, or an empty array.
 *
 * @return array<string, mixed>
 */
function oldest_open(): array {
	$rows = open_promises( 1 );
	return $rows ? $rows[0] : array();
}

/**
 * Whole days a promise has been sitting around.
 */
function debt_days( int $when, int $now = 0 ): int {
	$now = $now > 0 ? $now : time();
	if ( $when <= 0 || $when > $now ) {
		return 0;
	}
	return (int) floor( ( $now - $when ) / DAY_IN_SECONDS );
}

/**
 * Open pile versus kept, in days. Dismissed does not buy integrity.
 *
 * @return array{open: int, kept: int, days: int, max: int, index: int, pyramid: array{fresh: int, aging: int, ancient: int}}
 */
function debt_tally(): array {
	$now     = time();
	$open    = 0;
	$kept    = 0;
	$days    = 0;
	$max     = 0;
	$pyramid = array(
		'fresh'   => 0,
		'aging'   => 0,
		'ancient' => 0,
	);
	foreach ( index_rows() as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$status = isset( $row['status'] ) ? sanitize_key( (string) $row['status'] ) : 'open';
		$snooze = isset( $row['snooze'] ) ? (int) $row['snooze'] : 0;
		$when   = isset( $row['when'] ) ? (int) $row['when'] : 0;
		if ( 'kept' === $status ) {
			++$kept;
			continue;
		}
		if ( 'dismissed' === $status ) {
			continue;
		}
		if ( 'snoozed' === $status && $snooze > $now ) {
			continue;
		}
		++$open;
		$late  = debt_days( $when, $now );
		$days += $late;
		if ( $late > $max ) {
			$max = $late;
		}
		$bucket = age_bucket( $when );
		if ( isset( $pyramid[ $bucket ] ) ) {
			++$pyramid[ $bucket ];
		}
	}
	$den   = $open + $kept;
	$index = $den > 0 ? (int) round( ( $kept / $den ) * 100 ) : 100;
	if ( $index < 0 ) {
		$index = 0;
	}
	if ( $index > 100 ) {
		$index = 100;
	}
	return array(
		'open'    => $open,
		'kept'    => $kept,
		'days'    => $days,
		'max'     => $max,
		'index'   => $index,
		'pyramid' => $pyramid,
	);
}

/**
 * Witty readout for the kept ratio.
 */
function debt_label( int $index ): string {
	if ( $index >= 90 ) {
		return __( 'A clean slate. For now.', 'promise-keeper' );
	}
	if ( $index >= 60 ) {
		return __( 'Mostly a person of your word.', 'promise-keeper' );
	}
	if ( $index >= 30 ) {
		return __( 'Keeping some, forgetting more.', 'promise-keeper' );
	}
	return __( 'Next week is a lifestyle.', 'promise-keeper' );
}

/**
 * @param array{open: int, days: int} $tally Debt numbers.
 */
function debt_story( array $tally ): string {
	$open = isset( $tally['open'] ) ? (int) $tally['open'] : 0;
	$days = isset( $tally['days'] ) ? (int) $tally['days'] : 0;
	return sprintf(
		/* translators: 1: open promises, 2: total overdue days */
		_n( '%1$s open promise, %2$s days of next-week.', '%1$s open promises, %2$s days of next-week.', $open, 'promise-keeper' ),
		number_format_i18n( $open ),
		number_format_i18n( $days )
	);
}

/**
 * Age pyramid buttons. Escapes every text node.
 *
 * @param array{fresh?: int, aging?: int, ancient?: int} $pyramid Counts.
 */
function debt_bars( array $pyramid ): string {
	$max  = 1;
	$html = '<div class="pk-debt-bars pk-week" role="group" aria-label="' . esc_attr__( 'Open promises by age', 'promise-keeper' ) . '">';
	foreach ( array( 'fresh', 'aging', 'ancient' ) as $bucket ) {
		$n = isset( $pyramid[ $bucket ] ) ? max( 0, (int) $pyramid[ $bucket ] ) : 0;
		if ( $n > $max ) {
			$max = $n;
		}
	}
	foreach ( array( 'fresh', 'aging', 'ancient' ) as $bucket ) {
		$n     = isset( $pyramid[ $bucket ] ) ? max( 0, (int) $pyramid[ $bucket ] ) : 0;
		$pct   = timeline_height( $n, $max );
		$html .= sprintf(
			'<button type="button" class="pk-time" data-pk-debt-bar="%1$s"><span class="pk-time-bar" style="height: %2$s%%"></span><span class="pk-time-n">%3$s</span><span class="pk-time-label">%4$s</span></button>',
			esc_attr( $bucket ),
			esc_attr( (string) $pct ),
			esc_html( number_format_i18n( $n ) ),
			esc_html( age_bucket_label( $bucket ) )
		);
	}
	$html .= '</div>';
	return $html;
}

/**
 * Totals for the shareable postcard. Site name is stripped, then escaped on output.
 *
 * @param array<string, mixed> $tally Debt numbers. Empty means compute.
 * @param string               $site  Optional site title for tests.
 * @return array{site: string, open: int, kept: int, days: int, index: int, label: string, story: string, pyramid: array{fresh: int, aging: int, ancient: int}}
 */
function share_payload( array $tally = array(), string $site = '' ): array {
	if ( array() === $tally ) {
		$tally = debt_tally();
	}
	if ( '' === $site ) {
		$site = wp_strip_all_tags( (string) get_bloginfo( 'name' ) );
	}
	$index = isset( $tally['index'] ) ? (int) $tally['index'] : 0;
	if ( $index < 0 ) {
		$index = 0;
	}
	if ( $index > 100 ) {
		$index = 100;
	}
	$open    = isset( $tally['open'] ) ? (int) $tally['open'] : 0;
	$days    = isset( $tally['days'] ) ? (int) $tally['days'] : 0;
	$pyramid = isset( $tally['pyramid'] ) && is_array( $tally['pyramid'] ) ? $tally['pyramid'] : array();
	return array(
		'site'    => $site,
		'open'    => $open,
		'kept'    => isset( $tally['kept'] ) ? (int) $tally['kept'] : 0,
		'days'    => $days,
		'index'   => $index,
		'label'   => debt_label( $index ),
		'story'   => debt_story(
			array(
				'open' => $open,
				'days' => $days,
			)
		),
		'pyramid' => array(
			'fresh'   => isset( $pyramid['fresh'] ) ? max( 0, (int) $pyramid['fresh'] ) : 0,
			'aging'   => isset( $pyramid['aging'] ) ? max( 0, (int) $pyramid['aging'] ) : 0,
			'ancient' => isset( $pyramid['ancient'] ) ? max( 0, (int) $pyramid['ancient'] ) : 0,
		),
	);
}

/**
 * Left edge of an age bar on the postcard.
 *
 * @param string $bucket fresh, aging, or ancient.
 */
function share_bar_x( string $bucket ): float {
	if ( 'aging' === $bucket ) {
		return 480.0;
	}
	if ( 'ancient' === $bucket ) {
		return 880.0;
	}
	return 80.0;
}

/**
 * 1200×630 postcard. Text is escaped; bars are numeric. Never quotes a sentence.
 *
 * @param array<string, mixed> $payload Card copy.
 */
function share_card_svg( array $payload ): string {
	$site       = esc_html( isset( $payload['site'] ) ? (string) $payload['site'] : '' );
	$days       = isset( $payload['days'] ) ? (int) $payload['days'] : 0;
	$index      = isset( $payload['index'] ) ? (int) $payload['index'] : 0;
	$story      = esc_html( isset( $payload['story'] ) ? (string) $payload['story'] : '' );
	$kicker     = esc_html__( 'Promise Keeper', 'promise-keeper' );
	$title      = esc_html__( 'Shareable Promise Keeper card', 'promise-keeper' );
	$days_txt   = esc_html( number_format_i18n( $days ) );
	$index_line = esc_html(
		sprintf(
			/* translators: 1: kept ratio percent, 2: witty label */
			__( 'Integrity %1$s · %2$s', 'promise-keeper' ),
			number_format_i18n( $index ) . '%',
			isset( $payload['label'] ) ? (string) $payload['label'] : ''
		)
	);
	$x      = 80.0 + ( ( (float) max( 0, min( 100, $index ) ) / 100.0 ) * 1040.0 );
	$x_attr = esc_attr( (string) round( $x, 1 ) );
	$run    = esc_attr( (string) round( max( 0.0, $x - 80.0 ), 1 ) );
	$pyra   = isset( $payload['pyramid'] ) && is_array( $payload['pyramid'] ) ? $payload['pyramid'] : array();
	$max    = 1;
	foreach ( array( 'fresh', 'aging', 'ancient' ) as $bucket ) {
		$n = isset( $pyra[ $bucket ] ) ? (int) $pyra[ $bucket ] : 0;
		if ( $n > $max ) {
			$max = $n;
		}
	}
	$bars = '';
	foreach ( array( 'fresh', 'aging', 'ancient' ) as $bucket ) {
		$n     = isset( $pyra[ $bucket ] ) ? max( 0, (int) $pyra[ $bucket ] ) : 0;
		$pct   = timeline_height( $n, $max );
		$h     = max( 8, (int) round( 88 * $pct / 100 ) );
		$bx    = share_bar_x( $bucket );
		$by    = 548 - $h;
		$fill  = ( 'fresh' === $bucket ) ? '#fbbf24' : ( ( 'ancient' === $bucket ) ? '#fda4af' : '#fb7185' );
		$bars .= '<g data-pk-share-bar="' . esc_attr( $bucket ) . '">'
			. '<rect x="' . esc_attr( (string) $bx ) . '" y="' . esc_attr( (string) $by ) . '" width="220" height="' . esc_attr( (string) $h ) . '" rx="10" fill="' . esc_attr( $fill ) . '"/>'
			. '<text x="' . esc_attr( (string) ( $bx + 10 ) ) . '" y="590" fill="#c9a8b0" font-size="18" font-family="system-ui,sans-serif">'
			. esc_html( age_bucket_label( $bucket ) . ' · ' . number_format_i18n( $n ) )
			. '</text></g>';
	}
	$svg  = '<svg xmlns="http://www.w3.org/2000/svg" id="pk-share-svg" class="pk-share-svg" viewBox="0 0 1200 630" width="100%" role="img"><title>';
	$svg .= $title;
	$svg .= '</title><defs><linearGradient id="pkShareBg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#221018"/><stop offset="1" stop-color="#160d12"/></linearGradient>';
	$svg .= '<linearGradient id="pkShareLine" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#fb7185"/><stop offset="1" stop-color="#fbbf24"/></linearGradient></defs>';
	$svg .= '<rect width="1200" height="630" rx="28" fill="url(#pkShareBg)"/>';
	$svg .= '<text x="80" y="88" fill="#fb7185" font-size="22" font-family="system-ui,sans-serif" font-weight="700" letter-spacing="3">' . $kicker . '</text>';
	$svg .= '<text x="80" y="150" fill="#fff5f7" font-size="36" font-family="system-ui,sans-serif" font-weight="700">' . $site . '</text>';
	$svg .= '<text x="80" y="248" fill="#ffffff" font-size="72" font-family="system-ui,sans-serif" font-weight="800">' . $days_txt . '</text>';
	$svg .= '<text x="80" y="318" fill="#fbbf24" font-size="26" font-family="system-ui,sans-serif" font-weight="650">' . $story . '</text>';
	$svg .= '<text x="80" y="372" fill="#c9a8b0" font-size="22" font-family="system-ui,sans-serif">' . $index_line . '</text>';
	$svg .= '<line x1="80" y1="418" x2="1120" y2="418" stroke="rgba(255,255,255,0.16)" stroke-width="6" stroke-linecap="round"/>';
	$svg .= '<line class="pk-share-run" x1="80" y1="418" x2="' . $x_attr . '" y2="418" stroke="url(#pkShareLine)" stroke-width="6" stroke-linecap="round" stroke-dasharray="' . $run . '" stroke-dashoffset="' . $run . '">';
	$svg .= '<animate attributeName="stroke-dashoffset" from="' . $run . '" to="0" dur="1.15s" fill="freeze"/>';
	$svg .= '</line>';
	$svg .= '<circle class="pk-share-dot" cx="' . $x_attr . '" cy="418" r="12" fill="#fbbf24"/>';
	$svg .= $bars;
	$svg .= '</svg>';
	return $svg;
}

/**
 * Oldest open promises the current user can still edit.
 *
 * @param int $limit Max rows.
 * @return list<array<string, mixed>>
 */
function reminder_rows( int $limit = 3 ): array {
	$out = array();
	foreach ( open_promises( 40 ) as $row ) {
		$id = isset( $row['post_id'] ) ? (int) $row['post_id'] : 0;
		if ( $id <= 0 || ! current_user_can( 'edit_post', $id ) ) {
			continue;
		}
		$out[] = $row;
		if ( count( $out ) >= $limit ) {
			break;
		}
	}
	return $out;
}

/**
 * Site-timezone calendar day for “remind me tomorrow”.
 */
function reminder_day(): string {
	return (string) wp_date( 'Y-m-d' );
}

/**
 * Day the current user last dismissed the nag.
 */
function reminders_dismissed_day(): string {
	$uid = get_current_user_id();
	if ( $uid < 1 ) {
		return '';
	}
	return sanitize_text_field( (string) get_user_meta( $uid, META_REMIND, true ) );
}

/**
 * Show the nag when there is work and it was not postponed today.
 */
function reminders_due(): bool {
	if ( ! can_view() ) {
		return false;
	}
	if ( reminders_dismissed_day() === reminder_day() ) {
		return false;
	}
	return (bool) reminder_rows( 1 );
}

/**
 * Postpone the nag until a later calendar day.
 */
function dismiss_reminders(): string {
	$day = reminder_day();
	$uid = get_current_user_id();
	if ( $uid > 0 ) {
		update_user_meta( $uid, META_REMIND, $day );
	}
	return $day;
}

/**
 * Authors ranked by how many open promises they still owe.
 *
 * @param list<array<string, mixed>> $rows Open rows.
 * @return list<array{id: int, name: string, n: int}>
 */
function author_scoreboard( array $rows, int $limit = 8 ): array {
	$bucket = array();
	foreach ( $rows as $row ) {
		$author = row_author( $row );
		$id     = (int) $author['id'];
		if ( $id <= 0 ) {
			continue;
		}
		if ( ! isset( $bucket[ $id ] ) ) {
			$bucket[ $id ] = array(
				'id'   => $id,
				'name' => (string) $author['name'],
				'n'    => 0,
			);
		}
		++$bucket[ $id ]['n'];
		if ( '' !== $author['name'] ) {
			$bucket[ $id ]['name'] = (string) $author['name'];
		}
	}
	$out = array_values( $bucket );
	usort(
		$out,
		static function ( $a, $b ) {
			return (int) $b['n'] <=> (int) $a['n'];
		}
	);
	return array_slice( $out, 0, $limit );
}

/**
 * Posts that stacked more than one open promise.
 *
 * @param list<array<string, mixed>> $rows Open rows.
 * @return list<array{id: int, title: string, edit: string, n: int}>
 */
function serial_posts( array $rows, int $limit = 8 ): array {
	$bucket = array();
	foreach ( $rows as $row ) {
		$id = isset( $row['post_id'] ) ? (int) $row['post_id'] : 0;
		if ( $id <= 0 ) {
			continue;
		}
		if ( ! isset( $bucket[ $id ] ) ) {
			$bucket[ $id ] = array(
				'id'    => $id,
				'title' => isset( $row['title'] ) ? (string) $row['title'] : '',
				'edit'  => isset( $row['edit'] ) ? (string) $row['edit'] : '',
				'n'     => 0,
			);
		}
		++$bucket[ $id ]['n'];
	}
	$out = array();
	foreach ( $bucket as $item ) {
		if ( (int) $item['n'] >= 2 ) {
			$out[] = $item;
		}
	}
	usort(
		$out,
		static function ( $a, $b ) {
			return (int) $b['n'] <=> (int) $a['n'];
		}
	);
	return array_slice( $out, 0, $limit );
}

/**
 * Open promises older than a year, across the whole index.
 */
function ancient_open_count(): int {
	$n   = 0;
	$now = time();
	foreach ( index_rows() as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$status = isset( $row['status'] ) ? (string) $row['status'] : 'open';
		$snooze = isset( $row['snooze'] ) ? (int) $row['snooze'] : 0;
		if ( 'kept' === $status || 'dismissed' === $status ) {
			continue;
		}
		if ( 'snoozed' === $status && $snooze > $now ) {
			continue;
		}
		if ( 'ancient' === age_bucket( (int) $row['when'] ) ) {
			++$n;
		}
	}
	return $n;
}

/**
 * Open findings for one post.
 *
 * @param int $post_id Post.
 */
function open_count_for_post( int $post_id ): int {
	$n = 0;
	foreach ( open_promises( 200 ) as $row ) {
		if ( (int) $row['post_id'] === $post_id ) {
			++$n;
		}
	}
	return $n;
}

/**
 * Rebuild index rows for one post. Drafts drop off the board.
 *
 * @param \WP_Post $post Post.
 * @return list<array<string, mixed>>
 */
function index_post( \WP_Post $post ): array {
	$id = (int) $post->ID;
	index_remove_post( $id );
	if ( ! in_array( $post->post_type, array( 'post', 'page' ), true ) ) {
		return array();
	}
	if ( 'publish' !== $post->post_status ) {
		return array();
	}
	$follow_of = get_post_meta( $id, META_FOLLOW, true );
	if ( is_array( $follow_of ) && ! empty( $follow_of['post_id'] ) ) {
		return array();
	}
	$hits        = find_promises( (string) $post->post_content, phrases() );
	$state       = post_state( $id );
	$when        = (int) get_post_time( 'U', true, $post );
	$author      = (int) $post->post_author;
	$author_name = (string) get_the_author_meta( 'display_name', $author );
	$items       = array();
	foreach ( $hits as $hit ) {
		$hash  = $hit['hash'];
		$row   = isset( $state[ $hash ] ) ? $state[ $hash ] : array(
			'status' => 'open',
			'snooze' => 0,
			'follow' => 0,
			'acted'  => 0,
			'who'    => 0,
		);
		$entry = array(
			'post_id'     => $id,
			'title'       => get_the_title( $post ),
			'url'         => (string) get_permalink( $post ),
			'edit'        => (string) get_edit_post_link( $post->ID, 'raw' ),
			'phrase'      => $hit['phrase'],
			'sentence'    => $hit['sentence'],
			'hash'        => $hash,
			'when'        => $when,
			'status'      => $row['status'],
			'snooze'      => $row['snooze'],
			'follow'      => isset( $row['follow'] ) ? absint( $row['follow'] ) : 0,
			'acted'       => isset( $row['acted'] ) ? (int) $row['acted'] : 0,
			'who'         => isset( $row['who'] ) ? absint( $row['who'] ) : 0,
			'author'      => $author,
			'author_name' => $author_name,
			'type'        => 'page' === $post->post_type ? 'page' : 'post',
		);
		index_upsert( $entry );
		$items[] = $entry;
	}
	return $items;
}

/**
 * Keep the report in sync when someone publishes or edits a post.
 *
 * @param int      $post_id Post ID.
 * @param \WP_Post $post    Post.
 * @param bool     $update  Whether this is an existing post.
 */
function scan_saved_post( $post_id, $post, $update ): void {
	unset( $update );
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( wp_is_post_revision( $post_id ) ) {
		return;
	}
	if ( ! $post instanceof \WP_Post ) {
		return;
	}
	index_post( $post );
}

/**
 * Scan the next batch of posts. after=0 starts a fresh index.
 *
 * @param int $after Last post ID from the previous batch.
 * @return array{after: int, done: bool, scanned: int, found: int, items: list<array<string, mixed>>}
 */
function scan_batch( int $after ): array {
	if ( $after <= 0 ) {
		update_option( OPTION_INDEX, array(), false );
		$after = 0;
	}
	$where = static function ( $where ) use ( $after ) {
		global $wpdb;
		if ( $after > 0 ) {
			$where .= $wpdb->prepare( " AND {$wpdb->posts}.ID > %d ", $after );
		}
		return $where;
	};
	add_filter( 'posts_where', $where );
	$query = new \WP_Query(
		array(
			'post_type'              => array( 'post', 'page' ),
			'post_status'            => 'publish',
			'orderby'                => 'ID',
			'order'                  => 'ASC',
			'posts_per_page'         => BATCH,
			'no_found_rows'          => true,
			'ignore_sticky_posts'    => true,
			'update_post_meta_cache' => true,
			'update_post_term_cache' => false,
		)
	);
	remove_filter( 'posts_where', $where );

	$found = 0;
	$items = array();
	$last  = $after;
	foreach ( $query->posts as $post ) {
		if ( ! $post instanceof \WP_Post ) {
			continue;
		}
		$last   = (int) $post->ID;
		$hits   = index_post( $post );
		$found += count( $hits );
		foreach ( $hits as $hit ) {
			$items[] = $hit;
		}
	}
	$done = count( $query->posts ) < BATCH;
	return array(
		'after'   => $last,
		'done'    => $done,
		'scanned' => count( $query->posts ),
		'found'   => $found,
		'items'   => $items,
	);
}

/**
 * Wipe plugin data.
 */
function wipe(): void {
	delete_option( OPTION_PHRASES );
	delete_option( OPTION_INDEX );
	delete_option( OPTION_SETTINGS );
	delete_metadata( 'post', 0, META_STATE, '', true );
	delete_metadata( 'post', 0, META_FOLLOW, '', true );
	delete_metadata( 'post', 0, META_FULFIL, '', true );
	delete_metadata( 'post', 0, META_POINT, '', true );
	delete_metadata( 'post', 0, META_RETIRE, '', true );
	delete_metadata( 'post', 0, META_LINK, '', true );
	delete_metadata( 'user', 0, META_BOARD, '', true );
}

/**
 * @return array{notice: bool, owed: bool}
 */
function settings(): array {
	$saved = get_option( OPTION_SETTINGS, array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}
	return array(
		'notice' => ! empty( $saved['notice'] ),
		'owed'   => ! empty( $saved['owed'] ),
	);
}

/**
 * @param array{notice?: bool, owed?: bool} $next Settings to keep.
 * @return array{notice: bool, owed: bool}
 */
function save_settings( array $next ): array {
	$prev = settings();
	$out  = array(
		'notice' => array_key_exists( 'notice', $next ) ? ! empty( $next['notice'] ) : $prev['notice'],
		'owed'   => array_key_exists( 'owed', $next ) ? ! empty( $next['owed'] ) : $prev['owed'],
	);
	update_option( OPTION_SETTINGS, $out, false );
	return $out;
}

/**
 * Kept findings on one post. Counts only — no sentence copy for the front.
 *
 * @param int $post_id Post.
 * @return array{n: int, acted: int}
 */
function kept_on_post( int $post_id ): array {
	$n     = 0;
	$acted = 0;
	if ( $post_id <= 0 ) {
		return array(
			'n'     => 0,
			'acted' => 0,
		);
	}
	foreach ( post_state( $post_id ) as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$status = isset( $row['status'] ) ? sanitize_key( (string) $row['status'] ) : '';
		if ( 'kept' !== $status ) {
			continue;
		}
		++$n;
		$when = isset( $row['acted'] ) ? (int) $row['acted'] : 0;
		if ( $when > $acted ) {
			$acted = $when;
		}
	}
	return array(
		'n'     => $n,
		'acted' => $acted,
	);
}

/**
 * Public kept notice. Escapes every text node. Never quotes the promise sentence.
 *
 * @param int $post_id Post.
 */
function kept_notice_markup( int $post_id ): string {
	$info = kept_on_post( $post_id );
	if ( $info['n'] < 1 ) {
		return '';
	}
	$line = sprintf(
		/* translators: %s: how many promises were kept */
		_n( 'An editor kept %s promise on this post.', 'An editor kept %s promises on this post.', $info['n'], 'promise-keeper' ),
		number_format_i18n( $info['n'] )
	);
	if ( $info['acted'] > 0 ) {
		$line .= ' ' . sprintf(
			/* translators: %s: kept date */
			__( 'Last kept %s.', 'promise-keeper' ),
			wp_date( get_option( 'date_format' ), $info['acted'] )
		);
	}
	return '<aside id="pk-kept-note" class="pk-kept-note" data-pk-kept="' . esc_attr( (string) $info['n'] ) . '">' . esc_html( $line ) . '</aside>';
}

/**
 * Open findings on one post. Counts and age only — no sentence copy for the front.
 *
 * @param int $post_id Post.
 * @return array{n: int, when: int}
 */
function owed_on_post( int $post_id ): array {
	$n    = 0;
	$when = 0;
	if ( $post_id <= 0 ) {
		return array(
			'n'    => 0,
			'when' => 0,
		);
	}
	foreach ( index_rows() as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		if ( (int) $row['post_id'] !== $post_id ) {
			continue;
		}
		$status = isset( $row['status'] ) ? sanitize_key( (string) $row['status'] ) : 'open';
		if ( 'open' !== $status ) {
			continue;
		}
		++$n;
		$stamp = isset( $row['when'] ) ? (int) $row['when'] : 0;
		if ( $stamp > 0 && ( 0 === $when || $stamp < $when ) ) {
			$when = $stamp;
		}
	}
	return array(
		'n'    => $n,
		'when' => $when,
	);
}

/**
 * Public owed notice. Escapes every text node. Never quotes the promise sentence.
 *
 * @param int $post_id Post.
 */
function owed_notice_markup( int $post_id ): string {
	$info = owed_on_post( $post_id );
	if ( $info['n'] < 1 ) {
		return '';
	}
	$line = sprintf(
		/* translators: %s: how many promises are still open */
		_n( 'This post still owes %s promise.', 'This post still owes %s promises.', $info['n'], 'promise-keeper' ),
		number_format_i18n( $info['n'] )
	);
	if ( $info['when'] > 0 ) {
		$line .= ' ' . age_line( $info['when'] );
	}
	return '<aside id="pk-owed-note" class="pk-owed-note" data-pk-owed="' . esc_attr( (string) $info['n'] ) . '">' . esc_html( $line ) . '</aside>';
}

/**
 * One indexed finding. Empty when the hash is not on that post.
 *
 * @param int    $post_id Post.
 * @param string $hash    Finding hash.
 * @return array<string, mixed>
 */
function finding_for( int $post_id, string $hash ): array {
	$hash = sanitize_text_field( $hash );
	if ( $post_id <= 0 || '' === $hash ) {
		return array();
	}
	foreach ( index_rows() as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		if ( (int) $row['post_id'] === $post_id && (string) $row['hash'] === $hash ) {
			return $row;
		}
	}
	return array();
}

/**
 * Public keep copy. Tags stripped, length capped.
 *
 * @param mixed $value Raw REST value.
 */
function sanitize_fulfil_note( $value ): string {
	$text = trim( sanitize_textarea_field( (string) $value ) );
	if ( '' === $text ) {
		return '';
	}
	if ( function_exists( 'mb_substr' ) ) {
		return (string) mb_substr( $text, 0, FULFIL_MAX );
	}
	return substr( $text, 0, FULFIL_MAX );
}

/**
 * Stored public keeps on one post. Hash => text and time.
 *
 * @param int $post_id Post.
 * @return array<string, array{text: string, at: int}>
 */
function fulfil_map( int $post_id ): array {
	if ( $post_id <= 0 ) {
		return array();
	}
	$raw = get_post_meta( $post_id, META_FULFIL, true );
	if ( ! is_array( $raw ) ) {
		return array();
	}
	$out = array();
	foreach ( $raw as $hash => $row ) {
		$hash = sanitize_text_field( (string) $hash );
		if ( '' === $hash || ! is_array( $row ) ) {
			continue;
		}
		$text = isset( $row['text'] ) ? sanitize_fulfil_note( $row['text'] ) : '';
		if ( '' === $text ) {
			continue;
		}
		$out[ $hash ] = array(
			'text' => $text,
			'at'   => isset( $row['at'] ) ? (int) $row['at'] : 0,
		);
	}
	return $out;
}

/**
 * @param int    $post_id Post.
 * @param string $hash    Finding hash.
 * @param array  $entry   text + at.
 */
function fulfil_write( int $post_id, string $hash, array $entry ): void {
	$map          = fulfil_map( $post_id );
	$map[ $hash ] = $entry;
	update_post_meta( $post_id, META_FULFIL, $map );
}

/**
 * @param int    $post_id Post.
 * @param string $hash    Finding hash.
 */
function fulfil_drop( int $post_id, string $hash ): void {
	$map = fulfil_map( $post_id );
	unset( $map[ $hash ] );
	if ( array() === $map ) {
		delete_post_meta( $post_id, META_FULFIL );
		return;
	}
	update_post_meta( $post_id, META_FULFIL, $map );
}

/**
 * Kept stamps the current user can take off again. Titles only.
 *
 * @return list<array{post_id: int, hash: string, title: string}>
 */
function fulfil_undo_rows(): array {
	$out = array();
	if ( ! can_view() ) {
		return $out;
	}
	foreach ( index_rows() as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$post_id = (int) $row['post_id'];
		$hash    = isset( $row['hash'] ) ? sanitize_text_field( (string) $row['hash'] ) : '';
		$status  = isset( $row['status'] ) ? sanitize_key( (string) $row['status'] ) : 'open';
		if ( $post_id <= 0 || '' === $hash || 'kept' !== $status ) {
			continue;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			continue;
		}
		$map = fulfil_map( $post_id );
		if ( ! isset( $map[ $hash ] ) ) {
			continue;
		}
		$out[] = array(
			'post_id' => $post_id,
			'hash'    => $hash,
			'title'   => get_the_title( $post_id ),
		);
		if ( count( $out ) >= FULFIL_LIST ) {
			break;
		}
	}
	return $out;
}

/**
 * Dry-run of a public keep. Nothing is stored. Never returns the promise sentence.
 *
 * @param int    $post_id Post.
 * @param string $hash    Finding hash.
 * @param mixed  $note    What shipped.
 * @return array{post_id: int, hash: string, title: string, kicker: string, text: string, when: string, note: string, saved: int}|\WP_Error
 */
function fulfil_preview( int $post_id, string $hash, $note ) {
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return new \WP_Error( 'promise_keeper_cap', __( 'You cannot edit that post.', 'promise-keeper' ), array( 'status' => 403 ) );
	}
	$hash = sanitize_text_field( $hash );
	$text = sanitize_fulfil_note( $note );
	if ( '' === $text ) {
		return new \WP_Error( 'promise_keeper_fulfil', __( 'Write what you actually shipped first.', 'promise-keeper' ), array( 'status' => 400 ) );
	}
	$row = finding_for( $post_id, $hash );
	if ( array() === $row ) {
		return new \WP_Error( 'promise_keeper_fulfil', __( 'That promise was not found.', 'promise-keeper' ), array( 'status' => 404 ) );
	}
	$status = isset( $row['status'] ) ? sanitize_key( (string) $row['status'] ) : 'open';
	if ( 'open' !== $status ) {
		return new \WP_Error( 'promise_keeper_fulfil', __( 'Only an open promise can be kept in public.', 'promise-keeper' ), array( 'status' => 409 ) );
	}
	$title  = get_the_title( $post_id );
	$when   = (string) wp_date( get_option( 'date_format' ) );
	$kicker = __( 'Kept in public', 'promise-keeper' );
	return array(
		'post_id' => $post_id,
		'hash'    => $hash,
		'title'   => $title,
		'kicker'  => $kicker,
		'text'    => $text,
		'when'    => $when,
		'saved'   => 0,
		'note'    => sprintf(
			/* translators: 1: post title, 2: date */
			__( 'Preview on %1$s · %2$s. The original sentence stays off the page.', 'promise-keeper' ),
			$title,
			$when
		),
	);
}

/**
 * Stamp the post and mark the promise kept. Never quotes the original sentence.
 *
 * @param int    $post_id Post.
 * @param string $hash    Finding hash.
 * @param mixed  $note    What shipped.
 * @return array{post_id: int, hash: string, title: string, kicker: string, text: string, when: string, note: string, saved: int}|\WP_Error
 */
function fulfil_keep( int $post_id, string $hash, $note ) {
	$preview = fulfil_preview( $post_id, $hash, $note );
	if ( is_wp_error( $preview ) ) {
		return $preview;
	}
	$acted = apply_action( $post_id, $hash, 'kept' );
	if ( is_wp_error( $acted ) ) {
		return $acted;
	}
	fulfil_write(
		$post_id,
		$hash,
		array(
			'text' => (string) $preview['text'],
			'at'   => time(),
		)
	);
	$preview['saved'] = 1;
	$preview['note']  = sprintf(
		/* translators: %s: post title */
		__( 'Saved public keep of %s. The original sentence stayed off the page.', 'promise-keeper' ),
		(string) $preview['title']
	);
	return $preview;
}

/**
 * Take the stamp off and reopen the promise.
 *
 * @param int    $post_id Post.
 * @param string $hash    Finding hash.
 * @return array{post_id: int, hash: string, title: string, note: string, saved: int}|\WP_Error
 */
function fulfil_undo( int $post_id, string $hash ) {
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return new \WP_Error( 'promise_keeper_cap', __( 'You cannot edit that post.', 'promise-keeper' ), array( 'status' => 403 ) );
	}
	$hash = sanitize_text_field( $hash );
	$map  = fulfil_map( $post_id );
	if ( ! isset( $map[ $hash ] ) ) {
		return new \WP_Error( 'promise_keeper_fulfil', __( 'That post has no public keep to undo.', 'promise-keeper' ), array( 'status' => 400 ) );
	}
	fulfil_drop( $post_id, $hash );
	$opened = apply_action( $post_id, $hash, 'reopen' );
	if ( is_wp_error( $opened ) ) {
		return $opened;
	}
	return array(
		'post_id' => $post_id,
		'hash'    => $hash,
		'title'   => get_the_title( $post_id ),
		'saved'   => 0,
		'note'    => __( 'Moved the public keep off the post. The promise is open again.', 'promise-keeper' ),
	);
}

/**
 * Public stamps for kept findings. Escapes every text node. Never quotes the promise sentence.
 *
 * @param int $post_id Post.
 */
function fulfil_markup( int $post_id ): string {
	if ( $post_id <= 0 ) {
		return '';
	}
	$map   = fulfil_map( $post_id );
	$state = post_state( $post_id );
	$html  = '';
	foreach ( $map as $hash => $entry ) {
		$status = isset( $state[ $hash ]['status'] ) ? sanitize_key( (string) $state[ $hash ]['status'] ) : '';
		if ( 'kept' !== $status ) {
			continue;
		}
		$when = isset( $entry['at'] ) ? (int) $entry['at'] : 0;

		$html .= '<aside class="pk-fulfil-note" data-pk-fulfil="' . esc_attr( $hash ) . '">';
		$html .= '<p class="pk-fulfil-kicker">' . esc_html__( 'Kept in public', 'promise-keeper' ) . '</p>';
		if ( $when > 0 ) {
			$html .= '<p class="pk-fulfil-when">' . esc_html( (string) wp_date( get_option( 'date_format' ), $when ) ) . '</p>';
		}
		$html .= '<p class="pk-fulfil-copy">' . esc_html( (string) $entry['text'] ) . '</p>';
		$html .= '</aside>';
	}
	return $html;
}

/**
 * Stored answer pointers on one post. Hash => answer id and time.
 *
 * @param int $post_id Origin post.
 * @return array<string, array{answer: int, at: int}>
 */
function point_map( int $post_id ): array {
	if ( $post_id <= 0 ) {
		return array();
	}
	$raw = get_post_meta( $post_id, META_POINT, true );
	if ( ! is_array( $raw ) ) {
		return array();
	}
	$out = array();
	foreach ( $raw as $hash => $row ) {
		$hash = sanitize_text_field( (string) $hash );
		if ( '' === $hash || ! is_array( $row ) ) {
			continue;
		}
		$answer = isset( $row['answer'] ) ? absint( $row['answer'] ) : 0;
		if ( $answer <= 0 ) {
			continue;
		}
		$out[ $hash ] = array(
			'answer' => $answer,
			'at'     => isset( $row['at'] ) ? (int) $row['at'] : 0,
		);
	}
	return $out;
}

/**
 * @param int    $post_id Origin.
 * @param string $hash    Finding hash.
 * @param array  $entry   answer + at.
 */
function point_write( int $post_id, string $hash, array $entry ): void {
	$map          = point_map( $post_id );
	$map[ $hash ] = $entry;
	update_post_meta( $post_id, META_POINT, $map );
}

/**
 * @param int    $post_id Origin.
 * @param string $hash    Finding hash.
 */
function point_drop( int $post_id, string $hash ): void {
	$map = point_map( $post_id );
	unset( $map[ $hash ] );
	if ( array() === $map ) {
		delete_post_meta( $post_id, META_POINT );
		return;
	}
	update_post_meta( $post_id, META_POINT, $map );
}

/**
 * Open promises the current user can point from. Titles only.
 *
 * @return list<array{post_id: int, hash: string, title: string}>
 */
function point_open_rows(): array {
	$out = array();
	if ( ! can_view() ) {
		return $out;
	}
	foreach ( open_promises( 40 ) as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$post_id = (int) $row['post_id'];
		$hash    = isset( $row['hash'] ) ? sanitize_text_field( (string) $row['hash'] ) : '';
		if ( $post_id <= 0 || '' === $hash ) {
			continue;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			continue;
		}
		$out[] = array(
			'post_id' => $post_id,
			'hash'    => $hash,
			'title'   => get_the_title( $post_id ),
		);
		if ( count( $out ) >= POINT_LIST ) {
			break;
		}
	}
	return $out;
}

/**
 * Published posts and pages the current user can point at. Titles only.
 *
 * @param int $exclude Origin post to skip.
 * @return list<array{id: int, title: string}>
 */
function point_posts( int $exclude = 0 ): array {
	$out = array();
	if ( ! can_view() ) {
		return $out;
	}
	$query = new \WP_Query(
		array(
			'post_type'              => array( 'post', 'page' ),
			'post_status'            => 'publish',
			'posts_per_page'         => POINT_SCAN,
			'orderby'                => 'date',
			'order'                  => 'DESC',
			'ignore_sticky_posts'    => true,
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);
	foreach ( $query->posts as $post ) {
		if ( ! $post instanceof \WP_Post ) {
			continue;
		}
		$id = (int) $post->ID;
		if ( $id <= 0 || $id === $exclude ) {
			continue;
		}
		if ( ! current_user_can( 'edit_post', $id ) ) {
			continue;
		}
		$out[] = array(
			'id'    => $id,
			'title' => get_the_title( $id ),
		);
		if ( count( $out ) >= POINT_LIST ) {
			break;
		}
	}
	return $out;
}

/**
 * Pointers the current user can take off again. Titles only.
 *
 * @return list<array{post_id: int, hash: string, title: string}>
 */
function point_undo_rows(): array {
	$out = array();
	if ( ! can_view() ) {
		return $out;
	}
	foreach ( index_rows() as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$post_id = (int) $row['post_id'];
		$hash    = isset( $row['hash'] ) ? sanitize_text_field( (string) $row['hash'] ) : '';
		$status  = isset( $row['status'] ) ? sanitize_key( (string) $row['status'] ) : 'open';
		if ( $post_id <= 0 || '' === $hash || 'kept' !== $status ) {
			continue;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			continue;
		}
		$map = point_map( $post_id );
		if ( ! isset( $map[ $hash ] ) ) {
			continue;
		}
		$out[] = array(
			'post_id' => $post_id,
			'hash'    => $hash,
			'title'   => get_the_title( $post_id ),
		);
		if ( count( $out ) >= POINT_LIST ) {
			break;
		}
	}
	return $out;
}

/**
 * Caps, types, and titles for a pointer. Writes nothing. Never returns the sentence.
 *
 * @param int    $post_id   Origin.
 * @param string $hash      Finding hash.
 * @param int    $answer_id Published answer.
 * @return array{post_id: int, hash: string, answer: int, title: string, answerTitle: string, same: int}|\WP_Error
 */
function point_prepare( int $post_id, string $hash, int $answer_id ) {
	if ( ! current_user_can( 'edit_post', $post_id ) || ! current_user_can( 'edit_post', $answer_id ) ) {
		return new \WP_Error( 'promise_keeper_cap', __( 'You cannot edit that post.', 'promise-keeper' ), array( 'status' => 403 ) );
	}
	$hash   = sanitize_text_field( $hash );
	$origin = get_post( $post_id );
	$answer = get_post( $answer_id );
	if ( ! $origin instanceof \WP_Post || ! $answer instanceof \WP_Post ) {
		return new \WP_Error( 'promise_keeper_point', __( 'That post was not found.', 'promise-keeper' ), array( 'status' => 404 ) );
	}
	if ( ! in_array( $origin->post_type, array( 'post', 'page' ), true ) || ! in_array( $answer->post_type, array( 'post', 'page' ), true ) ) {
		return new \WP_Error( 'promise_keeper_point', __( 'Point a post or page at another post or page.', 'promise-keeper' ), array( 'status' => 400 ) );
	}
	if ( 'publish' !== $answer->post_status ) {
		return new \WP_Error( 'promise_keeper_point', __( 'Only a published post can keep a promise.', 'promise-keeper' ), array( 'status' => 409 ) );
	}
	if ( $post_id === $answer_id ) {
		return new \WP_Error( 'promise_keeper_point', __( 'Point at a different post.', 'promise-keeper' ), array( 'status' => 400 ) );
	}
	$row = finding_for( $post_id, $hash );
	if ( array() === $row ) {
		return new \WP_Error( 'promise_keeper_point', __( 'That promise was not found.', 'promise-keeper' ), array( 'status' => 404 ) );
	}
	$map  = point_map( $post_id );
	$same = ( isset( $map[ $hash ] ) && (int) $map[ $hash ]['answer'] === $answer_id ) ? 1 : 0;
	return array(
		'post_id'     => $post_id,
		'hash'        => $hash,
		'answer'      => $answer_id,
		'title'       => get_the_title( $post_id ),
		'answerTitle' => get_the_title( $answer_id ),
		'same'        => $same,
	);
}

/**
 * Dry-run of a pointer. Nothing is stored. Never returns the promise sentence.
 *
 * @param int    $post_id   Origin.
 * @param string $hash      Finding hash.
 * @param int    $answer_id Published answer.
 * @return array{post_id: int, hash: string, answer: int, title: string, answerTitle: string, kicker: string, same: int, saved: int, note: string}|\WP_Error
 */
function point_preview( int $post_id, string $hash, int $answer_id ) {
	$ready = point_prepare( $post_id, $hash, $answer_id );
	if ( is_wp_error( $ready ) ) {
		return $ready;
	}
	$row    = finding_for( $post_id, (string) $ready['hash'] );
	$status = isset( $row['status'] ) ? sanitize_key( (string) $row['status'] ) : 'open';
	$map    = point_map( $post_id );
	$hash   = (string) $ready['hash'];
	if ( isset( $map[ $hash ] ) && 1 !== (int) $ready['same'] ) {
		return new \WP_Error( 'promise_keeper_point', __( 'That promise already points at another post.', 'promise-keeper' ), array( 'status' => 409 ) );
	}
	if ( 'open' !== $status && 1 !== (int) $ready['same'] ) {
		return new \WP_Error( 'promise_keeper_point', __( 'Only an open promise can point at an answer.', 'promise-keeper' ), array( 'status' => 409 ) );
	}
	$kicker = __( 'Kept in another post', 'promise-keeper' );
	if ( 1 === (int) $ready['same'] ) {
		$note = sprintf(
			/* translators: 1: origin title, 2: answer title */
			__( '%1$s already points at %2$s.', 'promise-keeper' ),
			(string) $ready['title'],
			(string) $ready['answerTitle']
		);
	} else {
		$note = sprintf(
			/* translators: 1: origin title, 2: answer title */
			__( 'Would keep %1$s by pointing at %2$s. The original sentence stays off the page.', 'promise-keeper' ),
			(string) $ready['title'],
			(string) $ready['answerTitle']
		);
	}
	return array(
		'post_id'     => (int) $ready['post_id'],
		'hash'        => $hash,
		'answer'      => (int) $ready['answer'],
		'title'       => (string) $ready['title'],
		'answerTitle' => (string) $ready['answerTitle'],
		'kicker'      => $kicker,
		'same'        => (int) $ready['same'],
		'saved'       => 0,
		'note'        => $note,
	);
}

/**
 * Mark the promise kept by pointing at a published answer. Never quotes the sentence.
 *
 * @param int    $post_id   Origin.
 * @param string $hash      Finding hash.
 * @param int    $answer_id Published answer.
 * @return array{post_id: int, hash: string, answer: int, title: string, answerTitle: string, kicker: string, same: int, saved: int, note: string}|\WP_Error
 */
function point_keep( int $post_id, string $hash, int $answer_id ) {
	$preview = point_preview( $post_id, $hash, $answer_id );
	if ( is_wp_error( $preview ) ) {
		return $preview;
	}
	if ( 1 === (int) $preview['same'] ) {
		return new \WP_Error( 'promise_keeper_point', __( 'That promise already points at this post.', 'promise-keeper' ), array( 'status' => 409 ) );
	}
	$acted = apply_action( $post_id, (string) $preview['hash'], 'kept' );
	if ( is_wp_error( $acted ) ) {
		return $acted;
	}
	point_write(
		$post_id,
		(string) $preview['hash'],
		array(
			'answer' => (int) $preview['answer'],
			'at'     => time(),
		)
	);
	$preview['saved'] = 1;
	$preview['same']  = 1;
	$preview['note']  = sprintf(
		/* translators: 1: origin title, 2: answer title */
		__( 'Kept %1$s by pointing at %2$s.', 'promise-keeper' ),
		(string) $preview['title'],
		(string) $preview['answerTitle']
	);
	return $preview;
}

/**
 * Take the pointer off and reopen the promise.
 *
 * @param int    $post_id Origin.
 * @param string $hash    Finding hash.
 * @return array{post_id: int, hash: string, title: string, note: string, saved: int}|\WP_Error
 */
function point_undo( int $post_id, string $hash ) {
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return new \WP_Error( 'promise_keeper_cap', __( 'You cannot edit that post.', 'promise-keeper' ), array( 'status' => 403 ) );
	}
	$hash = sanitize_text_field( $hash );
	$map  = point_map( $post_id );
	if ( ! isset( $map[ $hash ] ) ) {
		return new \WP_Error( 'promise_keeper_point', __( 'That post has no answer pointer to undo.', 'promise-keeper' ), array( 'status' => 400 ) );
	}
	point_drop( $post_id, $hash );
	$opened = apply_action( $post_id, $hash, 'reopen' );
	if ( is_wp_error( $opened ) ) {
		return $opened;
	}
	return array(
		'post_id' => $post_id,
		'hash'    => $hash,
		'title'   => get_the_title( $post_id ),
		'saved'   => 0,
		'note'    => sprintf(
			/* translators: %s: origin title */
			__( 'Moved the pointer off %s. The promise is open again.', 'promise-keeper' ),
			get_the_title( $post_id )
		),
	);
}

/**
 * Front pointer for kept findings. Escapes every text node. Never quotes the promise sentence.
 *
 * @param int $post_id Origin.
 */
function point_markup( int $post_id ): string {
	if ( $post_id <= 0 ) {
		return '';
	}
	$map   = point_map( $post_id );
	$state = post_state( $post_id );
	$html  = '';
	foreach ( $map as $hash => $entry ) {
		$status = isset( $state[ $hash ]['status'] ) ? sanitize_key( (string) $state[ $hash ]['status'] ) : '';
		if ( 'kept' !== $status ) {
			continue;
		}
		$answer_id = (int) $entry['answer'];
		$answer    = $answer_id > 0 ? get_post( $answer_id ) : null;
		if ( ! $answer instanceof \WP_Post ) {
			continue;
		}
		$when  = isset( $entry['at'] ) ? (int) $entry['at'] : 0;
		$title = get_the_title( $answer_id );
		$url   = get_permalink( $answer_id );
		$html .= '<aside class="pk-point-note" data-pk-point="' . esc_attr( $hash ) . '">';
		$html .= '<p class="pk-point-kicker">' . esc_html__( 'Kept in another post', 'promise-keeper' ) . '</p>';
		if ( $when > 0 ) {
			$html .= '<p class="pk-point-when">' . esc_html( (string) wp_date( get_option( 'date_format' ), $when ) ) . '</p>';
		}
		$html .= '<p class="pk-point-copy">';
		if ( is_string( $url ) && '' !== $url ) {
			$html .= '<a class="pk-point-link" href="' . esc_url( $url ) . '">' . esc_html( $title ) . '</a>';
		} else {
			$html .= esc_html( $title );
		}
		$html .= '</p></aside>';
	}
	return $html;
}

/**
 * Stored sentence retirements on one post. Hash => previous content and hash.
 *
 * @param int $post_id Post.
 * @return array<string, array{prev: string, hash: string, text: string}>
 */
function retire_map( int $post_id ): array {
	if ( $post_id <= 0 ) {
		return array();
	}
	$raw = get_post_meta( $post_id, META_RETIRE, true );
	if ( ! is_array( $raw ) ) {
		return array();
	}
	$out = array();
	foreach ( $raw as $hash => $row ) {
		$hash = sanitize_text_field( (string) $hash );
		if ( '' === $hash || ! is_array( $row ) ) {
			continue;
		}
		$text = isset( $row['text'] ) ? sanitize_fulfil_note( $row['text'] ) : '';
		if ( '' === $text || ! array_key_exists( 'prev', $row ) ) {
			continue;
		}
		$out[ $hash ] = array(
			'prev' => (string) $row['prev'],
			'hash' => isset( $row['hash'] ) ? (string) $row['hash'] : '',
			'text' => $text,
		);
	}
	return $out;
}

/**
 * @param int    $post_id Post.
 * @param string $hash    Finding hash.
 * @param array  $entry   prev + hash + text.
 */
function retire_write( int $post_id, string $hash, array $entry ): void {
	$map          = retire_map( $post_id );
	$map[ $hash ] = $entry;
	update_post_meta( $post_id, META_RETIRE, $map );
}

/**
 * @param int    $post_id Post.
 * @param string $hash    Finding hash.
 */
function retire_drop( int $post_id, string $hash ): void {
	$map = retire_map( $post_id );
	unset( $map[ $hash ] );
	if ( array() === $map ) {
		delete_post_meta( $post_id, META_RETIRE );
		return;
	}
	update_post_meta( $post_id, META_RETIRE, $map );
}

/**
 * Replace the first needle with escaped kept wording.
 *
 * @param string $html   Post content.
 * @param string $needle Sentence or phrase in the HTML.
 * @param string $text   Replacement, already sanitized.
 */
function retire_once( string $html, string $needle, string $text ): string {
	if ( '' === $needle ) {
		return '';
	}
	$pos = strpos( $html, $needle );
	if ( false === $pos ) {
		return '';
	}
	return substr( $html, 0, $pos ) . esc_html( $text ) . substr( $html, $pos + strlen( $needle ) );
}

/**
 * Retirements the current user can take off again. Titles only.
 *
 * @return list<array{post_id: int, hash: string, title: string}>
 */
function retire_undo_rows(): array {
	$out = array();
	if ( ! can_view() ) {
		return $out;
	}
	foreach ( index_rows() as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$post_id = (int) $row['post_id'];
		$hash    = isset( $row['hash'] ) ? sanitize_text_field( (string) $row['hash'] ) : '';
		if ( $post_id <= 0 || '' === $hash ) {
			continue;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			continue;
		}
		$map = retire_map( $post_id );
		if ( ! isset( $map[ $hash ] ) ) {
			continue;
		}
		$out[] = array(
			'post_id' => $post_id,
			'hash'    => $hash,
			'title'   => get_the_title( $post_id ),
		);
		if ( count( $out ) >= RETIRE_LIST ) {
			break;
		}
	}
	if ( $out ) {
		return $out;
	}
	foreach ( get_posts(
		array(
			'post_type'              => array( 'post', 'page' ),
			'post_status'            => 'publish',
			'posts_per_page'         => RETIRE_LIST,
			'orderby'                => 'modified',
			'order'                  => 'DESC',
			'meta_key'               => META_RETIRE, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- bounded list of recent retired posts.
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		)
	) as $post ) {
		if ( ! $post instanceof \WP_Post || ! current_user_can( 'edit_post', (int) $post->ID ) ) {
			continue;
		}
		foreach ( retire_map( (int) $post->ID ) as $hash => $entry ) {
			unset( $entry );
			$out[] = array(
				'post_id' => (int) $post->ID,
				'hash'    => (string) $hash,
				'title'   => get_the_title( $post ),
			);
			if ( count( $out ) >= RETIRE_LIST ) {
				return $out;
			}
		}
	}
	return $out;
}

/**
 * Dry-run of a sentence retirement. Nothing is stored. Never returns the original sentence.
 *
 * @param int    $post_id Post.
 * @param string $hash    Finding hash.
 * @param mixed  $note    Kept wording.
 * @return array{post_id: int, hash: string, title: string, kicker: string, text: string, same: int, saved: int, note: string}|\WP_Error
 */
function retire_preview( int $post_id, string $hash, $note ) {
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return new \WP_Error( 'promise_keeper_cap', __( 'You cannot edit that post.', 'promise-keeper' ), array( 'status' => 403 ) );
	}
	$hash = sanitize_text_field( $hash );
	$text = sanitize_fulfil_note( $note );
	if ( '' === $text ) {
		return new \WP_Error( 'promise_keeper_retire', __( 'Write the kept wording first.', 'promise-keeper' ), array( 'status' => 400 ) );
	}
	$row  = finding_for( $post_id, $hash );
	$map  = retire_map( $post_id );
	$same = isset( $map[ $hash ] ) ? 1 : 0;
	if ( array() === $row ) {
		if ( 1 !== $same ) {
			return new \WP_Error( 'promise_keeper_retire', __( 'That promise was not found.', 'promise-keeper' ), array( 'status' => 404 ) );
		}
		$post = get_post( $post_id );
		if ( ! $post instanceof \WP_Post ) {
			return new \WP_Error( 'promise_keeper_retire', __( 'That post was not found.', 'promise-keeper' ), array( 'status' => 404 ) );
		}
		$title = get_the_title( $post_id );
		return array(
			'post_id' => $post_id,
			'hash'    => $hash,
			'title'   => $title,
			'kicker'  => __( 'Retire the promise', 'promise-keeper' ),
			'text'    => $text,
			'same'    => 1,
			'saved'   => 0,
			'note'    => sprintf(
				/* translators: %s: post title */
				__( '%s already has a retired sentence.', 'promise-keeper' ),
				$title
			),
		);
	}
	$status = isset( $row['status'] ) ? sanitize_key( (string) $row['status'] ) : 'open';
	if ( 'open' !== $status && 1 !== $same ) {
		return new \WP_Error( 'promise_keeper_retire', __( 'Only an open promise can retire its sentence.', 'promise-keeper' ), array( 'status' => 409 ) );
	}
	$post = get_post( $post_id );
	if ( ! $post instanceof \WP_Post ) {
		return new \WP_Error( 'promise_keeper_retire', __( 'That post was not found.', 'promise-keeper' ), array( 'status' => 404 ) );
	}
	$sentence = isset( $row['sentence'] ) ? (string) $row['sentence'] : '';
	$phrase   = isset( $row['phrase'] ) ? (string) $row['phrase'] : '';
	$html     = (string) $post->post_content;
	$needle   = '';
	if ( '' !== $sentence && false !== strpos( $html, $sentence ) ) {
		$needle = $sentence;
	} elseif ( '' !== $phrase && false !== strpos( $html, $phrase ) ) {
		$needle = $phrase;
	}
	if ( '' === $needle && 1 !== $same ) {
		return new \WP_Error( 'promise_keeper_retire', __( 'The promise is not in the post HTML as plain text.', 'promise-keeper' ), array( 'status' => 409 ) );
	}
	$title  = get_the_title( $post_id );
	$kicker = __( 'Retire the promise', 'promise-keeper' );
	if ( 1 === $same ) {
		$line = sprintf(
			/* translators: %s: post title */
			__( '%s already has a retired sentence.', 'promise-keeper' ),
			$title
		);
	} else {
		$line = sprintf(
			/* translators: %s: post title */
			__( 'Would replace the promise on %s with this wording. The original sentence stays off this card.', 'promise-keeper' ),
			$title
		);
	}
	return array(
		'post_id' => $post_id,
		'hash'    => $hash,
		'title'   => $title,
		'kicker'  => $kicker,
		'text'    => $text,
		'same'    => $same,
		'saved'   => 0,
		'note'    => $line,
	);
}

/**
 * Replace the promise in the post and mark it kept. Never quotes the original sentence.
 *
 * @param int    $post_id Post.
 * @param string $hash    Finding hash.
 * @param mixed  $note    Kept wording.
 * @return array{post_id: int, hash: string, title: string, kicker: string, text: string, same: int, saved: int, note: string}|\WP_Error
 */
function retire_keep( int $post_id, string $hash, $note ) {
	$preview = retire_preview( $post_id, $hash, $note );
	if ( is_wp_error( $preview ) ) {
		return $preview;
	}
	if ( 1 === (int) $preview['same'] ) {
		return new \WP_Error( 'promise_keeper_retire', __( 'That promise already has a retired sentence.', 'promise-keeper' ), array( 'status' => 409 ) );
	}
	$post = get_post( $post_id );
	$row  = finding_for( $post_id, (string) $preview['hash'] );
	if ( ! $post instanceof \WP_Post || array() === $row ) {
		return new \WP_Error( 'promise_keeper_retire', __( 'That promise was not found.', 'promise-keeper' ), array( 'status' => 404 ) );
	}
	$html     = (string) $post->post_content;
	$sentence = isset( $row['sentence'] ) ? (string) $row['sentence'] : '';
	$phrase   = isset( $row['phrase'] ) ? (string) $row['phrase'] : '';
	$needle   = ( '' !== $sentence && false !== strpos( $html, $sentence ) ) ? $sentence : $phrase;
	$next     = retire_once( $html, $needle, (string) $preview['text'] );
	if ( '' === $next ) {
		return new \WP_Error( 'promise_keeper_retire', __( 'The promise is not in the post HTML as plain text.', 'promise-keeper' ), array( 'status' => 409 ) );
	}
	$saved = wp_update_post(
		wp_slash(
			array(
				'ID'           => $post_id,
				'post_content' => $next,
			)
		),
		true
	);
	if ( is_wp_error( $saved ) || (int) $saved < 1 ) {
		return new \WP_Error( 'promise_keeper_retire', __( 'WordPress would not retire that sentence.', 'promise-keeper' ), array( 'status' => 500 ) );
	}
	$fresh = get_post( $post_id );
	$body  = $fresh instanceof \WP_Post ? (string) $fresh->post_content : '';
	if ( false !== strpos( $body, $needle ) || false === strpos( $body, (string) $preview['text'] ) ) {
		return new \WP_Error( 'promise_keeper_retire', __( 'WordPress would not keep that wording.', 'promise-keeper' ), array( 'status' => 500 ) );
	}
	$acted = apply_action( $post_id, (string) $preview['hash'], 'kept' );
	if ( is_wp_error( $acted ) ) {
		return $acted;
	}
	retire_write(
		$post_id,
		(string) $preview['hash'],
		array(
			'prev' => $html,
			'hash' => md5( $body ),
			'text' => (string) $preview['text'],
		)
	);
	$preview['saved'] = 1;
	$preview['same']  = 1;
	$preview['note']  = sprintf(
		/* translators: %s: post title */
		__( 'Retired the promise on %s.', 'promise-keeper' ),
		(string) $preview['title']
	);
	return $preview;
}

/**
 * Restore the previous content and reopen the promise.
 *
 * @param int    $post_id Post.
 * @param string $hash    Finding hash.
 * @return array{post_id: int, hash: string, title: string, note: string, saved: int}|\WP_Error
 */
function retire_undo( int $post_id, string $hash ) {
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return new \WP_Error( 'promise_keeper_cap', __( 'You cannot edit that post.', 'promise-keeper' ), array( 'status' => 403 ) );
	}
	$hash = sanitize_text_field( $hash );
	$map  = retire_map( $post_id );
	if ( ! isset( $map[ $hash ] ) ) {
		return new \WP_Error( 'promise_keeper_retire', __( 'That post has no retired sentence to undo.', 'promise-keeper' ), array( 'status' => 400 ) );
	}
	$post = get_post( $post_id );
	if ( ! $post instanceof \WP_Post ) {
		return new \WP_Error( 'promise_keeper_retire', __( 'That post was not found.', 'promise-keeper' ), array( 'status' => 404 ) );
	}
	$expect = (string) $map[ $hash ]['hash'];
	if ( '' === $expect || md5( (string) $post->post_content ) !== $expect ) {
		return new \WP_Error( 'promise_keeper_retire', __( 'The post changed since this retirement.', 'promise-keeper' ), array( 'status' => 409 ) );
	}
	$ok = wp_update_post(
		wp_slash(
			array(
				'ID'           => $post_id,
				'post_content' => (string) $map[ $hash ]['prev'],
			)
		),
		true
	);
	if ( is_wp_error( $ok ) || (int) $ok < 1 ) {
		return new \WP_Error( 'promise_keeper_retire', __( 'WordPress would not move that retirement.', 'promise-keeper' ), array( 'status' => 500 ) );
	}
	retire_drop( $post_id, $hash );
	$opened = apply_action( $post_id, $hash, 'reopen' );
	if ( is_wp_error( $opened ) ) {
		return $opened;
	}
	return array(
		'post_id' => $post_id,
		'hash'    => $hash,
		'title'   => get_the_title( $post_id ),
		'saved'   => 0,
		'note'    => sprintf(
			/* translators: %s: post title */
			__( 'Moved the retirement off %s. The promise is open again.', 'promise-keeper' ),
			get_the_title( $post_id )
		),
	);
}

/**
 * Stored answer links on one post. Hash => previous content and answer.
 *
 * @param int $post_id Origin.
 * @return array<string, array{prev: string, hash: string, answer: int}>
 */
function link_map( int $post_id ): array {
	if ( $post_id <= 0 ) {
		return array();
	}
	$raw = get_post_meta( $post_id, META_LINK, true );
	if ( ! is_array( $raw ) ) {
		return array();
	}
	$out = array();
	foreach ( $raw as $hash => $row ) {
		$hash = sanitize_text_field( (string) $hash );
		if ( '' === $hash || ! is_array( $row ) || ! array_key_exists( 'prev', $row ) ) {
			continue;
		}
		$answer = isset( $row['answer'] ) ? absint( $row['answer'] ) : 0;
		if ( $answer <= 0 ) {
			continue;
		}
		$out[ $hash ] = array(
			'prev'   => (string) $row['prev'],
			'hash'   => isset( $row['hash'] ) ? (string) $row['hash'] : '',
			'answer' => $answer,
		);
	}
	return $out;
}

/**
 * @param int    $post_id Origin.
 * @param string $hash    Finding hash.
 * @param array  $entry   prev + hash + answer.
 */
function link_write( int $post_id, string $hash, array $entry ): void {
	$map          = link_map( $post_id );
	$map[ $hash ] = $entry;
	update_post_meta( $post_id, META_LINK, $map );
}

/**
 * @param int    $post_id Origin.
 * @param string $hash    Finding hash.
 */
function link_drop( int $post_id, string $hash ): void {
	$map = link_map( $post_id );
	unset( $map[ $hash ] );
	if ( array() === $map ) {
		delete_post_meta( $post_id, META_LINK );
		return;
	}
	update_post_meta( $post_id, META_LINK, $map );
}

/**
 * Inline answer link. Escapes the title. Never quotes a promise sentence.
 *
 * @param int $answer_id Published answer.
 */
function link_anchor( int $answer_id ): string {
	$answer = get_post( $answer_id );
	if ( ! $answer instanceof \WP_Post ) {
		return '';
	}
	$title = get_the_title( $answer_id );
	$url   = get_permalink( $answer_id );
	if ( ! is_string( $url ) || '' === $url ) {
		return '';
	}
	return '<a class="pk-link-answer" href="' . esc_url( $url ) . '">' . esc_html( $title ) . '</a>';
}

/**
 * Replace the first needle with a prepared anchor.
 *
 * @param string $html    Post content.
 * @param string $needle  Sentence or phrase in the HTML.
 * @param string $anchor  Safe replacement markup.
 */
function link_once( string $html, string $needle, string $anchor ): string {
	if ( '' === $needle || '' === $anchor ) {
		return '';
	}
	$pos = strpos( $html, $needle );
	if ( false === $pos ) {
		return '';
	}
	return substr( $html, 0, $pos ) . $anchor . substr( $html, $pos + strlen( $needle ) );
}

/**
 * Answer links the current user can take off again. Titles only.
 *
 * @return list<array{post_id: int, hash: string, title: string}>
 */
function link_undo_rows(): array {
	$out = array();
	if ( ! can_view() ) {
		return $out;
	}
	foreach ( index_rows() as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$post_id = (int) $row['post_id'];
		$hash    = isset( $row['hash'] ) ? sanitize_text_field( (string) $row['hash'] ) : '';
		if ( $post_id <= 0 || '' === $hash ) {
			continue;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			continue;
		}
		$map = link_map( $post_id );
		if ( ! isset( $map[ $hash ] ) ) {
			continue;
		}
		$out[] = array(
			'post_id' => $post_id,
			'hash'    => $hash,
			'title'   => get_the_title( $post_id ),
		);
		if ( count( $out ) >= POINT_LIST ) {
			break;
		}
	}
	if ( $out ) {
		return $out;
	}
	foreach ( get_posts(
		array(
			'post_type'              => array( 'post', 'page' ),
			'post_status'            => 'publish',
			'posts_per_page'         => POINT_LIST,
			'orderby'                => 'modified',
			'order'                  => 'DESC',
			'meta_key'               => META_LINK, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- bounded list of recent linked posts.
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		)
	) as $post ) {
		if ( ! $post instanceof \WP_Post || ! current_user_can( 'edit_post', (int) $post->ID ) ) {
			continue;
		}
		foreach ( link_map( (int) $post->ID ) as $hash => $entry ) {
			unset( $entry );
			$out[] = array(
				'post_id' => (int) $post->ID,
				'hash'    => (string) $hash,
				'title'   => get_the_title( $post ),
			);
			if ( count( $out ) >= POINT_LIST ) {
				return $out;
			}
		}
	}
	return $out;
}

/**
 * Caps, types, and titles for an answer link. Writes nothing. Never returns the sentence.
 *
 * @param int    $post_id   Origin.
 * @param string $hash      Finding hash.
 * @param int    $answer_id Published answer.
 * @return array{post_id: int, hash: string, answer: int, title: string, answerTitle: string, same: int}|\WP_Error
 */
function link_prepare( int $post_id, string $hash, int $answer_id ) {
	if ( ! current_user_can( 'edit_post', $post_id ) || ! current_user_can( 'edit_post', $answer_id ) ) {
		return new \WP_Error( 'promise_keeper_cap', __( 'You cannot edit that post.', 'promise-keeper' ), array( 'status' => 403 ) );
	}
	$hash   = sanitize_text_field( $hash );
	$origin = get_post( $post_id );
	$answer = get_post( $answer_id );
	if ( ! $origin instanceof \WP_Post || ! $answer instanceof \WP_Post ) {
		return new \WP_Error( 'promise_keeper_link', __( 'That post was not found.', 'promise-keeper' ), array( 'status' => 404 ) );
	}
	if ( ! in_array( $origin->post_type, array( 'post', 'page' ), true ) || ! in_array( $answer->post_type, array( 'post', 'page' ), true ) ) {
		return new \WP_Error( 'promise_keeper_link', __( 'Link a post or page to another post or page.', 'promise-keeper' ), array( 'status' => 400 ) );
	}
	if ( 'publish' !== $answer->post_status ) {
		return new \WP_Error( 'promise_keeper_link', __( 'Only a published post can keep a promise.', 'promise-keeper' ), array( 'status' => 409 ) );
	}
	if ( $post_id === $answer_id ) {
		return new \WP_Error( 'promise_keeper_link', __( 'Link a different post.', 'promise-keeper' ), array( 'status' => 400 ) );
	}
	if ( '' === link_anchor( $answer_id ) ) {
		return new \WP_Error( 'promise_keeper_link', __( 'That answer has no permalink.', 'promise-keeper' ), array( 'status' => 409 ) );
	}
	$row = finding_for( $post_id, $hash );
	$map = link_map( $post_id );
	if ( array() === $row ) {
		if ( ! isset( $map[ $hash ] ) ) {
			return new \WP_Error( 'promise_keeper_link', __( 'That promise was not found.', 'promise-keeper' ), array( 'status' => 404 ) );
		}
		$same = ( (int) $map[ $hash ]['answer'] === $answer_id ) ? 1 : 0;
		return array(
			'post_id'     => $post_id,
			'hash'        => $hash,
			'answer'      => $answer_id,
			'title'       => get_the_title( $post_id ),
			'answerTitle' => get_the_title( $answer_id ),
			'same'        => $same,
		);
	}
	$map_hit = isset( $map[ $hash ] ) ? 1 : 0;
	$same    = ( $map_hit && (int) $map[ $hash ]['answer'] === $answer_id ) ? 1 : 0;
	return array(
		'post_id'     => $post_id,
		'hash'        => $hash,
		'answer'      => $answer_id,
		'title'       => get_the_title( $post_id ),
		'answerTitle' => get_the_title( $answer_id ),
		'same'        => $same,
	);
}

/**
 * Dry-run of an in-content answer link. Nothing is stored. Never returns the promise sentence.
 *
 * @param int    $post_id   Origin.
 * @param string $hash      Finding hash.
 * @param int    $answer_id Published answer.
 * @return array{post_id: int, hash: string, answer: int, title: string, answerTitle: string, kicker: string, same: int, saved: int, note: string}|\WP_Error
 */
function link_preview( int $post_id, string $hash, int $answer_id ) {
	$ready = link_prepare( $post_id, $hash, $answer_id );
	if ( is_wp_error( $ready ) ) {
		return $ready;
	}
	$row    = finding_for( $post_id, (string) $ready['hash'] );
	$map    = link_map( $post_id );
	$hash   = (string) $ready['hash'];
	$status = isset( $row['status'] ) ? sanitize_key( (string) $row['status'] ) : '';
	if ( isset( $map[ $hash ] ) && 1 !== (int) $ready['same'] ) {
		return new \WP_Error( 'promise_keeper_link', __( 'That promise already links to another post.', 'promise-keeper' ), array( 'status' => 409 ) );
	}
	if ( array() !== $row && 'open' !== $status && 1 !== (int) $ready['same'] ) {
		return new \WP_Error( 'promise_keeper_link', __( 'Only an open promise can become a link.', 'promise-keeper' ), array( 'status' => 409 ) );
	}
	if ( array() !== $row && 1 !== (int) $ready['same'] ) {
		$post     = get_post( $post_id );
		$html     = $post instanceof \WP_Post ? (string) $post->post_content : '';
		$sentence = isset( $row['sentence'] ) ? (string) $row['sentence'] : '';
		$phrase   = isset( $row['phrase'] ) ? (string) $row['phrase'] : '';
		$needle   = '';
		if ( '' !== $sentence && false !== strpos( $html, $sentence ) ) {
			$needle = $sentence;
		} elseif ( '' !== $phrase && false !== strpos( $html, $phrase ) ) {
			$needle = $phrase;
		}
		if ( '' === $needle ) {
			return new \WP_Error( 'promise_keeper_link', __( 'The promise is not in the post HTML as plain text.', 'promise-keeper' ), array( 'status' => 409 ) );
		}
	}
	$kicker = __( 'Read the answer', 'promise-keeper' );
	if ( 1 === (int) $ready['same'] ) {
		$note = sprintf(
			/* translators: 1: origin title, 2: answer title */
			__( '%1$s already links to %2$s.', 'promise-keeper' ),
			(string) $ready['title'],
			(string) $ready['answerTitle']
		);
	} else {
		$note = sprintf(
			/* translators: 1: origin title, 2: answer title */
			__( 'Would replace the promise on %1$s with a link to %2$s. The original sentence stays off this card.', 'promise-keeper' ),
			(string) $ready['title'],
			(string) $ready['answerTitle']
		);
	}
	return array(
		'post_id'     => (int) $ready['post_id'],
		'hash'        => $hash,
		'answer'      => (int) $ready['answer'],
		'title'       => (string) $ready['title'],
		'answerTitle' => (string) $ready['answerTitle'],
		'kicker'      => $kicker,
		'same'        => (int) $ready['same'],
		'saved'       => 0,
		'note'        => $note,
	);
}

/**
 * Replace the promise with a link and mark it kept. Never quotes the original sentence.
 *
 * @param int    $post_id   Origin.
 * @param string $hash      Finding hash.
 * @param int    $answer_id Published answer.
 * @return array{post_id: int, hash: string, answer: int, title: string, answerTitle: string, kicker: string, same: int, saved: int, note: string}|\WP_Error
 */
function link_keep( int $post_id, string $hash, int $answer_id ) {
	$preview = link_preview( $post_id, $hash, $answer_id );
	if ( is_wp_error( $preview ) ) {
		return $preview;
	}
	if ( 1 === (int) $preview['same'] ) {
		return new \WP_Error( 'promise_keeper_link', __( 'That promise already links to this post.', 'promise-keeper' ), array( 'status' => 409 ) );
	}
	$post = get_post( $post_id );
	$row  = finding_for( $post_id, (string) $preview['hash'] );
	if ( ! $post instanceof \WP_Post || array() === $row ) {
		return new \WP_Error( 'promise_keeper_link', __( 'That promise was not found.', 'promise-keeper' ), array( 'status' => 404 ) );
	}
	$html     = (string) $post->post_content;
	$sentence = isset( $row['sentence'] ) ? (string) $row['sentence'] : '';
	$phrase   = isset( $row['phrase'] ) ? (string) $row['phrase'] : '';
	$needle   = ( '' !== $sentence && false !== strpos( $html, $sentence ) ) ? $sentence : $phrase;
	$anchor   = link_anchor( (int) $preview['answer'] );
	$next     = link_once( $html, $needle, $anchor );
	if ( '' === $next ) {
		return new \WP_Error( 'promise_keeper_link', __( 'The promise is not in the post HTML as plain text.', 'promise-keeper' ), array( 'status' => 409 ) );
	}
	$saved = wp_update_post(
		wp_slash(
			array(
				'ID'           => $post_id,
				'post_content' => $next,
			)
		),
		true
	);
	if ( is_wp_error( $saved ) || (int) $saved < 1 ) {
		return new \WP_Error( 'promise_keeper_link', __( 'WordPress would not write that link.', 'promise-keeper' ), array( 'status' => 500 ) );
	}
	$fresh = get_post( $post_id );
	$body  = $fresh instanceof \WP_Post ? (string) $fresh->post_content : '';
	if ( false !== strpos( $body, $needle ) || false === strpos( $body, 'pk-link-answer' ) ) {
		return new \WP_Error( 'promise_keeper_link', __( 'WordPress would not keep that link.', 'promise-keeper' ), array( 'status' => 500 ) );
	}
	$acted = apply_action( $post_id, (string) $preview['hash'], 'kept' );
	if ( is_wp_error( $acted ) ) {
		return $acted;
	}
	link_write(
		$post_id,
		(string) $preview['hash'],
		array(
			'prev'   => $html,
			'hash'   => md5( $body ),
			'answer' => (int) $preview['answer'],
		)
	);
	$preview['saved'] = 1;
	$preview['same']  = 1;
	$preview['note']  = sprintf(
		/* translators: 1: origin title, 2: answer title */
		__( 'Linked %1$s to %2$s.', 'promise-keeper' ),
		(string) $preview['title'],
		(string) $preview['answerTitle']
	);
	return $preview;
}

/**
 * Restore the previous content and reopen the promise.
 *
 * @param int    $post_id Origin.
 * @param string $hash    Finding hash.
 * @return array{post_id: int, hash: string, title: string, note: string, saved: int}|\WP_Error
 */
function link_undo( int $post_id, string $hash ) {
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return new \WP_Error( 'promise_keeper_cap', __( 'You cannot edit that post.', 'promise-keeper' ), array( 'status' => 403 ) );
	}
	$hash = sanitize_text_field( $hash );
	$map  = link_map( $post_id );
	if ( ! isset( $map[ $hash ] ) ) {
		return new \WP_Error( 'promise_keeper_link', __( 'That post has no answer link to undo.', 'promise-keeper' ), array( 'status' => 400 ) );
	}
	$post = get_post( $post_id );
	if ( ! $post instanceof \WP_Post ) {
		return new \WP_Error( 'promise_keeper_link', __( 'That post was not found.', 'promise-keeper' ), array( 'status' => 404 ) );
	}
	$expect = (string) $map[ $hash ]['hash'];
	if ( '' === $expect || md5( (string) $post->post_content ) !== $expect ) {
		return new \WP_Error( 'promise_keeper_link', __( 'The post changed since this link.', 'promise-keeper' ), array( 'status' => 409 ) );
	}
	$ok = wp_update_post(
		wp_slash(
			array(
				'ID'           => $post_id,
				'post_content' => (string) $map[ $hash ]['prev'],
			)
		),
		true
	);
	if ( is_wp_error( $ok ) || (int) $ok < 1 ) {
		return new \WP_Error( 'promise_keeper_link', __( 'WordPress would not move that link.', 'promise-keeper' ), array( 'status' => 500 ) );
	}
	link_drop( $post_id, $hash );
	$opened = apply_action( $post_id, $hash, 'reopen' );
	if ( is_wp_error( $opened ) ) {
		return $opened;
	}
	return array(
		'post_id' => $post_id,
		'hash'    => $hash,
		'title'   => get_the_title( $post_id ),
		'saved'   => 0,
		'note'    => sprintf(
			/* translators: %s: origin title */
			__( 'Moved the answer link off %s. The promise is open again.', 'promise-keeper' ),
			get_the_title( $post_id )
		),
	);
}

/**
 * Lanes the kanban understands. Dismissed stays off the board.
 *
 * @return array<string, string>
 */
function board_lane_labels(): array {
	return array(
		'open'    => __( 'Open', 'promise-keeper' ),
		'snoozed' => __( 'Snoozed', 'promise-keeper' ),
		'kept'    => __( 'Kept', 'promise-keeper' ),
	);
}

/**
 * @param string $lane Raw lane.
 */
function sanitize_board_lane( string $lane ): string {
	$lane = sanitize_key( $lane );
	return isset( board_lane_labels()[ $lane ] ) ? $lane : '';
}

/**
 * Current board lane for an index row. Expired snoozes sit in Open.
 *
 * @param array<string, mixed> $row Index row.
 */
function board_lane_of( array $row ): string {
	$status = isset( $row['status'] ) ? sanitize_key( (string) $row['status'] ) : 'open';
	$snooze = isset( $row['snooze'] ) ? (int) $row['snooze'] : 0;
	if ( 'kept' === $status ) {
		return 'kept';
	}
	if ( 'dismissed' === $status ) {
		return 'dismissed';
	}
	if ( 'snoozed' === $status && $snooze > time() ) {
		return 'snoozed';
	}
	return 'open';
}

/**
 * Title-only card. Never the sentence.
 *
 * @param array<string, mixed> $row Index row.
 * @return array{id: int, hash: string, title: string, lane: string, age: string, edit: string}|null
 */
function board_card( array $row ) {
	$post_id = isset( $row['post_id'] ) ? (int) $row['post_id'] : 0;
	$hash    = isset( $row['hash'] ) ? sanitize_text_field( (string) $row['hash'] ) : '';
	if ( $post_id <= 0 || '' === $hash || ! current_user_can( 'edit_post', $post_id ) ) {
		return null;
	}
	$lane = board_lane_of( $row );
	if ( ! isset( board_lane_labels()[ $lane ] ) ) {
		return null;
	}
	$title = isset( $row['title'] ) ? (string) $row['title'] : get_the_title( $post_id );
	$edit  = get_edit_post_link( $post_id, 'raw' );
	return array(
		'id'    => $post_id,
		'hash'  => $hash,
		'title' => $title,
		'lane'  => $lane,
		'age'   => age_line( isset( $row['when'] ) ? (int) $row['when'] : 0 ),
		'edit'  => is_string( $edit ) ? $edit : '',
	);
}

/**
 * Open (newest first), snoozed, and kept lanes. Titles only.
 *
 * @return array{lanes: list<array{key: string, label: string, items: list<array{id: int, hash: string, title: string, lane: string, age: string, edit: string}>}>}|\WP_Error
 */
function board_lanes() {
	if ( ! can_view() ) {
		return new \WP_Error( 'promise_keeper_cap', __( 'You cannot see those promises.', 'promise-keeper' ), array( 'status' => 403 ) );
	}
	$buckets = array(
		'open'    => array(),
		'snoozed' => array(),
		'kept'    => array(),
	);
	$open    = array();
	$snoozed = array();
	$kept    = array();
	foreach ( index_rows() as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$card = board_card( $row );
		if ( null === $card ) {
			continue;
		}
		if ( 'open' === $card['lane'] ) {
			$open[] = array(
				'card' => $card,
				'when' => isset( $row['when'] ) ? (int) $row['when'] : 0,
			);
		} elseif ( 'snoozed' === $card['lane'] ) {
			$snoozed[] = array(
				'card' => $card,
				'when' => isset( $row['snooze'] ) ? (int) $row['snooze'] : 0,
			);
		} elseif ( 'kept' === $card['lane'] ) {
			$kept[] = array(
				'card' => $card,
				'when' => isset( $row['acted'] ) ? (int) $row['acted'] : ( isset( $row['when'] ) ? (int) $row['when'] : 0 ),
			);
		}
	}
	usort(
		$open,
		static function ( $a, $b ) {
			return ( (int) $b['when'] ) <=> ( (int) $a['when'] );
		}
	);
	usort(
		$snoozed,
		static function ( $a, $b ) {
			return ( (int) $a['when'] ) <=> ( (int) $b['when'] );
		}
	);
	usort(
		$kept,
		static function ( $a, $b ) {
			return ( (int) $b['when'] ) <=> ( (int) $a['when'] );
		}
	);
	foreach ( array_slice( $open, 0, BOARD_MAX ) as $pack ) {
		$buckets['open'][] = $pack['card'];
	}
	foreach ( array_slice( $snoozed, 0, BOARD_MAX ) as $pack ) {
		$buckets['snoozed'][] = $pack['card'];
	}
	foreach ( array_slice( $kept, 0, BOARD_MAX ) as $pack ) {
		$buckets['kept'][] = $pack['card'];
	}
	$lanes = array();
	foreach ( board_lane_labels() as $key => $label ) {
		$lanes[] = array(
			'key'   => $key,
			'label' => $label,
			'items' => $buckets[ $key ],
		);
	}
	return array(
		'lanes' => $lanes,
	);
}

/**
 * Index row for one finding, or an error.
 *
 * @param int    $post_id Post.
 * @param string $hash    Finding hash.
 * @return array<string, mixed>|\WP_Error
 */
function board_row( int $post_id, string $hash ) {
	$hash = sanitize_text_field( $hash );
	if ( $post_id <= 0 || '' === $hash ) {
		return new \WP_Error( 'promise_keeper_board', __( 'Pick a promise on the board.', 'promise-keeper' ), array( 'status' => 400 ) );
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return new \WP_Error( 'promise_keeper_cap', __( 'You cannot edit that post.', 'promise-keeper' ), array( 'status' => 403 ) );
	}
	foreach ( index_rows() as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		if ( (int) $row['post_id'] === $post_id && (string) $row['hash'] === $hash ) {
			return $row;
		}
	}
	return new \WP_Error( 'promise_keeper_board', __( 'That promise is not on the board.', 'promise-keeper' ), array( 'status' => 404 ) );
}

/**
 * Dry-run a lane change. Titles only — never the sentence.
 *
 * @param int    $post_id Post.
 * @param string $hash    Finding hash.
 * @param string $lane    open, snoozed, or kept.
 * @return array{post_id: int, hash: string, title: string, from: string, to: string, copy: string, note: string}|\WP_Error
 */
function board_preview( int $post_id, string $hash, string $lane ) {
	if ( ! can_view() ) {
		return new \WP_Error( 'promise_keeper_cap', __( 'You cannot see those promises.', 'promise-keeper' ), array( 'status' => 403 ) );
	}
	$lane = sanitize_board_lane( $lane );
	if ( '' === $lane ) {
		return new \WP_Error( 'promise_keeper_board', __( 'Pick an open, snoozed, or kept lane.', 'promise-keeper' ), array( 'status' => 400 ) );
	}
	$row = board_row( $post_id, $hash );
	if ( is_wp_error( $row ) ) {
		return $row;
	}
	$from = board_lane_of( $row );
	if ( ! isset( board_lane_labels()[ $from ] ) ) {
		return new \WP_Error( 'promise_keeper_board', __( 'Dismissed promises stay off the board.', 'promise-keeper' ), array( 'status' => 400 ) );
	}
	$title = isset( $row['title'] ) ? (string) $row['title'] : get_the_title( $post_id );
	if ( $from === $lane ) {
		return new \WP_Error( 'promise_keeper_board', __( 'That promise is already in that lane.', 'promise-keeper' ), array( 'status' => 400 ) );
	}
	$labels = board_lane_labels();
	return array(
		'post_id' => $post_id,
		'hash'    => sanitize_text_field( $hash ),
		'title'   => $title,
		'from'    => $from,
		'to'      => $lane,
		'copy'    => $title,
		'note'    => sprintf(
			/* translators: 1: post title, 2: destination lane */
			__( 'Preview: would move %1$s to %2$s.', 'promise-keeper' ),
			$title,
			$labels[ $lane ]
		),
	);
}

/**
 * Snapshot used to undo a kanban move.
 *
 * @param int    $post_id Post.
 * @param string $hash    Finding hash.
 * @return array{status: string, snooze: int, follow: int, acted: int, who: int}
 */
function board_prev_state( int $post_id, string $hash ): array {
	$state = post_state( $post_id );
	if ( isset( $state[ $hash ] ) && is_array( $state[ $hash ] ) ) {
		return $state[ $hash ];
	}
	return array(
		'status' => 'open',
		'snooze' => 0,
		'follow' => 0,
		'acted'  => 0,
		'who'    => 0,
	);
}

/**
 * Write a restored status back onto the site-wide index.
 *
 * @param int                                          $post_id Post.
 * @param string                                       $hash    Finding hash.
 * @param array{status: string, snooze: int, acted: int, who: int} $row State.
 */
function board_index_write( int $post_id, string $hash, array $row ): void {
	$index = index_rows();
	foreach ( $index as $i => $item ) {
		if ( ! is_array( $item ) ) {
			continue;
		}
		if ( (int) $item['post_id'] === $post_id && (string) $item['hash'] === $hash ) {
			$index[ $i ]['status'] = $row['status'];
			$index[ $i ]['snooze'] = $row['snooze'];
			$index[ $i ]['acted']  = $row['acted'];
			$index[ $i ]['who']    = $row['who'];
		}
	}
	update_option( OPTION_INDEX, $index, false );
}

/**
 * Move a promise to another lane. Undo pointer lives in user meta.
 *
 * @param int    $post_id Post.
 * @param string $hash    Finding hash.
 * @param string $lane    open, snoozed, or kept.
 * @return array{post_id: int, hash: string, title: string, from: string, to: string, note: string, lanes: list<array{key: string, label: string, items: list<array{id: int, hash: string, title: string, lane: string, age: string, edit: string}>}>}|\WP_Error
 */
function board_move( int $post_id, string $hash, string $lane ) {
	$prep = board_preview( $post_id, $hash, $lane );
	if ( is_wp_error( $prep ) ) {
		return $prep;
	}
	$hash = sanitize_text_field( $hash );
	$prev = board_prev_state( $post_id, $hash );
	$map  = array(
		'open'    => 'reopen',
		'snoozed' => 'snooze',
		'kept'    => 'kept',
	);
	$did  = apply_action( $post_id, $hash, $map[ $lane ], 7, '' );
	if ( is_wp_error( $did ) ) {
		return $did;
	}
	update_user_meta(
		get_current_user_id(),
		META_BOARD,
		array(
			'post'  => $post_id,
			'hash'  => $hash,
			'title' => $prep['title'],
			'from'  => $prep['from'],
			'to'    => $prep['to'],
			'prev'  => $prev,
		)
	);
	$fresh = board_lanes();
	$lanes = is_wp_error( $fresh ) ? array() : $fresh['lanes'];
	$label = board_lane_labels()[ $lane ];
	return array(
		'post_id' => $post_id,
		'hash'    => $hash,
		'title'   => $prep['title'],
		'from'    => $prep['from'],
		'to'      => $prep['to'],
		'note'    => sprintf(
			/* translators: 1: post title, 2: destination lane */
			__( 'Moved %1$s to %2$s.', 'promise-keeper' ),
			$prep['title'],
			$label
		),
		'lanes'   => $lanes,
	);
}

/**
 * Restore the previous lane for this user's last kanban move.
 *
 * @return array{post_id: int, hash: string, title: string, note: string, lanes: list<array{key: string, label: string, items: list<array{id: int, hash: string, title: string, lane: string, age: string, edit: string}>}>}|\WP_Error
 */
function board_undo() {
	if ( ! can_view() ) {
		return new \WP_Error( 'promise_keeper_cap', __( 'You cannot see those promises.', 'promise-keeper' ), array( 'status' => 403 ) );
	}
	$uid   = get_current_user_id();
	$saved = get_user_meta( $uid, META_BOARD, true );
	if ( ! is_array( $saved ) || empty( $saved['post'] ) || empty( $saved['hash'] ) || empty( $saved['prev'] ) || ! is_array( $saved['prev'] ) ) {
		return new \WP_Error( 'promise_keeper_board', __( 'No board move to undo.', 'promise-keeper' ), array( 'status' => 400 ) );
	}
	$post_id = (int) $saved['post'];
	$hash    = sanitize_text_field( (string) $saved['hash'] );
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return new \WP_Error( 'promise_keeper_cap', __( 'You cannot edit that post.', 'promise-keeper' ), array( 'status' => 403 ) );
	}
	$prev           = board_prev_state( $post_id, $hash );
	$prev['status'] = isset( $saved['prev']['status'] ) ? sanitize_key( (string) $saved['prev']['status'] ) : 'open';
	if ( ! in_array( $prev['status'], array( 'open', 'kept', 'dismissed', 'snoozed' ), true ) ) {
		$prev['status'] = 'open';
	}
	$prev['snooze'] = isset( $saved['prev']['snooze'] ) ? (int) $saved['prev']['snooze'] : 0;
	$prev['follow'] = isset( $saved['prev']['follow'] ) ? absint( $saved['prev']['follow'] ) : 0;
	$prev['acted']  = isset( $saved['prev']['acted'] ) ? (int) $saved['prev']['acted'] : 0;
	$prev['who']    = isset( $saved['prev']['who'] ) ? absint( $saved['prev']['who'] ) : 0;
	$state          = post_state( $post_id );
	$state[ $hash ] = $prev;
	save_post_state( $post_id, $state );
	board_index_write( $post_id, $hash, $prev );
	delete_user_meta( $uid, META_BOARD );
	$title = isset( $saved['title'] ) ? (string) $saved['title'] : get_the_title( $post_id );
	$fresh = board_lanes();
	$lanes = is_wp_error( $fresh ) ? array() : $fresh['lanes'];
	$from  = isset( $saved['from'] ) ? sanitize_board_lane( (string) $saved['from'] ) : 'open';
	$label = ( '' !== $from ) ? board_lane_labels()[ $from ] : board_lane_labels()['open'];
	return array(
		'post_id' => $post_id,
		'hash'    => $hash,
		'title'   => $title,
		'note'    => sprintf(
			/* translators: 1: post title, 2: restored lane */
			__( 'Moved %1$s back to %2$s.', 'promise-keeper' ),
			$title,
			$label
		),
		'lanes'   => $lanes,
	);
}
