<?php
/**
 * Image compress, quality clamp, mocked sideload.
 *
 * @package OneNight\PocketTools
 */

namespace OneNight\PocketTools;

defined( 'ABSPATH' ) || exit;

$GLOBALS['pocket_tools_test_failures'] = 0;

/**
 * @param bool   $ok  Condition.
 * @param string $msg Label.
 */
function media_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['pocket_tools_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

media_ok( 10 === clamp_quality( 1 ), 'quality floor' );
media_ok( 95 === clamp_quality( 200 ), 'quality ceiling' );
media_ok( 75 === clamp_quality( 75 ), 'quality pass-through' );
media_ok( 0 === clamp_edge( -3 ), 'edge floor' );
media_ok( CROP_MAX === clamp_edge( 99999 ), 'edge ceiling' );
media_ok( 12 === clamp_edge( 12 ), 'edge pass-through' );

$jabbar = get_user_by( 'login', 'jabbar' );
wp_set_current_user( (int) $jabbar->ID );

$png = base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==', true );
media_ok( is_string( $png ) && '' !== $png, 'fixture png' );

load_media_api();
$upload = wp_upload_bits( 'pt-pixel.png', null, $png );
media_ok( empty( $upload['error'] ), 'uploaded pixel' );
$id = wp_insert_attachment(
	array(
		'post_mime_type' => 'image/png',
		'post_title'     => 'pixel',
		'post_status'    => 'inherit',
	),
	$upload['file']
);
media_ok( $id > 0, 'attachment id' );
wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $upload['file'] ) );

$compressed = compress_attachment( (int) $id, 40 );
media_ok( ! is_wp_error( $compressed ), 'compress works' );
media_ok( is_array( $compressed ) && ! empty( $compressed['url'] ), 'compress url' );

if ( wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) ) ) {
	$webp = webp_attachment( (int) $id, 70 );
	media_ok( ! is_wp_error( $webp ), 'webp works' );
} else {
	media_ok( true, 'webp unsupported here (skipped)' );
}

$upload_two = wp_upload_bits( 'pt-pixel-2.png', null, $png );
media_ok( empty( $upload_two['error'] ), 'uploaded a second pixel' );
$id_two     = wp_insert_attachment(
	array(
		'post_mime_type' => 'image/png',
		'post_title'     => 'pixel two',
		'post_status'    => 'inherit',
	),
	$upload_two['file']
);
media_ok( $id_two > 0, 'second attachment id' );
wp_update_attachment_metadata( $id_two, wp_generate_attachment_metadata( $id_two, $upload_two['file'] ) );

$capped = sanitize_id_list( array( 1, 2, 3, 4, 5, 6, 7, 8, 9, 1 ) );
media_ok( 8 === count( $capped ) && 1 === $capped[0], 'batch ids cap at eight unique' );
media_ok( is_wp_error( batch_images( array(), 'compress', 40 ) ), 'empty batch is rejected' );
media_ok( is_wp_error( batch_images( array( (int) $id ), 'explode', 40 ) ), 'unknown batch op is rejected' );

$batch = batch_images( array( (int) $id, (int) $id_two ), 'compress', 40 );
media_ok( ! is_wp_error( $batch ), 'batch compress runs' );
media_ok( is_array( $batch ) && 2 === count( $batch['ok'] ) && 0 === count( $batch['errors'] ), 'batch compresses both images' );

if ( wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) ) ) {
	$batch_webp = batch_images( array( (int) $id, (int) $id_two ), 'webp', 70 );
	media_ok( ! is_wp_error( $batch_webp ) && 2 === count( $batch_webp['ok'] ), 'batch webp converts both' );
} else {
	media_ok( true, 'batch webp unsupported here (skipped)' );
}

wp_set_current_user( (int) $jabbar->ID );
$request = new \WP_REST_Request( 'POST', '/pocket-tools/v1/batch-images' );
$request->set_param( 'ids', array( (int) $id, (int) $id_two ) );
$request->set_param( 'op', 'compress' );
$request->set_param( 'quality', 50 );
$rest = rest_do_request( $request );
media_ok( 200 === $rest->get_status(), 'editor can batch' );
media_ok( 2 === count( $rest->get_data()['ok'] ), 'rest batch saves two' );

add_filter(
	'pre_http_request',
	static function ( $pre, $args, $url ) use ( $png ) {
		if ( false === strpos( (string) $url, 'example.com/pt.png' ) ) {
			return $pre;
		}
		return array(
			'headers'  => array(
				'content-type'   => 'image/png',
				'content-length' => (string) strlen( $png ),
			),
			'body'     => $png,
			'response' => array(
				'code'    => 200,
				'message' => 'OK',
			),
			'cookies'  => array(),
			'filename' => null,
		);
	},
	10,
	3
);

$side = sideload_url( 'https://example.com/pt.png' );
media_ok( ! is_wp_error( $side ), 'sideload mock works' );
media_ok( is_array( $side ) && $side['id'] > 0, 'sideload id' );

$blocked = sideload_url( 'http://127.0.0.1/x.png' );
media_ok( is_wp_error( $blocked ), 'sideload refuses loopback' );

$silent_upload = wp_upload_bits( 'pt-silent-test.png', null, $png );
media_ok( empty( $silent_upload['error'] ), 'uploaded silent pixel' );
$silent        = wp_insert_attachment(
	array(
		'post_mime_type' => 'image/png',
		'post_title'     => 'Pocket Tools Silent Image',
		'post_status'    => 'inherit',
	),
	$silent_upload['file']
);
media_ok( $silent > 0, 'silent image id' );
media_ok( '' === image_alt( (int) $silent ), 'starts without alt' );
$clinic     = missing_alt_images( 40 );
$clinic_ids = array();
foreach ( $clinic['items'] as $row ) {
	$clinic_ids[] = (int) $row['id'];
}
media_ok( in_array( (int) $silent, $clinic_ids, true ), 'clinic lists a blank alt' );
$saved_alt = save_image_alt( (int) $silent, 'A red pixel for tests' );
media_ok( ! is_wp_error( $saved_alt ), 'alt save works' );
media_ok( 'A red pixel for tests' === image_alt( (int) $silent ), 'alt meta written' );
$after_alt = missing_alt_images( 40 );
$after_ids = array();
foreach ( $after_alt['items'] as $row ) {
	$after_ids[] = (int) $row['id'];
}
media_ok( ! in_array( (int) $silent, $after_ids, true ), 'filled alt leaves the clinic' );

$fp_a = attachment_fingerprint( (int) $id );
$fp_b = attachment_fingerprint( (int) $id_two );
media_ok( '' !== $fp_a && $fp_a === $fp_b, 'same bytes same hash' );
$png_red     = base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP4z8DwHwAFBQIAX8jx0gAAAABJRU5ErkJggg==', true );
$upload_red  = wp_upload_bits( 'pt-red.png', null, is_string( $png_red ) ? $png_red : $png );
media_ok( empty( $upload_red['error'] ), 'uploaded a red pixel' );
$id_red      = wp_insert_attachment(
	array(
		'post_mime_type' => 'image/png',
		'post_title'     => 'red pixel',
		'post_status'    => 'inherit',
	),
	$upload_red['file']
);
media_ok( $id_red > 0, 'red attachment id' );
wp_update_attachment_metadata( $id_red, wp_generate_attachment_metadata( $id_red, $upload_red['file'] ) );
$fp_red = attachment_fingerprint( (int) $id_red );
media_ok( '' !== $fp_red && $fp_red !== $fp_a, 'different bytes different hash' );

$dups = duplicate_groups();
media_ok( ! is_wp_error( $dups ), 'dup scan runs' );
$twin_ids = array();
$red_alone = true;
foreach ( $dups['groups'] as $group ) {
	$gids = array();
	foreach ( $group['items'] as $item ) {
		$gids[]     = (int) $item['id'];
		$twin_ids[] = (int) $item['id'];
	}
	if ( in_array( (int) $id_red, $gids, true ) && count( $gids ) < 2 ) {
		$red_alone = false;
	}
}
media_ok( in_array( (int) $id, $twin_ids, true ) && in_array( (int) $id_two, $twin_ids, true ), 'identical originals share a group' );
media_ok( $red_alone, 'unique file is not a singleton group' );

$dup_req  = new \WP_REST_Request( 'GET', '/pocket-tools/v1/duplicates' );
$dup_rest = rest_do_request( $dup_req );
media_ok( 200 === $dup_rest->get_status(), 'editor can list duplicates' );
media_ok( count( $dup_rest->get_data()['groups'] ) >= 1, 'rest returns a group' );

$lonely_bits = wp_upload_bits( 'pt-unused-lonely.png', null, $png );
media_ok( empty( $lonely_bits['error'] ), 'uploaded a lonely pixel' );
$lonely = wp_insert_attachment(
	array(
		'post_mime_type' => 'image/png',
		'post_title'     => 'lonely unused',
		'post_status'    => 'inherit',
	),
	$lonely_bits['file']
);
media_ok( $lonely > 0, 'lonely attachment id' );
media_ok( false === attachment_is_used( (int) $lonely ), 'orphan image is unused' );

$used_post = wp_insert_post(
	array(
		'post_title'   => 'Uses the red pixel',
		'post_status'  => 'publish',
		'post_content' => 'See ' . wp_basename( $upload_red['file'] ),
	)
);
media_ok( $used_post > 0, 'published a post that names the red file' );
media_ok( true === attachment_is_used( (int) $id_red ), 'content mention counts as used' );

$featured = wp_insert_post(
	array(
		'post_title'   => 'Featured pixel',
		'post_status'  => 'publish',
		'post_content' => 'Cover.',
	)
);
set_post_thumbnail( (int) $featured, (int) $id );
media_ok( true === attachment_is_used( (int) $id ), 'featured image counts as used' );

$unused = unused_images();
media_ok( ! is_wp_error( $unused ), 'unused scan runs' );
$unused_ids = array();
foreach ( $unused['items'] as $row ) {
	$unused_ids[] = (int) $row['id'];
}
media_ok( in_array( (int) $lonely, $unused_ids, true ), 'lonely image is listed' );
media_ok( ! in_array( (int) $id, $unused_ids, true ), 'featured image is not listed' );
media_ok( ! in_array( (int) $id_red, $unused_ids, true ), 'content image is not listed' );

$unused_req  = new \WP_REST_Request( 'GET', '/pocket-tools/v1/unused' );
$unused_rest = rest_do_request( $unused_req );
media_ok( 200 === $unused_rest->get_status(), 'editor can list unused' );

