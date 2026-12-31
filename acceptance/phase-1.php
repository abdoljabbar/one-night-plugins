<?php
require __DIR__ . '/lib.php';

use function OneNight\TeamStatus\{get_status, set_status, statuses};

$maya = ts_user( 'maya' );

ts_same( array( 'around', 'brb', 'focus', 'call', 'shipping', 'lunch' ), array_keys( statuses() ), 'status keys and order' );
ts_same( '🔥', statuses()['focus']['emoji'], 'focus emoji' );
ts_same( 'Do not disturb', statuses()['focus']['label'], 'focus label' );

$default = array( 'key' => 'around', 'emoji' => '🟢', 'label' => 'Around', 'note' => '', 'expires' => 0 );
ts_same( $default, get_status( $maya ), 'default status' );

ts_same( true, set_status( $maya, 'focus', 'Deep work' ), 'saving returns true' );
ts_same( true, set_status( $maya, 'focus', 'Deep work' ), 'saving the same status again returns true' );
ts_same( array( 'key' => 'focus', 'emoji' => '🔥', 'label' => 'Do not disturb', 'note' => 'Deep work', 'expires' => 0 ), get_status( $maya ), 'saved status' );

$error = set_status( $maya, 'nope' );
ts_same( 'team_status_bad_status', is_wp_error( $error ) ? $error->get_error_code() : $error, 'unknown status' );
ts_same( array( 'status' => 400 ), is_wp_error( $error ) ? $error->get_error_data() : null, 'unknown status is a 400' );
$error = set_status( $maya, 'brb', '', 7 );
ts_same( 'team_status_bad_minutes', is_wp_error( $error ) ? $error->get_error_code() : $error, 'unknown duration' );
ts_same( 'focus', get_status( $maya )['key'], 'a rejected save changes nothing' );

set_status( $maya, 'brb', "<b>Tea</b>\nand cake" );
ts_same( 'Tea and cake', get_status( $maya )['note'], 'note is plain text on one line' );
set_status( $maya, 'brb', str_repeat( 'س', 80 ) );
ts_same( str_repeat( 'س', 60 ), get_status( $maya )['note'], 'note is cut to 60 characters' );
set_status( $maya, 'brb', 'It\'s "fine"' );
ts_same( 'It\'s "fine"', get_status( $maya )['note'], 'quotes survive' );

set_status( $maya, 'lunch', 'Pizza', 30 );
ts_same( true, abs( get_status( $maya )['expires'] - time() - 1800 ) <= 2, 'expires in 30 minutes' );
update_user_meta( $maya, '_team_status_choice', array( 'key' => 'lunch', 'note' => 'Pizza', 'expires' => time() - 1 ) );
ts_same( $default, get_status( $maya ), 'expired status' );
update_user_meta( $maya, '_team_status_choice', 'garbage' );
ts_same( $default, get_status( $maya ), 'damaged status' );

ts_finish();
