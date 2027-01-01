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

$heavy_title = 'Pocket Tools Heavy Image';
$old_heavy   = get_posts(
	array(
		'post_type'      => 'attachment',
		'title'          => $heavy_title,
		'post_status'    => 'inherit',
		'posts_per_page' => 20,
		'fields'         => 'ids',
	)
);
foreach ( $old_heavy as $old_id ) {
	wp_delete_attachment( (int) $old_id, true );
}
$heavy_png = '';
if ( function_exists( 'imagecreatetruecolor' ) ) {
	$im = imagecreatetruecolor( 256, 256 );
	$c  = imagecolorallocate( $im, 8, 24, 72 );
	imagefill( $im, 0, 0, $c );
	ob_start();
	imagepng( $im );
	$heavy_png = (string) ob_get_clean();
	imagedestroy( $im );
}
if ( '' === $heavy_png ) {
	echo "SEED FAILED\n";
	exit( 1 );
}
$heavy_upload = wp_upload_bits( 'pt-heavy.png', null, $heavy_png );
if ( ! empty( $heavy_upload['error'] ) ) {
	echo "SEED FAILED\n";
	exit( 1 );
}
$heavy_id = wp_insert_attachment(
	array(
		'post_mime_type' => 'image/png',
		'post_title'     => $heavy_title,
		'post_status'    => 'inherit',
	),
	$heavy_upload['file']
);
if ( $heavy_id <= 0 ) {
	echo "SEED FAILED\n";
	exit( 1 );
}
wp_update_attachment_metadata( (int) $heavy_id, wp_generate_attachment_metadata( (int) $heavy_id, $heavy_upload['file'] ) );

$swatch_title = 'Pocket Tools Red Swatch';
$old_swatch   = get_posts(
	array(
		'post_type'      => 'attachment',
		'title'          => $swatch_title,
		'post_status'    => 'inherit',
		'posts_per_page' => 20,
		'fields'         => 'ids',
	)
);
foreach ( $old_swatch as $old_id ) {
	wp_delete_attachment( (int) $old_id, true );
}
$swatch_png = '';
if ( function_exists( 'imagecreatetruecolor' ) ) {
	$im = imagecreatetruecolor( 8, 8 );
	$c  = imagecolorallocate( $im, 255, 0, 0 );
	imagefill( $im, 0, 0, $c );
	ob_start();
	imagepng( $im );
	$swatch_png = (string) ob_get_clean();
	imagedestroy( $im );
}
if ( '' === $swatch_png ) {
	echo "SEED FAILED\n";
	exit( 1 );
}
$swatch_upload = wp_upload_bits( 'pt-swatch-red.png', null, $swatch_png );
if ( ! empty( $swatch_upload['error'] ) ) {
	echo "SEED FAILED\n";
	exit( 1 );
}
$swatch_id = wp_insert_attachment(
	array(
		'post_mime_type' => 'image/png',
		'post_title'     => $swatch_title,
		'post_status'    => 'inherit',
	),
	$swatch_upload['file']
);
if ( $swatch_id <= 0 ) {
	echo "SEED FAILED\n";
	exit( 1 );
}
wp_update_attachment_metadata( (int) $swatch_id, wp_generate_attachment_metadata( (int) $swatch_id, $swatch_upload['file'] ) );

$miss_title = 'Pocket Tools Missing File';
$old_miss   = get_posts(
	array(
		'post_type'      => 'attachment',
		'title'          => $miss_title,
		'post_status'    => 'inherit',
		'posts_per_page' => 20,
		'fields'         => 'ids',
	)
);
foreach ( $old_miss as $old_id ) {
	wp_delete_attachment( (int) $old_id, true );
}
$miss_png = '';
if ( function_exists( 'imagecreatetruecolor' ) ) {
	$im = imagecreatetruecolor( 8, 8 );
	$c  = imagecolorallocate( $im, 0, 0, 0 );
	imagefill( $im, 0, 0, $c );
	ob_start();
	imagepng( $im );
	$miss_png = (string) ob_get_clean();
	imagedestroy( $im );
}
if ( '' === $miss_png ) {
	echo "SEED FAILED\n";
	exit( 1 );
}
$miss_upload = wp_upload_bits( 'pt-missing.png', null, $miss_png );
if ( ! empty( $miss_upload['error'] ) ) {
	echo "SEED FAILED\n";
	exit( 1 );
}
$miss_id = wp_insert_attachment(
	array(
		'post_mime_type' => 'image/png',
		'post_title'     => $miss_title,
		'post_status'    => 'inherit',
	),
	$miss_upload['file']
);
if ( $miss_id <= 0 ) {
	echo "SEED FAILED\n";
	exit( 1 );
}
wp_update_attachment_metadata( (int) $miss_id, wp_generate_attachment_metadata( (int) $miss_id, $miss_upload['file'] ) );
if ( ! is_string( $miss_upload['file'] ) || ! unlink( $miss_upload['file'] ) ) {
	echo "SEED FAILED\n";
	exit( 1 );
}

