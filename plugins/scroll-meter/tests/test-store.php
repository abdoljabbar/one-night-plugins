<?php
/**
 * Totals, daily buckets, per-post meta, settings default.
 *
 * @package OneNight\ScrollMeter
 */

namespace OneNight\ScrollMeter;

defined( 'ABSPATH' ) || exit;

$GLOBALS['scroll_meter_test_failures'] = 0;

/**
 * @param bool   $ok  Condition.
 * @param string $msg Label.
 */
function store_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['scroll_meter_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

wipe();

$defaults = settings();
store_ok( false === $defaults['toast'], 'toast is off by default' );

$empty = state();
store_ok( 0 === $empty['total_px'], 'empty total' );
store_ok( 0 === site_interest( $empty ), 'empty interest' );

$post_id = wp_insert_post(
	array(
		'post_title'   => 'Meter Store Post',
		'post_status'  => 'publish',
		'post_content' => 'Hello',
		'post_type'    => 'post',
	)
);
store_ok( $post_id > 0, 'published a post' );

$glance = bump_depth( empty_depth(), 0.2 );
store_ok( 0 === $glance[25] && 0 === $glance[100], 'below a glance does not count' );
$almost = bump_depth( empty_depth(), 0.97 );
store_ok( 1 === $almost[75] && 0 === $almost[100], '97 percent is not the ending' );
$ending = bump_depth( empty_depth(), 0.98 );
store_ok( 1 === $ending[100], '98 percent counts as the ending' );

$row = record( 1000, (int) $post_id, 0.4 );
store_ok( 1000 === $row['total_px'], 'recorded pixels' );
store_ok( 1 === $row['hits'], 'one hit' );
$today = wp_date( 'Y-m-d' );
store_ok( isset( $row['daily'][ $today ] ) && 1000 === $row['daily'][ $today ], 'today bucket' );
store_ok( 1 === $row['hours'][ current_hour() ], 'hour bucket ticked' );
$hours = empty_hours();
$hours[21] = 9;
$hours[8]  = 3;
store_ok( 21 === peak_hour( $hours ), 'peak hour is the busiest' );
$daily = array(
	wp_date( 'Y-m-d' )                           => 100,
	wp_date( 'Y-m-d', time() - ( 8 * DAY_IN_SECONDS ) ) => 50,
);
$week = week_compare( $daily );
store_ok( 100 === $week['this'] && 50 === $week['last'], 'week windows split' );
store_ok( 100 === $week['delta'], 'week delta is plus one hundred' );
store_ok( false !== strpos( csv_line( array( 'a', 'b,c' ) ), '"b,c"' ), 'csv quotes commas' );
store_ok( 1000 === (int) get_post_meta( $post_id, META_PX, true ), 'post meta pixels' );
store_ok( 1 === $row['depth'][25] && 0 === $row['depth'][50], 'site depth glance only' );
store_ok( 1 === post_depth( (int) $post_id )[25] && 0 === post_depth( (int) $post_id )[100], 'post depth glance only' );
store_ok( 100 === depth_rate( $row['depth'], 1, 25 ), 'glance rate is 100 on one ping' );
store_ok( 'phone' === viewport_from_width( 375 ), 'narrow width is a phone' );
store_ok( 'tablet' === viewport_from_width( 800 ), 'mid width is a tablet' );
store_ok( 'desktop' === viewport_from_width( 1440 ), 'wide width is a desktop' );
store_ok( '' === viewport_from_width( 0 ), 'unknown width stays empty' );

record( 2500, (int) $post_id, 1.0 );
$after = state();
store_ok( 3500 === $after['total_px'], 'a second ping adds' );
store_ok( 2 === $after['depth'][25] && 1 === $after['depth'][100], 'a full read bumps every checkpoint' );
store_ok( 50 === depth_rate( $after['depth'], (int) $after['hits'], 100 ), 'half the pings reached the ending' );

record( 400, (int) $post_id, 0.4, 'phone' );
$phoned = state();
store_ok( 400 === $phoned['viewports']['phone']['px'] && 1 === $phoned['viewports']['phone']['hits'], 'phone bucket recorded' );
store_ok( 0 === $phoned['viewports']['desktop']['px'], 'desktop stays empty without a width' );

$draft = wp_insert_post(
	array(
		'post_title'   => 'Draft',
		'post_status'  => 'draft',
		'post_content' => 'Nope',
	)
);
record( 500, (int) $draft, 0.2 );
store_ok( '' === get_post_meta( $draft, META_PX, true ) || 0 === (int) get_post_meta( $draft, META_PX, true ), 'drafts stay off the board' );

$board = leaderboard();
store_ok( 1 === count( $board ), 'one public post on the board' );
store_ok( (int) $post_id === $board[0]['id'], 'leader is the published post' );

save_settings( array( 'toast' => true ) );
store_ok( true === settings()['toast'], 'toast can turn on' );
save_settings( array( 'toast' => false ) );
store_ok( false === settings()['toast'], 'toast can turn off' );

wp_delete_post( (int) $post_id, true );
wp_delete_post( (int) $draft, true );
wipe();

$failed = (int) $GLOBALS['scroll_meter_test_failures'];
echo esc_html( $failed ? 'STORE PHP FAILED' : 'STORE PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
