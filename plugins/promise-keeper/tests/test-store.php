<?php
/**
 * Batch scan, actions, and the index.
 *
 * @package OneNight\PromiseKeeper
 */

namespace OneNight\PromiseKeeper;

defined( 'ABSPATH' ) || exit;

$GLOBALS['promise_keeper_test_failures'] = 0;

/**
 * @param bool   $ok  Condition.
 * @param string $msg Label.
 */
function store_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['promise_keeper_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

wipe();
$jabbar = get_user_by( 'login', 'jabbar' );
$maya   = get_user_by( 'login', 'maya' );
$sam    = get_user_by( 'login', 'sam' );
wp_set_current_user( (int) $jabbar->ID );

$empty_debt = debt_tally();
store_ok( 0 === $empty_debt['open'] && 0 === $empty_debt['days'] && 100 === $empty_debt['index'], 'empty clock is a clean slate' );
store_ok( false !== strpos( debt_label( 100 ), 'slate' ), 'perfect index is a clean slate' );
store_ok( false !== strpos( debt_label( 0 ), 'lifestyle' ), 'zero index is a lifestyle' );

$id = wp_insert_post(
	array(
		'post_title'    => 'The sequel',
		'post_status'   => 'publish',
		'post_content'  => 'Part 2 is on the way, we swear.',
		'post_date'     => '2019-06-01 12:00:00',
		'post_date_gmt' => '2019-06-01 12:00:00',
	)
);
store_ok( $id > 0, 'published a promise' );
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
store_ok( $trail_id > 0, 'trail category' );
if ( $trail_id > 0 ) {
	wp_set_object_terms( (int) $id, array( $trail_id ), 'category' );
}

store_ok( 'ancient' === age_bucket( strtotime( '2019-06-01 UTC' ) ), '2019 is ancient' );
store_ok( 'fresh' === age_bucket( time() ), 'now is fresh' );

$fresh_id = wp_insert_post(
	array(
		'post_title'   => 'Just posted coming soon',
		'post_status'  => 'publish',
		'post_content' => 'This is coming soon.',
	)
);
store_ok( $fresh_id > 0, 'published a fresh promise' );
store_ok( open_count_for_post( (int) $fresh_id ) >= 1, 'save_post indexes a new post' );

$after = 0;
$found = 0;
do {
	$batch = scan_batch( $after );
	$after = (int) $batch['after'];
	$found += (int) $batch['found'];
} while ( empty( $batch['done'] ) );
store_ok( $found >= 1, 'scan found a promise' );

/**
 * @param list<array<string, mixed>> $rows Index.
 * @param int                        $post_id Post.
 * @return list<array<string, mixed>>
 */
function pk_mine( array $rows, int $post_id ): array {
	$mine = array();
	foreach ( $rows as $row ) {
		if ( (int) $row['post_id'] === $post_id ) {
			$mine[] = $row;
		}
	}
	return $mine;
}

$mine = pk_mine( open_promises(), (int) $id );
store_ok( count( $mine ) >= 1, 'open list' );
$hash     = (string) $mine[0]['hash'];
$assigned = assign_promise( (int) $id, $hash, (int) $maya->ID );
store_ok( ! is_wp_error( $assigned ) && (int) $assigned['who'] === (int) $maya->ID, 'assign to editor' );
store_ok( is_array( $assigned ) && false === strpos( strtolower( (string) $assigned['note'] ), 'part 2' ), 'assign note does not quote' );
$state_who = post_state( (int) $id );
store_ok( isset( $state_who[ $hash ] ) && (int) $state_who[ $hash ]['who'] === (int) $maya->ID, 'assign persists in meta' );
$mine_who = pk_mine( open_promises(), (int) $id );
store_ok( (int) $mine_who[0]['who'] === (int) $maya->ID, 'assign persists in index' );
$who_ids = array();
foreach ( who_board() as $item ) {
	$who_ids[] = (int) $item['id'];
}
store_ok( in_array( (int) $maya->ID, $who_ids, true ), 'who board lists the editor' );
store_ok( false === strpos( strtolower( who_markup() ), 'part 2 is on the way' ), 'who board does not quote' );
$assign_req = new \WP_REST_Request( 'POST', '/promise-keeper/v1/assign' );
$assign_req->set_param( 'post_id', (int) $id );
$assign_req->set_param( 'hash', $hash );
$assign_req->set_param( 'who', (int) $maya->ID );
$assign_rest = rest_do_request( $assign_req );
store_ok( 200 === $assign_rest->get_status(), 'editor can assign over rest' );
$cleared = assign_promise( (int) $id, $hash, 0 );
store_ok( ! is_wp_error( $cleared ) && 0 === (int) $cleared['who'], 'unassign' );
$sam_assign = assign_promise( (int) $id, $hash, (int) $sam->ID );
store_ok( is_wp_error( $sam_assign ), 'subscriber cannot be assigned' );
store_ok( false === settings()['owed'], 'owed notice off by default' );
$owed_info = owed_on_post( (int) $id );
store_ok( $owed_info['n'] >= 1, 'owed_on_post counts the open promise' );
$owed = owed_notice_markup( (int) $id );
store_ok( false !== strpos( $owed, 'id="pk-owed-note"' ), 'owed notice markup' );
store_ok( false === strpos( strtolower( $owed ), 'part 2 is on the way' ), 'owed notice does not quote the promise' );
save_settings( array( 'owed' => true ) );
store_ok( true === settings()['owed'], 'owed notice can turn on' );
save_settings( array( 'owed' => false ) );
store_ok( false === settings()['owed'], 'owed notice can turn off' );
store_ok( 'post' === row_type( $mine[0] ), 'post type on index' );
store_ok( ancient_open_count() >= 1, 'ancient open count' );
$tally = debt_tally();
store_ok( $tally['open'] >= 1, 'debt counts open promises' );
store_ok( $tally['days'] >= 365, 'debt sums years of next-week' );
store_ok( $tally['pyramid']['ancient'] >= 1, 'debt pyramid has ancient' );
store_ok( false !== strpos( debt_story( $tally ), (string) $tally['open'] ), 'debt story names the pile' );
store_ok( false !== strpos( debt_bars( $tally['pyramid'] ), 'data-pk-debt-bar="ancient"' ), 'debt bars mark ancient' );
$share = share_payload( $tally, 'Test <b>Site</b>' );
store_ok( 'Test <b>Site</b>' === $share['site'], 'share payload keeps the site name for later escape' );
store_ok( (int) $share['open'] === (int) $tally['open'], 'share payload keeps the open count' );
$share_svg = share_card_svg( $share );
store_ok( false !== strpos( $share_svg, 'id="pk-share-svg"' ), 'share svg has a stable id' );
store_ok( false === strpos( $share_svg, '<b>' ), 'share svg does not keep raw tags' );
store_ok( false !== strpos( $share_svg, 'Test &lt;b&gt;Site&lt;/b&gt;' ), 'share svg escapes the site name' );
store_ok( false !== strpos( $share_svg, 'data-pk-share-bar="ancient"' ), 'share svg marks ancient' );
store_ok( false === strpos( strtolower( $share_svg ), 'coming soon' ), 'share svg does not quote a promise' );
store_ok( 80.0 === share_bar_x( 'fresh' ) && 880.0 === share_bar_x( 'ancient' ), 'share bars sit apart' );
$page_id = wp_insert_post(
	array(
		'post_title'   => 'Handbook coming soon',
		'post_status'  => 'publish',
		'post_type'    => 'page',
		'post_content' => 'The handbook is coming soon.',
	)
);
$mine_page = pk_mine( open_promises(), (int) $page_id );
store_ok( count( $mine_page ) >= 1 && 'page' === row_type( $mine_page[0] ), 'page type indexed' );
$kinds = type_counts( open_promises() );
store_ok( $kinds['page'] >= 1 && $kinds['post'] >= 1, 'type counts split' );
$double_id = wp_insert_post(
	array(
		'post_title'   => 'Two promises in one',
		'post_status'  => 'publish',
		'post_content' => 'Coming soon, and stay tuned.',
		'post_author'  => (int) $jabbar->ID,
	)
);
$double = pk_mine( open_promises(), (int) $double_id );
store_ok( count( $double ) >= 2, 'one post can owe twice' );
$serial_ids = array();
foreach ( serial_posts( open_promises() ) as $item ) {
	$serial_ids[] = (int) $item['id'];
}
store_ok( in_array( (int) $double_id, $serial_ids, true ), 'serial list includes the double post' );
$board_ids = array();
foreach ( author_scoreboard( open_promises() ) as $item ) {
	$board_ids[] = (int) $item['id'];
}
store_ok( in_array( (int) $jabbar->ID, $board_ids, true ), 'author board includes jabbar' );
$years = year_counts( open_promises() );
store_ok( isset( $years[2019] ) && $years[2019] >= 1, '2019 year count' );
store_ok( 2019 === row_year( $mine[0] ), 'row year 2019' );
store_ok( '2019-06' === row_month( $mine[0] ), 'row month 2019-06' );
$months = month_counts( open_promises() );
store_ok( isset( $months['2019-06'] ) && $months['2019-06'] >= 1, '2019-06 month count' );
store_ok( timeline_max( $months ) >= 1, 'timeline max' );
store_ok( 12 === timeline_height( 1, 20 ), 'timeline height floors' );
store_ok( 100 === timeline_height( 5, 5 ), 'timeline height full' );
$oldest = oldest_open();
store_ok( ! empty( $oldest ) && 'ancient' === age_bucket( (int) $oldest['when'] ), 'oldest is ancient' );
delete_user_meta( (int) $jabbar->ID, META_REMIND );
$pile = reminder_rows( 3 );
store_ok( ! empty( $pile ), 'editorial pile has rows' );
store_ok( reminders_due(), 'reminders are due before dismiss' );
store_ok( reminder_day() === dismiss_reminders(), 'dismiss stores today' );
store_ok( ! reminders_due(), 'reminders wait until tomorrow' );
$nag = rest_do_request( new \WP_REST_Request( 'POST', '/promise-keeper/v1/reminders-dismiss' ) );
store_ok( 200 === $nag->get_status(), 'admin can postpone reminders' );
wp_set_current_user( (int) $sam->ID );
$deny_nag = rest_do_request( new \WP_REST_Request( 'POST', '/promise-keeper/v1/reminders-dismiss' ) );
store_ok( $deny_nag->get_status() >= 400, 'subscriber cannot postpone reminders' );
wp_set_current_user( (int) $jabbar->ID );
store_ok( (int) $fresh_id !== (int) $oldest['post_id'] && (int) $page_id !== (int) $oldest['post_id'], 'oldest is not a fresh row' );
$hash = $mine[0]['hash'];
$post = (int) $id;

$fresh_mine = pk_mine( open_promises(), (int) $fresh_id );
store_ok( count( $fresh_mine ) >= 1, 'fresh open for follow-up' );
$hash_fresh = $fresh_mine[0]['hash'];
$follow     = create_follow_up( (int) $fresh_id, $hash_fresh );
store_ok( ! is_wp_error( $follow ) && (int) $follow['id'] > 0, 'follow-up draft' );
$draft = get_post( (int) $follow['id'] );
store_ok( $draft instanceof \WP_Post && 'draft' === $draft->post_status, 'follow-up is a draft' );
$waiting_hit = 0;
foreach ( waiting_drafts() as $item ) {
	if ( (int) $item['id'] === (int) $follow['id'] ) {
		$waiting_hit = 1;
	}
}
store_ok( 1 === $waiting_hit, 'waiting board lists the draft' );
$waiting_html = waiting_markup( waiting_drafts() );
store_ok( false !== strpos( $waiting_html, 'data-pk-waiting-id="' . (string) (int) $follow['id'] . '"' ), 'waiting markup marks the draft' );
store_ok( false === strpos( strtolower( $waiting_html ), 'part 2 is on the way' ), 'waiting board does not quote a promise' );
store_ok( count( pk_mine( open_promises(), (int) $fresh_id ) ) >= 1, 'draft does not keep the promise' );
$again = create_follow_up( (int) $fresh_id, $hash_fresh );
store_ok( ! is_wp_error( $again ) && (int) $again['id'] === (int) $follow['id'], 'second follow-up reuses the draft' );
$request = new \WP_REST_Request( 'POST', '/promise-keeper/v1/follow-up' );
$request->set_param( 'post_id', (int) $fresh_id );
$request->set_param( 'hash', $hash_fresh );
$rest_follow = rest_do_request( $request );
store_ok( 200 === $rest_follow->get_status(), 'editor can open follow-up over rest' );
store_ok( (int) $rest_follow->get_data()['id'] === (int) $follow['id'], 'rest returns the same draft' );
wp_update_post(
	array(
		'ID'          => (int) $follow['id'],
		'post_status' => 'publish',
	)
);
$waiting_gone = 0;
foreach ( waiting_drafts() as $item ) {
	if ( (int) $item['id'] === (int) $follow['id'] ) {
		$waiting_gone = 1;
	}
}
store_ok( 0 === $waiting_gone, 'published follow-up leaves the waiting board' );
store_ok( 0 === count( pk_mine( open_promises(), (int) $fresh_id ) ), 'publishing follow-up marks kept' );
store_ok( count( pk_mine( promises_by_status( 'kept' ), (int) $fresh_id ) ) >= 1, 'kept after follow-up' );
store_ok( 0 === open_count_for_post( (int) $follow['id'] ), 'follow-up is not indexed as a new promise' );

$plan_id = wp_insert_post(
	array(
		'post_title'   => 'Promise Keeper Plan Note',
		'post_status'  => 'publish',
		'post_content' => 'A planned follow-up is coming soon.',
		'post_date'    => '2020-06-01 09:00:00',
	)
);
store_ok( $plan_id > 0, 'published a plan post' );
$plan_mine = pk_mine( open_promises(), (int) $plan_id );
store_ok( count( $plan_mine ) >= 1, 'plan post is open' );
$hash_plan = $plan_mine[0]['hash'];
$day_plan  = plan_min_day();
$planned   = schedule_follow_up( (int) $plan_id, $hash_plan, $day_plan );
store_ok( ! is_wp_error( $planned ) && (int) $planned['id'] > 0, 'scheduled a follow-up' );
store_ok( 'future' === $planned['status'], 'scheduled follow-up is future' );
store_ok( $day_plan === $planned['when'], 'payload names the plan day' );
$future = get_post( (int) $planned['id'] );
store_ok( $future instanceof \WP_Post && 'future' === $future->post_status, 'follow-up is scheduled in WordPress' );
store_ok( count( pk_mine( open_promises(), (int) $plan_id ) ) >= 1, 'scheduling does not keep the promise' );
$plan_hit = 0;
foreach ( plan_days() as $cell ) {
	if ( $day_plan === $cell['day'] && (int) $cell['n'] >= 1 ) {
		$plan_hit = 1;
	}
}
store_ok( 1 === $plan_hit, 'plan calendar counts the scheduled day' );
$plan_html = plan_markup( plan_days() );
store_ok( false !== strpos( $plan_html, 'data-pk-plan-day="' . $day_plan . '"' ), 'plan markup marks the day' );
store_ok( false === strpos( strtolower( $plan_html ), 'coming soon' ), 'plan calendar does not quote a promise' );
$past_plan = schedule_follow_up( (int) $plan_id, $hash_plan, '1999-01-01' );
store_ok( is_wp_error( $past_plan ), 'past plan day is rejected' );
$plan_req = new \WP_REST_Request( 'POST', '/promise-keeper/v1/schedule' );
$plan_req->set_param( 'post_id', (int) $plan_id );
$plan_req->set_param( 'hash', $hash_plan );
$plan_req->set_param( 'day', $day_plan );
$plan_rest = rest_do_request( $plan_req );
store_ok( 200 === $plan_rest->get_status(), 'editor can schedule over rest' );
store_ok( $day_plan === (string) $plan_rest->get_data()['when'], 'rest returns the plan day' );

store_ok( false === settings()['notice'], 'kept notice off by default' );
$kept = apply_action( $post, $hash, 'kept' );
store_ok( ! is_wp_error( $kept ) && 'kept' === $kept['status'], 'mark kept' );
store_ok( 0 === count( pk_mine( open_promises(), $post ) ), 'kept leaves the open list' );
$kept_info = kept_on_post( $post );
store_ok( $kept_info['n'] >= 1, 'kept_on_post counts the keep' );
$quiet = kept_notice_markup( $post );
store_ok( false !== strpos( $quiet, 'id="pk-kept-note"' ), 'kept notice markup' );
store_ok( false === strpos( strtolower( $quiet ), 'coming soon' ), 'kept notice does not quote the promise' );
store_ok( false === strpos( $quiet, (string) $hash ), 'kept notice does not leak the hash' );
save_settings( array( 'notice' => true ) );
store_ok( true === settings()['notice'], 'kept notice can turn on' );
save_settings( array( 'notice' => false ) );
store_ok( false === settings()['notice'], 'kept notice can turn off' );
store_ok( ! empty( $kept['acted'] ) && abs( (int) $kept['acted'] - time() ) < 5, 'kept stamps acted' );
store_ok( 'week' === lag_from_days( 0 ), 'same-day keep is this week' );
store_ok( 'month' === lag_from_days( 20 ), 'twenty days is this month' );
store_ok( 'year' === lag_from_days( 40 ), 'forty days is this year' );
store_ok( 'ancient' === lag_from_days( 400 ), '400 days is ancient' );
$kept_lag = pk_mine( promises_by_status( 'kept' ), (int) $post );
store_ok( isset( $kept_lag[0] ) && 'ancient' === row_lag_bucket( $kept_lag[0] ), '2019 keep is ancient lag' );
$lags      = lag_board();
$lag_hit   = 0;
$lag_week  = 0;
foreach ( $lags as $item ) {
	if ( 'ancient' === $item['key'] ) {
		$lag_hit = (int) $item['n'];
	}
	if ( 'week' === $item['key'] ) {
		$lag_week = (int) $item['n'];
	}
}
store_ok( $lag_hit >= 1, 'lag board counts the ancient keep' );
store_ok( $lag_week >= 1, 'lag board counts a same-day keep' );
$lag_html = lag_markup( $lags );
store_ok( false !== strpos( $lag_html, 'id="pk-lag-bars"' ), 'lag bars have a stable id' );
store_ok( false !== strpos( $lag_html, 'data-pk-lag-bar="ancient"' ), 'lag bars mark ancient' );
store_ok( false === strpos( strtolower( $lag_html ), 'coming soon' ), 'lag board does not quote a promise' );
store_ok(
	false !== strpos(
		lag_note(
			array(
				'key'  => 'week',
				'n'    => 1,
				'days' => 0,
			)
		),
		'week'
	),
	'lag note names the week'
);
store_ok( 5 === speed_avg( 10, 2 ), 'speed average floors' );
store_ok( 0 === speed_avg( 10, 0 ), 'empty keeps have no average' );
$pace     = speed_board();
$pace_hit = 0;
foreach ( $pace as $item ) {
	if ( (int) $item['id'] === (int) $jabbar->ID ) {
		$pace_hit = (int) $item['n'];
	}
}
store_ok( $pace_hit >= 1, 'speed board counts jabbar keeps' );
$pace_html = speed_markup( $pace );
store_ok( false !== strpos( $pace_html, 'id="pk-speed-bars"' ), 'speed bars have a stable id' );
store_ok( false !== strpos( $pace_html, 'data-pk-speed="' . (string) (int) $jabbar->ID . '"' ), 'speed bars mark jabbar' );
store_ok( false === strpos( strtolower( $pace_html ), 'coming soon' ), 'speed board does not quote a promise' );
$kept_today = (string) wp_date( 'Y-m-d' );
store_ok( $kept_today === row_kept_day( $kept ), 'kept row names today' );
$kept_keys = kept_day_keys( 12 );
store_ok( 12 === count( $kept_keys ), 'kept strip has twelve keys' );
store_ok( $kept_today === $kept_keys[11], 'kept strip ends today' );
$kept_cells = kept_days();
store_ok( 30 === count( $kept_cells ), 'kept calendar is thirty days' );
store_ok( $kept_today === $kept_cells[29]['day'], 'last kept cell is today' );
$today_n = 0;
foreach ( $kept_cells as $cell ) {
	if ( $cell['day'] === $kept_today ) {
		$today_n = (int) $cell['n'];
	}
}
store_ok( $today_n >= 1, 'today has a keep' );
$kept_html = kept_markup( $kept_cells );
store_ok( false !== strpos( $kept_html, 'id="pk-kept-cal"' ), 'kept grid has a stable id' );
store_ok( false !== strpos( $kept_html, 'data-pk-kept-day="' . $kept_today . '"' ), 'kept grid marks today' );
store_ok( false === strpos( strtolower( $kept_html ), 'coming soon' ), 'kept grid does not quote a promise' );
store_ok( false !== strpos( kept_note( array( 'day' => $kept_today, 'n' => 1 ) ), $kept_today ), 'kept note names the day' );
$week_ids = array();
foreach ( week_actions() as $item ) {
	$week_ids[] = (int) $item['post_id'];
}
store_ok( in_array( $post, $week_ids, true ), 'kept lands in this week' );
$week_days = week_kept_days();
store_ok( 7 === count( $week_days ), 'week has seven days' );
store_ok( array_sum( $week_days ) >= 1, 'today has a keep' );
store_ok( false !== strpos( week_story( $week_days ), 'kept' ), 'week story mentions kept' );
$bday_gmt = gmdate( 'Y-m-d H:i:s', time() - ( 366 * DAY_IN_SECONDS ) );
$bday_id  = wp_insert_post(
	array(
		'post_title'    => 'Birthday coming soon',
		'post_status'   => 'publish',
		'post_content'  => 'This is coming soon, birthday edition.',
		'post_date'     => $bday_gmt,
		'post_date_gmt' => $bday_gmt,
	)
);
store_ok( $bday_id > 0, 'published a year-old promise' );
$bday_ids = array();
foreach ( ancient_this_week() as $item ) {
	$bday_ids[] = (int) $item['post_id'];
}
store_ok( in_array( (int) $bday_id, $bday_ids, true ), 'year-old promise is this week ancient' );

apply_action( $post, $hash, 'snooze' );
store_ok( 0 === count( pk_mine( open_promises(), $post ) ), 'snoozed stays hidden' );

$state = post_state( $post );
$state[ $hash ]['snooze'] = time() - 10;
$state[ $hash ]['status'] = 'snoozed';
save_post_state( $post, $state );
$index = index_rows();
foreach ( $index as $i => $row ) {
	if ( (string) $row['hash'] === $hash ) {
		$index[ $i ]['status'] = 'snoozed';
		$index[ $i ]['snooze'] = time() - 10;
	}
}
update_option( OPTION_INDEX, $index, false );
store_ok( count( open_promises() ) >= 1, 'expired snooze returns' );
store_ok( 56 === plot_x( 0, 100 ), 'empty scatter hugs the axis' );
store_ok( 232 === plot_y( 0, 100 ), 'zero days sit on the floor' );
store_ok( post_word_count( (int) $id ) >= 1, 'sequel has words' );
$dots     = plot_points();
$plot_hit = 0;
foreach ( $dots as $item ) {
	if ( (int) $item['id'] === (int) $id ) {
		$plot_hit = 1;
	}
}
store_ok( 1 === $plot_hit, 'scatter includes the sequel' );
$plot_html = plot_svg( $dots );
store_ok( false !== strpos( $plot_html, 'id="pk-plot-svg"' ), 'scatter has a stable id' );
store_ok( false !== strpos( $plot_html, 'data-pk-plot-id="' . (string) (int) $id . '"' ), 'scatter marks the sequel' );
store_ok( false === strpos( strtolower( $plot_html ), 'part 2 is on the way' ), 'scatter does not quote a promise' );

$later = wp_insert_post(
	array(
		'post_title'   => 'Snooze timing',
		'post_status'  => 'publish',
		'post_content' => 'Stay tuned for the timing test.',
	)
);
store_ok( $later > 0, 'published a snooze post' );
$mine_later = pk_mine( open_promises(), (int) $later );
store_ok( count( $mine_later ) >= 1, 'timing post indexed' );
$hash_later = $mine_later[0]['hash'];
$one        = apply_action( (int) $later, $hash_later, 'snooze', 1 );
store_ok( ! is_wp_error( $one ) && abs( (int) $one['snooze'] - ( time() + DAY_IN_SECONDS ) ) < 5, 'snooze one day' );
$wake_cells = wake_days();
store_ok( 30 === count( $wake_cells ), 'wake calendar is thirty days' );
store_ok( (string) wp_date( 'Y-m-d' ) === $wake_cells[0]['day'], 'calendar starts today' );
$alarm_day = row_wake_day( $one );
$alarm_n   = 0;
foreach ( $wake_cells as $cell ) {
	if ( $cell['day'] === $alarm_day ) {
		$alarm_n = (int) $cell['n'];
	}
}
store_ok( '' !== $alarm_day && $alarm_n >= 1, 'one-day snooze lands on the calendar' );
$wake_html = wake_markup( $wake_cells );
store_ok( false !== strpos( $wake_html, 'id="pk-wake-cal"' ), 'wake grid has a stable id' );
store_ok( false !== strpos( $wake_html, 'data-pk-wake-day="' . $alarm_day . '"' ), 'wake grid marks the alarm day' );
store_ok( false === strpos( strtolower( $wake_html ), 'stay tuned' ), 'wake grid does not quote a promise' );
$wake_ids = array();
foreach ( waking_snoozes() as $item ) {
	$wake_ids[] = (int) $item['post_id'];
}
store_ok( in_array( (int) $later, $wake_ids, true ), 'waking includes one-day snooze' );
store_ok( count( pk_mine( promises_by_status( 'snoozed' ), (int) $later ) ) >= 1, 'snoozed archive' );
$month = apply_action( (int) $later, $hash_later, 'snooze', 30 );
store_ok( ! is_wp_error( $month ) && abs( (int) $month['snooze'] - ( time() + ( 30 * DAY_IN_SECONDS ) ) ) < 5, 'snooze one month' );
$wake_ids = array();
foreach ( waking_snoozes() as $item ) {
	$wake_ids[] = (int) $item['post_id'];
}
store_ok( ! in_array( (int) $later, $wake_ids, true ), 'month snooze is not waking this week' );
$fallback = apply_action( (int) $later, $hash_later, 'snooze', 99 );
store_ok( ! is_wp_error( $fallback ) && abs( (int) $fallback['snooze'] - ( time() + SNOOZE_SECONDS ) ) < 5, 'invalid days fall back to a week' );
$kept_later = apply_action( (int) $later, $hash_later, 'kept' );
store_ok( ! is_wp_error( $kept_later ), 'kept after snooze' );
store_ok( count( pk_mine( promises_by_status( 'kept' ), (int) $later ) ) >= 1, 'kept archive' );
apply_action( (int) $later, $hash_later, 'dismiss' );
store_ok( count( pk_mine( promises_by_status( 'dismissed' ), (int) $later ) ) >= 1, 'dismissed archive' );
store_ok( 0 === count( pk_mine( promises_by_status( 'kept' ), (int) $later ) ), 'kept leaves when dismissed' );
store_ok( ! empty( phrase_counts( open_promises() ) ), 'phrase counts' );
store_ok( in_array( 'promise-keeper-trail', post_topic_slugs( (int) $id ), true ), 'sequel is on the trail' );
$topics     = topic_board();
$has_trail  = 0;
$trail_days = 0;
foreach ( $topics as $item ) {
	if ( 'promise-keeper-trail' === $item['slug'] ) {
		$has_trail  = 1;
		$trail_days = (int) $item['days'];
	}
}
store_ok( 1 === $has_trail, 'topic board includes the trail' );
store_ok( $trail_days > 0, 'trail has overdue days' );
$topic_html = topic_markup( $topics );
store_ok( false !== strpos( $topic_html, 'data-pk-topic="promise-keeper-trail"' ), 'topic bars mark the trail' );
store_ok( false === strpos( strtolower( $topic_html ), 'part 2 is on the way' ), 'topic board does not quote a promise' );

$reopened = apply_action( (int) $later, $hash_later, 'reopen' );
store_ok( ! is_wp_error( $reopened ) && 'open' === $reopened['status'], 'reopen' );
store_ok( count( pk_mine( open_promises(), (int) $later ) ) >= 1, 'reopened returns to open' );
$until_day = ( new \DateTimeImmutable( 'tomorrow', wp_timezone() ) )->modify( '+2 days' )->format( 'Y-m-d' );
store_ok( $until_day === sanitize_until( $until_day ), 'until date sanitizes' );
store_ok( '' === sanitize_until( 'nope' ), 'junk until is empty' );
store_ok( '' === sanitize_until( '2027-13-40' ), 'impossible until is empty' );
$until_row = apply_action( (int) $later, $hash_later, 'snooze', 7, $until_day );
store_ok( ! is_wp_error( $until_row ), 'snooze until a picked day' );
store_ok( is_array( $until_row ) && $until_day === row_wake_day( $until_row ), 'wake day matches the picked date' );
$past = apply_action( (int) $later, $hash_later, 'snooze', 7, '1999-01-01' );
store_ok( is_wp_error( $past ), 'past until is refused' );
$until_req = new \WP_REST_Request( 'POST', '/promise-keeper/v1/action' );
$until_req->set_param( 'post_id', (int) $later );
$until_req->set_param( 'hash', $hash_later );
$until_req->set_param( 'do', 'snooze' );
$until_req->set_param( 'until', $until_day );
$until_rest = rest_do_request( $until_req );
store_ok( 200 === $until_rest->get_status(), 'editor can snooze until over rest' );
$fallback_until = apply_action( (int) $later, $hash_later, 'snooze', 7, 'nope' );
store_ok( ! is_wp_error( $fallback_until ) && abs( (int) $fallback_until['snooze'] - ( time() + SNOOZE_SECONDS ) ) < 5, 'empty until falls back to days' );
$bulk = bulk_actions(
	array(
		array(
			'post_id' => (int) $later,
			'hash'    => $hash_later,
		),
	),
	'kept'
);
store_ok( 1 === (int) $bulk['ok'] && 0 === (int) $bulk['errors'], 'bulk kept' );
store_ok( 0 === count( pk_mine( open_promises(), (int) $later ) ), 'bulk leaves the open list' );

$fulfil_id = wp_insert_post(
	array(
		'post_title'   => 'Public keep fixture',
		'post_status'  => 'publish',
		'post_content' => 'Stay tuned — we will keep this in public.',
	)
);
store_ok( $fulfil_id > 0, 'published a public-keep fixture' );
$after_fulfil = 0;
do {
	$batch        = scan_batch( $after_fulfil );
	$after_fulfil = (int) $batch['after'];
} while ( empty( $batch['done'] ) );
$fulfil_mine = pk_mine( open_promises(), (int) $fulfil_id );
store_ok( count( $fulfil_mine ) >= 1, 'public-keep fixture is open' );
$hash_fulfil = (string) $fulfil_mine[0]['hash'];
store_ok( '' === sanitize_fulfil_note( '   ' ), 'empty public keep is blank' );
store_ok( 'Hello' === sanitize_fulfil_note( '<script>x</script>Hello' ), 'public keep strips tags' );
store_ok( is_wp_error( fulfil_preview( (int) $fulfil_id, $hash_fulfil, '' ) ), 'empty public keep is rejected' );
$preview = fulfil_preview( (int) $fulfil_id, $hash_fulfil, 'The handbook shipped on Friday.' );
store_ok( ! is_wp_error( $preview ), 'public keep preview works' );
store_ok( is_array( $preview ) && 0 === (int) $preview['saved'], 'preview is not saved' );
store_ok( is_array( $preview ) && false !== strpos( (string) $preview['note'], 'Preview on' ), 'preview note names the dry-run' );
store_ok( is_array( $preview ) && false === strpos( strtolower( (string) $preview['note'] ), 'stay tuned' ), 'preview note does not quote' );
store_ok( is_array( $preview ) && false === strpos( strtolower( (string) $preview['text'] ), 'stay tuned' ), 'preview copy does not quote' );
store_ok( count( pk_mine( open_promises(), (int) $fulfil_id ) ) >= 1, 'preview leaves the promise open' );
store_ok( '' === fulfil_markup( (int) $fulfil_id ), 'preview does not stamp the post' );
$kept_pub = fulfil_keep( (int) $fulfil_id, $hash_fulfil, 'The handbook shipped on Friday.' );
store_ok( ! is_wp_error( $kept_pub ), 'public keep saves' );
store_ok( is_array( $kept_pub ) && 1 === (int) $kept_pub['saved'], 'public keep is marked saved' );
store_ok( 0 === count( pk_mine( open_promises(), (int) $fulfil_id ) ), 'public keep leaves the open list' );
$stamp = fulfil_markup( (int) $fulfil_id );
store_ok( false !== strpos( $stamp, 'The handbook shipped on Friday.' ), 'stamp uses the shipped copy' );
store_ok( false === strpos( strtolower( $stamp ), 'stay tuned' ), 'stamp does not quote the promise' );
$fulfil_preview_req = new \WP_REST_Request( 'POST', '/promise-keeper/v1/fulfil-preview' );
$fulfil_preview_req->set_param( 'post_id', (int) $fulfil_id );
$fulfil_preview_req->set_param( 'hash', $hash_fulfil );
$fulfil_preview_req->set_param( 'note', 'The handbook shipped on Friday.' );
$fulfil_req = new \WP_REST_Request( 'POST', '/promise-keeper/v1/fulfil' );
$fulfil_req->set_param( 'post_id', (int) $fulfil_id );
$fulfil_req->set_param( 'hash', $hash_fulfil );
$fulfil_req->set_param( 'note', 'The handbook shipped on Friday.' );
$fulfil_undo_req = new \WP_REST_Request( 'POST', '/promise-keeper/v1/fulfil-undo' );
$fulfil_undo_req->set_param( 'post_id', (int) $fulfil_id );
$fulfil_undo_req->set_param( 'hash', $hash_fulfil );
$undone_pub = fulfil_undo( (int) $fulfil_id, $hash_fulfil );
store_ok( ! is_wp_error( $undone_pub ), 'public keep undo works' );
store_ok( count( pk_mine( open_promises(), (int) $fulfil_id ) ) >= 1, 'undo reopens the promise' );
store_ok( '' === fulfil_markup( (int) $fulfil_id ), 'undo removes the stamp' );
$preview_rest = rest_do_request( $fulfil_preview_req );
store_ok( 200 === $preview_rest->get_status(), 'editor can preview a public keep over rest' );
$keep_rest = rest_do_request( $fulfil_req );
store_ok( 200 === $keep_rest->get_status(), 'editor can save a public keep over rest' );
$undo_rest = rest_do_request( $fulfil_undo_req );
store_ok( 200 === $undo_rest->get_status(), 'editor can undo a public keep over rest' );

$point_src = wp_insert_post(
	array(
		'post_title'   => 'Pointer origin fixture',
		'post_status'  => 'publish',
		'post_content' => 'Stay tuned — this one points elsewhere.',
	)
);
$point_ans = wp_insert_post(
	array(
		'post_title'   => 'Pointer answer fixture',
		'post_status'  => 'publish',
		'post_content' => 'The handbook is the published answer.',
	)
);
store_ok( $point_src > 0 && $point_ans > 0, 'published pointer fixtures' );
$after_point = 0;
do {
	$batch       = scan_batch( $after_point );
	$after_point = (int) $batch['after'];
} while ( empty( $batch['done'] ) );
$point_mine = pk_mine( open_promises(), (int) $point_src );
store_ok( count( $point_mine ) >= 1, 'pointer origin is open' );
$hash_point = (string) $point_mine[0]['hash'];
store_ok( is_wp_error( point_preview( (int) $point_src, $hash_point, (int) $point_src ) ), 'same post pointer is rejected' );
$point_dry = point_preview( (int) $point_src, $hash_point, (int) $point_ans );
store_ok( ! is_wp_error( $point_dry ), 'pointer preview works' );
store_ok( is_array( $point_dry ) && 0 === (int) $point_dry['saved'], 'pointer preview is not saved' );
store_ok( is_array( $point_dry ) && 0 === (int) $point_dry['same'], 'pointer preview is not already pointed' );
store_ok( is_array( $point_dry ) && false !== strpos( (string) $point_dry['note'], 'Would keep' ), 'pointer preview names the dry-run' );
store_ok( is_array( $point_dry ) && false === strpos( strtolower( (string) $point_dry['note'] ), 'stay tuned' ), 'pointer preview does not quote' );
store_ok( count( pk_mine( open_promises(), (int) $point_src ) ) >= 1, 'pointer preview leaves the promise open' );
store_ok( '' === point_markup( (int) $point_src ), 'pointer preview does not stamp the post' );
$pointed = point_keep( (int) $point_src, $hash_point, (int) $point_ans );
store_ok( ! is_wp_error( $pointed ), 'pointer save works' );
store_ok( is_array( $pointed ) && 1 === (int) $pointed['saved'], 'pointer save is marked saved' );
store_ok( 0 === count( pk_mine( open_promises(), (int) $point_src ) ), 'pointer leaves the open list' );
store_ok( isset( point_map( (int) $point_src )[ $hash_point ] ), 'pointer stores undo meta' );
$point_html = point_markup( (int) $point_src );
store_ok( false !== strpos( $point_html, 'Pointer answer fixture' ), 'pointer names the answer' );
store_ok( false === strpos( strtolower( $point_html ), 'stay tuned' ), 'pointer does not quote the promise' );
store_ok( is_wp_error( point_keep( (int) $point_src, $hash_point, (int) $point_ans ) ), 'already pointed is rejected' );
$open_titles = array();
foreach ( point_open_rows() as $item ) {
	$open_titles[] = (string) $item['title'];
}
store_ok( ! in_array( 'Pointer origin fixture', $open_titles, true ), 'pointed origin leaves the open picker' );
$answer_ids = array();
foreach ( point_posts( (int) $point_src ) as $item ) {
	$answer_ids[] = (int) $item['id'];
}
store_ok( in_array( (int) $point_ans, $answer_ids, true ), 'pointer posts list includes the answer' );
$point_preview_req = new \WP_REST_Request( 'POST', '/promise-keeper/v1/point-preview' );
$point_preview_req->set_param( 'post_id', (int) $point_src );
$point_preview_req->set_param( 'hash', $hash_point );
$point_preview_req->set_param( 'answer', (int) $point_ans );
$point_req = new \WP_REST_Request( 'POST', '/promise-keeper/v1/point' );
$point_req->set_param( 'post_id', (int) $point_src );
$point_req->set_param( 'hash', $hash_point );
$point_req->set_param( 'answer', (int) $point_ans );
$point_undo_req = new \WP_REST_Request( 'POST', '/promise-keeper/v1/point-undo' );
$point_undo_req->set_param( 'post_id', (int) $point_src );
$point_undo_req->set_param( 'hash', $hash_point );
$point_open_req = new \WP_REST_Request( 'GET', '/promise-keeper/v1/point-open' );
$point_posts_req = new \WP_REST_Request( 'GET', '/promise-keeper/v1/point-posts' );
$point_posts_req->set_param( 'exclude', (int) $point_src );
$undone_point = point_undo( (int) $point_src, $hash_point );
store_ok( ! is_wp_error( $undone_point ), 'pointer undo works' );
store_ok( count( pk_mine( open_promises(), (int) $point_src ) ) >= 1, 'pointer undo reopens the promise' );
store_ok( '' === point_markup( (int) $point_src ), 'pointer undo removes the stamp' );
store_ok( array() === point_map( (int) $point_src ), 'pointer undo deletes meta' );
$point_preview_rest = rest_do_request( $point_preview_req );
store_ok( 200 === $point_preview_rest->get_status(), 'editor can preview a pointer over rest' );
$point_rest = rest_do_request( $point_req );
store_ok( 200 === $point_rest->get_status(), 'editor can point over rest' );
$point_open_rest = rest_do_request( $point_open_req );
store_ok( 200 === $point_open_rest->get_status(), 'editor can list pointer origins over rest' );
$point_posts_rest = rest_do_request( $point_posts_req );
store_ok( 200 === $point_posts_rest->get_status(), 'editor can list pointer answers over rest' );
$point_undo_rest = rest_do_request( $point_undo_req );
store_ok( 200 === $point_undo_rest->get_status(), 'editor can undo a pointer over rest' );

$retire_id = wp_insert_post(
	array(
		'post_title'   => 'Retire sentence fixture',
		'post_status'  => 'publish',
		'post_content' => 'Stay tuned for the retired keep.',
	)
);
store_ok( $retire_id > 0, 'published a retire fixture' );
$after_retire = 0;
do {
	$batch        = scan_batch( $after_retire );
	$after_retire = (int) $batch['after'];
} while ( empty( $batch['done'] ) );
$retire_mine = pk_mine( open_promises(), (int) $retire_id );
store_ok( count( $retire_mine ) >= 1, 'retire fixture is open' );
$hash_retire = (string) $retire_mine[0]['hash'];
store_ok( is_wp_error( retire_preview( (int) $retire_id, $hash_retire, '' ) ), 'empty retire wording is rejected' );
$retire_dry = retire_preview( (int) $retire_id, $hash_retire, 'The handbook shipped on Friday.' );
store_ok( ! is_wp_error( $retire_dry ), 'retire preview works' );
store_ok( is_array( $retire_dry ) && 0 === (int) $retire_dry['saved'], 'retire preview is not saved' );
store_ok( is_array( $retire_dry ) && 0 === (int) $retire_dry['same'], 'retire preview is not already retired' );
store_ok( is_array( $retire_dry ) && false !== strpos( (string) $retire_dry['note'], 'Would replace' ), 'retire preview names the dry-run' );
store_ok( is_array( $retire_dry ) && false === strpos( strtolower( (string) $retire_dry['note'] ), 'stay tuned' ), 'retire preview note does not quote' );
store_ok( is_array( $retire_dry ) && false === strpos( strtolower( (string) $retire_dry['text'] ), 'stay tuned' ), 'retire preview copy does not quote' );
store_ok( is_array( $retire_dry ) && false === strpos( strtolower( (string) $retire_dry['kicker'] ), 'stay tuned' ), 'retire preview kicker does not quote' );
store_ok( count( pk_mine( open_promises(), (int) $retire_id ) ) >= 1, 'retire preview leaves the promise open' );
$fresh_preview = get_post( (int) $retire_id );
store_ok( $fresh_preview instanceof \WP_Post && false !== strpos( (string) $fresh_preview->post_content, 'Stay tuned' ), 'retire preview does not patch the post' );
$retired = retire_keep( (int) $retire_id, $hash_retire, 'The handbook shipped on Friday.' );
store_ok( ! is_wp_error( $retired ), 'retire save works' );
store_ok( is_array( $retired ) && 1 === (int) $retired['saved'], 'retire save is marked saved' );
store_ok( is_array( $retired ) && false === strpos( strtolower( (string) $retired['note'] ), 'stay tuned' ), 'retire save note does not quote' );
store_ok( 0 === count( pk_mine( open_promises(), (int) $retire_id ) ), 'retire leaves the open list' );
$retired_post = get_post( (int) $retire_id );
store_ok( $retired_post instanceof \WP_Post && false !== strpos( (string) $retired_post->post_content, 'The handbook shipped on Friday.' ), 'retire writes the kept wording' );
store_ok( $retired_post instanceof \WP_Post && false === strpos( strtolower( (string) $retired_post->post_content ), 'stay tuned' ), 'retire removes the promise wording' );
store_ok( isset( retire_map( (int) $retire_id )[ $hash_retire ] ), 'retire stores undo meta' );
store_ok( is_wp_error( retire_keep( (int) $retire_id, $hash_retire, 'The handbook shipped on Friday.' ) ), 'already retired is rejected' );
$retire_titles = array();
foreach ( retire_undo_rows() as $item ) {
	$retire_titles[] = (string) $item['title'];
}
store_ok( in_array( 'Retire sentence fixture', $retire_titles, true ), 'retire undo list names the post' );
$retire_preview_req = new \WP_REST_Request( 'POST', '/promise-keeper/v1/retire-preview' );
$retire_preview_req->set_param( 'post_id', (int) $retire_id );
$retire_preview_req->set_param( 'hash', $hash_retire );
$retire_preview_req->set_param( 'note', 'The handbook shipped on Friday.' );
$retire_req = new \WP_REST_Request( 'POST', '/promise-keeper/v1/retire' );
$retire_req->set_param( 'post_id', (int) $retire_id );
$retire_req->set_param( 'hash', $hash_retire );
$retire_req->set_param( 'note', 'The handbook shipped on Friday.' );
$retire_undo_req = new \WP_REST_Request( 'POST', '/promise-keeper/v1/retire-undo' );
$retire_undo_req->set_param( 'post_id', (int) $retire_id );
$retire_undo_req->set_param( 'hash', $hash_retire );
$undone_retire = retire_undo( (int) $retire_id, $hash_retire );
store_ok( ! is_wp_error( $undone_retire ), 'retire undo works' );
store_ok( count( pk_mine( open_promises(), (int) $retire_id ) ) >= 1, 'retire undo reopens the promise' );
$restored = get_post( (int) $retire_id );
store_ok( $restored instanceof \WP_Post && false !== strpos( (string) $restored->post_content, 'Stay tuned' ), 'retire undo restores the previous content' );
store_ok( $restored instanceof \WP_Post && false === strpos( (string) $restored->post_content, 'The handbook shipped on Friday.' ), 'retire undo removes the kept wording' );
store_ok( array() === retire_map( (int) $retire_id ), 'retire undo deletes meta' );
store_ok( is_array( $undone_retire ) && false === strpos( strtolower( (string) $undone_retire['note'] ), 'stay tuned' ), 'retire undo note does not quote' );
$retire_preview_rest = rest_do_request( $retire_preview_req );
store_ok( 200 === $retire_preview_rest->get_status(), 'editor can preview a retirement over rest' );
$retire_rest = rest_do_request( $retire_req );
store_ok( 200 === $retire_rest->get_status(), 'editor can retire over rest' );
$retire_undo_rest = rest_do_request( $retire_undo_req );
store_ok( 200 === $retire_undo_rest->get_status(), 'editor can undo a retirement over rest' );

$link_src = wp_insert_post(
	array(
		'post_title'   => 'Link origin fixture',
		'post_status'  => 'publish',
		'post_content' => 'Stay tuned — this one becomes a link.',
	)
);
$link_ans = wp_insert_post(
	array(
		'post_title'   => 'Link answer fixture',
		'post_status'  => 'publish',
		'post_content' => 'The linked handbook is the published answer.',
	)
);
store_ok( $link_src > 0 && $link_ans > 0, 'published link fixtures' );
$after_link = 0;
do {
	$batch      = scan_batch( $after_link );
	$after_link = (int) $batch['after'];
} while ( empty( $batch['done'] ) );
$link_mine = pk_mine( open_promises(), (int) $link_src );
store_ok( count( $link_mine ) >= 1, 'link origin is open' );
$hash_link = (string) $link_mine[0]['hash'];
store_ok( is_wp_error( link_preview( (int) $link_src, $hash_link, (int) $link_src ) ), 'same post link is rejected' );
$link_dry = link_preview( (int) $link_src, $hash_link, (int) $link_ans );
store_ok( ! is_wp_error( $link_dry ), 'link preview works' );
store_ok( is_array( $link_dry ) && 0 === (int) $link_dry['saved'], 'link preview is not saved' );
store_ok( is_array( $link_dry ) && 0 === (int) $link_dry['same'], 'link preview is not already linked' );
store_ok( is_array( $link_dry ) && false !== strpos( (string) $link_dry['note'], 'Would replace' ), 'link preview names the dry-run' );
store_ok( is_array( $link_dry ) && false === strpos( strtolower( (string) $link_dry['note'] ), 'stay tuned' ), 'link preview note does not quote' );
store_ok( is_array( $link_dry ) && false === strpos( strtolower( (string) $link_dry['answerTitle'] ), 'stay tuned' ), 'link preview copy does not quote' );
store_ok( is_array( $link_dry ) && false === strpos( strtolower( (string) $link_dry['kicker'] ), 'stay tuned' ), 'link preview kicker does not quote' );
store_ok( count( pk_mine( open_promises(), (int) $link_src ) ) >= 1, 'link preview leaves the promise open' );
$fresh_link = get_post( (int) $link_src );
store_ok( $fresh_link instanceof \WP_Post && false !== strpos( (string) $fresh_link->post_content, 'Stay tuned' ), 'link preview leaves the sentence' );
$linked = link_keep( (int) $link_src, $hash_link, (int) $link_ans );
store_ok( ! is_wp_error( $linked ), 'link save works' );
store_ok( is_array( $linked ) && 1 === (int) $linked['saved'], 'link save is marked saved' );
store_ok( 0 === count( pk_mine( open_promises(), (int) $link_src ) ), 'link leaves the open list' );
$linked_post = get_post( (int) $link_src );
store_ok( $linked_post instanceof \WP_Post && false !== strpos( (string) $linked_post->post_content, 'pk-link-answer' ), 'link writes the answer class' );
store_ok( $linked_post instanceof \WP_Post && false !== strpos( (string) $linked_post->post_content, 'Link answer fixture' ), 'link names the answer' );
store_ok( $linked_post instanceof \WP_Post && false === strpos( strtolower( (string) $linked_post->post_content ), 'stay tuned' ), 'link removes the promise wording' );
store_ok( isset( link_map( (int) $link_src )[ $hash_link ] ), 'link stores undo meta' );
store_ok( is_wp_error( link_keep( (int) $link_src, $hash_link, (int) $link_ans ) ), 'already linked is rejected' );
$link_titles = array();
foreach ( link_undo_rows() as $item ) {
	$link_titles[] = (string) $item['title'];
}
store_ok( in_array( 'Link origin fixture', $link_titles, true ), 'link undo list names the post' );
$link_preview_req = new \WP_REST_Request( 'POST', '/promise-keeper/v1/link-preview' );
$link_preview_req->set_param( 'post_id', (int) $link_src );
$link_preview_req->set_param( 'hash', $hash_link );
$link_preview_req->set_param( 'answer', (int) $link_ans );
$link_req = new \WP_REST_Request( 'POST', '/promise-keeper/v1/link' );
$link_req->set_param( 'post_id', (int) $link_src );
$link_req->set_param( 'hash', $hash_link );
$link_req->set_param( 'answer', (int) $link_ans );
$link_undo_req = new \WP_REST_Request( 'POST', '/promise-keeper/v1/link-undo' );
$link_undo_req->set_param( 'post_id', (int) $link_src );
$link_undo_req->set_param( 'hash', $hash_link );
$link_open_req = new \WP_REST_Request( 'GET', '/promise-keeper/v1/link-open' );
$link_posts_req = new \WP_REST_Request( 'GET', '/promise-keeper/v1/link-posts' );
$undone_link = link_undo( (int) $link_src, $hash_link );
store_ok( ! is_wp_error( $undone_link ), 'link undo works' );
store_ok( count( pk_mine( open_promises(), (int) $link_src ) ) >= 1, 'link undo reopens the promise' );
$restored_link = get_post( (int) $link_src );
store_ok( $restored_link instanceof \WP_Post && false !== strpos( (string) $restored_link->post_content, 'Stay tuned' ), 'link undo restores the sentence' );
store_ok( $restored_link instanceof \WP_Post && false === strpos( (string) $restored_link->post_content, 'pk-link-answer' ), 'link undo removes the answer class' );
store_ok( array() === link_map( (int) $link_src ), 'link undo deletes meta' );
$link_preview_rest = rest_do_request( $link_preview_req );
store_ok( 200 === $link_preview_rest->get_status(), 'editor can preview a link over rest' );
$link_rest = rest_do_request( $link_req );
store_ok( 200 === $link_rest->get_status(), 'editor can link over rest' );
$link_undo_rest = rest_do_request( $link_undo_req );
store_ok( 200 === $link_undo_rest->get_status(), 'editor can undo a link over rest' );
$link_open_rest = rest_do_request( $link_open_req );
store_ok( 200 === $link_open_rest->get_status(), 'editor can list link origins over rest' );
$link_posts_rest = rest_do_request( $link_posts_req );
store_ok( 200 === $link_posts_rest->get_status(), 'editor can list link answers over rest' );

$board_id = wp_insert_post(
	array(
		'post_title'   => 'Board origin fixture',
		'post_status'  => 'publish',
		'post_content' => 'Stay tuned — this one rides the kanban.',
	)
);
store_ok( $board_id > 0, 'published a board fixture' );
$after_board = 0;
do {
	$batch       = scan_batch( $after_board );
	$after_board = (int) $batch['after'];
} while ( empty( $batch['done'] ) );
$board_mine = pk_mine( open_promises(), (int) $board_id );
store_ok( count( $board_mine ) >= 1, 'board origin is open' );
$hash_board = (string) $board_mine[0]['hash'];
$lanes      = board_lanes();
store_ok( ! is_wp_error( $lanes ), 'board scan runs' );
$board_open = 0;
if ( is_array( $lanes ) ) {
	foreach ( $lanes['lanes'] as $lane ) {
		if ( 'open' !== $lane['key'] ) {
			continue;
		}
		foreach ( $lane['items'] as $item ) {
			if ( (int) $item['id'] === (int) $board_id ) {
				$board_open = 1;
			}
		}
	}
}
store_ok( 1 === $board_open, 'board lists the open fixture' );
store_ok( is_wp_error( board_preview( (int) $board_id, $hash_board, 'open' ) ), 'same lane is rejected' );
$board_dry = board_preview( (int) $board_id, $hash_board, 'snoozed' );
store_ok( ! is_wp_error( $board_dry ), 'board preview works' );
store_ok( is_array( $board_dry ) && false !== strpos( (string) $board_dry['note'], 'Preview' ), 'preview note names the dry-run' );
store_ok( is_array( $board_dry ) && false !== strpos( (string) $board_dry['copy'], 'Board origin fixture' ), 'preview copy names the post' );
store_ok( is_array( $board_dry ) && false === strpos( strtolower( (string) $board_dry['note'] ), 'stay tuned' ), 'board preview does not quote' );
store_ok( count( pk_mine( open_promises(), (int) $board_id ) ) >= 1, 'board preview leaves the promise open' );
$board_moved = board_move( (int) $board_id, $hash_board, 'snoozed' );
store_ok( ! is_wp_error( $board_moved ), 'board move works' );
store_ok( 0 === count( pk_mine( open_promises(), (int) $board_id ) ), 'board snooze leaves the open list' );
store_ok( is_array( $board_moved ) && false === strpos( strtolower( (string) $board_moved['note'] ), 'stay tuned' ), 'board move does not quote' );
$board_undone = board_undo();
store_ok( ! is_wp_error( $board_undone ), 'board undo works' );
store_ok( count( pk_mine( open_promises(), (int) $board_id ) ) >= 1, 'board undo reopens the promise' );
$board_req = new \WP_REST_Request( 'GET', '/promise-keeper/v1/board' );
$board_rest = rest_do_request( $board_req );
store_ok( 200 === $board_rest->get_status(), 'editor can list the board over rest' );
$board_preview_req = new \WP_REST_Request( 'POST', '/promise-keeper/v1/board-preview' );
$board_preview_req->set_param( 'post_id', (int) $board_id );
$board_preview_req->set_param( 'hash', $hash_board );
$board_preview_req->set_param( 'lane', 'kept' );
$board_preview_rest = rest_do_request( $board_preview_req );
store_ok( 200 === $board_preview_rest->get_status(), 'editor can preview a board move over rest' );
$board_move_req = new \WP_REST_Request( 'POST', '/promise-keeper/v1/board' );
$board_move_req->set_param( 'post_id', (int) $board_id );
$board_move_req->set_param( 'hash', $hash_board );
$board_move_req->set_param( 'lane', 'kept' );
$board_move_rest = rest_do_request( $board_move_req );
store_ok( 200 === $board_move_rest->get_status(), 'editor can move on the board over rest' );
$board_undo_req = new \WP_REST_Request( 'POST', '/promise-keeper/v1/board-undo' );
$board_undo_rest = rest_do_request( $board_undo_req );
store_ok( 200 === $board_undo_rest->get_status(), 'editor can undo a board move over rest' );

$demo = seed_playground();
store_ok( (int) $demo['post_id'] > 0, 'playground seed published a promise' );
wp_delete_post( (int) $demo['post_id'], true );

wp_set_current_user( 0 );
$guest = apply_action( $post, $hash, 'dismiss' );
store_ok( is_wp_error( $guest ), 'guest cannot act' );
store_ok( array() === week_actions(), 'guest week is empty' );
$guest_wake = wake_days();
$guest_n    = 0;
foreach ( $guest_wake as $cell ) {
	$guest_n += (int) $cell['n'];
}
store_ok( 0 === $guest_n, 'guest wake calendar is empty' );
store_ok( array() === topic_board(), 'guest topic board is empty' );
store_ok( array() === waiting_drafts(), 'guest waiting board is empty' );
store_ok( array() === plot_points(), 'guest scatter is empty' );
store_ok( array() === lag_board(), 'guest lag board is empty' );
store_ok( array() === speed_board(), 'guest speed board is empty' );
store_ok( array() === who_board(), 'guest who board is empty' );
$guest_plan_n = 0;
foreach ( plan_days() as $cell ) {
	$guest_plan_n += (int) $cell['n'];
}
store_ok( 0 === $guest_plan_n, 'guest plan calendar is empty' );
$guest_plan = schedule_follow_up( (int) $plan_id, $hash_plan, $day_plan );
store_ok( is_wp_error( $guest_plan ), 'guest cannot schedule a follow-up' );
$guest_plan_rest = rest_do_request( $plan_req );
store_ok( 401 === $guest_plan_rest->get_status() || 403 === $guest_plan_rest->get_status(), 'guest cannot hit schedule route' );
$guest_fulfil = fulfil_preview( (int) $fulfil_id, $hash_fulfil, 'The handbook shipped on Friday.' );
store_ok( is_wp_error( $guest_fulfil ), 'guest cannot preview a public keep' );
$guest_fulfil_keep = fulfil_keep( (int) $fulfil_id, $hash_fulfil, 'The handbook shipped on Friday.' );
store_ok( is_wp_error( $guest_fulfil_keep ), 'guest cannot save a public keep' );
$guest_fulfil_undo = fulfil_undo( (int) $fulfil_id, $hash_fulfil );
store_ok( is_wp_error( $guest_fulfil_undo ), 'guest cannot undo a public keep' );
$guest_fulfil_rest = rest_do_request( $fulfil_preview_req );
store_ok( 401 === $guest_fulfil_rest->get_status() || 403 === $guest_fulfil_rest->get_status(), 'guest cannot hit fulfil-preview route' );
$guest_fulfil_save_rest = rest_do_request( $fulfil_req );
store_ok( 401 === $guest_fulfil_save_rest->get_status() || 403 === $guest_fulfil_save_rest->get_status(), 'guest cannot hit fulfil route' );
$guest_fulfil_undo_rest = rest_do_request( $fulfil_undo_req );
store_ok( 401 === $guest_fulfil_undo_rest->get_status() || 403 === $guest_fulfil_undo_rest->get_status(), 'guest cannot hit fulfil-undo route' );
$guest_point = point_preview( (int) $point_src, $hash_point, (int) $point_ans );
store_ok( is_wp_error( $guest_point ), 'guest cannot preview a pointer' );
$guest_point_keep = point_keep( (int) $point_src, $hash_point, (int) $point_ans );
store_ok( is_wp_error( $guest_point_keep ), 'guest cannot save a pointer' );
$guest_point_undo = point_undo( (int) $point_src, $hash_point );
store_ok( is_wp_error( $guest_point_undo ), 'guest cannot undo a pointer' );
store_ok( array() === point_open_rows(), 'guest pointer origins are empty' );
store_ok( array() === point_posts(), 'guest pointer answers are empty' );
$guest_point_rest = rest_do_request( $point_preview_req );
store_ok( 401 === $guest_point_rest->get_status() || 403 === $guest_point_rest->get_status(), 'guest cannot hit point-preview route' );
$guest_point_save_rest = rest_do_request( $point_req );
store_ok( 401 === $guest_point_save_rest->get_status() || 403 === $guest_point_save_rest->get_status(), 'guest cannot hit point route' );
$guest_point_undo_rest = rest_do_request( $point_undo_req );
store_ok( 401 === $guest_point_undo_rest->get_status() || 403 === $guest_point_undo_rest->get_status(), 'guest cannot hit point-undo route' );
$guest_point_open_rest = rest_do_request( $point_open_req );
store_ok( 401 === $guest_point_open_rest->get_status() || 403 === $guest_point_open_rest->get_status(), 'guest cannot hit point-open route' );
$guest_point_posts_rest = rest_do_request( $point_posts_req );
store_ok( 401 === $guest_point_posts_rest->get_status() || 403 === $guest_point_posts_rest->get_status(), 'guest cannot hit point-posts route' );
$guest_retire = retire_preview( (int) $retire_id, $hash_retire, 'The handbook shipped on Friday.' );
store_ok( is_wp_error( $guest_retire ), 'guest cannot preview a retirement' );
$guest_retire_keep = retire_keep( (int) $retire_id, $hash_retire, 'The handbook shipped on Friday.' );
store_ok( is_wp_error( $guest_retire_keep ), 'guest cannot save a retirement' );
$guest_retire_undo = retire_undo( (int) $retire_id, $hash_retire );
store_ok( is_wp_error( $guest_retire_undo ), 'guest cannot undo a retirement' );
store_ok( array() === retire_undo_rows(), 'guest retire undo list is empty' );
$guest_retire_rest = rest_do_request( $retire_preview_req );
store_ok( 401 === $guest_retire_rest->get_status() || 403 === $guest_retire_rest->get_status(), 'guest cannot hit retire-preview route' );
$guest_retire_save_rest = rest_do_request( $retire_req );
store_ok( 401 === $guest_retire_save_rest->get_status() || 403 === $guest_retire_save_rest->get_status(), 'guest cannot hit retire route' );
$guest_retire_undo_rest = rest_do_request( $retire_undo_req );
store_ok( 401 === $guest_retire_undo_rest->get_status() || 403 === $guest_retire_undo_rest->get_status(), 'guest cannot hit retire-undo route' );
$guest_link = link_preview( (int) $link_src, $hash_link, (int) $link_ans );
store_ok( is_wp_error( $guest_link ), 'guest cannot preview a link' );
$guest_link_keep = link_keep( (int) $link_src, $hash_link, (int) $link_ans );
store_ok( is_wp_error( $guest_link_keep ), 'guest cannot save a link' );
$guest_link_undo = link_undo( (int) $link_src, $hash_link );
store_ok( is_wp_error( $guest_link_undo ), 'guest cannot undo a link' );
store_ok( array() === link_undo_rows(), 'guest link undo list is empty' );
$guest_link_rest = rest_do_request( $link_preview_req );
store_ok( 401 === $guest_link_rest->get_status() || 403 === $guest_link_rest->get_status(), 'guest cannot hit link-preview route' );
$guest_link_save_rest = rest_do_request( $link_req );
store_ok( 401 === $guest_link_save_rest->get_status() || 403 === $guest_link_save_rest->get_status(), 'guest cannot hit link route' );
$guest_link_undo_rest = rest_do_request( $link_undo_req );
store_ok( 401 === $guest_link_undo_rest->get_status() || 403 === $guest_link_undo_rest->get_status(), 'guest cannot hit link-undo route' );
$guest_link_open_rest = rest_do_request( $link_open_req );
store_ok( 401 === $guest_link_open_rest->get_status() || 403 === $guest_link_open_rest->get_status(), 'guest cannot hit link-open route' );
$guest_link_posts_rest = rest_do_request( $link_posts_req );
store_ok( 401 === $guest_link_posts_rest->get_status() || 403 === $guest_link_posts_rest->get_status(), 'guest cannot hit link-posts route' );
$guest_board = board_lanes();
store_ok( is_wp_error( $guest_board ), 'guest cannot scan the board' );
$guest_board_preview = board_preview( (int) $board_id, $hash_board, 'snoozed' );
store_ok( is_wp_error( $guest_board_preview ), 'guest cannot preview a board move' );
$guest_board_move = board_move( (int) $board_id, $hash_board, 'kept' );
store_ok( is_wp_error( $guest_board_move ), 'guest cannot move on the board' );
$guest_board_undo = board_undo();
store_ok( is_wp_error( $guest_board_undo ), 'guest cannot undo a board move' );
$guest_board_rest = rest_do_request( $board_req );
store_ok( 401 === $guest_board_rest->get_status() || 403 === $guest_board_rest->get_status(), 'guest cannot hit board route' );
$guest_board_preview_rest = rest_do_request( $board_preview_req );
store_ok( 401 === $guest_board_preview_rest->get_status() || 403 === $guest_board_preview_rest->get_status(), 'guest cannot hit board-preview route' );
$guest_board_move_rest = rest_do_request( $board_move_req );
store_ok( 401 === $guest_board_move_rest->get_status() || 403 === $guest_board_move_rest->get_status(), 'guest cannot hit board move route' );
$guest_board_undo_rest = rest_do_request( $board_undo_req );
store_ok( 401 === $guest_board_undo_rest->get_status() || 403 === $guest_board_undo_rest->get_status(), 'guest cannot hit board-undo route' );
$guest_assign = assign_promise( $post, $hash, (int) $maya->ID );
store_ok( is_wp_error( $guest_assign ), 'guest cannot assign' );
$guest_assign_rest = rest_do_request( $assign_req );
store_ok( 401 === $guest_assign_rest->get_status() || 403 === $guest_assign_rest->get_status(), 'guest cannot hit assign route' );
$guest_follow = create_follow_up( $post, $hash );
store_ok( is_wp_error( $guest_follow ), 'guest cannot write a follow-up' );
$guest_rest = rest_do_request( $request );
store_ok( 401 === $guest_rest->get_status() || 403 === $guest_rest->get_status(), 'guest cannot hit follow-up route' );

wp_delete_post( (int) $id, true );
wp_delete_post( (int) $fresh_id, true );
wp_delete_post( (int) $plan_id, true );
if ( ! is_wp_error( $follow ) ) {
	wp_delete_post( (int) $follow['id'], true );
}
if ( ! is_wp_error( $planned ) ) {
	wp_delete_post( (int) $planned['id'], true );
}
wp_delete_post( (int) $later, true );
wp_delete_post( (int) $fulfil_id, true );
wp_delete_post( (int) $point_src, true );
wp_delete_post( (int) $point_ans, true );
wp_delete_post( (int) $retire_id, true );
wp_delete_post( (int) $link_src, true );
wp_delete_post( (int) $link_ans, true );
wp_delete_post( (int) $board_id, true );
wp_delete_post( (int) $page_id, true );
wp_delete_post( (int) $double_id, true );
wp_delete_post( (int) $bday_id, true );
wipe();

$failed = (int) $GLOBALS['promise_keeper_test_failures'];
echo esc_html( $failed ? 'STORE PHP FAILED' : 'STORE PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