$size_title = 'Pocket Tools Size Chart';
$old_size   = get_posts(
	array(
		'post_type'      => 'attachment',
		'title'          => $size_title,
		'post_status'    => 'inherit',
		'posts_per_page' => 20,
		'fields'         => 'ids',
	)
);
foreach ( $old_size as $old_id ) {
	wp_delete_attachment( (int) $old_id, true );
}
$size_png = '';
if ( function_exists( 'imagecreatetruecolor' ) ) {
	$im = imagecreatetruecolor( 320, 240 );
	$c  = imagecolorallocate( $im, 0, 80, 160 );
	imagefill( $im, 0, 0, $c );
	ob_start();
	imagepng( $im );
	$size_png = (string) ob_get_clean();
	imagedestroy( $im );
}
if ( '' === $size_png ) {
	echo "SEED FAILED\n";
	exit( 1 );
}
$size_upload = wp_upload_bits( 'pt-sizes.png', null, $size_png );
if ( ! empty( $size_upload['error'] ) ) {
	echo "SEED FAILED\n";
	exit( 1 );
}
$size_id = wp_insert_attachment(
	array(
		'post_mime_type' => 'image/png',
		'post_title'     => $size_title,
		'post_status'    => 'inherit',
	),
	$size_upload['file']
);
if ( $size_id <= 0 ) {
	echo "SEED FAILED\n";
	exit( 1 );
}
wp_update_attachment_metadata( (int) $size_id, wp_generate_attachment_metadata( (int) $size_id, $size_upload['file'] ) );

$rebuild_title = 'Pocket Tools Rebuild Shot';
$old_rebuild   = get_posts(
	array(
		'post_type'      => 'attachment',
		'title'          => $rebuild_title,
		'post_status'    => 'inherit',
		'posts_per_page' => 20,
		'fields'         => 'ids',
	)
);
foreach ( $old_rebuild as $old_id ) {
	wp_delete_attachment( (int) $old_id, true );
}
$rebuild_png = '';
if ( function_exists( 'imagecreatetruecolor' ) ) {
	$im = imagecreatetruecolor( 480, 320 );
	$c  = imagecolorallocate( $im, 40, 120, 80 );
	imagefill( $im, 0, 0, $c );
	ob_start();
	imagepng( $im );
	$rebuild_png = (string) ob_get_clean();
	imagedestroy( $im );
}
if ( '' === $rebuild_png ) {
	echo "SEED FAILED\n";
	exit( 1 );
}
$rebuild_upload = wp_upload_bits( 'pt-rebuild.png', null, $rebuild_png );
if ( ! empty( $rebuild_upload['error'] ) ) {
	echo "SEED FAILED\n";
	exit( 1 );
}
$rebuild_id = wp_insert_attachment(
	array(
		'post_mime_type' => 'image/png',
		'post_title'     => $rebuild_title,
		'post_status'    => 'inherit',
	),
	$rebuild_upload['file']
);
if ( $rebuild_id <= 0 ) {
	echo "SEED FAILED\n";
	exit( 1 );
}
wp_update_attachment_metadata( (int) $rebuild_id, wp_generate_attachment_metadata( (int) $rebuild_id, $rebuild_upload['file'] ) );

