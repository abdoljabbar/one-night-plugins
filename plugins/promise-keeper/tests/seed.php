<?php
/**
 * A couple of overdue promises so the report is not empty.
 *
 * @package OneNight\PromiseKeeper
 */

namespace OneNight\PromiseKeeper;

defined( 'ABSPATH' ) || exit;

$old = get_option( 'promise_keeper_seed', array() );
if ( is_array( $old ) ) {
	foreach ( $old as $pid ) {
		wp_delete_post( (int) $pid, true );
	}
}
foreach ( array( 'The great sequel', 'Follow-up: The great sequel', 'Follow-up: Hot take coming soon', 'قسمت بعد', 'The sequel', 'Hot take coming soon', 'We shipped it', 'Stay tuned page', 'Snoozed next week', 'Promise Keeper Fulfil Note', 'Promise Keeper Point Source', 'Promise Keeper Point Answer', 'Promise Keeper Retire Note', 'Promise Keeper Link Source', 'Promise Keeper Link Answer', 'Promise Keeper Board Source' ) as $title ) {
	$found = get_posts(
		array(
			'post_type'   => array( 'post', 'page' ),
			'post_status' => 'any',
			'title'       => $title,
			'numberposts' => 50,
		)
	);
	foreach ( $found as $post ) {
		wp_delete_post( (int) $post->ID, true );
	}
}
wipe();

$jabbar = get_user_by( 'login', 'jabbar' );
if ( $jabbar instanceof \WP_User ) {
	wp_set_current_user( (int) $jabbar->ID );
}
foreach ( array( 'jabbar', 'maya', 'leo' ) as $login ) {
	$user = get_user_by( 'login', $login );
	if ( $user instanceof \WP_User ) {
		delete_user_meta( (int) $user->ID, META_REMIND );
		delete_user_meta( (int) $user->ID, META_BOARD );
		delete_user_meta( (int) $user->ID, META_BRIEF );
		delete_user_meta( (int) $user->ID, META_PRESS );
	}
}

$en = wp_insert_post(
	array(
		'post_title'    => 'The great sequel',
		'post_status'   => 'publish',
		'post_content'  => 'Part 2 is on the way. We mean it this time. Stay tuned.',
		'post_name'     => 'the-great-sequel',
		'post_date'     => '2019-03-12 09:00:00',
		'post_date_gmt' => '2019-03-12 09:00:00',
	)
);
$old_trail = get_term_by( 'slug', 'promise-keeper-trail', 'category' );
if ( $old_trail instanceof \WP_Term ) {
	wp_delete_term( (int) $old_trail->term_id, 'category' );
}
$trail    = wp_insert_term(
	'Promise Keeper Trail',
	'category',
	array(
		'slug' => 'promise-keeper-trail',
	)
);
$trail_id = is_array( $trail ) ? (int) $trail['term_id'] : 0;
if ( $trail_id > 0 && $en > 0 ) {
	wp_set_object_terms( (int) $en, array( $trail_id ), 'category' );
}
$fa = wp_insert_post(
	array(
		'post_title'    => 'قسمت بعد',
		'post_status'   => 'publish',
		'post_content'  => 'ادامهٔ این مطلب به‌زودی می‌آید. منتظر باشید.',
		'post_name'     => 'persian-sequel',
		'post_date'     => '2021-01-01 09:00:00',
		'post_date_gmt' => '2021-01-01 09:00:00',
	)
);
$maya = get_user_by( 'login', 'maya' );
$now  = wp_insert_post(
	array(
		'post_title'   => 'Hot take coming soon',
		'post_status'  => 'publish',
		'post_content' => 'A hot take is coming soon, we swear.',
		'post_name'    => 'hot-take-coming-soon',
		'post_author'  => $maya instanceof \WP_User ? (int) $maya->ID : 0,
	)
);

$shipped = wp_insert_post(
	array(
		'post_title'   => 'We shipped it',
		'post_status'  => 'publish',
		'post_content' => 'Stay tuned — actually we shipped.',
		'post_name'    => 'we-shipped-it',
	)
);

