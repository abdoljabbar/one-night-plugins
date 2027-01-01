<?php
/**
 * Plugin Name:       Team Status
 * Description:       See who is online in wp-admin and what they are up to.
 * Version:           1.83.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            One Night Plugins
 * License:           GPL-2.0-or-later
 * Text Domain:       team-status
 *
 * @package OneNight\TeamStatus
 */

namespace OneNight\TeamStatus;

defined( 'ABSPATH' ) || exit;

const PLUGIN_FILE     = __FILE__;
const META_CHOICE     = '_team_status_choice';
const META_SEEN       = '_team_status_seen';
const ONLINE_AFTER    = 180;
const HISTORY_MAX     = 8;
const FEED_MAX        = 12;
const CHEER_TTL       = 14400;
const QUEUE_MAX       = 3;
const BLOCK_MAX       = 3;
const HANDOVER_MAX    = 80;
const DRIVE_NOTE_MAX  = 80;
const ROUTINE_MAX     = 3;
const OPTION_HOLIDAYS = 'team_status_holidays';
const HOLIDAY_MAX     = 40;
const OPTION_DUTY     = 'team_status_duty';
const DUTY_MAX        = 20;
const OPTION_ROOMS    = 'team_status_rooms';
const ROOM_MAX        = 8;
const ROOM_NAME_MAX   = 24;
const OPTION_BULLETIN = 'team_status_bulletin';
const BULLETIN_MAX    = 120;

require_once __DIR__ . '/includes/status.php';
require_once __DIR__ . '/includes/presence.php';
require_once __DIR__ . '/includes/rest.php';
require_once __DIR__ . '/includes/admin.php';
