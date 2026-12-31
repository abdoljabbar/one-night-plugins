<?php
/**
 * A couple of overdue promises so the report is not empty.
 *
 * @package OneNight\PromiseKeeper
 */

namespace OneNight\PromiseKeeper;

defined( 'ABSPATH' ) || exit;

$old = get_option( 'promise_keeper_seed', array() );
if ( is_array( $old ) ) {
	foreach ( $old as $pid ) {
		wp_delete_post( (int) $pid, true );
	}
}
foreach ( array( 'The great sequel', 'قسمت بعد', 'The sequel' ) as $title ) {
	$found = get_posts(
		array(
			'post_type'   => array( 'post', 'page' ),
			'post_status' => 'any',
			'title'       => $title,
			'numberposts' => 50,
		)
	);
	foreach ( $found as $post ) {
		wp_delete_post( (int) $post->ID, true );
	}
}
wipe();

$en = wp_insert_post(
	array(
		'post_title'    => 'The great sequel',
		'post_status'   => 'publish',
		'post_content'  => 'Part 2 is on the way. We mean it this time. Stay tuned.',
		'post_name'     => 'the-great-sequel',
		'post_date'     => '2019-03-12 09:00:00',
		'post_date_gmt' => '2019-03-12 09:00:00',
	)
);
$fa = wp_insert_post(
	array(
		'post_title'    => 'قسمت بعد',
		'post_status'   => 'publish',
		'post_content'  => 'ادامهٔ این مطلب به‌زودی می‌آید. منتظر باشید.',
		'post_name'     => 'persian-sequel',
		'post_date'     => '2021-01-01 09:00:00',
		'post_date_gmt' => '2021-01-01 09:00:00',
	)
);

update_option( 'promise_keeper_seed', array( (int) $en, (int) $fa ), false );
scan_batch( 0 );

echo 'SEED OK ' . (int) $en . ' ' . (int) $fa . "\n";
echo 'open ' . count( open_promises() ) . "\n";