$where_bits = wp_upload_bits( 'pt-where-used.png', null, $png );
media_ok( empty( $where_bits['error'] ), 'uploaded a where-used pixel' );
$where_post = wp_insert_post(
	array(
		'post_title'   => 'Pocket Tools Where Used Post',
		'post_status'  => 'publish',
		'post_content' => 'See ' . wp_basename( (string) $where_bits['file'] ),
	)
);
media_ok( $where_post > 0, 'published a host post for where-used' );
$where_att = wp_insert_attachment(
	array(
		'post_mime_type' => 'image/png',
		'post_title'     => 'Pocket Tools Where Used Image',
		'post_status'    => 'inherit',
		'post_parent'    => (int) $where_post,
	),
	$where_bits['file'],
	(int) $where_post
);
media_ok( $where_att > 0, 'where-used attachment id' );
set_post_thumbnail( (int) $where_post, (int) $where_att );
$where_report = attachment_where_used( (int) $where_att );
media_ok( ! is_wp_error( $where_report ), 'where used runs' );
media_ok( is_array( $where_report ) && 1 === (int) $where_report['n'], 'one host post' );
$where_kinds = ( is_array( $where_report ) && ! empty( $where_report['items'][0]['kinds'] ) ) ? $where_report['items'][0]['kinds'] : array();
media_ok( in_array( 'parent', $where_kinds, true ), 'parent kind' );
media_ok( in_array( 'featured', $where_kinds, true ), 'featured kind' );
media_ok( in_array( 'content', $where_kinds, true ), 'content kind' );
$lonely_where = attachment_where_used( (int) $lonely );
media_ok( is_array( $lonely_where ) && empty( $lonely_where['items'] ), 'orphan has no hosts' );
$preview      = where_preview();
media_ok( ! is_wp_error( $preview ), 'where preview runs' );
$preview_ids = array();
if ( is_array( $preview ) ) {
	foreach ( $preview['items'] as $row ) {
		$preview_ids[] = (int) $row['id'];
	}
}
media_ok( in_array( (int) $where_att, $preview_ids, true ), 'combined fixture is in the used preview' );
media_ok( ! in_array( (int) $lonely, $preview_ids, true ), 'orphan is not in the used preview' );
$where_req = new \WP_REST_Request( 'POST', '/pocket-tools/v1/where' );
$where_req->set_param( 'id', (int) $where_att );
$where_rest = rest_do_request( $where_req );
media_ok( 200 === $where_rest->get_status(), 'editor can look up where-used' );
$list_rest = rest_do_request( new \WP_REST_Request( 'GET', '/pocket-tools/v1/where-list' ) );
media_ok( 200 === $list_rest->get_status(), 'editor can list used images' );

media_ok( '0 B' === format_bytes( 0 ), 'empty size is zero' );
media_ok( false === weight_is_wide( 800, 600 ), 'content width is not wide' );
media_ok( true === weight_is_wide( 1920, 10 ), '1920 is wide' );
$heavy_im = imagecreatetruecolor( 256, 256 );
$navy     = imagecolorallocate( $heavy_im, 8, 24, 72 );
imagefill( $heavy_im, 0, 0, $navy );
ob_start();
imagepng( $heavy_im );
$png_heavy = ob_get_clean();
imagedestroy( $heavy_im );
media_ok( is_string( $png_heavy ) && '' !== $png_heavy, 'painted a 256×256 png' );
$heavy_bits = wp_upload_bits( 'pt-heavy.png', null, $png_heavy );
media_ok( empty( $heavy_bits['error'] ), 'uploaded the heavy png' );
$heavy_id = wp_insert_attachment(
	array(
		'post_mime_type' => 'image/png',
		'post_title'     => 'Pocket Tools Heavy Image',
		'post_status'    => 'inherit',
	),
	$heavy_bits['file']
);
media_ok( $heavy_id > 0, 'heavy attachment id' );
wp_update_attachment_metadata( (int) $heavy_id, wp_generate_attachment_metadata( (int) $heavy_id, $heavy_bits['file'] ) );
$weight = heaviest_images();
media_ok( ! is_wp_error( $weight ), 'weight scan runs' );
$listed = 0;
$share  = 0;
$note   = '';
if ( is_array( $weight ) ) {
	foreach ( $weight['items'] as $row ) {
		if ( (int) $row['id'] === (int) $heavy_id ) {
			$listed = 1;
			$share  = (int) $row['share'];
			$note   = (string) $row['note'];
		}
	}
}
media_ok( 1 === $listed, 'heavy image is on the board' );
media_ok( $share > 0, 'heavy bar has width' );
media_ok( false !== strpos( $note, 'Pocket Tools Heavy Image' ), 'weight note names the file' );
$weight_req  = new \WP_REST_Request( 'GET', '/pocket-tools/v1/weight' );
$weight_rest = rest_do_request( $weight_req );
media_ok( 200 === $weight_rest->get_status(), 'editor can list heaviest files' );

media_ok( function_exists( 'imagecreatetruecolor' ), 'gd can paint a swatch fixture' );
$swatch_im = imagecreatetruecolor( 8, 8 );
$red       = imagecolorallocate( $swatch_im, 255, 0, 0 );
imagefill( $swatch_im, 0, 0, $red );
ob_start();
imagepng( $swatch_im );
$swatch_png = ob_get_clean();
imagedestroy( $swatch_im );
media_ok( is_string( $swatch_png ) && '' !== $swatch_png, 'painted a solid red png' );
$swatch_bits = wp_upload_bits( 'pt-swatch-red.png', null, $swatch_png );
media_ok( empty( $swatch_bits['error'] ), 'uploaded the red swatch' );
$swatch_id = wp_insert_attachment(
	array(
		'post_mime_type' => 'image/png',
		'post_title'     => 'Pocket Tools Red Swatch',
		'post_status'    => 'inherit',
	),
	$swatch_bits['file']
);
media_ok( $swatch_id > 0, 'swatch attachment id' );
wp_update_attachment_metadata( (int) $swatch_id, wp_generate_attachment_metadata( (int) $swatch_id, $swatch_bits['file'] ) );
$sampled = sample_attachment( (int) $swatch_id );
media_ok( ! is_wp_error( $sampled ), 'sample runs' );
media_ok( is_array( $sampled ) && ! empty( $sampled['swatches'][0]['hex'] ) && '#e00000' === $sampled['swatches'][0]['hex'], 'solid red buckets to #e00000' );
media_ok( is_array( $sampled ) && 100 === (int) $sampled['swatches'][0]['share'], 'solid red fills the board' );
media_ok( is_array( $sampled ) && false !== strpos( (string) $sampled['note'], 'Pocket Tools Red Swatch' ), 'swatch note names the file' );

media_ok( function_exists( 'imagecreatetruecolor' ), 'gd can paint a missing fixture' );
$miss_im = imagecreatetruecolor( 8, 8 );
$miss_c  = imagecolorallocate( $miss_im, 0, 0, 0 );
imagefill( $miss_im, 0, 0, $miss_c );
ob_start();
imagepng( $miss_im );
$miss_png = ob_get_clean();
imagedestroy( $miss_im );
media_ok( is_string( $miss_png ) && '' !== $miss_png, 'painted a missing png' );
$miss_bits = wp_upload_bits( 'pt-missing.png', null, $miss_png );
media_ok( empty( $miss_bits['error'] ), 'uploaded the missing fixture' );
$miss_id = wp_insert_attachment(
	array(
		'post_mime_type' => 'image/png',
		'post_title'     => 'Pocket Tools Missing File',
		'post_status'    => 'inherit',
	),
	$miss_bits['file']
);
media_ok( $miss_id > 0, 'missing attachment id' );
wp_update_attachment_metadata( (int) $miss_id, wp_generate_attachment_metadata( (int) $miss_id, $miss_bits['file'] ) );
media_ok( ! attachment_is_missing( (int) $miss_id ), 'fixture is on disk before unlink' );
media_ok( is_string( $miss_bits['file'] ) && unlink( $miss_bits['file'] ), 'unlinked the original' );
clearstatcache();
media_ok( attachment_is_missing( (int) $miss_id ), 'original is gone' );
$miss_listed = 0;
$miss_note   = '';
$preview_miss = missing_images();
if ( is_array( $preview_miss ) ) {
	foreach ( $preview_miss['items'] as $row ) {
		if ( (int) $row['id'] === (int) $miss_id ) {
			$miss_listed = 1;
			$miss_note   = (string) $row['note'];
		}
	}
}
media_ok( 1 === $miss_listed, 'missing image is on the board' );
media_ok( false !== strpos( $miss_note, 'Pocket Tools Missing File' ), 'missing note names the file' );
$missing_req  = new \WP_REST_Request( 'GET', '/pocket-tools/v1/missing' );
$missing_rest = rest_do_request( $missing_req );
media_ok( 200 === $missing_rest->get_status(), 'editor can list missing files' );

media_ok( function_exists( 'imagecreatetruecolor' ), 'gd can paint a sizes fixture' );
$size_im = imagecreatetruecolor( 320, 240 );
$size_c  = imagecolorallocate( $size_im, 0, 80, 160 );
imagefill( $size_im, 0, 0, $size_c );
ob_start();
imagepng( $size_im );
$size_png = ob_get_clean();
imagedestroy( $size_im );
media_ok( is_string( $size_png ) && '' !== $size_png, 'painted a 320×240 png' );
$size_bits = wp_upload_bits( 'pt-sizes.png', null, $size_png );
media_ok( empty( $size_bits['error'] ), 'uploaded the sizes fixture' );
$size_id = wp_insert_attachment(
	array(
		'post_mime_type' => 'image/png',
		'post_title'     => 'Pocket Tools Size Chart',
		'post_status'    => 'inherit',
	),
	$size_bits['file']
);
media_ok( $size_id > 0, 'sizes attachment id' );
wp_update_attachment_metadata( (int) $size_id, wp_generate_attachment_metadata( (int) $size_id, $size_bits['file'] ) );
$sized = attachment_sizes( (int) $size_id );
media_ok( ! is_wp_error( $sized ), 'sizes run' );
media_ok( is_array( $sized ) && ! empty( $sized['sizes'][0]['key'] ) && 'full' === $sized['sizes'][0]['key'], 'original is first' );
media_ok( is_array( $sized ) && 320 === (int) $sized['sizes'][0]['width'] && 240 === (int) $sized['sizes'][0]['height'], 'original is 320×240' );
media_ok( is_array( $sized ) && false !== strpos( (string) $sized['note'], 'Pocket Tools Size Chart' ), 'sizes note names the file' );
media_ok( is_wp_error( attachment_sizes( 0 ) ), 'empty sizes is rejected' );
$size_listed = 0;
$preview_size = size_preview();
if ( is_array( $preview_size ) ) {
	foreach ( $preview_size['items'] as $row ) {
		if ( (int) $row['id'] === (int) $size_id ) {
			$size_listed = 1;
		}
	}
}
media_ok( 1 === $size_listed, 'size chart is on the board' );
$size_req = new \WP_REST_Request( 'POST', '/pocket-tools/v1/sizes' );
$size_req->set_param( 'id', (int) $size_id );
$size_rest = rest_do_request( $size_req );
media_ok( 200 === $size_rest->get_status(), 'editor can list sizes over rest' );
$size_list_req  = new \WP_REST_Request( 'GET', '/pocket-tools/v1/size-list' );
$size_list_rest = rest_do_request( $size_list_req );
media_ok( 200 === $size_list_rest->get_status(), 'editor can list size images' );