$ladder_title = 'Pocket Tools Ladder Shot';
$old_ladder   = get_posts(
	array(
		'post_type'      => 'attachment',
		'title'          => $ladder_title,
		'post_status'    => 'inherit',
		'posts_per_page' => 20,
		'fields'         => 'ids',
	)
);
foreach ( $old_ladder as $old_id ) {
	wp_delete_attachment( (int) $old_id, true );
}
$ladder_png = '';
if ( function_exists( 'imagecreatetruecolor' ) ) {
	$im = imagecreatetruecolor( 64, 64 );
	$c  = imagecolorallocate( $im, 180, 40, 90 );
	imagefill( $im, 0, 0, $c );
	ob_start();
	imagepng( $im );
	$ladder_png = (string) ob_get_clean();
	imagedestroy( $im );
}
if ( '' === $ladder_png ) {
	echo "SEED FAILED\n";
	exit( 1 );
}
$ladder_upload = wp_upload_bits( 'pt-ladder.png', null, $ladder_png );
if ( ! empty( $ladder_upload['error'] ) ) {
	echo "SEED FAILED\n";
	exit( 1 );
}
$ladder_id = wp_insert_attachment(
	array(
		'post_mime_type' => 'image/png',
		'post_title'     => $ladder_title,
		'post_status'    => 'inherit',
	),
	$ladder_upload['file']
);
if ( $ladder_id <= 0 ) {
	echo "SEED FAILED\n";
	exit( 1 );
}
wp_update_attachment_metadata( (int) $ladder_id, wp_generate_attachment_metadata( (int) $ladder_id, $ladder_upload['file'] ) );

$jpeg_title = 'Pocket Tools Jpeg Shot';
$old_jpeg   = get_posts(
	array(
		'post_type'      => 'attachment',
		'post_status'    => 'inherit',
		'posts_per_page' => 40,
		's'              => $jpeg_title,
	)
);
foreach ( $old_jpeg as $old ) {
	if ( 0 === strpos( get_the_title( $old ), $jpeg_title ) ) {
		wp_delete_attachment( (int) $old->ID, true );
	}
}
$jpeg_png = '';
if ( function_exists( 'imagecreatetruecolor' ) ) {
	$im = imagecreatetruecolor( 48, 32 );
	$c  = imagecolorallocate( $im, 30, 90, 160 );
	imagefill( $im, 0, 0, $c );
	ob_start();
	imagepng( $im );
	$jpeg_png = (string) ob_get_clean();
	imagedestroy( $im );
}
if ( '' === $jpeg_png ) {
	echo "SEED FAILED\n";
	exit( 1 );
}
$jpeg_upload = wp_upload_bits( 'pt-jpeg.png', null, $jpeg_png );
if ( ! empty( $jpeg_upload['error'] ) ) {
	echo "SEED FAILED\n";
	exit( 1 );
}
$jpeg_id = wp_insert_attachment(
	array(
		'post_mime_type' => 'image/png',
		'post_title'     => $jpeg_title,
		'post_status'    => 'inherit',
	),
	$jpeg_upload['file']
);
if ( $jpeg_id <= 0 ) {
	echo "SEED FAILED\n";
	exit( 1 );
}
wp_update_attachment_metadata( (int) $jpeg_id, wp_generate_attachment_metadata( (int) $jpeg_id, $jpeg_upload['file'] ) );

$gray_title = 'Pocket Tools Gray Shot';
$old_gray   = get_posts(
	array(
		'post_type'      => 'attachment',
		'post_status'    => 'inherit',
		'posts_per_page' => 40,
		's'              => $gray_title,
	)
);
foreach ( $old_gray as $old ) {
	if ( 0 === strpos( get_the_title( $old ), $gray_title ) ) {
		wp_delete_attachment( (int) $old->ID, true );
	}
}
$gray_png = '';
if ( function_exists( 'imagecreatetruecolor' ) ) {
	$im = imagecreatetruecolor( 48, 32 );
	$c  = imagecolorallocate( $im, 200, 40, 40 );
	imagefill( $im, 0, 0, $c );
	ob_start();
	imagepng( $im );
	$gray_png = (string) ob_get_clean();
	imagedestroy( $im );
}
if ( '' === $gray_png ) {
	echo "SEED FAILED\n";
	exit( 1 );
}
$gray_upload = wp_upload_bits( 'pt-gray.png', null, $gray_png );
if ( ! empty( $gray_upload['error'] ) ) {
	echo "SEED FAILED\n";
	exit( 1 );
}
$gray_id = wp_insert_attachment(
	array(
		'post_mime_type' => 'image/png',
		'post_title'     => $gray_title,
		'post_status'    => 'inherit',
	),
	$gray_upload['file']
);
if ( $gray_id <= 0 ) {
	echo "SEED FAILED\n";
	exit( 1 );
}
wp_update_attachment_metadata( (int) $gray_id, wp_generate_attachment_metadata( (int) $gray_id, $gray_upload['file'] ) );

