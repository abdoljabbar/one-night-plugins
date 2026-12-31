<?php
/**
 * Options and post meta. Totals only — no visitor identity.
 *
 * @package OneNight\ScrollMeter
 */

namespace OneNight\ScrollMeter;

defined( 'ABSPATH' ) || exit;

/**
 * @return array{toast: bool}
 */
function settings(): array {
	$saved = get_option( OPTION_SETTINGS, array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}
	return array(
		'toast' => ! empty( $saved['toast'] ),
	);
}

/**
 * @param array{toast?: bool} $next Settings to keep.
 */
function save_settings( array $next ): void {
	update_option(
		OPTION_SETTINGS,
		array(
			'toast' => ! empty( $next['toast'] ),
		),
		false
	);
}

/**
 * @return array{total_px: int, hits: int, since: int, daily: array<string, int>, interest_sum: int, interest_n: int}
 */
function empty_state(): array {
	return array(
		'total_px'     => 0,
		'hits'         => 0,
		'since'        => time(),
		'daily'        => array(),
		'interest_sum' => 0,
		'interest_n'   => 0,
	);
}

/**
 * @return array{total_px: int, hits: int, since: int, daily: array<string, int>, interest_sum: int, interest_n: int}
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
	return array(
		'total_px'     => isset( $saved['total_px'] ) ? max( 0, (int) $saved['total_px'] ) : 0,
		'hits'         => isset( $saved['hits'] ) ? max( 0, (int) $saved['hits'] ) : 0,
		'since'        => $since,
		'daily'        => $daily,
		'interest_sum' => isset( $saved['interest_sum'] ) ? max( 0, (int) $saved['interest_sum'] ) : 0,
		'interest_n'   => isset( $saved['interest_n'] ) ? max( 0, (int) $saved['interest_n'] ) : 0,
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
 * @param int   $px    CSS pixels (already non-negative).
 * @param int   $post_id Post ID or 0.
 * @param float $depth Max depth 0–1.
 * @return array{total_px: int, hits: int, since: int, daily: array<string, int>, interest_sum: int, interest_n: int}
 */
function record( int $px, int $post_id, float $depth ): array {
	$px              = max( 0, $px );
	$row             = state();
	$today           = wp_date( 'Y-m-d' );
	$daily           = $row['daily'];
	$current         = isset( $daily[ $today ] ) ? (int) $daily[ $today ] : 0;
	$daily[ $today ] = $current + $px;
	$daily           = prune_daily( $daily );

	$index = interest_index( px_to_meters( (float) $px ), $depth );

	$row['total_px']     = $row['total_px'] + $px;
	$row['hits']         = $row['hits'] + 1;
	$row['daily']        = $daily;
	$row['interest_sum'] = $row['interest_sum'] + $index;
	$row['interest_n']   = $row['interest_n'] + 1;
	update_option( OPTION_STATE, $row, false );

	if ( $post_id > 0 && post_is_public( $post_id ) ) {
		$prev = (int) get_post_meta( $post_id, META_PX, true );
		update_post_meta( $post_id, META_PX, $prev + $px );
		$hits = (int) get_post_meta( $post_id, META_HITS, true );
		update_post_meta( $post_id, META_HITS, $hits + 1 );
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
 * @return list<array{id: int, title: string, px: int, hits: int, url: string}>
 */
function leaderboard( int $limit = BOARD_SIZE ): array {
	$query = new \WP_Query(
		array(
			'post_type'              => array( 'post', 'page' ),
			'post_status'            => 'publish',
			'meta_key'               => META_PX, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- leaderboard is a small meta lookup on the admin page.
			'orderby'                => 'meta_value_num',
			'order'                  => 'DESC',
			'posts_per_page'         => $limit,
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		)
	);
	$rows  = array();
	foreach ( $query->posts as $post ) {
		if ( ! $post instanceof \WP_Post ) {
			continue;
		}
		$px = (int) get_post_meta( $post->ID, META_PX, true );
		if ( $px <= 0 ) {
			continue;
		}
		$rows[] = array(
			'id'    => (int) $post->ID,
			'title' => get_the_title( $post ),
			'px'    => $px,
			'hits'  => (int) get_post_meta( $post->ID, META_HITS, true ),
			'url'   => (string) get_permalink( $post ),
		);
	}
	return $rows;
}

/**
 * Wipe plugin data. Used by uninstall and tests.
 */
function wipe(): void {
	delete_option( OPTION_STATE );
	delete_option( OPTION_SETTINGS );
	delete_metadata( 'post', 0, META_PX, '', true );
	delete_metadata( 'post', 0, META_HITS, '', true );
	clear_rate();
}
