<?php
/**
 * Batch scan, actions, and the index.
 *
 * @package OneNight\PromiseKeeper
 */

namespace OneNight\PromiseKeeper;

defined( 'ABSPATH' ) || exit;

$GLOBALS['promise_keeper_test_failures'] = 0;

/**
 * @param bool   $ok  Condition.
 * @param string $msg Label.
 */
function store_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['promise_keeper_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

wipe();
$jabbar = get_user_by( 'login', 'jabbar' );
wp_set_current_user( (int) $jabbar->ID );

$id = wp_insert_post(
	array(
		'post_title'    => 'The sequel',
		'post_status'   => 'publish',
		'post_content'  => 'Part 2 is on the way, we swear.',
		'post_date'     => '2019-06-01 12:00:00',
		'post_date_gmt' => '2019-06-01 12:00:00',
	)
);
store_ok( $id > 0, 'published a promise' );

store_ok( 'ancient' === age_bucket( strtotime( '2019-06-01 UTC' ) ), '2019 is ancient' );
store_ok( 'fresh' === age_bucket( time() ), 'now is fresh' );

$fresh_id = wp_insert_post(
	array(
		'post_title'   => 'Just posted coming soon',
		'post_status'  => 'publish',
		'post_content' => 'This is coming soon.',
	)
);
store_ok( $fresh_id > 0, 'published a fresh promise' );
store_ok( open_count_for_post( (int) $fresh_id ) >= 1, 'save_post indexes a new post' );

$after = 0;
$found = 0;
do {
	$batch = scan_batch( $after );
	$after = (int) $batch['after'];
	$found += (int) $batch['found'];
} while ( empty( $batch['done'] ) );
store_ok( $found >= 1, 'scan found a promise' );

/**
 * @param list<array<string, mixed>> $rows Index.
 * @param int                        $post_id Post.
 * @return list<array<string, mixed>>
 */
function pk_mine( array $rows, int $post_id ): array {
	$mine = array();
	foreach ( $rows as $row ) {
		if ( (int) $row['post_id'] === $post_id ) {
			$mine[] = $row;
		}
	}
	return $mine;
}

$mine = pk_mine( open_promises(), (int) $id );
store_ok( count( $mine ) >= 1, 'open list' );
$hash = $mine[0]['hash'];
$post = (int) $id;

$kept = apply_action( $post, $hash, 'kept' );
store_ok( ! is_wp_error( $kept ) && 'kept' === $kept['status'], 'mark kept' );
store_ok( 0 === count( pk_mine( open_promises(), $post ) ), 'kept leaves the open list' );

apply_action( $post, $hash, 'snooze' );
store_ok( 0 === count( pk_mine( open_promises(), $post ) ), 'snoozed stays hidden' );

$state = post_state( $post );
$state[ $hash ]['snooze'] = time() - 10;
$state[ $hash ]['status'] = 'snoozed';
save_post_state( $post, $state );
$index = index_rows();
foreach ( $index as $i => $row ) {
	if ( (string) $row['hash'] === $hash ) {
		$index[ $i ]['status'] = 'snoozed';
		$index[ $i ]['snooze'] = time() - 10;
	}
}
update_option( OPTION_INDEX, $index, false );
store_ok( count( open_promises() ) >= 1, 'expired snooze returns' );

wp_set_current_user( 0 );
$guest = apply_action( $post, $hash, 'dismiss' );
store_ok( is_wp_error( $guest ), 'guest cannot act' );

wp_delete_post( (int) $id, true );
wp_delete_post( (int) $fresh_id, true );
wipe();

$failed = (int) $GLOBALS['promise_keeper_test_failures'];
echo esc_html( $failed ? 'STORE PHP FAILED' : 'STORE PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
