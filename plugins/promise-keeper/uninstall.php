<?php
/**
 * Remove phrase list, index, and per-post actions.
 *
 * @package OneNight\PromiseKeeper
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'promise_keeper_phrases' );
delete_option( 'promise_keeper_index' );
delete_option( 'promise_keeper_settings' );
delete_metadata( 'post', 0, '_promise_keeper_state', '', true );
delete_metadata( 'post', 0, '_promise_keeper_follow', '', true );
delete_metadata( 'post', 0, '_promise_keeper_fulfil', '', true );
delete_metadata( 'post', 0, '_promise_keeper_point', '', true );
delete_metadata( 'post', 0, '_promise_keeper_retire', '', true );
delete_metadata( 'post', 0, '_promise_keeper_link', '', true );
delete_metadata( 'user', 0, '_promise_keeper_remind', '', true );
delete_metadata( 'user', 0, '_promise_keeper_board', '', true );
delete_metadata( 'user', 0, '_promise_keeper_brief', '', true );
delete_metadata( 'user', 0, '_promise_keeper_press', '', true );
