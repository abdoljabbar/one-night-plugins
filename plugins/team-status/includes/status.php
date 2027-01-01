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
 * One-click bundles of status + duration + DND. Kept off statuses() so locked tests still see six keys.
 *
 * @return array<string, array{status: string, note: string, minutes: int, dnd: bool, emoji: string, label: string, hint: string}>
 */
function scenes(): array {
	$catalogue = all_statuses();
	$deep      = $catalogue['deepwork'];
	$meet      = $catalogue['meeting'];
	$call      = $catalogue['call'];
	$lunch     = $catalogue['lunch'];
	$around    = $catalogue['around'];

	return array(
		'deep'  => array(
			'status'  => 'deepwork',
			'note'    => '',
			'minutes' => 120,
			'dnd'     => true,
			'emoji'   => $deep['emoji'],
			'label'   => $deep['label'],
			'hint'    => __( '2 hours, DND', 'team-status' ),
		),
		'meet'  => array(
			'status'  => 'meeting',
			'note'    => '',
			'minutes' => 60,
			'dnd'     => true,
			'emoji'   => $meet['emoji'],
			'label'   => $meet['label'],
			'hint'    => __( '1 hour, DND', 'team-status' ),
		),
		'call'  => array(
			'status'  => 'call',
			'note'    => '',
			'minutes' => 30,
			'dnd'     => true,
			'emoji'   => $call['emoji'],
			'label'   => $call['label'],
			'hint'    => __( '30 minutes, DND', 'team-status' ),
		),
		'lunch' => array(
			'status'  => 'lunch',
			'note'    => '',
			'minutes' => 60,
			'dnd'     => false,
			'emoji'   => $lunch['emoji'],
			'label'   => $lunch['label'],
			'hint'    => __( '1 hour', 'team-status' ),
		),
		'back'  => array(
			'status'  => 'around',
			'note'    => '',
			'minutes' => 0,
			'dnd'     => false,
			'emoji'   => $around['emoji'],
			'label'   => $around['label'],
			'hint'    => __( 'Clear DND', 'team-status' ),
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
 * Which duration option matches a stored expiry, so the hub does not reset to "Does not expire".
 *
 * @param int $expires Unix timestamp or 0.
 */
function minutes_select_value( int $expires ): string {
	if ( $expires <= time() ) {
		return '0';
	}

	$left    = (int) max( 1, (int) round( ( $expires - time() ) / 60 ) );
	$today   = minutes_until_label( 'today' );
	$week    = minutes_until_label( 'week' );
	$numeric = array( 15, 30, 60, 120, 240 );
	// End-of-day labels win when they collide with 4h/2h, so a "today" status stays "today".
	if ( abs( $left - $today ) <= 3 ) {
		return 'today';
	}
	if ( abs( $left - $week ) <= 10 ) {
		return 'week';
	}
	foreach ( $numeric as $preset ) {
		if ( abs( $left - $preset ) <= 2 ) {
			return (string) $preset;
		}
	}

	if ( $left >= 15 && $left <= 10080 ) {
		return 'custom';
	}

	return '0';
}

/**
 * Minutes still on the clock, clipped to the allowed custom window.
 *
 * @param int $expires Unix timestamp or 0.
 */
function minutes_remaining( int $expires ): int {
	if ( $expires <= time() ) {
		return 0;
	}

	$left = (int) max( 1, (int) round( ( $expires - time() ) / 60 ) );
	if ( $left < 15 ) {
		return 15;
	}
	if ( $left > 10080 ) {
		return 10080;
	}
	return $left;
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
 * Sanitised history rows from a stored choice. Caps at HISTORY_MAX.
 *
 * @param array<string, mixed> $stored Choice array.
 * @return array<int, array{key: string, note: string, at: int, emoji?: string, label?: string}>
 */
function history_from_choice( array $stored ): array {
	if ( empty( $stored['history'] ) || ! is_array( $stored['history'] ) ) {
		return array();
	}

	$clean = array();
	foreach ( $stored['history'] as $item ) {
		if ( ! is_array( $item ) || empty( $item['key'] ) ) {
			continue;
		}

		$row = array(
			'key'  => sanitize_key( (string) $item['key'] ),
			'note' => isset( $item['note'] ) ? clip_text( (string) $item['note'], 60 ) : '',
			'at'   => isset( $item['at'] ) ? (int) $item['at'] : 0,
		);
		if ( '' === $row['key'] ) {
			continue;
		}
		if ( ! empty( $item['emoji'] ) && is_string( $item['emoji'] ) ) {
			$row['emoji'] = clip_text( $item['emoji'], 8 );
		}
		if ( ! empty( $item['label'] ) && is_string( $item['label'] ) ) {
			$row['label'] = clip_text( $item['label'], 24 );
		}

		$clean[] = $row;
		if ( count( $clean ) >= HISTORY_MAX ) {
			break;
		}
	}

	return $clean;
}

/**
 * One history row from the status we are about to replace.
 *
 * @param array<string, mixed> $stored Previous choice.
 * @return array{key: string, note: string, at: int, emoji?: string, label?: string}
 */
function choice_snapshot( array $stored ): array {
	$row = array(
		'key'  => isset( $stored['key'] ) ? sanitize_key( (string) $stored['key'] ) : '',
		'note' => isset( $stored['note'] ) ? clip_text( (string) $stored['note'], 60 ) : '',
		'at'   => time(),
	);
	if ( 'custom' === $row['key'] ) {
		if ( ! empty( $stored['emoji'] ) && is_string( $stored['emoji'] ) ) {
			$row['emoji'] = clip_text( $stored['emoji'], 8 );
		}
		if ( ! empty( $stored['label'] ) && is_string( $stored['label'] ) ) {
			$row['label'] = clip_text( $stored['label'], 24 );
		}
	}
	return $row;
}

/**
 * Skip first save, idle Away, and duration-only updates.
 *
 * @param array<string, mixed> $previous Previous choice.
 * @param array<string, mixed> $record   Incoming choice.
 */
function should_remember_choice( array $previous, array $record ): bool {
	if ( empty( $previous['key'] ) || ! empty( $previous['idle'] ) ) {
		return false;
	}

	$prev_note  = isset( $previous['note'] ) ? (string) $previous['note'] : '';
	$prev_emoji = isset( $previous['emoji'] ) ? (string) $previous['emoji'] : '';
	$prev_label = isset( $previous['label'] ) ? (string) $previous['label'] : '';
	$new_emoji  = isset( $record['emoji'] ) ? (string) $record['emoji'] : '';
	$new_label  = isset( $record['label'] ) ? (string) $record['label'] : '';

	return $previous['key'] !== $record['key']
		|| $prev_note !== $record['note']
		|| $prev_emoji !== $new_emoji
		|| $prev_label !== $new_label;
}

/**
 * Copy and maybe prepend history onto a record that is about to be saved.
 *
 * @param array<string, mixed> $record   New choice.
 * @param array<string, mixed> $previous Previous choice.
 * @return array<string, mixed>
 */
function attach_history( array $record, array $previous ): array {
	$history = history_from_choice( $previous );
	if ( should_remember_choice( $previous, $record ) ) {
		$snap = choice_snapshot( $previous );
		if ( '' !== $snap['key'] ) {
			array_unshift( $history, $snap );
			$history = array_slice( $history, 0, HISTORY_MAX );
		}
	}
	if ( $history ) {
		$record['history'] = $history;
	}
	return $record;
}

/**
 * Display rows for the current person's recent statuses. Not added to get_status().
 *
 * @param int $user_id User ID.
 * @return array<int, array{key: string, emoji: string, label: string, note: string, at: int}>
 */
function status_history( int $user_id ): array {
	$catalogue = all_statuses();
	$out       = array();
	foreach ( history_from_choice( read_choice( $user_id ) ) as $item ) {
		if ( ! isset( $catalogue[ $item['key'] ] ) ) {
			continue;
		}
		$emoji = $catalogue[ $item['key'] ]['emoji'];
		$label = $catalogue[ $item['key'] ]['label'];
		if ( 'custom' === $item['key'] ) {
			if ( ! empty( $item['emoji'] ) ) {
				$emoji = $item['emoji'];
			}
			if ( ! empty( $item['label'] ) ) {
				$label = $item['label'];
			}
		}
		$out[] = array(
			'key'   => $item['key'],
			'emoji' => $emoji,
			'label' => $label,
			'note'  => $item['note'],
			'at'    => $item['at'],
		);
	}
	return $out;
}

/**
 * Unix time the current status started. Stored on the choice row.
 *
 * @param int $user_id User ID.
 */
function choice_since( int $user_id ): int {
	$stored = read_choice( $user_id );
	return isset( $stored['since'] ) ? absint( $stored['since'] ) : 0;
}

/**
 * Current calendar week in the site timezone, oldest first, as Y-m-d.
 * Uses start_of_week so remaining days this week stay on the board for out of office.
 *
 * @return array<int, string>
 */
function week_day_keys(): array {
	$tz      = wp_timezone();
	$today   = new \DateTimeImmutable( 'today', $tz );
	$start_n = (int) get_option( 'start_of_week' );
	$dow     = (int) $today->format( 'w' );
	$back    = ( $dow - $start_n + 7 ) % 7;
	$start   = $today->modify( '-' . $back . ' days' );
	$days    = array();
	for ( $i = 0; $i < 7; $i++ ) {
		$days[] = $start->modify( '+' . $i . ' days' )->format( 'Y-m-d' );
	}
	return $days;
}

/**
 * Midnight of the first day in week_day_keys().
 */
function week_start_stamp(): int {
	$days = week_day_keys();
	$tz   = wp_timezone();
	$day  = new \DateTimeImmutable( $days[0] . ' 00:00:00', $tz );
	return $day->getTimestamp();
}

/**
 * Current calendar month in the site timezone, oldest first, as Y-m-d.
 *
 * @return array<int, string>
 */
function month_day_keys(): array {
	$tz    = wp_timezone();
	$first = new \DateTimeImmutable( 'first day of this month', $tz );
	$last  = new \DateTimeImmutable( 'last day of this month', $tz );
	$days  = array();
	for ( $cursor = $first; $cursor <= $last; $cursor = $cursor->modify( '+1 day' ) ) {
		$days[] = $cursor->format( 'Y-m-d' );
	}
	return $days;
}

/**
 * Month cells including leading/trailing days so the grid lines up with start_of_week.
 *
 * @return array<int, array{day: string, in: bool}>
 */
function month_grid_cells(): array {
	$days = month_day_keys();
	if ( array() === $days ) {
		return array();
	}

	$tz      = wp_timezone();
	$start_n = (int) get_option( 'start_of_week' );
	$first   = new \DateTimeImmutable( $days[0] . ' 12:00:00', $tz );
	$dow     = (int) $first->format( 'w' );
	$pad     = ( $dow - $start_n + 7 ) % 7;
	$cells   = array();
	for ( $i = $pad; $i > 0; $i-- ) {
		$prev    = $first->modify( '-' . $i . ' days' );
		$cells[] = array(
			'day' => $prev->format( 'Y-m-d' ),
			'in'  => false,
		);
	}
	foreach ( $days as $day ) {
		$cells[] = array(
			'day' => $day,
			'in'  => true,
		);
	}
	$last = new \DateTimeImmutable( $days[ count( $days ) - 1 ] . ' 12:00:00', $tz );
	$fill = count( $cells ) % 7;
	if ( 0 !== $fill ) {
		$need = 7 - $fill;
		for ( $i = 0; $i < $need; $i++ ) {
			$last    = $last->modify( '+1 day' );
			$cells[] = array(
				'day' => $last->format( 'Y-m-d' ),
				'in'  => false,
			);
		}
	}

	return $cells;
}

/**
 * Inclusive out-of-office range covers this Y-m-d day.
 *
 * @param array<string, string> $ooo Range with from and to.
 * @param string                $day Y-m-d.
 */
function ooo_covers_day( array $ooo, string $day ): bool {
	return isset( $ooo['from'], $ooo['to'] ) && $ooo['from'] <= $day && $day <= $ooo['to'];
}

/**
 * Replace stored history with dated rows. Playground and screenshot seeds call this so the week board is not empty.
 * Not hooked on activation — real sites only get history from set_status().
 *
 * @param int   $user_id User ID.
 * @param array<int, array<string, mixed>> $rows Rows with key, day, optional note and hour.
 */
function seed_demo_history( int $user_id, array $rows ): void {
	$stored = read_choice( $user_id );
	if ( array() === $stored ) {
		return;
	}

	$catalogue = all_statuses();
	$history   = array();
	foreach ( $rows as $row ) {
		if ( ! is_array( $row ) || empty( $row['key'] ) || empty( $row['day'] ) ) {
			continue;
		}
		$key = sanitize_key( (string) $row['key'] );
		if ( ! isset( $catalogue[ $key ] ) ) {
			continue;
		}
		$day = parse_day( (string) $row['day'] );
		if ( ! $day ) {
			continue;
		}
		$hour      = isset( $row['hour'] ) ? max( 8, min( 18, absint( $row['hour'] ) ) ) : 10;
		$history[] = array(
			'key'  => $key,
			'note' => isset( $row['note'] ) ? clip_text( (string) $row['note'], 60 ) : '',
			'at'   => $day->setTime( $hour, 20 )->getTimestamp(),
		);
	}

	usort(
		$history,
		static function ( array $a, array $b ): int {
			return $b['at'] <=> $a['at'];
		}
	);
	$history = array_slice( $history, 0, HISTORY_MAX );
	if ( $history ) {
		$stored['history'] = $history;
	} else {
		unset( $stored['history'] );
	}
	update_user_meta( $user_id, META_CHOICE, $stored );
}

/**
 * A week of teammate history for Playground and screenshots only.
 *
 * @param int $lead_id First person (site admin).
 * @param int $maya_id Maya.
 * @param int $leo_id  Leo.
 */
function seed_demo_week( int $lead_id, int $maya_id, int $leo_id ): void {
	$tz    = wp_timezone();
	$today = ( new \DateTimeImmutable( 'today', $tz ) )->format( 'Y-m-d' );
	$past  = array();
	foreach ( week_day_keys() as $day ) {
		if ( $day < $today ) {
			$past[] = $day;
		}
	}
	if ( array() === $past ) {
		return;
	}

	$scripts = array(
		$lead_id => array(
			array(
				'key'  => 'around',
				'note' => 'desk',
				'hour' => 9,
			),
			array(
				'key'  => 'call',
				'note' => 'standup',
				'hour' => 11,
			),
			array(
				'key'  => 'shipping',
				'note' => 'beta',
				'hour' => 10,
			),
			array(
				'key'  => 'around',
				'note' => 'reviews',
				'hour' => 15,
			),
		),
		$maya_id => array(
			array(
				'key'  => 'writing',
				'note' => 'docs',
				'hour' => 9,
			),
			array(
				'key'  => 'meeting',
				'note' => 'planning',
				'hour' => 13,
			),
			array(
				'key'  => 'deepwork',
				'note' => 'editor',
				'hour' => 10,
			),
			array(
				'key'  => 'writing',
				'note' => 'copy',
				'hour' => 16,
			),
		),
		$leo_id  => array(
			array(
				'key'  => 'around',
				'note' => 'queue',
				'hour' => 10,
			),
			array(
				'key'  => 'commute',
				'note' => 'train',
				'hour' => 8,
			),
			array(
				'key'  => 'around',
				'note' => 'inbox',
				'hour' => 14,
			),
			array(
				'key'  => 'lunch',
				'note' => 'cafe',
				'hour' => 12,
			),
		),
	);

	foreach ( $scripts as $user_id => $script ) {
		if ( $user_id <= 0 || array() === $script ) {
			continue;
		}
		$rows  = array();
		$count = count( $script );
		foreach ( $past as $index => $day ) {
			$item        = $script[ $index % $count ];
			$item['day'] = $day;
			$rows[]      = $item;
		}
		seed_demo_history( (int) $user_id, $rows );
	}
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

	$record = attach_history( $record, $previous );

	if ( ! empty( $previous['dnd'] ) ) {
		$record['dnd'] = true;
	}
	if ( ! empty( $previous['help'] ) ) {
		$record['help'] = true;
	}
	if ( ! empty( $previous['quiet'] ) ) {
		$record['quiet'] = true;
	}
	if ( ! empty( $previous['drive'] ) ) {
		$drive = absint( $previous['drive'] );
		if ( $drive > 0 ) {
			$record['drive'] = $drive;
		}
	}
	if ( ! empty( $previous['inbox'] ) && is_array( $previous['inbox'] ) ) {
		$inbox_id   = isset( $previous['inbox']['id'] ) ? absint( $previous['inbox']['id'] ) : 0;
		$inbox_from = isset( $previous['inbox']['from'] ) ? absint( $previous['inbox']['from'] ) : 0;
		if ( $inbox_id > 0 && $inbox_from > 0 ) {
			$record['inbox'] = array(
				'id'   => $inbox_id,
				'from' => $inbox_from,
				'note' => clip_text( isset( $previous['inbox']['note'] ) ? (string) $previous['inbox']['note'] : '', DRIVE_NOTE_MAX ),
			);
		}
	}
	if ( ! empty( $previous['setup'] ) ) {
		$record['setup'] = true;
	}

	if ( ! empty( $previous['screen'] ) ) {
		$screen = absint( $previous['screen'] );
		if ( $screen > 0 ) {
			$record['screen'] = $screen;
		}
	}

	if ( ! empty( $previous['tz'] ) && is_string( $previous['tz'] ) ) {
		$record['tz'] = $previous['tz'];
	}
	if ( ! empty( $previous['work_from'] ) && is_string( $previous['work_from'] ) ) {
		$record['work_from'] = $previous['work_from'];
	}
	if ( ! empty( $previous['work_to'] ) && is_string( $previous['work_to'] ) ) {
		$record['work_to'] = $previous['work_to'];
	}
	if ( ! empty( $previous['work_days'] ) && is_array( $previous['work_days'] ) ) {
		$days = sanitize_week_days( $previous['work_days'] );
		if ( array() !== $days ) {
			$record['work_days'] = $days;
		}
	}
	if ( ! empty( $previous['last'] ) ) {
		$record['last'] = absint( $previous['last'] );
	}
	if ( ! empty( $previous['plan'] ) && is_array( $previous['plan'] ) ) {
		$record['plan'] = $previous['plan'];
	}
	if ( ! empty( $previous['queue'] ) && is_array( $previous['queue'] ) ) {
		$record['queue'] = $previous['queue'];
	}
	if ( ! empty( $previous['cheers'] ) && is_array( $previous['cheers'] ) ) {
		$record['cheers'] = $previous['cheers'];
	}
	if ( ! empty( $previous['theme'] ) && is_string( $previous['theme'] ) ) {
		$theme = sanitize_key( $previous['theme'] );
		if ( 'light' === $theme || 'dark' === $theme ) {
			$record['theme'] = $theme;
		}
	}
	if ( ! empty( $previous['ooo'] ) && is_array( $previous['ooo'] ) ) {
		$record['ooo'] = $previous['ooo'];
	}
	if ( ! empty( $previous['place'] ) && is_string( $previous['place'] ) ) {
		$place  = sanitize_key( $previous['place'] );
		$places = places();
		if ( isset( $places[ $place ] ) ) {
			$record['place'] = $place;
		}
	}
	if ( ! empty( $previous['squad'] ) && is_string( $previous['squad'] ) ) {
		$squad  = sanitize_key( $previous['squad'] );
		$listed = squads();
		if ( isset( $listed[ $squad ] ) ) {
			$record['squad'] = $squad;
		}
	}
	if ( ! empty( $previous['skills'] ) && is_array( $previous['skills'] ) ) {
		$topics = skills();
		$kept   = array();
		foreach ( $previous['skills'] as $skill ) {
			$skill = sanitize_key( (string) $skill );
			if ( isset( $topics[ $skill ] ) ) {
				$kept[ $skill ] = $skill;
			}
		}
		if ( array() !== $kept ) {
			$record['skills'] = array_values( $kept );
		}
	}
	if ( ! empty( $previous['pair'] ) ) {
		$pair = absint( $previous['pair'] );
		if ( $pair > 0 && $user_id !== $pair ) {
			$record['pair'] = $pair;
		}
	}
	if ( ! empty( $previous['standup'] ) && is_array( $previous['standup'] ) ) {
		$record['standup'] = $previous['standup'];
	}
	if ( ! empty( $previous['blocks'] ) && is_array( $previous['blocks'] ) ) {
		$kept = sanitize_blocks( $previous['blocks'] );
		if ( array() !== $kept ) {
			$record['blocks'] = $kept;
		}
	}
	if ( ! empty( $previous['routines'] ) && is_array( $previous['routines'] ) ) {
		$routines = sanitize_routines( $previous['routines'] );
		if ( array() !== $routines ) {
			$record['routines'] = $routines;
		}
	}

	if ( should_remember_choice( $previous, $record ) || empty( $previous['since'] ) ) {
		$record['since'] = time();
	} else {
		$record['since'] = absint( $previous['since'] );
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
		unset( $stored['help'] );
	} else {
		unset( $stored['dnd'] );
	}
	update_user_meta( $user_id, META_CHOICE, $stored );
}

/**
 * Inverse of DND: ask teammates to interrupt. Stored in the same choice row.
 *
 * @param int $user_id User ID.
 */
function needs_help( int $user_id ): bool {
	$stored = read_choice( $user_id );
	return ! empty( $stored['help'] );
}

/**
 * Toggle the need-help flag. Turning it on clears DND so the two never both stick.
 *
 * @param int  $user_id User ID.
 * @param bool $on      Whether the person is asking for help.
 */
function set_help( int $user_id, bool $on ): void {
	$stored = read_choice( $user_id );
	if ( array() === $stored ) {
		$stored = array(
			'key'     => 'around',
			'note'    => '',
			'expires' => 0,
		);
	}
	if ( $on ) {
		$stored['help'] = true;
		unset( $stored['dnd'] );
	} else {
		unset( $stored['help'] );
	}
	update_user_meta( $user_id, META_CHOICE, $stored );
}

/**
 * Preference to stay quiet once working hours end. Stored in the same choice row.
 *
 * @param int $user_id User ID.
 */
function wants_quiet( int $user_id ): bool {
	$stored = read_choice( $user_id );
	return ! empty( $stored['quiet'] );
}

/**
 * Quiet is the preference plus off hours. Does not flip DND or change Free now.
 *
 * @param int $user_id User ID.
 */
function is_quiet( int $user_id ): bool {
	return wants_quiet( $user_id ) && person_off_hours( $user_id );
}

/**
 * Toggle quiet-after-hours inside the existing choice row.
 *
 * @param int  $user_id User ID.
 * @param bool $on      Whether quiet after hours is on.
 */
function set_quiet( int $user_id, bool $on ): void {
	$stored = read_choice( $user_id );
	if ( array() === $stored ) {
		$stored = array(
			'key'     => 'around',
			'note'    => '',
			'expires' => 0,
		);
	}
	if ( $on ) {
		$stored['quiet'] = true;
	} else {
		unset( $stored['quiet'] );
	}
	update_user_meta( $user_id, META_CHOICE, $stored );
}

/**
 * Apply a scene: status, duration, and DND together. Kept off get_status() so locked shapes stay exact.
 *
 * @param int    $user_id User ID.
 * @param string $key     Scene catalogue key.
 * @return true|\WP_Error
 */
function apply_scene( int $user_id, string $key ) {
	$key    = sanitize_key( $key );
	$listed = scenes();
	if ( ! isset( $listed[ $key ] ) ) {
		return new \WP_Error(
			'team_status_bad_scene',
			__( 'Unknown scene.', 'team-status' ),
			array( 'status' => 400 )
		);
	}

	$scene = $listed[ $key ];
	$saved = set_status(
		$user_id,
		(string) $scene['status'],
		(string) $scene['note'],
		(int) $scene['minutes']
	);
	if ( is_wp_error( $saved ) ) {
		return $saved;
	}

	set_dnd( $user_id, ! empty( $scene['dnd'] ) );
	return true;
}

/**
 * @param mixed $slot Requested slot.
 */
function parse_routine_slot( $slot ): int {
	if ( ! is_numeric( $slot ) ) {
		return -1;
	}

	$slot = (int) $slot;
	if ( $slot < 0 || $slot >= ROUTINE_MAX ) {
		return -1;
	}

	return $slot;
}

/**
 * @param mixed $row Stored routine.
 * @return array{name: string, status: string, minutes: int, until: string, dnd: bool, custom_emoji: string, custom_label: string}|null
 */
function sanitize_routine_row( $row ) {
	if ( ! is_array( $row ) ) {
		return null;
	}

	$catalogue = all_statuses();
	$status    = isset( $row['status'] ) ? sanitize_key( (string) $row['status'] ) : '';
	if ( ! isset( $catalogue[ $status ] ) ) {
		return null;
	}

	$until = isset( $row['until'] ) ? sanitize_key( (string) $row['until'] ) : '';
	if ( 'today' !== $until && 'week' !== $until ) {
		$until = '';
	}

	$minutes = isset( $row['minutes'] ) ? (int) $row['minutes'] : 0;
	if ( '' !== $until ) {
		$minutes = 0;
	} elseif ( ! allowed_minutes( $minutes ) ) {
		return null;
	}

	$name = isset( $row['name'] ) ? clip_text( (string) $row['name'], 24 ) : '';
	if ( '' === $name ) {
		$name = $catalogue[ $status ]['label'];
	}

	$custom_emoji = '';
	$custom_label = '';
	if ( 'custom' === $status ) {
		$custom_emoji = isset( $row['custom_emoji'] ) ? clip_text( (string) $row['custom_emoji'], 8 ) : '';
		$custom_label = isset( $row['custom_label'] ) ? clip_text( (string) $row['custom_label'], 24 ) : '';
	}

	return array(
		'name'         => $name,
		'status'       => $status,
		'minutes'      => $minutes,
		'until'        => $until,
		'dnd'          => ! empty( $row['dnd'] ),
		'custom_emoji' => $custom_emoji,
		'custom_label' => $custom_label,
	);
}

/**
 * @param mixed $raw Stored map.
 * @return array<int, array{name: string, status: string, minutes: int, until: string, dnd: bool, custom_emoji: string, custom_label: string}>
 */
function sanitize_routines( $raw ): array {
	$out = array();
	if ( ! is_array( $raw ) ) {
		return $out;
	}

	$max = ROUTINE_MAX;
	for ( $slot = 0; $slot < $max; $slot++ ) {
		$row = null;
		if ( isset( $raw[ $slot ] ) && is_array( $raw[ $slot ] ) ) {
			$row = $raw[ $slot ];
		} elseif ( isset( $raw[ (string) $slot ] ) && is_array( $raw[ (string) $slot ] ) ) {
			$row = $raw[ (string) $slot ];
		}
		if ( null === $row ) {
			continue;
		}
		$clean = sanitize_routine_row( $row );
		if ( $clean ) {
			$out[ $slot ] = $clean;
		}
	}

	return $out;
}

/**
 * Saved one-click combos for this person. Kept off get_status() so locked shapes stay exact.
 *
 * @param int $user_id User ID.
 * @return array<int, array{name: string, status: string, minutes: int, until: string, dnd: bool, custom_emoji: string, custom_label: string}>
 */
function current_routines( int $user_id ): array {
	$stored = read_choice( $user_id );
	if ( empty( $stored['routines'] ) || ! is_array( $stored['routines'] ) ) {
		return array();
	}

	return sanitize_routines( $stored['routines'] );
}

/**
 * Emoji for a saved combo. Not stored; derived from the catalogue or custom fields.
 *
 * @param array{status: string, custom_emoji: string} $row Routine.
 */
function routine_emoji( array $row ): string {
	if ( 'custom' === $row['status'] && '' !== $row['custom_emoji'] ) {
		return $row['custom_emoji'];
	}

	$catalogue = all_statuses();
	return isset( $catalogue[ $row['status'] ] ) ? $catalogue[ $row['status'] ]['emoji'] : '';
}

/**
 * Routines plus derived emoji for REST, heartbeat, and the hub.
 *
 * @param int $user_id User ID.
 * @return array<int, array<string, mixed>>
 */
function routines_payload( int $user_id ): array {
	$out = array();
	foreach ( current_routines( $user_id ) as $slot => $row ) {
		$row['emoji'] = routine_emoji( $row );
		$out[ $slot ] = $row;
	}
	return $out;
}

/**
 * Capture the live status, duration, and DND into a numbered slot.
 *
 * @param int    $user_id User ID.
 * @param int    $slot    0 .. ROUTINE_MAX-1.
 * @param string $name    Optional label.
 * @return true|\WP_Error
 */
function save_routine( int $user_id, int $slot, string $name = '' ) {
	$slot = parse_routine_slot( $slot );
	if ( $slot < 0 ) {
		return new \WP_Error(
			'team_status_bad_routine',
			__( 'Unknown routine.', 'team-status' ),
			array( 'status' => 400 )
		);
	}

	$live   = get_status( $user_id );
	$mapped = minutes_select_value( (int) $live['expires'] );
	$until  = '';
	$mins   = 0;
	if ( 'today' === $mapped || 'week' === $mapped ) {
		$until = $mapped;
	} elseif ( 'custom' === $mapped ) {
		$mins = minutes_remaining( (int) $live['expires'] );
	} else {
		$mins = (int) $mapped;
	}

	$row = array(
		'name'         => $name,
		'status'       => $live['key'],
		'minutes'      => $mins,
		'until'        => $until,
		'dnd'          => is_dnd( $user_id ),
		'custom_emoji' => '',
		'custom_label' => '',
	);
	if ( 'custom' === $live['key'] ) {
		$row['custom_emoji'] = $live['emoji'];
		$row['custom_label'] = $live['label'];
	}
	if ( '' === clip_text( $name, 24 ) ) {
		$row['name'] = $live['label'];
	}

	$clean = sanitize_routine_row( $row );
	if ( ! $clean ) {
		return new \WP_Error(
			'team_status_bad_routine',
			__( 'Unknown routine.', 'team-status' ),
			array( 'status' => 400 )
		);
	}

	$stored = read_choice( $user_id );
	if ( array() === $stored ) {
		$stored = array(
			'key'     => 'around',
			'note'    => '',
			'expires' => 0,
		);
	}
	$listed             = current_routines( $user_id );
	$listed[ $slot ]    = $clean;
	$stored['routines'] = sanitize_routines( $listed );
	update_user_meta( $user_id, META_CHOICE, $stored );
	return true;
}

/**
 * Apply a saved combo. Order matches scenes: status first, then DND.
 *
 * @param int $user_id User ID.
 * @param int $slot    0 .. ROUTINE_MAX-1.
 * @return true|\WP_Error
 */
function apply_routine( int $user_id, int $slot ) {
	$slot   = parse_routine_slot( $slot );
	$listed = current_routines( $user_id );
	if ( $slot < 0 || ! isset( $listed[ $slot ] ) ) {
		return new \WP_Error(
			'team_status_bad_routine',
			__( 'Unknown routine.', 'team-status' ),
			array( 'status' => 400 )
		);
	}

	$row     = $listed[ $slot ];
	$minutes = (int) $row['minutes'];
	if ( 'today' === $row['until'] || 'week' === $row['until'] ) {
		$minutes = minutes_until_label( $row['until'] );
	}

	$saved = set_status(
		$user_id,
		(string) $row['status'],
		'',
		$minutes,
		(string) $row['custom_emoji'],
		(string) $row['custom_label']
	);
	if ( is_wp_error( $saved ) ) {
		return $saved;
	}

	set_dnd( $user_id, ! empty( $row['dnd'] ) );
	return true;
}

/**
 * Drop one saved combo without touching the live status.
 *
 * @param int $user_id User ID.
 * @param int $slot    0 .. ROUTINE_MAX-1.
 * @return true|\WP_Error
 */
function clear_routine( int $user_id, int $slot ) {
	$slot = parse_routine_slot( $slot );
	if ( $slot < 0 ) {
		return new \WP_Error(
			'team_status_bad_routine',
			__( 'Unknown routine.', 'team-status' ),
			array( 'status' => 400 )
		);
	}

	$stored = read_choice( $user_id );
	if ( array() === $stored ) {
		return true;
	}
	$listed = current_routines( $user_id );
	unset( $listed[ $slot ] );
	if ( array() === $listed ) {
		unset( $stored['routines'] );
	} else {
		$stored['routines'] = $listed;
	}
	update_user_meta( $user_id, META_CHOICE, $stored );
	return true;
}

/**
 * Remember which post this person is editing. 0 clears it. Same meta key as the status.
 *
 * @param int $user_id User ID.
 * @param int $post_id Post ID or 0.
 */
function set_screen( int $user_id, int $post_id ): void {
	$stored = read_choice( $user_id );
	if ( array() === $stored ) {
		$stored = array(
			'key'     => 'around',
			'note'    => '',
			'expires' => 0,
		);
	}

	$current = isset( $stored['screen'] ) ? absint( $stored['screen'] ) : 0;
	$post_id = $post_id > 0 ? $post_id : 0;
	if ( $current === $post_id ) {
		return;
	}

	if ( $post_id > 0 ) {
		$stored['screen'] = $post_id;
	} else {
		unset( $stored['screen'] );
	}

	update_user_meta( $user_id, META_CHOICE, $stored );
}

/**
 * @param string $tz IANA name.
 */
function valid_timezone( string $tz ): bool {
	static $known = null;
	if ( null === $known ) {
		$known = array_fill_keys( timezone_identifiers_list(), true );
	}
	return isset( $known[ $tz ] );
}

/**
 * Compact list for the hub. Site timezone is prepended when it is a real identifier.
 *
 * @return array<int, string>
 */
function timezone_choices(): array {
	$zones = array(
		'UTC',
		'America/New_York',
		'America/Chicago',
		'America/Denver',
		'America/Los_Angeles',
		'America/Sao_Paulo',
		'Europe/London',
		'Europe/Paris',
		'Europe/Berlin',
		'Europe/Istanbul',
		'Africa/Cairo',
		'Asia/Tehran',
		'Asia/Dubai',
		'Asia/Kolkata',
		'Asia/Singapore',
		'Asia/Tokyo',
		'Australia/Sydney',
		'Pacific/Auckland',
	);
	$site  = wp_timezone_string();
	if ( $site && valid_timezone( $site ) && ! in_array( $site, $zones, true ) ) {
		array_unshift( $zones, $site );
	}
	return $zones;
}

/**
 * Short weekday names, Sunday first so keys match PHP date('w').
 *
 * @return array<int, string>
 */
function weekday_labels(): array {
	$tz   = wp_timezone();
	$base = new \DateTimeImmutable( '2023-01-01 12:00:00', $tz );
	$out  = array();
	for ( $w = 0; $w <= 6; $w++ ) {
		$stamp     = $base->modify( '+' . $w . ' days' )->getTimestamp();
		$out[ $w ] = wp_date( 'D', $stamp );
	}
	return $out;
}

/**
 * HH:MM to minutes from midnight, or -1 if invalid.
 *
 * @param string $value Raw time.
 */
function parse_hhmm( string $value ): int {
	if ( ! preg_match( '/^([01]?\d|2[0-3]):([0-5]\d)(?::[0-5]\d)?$/', $value, $match ) ) {
		return -1;
	}
	return ( (int) $match[1] * 60 ) + (int) $match[2];
}

/**
 * Empty string uses the site timezone.
 *
 * @param int $user_id User ID.
 */
function person_timezone_name( int $user_id ): string {
	$stored = read_choice( $user_id );
	$tz     = isset( $stored['tz'] ) ? sanitize_text_field( (string) $stored['tz'] ) : '';
	if ( $tz && valid_timezone( $tz ) ) {
		return $tz;
	}
	$site = wp_timezone_string();
	if ( $site && valid_timezone( $site ) ) {
		return $site;
	}
	return wp_timezone()->getName();
}

/**
 * @param int $user_id User ID.
 */
function person_timezone( int $user_id ): \DateTimeZone {
	try {
		return new \DateTimeZone( person_timezone_name( $user_id ) );
	} catch ( \Exception $e ) {
		return wp_timezone();
	}
}

/**
 * Current local time as HH:MM in that person's timezone.
 *
 * @param int $user_id User ID.
 */
function person_clock( int $user_id ): string {
	$now = new \DateTimeImmutable( 'now', person_timezone( $user_id ) );
	return $now->format( 'H:i' );
}

/**
 * Working window for one weekday. Missing keys inherit work_from/work_to.
 *
 * @param int $user_id  User ID.
 * @param int $weekday  0–6 Sunday–Saturday, or -1 for the person's local today.
 * @return array{from: string, to: string, from_mins: int, to_mins: int, off_all_day: bool, has: bool}
 */
function person_hours_window( int $user_id, int $weekday = -1 ): array {
	$empty  = array(
		'from'        => '',
		'to'          => '',
		'from_mins'   => -1,
		'to_mins'     => -1,
		'off_all_day' => false,
		'has'         => false,
	);
	$stored = read_choice( $user_id );
	if ( $weekday < 0 || $weekday > 6 ) {
		$now     = new \DateTimeImmutable( 'now', person_timezone( $user_id ) );
		$weekday = (int) $now->format( 'w' );
	}
	$key = (string) $weekday;
	if ( isset( $stored['work_days'] ) && is_array( $stored['work_days'] ) && array_key_exists( $key, $stored['work_days'] ) ) {
		$val = $stored['work_days'][ $key ];
		if ( false === $val || 'off' === $val ) {
			$empty['off_all_day'] = true;
			return $empty;
		}
		if ( is_array( $val ) ) {
			$from_s = isset( $val['from'] ) ? (string) $val['from'] : '';
			$to_s   = isset( $val['to'] ) ? (string) $val['to'] : '';
			$from   = parse_hhmm( $from_s );
			$to     = parse_hhmm( $to_s );
			if ( $from >= 0 && $to >= 0 ) {
				return array(
					'from'        => $from_s,
					'to'          => $to_s,
					'from_mins'   => $from,
					'to_mins'     => $to,
					'off_all_day' => false,
					'has'         => true,
				);
			}
		}
	}

	$from_s = isset( $stored['work_from'] ) ? (string) $stored['work_from'] : '';
	$to_s   = isset( $stored['work_to'] ) ? (string) $stored['work_to'] : '';
	$from   = parse_hhmm( $from_s );
	$to     = parse_hhmm( $to_s );
	if ( $from < 0 || $to < 0 ) {
		return $empty;
	}

	return array(
		'from'        => $from_s,
		'to'          => $to_s,
		'from_mins'   => $from,
		'to_mins'     => $to,
		'off_all_day' => false,
		'has'         => true,
	);
}

/**
 * Resolved from/to for every weekday, including inherited default hours.
 *
 * @param int $user_id User ID.
 * @return array<string, array{from: string, to: string, off: bool}>
 */
function person_week_days_payload( int $user_id ): array {
	$out = array();
	for ( $w = 0; $w <= 6; $w++ ) {
		$win                = person_hours_window( $user_id, $w );
		$out[ (string) $w ] = array(
			'from' => $win['has'] ? $win['from'] : '',
			'to'   => $win['has'] ? $win['to'] : '',
			'off'  => $win['off_all_day'],
		);
	}
	return $out;
}

/**
 * True when working hours are set and the local clock is outside them.
 *
 * @param int $user_id User ID.
 */
function person_off_hours( int $user_id ): bool {
	$win = person_hours_window( $user_id );
	if ( $win['off_all_day'] ) {
		return true;
	}
	if ( ! $win['has'] || $win['from_mins'] === $win['to_mins'] ) {
		return false;
	}

	$now  = new \DateTimeImmutable( 'now', person_timezone( $user_id ) );
	$mins = ( (int) $now->format( 'G' ) * 60 ) + (int) $now->format( 'i' );
	if ( $win['from_mins'] < $win['to_mins'] ) {
		return $mins < $win['from_mins'] || $mins >= $win['to_mins'];
	}
	return $mins < $win['from_mins'] && $mins >= $win['to_mins'];
}

/**
 * When this person is next interruptible. Derived from OOO, duration, and daytime hours.
 *
 * @param int $user_id User ID.
 * @return array{kind: string, at: int, label: string}
 */
function person_back( int $user_id ): array {
	$empty = array(
		'kind'  => '',
		'at'    => 0,
		'label' => '',
	);

	if ( is_ooo( $user_id ) ) {
		$ooo = current_ooo( $user_id );
		$to  = \DateTimeImmutable::createFromFormat( 'Y-m-d', (string) $ooo['to'], wp_timezone() );
		if ( ! $to ) {
			return $empty;
		}
		$next = $to->modify( '+1 day' )->setTime( 0, 0, 0 );
		$day  = $next->format( 'Y-m-d' );
		return array(
			'kind'  => 'day',
			'at'    => $next->getTimestamp(),
			'label' => sprintf(
				/* translators: %s: calendar day Y-m-d */
				__( 'Back on %s', 'team-status' ),
				$day
			),
		);
	}

	$expires = (int) get_status( $user_id )['expires'];
	if ( $expires > time() ) {
		$clock = ( new \DateTimeImmutable( '@' . $expires ) )->setTimezone( person_timezone( $user_id ) )->format( 'H:i' );
		return array(
			'kind'  => 'time',
			'at'    => $expires,
			'label' => sprintf(
				/* translators: %s: local time HH:MM */
				__( 'Back at %s', 'team-status' ),
				$clock
			),
		);
	}

	if ( ! person_off_hours( $user_id ) ) {
		return $empty;
	}

	$now  = new \DateTimeImmutable( 'now', person_timezone( $user_id ) );
	$mins = ( (int) $now->format( 'G' ) * 60 ) + (int) $now->format( 'i' );
	for ( $i = 0; $i < 8; $i++ ) {
		$day = $now->modify( '+' . $i . ' days' );
		$win = person_hours_window( $user_id, (int) $day->format( 'w' ) );
		if ( $win['off_all_day'] || ! $win['has'] || $win['from_mins'] >= $win['to_mins'] ) {
			continue;
		}
		$hour   = (int) floor( $win['from_mins'] / 60 );
		$minute = $win['from_mins'] % 60;
		$target = $day->setTime( $hour, $minute, 0 );
		if ( 0 === $i && $mins >= $win['from_mins'] ) {
			continue;
		}
		if ( $target->getTimestamp() <= time() ) {
			continue;
		}
		$clock = $target->format( 'H:i' );
		return array(
			'kind'  => 'time',
			'at'    => $target->getTimestamp(),
			'label' => sprintf(
				/* translators: %s: local time HH:MM */
				__( 'Back at %s', 'team-status' ),
				$clock
			),
		);
	}

	return $empty;
}

/**
 * Optional timezone and working hours. Same meta key as the status.
 *
 * @param int    $user_id User ID.
 * @param string $tz      IANA name or empty for the site default.
 * @param string $from    HH:MM or empty.
 * @param string $to      HH:MM or empty.
 */
function set_hours( int $user_id, string $tz, string $from, string $to ): void {
	$stored = read_choice( $user_id );
	if ( array() === $stored ) {
		$stored = array(
			'key'     => 'around',
			'note'    => '',
			'expires' => 0,
		);
	}

	$tz = sanitize_text_field( $tz );
	if ( $tz && valid_timezone( $tz ) ) {
		$stored['tz'] = $tz;
	} else {
		unset( $stored['tz'] );
	}

	$from_mins = parse_hhmm( $from );
	$to_mins   = parse_hhmm( $to );
	if ( $from_mins >= 0 && $to_mins >= 0 ) {
		$stored['work_from'] = sprintf( '%02d:%02d', intdiv( $from_mins, 60 ), $from_mins % 60 );
		$stored['work_to']   = sprintf( '%02d:%02d', intdiv( $to_mins, 60 ), $to_mins % 60 );
	} else {
		unset( $stored['work_from'], $stored['work_to'] );
	}

	update_user_meta( $user_id, META_CHOICE, $stored );
}

/**
 * Drop invalid weekday keys. false/'off' means a day off; missing keys inherit the default window.
 *
 * @param mixed $raw Raw map.
 * @return array<string, array{from: string, to: string}|false>
 */
function sanitize_week_days( $raw ): array {
	if ( ! is_array( $raw ) ) {
		return array();
	}

	$out = array();
	for ( $w = 0; $w <= 6; $w++ ) {
		$key = (string) $w;
		if ( ! array_key_exists( $key, $raw ) && ! array_key_exists( $w, $raw ) ) {
			continue;
		}
		$val = array_key_exists( $key, $raw ) ? $raw[ $key ] : $raw[ $w ];
		if ( false === $val || 0 === $val || '0' === $val || 'false' === $val || 'off' === $val ) {
			$out[ $key ] = false;
			continue;
		}
		if ( ! is_array( $val ) ) {
			continue;
		}
		$from = isset( $val['from'] ) ? parse_hhmm( (string) $val['from'] ) : -1;
		$to   = isset( $val['to'] ) ? parse_hhmm( (string) $val['to'] ) : -1;
		if ( $from < 0 || $to < 0 ) {
			continue;
		}
		$out[ $key ] = array(
			'from' => sprintf( '%02d:%02d', intdiv( $from, 60 ), $from % 60 ),
			'to'   => sprintf( '%02d:%02d', intdiv( $to, 60 ), $to % 60 ),
		);
	}

	return $out;
}

/**
 * Stored weekday overrides only, not the inherited default window.
 *
 * @param int $user_id User ID.
 * @return array<string, array{from: string, to: string}|false>
 */
function current_week_days( int $user_id ): array {
	$stored = read_choice( $user_id );
	if ( empty( $stored['work_days'] ) || ! is_array( $stored['work_days'] ) ) {
		return array();
	}

	return sanitize_week_days( $stored['work_days'] );
}

/**
 * Optional per-weekday hours. Same meta key as the status.
 *
 * @param int   $user_id User ID.
 * @param array $days    Map of 0–6 to a window or off.
 */
function set_week_days( int $user_id, array $days ): void {
	$stored = read_choice( $user_id );
	if ( array() === $stored ) {
		$stored = array(
			'key'     => 'around',
			'note'    => '',
			'expires' => 0,
		);
	}

	$clean = sanitize_week_days( $days );
	if ( array() === $clean ) {
		unset( $stored['work_days'] );
	} else {
		$stored['work_days'] = $clean;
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

/**
 * Allowed reactions. Keys travel over REST; emoji is display only.
 *
 * @return array<string, string>
 */
function cheer_catalogue(): array {
	return array(
		'thumb' => '👍',
		'party' => '🎉',
		'eyes'  => '👀',
		'heart' => '❤',
		'raise' => '🙌',
	);
}

/**
 * Outgoing reactions this person still has, keyed by target user id.
 *
 * @param int $user_id User ID.
 * @return array<string, array{key: string, at: int}>
 */
function outgoing_cheers( int $user_id ): array {
	$stored    = read_choice( $user_id );
	$catalogue = cheer_catalogue();
	if ( empty( $stored['cheers'] ) || ! is_array( $stored['cheers'] ) ) {
		return array();
	}

	$out = array();
	$cut = time() - CHEER_TTL;
	foreach ( $stored['cheers'] as $target => $row ) {
		$tid = absint( $target );
		if ( $tid <= 0 || ! is_array( $row ) ) {
			continue;
		}
		$key = isset( $row['key'] ) ? sanitize_key( (string) $row['key'] ) : '';
		$at  = isset( $row['at'] ) ? absint( $row['at'] ) : 0;
		if ( '' === $key || ! isset( $catalogue[ $key ] ) || $at < $cut ) {
			continue;
		}
		$out[ (string) $tid ] = array(
			'key' => $key,
			'at'  => $at,
		);
	}

	return $out;
}

/**
 * Save or toggle a reaction from one teammate onto another. Lives inside META_CHOICE.
 *
 * @param int    $from From user ID.
 * @param int    $to   Target user ID.
 * @param string $key  Catalogue key, or empty to clear.
 * @return true|\WP_Error
 */
function set_cheer( int $from, int $to, string $key ) {
	if ( $from <= 0 || $from === $to ) {
		return new \WP_Error(
			'team_status_bad_cheer',
			__( 'You cannot react to that person.', 'team-status' ),
			array( 'status' => 400 )
		);
	}

	$target = get_userdata( $to );
	if ( ! $target || ! user_can( $target, 'edit_posts' ) ) {
		return new \WP_Error(
			'team_status_bad_cheer',
			__( 'You cannot react to that person.', 'team-status' ),
			array( 'status' => 400 )
		);
	}

	$key       = sanitize_key( $key );
	$catalogue = cheer_catalogue();
	if ( '' !== $key && ! isset( $catalogue[ $key ] ) ) {
		return new \WP_Error(
			'team_status_bad_cheer',
			__( 'Unknown reaction.', 'team-status' ),
			array( 'status' => 400 )
		);
	}

	$stored = read_choice( $from );
	if ( array() === $stored ) {
		$stored = array(
			'key'     => 'around',
			'note'    => '',
			'expires' => 0,
		);
	}

	$cheers = outgoing_cheers( $from );
	$tid    = (string) $to;
	if ( '' === $key || ( isset( $cheers[ $tid ] ) && $cheers[ $tid ]['key'] === $key ) ) {
		unset( $cheers[ $tid ] );
	} else {
		$cheers[ $tid ] = array(
			'key' => $key,
			'at'  => time(),
		);
	}

	if ( $cheers ) {
		$stored['cheers'] = $cheers;
	} else {
		unset( $stored['cheers'] );
	}

	update_user_meta( $from, META_CHOICE, $stored );
	return true;
}

/**
 * Hub appearance. Default dark so the existing glass panel stays put until chosen.
 *
 * @param int $user_id User ID.
 * @return string `light` or `dark`.
 */
function current_theme( int $user_id ): string {
	$stored = read_choice( $user_id );
	$key    = isset( $stored['theme'] ) ? sanitize_key( (string) $stored['theme'] ) : '';
	return 'light' === $key ? 'light' : 'dark';
}

/**
 * Persist hub light or dark inside META_CHOICE.
 *
 * @param int    $user_id User ID.
 * @param string $key     `light` or `dark`.
 * @return true|\WP_Error
 */
function set_theme( int $user_id, string $key ) {
	$key = sanitize_key( $key );
	if ( 'light' !== $key && 'dark' !== $key ) {
		return new \WP_Error(
			'team_status_bad_theme',
			__( 'Unknown appearance.', 'team-status' ),
			array( 'status' => 400 )
		);
	}

	$stored = read_choice( $user_id );
	if ( array() === $stored ) {
		$stored = array(
			'key'     => 'around',
			'note'    => '',
			'expires' => 0,
		);
	}

	$stored['theme'] = $key;
	update_user_meta( $user_id, META_CHOICE, $stored );
	return true;
}

/**
 * Where someone is working. Kept out of statuses() so locked tests still see six keys.
 *
 * @return array<string, array{emoji: string, label: string}>
 */
function places(): array {
	return array(
		'office' => array(
			'emoji' => '🏢',
			'label' => __( 'Office', 'team-status' ),
		),
		'home'   => array(
			'emoji' => '🏠',
			'label' => __( 'Home', 'team-status' ),
		),
		'remote' => array(
			'emoji' => '📡',
			'label' => __( 'Remote', 'team-status' ),
		),
		'travel' => array(
			'emoji' => '✈️',
			'label' => __( 'Traveling', 'team-status' ),
		),
	);
}

/**
 * @param int $user_id User ID.
 */
function current_place( int $user_id ): string {
	$stored = read_choice( $user_id );
	$key    = isset( $stored['place'] ) ? sanitize_key( (string) $stored['place'] ) : '';
	$places = places();
	return isset( $places[ $key ] ) ? $key : '';
}

/**
 * Badge text for cards and the Users column. Empty when unset.
 *
 * @param int $user_id User ID.
 */
function place_text( int $user_id ): string {
	$key    = current_place( $user_id );
	$places = places();
	if ( '' === $key || ! isset( $places[ $key ] ) ) {
		return '';
	}

	return trim( $places[ $key ]['emoji'] . ' ' . $places[ $key ]['label'] );
}

/**
 * Persist working-from inside META_CHOICE. Empty clears it.
 *
 * @param int    $user_id User ID.
 * @param string $key     Catalogue key, or empty.
 * @return true|\WP_Error
 */
function set_place( int $user_id, string $key ) {
	$key    = sanitize_key( $key );
	$places = places();
	if ( '' !== $key && ! isset( $places[ $key ] ) ) {
		return new \WP_Error(
			'team_status_bad_place',
			__( 'Unknown place.', 'team-status' ),
			array( 'status' => 400 )
		);
	}

	$stored = read_choice( $user_id );
	if ( array() === $stored ) {
		$stored = array(
			'key'     => 'around',
			'note'    => '',
			'expires' => 0,
		);
	}

	if ( '' === $key ) {
		unset( $stored['place'] );
	} else {
		$stored['place'] = $key;
	}
	update_user_meta( $user_id, META_CHOICE, $stored );
	return true;
}

/**
 * Calendar day in the site timezone, or null when the string is not Y-m-d.
 *
 * @param string $value Raw date.
 * @return \DateTimeImmutable|null
 */
function parse_day( string $value ) {
	$value = sanitize_text_field( $value );
	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ) {
		return null;
	}

	$day = \DateTimeImmutable::createFromFormat( 'Y-m-d', $value, wp_timezone() );
	if ( ! $day instanceof \DateTimeImmutable ) {
		return null;
	}
	if ( $day->format( 'Y-m-d' ) !== $value ) {
		return null;
	}

	return $day->setTime( 0, 0, 0 );
}

/**
 * Out-of-office range stored on the choice row. Empty when none is set.
 *
 * @param int $user_id User ID.
 * @return array<string, string>
 */
function current_ooo( int $user_id ): array {
	$stored = read_choice( $user_id );
	if ( empty( $stored['ooo'] ) || ! is_array( $stored['ooo'] ) ) {
		return array();
	}

	$from = isset( $stored['ooo']['from'] ) ? parse_day( (string) $stored['ooo']['from'] ) : null;
	$to   = isset( $stored['ooo']['to'] ) ? parse_day( (string) $stored['ooo']['to'] ) : null;
	if ( ! $from || ! $to ) {
		return array();
	}

	$out   = array(
		'from' => $from->format( 'Y-m-d' ),
		'to'   => $to->format( 'Y-m-d' ),
		'note' => isset( $stored['ooo']['note'] ) ? clip_text( (string) $stored['ooo']['note'], 60 ) : '',
	);
	$cover = isset( $stored['ooo']['cover'] ) ? absint( $stored['ooo']['cover'] ) : 0;
	if ( $cover > 0 ) {
		$out['cover'] = (string) $cover;
		$hand         = isset( $stored['ooo']['handover'] ) ? clip_text( (string) $stored['ooo']['handover'], HANDOVER_MAX ) : '';
		if ( '' !== $hand ) {
			$out['handover'] = $hand;
		}
	}
	return $out;
}

/**
 * Display name for a teammate. Falls back to the user record if they dropped off team().
 *
 * @param int $user_id User ID.
 */
function teammate_name( int $user_id ): string {
	foreach ( team() as $person ) {
		if ( $user_id === (int) $person['id'] ) {
			return (string) $person['name'];
		}
	}
	$user = get_userdata( $user_id );
	return $user ? (string) $user->display_name : '';
}

/**
 * Cover must be another teammate with edit_posts, or nobody.
 *
 * @param int $owner_id Person going out of office.
 * @param int $cover_id Proposed cover.
 * @return int|\WP_Error
 */
function parse_ooo_cover( int $owner_id, int $cover_id ) {
	if ( $cover_id <= 0 ) {
		return 0;
	}
	if ( $cover_id === $owner_id ) {
		return new \WP_Error(
			'team_status_bad_ooo',
			__( 'You cannot cover for yourself.', 'team-status' ),
			array( 'status' => 400 )
		);
	}
	foreach ( team() as $person ) {
		if ( $cover_id === (int) $person['id'] ) {
			return $cover_id;
		}
	}
	return new \WP_Error(
		'team_status_bad_ooo',
		__( 'Choose someone on the team to cover.', 'team-status' ),
		array( 'status' => 400 )
	);
}

/**
 * Line shown on a card or Users pill: Covered by X, or Covering Y.
 *
 * @param int $user_id User ID.
 */
function cover_label_for( int $user_id ): string {
	$ooo   = current_ooo( $user_id );
	$cover = isset( $ooo['cover'] ) ? absint( $ooo['cover'] ) : 0;
	if ( $cover > 0 && is_ooo( $user_id ) ) {
		return sprintf(
			/* translators: %s: teammate name */
			__( 'Covered by %s', 'team-status' ),
			teammate_name( $cover )
		);
	}
	foreach ( team_ooo() as $oid => $row ) {
		if ( absint( isset( $row['cover'] ) ? $row['cover'] : 0 ) !== $user_id ) {
			continue;
		}
		return sprintf(
			/* translators: %s: teammate name */
			__( 'Covering %s', 'team-status' ),
			teammate_name( (int) $oid )
		);
	}
	return '';
}

/**
 * People this teammate is covering, with any handover note.
 *
 * @param int $user_id Covering user.
 * @return array<int, array{id: string, name: string, note: string}>
 */
function covering_for( int $user_id ): array {
	$rows = array();
	foreach ( team_ooo() as $oid => $row ) {
		if ( absint( isset( $row['cover'] ) ? $row['cover'] : 0 ) !== $user_id ) {
			continue;
		}
		$rows[] = array(
			'id'   => (string) $oid,
			'name' => isset( $row['name'] ) ? (string) $row['name'] : teammate_name( (int) $oid ),
			'note' => isset( $row['handover'] ) ? (string) $row['handover'] : '',
		);
	}
	return $rows;
}

/**
 * Handover line on a card or Users pill: own note, or notes from people you cover.
 *
 * @param int $user_id User ID.
 */
function handover_label_for( int $user_id ): string {
	$ooo = current_ooo( $user_id );
	if ( is_ooo( $user_id ) && ! empty( $ooo['handover'] ) ) {
		return (string) $ooo['handover'];
	}
	$parts = array();
	foreach ( covering_for( $user_id ) as $row ) {
		if ( '' === $row['note'] ) {
			continue;
		}
		$parts[] = sprintf(
			/* translators: 1: teammate name, 2: handover note */
			__( '%1$s: %2$s', 'team-status' ),
			$row['name'],
			$row['note']
		);
	}
	return implode( ' · ', $parts );
}

/**
 * Today falls inside the stored out-of-office range.
 *
 * @param int $user_id User ID.
 */
function is_ooo( int $user_id ): bool {
	$ooo = current_ooo( $user_id );
	if ( array() === $ooo ) {
		return false;
	}

	$today = ( new \DateTimeImmutable( 'today', wp_timezone() ) )->format( 'Y-m-d' );
	return $ooo['from'] <= $today && $today <= $ooo['to'];
}

/**
 * Persist an inclusive date range inside META_CHOICE.
 *
 * @param int    $user_id   User ID.
 * @param string $from      Y-m-d start.
 * @param string $to        Y-m-d end.
 * @param string $note      Optional public note.
 * @param int    $cover_id  Optional teammate covering while they are out.
 * @param string $handover  Optional note for the covering teammate.
 * @return true|\WP_Error
 */
function set_ooo( int $user_id, string $from, string $to, string $note = '', int $cover_id = 0, string $handover = '' ) {
	$start = parse_day( $from );
	$end   = parse_day( $to );
	if ( ! $start || ! $end ) {
		return new \WP_Error(
			'team_status_bad_ooo',
			__( 'Choose a valid date range.', 'team-status' ),
			array( 'status' => 400 )
		);
	}
	if ( $end->getTimestamp() < $start->getTimestamp() ) {
		return new \WP_Error(
			'team_status_bad_ooo',
			__( 'The last day cannot be before the first day.', 'team-status' ),
			array( 'status' => 400 )
		);
	}
	if ( $start->diff( $end )->days > 366 ) {
		return new \WP_Error(
			'team_status_bad_ooo',
			__( 'Out of office cannot span more than a year.', 'team-status' ),
			array( 'status' => 400 )
		);
	}

	$stored = read_choice( $user_id );
	if ( array() === $stored ) {
		$stored = array(
			'key'     => 'around',
			'note'    => '',
			'expires' => 0,
		);
	}

	$cover = parse_ooo_cover( $user_id, $cover_id );
	if ( is_wp_error( $cover ) ) {
		return $cover;
	}

	$stored['ooo'] = array(
		'from' => $start->format( 'Y-m-d' ),
		'to'   => $end->format( 'Y-m-d' ),
		'note' => clip_text( $note, 60 ),
	);
	if ( $cover > 0 ) {
		$stored['ooo']['cover'] = $cover;
		$hand                   = clip_text( $handover, HANDOVER_MAX );
		if ( '' !== $hand ) {
			$stored['ooo']['handover'] = $hand;
		}
	}
	update_user_meta( $user_id, META_CHOICE, $stored );
	return true;
}

/**
 * @param int $user_id User ID.
 */
function clear_ooo( int $user_id ): void {
	$stored = read_choice( $user_id );
	if ( empty( $stored['ooo'] ) ) {
		return;
	}
	unset( $stored['ooo'] );
	update_user_meta( $user_id, META_CHOICE, $stored );
}

/**
 * Drop ranges whose last day has already passed.
 *
 * @param int $user_id User ID.
 */
function apply_due_ooo( int $user_id ): bool {
	$ooo = current_ooo( $user_id );
	if ( array() === $ooo ) {
		return false;
	}

	$today = ( new \DateTimeImmutable( 'today', wp_timezone() ) )->format( 'Y-m-d' );
	if ( $ooo['to'] >= $today ) {
		return false;
	}

	clear_ooo( $user_id );
	return true;
}

/**
 * Clear expired out-of-office rows for everyone the viewer can see.
 */
function apply_due_ooos(): void {
	foreach ( team() as $person ) {
		apply_due_ooo( (int) $person['id'] );
	}
}

/**
 * Active out-of-office rows. Sibling of team() so locked shapes stay exact.
 *
 * @return array<string, array<string, string>>
 */
function team_ooo(): array {
	$rows = array();
	foreach ( team() as $person ) {
		$id = (int) $person['id'];
		if ( ! is_ooo( $id ) ) {
			continue;
		}
		$ooo         = current_ooo( $id );
		$ooo['name'] = (string) $person['name'];
		$cover       = isset( $ooo['cover'] ) ? absint( $ooo['cover'] ) : 0;
		if ( $cover > 0 ) {
			$ooo['coverName'] = teammate_name( $cover );
		}
		$rows[ (string) $id ] = $ooo;
	}
	return $rows;
}

/**
 * Working-from map. Sibling of team() so locked row shapes stay exact.
 *
 * @return array<string, array{key: string, emoji: string, label: string}>
 */
function team_places(): array {
	$rows   = array();
	$places = places();
	foreach ( team() as $person ) {
		$id  = (int) $person['id'];
		$key = current_place( $id );
		if ( '' === $key || ! isset( $places[ $key ] ) ) {
			continue;
		}
		$rows[ (string) $id ] = array(
			'key'   => $key,
			'emoji' => $places[ $key ]['emoji'],
			'label' => $places[ $key ]['label'],
		);
	}
	return $rows;
}

/**
 * Squad catalogue. Kept off statuses() so locked buttons stay six.
 *
 * @return array<string, array{emoji: string, label: string}>
 */
function squads(): array {
	return array(
		'eng'     => array(
			'emoji' => '🛠️',
			'label' => __( 'Engineering', 'team-status' ),
		),
		'design'  => array(
			'emoji' => '🎨',
			'label' => __( 'Design', 'team-status' ),
		),
		'product' => array(
			'emoji' => '📦',
			'label' => __( 'Product', 'team-status' ),
		),
		'support' => array(
			'emoji' => '💬',
			'label' => __( 'Support', 'team-status' ),
		),
		'ops'     => array(
			'emoji' => '⚙️',
			'label' => __( 'Ops', 'team-status' ),
		),
	);
}

/**
 * @param int $user_id User ID.
 */
function current_squad( int $user_id ): string {
	$stored = read_choice( $user_id );
	$key    = isset( $stored['squad'] ) ? sanitize_key( (string) $stored['squad'] ) : '';
	$listed = squads();
	return isset( $listed[ $key ] ) ? $key : '';
}

/**
 * Badge text for cards and the Users column. Empty when unset.
 *
 * @param int $user_id User ID.
 */
function squad_text( int $user_id ): string {
	$key    = current_squad( $user_id );
	$listed = squads();
	if ( '' === $key || ! isset( $listed[ $key ] ) ) {
		return '';
	}

	return trim( $listed[ $key ]['emoji'] . ' ' . $listed[ $key ]['label'] );
}

/**
 * Persist squad inside META_CHOICE. Empty clears it.
 *
 * @param int    $user_id User ID.
 * @param string $key     Catalogue key, or empty.
 * @return true|\WP_Error
 */
function set_squad( int $user_id, string $key ) {
	$key    = sanitize_key( $key );
	$listed = squads();
	if ( '' !== $key && ! isset( $listed[ $key ] ) ) {
		return new \WP_Error(
			'team_status_bad_squad',
			__( 'Unknown squad.', 'team-status' ),
			array( 'status' => 400 )
		);
	}

	$stored = read_choice( $user_id );
	if ( array() === $stored ) {
		$stored = array(
			'key'     => 'around',
			'note'    => '',
			'expires' => 0,
		);
	}

	if ( '' === $key ) {
		unset( $stored['squad'] );
	} else {
		$stored['squad'] = $key;
	}
	update_user_meta( $user_id, META_CHOICE, $stored );
	return true;
}

/**
 * Squad map. Sibling of team() so locked row shapes stay exact.
 *
 * @return array<string, array{key: string, emoji: string, label: string}>
 */
function team_squads(): array {
	$rows   = array();
	$listed = squads();
	foreach ( team() as $person ) {
		$id  = (int) $person['id'];
		$key = current_squad( $id );
		if ( '' === $key || ! isset( $listed[ $key ] ) ) {
			continue;
		}
		$rows[ (string) $id ] = array(
			'key'   => $key,
			'emoji' => $listed[ $key ]['emoji'],
			'label' => $listed[ $key ]['label'],
		);
	}
	return $rows;
}

/**
 * Skill catalogue. Kept off statuses() so locked buttons stay six.
 *
 * @return array<string, array{emoji: string, label: string}>
 */
function skills(): array {
	return array(
		'php'    => array(
			'emoji' => '🐘',
			'label' => __( 'PHP', 'team-status' ),
		),
		'js'     => array(
			'emoji' => '✨',
			'label' => __( 'JS', 'team-status' ),
		),
		'design' => array(
			'emoji' => '🎨',
			'label' => __( 'Design', 'team-status' ),
		),
		'docs'   => array(
			'emoji' => '📝',
			'label' => __( 'Docs', 'team-status' ),
		),
		'infra'  => array(
			'emoji' => '🖥️',
			'label' => __( 'Infra', 'team-status' ),
		),
	);
}

/**
 * @param int $user_id User ID.
 * @return array<int, string>
 */
function current_skills( int $user_id ): array {
	$stored = read_choice( $user_id );
	$raw    = isset( $stored['skills'] ) && is_array( $stored['skills'] ) ? $stored['skills'] : array();
	$listed = skills();
	$want   = array();
	foreach ( $raw as $item ) {
		$key = sanitize_key( (string) $item );
		if ( isset( $listed[ $key ] ) ) {
			$want[ $key ] = $key;
		}
	}
	$out = array();
	foreach ( array_keys( $listed ) as $key ) {
		if ( isset( $want[ $key ] ) ) {
			$out[] = $key;
		}
	}
	return $out;
}

/**
 * Badge text for cards and the Users column. Empty when unset.
 *
 * @param int $user_id User ID.
 */
function skill_text( int $user_id ): string {
	$keys   = current_skills( $user_id );
	$listed = skills();
	$bits   = array();
	foreach ( $keys as $key ) {
		if ( ! isset( $listed[ $key ] ) ) {
			continue;
		}
		$bits[] = trim( $listed[ $key ]['emoji'] . ' ' . $listed[ $key ]['label'] );
	}
	return implode( ' · ', $bits );
}

/**
 * Persist skills inside META_CHOICE. Empty clears them.
 *
 * @param int   $user_id User ID.
 * @param mixed $keys    Catalogue keys.
 * @return true|\WP_Error
 */
function set_skills( int $user_id, $keys ) {
	if ( $keys instanceof \stdClass ) {
		$keys = (array) $keys;
	}
	if ( ! is_array( $keys ) ) {
		return new \WP_Error(
			'team_status_bad_skill',
			__( 'Unknown skill.', 'team-status' ),
			array( 'status' => 400 )
		);
	}

	$listed = skills();
	$want   = array();
	foreach ( $keys as $key ) {
		$key = sanitize_key( (string) $key );
		if ( '' === $key ) {
			continue;
		}
		if ( ! isset( $listed[ $key ] ) ) {
			return new \WP_Error(
				'team_status_bad_skill',
				__( 'Unknown skill.', 'team-status' ),
				array( 'status' => 400 )
			);
		}
		$want[ $key ] = $key;
	}

	$next = array();
	foreach ( array_keys( $listed ) as $key ) {
		if ( isset( $want[ $key ] ) ) {
			$next[] = $key;
		}
	}

	$stored = read_choice( $user_id );
	if ( array() === $stored ) {
		$stored = array(
			'key'     => 'around',
			'note'    => '',
			'expires' => 0,
		);
	}

	if ( array() === $next ) {
		unset( $stored['skills'] );
	} else {
		$stored['skills'] = $next;
	}
	update_user_meta( $user_id, META_CHOICE, $stored );
	return true;
}

/**
 * Skill map. Sibling of team() so locked row shapes stay exact.
 *
 * @return array<string, array{keys: array<int, string>, text: string}>
 */
function team_skills(): array {
	$rows = array();
	foreach ( team() as $person ) {
		$id   = (int) $person['id'];
		$keys = current_skills( $id );
		if ( array() === $keys ) {
			continue;
		}
		$rows[ (string) $id ] = array(
			'keys' => $keys,
			'text' => skill_text( $id ),
		);
	}
	return $rows;
}

/**
 * Clip blocker lines. Caps at BLOCK_MAX, drops blanks and duplicates.
 *
 * @param mixed $raw Raw list.
 * @return array<int, string>
 */
function sanitize_blocks( $raw ): array {
	if ( $raw instanceof \stdClass ) {
		$raw = (array) $raw;
	}
	if ( ! is_array( $raw ) ) {
		return array();
	}

	$out  = array();
	$seen = array();
	foreach ( $raw as $item ) {
		$line = clip_text( is_string( $item ) ? $item : '', 60 );
		if ( '' === $line ) {
			continue;
		}
		$fold = function_exists( 'mb_strtolower' ) ? mb_strtolower( $line ) : strtolower( $line );
		if ( isset( $seen[ $fold ] ) ) {
			continue;
		}
		$seen[ $fold ] = true;
		$out[]         = $line;
		if ( count( $out ) >= BLOCK_MAX ) {
			break;
		}
	}

	return $out;
}

/**
 * @param int $user_id User ID.
 * @return array<int, string>
 */
function current_blocks( int $user_id ): array {
	$stored = read_choice( $user_id );
	if ( empty( $stored['blocks'] ) || ! is_array( $stored['blocks'] ) ) {
		return array();
	}

	return sanitize_blocks( $stored['blocks'] );
}

/**
 * Joined blocker line for cards. Empty when unset.
 *
 * @param int $user_id User ID.
 */
function block_text( int $user_id ): string {
	return implode( ' · ', current_blocks( $user_id ) );
}

/**
 * Persist blockers inside META_CHOICE. Empty clears them.
 *
 * @param int   $user_id User ID.
 * @param mixed $lines   Plain-text lines.
 * @return true|\WP_Error
 */
function set_blocks( int $user_id, $lines ) {
	if ( null !== $lines && ! is_array( $lines ) && ! ( $lines instanceof \stdClass ) ) {
		return new \WP_Error(
			'team_status_bad_block',
			__( 'Unknown blockers.', 'team-status' ),
			array( 'status' => 400 )
		);
	}

	$next   = sanitize_blocks( $lines );
	$stored = read_choice( $user_id );
	if ( array() === $stored ) {
		$stored = array(
			'key'     => 'around',
			'note'    => '',
			'expires' => 0,
		);
	}

	if ( array() === $next ) {
		unset( $stored['blocks'] );
	} else {
		$stored['blocks'] = $next;
	}
	update_user_meta( $user_id, META_CHOICE, $stored );
	return true;
}

/**
 * Blocker map. Sibling of team() so locked row shapes stay exact.
 *
 * @return array<string, array{items: array<int, string>, text: string}>
 */
function team_blocks(): array {
	$rows = array();
	foreach ( team() as $person ) {
		$id    = (int) $person['id'];
		$items = current_blocks( $id );
		if ( array() === $items ) {
			continue;
		}
		$rows[ (string) $id ] = array(
			'items' => $items,
			'text'  => implode( ' · ', $items ),
		);
	}
	return $rows;
}

/**
 * Strip rows for people with a blocker.
 *
 * @return array<int, array{id: int, name: string, text: string}>
 */
function team_block_rows(): array {
	$out = array();
	foreach ( team() as $person ) {
		$id    = (int) $person['id'];
		$items = current_blocks( $id );
		if ( array() === $items ) {
			continue;
		}
		$out[] = array(
			'id'   => $id,
			'name' => (string) $person['name'],
			'text' => $items[0],
		);
	}
	return $out;
}

/**
 * Teammates grouped by working-from. Always four columns, even when a place is empty.
 *
 * @return array<int, array{key: string, emoji: string, label: string, count: int, people: array<int, array{id: int, name: string}>}>
 */
function team_where(): array {
	$out = array();
	foreach ( places() as $key => $meta ) {
		$out[ $key ] = array(
			'key'    => $key,
			'emoji'  => $meta['emoji'],
			'label'  => $meta['label'],
			'count'  => 0,
			'people' => array(),
		);
	}
	foreach ( team() as $person ) {
		$id  = (int) $person['id'];
		$key = current_place( $id );
		if ( '' === $key || ! isset( $out[ $key ] ) ) {
			continue;
		}
		$out[ $key ]['people'][] = array(
			'id'   => $id,
			'name' => (string) $person['name'],
		);
		++$out[ $key ]['count'];
	}

	return array_values( $out );
}

/**
 * Who this person is pairing with. 0 when unset or the other person left the team.
 *
 * @param int $user_id User ID.
 */
function current_pair( int $user_id ): int {
	$stored = read_choice( $user_id );
	$pair   = isset( $stored['pair'] ) ? absint( $stored['pair'] ) : 0;
	if ( $pair <= 0 || $user_id === $pair ) {
		return 0;
	}
	foreach ( team() as $person ) {
		if ( $pair === (int) $person['id'] ) {
			return $pair;
		}
	}
	return 0;
}

/**
 * Badge text for cards and the Users column. Empty when unset.
 *
 * @param int $user_id User ID.
 */
function pair_text( int $user_id ): string {
	$pair = current_pair( $user_id );
	if ( 0 === $pair ) {
		return '';
	}
	$name = teammate_name( $pair );
	if ( '' === $name ) {
		return '';
	}

	return sprintf(
		/* translators: %s: teammate name */
		__( 'With %s', 'team-status' ),
		$name
	);
}

/**
 * Pair must be another teammate with edit_posts, or nobody.
 *
 * @param int $owner_id Person choosing a pair.
 * @param int $target   Proposed teammate.
 * @return int|\WP_Error
 */
function parse_pair_target( int $owner_id, int $target ) {
	if ( $target <= 0 ) {
		return 0;
	}
	if ( $owner_id === $target ) {
		return new \WP_Error(
			'team_status_bad_pair',
			__( 'You cannot pair with yourself.', 'team-status' ),
			array( 'status' => 400 )
		);
	}
	foreach ( team() as $person ) {
		if ( $target === (int) $person['id'] ) {
			return $target;
		}
	}
	return new \WP_Error(
		'team_status_bad_pair',
		__( 'Choose someone on the team to pair with.', 'team-status' ),
		array( 'status' => 400 )
	);
}

/**
 * Persist who you are working with inside META_CHOICE. 0 clears it.
 *
 * @param int $user_id User ID.
 * @param int $target  Teammate ID, or 0.
 * @return true|\WP_Error
 */
function set_pair( int $user_id, int $target ) {
	$parsed = parse_pair_target( $user_id, $target );
	if ( is_wp_error( $parsed ) ) {
		return $parsed;
	}

	$stored = read_choice( $user_id );
	if ( array() === $stored ) {
		$stored = array(
			'key'     => 'around',
			'note'    => '',
			'expires' => 0,
		);
	}

	if ( 0 === $parsed ) {
		unset( $stored['pair'] );
	} else {
		$stored['pair'] = $parsed;
	}
	update_user_meta( $user_id, META_CHOICE, $stored );
	return true;
}

/**
 * Pairing map. Sibling of team() so locked row shapes stay exact.
 *
 * @return array<string, array{id: int, name: string}>
 */
function team_pairs(): array {
	$rows = array();
	foreach ( team() as $person ) {
		$id   = (int) $person['id'];
		$pair = current_pair( $id );
		if ( 0 === $pair ) {
			continue;
		}
		$name = teammate_name( $pair );
		if ( '' === $name ) {
			continue;
		}
		$rows[ (string) $id ] = array(
			'id'   => $pair,
			'name' => $name,
		);
	}
	return $rows;
}

/**
 * Pairing chips for the hub Team pane and Users → Team.
 *
 * @return array<int, array{id: int, name: string, with: string}>
 */
function team_pair_rows(): array {
	$rows   = array();
	$paired = team_pairs();
	foreach ( team() as $person ) {
		$id = (string) $person['id'];
		if ( ! isset( $paired[ $id ] ) ) {
			continue;
		}
		$rows[] = array(
			'id'   => (int) $person['id'],
			'name' => (string) $person['name'],
			'with' => $paired[ $id ]['name'],
		);
	}
	return $rows;
}

/**
 * Posts this person can claim as their editorial drive. Newest 20 they can edit.
 *
 * @return array<int, array{id: int, title: string}>
 */
function driveable_posts(): array {
	$listed = new \WP_Query(
		array(
			'post_type'              => 'post',
			'post_status'            => array( 'publish', 'draft', 'pending', 'future', 'private' ),
			'posts_per_page'         => 20,
			'orderby'                => 'modified',
			'order'                  => 'DESC',
			'perm'                   => 'editable',
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);
	$out    = array();
	$seen   = array();
	foreach ( $listed->posts as $entry ) {
		$entry_id          = (int) $entry->ID;
		$seen[ $entry_id ] = true;
		$out[]             = array(
			'id'    => $entry_id,
			'title' => drive_title_text( $entry ),
		);
	}

	$mine = current_drive( get_current_user_id() );
	if ( $mine > 0 && empty( $seen[ $mine ] ) ) {
		$entry = get_post( $mine );
		if ( $entry instanceof \WP_Post ) {
			array_unshift(
				$out,
				array(
					'id'    => $mine,
					'title' => drive_title_text( $entry ),
				)
			);
		}
	}

	return $out;
}

/**
 * @param \WP_Post $entry Post.
 */
function drive_title_text( \WP_Post $entry ): string {
	$title = wp_strip_all_tags( get_the_title( $entry ) );
	$title = html_entity_decode( $title, ENT_QUOTES, 'UTF-8' );
	if ( '' === $title ) {
		$title = __( '(no title)', 'team-status' );
	}
	return $title;
}

/**
 * Title teammates may see. Hidden drafts become a generic phrase so they are not leaked.
 *
 * @param int $user_id User ID.
 * @return array{title: string, id?: int}|array{}
 */
function drive_for_viewer( int $user_id ): array {
	$entry_id = current_drive( $user_id );
	if ( $entry_id <= 0 ) {
		return array();
	}

	$entry = get_post( $entry_id );
	if ( ! $entry instanceof \WP_Post ) {
		return array();
	}
	if ( in_array( $entry->post_status, array( 'trash', 'auto-draft' ), true ) ) {
		return array();
	}

	if ( ! current_user_can( 'read_post', $entry_id ) ) {
		return array(
			'title' => __( 'a post', 'team-status' ),
		);
	}

	return array(
		'id'    => $entry_id,
		'title' => drive_title_text( $entry ),
	);
}

/**
 * @param int $user_id User ID.
 */
function current_drive( int $user_id ): int {
	$stored = read_choice( $user_id );
	return isset( $stored['drive'] ) ? absint( $stored['drive'] ) : 0;
}

/**
 * @param int $user_id User ID.
 */
function drive_text( int $user_id ): string {
	$view = drive_for_viewer( $user_id );
	if ( array() === $view ) {
		return '';
	}

	return sprintf(
		/* translators: %s: post title */
		__( 'Driving %s', 'team-status' ),
		$view['title']
	);
}

/**
 * Claim or drop the post you are driving. 0 clears it.
 *
 * @param int $user_id  User ID.
 * @param int $entry_id Post ID, or 0.
 * @return true|\WP_Error
 */
function set_drive( int $user_id, int $entry_id ) {
	$parsed = parse_drive_entry( $user_id, $entry_id );
	if ( is_wp_error( $parsed ) ) {
		return $parsed;
	}

	$stored = read_choice( $user_id );
	if ( array() === $stored ) {
		$stored = array(
			'key'     => 'around',
			'note'    => '',
			'expires' => 0,
		);
	}

	if ( 0 === $parsed ) {
		unset( $stored['drive'] );
	} else {
		$stored['drive'] = $parsed;
	}
	update_user_meta( $user_id, META_CHOICE, $stored );
	return true;
}

/**
 * @param int $user_id  The person claiming the post.
 * @param int $entry_id Post ID, or 0 to clear.
 * @return int|\WP_Error
 */
function parse_drive_entry( int $user_id, int $entry_id ) {
	if ( $entry_id <= 0 ) {
		return 0;
	}

	$entry = get_post( $entry_id );
	if ( ! $entry instanceof \WP_Post || 'post' !== $entry->post_type ) {
		return new \WP_Error(
			'team_status_bad_drive',
			__( 'Choose a post you can edit.', 'team-status' ),
			array( 'status' => 400 )
		);
	}
	if ( in_array( $entry->post_status, array( 'trash', 'auto-draft' ), true ) ) {
		return new \WP_Error(
			'team_status_bad_drive',
			__( 'Choose a post you can edit.', 'team-status' ),
			array( 'status' => 400 )
		);
	}
	if ( ! user_can( $user_id, 'edit_post', $entry_id ) ) {
		return new \WP_Error(
			'team_status_bad_drive',
			__( 'Choose a post you can edit.', 'team-status' ),
			array( 'status' => 400 )
		);
	}

	return $entry_id;
}

/**
 * Who is driving which post. Sibling of team() so locked row shapes stay exact.
 *
 * @return array<string, array{title: string, id?: int}>
 */
function team_drives(): array {
	$rows = array();
	foreach ( team() as $person ) {
		$id   = (int) $person['id'];
		$view = drive_for_viewer( $id );
		if ( array() === $view ) {
			continue;
		}
		$rows[ (string) $id ] = $view;
	}
	return $rows;
}

/**
 * Strip rows for people driving a post.
 *
 * @return array<int, array{id: int, name: string, title: string}>
 */
function team_drive_rows(): array {
	$out = array();
	foreach ( team() as $person ) {
		$id    = (int) $person['id'];
		$title = drive_text( $id );
		if ( '' === $title ) {
			continue;
		}
		$out[] = array(
			'id'    => $id,
			'name'  => (string) $person['name'],
			'title' => $title,
		);
	}
	return $out;
}

/**
 * Incoming handoff waiting to be accepted.
 *
 * @param int $user_id User ID.
 * @return array{id: int, from: int, note: string}|array{}
 */
function current_inbox( int $user_id ): array {
	$stored = read_choice( $user_id );
	if ( empty( $stored['inbox'] ) || ! is_array( $stored['inbox'] ) ) {
		return array();
	}

	$entry_id = isset( $stored['inbox']['id'] ) ? absint( $stored['inbox']['id'] ) : 0;
	$from     = isset( $stored['inbox']['from'] ) ? absint( $stored['inbox']['from'] ) : 0;
	if ( $entry_id <= 0 || $from <= 0 ) {
		return array();
	}

	return array(
		'id'   => $entry_id,
		'from' => $from,
		'note' => clip_text( isset( $stored['inbox']['note'] ) ? (string) $stored['inbox']['note'] : '', DRIVE_NOTE_MAX ),
	);
}

/**
 * Inbox payload for the current viewer.
 *
 * @param int $user_id User ID.
 * @return array{id: int, title: string, from: int, fromName: string, note: string}|array{}
 */
function inbox_payload( int $user_id ): array {
	$row = current_inbox( $user_id );
	if ( array() === $row ) {
		return array();
	}

	$entry = get_post( $row['id'] );
	$title = __( 'a post', 'team-status' );
	if ( $entry instanceof \WP_Post && current_user_can( 'read_post', $row['id'] ) ) {
		$title = drive_title_text( $entry );
	}

	return array(
		'id'       => $row['id'],
		'title'    => $title,
		'from'     => $row['from'],
		'fromName' => teammate_name( $row['from'] ),
		'note'     => $row['note'],
	);
}

/**
 * Pass your current drive to a teammate. They still have to take it.
 *
 * @param int    $from_id Sender.
 * @param int    $to_id   Teammate.
 * @param string $note    Handoff note.
 * @return true|\WP_Error
 */
function send_handoff( int $from_id, int $to_id, string $note ) {
	$entry_id = current_drive( $from_id );
	if ( $entry_id <= 0 ) {
		return new \WP_Error(
			'team_status_bad_handoff',
			__( 'Claim a post before you hand it off.', 'team-status' ),
			array( 'status' => 400 )
		);
	}

	$parsed = parse_pair_target( $from_id, $to_id );
	if ( is_wp_error( $parsed ) || 0 === $parsed ) {
		return new \WP_Error(
			'team_status_bad_handoff',
			__( 'Choose someone on the team to hand off to.', 'team-status' ),
			array( 'status' => 400 )
		);
	}

	if ( ! user_can( $parsed, 'edit_post', $entry_id ) ) {
		return new \WP_Error(
			'team_status_bad_handoff',
			__( 'That teammate cannot edit this post.', 'team-status' ),
			array( 'status' => 400 )
		);
	}

	$note   = clip_text( $note, DRIVE_NOTE_MAX );
	$target = read_choice( $parsed );
	$source = read_choice( $from_id );
	if ( array() === $target ) {
		$target = array(
			'key'     => 'around',
			'note'    => '',
			'expires' => 0,
		);
	}
	if ( array() === $source ) {
		$source = array(
			'key'     => 'around',
			'note'    => '',
			'expires' => 0,
		);
	}

	$target['inbox'] = array(
		'id'   => $entry_id,
		'from' => $from_id,
		'note' => $note,
	);
	unset( $source['drive'] );
	update_user_meta( $parsed, META_CHOICE, $target );
	update_user_meta( $from_id, META_CHOICE, $source );
	return true;
}

/**
 * Accept the waiting handoff and start driving that post.
 *
 * @param int $user_id User ID.
 * @return true|\WP_Error
 */
function take_inbox( int $user_id ) {
	$row = current_inbox( $user_id );
	if ( array() === $row ) {
		return new \WP_Error(
			'team_status_bad_inbox',
			__( 'Nobody handed you a post.', 'team-status' ),
			array( 'status' => 400 )
		);
	}

	$saved = set_drive( $user_id, $row['id'] );
	if ( is_wp_error( $saved ) ) {
		return $saved;
	}

	$stored = read_choice( $user_id );
	unset( $stored['inbox'] );
	update_user_meta( $user_id, META_CHOICE, $stored );
	return true;
}

/**
 * Decline the waiting handoff without claiming the post.
 *
 * @param int $user_id User ID.
 */
function pass_inbox( int $user_id ): void {
	$stored = read_choice( $user_id );
	if ( array() === $stored ) {
		return;
	}
	unset( $stored['inbox'] );
	update_user_meta( $user_id, META_CHOICE, $stored );
}

/**
 * Working hours are set when both ends of the window exist.
 *
 * @param int $user_id User ID.
 */
function has_setup_hours( int $user_id ): bool {
	$stored = read_choice( $user_id );
	$from   = isset( $stored['work_from'] ) ? parse_hhmm( (string) $stored['work_from'] ) : -1;
	$to     = isset( $stored['work_to'] ) ? parse_hhmm( (string) $stored['work_to'] ) : -1;
	return $from >= 0 && $to >= 0;
}

/**
 * A first status save, note, or duration counts as started.
 *
 * @param int $user_id User ID.
 */
function has_setup_status( int $user_id ): bool {
	$stored = read_choice( $user_id );
	if ( array() === $stored ) {
		return false;
	}
	if ( ! empty( $stored['note'] ) ) {
		return true;
	}
	if ( ! empty( $stored['expires'] ) ) {
		return true;
	}
	$key = isset( $stored['key'] ) ? (string) $stored['key'] : 'around';
	if ( 'around' !== $key ) {
		return true;
	}
	return array() !== history_from_choice( $stored );
}

/**
 * Skip flag or every first-run step.
 *
 * @param int $user_id User ID.
 * @return array{hours: bool, status: bool, place: bool, done: bool}
 */
function setup_state( int $user_id ): array {
	$stored  = read_choice( $user_id );
	$hours   = has_setup_hours( $user_id );
	$status  = has_setup_status( $user_id );
	$place   = '' !== current_place( $user_id );
	$skipped = ! empty( $stored['setup'] );
	return array(
		'hours'  => $hours,
		'status' => $status,
		'place'  => $place,
		'done'   => $skipped || ( $hours && $status && $place ),
	);
}

/**
 * Mark first-run setup skipped, or clear the skip so the guide can run again.
 *
 * @param int  $user_id User ID.
 * @param bool $done    True skips the remaining steps.
 */
function set_setup( int $user_id, bool $done ): void {
	$stored = read_choice( $user_id );
	if ( array() === $stored ) {
		$stored = array(
			'key'     => 'around',
			'note'    => '',
			'expires' => 0,
		);
	}
	if ( $done ) {
		$stored['setup'] = true;
	} else {
		unset( $stored['setup'] );
	}
	update_user_meta( $user_id, META_CHOICE, $stored );
}

/**
 * Calendar day in the site timezone.
 */
function site_day(): string {
	return ( new \DateTimeImmutable( 'today', wp_timezone() ) )->format( 'Y-m-d' );
}

/**
 * Team-wide holiday dates as Y-m-d. Site option, not user meta.
 *
 * @return array<int, string>
 */
function holidays(): array {
	$raw = get_option( OPTION_HOLIDAYS, array() );
	if ( ! is_array( $raw ) ) {
		return array();
	}

	$out = array();
	foreach ( $raw as $day ) {
		$parsed = parse_day( is_string( $day ) ? $day : '' );
		if ( ! $parsed ) {
			continue;
		}
		$key         = $parsed->format( 'Y-m-d' );
		$out[ $key ] = $key;
	}
	ksort( $out );

	return array_values( $out );
}

/**
 * Whether that calendar day is a team holiday. Empty day means today.
 *
 * @param string $day Y-m-d or empty.
 */
function is_holiday( string $day = '' ): bool {
	if ( '' === $day ) {
		$day = site_day();
	}

	return in_array( $day, holidays(), true );
}

/**
 * Add a shared team holiday. Kept off _team_status_choice.
 *
 * @param string $day Y-m-d.
 * @return true|\WP_Error
 */
function add_holiday( string $day ) {
	$parsed = parse_day( $day );
	if ( ! $parsed ) {
		return new \WP_Error(
			'team_status_bad_holiday',
			__( 'Choose a valid date.', 'team-status' ),
			array( 'status' => 400 )
		);
	}

	$today = parse_day( site_day() );
	if ( ! $today ) {
		return new \WP_Error(
			'team_status_bad_holiday',
			__( 'Choose a valid date.', 'team-status' ),
			array( 'status' => 400 )
		);
	}

	$min = $today->modify( '-2 years' );
	$max = $today->modify( '+2 years' );
	if ( $parsed < $min || $parsed > $max ) {
		return new \WP_Error(
			'team_status_bad_holiday',
			__( 'Choose a date within two years.', 'team-status' ),
			array( 'status' => 400 )
		);
	}

	$key  = $parsed->format( 'Y-m-d' );
	$days = holidays();
	if ( in_array( $key, $days, true ) ) {
		return true;
	}
	if ( count( $days ) >= HOLIDAY_MAX ) {
		return new \WP_Error(
			'team_status_bad_holiday',
			__( 'Too many team holidays.', 'team-status' ),
			array( 'status' => 400 )
		);
	}

	$days[] = $key;
	sort( $days );
	update_option( OPTION_HOLIDAYS, $days, false );

	return true;
}

/**
 * Remove a shared team holiday.
 *
 * @param string $day Y-m-d.
 * @return true|\WP_Error
 */
function remove_holiday( string $day ) {
	$parsed = parse_day( $day );
	if ( ! $parsed ) {
		return new \WP_Error(
			'team_status_bad_holiday',
			__( 'Choose a valid date.', 'team-status' ),
			array( 'status' => 400 )
		);
	}

	$key  = $parsed->format( 'Y-m-d' );
	$days = holidays();
	$next = array();
	foreach ( $days as $item ) {
		if ( $key !== $item ) {
			$next[] = $item;
		}
	}
	update_option( OPTION_HOLIDAYS, $next, false );

	return true;
}

/**
 * Whether an on-call shift covers that calendar day.
 *
 * @param array{from?: string, to?: string} $shift Shift row.
 * @param string                            $day   Y-m-d.
 */
function duty_covers_day( array $shift, string $day ): bool {
	return isset( $shift['from'], $shift['to'] ) && $shift['from'] <= $day && $day <= $shift['to'];
}

/**
 * On-call shifts as a site option, not user meta.
 *
 * @return array<int, array{user: int, from: string, to: string, name: string}>
 */
function duty_shifts(): array {
	$raw = get_option( OPTION_DUTY, array() );
	if ( ! is_array( $raw ) ) {
		return array();
	}

	$out = array();
	foreach ( $raw as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$user = isset( $row['user'] ) ? absint( $row['user'] ) : 0;
		$from = isset( $row['from'] ) ? parse_day( (string) $row['from'] ) : null;
		$to   = isset( $row['to'] ) ? parse_day( (string) $row['to'] ) : null;
		if ( $user < 1 || ! $from || ! $to ) {
			continue;
		}
		$key         = $user . '|' . $from->format( 'Y-m-d' );
		$out[ $key ] = array(
			'user' => $user,
			'from' => $from->format( 'Y-m-d' ),
			'to'   => $to->format( 'Y-m-d' ),
			'name' => teammate_name( $user ),
		);
	}

	uasort(
		$out,
		static function ( array $a, array $b ): int {
			if ( $a['from'] === $b['from'] ) {
				return $a['user'] <=> $b['user'];
			}
			return $a['from'] <=> $b['from'];
		}
	);

	return array_values( $out );
}

/**
 * Whether that teammate is on call that calendar day. Empty day means today.
 *
 * @param int    $user_id User ID.
 * @param string $day     Y-m-d or empty.
 */
function is_on_duty( int $user_id, string $day = '' ): bool {
	if ( '' === $day ) {
		$day = site_day();
	}
	foreach ( duty_shifts() as $shift ) {
		if ( $user_id === (int) $shift['user'] && duty_covers_day( $shift, $day ) ) {
			return true;
		}
	}

	return false;
}

/**
 * On-call must be someone on the team.
 *
 * @param int $user_id Proposed teammate.
 * @return int|\WP_Error
 */
function parse_duty_user( int $user_id ) {
	if ( $user_id < 1 ) {
		return new \WP_Error(
			'team_status_bad_duty',
			__( 'Choose someone on the team.', 'team-status' ),
			array( 'status' => 400 )
		);
	}
	foreach ( team() as $person ) {
		if ( $user_id === (int) $person['id'] ) {
			return $user_id;
		}
	}

	return new \WP_Error(
		'team_status_bad_duty',
		__( 'Choose someone on the team.', 'team-status' ),
		array( 'status' => 400 )
	);
}

/**
 * Add or replace an on-call shift. Kept off _team_status_choice.
 *
 * @param int    $user_id User ID.
 * @param string $from    First day Y-m-d.
 * @param string $to      Last day Y-m-d.
 * @return true|\WP_Error
 */
function add_duty( int $user_id, string $from, string $to ) {
	$parsed = parse_duty_user( $user_id );
	if ( is_wp_error( $parsed ) ) {
		return $parsed;
	}

	$start = parse_day( $from );
	$end   = parse_day( $to );
	if ( ! $start || ! $end ) {
		return new \WP_Error(
			'team_status_bad_duty',
			__( 'Choose a valid date range.', 'team-status' ),
			array( 'status' => 400 )
		);
	}
	if ( $end->getTimestamp() < $start->getTimestamp() ) {
		return new \WP_Error(
			'team_status_bad_duty',
			__( 'The last day cannot be before the first day.', 'team-status' ),
			array( 'status' => 400 )
		);
	}
	if ( $start->diff( $end )->days > 366 ) {
		return new \WP_Error(
			'team_status_bad_duty',
			__( 'On-call cannot span more than a year.', 'team-status' ),
			array( 'status' => 400 )
		);
	}

	$today = parse_day( site_day() );
	if ( ! $today ) {
		return new \WP_Error(
			'team_status_bad_duty',
			__( 'Choose a valid date range.', 'team-status' ),
			array( 'status' => 400 )
		);
	}

	$min = $today->modify( '-2 years' );
	$max = $today->modify( '+2 years' );
	if ( $start < $min || $end > $max ) {
		return new \WP_Error(
			'team_status_bad_duty',
			__( 'Choose dates within two years.', 'team-status' ),
			array( 'status' => 400 )
		);
	}

	$from_key = $start->format( 'Y-m-d' );
	$to_key   = $end->format( 'Y-m-d' );
	$rows     = duty_shifts();
	$next     = array();
	$replaced = false;
	foreach ( $rows as $row ) {
		if ( $parsed === (int) $row['user'] && $from_key === (string) $row['from'] ) {
			$replaced = true;
			$next[]   = array(
				'user' => $parsed,
				'from' => $from_key,
				'to'   => $to_key,
			);
			continue;
		}
		if ( $parsed === (int) $row['user'] && $from_key <= (string) $row['to'] && (string) $row['from'] <= $to_key ) {
			return new \WP_Error(
				'team_status_bad_duty',
				__( 'That person is already on call then.', 'team-status' ),
				array( 'status' => 400 )
			);
		}
		$next[] = array(
			'user' => (int) $row['user'],
			'from' => (string) $row['from'],
			'to'   => (string) $row['to'],
		);
	}

	if ( ! $replaced ) {
		if ( count( $next ) >= DUTY_MAX ) {
			return new \WP_Error(
				'team_status_bad_duty',
				__( 'Too many on-call shifts.', 'team-status' ),
				array( 'status' => 400 )
			);
		}
		$next[] = array(
			'user' => $parsed,
			'from' => $from_key,
			'to'   => $to_key,
		);
	}

	update_option( OPTION_DUTY, $next, false );

	return true;
}

/**
 * Remove an on-call shift by teammate and first day.
 *
 * @param int    $user_id User ID.
 * @param string $from    First day Y-m-d.
 * @return true|\WP_Error
 */
function remove_duty( int $user_id, string $from ) {
	$start = parse_day( $from );
	if ( $user_id < 1 || ! $start ) {
		return new \WP_Error(
			'team_status_bad_duty',
			__( 'Choose a valid date range.', 'team-status' ),
			array( 'status' => 400 )
		);
	}

	$key  = $start->format( 'Y-m-d' );
	$next = array();
	foreach ( duty_shifts() as $row ) {
		if ( $user_id === (int) $row['user'] && $key === (string) $row['from'] ) {
			continue;
		}
		$next[] = array(
			'user' => (int) $row['user'],
			'from' => (string) $row['from'],
			'to'   => (string) $row['to'],
		);
	}
	update_option( OPTION_DUTY, $next, false );

	return true;
}

/**
 * Drop on-call shifts whose last day has already passed.
 */
function apply_due_duty(): void {
	$today = site_day();
	$next  = array();
	$had   = false;
	foreach ( duty_shifts() as $row ) {
		$had = true;
		if ( (string) $row['to'] < $today ) {
			continue;
		}
		$next[] = array(
			'user' => (int) $row['user'],
			'from' => (string) $row['from'],
			'to'   => (string) $row['to'],
		);
	}
	if ( ! $had ) {
		return;
	}
	if ( array() === $next ) {
		delete_option( OPTION_DUTY );
		return;
	}
	update_option( OPTION_DUTY, $next, false );
}

/**
 * Named focus rooms as a site option, not user meta.
 *
 * @return array<int, array{name: string, people: array<int, int>}>
 */
function rooms(): array {
	$raw = get_option( OPTION_ROOMS, array() );
	if ( ! is_array( $raw ) ) {
		return array();
	}

	$allowed = array();
	foreach ( team() as $person ) {
		$allowed[ (int) $person['id'] ] = true;
	}

	$out  = array();
	$seen = array();
	foreach ( $raw as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$name = clip_text( isset( $row['name'] ) ? (string) $row['name'] : '', ROOM_NAME_MAX );
		if ( '' === $name ) {
			continue;
		}
		$fold = strtolower( $name );
		if ( isset( $seen[ $fold ] ) ) {
			continue;
		}
		$ids    = isset( $row['people'] ) && is_array( $row['people'] ) ? $row['people'] : array();
		$people = array();
		foreach ( $ids as $id ) {
			$id = absint( $id );
			if ( $id < 1 || ! isset( $allowed[ $id ] ) ) {
				continue;
			}
			$people[ $id ] = $id;
		}
		if ( array() === $people ) {
			continue;
		}
		$seen[ $fold ] = true;
		$out[]         = array(
			'name'   => $name,
			'people' => array_values( $people ),
		);
	}

	return $out;
}

/**
 * Room name for that teammate, or empty.
 *
 * @param int $user_id User ID.
 */
function current_room( int $user_id ): string {
	foreach ( rooms() as $row ) {
		foreach ( $row['people'] as $id ) {
			if ( $user_id === (int) $id ) {
				return (string) $row['name'];
			}
		}
	}

	return '';
}

/**
 * Badge text for cards and the Users column. Empty when unset.
 *
 * @param int $user_id User ID.
 */
function room_text( int $user_id ): string {
	$name = current_room( $user_id );
	if ( '' === $name ) {
		return '';
	}

	return sprintf(
		/* translators: %s: room name */
		__( 'In %s', 'team-status' ),
		$name
	);
}

/**
 * Rooms plus people names for REST, heartbeat, and the hub. Sibling of team().
 *
 * @return array<int, array{name: string, people: array<int, array{id: int, name: string}>}>
 */
function team_rooms(): array {
	$names = array();
	foreach ( team() as $person ) {
		$names[ (int) $person['id'] ] = (string) $person['name'];
	}

	$out = array();
	foreach ( rooms() as $row ) {
		$people = array();
		foreach ( $row['people'] as $id ) {
			$id = (int) $id;
			if ( ! isset( $names[ $id ] ) ) {
				continue;
			}
			$people[] = array(
				'id'   => $id,
				'name' => $names[ $id ],
			);
		}
		if ( array() === $people ) {
			continue;
		}
		$out[] = array(
			'name'   => $row['name'],
			'people' => $people,
		);
	}

	return $out;
}

/**
 * Joining a room requires someone on the team.
 *
 * @param int $user_id Proposed teammate.
 * @return int|\WP_Error
 */
function parse_room_user( int $user_id ) {
	if ( $user_id < 1 ) {
		return new \WP_Error(
			'team_status_bad_room',
			__( 'Choose someone on the team.', 'team-status' ),
			array( 'status' => 400 )
		);
	}
	foreach ( team() as $person ) {
		if ( $user_id === (int) $person['id'] ) {
			return $user_id;
		}
	}

	return new \WP_Error(
		'team_status_bad_room',
		__( 'Choose someone on the team.', 'team-status' ),
		array( 'status' => 400 )
	);
}

/**
 * Join a named room, leaving any previous one. Empty name leaves.
 *
 * @param int    $user_id User ID.
 * @param string $name    Room name.
 * @return true|\WP_Error
 */
function join_room( int $user_id, string $name ) {
	$parsed = parse_room_user( $user_id );
	if ( is_wp_error( $parsed ) ) {
		return $parsed;
	}

	$name = clip_text( $name, ROOM_NAME_MAX );
	if ( '' === $name ) {
		return leave_room( $parsed );
	}

	$rows  = rooms();
	$next  = array();
	$found = false;
	$n     = 0;
	foreach ( $rows as $row ) {
		$people = array();
		foreach ( $row['people'] as $id ) {
			if ( $parsed === (int) $id ) {
				continue;
			}
			$people[] = (int) $id;
		}
		if ( strtolower( $row['name'] ) === strtolower( $name ) ) {
			$found    = true;
			$people[] = $parsed;
			$uniq     = array();
			foreach ( $people as $id ) {
				$uniq[ $id ] = $id;
			}
			$next[] = array(
				'name'   => $row['name'],
				'people' => array_values( $uniq ),
			);
			++$n;
			continue;
		}
		if ( array() === $people ) {
			continue;
		}
		$next[] = array(
			'name'   => $row['name'],
			'people' => $people,
		);
		++$n;
	}

	if ( ! $found ) {
		if ( $n >= ROOM_MAX ) {
			return new \WP_Error(
				'team_status_bad_room',
				__( 'The team already has the maximum number of rooms.', 'team-status' ),
				array( 'status' => 400 )
			);
		}
		$next[] = array(
			'name'   => $name,
			'people' => array( $parsed ),
		);
	}

	update_option( OPTION_ROOMS, $next, false );

	return true;
}

/**
 * Leave a named room, or every room when the name is empty.
 *
 * @param int    $user_id User ID.
 * @param string $name    Room name, or empty.
 * @return true|\WP_Error
 */
function leave_room( int $user_id, string $name = '' ) {
	$parsed = parse_room_user( $user_id );
	if ( is_wp_error( $parsed ) ) {
		return $parsed;
	}

	$want = clip_text( $name, ROOM_NAME_MAX );
	$next = array();
	foreach ( rooms() as $row ) {
		if ( '' !== $want && strtolower( $row['name'] ) !== strtolower( $want ) ) {
			$next[] = array(
				'name'   => $row['name'],
				'people' => $row['people'],
			);
			continue;
		}
		$people = array();
		foreach ( $row['people'] as $id ) {
			if ( $parsed === (int) $id ) {
				continue;
			}
			$people[] = (int) $id;
		}
		if ( array() === $people ) {
			continue;
		}
		$next[] = array(
			'name'   => $row['name'],
			'people' => $people,
		);
	}

	if ( array() === $next ) {
		delete_option( OPTION_ROOMS );
		return true;
	}

	update_option( OPTION_ROOMS, $next, false );

	return true;
}

/**
 * Shared team note. Site option, not user meta. Empty array when unset.
 *
 * @return array{text?: string, by?: int, name?: string, at?: int}
 */
function bulletin(): array {
	$raw = get_option( OPTION_BULLETIN, array() );
	if ( ! is_array( $raw ) || empty( $raw['text'] ) ) {
		return array();
	}

	$text = clip_text( (string) $raw['text'], BULLETIN_MAX );
	if ( '' === $text ) {
		return array();
	}

	$by   = isset( $raw['by'] ) ? absint( $raw['by'] ) : 0;
	$name = '';
	foreach ( team() as $person ) {
		if ( $by === (int) $person['id'] ) {
			$name = (string) $person['name'];
			break;
		}
	}
	if ( '' === $name && $by > 0 ) {
		$user = get_userdata( $by );
		if ( $user ) {
			$name = (string) $user->display_name;
		}
	}

	return array(
		'text' => $text,
		'by'   => $by,
		'name' => $name,
		'at'   => isset( $raw['at'] ) ? absint( $raw['at'] ) : 0,
	);
}

/**
 * Persist or clear the shared team note. Empty text deletes the option.
 *
 * @param int    $user_id Author.
 * @param string $text    Plain text, max BULLETIN_MAX.
 * @return true|\WP_Error
 */
function set_bulletin( int $user_id, string $text ) {
	$parsed = parse_room_user( $user_id );
	if ( is_wp_error( $parsed ) ) {
		return $parsed;
	}

	$text = clip_text( $text, BULLETIN_MAX );
	if ( '' === $text ) {
		delete_option( OPTION_BULLETIN );
		return true;
	}

	update_option(
		OPTION_BULLETIN,
		array(
			'text' => $text,
			'by'   => $parsed,
			'at'   => time(),
		),
		false
	);

	return true;
}

/**
 * Today's focus line. Empty when unset or left from a previous day.
 *
 * @param int $user_id User ID.
 */
function current_standup( int $user_id ): string {
	$stored = read_choice( $user_id );
	if ( empty( $stored['standup'] ) || ! is_array( $stored['standup'] ) ) {
		return '';
	}
	$day = isset( $stored['standup']['day'] ) ? sanitize_text_field( (string) $stored['standup']['day'] ) : '';
	if ( site_day() !== $day ) {
		return '';
	}
	$note = isset( $stored['standup']['note'] ) ? clip_text( (string) $stored['standup']['note'], 60 ) : '';
	return $note;
}

/**
 * Persist today's focus inside META_CHOICE. Empty clears it.
 *
 * @param int    $user_id User ID.
 * @param string $note    Plain-text focus, max 60.
 * @return true
 */
function set_standup( int $user_id, string $note ) {
	$note   = clip_text( $note, 60 );
	$stored = read_choice( $user_id );
	if ( array() === $stored ) {
		$stored = array(
			'key'     => 'around',
			'note'    => '',
			'expires' => 0,
		);
	}

	if ( '' === $note ) {
		unset( $stored['standup'] );
	} else {
		$stored['standup'] = array(
			'note' => $note,
			'day'  => site_day(),
		);
	}
	update_user_meta( $user_id, META_CHOICE, $stored );
	return true;
}

/**
 * Drop a leftover focus from a previous calendar day.
 *
 * @param int $user_id User ID.
 */
function apply_due_standup( int $user_id ): void {
	$stored = read_choice( $user_id );
	if ( empty( $stored['standup'] ) || ! is_array( $stored['standup'] ) ) {
		return;
	}
	$day  = isset( $stored['standup']['day'] ) ? sanitize_text_field( (string) $stored['standup']['day'] ) : '';
	$note = isset( $stored['standup']['note'] ) ? clip_text( (string) $stored['standup']['note'], 60 ) : '';
	if ( site_day() === $day && '' !== $note ) {
		return;
	}
	unset( $stored['standup'] );
	update_user_meta( $user_id, META_CHOICE, $stored );
}

/**
 * Clear stale focus lines for everyone the viewer can see.
 */
function apply_due_standups(): void {
	foreach ( team() as $person ) {
		apply_due_standup( (int) $person['id'] );
	}
}

/**
 * Today's focus map. Sibling of team() so locked row shapes stay exact.
 *
 * @return array<string, array{note: string}>
 */
function team_standups(): array {
	$rows = array();
	foreach ( team() as $person ) {
		$id   = (int) $person['id'];
		$note = current_standup( $id );
		if ( '' === $note ) {
			continue;
		}
		$rows[ (string) $id ] = array(
			'note' => $note,
		);
	}
	return $rows;
}

/**
 * Today's focus chips for the hub Team pane and Users → Team.
 *
 * @return array<int, array{id: int, name: string, note: string}>
 */
function team_standup_rows(): array {
	$rows     = array();
	$standups = team_standups();
	foreach ( team() as $person ) {
		$id = (string) $person['id'];
		if ( ! isset( $standups[ $id ] ) ) {
			continue;
		}
		$rows[] = array(
			'id'   => (int) $person['id'],
			'name' => (string) $person['name'],
			'note' => $standups[ $id ]['note'],
		);
	}
	return $rows;
}

/**
 * Turn a stored plan row into the public shape. Empty when the row is unusable.
 *
 * @param mixed $plan Raw choice plan.
 * @return array<string, mixed>
 */
function plan_from_stored( $plan ): array {
	if ( ! is_array( $plan ) ) {
		return array();
	}

	$key       = isset( $plan['key'] ) ? sanitize_key( (string) $plan['key'] ) : '';
	$catalogue = all_statuses();
	if ( '' === $key || ! isset( $catalogue[ $key ] ) ) {
		return array();
	}

	$at = isset( $plan['at'] ) ? (int) $plan['at'] : 0;
	if ( $at <= 0 ) {
		return array();
	}

	$emoji = $catalogue[ $key ]['emoji'];
	$label = $catalogue[ $key ]['label'];
	if ( 'custom' === $key ) {
		if ( ! empty( $plan['emoji'] ) && is_string( $plan['emoji'] ) ) {
			$emoji = $plan['emoji'];
		}
		if ( ! empty( $plan['label'] ) && is_string( $plan['label'] ) ) {
			$label = $plan['label'];
		}
	}

	$until = isset( $plan['until'] ) ? sanitize_key( (string) $plan['until'] ) : '';
	if ( 'today' !== $until && 'week' !== $until ) {
		$until = '';
	}

	$out    = array(
		'key'     => $key,
		'note'    => isset( $plan['note'] ) ? clip_text( (string) $plan['note'], 60 ) : '',
		'at'      => $at,
		'minutes' => isset( $plan['minutes'] ) ? (int) $plan['minutes'] : 0,
		'until'   => $until,
		'dnd'     => ! empty( $plan['dnd'] ),
		'emoji'   => $emoji,
		'label'   => $label,
	);
	$repeat = repeat_key( isset( $plan['repeat'] ) ? (string) $plan['repeat'] : '' );
	if ( '' !== $repeat ) {
		$out['repeat'] = $repeat;
	}

	return $out;
}

/**
 * Stored repeat: daily, weekly, or once (empty). Unknown values read as once.
 *
 * @param string $repeat Raw value.
 */
function repeat_key( string $repeat ): string {
	$repeat = sanitize_key( $repeat );
	if ( 'daily' === $repeat || 'weekly' === $repeat ) {
		return $repeat;
	}

	return '';
}

/**
 * POST/UI repeat. Empty and `once` mean a single run; anything else is 400.
 *
 * @param string $repeat Raw value.
 * @return string|\WP_Error
 */
function parse_repeat_arg( string $repeat ) {
	$repeat = sanitize_key( $repeat );
	if ( '' === $repeat || 'once' === $repeat ) {
		return '';
	}
	if ( 'daily' === $repeat || 'weekly' === $repeat ) {
		return $repeat;
	}

	return new \WP_Error(
		'team_status_bad_repeat',
		__( 'Unknown repeat.', 'team-status' ),
		array( 'status' => 400 )
	);
}

/**
 * @param string $repeat `daily`, `weekly`, or empty.
 */
function repeat_label( string $repeat ): string {
	if ( 'daily' === $repeat ) {
		return __( 'Every day', 'team-status' );
	}
	if ( 'weekly' === $repeat ) {
		return __( 'Every week', 'team-status' );
	}

	return '';
}

/**
 * Next occurrence after $at in the site timezone, always in the future.
 *
 * @param int    $at     Unix time of the row that just ran.
 * @param string $repeat `daily` or `weekly`.
 */
function next_repeat_at( int $at, string $repeat ): int {
	$repeat = repeat_key( $repeat );
	if ( $at <= 0 || '' === $repeat ) {
		return 0;
	}

	try {
		$when = ( new \DateTimeImmutable( '@' . $at ) )->setTimezone( wp_timezone() );
	} catch ( \Exception $e ) {
		return 0;
	}

	$step  = 'daily' === $repeat ? '+1 day' : '+1 week';
	$guard = 0;
	do {
		$when = $when->modify( $step );
		if ( ! $when instanceof \DateTimeImmutable ) {
			return 0;
		}
		++$guard;
	} while ( $when->getTimestamp() <= time() && $guard < 400 );

	$next = $when->getTimestamp();
	return $next > time() ? $next : 0;
}

/**
 * Put the following occurrence onto plan or the extra queue, still inside META_CHOICE.
 *
 * @param int                  $user_id User ID.
 * @param array<string, mixed> $plan    Public plan that just applied.
 */
function enqueue_repeat( int $user_id, array $plan ): void {
	$repeat = isset( $plan['repeat'] ) ? repeat_key( (string) $plan['repeat'] ) : '';
	if ( '' === $repeat ) {
		return;
	}

	$at    = next_repeat_at( (int) $plan['at'], $repeat );
	$guard = 0;
	while ( $at > 0 && $guard < 8 ) {
		++$guard;
		$key     = (string) $plan['key'];
		$note    = isset( $plan['note'] ) ? (string) $plan['note'] : '';
		$minutes = (int) $plan['minutes'];
		$until   = isset( $plan['until'] ) ? (string) $plan['until'] : '';
		$dnd     = ! empty( $plan['dnd'] );
		$emoji   = isset( $plan['emoji'] ) ? (string) $plan['emoji'] : '';
		$label   = isset( $plan['label'] ) ? (string) $plan['label'] : '';
		if ( array() === current_plan( $user_id ) ) {
			$saved = set_plan( $user_id, $key, $note, $at, $minutes, $until, $dnd, $emoji, $label, $repeat );
		} else {
			$saved = add_queue( $user_id, $key, $note, $at, $minutes, $until, $dnd, $emoji, $label, $repeat );
		}
		if ( ! is_wp_error( $saved ) ) {
			return;
		}
		$at = next_repeat_at( $at, $repeat );
	}
}

/**
 * Scheduled status stored on the choice row. Empty when none is queued.
 *
 * @param int $user_id User ID.
 * @return array<string, mixed>
 */
function current_plan( int $user_id ): array {
	$stored = read_choice( $user_id );
	if ( empty( $stored['plan'] ) || ! is_array( $stored['plan'] ) ) {
		return array();
	}

	return plan_from_stored( $stored['plan'] );
}

/**
 * Extra scheduled statuses after the next one. Sibling of current_plan().
 *
 * @param int $user_id User ID.
 * @return array<int, array<string, mixed>>
 */
function current_queue( int $user_id ): array {
	$stored = read_choice( $user_id );
	if ( empty( $stored['queue'] ) || ! is_array( $stored['queue'] ) ) {
		return array();
	}

	$out = array();
	foreach ( $stored['queue'] as $row ) {
		$plan = plan_from_stored( $row );
		if ( array() === $plan ) {
			continue;
		}
		$out[] = $plan;
		if ( count( $out ) >= QUEUE_MAX ) {
			break;
		}
	}

	return $out;
}

/**
 * Next plan plus extras, in stored order.
 *
 * @param int $user_id User ID.
 * @return array<int, array<string, mixed>>
 */
function upcoming_plans( int $user_id ): array {
	$out  = array();
	$plan = current_plan( $user_id );
	if ( array() !== $plan ) {
		$out[] = $plan;
	}
	foreach ( current_queue( $user_id ) as $row ) {
		$out[] = $row;
	}

	return $out;
}

/**
 * Queue a status for later. Lives inside META_CHOICE so the locked meta count stays put.
 *
 * @param int    $user_id       User ID.
 * @param string $key           Status key.
 * @param string $note          Note.
 * @param int    $at            Unix time to apply.
 * @param int    $minutes       Duration once it applies.
 * @param string $until         `today`, `week`, or empty.
 * @param bool   $dnd           DND once it applies.
 * @param string $custom_emoji  Custom emoji.
 * @param string $custom_label  Custom label.
 * @param string $repeat        `daily`, `weekly`, or empty for once.
 * @return true|\WP_Error
 */
function set_plan( int $user_id, string $key, string $note, int $at, int $minutes = 0, string $until = '', bool $dnd = false, string $custom_emoji = '', string $custom_label = '', string $repeat = '' ) {
	$row = plan_storage_row( $key, $note, $at, $minutes, $until, $dnd, $custom_emoji, $custom_label, $repeat );
	if ( is_wp_error( $row ) ) {
		return $row;
	}

	$stored = read_choice( $user_id );
	if ( array() === $stored ) {
		$stored = array(
			'key'     => 'around',
			'note'    => '',
			'expires' => 0,
		);
	}

	$stored['plan'] = $row;
	update_user_meta( $user_id, META_CHOICE, $stored );
	return true;
}

/**
 * Build the compact row stored inside META_CHOICE.
 *
 * @param string $key          Status key.
 * @param string $note         Note.
 * @param int    $at           Unix time to apply.
 * @param int    $minutes      Duration once it applies.
 * @param string $until        `today`, `week`, or empty.
 * @param bool   $dnd          DND once it applies.
 * @param string $custom_emoji Custom emoji.
 * @param string $custom_label Custom label.
 * @param string $repeat       `daily`, `weekly`, or empty for once.
 * @return array<string, mixed>|\WP_Error
 */
function plan_storage_row( string $key, string $note, int $at, int $minutes = 0, string $until = '', bool $dnd = false, string $custom_emoji = '', string $custom_label = '', string $repeat = '' ) {
	$catalogue = all_statuses();
	if ( ! isset( $catalogue[ $key ] ) ) {
		return new \WP_Error(
			'team_status_bad_status',
			__( 'Unknown status.', 'team-status' ),
			array( 'status' => 400 )
		);
	}

	if ( 'today' !== $until && 'week' !== $until ) {
		$until = '';
	}
	if ( '' === $until && ! allowed_minutes( $minutes ) ) {
		return new \WP_Error(
			'team_status_bad_minutes',
			__( 'Unknown duration.', 'team-status' ),
			array( 'status' => 400 )
		);
	}

	if ( $at <= 0 ) {
		return new \WP_Error(
			'team_status_bad_plan',
			__( 'Choose a time in the future.', 'team-status' ),
			array( 'status' => 400 )
		);
	}

	$row = array(
		'key'     => $key,
		'note'    => clip_text( $note, 60 ),
		'at'      => $at,
		'minutes' => $minutes,
	);
	if ( '' !== $until ) {
		$row['until'] = $until;
	}
	if ( $dnd ) {
		$row['dnd'] = true;
	}
	if ( 'custom' === $key ) {
		$custom_emoji = clip_text( $custom_emoji, 8 );
		$custom_label = clip_text( $custom_label, 24 );
		$row['emoji'] = '' !== $custom_emoji ? $custom_emoji : $catalogue['custom']['emoji'];
		$row['label'] = '' !== $custom_label ? $custom_label : $catalogue['custom']['label'];
	}

	$parsed = parse_repeat_arg( $repeat );
	if ( is_wp_error( $parsed ) ) {
		return $parsed;
	}
	if ( '' !== $parsed ) {
		$row['repeat'] = $parsed;
	}

	return $row;
}

/**
 * Extra scheduled statuses after the next one. Lives inside META_CHOICE.
 *
 * @param int    $user_id      User ID.
 * @param string $key          Status key.
 * @param string $note         Note.
 * @param int    $at           Unix time to apply.
 * @param int    $minutes      Duration once it applies.
 * @param string $until        `today`, `week`, or empty.
 * @param bool   $dnd          DND once it applies.
 * @param string $custom_emoji Custom emoji.
 * @param string $custom_label Custom label.
 * @param string $repeat       `daily`, `weekly`, or empty for once.
 * @return true|\WP_Error
 */
function add_queue( int $user_id, string $key, string $note, int $at, int $minutes = 0, string $until = '', bool $dnd = false, string $custom_emoji = '', string $custom_label = '', string $repeat = '' ) {
	if ( array() === current_plan( $user_id ) ) {
		return new \WP_Error(
			'team_status_bad_queue',
			__( 'Schedule the next status first.', 'team-status' ),
			array( 'status' => 400 )
		);
	}

	$queue = current_queue( $user_id );
	if ( count( $queue ) >= QUEUE_MAX ) {
		return new \WP_Error(
			'team_status_bad_queue',
			__( 'The schedule is full.', 'team-status' ),
			array( 'status' => 400 )
		);
	}

	$taken = array( (int) current_plan( $user_id )['at'] );
	foreach ( $queue as $item ) {
		$taken[] = (int) $item['at'];
	}
	if ( in_array( $at, $taken, true ) ) {
		return new \WP_Error(
			'team_status_bad_queue',
			__( 'That time is already scheduled.', 'team-status' ),
			array( 'status' => 400 )
		);
	}

	$row = plan_storage_row( $key, $note, $at, $minutes, $until, $dnd, $custom_emoji, $custom_label, $repeat );
	if ( is_wp_error( $row ) ) {
		return $row;
	}

	$stored = read_choice( $user_id );
	$raw    = array();
	if ( ! empty( $stored['queue'] ) && is_array( $stored['queue'] ) ) {
		$raw = $stored['queue'];
	}
	$raw[]           = $row;
	$stored['queue'] = array_slice( $raw, 0, QUEUE_MAX );
	update_user_meta( $user_id, META_CHOICE, $stored );
	return true;
}

/**
 * Drop one extra scheduled status.
 *
 * @param int $user_id User ID.
 * @param int $at      Unix time of the row.
 */
function remove_queue( int $user_id, int $at ): void {
	$stored = read_choice( $user_id );
	if ( empty( $stored['queue'] ) || ! is_array( $stored['queue'] ) ) {
		return;
	}

	$kept = array();
	foreach ( $stored['queue'] as $row ) {
		$plan = plan_from_stored( $row );
		if ( array() === $plan || $at === (int) $plan['at'] ) {
			continue;
		}
		$kept[] = $row;
	}
	if ( array() === $kept ) {
		unset( $stored['queue'] );
	} else {
		$stored['queue'] = $kept;
	}
	update_user_meta( $user_id, META_CHOICE, $stored );
}

/**
 * @param int $user_id User ID.
 */
function clear_queue( int $user_id ): void {
	$stored = read_choice( $user_id );
	if ( empty( $stored['queue'] ) ) {
		return;
	}
	unset( $stored['queue'] );
	update_user_meta( $user_id, META_CHOICE, $stored );
}

/**
 * Move the next extra onto plan when the current plan slot is empty.
 *
 * @param int $user_id User ID.
 */
function promote_queue( int $user_id ): void {
	$stored = read_choice( $user_id );
	if ( ! empty( $stored['plan'] ) && is_array( $stored['plan'] ) && array() !== plan_from_stored( $stored['plan'] ) ) {
		return;
	}
	if ( empty( $stored['queue'] ) || ! is_array( $stored['queue'] ) ) {
		if ( ! empty( $stored['plan'] ) ) {
			unset( $stored['plan'] );
			update_user_meta( $user_id, META_CHOICE, $stored );
		}
		return;
	}

	$queue = array_values( $stored['queue'] );
	$next  = array_shift( $queue );
	if ( ! is_array( $next ) || array() === plan_from_stored( $next ) ) {
		if ( array() === $queue ) {
			unset( $stored['queue'] );
		} else {
			$stored['queue'] = $queue;
		}
		unset( $stored['plan'] );
		update_user_meta( $user_id, META_CHOICE, $stored );
		promote_queue( $user_id );
		return;
	}

	$stored['plan'] = $next;
	if ( array() === $queue ) {
		unset( $stored['queue'] );
	} else {
		$stored['queue'] = $queue;
	}
	update_user_meta( $user_id, META_CHOICE, $stored );
}

/**
 * @param int $user_id User ID.
 */
function clear_plan( int $user_id ): void {
	$stored = read_choice( $user_id );
	if ( empty( $stored['plan'] ) ) {
		return;
	}
	unset( $stored['plan'] );
	update_user_meta( $user_id, META_CHOICE, $stored );
}

/**
 * Apply a due plan onto the live status, then drop the plan key.
 *
 * @param int $user_id User ID.
 */
function apply_due_plan( int $user_id ): bool {
	$applied = false;
	$guard   = 0;
	while ( $guard < 8 ) {
		++$guard;
		$plan = current_plan( $user_id );
		if ( array() === $plan ) {
			promote_queue( $user_id );
			$plan = current_plan( $user_id );
		}
		if ( array() === $plan || $plan['at'] > time() ) {
			return $applied;
		}

		$minutes = (int) $plan['minutes'];
		$until   = isset( $plan['until'] ) ? (string) $plan['until'] : '';
		if ( 'today' === $until || 'week' === $until ) {
			$minutes = minutes_until_label( $until );
		}

		$saved = set_status(
			$user_id,
			$plan['key'],
			$plan['note'],
			$minutes,
			isset( $plan['emoji'] ) ? (string) $plan['emoji'] : '',
			isset( $plan['label'] ) ? (string) $plan['label'] : ''
		);
		if ( is_wp_error( $saved ) ) {
			return $applied;
		}

		set_dnd( $user_id, ! empty( $plan['dnd'] ) );
		clear_plan( $user_id );
		promote_queue( $user_id );
		enqueue_repeat( $user_id, $plan );
		$applied = true;
	}

	return $applied;
}

/**
 * Apply due plans for everyone the viewer can see.
 */
function apply_due_plans(): void {
	foreach ( team() as $person ) {
		apply_due_plan( (int) $person['id'] );
	}
}
