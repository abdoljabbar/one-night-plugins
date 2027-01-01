<?php
/**
 * One image without alt so the clinic card is not empty in the browser tests.
 *
 * @package OneNight\PocketTools
 */

namespace OneNight\PocketTools;

defined( 'ABSPATH' ) || exit;

$title = 'Pocket Tools Silent Image';
$old   = get_posts(
	array(
		'post_type'      => 'attachment',
		'title'          => $title,
		'post_status'    => 'inherit',
		'posts_per_page' => 20,
		'fields'         => 'ids',
	)
);
foreach ( $old as $old_id ) {
	wp_delete_attachment( (int) $old_id, true );
}

$png = base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==', true );
if ( ! is_string( $png ) || '' === $png ) {
	echo "SEED FAILED\n";
	exit( 1 );
}

load_media_api();
$upload = wp_upload_bits( 'pt-silent.png', null, $png );
if ( ! empty( $upload['error'] ) ) {
	echo "SEED FAILED\n";
	exit( 1 );
}

$id = wp_insert_attachment(
	array(
		'post_mime_type' => 'image/png',
		'post_title'     => $title,
		'post_status'    => 'inherit',
	),
	$upload['file']
);
if ( $id <= 0 ) {
	echo "SEED FAILED\n";
	exit( 1 );
}

wp_update_attachment_metadata( (int) $id, wp_generate_attachment_metadata( (int) $id, $upload['file'] ) );
delete_post_meta( (int) $id, '_wp_attachment_image_alt' );

$where_title      = 'Pocket Tools Where Used Image';
$where_post_title = 'Pocket Tools Where Used Post';
$old_where        = get_posts(
	array(
		'post_type'      => 'attachment',
		'title'          => $where_title,
		'post_status'    => 'inherit',
		'posts_per_page' => 20,
		'fields'         => 'ids',
	)
);
foreach ( $old_where as $old_id ) {
	wp_delete_attachment( (int) $old_id, true );
}
$old_hosts = get_posts(
	array(
		'post_type'      => 'post',
		'title'          => $where_post_title,
		'post_status'    => 'any',
		'posts_per_page' => 20,
		'fields'         => 'ids',
	)
);
foreach ( $old_hosts as $old_id ) {
	wp_delete_post( (int) $old_id, true );
}

$where_upload = wp_upload_bits( 'pt-where-used.png', null, $png );
if ( ! empty( $where_upload['error'] ) ) {
	echo "SEED FAILED\n";
	exit( 1 );
}
$where_post = wp_insert_post(
	array(
		'post_title'   => $where_post_title,
		'post_status'  => 'publish',
		'post_content' => 'See ' . wp_basename( (string) $where_upload['file'] ),
	)
);
if ( $where_post <= 0 ) {
	echo "SEED FAILED\n";
	exit( 1 );
}
$where_id = wp_insert_attachment(
	array(
		'post_mime_type' => 'image/png',
		'post_title'     => $where_title,
		'post_status'    => 'inherit',
		'post_parent'    => (int) $where_post,
	),
	$where_upload['file'],
	(int) $where_post
);
if ( $where_id <= 0 ) {
	echo "SEED FAILED\n";
	exit( 1 );
}
wp_update_attachment_metadata( (int) $where_id, wp_generate_attachment_metadata( (int) $where_id, $where_upload['file'] ) );
set_post_thumbnail( (int) $where_post, (int) $where_id );

echo 'SEED OK ' . (int) $id . ' ' . (int) $where_id . "\n";
