<?php
/**
 * Remove totals, settings, and per-post distances when the plugin is deleted.
 *
 * @package OneNight\ScrollMeter
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'scroll_meter_state' );
delete_option( 'scroll_meter_settings' );
delete_option( 'scroll_meter_ride' );
delete_metadata( 'post', 0, '_scroll_meter_px', '', true );
delete_metadata( 'post', 0, '_scroll_meter_hits', '', true );
delete_metadata( 'post', 0, '_scroll_meter_depth', '', true );
delete_metadata( 'post', 0, '_scroll_meter_off', '', true );
delete_metadata( 'post', 0, '_scroll_meter_lab', '', true );
delete_metadata( 'post', 0, '_scroll_meter_notes', '', true );
delete_metadata( 'post', 0, '_scroll_meter_next', '', true );
