<?php
/**
 * Admin page markup and uninstall file.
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
function admin_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['scroll_meter_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

wipe();

$post_id = wp_insert_post(
	array(
		'post_title'   => 'A Very Long Read',
		'post_status'  => 'publish',
		'post_content' => 'Hello',
	)
);
record( 1500000, (int) $post_id, 0.9 );
record( 1200, (int) $post_id, 1.0 );

$quiet_id = wp_insert_post(
	array(
		'post_title'   => 'Silent Admin Post',
		'post_status'  => 'publish',
		'post_content' => 'Still waiting for a reader.',
	)
);

$jabbar = get_user_by( 'login', 'jabbar' );
$maya   = get_user_by( 'login', 'maya' );
wp_set_current_user( (int) $jabbar->ID );
save_lab( (int) $post_id, true, 'Alpha admin lead.', 'Beta admin lead.' );
record_lab( (int) $post_id, 'a', 2400, 0.4 );
save_next_stop( (int) $post_id, (int) $quiet_id );
save_ride( 'Night Ride', 'Three stops after dark.', array( (int) $post_id, (int) $quiet_id ) );
ob_start();
render_page();
$html = ob_get_clean();

admin_ok( false !== strpos( $html, 'id="scroll-meter-app"' ), 'app shell' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-tabs"' ), 'tab strip' );
admin_ok( false !== strpos( $html, 'data-sm-tab="overview"' ), 'overview tab' );
admin_ok( false !== strpos( $html, 'data-sm-tab="brief"' ), 'brief tab' );
admin_ok( false !== strpos( $html, 'data-sm-pane="time"' ), 'calendars pane' );
admin_ok( false !== strpos( $html, 'data-sm-pane="posts"' ), 'posts pane' );
admin_ok( false !== strpos( $html, 'data-sm-pane="share"' ), 'share pane' );
admin_ok( false !== strpos( $html, 'data-sm-pane="brief"' ), 'brief pane' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-brief"' ), 'brief card' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-desk"' ), 'desk card' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-desk-glance"' ), 'desk glance' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-brief-glance"' ), 'brief glance' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-work"' ), 'work card' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-work-glance"' ), 'work glance' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-work-bar"' ), 'work lost-ping bar' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-load"' ), 'dashboard load line' );
admin_ok( false !== strpos( $html, 'data-sm-load-queries' ), 'dashboard query count' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-brief-mix"' ), 'brief mix' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-brief-story"' ), 'brief story' );
admin_ok( false !== strpos( $html, 'data-sm-brief="' . (string) (int) $post_id . '"' ), 'brief row' );
admin_ok( false !== strpos( $html, 'data-sm-brief-fix=' ), 'brief fix key' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-total"' ), 'total' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-index"' ), 'index' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-spark"' ), 'hero sparkline' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-spark-svg"' ), 'hero sparkline svg' );
$total_at = strpos( $html, 'id="scroll-meter-total"' );
$tabs_at  = strpos( $html, 'id="scroll-meter-tabs"' );
admin_ok( false !== $total_at && false !== $tabs_at && $total_at < $tabs_at, 'hero sits above the tabs' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-chart"' ), 'chart' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-board"' ), 'board' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-heat"' ), 'reading heat' );
admin_ok( false !== strpos( $html, 'data-sm-heat="1"' ), 'board rows open the heat map' );
admin_ok( false !== strpos( $html, 'data-sm-heat-band="25"' ), 'heat glance band' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-depth"' ), 'depth histogram' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-week"' ), 'week comparison' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-hours"' ), 'hour chart' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-dayparts"' ), 'daypart mix' );
admin_ok( false !== strpos( $html, 'data-sm-daypart="night"' ), 'night daypart' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-next"' ), 'next landmark' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-viewports"' ), 'viewport buckets' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-pace"' ), 'pace card' );
admin_ok( false !== strpos( $html, 'data-sm-kind="post"' ), 'post kind row' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-weekdays"' ), 'weekday heatmap' );
admin_ok( false !== strpos( $html, 'data-sm-weekday="0"' ), 'sunday column' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-abandoned"' ), 'abandoned list' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-finishers"' ), 'finisher list' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-authors"' ), 'author board' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-topics"' ), 'topic board' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-topics-note"' ), 'topic note' );
admin_ok( false !== strpos( $html, 'data-sm-topic' ), 'topic buttons' );
admin_ok( false !== strpos( $html, 'data-sm-topics' ), 'board topic ids' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-written"' ), 'written-age board' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-written-note"' ), 'written note' );
admin_ok( false !== strpos( $html, 'data-sm-written="week"' ) || false !== strpos( $html, 'data-sm-written="older"' ), 'board writing age' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-plot"' ), 'scatter card' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-plot-svg"' ), 'scatter svg' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-plot-note"' ), 'scatter note' );
admin_ok( false !== strpos( $html, 'data-sm-plot' ), 'scatter dots' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-lab"' ), 'reading experiments' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-line"' ), 'next-stop board' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-line-note"' ), 'next-stop note' );
admin_ok( false !== strpos( $html, 'data-sm-line="' . (string) (int) $post_id . '"' ), 'next-stop row' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-ride-board"' ), 'night-ride board' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-ride-note"' ), 'night-ride note' );
admin_ok( false !== strpos( $html, 'data-sm-ride="' . (string) (int) $post_id . '"' ), 'night-ride row' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-ride-card"' ), 'night-ride share card' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-ride-svg"' ), 'night-ride map svg' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-sky-card"' ), 'night-sky share card' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-sky-svg"' ), 'night-sky svg' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-sky-note"' ), 'night-sky note' );
admin_ok( false !== strpos( $html, 'data-sm-sky-star="' . (string) (int) $post_id . '"' ), 'night-sky star' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-harbour-card"' ), 'night-harbour share card' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-harbour-svg"' ), 'night-harbour svg' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-harbour-note"' ), 'night-harbour note' );
admin_ok( false !== strpos( $html, 'data-sm-harbour-dock="' . (string) (int) $post_id . '"' ), 'night-harbour dock' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-ferry-board"' ), 'night-ferry board' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-ferry-board-note"' ), 'night-ferry board note' );
admin_ok( false !== strpos( $html, 'data-sm-ferry="' . (string) (int) $post_id . '"' ), 'night-ferry row' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-ferry-card"' ), 'night-ferry share card' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-ferry-svg"' ), 'night-ferry svg' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-ferry-note"' ), 'night-ferry note' );
admin_ok( false !== strpos( $html, 'data-sm-ferry-stop="' . (string) (int) $post_id . '"' ), 'night-ferry berth' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-ride-form"' ), 'night-ride composer' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-ride-name"' ), 'night-ride name field' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-ride-stop-1"' ), 'night-ride first station' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-ticket"' ), 'boarding pass card' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-ticket-svg"' ), 'boarding pass svg' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-lab-note"' ), 'lab note' );
admin_ok( false !== strpos( $html, 'data-sm-lab="' . (string) (int) $post_id . '"' ), 'lab row' );
admin_ok( false === strpos( $html, 'Alpha admin lead.' ), 'lab board does not quote the lead' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-silent"' ), 'silent board' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-silent-note"' ), 'silent note' );
admin_ok( false !== strpos( $html, 'data-sm-silent="' . (string) (int) $quiet_id . '"' ), 'silent row' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-stick"' ), 'stick board' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-stick-note"' ), 'stick note' );
admin_ok( false !== strpos( $html, 'data-sm-stick="' . (string) (int) $post_id . '"' ), 'stick row' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-dense"' ), 'density board' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-dense-note"' ), 'density note' );
admin_ok( false !== strpos( $html, 'data-sm-dense="' . (string) (int) $post_id . '"' ), 'density row' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-funnel"' ), 'funnel card' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-funnel-note"' ), 'funnel note' );
admin_ok( false !== strpos( $html, 'data-sm-funnel="100"' ), 'funnel ending rung' );
admin_ok( false !== strpos( $html, 'data-sm-depths' ), 'board funnel depths' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-skips"' ), 'skip counts' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-forecast"' ), 'pace forecast' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-quiet"' ), 'quiet days' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-cal"' ), 'thirty-day calendar' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-cal-note"' ), 'calendar note' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-year"' ), 'year strip' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-year-note"' ), 'year note' );
admin_ok( false !== strpos( $html, 'data-sm-year-month' ), 'year bars' );
admin_ok( false !== strpos( $html, 'data-sm-cal-day' ), 'calendar cells' );
admin_ok( false !== strpos( $html, 'data-sm-quiet-days' ), 'quiet days count' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-next-badge"' ), 'next badge' );
admin_ok( false !== strpos( $html, 'class="sm-pace-strip"' ), 'pace strip' );
admin_ok( false !== strpos( $html, 'class="sm-night-desk"' ), 'night desk' );
admin_ok( false !== strpos( $html, 'class="sm-rewrite-strip"' ), 'rewrite strip' );
admin_ok( false !== strpos( $html, 'class="sm-rewrite-desk"' ), 'rewrite desk' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-lengths"' ), 'length buckets' );
admin_ok( false !== strpos( $html, 'data-sm-length="short"' ), 'short length row' );
admin_ok( false !== strpos( $html, 'data-sm-skip="dnt"' ), 'dnt skip row' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-csv"' ), 'csv export' );
admin_ok( false !== strpos( $html, 'data-sm-depth="100"' ), 'ending checkpoint' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-toast"' ), 'toast setting for admin' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-reading"' ), 'progress setting for admin' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-tall"' ), 'article height setting for admin' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-badge"' ), 'mileage setting for admin' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-share"' ), 'share card' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-journey"' ), 'journey card' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-journey-svg"' ), 'journey svg' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-share-svg"' ), 'share svg' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-share-svg-dl"' ), 'share svg download' );
admin_ok( false !== strpos( $html, 'id="scroll-meter-share-png"' ), 'share png download' );
admin_ok( false !== strpos( $html, 'Eiffel' ), 'Eiffel comparison' );
admin_ok( false !== strpos( $html, 'Milad' ), 'Milad comparison' );
admin_ok( false !== strpos( $html, 'A Very Long Read' ), 'leaderboard title' );
admin_ok( (bool) preg_match( '/data-sm-badge="eiffel"[^>]*data-sm-on="1"/', $html ), 'eiffel badge earned' );

ob_start();
render_widget();
$widget = ob_get_clean();
admin_ok( false !== strpos( $widget, 'id="scroll-meter-widget"' ), 'dashboard widget' );
admin_ok( false !== strpos( $widget, 'data-sm-widget-depth' ), 'widget ending rate' );
admin_ok( false !== strpos( $widget, 'id="scroll-meter-widget-desk"' ), 'widget heading desk' );
admin_ok( false !== strpos( $widget, 'id="scroll-meter-widget-work"' ), 'widget work queue' );

$columns = posts_columns( array( 'title' => 'Title' ) );
admin_ok( isset( $columns['scroll_meter'] ), 'posts column registered' );
ob_start();
posts_column( 'scroll_meter', (int) $post_id );
$col = ob_get_clean();
admin_ok( false !== strpos( $col, 'data-sm-col' ), 'column markup' );
admin_ok( false !== strpos( $col, 'finished' ), 'column finish rate' );

$post = get_post( $post_id );
ob_start();
render_metabox( $post );
$box = ob_get_clean();
admin_ok( false !== strpos( $box, 'id="scroll-meter-metabox-body"' ), 'metabox body' );
admin_ok( false !== strpos( $box, 'The ending' ), 'metabox ending label' );
admin_ok( false !== strpos( $box, 'id="scroll-meter-pause"' ), 'metabox pause' );
admin_ok( false !== strpos( $box, 'id="scroll-meter-lab-on"' ), 'metabox lab switch' );
admin_ok( false !== strpos( $box, 'id="scroll-meter-lab-a"' ), 'metabox version A' );
admin_ok( false !== strpos( $box, 'id="scroll-meter-lab-b"' ), 'metabox version B' );
admin_ok( false !== strpos( $box, 'id="scroll-meter-note-25"' ), 'metabox quarter note' );
admin_ok( false !== strpos( $box, 'id="scroll-meter-note-100"' ), 'metabox ending note' );
admin_ok( false !== strpos( $box, 'id="scroll-meter-drop"' ), 'metabox drop atlas' );
admin_ok( false !== strpos( $box, 'id="scroll-meter-brief-box"' ), 'metabox briefing' );
admin_ok( false !== strpos( $box, 'id="scroll-meter-brief-fix"' ), 'metabox rewrite line' );
admin_ok( false !== strpos( $box, 'id="scroll-meter-desk-box"' ), 'metabox heading desk' );
admin_ok( false !== strpos( $box, 'id="scroll-meter-desk-fix"' ), 'metabox heading line' );
admin_ok( false !== strpos( $box, 'id="scroll-meter-desk-map"' ), 'metabox heading map' );
admin_ok( false !== strpos( $box, 'id="scroll-meter-work-box"' ), 'metabox work queue' );
admin_ok( false !== strpos( $box, 'id="scroll-meter-work-fix"' ), 'metabox work line' );
admin_ok( false !== strpos( $box, 'id="scroll-meter-work-bar"' ), 'metabox work bar' );
admin_ok( false !== strpos( $box, 'id="scroll-meter-next-post"' ), 'metabox next stop' );
admin_ok( false !== strpos( $box, 'id="scroll-meter-lantern-meta"' ), 'metabox names the night sky' );
admin_ok( false !== strpos( $box, 'id="scroll-meter-ride-meta"' ), 'metabox names the ride station' );
admin_ok( false !== strpos( $box, 'id="scroll-meter-harbour-meta"' ), 'metabox names the harbour' );
admin_ok( false !== strpos( $box, 'id="scroll-meter-ferry-meta"' ), 'metabox names the ferry' );
admin_ok( false !== strpos( $box, 'data-sm-drop-band="100"' ), 'metabox drop ending band' );
admin_ok( false !== strpos( $html, 'data-sm-skip="pause"' ), 'pause skip row' );

wp_set_current_user( (int) $maya->ID );
ob_start();
render_page();
$editor = ob_get_clean();
admin_ok( false !== strpos( $editor, 'id="scroll-meter-app"' ), 'editor can view the page' );
admin_ok( false === strpos( $editor, 'id="scroll-meter-toast"' ), 'editor has no toast setting' );
admin_ok( false === strpos( $editor, 'id="scroll-meter-reading"' ), 'editor has no progress setting' );
admin_ok( false === strpos( $editor, 'id="scroll-meter-tall"' ), 'editor has no article height setting' );
admin_ok( false === strpos( $editor, 'id="scroll-meter-badge"' ), 'editor has no mileage setting' );
admin_ok( false !== strpos( $editor, 'id="scroll-meter-ride-board"' ), 'editor can view the ride board' );
admin_ok( false !== strpos( $editor, 'id="scroll-meter-sky-card"' ), 'editor can view the night sky' );
admin_ok( false !== strpos( $editor, 'id="scroll-meter-harbour-card"' ), 'editor can view the harbour' );
admin_ok( false !== strpos( $editor, 'id="scroll-meter-ferry-card"' ), 'editor can view the ferry' );
admin_ok( false !== strpos( $editor, 'id="scroll-meter-ferry-board"' ), 'editor can view the ferry board' );
admin_ok( false !== strpos( $editor, 'id="scroll-meter-desk"' ), 'editor can view the heading desk' );
admin_ok( false !== strpos( $editor, 'id="scroll-meter-work"' ), 'editor can view the work queue' );
admin_ok( false === strpos( $editor, 'id="scroll-meter-ride-name"' ), 'editor has no ride composer' );

$uninstall = dirname( __DIR__ ) . '/uninstall.php';
admin_ok( is_readable( $uninstall ), 'uninstall.php exists' );
$uninstall_src = (string) file_get_contents( $uninstall ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.
admin_ok( false !== strpos( $uninstall_src, 'scroll_meter_state' ), 'uninstall deletes state' );
admin_ok( false !== strpos( $uninstall_src, '_scroll_meter_px' ), 'uninstall deletes post meta' );
admin_ok( false !== strpos( $uninstall_src, '_scroll_meter_depth' ), 'uninstall deletes depth meta' );
admin_ok( false !== strpos( $uninstall_src, '_scroll_meter_off' ), 'uninstall deletes pause meta' );
admin_ok( false !== strpos( $uninstall_src, '_scroll_meter_lab' ), 'uninstall deletes lab meta' );
admin_ok( false !== strpos( $uninstall_src, '_scroll_meter_notes' ), 'uninstall deletes mile-note meta' );
admin_ok( false !== strpos( $uninstall_src, '_scroll_meter_next' ), 'uninstall deletes next-stop meta' );
admin_ok( false !== strpos( $uninstall_src, 'scroll_meter_ride' ), 'uninstall deletes the ride' );

$readme = dirname( __DIR__ ) . '/README.md';
admin_ok( is_readable( $readme ), 'plugin github page exists' );

$blueprint = dirname( __DIR__ ) . '/blueprint.json';
admin_ok( is_readable( $blueprint ), 'playground blueprint exists' );
$blueprint_json = json_decode( (string) file_get_contents( $blueprint ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.
admin_ok( is_array( $blueprint_json ) && isset( $blueprint_json['steps'] ), 'blueprint is json' );
admin_ok( false !== strpos( (string) wp_json_encode( $blueprint_json ), 'seed_playground' ), 'blueprint seeds demo data' );

wp_delete_post( (int) $post_id, true );
wp_delete_post( (int) $quiet_id, true );
wipe();
wp_set_current_user( 0 );

$failed = (int) $GLOBALS['scroll_meter_test_failures'];
echo esc_html( $failed ? 'ADMIN PHP FAILED' : 'ADMIN PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