$page = wp_insert_post(
	array(
		'post_title'   => 'Stay tuned page',
		'post_status'  => 'publish',
		'post_type'    => 'page',
		'post_content' => 'Stay tuned for the handbook.',
		'post_name'    => 'stay-tuned-page',
	)
);

$snooze = wp_insert_post(
	array(
		'post_title'   => 'Snoozed next week',
		'post_status'  => 'publish',
		'post_content' => 'Stay tuned — this one is napping.',
		'post_name'    => 'snoozed-next-week',
	)
);

$fulfil = wp_insert_post(
	array(
		'post_title'   => 'Promise Keeper Fulfil Note',
		'post_status'  => 'publish',
		'post_content' => 'Stay tuned for the public keep.',
		'post_name'    => 'promise-keeper-fulfil-note',
	)
);

$point_src = wp_insert_post(
	array(
		'post_title'   => 'Promise Keeper Point Source',
		'post_status'  => 'publish',
		'post_content' => 'Stay tuned for the pointed answer.',
		'post_name'    => 'promise-keeper-point-source',
	)
);

$point_ans = wp_insert_post(
	array(
		'post_title'   => 'Promise Keeper Point Answer',
		'post_status'  => 'publish',
		'post_content' => 'The handbook is the published answer.',
		'post_name'    => 'promise-keeper-point-answer',
	)
);

$retire = wp_insert_post(
	array(
		'post_title'   => 'Promise Keeper Retire Note',
		'post_status'  => 'publish',
		'post_content' => 'Stay tuned for the retired keep.',
		'post_name'    => 'promise-keeper-retire-note',
	)
);

$link_src = wp_insert_post(
	array(
		'post_title'   => 'Promise Keeper Link Source',
		'post_status'  => 'publish',
		'post_content' => 'Stay tuned for the linked answer.',
		'post_name'    => 'promise-keeper-link-source',
	)
);

$link_ans = wp_insert_post(
	array(
		'post_title'   => 'Promise Keeper Link Answer',
		'post_status'  => 'publish',
		'post_content' => 'The linked handbook is the published answer.',
		'post_name'    => 'promise-keeper-link-answer',
	)
);

$board_src = wp_insert_post(
	array(
		'post_title'   => 'Promise Keeper Board Source',
		'post_status'  => 'publish',
		'post_content' => 'Stay tuned for the kanban board.',
		'post_name'    => 'promise-keeper-board-source',
	)
);

update_option( 'promise_keeper_seed', array( (int) $en, (int) $fa, (int) $now, (int) $shipped, (int) $page, (int) $snooze, (int) $fulfil, (int) $point_src, (int) $point_ans, (int) $retire, (int) $link_src, (int) $link_ans, (int) $board_src ), false );
$after = 0;
do {
	$batch = scan_batch( $after );
	$after = (int) $batch['after'];
} while ( empty( $batch['done'] ) );

foreach ( open_promises() as $row ) {
	if ( (int) $row['post_id'] === (int) $shipped ) {
		apply_action( (int) $shipped, (string) $row['hash'], 'kept' );
		break;
	}
}

foreach ( index_rows() as $row ) {
	if ( (int) $row['post_id'] === (int) $snooze ) {
		apply_action( (int) $snooze, (string) $row['hash'], 'snooze', 1 );
		break;
	}
}

foreach ( open_promises() as $row ) {
	if ( (int) $row['post_id'] === (int) $now ) {
		create_follow_up( (int) $now, (string) $row['hash'] );
		break;
	}
}

echo 'SEED OK ' . (int) $en . ' ' . (int) $fa . ' ' . (int) $now . ' ' . (int) $shipped . ' ' . (int) $page . ' ' . (int) $snooze . ' ' . (int) $fulfil . ' ' . (int) $point_src . ' ' . (int) $point_ans . ' ' . (int) $retire . ' ' . (int) $link_src . ' ' . (int) $link_ans . ' ' . (int) $board_src . "\n";
echo 'open ' . count( open_promises() ) . "\n";