$replace_title = 'Pocket Tools Replace Shot';
$old_replace   = get_posts(
	array(
		'post_type'      => 'attachment',
		'post_status'    => 'inherit',
		'posts_per_page' => 40,
		's'              => $replace_title,
	)
);
foreach ( $old_replace as $old ) {
	if ( 0 === strpos( get_the_title( $old ), $replace_title ) ) {
		wp_delete_attachment( (int) $old->ID, true );
	}
}
$replace_png = '';
if ( function_exists( 'imagecreatetruecolor' ) ) {
	$im = imagecreatetruecolor( 48, 32 );
	$c  = imagecolorallocate( $im, 20, 120, 80 );
	imagefill( $im, 0, 0, $c );
	ob_start();
	imagepng( $im );
	$replace_png = (string) ob_get_clean();
	imagedestroy( $im );
}
if ( '' === $replace_png ) {
	echo "SEED FAILED\n";
	exit( 1 );
}
$replace_upload = wp_upload_bits( 'pt-replace.png', null, $replace_png );
if ( ! empty( $replace_upload['error'] ) ) {
	echo "SEED FAILED\n";
	exit( 1 );
}
$replace_id = wp_insert_attachment(
	array(
		'post_mime_type' => 'image/png',
		'post_title'     => $replace_title,
		'post_status'    => 'inherit',
	),
	$replace_upload['file']
);
if ( $replace_id <= 0 ) {
	echo "SEED FAILED\n";
	exit( 1 );
}
wp_update_attachment_metadata( (int) $replace_id, wp_generate_attachment_metadata( (int) $replace_id, $replace_upload['file'] ) );

$recipe_title = 'Pocket Tools Recipe Shot';
$old_recipe   = get_posts(
	array(
		'post_type'      => 'attachment',
		'post_status'    => 'inherit',
		'posts_per_page' => 40,
		's'              => $recipe_title,
	)
);
foreach ( $old_recipe as $old ) {
	if ( 0 === strpos( get_the_title( $old ), $recipe_title ) ) {
		wp_delete_attachment( (int) $old->ID, true );
	}
}
$recipe_png = '';
if ( function_exists( 'imagecreatetruecolor' ) ) {
	$im = imagecreatetruecolor( 8, 4 );
	$c  = imagecolorallocate( $im, 20, 140, 140 );
	imagefill( $im, 0, 0, $c );
	ob_start();
	imagepng( $im );
	$recipe_png = (string) ob_get_clean();
	imagedestroy( $im );
}
if ( '' === $recipe_png ) {
	echo "SEED FAILED\n";
	exit( 1 );
}
$recipe_upload = wp_upload_bits( 'pt-recipe.png', null, $recipe_png );
if ( ! empty( $recipe_upload['error'] ) ) {
	echo "SEED FAILED\n";
	exit( 1 );
}
$recipe_id = wp_insert_attachment(
	array(
		'post_mime_type' => 'image/png',
		'post_title'     => $recipe_title,
		'post_status'    => 'inherit',
	),
	$recipe_upload['file']
);
if ( $recipe_id <= 0 ) {
	echo "SEED FAILED\n";
	exit( 1 );
}
wp_update_attachment_metadata( (int) $recipe_id, wp_generate_attachment_metadata( (int) $recipe_id, $recipe_upload['file'] ) );

wp_update_post(
	array(
		'ID'            => (int) $id,
		'post_date'     => current_time( 'mysql' ),
		'post_date_gmt' => current_time( 'mysql', true ),
	)
);

$rev_title = 'Pocket Tools Revision Draft';
$old_rev   = get_posts(
	array(
		'post_type'      => array( 'post', 'page' ),
		'post_status'    => 'any',
		'posts_per_page' => 20,
		's'              => $rev_title,
	)
);
foreach ( $old_rev as $old ) {
	if ( 0 === strpos( get_the_title( $old ), $rev_title ) ) {
		wp_delete_post( (int) $old->ID, true );
	}
}
$rev_post = wp_insert_post(
	array(
		'post_title'   => $rev_title,
		'post_status'  => 'publish',
		'post_content' => "Alpha line.\nGamma new.",
		'post_name'    => 'pocket-tools-revision-draft',
	)
);
if ( $rev_post <= 0 ) {
	echo "SEED FAILED\n";
	exit( 1 );
}
$rev_copy = wp_insert_post(
	array(
		'post_type'    => 'revision',
		'post_parent'  => (int) $rev_post,
		'post_status'  => 'inherit',
		'post_title'   => $rev_title,
		'post_name'    => (int) $rev_post . '-pt-rev',
		'post_content' => "Alpha line.\nBeta stays.",
		'post_author'  => get_current_user_id(),
	)
);
if ( $rev_copy <= 0 ) {
	echo "SEED FAILED\n";
	exit( 1 );
}

