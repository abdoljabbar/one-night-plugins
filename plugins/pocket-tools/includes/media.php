<?php
/**
 * Compress, WebP, and sideload. Always through WordPress image/media APIs.
 *
 * @package OneNight\PocketTools
 */

namespace OneNight\PocketTools;

defined( 'ABSPATH' ) || exit;

/**
 * Admin media helpers are not loaded on REST by default.
 */
function load_media_api(): void {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
}

/**
 * @param int $attachment_id Attachment.
 */
function can_edit_attachment( int $attachment_id ): bool {
	if ( $attachment_id <= 0 ) {
		return false;
	}
	if ( ! current_user_can( 'upload_files' ) ) {
		return false;
	}
	return current_user_can( 'edit_post', $attachment_id );
}

/**
 * Clamp JPEG/WebP quality to a range the image editor understands.
 *
 * @param int $quality Incoming quality.
 */
function clamp_quality( int $quality ): int {
	if ( $quality < 10 ) {
		return 10;
	}
	if ( $quality > 95 ) {
		return 95;
	}
	return $quality;
}

/**
 * Save a new attachment from an editor result.
 *
 * @param array  $saved Editor save() result.
 * @param int    $parent_id Parent attachment.
 * @param string $title Title.
 * @return array{id: int, url: string, bytes: int}|\WP_Error
 */
function insert_saved_image( array $saved, int $parent_id, string $title ) {
	if ( empty( $saved['path'] ) || empty( $saved['file'] ) ) {
		return new \WP_Error( 'pocket_tools_image', __( 'The image editor did not write a file.', 'pocket-tools' ), array( 'status' => 500 ) );
	}
	$path = (string) $saved['path'];
	$mime = isset( $saved['mime-type'] ) ? (string) $saved['mime-type'] : '';
	$id   = wp_insert_attachment(
		array(
			'post_mime_type' => $mime,
			'post_title'     => $title,
			'post_content'   => '',
			'post_status'    => 'inherit',
			'post_parent'    => $parent_id,
		),
		$path,
		$parent_id
	);
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	$meta = wp_generate_attachment_metadata( (int) $id, $path );
	wp_update_attachment_metadata( (int) $id, $meta );
	$bytes = file_exists( $path ) ? (int) filesize( $path ) : 0;
	return array(
		'id'    => (int) $id,
		'url'   => (string) wp_get_attachment_url( (int) $id ),
		'bytes' => $bytes,
	);
}

/**
 * @param int $attachment_id Source image.
 * @param int $quality       10–95.
 * @return array{id: int, url: string, bytes: int}|\WP_Error
 */
