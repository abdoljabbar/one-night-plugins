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

echo 'SEED OK ' . (int) $id . "\n";
