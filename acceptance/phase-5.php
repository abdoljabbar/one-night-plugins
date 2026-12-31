<?php
require __DIR__ . '/lib.php';

use function OneNight\TeamStatus\{set_status, mark_seen};

global $wpdb;

foreach ( array( 'maya', 'leo' ) as $login ) {
	set_status( ts_user( $login ), 'focus' );
	mark_seen( ts_user( $login ) );
}
$count = "SELECT COUNT(*) FROM $wpdb->usermeta WHERE meta_key LIKE '%team\\_status%'";
ts_same( '4', $wpdb->get_var( $count ), 'only the two planned meta keys are stored' );

define( 'WP_UNINSTALL_PLUGIN', 'team-status/team-status.php' );
require WP_PLUGIN_DIR . '/team-status/uninstall.php';
ts_same( '0', $wpdb->get_var( $count ), 'uninstall removes everything' );
ts_same( '0', $wpdb->get_var( "SELECT COUNT(*) FROM $wpdb->options WHERE option_name LIKE '%team\\_status%'" ), 'no options are left' );

ts_finish();
