<?php
/**
 * Tall post plus a few days of fake distance so the dashboard is not empty.
 *
 * @package OneNight\ScrollMeter
 */

namespace OneNight\ScrollMeter;

defined( 'ABSPATH' ) || exit;

$old = get_option( 'scroll_meter_seed_id', 0 );
if ( is_array( $old ) ) {
	foreach ( $old as $pid ) {
		wp_delete_post( (int) $pid, true );
	}
} elseif ( (int) $old > 0 ) {
	wp_delete_post( (int) $old, true );
}
foreach ( array( 'Scroll Meter Tall Tale', 'Scroll Meter About', 'Scroll Meter Teaser', 'Scroll Meter Finisher', 'Scroll Meter Silent Piece', 'Scroll Meter Private Note', 'Scroll Meter Lab Note', 'Scroll Meter Mile Note' ) as $title ) {
	$found = get_posts(
		array(
			'post_type'   => array( 'post', 'page' ),
			'post_status' => 'any',
			'title'       => $title,
			'numberposts' => 20,
		)
	);
	foreach ( $found as $post ) {
		wp_delete_post( (int) $post->ID, true );
	}
}

$content = '<p>' . esc_html( str_repeat( 'Scroll past this line. ', 40 ) ) . '</p>';
for ( $i = 0; $i < 80; $i++ ) {
	if ( 10 === $i ) {
		$content .= '<h2>' . esc_html( 'The first ridge' ) . '</h2>';
	}
	if ( 50 === $i ) {
		$content .= '<h2>' . esc_html( 'The last valley' ) . '</h2>';
	}
	$content .= '<p>' . esc_html( sprintf( 'Paragraph %d. %s', $i + 1, str_repeat( 'The page keeps going. ', 24 ) ) ) . '</p>';
}

$jabbar = get_user_by( 'login', 'jabbar' );
$maya   = get_user_by( 'login', 'maya' );
$jid    = $jabbar instanceof \WP_User ? (int) $jabbar->ID : 0;
$mid    = $maya instanceof \WP_User ? (int) $maya->ID : $jid;

$post_id = wp_insert_post(
	array(
		'post_title'   => 'Scroll Meter Tall Tale',
		'post_status'  => 'publish',
		'post_content' => $content,
		'post_name'    => 'scroll-meter-tall-tale',
		'post_type'    => 'post',
		'post_author'  => $jid,
	)
);

if ( $post_id <= 0 ) {
	echo "SEED FAILED\n";
	exit( 1 );
}

$page_id = wp_insert_post(
	array(
		'post_title'   => 'Scroll Meter About',
		'post_status'  => 'publish',
		'post_content' => '<p>' . esc_html( str_repeat( 'A shorter page. ', 30 ) ) . '</p>',
		'post_name'    => 'scroll-meter-about',
		'post_type'    => 'page',
		'post_author'  => $jid,
	)
);

$tease_id = wp_insert_post(
	array(
		'post_title'   => 'Scroll Meter Teaser',
		'post_status'  => 'publish',
		'post_content' => '<p>' . esc_html( str_repeat( 'A hook, then nothing. ', 12 ) ) . '</p>',
		'post_name'    => 'scroll-meter-teaser',
		'post_type'    => 'post',
		'post_author'  => $mid,
	)
);

$fin_id = wp_insert_post(
	array(
		'post_title'   => 'Scroll Meter Finisher',
		'post_status'  => 'publish',
		'post_content' => '<p>' . esc_html( str_repeat( 'They read the whole thing. ', 20 ) ) . '</p>',
		'post_name'    => 'scroll-meter-finisher',
		'post_type'    => 'post',
		'post_author'  => $jid,
	)
);

$silent_id = wp_insert_post(
	array(
		'post_title'   => 'Scroll Meter Silent Piece',
		'post_status'  => 'publish',
		'post_content' => '<p>' . esc_html( str_repeat( 'Nobody has travelled this far. ', 16 ) ) . '</p>',
		'post_name'    => 'scroll-meter-silent-piece',
		'post_type'    => 'post',
		'post_author'  => $jid,
	)
);

$pause_id = wp_insert_post(
	array(
		'post_title'   => 'Scroll Meter Private Note',
		'post_status'  => 'publish',
		'post_content' => '<p>' . esc_html( str_repeat( 'This page asked not to be measured. ', 16 ) ) . '</p>',
		'post_name'    => 'scroll-meter-private-note',
		'post_type'    => 'post',
		'post_author'  => $jid,
	)
);
if ( $pause_id > 0 ) {
	set_post_paused( (int) $pause_id, true );
}

$lab_id = wp_insert_post(
	array(
		'post_title'   => 'Scroll Meter Lab Note',
		'post_status'  => 'publish',
		'post_content' => '<p>' . esc_html( str_repeat( 'Two leads share this page. ', 20 ) ) . '</p>',
		'post_name'    => 'scroll-meter-lab-note',
		'post_type'    => 'post',
		'post_author'  => $jid,
	)
);

