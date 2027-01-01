<?php
/**
 * Playground-only sample media. Never runs on a real install by itself.
 *
 * @package OneNight\PocketTools
 */

namespace OneNight\PocketTools;

defined( 'ABSPATH' ) || exit;

/**
 * Drop a tiny PNG in the library so the toolbox is not empty in Playground.
 *
 * @return array{post_id: int}
 */
function seed_playground(): array {
	load_media_api();
	$png = '';
	if ( function_exists( 'imagecreatetruecolor' ) ) {
		$im = imagecreatetruecolor( 4, 4 );
		$c  = imagecolorallocate( $im, 80, 40, 160 );
		imagefill( $im, 0, 0, $c );
		ob_start();
		imagepng( $im );
		$png = (string) ob_get_clean();
		imagedestroy( $im );
	}
	if ( '' === $png ) {
		return array(
			'post_id' => 0,
		);
	}
	$bits = wp_upload_bits( 'pocket-tools-demo.png', null, $png );
	$id   = 0;
	if ( empty( $bits['error'] ) && ! empty( $bits['file'] ) ) {
		$id = (int) wp_insert_attachment(
			array(
				'post_mime_type' => 'image/png',
				'post_title'     => 'Playground pixel',
				'post_status'    => 'inherit',
			),
			$bits['file']
		);
		if ( $id > 0 ) {
			wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $bits['file'] ) );
		}
	}
	$rev = (int) wp_insert_post(
		array(
			'post_title'   => 'Playground revision draft',
			'post_status'  => 'publish',
			'post_content' => "Alpha line.\nGamma new.",
		)
	);
	if ( $rev > 0 ) {
		wp_insert_post(
			array(
				'post_type'    => 'revision',
				'post_parent'  => $rev,
				'post_status'  => 'inherit',
				'post_title'   => 'Playground revision draft',
				'post_name'    => $rev . '-pt-rev',
				'post_content' => "Alpha line.\nBeta stays.",
			)
		);
		if ( $id > 0 ) {
			update_post_meta( $rev, '_thumbnail_id', $id );
			$twin = wp_upload_bits( 'pocket-tools-twin.png', null, $png );
			if ( empty( $twin['error'] ) && ! empty( $twin['file'] ) ) {
				$twin_id = (int) wp_insert_attachment(
					array(
						'post_mime_type' => 'image/png',
						'post_title'     => 'Playground twin extra',
						'post_status'    => 'inherit',
					),
					$twin['file']
				);
				if ( $twin_id > 0 ) {
					wp_update_attachment_metadata( $twin_id, wp_generate_attachment_metadata( $twin_id, $twin['file'] ) );
				}
			}
		}
		wp_insert_post(
			array(
				'post_title'   => 'Playground place target',
				'post_status'  => 'publish',
				'post_content' => 'A quiet post waiting for a picture.',
			)
		);
		wp_insert_post(
			array(
				'post_title'   => 'Playground outline target',
				'post_status'  => 'publish',
				'post_content' => '<h3>Quiet start</h3><p>A quiet paragraph for the outline.</p><h5>Too deep</h5>',
			)
		);
		wp_insert_post(
			array(
				'post_title'   => 'Playground stitch hub',
				'post_status'  => 'publish',
				'post_content' => '<p>A quiet paragraph for the hub.</p>',
			)
		);
		wp_insert_post(
			array(
				'post_title'   => 'Playground stitch orphan',
				'post_status'  => 'publish',
				'post_content' => '<p>A quiet paragraph waiting for a mention.</p>',
			)
		);
		set_transient( 'pocket_tools_pantry_demo', str_repeat( 'Quiet leftover jar. ', 240 ), DAY_IN_SECONDS );
	}

	return array(
		'post_id' => $id,
	);
}
