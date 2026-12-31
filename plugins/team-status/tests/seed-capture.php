<?php
/**
 * Demo data for GitHub screenshots. Not part of the test runner.
 *
 * @package OneNight\TeamStatus
 */

namespace OneNight\TeamStatus;

defined( 'ABSPATH' ) || exit;

$jabbar = (int) get_user_by( 'login', 'jabbar' )->ID;
$maya   = (int) get_user_by( 'login', 'maya' )->ID;
$leo    = (int) get_user_by( 'login', 'leo' )->ID;

update_user_meta( $jabbar, 'admin_color', 'fresh' );

set_status( $jabbar, 'around', 'warming up', 0 );
set_status( $jabbar, 'shipping', 'v1 tonight', 60 );
mark_seen( $jabbar );

set_status( $maya, 'deepwork', 'Deep work on the editor', 0 );
set_dnd( $maya, true );
set_hours( $maya, 'Asia/Tehran', '09:00', '18:00' );
mark_seen( $maya );

set_status( $leo, 'lunch', 'Back at 2', 30 );
mark_seen( $leo );
update_user_meta( $leo, META_SEEN, time() - 900 );

$found   = get_posts(
	array(
		'title'       => 'Who is editing',
		'post_type'   => 'post',
		'post_status' => 'publish',
		'numberposts' => 1,
	)
);
$demo_id = $found ? (int) $found[0]->ID : 0;
if ( $demo_id <= 0 ) {
	$demo_id = (int) wp_insert_post(
		array(
			'post_title'   => 'Who is editing',
			'post_status'  => 'publish',
			'post_content' => 'Demo',
			'post_author'  => $maya,
		)
	);
}
if ( $demo_id > 0 ) {
	set_screen( $maya, $demo_id );
}

echo "CAPTURE SEEDED\n";
