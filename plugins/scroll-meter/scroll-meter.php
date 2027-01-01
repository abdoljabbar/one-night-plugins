<?php
/**
 * Plugin Name:       Scroll Meter
 * Description:       Measures how far visitors scroll, in real meters, then names how many stored pings fade and which heading to rewrite. One page map for the reader, not a stack of travel widgets.
 * Version:           5.0.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            One Night Plugins
 * License:           GPL-2.0-or-later
 * Text Domain:       scroll-meter
 *
 * @package OneNight\ScrollMeter
 */

namespace OneNight\ScrollMeter;

defined( 'ABSPATH' ) || exit;

const PLUGIN_FILE     = __FILE__;
const VERSION         = '5.0.0';
const DESK_HEAD       = 48;
const DESK_SCAN       = 40;
const DESK_MAX        = 8;
const DESK_KEEP       = 12;
const WORK_MAX        = 8;
const FERRY_WPM       = 200;
const OPTION_STATE    = 'scroll_meter_state';
const OPTION_SETTINGS = 'scroll_meter_settings';
const OPTION_RIDE     = 'scroll_meter_ride';
const META_PX         = '_scroll_meter_px';
const META_HITS       = '_scroll_meter_hits';
const META_DEPTH      = '_scroll_meter_depth';
const META_OFF        = '_scroll_meter_off';
const META_LAB        = '_scroll_meter_lab';
const META_NOTES      = '_scroll_meter_notes';
const META_NEXT       = '_scroll_meter_next';
const REST_NAMESPACE  = 'scroll-meter/v1';
const NONCE_ACTION    = 'scroll_meter_beacon';
const PX_PER_REQUEST  = 50000;
const DAILY_PX_CAP    = 2000000;
const RATE_GAP        = 2;
const DAILY_KEEP      = 30;
const MONTH_KEEP      = 24;
const BOARD_SIZE      = 10;
const TOPIC_SCAN      = 40;
const TOPIC_MAX       = 8;
const WRITTEN_SCAN    = 40;
const PLOT_SCAN       = 40;
const PLOT_MAX        = 12;
const SILENT_SCAN     = 40;
const SILENT_MAX      = 8;
const FUNNEL_SCAN     = 40;
const STICK_SCAN      = 40;
const STICK_MAX       = 8;
const DENSE_SCAN      = 40;
const DENSE_MAX       = 8;
const BRIEF_SCAN      = 40;
const BRIEF_MAX       = 8;
const BRIEF_KEEP      = 12;
const HEAD_MAX        = 8;
const LAB_TEXT        = 400;
const LAB_SCAN        = 20;
const LAB_BOARD       = 8;
const NOTE_TEXT       = 120;
const NEXT_PICK       = 40;
const LINE_SCAN       = 40;
const LINE_MAX        = 8;
const TICKET_TEXT     = 80;
const RIDE_NAME       = 48;
const RIDE_PITCH      = 120;
const RIDE_MAX        = 8;
const LANTERN_MAX     = 24;

require_once __DIR__ . '/includes/units.php';
require_once __DIR__ . '/includes/store.php';
require_once __DIR__ . '/includes/demo.php';
require_once __DIR__ . '/includes/rest.php';
require_once __DIR__ . '/includes/front.php';
require_once __DIR__ . '/includes/admin.php';

/**
 * Translations next to the plugin, when someone ships a .mo file.
 */
function load_textdomain(): void {
	load_plugin_textdomain( 'scroll-meter', false, dirname( plugin_basename( PLUGIN_FILE ) ) . '/languages' );
}

add_action( 'init', __NAMESPACE__ . '\\load_textdomain' );
add_action( 'rest_api_init', __NAMESPACE__ . '\\register_routes' );
add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\\enqueue_front' );
add_filter( 'the_content', __NAMESPACE__ . '\\filter_lab_note', 8 );
add_filter( 'the_content', __NAMESPACE__ . '\\filter_mileage_note' );
add_action( 'admin_menu', __NAMESPACE__ . '\\register_menu' );
add_action( 'admin_init', __NAMESPACE__ . '\\handle_settings' );
add_action( 'admin_init', __NAMESPACE__ . '\\handle_ride' );
add_action( 'admin_init', __NAMESPACE__ . '\\handle_csv' );
add_action( 'admin_enqueue_scripts', __NAMESPACE__ . '\\enqueue_admin' );
add_action( 'admin_bar_menu', __NAMESPACE__ . '\\admin_bar', 80 );
add_action( 'admin_head', __NAMESPACE__ . '\\admin_bar_css' );
add_action( 'wp_head', __NAMESPACE__ . '\\admin_bar_css' );
add_action( 'wp_dashboard_setup', __NAMESPACE__ . '\\register_widget' );
add_filter( 'manage_post_posts_columns', __NAMESPACE__ . '\\posts_columns' );
add_action( 'manage_post_posts_custom_column', __NAMESPACE__ . '\\posts_column', 10, 2 );
add_filter( 'manage_page_posts_columns', __NAMESPACE__ . '\\posts_columns' );
add_action( 'manage_page_posts_custom_column', __NAMESPACE__ . '\\posts_column', 10, 2 );
add_filter( 'manage_edit-post_sortable_columns', __NAMESPACE__ . '\\posts_sortable' );
add_filter( 'manage_edit-page_sortable_columns', __NAMESPACE__ . '\\posts_sortable' );
add_action( 'pre_get_posts', __NAMESPACE__ . '\\posts_orderby' );
add_action( 'add_meta_boxes', __NAMESPACE__ . '\\register_metabox' );
add_action( 'save_post', __NAMESPACE__ . '\\save_post_pause', 10, 3 );