media_ok( function_exists( 'imagecreatetruecolor' ), 'gd can paint a rebuild fixture' );
$rb_im = imagecreatetruecolor( 480, 320 );
$rb_c  = imagecolorallocate( $rb_im, 40, 120, 80 );
imagefill( $rb_im, 0, 0, $rb_c );
ob_start();
imagepng( $rb_im );
$rb_png = ob_get_clean();
imagedestroy( $rb_im );
media_ok( is_string( $rb_png ) && '' !== $rb_png, 'painted a 480×320 png' );
$rb_bits = wp_upload_bits( 'pt-rebuild.png', null, $rb_png );
media_ok( empty( $rb_bits['error'] ), 'uploaded the rebuild fixture' );
$rb_id = wp_insert_attachment(
	array(
		'post_mime_type' => 'image/png',
		'post_title'     => 'Pocket Tools Rebuild Shot',
		'post_status'    => 'inherit',
	),
	$rb_bits['file']
);
media_ok( $rb_id > 0, 'rebuild attachment id' );
wp_update_attachment_metadata( (int) $rb_id, wp_generate_attachment_metadata( (int) $rb_id, $rb_bits['file'] ) );
media_ok( is_wp_error( rebuild_attachment( 0 ) ), 'empty rebuild is rejected' );
$rebuilt = rebuild_attachment( (int) $rb_id );
media_ok( ! is_wp_error( $rebuilt ), 'rebuild run' );
media_ok( is_array( $rebuilt ) && (int) $rebuilt['sizes'] >= 1, 'rebuild counts sizes' );
media_ok( is_array( $rebuilt ) && 480 === (int) $rebuilt['width'] && 320 === (int) $rebuilt['height'], 'rebuild keeps 480×320' );
media_ok( file_exists( $rb_bits['file'] ), 'original rebuild file stays on disk' );
media_ok( is_array( $rebuilt ) && false !== strpos( (string) $rebuilt['note'], 'Pocket Tools Rebuild Shot' ), 'rebuild note names the file' );
media_ok( is_array( $rebuilt ) && false !== strpos( (string) $rebuilt['note'], 'Original stayed' ), 'rebuild note keeps the original' );
$rb_listed = 0;
$preview_rb = size_preview();
if ( is_array( $preview_rb ) ) {
	foreach ( $preview_rb['items'] as $row ) {
		if ( (int) $row['id'] === (int) $rb_id ) {
			$rb_listed = 1;
		}
	}
}
media_ok( 1 === $rb_listed, 'rebuild shot is on the board' );
$rb_req = new \WP_REST_Request( 'POST', '/pocket-tools/v1/rebuild' );
$rb_req->set_param( 'id', (int) $rb_id );
$rb_rest = rest_do_request( $rb_req );
media_ok( 200 === $rb_rest->get_status(), 'editor can rebuild over rest' );
$rb_list_req  = new \WP_REST_Request( 'GET', '/pocket-tools/v1/rebuild-list' );
$rb_list_rest = rest_do_request( $rb_list_req );
media_ok( 200 === $rb_list_rest->get_status(), 'editor can list rebuild images' );

media_ok( array( 40, 60, 80, 90 ) === ladder_steps(), 'ladder has four JPEG qualities' );
media_ok( 50 === ladder_pct( 50, 100 ), 'ladder percent is a ratio' );
media_ok( 0 === ladder_pct( 10, 0 ), 'empty original has no percent' );
media_ok( function_exists( 'imagecreatetruecolor' ), 'gd can paint a ladder fixture' );
$ld_im = imagecreatetruecolor( 64, 64 );
$ld_c  = imagecolorallocate( $ld_im, 180, 40, 90 );
imagefill( $ld_im, 0, 0, $ld_c );
ob_start();
imagepng( $ld_im );
$ld_png = ob_get_clean();
imagedestroy( $ld_im );
media_ok( is_string( $ld_png ) && '' !== $ld_png, 'painted a 64×64 png' );
$ld_bits = wp_upload_bits( 'pt-ladder.png', null, $ld_png );
media_ok( empty( $ld_bits['error'] ), 'uploaded the ladder fixture' );
$ld_id = wp_insert_attachment(
	array(
		'post_mime_type' => 'image/png',
		'post_title'     => 'Pocket Tools Ladder Shot',
		'post_status'    => 'inherit',
	),
	$ld_bits['file']
);
media_ok( $ld_id > 0, 'ladder attachment id' );
wp_update_attachment_metadata( (int) $ld_id, wp_generate_attachment_metadata( (int) $ld_id, $ld_bits['file'] ) );
$ld_bytes = (int) filesize( $ld_bits['file'] );
media_ok( is_wp_error( ladder_attachment( 0 ) ), 'empty ladder is rejected' );
$laddered = ladder_attachment( (int) $ld_id );
media_ok( ! is_wp_error( $laddered ), 'ladder run' );
media_ok( is_array( $laddered ) && 4 === count( $laddered['rungs'] ), 'ladder has four rungs' );
media_ok( is_array( $laddered ) && 40 === (int) $laddered['rungs'][0]['quality'], 'first rung is JPEG 40' );
media_ok( is_array( $laddered ) && 90 === (int) $laddered['rungs'][3]['quality'], 'last rung is JPEG 90' );
media_ok( file_exists( $ld_bits['file'] ) && $ld_bytes === (int) filesize( $ld_bits['file'] ), 'original ladder file stays the same size' );
media_ok( is_array( $laddered ) && false !== strpos( (string) $laddered['note'], 'Pocket Tools Ladder Shot' ), 'ladder note names the file' );
media_ok( is_array( $laddered ) && false !== strpos( (string) $laddered['note'], 'Original stayed' ), 'ladder note keeps the original' );
media_ok( false !== strpos( ladder_rung_note( array( 'quality' => 40, 'bytes' => 12, 'pct' => 10 ) ), 'JPEG' ), 'rung note names JPEG' );
$ld_listed = 0;
$preview_ld = size_preview();
if ( is_array( $preview_ld ) ) {
	foreach ( $preview_ld['items'] as $row ) {
		if ( (int) $row['id'] === (int) $ld_id ) {
			$ld_listed = 1;
		}
	}
}
media_ok( 1 === $ld_listed, 'ladder shot is on the board' );
$ld_req = new \WP_REST_Request( 'POST', '/pocket-tools/v1/ladder' );
$ld_req->set_param( 'id', (int) $ld_id );
$ld_rest = rest_do_request( $ld_req );
media_ok( 200 === $ld_rest->get_status(), 'editor can run the ladder over rest' );
$ld_list_req  = new \WP_REST_Request( 'GET', '/pocket-tools/v1/ladder-list' );
$ld_list_rest = rest_do_request( $ld_list_req );
media_ok( 200 === $ld_list_rest->get_status(), 'editor can list ladder images' );
media_ok( function_exists( 'imagecreatetruecolor' ), 'gd can paint a jpeg fixture' );
$jp_im = imagecreatetruecolor( 48, 32 );
$jp_c  = imagecolorallocate( $jp_im, 30, 90, 160 );
imagefill( $jp_im, 0, 0, $jp_c );
ob_start();
imagepng( $jp_im );
$jp_png = ob_get_clean();
imagedestroy( $jp_im );
media_ok( is_string( $jp_png ) && '' !== $jp_png, 'painted a 48×32 png' );
$jp_bits = wp_upload_bits( 'pt-jpeg.png', null, $jp_png );
media_ok( empty( $jp_bits['error'] ), 'uploaded the jpeg fixture' );
$jp_id = wp_insert_attachment(
	array(
		'post_mime_type' => 'image/png',
		'post_title'     => 'Pocket Tools Jpeg Shot',
		'post_status'    => 'inherit',
	),
	$jp_bits['file']
);
media_ok( $jp_id > 0, 'jpeg attachment id' );
wp_update_attachment_metadata( (int) $jp_id, wp_generate_attachment_metadata( (int) $jp_id, $jp_bits['file'] ) );
$jp_bytes = (int) filesize( $jp_bits['file'] );
media_ok( is_wp_error( jpeg_attachment( 0 ) ), 'empty jpeg copy is rejected' );
$copied = jpeg_attachment( (int) $jp_id, 60 );
media_ok( ! is_wp_error( $copied ), 'jpeg copy run' );
media_ok( is_array( $copied ) && (int) $copied['id'] > 0 && (int) $copied['id'] !== (int) $jp_id, 'jpeg copy is a new attachment' );
media_ok( is_array( $copied ) && 60 === (int) $copied['quality'], 'jpeg copy keeps quality 60' );
media_ok( is_array( $copied ) && 'image/jpeg' === (string) $copied['mime'], 'jpeg copy is image/jpeg' );
media_ok( file_exists( $jp_bits['file'] ) && $jp_bytes === (int) filesize( $jp_bits['file'] ), 'original jpeg source stays the same size' );
media_ok( is_array( $copied ) && false !== strpos( (string) $copied['note'], 'Pocket Tools Jpeg Shot' ), 'jpeg note names the file' );
media_ok( is_array( $copied ) && false !== strpos( (string) $copied['note'], 'Original stayed' ), 'jpeg note keeps the original' );
$jp_listed = 0;
$preview_jp = size_preview();
if ( is_array( $preview_jp ) ) {
	foreach ( $preview_jp['items'] as $row ) {
		if ( (int) $row['id'] === (int) $jp_id ) {
			$jp_listed = 1;
		}
	}
}
media_ok( 1 === $jp_listed, 'jpeg shot is on the board' );
$jp_req = new \WP_REST_Request( 'POST', '/pocket-tools/v1/jpeg' );
$jp_req->set_param( 'id', (int) $jp_id );
$jp_req->set_param( 'quality', 75 );
$jp_rest = rest_do_request( $jp_req );
media_ok( 200 === $jp_rest->get_status(), 'editor can copy jpeg over rest' );
$jp_list_req  = new \WP_REST_Request( 'GET', '/pocket-tools/v1/jpeg-list' );
$jp_list_rest = rest_do_request( $jp_list_req );
media_ok( 200 === $jp_list_rest->get_status(), 'editor can list jpeg images' );
media_ok( function_exists( 'imagecreatetruecolor' ), 'gd can gray a fixture' );
$gr_im = imagecreatetruecolor( 48, 32 );
$gr_c  = imagecolorallocate( $gr_im, 200, 40, 40 );
imagefill( $gr_im, 0, 0, $gr_c );
ob_start();
imagepng( $gr_im );
$gr_png = ob_get_clean();
imagedestroy( $gr_im );
media_ok( is_string( $gr_png ) && '' !== $gr_png, 'painted a 48×32 gray fixture' );
$gr_bits = wp_upload_bits( 'pt-gray.png', null, $gr_png );
media_ok( empty( $gr_bits['error'] ), 'uploaded the gray fixture' );
$gr_id = wp_insert_attachment(
	array(
		'post_mime_type' => 'image/png',
		'post_title'     => 'Pocket Tools Gray Shot',
		'post_status'    => 'inherit',
	),
	$gr_bits['file']
);
media_ok( $gr_id > 0, 'gray attachment id' );
wp_update_attachment_metadata( (int) $gr_id, wp_generate_attachment_metadata( (int) $gr_id, $gr_bits['file'] ) );
$gr_bytes = (int) filesize( $gr_bits['file'] );
media_ok( is_wp_error( gray_attachment( 0 ) ), 'empty grayscale copy is rejected' );
$grayed = gray_attachment( (int) $gr_id );
media_ok( ! is_wp_error( $grayed ), 'grayscale copy run' );
media_ok( is_array( $grayed ) && (int) $grayed['id'] > 0 && (int) $grayed['id'] !== (int) $gr_id, 'grayscale copy is a new attachment' );
media_ok( is_array( $grayed ) && 'image/png' === (string) $grayed['mime'], 'png grayscale stays png' );
media_ok( file_exists( $gr_bits['file'] ) && $gr_bytes === (int) filesize( $gr_bits['file'] ), 'original gray source stays the same size' );
media_ok( is_array( $grayed ) && false !== strpos( (string) $grayed['note'], 'Pocket Tools Gray Shot' ), 'gray note names the file' );
media_ok( is_array( $grayed ) && false !== strpos( (string) $grayed['note'], 'Original stayed' ), 'gray note keeps the original' );
$gr_listed = 0;
$preview_gr = size_preview();
if ( is_array( $preview_gr ) ) {
	foreach ( $preview_gr['items'] as $row ) {
		if ( (int) $row['id'] === (int) $gr_id ) {
			$gr_listed = 1;
		}
	}
}
media_ok( 1 === $gr_listed, 'gray shot is on the board' );
$gr_req = new \WP_REST_Request( 'POST', '/pocket-tools/v1/gray' );
$gr_req->set_param( 'id', (int) $gr_id );
$gr_rest = rest_do_request( $gr_req );
media_ok( 200 === $gr_rest->get_status(), 'editor can copy grayscale over rest' );
$gr_list_req  = new \WP_REST_Request( 'GET', '/pocket-tools/v1/gray-list' );
$gr_list_rest = rest_do_request( $gr_list_req );
media_ok( 200 === $gr_list_rest->get_status(), 'editor can list grayscale images' );
media_ok( is_wp_error( sample_attachment( 0 ) ), 'empty sample is rejected' );
$swatch_listed = 0;
$preview_swatch = swatch_preview();
if ( is_array( $preview_swatch ) ) {
	foreach ( $preview_swatch['items'] as $row ) {
		if ( (int) $row['id'] === (int) $swatch_id ) {
			$swatch_listed = 1;
		}
	}
}
media_ok( 1 === $swatch_listed, 'red swatch is on the board' );
$swatch_req = new \WP_REST_Request( 'POST', '/pocket-tools/v1/swatches' );
$swatch_req->set_param( 'id', (int) $swatch_id );
$swatch_rest = rest_do_request( $swatch_req );
media_ok( 200 === $swatch_rest->get_status(), 'editor can sample over rest' );
$swatch_list_req  = new \WP_REST_Request( 'GET', '/pocket-tools/v1/swatch-list' );
$swatch_list_rest = rest_do_request( $swatch_list_req );
media_ok( 200 === $swatch_list_rest->get_status(), 'editor can list sampler images' );