function compress_attachment( int $attachment_id, int $quality ) {
	if ( ! can_edit_attachment( $attachment_id ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot edit that file.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	load_media_api();
	$file = get_attached_file( $attachment_id );
	if ( ! is_string( $file ) || ! file_exists( $file ) || ! wp_attachment_is_image( $attachment_id ) ) {
		return new \WP_Error( 'pocket_tools_image', __( 'That attachment is not an image.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$quality = clamp_quality( $quality );
	$editor  = wp_get_image_editor( $file );
	if ( is_wp_error( $editor ) ) {
		return $editor;
	}
	$editor->set_quality( $quality );
	$dir   = dirname( $file );
	$base  = pathinfo( $file, PATHINFO_FILENAME ) . '-q' . $quality . '.' . pathinfo( $file, PATHINFO_EXTENSION );
	$dest  = trailingslashit( $dir ) . wp_unique_filename( $dir, $base );
	$saved = $editor->save( $dest );
	if ( is_wp_error( $saved ) ) {
		return $saved;
	}
	$title = get_the_title( $attachment_id ) . ' ' . sprintf(
		/* translators: %s: quality percent */
		__( '(quality %s)', 'pocket-tools' ),
		(string) $quality
	);
	return insert_saved_image( $saved, $attachment_id, $title );
}

/**
 * @param int $attachment_id Source image.
 * @param int $quality       10–95.
 * @return array{id: int, url: string, bytes: int}|\WP_Error
 */
function webp_attachment( int $attachment_id, int $quality ) {
	if ( ! can_edit_attachment( $attachment_id ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot edit that file.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	load_media_api();
	if ( ! wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) ) ) {
		return new \WP_Error( 'pocket_tools_webp', __( 'This server cannot write WebP.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$file = get_attached_file( $attachment_id );
	if ( ! is_string( $file ) || ! file_exists( $file ) || ! wp_attachment_is_image( $attachment_id ) ) {
		return new \WP_Error( 'pocket_tools_image', __( 'That attachment is not an image.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$quality = clamp_quality( $quality );
	$editor  = wp_get_image_editor( $file );
	if ( is_wp_error( $editor ) ) {
		return $editor;
	}
	$editor->set_quality( $quality );
	$dir   = dirname( $file );
	$base  = pathinfo( $file, PATHINFO_FILENAME ) . '.webp';
	$dest  = trailingslashit( $dir ) . wp_unique_filename( $dir, $base );
	$saved = $editor->save( $dest, 'image/webp' );
	if ( is_wp_error( $saved ) ) {
		return $saved;
	}
	$title = get_the_title( $attachment_id ) . ' WebP';
	return insert_saved_image( $saved, $attachment_id, $title );
}

/**
 * @param array{title?: string, quality?: int, bytes?: int} $item Payload.
 */
function jpeg_note( array $item ): string {
	$title   = isset( $item['title'] ) ? (string) $item['title'] : '';
	$quality = isset( $item['quality'] ) ? (int) $item['quality'] : 0;
	$bytes   = isset( $item['bytes'] ) ? (int) $item['bytes'] : 0;
	return sprintf(
		/* translators: 1: attachment title, 2: JPEG quality, 3: formatted bytes */
		__( '%1$s · JPEG %2$s · %3$s. Original stayed.', 'pocket-tools' ),
		$title,
		number_format_i18n( $quality ),
		format_bytes( $bytes )
	);
}

/**
 * Write a JPEG copy into the library. The original attachment stays.
 *
 * @param int $attachment_id Source image.
 * @param int $quality       10–95.
 * @return array{id: int, url: string, bytes: int, quality: int, mime: string, note: string}|\WP_Error
 */
function jpeg_attachment( int $attachment_id, int $quality = 82 ) {
	if ( ! can_edit_attachment( $attachment_id ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot edit that file.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	load_media_api();
	if ( ! wp_image_editor_supports( array( 'mime_type' => 'image/jpeg' ) ) ) {
		return new \WP_Error( 'pocket_tools_jpeg', __( 'This server cannot write JPEG.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$file = get_attached_file( $attachment_id );
	if ( ! is_string( $file ) || ! file_exists( $file ) || ! wp_attachment_is_image( $attachment_id ) ) {
		return new \WP_Error( 'pocket_tools_image', __( 'That attachment is not an image.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$original = (int) filesize( $file );
	$quality  = clamp_quality( $quality );
	$editor   = wp_get_image_editor( $file );
	if ( is_wp_error( $editor ) ) {
		return $editor;
	}
	$editor->set_quality( $quality );
	$dir   = dirname( $file );
	$base  = pathinfo( $file, PATHINFO_FILENAME ) . '-jpg' . $quality . '.jpg';
	$dest  = trailingslashit( $dir ) . wp_unique_filename( $dir, $base );
	$saved = $editor->save( $dest, 'image/jpeg' );
	if ( is_wp_error( $saved ) ) {
		return $saved;
	}
	if ( is_array( $saved ) && empty( $saved['mime-type'] ) ) {
		$saved['mime-type'] = 'image/jpeg';
	}
	$title = get_the_title( $attachment_id ) . ' ' . sprintf(
		/* translators: %s: quality percent */
		__( '(JPEG %s)', 'pocket-tools' ),
		(string) $quality
	);
	$inserted = insert_saved_image( $saved, $attachment_id, $title );
	if ( is_wp_error( $inserted ) ) {
		return $inserted;
	}
	if ( ! file_exists( $file ) || (int) filesize( $file ) !== $original ) {
		return new \WP_Error( 'pocket_tools_file', __( 'The original left the disk. That should not happen.', 'pocket-tools' ), array( 'status' => 500 ) );
	}
	$mime        = get_post_mime_type( (int) $inserted['id'] );
	$out         = array(
		'id'      => (int) $inserted['id'],
		'url'     => (string) $inserted['url'],
		'bytes'   => (int) $inserted['bytes'],
		'quality' => $quality,
		'mime'    => is_string( $mime ) ? $mime : 'image/jpeg',
		'note'    => '',
	);
	$out['note'] = jpeg_note(
		array(
			'title'   => get_the_title( $attachment_id ),
			'quality' => $quality,
			'bytes'   => (int) $inserted['bytes'],
		)
	);
	return $out;
}

/**
 * @param array{title?: string, bytes?: int} $item Payload.
 */
function gray_note( array $item ): string {
	$title = isset( $item['title'] ) ? (string) $item['title'] : '';
	$bytes = isset( $item['bytes'] ) ? (int) $item['bytes'] : 0;
	return sprintf(
		/* translators: 1: attachment title, 2: formatted bytes */
		__( '%1$s · grayscale · %2$s. Original stayed.', 'pocket-tools' ),
		$title,
		format_bytes( $bytes )
	);
}

/**
 * Write a grayscale copy. The original attachment stays in the library.
 *
 * @param int $attachment_id Source image.
 * @return array{id: int, url: string, bytes: int, mime: string, note: string}|\WP_Error
 */
function gray_attachment( int $attachment_id ) {
	if ( ! can_edit_attachment( $attachment_id ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot edit that file.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	load_media_api();
	$file = get_attached_file( $attachment_id );
	if ( ! is_string( $file ) || ! file_exists( $file ) || ! wp_attachment_is_image( $attachment_id ) ) {
		return new \WP_Error( 'pocket_tools_image', __( 'That attachment is not an image.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$original = (int) filesize( $file );
	$im       = gd_open_image( $file );
	if ( is_wp_error( $im ) ) {
		return $im;
	}
	if ( ! gd_to_gray( $im ) ) {
		imagedestroy( $im );
		return new \WP_Error( 'pocket_tools_gray', __( 'That image could not be turned gray.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$info = getimagesize( $file );
	$mime = ( is_array( $info ) && ! empty( $info['mime'] ) ) ? (string) $info['mime'] : 'image/jpeg';
	$dir  = dirname( $file );
	if ( 'image/png' === $mime ) {
		$base     = pathinfo( $file, PATHINFO_FILENAME ) . '-gray.png';
		$dest     = trailingslashit( $dir ) . wp_unique_filename( $dir, $base );
		$ok       = imagepng( $im, $dest );
		$out_mime = 'image/png';
	} else {
		$base     = pathinfo( $file, PATHINFO_FILENAME ) . '-gray.jpg';
		$dest     = trailingslashit( $dir ) . wp_unique_filename( $dir, $base );
		$ok       = imagejpeg( $im, $dest, 82 );
		$out_mime = 'image/jpeg';
	}
	imagedestroy( $im );
	if ( ! $ok || ! file_exists( $dest ) ) {
		return new \WP_Error( 'pocket_tools_gray', __( 'That image could not be turned gray.', 'pocket-tools' ), array( 'status' => 500 ) );
	}
	$saved    = array(
		'path'      => $dest,
		'file'      => wp_basename( $dest ),
		'mime-type' => $out_mime,
	);
	$title    = get_the_title( $attachment_id ) . ' ' . __( '(grayscale)', 'pocket-tools' );
	$inserted = insert_saved_image( $saved, $attachment_id, $title );
	if ( is_wp_error( $inserted ) ) {
		return $inserted;
	}
	if ( ! file_exists( $file ) || (int) filesize( $file ) !== $original ) {
		return new \WP_Error( 'pocket_tools_file', __( 'The original left the disk. That should not happen.', 'pocket-tools' ), array( 'status' => 500 ) );
	}
	$out         = array(
		'id'    => (int) $inserted['id'],
		'url'   => (string) $inserted['url'],
		'bytes' => (int) $inserted['bytes'],
		'mime'  => $out_mime,
		'note'  => '',
	);
	$out['note'] = gray_note(
		array(
			'title' => get_the_title( $attachment_id ),
			'bytes' => (int) $inserted['bytes'],
		)
	);
	return $out;
}

/**
 * Pixel edges stay in a range the image editor can chew.
 *
 * @param int $n Incoming length.
 */
function clamp_edge( int $n ): int {
	if ( $n < 0 ) {
		return 0;
	}
	if ( $n > CROP_MAX ) {
		return CROP_MAX;
	}
	return $n;
}

/**
 * Crop and/or resize. The original attachment stays in the library.
 *
 * @param int $attachment_id Source image.
 * @param int $width         Target width, 0 to keep after crop.
 * @param int $height        Target height, 0 to keep after crop.
 * @param int $x             Crop origin X.
 * @param int $y             Crop origin Y.
 * @param int $crop_w        Crop box width, 0 to skip crop.
 * @param int $crop_h        Crop box height, 0 to skip crop.
 * @return array{id: int, url: string, bytes: int, width: int, height: int}|\WP_Error
 */
function reshape_attachment( int $attachment_id, int $width, int $height, int $x = 0, int $y = 0, int $crop_w = 0, int $crop_h = 0 ) {
	if ( ! can_edit_attachment( $attachment_id ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot edit that file.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	$width    = clamp_edge( $width );
	$height   = clamp_edge( $height );
	$x        = clamp_edge( $x );
	$y        = clamp_edge( $y );
	$crop_w   = clamp_edge( $crop_w );
	$crop_h   = clamp_edge( $crop_h );
	$cropping = ( $crop_w > 0 && $crop_h > 0 );
	if ( ( $crop_w > 0 ) !== ( $crop_h > 0 ) ) {
		return new \WP_Error( 'pocket_tools_crop', __( 'A crop box needs both a width and a height.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	if ( ! $cropping && $width < 1 && $height < 1 ) {
		return new \WP_Error( 'pocket_tools_crop', __( 'Set a width, a height, or a crop box.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	load_media_api();
	$file = get_attached_file( $attachment_id );
	if ( ! is_string( $file ) || ! file_exists( $file ) || ! wp_attachment_is_image( $attachment_id ) ) {
		return new \WP_Error( 'pocket_tools_image', __( 'That attachment is not an image.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$editor = wp_get_image_editor( $file );
	if ( is_wp_error( $editor ) ) {
		return $editor;
	}
	$size  = $editor->get_size();
	$src_w = isset( $size['width'] ) ? (int) $size['width'] : 0;
	$src_h = isset( $size['height'] ) ? (int) $size['height'] : 0;
	if ( $cropping ) {
		if ( ( $x + $crop_w ) > $src_w || ( $y + $crop_h ) > $src_h ) {
			return new \WP_Error( 'pocket_tools_crop', __( 'That crop box does not fit the image.', 'pocket-tools' ), array( 'status' => 400 ) );
		}
		$cropped = $editor->crop( $x, $y, $crop_w, $crop_h );
		if ( is_wp_error( $cropped ) ) {
			return $cropped;
		}
	}
	if ( $width > 0 || $height > 0 ) {
		$resized = $editor->resize( $width > 0 ? $width : null, $height > 0 ? $height : null, false );
		if ( is_wp_error( $resized ) ) {
			return $resized;
		}
	}
	$out   = $editor->get_size();
	$ow    = isset( $out['width'] ) ? (int) $out['width'] : 0;
	$oh    = isset( $out['height'] ) ? (int) $out['height'] : 0;
	$dir   = dirname( $file );
	$base  = pathinfo( $file, PATHINFO_FILENAME ) . '-' . $ow . 'x' . $oh . '.' . pathinfo( $file, PATHINFO_EXTENSION );
	$dest  = trailingslashit( $dir ) . wp_unique_filename( $dir, $base );
	$saved = $editor->save( $dest );
	if ( is_wp_error( $saved ) ) {
		return $saved;
	}
	$title = get_the_title( $attachment_id ) . ' ' . sprintf(
		/* translators: 1: width, 2: height */
		__( '(%1$s×%2$s)', 'pocket-tools' ),
		(string) $ow,
		(string) $oh
	);
	$inserted = insert_saved_image( $saved, $attachment_id, $title );
	if ( is_wp_error( $inserted ) ) {
		return $inserted;
	}
	$inserted['width']  = $ow;
	$inserted['height'] = $oh;
	return $inserted;
}

/**
 * Quarter turns only. Anything else is a no-op so a bad REST value cannot invent an angle.
 *
 * @param mixed $value Incoming angle.
 */
function sanitize_angle( $value ): int {
	$n = absint( $value );
	if ( in_array( $n, array( 90, 180, 270 ), true ) ) {
		return $n;
	}
	return 0;
}

/**
 * Mirror flags the editor understands: horizontal, vertical, or both.
 *
 * @param mixed $value Incoming flip.
 */
function sanitize_flip( $value ): string {
	$key = sanitize_key( (string) $value );
	if ( 'vh' === $key ) {
		$key = 'hv';
	}
	if ( in_array( $key, array( 'h', 'v', 'hv' ), true ) ) {
		return $key;
	}
	return '';
}

/**
 * Rotate and/or flip. The original attachment stays in the library.
 *
 * @param int    $attachment_id Source image.
 * @param int    $angle         90, 180, or 270. 0 skips the turn.
 * @param string $flip          h, v, hv, or empty.
 * @return array{id: int, url: string, bytes: int, width: int, height: int, angle: int, flip: string}|\WP_Error
 */
function rotate_attachment( int $attachment_id, int $angle, string $flip = '' ) {
	if ( ! can_edit_attachment( $attachment_id ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot edit that file.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	$angle = sanitize_angle( $angle );
	$flip  = sanitize_flip( $flip );
	if ( 0 === $angle && '' === $flip ) {
		return new \WP_Error( 'pocket_tools_rotate', __( 'Choose a turn or a flip.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	if ( $angle > 0 && ! wp_image_editor_supports( array( 'methods' => array( 'rotate' ) ) ) ) {
		return new \WP_Error( 'pocket_tools_rotate', __( 'This server cannot rotate images.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	if ( '' !== $flip && ! wp_image_editor_supports( array( 'methods' => array( 'flip' ) ) ) ) {
		return new \WP_Error( 'pocket_tools_rotate', __( 'This server cannot flip images.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	load_media_api();
	$file = get_attached_file( $attachment_id );
	if ( ! is_string( $file ) || ! file_exists( $file ) || ! wp_attachment_is_image( $attachment_id ) ) {
		return new \WP_Error( 'pocket_tools_image', __( 'That attachment is not an image.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$editor = wp_get_image_editor( $file );
	if ( is_wp_error( $editor ) ) {
		return $editor;
	}
	if ( $angle > 0 ) {
		$turned = $editor->rotate( $angle );
		if ( is_wp_error( $turned ) ) {
			return $turned;
		}
	}
	if ( '' !== $flip ) {
		$flipped = $editor->flip( false !== strpos( $flip, 'h' ), false !== strpos( $flip, 'v' ) );
		if ( is_wp_error( $flipped ) ) {
			return $flipped;
		}
	}
	$out   = $editor->get_size();
	$ow    = isset( $out['width'] ) ? (int) $out['width'] : 0;
	$oh    = isset( $out['height'] ) ? (int) $out['height'] : 0;
	$dir   = dirname( $file );
	$tag   = ( $angle > 0 ? '-r' . $angle : '' ) . ( '' !== $flip ? '-' . $flip : '' );
	$base  = pathinfo( $file, PATHINFO_FILENAME ) . $tag . '.' . pathinfo( $file, PATHINFO_EXTENSION );
	$dest  = trailingslashit( $dir ) . wp_unique_filename( $dir, $base );
	$saved = $editor->save( $dest );
	if ( is_wp_error( $saved ) ) {
		return $saved;
	}
	$bits = array();
	if ( $angle > 0 ) {
		$bits[] = sprintf(
			/* translators: %s: degrees */
			__( '%s°', 'pocket-tools' ),
			(string) $angle
		);
	}
	if ( '' !== $flip ) {
		$bits[] = __( 'flipped', 'pocket-tools' );
	}
	$title    = get_the_title( $attachment_id ) . ' (' . implode( ' · ', $bits ) . ')';
	$inserted = insert_saved_image( $saved, $attachment_id, $title );
	if ( is_wp_error( $inserted ) ) {
		return $inserted;
	}
	$inserted['width']  = $ow;
	$inserted['height'] = $oh;
	$inserted['angle']  = $angle;
	$inserted['flip']   = $flip;
	return $inserted;
}

/**
 * GD re-encode drops APP1. Imagick save can copy it.
 */
function gd_drop_exif( string $path ): bool {
	if ( ! is_readable( $path ) ) {
		return false;
	}
	if ( ! file_has_exif( $path ) ) {
		return true;
	}
	$info = getimagesize( $path );
	if ( ! is_array( $info ) || empty( $info['mime'] ) ) {
		return false;
	}
	$im = false;
	if ( 'image/jpeg' === $info['mime'] && function_exists( 'imagecreatefromjpeg' ) ) {
		$im = imagecreatefromjpeg( $path );
	} elseif ( 'image/png' === $info['mime'] && function_exists( 'imagecreatefrompng' ) ) {
		$im = imagecreatefrompng( $path );
	}
	if ( false === $im ) {
		return false;
	}
	$ok = false;
	if ( 'image/jpeg' === $info['mime'] ) {
		$ok = imagejpeg( $im, $path, 90 );
	} elseif ( 'image/png' === $info['mime'] ) {
		$ok = imagepng( $im, $path );
	}
	imagedestroy( $im );
	return $ok && ! file_has_exif( $path );
}

/**
 * JPEG APP1 Exif marker. PNG and re-encoded copies usually have none.
 */
function file_has_exif( string $path ): bool {
	if ( ! is_readable( $path ) ) {
		return false;
	}
	$bin = (string) file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local upload, not a remote URL.
	if ( strlen( $bin ) < 12 ) {
		return false;
	}
	return (bool) preg_match( '/\xFF\xE1.{2}Exif\x00\x00/s', $bin );
}

/**
 * Re-encode a copy through WP_Image_Editor so camera metadata is dropped. Original stays.
 *
 * @param int $attachment_id Source image.
 * @return array{id: int, url: string, bytes: int, had: bool, clean: bool}|\WP_Error
 */
function strip_attachment_meta( int $attachment_id ) {
	if ( ! can_edit_attachment( $attachment_id ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot edit that file.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	load_media_api();
	$file = get_attached_file( $attachment_id );
	if ( ! is_string( $file ) || ! file_exists( $file ) || ! wp_attachment_is_image( $attachment_id ) ) {
		return new \WP_Error( 'pocket_tools_image', __( 'That attachment is not an image.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$had    = file_has_exif( $file );
	$editor = wp_get_image_editor( $file );
	if ( is_wp_error( $editor ) ) {
		return $editor;
	}
	$dir   = dirname( $file );
	$base  = pathinfo( $file, PATHINFO_FILENAME ) . '-clean.' . pathinfo( $file, PATHINFO_EXTENSION );
	$dest  = trailingslashit( $dir ) . wp_unique_filename( $dir, $base );
	$saved = $editor->save( $dest );
	if ( is_wp_error( $saved ) ) {
		return $saved;
	}
	if ( ! empty( $saved['path'] ) ) {
		gd_drop_exif( (string) $saved['path'] );
	}
	$title    = get_the_title( $attachment_id ) . ' ' . __( '(no metadata)', 'pocket-tools' );
	$inserted = insert_saved_image( $saved, $attachment_id, $title );
	if ( is_wp_error( $inserted ) ) {
		return $inserted;
	}
	$copy              = isset( $saved['path'] ) ? (string) $saved['path'] : '';
	$inserted['had']   = $had;
	$inserted['clean'] = ( '' === $copy ) ? false : ! file_has_exif( $copy );
	return $inserted;
}

/**
 * Unique positive attachment IDs, capped so a batch cannot stall the toolbox.
 *
 * @param mixed $value Raw REST value.
 * @return list<int>
 */
function sanitize_id_list( $value ): array {
	if ( is_string( $value ) ) {
		$value = preg_split( '/[\s,]+/', $value, -1, PREG_SPLIT_NO_EMPTY );
	}
	if ( ! is_array( $value ) ) {
		return array();
	}
	$out = array();
	foreach ( $value as $id ) {
		$id = absint( $id );
		if ( $id <= 0 || in_array( $id, $out, true ) ) {
			continue;
		}
		$out[] = $id;
		if ( count( $out ) >= BATCH_MAX ) {
			break;
		}
	}
	return $out;
}

/**
 * Compress or convert several images. Each row still needs edit_post.
 *
 * @param mixed  $ids     Attachment IDs.
 * @param string $op      compress or webp.
 * @param int    $quality 10–95.
 * @return array{ok: list<array{id: int, source: int, url: string, bytes: int}>, errors: list<array{id: int, message: string}>, op: string}|\WP_Error
 */
function batch_images( $ids, string $op, int $quality ) {
	if ( ! current_user_can( 'upload_files' ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot upload files.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	$op = sanitize_key( $op );
	if ( ! in_array( $op, array( 'compress', 'webp' ), true ) ) {
		return new \WP_Error( 'pocket_tools_batch', __( 'Unknown batch action.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$list = sanitize_id_list( $ids );
	if ( ! $list ) {
		return new \WP_Error( 'pocket_tools_batch', __( 'Choose at least one image first.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$ok     = array();
	$errors = array();
	foreach ( $list as $id ) {
		$result = ( 'webp' === $op ) ? webp_attachment( $id, $quality ) : compress_attachment( $id, $quality );
		if ( is_wp_error( $result ) ) {
			$errors[] = array(
				'id'      => $id,
				'message' => $result->get_error_message(),
			);
			continue;
		}
		$ok[] = array(
			'id'     => (int) $result['id'],
			'source' => $id,
			'url'    => (string) $result['url'],
			'bytes'  => (int) $result['bytes'],
		);
	}
	return array(
		'ok'     => $ok,
		'errors' => $errors,
		'op'     => $op,
	);
}

/**
 * Fetch a public URL into the media library.
 *
 * @param string $url Direct file URL.
 * @return array{id: int, url: string, bytes: int}|\WP_Error
 */
function sideload_url( $url ) {
	if ( ! current_user_can( 'upload_files' ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot upload files.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	$checked = public_url( $url );
	if ( is_wp_error( $checked ) ) {
		return $checked;
	}
	load_media_api();
	$response = wp_safe_remote_get(
		$checked,
		array(
			'timeout'             => 8,
			'redirection'         => 2,
			'limit_response_size' => SIDELOAD_MAX,
		)
	);
	if ( is_wp_error( $response ) ) {
		return $response;
	}
	$code = (int) wp_remote_retrieve_response_code( $response );
	if ( 200 !== $code ) {
		return new \WP_Error( 'pocket_tools_http', __( 'The remote file could not be fetched.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$body = wp_remote_retrieve_body( $response );
	if ( ! is_string( $body ) || '' === $body ) {
		return new \WP_Error( 'pocket_tools_http', __( 'The remote file was empty.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	if ( strlen( $body ) > SIDELOAD_MAX ) {
		return new \WP_Error( 'pocket_tools_http', __( 'That file is larger than 2 MB.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$ctype = strtolower( (string) wp_remote_retrieve_header( $response, 'content-type' ) );
	$ctype = trim( explode( ';', $ctype )[0] );
	if ( '' === $ctype || ! in_array( $ctype, allowed_mimes(), true ) ) {
		return new \WP_Error( 'pocket_tools_mime', __( 'Only images and PDFs can be sideloaded.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$ext  = array(
		'image/jpeg'      => 'jpg',
		'image/png'       => 'png',
		'image/gif'       => 'gif',
		'image/webp'      => 'webp',
		'application/pdf' => 'pdf',
	);
	$name = wp_basename( (string) wp_parse_url( $checked, PHP_URL_PATH ) );
	if ( '' === $name || false === strpos( $name, '.' ) ) {
		$name = 'sideload.' . $ext[ $ctype ];
	}
	$tmp = wp_tempnam( $name );
	if ( ! $tmp ) {
		return new \WP_Error( 'pocket_tools_tmp', __( 'Could not create a temporary file.', 'pocket-tools' ), array( 'status' => 500 ) );
	}
	$written = file_put_contents( $tmp, $body ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- temp file before media_handle_sideload.
	if ( false === $written ) {
		return new \WP_Error( 'pocket_tools_tmp', __( 'Could not write the temporary file.', 'pocket-tools' ), array( 'status' => 500 ) );
	}
	$file = array(
		'name'     => sanitize_file_name( $name ),
		'type'     => $ctype,
		'tmp_name' => $tmp,
		'error'    => 0,
		'size'     => (int) $written,
	);
	$id   = media_handle_sideload( $file, 0, null, array( 'post_title' => $name ) );
	if ( is_wp_error( $id ) ) {
		if ( file_exists( $tmp ) ) {
			wp_delete_file( $tmp );
		}
		return $id;
	}
	return array(
		'id'    => (int) $id,
		'url'   => (string) wp_get_attachment_url( (int) $id ),
		'bytes' => (int) $written,
	);
}

/**
 * MIME types a pasted file may use. Images only — no PDF, no remote fetch.
 *
 * @return list<string>
 */
function paste_mimes(): array {
	return array(
		'image/jpeg',
		'image/png',
		'image/gif',
		'image/webp',
	);
}

/**
 * Save a local image into the Media Library. The bytes never leave this site.
 *
 * @param array<string, mixed> $file PHP file array (name, type, tmp_name, error, size).
 * @return array{id: int, url: string, bytes: int, note: string}|\WP_Error
 */
function paste_image( array $file ) {
	if ( ! can_upload() ) {
		return new \WP_Error( 'pocket_tools_caps', __( 'You are not allowed to upload files.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	load_media_api();
	$error = isset( $file['error'] ) ? (int) $file['error'] : \UPLOAD_ERR_NO_FILE;
	if ( \UPLOAD_ERR_OK !== $error ) {
		return new \WP_Error( 'pocket_tools_upload', __( 'Choose an image first.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$tmp = isset( $file['tmp_name'] ) ? (string) $file['tmp_name'] : '';
	if ( '' === $tmp || ! is_readable( $tmp ) ) {
		return new \WP_Error( 'pocket_tools_upload', __( 'Choose an image first.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$size = isset( $file['size'] ) ? (int) $file['size'] : (int) filesize( $tmp );
	if ( $size < 1 ) {
		return new \WP_Error( 'pocket_tools_upload', __( 'Choose an image first.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	if ( $size > SIDELOAD_MAX ) {
		return new \WP_Error( 'pocket_tools_http', __( 'That file is larger than 2 MB.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$name  = isset( $file['name'] ) ? (string) $file['name'] : 'paste.png';
	$check = wp_check_filetype_and_ext( $tmp, $name );
	$type  = isset( $check['type'] ) ? (string) $check['type'] : '';
	$ext   = isset( $check['ext'] ) ? (string) $check['ext'] : '';
	if ( '' === $type || '' === $ext || ! in_array( $type, paste_mimes(), true ) ) {
		return new \WP_Error( 'pocket_tools_mime', __( 'Only JPEG, PNG, GIF, and WebP can be pasted.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$safe = sanitize_file_name( (string) pathinfo( $name, PATHINFO_FILENAME ) );
	if ( '' === $safe ) {
		$safe = 'paste';
	}
	$filename = $safe . '.' . $ext;
	$copy     = wp_tempnam( $filename );
	if ( ! $copy ) {
		return new \WP_Error( 'pocket_tools_tmp', __( 'Could not create a temporary file.', 'pocket-tools' ), array( 'status' => 500 ) );
	}
	$copied = copy( $tmp, $copy );
	if ( ! $copied ) {
		return new \WP_Error( 'pocket_tools_tmp', __( 'Could not write the temporary file.', 'pocket-tools' ), array( 'status' => 500 ) );
	}
	$id = media_handle_sideload(
		array(
			'name'     => $filename,
			'type'     => $type,
			'tmp_name' => $copy,
			'error'    => 0,
			'size'     => $size,
		),
		0,
		null,
		array( 'post_title' => $safe )
	);
	if ( is_wp_error( $id ) ) {
		if ( file_exists( $copy ) ) {
			wp_delete_file( $copy );
		}
		return $id;
	}
	return array(
		'id'    => (int) $id,
		'url'   => (string) wp_get_attachment_url( (int) $id ),
		'bytes' => $size,
		'note'  => sprintf(
			/* translators: %s: file name */
			__( 'Saved %s.', 'pocket-tools' ),
			$filename
		),
	);
}

/**
 * True when a path sits under the uploads directory.
 *
 * @param string $path Absolute path.
 */
function path_in_uploads( string $path ): bool {
	if ( '' === $path ) {
		return false;
	}
	$uploads = wp_upload_dir();
	$base    = wp_normalize_path( trailingslashit( (string) $uploads['basedir'] ) );
	$norm    = wp_normalize_path( $path );
	return ( '' !== $base && 0 === strpos( $norm, $base ) );
}

/**
 * Original plus generated sizes currently on disk for one attachment.
 *
 * @param int $attachment_id Attachment.
 * @return list<string>
 */
function attachment_disk_paths( int $attachment_id ): array {
	$paths = array();
	$file  = get_attached_file( $attachment_id );
	if ( is_string( $file ) && '' !== $file ) {
		$paths[] = wp_normalize_path( $file );
	}
	$meta = wp_get_attachment_metadata( $attachment_id );
	if ( ! is_array( $meta ) || empty( $meta['sizes'] ) || ! is_array( $meta['sizes'] ) ) {
		return array_values( array_unique( $paths ) );
	}
	$dir = ( is_string( $file ) && '' !== $file ) ? dirname( $file ) : '';
	if ( '' === $dir ) {
		return array_values( array_unique( $paths ) );
	}
	foreach ( $meta['sizes'] as $size ) {
		if ( ! is_array( $size ) || empty( $size['file'] ) ) {
			continue;
		}
		$paths[] = wp_normalize_path( trailingslashit( $dir ) . (string) $size['file'] );
	}
	return array_values( array_unique( $paths ) );
}

/**
 * Delete leftover files under uploads, never a path we still need.
 *
 * @param list<string> $paths Candidate paths.
 * @param list<string> $keep  Paths that must stay.
 */
function forget_disk_paths( array $paths, array $keep ): void {
	$keep_map = array();
	foreach ( $keep as $path ) {
		if ( is_string( $path ) && '' !== $path ) {
			$keep_map[ wp_normalize_path( $path ) ] = true;
		}
	}
	foreach ( $paths as $path ) {
		if ( ! is_string( $path ) || '' === $path ) {
			continue;
		}
		$norm = wp_normalize_path( $path );
		if ( isset( $keep_map[ $norm ] ) ) {
			continue;
		}
		if ( ! path_in_uploads( $norm ) || ! file_exists( $norm ) ) {
			continue;
		}
		wp_delete_file( $norm );
	}
}

/**
 * Status line after an in-place replace.
 *
 * @param array{width: int, height: int} $out Result.
 */
function replace_note( array $out ): string {
	return sprintf(
		/* translators: 1: width, 2: height */
		__( 'Replaced in place. Now %1$s×%2$s. Same library ID.', 'pocket-tools' ),
		number_format_i18n( (int) $out['width'] ),
		number_format_i18n( (int) $out['height'] )
	);
}

/**
 * Swap the bytes of an existing image. The attachment ID stays.
 *
 * @param int                  $attachment_id Attachment.
 * @param array<string, mixed> $file          PHP file array.
 * @return array{id: int, url: string, width: int, height: int, note: string}|\WP_Error
 */
function replace_attachment( int $attachment_id, array $file ) {
	if ( ! can_edit_attachment( $attachment_id ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot edit that image.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	if ( ! wp_attachment_is_image( $attachment_id ) ) {
		return new \WP_Error( 'pocket_tools_mime', __( 'Only images can be replaced.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	load_media_api();
	$error = isset( $file['error'] ) ? (int) $file['error'] : \UPLOAD_ERR_NO_FILE;
	if ( \UPLOAD_ERR_OK !== $error ) {
		return new \WP_Error( 'pocket_tools_upload', __( 'Choose an image first.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$tmp = isset( $file['tmp_name'] ) ? (string) $file['tmp_name'] : '';
	if ( '' === $tmp || ! is_readable( $tmp ) ) {
		return new \WP_Error( 'pocket_tools_upload', __( 'Choose an image first.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$size = isset( $file['size'] ) ? (int) $file['size'] : (int) filesize( $tmp );
	if ( $size < 1 ) {
		return new \WP_Error( 'pocket_tools_upload', __( 'Choose an image first.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	if ( $size > SIDELOAD_MAX ) {
		return new \WP_Error( 'pocket_tools_http', __( 'That file is larger than 2 MB.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$name  = isset( $file['name'] ) ? (string) $file['name'] : 'replace.png';
	$check = wp_check_filetype_and_ext( $tmp, $name );
	$type  = isset( $check['type'] ) ? (string) $check['type'] : '';
	$ext   = isset( $check['ext'] ) ? (string) $check['ext'] : '';
	if ( '' === $type || '' === $ext || ! in_array( $type, paste_mimes(), true ) ) {
		return new \WP_Error( 'pocket_tools_mime', __( 'Only JPEG, PNG, GIF, and WebP can replace an image.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$safe = sanitize_file_name( (string) pathinfo( $name, PATHINFO_FILENAME ) );
	if ( '' === $safe ) {
		$safe = 'replace';
	}
	$filename = $safe . '.' . $ext;
	$old      = get_attached_file( $attachment_id );
	$dir      = ( is_string( $old ) && '' !== $old ) ? dirname( $old ) : '';
	if ( '' === $dir || ! is_dir( $dir ) ) {
		$uploads = wp_upload_dir();
		$dir     = (string) $uploads['path'];
	}
	$unique = wp_unique_filename( $dir, $filename );
	$dest   = trailingslashit( $dir ) . $unique;
	if ( ! path_in_uploads( $dest ) ) {
		return new \WP_Error( 'pocket_tools_tmp', __( 'Could not write the replacement file.', 'pocket-tools' ), array( 'status' => 500 ) );
	}
	$copied = copy( $tmp, $dest );
	if ( ! $copied ) {
		return new \WP_Error( 'pocket_tools_tmp', __( 'Could not write the replacement file.', 'pocket-tools' ), array( 'status' => 500 ) );
	}
	$old_paths = attachment_disk_paths( $attachment_id );
	update_attached_file( $attachment_id, $dest );
	wp_update_post(
		array(
			'ID'             => $attachment_id,
			'post_mime_type' => $type,
		)
	);
	$meta = wp_generate_attachment_metadata( $attachment_id, $dest );
	if ( ! is_array( $meta ) ) {
		return new \WP_Error( 'pocket_tools_replace', __( 'WordPress could not read the replacement.', 'pocket-tools' ), array( 'status' => 500 ) );
	}
	wp_update_attachment_metadata( $attachment_id, $meta );
	$keep = attachment_disk_paths( $attachment_id );
	forget_disk_paths( $old_paths, $keep );
	if ( ! file_exists( $dest ) ) {
		return new \WP_Error( 'pocket_tools_file', __( 'The replacement left the disk. That should not happen.', 'pocket-tools' ), array( 'status' => 500 ) );
	}
	$out         = array(
		'id'     => $attachment_id,
		'url'    => (string) wp_get_attachment_url( $attachment_id ),
		'width'  => isset( $meta['width'] ) ? (int) $meta['width'] : 0,
		'height' => isset( $meta['height'] ) ? (int) $meta['height'] : 0,
		'note'   => '',
	);
	$out['note'] = replace_note( $out );
	return $out;
}

/**
 * Alternative text stored on an image attachment.
 *
 * @param int $attachment_id Attachment.
 */
function image_alt( int $attachment_id ): string {
	$alt = get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );
	if ( ! is_string( $alt ) ) {
		return '';
	}
	return trim( $alt );
}

/**
 * Recent images whose alt is empty. Scans a bounded window so the toolbox stays fast.
 *
 * @param int $limit Rows to return.
 * @return array{items: list<array{id: int, title: string, thumb: string, edit: string}>, missing: int, scanned: int}
 */
function missing_alt_images( int $limit = 12 ): array {
	$limit   = max( 1, min( 40, $limit ) );
	$query   = new \WP_Query(
		array(
			'post_type'              => 'attachment',
			'post_status'            => 'inherit',
			'post_mime_type'         => 'image',
			'posts_per_page'         => 80,
			'orderby'                => 'date',
			'order'                  => 'DESC',
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		)
	);
	$items   = array();
	$missing = 0;
	$ids     = is_array( $query->posts ) ? $query->posts : array();
	foreach ( $ids as $attachment_id ) {
		$attachment_id = (int) $attachment_id;
		if ( $attachment_id <= 0 || ! wp_attachment_is_image( $attachment_id ) ) {
			continue;
		}
		if ( ! current_user_can( 'edit_post', $attachment_id ) ) {
			continue;
		}
		if ( '' !== image_alt( $attachment_id ) ) {
			continue;
		}
		++$missing;
		if ( count( $items ) >= $limit ) {
			continue;
		}
		$thumb   = wp_get_attachment_image_url( $attachment_id, 'thumbnail' );
		$edit    = get_edit_post_link( $attachment_id, 'raw' );
		$items[] = array(
			'id'    => $attachment_id,
			'title' => get_the_title( $attachment_id ),
			'thumb' => is_string( $thumb ) ? $thumb : '',
			'edit'  => is_string( $edit ) ? $edit : '',
		);
	}
	return array(
		'items'   => $items,
		'missing' => $missing,
		'scanned' => count( $ids ),
	);
}

/**
 * Write or clear `_wp_attachment_image_alt`.
 *
 * @param int    $attachment_id Attachment.
 * @param string $alt           New alternative text.
 * @return array{id: int, alt: string}|\WP_Error
 */
function save_image_alt( int $attachment_id, string $alt ) {
	if ( ! can_edit_attachment( $attachment_id ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot edit that file.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	if ( ! wp_attachment_is_image( $attachment_id ) ) {
		return new \WP_Error( 'pocket_tools_image', __( 'That attachment is not an image.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$alt = sanitize_text_field( $alt );
	if ( '' === $alt ) {
		delete_post_meta( $attachment_id, '_wp_attachment_image_alt' );
	} else {
		update_post_meta( $attachment_id, '_wp_attachment_image_alt', $alt );
	}
	return array(
		'id'  => $attachment_id,
		'alt' => $alt,
	);
}

/**
 * MD5 of the original file. Empty when the user cannot edit it or the file is missing.
 *
 * @param int $attachment_id Attachment.
 */
function attachment_fingerprint( int $attachment_id ): string {
	if ( ! can_edit_attachment( $attachment_id ) ) {
		return '';
	}
	$file = get_attached_file( $attachment_id );
	if ( ! is_string( $file ) || ! is_readable( $file ) ) {
		return '';
	}
	$hash = md5_file( $file );
	return is_string( $hash ) ? $hash : '';
}

/**
 * One row in a duplicate group.
 *
 * @param int $attachment_id Attachment.
 * @return array{id: int, title: string, thumb: string, edit: string, bytes: int}
 */
function duplicate_item( int $attachment_id ): array {
	$file  = get_attached_file( $attachment_id );
	$bytes = ( is_string( $file ) && is_readable( $file ) ) ? (int) filesize( $file ) : 0;
	$thumb = wp_get_attachment_image_url( $attachment_id, 'thumbnail' );
	$edit  = get_edit_post_link( $attachment_id, 'raw' );
	return array(
		'id'    => $attachment_id,
		'title' => get_the_title( $attachment_id ),
		'thumb' => is_string( $thumb ) ? $thumb : '',
		'edit'  => is_string( $edit ) ? $edit : '',
		'bytes' => $bytes,
	);
}

/**
 * Recent images that share the same file bytes. Preview only — nothing is deleted.
 *
 * @return array{groups: list<array{hash: string, bytes: int, n: int, items: list<array{id: int, title: string, thumb: string, edit: string, bytes: int}>}>, scanned: int}|\WP_Error
 */
function duplicate_groups() {
	if ( ! current_user_can( 'upload_files' ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot upload files.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	$query = new \WP_Query(
		array(
			'post_type'              => 'attachment',
			'post_status'            => 'inherit',
			'post_mime_type'         => 'image',
			'posts_per_page'         => DUP_SCAN,
			'orderby'                => 'ID',
			'order'                  => 'DESC',
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		)
	);
	$ids   = is_array( $query->posts ) ? $query->posts : array();
	$by    = array();
	foreach ( $ids as $attachment_id ) {
		$attachment_id = (int) $attachment_id;
		$hash          = attachment_fingerprint( $attachment_id );
		if ( '' === $hash ) {
			continue;
		}
		if ( ! isset( $by[ $hash ] ) ) {
			$by[ $hash ] = array();
		}
		$by[ $hash ][] = duplicate_item( $attachment_id );
	}
	$groups = array();
	foreach ( $by as $hash => $items ) {
		if ( count( $items ) < 2 ) {
			continue;
		}
		$groups[] = array(
			'hash'  => $hash,
			'bytes' => (int) $items[0]['bytes'],
			'n'     => count( $items ),
			'items' => $items,
		);
		if ( count( $groups ) >= DUP_GROUPS ) {
			break;
		}
	}
	return array(
		'groups'  => $groups,
		'scanned' => count( $ids ),
	);
}

/**
 * One duplicate for the twin studio: a larger stage image plus whether trash is safe.
 *
 * @param int $attachment_id Attachment.
 * @return array{id: int, title: string, thumb: string, stage: string, edit: string, bytes: int, width: int, height: int, used: bool, canTrash: bool}
 */
function twin_item( int $attachment_id ): array {
	$row             = duplicate_item( $attachment_id );
	$stage           = wp_get_attachment_image_url( $attachment_id, 'medium' );
	$meta            = wp_get_attachment_metadata( $attachment_id );
	$used            = attachment_is_used( $attachment_id );
	$row['stage']    = ( is_string( $stage ) && '' !== $stage ) ? $stage : $row['thumb'];
	$row['width']    = ( is_array( $meta ) && isset( $meta['width'] ) ) ? (int) $meta['width'] : 0;
	$row['height']   = ( is_array( $meta ) && isset( $meta['height'] ) ) ? (int) $meta['height'] : 0;
	$row['used']     = $used;
	$row['canTrash'] = current_user_can( 'delete_post', $attachment_id ) && ! $used && can_edit_attachment( $attachment_id );
	return $row;
}

/**
 * Duplicate groups with stage images so extras can be compared side by side.
 *
 * @return array{groups: list<array{hash: string, bytes: int, n: int, items: list<array{id: int, title: string, thumb: string, stage: string, edit: string, bytes: int, width: int, height: int, used: bool, canTrash: bool}>}>, scanned: int}|\WP_Error
 */
function twin_groups() {
	$report = duplicate_groups();
	if ( is_wp_error( $report ) ) {
		return $report;
	}
	$groups = array();
	foreach ( $report['groups'] as $group ) {
		$items = array();
		foreach ( $group['items'] as $item ) {
			$items[] = twin_item( (int) $item['id'] );
		}
		$group['items'] = $items;
		$groups[]       = $group;
	}
	return array(
		'groups'  => $groups,
		'scanned' => (int) $report['scanned'],
	);
}

/**
 * Unique extra IDs, capped so a studio run cannot empty the library.
 *
 * @param mixed $value Raw REST value.
 * @return list<int>
 */
function sanitize_twin_ids( $value ): array {
	$ids = sanitize_id_list( $value );
	if ( count( $ids ) > TWIN_MAX ) {
		return array_slice( $ids, 0, TWIN_MAX );
	}
	return $ids;
}

/**
 * Map each duplicate attachment to its twin set.
 *
 * @return array<int, array{item: array{id: int, title: string, thumb: string, stage: string, edit: string, bytes: int, width: int, height: int, used: bool, canTrash: bool}, hash: string, members: list<int>}>|\WP_Error
 */
function twin_index() {
	$report = twin_groups();
	if ( is_wp_error( $report ) ) {
		return $report;
	}
	$index = array();
	foreach ( $report['groups'] as $group ) {
		$members = array();
		$items   = array();
		foreach ( $group['items'] as $item ) {
			$id           = (int) $item['id'];
			$members[]    = $id;
			$items[ $id ] = $item;
		}
		foreach ( $items as $id => $item ) {
			$index[ $id ] = array(
				'item'    => $item,
				'hash'    => (string) $group['hash'],
				'members' => $members,
			);
		}
	}
	return $index;
}

/**
 * Dry-run extras. Used files and emptying a twin set are refused.
 *
 * @param mixed $ids Attachment IDs.
 * @return array{items: list<array{id: int, title: string}>, copy: string, note: string}|\WP_Error
 */
function twin_preview( $ids ) {
	if ( ! current_user_can( 'upload_files' ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot upload files.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	$ids = sanitize_twin_ids( $ids );
	if ( ! $ids ) {
		return new \WP_Error( 'pocket_tools_twins', __( 'Choose extras to move.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$index = twin_index();
	if ( is_wp_error( $index ) ) {
		return $index;
	}
	$by_hash = array();
	$rows    = array();
	foreach ( $ids as $id ) {
		if ( ! isset( $index[ $id ] ) ) {
			return new \WP_Error( 'pocket_tools_twins', __( 'That image is not a duplicate extra.', 'pocket-tools' ), array( 'status' => 400 ) );
		}
		$item = $index[ $id ]['item'];
		if ( empty( $item['canTrash'] ) ) {
			if ( ! empty( $item['used'] ) ) {
				return new \WP_Error( 'pocket_tools_used', __( 'That extra still appears on the site.', 'pocket-tools' ), array( 'status' => 409 ) );
			}
			return new \WP_Error( 'pocket_tools_cap', __( 'You cannot trash that file.', 'pocket-tools' ), array( 'status' => 403 ) );
		}
		$hash = $index[ $id ]['hash'];
		if ( ! isset( $by_hash[ $hash ] ) ) {
			$by_hash[ $hash ] = array(
				'members' => $index[ $id ]['members'],
				'extras'  => array(),
			);
		}
		$by_hash[ $hash ]['extras'][] = $id;
		$rows[]                       = array(
			'id'    => $id,
			'title' => (string) $item['title'],
		);
	}
	foreach ( $by_hash as $pack ) {
		if ( count( $pack['extras'] ) >= count( $pack['members'] ) ) {
			return new \WP_Error( 'pocket_tools_twins', __( 'Keep at least one copy in each twin set.', 'pocket-tools' ), array( 'status' => 400 ) );
		}
	}
	$titles = array();
	foreach ( $rows as $row ) {
		$titles[] = $row['title'];
	}
	$copy = implode( ', ', $titles );
	return array(
		'items' => $rows,
		'copy'  => $copy,
		'note'  => sprintf(
			/* translators: %s: comma-separated attachment titles */
			__( 'Preview: would move %s to trash.', 'pocket-tools' ),
			$copy
		),
	);
}

/**
 * Move unused extras to trash. Never force-deletes. Always leaves one copy.
 *
 * @param mixed $ids Attachment IDs.
 * @return array{ids: list<int>, note: string}|\WP_Error
 */
function twin_keep( $ids ) {
	$prep = twin_preview( $ids );
	if ( is_wp_error( $prep ) ) {
		return $prep;
	}
	$saved = array();
	foreach ( $prep['items'] as $row ) {
		$id      = (int) $row['id'];
		$trashed = wp_trash_post( $id );
		if ( ! $trashed ) {
			if ( $saved ) {
				update_user_meta( get_current_user_id(), META_TWINS, $saved );
			}
			return new \WP_Error( 'pocket_tools_twins', __( 'WordPress would not trash that extra.', 'pocket-tools' ), array( 'status' => 500 ) );
		}
		$saved[] = $id;
	}
	update_user_meta( get_current_user_id(), META_TWINS, $saved );
	$titles = array();
	foreach ( $prep['items'] as $row ) {
		$titles[] = $row['title'];
	}
	return array(
		'ids'  => $saved,
		'note' => sprintf(
			/* translators: %s: comma-separated attachment titles */
			__( 'Moved %s to trash.', 'pocket-tools' ),
			implode( ', ', $titles )
		),
	);
}

/**
 * Restore the extras this user last moved from the twin studio.
 *
 * @return array{ids: list<int>, note: string}|\WP_Error
 */
function twin_undo() {
	if ( ! current_user_can( 'upload_files' ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot upload files.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	$uid = get_current_user_id();
	$ids = get_user_meta( $uid, META_TWINS, true );
	if ( ! is_array( $ids ) || ! $ids ) {
		return new \WP_Error( 'pocket_tools_twins', __( 'No twin extras to restore.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$restored = array();
	$titles   = array();
	foreach ( $ids as $id ) {
		$id = absint( $id );
		if ( $id <= 0 ) {
			continue;
		}
		if ( ! current_user_can( 'delete_post', $id ) && ! current_user_can( 'edit_post', $id ) ) {
			return new \WP_Error( 'pocket_tools_cap', __( 'You cannot restore that file.', 'pocket-tools' ), array( 'status' => 403 ) );
		}
		$post = get_post( $id );
		if ( ! $post instanceof \WP_Post ) {
			continue;
		}
		if ( 'trash' !== $post->post_status ) {
			continue;
		}
		$ok = wp_untrash_post( $id );
		if ( ! $ok ) {
			return new \WP_Error( 'pocket_tools_twins', __( 'WordPress would not restore that extra.', 'pocket-tools' ), array( 'status' => 500 ) );
		}
		$restored[] = $id;
		$titles[]   = get_the_title( $id );
	}
	delete_user_meta( $uid, META_TWINS );
	return array(
		'ids'  => $restored,
		'note' => sprintf(
			/* translators: %s: comma-separated attachment titles */
			__( 'Restored %s from trash.', 'pocket-tools' ),
			implode( ', ', $titles )
		),
	);
}

/**
 * Fail closed: unknown or unreadable files count as used so we never list them for trash.
 *
 * @param int $attachment_id Attachment.
 */
function attachment_is_used( int $attachment_id ): bool {
	if ( $attachment_id <= 0 ) {
		return true;
	}
	$post = get_post( $attachment_id );
	if ( ! $post instanceof \WP_Post ) {
		return true;
	}
	$parent = (int) $post->post_parent;
	if ( $parent > 0 ) {
		$host = get_post( $parent );
		if ( $host instanceof \WP_Post && ! in_array( $host->post_status, array( 'trash', 'auto-draft' ), true ) ) {
			return true;
		}
	}
	$thumbs = get_posts(
		array(
			'post_type'              => 'any',
			'post_status'            => 'any',
			'posts_per_page'         => 1,
			'fields'                 => 'ids',
			'meta_key'               => '_thumbnail_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one-id lookup for unused-media preview.
			'meta_value'             => $attachment_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- one-id lookup for unused-media preview.
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		)
	);
	if ( ! empty( $thumbs ) ) {
		return true;
	}
	$file = get_attached_file( $attachment_id );
	$base = is_string( $file ) ? wp_basename( $file ) : '';
	if ( '' === $base ) {
		return true;
	}
	global $wpdb;
	$like  = '%' . $wpdb->esc_like( $base ) . '%';
	$found = $wpdb->get_var(
		$wpdb->prepare(
			"SELECT ID FROM {$wpdb->posts} WHERE post_type NOT IN ('attachment','revision','nav_menu_item') AND post_status NOT IN ('trash','auto-draft') AND post_content LIKE %s LIMIT 1",
			$like
		)
	);
	return ! empty( $found );
}

/**
 * @param int $attachment_id Attachment.
 * @return array{id: int, title: string, thumb: string, edit: string, bytes: int, canTrash: bool}
 */
function unused_item( int $attachment_id ): array {
	$row             = duplicate_item( $attachment_id );
	$row['canTrash'] = current_user_can( 'delete_post', $attachment_id );
	return $row;
}

/**
 * Recent images with no parent, featured slot, or content mention. Preview; trash is opt-in.
 *
 * @return array{items: list<array{id: int, title: string, thumb: string, edit: string, bytes: int, canTrash: bool}>, scanned: int}|\WP_Error
 */
function unused_images() {
	if ( ! current_user_can( 'upload_files' ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot upload files.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	$query = new \WP_Query(
		array(
			'post_type'              => 'attachment',
			'post_status'            => 'inherit',
			'post_mime_type'         => 'image',
			'posts_per_page'         => UNUSED_SCAN,
			'orderby'                => 'ID',
			'order'                  => 'DESC',
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		)
	);
	$ids   = is_array( $query->posts ) ? $query->posts : array();
	$items = array();
	foreach ( $ids as $attachment_id ) {
		$attachment_id = (int) $attachment_id;
		if ( ! can_edit_attachment( $attachment_id ) ) {
			continue;
		}
		if ( attachment_is_used( $attachment_id ) ) {
			continue;
		}
		$items[] = unused_item( $attachment_id );
		if ( count( $items ) >= UNUSED_MAX ) {
			break;
		}
	}
	return array(
		'items'   => $items,
		'scanned' => count( $ids ),
	);
}

/**
 * Move one unused image to the trash. Never force-deletes.
 *
 * @param int $attachment_id Attachment.
 * @return array{id: int, trashed: bool}|\WP_Error
 */
function trash_unused_attachment( int $attachment_id ) {
	if ( ! can_edit_attachment( $attachment_id ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot edit that file.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	if ( ! current_user_can( 'delete_post', $attachment_id ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot trash that file.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	if ( attachment_is_used( $attachment_id ) ) {
		return new \WP_Error( 'pocket_tools_used', __( 'That image still appears on the site.', 'pocket-tools' ), array( 'status' => 409 ) );
	}
	$trashed = wp_trash_post( $attachment_id );
	if ( ! $trashed ) {
		return new \WP_Error( 'pocket_tools_trash', __( 'WordPress would not trash that file.', 'pocket-tools' ), array( 'status' => 500 ) );
	}
	return array(
		'id'      => $attachment_id,
		'trashed' => true,
	);
}

/**
 * Host posts and pages only. Attachments, trash, and internals stay out of the finder.
 *
 * @param mixed $post Post.
 */
function usage_post_is_live( $post ): bool {
	if ( ! $post instanceof \WP_Post ) {
		return false;
	}
	if ( in_array( $post->post_type, array( 'attachment', 'revision', 'nav_menu_item' ), true ) ) {
		return false;
	}
	return ! in_array( $post->post_status, array( 'trash', 'auto-draft' ), true );
}

/**
 * One host post for the where-used card. Titles only — never the sentence.
 *
 * @param int                 $post_id Host post.
 * @param array<string, bool> $kinds   parent / featured / content.
 * @return array{id: int, title: string, type: string, kinds: list<string>, edit: string}
 */
function usage_hit_row( int $post_id, array $kinds ): array {
	$post = get_post( $post_id );
	if ( ! $post instanceof \WP_Post ) {
		return array(
			'id'    => 0,
			'title' => '',
			'type'  => '',
			'kinds' => array(),
			'edit'  => '',
		);
	}
	$edit  = '';
	$clean = array();
	if ( current_user_can( 'edit_post', $post_id ) ) {
		$link = get_edit_post_link( $post_id, 'raw' );
		$edit = is_string( $link ) ? $link : '';
	}
	foreach ( array( 'parent', 'featured', 'content' ) as $kind ) {
		if ( ! empty( $kinds[ $kind ] ) ) {
			$clean[] = $kind;
		}
	}
	return array(
		'id'    => $post_id,
		'title' => get_the_title( $post_id ),
		'type'  => (string) $post->post_type,
		'kinds' => $clean,
		'edit'  => $edit,
	);
}

/**
 * Posts that still point at this image. Preview only — nothing is edited.
 *
 * @param int $attachment_id Attachment.
 * @return array{id: int, title: string, thumb: string, used: bool, n: int, items: list<array{id: int, title: string, type: string, kinds: list<string>, edit: string}>}|\WP_Error
 */
function attachment_where_used( int $attachment_id ) {
	if ( ! can_edit_attachment( $attachment_id ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot edit that file.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	if ( ! wp_attachment_is_image( $attachment_id ) ) {
		return new \WP_Error( 'pocket_tools_image', __( 'That attachment is not an image.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$post = get_post( $attachment_id );
	if ( ! $post instanceof \WP_Post ) {
		return new \WP_Error( 'pocket_tools_image', __( 'That attachment is not an image.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$kinds  = array();
	$parent = (int) $post->post_parent;
	if ( $parent > 0 ) {
		$host = get_post( $parent );
		if ( usage_post_is_live( $host ) && current_user_can( 'read_post', $parent ) ) {
			$kinds[ $parent ]['parent'] = true;
		}
	}
	$thumbs = get_posts(
		array(
			'post_type'              => 'any',
			'post_status'            => 'any',
			'posts_per_page'         => WHERE_HITS,
			'fields'                 => 'ids',
			'meta_key'               => '_thumbnail_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one-id lookup for where-used preview.
			'meta_value'             => $attachment_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- one-id lookup for where-used preview.
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		)
	);
	foreach ( $thumbs as $thumb_id ) {
		$thumb_id = (int) $thumb_id;
		$host     = get_post( $thumb_id );
		if ( ! usage_post_is_live( $host ) || ! current_user_can( 'read_post', $thumb_id ) ) {
			continue;
		}
		$kinds[ $thumb_id ]['featured'] = true;
	}
	$file = get_attached_file( $attachment_id );
	$base = is_string( $file ) ? wp_basename( $file ) : '';
	if ( '' !== $base ) {
		global $wpdb;
		$like  = '%' . $wpdb->esc_like( $base ) . '%';
		$found = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts} WHERE post_type NOT IN ('attachment','revision','nav_menu_item') AND post_status NOT IN ('trash','auto-draft') AND post_content LIKE %s LIMIT 8",
				$like
			)
		);
		foreach ( $found as $content_id ) {
			$content_id = (int) $content_id;
			if ( $content_id <= 0 || ! current_user_can( 'read_post', $content_id ) ) {
				continue;
			}
			$kinds[ $content_id ]['content'] = true;
		}
	}
	$items = array();
	foreach ( $kinds as $host_id => $map ) {
		$row = usage_hit_row( (int) $host_id, $map );
		if ( $row['id'] < 1 || empty( $row['kinds'] ) ) {
			continue;
		}
		$items[] = $row;
		if ( count( $items ) >= WHERE_HITS ) {
			break;
		}
	}
	$thumb = wp_get_attachment_image_url( $attachment_id, 'thumbnail' );
	$edit  = get_edit_post_link( $attachment_id, 'raw' );
	return array(
		'id'    => $attachment_id,
		'title' => get_the_title( $attachment_id ),
		'thumb' => is_string( $thumb ) ? $thumb : '',
		'edit'  => is_string( $edit ) ? $edit : '',
		'used'  => ! empty( $items ),
		'n'     => count( $items ),
		'items' => $items,
	);
}

/**
 * Recent images that still appear on a live post. Preview; nothing is edited.
 *
 * @return array{items: list<array{id: int, title: string, thumb: string, edit: string, n: int}>, scanned: int}|\WP_Error
 */
function where_preview() {
	if ( ! current_user_can( 'upload_files' ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot upload files.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	$query = new \WP_Query(
		array(
			'post_type'              => 'attachment',
			'post_status'            => 'inherit',
			'post_mime_type'         => 'image',
			'posts_per_page'         => WHERE_SCAN,
			'orderby'                => 'ID',
			'order'                  => 'DESC',
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		)
	);
	$ids   = is_array( $query->posts ) ? $query->posts : array();
	$items = array();
	foreach ( $ids as $attachment_id ) {
		$attachment_id = (int) $attachment_id;
		$report        = attachment_where_used( $attachment_id );
		if ( is_wp_error( $report ) || empty( $report['items'] ) ) {
			continue;
		}
		$items[] = array(
			'id'    => (int) $report['id'],
			'title' => (string) $report['title'],
			'thumb' => (string) $report['thumb'],
			'edit'  => (string) $report['edit'],
			'n'     => (int) $report['n'],
		);
		if ( count( $items ) >= WHERE_MAX ) {
			break;
		}
	}
	return array(
		'items'   => $items,
		'scanned' => count( $ids ),
	);
}

/**
 * Pixel edges of an image attachment.
 *
 * @param int $attachment_id Attachment.
 * @return array{width: int, height: int}
 */
function attachment_edges( int $attachment_id ): array {
	$meta = wp_get_attachment_metadata( $attachment_id );
	$w    = ( is_array( $meta ) && isset( $meta['width'] ) ) ? (int) $meta['width'] : 0;
	$h    = ( is_array( $meta ) && isset( $meta['height'] ) ) ? (int) $meta['height'] : 0;
	if ( $w > 0 && $h > 0 ) {
		return array(
			'width'  => $w,
			'height' => $h,
		);
	}
	$file = get_attached_file( $attachment_id );
	if ( is_string( $file ) && file_exists( $file ) ) {
		$size = getimagesize( $file );
		if ( is_array( $size ) ) {
			$w = (int) $size[0];
			$h = (int) $size[1];
		}
	}
	return array(
		'width'  => max( 0, $w ),
		'height' => max( 0, $h ),
	);
}

/**
 * Wider than a typical content column.
 *
 * @param int $width  Edge.
 * @param int $height Edge.
 */
function weight_is_wide( int $width, int $height ): bool {
	return $width >= WEIGHT_WIDE || $height >= WEIGHT_WIDE;
}

/**
 * @param array{title?: string, size?: string, width?: int, height?: int, mime?: string} $item Row.
 */
function weight_note( array $item ): string {
	$title  = isset( $item['title'] ) ? (string) $item['title'] : '';
	$size   = isset( $item['size'] ) ? (string) $item['size'] : format_bytes( 0 );
	$width  = isset( $item['width'] ) ? (int) $item['width'] : 0;
	$height = isset( $item['height'] ) ? (int) $item['height'] : 0;
	$mime   = isset( $item['mime'] ) ? (string) $item['mime'] : '';
	return sprintf(
		/* translators: 1: title, 2: file size, 3: width, 4: height, 5: mime */
		__( '%1$s · %2$s · %3$s×%4$s · %5$s', 'pocket-tools' ),
		$title,
		$size,
		number_format_i18n( $width ),
		number_format_i18n( $height ),
		$mime
	);
}

/**
 * @param int $attachment_id Attachment.
 * @return array{id: int, title: string, thumb: string, edit: string, bytes: int, size: string, width: int, height: int, mime: string, wide: bool, note: string, share: int}
 */
function weight_item( int $attachment_id ): array {
	$row           = duplicate_item( $attachment_id );
	$edges         = attachment_edges( $attachment_id );
	$row['width']  = (int) $edges['width'];
	$row['height'] = (int) $edges['height'];
	$mime          = get_post_mime_type( $attachment_id );
	$row['mime']   = is_string( $mime ) ? $mime : '';
	$row['wide']   = weight_is_wide( (int) $row['width'], (int) $row['height'] );
	$row['size']   = format_bytes( (int) $row['bytes'] );
	$row['note']   = weight_note( $row );
	$row['share']  = 0;
	return $row;
}

/**
 * Heaviest original files among recent images. Preview only.
 *
 * @return array{items: list<array{id: int, title: string, thumb: string, edit: string, bytes: int, size: string, width: int, height: int, mime: string, wide: bool, note: string, share: int}>, scanned: int}|\WP_Error
 */
function heaviest_images() {
	if ( ! current_user_can( 'upload_files' ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot upload files.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	$query = new \WP_Query(
		array(
			'post_type'              => 'attachment',
			'post_status'            => 'inherit',
			'post_mime_type'         => 'image',
			'posts_per_page'         => WEIGHT_SCAN,
			'orderby'                => 'ID',
			'order'                  => 'DESC',
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		)
	);
	$ids   = is_array( $query->posts ) ? $query->posts : array();
	$rows  = array();
	foreach ( $ids as $attachment_id ) {
		$attachment_id = (int) $attachment_id;
		if ( ! can_edit_attachment( $attachment_id ) ) {
			continue;
		}
		$item = weight_item( $attachment_id );
		if ( (int) $item['bytes'] < 1 ) {
			continue;
		}
		$rows[] = $item;
	}
	usort(
		$rows,
		static function ( $a, $b ) {
			$cmp = (int) $b['bytes'] <=> (int) $a['bytes'];
			if ( 0 !== $cmp ) {
				return $cmp;
			}
			return (int) $b['id'] <=> (int) $a['id'];
		}
	);
	$items = array_slice( $rows, 0, WEIGHT_MAX );
	$max   = 0;
	foreach ( $items as $item ) {
		$max = max( $max, (int) $item['bytes'] );
	}
	foreach ( $items as $i => $item ) {
		$items[ $i ]['share'] = ( $max > 0 ) ? (int) round( 100 * (int) $item['bytes'] / $max ) : 0;
	}
	return array(
		'items'   => $items,
		'scanned' => count( $ids ),
	);
}

/**
 * Lowercase #rrggbb from 8-bit channels.
 *
 * @param int $r Red.
 * @param int $g Green.
 * @param int $b Blue.
 */
function swatch_hex( int $r, int $g, int $b ): string {
	$r = max( 0, min( 255, $r ) );
	$g = max( 0, min( 255, $g ) );
	$b = max( 0, min( 255, $b ) );
	return sprintf( '#%02x%02x%02x', $r, $g, $b );
}

/**
 * Snap a pixel into a coarse bucket so similar tones share a chip.
 *
 * @param int $r Red.
 * @param int $g Green.
 * @param int $b Blue.
 */
function swatch_bucket( int $r, int $g, int $b ): string {
	$step = SWATCH_STEP;
	$r    = (int) ( floor( $r / $step ) * $step );
	$g    = (int) ( floor( $g / $step ) * $step );
	$b    = (int) ( floor( $b / $step ) * $step );
	return swatch_hex( $r, $g, $b );
}

/**
 * Plugin-generated hex only.
 *
 * @param string $hex Candidate.
 */
function swatch_is_hex( string $hex ): bool {
	return (bool) preg_match( '/^#[0-9a-f]{6}$/', $hex );
}

/**
 * Open a JPEG/PNG/GIF with GD. Never uses @.
 *
 * @param string $path Local upload.
 * @return resource|\GdImage|\WP_Error
 */
/**
 * Recolor a GD image to luminance. Avoids imagefilter(), which some PHP builds overload.
 *
 * @param \GdImage|resource $im Open image.
 */
function gd_to_gray( $im ): bool {
	if ( function_exists( 'imagepalettetotruecolor' ) ) {
		imagepalettetotruecolor( $im );
	}
	$width  = imagesx( $im );
	$height = imagesy( $im );
	if ( $width < 1 || $height < 1 ) {
		return false;
	}
	if ( function_exists( 'imagesavealpha' ) ) {
		imagesavealpha( $im, true );
	}
	for ( $y = 0; $y < $height; $y++ ) {
		for ( $x = 0; $x < $width; $x++ ) {
			$rgb  = imagecolorat( $im, $x, $y );
			$cols = imagecolorsforindex( $im, $rgb );
			$r    = isset( $cols['red'] ) ? (int) $cols['red'] : 0;
			$g    = isset( $cols['green'] ) ? (int) $cols['green'] : 0;
			$b    = isset( $cols['blue'] ) ? (int) $cols['blue'] : 0;
			$a    = isset( $cols['alpha'] ) ? (int) $cols['alpha'] : 0;
			$gray = (int) floor( ( 299 * $r + 587 * $g + 114 * $b ) / 1000 );
			if ( function_exists( 'imagecolorallocatealpha' ) ) {
				$paint = imagecolorallocatealpha( $im, $gray, $gray, $gray, $a );
			} else {
				$paint = imagecolorallocate( $im, $gray, $gray, $gray );
			}
			if ( false === $paint ) {
				return false;
			}
			imagesetpixel( $im, $x, $y, $paint );
		}
	}
	return true;
}

/**
 * @param string $path Absolute path.
 * @return \GdImage|resource|\WP_Error
 */
function gd_open_image( string $path ) {
	if ( ! function_exists( 'imagecreatetruecolor' ) ) {
		return new \WP_Error( 'pocket_tools_gd', __( 'This server cannot sample colours.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	if ( ! is_readable( $path ) ) {
		return new \WP_Error( 'pocket_tools_image', __( 'That attachment is not an image.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$info = getimagesize( $path );
	if ( ! is_array( $info ) || empty( $info['mime'] ) ) {
		return new \WP_Error( 'pocket_tools_image', __( 'That attachment is not an image.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$im = false;
	if ( 'image/jpeg' === $info['mime'] && function_exists( 'imagecreatefromjpeg' ) ) {
		$im = imagecreatefromjpeg( $path );
	} elseif ( 'image/png' === $info['mime'] && function_exists( 'imagecreatefrompng' ) ) {
		$im = imagecreatefrompng( $path );
	} elseif ( 'image/gif' === $info['mime'] && function_exists( 'imagecreatefromgif' ) ) {
		$im = imagecreatefromgif( $path );
	}
	if ( false === $im ) {
		return new \WP_Error( 'pocket_tools_image', __( 'That image could not be sampled.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	return $im;
}

/**
 * @param string $title    Attachment title.
 * @param array  $swatches Sampled chips.
 */
function swatch_note( string $title, array $swatches ): string {
	$hexes = array();
	foreach ( $swatches as $row ) {
		$hex = isset( $row['hex'] ) ? (string) $row['hex'] : '';
		if ( swatch_is_hex( $hex ) ) {
			$hexes[] = $hex;
		}
	}
	return sprintf(
		/* translators: 1: title, 2: hex list */
		__( '%1$s · %2$s', 'pocket-tools' ),
		$title,
		implode( ' ', $hexes )
	);
}

/**
 * Downsample an image and return the most common colour buckets. Original stays.
 *
 * @param int $attachment_id Attachment.
 * @return array{id: int, title: string, thumb: string, edit: string, swatches: list<array{hex: string, n: int, share: int}>, note: string}|\WP_Error
 */
function sample_attachment( int $attachment_id ) {
	if ( ! can_edit_attachment( $attachment_id ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot edit that file.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	if ( ! wp_attachment_is_image( $attachment_id ) ) {
		return new \WP_Error( 'pocket_tools_image', __( 'That attachment is not an image.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$file = get_attached_file( $attachment_id );
	if ( ! is_string( $file ) || ! file_exists( $file ) ) {
		return new \WP_Error( 'pocket_tools_image', __( 'That attachment is not an image.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$im = gd_open_image( $file );
	if ( is_wp_error( $im ) ) {
		return $im;
	}
	$width  = imagesx( $im );
	$height = imagesy( $im );
	if ( $width < 1 || $height < 1 ) {
		imagedestroy( $im );
		return new \WP_Error( 'pocket_tools_image', __( 'That image could not be sampled.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$grid  = SWATCH_GRID;
	$small = imagecreatetruecolor( $grid, $grid );
	$fill  = imagecolorallocate( $small, 255, 255, 255 );
	imagefilledrectangle( $small, 0, 0, $grid, $grid, $fill );
	imagecopyresampled( $small, $im, 0, 0, 0, 0, $grid, $grid, $width, $height );
	imagedestroy( $im );
	$counts = array();
	$total  = $grid * $grid;
	for ( $y = 0; $y < $grid; $y++ ) {
		for ( $x = 0; $x < $grid; $x++ ) {
			$rgb = imagecolorat( $small, $x, $y );
			$r   = ( $rgb >> 16 ) & 255;
			$g   = ( $rgb >> 8 ) & 255;
			$b   = $rgb & 255;
			$key = swatch_bucket( $r, $g, $b );
			if ( ! isset( $counts[ $key ] ) ) {
				$counts[ $key ] = 0;
			}
			++$counts[ $key ];
		}
	}
	imagedestroy( $small );
	arsort( $counts );
	$swatches = array();
	$n        = 0;
	foreach ( $counts as $hex => $count ) {
		if ( $n >= SWATCH_CHIPS ) {
			break;
		}
		if ( ! swatch_is_hex( (string) $hex ) ) {
			continue;
		}
		$swatches[] = array(
			'hex'   => (string) $hex,
			'n'     => (int) $count,
			'share' => (int) round( 100 * (int) $count / $total ),
		);
		++$n;
	}
	$title = get_the_title( $attachment_id );
	$thumb = wp_get_attachment_image_url( $attachment_id, 'thumbnail' );
	$edit  = get_edit_post_link( $attachment_id, 'raw' );
	return array(
		'id'       => $attachment_id,
		'title'    => $title,
		'thumb'    => is_string( $thumb ) ? $thumb : '',
		'edit'     => is_string( $edit ) ? $edit : '',
		'swatches' => $swatches,
		'note'     => swatch_note( $title, $swatches ),
	);
}

/**
 * Recent images the current user can sample. Preview; nothing is edited.
 *
 * @return array{items: list<array{id: int, title: string, thumb: string, edit: string}>, scanned: int}|\WP_Error
 */
function swatch_preview() {
	if ( ! current_user_can( 'upload_files' ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot upload files.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	$query = new \WP_Query(
		array(
			'post_type'              => 'attachment',
			'post_status'            => 'inherit',
			'post_mime_type'         => 'image',
			'posts_per_page'         => SWATCH_SCAN,
			'orderby'                => 'ID',
			'order'                  => 'DESC',
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		)
	);
	$ids   = is_array( $query->posts ) ? $query->posts : array();
	$items = array();
	foreach ( $ids as $attachment_id ) {
		$attachment_id = (int) $attachment_id;
		if ( ! can_edit_attachment( $attachment_id ) ) {
			continue;
		}
		$file = get_attached_file( $attachment_id );
		if ( ! is_string( $file ) || ! file_exists( $file ) ) {
			continue;
		}
		$row     = duplicate_item( $attachment_id );
		$items[] = array(
			'id'    => (int) $row['id'],
			'title' => (string) $row['title'],
			'thumb' => (string) $row['thumb'],
			'edit'  => (string) $row['edit'],
		);
		if ( count( $items ) >= SWATCH_LIST ) {
			break;
		}
	}
	return array(
		'items'   => $items,
		'scanned' => count( $ids ),
	);
}

/**
 * True when the original file is gone from disk.
 *
 * @param int $attachment_id Attachment.
 */
function attachment_is_missing( int $attachment_id ): bool {
	$file = get_attached_file( $attachment_id );
	if ( ! is_string( $file ) || '' === $file ) {
		return true;
	}
	return ! file_exists( $file );
}

/**
 * @param array{id?: int, title?: string, name?: string} $item Row.
 */
function missing_note( array $item ): string {
	$title = isset( $item['title'] ) ? (string) $item['title'] : '';
	$name  = isset( $item['name'] ) ? (string) $item['name'] : '';
	if ( '' === $name ) {
		$name = __( 'file', 'pocket-tools' );
	}
	return sprintf(
		/* translators: 1: attachment title, 2: basename */
		__( '%1$s · original %2$s is gone from disk.', 'pocket-tools' ),
		$title,
		$name
	);
}

/**
 * @param int $attachment_id Attachment.
 * @return array{id: int, title: string, thumb: string, edit: string, bytes: int, name: string, note: string}
 */
function missing_item( int $attachment_id ): array {
	$row          = duplicate_item( $attachment_id );
	$file         = get_attached_file( $attachment_id );
	$row['name']  = ( is_string( $file ) && '' !== $file ) ? wp_basename( $file ) : __( 'file', 'pocket-tools' );
	$row['thumb'] = '';
	$row['note']  = missing_note( $row );
	return $row;
}

/**
 * Recent images whose original file is gone. Preview only. Nothing is deleted.
 *
 * @return array{items: list<array{id: int, title: string, thumb: string, edit: string, bytes: int, name: string, note: string}>, scanned: int}|\WP_Error
 */
function missing_images() {
	if ( ! current_user_can( 'upload_files' ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot upload files.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	$query = new \WP_Query(
		array(
			'post_type'              => 'attachment',
			'post_status'            => 'inherit',
			'post_mime_type'         => 'image',
			'posts_per_page'         => MISSING_SCAN,
			'orderby'                => 'ID',
			'order'                  => 'DESC',
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		)
	);
	$ids   = is_array( $query->posts ) ? $query->posts : array();
	$items = array();
	foreach ( $ids as $attachment_id ) {
		$attachment_id = (int) $attachment_id;
		if ( ! can_edit_attachment( $attachment_id ) ) {
			continue;
		}
		if ( ! attachment_is_missing( $attachment_id ) ) {
			continue;
		}
		$items[] = missing_item( $attachment_id );
		if ( count( $items ) >= MISSING_MAX ) {
			break;
		}
	}
	return array(
		'items'   => $items,
		'scanned' => count( $ids ),
	);
}

/**
 * Human label for a WordPress image size key.
 *
 * @param string $key Size key.
 */
function size_label( string $key ): string {
	switch ( $key ) {
		case 'full':
			return __( 'Original', 'pocket-tools' );
		case 'thumbnail':
			return __( 'Thumbnail', 'pocket-tools' );
		case 'medium':
			return __( 'Medium', 'pocket-tools' );
		case 'large':
			return __( 'Large', 'pocket-tools' );
		default:
			return $key;
	}
}

/**
 * @param array{label?: string, width?: int, height?: int, bytes?: int} $item Size row.
 */
function size_note( array $item ): string {
	$label  = isset( $item['label'] ) ? (string) $item['label'] : '';
	$width  = isset( $item['width'] ) ? (int) $item['width'] : 0;
	$height = isset( $item['height'] ) ? (int) $item['height'] : 0;
	$bytes  = isset( $item['bytes'] ) ? (int) $item['bytes'] : 0;
	return sprintf(
		/* translators: 1: size name, 2: width, 3: height, 4: formatted bytes */
		__( '%1$s · %2$s × %3$s · %4$s', 'pocket-tools' ),
		$label,
		number_format_i18n( $width ),
		number_format_i18n( $height ),
		format_bytes( $bytes )
	);
}

/**
 * @param array{title?: string, sizes?: list<array<string, mixed>>} $item Attachment payload.
 */
function sizes_story( array $item ): string {
	$title = isset( $item['title'] ) ? (string) $item['title'] : '';
	$n     = isset( $item['sizes'] ) && is_array( $item['sizes'] ) ? count( $item['sizes'] ) : 0;
	return sprintf(
		/* translators: 1: attachment title, 2: size count */
		_n( '%1$s · %2$s size on disk.', '%1$s · %2$s sizes on disk.', $n, 'pocket-tools' ),
		$title,
		number_format_i18n( $n )
	);
}

/**
 * Original plus registered intermediates. Preview only. Nothing is edited.
 *
 * @param int $attachment_id Attachment.
 * @return array{id: int, title: string, edit: string, note: string, sizes: list<array{key: string, label: string, width: int, height: int, bytes: int, name: string, note: string}>}|\WP_Error
 */
function attachment_sizes( int $attachment_id ) {
	if ( ! can_edit_attachment( $attachment_id ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot edit that image.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	$file = get_attached_file( $attachment_id );
	if ( ! is_string( $file ) || '' === $file || ! file_exists( $file ) ) {
		return new \WP_Error( 'pocket_tools_file', __( 'That original is gone from disk.', 'pocket-tools' ), array( 'status' => 404 ) );
	}
	$edges        = attachment_edges( $attachment_id );
	$row          = duplicate_item( $attachment_id );
	$dir          = dirname( $file );
	$sizes        = array();
	$full         = array(
		'key'    => 'full',
		'label'  => size_label( 'full' ),
		'width'  => (int) $edges['width'],
		'height' => (int) $edges['height'],
		'bytes'  => is_readable( $file ) ? (int) filesize( $file ) : 0,
		'name'   => wp_basename( $file ),
		'note'   => '',
	);
	$full['note'] = size_note( $full );
	$sizes[]      = $full;
	$meta         = wp_get_attachment_metadata( $attachment_id );
	$registered   = ( is_array( $meta ) && isset( $meta['sizes'] ) && is_array( $meta['sizes'] ) ) ? $meta['sizes'] : array();
	foreach ( $registered as $key => $info ) {
		if ( count( $sizes ) >= SIZE_ROWS ) {
			break;
		}
		$key = sanitize_key( (string) $key );
		if ( '' === $key || 'full' === $key || ! is_array( $info ) ) {
			continue;
		}
		$name         = isset( $info['file'] ) ? wp_basename( (string) $info['file'] ) : '';
		$path         = ( '' !== $name ) ? trailingslashit( $dir ) . $name : '';
		$item         = array(
			'key'    => $key,
			'label'  => size_label( $key ),
			'width'  => isset( $info['width'] ) ? (int) $info['width'] : 0,
			'height' => isset( $info['height'] ) ? (int) $info['height'] : 0,
			'bytes'  => ( '' !== $path && is_readable( $path ) ) ? (int) filesize( $path ) : 0,
			'name'   => $name,
			'note'   => '',
		);
		$item['note'] = size_note( $item );
		$sizes[]      = $item;
	}
	$payload         = array(
		'id'    => (int) $row['id'],
		'title' => (string) $row['title'],
		'edit'  => (string) $row['edit'],
		'sizes' => $sizes,
		'note'  => '',
	);
	$payload['note'] = sizes_story( $payload );
	return $payload;
}

/**
 * Recent images that still have an original on disk. Preview only.
 *
 * @return array{items: list<array{id: int, title: string, thumb: string, edit: string}>, scanned: int}|\WP_Error
 */
function size_preview() {
	if ( ! current_user_can( 'upload_files' ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot upload files.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	$query = new \WP_Query(
		array(
			'post_type'              => 'attachment',
			'post_status'            => 'inherit',
			'post_mime_type'         => 'image',
			'posts_per_page'         => SIZE_SCAN,
			'orderby'                => 'ID',
			'order'                  => 'DESC',
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		)
	);
	$ids   = is_array( $query->posts ) ? $query->posts : array();
	$items = array();
	foreach ( $ids as $attachment_id ) {
		$attachment_id = (int) $attachment_id;
		if ( ! can_edit_attachment( $attachment_id ) ) {
			continue;
		}
		$file = get_attached_file( $attachment_id );
		if ( ! is_string( $file ) || ! file_exists( $file ) ) {
			continue;
		}
		$row     = duplicate_item( $attachment_id );
		$items[] = array(
			'id'    => (int) $row['id'],
			'title' => (string) $row['title'],
			'thumb' => (string) $row['thumb'],
			'edit'  => (string) $row['edit'],
		);
		if ( count( $items ) >= SIZE_LIST ) {
			break;
		}
	}
	return array(
		'items'   => $items,
		'scanned' => count( $ids ),
	);
}

/**
 * @param array{title?: string, sizes?: int} $item Rebuild payload.
 */
function rebuild_note( array $item ): string {
	$title = isset( $item['title'] ) ? (string) $item['title'] : '';
	$n     = isset( $item['sizes'] ) ? (int) $item['sizes'] : 0;
	return sprintf(
		/* translators: 1: attachment title, 2: size count including the original */
		_n( '%1$s · rebuilt %2$s size. Original stayed.', '%1$s · rebuilt %2$s sizes. Original stayed.', $n, 'pocket-tools' ),
		$title,
		number_format_i18n( max( 1, $n ) )
	);
}

/**
 * Regenerate registered intermediates from the original file. Original stays.
 *
 * @param int $attachment_id Attachment.
 * @return array{id: int, title: string, edit: string, sizes: int, width: int, height: int, note: string}|\WP_Error
 */
function rebuild_attachment( int $attachment_id ) {
	if ( ! can_edit_attachment( $attachment_id ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot edit that image.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	$file = get_attached_file( $attachment_id );
	if ( ! is_string( $file ) || '' === $file || ! file_exists( $file ) ) {
		return new \WP_Error( 'pocket_tools_file', __( 'That original is gone from disk.', 'pocket-tools' ), array( 'status' => 404 ) );
	}
	load_media_api();
	$meta = wp_generate_attachment_metadata( $attachment_id, $file );
	if ( ! is_array( $meta ) ) {
		return new \WP_Error( 'pocket_tools_rebuild', __( 'WordPress could not rebuild those sizes.', 'pocket-tools' ), array( 'status' => 500 ) );
	}
	wp_update_attachment_metadata( $attachment_id, $meta );
	if ( ! file_exists( $file ) ) {
		return new \WP_Error( 'pocket_tools_file', __( 'The original left the disk. That should not happen.', 'pocket-tools' ), array( 'status' => 500 ) );
	}
	$inter       = ( isset( $meta['sizes'] ) && is_array( $meta['sizes'] ) ) ? count( $meta['sizes'] ) : 0;
	$row         = duplicate_item( $attachment_id );
	$out         = array(
		'id'     => (int) $row['id'],
		'title'  => (string) $row['title'],
		'edit'   => (string) $row['edit'],
		'sizes'  => $inter + 1,
		'width'  => isset( $meta['width'] ) ? (int) $meta['width'] : 0,
		'height' => isset( $meta['height'] ) ? (int) $meta['height'] : 0,
		'note'   => '',
	);
	$out['note'] = rebuild_note( $out );
	return $out;
}

/**
 * Quality steps for a dry-run JPEG ladder. Nothing is written to the library.
 *
 * @return list<int>
 */
function ladder_steps(): array {
	return array( 40, 60, 80, 90 );
}

/**
 * Delete temp files that still sit in get_temp_dir(). Never touch the original.
 *
 * @param list<string> $paths    Candidate paths.
 * @param string       $original Attached file.
 */
function ladder_drop_temp( array $paths, string $original ): void {
	$tmp  = wp_normalize_path( trailingslashit( get_temp_dir() ) );
	$orig = wp_normalize_path( $original );
	$seen = array();
	foreach ( $paths as $path ) {
		if ( ! is_string( $path ) || '' === $path ) {
			continue;
		}
		$norm = wp_normalize_path( $path );
		if ( isset( $seen[ $norm ] ) || $norm === $orig ) {
			continue;
		}
		$seen[ $norm ] = true;
		if ( 0 !== strpos( $norm, $tmp ) || ! file_exists( $norm ) ) {
			continue;
		}
		wp_delete_file( $norm );
	}
}

/**
 * How large a dry-run JPEG is versus the original. May exceed 100 on a tiny PNG.
 *
 * @param int $bytes    Estimate.
 * @param int $original Original bytes.
 */
function ladder_pct( int $bytes, int $original ): int {
	if ( $original < 1 || $bytes < 0 ) {
		return 0;
	}
	return (int) round( ( $bytes / $original ) * 100 );
}

/**
 * @param array{quality?: int, bytes?: int, pct?: int} $rung Rung.
 */
function ladder_rung_note( array $rung ): string {
	$quality = isset( $rung['quality'] ) ? (int) $rung['quality'] : 0;
	$bytes   = isset( $rung['bytes'] ) ? (int) $rung['bytes'] : 0;
	$pct     = isset( $rung['pct'] ) ? (int) $rung['pct'] : 0;
	return sprintf(
		/* translators: 1: JPEG quality, 2: formatted bytes, 3: percent of original */
		__( 'JPEG %1$s · %2$s · %3$s%% of the original.', 'pocket-tools' ),
		number_format_i18n( $quality ),
		format_bytes( $bytes ),
		number_format_i18n( $pct )
	);
}

/**
 * @param array{title?: string, bytes?: int, rungs?: list<array{bytes?: int}>} $item Payload.
 */
function ladder_note( array $item ): string {
	$title = isset( $item['title'] ) ? (string) $item['title'] : '';
	$bytes = isset( $item['bytes'] ) ? (int) $item['bytes'] : 0;
	$best  = $bytes;
	if ( isset( $item['rungs'] ) && is_array( $item['rungs'] ) ) {
		foreach ( $item['rungs'] as $rung ) {
			if ( ! is_array( $rung ) ) {
				continue;
			}
			$n = isset( $rung['bytes'] ) ? (int) $rung['bytes'] : 0;
			if ( $n > 0 && ( $n < $best || $best < 1 ) ) {
				$best = $n;
			}
		}
	}
	return sprintf(
		/* translators: 1: attachment title, 2: original bytes, 3: smallest JPEG estimate */
		__( '%1$s · original %2$s · smallest JPEG would be %3$s. Original stayed.', 'pocket-tools' ),
		$title,
		format_bytes( $bytes ),
		format_bytes( $best )
	);
}

/**
 * Estimate JPEG sizes at four qualities. Temp files only. Original stays.
 *
 * @param int $attachment_id Attachment.
 * @return array{id: int, title: string, edit: string, bytes: int, rungs: list<array{quality: int, bytes: int, pct: int, label: string, note: string}>, note: string}|\WP_Error
 */
function ladder_attachment( int $attachment_id ) {
	if ( ! can_edit_attachment( $attachment_id ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot edit that image.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	$file = get_attached_file( $attachment_id );
	if ( ! is_string( $file ) || '' === $file || ! file_exists( $file ) ) {
		return new \WP_Error( 'pocket_tools_file', __( 'That original is gone from disk.', 'pocket-tools' ), array( 'status' => 404 ) );
	}
	load_media_api();
	$original = (int) filesize( $file );
	$rungs    = array();
	foreach ( ladder_steps() as $quality ) {
		$temps  = array();
		$editor = wp_get_image_editor( $file );
		if ( is_wp_error( $editor ) ) {
			return $editor;
		}
		$editor->set_quality( $quality );
		$tmp = wp_tempnam( 'pt-ladder.jpg', get_temp_dir() );
		if ( ! is_string( $tmp ) || '' === $tmp ) {
			return new \WP_Error( 'pocket_tools_ladder', __( 'Could not open a temp file for the ladder.', 'pocket-tools' ), array( 'status' => 500 ) );
		}
		$temps[] = $tmp;
		$temps[] = $tmp . '.jpg';
		$saved   = $editor->save( $tmp, 'image/jpeg' );
		$written = $tmp;
		if ( is_wp_error( $saved ) ) {
			ladder_drop_temp( $temps, $file );
			return $saved;
		}
		if ( is_array( $saved ) && ! empty( $saved['path'] ) ) {
			$written = (string) $saved['path'];
			$temps[] = $written;
		}
		$bytes = ( is_string( $written ) && file_exists( $written ) ) ? (int) filesize( $written ) : 0;
		ladder_drop_temp( $temps, $file );
		$rung         = array(
			'quality' => $quality,
			'bytes'   => $bytes,
			'pct'     => ladder_pct( $bytes, $original ),
			'label'   => format_bytes( $bytes ),
			'note'    => '',
		);
		$rung['note'] = ladder_rung_note( $rung );
		$rungs[]      = $rung;
	}
	if ( ! file_exists( $file ) || (int) filesize( $file ) !== $original ) {
		return new \WP_Error( 'pocket_tools_file', __( 'The original left the disk. That should not happen.', 'pocket-tools' ), array( 'status' => 500 ) );
	}
	$row         = duplicate_item( $attachment_id );
	$out         = array(
		'id'    => (int) $row['id'],
		'title' => (string) $row['title'],
		'edit'  => (string) $row['edit'],
		'bytes' => $original,
		'rungs' => $rungs,
		'note'  => '',
	);
	$out['note'] = ladder_note( $out );
	return $out;
}

/**
 * Ordered steps the recipe card can stack. Unknown keys never enter the pipeline.
 *
 * @return array<string, string>
 */
function recipe_keys(): array {
	return array(
		'rotate90' => __( 'Rotate 90°', 'pocket-tools' ),
		'flip'     => __( 'Flip horizontal', 'pocket-tools' ),
		'gray'     => __( 'Grayscale', 'pocket-tools' ),
		'jpeg'     => __( 'Save as JPEG', 'pocket-tools' ),
	);
}

/**
 * Unique known steps, capped so a recipe cannot stall the toolbox.
 *
 * @param mixed $value Raw REST value.
 * @return list<string>
 */
function sanitize_recipe_steps( $value ): array {
	if ( is_string( $value ) ) {
		$value = preg_split( '/[\s,]+/', $value, -1, PREG_SPLIT_NO_EMPTY );
	}
	if ( ! is_array( $value ) ) {
		return array();
	}
	$allowed = array_keys( recipe_keys() );
	$out     = array();
	foreach ( $value as $step ) {
		$key = sanitize_key( (string) $step );
		if ( '' === $key || ! in_array( $key, $allowed, true ) || in_array( $key, $out, true ) ) {
			continue;
		}
		$out[] = $key;
		if ( count( $out ) >= RECIPE_MAX ) {
			break;
		}
	}
	return $out;
}

/**
 * MIME of a local image path.
 *
 * @param string $path Absolute path.
 */
function recipe_path_mime( string $path ): string {
	$info = getimagesize( $path );
	if ( is_array( $info ) && ! empty( $info['mime'] ) ) {
		return (string) $info['mime'];
	}
	return 'image/jpeg';
}

/**
 * Labels for steps that actually ran.
 *
 * @param list<string> $steps Sanitized steps.
 * @return list<string>
 */
function recipe_labels( array $steps ): array {
	$keys = recipe_keys();
	$out  = array();
	foreach ( $steps as $step ) {
		if ( isset( $keys[ $step ] ) ) {
			$out[] = $keys[ $step ];
		}
	}
	return $out;
}

/**
 * @param array{title?: string, bytes?: int, width?: int, height?: int, labels?: list<string>, commit?: bool} $item Payload.
 */
function recipe_note( array $item ): string {
	$title  = isset( $item['title'] ) ? (string) $item['title'] : '';
	$bytes  = isset( $item['bytes'] ) ? (int) $item['bytes'] : 0;
	$width  = isset( $item['width'] ) ? (int) $item['width'] : 0;
	$height = isset( $item['height'] ) ? (int) $item['height'] : 0;
	$labels = isset( $item['labels'] ) && is_array( $item['labels'] ) ? $item['labels'] : array();
	$stack  = implode( ' · ', array_map( 'strval', $labels ) );
	if ( '' === $stack ) {
		$stack = __( 'no steps', 'pocket-tools' );
	}
	if ( empty( $item['commit'] ) ) {
		return sprintf(
			/* translators: 1: title, 2: bytes, 3: width, 4: height, 5: steps */
			__( 'Preview of %1$s · %2$s · %3$s×%4$s · %5$s. Original stayed.', 'pocket-tools' ),
			$title,
			format_bytes( $bytes ),
			number_format_i18n( $width ),
			number_format_i18n( $height ),
			$stack
		);
	}
	return sprintf(
		/* translators: 1: title, 2: bytes, 3: width, 4: height, 5: steps */
		__( 'Saved recipe of %1$s · %2$s · %3$s×%4$s · %5$s. Original stayed.', 'pocket-tools' ),
		$title,
		format_bytes( $bytes ),
		number_format_i18n( $width ),
		number_format_i18n( $height ),
		$stack
	);
}

/**
 * Tiny JPEG data URI for the preview pane. Never a remote URL.
 *
 * @param string $path Local image.
 */
function recipe_thumb_uri( string $path ): string {
	$im = gd_open_image( $path );
	if ( is_wp_error( $im ) ) {
		return '';
	}
	$width  = imagesx( $im );
	$height = imagesy( $im );
	if ( $width < 1 || $height < 1 ) {
		imagedestroy( $im );
		return '';
	}
	$max = 64;
	$nw  = $width;
	$nh  = $height;
	if ( $width > $max || $height > $max ) {
		if ( $width >= $height ) {
			$nw = $max;
			$nh = max( 1, (int) round( $height * $max / $width ) );
		} else {
			$nh = $max;
			$nw = max( 1, (int) round( $width * $max / $height ) );
		}
	}
	$out = imagecreatetruecolor( $nw, $nh );
	if ( false === $out ) {
		imagedestroy( $im );
		return '';
	}
	imagecopyresampled( $out, $im, 0, 0, 0, 0, $nw, $nh, $width, $height );
	ob_start();
	imagejpeg( $out, null, 50 );
	$bin = ob_get_clean();
	imagedestroy( $im );
	imagedestroy( $out );
	if ( ! is_string( $bin ) || '' === $bin ) {
		return '';
	}
	return 'data:image/jpeg;base64,' . base64_encode( $bin ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- JPEG data URI for the preview pane, never eval.
}

/**
 * Write an editor result into get_temp_dir(). Caller deletes the paths.
 *
 * @param \WP_Image_Editor $editor Editor.
 * @param string           $mime   Target MIME, empty to keep the source.
 * @return array{path: string, temps: list<string>, mime: string}|\WP_Error
 */
function recipe_editor_temp( $editor, string $mime = '' ) {
	$hint = 'pt-recipe';
	if ( 'image/jpeg' === $mime ) {
		$hint = 'pt-recipe.jpg';
	} elseif ( 'image/png' === $mime ) {
		$hint = 'pt-recipe.png';
	}
	$tmp = wp_tempnam( $hint, get_temp_dir() );
	if ( ! is_string( $tmp ) || '' === $tmp ) {
		return new \WP_Error( 'pocket_tools_recipe', __( 'Could not open a temp file for the recipe.', 'pocket-tools' ), array( 'status' => 500 ) );
	}
	$temps = array( $tmp, $tmp . '.jpg', $tmp . '.jpeg', $tmp . '.png' );
	$saved = ( '' !== $mime ) ? $editor->save( $tmp, $mime ) : $editor->save( $tmp );
	if ( is_wp_error( $saved ) ) {
		ladder_drop_temp( $temps, '' );
		return $saved;
	}
	$path = $tmp;
	if ( is_array( $saved ) && ! empty( $saved['path'] ) ) {
		$path    = (string) $saved['path'];
		$temps[] = $path;
	}
	$out_mime = $mime;
	if ( is_array( $saved ) && ! empty( $saved['mime-type'] ) ) {
		$out_mime = (string) $saved['mime-type'];
	}
	return array(
		'path'  => $path,
		'temps' => $temps,
		'mime'  => $out_mime,
	);
}

/**
 * Run the stacked steps on a temp copy. Original stays on disk.
 *
 * @param string       $file  Attached original.
 * @param list<string> $steps Sanitized steps.
 * @return array{path: string, temps: list<string>, mime: string}|\WP_Error
 */
function recipe_apply_steps( string $file, array $steps ) {
	$work  = $file;
	$temps = array();
	$mime  = recipe_path_mime( $file );
	foreach ( $steps as $step ) {
		if ( 'rotate90' === $step || 'flip' === $step ) {
			$method = ( 'rotate90' === $step ) ? 'rotate' : 'flip';
			if ( ! wp_image_editor_supports( array( 'methods' => array( $method ) ) ) ) {
				ladder_drop_temp( $temps, $file );
				return new \WP_Error( 'pocket_tools_recipe', __( 'This server cannot run that recipe step.', 'pocket-tools' ), array( 'status' => 400 ) );
			}
			$editor = wp_get_image_editor( $work );
			if ( is_wp_error( $editor ) ) {
				ladder_drop_temp( $temps, $file );
				return $editor;
			}
			if ( 'rotate90' === $step ) {
				$turned = $editor->rotate( 90 );
				if ( is_wp_error( $turned ) ) {
					ladder_drop_temp( $temps, $file );
					return $turned;
				}
			} else {
				$flipped = $editor->flip( true, false );
				if ( is_wp_error( $flipped ) ) {
					ladder_drop_temp( $temps, $file );
					return $flipped;
				}
			}
			$save_mime = in_array( $mime, array( 'image/jpeg', 'image/png' ), true ) ? $mime : '';
			$saved     = recipe_editor_temp( $editor, $save_mime );
			if ( is_wp_error( $saved ) ) {
				ladder_drop_temp( $temps, $file );
				return $saved;
			}
			$work  = $saved['path'];
			$temps = array_merge( $temps, $saved['temps'] );
			if ( '' !== $saved['mime'] ) {
				$mime = $saved['mime'];
			}
			continue;
		}
		if ( 'gray' === $step ) {
			$im = gd_open_image( $work );
			if ( is_wp_error( $im ) ) {
				ladder_drop_temp( $temps, $file );
				return $im;
			}
			if ( ! gd_to_gray( $im ) ) {
				imagedestroy( $im );
				ladder_drop_temp( $temps, $file );
				return new \WP_Error( 'pocket_tools_gray', __( 'That image could not be turned gray.', 'pocket-tools' ), array( 'status' => 400 ) );
			}
			$dest = wp_tempnam( 'pt-recipe-gray', get_temp_dir() );
			if ( ! is_string( $dest ) || '' === $dest ) {
				imagedestroy( $im );
				ladder_drop_temp( $temps, $file );
				return new \WP_Error( 'pocket_tools_recipe', __( 'Could not open a temp file for the recipe.', 'pocket-tools' ), array( 'status' => 500 ) );
			}
			$temps[] = $dest;
			if ( 'image/png' === $mime ) {
				$ok = imagepng( $im, $dest );
			} else {
				$ok   = imagejpeg( $im, $dest, 82 );
				$mime = 'image/jpeg';
			}
			imagedestroy( $im );
			if ( ! $ok || ! file_exists( $dest ) ) {
				ladder_drop_temp( $temps, $file );
				return new \WP_Error( 'pocket_tools_gray', __( 'That image could not be turned gray.', 'pocket-tools' ), array( 'status' => 500 ) );
			}
			$work = $dest;
			continue;
		}
		if ( 'jpeg' === $step ) {
			if ( ! wp_image_editor_supports( array( 'mime_type' => 'image/jpeg' ) ) ) {
				ladder_drop_temp( $temps, $file );
				return new \WP_Error( 'pocket_tools_jpeg', __( 'This server cannot write JPEG.', 'pocket-tools' ), array( 'status' => 400 ) );
			}
			$editor = wp_get_image_editor( $work );
			if ( is_wp_error( $editor ) ) {
				ladder_drop_temp( $temps, $file );
				return $editor;
			}
			$editor->set_quality( 82 );
			$saved = recipe_editor_temp( $editor, 'image/jpeg' );
			if ( is_wp_error( $saved ) ) {
				ladder_drop_temp( $temps, $file );
				return $saved;
			}
			$work  = $saved['path'];
			$temps = array_merge( $temps, $saved['temps'] );
			$mime  = 'image/jpeg';
		}
	}
	return array(
		'path'  => $work,
		'temps' => $temps,
		'mime'  => $mime,
	);
}

/**
 * Dry-run or save one stacked copy. Preview writes temp files only.
 *
 * @param int   $attachment_id Source image.
 * @param mixed $steps         Raw steps.
 * @param bool  $commit        True writes a library copy.
 * @return array{id: int, source: int, url: string, bytes: int, width: int, height: int, mime: string, steps: list<string>, labels: list<string>, preview: string, saved: int, commit: bool, note: string}|\WP_Error
 */
function recipe_run( int $attachment_id, $steps, bool $commit ) {
	if ( ! can_edit_attachment( $attachment_id ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot edit that file.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	$steps = sanitize_recipe_steps( $steps );
	if ( array() === $steps ) {
		return new \WP_Error( 'pocket_tools_recipe', __( 'Choose at least one recipe step.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	load_media_api();
	$file = get_attached_file( $attachment_id );
	if ( ! is_string( $file ) || ! file_exists( $file ) || ! wp_attachment_is_image( $attachment_id ) ) {
		return new \WP_Error( 'pocket_tools_image', __( 'That attachment is not an image.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$original = (int) filesize( $file );
	$worked   = recipe_apply_steps( $file, $steps );
	if ( is_wp_error( $worked ) ) {
		return $worked;
	}
	$path  = $worked['path'];
	$temps = $worked['temps'];
	$mime  = $worked['mime'];

	$size   = getimagesize( $path );
	$width  = ( is_array( $size ) && isset( $size[0] ) ) ? (int) $size[0] : 0;
	$height = ( is_array( $size ) && isset( $size[1] ) ) ? (int) $size[1] : 0;
	$bytes  = file_exists( $path ) ? (int) filesize( $path ) : 0;
	$labels = recipe_labels( $steps );
	$row    = duplicate_item( $attachment_id );
	$out    = array(
		'id'      => (int) $attachment_id,
		'source'  => (int) $attachment_id,
		'url'     => '',
		'bytes'   => $bytes,
		'width'   => $width,
		'height'  => $height,
		'mime'    => $mime,
		'steps'   => $steps,
		'labels'  => $labels,
		'preview' => recipe_thumb_uri( $path ),
		'saved'   => 0,
		'commit'  => false,
		'note'    => '',
	);
	if ( ! $commit ) {
		ladder_drop_temp( $temps, $file );
		if ( ! file_exists( $file ) || (int) filesize( $file ) !== $original ) {
			return new \WP_Error( 'pocket_tools_file', __( 'The original left the disk. That should not happen.', 'pocket-tools' ), array( 'status' => 500 ) );
		}
		$out['note'] = recipe_note(
			array(
				'title'  => (string) $row['title'],
				'bytes'  => $bytes,
				'width'  => $width,
				'height' => $height,
				'labels' => $labels,
				'commit' => false,
			)
		);
		return $out;
	}
	$editor = wp_get_image_editor( $path );
	if ( is_wp_error( $editor ) ) {
		ladder_drop_temp( $temps, $file );
		return $editor;
	}
	$dir = dirname( $file );
	$ext = ( 'image/jpeg' === $mime ) ? 'jpg' : pathinfo( $file, PATHINFO_EXTENSION );
	if ( '' === $ext ) {
		$ext = 'png';
	}
	$base  = pathinfo( $file, PATHINFO_FILENAME ) . '-recipe.' . $ext;
	$dest  = trailingslashit( $dir ) . wp_unique_filename( $dir, $base );
	$saved = ( 'image/jpeg' === $mime ) ? $editor->save( $dest, 'image/jpeg' ) : $editor->save( $dest );
	if ( is_wp_error( $saved ) ) {
		ladder_drop_temp( $temps, $file );
		return $saved;
	}
	if ( is_array( $saved ) && empty( $saved['mime-type'] ) ) {
		$saved['mime-type'] = $mime;
	}
	$title    = get_the_title( $attachment_id ) . ' ' . __( '(recipe)', 'pocket-tools' );
	$inserted = insert_saved_image( $saved, $attachment_id, $title );
	ladder_drop_temp( $temps, $file );
	if ( is_wp_error( $inserted ) ) {
		return $inserted;
	}
	if ( ! file_exists( $file ) || (int) filesize( $file ) !== $original ) {
		return new \WP_Error( 'pocket_tools_file', __( 'The original left the disk. That should not happen.', 'pocket-tools' ), array( 'status' => 500 ) );
	}
	update_post_meta( (int) $inserted['id'], META_RECIPE, $attachment_id );
	$out['id']     = (int) $inserted['id'];
	$out['url']    = (string) $inserted['url'];
	$out['bytes']  = (int) $inserted['bytes'];
	$out['saved']  = 1;
	$out['commit'] = true;
	$out['note']   = recipe_note(
		array(
			'title'  => (string) $row['title'],
			'bytes'  => (int) $inserted['bytes'],
			'width'  => $width,
			'height' => $height,
			'labels' => $labels,
			'commit' => true,
		)
	);
	return $out;
}

/**
 * @param int   $attachment_id Source image.
 * @param mixed $steps         Raw steps.
 */
function recipe_preview( int $attachment_id, $steps ) {
	return recipe_run( $attachment_id, $steps, false );
}

/**
 * @param int   $attachment_id Source image.
 * @param mixed $steps         Raw steps.
 */
function recipe_attachment( int $attachment_id, $steps ) {
	return recipe_run( $attachment_id, $steps, true );
}

/**
 * Trash a recipe copy. Never the original, never a force-delete.
 *
 * @param int $attachment_id Recipe output.
 * @return array{id: int, trashed: bool, note: string}|\WP_Error
 */
function trash_recipe_attachment( int $attachment_id ) {
	if ( ! can_edit_attachment( $attachment_id ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot edit that file.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	if ( ! current_user_can( 'delete_post', $attachment_id ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot trash that file.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	$source = (int) get_post_meta( $attachment_id, META_RECIPE, true );
	if ( $source < 1 ) {
		return new \WP_Error( 'pocket_tools_recipe', __( 'That file is not a recipe copy.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$trashed = wp_trash_post( $attachment_id );
	if ( ! $trashed ) {
		return new \WP_Error( 'pocket_tools_trash', __( 'WordPress would not trash that file.', 'pocket-tools' ), array( 'status' => 500 ) );
	}
	return array(
		'id'      => $attachment_id,
		'trashed' => true,
		'note'    => __( 'Moved the recipe copy to the trash. Original stayed.', 'pocket-tools' ),
	);
}

/**
 * Recent posts and pages the current user can edit. Titles only.
 *
 * @return array{items: list<array{id: int, title: string, thumb: int, thumbTitle: string}>, scanned: int}|\WP_Error
 */
function pin_posts() {
	if ( ! current_user_can( 'upload_files' ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot upload files.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	$query = new \WP_Query(
		array(
			'post_type'              => array( 'post', 'page' ),
			'post_status'            => 'publish',
			'posts_per_page'         => PIN_SCAN,
			'orderby'                => 'date',
			'order'                  => 'DESC',
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		)
	);
	$posts = is_array( $query->posts ) ? $query->posts : array();
	$items = array();
	foreach ( $posts as $post ) {
		if ( ! $post instanceof \WP_Post ) {
			continue;
		}
		$post_id = (int) $post->ID;
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			continue;
		}
		$thumb   = (int) get_post_thumbnail_id( $post_id );
		$items[] = array(
			'id'         => $post_id,
			'title'      => get_the_title( $post ),
			'thumb'      => $thumb,
			'thumbTitle' => $thumb > 0 ? get_the_title( $thumb ) : '',
		);
		if ( count( $items ) >= PIN_LIST ) {
			break;
		}
	}
	return array(
		'items'   => $items,
		'scanned' => count( $posts ),
	);
}

/**
 * Confirm the image and the post before writing anything.
 *
 * @param int $image_id Attachment.
 * @param int $post_id  Post or page.
 * @return array{image: int, post: int, prev: int, imageTitle: string, postTitle: string, prevTitle: string}|\WP_Error
 */
function pin_prepare( int $image_id, int $post_id ) {
	if ( ! current_user_can( 'upload_files' ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot upload files.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	if ( $post_id <= 0 || ! current_user_can( 'edit_post', $post_id ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot edit that post.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	$post = get_post( $post_id );
	if ( ! $post instanceof \WP_Post || ! in_array( $post->post_type, array( 'post', 'page' ), true ) ) {
		return new \WP_Error( 'pocket_tools_pin', __( 'Pick a post or page.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	if ( $image_id <= 0 || ! can_edit_attachment( $image_id ) || ! wp_attachment_is_image( $image_id ) ) {
		return new \WP_Error( 'pocket_tools_pin', __( 'Pick an image from the library.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$prev = (int) get_post_thumbnail_id( $post_id );
	return array(
		'image'      => $image_id,
		'post'       => $post_id,
		'prev'       => $prev,
		'imageTitle' => get_the_title( $image_id ),
		'postTitle'  => get_the_title( $post ),
		'prevTitle'  => $prev > 0 ? get_the_title( $prev ) : '',
	);
}

/**
 * Dry-run note. Nothing is written.
 *
 * @param int $image_id Attachment.
 * @param int $post_id  Post or page.
 * @return array{image: int, post: int, prev: int, same: int, note: string}|\WP_Error
 */
function pin_preview( int $image_id, int $post_id ) {
	$row = pin_prepare( $image_id, $post_id );
	if ( is_wp_error( $row ) ) {
		return $row;
	}
	$same = ( (int) $row['prev'] === (int) $row['image'] ) ? 1 : 0;
	if ( $same ) {
		$note = sprintf(
			/* translators: 1: image title, 2: post title */
			__( 'Preview: %1$s is already the featured image on %2$s.', 'pocket-tools' ),
			(string) $row['imageTitle'],
			(string) $row['postTitle']
		);
	} elseif ( (int) $row['prev'] > 0 ) {
		$note = sprintf(
			/* translators: 1: new image title, 2: current image title, 3: post title */
			__( 'Preview: %1$s would replace %2$s on %3$s.', 'pocket-tools' ),
			(string) $row['imageTitle'],
			(string) $row['prevTitle'],
			(string) $row['postTitle']
		);
	} else {
		$note = sprintf(
			/* translators: 1: image title, 2: post title */
			__( 'Preview: %1$s would cover %2$s. Currently empty.', 'pocket-tools' ),
			(string) $row['imageTitle'],
			(string) $row['postTitle']
		);
	}
	return array(
		'image' => (int) $row['image'],
		'post'  => (int) $row['post'],
		'prev'  => (int) $row['prev'],
		'same'  => $same,
		'note'  => $note,
	);
}

/**
 * Set the featured image and remember the previous one for undo.
 *
 * @param int $image_id Attachment.
 * @param int $post_id  Post or page.
 * @return array{image: int, post: int, prev: int, saved: int, note: string}|\WP_Error
 */
function pin_to_post( int $image_id, int $post_id ) {
	$row = pin_prepare( $image_id, $post_id );
	if ( is_wp_error( $row ) ) {
		return $row;
	}
	if ( (int) $row['prev'] === (int) $row['image'] ) {
		return new \WP_Error( 'pocket_tools_pin', __( 'That image is already the featured image.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$ok = set_post_thumbnail( (int) $row['post'], (int) $row['image'] );
	if ( ! $ok ) {
		// Tiny originals sometimes have no thumbnail size; the featured slot still uses this meta.
		$ok = (bool) update_post_meta( (int) $row['post'], '_thumbnail_id', (int) $row['image'] );
	}
	if ( ! $ok ) {
		return new \WP_Error( 'pocket_tools_pin', __( 'WordPress would not pin that image.', 'pocket-tools' ), array( 'status' => 500 ) );
	}
	update_post_meta(
		(int) $row['post'],
		META_PIN,
		array(
			'image' => (int) $row['image'],
			'prev'  => (int) $row['prev'],
		)
	);
	return array(
		'image' => (int) $row['image'],
		'post'  => (int) $row['post'],
		'prev'  => (int) $row['prev'],
		'saved' => 1,
		'note'  => sprintf(
			/* translators: 1: image title, 2: post title */
			__( 'Pinned %1$s to %2$s.', 'pocket-tools' ),
			(string) $row['imageTitle'],
			(string) $row['postTitle']
		),
	);
}

/**
 * Restore the previous featured image, or clear it.
 *
 * @param int $post_id Post or page.
 * @return array{post: int, restored: int, note: string}|\WP_Error
 */
function pin_undo( int $post_id ) {
	if ( ! current_user_can( 'upload_files' ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot upload files.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	if ( $post_id <= 0 || ! current_user_can( 'edit_post', $post_id ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot edit that post.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	$saved = get_post_meta( $post_id, META_PIN, true );
	if ( ! is_array( $saved ) || empty( $saved['image'] ) ) {
		return new \WP_Error( 'pocket_tools_pin', __( 'That post has no pin to undo.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$image = (int) $saved['image'];
	$prev  = isset( $saved['prev'] ) ? (int) $saved['prev'] : 0;
	$now   = (int) get_post_thumbnail_id( $post_id );
	if ( $now !== $image ) {
		return new \WP_Error( 'pocket_tools_pin', __( 'The featured image changed since this pin.', 'pocket-tools' ), array( 'status' => 409 ) );
	}
	if ( $prev > 0 ) {
		$ok = set_post_thumbnail( $post_id, $prev );
		if ( ! $ok ) {
			$ok = (bool) update_post_meta( $post_id, '_thumbnail_id', $prev );
		}
	} else {
		$ok = delete_post_thumbnail( $post_id );
		if ( ! $ok ) {
			$ok = (bool) delete_post_meta( $post_id, '_thumbnail_id' );
		}
	}
	if ( ! $ok ) {
		return new \WP_Error( 'pocket_tools_pin', __( 'WordPress would not move that pin.', 'pocket-tools' ), array( 'status' => 500 ) );
	}
	delete_post_meta( $post_id, META_PIN );
	return array(
		'post'     => $post_id,
		'restored' => $prev,
		'note'     => sprintf(
			/* translators: %s: post title */
			__( 'Moved the pin off %s.', 'pocket-tools' ),
			get_the_title( $post_id )
		),
	);
}

/**
 * A figure WordPress will keep in post content. Empty when the file is gone.
 *
 * @param int $image_id Attachment.
 */
function place_figure( int $image_id ): string {
	$img = wp_get_attachment_image(
		$image_id,
		'large',
		false,
		array(
			'class' => 'pt-place-img wp-image-' . $image_id,
		)
	);
	if ( '' === $img ) {
		$img = wp_get_attachment_image(
			$image_id,
			'full',
			false,
			array(
				'class' => 'pt-place-img wp-image-' . $image_id,
			)
		);
	}
	if ( '' === $img ) {
		return '';
	}
	return '<figure class="pt-place">' . $img . '</figure>';
}

/**
 * True when this attachment already appears in the post HTML.
 *
 * @param string $content Post content.
 * @param int    $image_id Attachment.
 */
function place_has_image( string $content, int $image_id ): bool {
	if ( $image_id <= 0 || '' === $content ) {
		return false;
	}
	if ( false !== strpos( $content, 'wp-image-' . (string) $image_id ) ) {
		return true;
	}
	$url = wp_get_attachment_url( $image_id );
	return is_string( $url ) && '' !== $url && false !== strpos( $content, $url );
}

/**
 * Confirm the image and the post before writing anything.
 *
 * @param int $image_id Attachment.
 * @param int $post_id  Post or page.
 * @return array{image: int, post: int, imageTitle: string, postTitle: string, prev: string, figure: string}|\WP_Error
 */
function place_prepare( int $image_id, int $post_id ) {
	if ( ! current_user_can( 'upload_files' ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot upload files.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	if ( $post_id <= 0 || ! current_user_can( 'edit_post', $post_id ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot edit that post.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	$post = get_post( $post_id );
	if ( ! $post instanceof \WP_Post || ! in_array( $post->post_type, array( 'post', 'page' ), true ) ) {
		return new \WP_Error( 'pocket_tools_place', __( 'Pick a post or page.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	if ( $image_id <= 0 || ! can_edit_attachment( $image_id ) || ! wp_attachment_is_image( $image_id ) ) {
		return new \WP_Error( 'pocket_tools_place', __( 'Pick an image from the library.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$figure = place_figure( $image_id );
	if ( '' === $figure ) {
		return new \WP_Error( 'pocket_tools_place', __( 'That image has no file WordPress can place.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	return array(
		'image'      => $image_id,
		'post'       => $post_id,
		'imageTitle' => get_the_title( $image_id ),
		'postTitle'  => get_the_title( $post ),
		'prev'       => (string) $post->post_content,
		'figure'     => $figure,
	);
}

/**
 * Dry-run of the figure as text. Nothing is written.
 *
 * @param int $image_id Attachment.
 * @param int $post_id  Post or page.
 * @return array{image: int, post: int, same: int, copy: string, note: string}|\WP_Error
 */
function place_preview( int $image_id, int $post_id ) {
	$row = place_prepare( $image_id, $post_id );
	if ( is_wp_error( $row ) ) {
		return $row;
	}
	$same = place_has_image( (string) $row['prev'], (int) $row['image'] ) ? 1 : 0;
	if ( $same ) {
		$note = sprintf(
			/* translators: 1: image title, 2: post title */
			__( 'Preview: %1$s is already in %2$s.', 'pocket-tools' ),
			(string) $row['imageTitle'],
			(string) $row['postTitle']
		);
	} else {
		$note = sprintf(
			/* translators: 1: image title, 2: post title */
			__( 'Preview: %1$s would be placed in %2$s. The figure is shown as text.', 'pocket-tools' ),
			(string) $row['imageTitle'],
			(string) $row['postTitle']
		);
	}
	return array(
		'image' => (int) $row['image'],
		'post'  => (int) $row['post'],
		'same'  => $same,
		'copy'  => (string) $row['figure'],
		'note'  => $note,
	);
}

/**
 * Append the figure and remember the previous content for undo.
 *
 * @param int $image_id Attachment.
 * @param int $post_id  Post or page.
 * @return array{image: int, post: int, saved: int, copy: string, note: string}|\WP_Error
 */
function place_in_post( int $image_id, int $post_id ) {
	$row = place_prepare( $image_id, $post_id );
	if ( is_wp_error( $row ) ) {
		return $row;
	}
	if ( place_has_image( (string) $row['prev'], (int) $row['image'] ) ) {
		return new \WP_Error( 'pocket_tools_place', __( 'That image is already in the post.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$prev  = (string) $row['prev'];
	$next  = rtrim( $prev );
	$next  = ( '' === $next ) ? (string) $row['figure'] : $next . "\n\n" . (string) $row['figure'];
	$saved = wp_update_post(
		wp_slash(
			array(
				'ID'           => (int) $row['post'],
				'post_content' => $next,
			)
		),
		true
	);
	if ( is_wp_error( $saved ) || (int) $saved < 1 ) {
		return new \WP_Error( 'pocket_tools_place', __( 'WordPress would not place that image.', 'pocket-tools' ), array( 'status' => 500 ) );
	}
	$fresh = get_post( (int) $row['post'] );
	$body  = $fresh instanceof \WP_Post ? (string) $fresh->post_content : '';
	if ( ! place_has_image( $body, (int) $row['image'] ) ) {
		return new \WP_Error( 'pocket_tools_place', __( 'WordPress would not keep that figure.', 'pocket-tools' ), array( 'status' => 500 ) );
	}
	update_post_meta(
		(int) $row['post'],
		META_PLACE,
		array(
			'image' => (int) $row['image'],
			'prev'  => $prev,
			'hash'  => md5( $body ),
		)
	);
	return array(
		'image' => (int) $row['image'],
		'post'  => (int) $row['post'],
		'saved' => 1,
		'copy'  => (string) $row['figure'],
		'note'  => sprintf(
			/* translators: 1: image title, 2: post title */
			__( 'Placed %1$s in %2$s.', 'pocket-tools' ),
			(string) $row['imageTitle'],
			(string) $row['postTitle']
		),
	);
}

/**
 * Restore the previous post content.
 *
 * @param int $post_id Post or page.
 * @return array{post: int, note: string}|\WP_Error
 */
function place_undo( int $post_id ) {
	if ( ! current_user_can( 'upload_files' ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot upload files.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	if ( $post_id <= 0 || ! current_user_can( 'edit_post', $post_id ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot edit that post.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	$saved = get_post_meta( $post_id, META_PLACE, true );
	if ( ! is_array( $saved ) || empty( $saved['image'] ) || ! array_key_exists( 'prev', $saved ) ) {
		return new \WP_Error( 'pocket_tools_place', __( 'That post has no placement to undo.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$post = get_post( $post_id );
	if ( ! $post instanceof \WP_Post ) {
		return new \WP_Error( 'pocket_tools_place', __( 'Pick a post or page.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$hash = isset( $saved['hash'] ) ? (string) $saved['hash'] : '';
	if ( '' === $hash || md5( (string) $post->post_content ) !== $hash ) {
		return new \WP_Error( 'pocket_tools_place', __( 'The post changed since this placement.', 'pocket-tools' ), array( 'status' => 409 ) );
	}
	$ok = wp_update_post(
		wp_slash(
			array(
				'ID'           => $post_id,
				'post_content' => (string) $saved['prev'],
			)
		),
		true
	);
	if ( is_wp_error( $ok ) || (int) $ok < 1 ) {
		return new \WP_Error( 'pocket_tools_place', __( 'WordPress would not move that placement.', 'pocket-tools' ), array( 'status' => 500 ) );
	}
	delete_post_meta( $post_id, META_PLACE );
	return array(
		'post' => $post_id,
		'note' => sprintf(
			/* translators: %s: post title */
			__( 'Moved the placement off %s.', 'pocket-tools' ),
			get_the_title( $post_id )
		),
	);
}

/**
 * First image markup in post HTML. Empty when none.
 *
 * @param string $html Post content.
 * @return array{markup: string, start: int, id: int}
 */
function swap_match( string $html ): array {
	if ( '' === $html ) {
		return array();
	}
	if ( preg_match( '/<figure\b[^>]*>.*?wp-image-(\d+).*?<\/figure>/is', $html, $found, PREG_OFFSET_CAPTURE ) ) {
		return array(
			'markup' => (string) $found[0][0],
			'start'  => (int) $found[0][1],
			'id'     => (int) $found[1][0],
		);
	}
	if ( preg_match( '/<img\b[^>]*wp-image-(\d+)[^>]*>/is', $html, $found, PREG_OFFSET_CAPTURE ) ) {
		return array(
			'markup' => (string) $found[0][0],
			'start'  => (int) $found[0][1],
			'id'     => (int) $found[1][0],
		);
	}
	return array();
}

/**
 * A figure WordPress will keep in post content. Empty when the file is gone.
 *
 * @param int $image_id Attachment.
 */
function swap_figure( int $image_id ): string {
	$img = wp_get_attachment_image(
		$image_id,
		'large',
		false,
		array(
			'class' => 'pt-swap-img wp-image-' . $image_id,
		)
	);
	if ( '' === $img ) {
		$img = wp_get_attachment_image(
			$image_id,
			'full',
			false,
			array(
				'class' => 'pt-swap-img wp-image-' . $image_id,
			)
		);
	}
	if ( '' === $img ) {
		return '';
	}
	return '<figure class="pt-swap">' . $img . '</figure>';
}

/**
 * Recent posts that already have an image in the content. Titles only.
 *
 * @return array{items: list<array{id: int, title: string}>, scanned: int}|\WP_Error
 */
function swap_posts() {
	if ( ! current_user_can( 'upload_files' ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot upload files.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	$query = new \WP_Query(
		array(
			'post_type'              => array( 'post', 'page' ),
			'post_status'            => 'publish',
			'posts_per_page'         => PIN_SCAN,
			'orderby'                => 'date',
			'order'                  => 'DESC',
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		)
	);
	$posts = is_array( $query->posts ) ? $query->posts : array();
	$items = array();
	foreach ( $posts as $post ) {
		if ( ! $post instanceof \WP_Post ) {
			continue;
		}
		$post_id = (int) $post->ID;
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			continue;
		}
		if ( array() === swap_match( (string) $post->post_content ) ) {
			continue;
		}
		$items[] = array(
			'id'    => $post_id,
			'title' => get_the_title( $post ),
		);
		if ( count( $items ) >= PIN_LIST ) {
			break;
		}
	}
	return array(
		'items'   => $items,
		'scanned' => count( $posts ),
	);
}

/**
 * Confirm the replacement and the post before writing anything.
 *
 * @param int $image_id Attachment.
 * @param int $post_id  Post or page.
 * @return array{image: int, post: int, prev_id: int, imageTitle: string, postTitle: string, prevTitle: string, prev: string, figure: string, markup: string, start: int}|\WP_Error
 */
function swap_prepare( int $image_id, int $post_id ) {
	if ( ! current_user_can( 'upload_files' ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot upload files.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	if ( $post_id <= 0 || ! current_user_can( 'edit_post', $post_id ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot edit that post.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	$post = get_post( $post_id );
	if ( ! $post instanceof \WP_Post || ! in_array( $post->post_type, array( 'post', 'page' ), true ) ) {
		return new \WP_Error( 'pocket_tools_swap', __( 'Pick a post or page.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	if ( $image_id <= 0 || ! can_edit_attachment( $image_id ) || ! wp_attachment_is_image( $image_id ) ) {
		return new \WP_Error( 'pocket_tools_swap', __( 'Pick an image from the library.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$html  = (string) $post->post_content;
	$match = swap_match( $html );
	if ( array() === $match ) {
		return new \WP_Error( 'pocket_tools_swap', __( 'That post has no picture in the content to swap.', 'pocket-tools' ), array( 'status' => 409 ) );
	}
	$figure = swap_figure( $image_id );
	if ( '' === $figure ) {
		return new \WP_Error( 'pocket_tools_swap', __( 'That image has no file WordPress can swap in.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	return array(
		'image'      => $image_id,
		'post'       => $post_id,
		'prev_id'    => (int) $match['id'],
		'imageTitle' => get_the_title( $image_id ),
		'postTitle'  => get_the_title( $post ),
		'prevTitle'  => get_the_title( (int) $match['id'] ),
		'prev'       => $html,
		'figure'     => $figure,
		'markup'     => (string) $match['markup'],
		'start'      => (int) $match['start'],
	);
}

/**
 * Dry-run of the new figure as text. Nothing is written.
 *
 * @param int $image_id Attachment.
 * @param int $post_id  Post or page.
 * @return array{image: int, post: int, same: int, copy: string, note: string}|\WP_Error
 */
function swap_preview( int $image_id, int $post_id ) {
	$row = swap_prepare( $image_id, $post_id );
	if ( is_wp_error( $row ) ) {
		return $row;
	}
	$same = ( (int) $row['prev_id'] === (int) $row['image'] ) ? 1 : 0;
	if ( $same ) {
		$note = sprintf(
			/* translators: 1: image title, 2: post title */
			__( 'Preview: %1$s is already the first picture in %2$s.', 'pocket-tools' ),
			(string) $row['imageTitle'],
			(string) $row['postTitle']
		);
	} else {
		$note = sprintf(
			/* translators: 1: new image title, 2: current image title, 3: post title */
			__( 'Preview: %1$s would replace %2$s in %3$s. The figure is shown as text.', 'pocket-tools' ),
			(string) $row['imageTitle'],
			(string) $row['prevTitle'],
			(string) $row['postTitle']
		);
	}
	return array(
		'image' => (int) $row['image'],
		'post'  => (int) $row['post'],
		'same'  => $same,
		'copy'  => (string) $row['figure'],
		'note'  => $note,
	);
}

/**
 * Replace the first picture and remember the previous content for undo.
 *
 * @param int $image_id Attachment.
 * @param int $post_id  Post or page.
 * @return array{image: int, post: int, saved: int, copy: string, note: string}|\WP_Error
 */
function swap_in_post( int $image_id, int $post_id ) {
	$row = swap_prepare( $image_id, $post_id );
	if ( is_wp_error( $row ) ) {
		return $row;
	}
	if ( (int) $row['prev_id'] === (int) $row['image'] ) {
		return new \WP_Error( 'pocket_tools_swap', __( 'That image is already the first picture.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$prev  = (string) $row['prev'];
	$start = (int) $row['start'];
	$old   = (string) $row['markup'];
	$next  = substr( $prev, 0, $start ) . (string) $row['figure'] . substr( $prev, $start + strlen( $old ) );
	$saved = wp_update_post(
		wp_slash(
			array(
				'ID'           => (int) $row['post'],
				'post_content' => $next,
			)
		),
		true
	);
	if ( is_wp_error( $saved ) || (int) $saved < 1 ) {
		return new \WP_Error( 'pocket_tools_swap', __( 'WordPress would not swap that picture.', 'pocket-tools' ), array( 'status' => 500 ) );
	}
	$fresh = get_post( (int) $row['post'] );
	$body  = $fresh instanceof \WP_Post ? (string) $fresh->post_content : '';
	$now   = swap_match( $body );
	if ( array() === $now || (int) $now['id'] !== (int) $row['image'] ) {
		return new \WP_Error( 'pocket_tools_swap', __( 'WordPress would not keep that figure.', 'pocket-tools' ), array( 'status' => 500 ) );
	}
	update_post_meta(
		(int) $row['post'],
		META_SWAP,
		array(
			'image' => (int) $row['image'],
			'prev'  => $prev,
			'hash'  => md5( $body ),
		)
	);
	return array(
		'image' => (int) $row['image'],
		'post'  => (int) $row['post'],
		'saved' => 1,
		'copy'  => (string) $row['figure'],
		'note'  => sprintf(
			/* translators: 1: image title, 2: post title */
			__( 'Swapped %1$s into %2$s.', 'pocket-tools' ),
			(string) $row['imageTitle'],
			(string) $row['postTitle']
		),
	);
}

/**
 * Restore the previous post content.
 *
 * @param int $post_id Post or page.
 * @return array{post: int, note: string}|\WP_Error
 */
function swap_undo( int $post_id ) {
	if ( ! current_user_can( 'upload_files' ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot upload files.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	if ( $post_id <= 0 || ! current_user_can( 'edit_post', $post_id ) ) {
		return new \WP_Error( 'pocket_tools_cap', __( 'You cannot edit that post.', 'pocket-tools' ), array( 'status' => 403 ) );
	}
	$saved = get_post_meta( $post_id, META_SWAP, true );
	if ( ! is_array( $saved ) || empty( $saved['image'] ) || ! array_key_exists( 'prev', $saved ) ) {
		return new \WP_Error( 'pocket_tools_swap', __( 'That post has no picture swap to undo.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$post = get_post( $post_id );
	if ( ! $post instanceof \WP_Post ) {
		return new \WP_Error( 'pocket_tools_swap', __( 'Pick a post or page.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$hash = isset( $saved['hash'] ) ? (string) $saved['hash'] : '';
	if ( '' === $hash || md5( (string) $post->post_content ) !== $hash ) {
		return new \WP_Error( 'pocket_tools_swap', __( 'The post changed since this swap.', 'pocket-tools' ), array( 'status' => 409 ) );
	}
	$ok = wp_update_post(
		wp_slash(
			array(
				'ID'           => $post_id,
				'post_content' => (string) $saved['prev'],
			)
		),
		true
	);
	if ( is_wp_error( $ok ) || (int) $ok < 1 ) {
		return new \WP_Error( 'pocket_tools_swap', __( 'WordPress would not move that swap.', 'pocket-tools' ), array( 'status' => 500 ) );
	}
	delete_post_meta( $post_id, META_SWAP );
	return array(
		'post' => $post_id,
		'note' => sprintf(
			/* translators: %s: post title */
			__( 'Moved the swap off %s.', 'pocket-tools' ),
			get_the_title( $post_id )
		),
	);
}
