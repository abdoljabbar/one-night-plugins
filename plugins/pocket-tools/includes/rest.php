<?php
/**
 * REST routes for the server-side tools.
 *
 * @package OneNight\PocketTools
 */

namespace OneNight\PocketTools;

defined( 'ABSPATH' ) || exit;

/**
 * Register routes under pocket-tools/v1.
 */
function register_routes(): void {
	register_rest_route(
		REST_NS,
		'/compress',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_compress',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
			'args'                => array(
				'id'      => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
				'quality' => array(
					'type'    => 'integer',
					'default' => 75,
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/webp',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_webp',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
			'args'                => array(
				'id'      => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
				'quality' => array(
					'type'    => 'integer',
					'default' => 75,
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/batch-images',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_batch_images',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
			'args'                => array(
				'ids'     => array(
					'required'          => true,
					'sanitize_callback' => __NAMESPACE__ . '\\sanitize_id_list',
				),
				'op'      => array(
					'type'              => 'string',
					'default'           => 'compress',
					'sanitize_callback' => 'sanitize_key',
				),
				'quality' => array(
					'type'    => 'integer',
					'default' => 75,
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/duplicates',
		array(
			'methods'             => 'GET',
			'callback'            => __NAMESPACE__ . '\\rest_duplicates',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
		)
	);
	register_rest_route(
		REST_NS,
		'/twins',
		array(
			array(
				'methods'             => 'GET',
				'callback'            => __NAMESPACE__ . '\\rest_twins',
				'permission_callback' => __NAMESPACE__ . '\\can_upload',
			),
			array(
				'methods'             => 'POST',
				'callback'            => __NAMESPACE__ . '\\rest_twins_keep',
				'permission_callback' => __NAMESPACE__ . '\\can_upload',
				'args'                => array(
					'ids' => array(
						'required'          => true,
						'sanitize_callback' => __NAMESPACE__ . '\\sanitize_twin_ids',
					),
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/twins-preview',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_twins_preview',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
			'args'                => array(
				'ids' => array(
					'required'          => true,
					'sanitize_callback' => __NAMESPACE__ . '\\sanitize_twin_ids',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/twins-undo',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_twins_undo',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
		)
	);
	register_rest_route(
		REST_NS,
		'/audit-posts',
		array(
			'methods'             => 'GET',
			'callback'            => __NAMESPACE__ . '\\rest_audit_posts',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
		)
	);
	register_rest_route(
		REST_NS,
		'/audit-preview',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_audit_preview',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
			'args'                => array(
				'post'  => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
				'codes' => array(
					'required'          => true,
					'sanitize_callback' => __NAMESPACE__ . '\\sanitize_audit_codes',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/audit',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_audit',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
			'args'                => array(
				'post'  => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
				'codes' => array(
					'required'          => true,
					'sanitize_callback' => __NAMESPACE__ . '\\sanitize_audit_codes',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/audit-undo',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_audit_undo',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
			'args'                => array(
				'post' => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/outline-posts',
		array(
			'methods'             => 'GET',
			'callback'            => __NAMESPACE__ . '\\rest_outline_posts',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
		)
	);
	register_rest_route(
		REST_NS,
		'/outline-preview',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_outline_preview',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
			'args'                => array(
				'post'  => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
				'codes' => array(
					'required'          => true,
					'sanitize_callback' => __NAMESPACE__ . '\\sanitize_outline_codes',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/outline',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_outline',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
			'args'                => array(
				'post'  => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
				'codes' => array(
					'required'          => true,
					'sanitize_callback' => __NAMESPACE__ . '\\sanitize_outline_codes',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/outline-undo',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_outline_undo',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
			'args'                => array(
				'post' => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/stitch-posts',
		array(
			'methods'             => 'GET',
			'callback'            => __NAMESPACE__ . '\\rest_stitch_posts',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
		)
	);
	register_rest_route(
		REST_NS,
		'/stitch-preview',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_stitch_preview',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
			'args'                => array(
				'hub'    => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
				'orphan' => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/stitch',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_stitch',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
			'args'                => array(
				'hub'    => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
				'orphan' => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/stitch-undo',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_stitch_undo',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
			'args'                => array(
				'hub' => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/pantry',
		array(
			array(
				'methods'             => 'GET',
				'callback'            => __NAMESPACE__ . '\\rest_pantry',
				'permission_callback' => __NAMESPACE__ . '\\can_manage',
			),
			array(
				'methods'             => 'POST',
				'callback'            => __NAMESPACE__ . '\\rest_pantry_empty',
				'permission_callback' => __NAMESPACE__ . '\\can_manage',
				'args'                => array(
					'keys' => array(
						'required'          => true,
						'sanitize_callback' => __NAMESPACE__ . '\\sanitize_pantry_keys',
					),
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/pantry-preview',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_pantry_preview',
			'permission_callback' => __NAMESPACE__ . '\\can_manage',
			'args'                => array(
				'keys' => array(
					'required'          => true,
					'sanitize_callback' => __NAMESPACE__ . '\\sanitize_pantry_keys',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/pantry-undo',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_pantry_undo',
			'permission_callback' => __NAMESPACE__ . '\\can_manage',
		)
	);
	register_rest_route(
		REST_NS,
		'/unused',
		array(
			'methods'             => 'GET',
			'callback'            => __NAMESPACE__ . '\\rest_unused',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
		)
	);
	register_rest_route(
		REST_NS,
		'/missing',
		array(
			'methods'             => 'GET',
			'callback'            => __NAMESPACE__ . '\\rest_missing',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
		)
	);
	register_rest_route(
		REST_NS,
		'/weight',
		array(
			'methods'             => 'GET',
			'callback'            => __NAMESPACE__ . '\\rest_weight',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
		)
	);
	register_rest_route(
		REST_NS,
		'/swatch-list',
		array(
			'methods'             => 'GET',
			'callback'            => __NAMESPACE__ . '\\rest_swatch_list',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
		)
	);
	register_rest_route(
		REST_NS,
		'/swatches',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_swatches',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
			'args'                => array(
				'id' => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/size-list',
		array(
			'methods'             => 'GET',
			'callback'            => __NAMESPACE__ . '\\rest_size_list',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
		)
	);
	register_rest_route(
		REST_NS,
		'/sizes',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_sizes',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
			'args'                => array(
				'id' => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/rebuild-list',
		array(
			'methods'             => 'GET',
			'callback'            => __NAMESPACE__ . '\\rest_rebuild_list',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
		)
	);
	register_rest_route(
		REST_NS,
		'/rebuild',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_rebuild',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
			'args'                => array(
				'id' => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/ladder-list',
		array(
			'methods'             => 'GET',
			'callback'            => __NAMESPACE__ . '\\rest_ladder_list',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
		)
	);
	register_rest_route(
		REST_NS,
		'/ladder',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_ladder',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
			'args'                => array(
				'id' => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/jpeg-list',
		array(
			'methods'             => 'GET',
			'callback'            => __NAMESPACE__ . '\\rest_jpeg_list',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
		)
	);
	register_rest_route(
		REST_NS,
		'/jpeg',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_jpeg',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
			'args'                => array(
				'id'      => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
				'quality' => array(
					'type'    => 'integer',
					'default' => 82,
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/gray-list',
		array(
			'methods'             => 'GET',
			'callback'            => __NAMESPACE__ . '\\rest_gray_list',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
		)
	);
	register_rest_route(
		REST_NS,
		'/gray',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_gray',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
			'args'                => array(
				'id' => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/where-list',
		array(
			'methods'             => 'GET',
			'callback'            => __NAMESPACE__ . '\\rest_where_list',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
		)
	);
	register_rest_route(
		REST_NS,
		'/where',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_where',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
			'args'                => array(
				'id' => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/unused-trash',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_unused_trash',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
			'args'                => array(
				'id' => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/exif',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_exif',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
			'args'                => array(
				'id' => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/rotate',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_rotate',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
			'args'                => array(
				'id'    => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
				'angle' => array(
					'type'              => 'integer',
					'default'           => 90,
					'sanitize_callback' => __NAMESPACE__ . '\\sanitize_angle',
				),
				'flip'  => array(
					'type'              => 'string',
					'default'           => '',
					'sanitize_callback' => __NAMESPACE__ . '\\sanitize_flip',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/reshape',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_reshape',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
			'args'                => array(
				'id'     => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
				'width'  => array(
					'type'              => 'integer',
					'default'           => 0,
					'sanitize_callback' => 'absint',
				),
				'height' => array(
					'type'              => 'integer',
					'default'           => 0,
					'sanitize_callback' => 'absint',
				),
				'x'      => array(
					'type'              => 'integer',
					'default'           => 0,
					'sanitize_callback' => 'absint',
				),
				'y'      => array(
					'type'              => 'integer',
					'default'           => 0,
					'sanitize_callback' => 'absint',
				),
				'crop_w' => array(
					'type'              => 'integer',
					'default'           => 0,
					'sanitize_callback' => 'absint',
				),
				'crop_h' => array(
					'type'              => 'integer',
					'default'           => 0,
					'sanitize_callback' => 'absint',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/replace-list',
		array(
			'methods'             => 'GET',
			'callback'            => __NAMESPACE__ . '\\rest_replace_list',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
		)
	);
	register_rest_route(
		REST_NS,
		'/replace',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_replace',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
			'args'                => array(
				'id' => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/recipe-list',
		array(
			'methods'             => 'GET',
			'callback'            => __NAMESPACE__ . '\\rest_recipe_list',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
		)
	);
	register_rest_route(
		REST_NS,
		'/recipe-preview',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_recipe_preview',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
			'args'                => array(
				'id'    => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
				'steps' => array(
					'required'          => true,
					'sanitize_callback' => __NAMESPACE__ . '\\sanitize_recipe_steps',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/recipe',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_recipe',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
			'args'                => array(
				'id'    => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
				'steps' => array(
					'required'          => true,
					'sanitize_callback' => __NAMESPACE__ . '\\sanitize_recipe_steps',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/pin-images',
		array(
			'methods'             => 'GET',
			'callback'            => __NAMESPACE__ . '\\rest_pin_images',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
		)
	);
	register_rest_route(
		REST_NS,
		'/pin-posts',
		array(
			'methods'             => 'GET',
			'callback'            => __NAMESPACE__ . '\\rest_pin_posts',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
		)
	);
	register_rest_route(
		REST_NS,
		'/pin-preview',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_pin_preview',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
			'args'                => array(
				'image' => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
				'post'  => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/pin',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_pin',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
			'args'                => array(
				'image' => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
				'post'  => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/pin-undo',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_pin_undo',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
			'args'                => array(
				'post' => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/place-images',
		array(
			'methods'             => 'GET',
			'callback'            => __NAMESPACE__ . '\\rest_place_images',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
		)
	);
	register_rest_route(
		REST_NS,
		'/place-posts',
		array(
			'methods'             => 'GET',
			'callback'            => __NAMESPACE__ . '\\rest_place_posts',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
		)
	);
	register_rest_route(
		REST_NS,
		'/place-preview',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_place_preview',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
			'args'                => array(
				'image' => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
				'post'  => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/place',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_place',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
			'args'                => array(
				'image' => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
				'post'  => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/place-undo',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_place_undo',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
			'args'                => array(
				'post' => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/swap-images',
		array(
			'methods'             => 'GET',
			'callback'            => __NAMESPACE__ . '\\rest_swap_images',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
		)
	);
	register_rest_route(
		REST_NS,
		'/swap-posts',
		array(
			'methods'             => 'GET',
			'callback'            => __NAMESPACE__ . '\\rest_swap_posts',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
		)
	);
	register_rest_route(
		REST_NS,
		'/swap-preview',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_swap_preview',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
			'args'                => array(
				'image' => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
				'post'  => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/swap',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_swap',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
			'args'                => array(
				'image' => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
				'post'  => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/swap-undo',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_swap_undo',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
			'args'                => array(
				'post' => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/recipe-undo',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_recipe_undo',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
			'args'                => array(
				'id' => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/paste',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_paste',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
		)
	);
	register_rest_route(
		REST_NS,
		'/sideload',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_sideload',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
			'args'                => array(
				'url' => array(
					'required'          => true,
					'type'              => 'string',
					'sanitize_callback' => 'esc_url_raw',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/qr',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_qr',
			'permission_callback' => __NAMESPACE__ . '\\can_view_page',
			'args'                => array(
				'text' => array(
					'required'          => true,
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_textarea_field',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/slug',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_slug',
			'permission_callback' => __NAMESPACE__ . '\\can_view_page',
			'args'                => array(
				'text' => array(
					'required'          => true,
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_text_field',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/revision-list',
		array(
			'methods'             => 'GET',
			'callback'            => __NAMESPACE__ . '\\rest_revision_list',
			'permission_callback' => __NAMESPACE__ . '\\can_view_page',
		)
	);
	register_rest_route(
		REST_NS,
		'/revisions',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_revisions',
			'permission_callback' => __NAMESPACE__ . '\\can_view_page',
			'args'                => array(
				'id' => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/revision-diff',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_revision_diff',
			'permission_callback' => __NAMESPACE__ . '\\can_view_page',
			'args'                => array(
				'left'  => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
				'right' => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/diff',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_diff',
			'permission_callback' => __NAMESPACE__ . '\\can_view_page',
			'args'                => array(
				'left'  => array(
					'required'          => true,
					'type'              => 'string',
					'sanitize_callback' => __NAMESPACE__ . '\\sanitize_diff_text',
				),
				'right' => array(
					'required'          => true,
					'type'              => 'string',
					'sanitize_callback' => __NAMESPACE__ . '\\sanitize_diff_text',
				),
				'trim'  => array(
					'type'    => 'boolean',
					'default' => false,
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/clock',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_clock',
			'permission_callback' => __NAMESPACE__ . '\\can_view_page',
			'args'                => array(
				'value' => array(
					'type'              => 'string',
					'default'           => '',
					'sanitize_callback' => __NAMESPACE__ . '\\sanitize_clock_value',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/url',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_url_lab',
			'permission_callback' => __NAMESPACE__ . '\\can_view_page',
			'args'                => array(
				'value' => array(
					'type'              => 'string',
					'default'           => '',
					'sanitize_callback' => __NAMESPACE__ . '\\sanitize_url_value',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/rewrite',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_rewrite_lab',
			'permission_callback' => __NAMESPACE__ . '\\can_view_page',
			'args'                => array(
				'value' => array(
					'type'              => 'string',
					'default'           => '',
					'sanitize_callback' => __NAMESPACE__ . '\\sanitize_rewrite_value',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/kses',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_kses_lab',
			'permission_callback' => __NAMESPACE__ . '\\can_view_page',
			'args'                => array(
				'value' => array(
					'type'              => 'string',
					'default'           => '',
					'sanitize_callback' => __NAMESPACE__ . '\\sanitize_kses_value',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/email',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_email_lab',
			'permission_callback' => __NAMESPACE__ . '\\can_view_page',
			'args'                => array(
				'value' => array(
					'type'              => 'string',
					'default'           => '',
					'sanitize_callback' => __NAMESPACE__ . '\\sanitize_email_value',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/cron',
		array(
			'methods'             => 'GET',
			'callback'            => __NAMESPACE__ . '\\rest_cron',
			'permission_callback' => __NAMESPACE__ . '\\can_manage',
		)
	);
	register_rest_route(
		REST_NS,
		'/alts',
		array(
			'methods'             => 'GET',
			'callback'            => __NAMESPACE__ . '\\rest_alts',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
		)
	);
	register_rest_route(
		REST_NS,
		'/alt',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_alt',
			'permission_callback' => __NAMESPACE__ . '\\can_upload',
			'args'                => array(
				'id'  => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
				'alt' => array(
					'required'          => true,
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_text_field',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/favorites',
		array(
			array(
				'methods'             => 'GET',
				'callback'            => __NAMESPACE__ . '\\rest_favorites_get',
				'permission_callback' => __NAMESPACE__ . '\\can_view_page',
			),
			array(
				'methods'             => 'POST',
				'callback'            => __NAMESPACE__ . '\\rest_favorites_set',
				'permission_callback' => __NAMESPACE__ . '\\can_view_page',
				'args'                => array(
					'tools' => array(
						'required'          => true,
						'sanitize_callback' => __NAMESPACE__ . '\\sanitize_tool_slugs',
					),
				),
			),
		)
	);
}

/**
 * The toolbox page itself.
 */
function can_view_page(): bool {
	return current_user_can( 'upload_files' );
}

/**
 * Image and sideload tools.
 */
function can_upload(): bool {
	return current_user_can( 'upload_files' );
}

/**
 * Cron list.
 */
function can_manage(): bool {
	return current_user_can( 'manage_options' );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_compress( \WP_REST_Request $request ) {
	$result = compress_attachment( (int) $request->get_param( 'id' ), (int) $request->get_param( 'quality' ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_webp( \WP_REST_Request $request ) {
	$result = webp_attachment( (int) $request->get_param( 'id' ), (int) $request->get_param( 'quality' ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_exif( \WP_REST_Request $request ) {
	$result = strip_attachment_meta( (int) $request->get_param( 'id' ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_rotate( \WP_REST_Request $request ) {
	$result = rotate_attachment(
		(int) $request->get_param( 'id' ),
		(int) $request->get_param( 'angle' ),
		(string) $request->get_param( 'flip' )
	);
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_reshape( \WP_REST_Request $request ) {
	$result = reshape_attachment(
		(int) $request->get_param( 'id' ),
		(int) $request->get_param( 'width' ),
		(int) $request->get_param( 'height' ),
		(int) $request->get_param( 'x' ),
		(int) $request->get_param( 'y' ),
		(int) $request->get_param( 'crop_w' ),
		(int) $request->get_param( 'crop_h' )
	);
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_batch_images( \WP_REST_Request $request ) {
	$result = batch_images(
		$request->get_param( 'ids' ),
		(string) $request->get_param( 'op' ),
		(int) $request->get_param( 'quality' )
	);
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_duplicates( \WP_REST_Request $request ) {
	unset( $request );
	$result = duplicate_groups();
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @return \WP_REST_Response|\WP_Error
 */
function rest_twins() {
	$result = twin_groups();
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_twins_preview( \WP_REST_Request $request ) {
	$result = twin_preview( $request->get_param( 'ids' ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_twins_keep( \WP_REST_Request $request ) {
	$result = twin_keep( $request->get_param( 'ids' ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @return \WP_REST_Response|\WP_Error
 */
function rest_twins_undo() {
	$result = twin_undo();
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @return \WP_REST_Response|\WP_Error
 */
function rest_audit_posts() {
	$result = audit_posts();
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_audit_preview( \WP_REST_Request $request ) {
	$result = audit_preview( (int) $request->get_param( 'post' ), (array) $request->get_param( 'codes' ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_audit( \WP_REST_Request $request ) {
	$result = audit_keep( (int) $request->get_param( 'post' ), (array) $request->get_param( 'codes' ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_audit_undo( \WP_REST_Request $request ) {
	$result = audit_undo( (int) $request->get_param( 'post' ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @return \WP_REST_Response|\WP_Error
 */
function rest_outline_posts() {
	$result = outline_posts();
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_outline_preview( \WP_REST_Request $request ) {
	$result = outline_preview( (int) $request->get_param( 'post' ), (array) $request->get_param( 'codes' ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_outline( \WP_REST_Request $request ) {
	$result = outline_keep( (int) $request->get_param( 'post' ), (array) $request->get_param( 'codes' ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_outline_undo( \WP_REST_Request $request ) {
	$result = outline_undo( (int) $request->get_param( 'post' ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @return \WP_REST_Response|\WP_Error
 */
function rest_stitch_posts() {
	$result = stitch_board();
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_stitch_preview( \WP_REST_Request $request ) {
	$result = stitch_preview( (int) $request->get_param( 'hub' ), (int) $request->get_param( 'orphan' ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_stitch( \WP_REST_Request $request ) {
	$result = stitch_keep( (int) $request->get_param( 'hub' ), (int) $request->get_param( 'orphan' ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_stitch_undo( \WP_REST_Request $request ) {
	$result = stitch_undo( (int) $request->get_param( 'hub' ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @return \WP_REST_Response|\WP_Error
 */
function rest_pantry() {
	$result = pantry_jars();
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_pantry_preview( \WP_REST_Request $request ) {
	$result = pantry_preview( $request->get_param( 'keys' ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_pantry_empty( \WP_REST_Request $request ) {
	$result = pantry_empty( $request->get_param( 'keys' ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @return \WP_REST_Response|\WP_Error
 */
function rest_pantry_undo() {
	$result = pantry_undo();
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @return \WP_REST_Response|\WP_Error
 */
function rest_unused() {
	$result = unused_images();
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @return \WP_REST_Response|\WP_Error
 */
function rest_missing() {
	$result = missing_images();
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @return \WP_REST_Response|\WP_Error
 */
function rest_weight() {
	$result = heaviest_images();
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @return \WP_REST_Response|\WP_Error
 */
function rest_swatch_list() {
	$result = swatch_preview();
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_swatches( \WP_REST_Request $request ) {
	$result = sample_attachment( (int) $request->get_param( 'id' ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @return \WP_REST_Response|\WP_Error
 */
function rest_size_list() {
	$result = size_preview();
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_sizes( \WP_REST_Request $request ) {
	$result = attachment_sizes( (int) $request->get_param( 'id' ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @return \WP_REST_Response|\WP_Error
 */
function rest_rebuild_list() {
	$result = size_preview();
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_rebuild( \WP_REST_Request $request ) {
	$result = rebuild_attachment( (int) $request->get_param( 'id' ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @return \WP_REST_Response|\WP_Error
 */
function rest_ladder_list() {
	$result = size_preview();
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_ladder( \WP_REST_Request $request ) {
	$result = ladder_attachment( (int) $request->get_param( 'id' ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @return \WP_REST_Response|\WP_Error
 */
function rest_jpeg_list() {
	$result = size_preview();
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_jpeg( \WP_REST_Request $request ) {
	$result = jpeg_attachment( (int) $request->get_param( 'id' ), (int) $request->get_param( 'quality' ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @return \WP_REST_Response|\WP_Error
 */
function rest_gray_list() {
	$result = size_preview();
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_gray( \WP_REST_Request $request ) {
	$result = gray_attachment( (int) $request->get_param( 'id' ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @return \WP_REST_Response|\WP_Error
 */
function rest_where_list() {
	$result = where_preview();
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_where( \WP_REST_Request $request ) {
	$result = attachment_where_used( (int) $request->get_param( 'id' ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_unused_trash( \WP_REST_Request $request ) {
	$result = trash_unused_attachment( (int) $request->get_param( 'id' ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_replace_list() {
	$result = size_preview();
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_replace( \WP_REST_Request $request ) {
	$files  = $request->get_file_params();
	$file   = ( isset( $files['file'] ) && is_array( $files['file'] ) ) ? $files['file'] : array();
	$result = replace_attachment( (int) $request->get_param( 'id' ), $file );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @return \WP_REST_Response|\WP_Error
 */
function rest_recipe_list() {
	$result = size_preview();
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_recipe_preview( \WP_REST_Request $request ) {
	$result = recipe_preview( (int) $request->get_param( 'id' ), $request->get_param( 'steps' ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_recipe( \WP_REST_Request $request ) {
	$result = recipe_attachment( (int) $request->get_param( 'id' ), $request->get_param( 'steps' ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_recipe_undo( \WP_REST_Request $request ) {
	$result = trash_recipe_attachment( (int) $request->get_param( 'id' ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @return \WP_REST_Response|\WP_Error
 */
function rest_pin_images() {
	$result = size_preview();
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @return \WP_REST_Response|\WP_Error
 */
function rest_pin_posts() {
	$result = pin_posts();
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_pin_preview( \WP_REST_Request $request ) {
	$result = pin_preview( (int) $request->get_param( 'image' ), (int) $request->get_param( 'post' ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_pin( \WP_REST_Request $request ) {
	$result = pin_to_post( (int) $request->get_param( 'image' ), (int) $request->get_param( 'post' ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_pin_undo( \WP_REST_Request $request ) {
	$result = pin_undo( (int) $request->get_param( 'post' ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @return \WP_REST_Response|\WP_Error
 */
function rest_place_images() {
	$result = size_preview();
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @return \WP_REST_Response|\WP_Error
 */
function rest_place_posts() {
	$result = pin_posts();
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_place_preview( \WP_REST_Request $request ) {
	$result = place_preview( (int) $request->get_param( 'image' ), (int) $request->get_param( 'post' ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_place( \WP_REST_Request $request ) {
	$result = place_in_post( (int) $request->get_param( 'image' ), (int) $request->get_param( 'post' ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_place_undo( \WP_REST_Request $request ) {
	$result = place_undo( (int) $request->get_param( 'post' ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @return \WP_REST_Response|\WP_Error
 */
function rest_swap_images() {
	$result = size_preview();
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @return \WP_REST_Response|\WP_Error
 */
function rest_swap_posts() {
	$result = swap_posts();
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_swap_preview( \WP_REST_Request $request ) {
	$result = swap_preview( (int) $request->get_param( 'image' ), (int) $request->get_param( 'post' ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_swap( \WP_REST_Request $request ) {
	$result = swap_in_post( (int) $request->get_param( 'image' ), (int) $request->get_param( 'post' ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_swap_undo( \WP_REST_Request $request ) {
	$result = swap_undo( (int) $request->get_param( 'post' ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_paste( \WP_REST_Request $request ) {
	$files  = $request->get_file_params();
	$file   = ( isset( $files['file'] ) && is_array( $files['file'] ) ) ? $files['file'] : array();
	$result = paste_image( $file );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_sideload( \WP_REST_Request $request ) {
	$result = sideload_url( (string) $request->get_param( 'url' ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_qr( \WP_REST_Request $request ) {
	$result = qr_matrix( (string) $request->get_param( 'text' ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response
 */
function rest_slug( \WP_REST_Request $request ) {
	return rest_ensure_response(
		array(
			'slug' => sanitize_title( (string) $request->get_param( 'text' ) ),
		)
	);
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response
 */
function rest_revision_list() {
	$result = revision_posts();
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_revisions( \WP_REST_Request $request ) {
	$result = revision_versions( (int) $request->get_param( 'id' ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_revision_diff( \WP_REST_Request $request ) {
	$result = revision_diff(
		(int) $request->get_param( 'left' ),
		(int) $request->get_param( 'right' )
	);
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response
 */
function rest_diff( \WP_REST_Request $request ) {
	return rest_ensure_response(
		line_diff(
			(string) $request->get_param( 'left' ),
			(string) $request->get_param( 'right' ),
			(bool) $request->get_param( 'trim' )
		)
	);
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_clock( \WP_REST_Request $request ) {
	$result = parse_clock( (string) $request->get_param( 'value' ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_url_lab( \WP_REST_Request $request ) {
	$result = parse_url_lab( (string) $request->get_param( 'value' ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_rewrite_lab( \WP_REST_Request $request ) {
	$result = parse_rewrite_lab( (string) $request->get_param( 'value' ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_kses_lab( \WP_REST_Request $request ) {
	$result = parse_kses_lab( (string) $request->get_param( 'value' ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_email_lab( \WP_REST_Request $request ) {
	$result = parse_email_lab( (string) $request->get_param( 'value' ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @return \WP_REST_Response
 */
function rest_cron() {
	return rest_ensure_response( array( 'events' => cron_events() ) );
}

/**
 * @return \WP_REST_Response
 */
function rest_alts() {
	return rest_ensure_response( missing_alt_images( 12 ) );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_alt( \WP_REST_Request $request ) {
	$result = save_image_alt( (int) $request->get_param( 'id' ), (string) $request->get_param( 'alt' ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @return \WP_REST_Response
 */
function rest_favorites_get() {
	return rest_ensure_response( array( 'tools' => favorites() ) );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response
 */
function rest_favorites_set( \WP_REST_Request $request ) {
	$tools = $request->get_param( 'tools' );
	return rest_ensure_response(
		array(
			'tools' => save_favorites( is_array( $tools ) ? $tools : array() ),
		)
	);
}