$trashed = trash_unused_attachment( (int) $lonely );
media_ok( ! is_wp_error( $trashed ) && ! empty( $trashed['trashed'] ), 'unused image can be trashed' );
media_ok( 'trash' === get_post_status( (int) $lonely ), 'lonely image is in the trash' );
$blocked = trash_unused_attachment( (int) $id );
media_ok( is_wp_error( $blocked ), 'used image is not trashed' );

media_ok( is_wp_error( reshape_attachment( (int) $id, 0, 0 ) ), 'empty reshape is rejected' );
media_ok( function_exists( 'imagecreatetruecolor' ), 'gd can paint a crop fixture' );
$canvas = imagecreatetruecolor( 8, 8 );
$fill   = imagecolorallocate( $canvas, 255, 0, 0 );
imagefill( $canvas, 0, 0, $fill );
ob_start();
imagepng( $canvas );
$png8 = ob_get_clean();
imagedestroy( $canvas );
media_ok( is_string( $png8 ) && '' !== $png8, 'painted an 8×8 png' );
$grid_bits = wp_upload_bits( 'pt-reshape-grid.png', null, $png8 );
media_ok( empty( $grid_bits['error'] ), 'uploaded the grid' );
$grid = wp_insert_attachment(
	array(
		'post_mime_type' => 'image/png',
		'post_title'     => 'reshape grid',
		'post_status'    => 'inherit',
	),
	$grid_bits['file']
);
media_ok( $grid > 0, 'grid attachment id' );
wp_update_attachment_metadata( (int) $grid, wp_generate_attachment_metadata( (int) $grid, $grid_bits['file'] ) );
$resized = reshape_attachment( (int) $grid, 4, 4 );
media_ok( ! is_wp_error( $resized ), 'resize works' );
media_ok( is_array( $resized ) && 4 === (int) $resized['width'] && 4 === (int) $resized['height'], 'resize is 4×4' );
media_ok( file_exists( $grid_bits['file'] ), 'original grid stays on disk' );
$cropped = reshape_attachment( (int) $grid, 0, 0, 0, 0, 2, 2 );
media_ok( ! is_wp_error( $cropped ), 'crop works' );
media_ok( is_array( $cropped ) && 2 === (int) $cropped['width'] && 2 === (int) $cropped['height'], 'crop is 2×2' );
$outside = reshape_attachment( (int) $grid, 0, 0, 7, 7, 4, 4 );
media_ok( is_wp_error( $outside ), 'crop outside the image is refused' );
$half_box = reshape_attachment( (int) $grid, 0, 0, 0, 0, 2, 0 );
media_ok( is_wp_error( $half_box ), 'half crop box is refused' );
$reshape_req = new \WP_REST_Request( 'POST', '/pocket-tools/v1/reshape' );
$reshape_req->set_param( 'id', (int) $grid );
$reshape_req->set_param( 'width', 4 );
$reshape_req->set_param( 'height', 4 );
$reshape_rest = rest_do_request( $reshape_req );
media_ok( 200 === $reshape_rest->get_status(), 'editor can reshape over rest' );

media_ok( 0 === sanitize_angle( 45 ), 'odd angles are ignored' );
media_ok( 90 === sanitize_angle( 90 ), 'quarter turns pass' );
media_ok( 'hv' === sanitize_flip( 'vh' ), 'flip vh becomes hv' );
media_ok( '' === sanitize_flip( 'nope' ), 'unknown flip is empty' );
media_ok( is_wp_error( rotate_attachment( (int) $grid, 0, '' ) ), 'empty rotate is rejected' );
$wide = imagecreatetruecolor( 8, 4 );
$teal = imagecolorallocate( $wide, 0, 140, 140 );
imagefill( $wide, 0, 0, $teal );
ob_start();
imagepng( $wide );
$png_wide = ob_get_clean();
imagedestroy( $wide );
media_ok( is_string( $png_wide ) && '' !== $png_wide, 'painted an 8×4 png' );
$spin_bits = wp_upload_bits( 'pt-rotate-wide.png', null, $png_wide );
media_ok( empty( $spin_bits['error'] ), 'uploaded the wide png' );
$spin = wp_insert_attachment(
	array(
		'post_mime_type' => 'image/png',
		'post_title'     => 'rotate wide',
		'post_status'    => 'inherit',
	),
	$spin_bits['file']
);
media_ok( $spin > 0, 'wide attachment id' );
wp_update_attachment_metadata( (int) $spin, wp_generate_attachment_metadata( (int) $spin, $spin_bits['file'] ) );
$turned = rotate_attachment( (int) $spin, 90, '' );
media_ok( ! is_wp_error( $turned ), 'rotate 90 works' );
media_ok( is_array( $turned ) && 4 === (int) $turned['width'] && 8 === (int) $turned['height'], 'rotate 90 swaps edges' );
$orig_size = getimagesize( $spin_bits['file'] );
media_ok( is_array( $orig_size ) && 8 === (int) $orig_size[0] && 4 === (int) $orig_size[1], 'original wide png stays 8×4' );
$flipped = rotate_attachment( (int) $spin, 0, 'h' );
media_ok( ! is_wp_error( $flipped ), 'flip horizontal works' );
media_ok( is_array( $flipped ) && 8 === (int) $flipped['width'] && 4 === (int) $flipped['height'], 'flip keeps 8×4' );
$rotate_req = new \WP_REST_Request( 'POST', '/pocket-tools/v1/rotate' );
$rotate_req->set_param( 'id', (int) $spin );
$rotate_req->set_param( 'angle', 180 );
$rotate_rest = rest_do_request( $rotate_req );
media_ok( 200 === $rotate_rest->get_status(), 'editor can rotate over rest' );

media_ok( function_exists( 'imagejpeg' ), 'gd can paint a jpeg fixture' );
$jpeg_im = imagecreatetruecolor( 8, 8 );
$blue    = imagecolorallocate( $jpeg_im, 0, 80, 160 );
imagefill( $jpeg_im, 0, 0, $blue );
ob_start();
imagejpeg( $jpeg_im, null, 90 );
$jpeg_bin = ob_get_clean();
imagedestroy( $jpeg_im );
$exif_payload = "Exif\0\0PocketTools";
$jpeg_exif    = "\xFF\xD8\xFF\xE1" . pack( 'n', strlen( $exif_payload ) + 2 ) . $exif_payload . substr( (string) $jpeg_bin, 2 );
$exif_bits    = wp_upload_bits( 'pt-exif.jpg', null, $jpeg_exif );
media_ok( empty( $exif_bits['error'] ), 'uploaded the tagged jpeg' );
media_ok( file_has_exif( $exif_bits['file'] ), 'fixture still has an Exif marker' );
$exif_id = wp_insert_attachment(
	array(
		'post_mime_type' => 'image/jpeg',
		'post_title'     => 'exif jpeg',
		'post_status'    => 'inherit',
	),
	$exif_bits['file']
);
media_ok( $exif_id > 0, 'exif attachment id' );
wp_update_attachment_metadata( (int) $exif_id, wp_generate_attachment_metadata( (int) $exif_id, $exif_bits['file'] ) );
$stripped = strip_attachment_meta( (int) $exif_id );
media_ok( ! is_wp_error( $stripped ), 'strip works' );
media_ok( is_array( $stripped ) && ! empty( $stripped['had'] ), 'strip saw the Exif marker' );
media_ok( is_array( $stripped ) && ! empty( $stripped['clean'] ), 'copy has no Exif marker' );
media_ok( file_exists( $exif_bits['file'] ) && file_has_exif( $exif_bits['file'] ), 'original jpeg keeps its Exif marker' );
$exif_req = new \WP_REST_Request( 'POST', '/pocket-tools/v1/exif' );
$exif_req->set_param( 'id', (int) $exif_id );
$exif_rest = rest_do_request( $exif_req );
media_ok( 200 === $exif_rest->get_status(), 'editor can strip over rest' );