$pin_title = 'Pocket Tools Pin Target';
$old_pin   = get_posts(
	array(
		'post_type'      => array( 'post', 'page' ),
		'post_status'    => 'any',
		'posts_per_page' => 20,
		's'              => $pin_title,
	)
);
foreach ( $old_pin as $old ) {
	if ( 0 === strpos( get_the_title( $old ), $pin_title ) ) {
		wp_delete_post( (int) $old->ID, true );
	}
}
$pin_post = wp_insert_post(
	array(
		'post_title'   => $pin_title,
		'post_status'  => 'publish',
		'post_content' => 'A post waiting for a featured image.',
		'post_name'    => 'pocket-tools-pin-target',
	)
);
if ( $pin_post <= 0 ) {
	echo "SEED FAILED\n";
	exit( 1 );
}

$place_title = 'Pocket Tools Place Target';
$old_place   = get_posts(
	array(
		'post_type'      => array( 'post', 'page' ),
		'post_status'    => 'any',
		'posts_per_page' => 20,
		's'              => $place_title,
	)
);
foreach ( $old_place as $old ) {
	if ( 0 === strpos( get_the_title( $old ), $place_title ) ) {
		wp_delete_post( (int) $old->ID, true );
	}
}
$place_post = wp_insert_post(
	array(
		'post_title'   => $place_title,
		'post_status'  => 'publish',
		'post_content' => 'A post waiting for a picture in the content.',
		'post_name'    => 'pocket-tools-place-target',
	)
);
if ( $place_post <= 0 ) {
	echo "SEED FAILED\n";
	exit( 1 );
}

$swap_title = 'Pocket Tools Swap Shot';
$old_swap   = get_posts(
	array(
		'post_type'      => 'attachment',
		'post_status'    => 'inherit',
		'posts_per_page' => 40,
		's'              => $swap_title,
	)
);
foreach ( $old_swap as $old ) {
	if ( 0 === strpos( get_the_title( $old ), $swap_title ) ) {
		wp_delete_attachment( (int) $old->ID, true );
	}
}
$swap_png = '';
if ( function_exists( 'imagecreatetruecolor' ) ) {
	$im = imagecreatetruecolor( 6, 6 );
	$c  = imagecolorallocate( $im, 200, 40, 80 );
	imagefill( $im, 0, 0, $c );
	ob_start();
	imagepng( $im );
	$swap_png = (string) ob_get_clean();
	imagedestroy( $im );
}
if ( '' === $swap_png ) {
	echo "SEED FAILED\n";
	exit( 1 );
}
$swap_upload = wp_upload_bits( 'pt-swap.png', null, $swap_png );
if ( ! empty( $swap_upload['error'] ) ) {
	echo "SEED FAILED\n";
	exit( 1 );
}
$swap_shot = wp_insert_attachment(
	array(
		'post_mime_type' => 'image/png',
		'post_title'     => $swap_title,
		'post_status'    => 'inherit',
	),
	$swap_upload['file']
);
if ( $swap_shot <= 0 ) {
	echo "SEED FAILED\n";
	exit( 1 );
}
wp_update_attachment_metadata( (int) $swap_shot, wp_generate_attachment_metadata( (int) $swap_shot, $swap_upload['file'] ) );

$swap_post_title = 'Pocket Tools Swap Target';
$old_swap_post   = get_posts(
	array(
		'post_type'      => array( 'post', 'page' ),
		'post_status'    => 'any',
		'posts_per_page' => 20,
		's'              => $swap_post_title,
	)
);
foreach ( $old_swap_post as $old ) {
	if ( 0 === strpos( get_the_title( $old ), $swap_post_title ) ) {
		wp_delete_post( (int) $old->ID, true );
	}
}
$swap_figure = place_figure( (int) $recipe_id );
if ( '' === $swap_figure ) {
	echo "SEED FAILED\n";
	exit( 1 );
}
$swap_post = wp_insert_post(
	array(
		'post_title'   => $swap_post_title,
		'post_status'  => 'publish',
		'post_content' => "A post already holding a picture.\n\n" . $swap_figure,
		'post_name'    => 'pocket-tools-swap-target',
	)
);
if ( $swap_post <= 0 ) {
	echo "SEED FAILED\n";
	exit( 1 );
}

