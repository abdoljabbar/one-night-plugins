<?php
/**
 * Tall post plus a few days of fake distance so the dashboard is not empty.
 *
 * @package OneNight\ScrollMeter
 */

namespace OneNight\ScrollMeter;

defined( 'ABSPATH' ) || exit;

$old = (int) get_option( 'scroll_meter_seed_id', 0 );
if ( $old > 0 ) {
	wp_delete_post( $old, true );
}

$content = '<p>' . esc_html( str_repeat( 'Scroll past this line. ', 40 ) ) . '</p>';
for ( $i = 0; $i < 80; $i++ ) {
	$content .= '<p>' . esc_html( sprintf( 'Paragraph %d. %s', $i + 1, str_repeat( 'The page keeps going. ', 24 ) ) ) . '</p>';
}

$post_id = wp_insert_post(
	array(
		'post_title'   => 'Scroll Meter Tall Tale',
		'post_status'  => 'publish',
		'post_content' => $content,
		'post_name'    => 'scroll-meter-tall-tale',
		'post_type'    => 'post',
	)
);

if ( $post_id <= 0 ) {
	echo "SEED FAILED\n";
	exit( 1 );
}

wipe();
update_option( 'scroll_meter_seed_id', (int) $post_id, false );

record( 1500000, (int) $post_id, 0.92 );
record( 80000, (int) $post_id, 0.2 );
record( 80000, (int) $post_id, 0.3 );
record( 80000, (int) $post_id, 0.6 );
record( 80000, (int) $post_id, 0.8 );
record( 80000, (int) $post_id, 1.0 );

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
update_option( OPTION_STATE, $row, false );

echo 'SEED OK ' . (int) $post_id . "\n";
echo esc_url( get_permalink( $post_id ) ) . "\n";
