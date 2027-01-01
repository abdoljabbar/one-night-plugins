<?php
/**
 * Playground-only sample totals. Never runs on a real install.
 *
 * @package OneNight\ScrollMeter
 */

namespace OneNight\ScrollMeter;

defined( 'ABSPATH' ) || exit;

/**
 * Fill the dashboard with a fake thirty-day journey so Playground is not empty.
 *
 * @return array{post_id: int, teaser_id: int, next_id: int, state: array<string, mixed>}
 */
function seed_playground(): array {
	$row     = empty_state();
	$daily   = array();
	$total   = 0;
	$hits    = 0;
	$hours   = empty_hours();
	$kinds   = empty_kinds();
	$week    = empty_weekdays();
	$ports   = empty_viewports();
	$lengths = empty_lengths();
	$skips   = empty_skips();

	for ( $i = 29; $i >= 0; $i-- ) {
		$key           = wp_date( 'Y-m-d', time() - ( $i * DAY_IN_SECONDS ) );
		$dow           = (int) wp_date( 'w', time() - ( $i * DAY_IN_SECONDS ) );
		$px            = ( 0 === $i % 7 ) ? 0 : ( 18000 * ( ( $i % 5 ) + 1 ) );
		$daily[ $key ] = $px;
		$total        += $px;
		if ( $px > 0 ) {
			$n                     = 2 + ( $i % 4 );
			$hits                 += $n;
			$week[ $dow ]['px']   += $px;
			$week[ $dow ]['hits'] += $n;
			$hour                  = 9 + ( $i % 10 );
			$hours[ $hour ]       += $n;
		}
	}

	$kinds['post']     = array(
		'px'   => (int) round( $total * 0.72 ),
		'hits' => (int) round( $hits * 0.7 ),
	);
	$kinds['page']     = array(
		'px'   => $total - (int) $kinds['post']['px'],
		'hits' => $hits - (int) $kinds['post']['hits'],
	);
	$ports['desktop']  = array(
		'px'   => (int) round( $total * 0.55 ),
		'hits' => (int) round( $hits * 0.5 ),
	);
	$ports['phone']    = array(
		'px'   => (int) round( $total * 0.3 ),
		'hits' => (int) round( $hits * 0.35 ),
	);
	$ports['tablet']   = array(
		'px'   => $total - $ports['desktop']['px'] - $ports['phone']['px'],
		'hits' => $hits - $ports['desktop']['hits'] - $ports['phone']['hits'],
	);
	$lengths['short']  = array(
		'px'     => (int) round( $total * 0.2 ),
		'hits'   => 12,
		'ending' => 3,
	);
	$lengths['medium'] = array(
		'px'     => (int) round( $total * 0.45 ),
		'hits'   => 20,
		'ending' => 11,
	);
	$lengths['long']   = array(
		'px'     => $total - $lengths['short']['px'] - $lengths['medium']['px'],
		'hits'   => max( 1, $hits - 32 ),
		'ending' => 8,
	);
	$skips['dnt']      = 4;
	$skips['gpc']      = 1;
	$skips['admin']    = 2;
	$skips['empty']    = 0;
	$skips['pause']    = 1;

	$author = get_current_user_id();
	if ( $author < 1 ) {
		$admins = get_users(
			array(
				'role'   => 'administrator',
				'number' => 1,
			)
		);
		$author = $admins ? (int) $admins[0]->ID : 1;
	}

	$post_id = (int) wp_insert_post(
		array(
			'post_title'   => 'Playground Tall Tale',
			'post_status'  => 'publish',
			'post_content' => str_repeat( "<p>Keep scrolling. This is demo copy.</p>\n", 12 )
				. "<h2>The first ridge</h2>\n"
				. str_repeat( "<p>Keep scrolling. This is demo copy.</p>\n", 10 )
				. "<h2>The last valley</h2>\n"
				. str_repeat( "<p>Keep scrolling. This is demo copy.</p>\n", 8 ),
			'post_author'  => $author,
		)
	);
	if ( $post_id > 0 ) {
		$old_trail = get_term_by( 'slug', 'scroll-meter-trail', 'category' );
		if ( $old_trail instanceof \WP_Term ) {
			wp_delete_term( (int) $old_trail->term_id, 'category' );
		}
		$trail    = wp_insert_term(
			'Scroll Meter Trail',
			'category',
			array(
				'slug' => 'scroll-meter-trail',
			)
		);
		$trail_id = is_array( $trail ) ? (int) $trail['term_id'] : 0;
		if ( $trail_id > 0 ) {
			wp_set_object_terms( $post_id, array( $trail_id ), 'category' );
		}
		wp_update_post(
			array(
				'ID'            => $post_id,
				'post_date'     => '2019-03-15 12:00:00',
				'post_date_gmt' => get_gmt_from_date( '2019-03-15 12:00:00' ),
			)
		);
		update_post_meta( $post_id, META_PX, (int) round( $total * 0.4 ) );
		update_post_meta( $post_id, META_HITS, 24 );
		update_post_meta(
			$post_id,
			META_DEPTH,
			array(
				25  => 20,
				50  => 16,
				75  => 9,
				100 => 5,
			)
		);
		save_lab( $post_id, true, 'Keep going — the ridge is close.', 'Take the longer valley. The view is better.' );
		record_lab( $post_id, 'a', (int) round( $total * 0.22 ), 0.4 );
		record_lab( $post_id, 'b', (int) round( $total * 0.12 ), 0.7 );
		save_notes(
			$post_id,
			array(
				25  => 'The ridge is still ahead.',
				50  => 'Halfway. The valley opens.',
				75  => 'Almost at the last turn.',
				100 => 'You walked the whole mile.',
			)
		);
	}

	$teaser_id = (int) wp_insert_post(
		array(
			'post_title'   => 'Playground Teaser',
			'post_status'  => 'publish',
			'post_content' => str_repeat( "<p>A short walk, then they left.</p>\n", 4 ),
			'post_author'  => $author,
		)
	);
	if ( $teaser_id > 0 ) {
		update_post_meta( $teaser_id, META_PX, (int) round( $total * 0.08 ) );
		update_post_meta( $teaser_id, META_HITS, 9 );
		update_post_meta(
			$teaser_id,
			META_DEPTH,
			array(
				25  => 4,
				50  => 2,
				75  => 0,
				100 => 0,
			)
		);
	}

	$row['total_px'] = $total;
	$row['hits']     = $hits;
	$row['since']    = time() - ( 29 * DAY_IN_SECONDS );
	$row['daily']    = $daily;
	$months          = array();
	foreach ( $daily as $day => $px ) {
		$key            = substr( (string) $day, 0, 7 );
		$months[ $key ] = ( isset( $months[ $key ] ) ? (int) $months[ $key ] : 0 ) + (int) $px;
	}
	foreach ( month_keys( 12 ) as $i => $key ) {
		if ( isset( $months[ $key ] ) ) {
			continue;
		}
		$months[ $key ] = ( 0 === $i % 4 ) ? 0 : ( 22000 * ( ( $i % 5 ) + 1 ) );
	}
	$row['months']       = prune_months( $months );
	$row['interest_sum'] = $hits * 62;
	$row['interest_n']   = $hits;
	$row['depth']        = array(
		25  => (int) round( $hits * 0.8 ),
		50  => (int) round( $hits * 0.55 ),
		75  => (int) round( $hits * 0.3 ),
		100 => (int) round( $hits * 0.18 ),
	);
	$row['hours']        = $hours;
	$row['viewports']    = $ports;
	$row['kinds']        = $kinds;
	$row['weekdays']     = $week;
	$row['skips']        = $skips;
	$row['authors']      = array(
		$author => array(
			'px'   => $total,
			'hits' => $hits,
			'name' => 'Demo',
		),
	);
	$row['lengths']      = $lengths;
	update_option( OPTION_STATE, $row, false );
	save_settings(
		array(
			'toast'    => false,
			'progress' => true,
			'tall'     => false,
			'badge'    => true,
		)
	);

	$next_id = (int) wp_insert_post(
		array(
			'post_title'   => 'Playground Last Valley',
			'post_status'  => 'publish',
			'post_content' => str_repeat( "<p>The walk continues here.</p>\n", 8 ),
			'post_author'  => $author,
		)
	);
	if ( $post_id > 0 && $next_id > 0 ) {
		save_next_stop( $post_id, $next_id );
	}
	if ( $post_id > 0 && $next_id > 0 && $teaser_id > 0 ) {
		save_ride(
			'Playground Night Ride',
			'A short walk through the demo posts.',
			array( $post_id, $next_id, $teaser_id )
		);
	}

	return array(
		'post_id'   => $post_id,
		'teaser_id' => $teaser_id,
		'next_id'   => $next_id,
		'state'     => $row,
	);
}
