<?php
/**
 * Status catalogue and per-user status storage.
 *
 * @package OneNight\TeamStatus
 */

namespace OneNight\TeamStatus;

defined( 'ABSPATH' ) || exit;

/**
 * Allowed statuses, in the order they appear in the UI.
 *
 * @return array<string, array{emoji: string, label: string}>
 */
function statuses(): array {
	return array(
		'around'   => array(
			'emoji' => '🟢',
			'label' => __( 'Around', 'team-status' ),
		),
		'brb'      => array(
			'emoji' => '☕',
			'label' => __( 'Back soon', 'team-status' ),
		),
		'focus'    => array(
			'emoji' => '🔥',
			'label' => __( 'Do not disturb', 'team-status' ),
		),
		'call'     => array(
			'emoji' => '🎧',
			'label' => __( 'In a call', 'team-status' ),
		),
		'shipping' => array(
			'emoji' => '🚀',
			'label' => __( 'Shipping', 'team-status' ),
		),
		'lunch'    => array(
			'emoji' => '🍕',
			'label' => __( 'Lunch', 'team-status' ),
		),
	);
}

/**
 * Save a person's status. Unknown keys and durations are rejected so callers can show a 400.
 *
 * @param int    $user_id User ID.
 * @param string $key     Status key from statuses().
 * @param string $note    Optional plain-text note.
 * @param int    $minutes 0, 30, 60 or 240. 0 means it does not expire.
 * @return true|\WP_Error
 */
function set_status( int $user_id, string $key, string $note = '', int $minutes = 0 ) {
	$catalogue = statuses();
	if ( ! isset( $catalogue[ $key ] ) ) {
		return new \WP_Error(
			'team_status_bad_status',
			__( 'Unknown status.', 'team-status' ),
			array( 'status' => 400 )
		);
	}

	if ( ! in_array( $minutes, array( 0, 30, 60, 240 ), true ) ) {
		return new \WP_Error(
			'team_status_bad_minutes',
			__( 'Unknown duration.', 'team-status' ),
			array( 'status' => 400 )
		);
	}

	$note = sanitize_text_field( $note );
	if ( function_exists( 'mb_substr' ) ) {
		$note = mb_substr( $note, 0, 60 );
	} else {
		$note = substr( $note, 0, 60 );
	}

	$expires = 0 === $minutes ? 0 : time() + ( $minutes * 60 );

	update_user_meta(
		$user_id,
		META_CHOICE,
		array(
			'key'     => $key,
			'note'    => $note,
			'expires' => $expires,
		)
	);

	return true;
}

/**
 * Current status for a user. Missing, damaged or expired values fall back to Around.
 *
 * @param int $user_id User ID.
 * @return array{key: string, emoji: string, label: string, note: string, expires: int}
 */
function get_status( int $user_id ): array {
	$catalogue = statuses();
	$default   = array(
		'key'     => 'around',
		'emoji'   => $catalogue['around']['emoji'],
		'label'   => $catalogue['around']['label'],
		'note'    => '',
		'expires' => 0,
	);

	$stored = get_user_meta( $user_id, META_CHOICE, true );
	if ( ! is_array( $stored ) || empty( $stored['key'] ) || ! isset( $catalogue[ $stored['key'] ] ) ) {
		return $default;
	}

	$expires = isset( $stored['expires'] ) ? (int) $stored['expires'] : 0;
	if ( $expires > 0 && $expires <= time() ) {
		return $default;
	}

	$note = isset( $stored['note'] ) && is_string( $stored['note'] ) ? $stored['note'] : '';

	return array(
		'key'     => $stored['key'],
		'emoji'   => $catalogue[ $stored['key'] ]['emoji'],
		'label'   => $catalogue[ $stored['key'] ]['label'],
		'note'    => $note,
		'expires' => $expires,
	);
}
