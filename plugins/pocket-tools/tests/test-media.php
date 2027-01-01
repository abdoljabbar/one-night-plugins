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

$trashed = trash_unused_attachment( (int) $lonely );
media_ok( ! is_wp_error( $trashed ) && ! empty( $trashed['trashed'] ), 'unused image can be trashed' );
media_ok( 'trash' === get_post_status( (int) $lonely ), 'lonely image is in the trash' );
$blocked = trash_unused_attachment( (int) $id );
media_ok( is_wp_error( $blocked ), 'used image is not trashed' );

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

$failed = (int) $GLOBALS['pocket_tools_test_failures'];
echo esc_html( $failed ? 'MEDIA PHP FAILED' : 'MEDIA PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