$mile_id = wp_insert_post(
	array(
		'post_title'   => 'Scroll Meter Mile Note',
		'post_status'  => 'publish',
		'post_content' => $content,
		'post_name'    => 'scroll-meter-mile-note',
		'post_type'    => 'post',
		'post_author'  => $jid,
	)
);

$old_trail = get_term_by( 'slug', 'scroll-meter-trail', 'category' );
if ( $old_trail instanceof \WP_Term ) {
	wp_delete_term( (int) $old_trail->term_id, 'category' );
}
$trail = wp_insert_term(
	'Scroll Meter Trail',
	'category',
	array(
		'slug' => 'scroll-meter-trail',
	)
);
$trail_id = is_array( $trail ) ? (int) $trail['term_id'] : 0;
if ( $trail_id > 0 ) {
	wp_set_object_terms( (int) $post_id, array( $trail_id ), 'category' );
}
wp_update_post(
	array(
		'ID'            => (int) $post_id,
		'post_date'     => '2019-03-15 12:00:00',
		'post_date_gmt' => get_gmt_from_date( '2019-03-15 12:00:00' ),
	)
);

wipe();
update_option( 'scroll_meter_seed_id', array( (int) $post_id, (int) $page_id, (int) $tease_id, (int) $fin_id, (int) $silent_id, (int) $pause_id, (int) $lab_id, (int) $mile_id ), false );

record( 1500000, (int) $post_id, 0.92 );
record( 80000, (int) $post_id, 0.2 );
record( 80000, (int) $post_id, 0.3 );
record( 80000, (int) $post_id, 0.6 );
record( 80000, (int) $post_id, 0.8 );
record( 80000, (int) $post_id, 1.0 );
for ( $extra = 0; $extra < 8; $extra++ ) {
	record( 80000, (int) $post_id, 0.8 );
}
if ( $page_id > 0 ) {
	record( 220000, (int) $page_id, 0.55 );
}
if ( $tease_id > 0 ) {
	record( 40000, (int) $tease_id, 0.12 );
	record( 40000, (int) $tease_id, 0.08 );
	record( 40000, (int) $tease_id, 0.18 );
}
if ( $fin_id > 0 ) {
	record( 120000, (int) $fin_id, 1.0 );
	record( 90000, (int) $fin_id, 0.99 );
	record( 80000, (int) $fin_id, 0.98 );
}
if ( $post_id > 0 && $fin_id > 0 ) {
	save_next_stop( (int) $post_id, (int) $fin_id );
}
if ( $post_id > 0 && $fin_id > 0 && $tease_id > 0 ) {
	save_ride(
		'The Night Ride',
		'Three stops after dark.',
		array( (int) $post_id, (int) $fin_id, (int) $tease_id )
	);
}
if ( $lab_id > 0 ) {
	save_lab( (int) $lab_id, true, 'Alpha lead stays on the ridge.', 'Beta lead walks the longer valley.' );
	record( 70000, (int) $lab_id, 0.45 );
	record_lab( (int) $lab_id, 'a', 50000, 0.4 );
	record_lab( (int) $lab_id, 'b', 20000, 0.7 );
}
if ( $mile_id > 0 ) {
	save_notes(
		(int) $mile_id,
		array(
			25  => 'The ridge is still ahead.',
			50  => 'Halfway. The valley opens.',
			75  => 'Almost at the last turn.',
			100 => 'You walked the whole mile.',
		)
	);
	record( 60000, (int) $mile_id, 0.5 );
}

$row = state();
for ( $i = 1; $i <= 14; $i++ ) {
	$day                  = wp_date( 'Y-m-d', time() - ( $i * DAY_IN_SECONDS ) );
	$row['daily'][ $day ] = 180000 * ( ( $i % 6 ) + 2 );
}
ksort( $row['daily'] );
$row['hours'] = empty_hours();
for ( $h = 0; $h < 24; $h++ ) {
	$row['hours'][ $h ] = 2 + ( ( $h * 5 ) % 9 );
}
$row['hours'][21] = 28;
$row['viewports'] = empty_viewports();
$row['viewports']['phone'] = array(
	'px'   => 400000,
	'hits' => 8,
);
$row['viewports']['tablet'] = array(
	'px'   => 220000,
	'hits' => 4,
);
$row['viewports']['desktop'] = array(
	'px'   => 900000,
	'hits' => 12,
);
$row['skips'] = array(
	'dnt'   => 6,
	'gpc'   => 2,
	'admin' => 14,
	'empty' => 3,
	'pause' => 1,
);
update_option( OPTION_STATE, $row, false );

echo 'SEED OK ' . (int) $post_id . "\n";
echo esc_url( get_permalink( $post_id ) ) . "\n";
