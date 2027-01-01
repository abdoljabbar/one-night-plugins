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
store_ok( false === $defaults['progress'], 'progress is off by default' );
store_ok( false === $defaults['tall'], 'article height is off by default' );
store_ok( false === $defaults['badge'], 'mileage badge is off by default' );

$empty = state();
store_ok( 0 === $empty['total_px'], 'empty total' );
store_ok( 0 === site_interest( $empty ), 'empty interest' );
store_ok( 0 === $empty['skips']['dnt'] && array() === $empty['authors'], 'empty skips and authors' );
store_ok( array() === $empty['months'], 'empty months' );

$jabbar = get_user_by( 'login', 'jabbar' );
$aid    = $jabbar instanceof \WP_User ? (int) $jabbar->ID : 0;

$post_id = wp_insert_post(
	array(
		'post_title'   => 'Meter Store Post',
		'post_status'  => 'publish',
		'post_content' => 'Hello',
		'post_type'    => 'post',
		'post_author'  => $aid,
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
$month = current_month();
store_ok( isset( $row['months'][ $month ] ) && 1000 === $row['months'][ $month ], 'this month bucket' );
store_ok( array() === sanitize_months( array( 'nope' => 9 ) ), 'junk months are dropped' );
$keys = month_keys( 12 );
store_ok( 12 === count( $keys ), 'year strip has twelve keys' );
store_ok( $month === $keys[11], 'year strip ends on this month' );
$old = prune_months( array( '1999-01' => 50, $month => 7 ) );
store_ok( ! isset( $old['1999-01'] ) && 7 === (int) $old[ $month ], 'ancient months are pruned' );
$year = year_months( array( $month => 1000 ) );
store_ok( 12 === count( $year ), 'year months pads empty slots' );
store_ok( false !== strpos( year_markup( array( $month => 1000 ) ), 'data-sm-year-month="' . $month . '"' ), 'year markup marks this month' );
store_ok(
	false !== strpos(
		year_note(
			array(
				'month' => $month,
				'px'    => 0,
			)
		),
		'quiet'
	),
	'empty month note is quiet'
);
store_ok( 1 === $row['hours'][ current_hour() ], 'hour bucket ticked' );
$hours = empty_hours();
$hours[21] = 9;
$hours[8]  = 3;
store_ok( 21 === peak_hour( $hours ), 'peak hour is the busiest' );
store_ok( 'night' === daypart_from_hour( 3 ), '3am is night' );
store_ok( 'morning' === daypart_from_hour( 9 ), '9am is morning' );
store_ok( 'afternoon' === daypart_from_hour( 15 ), '3pm is afternoon' );
store_ok( 'evening' === daypart_from_hour( 21 ), '9pm is evening' );
$parts = dayparts_from_hours( $hours );
store_ok( 9 === $parts['evening']['hits'] && 3 === $parts['morning']['hits'], 'hours fold into dayparts' );
store_ok( $parts['evening']['hits'] > $parts['morning']['hits'], 'evening outranks morning' );
$daily = array(
	wp_date( 'Y-m-d' )                           => 100,
	wp_date( 'Y-m-d', time() - ( 8 * DAY_IN_SECONDS ) ) => 50,
);
$week = week_compare( $daily );
store_ok( 100 === $week['this'] && 50 === $week['last'], 'week windows split' );
store_ok( 100 === $week['delta'], 'week delta is plus one hundred' );
store_ok( false !== strpos( csv_line( array( 'a', 'b,c' ) ), '"b,c"' ), 'csv quotes commas' );
store_ok( 1000 === (int) get_post_meta( $post_id, META_PX, true ), 'post meta pixels' );
store_ok( 1000 === $row['kinds']['post']['px'] && 1 === $row['kinds']['post']['hits'], 'post kind bucket' );
store_ok( 1000 === $row['weekdays'][ current_weekday() ]['px'] && 1 === $row['weekdays'][ current_weekday() ]['hits'], 'weekday bucket' );
store_ok( $aid > 0 && isset( $row['authors'][ $aid ] ) && 1000 === $row['authors'][ $aid ]['px'], 'author bucket' );
store_ok( 'short' === length_from_post( (int) $post_id ), 'hello post is a postcard' );
store_ok( 1000 === $row['lengths']['short']['px'] && 0 === $row['lengths']['short']['ending'], 'short bucket no ending' );
store_ok( 'Monday' === weekday_label( 1 ), 'monday label' );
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

$page_id = wp_insert_post(
	array(
		'post_title'   => 'Meter Store Page',
		'post_status'  => 'publish',
		'post_content' => 'Hello',
		'post_type'    => 'page',
	)
);
record( 200, (int) $page_id, 0.5 );
store_ok( 200 === state()['kinds']['page']['px'], 'page kind bucket' );
$old_trail = get_term_by( 'slug', 'meter-trail-test', 'category' );
if ( $old_trail instanceof \WP_Term ) {
	wp_delete_term( (int) $old_trail->term_id, 'category' );
}
$trail = wp_insert_term( 'Meter Trail', 'category', array( 'slug' => 'meter-trail-test' ) );
store_ok( is_array( $trail ) && ! empty( $trail['term_id'] ), 'created a trail category' );
$tid = is_array( $trail ) ? (int) $trail['term_id'] : 0;
wp_set_object_terms( (int) $post_id, array( $tid ), 'category' );
store_ok( in_array( $tid, post_topic_ids( (int) $post_id ), true ), 'post lists the trail' );
store_ok( '' === post_topic_attr( (int) $page_id ), 'pages have no topics' );
$topics = topic_board();
$hit    = 0;
foreach ( $topics as $item ) {
	if ( (int) $item['id'] === $tid && (int) $item['px'] >= 1000 ) {
		$hit = 1;
	}
}
store_ok( 1 === $hit, 'topic board includes the trail' );
store_ok( false !== strpos( topic_note( array( 'name' => 'Meter Trail', 'px' => 1000, 'n' => 1 ) ), 'Meter Trail' ), 'topic note names the shelf' );
store_ok( 'week' === post_written_bucket( (int) $post_id ), 'fresh post is this week' );
wp_update_post(
	array(
		'ID'            => (int) $post_id,
		'post_date'     => '2019-03-15 12:00:00',
		'post_date_gmt' => get_gmt_from_date( '2019-03-15 12:00:00' ),
	)
);
store_ok( 'older' === post_written_bucket( (int) $post_id ), '2019 post is archive' );
$ages = written_board();
$old_px = 0;
foreach ( $ages as $item ) {
	if ( 'older' === $item['key'] ) {
		$old_px = (int) $item['px'];
	}
}
store_ok( $old_px >= 1000, 'written board includes the archive' );
store_ok( false !== strpos( written_note( array( 'key' => 'older', 'px' => 1000, 'n' => 1 ) ), 'archive' ), 'written note names the archive' );
store_ok( 56 === plot_x( 0, 100 ), 'empty words sit on the origin' );
store_ok( plot_x( 100, 100 ) > plot_x( 10, 100 ), 'more words sit further right' );
store_ok( plot_y( 100, 100 ) < plot_y( 10, 100 ), 'more pixels sit higher' );
$dots     = plot_points();
$plot_hit = 0;
foreach ( $dots as $item ) {
	if ( (int) $item['id'] === (int) $post_id ) {
		$plot_hit = 1;
	}
}
store_ok( 1 === $plot_hit, 'scatter includes the store post' );
$plot_html = plot_svg( $dots );
store_ok( false !== strpos( $plot_html, 'id="scroll-meter-plot-svg"' ), 'scatter svg has a stable id' );
store_ok( false !== strpos( $plot_html, 'data-sm-plot="' . (string) (int) $post_id . '"' ), 'scatter marks the store post' );
store_ok( false !== strpos( plot_note( array( 'title' => 'Meter Store Post', 'words' => 1, 'px' => 1000 ) ), 'Meter Store Post' ), 'plot note names the post' );

record( 80, (int) $post_id, 0.1 );
$mix = engagement_mix( state()['depth'], (int) state()['hits'] );
store_ok( $mix['bounce'] >= 1, 'a shallow ping is a bounce' );
store_ok( $mix['ending'] >= 1, 'a full read still counts as an ending' );

$streak_days = array(
	wp_date( 'Y-m-d' )                                => 10,
	wp_date( 'Y-m-d', time() - DAY_IN_SECONDS )       => 10,
	wp_date( 'Y-m-d', time() - ( 2 * DAY_IN_SECONDS ) ) => 10,
	wp_date( 'Y-m-d', time() - ( 4 * DAY_IN_SECONDS ) ) => 10,
);
store_ok( 3 === scroll_streak( $streak_days ), 'streak stops at a gap' );
$quiet_today = array(
	wp_date( 'Y-m-d', time() - DAY_IN_SECONDS )         => 4,
	wp_date( 'Y-m-d', time() - ( 2 * DAY_IN_SECONDS ) ) => 4,
);
store_ok( 2 === scroll_streak( $quiet_today ), 'empty today still counts yesterday' );
$peak_day = busiest_day(
	array(
		'2020-01-01' => 5,
		'2020-01-02' => 9,
	)
);
store_ok( '2020-01-02' === $peak_day['day'] && 9 === $peak_day['px'], 'busiest day is the max' );
$silent = array();
store_ok( 30 === quiet_days( $silent ), 'empty history is thirty quiet days' );
store_ok( 30 === quiet_run( $silent ), 'empty history is a thirty-day quiet run' );
$noisy_today = array(
	wp_date( 'Y-m-d' ) => 8,
);
store_ok( 29 === quiet_days( $noisy_today ), 'a ping today leaves twenty-nine quiet days' );
store_ok( 0 === quiet_run( $noisy_today ), 'a ping today resets the quiet run' );

$tease = wp_insert_post(
	array(
		'post_title'   => 'Meter Abandoned Teaser',
		'post_status'  => 'publish',
		'post_content' => 'Hello',
		'post_type'    => 'post',
	)
);
record( 80, (int) $tease, 0.1 );
record( 80, (int) $tease, 0.12 );
record( 80, (int) $tease, 0.08 );
$left = abandoned_posts();
$left_ids = array();
foreach ( $left as $item ) {
	$left_ids[] = (int) $item['id'];
}
store_ok( in_array( (int) $tease, $left_ids, true ), 'shallow teaser is abandoned' );
store_ok( (int) $tease === (int) $left[0]['id'] && 0 === (int) $left[0]['ending'], 'lowest ending is first' );

$finisher = wp_insert_post(
	array(
		'post_title'   => 'Meter Finished Read',
		'post_status'  => 'publish',
		'post_content' => 'Hello',
		'post_type'    => 'post',
	)
);
record( 120, (int) $finisher, 1.0 );
record( 80, (int) $finisher, 0.99 );
$done     = finishers_posts();
$done_ids = array();
foreach ( $done as $item ) {
	$done_ids[] = (int) $item['id'];
}
store_ok( in_array( (int) $finisher, $done_ids, true ), 'full reads land on the finisher board' );
store_ok( ! in_array( (int) $tease, $done_ids, true ), 'shallow teaser is not a finisher' );

$brief     = brief_posts();
$brief_ids = array();
$tease_row = array();
foreach ( $brief as $item ) {
	$brief_ids[] = (int) $item['id'];
	if ( (int) $item['id'] === (int) $tease ) {
		$tease_row = $item;
	}
}
store_ok( in_array( (int) $tease, $brief_ids, true ), 'teaser lands on the briefing' );
store_ok( isset( $tease_row['fix'] ) && 'open' === $tease_row['fix'], 'teaser briefing is fix the opening' );
store_ok( false !== strpos( brief_advice( 'open' ), 'payoff' ), 'opening advice names the payoff' );
store_ok( false !== strpos( brief_markup( $brief ), 'data-sm-brief="' . (string) (int) $tease . '"' ), 'brief markup marks the teaser' );
store_ok( false === strpos( brief_markup( $brief ), '<script' ), 'brief markup has no script tags' );
$fin_item = brief_for_post( (int) $finisher );
store_ok( isset( $fin_item['fix'] ) && 'keep' === $fin_item['fix'], 'finished read is keep this' );
scrolled_query_posts( true );
$scan_a = scrolled_query_posts();
$scan_b = scrolled_query_posts();
store_ok( $scan_a === $scan_b && count( $scan_a ) >= 2, 'scrolled scan is request-cached' );

$novel = wp_insert_post(
	array(
		'post_title'   => 'Meter Novel',
		'post_status'  => 'publish',
		'post_content' => str_repeat( 'Word ', 500 ),
		'post_type'    => 'post',
	)
);
record( 900, (int) $novel, 1.0 );
store_ok( 'long' === length_from_post( (int) $novel ), 'five hundred words is a novel' );
store_ok( 1 === state()['lengths']['long']['ending'], 'a finished novel counts an ending' );

$cliff = wp_insert_post(
	array(
		'post_title'   => 'Meter Opening Cliff',
		'post_status'  => 'publish',
		'post_content' => str_repeat( 'Word ', 500 ),
		'post_type'    => 'post',
	)
);
record( 80, (int) $cliff, 0.1 );
record( 80, (int) $cliff, 0.12 );
$cliff_item = brief_for_post( (int) $cliff );
store_ok( isset( $cliff_item['fix'] ) && 'split' === $cliff_item['fix'], 'long opening cliff suggests a split' );
store_ok( false !== strpos( brief_box_html( $cliff_item ), 'data-sm-brief-fix="split"' ), 'metabox briefing names the split' );

$ridge = wp_insert_post(
	array(
		'post_title'   => 'Meter Ridge Drop',
		'post_status'  => 'publish',
		'post_content' => str_repeat( 'Word ', 80 ) . '<h2>The billing trap</h2>' . str_repeat( 'Word ', 120 ) . '<h2>The last appendix</h2>' . str_repeat( 'Word ', 40 ),
		'post_type'    => 'post',
	)
);
record( 90, (int) $ridge, 0.4 );
record( 90, (int) $ridge, 0.42 );
$ridge_map = post_heading_map( (int) $ridge );
store_ok( 2 === count( $ridge_map ), 'two heading landmarks' );
store_ok( isset( $ridge_map[0]['text'] ) && 'The billing trap' === $ridge_map[0]['text'], 'first heading text' );
store_ok( isset( $ridge_map[0]['at'] ) && (int) $ridge_map[0]['at'] > 20 && (int) $ridge_map[0]['at'] <= 50, 'first heading sits in the first half' );
$ridge_item = desk_for_post( (int) $ridge );
store_ok( isset( $ridge_item['head'] ) && 'The billing trap' === $ridge_item['head'], 'desk names the heading in the fade' );
store_ok( isset( $ridge_item['from'] ) && 25 === (int) $ridge_item['from'], 'desk drop starts after a glance' );
store_ok( false !== strpos( (string) $ridge_item['advice'], 'billing trap' ), 'desk advice quotes the heading' );
store_ok( false !== strpos( desk_box_html( $ridge_item ), 'data-sm-desk-head="The billing trap"' ), 'metabox desk names the heading' );
store_ok( false !== strpos( desk_box_html( $ridge_item ), 'id="scroll-meter-desk-map"' ), 'metabox desk has a heading map' );
store_ok( false !== strpos( desk_markup( array( $ridge_item ) ), 'data-sm-desk="' . (string) (int) $ridge . '"' ), 'desk markup marks the ridge' );
store_ok( false === strpos( desk_markup( array( $ridge_item ) ), '<script' ), 'desk markup has no script tags' );
$csv_rows = desk_csv_rows( array( $ridge_item ) );
store_ok( isset( $csv_rows[1][0], $csv_rows[1][2] ) && 'desk-head' === $csv_rows[1][0] && 'The billing trap' === $csv_rows[1][2], 'csv names the heading' );
$mapped = post_heading_map( (int) $ridge );
$again  = post_heading_map( (int) $ridge );
store_ok( $mapped === $again, 'heading map is request-cached' );
scrolled_query_posts( true );
$q0 = get_num_queries();
prime_scrolled_cache();
$q1 = get_num_queries();
desk_posts();
brief_posts();
$q2 = get_num_queries();
store_ok( ( $q2 - $q1 ) < 80, 'desk and brief reuse primed posts' );
store_ok( ( $q1 - $q0 ) < 120, 'priming the scrolled scan stays bounded' );
$open_desk = desk_for_post( (int) $tease );
store_ok( isset( $open_desk['head'] ) && '' === $open_desk['head'], 'headingless teaser desk is the opening' );
store_ok( 12 === lost_pings( 12, 100 ), 'all pings can fade' );
store_ok( 0 === lost_pings( 8, 0 ), 'no fade is zero pings' );
store_ok( 3 === lost_pings( 10, 33 ), 'a third of ten pings is three' );

$busy = wp_insert_post(
	array(
		'post_title'   => 'Meter Busy Fade',
		'post_status'  => 'publish',
		'post_content' => str_repeat( 'Word ', 40 ),
		'post_type'    => 'post',
	)
);
$steep = wp_insert_post(
	array(
		'post_title'   => 'Meter Steep Fade',
		'post_status'  => 'publish',
		'post_content' => 'Hello',
		'post_type'    => 'post',
	)
);
for ( $i = 0; $i < 12; $i++ ) {
	record( 90, (int) $busy, 0.4 );
}
record( 80, (int) $steep, 0.1 );
record( 80, (int) $steep, 0.12 );
record( 80, (int) $steep, 0.08 );
$busy_item  = work_for_post( (int) $busy );
$steep_item = work_for_post( (int) $steep );
store_ok( isset( $busy_item['pings'] ) && 12 === (int) $busy_item['pings'], 'busy post names twelve faded pings' );
store_ok( isset( $steep_item['pings'] ) && 3 === (int) $steep_item['pings'], 'steep teaser names three faded pings' );
store_ok( isset( $busy_item['fix'] ) && '' !== (string) $busy_item['fix'], 'busy row still names a rewrite' );
store_ok( false !== strpos( (string) $busy_item['advice'], '12' ), 'work advice names the ping count' );
store_ok( false !== strpos( work_box_html( $busy_item ), 'id="scroll-meter-work-bar"' ), 'metabox work has a lost-ping bar' );
store_ok( false !== strpos( work_box_html( $busy_item ), 'data-sm-work-pings="12"' ), 'metabox work marks faded pings' );
store_ok( false === strpos( work_markup( array( $busy_item ) ), '<script' ), 'work markup has no script tags' );
$queue     = work_posts();
$queue_ids = array();
foreach ( $queue as $item ) {
	if ( empty( $item['keep'] ) ) {
		$queue_ids[] = (int) $item['id'];
	}
}
store_ok( in_array( (int) $busy, $queue_ids, true ), 'busy fade lands on the work queue' );
store_ok( isset( $queue[0]['id'] ) && (int) $busy === (int) $queue[0]['id'], 'more faded pings outrank a steeper percent' );
$work_again = work_posts();
store_ok( $queue === $work_again, 'work queue is request-cached' );
scrolled_query_posts( true );
$q3 = get_num_queries();
prime_scrolled_cache();
$q4 = get_num_queries();
work_posts();
brief_posts();
desk_posts();
$q5 = get_num_queries();
store_ok( ( $q5 - $q4 ) < 80, 'work, desk and brief reuse primed posts' );
store_ok( ( $q4 - $q3 ) < 120, 'priming before the work queue stays bounded' );

$pace_row             = empty_state();
$pace_row['total_px'] = 0;
$pace_row['daily']    = array(
	wp_date( 'Y-m-d' ) => 10000,
);
$forecast             = landmark_forecast( $pace_row );
$expect_days          = (int) ceil( meters_to_px( 330.0 ) / 10000 );
store_ok( 'eiffel' === $forecast['key'] && $expect_days === (int) $forecast['days'], 'forecast days match this week pace' );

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
store_ok( count( $board ) >= 2, 'post and page on the board' );
store_ok( (int) $post_id === $board[0]['id'], 'leader is the published post' );

store_ok( '#1c2a44' === heat_color( 0 ), 'cold heat colour' );
store_ok( '#ff6b4a' === heat_color( 100 ), 'hot heat colour' );
$rates = array(
	25  => 80,
	50  => 70,
	75  => 20,
	100 => 10,
);
$drop  = heat_drop( $rates );
store_ok( 50 === $drop['from'] && 75 === $drop['to'] && 50 === $drop['lost'], 'steepest drop is halfway to nearly there' );
store_ok( false !== strpos( heat_story( $rates ), '50' ), 'heat story names the lost percent' );

$cal_today = wp_date( 'Y-m-d' );
$cal_days  = cal_days( array( $cal_today => 10000 ) );
store_ok( 30 === count( $cal_days ), 'calendar is thirty days' );
store_ok( $cal_today === $cal_days[29]['day'], 'last calendar cell is today' );
store_ok( 0 === cal_level( 0, 10000 ), 'quiet calendar day is empty' );
store_ok( 4 === cal_level( 10000, 10000 ), 'peak calendar day is hottest' );
store_ok( '#2ee6c8' === cal_color( 4 ), 'hot calendar colour' );
store_ok( false !== strpos( cal_story( $cal_days ), '1' ), 'calendar story counts the busy day' );
store_ok( false !== strpos( cal_markup( array( $cal_today => 10000 ) ), 'data-sm-cal-day="' . $cal_today . '"' ), 'today is on the calendar markup' );
store_ok( false !== strpos( cal_note( $cal_days[29] ), $cal_today ), 'calendar note names today' );

$svg = heat_strip_svg( heat_rates( empty_depth(), 0 ) );
store_ok( false !== strpos( $svg, 'data-sm-heat-band="25"' ), 'heat svg marks the glance band' );
store_ok( false !== strpos( $svg, 'data-sm-heat-band="100"' ), 'heat svg marks the ending band' );
$drop_svg = drop_atlas_svg( $rates );
store_ok( false !== strpos( $drop_svg, 'id="scroll-meter-drop-svg"' ), 'drop atlas has a stable id' );
store_ok( false !== strpos( $drop_svg, 'data-sm-drop-band="25"' ), 'drop atlas marks the glance band' );
store_ok( false !== strpos( $drop_svg, 'data-sm-drop-band="100"' ), 'drop atlas marks the ending band' );
store_ok( false !== strpos( drop_atlas_html( $rates ), 'id="scroll-meter-drop-note"' ), 'drop atlas prints the heat story' );

save_settings( array( 'toast' => true ) );
store_ok( true === settings()['toast'], 'toast can turn on' );
save_settings( array( 'toast' => false ) );
store_ok( false === settings()['toast'], 'toast can turn off' );
save_settings( array( 'progress' => true ) );
store_ok( true === settings()['progress'], 'progress can turn on' );
save_settings( array( 'progress' => false ) );
store_ok( false === settings()['progress'], 'progress can turn off' );
save_settings( array( 'tall' => true ) );
store_ok( true === settings()['tall'], 'article height can turn on' );
save_settings( array( 'tall' => false ) );
store_ok( false === settings()['tall'], 'article height can turn off' );
save_settings( array( 'badge' => true ) );
store_ok( true === settings()['badge'], 'mileage badge can turn on' );
$miles = mileage_html( 96000, 2 );
store_ok( false !== strpos( $miles, 'id="scroll-meter-miles"' ), 'mileage has a stable id' );
store_ok( false !== strpos( $miles, format_px( 96000.0 ) ), 'mileage names the distance' );
store_ok( false === strpos( mileage_story( 96000, 2 ), '<' ), 'mileage story is plain text' );
store_ok( false !== strpos( mileage_story( 0, 0 ), 'sofa' ), 'empty mileage jokes about the sofa' );
save_settings( array( 'badge' => false ) );
store_ok( false === settings()['badge'], 'mileage badge can turn off' );

wp_set_current_user( (int) $jabbar->ID );
$quiet_id = wp_insert_post(
	array(
		'post_title'   => 'Silent Store Post',
		'post_status'  => 'publish',
		'post_content' => 'Nobody has scrolled this one yet.',
		'post_author'  => $aid,
	)
);
store_ok( $quiet_id > 0, 'published a silent post' );
store_ok( true === post_is_silent( (int) $quiet_id ), 'unscrolled post is silent' );
store_ok( false === post_is_silent( (int) $post_id ), 'travelled post is not silent' );
$quiet_hit = 0;
foreach ( silent_posts() as $item ) {
	if ( (int) $item['id'] === (int) $quiet_id ) {
		$quiet_hit = 1;
	}
}
store_ok( 1 === $quiet_hit, 'silent board includes the unscrolled post' );
$quiet_html = silent_markup( silent_posts() );
store_ok( false !== strpos( $quiet_html, 'id="scroll-meter-silent-list"' ), 'silent list has a stable id' );
store_ok( false !== strpos( $quiet_html, 'data-sm-silent="' . (string) (int) $quiet_id . '"' ), 'silent list marks the post' );
store_ok( false !== strpos( strtolower( $quiet_html ), 'still 0 m' ) || false !== strpos( $quiet_html, '0 m' ), 'silent note names zero metres' );
wp_set_current_user( 0 );
store_ok( array() === silent_posts(), 'guest silent board is empty' );

wp_set_current_user( (int) $jabbar->ID );
record( 200, (int) $post_id, 1.0 );
store_ok( in_array( 25, post_depth_reached( (int) $post_id ), true ), 'store post reached a glance' );
store_ok( in_array( 100, post_depth_reached( (int) $post_id ), true ), 'store post reached the ending' );
store_ok( false !== strpos( funnel_attr( (int) $post_id ), '100' ), 'funnel attr marks the ending' );
store_ok( 8 === funnel_width( 0, 4 ), 'empty rung still has a floor width' );
store_ok( 100 === funnel_width( 4, 4 ), 'full rung fills the bar' );
$funnel = funnel_tally();
store_ok( $funnel['n'] >= 1, 'funnel includes travelled posts' );
store_ok( (int) $funnel['steps'][25] >= 1, 'funnel counts a glance' );
store_ok( (int) $funnel['steps'][100] >= 1, 'funnel counts the ending' );
$funnel_html = funnel_markup( $funnel );
store_ok( false !== strpos( $funnel_html, 'id="scroll-meter-funnel-list"' ), 'funnel list has a stable id' );
store_ok( false !== strpos( $funnel_html, 'data-sm-funnel="100"' ), 'funnel marks the ending' );
store_ok( false !== strpos( funnel_note( array( 'step' => 100, 'n' => 1, 'starts' => 2 ) ), 'ending' ), 'funnel note names the ending' );
wp_set_current_user( 0 );
store_ok( 0 === (int) funnel_tally()['n'], 'guest funnel is empty' );

wp_set_current_user( (int) $jabbar->ID );
store_ok( 1000 === stick_px_per_hit( 1000, 1 ), 'one ping keeps the pixels' );
store_ok( 0 === stick_px_per_hit( 1000, 0 ), 'zero pings have no stickiness' );
store_ok( 0 === stick_px_per_hit( 0, 2 ), 'zero pixels have no stickiness' );
$stick_hit = 0;
foreach ( stick_posts() as $item ) {
	if ( (int) $item['id'] === (int) $post_id ) {
		$stick_hit = (int) $item['each'];
	}
}
store_ok( $stick_hit >= 1, 'stick board includes the travelled post' );
$stick_html = stick_markup( stick_posts() );
store_ok( false !== strpos( $stick_html, 'id="scroll-meter-stick-list"' ), 'stick list has a stable id' );
store_ok( false !== strpos( $stick_html, 'data-sm-stick="' . (string) (int) $post_id . '"' ), 'stick list marks the post' );
store_ok( false !== strpos( $stick_html, '/ ping' ), 'stick list names metres per ping' );
wp_set_current_user( 0 );
store_ok( array() === stick_posts(), 'guest stick board is empty' );

wp_set_current_user( (int) $jabbar->ID );
store_ok( 1000 === density_px_per_k( 1, 1 ), 'one word keeps the pixels' );
store_ok( 0 === density_px_per_k( 1000, 0 ), 'zero words have no density' );
store_ok( 0 === density_px_per_k( 0, 12 ), 'zero pixels have no density' );
$dense_hit = 0;
foreach ( density_posts() as $item ) {
	if ( (int) $item['id'] === (int) $post_id ) {
		$dense_hit = (int) $item['each'];
	}
}
store_ok( $dense_hit >= 1, 'density board includes the travelled post' );
$dense_html = density_markup( density_posts() );
store_ok( false !== strpos( $dense_html, 'id="scroll-meter-dense-list"' ), 'density list has a stable id' );
store_ok( false !== strpos( $dense_html, 'data-sm-dense="' . (string) (int) $post_id . '"' ), 'density list marks the post' );
store_ok( false !== strpos( $dense_html, '/ 1k words' ), 'density list names metres per thousand words' );
wp_set_current_user( 0 );
store_ok( array() === density_posts(), 'guest density board is empty' );

wp_set_current_user( (int) $jabbar->ID );
save_lab( (int) $post_id, true, 'Alpha lead stays short.', 'Beta lead takes a longer walk.' );
store_ok( post_has_lab( (int) $post_id ), 'two distinct leads go live' );
save_lab( (int) $post_id, true, 'Same copy', 'Same copy' );
store_ok( ! post_has_lab( (int) $post_id ), 'identical leads are not an experiment' );
save_lab( (int) $post_id, true, 'Alpha lead stays short.', 'Beta lead takes a longer walk.' );
record_lab( (int) $post_id, 'a', 4000, 0.4 );
record_lab( (int) $post_id, 'b', 1000, 1.0 );
$lab = lab_get( (int) $post_id );
store_ok( 4000 === (int) $lab['a_px'] && 1 === (int) $lab['a_hits'], 'arm A stored pixels' );
store_ok( 1000 === (int) $lab['b_px'] && 1 === (int) $lab['b_hits'], 'arm B stored pixels' );
store_ok( 1 === (int) $lab['a_depth'][25] && 1 === (int) $lab['b_depth'][100], 'arm depth is totals only' );
record_lab( (int) $post_id, 'z', 9000, 1.0 );
store_ok( 4000 === lab_get( (int) $post_id )['a_px'], 'junk arm is ignored' );
$packed = wp_json_encode( lab_get( (int) $post_id ) );
store_ok( false === strpos( (string) $packed, 'REMOTE_ADDR' ) && false === strpos( (string) $packed, '127.0.0.1' ), 'lab meta has no visitor identity' );
$html = lab_html( (int) $post_id );
store_ok( false !== strpos( $html, 'id="scroll-meter-lab"' ), 'lab aside exists' );
$has_a = false !== strpos( $html, 'Alpha lead stays short.' );
$has_b = false !== strpos( $html, 'Beta lead takes a longer walk.' );
store_ok( $has_a xor $has_b, 'one version is on the page' );
store_ok( false === strpos( $html, '<script' ), 'lab aside does not inject a script' );
$board_hit = 0;
foreach ( lab_board() as $item ) {
	if ( (int) $item['id'] === (int) $post_id ) {
		$board_hit = 1;
		store_ok( false === strpos( (string) $item['note'], 'Alpha lead' ), 'lab board does not quote the lead' );
	}
}
store_ok( 1 === $board_hit, 'lab board lists the post' );
$lab_html = lab_markup( lab_board() );
store_ok( false !== strpos( $lab_html, 'data-sm-lab="' . (string) (int) $post_id . '"' ), 'lab markup marks the post' );
store_ok( false === strpos( $lab_html, 'Alpha lead' ), 'lab markup does not quote the lead' );
wp_set_current_user( 0 );
store_ok( array() === lab_board(), 'guest lab board is empty' );

wp_set_current_user( (int) $jabbar->ID );
save_notes( (int) $post_id, array( 25 => 'The ridge is still ahead.', 50 => '<b>Halfway</b>', 75 => '', 100 => '' ) );
store_ok( true === post_has_notes( (int) $post_id ), 'mile notes are live' );
store_ok( 'The ridge is still ahead.' === notes_get( (int) $post_id )[25], 'quarter note is stored' );
store_ok( 'Halfway' === notes_get( (int) $post_id )[50], 'mile notes strip tags' );
store_ok( isset( notes_front( (int) $post_id )['25'] ), 'front payload uses string keys' );
store_ok( false === isset( notes_front( (int) $post_id )['75'] ), 'empty mile notes stay off the front' );
save_notes( (int) $post_id, array() );
store_ok( false === post_has_notes( (int) $post_id ), 'empty mile notes delete meta' );
save_notes( (int) $post_id, array( 25 => 'The ridge is still ahead.' ) );
wipe();
store_ok( false === post_has_notes( (int) $post_id ), 'wipe deletes mile notes' );
save_notes( (int) $post_id, array( 25 => 'The ridge is still ahead.', 100 => 'You walked the whole mile.' ) );

$stop_id = wp_insert_post(
	array(
		'post_title'   => 'Meter Next Valley',
		'post_status'  => 'publish',
		'post_content' => 'Keep walking.',
		'post_type'    => 'post',
	)
);
save_next_stop( (int) $post_id, (int) $stop_id );
store_ok( (int) $stop_id === next_stop_id( (int) $post_id ), 'next stop stores a published post' );
store_ok( false !== strpos( next_stop_front( (int) $post_id )['title'], 'Meter Next Valley' ), 'next stop front names the title' );
store_ok( false !== strpos( (string) next_stop_front( (int) $post_id )['url'], 'http' ), 'next stop front has a url' );
save_next_stop( (int) $post_id, (int) $post_id );
store_ok( 0 === next_stop_id( (int) $post_id ), 'a post cannot point at itself' );
save_next_stop( (int) $post_id, (int) $draft );
store_ok( 0 === next_stop_id( (int) $post_id ), 'drafts cannot be a next stop' );
save_next_stop( (int) $post_id, (int) $stop_id );
$line_hit = 0;
foreach ( line_board() as $item ) {
	if ( (int) $item['id'] === (int) $post_id ) {
		$line_hit = 1;
		store_ok( (int) $stop_id === (int) $item['next_id'], 'line board names the next post' );
		store_ok( false === strpos( (string) $item['note'], '<' ), 'line note is plain text' );
	}
}
store_ok( 1 === $line_hit, 'line board lists the origin post' );
$line_html = line_markup( line_board() );
store_ok( false !== strpos( $line_html, 'data-sm-line="' . (string) (int) $post_id . '"' ), 'line markup marks the origin' );
store_ok( false !== strpos( $line_html, 'Meter Next Valley' ), 'line markup names the next stop' );
store_ok( false === strpos( $line_html, '<script' ), 'line markup does not inject a script' );
wp_set_current_user( 0 );
store_ok( array() === line_board(), 'guest line board is empty' );
wp_set_current_user( (int) $jabbar->ID );
save_next_stop( (int) $post_id, 0 );
store_ok( 0 === next_stop_id( (int) $post_id ), 'zero clears the next stop' );
save_next_stop( (int) $post_id, (int) $stop_id );

save_ride( 'Night Ride', '<b>After dark</b>', array( (int) $post_id, (int) $stop_id, (int) $post_id, (int) $draft ) );
store_ok( true === ride_is_live(), 'ride is live with a name and two stops' );
store_ok( 'After dark' === ride_get()['pitch'], 'ride pitch strips tags' );
store_ok( 2 === count( ride_get()['stops'] ), 'ride drops duplicates and drafts' );
store_ok( 0 === ride_front( (int) $post_id )['here'], 'origin is station one' );
store_ok( 1 === ride_front( (int) $stop_id )['here'], 'next valley is station two' );
store_ok( -1 === ride_index( (int) $draft ), 'drafts are not on the ride' );
$ride_html = ride_markup( ride_board() );
store_ok( false !== strpos( $ride_html, 'data-sm-ride="' . (string) (int) $post_id . '"' ), 'ride markup marks the station' );
store_ok( false !== strpos( $ride_html, 'Meter Store Post' ), 'ride markup names the station' );
store_ok( false === strpos( $ride_html, '<script' ), 'ride markup does not inject a script' );
store_ok( false !== strpos( ride_map_svg( ride_board(), 'Night Ride' ), 'id="scroll-meter-ride-svg"' ), 'ride map svg' );
store_ok( false !== strpos( ride_map_svg( ride_board(), 'Night Ride' ), 'data-sm-ride-stop="' . (string) (int) $post_id . '"' ), 'ride map marks the station' );
store_ok( 2 === count( sky_star_points( 2 ) ), 'sky seats two stars' );
store_ok( false !== strpos( sky_svg( ride_board(), 'Night Ride' ), 'id="scroll-meter-sky-svg"' ), 'sky svg' );
store_ok( false !== strpos( sky_svg( ride_board(), 'Night Ride' ), 'data-sm-sky-star="' . (string) (int) $post_id . '"' ), 'sky marks the station' );
store_ok( false === strpos( sky_svg( ride_board(), 'Night Ride' ), '<script' ), 'sky svg does not inject a script' );
store_ok( false === strpos( sky_note( ride_board()[0], 'Night Ride' ), '<' ), 'sky note is plain text' );
store_ok( (int) $stop_id === harbour_id(), 'harbour is the last station' );
store_ok( 2 === count( harbour_dock_points( 2 ) ), 'harbour seats two docks' );
store_ok( 1 === harbour_dock_points( 2 )[1][1], 'the last dock is the lighthouse' );
store_ok( false !== strpos( harbour_svg( ride_board(), 'Night Ride' ), 'id="scroll-meter-harbour-svg"' ), 'harbour svg' );
store_ok( false !== strpos( harbour_svg( ride_board(), 'Night Ride' ), 'data-sm-harbour-dock="' . (string) (int) $post_id . '"' ), 'harbour marks the dock' );
store_ok( false === strpos( harbour_svg( ride_board(), 'Night Ride' ), '<script' ), 'harbour svg does not inject a script' );
store_ok( false === strpos( harbour_note( ride_board()[0], 'Night Ride' ), '<' ), 'harbour note is plain text' );
store_ok( false !== strpos( harbour_meta_text( (int) $post_id ), 'Meter Next Valley' ), 'harbour meta names the last station' );
store_ok( 0 === ferry_minutes( 0 ), 'empty writing has no ferry time' );
store_ok( 1 === ferry_minutes( 200 ), 'two hundred words is one minute' );
store_ok( 2 === ferry_minutes( 201 ), 'two hundred and one words is two minutes' );
store_ok( 2 === count( ferry_berth_points( 2 ) ), 'ferry seats two berths' );
store_ok( isset( ride_front( (int) $post_id )['stops'][0]['minutes'] ), 'ride front names minutes' );
store_ok( ride_front( (int) $post_id )['stops'][0]['minutes'] >= 1, 'store post has a crossing time' );
store_ok( false !== strpos( ferry_svg( ride_board(), 'Night Ride' ), 'id="scroll-meter-ferry-svg"' ), 'ferry svg' );
store_ok( false !== strpos( ferry_svg( ride_board(), 'Night Ride' ), 'data-sm-ferry-stop="' . (string) (int) $post_id . '"' ), 'ferry marks the berth' );
store_ok( false === strpos( ferry_svg( ride_board(), 'Night Ride' ), '<script' ), 'ferry svg does not inject a script' );
store_ok( false === strpos( ferry_note( ride_board()[0], 'Night Ride' ), '<' ), 'ferry note is plain text' );
store_ok( false !== strpos( ferry_meta_text( (int) $post_id ), 'min' ), 'ferry meta names the crossing' );
store_ok( false !== strpos( ferry_markup( ferry_board() ), 'data-sm-ferry="' . (string) (int) $post_id . '"' ), 'ferry markup marks the station' );
store_ok( false === strpos( ferry_markup( ferry_board() ), '<script' ), 'ferry markup does not inject a script' );
wp_set_current_user( 0 );
store_ok( array() === ride_board(), 'guest ride board is empty' );
store_ok( '' === sky_svg(), 'guest sky svg is empty' );
store_ok( '' === harbour_svg(), 'guest harbour svg is empty' );
store_ok( array() === ferry_board(), 'guest ferry board is empty' );
store_ok( '' === ferry_svg(), 'guest ferry svg is empty' );
wp_set_current_user( (int) $jabbar->ID );
save_ride( '', '', array() );
store_ok( false === ride_is_live(), 'empty ride is not live' );
save_ride( 'Night Ride', 'Three stops after dark.', array( (int) $post_id, (int) $stop_id ) );
wipe();
store_ok( false === ride_is_live(), 'wipe deletes the ride' );

$demo = seed_playground();
store_ok( (int) $demo['post_id'] > 0, 'playground seed published a post' );
store_ok( (int) $demo['teaser_id'] > 0, 'playground seed published a teaser' );
store_ok( 30 === count( cal_days( $demo['state']['daily'] ) ), 'playground seed fills thirty days' );
store_ok( 12 === count( year_months( $demo['state']['months'] ) ), 'playground seed fills twelve months' );
store_ok( (int) $demo['state']['total_px'] > 0, 'playground seed has distance' );
store_ok( true === post_has_notes( (int) $demo['post_id'] ), 'playground seed has mile notes' );
store_ok( true === settings()['progress'], 'playground turns the page map on' );
store_ok( (int) $demo['next_id'] > 0, 'playground seed published a next stop' );
store_ok( (int) $demo['next_id'] === next_stop_id( (int) $demo['post_id'] ), 'playground seed points at the next stop' );
store_ok( true === ride_is_live(), 'playground seed has a night ride' );
store_ok( 0 === ride_index( (int) $demo['post_id'] ), 'playground tall tale is station one' );
store_ok( (int) $demo['teaser_id'] === harbour_id(), 'playground harbour is the last station' );
wp_delete_post( (int) $demo['post_id'], true );
wp_delete_post( (int) $demo['teaser_id'], true );
wp_delete_post( (int) $demo['next_id'], true );

if ( $tid > 0 ) {
	wp_delete_term( $tid, 'category' );
}

wp_delete_post( (int) $post_id, true );
wp_delete_post( (int) $page_id, true );
wp_delete_post( (int) $draft, true );
wp_delete_post( (int) $tease, true );
wp_delete_post( (int) $finisher, true );
wp_delete_post( (int) $novel, true );
wp_delete_post( (int) $cliff, true );
wp_delete_post( (int) $quiet_id, true );
wp_delete_post( (int) $stop_id, true );
wipe();

$failed = (int) $GLOBALS['scroll_meter_test_failures'];
echo esc_html( $failed ? 'STORE PHP FAILED' : 'STORE PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
