<?php
/**
 * Scan batches and keep / dismiss / snooze.
 *
 * @package OneNight\PromiseKeeper
 */

namespace OneNight\PromiseKeeper;

defined( 'ABSPATH' ) || exit;

/**
 * Register routes.
 */
function register_routes(): void {
	register_rest_route(
		REST_NS,
		'/scan',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_scan',
			'permission_callback' => __NAMESPACE__ . '\\can_view',
			'args'                => array(
				'after' => array(
					'type'    => 'integer',
					'default' => 0,
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/action',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_action',
			'permission_callback' => __NAMESPACE__ . '\\can_view',
			'args'                => array(
				'post_id' => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
				'hash'    => array(
					'required'          => true,
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_text_field',
				),
				'do'      => array(
					'required'          => true,
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_key',
				),
				'days'    => array(
					'type'              => 'integer',
					'default'           => 7,
					'sanitize_callback' => 'absint',
				),
				'until'   => array(
					'type'              => 'string',
					'default'           => '',
					'sanitize_callback' => __NAMESPACE__ . '\\sanitize_until',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/bulk',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_bulk',
			'permission_callback' => __NAMESPACE__ . '\\can_view',
			'args'                => array(
				'do'    => array(
					'required'          => true,
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_key',
				),
				'days'  => array(
					'type'              => 'integer',
					'default'           => 7,
					'sanitize_callback' => 'absint',
				),
				'items' => array(
					'required' => true,
					'type'     => 'array',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/schedule',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_schedule',
			'permission_callback' => __NAMESPACE__ . '\\can_view',
			'args'                => array(
				'post_id' => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
				'hash'    => array(
					'required'          => true,
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_text_field',
				),
				'day'     => array(
					'required'          => true,
					'type'              => 'string',
					'sanitize_callback' => __NAMESPACE__ . '\\sanitize_until',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/follow-up',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_follow_up',
			'permission_callback' => __NAMESPACE__ . '\\can_view',
			'args'                => array(
				'post_id' => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
				'hash'    => array(
					'required'          => true,
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_text_field',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/post',
		array(
			'methods'             => 'GET',
			'callback'            => __NAMESPACE__ . '\\rest_post',
			'permission_callback' => __NAMESPACE__ . '\\can_view',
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
		'/assign',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_assign',
			'permission_callback' => __NAMESPACE__ . '\\can_view',
			'args'                => array(
				'post_id' => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
				'hash'    => array(
					'required'          => true,
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_text_field',
				),
				'who'     => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/fulfil-preview',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_fulfil_preview',
			'permission_callback' => __NAMESPACE__ . '\\can_view',
			'args'                => array(
				'post_id' => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
				'hash'    => array(
					'required'          => true,
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_text_field',
				),
				'note'    => array(
					'required'          => true,
					'type'              => 'string',
					'sanitize_callback' => __NAMESPACE__ . '\\sanitize_fulfil_note',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/fulfil',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_fulfil',
			'permission_callback' => __NAMESPACE__ . '\\can_view',
			'args'                => array(
				'post_id' => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
				'hash'    => array(
					'required'          => true,
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_text_field',
				),
				'note'    => array(
					'required'          => true,
					'type'              => 'string',
					'sanitize_callback' => __NAMESPACE__ . '\\sanitize_fulfil_note',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/fulfil-undo',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_fulfil_undo',
			'permission_callback' => __NAMESPACE__ . '\\can_view',
			'args'                => array(
				'post_id' => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
				'hash'    => array(
					'required'          => true,
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_text_field',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/point-open',
		array(
			'methods'             => 'GET',
			'callback'            => __NAMESPACE__ . '\\rest_point_open',
			'permission_callback' => __NAMESPACE__ . '\\can_view',
		)
	);
	register_rest_route(
		REST_NS,
		'/point-posts',
		array(
			'methods'             => 'GET',
			'callback'            => __NAMESPACE__ . '\\rest_point_posts',
			'permission_callback' => __NAMESPACE__ . '\\can_view',
			'args'                => array(
				'exclude' => array(
					'type'              => 'integer',
					'default'           => 0,
					'sanitize_callback' => 'absint',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/point-preview',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_point_preview',
			'permission_callback' => __NAMESPACE__ . '\\can_view',
			'args'                => array(
				'post_id' => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
				'hash'    => array(
					'required'          => true,
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_text_field',
				),
				'answer'  => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/point',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_point',
			'permission_callback' => __NAMESPACE__ . '\\can_view',
			'args'                => array(
				'post_id' => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
				'hash'    => array(
					'required'          => true,
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_text_field',
				),
				'answer'  => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/point-undo',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_point_undo',
			'permission_callback' => __NAMESPACE__ . '\\can_view',
			'args'                => array(
				'post_id' => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
				'hash'    => array(
					'required'          => true,
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_text_field',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/retire-preview',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_retire_preview',
			'permission_callback' => __NAMESPACE__ . '\\can_view',
			'args'                => array(
				'post_id' => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
				'hash'    => array(
					'required'          => true,
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_text_field',
				),
				'note'    => array(
					'required'          => true,
					'type'              => 'string',
					'sanitize_callback' => __NAMESPACE__ . '\\sanitize_fulfil_note',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/retire',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_retire',
			'permission_callback' => __NAMESPACE__ . '\\can_view',
			'args'                => array(
				'post_id' => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
				'hash'    => array(
					'required'          => true,
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_text_field',
				),
				'note'    => array(
					'required'          => true,
					'type'              => 'string',
					'sanitize_callback' => __NAMESPACE__ . '\\sanitize_fulfil_note',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/retire-undo',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_retire_undo',
			'permission_callback' => __NAMESPACE__ . '\\can_view',
			'args'                => array(
				'post_id' => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
				'hash'    => array(
					'required'          => true,
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_text_field',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/link-open',
		array(
			'methods'             => 'GET',
			'callback'            => __NAMESPACE__ . '\\rest_link_open',
			'permission_callback' => __NAMESPACE__ . '\\can_view',
		)
	);
	register_rest_route(
		REST_NS,
		'/link-posts',
		array(
			'methods'             => 'GET',
			'callback'            => __NAMESPACE__ . '\\rest_link_posts',
			'permission_callback' => __NAMESPACE__ . '\\can_view',
			'args'                => array(
				'exclude' => array(
					'type'              => 'integer',
					'default'           => 0,
					'sanitize_callback' => 'absint',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/link-preview',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_link_preview',
			'permission_callback' => __NAMESPACE__ . '\\can_view',
			'args'                => array(
				'post_id' => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
				'hash'    => array(
					'required'          => true,
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_text_field',
				),
				'answer'  => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/link',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_link',
			'permission_callback' => __NAMESPACE__ . '\\can_view',
			'args'                => array(
				'post_id' => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
				'hash'    => array(
					'required'          => true,
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_text_field',
				),
				'answer'  => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/link-undo',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_link_undo',
			'permission_callback' => __NAMESPACE__ . '\\can_view',
			'args'                => array(
				'post_id' => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
				'hash'    => array(
					'required'          => true,
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_text_field',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/board',
		array(
			array(
				'methods'             => 'GET',
				'callback'            => __NAMESPACE__ . '\\rest_board',
				'permission_callback' => __NAMESPACE__ . '\\can_view',
			),
			array(
				'methods'             => 'POST',
				'callback'            => __NAMESPACE__ . '\\rest_board_move',
				'permission_callback' => __NAMESPACE__ . '\\can_view',
				'args'                => array(
					'post_id' => array(
						'required'          => true,
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
					),
					'hash'    => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'lane'    => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => __NAMESPACE__ . '\\sanitize_board_lane',
					),
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/board-preview',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_board_preview',
			'permission_callback' => __NAMESPACE__ . '\\can_view',
			'args'                => array(
				'post_id' => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
				'hash'    => array(
					'required'          => true,
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_text_field',
				),
				'lane'    => array(
					'required'          => true,
					'type'              => 'string',
					'sanitize_callback' => __NAMESPACE__ . '\\sanitize_board_lane',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/board-undo',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_board_undo',
			'permission_callback' => __NAMESPACE__ . '\\can_view',
		)
	);
	register_rest_route(
		REST_NS,
		'/hall',
		array(
			'methods'             => 'GET',
			'callback'            => __NAMESPACE__ . '\\rest_hall',
			'permission_callback' => '__return_true',
		)
	);
	register_rest_route(
		REST_NS,
		'/brief',
		array(
			array(
				'methods'             => 'GET',
				'callback'            => __NAMESPACE__ . '\\rest_brief',
				'permission_callback' => __NAMESPACE__ . '\\can_view',
			),
			array(
				'methods'             => 'POST',
				'callback'            => __NAMESPACE__ . '\\rest_brief_keep',
				'permission_callback' => __NAMESPACE__ . '\\can_view',
				'args'                => array(
					'picks' => array(
						'required'          => true,
						'sanitize_callback' => __NAMESPACE__ . '\\sanitize_brief_picks',
					),
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/brief-preview',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_brief_preview',
			'permission_callback' => __NAMESPACE__ . '\\can_view',
			'args'                => array(
				'picks' => array(
					'required'          => true,
					'sanitize_callback' => __NAMESPACE__ . '\\sanitize_brief_picks',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/brief-undo',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_brief_undo',
			'permission_callback' => __NAMESPACE__ . '\\can_view',
		)
	);
	register_rest_route(
		REST_NS,
		'/press',
		array(
			array(
				'methods'             => 'GET',
				'callback'            => __NAMESPACE__ . '\\rest_press',
				'permission_callback' => __NAMESPACE__ . '\\can_view',
			),
			array(
				'methods'             => 'POST',
				'callback'            => __NAMESPACE__ . '\\rest_press_keep',
				'permission_callback' => __NAMESPACE__ . '\\can_view',
				'args'                => array(
					'post' => array(
						'required'          => true,
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
					),
					'hash' => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/press-preview',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_press_preview',
			'permission_callback' => __NAMESPACE__ . '\\can_view',
			'args'                => array(
				'post' => array(
					'required'          => true,
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
				),
				'hash' => array(
					'required'          => true,
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_text_field',
				),
			),
		)
	);
	register_rest_route(
		REST_NS,
		'/press-undo',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_press_undo',
			'permission_callback' => __NAMESPACE__ . '\\can_view',
		)
	);
	register_rest_route(
		REST_NS,
		'/reminders-dismiss',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_reminders_dismiss',
			'permission_callback' => __NAMESPACE__ . '\\can_view',
		)
	);
}

/**
 * Report access.
 */
function can_view(): bool {
	return current_user_can( 'edit_posts' );
}

/**
 * Phrase list edits.
 */
function can_manage(): bool {
	return current_user_can( 'manage_options' );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response
 */
function rest_scan( \WP_REST_Request $request ) {
	return rest_ensure_response( scan_batch( (int) $request->get_param( 'after' ) ) );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_action( \WP_REST_Request $request ) {
	$result = apply_action(
		(int) $request->get_param( 'post_id' ),
		(string) $request->get_param( 'hash' ),
		(string) $request->get_param( 'do' ),
		(int) $request->get_param( 'days' ),
		(string) $request->get_param( 'until' )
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
function rest_bulk( \WP_REST_Request $request ) {
	$action = sanitize_key( (string) $request->get_param( 'do' ) );
	if ( ! in_array( $action, array( 'kept', 'dismiss', 'snooze', 'reopen' ), true ) ) {
		return new \WP_Error( 'promise_keeper_action', __( 'Unknown action.', 'promise-keeper' ), array( 'status' => 400 ) );
	}
	$raw   = $request->get_param( 'items' );
	$items = array();
	if ( is_array( $raw ) ) {
		foreach ( $raw as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$items[] = array(
				'post_id' => isset( $item['post_id'] ) ? absint( $item['post_id'] ) : 0,
				'hash'    => isset( $item['hash'] ) ? sanitize_text_field( (string) $item['hash'] ) : '',
			);
		}
	}
	return rest_ensure_response( bulk_actions( $items, $action, (int) $request->get_param( 'days' ) ) );
}

/**
 * Schedule a follow-up for a morning on the editorial calendar.
 *
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_schedule( \WP_REST_Request $request ) {
	$result = schedule_follow_up(
		(int) $request->get_param( 'post_id' ),
		(string) $request->get_param( 'hash' ),
		(string) $request->get_param( 'day' )
	);
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * Open a follow-up draft for one finding.
 *
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_follow_up( \WP_REST_Request $request ) {
	$result = create_follow_up(
		(int) $request->get_param( 'post_id' ),
		(string) $request->get_param( 'hash' )
	);
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * Hand a promise to an editor, or clear the name.
 *
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_assign( \WP_REST_Request $request ) {
	$result = assign_promise(
		(int) $request->get_param( 'post_id' ),
		(string) $request->get_param( 'hash' ),
		(int) $request->get_param( 'who' )
	);
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * Dry-run a public keep. Nothing is stored.
 *
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_fulfil_preview( \WP_REST_Request $request ) {
	$result = fulfil_preview(
		(int) $request->get_param( 'post_id' ),
		(string) $request->get_param( 'hash' ),
		$request->get_param( 'note' )
	);
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * Stamp the post and mark the promise kept.
 *
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_fulfil( \WP_REST_Request $request ) {
	$result = fulfil_keep(
		(int) $request->get_param( 'post_id' ),
		(string) $request->get_param( 'hash' ),
		$request->get_param( 'note' )
	);
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * Remove the stamp and reopen the promise.
 *
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_fulfil_undo( \WP_REST_Request $request ) {
	$result = fulfil_undo(
		(int) $request->get_param( 'post_id' ),
		(string) $request->get_param( 'hash' )
	);
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * Open promises the current user can point from.
 *
 * @return \WP_REST_Response
 */
function rest_point_open() {
	return rest_ensure_response(
		array(
			'items' => point_open_rows(),
		)
	);
}

/**
 * Published posts the current user can point at.
 *
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response
 */
function rest_point_posts( \WP_REST_Request $request ) {
	return rest_ensure_response(
		array(
			'items' => point_posts( (int) $request->get_param( 'exclude' ) ),
		)
	);
}

/**
 * Dry-run a pointer. Nothing is stored.
 *
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_point_preview( \WP_REST_Request $request ) {
	$result = point_preview(
		(int) $request->get_param( 'post_id' ),
		(string) $request->get_param( 'hash' ),
		(int) $request->get_param( 'answer' )
	);
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * Keep a promise by pointing at a published answer.
 *
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_point( \WP_REST_Request $request ) {
	$result = point_keep(
		(int) $request->get_param( 'post_id' ),
		(string) $request->get_param( 'hash' ),
		(int) $request->get_param( 'answer' )
	);
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * Remove the pointer and reopen the promise.
 *
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_point_undo( \WP_REST_Request $request ) {
	$result = point_undo(
		(int) $request->get_param( 'post_id' ),
		(string) $request->get_param( 'hash' )
	);
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * Dry-run a sentence retirement. Nothing is stored.
 *
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_retire_preview( \WP_REST_Request $request ) {
	$result = retire_preview(
		(int) $request->get_param( 'post_id' ),
		(string) $request->get_param( 'hash' ),
		$request->get_param( 'note' )
	);
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * Replace the promise in the post and mark it kept.
 *
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_retire( \WP_REST_Request $request ) {
	$result = retire_keep(
		(int) $request->get_param( 'post_id' ),
		(string) $request->get_param( 'hash' ),
		$request->get_param( 'note' )
	);
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * Restore the previous content and reopen the promise.
 *
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_retire_undo( \WP_REST_Request $request ) {
	$result = retire_undo(
		(int) $request->get_param( 'post_id' ),
		(string) $request->get_param( 'hash' )
	);
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * Open promises the current user can turn into a link.
 *
 * @return \WP_REST_Response
 */
function rest_link_open() {
	return rest_ensure_response(
		array(
			'items' => point_open_rows(),
		)
	);
}

/**
 * Published posts the current user can link to.
 *
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response
 */
function rest_link_posts( \WP_REST_Request $request ) {
	return rest_ensure_response(
		array(
			'items' => point_posts( (int) $request->get_param( 'exclude' ) ),
		)
	);
}

/**
 * Dry-run an in-content answer link. Nothing is stored.
 *
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_link_preview( \WP_REST_Request $request ) {
	$result = link_preview(
		(int) $request->get_param( 'post_id' ),
		(string) $request->get_param( 'hash' ),
		(int) $request->get_param( 'answer' )
	);
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * Replace the promise with a link to a published answer.
 *
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_link( \WP_REST_Request $request ) {
	$result = link_keep(
		(int) $request->get_param( 'post_id' ),
		(string) $request->get_param( 'hash' ),
		(int) $request->get_param( 'answer' )
	);
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * Restore the previous content and reopen the promise.
 *
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_link_undo( \WP_REST_Request $request ) {
	$result = link_undo(
		(int) $request->get_param( 'post_id' ),
		(string) $request->get_param( 'hash' )
	);
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @return \WP_REST_Response|\WP_Error
 */
function rest_board() {
	$result = board_lanes();
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_board_preview( \WP_REST_Request $request ) {
	$result = board_preview(
		(int) $request->get_param( 'post_id' ),
		(string) $request->get_param( 'hash' ),
		(string) $request->get_param( 'lane' )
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
function rest_board_move( \WP_REST_Request $request ) {
	$result = board_move(
		(int) $request->get_param( 'post_id' ),
		(string) $request->get_param( 'hash' ),
		(string) $request->get_param( 'lane' )
	);
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @return \WP_REST_Response|\WP_Error
 */
function rest_board_undo() {
	$result = board_undo();
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * Public hall of kept titles. Never quotes a sentence.
 *
 * @return \WP_REST_Response
 */
function rest_hall() {
	return rest_ensure_response( hall_payload() );
}

/**
 * Private huddle of open titles. Never quotes a sentence.
 *
 * @return \WP_REST_Response|\WP_Error
 */
function rest_brief() {
	$result = brief_payload();
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_brief_preview( \WP_REST_Request $request ) {
	$result = brief_preview( (array) $request->get_param( 'picks' ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_brief_keep( \WP_REST_Request $request ) {
	$result = brief_keep( (array) $request->get_param( 'picks' ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @return \WP_REST_Response|\WP_Error
 */
function rest_brief_undo() {
	$result = brief_undo();
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * Private morning edition. Never quotes a sentence.
 *
 * @return \WP_REST_Response|\WP_Error
 */
function rest_press() {
	$result = press_payload();
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_press_preview( \WP_REST_Request $request ) {
	$result = press_preview( (int) $request->get_param( 'post' ), (string) $request->get_param( 'hash' ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_press_keep( \WP_REST_Request $request ) {
	$result = press_keep( (int) $request->get_param( 'post' ), (string) $request->get_param( 'hash' ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * @return \WP_REST_Response|\WP_Error
 */
function rest_press_undo() {
	$result = press_undo();
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( $result );
}

/**
 * Postpone today's editorial nag until a later calendar day.
 *
 * @return \WP_REST_Response
 */
function rest_reminders_dismiss() {
	return rest_ensure_response(
		array(
			'day' => dismiss_reminders(),
			'due' => false,
		)
	);
}

/**
 * Hits for one post, used by the editor sidebar.
 *
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function rest_post( \WP_REST_Request $request ) {
	$id = (int) $request->get_param( 'id' );
	if ( $id <= 0 || ! current_user_can( 'edit_post', $id ) ) {
		return new \WP_Error( 'promise_keeper_cap', __( 'You cannot edit that post.', 'promise-keeper' ), array( 'status' => 403 ) );
	}
	$post = get_post( $id );
	if ( ! $post instanceof \WP_Post ) {
		return new \WP_Error( 'promise_keeper_post', __( 'Post not found.', 'promise-keeper' ), array( 'status' => 404 ) );
	}
	$hits  = find_promises( (string) $post->post_content, phrases() );
	$state = post_state( $id );
	$when  = (int) get_post_time( 'U', true, $post );
	$items = array();
	foreach ( $hits as $hit ) {
		$row     = isset( $state[ $hit['hash'] ] ) ? $state[ $hit['hash'] ] : array(
			'status' => 'open',
			'snooze' => 0,
		);
		$items[] = array(
			'phrase'   => $hit['phrase'],
			'sentence' => $hit['sentence'],
			'hash'     => $hit['hash'],
			'when'     => $when,
			'age'      => age_line( $when ),
			'status'   => $row['status'],
		);
	}
	return rest_ensure_response(
		array(
			'items' => $items,
		)
	);
}
