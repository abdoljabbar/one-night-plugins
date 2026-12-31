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
 * @return array<string, array{status: string, snooze: int}>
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
		);
	}
	return $out;
}

/**
 * @param int                                          $post_id Post.
 * @param array<string, array{status: string, snooze: int}> $state State.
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
 * Apply kept / dismiss / snooze. Returns the updated row or WP_Error.
 *
 * @param int    $post_id Post.
 * @param string $hash    Finding hash.
 * @param string $action  kept, dismiss, snooze.
 * @return array<string, mixed>|\WP_Error
 */
function apply_action( int $post_id, string $hash, string $action ) {
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return new \WP_Error( 'promise_keeper_cap', __( 'You cannot edit that post.', 'promise-keeper' ), array( 'status' => 403 ) );
	}
	$action = sanitize_key( $action );
	$map    = array(
		'kept'    => 'kept',
		'dismiss' => 'dismissed',
		'snooze'  => 'snoozed',
	);
	if ( ! isset( $map[ $action ] ) ) {
		return new \WP_Error( 'promise_keeper_action', __( 'Unknown action.', 'promise-keeper' ), array( 'status' => 400 ) );
	}
	$state          = post_state( $post_id );
	$now            = time();
	$row            = isset( $state[ $hash ] ) ? $state[ $hash ] : array(
		'status' => 'open',
		'snooze' => 0,
	);
	$row['status']  = $map[ $action ];
	$row['snooze']  = ( 'snoozed' === $row['status'] ) ? ( $now + SNOOZE_SECONDS ) : 0;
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
		}
	}
	update_option( OPTION_INDEX, $index, false );
	return $row;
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

	$phrases = phrases();
	$found   = 0;
	$items   = array();
	$last    = $after;
	foreach ( $query->posts as $post ) {
		if ( ! $post instanceof \WP_Post ) {
			continue;
		}
		$last = (int) $post->ID;
		index_remove_post( $last );
		$hits  = find_promises( (string) $post->post_content, $phrases );
		$state = post_state( $last );
		$when  = (int) get_post_time( 'U', true, $post );
		foreach ( $hits as $hit ) {
			$hash  = $hit['hash'];
			$row   = isset( $state[ $hash ] ) ? $state[ $hash ] : array(
				'status' => 'open',
				'snooze' => 0,
			);
			$entry = array(
				'post_id'  => $last,
				'title'    => get_the_title( $post ),
				'url'      => (string) get_permalink( $post ),
				'edit'     => (string) get_edit_post_link( $post->ID, 'raw' ),
				'phrase'   => $hit['phrase'],
				'sentence' => $hit['sentence'],
				'hash'     => $hash,
				'when'     => $when,
				'status'   => $row['status'],
				'snooze'   => $row['snooze'],
			);
			index_upsert( $entry );
			++$found;
			$items[] = $entry;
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
	delete_metadata( 'post', 0, META_STATE, '', true );
}
