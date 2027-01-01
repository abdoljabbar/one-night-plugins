<?php
/**
 * REST routes for the team list and saving a status.
 *
 * @package OneNight\TeamStatus
 */

namespace OneNight\TeamStatus;

defined( 'ABSPATH' ) || exit;

/**
 * Only people with edit_posts may read the team or change a status.
 */
function rest_can_participate(): bool {
	return current_user_can( 'edit_posts' );
}

/**
 * Register team-status/v1 routes, including POST /block.
 */
function register_routes(): void {
	register_rest_route(
		'team-status/v1',
		'/team',
		array(
			'methods'             => 'GET',
			'callback'            => __NAMESPACE__ . '\\rest_get_team',
			'permission_callback' => __NAMESPACE__ . '\\rest_can_participate',
		)
	);

	register_rest_route(
		'team-status/v1',
		'/calendar',
		array(
			'methods'             => 'GET',
			'callback'            => __NAMESPACE__ . '\\rest_get_calendar',
			'permission_callback' => __NAMESPACE__ . '\\rest_can_participate',
		)
	);

	register_rest_route(
		'team-status/v1',
		'/history',
		array(
			'methods'             => 'GET',
			'callback'            => __NAMESPACE__ . '\\rest_get_history',
			'permission_callback' => __NAMESPACE__ . '\\rest_can_participate',
		)
	);

	register_rest_route(
		'team-status/v1',
		'/plan',
		array(
			array(
				'methods'             => 'GET',
				'callback'            => __NAMESPACE__ . '\\rest_get_plan',
				'permission_callback' => __NAMESPACE__ . '\\rest_can_participate',
			),
			array(
				'methods'             => 'POST',
				'callback'            => __NAMESPACE__ . '\\rest_post_plan',
				'permission_callback' => __NAMESPACE__ . '\\rest_can_participate',
				'args'                => array(
					'status'       => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_key',
					),
					'note'         => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'when'         => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'minutes'      => array(
						'type'    => 'integer',
						'default' => 0,
					),
					'until'        => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_key',
					),
					'custom_emoji' => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'custom_label' => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'dnd'          => array(
						'type' => 'boolean',
					),
					'repeat'       => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_key',
					),
				),
			),
			array(
				'methods'             => 'DELETE',
				'callback'            => __NAMESPACE__ . '\\rest_delete_plan',
				'permission_callback' => __NAMESPACE__ . '\\rest_can_participate',
			),
		)
	);

	register_rest_route(
		'team-status/v1',
		'/queue',
		array(
			array(
				'methods'             => 'POST',
				'callback'            => __NAMESPACE__ . '\\rest_post_queue',
				'permission_callback' => __NAMESPACE__ . '\\rest_can_participate',
				'args'                => array(
					'status'       => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_key',
					),
					'note'         => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'when'         => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'minutes'      => array(
						'type'    => 'integer',
						'default' => 0,
					),
					'until'        => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_key',
					),
					'custom_emoji' => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'custom_label' => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'dnd'          => array(
						'type' => 'boolean',
					),
					'repeat'       => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_key',
					),
				),
			),
			array(
				'methods'             => 'DELETE',
				'callback'            => __NAMESPACE__ . '\\rest_delete_queue',
				'permission_callback' => __NAMESPACE__ . '\\rest_can_participate',
				'args'                => array(
					'at' => array(
						'required'          => true,
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
					),
				),
			),
		)
	);

	register_rest_route(
		'team-status/v1',
		'/cheer',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_post_cheer',
			'permission_callback' => __NAMESPACE__ . '\\rest_can_participate',
			'args'                => array(
				'user'  => array(
					'required' => true,
					'type'     => 'integer',
				),
				'cheer' => array(
					'type'              => 'string',
					'default'           => '',
					'sanitize_callback' => 'sanitize_key',
				),
			),
		)
	);

	register_rest_route(
		'team-status/v1',
		'/theme',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_post_theme',
			'permission_callback' => __NAMESPACE__ . '\\rest_can_participate',
			'args'                => array(
				'theme' => array(
					'required'          => true,
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_key',
				),
			),
		)
	);

	register_rest_route(
		'team-status/v1',
		'/place',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_post_place',
			'permission_callback' => __NAMESPACE__ . '\\rest_can_participate',
			'args'                => array(
				'place' => array(
					'type'              => 'string',
					'default'           => '',
					'sanitize_callback' => 'sanitize_key',
				),
			),
		)
	);

	register_rest_route(
		'team-status/v1',
		'/squad',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_post_squad',
			'permission_callback' => __NAMESPACE__ . '\\rest_can_participate',
			'args'                => array(
				'squad' => array(
					'type'              => 'string',
					'default'           => '',
					'sanitize_callback' => 'sanitize_key',
				),
			),
		)
	);

	register_rest_route(
		'team-status/v1',
		'/skill',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_post_skill',
			'permission_callback' => __NAMESPACE__ . '\\rest_can_participate',
			'args'                => array(
				'skills' => array(
					'type'    => 'array',
					'default' => array(),
				),
			),
		)
	);

	register_rest_route(
		'team-status/v1',
		'/block',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_post_block',
			'permission_callback' => __NAMESPACE__ . '\\rest_can_participate',
			'args'                => array(
				'blocks' => array(
					'type'    => 'array',
					'default' => array(),
				),
			),
		)
	);

	register_rest_route(
		'team-status/v1',
		'/pair',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_post_pair',
			'permission_callback' => __NAMESPACE__ . '\\rest_can_participate',
			'args'                => array(
				'user' => array(
					'type'              => 'integer',
					'default'           => 0,
					'sanitize_callback' => 'absint',
				),
			),
		)
	);

	register_rest_route(
		'team-status/v1',
		'/standup',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_post_standup',
			'permission_callback' => __NAMESPACE__ . '\\rest_can_participate',
			'args'                => array(
				'note' => array(
					'type'              => 'string',
					'default'           => '',
					'sanitize_callback' => 'sanitize_text_field',
				),
			),
		)
	);

	register_rest_route(
		'team-status/v1',
		'/drive',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_post_drive',
			'permission_callback' => __NAMESPACE__ . '\\rest_can_participate',
			'args'                => array(
				'post' => array(
					'type'              => 'integer',
					'default'           => 0,
					'sanitize_callback' => 'absint',
				),
			),
		)
	);

	register_rest_route(
		'team-status/v1',
		'/handoff',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_post_handoff',
			'permission_callback' => __NAMESPACE__ . '\\rest_can_participate',
			'args'                => array(
				'user' => array(
					'type'              => 'integer',
					'default'           => 0,
					'sanitize_callback' => 'absint',
				),
				'note' => array(
					'type'              => 'string',
					'default'           => '',
					'sanitize_callback' => 'sanitize_text_field',
				),
			),
		)
	);

	register_rest_route(
		'team-status/v1',
		'/inbox',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_post_inbox',
			'permission_callback' => __NAMESPACE__ . '\\rest_can_participate',
			'args'                => array(
				'on' => array(
					'required' => true,
					'type'     => 'boolean',
				),
			),
		)
	);

	register_rest_route(
		'team-status/v1',
		'/setup',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_post_setup',
			'permission_callback' => __NAMESPACE__ . '\\rest_can_participate',
			'args'                => array(
				'on' => array(
					'required' => true,
					'type'     => 'boolean',
				),
			),
		)
	);

	register_rest_route(
		'team-status/v1',
		'/help',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_post_help',
			'permission_callback' => __NAMESPACE__ . '\\rest_can_participate',
			'args'                => array(
				'on' => array(
					'required' => true,
					'type'     => 'boolean',
				),
			),
		)
	);

	register_rest_route(
		'team-status/v1',
		'/quiet',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_post_quiet',
			'permission_callback' => __NAMESPACE__ . '\\rest_can_participate',
			'args'                => array(
				'on' => array(
					'required' => true,
					'type'     => 'boolean',
				),
			),
		)
	);

	register_rest_route(
		'team-status/v1',
		'/routine',
		array(
			array(
				'methods'             => 'POST',
				'callback'            => __NAMESPACE__ . '\\rest_post_routine',
				'permission_callback' => __NAMESPACE__ . '\\rest_can_participate',
				'args'                => array(
					'slot' => array(
						'required' => true,
						'type'     => 'integer',
					),
				),
			),
			array(
				'methods'             => 'DELETE',
				'callback'            => __NAMESPACE__ . '\\rest_delete_routine',
				'permission_callback' => __NAMESPACE__ . '\\rest_can_participate',
				'args'                => array(
					'slot' => array(
						'required' => true,
						'type'     => 'integer',
					),
				),
			),
		)
	);

	register_rest_route(
		'team-status/v1',
		'/routine-save',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_post_routine_save',
			'permission_callback' => __NAMESPACE__ . '\\rest_can_participate',
			'args'                => array(
				'slot' => array(
					'required' => true,
					'type'     => 'integer',
				),
				'name' => array(
					'type'              => 'string',
					'default'           => '',
					'sanitize_callback' => 'sanitize_text_field',
				),
			),
		)
	);

	register_rest_route(
		'team-status/v1',
		'/holidays',
		array(
			array(
				'methods'             => 'POST',
				'callback'            => __NAMESPACE__ . '\\rest_post_holiday',
				'permission_callback' => __NAMESPACE__ . '\\rest_can_participate',
				'args'                => array(
					'day' => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			),
			array(
				'methods'             => 'DELETE',
				'callback'            => __NAMESPACE__ . '\\rest_delete_holiday',
				'permission_callback' => __NAMESPACE__ . '\\rest_can_participate',
				'args'                => array(
					'day' => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			),
		)
	);

	register_rest_route(
		'team-status/v1',
		'/duty',
		array(
			array(
				'methods'             => 'POST',
				'callback'            => __NAMESPACE__ . '\\rest_post_duty',
				'permission_callback' => __NAMESPACE__ . '\\rest_can_participate',
				'args'                => array(
					'user' => array(
						'required' => true,
						'type'     => 'integer',
					),
					'from' => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'to'   => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			),
			array(
				'methods'             => 'DELETE',
				'callback'            => __NAMESPACE__ . '\\rest_delete_duty',
				'permission_callback' => __NAMESPACE__ . '\\rest_can_participate',
				'args'                => array(
					'user' => array(
						'required' => true,
						'type'     => 'integer',
					),
					'from' => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			),
		)
	);

	register_rest_route(
		'team-status/v1',
		'/room',
		array(
			array(
				'methods'             => 'POST',
				'callback'            => __NAMESPACE__ . '\\rest_post_room',
				'permission_callback' => __NAMESPACE__ . '\\rest_can_participate',
				'args'                => array(
					'name' => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			),
			array(
				'methods'             => 'DELETE',
				'callback'            => __NAMESPACE__ . '\\rest_delete_room',
				'permission_callback' => __NAMESPACE__ . '\\rest_can_participate',
				'args'                => array(
					'name' => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			),
		)
	);

	register_rest_route(
		'team-status/v1',
		'/bulletin',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_post_bulletin',
			'permission_callback' => __NAMESPACE__ . '\\rest_can_participate',
			'args'                => array(
				'text' => array(
					'type'              => 'string',
					'default'           => '',
					'sanitize_callback' => 'sanitize_text_field',
				),
			),
		)
	);

	register_rest_route(
		'team-status/v1',
		'/hours-days',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_post_hours_days',
			'permission_callback' => __NAMESPACE__ . '\\rest_can_participate',
			'args'                => array(
				'days' => array(
					'required' => true,
					'type'     => 'object',
				),
			),
		)
	);

	register_rest_route(
		'team-status/v1',
		'/scene',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_post_scene',
			'permission_callback' => __NAMESPACE__ . '\\rest_can_participate',
			'args'                => array(
				'scene' => array(
					'required'          => true,
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_key',
				),
			),
		)
	);

	register_rest_route(
		'team-status/v1',
		'/ooo',
		array(
			array(
				'methods'             => 'POST',
				'callback'            => __NAMESPACE__ . '\\rest_post_ooo',
				'permission_callback' => __NAMESPACE__ . '\\rest_can_participate',
				'args'                => array(
					'from'     => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'to'       => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'note'     => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'cover'    => array(
						'type'              => 'integer',
						'default'           => 0,
						'sanitize_callback' => 'absint',
					),
					'handover' => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			),
			array(
				'methods'             => 'DELETE',
				'callback'            => __NAMESPACE__ . '\\rest_delete_ooo',
				'permission_callback' => __NAMESPACE__ . '\\rest_can_participate',
			),
		)
	);

	register_rest_route(
		'team-status/v1',
		'/status',
		array(
			'methods'             => 'POST',
			'callback'            => __NAMESPACE__ . '\\rest_post_status',
			'permission_callback' => __NAMESPACE__ . '\\rest_can_participate',
			'args'                => array(
				'status'       => array(
					'required'          => true,
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_key',
				),
				'note'         => array(
					'type'              => 'string',
					'default'           => '',
					'sanitize_callback' => 'sanitize_text_field',
				),
				'minutes'      => array(
					'type'    => 'integer',
					'default' => 0,
				),
				'custom_emoji' => array(
					'type'              => 'string',
					'default'           => '',
					'sanitize_callback' => 'sanitize_text_field',
				),
				'custom_label' => array(
					'type'              => 'string',
					'default'           => '',
					'sanitize_callback' => 'sanitize_text_field',
				),
				'until'        => array(
					'type'              => 'string',
					'default'           => '',
					'sanitize_callback' => 'sanitize_key',
				),
				'dnd'          => array(
					'type' => 'boolean',
				),
				'idle'         => array(
					'type' => 'boolean',
				),
				'tz'           => array(
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_text_field',
				),
				'work_from'    => array(
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_text_field',
				),
				'work_to'      => array(
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_text_field',
				),
			),
		)
	);
}

/**
 * Return the current team list.
 *
 * @return array
 */
function rest_get_team() {
	apply_due_plans();
	apply_due_ooos();
	apply_due_standups();
	apply_due_duty();
	return team();
}

/**
 * Recent statuses for the current user only. Kept off POST /status so locked tests keep the five-key shape.
 *
 * @return array
 */
function rest_get_history() {
	return status_history( get_current_user_id() );
}

/**
 * iCalendar of team out-of-office and scheduled statuses. Kept off get_status().
 *
 * @return array{ics: string}
 */
function rest_get_calendar() {
	apply_due_plans();
	apply_due_ooos();
	apply_due_standups();
	apply_due_duty();
	return array(
		'ics' => calendar_ics(),
	);
}

/**
 * Add a team holiday. Kept off get_status() so locked shapes stay exact.
 *
 * @param \WP_REST_Request $request Request.
 * @return array|\WP_Error
 */
function rest_post_holiday( \WP_REST_Request $request ) {
	$saved = add_holiday( (string) $request->get_param( 'day' ) );
	if ( is_wp_error( $saved ) ) {
		return $saved;
	}

	return array(
		'holidays' => holidays(),
		'overlap'  => (object) team_overlap(),
		'meet'     => team_week_overlap(),
		'avail'    => team_avail(),
	);
}

/**
 * Remove a team holiday. Kept off get_status() so locked shapes stay exact.
 *
 * @param \WP_REST_Request $request Request.
 * @return array|\WP_Error
 */
function rest_delete_holiday( \WP_REST_Request $request ) {
	$saved = remove_holiday( (string) $request->get_param( 'day' ) );
	if ( is_wp_error( $saved ) ) {
		return $saved;
	}

	return array(
		'holidays' => holidays(),
		'overlap'  => (object) team_overlap(),
		'meet'     => team_week_overlap(),
		'avail'    => team_avail(),
	);
}

/**
 * Add an on-call shift. Kept off get_status() so locked shapes stay exact.
 *
 * @param \WP_REST_Request $request Request.
 * @return array|\WP_Error
 */
function rest_post_duty( \WP_REST_Request $request ) {
	$saved = add_duty(
		(int) $request->get_param( 'user' ),
		(string) $request->get_param( 'from' ),
		(string) $request->get_param( 'to' )
	);
	if ( is_wp_error( $saved ) ) {
		return $saved;
	}

	return array(
		'duty'  => duty_shifts(),
		'avail' => team_avail(),
	);
}

/**
 * Remove an on-call shift. Kept off get_status() so locked shapes stay exact.
 *
 * @param \WP_REST_Request $request Request.
 * @return array|\WP_Error
 */
function rest_delete_duty( \WP_REST_Request $request ) {
	$saved = remove_duty(
		(int) $request->get_param( 'user' ),
		(string) $request->get_param( 'from' )
	);
	if ( is_wp_error( $saved ) ) {
		return $saved;
	}

	return array(
		'duty'  => duty_shifts(),
		'avail' => team_avail(),
	);
}

/**
 * Join a focus room. Empty name leaves. Kept off get_status().
 *
 * @param \WP_REST_Request $request Request.
 * @return array|\WP_Error
 */
function rest_post_room( \WP_REST_Request $request ) {
	$saved = join_room( get_current_user_id(), (string) $request->get_param( 'name' ) );
	if ( is_wp_error( $saved ) ) {
		return $saved;
	}

	return array(
		'rooms' => team_rooms(),
	);
}

/**
 * Leave a focus room. Kept off get_status() so locked shapes stay exact.
 *
 * @param \WP_REST_Request $request Request.
 * @return array|\WP_Error
 */
function rest_delete_room( \WP_REST_Request $request ) {
	$saved = leave_room( get_current_user_id(), (string) $request->get_param( 'name' ) );
	if ( is_wp_error( $saved ) ) {
		return $saved;
	}

	return array(
		'rooms' => team_rooms(),
	);
}

/**
 * Save or clear the shared team note. Kept off get_status() so locked shapes stay exact.
 *
 * @param \WP_REST_Request $request Request.
 * @return array|\WP_Error
 */
function rest_post_bulletin( \WP_REST_Request $request ) {
	$saved = set_bulletin( get_current_user_id(), (string) $request->get_param( 'text' ) );
	if ( is_wp_error( $saved ) ) {
		return $saved;
	}

	return array(
		'bulletin' => (object) bulletin(),
	);
}

/**
 * Current user's scheduled status. Kept off get_status() so locked shapes stay exact.
 *
 * @return array
 */
function rest_get_plan() {
	apply_due_plan( get_current_user_id() );
	return current_plan( get_current_user_id() );
}

/**
 * Queue a status for later. Does not change the live five-key status payload.
 *
 * @param \WP_REST_Request $request Request.
 * @return array|\WP_Error
 */
function rest_post_plan( \WP_REST_Request $request ) {
	$user_id = get_current_user_id();
	$when    = (string) $request->get_param( 'when' );
	$parsed  = \DateTimeImmutable::createFromFormat( 'Y-m-d\\TH:i', $when, wp_timezone() );
	if ( ! $parsed ) {
		return new \WP_Error(
			'team_status_bad_plan',
			__( 'Choose a time in the future.', 'team-status' ),
			array( 'status' => 400 )
		);
	}

	$at = $parsed->getTimestamp();
	if ( $at <= time() ) {
		return new \WP_Error(
			'team_status_bad_plan',
			__( 'Choose a time in the future.', 'team-status' ),
			array( 'status' => 400 )
		);
	}

	$minutes = (int) $request->get_param( 'minutes' );
	$until   = (string) $request->get_param( 'until' );
	if ( 'today' === $until || 'week' === $until ) {
		$minutes = 0;
	} else {
		$until = '';
	}

	$dnd    = $request->get_param( 'dnd' );
	$queued = set_plan(
		$user_id,
		(string) $request->get_param( 'status' ),
		(string) $request->get_param( 'note' ),
		$at,
		$minutes,
		$until,
		true === $dnd || 1 === $dnd || '1' === $dnd || 'true' === $dnd,
		(string) $request->get_param( 'custom_emoji' ),
		(string) $request->get_param( 'custom_label' ),
		(string) $request->get_param( 'repeat' )
	);
	if ( is_wp_error( $queued ) ) {
		return $queued;
	}

	return current_plan( $user_id );
}

/**
 * Drop the queued status without touching the live status.
 *
 * @return array
 */
function rest_delete_plan() {
	$user_id = get_current_user_id();
	clear_plan( $user_id );
	clear_queue( $user_id );
	return array();
}

/**
 * Extra scheduled statuses after the next one. Kept off get_status().
 *
 * @param \WP_REST_Request $request Request.
 * @return array|\WP_Error
 */
function rest_post_queue( \WP_REST_Request $request ) {
	$user_id = get_current_user_id();
	$when    = (string) $request->get_param( 'when' );
	$parsed  = \DateTimeImmutable::createFromFormat( 'Y-m-d\\TH:i', $when, wp_timezone() );
	if ( ! $parsed ) {
		return new \WP_Error(
			'team_status_bad_plan',
			__( 'Choose a time in the future.', 'team-status' ),
			array( 'status' => 400 )
		);
	}

	$at = $parsed->getTimestamp();
	if ( $at <= time() ) {
		return new \WP_Error(
			'team_status_bad_plan',
			__( 'Choose a time in the future.', 'team-status' ),
			array( 'status' => 400 )
		);
	}

	$minutes = (int) $request->get_param( 'minutes' );
	$until   = (string) $request->get_param( 'until' );
	if ( 'today' === $until || 'week' === $until ) {
		$minutes = 0;
	} else {
		$until = '';
	}

	$dnd    = $request->get_param( 'dnd' );
	$queued = add_queue(
		$user_id,
		(string) $request->get_param( 'status' ),
		(string) $request->get_param( 'note' ),
		$at,
		$minutes,
		$until,
		true === $dnd || 1 === $dnd || '1' === $dnd || 'true' === $dnd,
		(string) $request->get_param( 'custom_emoji' ),
		(string) $request->get_param( 'custom_label' ),
		(string) $request->get_param( 'repeat' )
	);
	if ( is_wp_error( $queued ) ) {
		return $queued;
	}

	return current_queue( $user_id );
}

/**
 * Drop one extra scheduled status.
 *
 * @param \WP_REST_Request $request Request.
 * @return array
 */
function rest_delete_queue( \WP_REST_Request $request ) {
	remove_queue( get_current_user_id(), (int) $request->get_param( 'at' ) );
	return current_queue( get_current_user_id() );
}

/**
 * Save an out-of-office range. Kept off get_status() so locked shapes stay exact.
 *
 * @param \WP_REST_Request $request Request.
 * @return array|\WP_Error
 */
function rest_post_ooo( \WP_REST_Request $request ) {
	$user_id = get_current_user_id();
	$saved   = set_ooo(
		$user_id,
		(string) $request->get_param( 'from' ),
		(string) $request->get_param( 'to' ),
		(string) $request->get_param( 'note' ),
		(int) $request->get_param( 'cover' ),
		(string) $request->get_param( 'handover' )
	);
	if ( is_wp_error( $saved ) ) {
		return $saved;
	}

	return current_ooo( $user_id );
}

/**
 * Drop the out-of-office range without touching the live status.
 *
 * @return array
 */
function rest_delete_ooo() {
	clear_ooo( get_current_user_id() );
	return array();
}

/**
 * Save hub light or dark. Kept off get_status() so locked shapes stay exact.
 *
 * @param \WP_REST_Request $request Request.
 * @return array|\WP_Error
 */
function rest_post_theme( \WP_REST_Request $request ) {
	$user_id = get_current_user_id();
	$saved   = set_theme( $user_id, (string) $request->get_param( 'theme' ) );
	if ( is_wp_error( $saved ) ) {
		return $saved;
	}

	return array(
		'theme' => current_theme( $user_id ),
	);
}

/**
 * Save working-from. Kept off get_status() so locked shapes stay exact.
 *
 * @param \WP_REST_Request $request Request.
 * @return array|\WP_Error
 */
function rest_post_place( \WP_REST_Request $request ) {
	$saved = set_place( get_current_user_id(), (string) $request->get_param( 'place' ) );
	if ( is_wp_error( $saved ) ) {
		return $saved;
	}

	return array(
		'places' => (object) team_places(),
		'where'  => team_where(),
		'setup'  => (object) setup_state( get_current_user_id() ),
	);
}

/**
 * Save squad. Kept off get_status() so locked shapes stay exact.
 *
 * @param \WP_REST_Request $request Request.
 * @return array|\WP_Error
 */
function rest_post_squad( \WP_REST_Request $request ) {
	$saved = set_squad( get_current_user_id(), (string) $request->get_param( 'squad' ) );
	if ( is_wp_error( $saved ) ) {
		return $saved;
	}

	return array(
		'squads' => (object) team_squads(),
	);
}

/**
 * Save skills. Kept off get_status() so locked shapes stay exact.
 *
 * @param \WP_REST_Request $request Request.
 * @return array|\WP_Error
 */
function rest_post_skill( \WP_REST_Request $request ) {
	$raw = $request->get_param( 'skills' );
	if ( null === $raw ) {
		$json = $request->get_json_params();
		$raw  = is_array( $json ) && isset( $json['skills'] ) ? $json['skills'] : array();
	}
	$saved = set_skills( get_current_user_id(), $raw );
	if ( is_wp_error( $saved ) ) {
		return $saved;
	}

	return array(
		'skills' => (object) team_skills(),
	);
}

/**
 * Save blockers. Kept off get_status() so locked shapes stay exact.
 *
 * @param \WP_REST_Request $request Request.
 * @return array|\WP_Error
 */
function rest_post_block( \WP_REST_Request $request ) {
	$raw = $request->get_param( 'blocks' );
	if ( null === $raw ) {
		$json = $request->get_json_params();
		$raw  = is_array( $json ) && isset( $json['blocks'] ) ? $json['blocks'] : array();
	}
	$saved = set_blocks( get_current_user_id(), $raw );
	if ( is_wp_error( $saved ) ) {
		return $saved;
	}

	return array(
		'blocks' => (object) team_blocks(),
	);
}

/**
 * Save who you are working with. Kept off get_status() so locked shapes stay exact.
 *
 * @param \WP_REST_Request $request Request.
 * @return array|\WP_Error
 */
function rest_post_pair( \WP_REST_Request $request ) {
	$saved = set_pair( get_current_user_id(), (int) $request->get_param( 'user' ) );
	if ( is_wp_error( $saved ) ) {
		return $saved;
	}

	return array(
		'pairs' => (object) team_pairs(),
	);
}

/**
 * Save today's focus. Kept off get_status() so locked shapes stay exact.
 *
 * @param \WP_REST_Request $request Request.
 * @return array
 */
function rest_post_standup( \WP_REST_Request $request ) {
	apply_due_standup( get_current_user_id() );
	set_standup( get_current_user_id(), (string) $request->get_param( 'note' ) );
	return array(
		'standups' => (object) team_standups(),
	);
}

/**
 * Claim the post you are driving. Kept off get_status() so locked shapes stay exact.
 *
 * @param \WP_REST_Request $request Request.
 * @return array|\WP_Error
 */
function rest_post_drive( \WP_REST_Request $request ) {
	$saved = set_drive( get_current_user_id(), (int) $request->get_param( 'post' ) );
	if ( is_wp_error( $saved ) ) {
		return $saved;
	}

	return array(
		'drives' => (object) team_drives(),
		'inbox'  => (object) inbox_payload( get_current_user_id() ),
	);
}

/**
 * Pass the current drive to a teammate. Kept off get_status() so locked shapes stay exact.
 *
 * @param \WP_REST_Request $request Request.
 * @return array|\WP_Error
 */
function rest_post_handoff( \WP_REST_Request $request ) {
	$saved = send_handoff(
		get_current_user_id(),
		(int) $request->get_param( 'user' ),
		(string) $request->get_param( 'note' )
	);
	if ( is_wp_error( $saved ) ) {
		return $saved;
	}

	return array(
		'drives' => (object) team_drives(),
		'inbox'  => (object) inbox_payload( get_current_user_id() ),
	);
}

/**
 * Take or pass a waiting handoff. Kept off get_status() so locked shapes stay exact.
 *
 * @param \WP_REST_Request $request Request.
 * @return array|\WP_Error
 */
function rest_post_inbox( \WP_REST_Request $request ) {
	$on = $request->get_param( 'on' );
	if ( true === $on || 1 === $on || '1' === $on || 'true' === $on ) {
		$saved = take_inbox( get_current_user_id() );
		if ( is_wp_error( $saved ) ) {
			return $saved;
		}
	} else {
		pass_inbox( get_current_user_id() );
	}

	return array(
		'drives' => (object) team_drives(),
		'inbox'  => (object) inbox_payload( get_current_user_id() ),
	);
}

/**
 * Skip or reopen first-run setup. Kept off get_status() so locked shapes stay exact.
 *
 * @param \WP_REST_Request $request Request.
 * @return array
 */
function rest_post_setup( \WP_REST_Request $request ) {
	$on = $request->get_param( 'on' );
	set_setup( get_current_user_id(), true === $on || 1 === $on || '1' === $on || 'true' === $on );
	return array(
		'setup' => (object) setup_state( get_current_user_id() ),
	);
}

/**
 * Toggle need-help. Kept off get_status() so locked shapes stay exact.
 *
 * @param \WP_REST_Request $request Request.
 * @return array
 */
function rest_post_help( \WP_REST_Request $request ) {
	$on = $request->get_param( 'on' );
	set_help( get_current_user_id(), true === $on || 1 === $on || '1' === $on || 'true' === $on );
	return array(
		'help' => team_help(),
	);
}

/**
 * Toggle quiet after hours. Kept off get_status() so locked shapes stay exact.
 *
 * @param \WP_REST_Request $request Request.
 * @return array
 */
function rest_post_quiet( \WP_REST_Request $request ) {
	$on = $request->get_param( 'on' );
	set_quiet( get_current_user_id(), true === $on || 1 === $on || '1' === $on || 'true' === $on );
	return array(
		'quiet'      => (object) team_quiet(),
		'wantsQuiet' => wants_quiet( get_current_user_id() ),
	);
}

/**
 * Save per-weekday hours. Kept off get_status() so locked shapes stay exact.
 *
 * @param \WP_REST_Request $request Request.
 * @return array|\WP_Error
 */
function rest_post_hours_days( \WP_REST_Request $request ) {
	$days = $request->get_param( 'days' );
	if ( null === $days ) {
		$json = $request->get_json_params();
		$days = is_array( $json ) && isset( $json['days'] ) ? $json['days'] : array();
	}
	if ( $days instanceof \stdClass ) {
		$days = (array) $days;
	}
	if ( ! is_array( $days ) ) {
		return new \WP_Error(
			'team_status_bad_days',
			__( 'Unknown weekdays.', 'team-status' ),
			array( 'status' => 400 )
		);
	}

	set_week_days( get_current_user_id(), $days );
	return array(
		'days'    => (object) current_week_days( get_current_user_id() ),
		'times'   => team_times(),
		'overlap' => (object) team_overlap(),
		'meet'    => team_week_overlap(),
		'avail'   => team_avail(),
	);
}

/**
 * Apply a saved routine. Kept off get_status() so locked shapes stay exact.
 *
 * @param \WP_REST_Request $request Request.
 * @return array|\WP_Error
 */
function rest_post_routine( \WP_REST_Request $request ) {
	$user_id = get_current_user_id();
	$saved   = apply_routine( $user_id, (int) $request->get_param( 'slot' ) );
	if ( is_wp_error( $saved ) ) {
		return $saved;
	}

	return array(
		'status'   => get_status( $user_id ),
		'dnd'      => is_dnd( $user_id ),
		'routines' => (object) routines_payload( $user_id ),
	);
}

/**
 * Capture the live combo into a slot. Does not change the live five-key status payload.
 *
 * @param \WP_REST_Request $request Request.
 * @return array|\WP_Error
 */
function rest_post_routine_save( \WP_REST_Request $request ) {
	$saved = save_routine(
		get_current_user_id(),
		(int) $request->get_param( 'slot' ),
		(string) $request->get_param( 'name' )
	);
	if ( is_wp_error( $saved ) ) {
		return $saved;
	}

	return array(
		'routines' => (object) routines_payload( get_current_user_id() ),
	);
}

/**
 * Drop a saved combo without touching the live status.
 *
 * @param \WP_REST_Request $request Request.
 * @return array|\WP_Error
 */
function rest_delete_routine( \WP_REST_Request $request ) {
	$saved = clear_routine( get_current_user_id(), (int) $request->get_param( 'slot' ) );
	if ( is_wp_error( $saved ) ) {
		return $saved;
	}

	return array(
		'routines' => (object) routines_payload( get_current_user_id() ),
	);
}

/**
 * Apply a scene. Kept off get_status() so locked shapes stay exact.
 *
 * @param \WP_REST_Request $request Request.
 * @return array|\WP_Error
 */
function rest_post_scene( \WP_REST_Request $request ) {
	$user_id = get_current_user_id();
	apply_due_plan( $user_id );
	$saved = apply_scene( $user_id, (string) $request->get_param( 'scene' ) );
	if ( is_wp_error( $saved ) ) {
		return $saved;
	}

	return array(
		'status' => get_status( $user_id ),
		'dnd'    => is_dnd( $user_id ),
	);
}

/**
 * Toggle a reaction onto a teammate. Kept off get_status() so locked shapes stay exact.
 *
 * @param \WP_REST_Request $request Request.
 * @return array|\WP_Error
 */
function rest_post_cheer( \WP_REST_Request $request ) {
	$saved = set_cheer(
		get_current_user_id(),
		(int) $request->get_param( 'user' ),
		(string) $request->get_param( 'cheer' )
	);
	if ( is_wp_error( $saved ) ) {
		return $saved;
	}

	return team_cheers();
}

/**
 * Save status for the current user only. A user ID in the body is ignored.
 *
 * @param \WP_REST_Request $request Request.
 * @return array|\WP_Error
 */
function rest_post_status( \WP_REST_Request $request ) {
	$user_id = get_current_user_id();
	apply_due_plan( $user_id );
	$idle = $request->get_param( 'idle' );
	if ( true === $idle || 1 === $idle || '1' === $idle || 'true' === $idle ) {
		go_idle( $user_id );
		return get_status( $user_id );
	}
	if ( false === $idle || 0 === $idle || '0' === $idle || 'false' === $idle ) {
		leave_idle( $user_id );
		return get_status( $user_id );
	}

	$minutes = (int) $request->get_param( 'minutes' );
	$until   = (string) $request->get_param( 'until' );
	if ( 'today' === $until || 'week' === $until ) {
		$minutes = minutes_until_label( $until );
	}
	$saved = set_status(
		$user_id,
		(string) $request->get_param( 'status' ),
		(string) $request->get_param( 'note' ),
		$minutes,
		(string) $request->get_param( 'custom_emoji' ),
		(string) $request->get_param( 'custom_label' )
	);
	if ( is_wp_error( $saved ) ) {
		return $saved;
	}

	$dnd = $request->get_param( 'dnd' );
	if ( null !== $dnd ) {
		set_dnd( $user_id, true === $dnd || 1 === $dnd || '1' === $dnd || 'true' === $dnd );
	}

	$tz   = $request->get_param( 'tz' );
	$from = $request->get_param( 'work_from' );
	$to   = $request->get_param( 'work_to' );
	if ( null !== $tz || null !== $from || null !== $to ) {
		set_hours(
			$user_id,
			null === $tz ? '' : (string) $tz,
			null === $from ? '' : (string) $from,
			null === $to ? '' : (string) $to
		);
	}

	return get_status( $user_id );
}

add_action( 'rest_api_init', __NAMESPACE__ . '\\register_routes' );
