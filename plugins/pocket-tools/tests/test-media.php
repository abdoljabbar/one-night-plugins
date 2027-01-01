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

wp_set_current_user( 0 );
$guest = sideload_url( 'https://example.com/pt.png' );
media_ok( is_wp_error( $guest ), 'guest cannot sideload' );
$guest_alt = save_image_alt( (int) $silent, 'nope' );
media_ok( is_wp_error( $guest_alt ), 'guest cannot save alt' );
$guest_batch = batch_images( array( (int) $id ), 'compress', 40 );
media_ok( is_wp_error( $guest_batch ), 'guest cannot batch' );
$guest_rest = rest_do_request( $request );
media_ok( 401 === $guest_rest->get_status() || 403 === $guest_rest->get_status(), 'guest cannot hit batch route' );

$failed = (int) $GLOBALS['pocket_tools_test_failures'];
echo esc_html( $failed ? 'MEDIA PHP FAILED' : 'MEDIA PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
