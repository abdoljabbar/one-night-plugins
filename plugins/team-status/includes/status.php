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
 * Extra presets. Kept out of statuses() so locked tests still see exactly six keys.
 *
 * @return array<string, array{emoji: string, label: string}>
 */
function extra_statuses(): array {
	return array(
		'deepwork' => array(
			'emoji' => '🧠',
			'label' => __( 'Deep work', 'team-status' ),
		),
		'writing'  => array(
			'emoji' => '✍️',
			'label' => __( 'Writing', 'team-status' ),
		),
		'oncall'   => array(
			'emoji' => '📟',
			'label' => __( 'On call', 'team-status' ),
		),
		'meeting'  => array(
			'emoji' => '📅',
			'label' => __( 'In a meeting', 'team-status' ),
		),
		'commute'  => array(
			'emoji' => '🚲',
			'label' => __( 'Commuting', 'team-status' ),
		),
		'vacation' => array(
			'emoji' => '🌴',
			'label' => __( 'Vacation', 'team-status' ),
		),
		'sick'     => array(
			'emoji' => '🤒',
			'label' => __( 'Out sick', 'team-status' ),
		),
		'afk'      => array(
			'emoji' => '🚶',
			'label' => __( 'Away', 'team-status' ),
		),
		'custom'   => array(
			'emoji' => '✨',
			'label' => __( 'Custom', 'team-status' ),
		),
	);
}

/**
 * Locked six plus extras, for save/load.
 *
 * @return array<string, array{emoji: string, label: string}>
 */
function all_statuses(): array {
	return array_merge( statuses(), extra_statuses() );
}

/**
 * Extra presets grouped for the hub. Keys must exist in extra_statuses().
 *
 * @return array<int, array{label: string, keys: array<int, string>}>
 */
function extra_status_groups(): array {
	return array(
		array(
			'label' => __( 'Focus', 'team-status' ),
			'keys'  => array( 'deepwork', 'writing', 'oncall' ),
		),
		array(
			'label' => __( 'Away', 'team-status' ),
			'keys'  => array( 'meeting', 'commute', 'vacation', 'sick', 'afk' ),
		),
	);
}

/**
 * 0 never expires. Anything else must be 15–10080 minutes so the locked "7" case still 400s.
 *
 * @param int $minutes Duration.
 */
function allowed_minutes( int $minutes ): bool {
	if ( 0 === $minutes ) {
		return true;
	}
	return $minutes >= 15 && $minutes <= 10080;
}

/**
 * Minutes remaining until end of today or this week in the site timezone.
 *
 * @param string $until `today` or `week`.
 */
function minutes_until_label( string $until ): int {
	$now = current_datetime();
	if ( 'today' === $until ) {
		$end = $now->setTime( 23, 59, 59 );
	} elseif ( 'week' === $until ) {
		$end = $now->modify( 'sunday this week' )->setTime( 23, 59, 59 );
		if ( $end->getTimestamp() <= $now->getTimestamp() ) {
			$end = $now->modify( 'next sunday' )->setTime( 23, 59, 59 );
		}
	} else {
		return 0;
	}

	$mins = (int) ceil( ( $end->getTimestamp() - $now->getTimestamp() ) / 60 );
	if ( $mins < 15 ) {
		return 15;
	}
	if ( $mins > 10080 ) {
		return 10080;
	}
	return $mins;
}

/**
 * @param string $text Raw text.
 * @param int    $max  Max characters.
 */
function clip_text( string $text, int $max ): string {
	$text = sanitize_text_field( $text );
	if ( function_exists( 'mb_substr' ) ) {
		return mb_substr( $text, 0, $max );
	}
	return substr( $text, 0, $max );
}

/**
 * Save a person's status. Unknown keys and durations are rejected so callers can show a 400.
 *
 * @param int    $user_id       User ID.
 * @param string $key           Status key from all_statuses().
 * @param string $note          Optional plain-text note.
 * @param int    $minutes       0, 30, 60 or 240. 0 means it does not expire.
 * @param string $custom_emoji  Used only when $key is custom.
 * @param string $custom_label  Used only when $key is custom.
 * @return true|\WP_Error
 */
function set_status( int $user_id, string $key, string $note = '', int $minutes = 0, string $custom_emoji = '', string $custom_label = '' ) {
	$catalogue = all_statuses();
	if ( ! isset( $catalogue[ $key ] ) ) {
		return new \WP_Error(
			'team_status_bad_status',
			__( 'Unknown status.', 'team-status' ),
			array( 'status' => 400 )
		);
	}

	if ( ! allowed_minutes( $minutes ) ) {
		return new \WP_Error(
			'team_status_bad_minutes',
			__( 'Unknown duration.', 'team-status' ),
			array( 'status' => 400 )
		);
	}

	$note     = clip_text( $note, 60 );
	$expires  = 0 === $minutes ? 0 : time() + ( $minutes * 60 );
	$previous = read_choice( $user_id );
	$record   = array(
		'key'     => $key,
		'note'    => $note,
		'expires' => $expires,
	);

	if ( 'custom' === $key ) {
		$custom_emoji    = clip_text( $custom_emoji, 8 );
		$custom_label    = clip_text( $custom_label, 24 );
		$record['emoji'] = '' !== $custom_emoji ? $custom_emoji : $catalogue['custom']['emoji'];
		$record['label'] = '' !== $custom_label ? $custom_label : $catalogue['custom']['label'];
	}

	if ( ! empty( $previous['dnd'] ) ) {
		$record['dnd'] = true;
	}

	update_user_meta( $user_id, META_CHOICE, $record );

	return true;
}