$twin_keep_title  = 'Pocket Tools Twin Keep';
$twin_extra_title = 'Pocket Tools Twin Extra';
foreach ( array( $twin_keep_title, $twin_extra_title ) as $twin_title ) {
	$old_twins = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => array( 'inherit', 'trash' ),
			'posts_per_page' => 20,
			's'              => $twin_title,
		)
	);
	foreach ( $old_twins as $old ) {
		if ( 0 === strpos( get_the_title( $old ), $twin_title ) ) {
			wp_delete_attachment( (int) $old->ID, true );
		}
	}
}
$twin_png = '';
if ( function_exists( 'imagecreatetruecolor' ) ) {
	$im = imagecreatetruecolor( 8, 8 );
	$c  = imagecolorallocate( $im, 20, 180, 160 );
	imagefill( $im, 0, 0, $c );
	ob_start();
	imagepng( $im );
	$twin_png = (string) ob_get_clean();
	imagedestroy( $im );
}
if ( '' === $twin_png ) {
	echo "SEED FAILED\n";
	exit( 1 );
}
$twin_keep_upload = wp_upload_bits( 'pt-twin-keep.png', null, $twin_png );
if ( ! empty( $twin_keep_upload['error'] ) ) {
	echo "SEED FAILED\n";
	exit( 1 );
}
$twin_keep = wp_insert_attachment(
	array(
		'post_mime_type' => 'image/png',
		'post_title'     => $twin_keep_title,
		'post_status'    => 'inherit',
	),
	$twin_keep_upload['file']
);
if ( $twin_keep <= 0 ) {
	echo "SEED FAILED\n";
	exit( 1 );
}
wp_update_attachment_metadata( (int) $twin_keep, wp_generate_attachment_metadata( (int) $twin_keep, $twin_keep_upload['file'] ) );
$twin_extra_upload = wp_upload_bits( 'pt-twin-extra.png', null, $twin_png );
if ( ! empty( $twin_extra_upload['error'] ) ) {
	echo "SEED FAILED\n";
	exit( 1 );
}
$twin_extra = wp_insert_attachment(
	array(
		'post_mime_type' => 'image/png',
		'post_title'     => $twin_extra_title,
		'post_status'    => 'inherit',
	),
	$twin_extra_upload['file']
);
if ( $twin_extra <= 0 ) {
	echo "SEED FAILED\n";
	exit( 1 );
}
wp_update_attachment_metadata( (int) $twin_extra, wp_generate_attachment_metadata( (int) $twin_extra, $twin_extra_upload['file'] ) );
update_post_meta( (int) $twin_keep, '_wp_attachment_image_alt', 'Twin keep pixel' );
update_post_meta( (int) $twin_extra, '_wp_attachment_image_alt', 'Twin extra pixel' );
$jabbar = get_user_by( 'login', 'jabbar' );
if ( $jabbar ) {
	delete_user_meta( (int) $jabbar->ID, META_TWINS );
}

$audit_title = 'Pocket Tools Audit Target';
$old_audit   = get_posts(
	array(
		'post_type'      => 'post',
		'post_status'    => 'any',
		'posts_per_page' => 20,
		's'              => $audit_title,
	)
);
foreach ( $old_audit as $old ) {
	if ( 0 === strpos( get_the_title( $old ), $audit_title ) ) {
		delete_post_meta( (int) $old->ID, META_AUDIT );
		wp_delete_post( (int) $old->ID, true );
	}
}
$audit_src = wp_get_attachment_url( (int) $twin_keep );
if ( ! is_string( $audit_src ) || '' === $audit_src ) {
	echo "SEED FAILED\n";
	exit( 1 );
}
$audit_post = wp_insert_post(
	array(
		'post_title'   => $audit_title,
		'post_status'  => 'publish',
		'post_excerpt' => '',
		'post_name'    => 'pocket-tools-audit-target',
		'post_content' => '<p>A quiet paragraph for the excerpt.</p><p><a href="#">empty pointer</a></p><p><img class="alignnone size-full wp-image-' . (int) $twin_keep . '" src="' . esc_url( $audit_src ) . '" /></p>',
	)
);
if ( $audit_post <= 0 ) {
	echo "SEED FAILED\n";
	exit( 1 );
}
delete_post_thumbnail( (int) $audit_post );
delete_post_meta( (int) $audit_post, '_thumbnail_id' );
delete_post_meta( (int) $audit_post, META_AUDIT );

