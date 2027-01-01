<?php
/**
 * Plugin Name:       Promise Keeper
 * Description:       Finds forgotten “coming soon” promises in your posts, reminds you how long ago you made them, can hand a promise to an editor, schedule a follow-up on the calendar, can keep a promise in public with a preview and undo, can point a promise at the post that kept it, can retire the promise sentence with a preview and undo, can replace the promise with a link to the answer, can drag promises across an editorial kanban, publishes a public hall of kept titles, can save a private editorial huddle of open titles, can go to press with a private morning edition of titles, and can mark a kept or still-open promise on the front of the post.
 * Version:           4.7.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            One Night Plugins
 * License:           GPL-2.0-or-later
 * Text Domain:       promise-keeper
 *
 * @package OneNight\PromiseKeeper
 */

namespace OneNight\PromiseKeeper;

defined( 'ABSPATH' ) || exit;

const PLUGIN_FILE     = __FILE__;
const VERSION         = '4.7.0';
const REST_NS         = 'promise-keeper/v1';
const OPTION_PHRASES  = 'promise_keeper_phrases';
const OPTION_INDEX    = 'promise_keeper_index';
const OPTION_SETTINGS = 'promise_keeper_settings';
const META_STATE      = '_promise_keeper_state';
const META_FOLLOW     = '_promise_keeper_follow';
const META_REMIND     = '_promise_keeper_remind';
const META_FULFIL     = '_promise_keeper_fulfil';
const META_POINT      = '_promise_keeper_point';
const META_RETIRE     = '_promise_keeper_retire';
const META_LINK       = '_promise_keeper_link';
const META_BOARD      = '_promise_keeper_board';
const META_BRIEF      = '_promise_keeper_brief';
const META_PRESS      = '_promise_keeper_press';
const BOARD_MAX       = 8;
const BRIEF_MAX       = 8;
const BRIEF_POOL      = 12;
const PRESS_POOL      = 12;
const PRESS_COLS      = 3;
const PRESS_KEPT      = 3;
const HALL_SCAN       = 40;
const HALL_LIST       = 24;
const BATCH           = 12;
const FULFIL_MAX      = 200;
const FULFIL_LIST     = 12;
const RETIRE_LIST     = 12;
const POINT_SCAN      = 20;
const POINT_LIST      = 12;
const SNOOZE_SECONDS  = 604800;
const WAKE_DAYS       = 30;
const KEPT_DAYS       = 30;
const PLAN_DAYS       = 30;
const TOPIC_MAX       = 8;
const WAITING_MAX     = 8;
const PLOT_MAX        = 12;
const SPEED_MAX       = 8;
const WHO_MAX         = 8;

require_once __DIR__ . '/includes/phrases.php';
require_once __DIR__ . '/includes/scan.php';
require_once __DIR__ . '/includes/store.php';
require_once __DIR__ . '/includes/rest.php';
require_once __DIR__ . '/includes/admin.php';
require_once __DIR__ . '/includes/editor.php';
require_once __DIR__ . '/includes/hall.php';
require_once __DIR__ . '/includes/brief.php';
require_once __DIR__ . '/includes/press.php';
require_once __DIR__ . '/includes/front.php';
require_once __DIR__ . '/includes/demo.php';

/**
 * Translations next to the plugin when a .mo file exists.
 */
function load_textdomain(): void {
	load_plugin_textdomain( 'promise-keeper', false, dirname( plugin_basename( PLUGIN_FILE ) ) . '/languages' );
}

add_action( 'init', __NAMESPACE__ . '\\load_textdomain' );
add_action( 'init', __NAMESPACE__ . '\\register_hall_rewrite' );
add_filter( 'query_vars', __NAMESPACE__ . '\\hall_query_vars' );
add_filter( 'query_vars', __NAMESPACE__ . '\\brief_query_vars' );
add_filter( 'query_vars', __NAMESPACE__ . '\\press_query_vars' );
add_action( 'template_redirect', __NAMESPACE__ . '\\maybe_render_hall' );
add_action( 'template_redirect', __NAMESPACE__ . '\\maybe_render_brief' );
add_action( 'template_redirect', __NAMESPACE__ . '\\maybe_render_press' );
register_activation_hook( PLUGIN_FILE, __NAMESPACE__ . '\\activate' );
add_action( 'rest_api_init', __NAMESPACE__ . '\\register_routes' );
add_action( 'admin_menu', __NAMESPACE__ . '\\register_menu' );
add_action( 'admin_init', __NAMESPACE__ . '\\handle_settings' );
add_action( 'admin_init', __NAMESPACE__ . '\\handle_csv' );
add_action( 'admin_enqueue_scripts', __NAMESPACE__ . '\\enqueue_admin' );
add_action( 'enqueue_block_editor_assets', __NAMESPACE__ . '\\enqueue_editor' );
add_action( 'add_meta_boxes', __NAMESPACE__ . '\\register_metabox' );
add_action( 'wp_dashboard_setup', __NAMESPACE__ . '\\register_widget' );
add_action( 'admin_notices', __NAMESPACE__ . '\\render_reminder_notice' );
add_action( 'admin_bar_menu', __NAMESPACE__ . '\\admin_bar', 81 );
add_action( 'admin_head', __NAMESPACE__ . '\\admin_bar_css' );
add_action( 'wp_head', __NAMESPACE__ . '\\admin_bar_css' );
add_action( 'save_post', __NAMESPACE__ . '\\scan_saved_post', 20, 3 );
add_action( 'transition_post_status', __NAMESPACE__ . '\\keep_on_follow_publish', 10, 3 );
add_filter( 'manage_post_posts_columns', __NAMESPACE__ . '\\posts_columns' );
add_action( 'manage_post_posts_custom_column', __NAMESPACE__ . '\\posts_column', 10, 2 );
add_filter( 'manage_page_posts_columns', __NAMESPACE__ . '\\posts_columns' );
add_action( 'manage_page_posts_custom_column', __NAMESPACE__ . '\\posts_column', 10, 2 );
add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\\enqueue_front' );
add_filter( 'the_content', __NAMESPACE__ . '\\filter_kept_notice' );
add_filter( 'the_content', __NAMESPACE__ . '\\filter_owed_notice' );
add_filter( 'the_content', __NAMESPACE__ . '\\filter_fulfil_note' );
add_filter( 'the_content', __NAMESPACE__ . '\\filter_point_note' );
