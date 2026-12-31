<?php
/**
 * Remove every stored status when the plugin is deleted.
 *
 * @package OneNight\TeamStatus
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );
