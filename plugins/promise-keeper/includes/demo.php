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
	$id    = (int) wp_insert_post(
		array(
			'post_title'    => 'Playground sequel',
			'post_status'   => 'publish',
			'post_content'  => 'Part 2 is on the way. Stay tuned.',
			'post_date'     => '2019-04-01 12:00:00',
			'post_date_gmt' => '2019-04-01 12:00:00',
		)
	);
	$after = 0;
	do {
		$batch = scan_batch( $after );
		$after = (int) $batch['after'];
	} while ( empty( $batch['done'] ) );
	return array(
		'post_id' => $id,
	);
}