$empty_paste = paste_image( array() );
media_ok( is_wp_error( $empty_paste ), 'empty paste is rejected' );
$txt_tmp = wp_tempnam( 'paste.txt' );
file_put_contents( $txt_tmp, 'hello' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- test fixture.
$txt_paste = paste_image(
	array(
		'name'     => 'hello.txt',
		'type'     => 'text/plain',
		'tmp_name' => $txt_tmp,
		'error'    => 0,
		'size'     => 5,
	)
);
media_ok( is_wp_error( $txt_paste ), 'text paste is rejected' );
$png_tmp = wp_tempnam( 'paste.png' );
file_put_contents( $png_tmp, $png ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- test fixture.
$pasted = paste_image(
	array(
		'name'     => 'Pocket Tools Paste Shot.png',
		'type'     => 'image/png',
		'tmp_name' => $png_tmp,
		'error'    => 0,
		'size'     => strlen( $png ),
	)
);
media_ok( ! is_wp_error( $pasted ), 'paste image works' );
media_ok( is_array( $pasted ) && $pasted['id'] > 0, 'paste attachment id' );
media_ok( is_array( $pasted ) && false !== strpos( (string) $pasted['url'], 'http' ), 'paste url' );
media_ok( is_array( $pasted ) && false !== strpos( (string) $pasted['note'], 'Saved' ), 'paste note names the file' );
$paste_req = new \WP_REST_Request( 'POST', '/pocket-tools/v1/paste' );
$paste_tmp = wp_tempnam( 'paste-rest.png' );
file_put_contents( $paste_tmp, $png ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- test fixture.
$paste_req->set_file_params(
	array(
		'file' => array(
			'name'     => 'paste-rest.png',
			'type'     => 'image/png',
			'tmp_name' => $paste_tmp,
			'error'    => 0,
			'size'     => strlen( $png ),
		),
	)
);
$paste_rest = rest_do_request( $paste_req );
media_ok( 200 === $paste_rest->get_status(), 'editor can paste over rest' );

$swap_im = imagecreatetruecolor( 32, 16 );
$swap_c  = imagecolorallocate( $swap_im, 10, 80, 160 );
imagefill( $swap_im, 0, 0, $swap_c );
ob_start();
imagepng( $swap_im );
$swap_png = ob_get_clean();
imagedestroy( $swap_im );
media_ok( is_string( $swap_png ) && '' !== $swap_png, 'painted a replace fixture' );
$swap_bits = wp_upload_bits( 'pt-replace-old.png', null, $swap_png );
media_ok( empty( $swap_bits['error'] ), 'uploaded the replace fixture' );
$swap_id = wp_insert_attachment(
	array(
		'post_mime_type' => 'image/png',
		'post_title'     => 'Pocket Tools Replace Shot',
		'post_status'    => 'inherit',
	),
	$swap_bits['file']
);
media_ok( $swap_id > 0, 'replace attachment id' );
wp_update_attachment_metadata( (int) $swap_id, wp_generate_attachment_metadata( (int) $swap_id, $swap_bits['file'] ) );
$empty_replace = replace_attachment( (int) $swap_id, array() );
media_ok( is_wp_error( $empty_replace ), 'empty replace is rejected' );
$txt_rep = wp_tempnam( 'replace.txt' );
file_put_contents( $txt_rep, 'hello' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- test fixture.
$bad_replace = replace_attachment(
	(int) $swap_id,
	array(
		'name'     => 'hello.txt',
		'type'     => 'text/plain',
		'tmp_name' => $txt_rep,
		'error'    => 0,
		'size'     => 5,
	)
);
media_ok( is_wp_error( $bad_replace ), 'text replace is rejected' );
$new_im = imagecreatetruecolor( 8, 8 );
$new_c  = imagecolorallocate( $new_im, 200, 20, 20 );
imagefill( $new_im, 0, 0, $new_c );
ob_start();
imagepng( $new_im );
$new_png = ob_get_clean();
imagedestroy( $new_im );
$new_tmp = wp_tempnam( 'replace.png' );
file_put_contents( $new_tmp, $new_png ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- test fixture.
$replaced = replace_attachment(
	(int) $swap_id,
	array(
		'name'     => 'pt-replace-new.png',
		'type'     => 'image/png',
		'tmp_name' => $new_tmp,
		'error'    => 0,
		'size'     => strlen( $new_png ),
	)
);
media_ok( ! is_wp_error( $replaced ), 'replace image works' );
media_ok( is_array( $replaced ) && (int) $replaced['id'] === (int) $swap_id, 'replace keeps the id' );
media_ok( is_array( $replaced ) && 8 === (int) $replaced['width'] && 8 === (int) $replaced['height'], 'replace is 8×8' );
media_ok( is_array( $replaced ) && false !== strpos( (string) $replaced['note'], 'Same library ID' ), 'replace note keeps the id' );
media_ok( ! file_exists( $swap_bits['file'] ), 'old original is gone' );
$replace_req = new \WP_REST_Request( 'POST', '/pocket-tools/v1/replace' );
$replace_req->set_param( 'id', (int) $swap_id );
$rest_tmp = wp_tempnam( 'replace-rest.png' );
file_put_contents( $rest_tmp, $new_png ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- test fixture.
$replace_req->set_file_params(
	array(
		'file' => array(
			'name'     => 'replace-rest.png',
			'type'     => 'image/png',
			'tmp_name' => $rest_tmp,
			'error'    => 0,
			'size'     => strlen( $new_png ),
		),
	)
);
$replace_rest = rest_do_request( $replace_req );
media_ok( 200 === $replace_rest->get_status(), 'editor can replace over rest' );

media_ok( array() === sanitize_recipe_steps( array( 'nope', '', 0 ) ), 'unknown recipe steps drop' );
media_ok( array( 'rotate90', 'gray', 'jpeg', 'flip' ) === sanitize_recipe_steps( array( 'rotate90', 'gray', 'jpeg', 'flip', 'rotate90', 'webp' ) ), 'recipe steps stay unique and capped' );
media_ok( is_wp_error( recipe_preview( (int) $swap_id, array() ) ), 'empty recipe is rejected' );

$recipe_im = imagecreatetruecolor( 8, 4 );
$recipe_c  = imagecolorallocate( $recipe_im, 20, 140, 140 );
imagefill( $recipe_im, 0, 0, $recipe_c );
ob_start();
imagepng( $recipe_im );
$recipe_png = ob_get_clean();
imagedestroy( $recipe_im );
media_ok( is_string( $recipe_png ) && '' !== $recipe_png, 'painted a recipe fixture' );
$recipe_bits = wp_upload_bits( 'pt-recipe-wide.png', null, $recipe_png );
media_ok( empty( $recipe_bits['error'] ), 'uploaded the recipe fixture' );
$recipe_id = wp_insert_attachment(
	array(
		'post_mime_type' => 'image/png',
		'post_title'     => 'recipe wide',
		'post_status'    => 'inherit',
	),
	$recipe_bits['file']
);
media_ok( $recipe_id > 0, 'recipe attachment id' );
wp_update_attachment_metadata( (int) $recipe_id, wp_generate_attachment_metadata( (int) $recipe_id, $recipe_bits['file'] ) );
$orig_recipe = (int) filesize( $recipe_bits['file'] );
$preview     = recipe_preview( (int) $recipe_id, array( 'rotate90', 'gray' ) );
media_ok( ! is_wp_error( $preview ), 'recipe preview works' );
media_ok( is_array( $preview ) && 0 === (int) $preview['saved'], 'preview is not saved' );
media_ok( is_array( $preview ) && (int) $preview['id'] === (int) $recipe_id, 'preview keeps the source id' );
media_ok( is_array( $preview ) && 4 === (int) $preview['width'] && 8 === (int) $preview['height'], 'preview rotate is 4×8' );
media_ok( is_array( $preview ) && false !== strpos( (string) $preview['note'], 'Preview of' ), 'preview note names the dry-run' );
media_ok( is_array( $preview ) && 0 === strpos( (string) $preview['preview'], 'data:image/' ), 'preview thumb is a data image' );
media_ok( file_exists( $recipe_bits['file'] ) && (int) filesize( $recipe_bits['file'] ) === $orig_recipe, 'preview leaves the original' );
$orig_size = getimagesize( $recipe_bits['file'] );
media_ok( is_array( $orig_size ) && 8 === (int) $orig_size[0] && 4 === (int) $orig_size[1], 'preview original stays 8×4' );
$applied = recipe_attachment( (int) $recipe_id, array( 'rotate90', 'gray' ) );
media_ok( ! is_wp_error( $applied ), 'recipe save works' );
media_ok( is_array( $applied ) && (int) $applied['id'] !== (int) $recipe_id, 'recipe save is a new attachment' );
media_ok( is_array( $applied ) && 1 === (int) $applied['saved'], 'recipe save is marked saved' );
media_ok( is_array( $applied ) && (int) get_post_meta( (int) $applied['id'], META_RECIPE, true ) === (int) $recipe_id, 'recipe copy stores the source' );
media_ok( is_array( $applied ) && 4 === (int) $applied['width'] && 8 === (int) $applied['height'], 'saved rotate is 4×8' );
media_ok( is_array( $applied ) && false !== strpos( (string) $applied['note'], 'Saved recipe' ), 'save note names the copy' );
media_ok( file_exists( $recipe_bits['file'] ) && (int) filesize( $recipe_bits['file'] ) === $orig_recipe, 'save leaves the original' );
$not_copy = trash_recipe_attachment( (int) $recipe_id );
media_ok( is_wp_error( $not_copy ), 'original cannot be undone as a recipe' );
$undone = trash_recipe_attachment( (int) $applied['id'] );
media_ok( ! is_wp_error( $undone ), 'recipe undo works' );
media_ok( is_array( $undone ) && ! empty( $undone['trashed'] ), 'recipe copy is trashed' );
media_ok( 'trash' === get_post_status( (int) $applied['id'] ), 'recipe copy status is trash' );
$orig_post = get_post( (int) $recipe_id );
media_ok( $orig_post instanceof \WP_Post && 'inherit' === $orig_post->post_status, 'original stays in the library' );

$recipe_preview_req = new \WP_REST_Request( 'POST', '/pocket-tools/v1/recipe-preview' );
$recipe_preview_req->set_param( 'id', (int) $recipe_id );
$recipe_preview_req->set_param( 'steps', array( 'rotate90', 'gray' ) );
$recipe_preview_rest = rest_do_request( $recipe_preview_req );
media_ok( 200 === $recipe_preview_rest->get_status(), 'editor can preview a recipe over rest' );
$recipe_req = new \WP_REST_Request( 'POST', '/pocket-tools/v1/recipe' );
$recipe_req->set_param( 'id', (int) $recipe_id );
$recipe_req->set_param( 'steps', array( 'rotate90', 'gray' ) );
$recipe_rest = rest_do_request( $recipe_req );
media_ok( 200 === $recipe_rest->get_status(), 'editor can save a recipe over rest' );
$recipe_saved = $recipe_rest->get_data();
$recipe_undo_req = new \WP_REST_Request( 'POST', '/pocket-tools/v1/recipe-undo' );
$recipe_undo_req->set_param( 'id', is_array( $recipe_saved ) ? (int) $recipe_saved['id'] : 0 );
$recipe_undo_rest = rest_do_request( $recipe_undo_req );
media_ok( 200 === $recipe_undo_rest->get_status(), 'editor can undo a recipe over rest' );
$recipe_list_req = new \WP_REST_Request( 'GET', '/pocket-tools/v1/recipe-list' );
$recipe_list_rest = rest_do_request( $recipe_list_req );
media_ok( 200 === $recipe_list_rest->get_status(), 'editor can list recipe images over rest' );

$demo = seed_playground();
media_ok( (int) $demo['post_id'] > 0, 'playground seed published an image' );
wp_delete_post( (int) $demo['post_id'], true );

$pin_post = wp_insert_post(
	array(
		'post_title'   => 'Pocket Tools Pin Target',
		'post_status'  => 'publish',
		'post_content' => 'Pin target.',
		'post_name'    => 'pocket-tools-pin-target-php',
	)
);
media_ok( $pin_post > 0, 'published a pin target' );
$pin_preview = pin_preview( (int) $recipe_id, (int) $pin_post );
media_ok( ! is_wp_error( $pin_preview ), 'pin preview works' );
media_ok( is_array( $pin_preview ) && 0 === (int) $pin_preview['same'], 'preview is not already pinned' );
media_ok( is_array( $pin_preview ) && false !== strpos( (string) $pin_preview['note'], 'Preview' ), 'preview note names the dry-run' );
media_ok( 0 === (int) get_post_thumbnail_id( (int) $pin_post ), 'preview leaves the post empty' );
$pinned = pin_to_post( (int) $recipe_id, (int) $pin_post );
media_ok( ! is_wp_error( $pinned ), 'pin save works' );
media_ok( is_array( $pinned ) && 1 === (int) $pinned['saved'], 'pin save is marked saved' );
media_ok( (int) get_post_thumbnail_id( (int) $pin_post ) === (int) $recipe_id, 'pin sets the featured image' );
$pin_meta = get_post_meta( (int) $pin_post, META_PIN, true );
media_ok( is_array( $pin_meta ) && (int) $pin_meta['image'] === (int) $recipe_id, 'pin stores undo meta' );
media_ok( is_array( $pinned ) && false !== strpos( (string) $pinned['note'], 'Pinned' ), 'save note names the pin' );
$again = pin_to_post( (int) $recipe_id, (int) $pin_post );
media_ok( is_wp_error( $again ), 'already pinned is rejected' );
$pin_posts = pin_posts();
media_ok( ! is_wp_error( $pin_posts ), 'pin posts list works' );
$pin_hit = 0;
if ( is_array( $pin_posts ) ) {
	foreach ( $pin_posts['items'] as $item ) {
		if ( (int) $item['id'] === (int) $pin_post ) {
			$pin_hit = 1;
		}
	}
}
media_ok( 1 === $pin_hit, 'pin posts list includes the target' );
$pin_preview_req = new \WP_REST_Request( 'POST', '/pocket-tools/v1/pin-preview' );
$pin_preview_req->set_param( 'image', (int) $recipe_id );
$pin_preview_req->set_param( 'post', (int) $pin_post );
$pin_preview_rest = rest_do_request( $pin_preview_req );
media_ok( 200 === $pin_preview_rest->get_status(), 'editor can preview a pin over rest' );
$pin_undo_req = new \WP_REST_Request( 'POST', '/pocket-tools/v1/pin-undo' );
$pin_undo_req->set_param( 'post', (int) $pin_post );
$pin_undo_rest = rest_do_request( $pin_undo_req );
media_ok( 200 === $pin_undo_rest->get_status(), 'editor can undo a pin over rest' );
media_ok( 0 === (int) get_post_thumbnail_id( (int) $pin_post ), 'undo clears the featured image' );
media_ok( '' === get_post_meta( (int) $pin_post, META_PIN, true ), 'undo deletes pin meta' );
$pin_req = new \WP_REST_Request( 'POST', '/pocket-tools/v1/pin' );
$pin_req->set_param( 'image', (int) $recipe_id );
$pin_req->set_param( 'post', (int) $pin_post );
$pin_rest = rest_do_request( $pin_req );
media_ok( 200 === $pin_rest->get_status(), 'editor can pin over rest' );
$pin_list_req = new \WP_REST_Request( 'GET', '/pocket-tools/v1/pin-images' );
$pin_list_rest = rest_do_request( $pin_list_req );
media_ok( 200 === $pin_list_rest->get_status(), 'editor can list pin images over rest' );
$pin_posts_req = new \WP_REST_Request( 'GET', '/pocket-tools/v1/pin-posts' );
$pin_posts_rest = rest_do_request( $pin_posts_req );
media_ok( 200 === $pin_posts_rest->get_status(), 'editor can list pin posts over rest' );
$pin_undo_rest = rest_do_request( $pin_undo_req );
media_ok( 200 === $pin_undo_rest->get_status(), 'editor can undo the rest pin' );

$place_post = wp_insert_post(
	array(
		'post_title'   => 'Pocket Tools Place Target',
		'post_status'  => 'publish',
		'post_content' => 'Place target.',
		'post_name'    => 'pocket-tools-place-target-php',
	)
);
media_ok( $place_post > 0, 'published a place target' );
$place_preview = place_preview( (int) $recipe_id, (int) $place_post );
media_ok( ! is_wp_error( $place_preview ), 'place preview works' );
media_ok( is_array( $place_preview ) && 0 === (int) $place_preview['same'], 'preview is not already placed' );
media_ok( is_array( $place_preview ) && false !== strpos( (string) $place_preview['note'], 'Preview' ), 'preview note names the dry-run' );
media_ok( is_array( $place_preview ) && false !== strpos( (string) $place_preview['copy'], 'wp-image-' . (int) $recipe_id ), 'preview copy names the figure' );
media_ok( 'Place target.' === (string) get_post_field( 'post_content', (int) $place_post ), 'preview leaves the post empty of the figure' );
$placed = place_in_post( (int) $recipe_id, (int) $place_post );
media_ok( ! is_wp_error( $placed ), 'place save works' );
media_ok( is_array( $placed ) && 1 === (int) $placed['saved'], 'place save is marked saved' );
$placed_body = (string) get_post_field( 'post_content', (int) $place_post );
media_ok( place_has_image( $placed_body, (int) $recipe_id ), 'place appends the figure' );
$place_meta = get_post_meta( (int) $place_post, META_PLACE, true );
media_ok( is_array( $place_meta ) && (int) $place_meta['image'] === (int) $recipe_id, 'place stores undo meta' );
media_ok( is_array( $placed ) && false !== strpos( (string) $placed['note'], 'Placed' ), 'save note names the place' );
$place_again = place_in_post( (int) $recipe_id, (int) $place_post );
media_ok( is_wp_error( $place_again ), 'already placed is rejected' );
$place_posts = pin_posts();
media_ok( ! is_wp_error( $place_posts ), 'place posts list works' );
$place_hit = 0;
if ( is_array( $place_posts ) ) {
	foreach ( $place_posts['items'] as $item ) {
		if ( (int) $item['id'] === (int) $place_post ) {
			$place_hit = 1;
		}
	}
}
media_ok( 1 === $place_hit, 'place posts list includes the target' );
$place_preview_req = new \WP_REST_Request( 'POST', '/pocket-tools/v1/place-preview' );
$place_preview_req->set_param( 'image', (int) $recipe_id );
$place_preview_req->set_param( 'post', (int) $place_post );
$place_undo_req = new \WP_REST_Request( 'POST', '/pocket-tools/v1/place-undo' );
$place_undo_req->set_param( 'post', (int) $place_post );
$place_undo_rest = rest_do_request( $place_undo_req );
media_ok( 200 === $place_undo_rest->get_status(), 'editor can undo a place over rest' );
media_ok( 'Place target.' === (string) get_post_field( 'post_content', (int) $place_post ), 'undo restores the previous content' );
media_ok( '' === get_post_meta( (int) $place_post, META_PLACE, true ), 'undo deletes place meta' );
$place_preview_rest = rest_do_request( $place_preview_req );
media_ok( 200 === $place_preview_rest->get_status(), 'editor can preview a place over rest' );
$place_req = new \WP_REST_Request( 'POST', '/pocket-tools/v1/place' );
$place_req->set_param( 'image', (int) $recipe_id );
$place_req->set_param( 'post', (int) $place_post );
$place_rest = rest_do_request( $place_req );
media_ok( 200 === $place_rest->get_status(), 'editor can place over rest' );
$place_list_req = new \WP_REST_Request( 'GET', '/pocket-tools/v1/place-images' );
$place_list_rest = rest_do_request( $place_list_req );
media_ok( 200 === $place_list_rest->get_status(), 'editor can list place images over rest' );
$place_posts_req = new \WP_REST_Request( 'GET', '/pocket-tools/v1/place-posts' );
$place_posts_rest = rest_do_request( $place_posts_req );
media_ok( 200 === $place_posts_rest->get_status(), 'editor can list place posts over rest' );
$place_undo_rest = rest_do_request( $place_undo_req );
media_ok( 200 === $place_undo_rest->get_status(), 'editor can undo the rest place' );

$swap_shot_png = '';
if ( function_exists( 'imagecreatetruecolor' ) ) {
	$im = imagecreatetruecolor( 6, 6 );
	$c  = imagecolorallocate( $im, 200, 40, 80 );
	imagefill( $im, 0, 0, $c );
	ob_start();
	imagepng( $im );
	$swap_shot_png = (string) ob_get_clean();
	imagedestroy( $im );
}
$swap_shot_upload = wp_upload_bits( 'pt-swap-php.png', null, $swap_shot_png );
media_ok( empty( $swap_shot_upload['error'] ), 'uploaded a swap shot' );
$swap_shot = wp_insert_attachment(
	array(
		'post_mime_type' => 'image/png',
		'post_title'     => 'Pocket Tools Swap Shot PHP',
		'post_status'    => 'inherit',
	),
	$swap_shot_upload['file']
);
media_ok( $swap_shot > 0, 'inserted a swap shot' );
wp_update_attachment_metadata( (int) $swap_shot, wp_generate_attachment_metadata( (int) $swap_shot, $swap_shot_upload['file'] ) );
$swap_start = place_figure( (int) $recipe_id );
media_ok( '' !== $swap_start, 'swap target starts with a figure' );
$swap_target = wp_insert_post(
	array(
		'post_title'   => 'Pocket Tools Swap Target',
		'post_status'  => 'publish',
		'post_content' => "Swap target.\n\n" . $swap_start,
		'post_name'    => 'pocket-tools-swap-target-php',
	)
);
media_ok( $swap_target > 0, 'published a swap target' );
$swap_dry = swap_preview( (int) $swap_shot, (int) $swap_target );
media_ok( ! is_wp_error( $swap_dry ), 'swap preview works' );
media_ok( is_array( $swap_dry ) && 0 === (int) $swap_dry['same'], 'preview is not already that picture' );
media_ok( is_array( $swap_dry ) && false !== strpos( (string) $swap_dry['note'], 'Preview' ), 'preview note names the dry-run' );
media_ok( is_array( $swap_dry ) && false !== strpos( (string) $swap_dry['copy'], 'wp-image-' . (int) $swap_shot ), 'preview copy names the new figure' );
media_ok( false !== strpos( (string) get_post_field( 'post_content', (int) $swap_target ), 'wp-image-' . (int) $recipe_id ), 'preview leaves the original picture' );
$swapped = swap_in_post( (int) $swap_shot, (int) $swap_target );
media_ok( ! is_wp_error( $swapped ), 'swap save works' );
media_ok( is_array( $swapped ) && 1 === (int) $swapped['saved'], 'swap save is marked saved' );
$swapped_body = (string) get_post_field( 'post_content', (int) $swap_target );
$swapped_now  = swap_match( $swapped_body );
media_ok( array() !== $swapped_now && (int) $swapped_now['id'] === (int) $swap_shot, 'swap puts the new picture first' );
media_ok( false === strpos( $swapped_body, 'wp-image-' . (int) $recipe_id ), 'swap removes the original picture' );
$swap_meta = get_post_meta( (int) $swap_target, META_SWAP, true );
media_ok( is_array( $swap_meta ) && (int) $swap_meta['image'] === (int) $swap_shot, 'swap stores undo meta' );
media_ok( is_array( $swapped ) && false !== strpos( (string) $swapped['note'], 'Swapped' ), 'save note names the swap' );
$swap_again = swap_in_post( (int) $swap_shot, (int) $swap_target );
media_ok( is_wp_error( $swap_again ), 'already swapped is rejected' );
$swap_posts = swap_posts();
media_ok( ! is_wp_error( $swap_posts ), 'swap posts list works' );
$swap_hit = 0;
if ( is_array( $swap_posts ) ) {
	foreach ( $swap_posts['items'] as $item ) {
		if ( (int) $item['id'] === (int) $swap_target ) {
			$swap_hit = 1;
		}
	}
}
media_ok( 1 === $swap_hit, 'swap posts list includes the target' );
$swap_preview_req = new \WP_REST_Request( 'POST', '/pocket-tools/v1/swap-preview' );
$swap_preview_req->set_param( 'image', (int) $swap_shot );
$swap_preview_req->set_param( 'post', (int) $swap_target );
$swap_undo_req = new \WP_REST_Request( 'POST', '/pocket-tools/v1/swap-undo' );
$swap_undo_req->set_param( 'post', (int) $swap_target );
$swap_undo_rest = rest_do_request( $swap_undo_req );
media_ok( 200 === $swap_undo_rest->get_status(), 'editor can undo a swap over rest' );
media_ok( false !== strpos( (string) get_post_field( 'post_content', (int) $swap_target ), 'wp-image-' . (int) $recipe_id ), 'undo restores the original picture' );
media_ok( '' === get_post_meta( (int) $swap_target, META_SWAP, true ), 'undo deletes swap meta' );
$swap_preview_rest = rest_do_request( $swap_preview_req );
media_ok( 200 === $swap_preview_rest->get_status(), 'editor can preview a swap over rest' );
$swap_req = new \WP_REST_Request( 'POST', '/pocket-tools/v1/swap' );
$swap_req->set_param( 'image', (int) $swap_shot );
$swap_req->set_param( 'post', (int) $swap_target );
$swap_rest = rest_do_request( $swap_req );
media_ok( 200 === $swap_rest->get_status(), 'editor can swap over rest' );
$swap_list_req = new \WP_REST_Request( 'GET', '/pocket-tools/v1/swap-images' );
$swap_list_rest = rest_do_request( $swap_list_req );
media_ok( 200 === $swap_list_rest->get_status(), 'editor can list swap images over rest' );
$swap_posts_req = new \WP_REST_Request( 'GET', '/pocket-tools/v1/swap-posts' );
$swap_posts_rest = rest_do_request( $swap_posts_req );
media_ok( 200 === $swap_posts_rest->get_status(), 'editor can list swap posts over rest' );
$swap_undo_rest = rest_do_request( $swap_undo_req );
media_ok( 200 === $swap_undo_rest->get_status(), 'editor can undo the rest swap' );

$studio_png = '';
if ( function_exists( 'imagecreatetruecolor' ) ) {
	$im = imagecreatetruecolor( 8, 8 );
	$c  = imagecolorallocate( $im, 20, 180, 160 );
	imagefill( $im, 0, 0, $c );
	ob_start();
	imagepng( $im );
	$studio_png = (string) ob_get_clean();
	imagedestroy( $im );
}
media_ok( '' !== $studio_png, 'studio png' );
$studio_keep_upload = wp_upload_bits( 'pt-twin-keep-php.png', null, $studio_png );
media_ok( empty( $studio_keep_upload['error'] ), 'uploaded a twin keep' );
$studio_keep = wp_insert_attachment(
	array(
		'post_mime_type' => 'image/png',
		'post_title'     => 'Pocket Tools Twin Keep PHP',
		'post_status'    => 'inherit',
	),
	$studio_keep_upload['file']
);
media_ok( $studio_keep > 0, 'inserted a twin keep' );
wp_update_attachment_metadata( (int) $studio_keep, wp_generate_attachment_metadata( (int) $studio_keep, $studio_keep_upload['file'] ) );
$studio_extra_upload = wp_upload_bits( 'pt-twin-extra-php.png', null, $studio_png );
media_ok( empty( $studio_extra_upload['error'] ), 'uploaded a twin extra' );
$studio_extra = wp_insert_attachment(
	array(
		'post_mime_type' => 'image/png',
		'post_title'     => 'Pocket Tools Twin Extra PHP',
		'post_status'    => 'inherit',
	),
	$studio_extra_upload['file']
);
media_ok( $studio_extra > 0, 'inserted a twin extra' );
wp_update_attachment_metadata( (int) $studio_extra, wp_generate_attachment_metadata( (int) $studio_extra, $studio_extra_upload['file'] ) );
$studio = twin_groups();
media_ok( ! is_wp_error( $studio ), 'twin scan runs' );
$studio_hit = 0;
if ( is_array( $studio ) ) {
	foreach ( $studio['groups'] as $group ) {
		$gids = array();
		foreach ( $group['items'] as $item ) {
			$gids[] = (int) $item['id'];
		}
		if ( in_array( (int) $studio_keep, $gids, true ) && in_array( (int) $studio_extra, $gids, true ) ) {
			$studio_hit = 1;
		}
	}
}
media_ok( 1 === $studio_hit, 'identical unused twins share a studio set' );
$both = twin_preview( array( (int) $studio_keep, (int) $studio_extra ) );
media_ok( is_wp_error( $both ), 'studio keeps at least one copy' );
$dry = twin_preview( array( (int) $studio_extra ) );
media_ok( ! is_wp_error( $dry ), 'studio preview works' );
media_ok( is_array( $dry ) && false !== strpos( (string) $dry['note'], 'Preview' ), 'preview note names the dry-run' );
media_ok( is_array( $dry ) && false !== strpos( (string) $dry['copy'], 'Twin Extra' ), 'preview copy names the extra' );
$extra_post = get_post( (int) $studio_extra );
media_ok( $extra_post instanceof \WP_Post && 'inherit' === $extra_post->post_status, 'preview leaves the extra' );
$kept = twin_keep( array( (int) $studio_extra ) );
media_ok( ! is_wp_error( $kept ), 'studio keep works' );
$extra_trashed = get_post( (int) $studio_extra );
media_ok( $extra_trashed instanceof \WP_Post && 'trash' === $extra_trashed->post_status, 'extra goes to trash' );
$keep_post = get_post( (int) $studio_keep );
media_ok( $keep_post instanceof \WP_Post && 'inherit' === $keep_post->post_status, 'keep stays in the library' );
$undone = twin_undo();
media_ok( ! is_wp_error( $undone ), 'studio undo works' );
$extra_back = get_post( (int) $studio_extra );
media_ok( $extra_back instanceof \WP_Post && 'inherit' === $extra_back->post_status, 'undo restores the extra' );
$twins_req = new \WP_REST_Request( 'GET', '/pocket-tools/v1/twins' );
$twins_rest = rest_do_request( $twins_req );
media_ok( 200 === $twins_rest->get_status(), 'editor can list twins over rest' );
$twins_preview_req = new \WP_REST_Request( 'POST', '/pocket-tools/v1/twins-preview' );
$twins_preview_req->set_param( 'ids', array( (int) $studio_extra ) );
$twins_preview_rest = rest_do_request( $twins_preview_req );
media_ok( 200 === $twins_preview_rest->get_status(), 'editor can preview twins over rest' );
$twins_keep_req = new \WP_REST_Request( 'POST', '/pocket-tools/v1/twins' );
$twins_keep_req->set_param( 'ids', array( (int) $studio_extra ) );
$twins_keep_rest = rest_do_request( $twins_keep_req );
media_ok( 200 === $twins_keep_rest->get_status(), 'editor can trash extras over rest' );
$twins_undo_req = new \WP_REST_Request( 'POST', '/pocket-tools/v1/twins-undo' );
$twins_undo_rest = rest_do_request( $twins_undo_req );
media_ok( 200 === $twins_undo_rest->get_status(), 'editor can undo twins over rest' );

wp_set_current_user( 0 );
$guest = sideload_url( 'https://example.com/pt.png' );
media_ok( is_wp_error( $guest ), 'guest cannot sideload' );
$guest_alt = save_image_alt( (int) $silent, 'nope' );
media_ok( is_wp_error( $guest_alt ), 'guest cannot save alt' );
$guest_batch = batch_images( array( (int) $id ), 'compress', 40 );
media_ok( is_wp_error( $guest_batch ), 'guest cannot batch' );
$guest_rest = rest_do_request( $request );
media_ok( 401 === $guest_rest->get_status() || 403 === $guest_rest->get_status(), 'guest cannot hit batch route' );
$guest_dup = duplicate_groups();
media_ok( is_wp_error( $guest_dup ), 'guest cannot scan duplicates' );
$guest_dup_rest = rest_do_request( $dup_req );
media_ok( 401 === $guest_dup_rest->get_status() || 403 === $guest_dup_rest->get_status(), 'guest cannot hit duplicates route' );
$guest_unused = unused_images();
media_ok( is_wp_error( $guest_unused ), 'guest cannot scan unused' );
$guest_unused_rest = rest_do_request( $unused_req );
media_ok( 401 === $guest_unused_rest->get_status() || 403 === $guest_unused_rest->get_status(), 'guest cannot hit unused route' );
$guest_reshape = reshape_attachment( (int) $grid, 4, 4 );
media_ok( is_wp_error( $guest_reshape ), 'guest cannot reshape' );
$guest_reshape_rest = rest_do_request( $reshape_req );
media_ok( 401 === $guest_reshape_rest->get_status() || 403 === $guest_reshape_rest->get_status(), 'guest cannot hit reshape route' );
$guest_exif = strip_attachment_meta( (int) $exif_id );
media_ok( is_wp_error( $guest_exif ), 'guest cannot strip metadata' );
$guest_exif_rest = rest_do_request( $exif_req );
media_ok( 401 === $guest_exif_rest->get_status() || 403 === $guest_exif_rest->get_status(), 'guest cannot hit exif route' );
$guest_rotate = rotate_attachment( (int) $spin, 90, '' );
media_ok( is_wp_error( $guest_rotate ), 'guest cannot rotate' );
$guest_rotate_rest = rest_do_request( $rotate_req );
media_ok( 401 === $guest_rotate_rest->get_status() || 403 === $guest_rotate_rest->get_status(), 'guest cannot hit rotate route' );
$guest_where = attachment_where_used( (int) $where_att );
media_ok( is_wp_error( $guest_where ), 'guest cannot look up where-used' );
$guest_where_rest = rest_do_request( $where_req );
media_ok( 401 === $guest_where_rest->get_status() || 403 === $guest_where_rest->get_status(), 'guest cannot hit where route' );
$guest_where_list = where_preview();
media_ok( is_wp_error( $guest_where_list ), 'guest cannot list used images' );
$guest_list_rest = rest_do_request( new \WP_REST_Request( 'GET', '/pocket-tools/v1/where-list' ) );
media_ok( 401 === $guest_list_rest->get_status() || 403 === $guest_list_rest->get_status(), 'guest cannot hit where-list route' );
$guest_weight = heaviest_images();
media_ok( is_wp_error( $guest_weight ), 'guest cannot list heaviest files' );
$guest_weight_rest = rest_do_request( $weight_req );
media_ok( 401 === $guest_weight_rest->get_status() || 403 === $guest_weight_rest->get_status(), 'guest cannot hit weight route' );
$guest_swatch = sample_attachment( (int) $swatch_id );
media_ok( is_wp_error( $guest_swatch ), 'guest cannot sample colours' );
$guest_swatch_rest = rest_do_request( $swatch_req );
media_ok( 401 === $guest_swatch_rest->get_status() || 403 === $guest_swatch_rest->get_status(), 'guest cannot hit swatches route' );
$guest_swatch_list = swatch_preview();
media_ok( is_wp_error( $guest_swatch_list ), 'guest cannot list sampler images' );
$guest_swatch_list_rest = rest_do_request( $swatch_list_req );
media_ok( 401 === $guest_swatch_list_rest->get_status() || 403 === $guest_swatch_list_rest->get_status(), 'guest cannot hit swatch-list route' );
$guest_missing = missing_images();
media_ok( is_wp_error( $guest_missing ), 'guest cannot list missing files' );
$guest_missing_rest = rest_do_request( $missing_req );
media_ok( 401 === $guest_missing_rest->get_status() || 403 === $guest_missing_rest->get_status(), 'guest cannot hit missing route' );
$guest_sizes = attachment_sizes( (int) $size_id );
media_ok( is_wp_error( $guest_sizes ), 'guest cannot inspect sizes' );
$guest_sizes_rest = rest_do_request( $size_req );
media_ok( 401 === $guest_sizes_rest->get_status() || 403 === $guest_sizes_rest->get_status(), 'guest cannot hit sizes route' );
$guest_size_list = size_preview();
media_ok( is_wp_error( $guest_size_list ), 'guest cannot list size images' );
$guest_size_list_rest = rest_do_request( $size_list_req );
media_ok( 401 === $guest_size_list_rest->get_status() || 403 === $guest_size_list_rest->get_status(), 'guest cannot hit size-list route' );
$guest_rebuild = rebuild_attachment( (int) $rb_id );
media_ok( is_wp_error( $guest_rebuild ), 'guest cannot rebuild sizes' );
$guest_rebuild_rest = rest_do_request( $rb_req );
media_ok( 401 === $guest_rebuild_rest->get_status() || 403 === $guest_rebuild_rest->get_status(), 'guest cannot hit rebuild route' );
$guest_rebuild_list_rest = rest_do_request( $rb_list_req );
media_ok( 401 === $guest_rebuild_list_rest->get_status() || 403 === $guest_rebuild_list_rest->get_status(), 'guest cannot hit rebuild-list route' );
$guest_ladder = ladder_attachment( (int) $ld_id );
media_ok( is_wp_error( $guest_ladder ), 'guest cannot run the ladder' );
$guest_ladder_rest = rest_do_request( $ld_req );
media_ok( 401 === $guest_ladder_rest->get_status() || 403 === $guest_ladder_rest->get_status(), 'guest cannot hit ladder route' );
$guest_ladder_list_rest = rest_do_request( $ld_list_req );
media_ok( 401 === $guest_ladder_list_rest->get_status() || 403 === $guest_ladder_list_rest->get_status(), 'guest cannot hit ladder-list route' );
$guest_jpeg = jpeg_attachment( (int) $jp_id );
media_ok( is_wp_error( $guest_jpeg ), 'guest cannot copy jpeg' );
$guest_jpeg_rest = rest_do_request( $jp_req );
media_ok( 401 === $guest_jpeg_rest->get_status() || 403 === $guest_jpeg_rest->get_status(), 'guest cannot hit jpeg route' );
$guest_jpeg_list_rest = rest_do_request( $jp_list_req );
media_ok( 401 === $guest_jpeg_list_rest->get_status() || 403 === $guest_jpeg_list_rest->get_status(), 'guest cannot hit jpeg-list route' );
$guest_gray = gray_attachment( (int) $gr_id );
media_ok( is_wp_error( $guest_gray ), 'guest cannot copy grayscale' );
$guest_gray_rest = rest_do_request( $gr_req );
media_ok( 401 === $guest_gray_rest->get_status() || 403 === $guest_gray_rest->get_status(), 'guest cannot hit gray route' );
$guest_gray_list_rest = rest_do_request( $gr_list_req );
media_ok( 401 === $guest_gray_list_rest->get_status() || 403 === $guest_gray_list_rest->get_status(), 'guest cannot hit gray-list route' );
$guest_paste = paste_image(
	array(
		'name'     => 'guest.png',
		'type'     => 'image/png',
		'tmp_name' => $png_tmp,
		'error'    => 0,
		'size'     => strlen( $png ),
	)
);
media_ok( is_wp_error( $guest_paste ), 'guest cannot paste' );
$guest_paste_rest = rest_do_request( $paste_req );
media_ok( 401 === $guest_paste_rest->get_status() || 403 === $guest_paste_rest->get_status(), 'guest cannot hit paste route' );
$guest_replace = replace_attachment(
	(int) $swap_id,
	array(
		'name'     => 'guest.png',
		'type'     => 'image/png',
		'tmp_name' => $png_tmp,
		'error'    => 0,
		'size'     => strlen( $png ),
	)
);
media_ok( is_wp_error( $guest_replace ), 'guest cannot replace' );
$guest_replace_rest = rest_do_request( $replace_req );
media_ok( 401 === $guest_replace_rest->get_status() || 403 === $guest_replace_rest->get_status(), 'guest cannot hit replace route' );
$guest_replace_list = size_preview();
media_ok( is_wp_error( $guest_replace_list ), 'guest cannot list replace images' );
$guest_replace_list_rest = rest_do_request( new \WP_REST_Request( 'GET', '/pocket-tools/v1/replace-list' ) );
media_ok( 401 === $guest_replace_list_rest->get_status() || 403 === $guest_replace_list_rest->get_status(), 'guest cannot hit replace-list route' );
$guest_recipe = recipe_preview( (int) $recipe_id, array( 'rotate90', 'gray' ) );
media_ok( is_wp_error( $guest_recipe ), 'guest cannot preview a recipe' );
$guest_recipe_save = recipe_attachment( (int) $recipe_id, array( 'rotate90', 'gray' ) );
media_ok( is_wp_error( $guest_recipe_save ), 'guest cannot save a recipe' );
$guest_recipe_undo = trash_recipe_attachment( is_array( $recipe_saved ) ? (int) $recipe_saved['id'] : 0 );
media_ok( is_wp_error( $guest_recipe_undo ), 'guest cannot undo a recipe' );
$guest_recipe_rest = rest_do_request( $recipe_preview_req );
media_ok( 401 === $guest_recipe_rest->get_status() || 403 === $guest_recipe_rest->get_status(), 'guest cannot hit recipe-preview route' );
$guest_recipe_save_rest = rest_do_request( $recipe_req );
media_ok( 401 === $guest_recipe_save_rest->get_status() || 403 === $guest_recipe_save_rest->get_status(), 'guest cannot hit recipe route' );
$guest_recipe_undo_rest = rest_do_request( $recipe_undo_req );
media_ok( 401 === $guest_recipe_undo_rest->get_status() || 403 === $guest_recipe_undo_rest->get_status(), 'guest cannot hit recipe-undo route' );
$guest_recipe_list_rest = rest_do_request( $recipe_list_req );
media_ok( 401 === $guest_recipe_list_rest->get_status() || 403 === $guest_recipe_list_rest->get_status(), 'guest cannot hit recipe-list route' );
$guest_pin = pin_preview( (int) $recipe_id, (int) $pin_post );
media_ok( is_wp_error( $guest_pin ), 'guest cannot preview a pin' );
$guest_pin_save = pin_to_post( (int) $recipe_id, (int) $pin_post );
media_ok( is_wp_error( $guest_pin_save ), 'guest cannot pin' );
$guest_pin_undo = pin_undo( (int) $pin_post );
media_ok( is_wp_error( $guest_pin_undo ), 'guest cannot undo a pin' );
$guest_pin_posts = pin_posts();
media_ok( is_wp_error( $guest_pin_posts ), 'guest cannot list pin posts' );
$guest_pin_preview_rest = rest_do_request( $pin_preview_req );
media_ok( 401 === $guest_pin_preview_rest->get_status() || 403 === $guest_pin_preview_rest->get_status(), 'guest cannot hit pin-preview route' );
$guest_pin_rest = rest_do_request( $pin_req );
media_ok( 401 === $guest_pin_rest->get_status() || 403 === $guest_pin_rest->get_status(), 'guest cannot hit pin route' );
$guest_pin_undo_rest = rest_do_request( $pin_undo_req );
media_ok( 401 === $guest_pin_undo_rest->get_status() || 403 === $guest_pin_undo_rest->get_status(), 'guest cannot hit pin-undo route' );
$guest_pin_list_rest = rest_do_request( $pin_list_req );
media_ok( 401 === $guest_pin_list_rest->get_status() || 403 === $guest_pin_list_rest->get_status(), 'guest cannot hit pin-images route' );
$guest_pin_posts_rest = rest_do_request( $pin_posts_req );
media_ok( 401 === $guest_pin_posts_rest->get_status() || 403 === $guest_pin_posts_rest->get_status(), 'guest cannot hit pin-posts route' );
$guest_place = place_preview( (int) $recipe_id, (int) $place_post );
media_ok( is_wp_error( $guest_place ), 'guest cannot preview a place' );
$guest_place_save = place_in_post( (int) $recipe_id, (int) $place_post );
media_ok( is_wp_error( $guest_place_save ), 'guest cannot place' );
$guest_place_undo = place_undo( (int) $place_post );
media_ok( is_wp_error( $guest_place_undo ), 'guest cannot undo a place' );
$guest_place_preview_rest = rest_do_request( $place_preview_req );
media_ok( 401 === $guest_place_preview_rest->get_status() || 403 === $guest_place_preview_rest->get_status(), 'guest cannot hit place-preview route' );
$guest_place_rest = rest_do_request( $place_req );
media_ok( 401 === $guest_place_rest->get_status() || 403 === $guest_place_rest->get_status(), 'guest cannot hit place route' );
$guest_place_undo_rest = rest_do_request( $place_undo_req );
media_ok( 401 === $guest_place_undo_rest->get_status() || 403 === $guest_place_undo_rest->get_status(), 'guest cannot hit place-undo route' );
$guest_place_list_rest = rest_do_request( $place_list_req );
media_ok( 401 === $guest_place_list_rest->get_status() || 403 === $guest_place_list_rest->get_status(), 'guest cannot hit place-images route' );
$guest_place_posts_rest = rest_do_request( $place_posts_req );
media_ok( 401 === $guest_place_posts_rest->get_status() || 403 === $guest_place_posts_rest->get_status(), 'guest cannot hit place-posts route' );
$guest_swap = swap_preview( (int) $swap_shot, (int) $swap_target );
media_ok( is_wp_error( $guest_swap ), 'guest cannot preview a swap' );
$guest_swap_save = swap_in_post( (int) $swap_shot, (int) $swap_target );
media_ok( is_wp_error( $guest_swap_save ), 'guest cannot swap' );
$guest_swap_undo = swap_undo( (int) $swap_target );
media_ok( is_wp_error( $guest_swap_undo ), 'guest cannot undo a swap' );
$guest_swap_posts = swap_posts();
media_ok( is_wp_error( $guest_swap_posts ), 'guest cannot list swap posts' );
$guest_swap_preview_rest = rest_do_request( $swap_preview_req );
media_ok( 401 === $guest_swap_preview_rest->get_status() || 403 === $guest_swap_preview_rest->get_status(), 'guest cannot hit swap-preview route' );
$guest_swap_rest = rest_do_request( $swap_req );
media_ok( 401 === $guest_swap_rest->get_status() || 403 === $guest_swap_rest->get_status(), 'guest cannot hit swap route' );
$guest_swap_undo_rest = rest_do_request( $swap_undo_req );
media_ok( 401 === $guest_swap_undo_rest->get_status() || 403 === $guest_swap_undo_rest->get_status(), 'guest cannot hit swap-undo route' );
$guest_swap_list_rest = rest_do_request( $swap_list_req );
media_ok( 401 === $guest_swap_list_rest->get_status() || 403 === $guest_swap_list_rest->get_status(), 'guest cannot hit swap-images route' );
$guest_swap_posts_rest = rest_do_request( $swap_posts_req );
media_ok( 401 === $guest_swap_posts_rest->get_status() || 403 === $guest_swap_posts_rest->get_status(), 'guest cannot hit swap-posts route' );
$guest_twins = twin_groups();
media_ok( is_wp_error( $guest_twins ), 'guest cannot scan twins' );
$guest_twins_preview = twin_preview( array( (int) $studio_extra ) );
media_ok( is_wp_error( $guest_twins_preview ), 'guest cannot preview twins' );
$guest_twins_keep = twin_keep( array( (int) $studio_extra ) );
media_ok( is_wp_error( $guest_twins_keep ), 'guest cannot trash extras' );
$guest_twins_undo = twin_undo();
media_ok( is_wp_error( $guest_twins_undo ), 'guest cannot undo twins' );
$guest_twins_rest = rest_do_request( $twins_req );
media_ok( 401 === $guest_twins_rest->get_status() || 403 === $guest_twins_rest->get_status(), 'guest cannot hit twins route' );
$guest_twins_preview_rest = rest_do_request( $twins_preview_req );
media_ok( 401 === $guest_twins_preview_rest->get_status() || 403 === $guest_twins_preview_rest->get_status(), 'guest cannot hit twins-preview route' );
$guest_twins_keep_rest = rest_do_request( $twins_keep_req );
media_ok( 401 === $guest_twins_keep_rest->get_status() || 403 === $guest_twins_keep_rest->get_status(), 'guest cannot hit twins keep route' );
$guest_twins_undo_rest = rest_do_request( $twins_undo_req );
media_ok( 401 === $guest_twins_undo_rest->get_status() || 403 === $guest_twins_undo_rest->get_status(), 'guest cannot hit twins-undo route' );

$failed = (int) $GLOBALS['pocket_tools_test_failures'];
echo esc_html( $failed ? 'MEDIA PHP FAILED' : 'MEDIA PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
