<?php
/**
 * Playground-only sample promises. Never runs on a real install by itself.
 *
 * @package OneNight\PromiseKeeper
 */

namespace OneNight\PromiseKeeper;

defined( 'ABSPATH' ) || exit;

/**
 * Plant a 2019 “coming soon” so the report is not empty in Playground.
 *
 * @return array{post_id: int}
 */
function seed_playground(): array {
	$id = (int) wp_insert_post(
		array(
			'post_title'    => 'Playground sequel',
			'post_status'   => 'publish',
			'post_content'  => 'Part 2 is on the way. Stay tuned.',
			'post_date'     => '2019-04-01 12:00:00',
			'post_date_gmt' => '2019-04-01 12:00:00',
		)
	);
	if ( $id > 0 ) {
		$old_trail = get_term_by( 'slug', 'promise-keeper-trail', 'category' );
		if ( $old_trail instanceof \WP_Term ) {
			wp_delete_term( (int) $old_trail->term_id, 'category' );
		}
		$trail    = wp_insert_term(
			'Promise Keeper Trail',
			'category',
			array(
				'slug' => 'promise-keeper-trail',
			)
		);
		$trail_id = is_array( $trail ) ? (int) $trail['term_id'] : 0;
		if ( $trail_id > 0 ) {
			wp_set_object_terms( $id, array( $trail_id ), 'category' );
		}
	}
	$after = 0;
	do {
		$batch = scan_batch( $after );
		$after = (int) $batch['after'];
	} while ( empty( $batch['done'] ) );
	if ( $id > 0 ) {
		foreach ( open_promises() as $row ) {
			if ( (int) $row['post_id'] === $id && ! empty( $row['hash'] ) ) {
				schedule_follow_up( $id, (string) $row['hash'], plan_min_day() );
				break;
			}
		}
		wp_insert_post(
			array(
				'post_title'   => 'Playground answer',
				'post_status'  => 'publish',
				'post_content' => 'The sequel shipped as this handbook.',
			)
		);
		wp_insert_post(
			array(
				'post_title'    => 'Playground press column',
				'post_status'   => 'publish',
				'post_content'  => 'Part 2 is on the way.',
				'post_date'     => '2020-02-02 12:00:00',
				'post_date_gmt' => '2020-02-02 12:00:00',
			)
		);
	}
	return array(
		'post_id' => $id,
	);
}