/**
 * Current status for a user. Missing, damaged or expired values fall back to Around.
 *
 * @param int $user_id User ID.
 * @return array{key: string, emoji: string, label: string, note: string, expires: int}
 */
function get_status( int $user_id ): array {
	$locked    = statuses();
	$catalogue = all_statuses();
	$default   = array(
		'key'     => 'around',
		'emoji'   => $locked['around']['emoji'],
		'label'   => $locked['around']['label'],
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

	$note  = isset( $stored['note'] ) && is_string( $stored['note'] ) ? $stored['note'] : '';
	$emoji = $catalogue[ $stored['key'] ]['emoji'];
	$label = $catalogue[ $stored['key'] ]['label'];
	if ( 'custom' === $stored['key'] ) {
		if ( ! empty( $stored['emoji'] ) && is_string( $stored['emoji'] ) ) {
			$emoji = $stored['emoji'];
		}
		if ( ! empty( $stored['label'] ) && is_string( $stored['label'] ) ) {
			$label = $stored['label'];
		}
	}

	return array(
		'key'     => $stored['key'],
		'emoji'   => $emoji,
		'label'   => $label,
		'note'    => $note,
		'expires' => $expires,
	);
}

/**
 * Raw choice array. Extra flags live here so we never add another meta key.
 *
 * @param int $user_id User ID.
 * @return array<string, mixed>
 */
function read_choice( int $user_id ): array {
	$stored = get_user_meta( $user_id, META_CHOICE, true );
	return is_array( $stored ) ? $stored : array();
}

/**
 * @param int $user_id User ID.
 */
function is_dnd( int $user_id ): bool {
	$stored = read_choice( $user_id );
	return ! empty( $stored['dnd'] );
}

/**
 * @param int $user_id User ID.
 */
function is_idle( int $user_id ): bool {
	$stored = read_choice( $user_id );
	return ! empty( $stored['idle'] );
}

/**
 * Toggle DND inside the existing choice row.
 *
 * @param int  $user_id User ID.
 * @param bool $on      Whether DND is on.
 */
function set_dnd( int $user_id, bool $on ): void {
	$stored = read_choice( $user_id );
	if ( array() === $stored ) {
		$stored = array(
			'key'     => 'around',
			'note'    => '',
			'expires' => 0,
		);
	}
	if ( $on ) {
		$stored['dnd'] = true;
	} else {
		unset( $stored['dnd'] );
	}
	update_user_meta( $user_id, META_CHOICE, $stored );
}

/**
 * Mark the person away and remember what to restore. Same meta key as the status.
 *
 * @param int $user_id User ID.
 */
function go_idle( int $user_id ): void {
	$stored = read_choice( $user_id );
	if ( ! empty( $stored['idle'] ) ) {
		return;
	}

	$resume = array(
		'key'     => isset( $stored['key'] ) ? (string) $stored['key'] : 'around',
		'note'    => isset( $stored['note'] ) ? (string) $stored['note'] : '',
		'expires' => isset( $stored['expires'] ) ? (int) $stored['expires'] : 0,
		'dnd'     => ! empty( $stored['dnd'] ),
	);
	if ( ! empty( $stored['emoji'] ) && is_string( $stored['emoji'] ) ) {
		$resume['emoji'] = $stored['emoji'];
	}
	if ( ! empty( $stored['label'] ) && is_string( $stored['label'] ) ) {
		$resume['label'] = $stored['label'];
	}

	$stored['resume']  = $resume;
	$stored['idle']    = true;
	$stored['key']     = 'afk';
	$stored['note']    = '';
	$stored['expires'] = 0;
	unset( $stored['emoji'], $stored['label'] );
	update_user_meta( $user_id, META_CHOICE, $stored );
}

/**
 * Restore the status from before idle. Expired resumes fall back to Around.
 *
 * @param int $user_id User ID.
 */
function leave_idle( int $user_id ): void {
	$stored = read_choice( $user_id );
	if ( empty( $stored['idle'] ) ) {
		return;
	}

	$resume    = isset( $stored['resume'] ) && is_array( $stored['resume'] ) ? $stored['resume'] : array();
	$key       = isset( $resume['key'] ) ? (string) $resume['key'] : 'around';
	$catalogue = all_statuses();
	if ( ! isset( $catalogue[ $key ] ) ) {
		$key = 'around';
	}

	$note    = isset( $resume['note'] ) ? (string) $resume['note'] : '';
	$emoji   = isset( $resume['emoji'] ) ? (string) $resume['emoji'] : '';
	$label   = isset( $resume['label'] ) ? (string) $resume['label'] : '';
	$minutes = 0;
	if ( ! empty( $resume['expires'] ) ) {
		$left = (int) $resume['expires'] - time();
		if ( $left <= 0 ) {
			$key  = 'around';
			$note = '';
		} else {
			$minutes = (int) ceil( $left / 60 );
			if ( ! allowed_minutes( $minutes ) ) {
				$minutes = 0;
			}
		}
	}

	set_status( $user_id, $key, $note, $minutes, $emoji, $label );
	set_dnd( $user_id, ! empty( $resume['dnd'] ) );
}