$outline_title = 'Pocket Tools Outline Target';
$old_outline   = get_posts(
	array(
		'post_type'      => 'post',
		'post_status'    => 'any',
		'posts_per_page' => 20,
		's'              => $outline_title,
	)
);
foreach ( $old_outline as $old ) {
	if ( 0 === strpos( get_the_title( $old ), $outline_title ) ) {
		delete_post_meta( (int) $old->ID, META_OUTLINE );
		wp_delete_post( (int) $old->ID, true );
	}
}
$outline_post = wp_insert_post(
	array(
		'post_title'   => $outline_title,
		'post_status'  => 'publish',
		'post_name'    => 'pocket-tools-outline-target',
		'post_content' => '<h3>Quiet start</h3><p>A quiet paragraph for the outline.</p><h5>Too deep</h5>',
	)
);
if ( $outline_post <= 0 ) {
	echo "SEED FAILED\n";
	exit( 1 );
}
delete_post_meta( (int) $outline_post, META_OUTLINE );

$stitch_hub_title    = 'Pocket Tools Stitch Hub';
$stitch_orphan_title = 'Pocket Tools Stitch Orphan';
$old_stitch          = get_posts(
	array(
		'post_type'      => 'post',
		'post_status'    => 'any',
		'posts_per_page' => 20,
		's'              => 'Pocket Tools Stitch',
	)
);
foreach ( $old_stitch as $old ) {
	$title = get_the_title( $old );
	if ( 0 === strpos( $title, $stitch_hub_title ) || 0 === strpos( $title, $stitch_orphan_title ) ) {
		delete_post_meta( (int) $old->ID, META_STITCH );
		wp_delete_post( (int) $old->ID, true );
	}
}
$stitch_hub = wp_insert_post(
	array(
		'post_title'   => $stitch_hub_title,
		'post_status'  => 'publish',
		'post_name'    => 'pocket-tools-stitch-hub',
		'post_content' => '<p>A quiet paragraph for the hub.</p>',
	)
);
$stitch_orphan = wp_insert_post(
	array(
		'post_title'   => $stitch_orphan_title,
		'post_status'  => 'publish',
		'post_name'    => 'pocket-tools-stitch-orphan',
		'post_content' => '<p>A quiet paragraph waiting for a mention.</p>',
	)
);
if ( $stitch_hub <= 0 || $stitch_orphan <= 0 ) {
	echo "SEED FAILED\n";
	exit( 1 );
}
delete_post_meta( (int) $stitch_hub, META_STITCH );
delete_post_meta( (int) $stitch_orphan, META_STITCH );

$pantry_key = 'pocket_tools_pantry_demo';
delete_transient( $pantry_key );
set_transient( $pantry_key, str_repeat( 'Quiet leftover jar. ', 240 ), DAY_IN_SECONDS );
if ( $jabbar ) {
	delete_user_meta( (int) $jabbar->ID, META_PANTRY );
}

echo 'SEED OK ' . (int) $id . ' ' . (int) $where_id . ' ' . (int) $heavy_id . ' ' . (int) $swatch_id . ' ' . (int) $miss_id . ' ' . (int) $size_id . ' ' . (int) $rebuild_id . ' ' . (int) $ladder_id . ' ' . (int) $jpeg_id . ' ' . (int) $gray_id . ' ' . (int) $replace_id . ' ' . (int) $recipe_id . ' ' . (int) $rev_post . ' ' . (int) $pin_post . ' ' . (int) $place_post . ' ' . (int) $swap_shot . ' ' . (int) $swap_post . ' ' . (int) $twin_keep . ' ' . (int) $twin_extra . ' ' . (int) $audit_post . ' ' . (int) $outline_post . ' ' . (int) $stitch_hub . ' ' . (int) $stitch_orphan . "\n";
