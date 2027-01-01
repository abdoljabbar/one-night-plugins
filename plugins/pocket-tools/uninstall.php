<?php
/**
 * Drop per-user favorites. Media the user saved stays.
 *
 * @package OneNight\PocketTools
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_metadata( 'user', 0, 'pocket_tools_favs', '', true );
delete_metadata( 'user', 0, 'pocket_tools_twins', '', true );
delete_metadata( 'post', 0, '_pocket_tools_pin', '', true );
delete_metadata( 'post', 0, '_pocket_tools_place', '', true );
delete_metadata( 'post', 0, '_pocket_tools_swap', '', true );
delete_metadata( 'post', 0, '_pocket_tools_audit', '', true );
delete_metadata( 'post', 0, '_pocket_tools_outline', '', true );
delete_metadata( 'post', 0, '_pocket_tools_stitch', '', true );
delete_metadata( 'user', 0, 'pocket_tools_pantry', '', true );
