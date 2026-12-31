<?php
require __DIR__ . '/lib.php';

use function OneNight\TeamStatus\{is_online, set_status, team, mark_seen};

$jabbar = ts_user( 'jabbar' );
$maya   = ts_user( 'maya' );
$leo    = ts_user( 'leo' );
$sam    = ts_user( 'sam' );

ts_same( false, is_online( $maya ), 'never seen is offline' );
mark_seen( $maya );
ts_same( true, is_online( $maya ), 'just seen is online' );
update_user_meta( $maya, '_team_status_seen', time() - 170 );
ts_same( true, is_online( $maya ), '170 seconds ago is online' );
update_user_meta( $maya, '_team_status_seen', time() - 185 );
ts_same( false, is_online( $maya ), '185 seconds ago is offline' );

mark_seen( $maya );
set_status( $maya, 'focus', 'Deep work' );
set_status( $leo, 'brb', 'Hidden while offline' );
$team = team();
ts_same( array( $maya, $jabbar, $leo ), array_column( $team, 'id' ), 'online first, then by name, without subscribers' );
ts_same( array( 'id' => $maya, 'name' => 'Maya', 'online' => true, 'emoji' => '🔥', 'label' => 'Do not disturb', 'note' => 'Deep work' ), $team[0], 'online row' );
ts_same( array( 'id' => $leo, 'name' => 'Leo', 'online' => false, 'emoji' => '😴', 'label' => 'Offline', 'note' => '' ), $team[2], 'offline row' );

wp_set_current_user( $leo );
$answer = apply_filters( 'heartbeat_received', array(), array( 'team_status' => 1 ), 'dashboard' );
ts_same( true, is_online( $leo ), 'Heartbeat marks the sender online' );
ts_same( team(), $answer['team_status']['team'] ?? null, 'Heartbeat answers with the team' );
ts_same( array( 'x' => 1 ), apply_filters( 'heartbeat_received', array( 'x' => 1 ), array(), 'dashboard' ), 'other Heartbeats are untouched' );

wp_set_current_user( $sam );
ts_same( array(), apply_filters( 'heartbeat_received', array(), array( 'team_status' => 1 ), 'dashboard' ), 'subscribers get nothing' );
ts_same( false, is_online( $sam ), 'subscribers are not tracked' );

do_action( 'wp_logout', $leo );
ts_same( false, is_online( $leo ), 'logging out is offline at once' );

ts_finish();
