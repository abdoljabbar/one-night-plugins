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

delete_user_meta( $jabbar, META_CHOICE );
delete_user_meta( $maya, META_CHOICE );
delete_user_meta( $leo, META_CHOICE );
delete_user_meta( $jabbar, META_SEEN );
delete_user_meta( $maya, META_SEEN );
delete_user_meta( $leo, META_SEEN );

update_user_meta( $jabbar, 'admin_color', 'fresh' );
update_user_meta(
	$jabbar,
	'metaboxhidden_dashboard',
	array(
		'dashboard_primary',
		'dashboard_site_health',
	)
);

set_status( $jabbar, 'around', 'warming up', 0 );
set_status( $jabbar, 'shipping', 'v1 tonight', 60 );
$plan_at = ( new \DateTimeImmutable( 'today', wp_timezone() ) )->setTime( 18, 0 )->getTimestamp();
if ( $plan_at <= time() ) {
	$plan_at = time() + ( 4 * HOUR_IN_SECONDS );
}
set_plan( $jabbar, 'lunch', 'Demo lunch', $plan_at, 30 );
mark_seen( $jabbar );

set_status( $maya, 'deepwork', 'Deep work on the editor', 0 );
set_dnd( $maya, true );
set_hours( $maya, 'Asia/Tehran', '09:00', '18:00' );
mark_seen( $maya );

set_status( $leo, 'lunch', 'Back at 2', 30 );
mark_seen( $leo );
update_user_meta( $leo, META_SEEN, time() - 900 );
$ooo_from = ( new \DateTimeImmutable( 'today', wp_timezone() ) )->format( 'Y-m-d' );
$ooo_to   = ( new \DateTimeImmutable( '+4 days', wp_timezone() ) )->format( 'Y-m-d' );
set_ooo( $leo, $ooo_from, $ooo_to, 'Off-site', $maya );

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

set_cheer( $jabbar, $maya, 'thumb' );
seed_demo_week( $jabbar, $maya, $leo );

echo "CAPTURE SEEDED\n";
