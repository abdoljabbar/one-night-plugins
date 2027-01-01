<?php
/**
 * Tool catalog and per-user favorites.
 *
 * @package OneNight\PocketTools
 */

namespace OneNight\PocketTools;

defined( 'ABSPATH' ) || exit;

/**
 * Tools the current user is allowed to see.
 *
 * @return array<string, array{label: string, group: string, cap: string}>
 */
function tools_catalog(): array {
	$all = array(
		'compress'   => array(
			'label' => __( 'Compress image', 'pocket-tools' ),
			'group' => 'media',
			'cap'   => 'upload',
		),
		'webp'       => array(
			'label' => __( 'Convert to WebP', 'pocket-tools' ),
			'group' => 'media',
			'cap'   => 'upload',
		),
		'batch'      => array(
			'label' => __( 'Batch images', 'pocket-tools' ),
			'group' => 'media',
			'cap'   => 'upload',
		),
		'duplicates' => array(
			'label' => __( 'Duplicate images', 'pocket-tools' ),
			'group' => 'media',
			'cap'   => 'upload',
		),
		'unused'     => array(
			'label' => __( 'Unused images', 'pocket-tools' ),
			'group' => 'media',
			'cap'   => 'upload',
		),
		'missing'    => array(
			'label' => __( 'Missing files', 'pocket-tools' ),
			'group' => 'media',
			'cap'   => 'upload',
		),
		'where'      => array(
			'label' => __( 'Where is this image used?', 'pocket-tools' ),
			'group' => 'media',
			'cap'   => 'upload',
		),
		'weight'     => array(
			'label' => __( 'Heaviest files', 'pocket-tools' ),
			'group' => 'media',
			'cap'   => 'upload',
		),
		'swatch'     => array(
			'label' => __( 'Colour sampler', 'pocket-tools' ),
			'group' => 'media',
			'cap'   => 'upload',
		),
		'sizes'      => array(
			'label' => __( 'Generated sizes', 'pocket-tools' ),
			'group' => 'media',
			'cap'   => 'upload',
		),
		'rebuild'    => array(
			'label' => __( 'Rebuild sizes', 'pocket-tools' ),
			'group' => 'media',
			'cap'   => 'upload',
		),
		'ladder'     => array(
			'label' => __( 'JPEG quality ladder', 'pocket-tools' ),
			'group' => 'media',
			'cap'   => 'upload',
		),
		'jpeg'       => array(
			'label' => __( 'Copy as JPEG', 'pocket-tools' ),
			'group' => 'media',
			'cap'   => 'upload',
		),
		'gray'       => array(
			'label' => __( 'Grayscale copy', 'pocket-tools' ),
			'group' => 'media',
			'cap'   => 'upload',
		),
		'reshape'    => array(
			'label' => __( 'Crop & resize', 'pocket-tools' ),
			'group' => 'media',
			'cap'   => 'upload',
		),
		'rotate'     => array(
			'label' => __( 'Rotate & flip', 'pocket-tools' ),
			'group' => 'media',
			'cap'   => 'upload',
		),
		'exif'       => array(
			'label' => __( 'Strip metadata', 'pocket-tools' ),
			'group' => 'media',
			'cap'   => 'upload',
		),
		'sideload'   => array(
			'label' => __( 'Sideload a file', 'pocket-tools' ),
			'group' => 'media',
			'cap'   => 'upload',
		),
		'paste'      => array(
			'label' => __( 'Paste an image', 'pocket-tools' ),
			'group' => 'media',
			'cap'   => 'upload',
		),
		'replace'    => array(
			'label' => __( 'Replace file', 'pocket-tools' ),
			'group' => 'media',
			'cap'   => 'upload',
		),
		'recipe'     => array(
			'label' => __( 'Image recipe', 'pocket-tools' ),
			'group' => 'media',
			'cap'   => 'upload',
		),
		'pin'        => array(
			'label' => __( 'Pin to a post', 'pocket-tools' ),
			'group' => 'media',
			'cap'   => 'upload',
		),
		'place'      => array(
			'label' => __( 'Place in a post', 'pocket-tools' ),
			'group' => 'media',
			'cap'   => 'upload',
		),
		'swap'       => array(
			'label' => __( 'Swap the picture', 'pocket-tools' ),
			'group' => 'media',
			'cap'   => 'upload',
		),
		'twins'      => array(
			'label' => __( 'Compare twins', 'pocket-tools' ),
			'group' => 'media',
			'cap'   => 'upload',
		),
		'alt'        => array(
			'label' => __( 'Alt text clinic', 'pocket-tools' ),
			'group' => 'media',
			'cap'   => 'upload',
		),
		'qr'         => array(
			'label' => __( 'QR code', 'pocket-tools' ),
			'group' => 'fun',
			'cap'   => 'upload',
		),
		'chart'      => array(
			'label' => __( 'Chart from table', 'pocket-tools' ),
			'group' => 'fun',
			'cap'   => 'upload',
		),
		'color'      => array(
			'label' => __( 'Colour converter', 'pocket-tools' ),
			'group' => 'text',
			'cap'   => 'upload',
		),
		'slug'       => array(
			'label' => __( 'Slug tester', 'pocket-tools' ),
			'group' => 'text',
			'cap'   => 'upload',
		),
		'regex'      => array(
			'label' => __( 'Regex tester', 'pocket-tools' ),
			'group' => 'text',
			'cap'   => 'upload',
		),
		'base64'     => array(
			'label' => __( 'Base64', 'pocket-tools' ),
			'group' => 'text',
			'cap'   => 'upload',
		),
		'hash'       => array(
			'label' => __( 'Hash', 'pocket-tools' ),
			'group' => 'text',
			'cap'   => 'upload',
		),
		'json'       => array(
			'label' => __( 'JSON formatter', 'pocket-tools' ),
			'group' => 'text',
			'cap'   => 'upload',
		),
		'audit'      => array(
			'label' => __( 'Content auditor', 'pocket-tools' ),
			'group' => 'text',
			'cap'   => 'upload',
		),
		'outline'    => array(
			'label' => __( 'Heading outline', 'pocket-tools' ),
			'group' => 'text',
			'cap'   => 'upload',
		),
		'stitch'     => array(
			'label' => __( 'Internal stitch', 'pocket-tools' ),
			'group' => 'text',
			'cap'   => 'upload',
		),
		'diff'       => array(
			'label' => __( 'Line diff', 'pocket-tools' ),
			'group' => 'text',
			'cap'   => 'upload',
		),
		'revisions'  => array(
			'label' => __( 'Revision compare', 'pocket-tools' ),
			'group' => 'text',
			'cap'   => 'upload',
		),
		'clock'      => array(
			'label' => __( 'Timestamp lab', 'pocket-tools' ),
			'group' => 'text',
			'cap'   => 'upload',
		),
		'url'        => array(
			'label' => __( 'URL lab', 'pocket-tools' ),
			'group' => 'text',
			'cap'   => 'upload',
		),
		'rewrite'    => array(
			'label' => __( 'Permalink lab', 'pocket-tools' ),
			'group' => 'text',
			'cap'   => 'upload',
		),
		'kses'       => array(
			'label' => __( 'KSES lab', 'pocket-tools' ),
			'group' => 'text',
			'cap'   => 'upload',
		),
		'email'      => array(
			'label' => __( 'Email lab', 'pocket-tools' ),
			'group' => 'text',
			'cap'   => 'upload',
		),
		'pulse'      => array(
			'label' => __( 'Site pulse', 'pocket-tools' ),
			'group' => 'site',
			'cap'   => 'manage',
		),
		'pantry'     => array(
			'label' => __( 'Site pantry', 'pocket-tools' ),
			'group' => 'site',
			'cap'   => 'manage',
		),
		'cron'       => array(
			'label' => __( 'Cron viewer', 'pocket-tools' ),
			'group' => 'site',
			'cap'   => 'manage',
		),
	);
	$out = array();
	foreach ( $all as $slug => $item ) {
		if ( 'manage' === $item['cap'] && ! can_manage() ) {
			continue;
		}
		$out[ $slug ] = $item;
	}
	return $out;
}

