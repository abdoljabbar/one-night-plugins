<?php
/**
 * Drop per-user favorites. Media the user saved stays.
 *
 * @package OneNight\PocketTools
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_metadata( 'user', 0, 'pocket_tools_favs', '', true );
