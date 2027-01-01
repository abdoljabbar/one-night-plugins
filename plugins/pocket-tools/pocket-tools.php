<?php
/**
 * Plugin Name:       Pocket Tools
 * Description:       A small toolbox in wp-admin: compress, batch compress, WebP, copy as JPEG, grayscale copy, crop and resize, rotate and flip, metadata strip, duplicate finder, a visual twin studio, unused media cleanup, missing-file finder, where-used lookup, heaviest files, colour sampler, generated sizes inspector, rebuild intermediates, JPEG quality ladder, alt text, a content-link and SEO auditor, a heading outline desk, an internal stitch desk, QR, charts, sideload, paste an image, replace a library file, a multi-step image recipe with preview and undo, pin an image to a post, place an image in a post, swap the picture in a post, site pulse, a site pantry for leftover transients, line diff, revision compare, timestamps, URLs, permalinks, KSES, email, a command palette, and a few text utilities.
 * Version:           4.8.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            One Night Plugins
 * License:           GPL-2.0-or-later
 * Text Domain:       pocket-tools
 *
 * @package OneNight\PocketTools
 */

namespace OneNight\PocketTools;

defined( 'ABSPATH' ) || exit;

const PLUGIN_FILE  = __FILE__;
const VERSION      = '4.8.0';
const REST_NS      = 'pocket-tools/v1';
const SIDELOAD_MAX = 2097152;
const BATCH_MAX    = 8;
const DUP_SCAN     = 40;
const DUP_GROUPS   = 8;
const TWIN_MAX     = 8;
const AUDIT_SCAN   = 40;
const AUDIT_LIST   = 12;
const OUTLINE_SCAN = 40;
const OUTLINE_LIST = 12;
const STITCH_SCAN  = 40;
const STITCH_LIST  = 12;
const PANTRY_LIST  = 16;
const PANTRY_MAX   = 8;
const PANTRY_BYTES = 65536;
const UNUSED_SCAN  = 40;
const UNUSED_MAX   = 8;
const MISSING_SCAN = 40;
const MISSING_MAX  = 8;
const WHERE_SCAN   = 40;
const WHERE_MAX    = 8;
const WHERE_HITS   = 8;
const WEIGHT_SCAN  = 40;
const WEIGHT_MAX   = 8;
const WEIGHT_WIDE  = 1920;
const SWATCH_SCAN  = 40;
const SWATCH_LIST  = 16;
const SWATCH_CHIPS = 5;
const SWATCH_GRID  = 24;
const SWATCH_STEP  = 32;
const SIZE_SCAN    = 40;
const SIZE_LIST    = 16;
const SIZE_ROWS    = 12;
const CROP_MAX     = 4096;
const REV_SCAN     = 20;
const REV_LIST     = 12;
const REV_MAX      = 12;
const RECIPE_MAX   = 4;
const PIN_SCAN     = 20;
const PIN_LIST     = 12;
const META_FAVS    = 'pocket_tools_favs';
const META_RECIPE  = '_pocket_tools_recipe';
const META_PIN     = '_pocket_tools_pin';
const META_PLACE   = '_pocket_tools_place';
const META_SWAP    = '_pocket_tools_swap';
const META_TWINS   = 'pocket_tools_twins';
const META_AUDIT   = '_pocket_tools_audit';
const META_OUTLINE = '_pocket_tools_outline';
const META_STITCH  = '_pocket_tools_stitch';
const META_PANTRY  = 'pocket_tools_pantry';

require_once __DIR__ . '/includes/ssrf.php';
require_once __DIR__ . '/includes/qr.php';
require_once __DIR__ . '/includes/media.php';
require_once __DIR__ . '/includes/audit.php';
require_once __DIR__ . '/includes/outline.php';
require_once __DIR__ . '/includes/stitch.php';
require_once __DIR__ . '/includes/cron.php';
require_once __DIR__ . '/includes/pulse.php';
require_once __DIR__ . '/includes/pantry.php';
require_once __DIR__ . '/includes/diff.php';
require_once __DIR__ . '/includes/clock.php';
require_once __DIR__ . '/includes/url.php';
require_once __DIR__ . '/includes/rewrite.php';
require_once __DIR__ . '/includes/kses.php';
require_once __DIR__ . '/includes/email.php';
require_once __DIR__ . '/includes/rest.php';
require_once __DIR__ . '/includes/tools.php';
require_once __DIR__ . '/includes/demo.php';
require_once __DIR__ . '/includes/admin.php';

/**
 * Translations next to the plugin when a .mo file exists.
 */
function load_textdomain(): void {
	load_plugin_textdomain( 'pocket-tools', false, dirname( plugin_basename( PLUGIN_FILE ) ) . '/languages' );
}

add_action( 'init', __NAMESPACE__ . '\\load_textdomain' );
add_action( 'rest_api_init', __NAMESPACE__ . '\\register_routes' );
add_action( 'admin_menu', __NAMESPACE__ . '\\register_menu' );
add_action( 'admin_enqueue_scripts', __NAMESPACE__ . '\\enqueue_admin' );