/**
 * Catalog rows for the command palette.
 *
 * @return array<int, array{id: string, label: string, group: string}>
 */
function tools_payload(): array {
	$out = array();
	foreach ( tools_catalog() as $slug => $item ) {
		$out[] = array(
			'id'    => (string) $slug,
			'label' => (string) $item['label'],
			'group' => (string) $item['group'],
		);
	}
	return $out;
}

/**
 * How many tools the current user can see, by shelf. Totals only.
 *
 * @return array{media: int, text: int, fun: int, site: int, all: int}
 */
function tool_counts(): array {
	$out = array(
		'media' => 0,
		'text'  => 0,
		'fun'   => 0,
		'site'  => 0,
		'all'   => 0,
	);
	foreach ( tools_catalog() as $item ) {
		$group = (string) $item['group'];
		if ( isset( $out[ $group ] ) ) {
			++$out[ $group ];
		}
		++$out['all'];
	}
	return $out;
}

/**
 * Keep only slugs the current user can see.
 *
 * @param mixed $value Raw list.
 * @return array<int, string>
 */
function sanitize_tool_slugs( $value ): array {
	$raw = array();
	if ( is_string( $value ) ) {
		$raw = explode( ',', $value );
	} elseif ( is_array( $value ) ) {
		$raw = $value;
	}
	$ok  = array_keys( tools_catalog() );
	$out = array();
	foreach ( $raw as $slug ) {
		$key = sanitize_key( (string) $slug );
		if ( '' === $key || ! in_array( $key, $ok, true ) || in_array( $key, $out, true ) ) {
			continue;
		}
		$out[] = $key;
	}
	return array_slice( $out, 0, 24 );
}

/**
 * Current user's favorite tool slugs.
 *
 * @return array<int, string>
 */
function favorites(): array {
	$uid = get_current_user_id();
	if ( $uid < 1 ) {
		return array();
	}
	return sanitize_tool_slugs( get_user_meta( $uid, META_FAVS, true ) );
}

/**
 * @param array<int, string> $slugs Favorite slugs.
 * @return array<int, string>
 */
function save_favorites( array $slugs ): array {
	$clean = sanitize_tool_slugs( $slugs );
	$uid   = get_current_user_id();
	if ( $uid < 1 ) {
		return $clean;
	}
	update_user_meta( $uid, META_FAVS, $clean );
	return $clean;
}
