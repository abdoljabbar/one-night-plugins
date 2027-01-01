<?php
/**
 * Caps, markup, uninstall file.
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
function admin_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['promise_keeper_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

$jabbar = get_user_by( 'login', 'jabbar' );
$maya   = get_user_by( 'login', 'maya' );
$sam    = get_user_by( 'login', 'sam' );

wp_set_current_user( (int) $jabbar->ID );
admin_ok( can_view(), 'admin can view' );
admin_ok( can_manage(), 'admin can manage phrases' );
$admin_fixture = wp_insert_post(
	array(
		'post_title'    => 'Promise Keeper Admin Fixture',
		'post_status'   => 'publish',
		'post_content'  => 'Stay tuned for the admin markup.',
		'post_date'     => '2019-03-12 09:00:00',
		'post_date_gmt' => '2019-03-12 09:00:00',
	)
);
ob_start();
render_page();
$html = ob_get_clean();
admin_ok( false !== strpos( $html, 'id="promise-keeper-app"' ), 'app shell' );
admin_ok( false !== strpos( $html, 'id="pk-debt"' ), 'debt hero' );
$debt_at = strpos( $html, 'id="pk-debt"' );
$tabs_at = strpos( $html, 'id="pk-tabs"' );
admin_ok( false !== $debt_at && false !== $tabs_at && $debt_at < $tabs_at, 'hero sits above the tabs' );
admin_ok( false !== strpos( $html, 'id="pk-tabs"' ), 'tab strip' );
admin_ok( false !== strpos( $html, 'data-pk-tab="inbox"' ), 'overview tab' );
admin_ok( false !== strpos( $html, 'data-pk-pane="time"' ), 'calendars pane' );
admin_ok( false !== strpos( $html, 'data-pk-pane="people"' ), 'people pane' );
admin_ok( false !== strpos( $html, 'data-pk-pane="share"' ), 'share pane' );
admin_ok( false !== strpos( $html, 'id="pk-scan"' ), 'scan button' );
admin_ok( false !== strpos( $html, 'id="pk-csv"' ), 'csv export' );
admin_ok( false !== strpos( csv_line( array( 'a', 'b,c' ) ), '"b,c"' ), 'csv quotes commas' );
admin_ok( false !== strpos( $html, 'id="pk-ages"' ), 'age filters' );
admin_ok( false !== strpos( $html, 'id="pk-search"' ), 'search' );
admin_ok( false !== strpos( $html, 'id="pk-archive"' ), 'archive' );
admin_ok( false !== strpos( $html, 'data-pk-status-filter="kept"' ), 'kept chip' );
admin_ok( false !== strpos( $html, 'data-pk-status-filter="snoozed"' ), 'snoozed chip' );
admin_ok( false !== strpos( $html, 'id="pk-months"' ), 'month chips' );
admin_ok( false !== strpos( $html, 'id="pk-timeline"' ), 'month timeline' );
admin_ok( false !== strpos( $html, 'data-pk-month-filter="all"' ), 'any-month chip' );
admin_ok( false !== strpos( $html, 'data-pk-snooze-days' ), 'snooze durations' );
admin_ok( false !== strpos( $html, 'data-pk-until' ), 'snooze until a day' );
admin_ok( false !== strpos( $html, 'id="pk-bulk-kept"' ), 'bulk keep' );
admin_ok( false !== strpos( $html, 'data-pk-do="reopen"' ) || false !== strpos( $html, 'id="pk-archive"' ), 'reopen or empty archive' );
admin_ok( false !== strpos( $html, 'id="pk-freq"' ), 'phrase chips' );
admin_ok( false !== strpos( $html, 'data-pk-phrase-filter="all"' ), 'any-phrase chip' );
admin_ok( false !== strpos( $html, 'id="pk-oldest"' ), 'hall of shame' );
admin_ok( false !== strpos( $html, 'id="pk-fulfil"' ), 'public keep card' );
admin_ok( false !== strpos( $html, 'id="pk-fulfil-text"' ), 'public keep textarea' );
admin_ok( false !== strpos( $html, 'id="pk-point"' ), 'point to the answer card' );
admin_ok( false !== strpos( $html, 'id="pk-point-preview"' ), 'point preview button' );
admin_ok( false !== strpos( $html, 'id="pk-point-go"' ), 'point keep button' );
admin_ok( false !== strpos( $html, 'id="pk-retire"' ), 'retire the sentence card' );
admin_ok( false !== strpos( $html, 'id="pk-retire-text"' ), 'retire wording textarea' );
admin_ok( false !== strpos( $html, 'id="pk-retire-preview"' ), 'retire preview button' );
admin_ok( false !== strpos( $html, 'id="pk-retire-go"' ), 'retire keep button' );
admin_ok( false !== strpos( $html, 'id="pk-link"' ), 'link the answer card' );
admin_ok( false !== strpos( $html, 'id="pk-link-preview"' ), 'link preview button' );
admin_ok( false !== strpos( $html, 'id="pk-link-go"' ), 'link keep button' );
admin_ok( false !== strpos( $html, 'id="pk-remind-card"' ), 'editorial pile' );
admin_ok( false !== strpos( $html, 'id="pk-week"' ), 'this week' );
admin_ok( false !== strpos( $html, 'id="pk-debt"' ), 'debt clock' );
admin_ok( false !== strpos( $html, 'data-pk-debt-bar="ancient"' ), 'debt ancient bar' );
admin_ok( false !== strpos( $html, 'id="pk-share"' ), 'share card' );
admin_ok( false !== strpos( $html, 'id="pk-share-svg"' ), 'share svg' );
admin_ok( false !== strpos( $html, 'id="pk-share-svg-dl"' ), 'share svg download' );
admin_ok( false !== strpos( $html, 'id="pk-share-png"' ), 'share png download' );
admin_ok( false !== strpos( $html, 'id="pk-hall"' ), 'public hall card' );
admin_ok( false !== strpos( $html, 'id="pk-hall-link"' ), 'public hall link' );
admin_ok( false !== strpos( $html, 'id="pk-authors"' ), 'author scoreboard' );
admin_ok( false !== strpos( $html, 'id="pk-who"' ), 'assignee board' );
admin_ok( false !== strpos( $html, 'id="pk-start"' ), 'first-run steps' );
admin_ok( false !== strpos( $html, 'id="pk-newsroom"' ), 'private newsroom' );
admin_ok( false !== strpos( $html, 'id="pk-brief"' ), 'editorial huddle' );
admin_ok( false !== strpos( $html, 'id="pk-brief-link"' ), 'huddle private link' );
admin_ok( false !== strpos( $html, 'id="pk-press"' ), 'morning edition' );
admin_ok( false !== strpos( $html, 'id="pk-press-link"' ), 'edition private link' );
admin_ok( false !== strpos( $html, 'data-pk-who-select' ), 'assign select' );
admin_ok( false !== strpos( $html, 'id="pk-serial"' ), 'repeat offenders' );
admin_ok( false !== strpos( $html, 'id="pk-years"' ), 'year chips' );
admin_ok( false !== strpos( $html, 'data-pk-year-filter="all"' ), 'any-year chip' );
admin_ok( false !== strpos( $html, 'id="pk-waking"' ), 'waking snoozes' );
admin_ok( false !== strpos( $html, 'id="pk-plan"' ), 'follow-up calendar' );
admin_ok( false !== strpos( $html, 'id="pk-plan-cal"' ), 'plan grid' );
admin_ok( false !== strpos( $html, 'data-pk-plan-day="' . (string) wp_date( 'Y-m-d' ) . '"' ), 'plan calendar has today' );
admin_ok( false !== strpos( $html, 'id="pk-plan-note"' ), 'plan note' );
admin_ok( false !== strpos( $html, 'id="pk-board"' ), 'kanban board' );
admin_ok( false !== strpos( $html, 'id="pk-board-lanes"' ), 'kanban lanes' );
admin_ok( false !== strpos( $html, 'data-pk-board-lane="open"' ), 'open lane' );
admin_ok( false !== strpos( $html, 'data-pk-board-lane="snoozed"' ), 'snoozed lane' );
admin_ok( false !== strpos( $html, 'data-pk-board-lane="kept"' ), 'kept lane' );
admin_ok( false !== strpos( $html, 'id="pk-wake"' ), 'wake calendar' );
admin_ok( false !== strpos( $html, 'id="pk-wake-cal"' ), 'wake grid' );
admin_ok( false !== strpos( $html, 'data-pk-wake-day="' . (string) wp_date( 'Y-m-d' ) . '"' ), 'wake calendar has today' );
admin_ok( false !== strpos( $html, 'id="pk-wake-note"' ), 'wake note' );
admin_ok( false !== strpos( $html, 'id="pk-kept"' ), 'kept calendar' );
admin_ok( false !== strpos( $html, 'id="pk-kept-cal"' ), 'kept grid' );
admin_ok( false !== strpos( $html, 'data-pk-kept-day="' . (string) wp_date( 'Y-m-d' ) . '"' ), 'kept calendar has today' );
admin_ok( false !== strpos( $html, 'id="pk-kept-note"' ), 'kept note' );
admin_ok( false !== strpos( $html, 'id="pk-lag"' ), 'lag board' );
admin_ok( false !== strpos( $html, 'id="pk-lag-note"' ), 'lag note' );
admin_ok( false !== strpos( $html, 'id="pk-speed"' ), 'speed board' );
admin_ok( false !== strpos( $html, 'id="pk-speed-note"' ), 'speed note' );
admin_ok( false !== strpos( $html, 'id="pk-topics"' ), 'topic board' );
admin_ok( false !== strpos( $html, 'id="pk-topics-note"' ), 'topic note' );
admin_ok( false !== strpos( $html, 'id="pk-waiting"' ), 'waiting drafts' );
admin_ok( false !== strpos( $html, 'id="pk-waiting-note"' ), 'waiting note' );
admin_ok( false !== strpos( $html, 'id="pk-plot"' ), 'scatter card' );
admin_ok( false !== strpos( $html, 'id="pk-plot-svg"' ), 'scatter svg' );
admin_ok( false !== strpos( $html, 'id="pk-plot-note"' ), 'scatter note' );
admin_ok( false !== strpos( $html, 'data-pk-type-filter="page"' ), 'page type chip' );
admin_ok( false !== strpos( $html, 'id="pk-phrases"' ), 'phrase list' );
admin_ok( false !== strpos( $html, 'id="pk-kept-notice"' ), 'kept notice setting' );
admin_ok( false !== strpos( $html, 'id="pk-owed-notice"' ), 'owed notice setting' );
ob_start();
render_row(
	array(
		'post_id'  => 1,
		'hash'     => 'abc',
		'title'    => 'Demo',
		'edit'     => 'http://example.com',
		'url'      => 'http://example.com',
		'when'     => time(),
		'status'   => 'open',
		'phrase'   => 'coming soon',
		'sentence' => 'This is coming soon.',
		'type'     => 'post',
		'author'   => 0,
	),
	'open'
);
$row_html = ob_get_clean();
admin_ok( false !== strpos( $row_html, 'data-pk-follow-up' ), 'open row can start a follow-up' );
admin_ok( false !== strpos( $row_html, 'data-pk-plan-go' ), 'open row can schedule a follow-up' );
admin_ok( false !== strpos( $row_html, 'data-pk-plan-on' ), 'open row has a plan day' );
admin_ok( false !== strpos( $row_html, 'data-pk-who-select' ), 'open row can assign an editor' );

$columns = posts_columns( array( 'title' => 'Title' ) );
admin_ok( isset( $columns['promise_keeper'] ), 'posts column registered' );

wp_set_current_user( (int) $maya->ID );
admin_ok( can_view(), 'editor can view' );
admin_ok( ! can_manage(), 'editor cannot edit phrases' );
ob_start();
render_page();
$editor = ob_get_clean();
admin_ok( false !== strpos( $editor, 'id="promise-keeper-app"' ), 'editor page' );
admin_ok( false === strpos( $editor, 'id="pk-phrases"' ), 'editor has no phrase form' );
admin_ok( false === strpos( $editor, 'id="pk-kept-notice"' ), 'editor has no kept notice setting' );
admin_ok( false === strpos( $editor, 'id="pk-owed-notice"' ), 'editor has no owed notice setting' );

wp_set_current_user( (int) $sam->ID );
admin_ok( ! can_view(), 'subscriber is out' );

$uninstall = dirname( __DIR__ ) . '/uninstall.php';
admin_ok( is_readable( $uninstall ), 'uninstall exists' );
$src = (string) file_get_contents( $uninstall ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file.
admin_ok( false !== strpos( $src, 'promise_keeper_index' ), 'uninstall deletes index' );
admin_ok( false !== strpos( $src, '_promise_keeper_follow' ), 'uninstall deletes follow-up meta' );
admin_ok( false !== strpos( $src, '_promise_keeper_fulfil' ), 'uninstall deletes public-keep meta' );
admin_ok( false !== strpos( $src, '_promise_keeper_point' ), 'uninstall deletes pointer meta' );
admin_ok( false !== strpos( $src, '_promise_keeper_retire' ), 'uninstall deletes retire meta' );
admin_ok( false !== strpos( $src, '_promise_keeper_link' ), 'uninstall deletes answer-link meta' );
admin_ok( false !== strpos( $src, '_promise_keeper_board' ), 'uninstall deletes board undo' );
admin_ok( false !== strpos( $src, '_promise_keeper_brief' ), 'uninstall deletes huddle meta' );
admin_ok( false !== strpos( $src, '_promise_keeper_press' ), 'uninstall deletes edition meta' );
admin_ok( false !== strpos( $src, '_promise_keeper_remind' ), 'uninstall deletes reminder meta' );
admin_ok( false !== strpos( $src, 'promise_keeper_settings' ), 'uninstall deletes settings' );

$readme = dirname( __DIR__ ) . '/README.md';
admin_ok( is_readable( $readme ), 'plugin github page exists' );

$blueprint = dirname( __DIR__ ) . '/blueprint.json';
admin_ok( is_readable( $blueprint ), 'playground blueprint exists' );
$blueprint_json = json_decode( (string) file_get_contents( $blueprint ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.
admin_ok( is_array( $blueprint_json ) && isset( $blueprint_json['steps'] ), 'blueprint is json' );
admin_ok( false !== strpos( (string) wp_json_encode( $blueprint_json ), 'seed_playground' ), 'blueprint seeds demo data' );

wp_set_current_user( (int) $jabbar->ID );
if ( $admin_fixture > 0 ) {
	wp_delete_post( (int) $admin_fixture, true );
}
wp_set_current_user( 0 );

$failed = (int) $GLOBALS['promise_keeper_test_failures'];
echo esc_html( $failed ? 'ADMIN PHP FAILED' : 'ADMIN PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
