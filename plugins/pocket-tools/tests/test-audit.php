<?php
/**
 * Content-link and SEO desk, including caps and a guest REST denial.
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
function audit_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['pocket_tools_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

$jabbar = get_user_by( 'login', 'jabbar' );
$maya   = get_user_by( 'login', 'maya' );
wp_set_current_user( (int) $jabbar->ID );

ob_start();
render_page();
$html = ob_get_clean();
audit_ok( false !== strpos( $html, 'id="pt-copy-desk"' ), 'copy desk wraps the auditor' );
audit_ok( false !== strpos( $html, 'id="pt-audit"' ), 'audit card' );

load_media_api();
$png = '';
if ( function_exists( 'imagecreatetruecolor' ) ) {
	$im = imagecreatetruecolor( 8, 8 );
	$c  = imagecolorallocate( $im, 80, 40, 160 );
	imagefill( $im, 0, 0, $c );
	ob_start();
	imagepng( $im );
	$png = (string) ob_get_clean();
	imagedestroy( $im );
}
audit_ok( '' !== $png, 'audit png' );
$upload = wp_upload_bits( 'pt-audit-php.png', null, $png );
audit_ok( empty( $upload['error'] ), 'uploaded an audit image' );
$image = wp_insert_attachment(
	array(
		'post_mime_type' => 'image/png',
		'post_title'     => 'Pocket Tools Audit Pixel PHP',
		'post_status'    => 'inherit',
	),
	$upload['file']
);
audit_ok( $image > 0, 'inserted an audit image' );
wp_update_attachment_metadata( (int) $image, wp_generate_attachment_metadata( (int) $image, $upload['file'] ) );
update_post_meta( (int) $image, '_wp_attachment_image_alt', 'Audit pixel' );
$src  = wp_get_attachment_url( (int) $image );
$body = '<p>A quiet paragraph for the excerpt.</p><p><a href="#">empty pointer</a></p><p><img class="wp-image-' . (int) $image . '" src="' . esc_url( (string) $src ) . '" /></p>';
$post = wp_insert_post(
	array(
		'post_title'   => 'Pocket Tools Audit Target PHP',
		'post_status'  => 'publish',
		'post_excerpt' => '',
		'post_name'    => 'pocket-tools-audit-target-php',
		'post_content' => $body,
	)
);
audit_ok( $post > 0, 'published an audit target' );
delete_post_thumbnail( (int) $post );
delete_post_meta( (int) $post, '_thumbnail_id' );

$report = audit_post_report( (int) $post );
audit_ok( ! is_wp_error( $report ), 'audit report works' );
$codes = array();
if ( is_array( $report ) ) {
	foreach ( $report['issues'] as $issue ) {
		$codes[] = (string) $issue['code'];
	}
}
audit_ok( array( 'alt', 'href', 'excerpt', 'thumb' ) === $codes, 'report lists local issues' );

$listed = audit_posts();
$hit    = 0;
if ( is_array( $listed ) ) {
	foreach ( $listed['items'] as $item ) {
		if ( (int) $item['id'] === (int) $post ) {
			$hit = 1;
		}
	}
}
audit_ok( 1 === $hit, 'audit board lists the target' );

$dry = audit_preview( (int) $post, array( 'alt', 'href', 'excerpt', 'thumb' ) );
audit_ok( ! is_wp_error( $dry ), 'audit preview works' );
audit_ok( is_array( $dry ) && false !== strpos( (string) $dry['note'], 'Preview' ), 'preview note names the dry-run' );
audit_ok( '' === (string) get_post_field( 'post_excerpt', (int) $post ), 'preview leaves the excerpt empty' );
audit_ok( 0 === (int) get_post_thumbnail_id( (int) $post ), 'preview leaves the featured image empty' );
audit_ok( false !== strpos( (string) get_post_field( 'post_content', (int) $post ), 'href="#"' ), 'preview leaves the empty link' );

$kept = audit_keep( (int) $post, array( 'alt', 'href', 'excerpt', 'thumb' ) );
audit_ok( ! is_wp_error( $kept ), 'audit save works' );
$fixed = (string) get_post_field( 'post_content', (int) $post );
audit_ok( false !== strpos( $fixed, 'alt="Audit pixel"' ), 'save fills alternative text' );
audit_ok( false === strpos( $fixed, 'href="#"' ), 'save unwraps the empty link' );
audit_ok( false !== strpos( $fixed, 'empty pointer' ), 'save keeps the link text' );
audit_ok( '' !== trim( (string) get_post_field( 'post_excerpt', (int) $post ) ), 'save writes an excerpt' );
audit_ok( (int) get_post_thumbnail_id( (int) $post ) === (int) $image, 'save pins the content image' );
$meta = get_post_meta( (int) $post, META_AUDIT, true );
audit_ok( is_array( $meta ) && isset( $meta['hash'] ), 'save stores undo meta' );

$again = audit_keep( (int) $post, array( 'alt', 'href', 'excerpt', 'thumb' ) );
audit_ok( is_wp_error( $again ), 'already clean is rejected' );

$undo = audit_undo( (int) $post );
audit_ok( ! is_wp_error( $undo ), 'audit undo works' );
audit_ok( false !== strpos( (string) get_post_field( 'post_content', (int) $post ), 'href="#"' ), 'undo restores the empty link' );
audit_ok( '' === trim( (string) get_post_field( 'post_excerpt', (int) $post ) ), 'undo restores the empty excerpt' );
audit_ok( 0 === (int) get_post_thumbnail_id( (int) $post ), 'undo restores the missing featured image' );
audit_ok( '' === get_post_meta( (int) $post, META_AUDIT, true ), 'undo deletes audit meta' );

$preview_req = new \WP_REST_Request( 'POST', '/pocket-tools/v1/audit-preview' );
$preview_req->set_param( 'post', (int) $post );
$preview_req->set_param( 'codes', array( 'alt', 'href', 'excerpt', 'thumb' ) );
$keep_req = new \WP_REST_Request( 'POST', '/pocket-tools/v1/audit' );
$keep_req->set_param( 'post', (int) $post );
$keep_req->set_param( 'codes', array( 'alt', 'href', 'excerpt', 'thumb' ) );
$undo_req = new \WP_REST_Request( 'POST', '/pocket-tools/v1/audit-undo' );
$undo_req->set_param( 'post', (int) $post );
$list_req = new \WP_REST_Request( 'GET', '/pocket-tools/v1/audit-posts' );

wp_set_current_user( (int) $maya->ID );
$editor_list = rest_do_request( $list_req );
audit_ok( 200 === $editor_list->get_status(), 'editor can list audit posts over rest' );
$editor_preview = rest_do_request( $preview_req );
audit_ok( 200 === $editor_preview->get_status(), 'editor can preview an audit over rest' );
$editor_keep = rest_do_request( $keep_req );
audit_ok( 200 === $editor_keep->get_status(), 'editor can audit over rest' );
$editor_undo = rest_do_request( $undo_req );
audit_ok( 200 === $editor_undo->get_status(), 'editor can undo an audit over rest' );

wp_set_current_user( 0 );
$guest_list = rest_do_request( $list_req );
audit_ok( $guest_list->get_status() >= 401, 'guest cannot hit audit-posts route' );
$guest_preview = rest_do_request( $preview_req );
audit_ok( $guest_preview->get_status() >= 401, 'guest cannot hit audit-preview route' );
$guest_keep = rest_do_request( $keep_req );
audit_ok( $guest_keep->get_status() >= 401, 'guest cannot hit audit route' );
$guest_undo = rest_do_request( $undo_req );
audit_ok( $guest_undo->get_status() >= 401, 'guest cannot hit audit-undo route' );
$guest_fn = audit_posts();
audit_ok( is_wp_error( $guest_fn ), 'guest cannot scan the auditor' );

wp_set_current_user( (int) $jabbar->ID );
wp_delete_post( (int) $post, true );
wp_delete_attachment( (int) $image, true );

$failed = (int) $GLOBALS['pocket_tools_test_failures'];
echo esc_html( $failed ? 'AUDIT PHP FAILED' : 'AUDIT PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
