<?php
/**
 * Last seen, online detection, team list and Heartbeat.
 *
 * @package OneNight\TeamStatus
 */

namespace OneNight\TeamStatus;

defined( 'ABSPATH' ) || exit;

/**
 * Record that this person is here now.
 *
 * @param int $user_id User ID.
 */
function mark_seen( int $user_id ): void {
	update_user_meta( $user_id, META_SEEN, time() );
}

/**
 * True when last seen is at most 180 seconds ago. Shorter would flicker when Heartbeat slows in a background tab.
 *
 * @param int $user_id User ID.
 */
function is_online( int $user_id ): bool {
	$seen = (int) get_user_meta( $user_id, META_SEEN, true );
	if ( $seen <= 0 ) {
		return false;
	}
	return ( time() - $seen ) <= ONLINE_AFTER;
}

/**
 * Per-request team() list so Heartbeat siblings do not rebuild the roster.
 *
 * @param array<int, array{id: int, name: string, online: bool, emoji: string, label: string, note: string}>|null $rows Rows to store. Null reads.
 * @param bool                                                                                                   $bust Drop the stored list.
 * @return array<int, array{id: int, name: string, online: bool, emoji: string, label: string, note: string}>|null
 */
function team_list_store( $rows = null, bool $bust = false ) {
	static $cached = null;
	static $for    = 0;
	if ( $bust ) {
		$cached = null;
		$for    = 0;
		return null;
	}
	if ( is_array( $rows ) ) {
		$cached = $rows;
		$for    = get_current_user_id();
		return $cached;
	}
	if ( is_array( $cached ) && get_current_user_id() === $for ) {
		return $cached;
	}
	return null;
}

/**
 * Drop the remembered roster after a choice or last-seen write.
 */
function forget_team_list(): void {
	team_list_store( null, true );
}

/**
 * Choice and last-seen writes change who is online and which status they show.
 *
 * @param mixed  $meta_id  Unused.
 * @param mixed  $user_id  Unused.
 * @param string $meta_key Meta key.
 */
function forget_team_list_on_meta( $meta_id, $user_id, $meta_key ): void {
	unset( $meta_id, $user_id );
	if ( META_CHOICE === $meta_key || META_SEEN === $meta_key ) {
		forget_team_list();
	}
}

/**
 * People with edit_posts, the viewer first, then online, then by name. Offline rows hide the chosen status.
 *
 * @return array<int, array{id: int, name: string, online: bool, emoji: string, label: string, note: string}>
 */
function team(): array {
	$cached = team_list_store();
	if ( is_array( $cached ) ) {
		return $cached;
	}

	$users = get_users(
		array(
			'capability' => 'edit_posts',
			'number'     => 50,
		)
	);

	$rows = array();
	foreach ( $users as $user ) {
		$id     = (int) $user->ID;
		$online = is_online( $id );

		if ( $online ) {
			$status = get_status( $id );
			$rows[] = array(
				'id'     => $id,
				'name'   => $user->display_name,
				'online' => true,
				'emoji'  => $status['emoji'],
				'label'  => $status['label'],
				'note'   => $status['note'],
			);
			continue;
		}

		$rows[] = array(
			'id'     => $id,
			'name'   => $user->display_name,
			'online' => false,
			'emoji'  => '😴',
			'label'  => __( 'Offline', 'team-status' ),
			'note'   => '',
		);
	}

	$me = get_current_user_id();
	usort(
		$rows,
		static function ( array $a, array $b ) use ( $me ): int {
			$a_you = $me === (int) $a['id'];
			$b_you = $me === (int) $b['id'];
			if ( $a_you !== $b_you ) {
				return $a_you ? -1 : 1;
			}
			if ( $a['online'] !== $b['online'] ) {
				return $a['online'] ? -1 : 1;
			}
			return strcasecmp( $a['name'], $b['name'] );
		}
	);

	team_list_store( $rows );
	return $rows;
}

/**
 * Status changes in the current site calendar week. Sibling of team() so locked row shapes stay exact.
 *
 * @return array<int, array{id: int, name: string, key: string, emoji: string, label: string, note: string, at: int}>
 */
function team_week(): array {
	$start  = week_start_stamp();
	$events = array();
	foreach ( team() as $person ) {
		$id   = (int) $person['id'];
		$name = (string) $person['name'];
		foreach ( status_history( $id ) as $item ) {
			if ( (int) $item['at'] < $start ) {
				continue;
			}
			$events[] = array(
				'id'    => $id,
				'name'  => $name,
				'key'   => $item['key'],
				'emoji' => $item['emoji'],
				'label' => $item['label'],
				'note'  => $item['note'],
				'at'    => (int) $item['at'],
			);
		}
		$since = choice_since( $id );
		if ( $since >= $start && ! is_idle( $id ) ) {
			$live     = get_status( $id );
			$events[] = array(
				'id'    => $id,
				'name'  => $name,
				'key'   => $live['key'],
				'emoji' => $live['emoji'],
				'label' => $live['label'],
				'note'  => $live['note'],
				'at'    => $since,
			);
		}
	}

	usort(
		$events,
		static function ( array $a, array $b ): int {
			return $b['at'] <=> $a['at'];
		}
	);

	return $events;
}

/**
 * Newest status changes this week, capped. Sibling of team() so locked row shapes stay exact.
 *
 * @return array<int, array{id: int, name: string, key: string, emoji: string, label: string, note: string, at: int}>
 */
function team_feed(): array {
	return array_slice( team_week(), 0, FEED_MAX );
}

/**
 * Out-of-office ranges that overlap an inclusive Y-m-d window. Sibling of team().
 *
 * @param string $start First day.
 * @param string $end   Last day.
 * @return array<int, array{id: int, name: string, from: string, to: string, note: string}>
 */
function team_ooo_between( string $start, string $end ): array {
	$rows = array();
	foreach ( team() as $person ) {
		$id  = (int) $person['id'];
		$ooo = current_ooo( $id );
		if ( array() === $ooo ) {
			continue;
		}
		if ( $ooo['to'] < $start || $ooo['from'] > $end ) {
			continue;
		}
		$row   = array(
			'id'   => $id,
			'name' => (string) $person['name'],
			'from' => $ooo['from'],
			'to'   => $ooo['to'],
			'note' => $ooo['note'],
		);
		$cover = isset( $ooo['cover'] ) ? absint( $ooo['cover'] ) : 0;
		if ( $cover > 0 ) {
			$row['cover']     = $cover;
			$row['coverName'] = teammate_name( $cover );
		}
		$rows[] = $row;
	}

	return $rows;
}

/**
 * Out-of-office ranges that overlap the current week board. Sibling of team().
 *
 * @return array<int, array{id: int, name: string, from: string, to: string, note: string}>
 */
function team_week_ooo(): array {
	$days = week_day_keys();
	if ( array() === $days ) {
		return array();
	}

	return team_ooo_between( $days[0], $days[ count( $days ) - 1 ] );
}

/**
 * Out-of-office ranges that overlap the current calendar month. Sibling of team().
 *
 * @return array<int, array{id: int, name: string, from: string, to: string, note: string}>
 */
function team_month_ooo(): array {
	$days = month_day_keys();
	if ( array() === $days ) {
		return array();
	}

	return team_ooo_between( $days[0], $days[ count( $days ) - 1 ] );
}

/**
 * Scheduled statuses that fall on an inclusive Y-m-d window. Sibling of team().
 *
 * @param string $start First day.
 * @param string $end   Last day.
 * @return array<int, array{id: int, name: string, key: string, emoji: string, label: string, note: string, at: int, day: string}>
 */
function team_plans_between( string $start, string $end ): array {
	$rows = array();
	foreach ( team() as $person ) {
		$id = (int) $person['id'];
		foreach ( upcoming_plans( $id ) as $plan ) {
			$day = wp_date( 'Y-m-d', (int) $plan['at'] );
			if ( $day < $start || $day > $end ) {
				continue;
			}
			$row = array(
				'id'    => $id,
				'name'  => (string) $person['name'],
				'key'   => (string) $plan['key'],
				'emoji' => (string) $plan['emoji'],
				'label' => (string) $plan['label'],
				'note'  => (string) $plan['note'],
				'at'    => (int) $plan['at'],
				'day'   => $day,
			);
			if ( ! empty( $plan['repeat'] ) ) {
				$row['repeat'] = (string) $plan['repeat'];
			}
			$rows[] = $row;
		}
	}

	return $rows;
}

/**
 * Scheduled statuses that fall on the current week board. Sibling of team().
 *
 * @return array<int, array{id: int, name: string, key: string, emoji: string, label: string, note: string, at: int, day: string}>
 */
function team_week_plans(): array {
	$days = week_day_keys();
	if ( array() === $days ) {
		return array();
	}

	return team_plans_between( $days[0], $days[ count( $days ) - 1 ] );
}

/**
 * Scheduled statuses that fall in the current calendar month. Sibling of team().
 *
 * @return array<int, array{id: int, name: string, key: string, emoji: string, label: string, note: string, at: int, day: string}>
 */
function team_month_plans(): array {
	$days = month_day_keys();
	if ( array() === $days ) {
		return array();
	}

	return team_plans_between( $days[0], $days[ count( $days ) - 1 ] );
}

/**
 * Working hours for the week board. One row per person per calendar day.
 *
 * @return array<int, array<string, mixed>>
 */
function team_week_hours(): array {
	$out  = array();
	$days = week_day_keys();
	$tz   = wp_timezone();
	foreach ( $days as $day ) {
		$when = \DateTimeImmutable::createFromFormat( 'Y-m-d H:i:s', $day . ' 12:00:00', $tz );
		$w    = $when ? (int) $when->format( 'w' ) : 0;
		foreach ( team() as $person ) {
			$id  = (int) $person['id'];
			$win = person_hours_window( $id, $w );
			if ( $win['off_all_day'] || ! $win['has'] ) {
				continue;
			}
			$layout = day_hours_layout( $win['from_mins'], $win['to_mins'] );
			if ( $layout['hidden'] ) {
				continue;
			}
			$out[] = array(
				'id'     => $id,
				'name'   => (string) $person['name'],
				'day'    => $day,
				'from'   => $win['from'],
				'to'     => $win['to'],
				'hours'  => $layout['hours'],
				'hours2' => $layout['hours2'],
				'split'  => $layout['split'],
			);
		}
	}

	return $out;
}

/**
 * Future scheduled statuses on the current calendar week, earliest first. Sibling of team().
 *
 * @return array<int, array<string, mixed>>
 */
function team_upcoming(): array {
	$days = week_day_keys();
	if ( array() === $days ) {
		return array();
	}

	$start = $days[0];
	$end   = $days[ count( $days ) - 1 ];
	$now   = time();
	$rows  = array();
	foreach ( team() as $person ) {
		$id = (int) $person['id'];
		foreach ( upcoming_plans( $id ) as $plan ) {
			$at = (int) $plan['at'];
			if ( $at <= $now ) {
				continue;
			}
			$day = wp_date( 'Y-m-d', $at );
			if ( $day < $start || $day > $end ) {
				continue;
			}
			$row = array(
				'id'    => $id,
				'name'  => (string) $person['name'],
				'key'   => (string) $plan['key'],
				'emoji' => (string) $plan['emoji'],
				'label' => (string) $plan['label'],
				'note'  => (string) $plan['note'],
				'at'    => $at,
				'day'   => $day,
			);
			if ( ! empty( $plan['repeat'] ) ) {
				$row['repeat'] = (string) $plan['repeat'];
			}
			$rows[] = $row;
		}
	}

	usort(
		$rows,
		static function ( $left, $right ) {
			return (int) $left['at'] <=> (int) $right['at'];
		}
	);

	return $rows;
}

/**
 * Today’s online count, out of office, and scheduled statuses. Sibling of team().
 *
 * @return array{online: int, ooo: array<int, array<string, string>>, plans: array<int, array<string, mixed>>}
 */
function team_today(): array {
	$today  = ( new \DateTimeImmutable( 'today', wp_timezone() ) )->format( 'Y-m-d' );
	$online = 0;
	$ooo    = array();
	$plans  = array();
	foreach ( team() as $person ) {
		$id = (int) $person['id'];
		if ( $person['online'] ) {
			++$online;
		}
		if ( is_ooo( $id ) ) {
			$row   = current_ooo( $id );
			$item  = array(
				'id'   => (string) $id,
				'name' => (string) $person['name'],
				'note' => isset( $row['note'] ) ? (string) $row['note'] : '',
			);
			$cover = isset( $row['cover'] ) ? absint( $row['cover'] ) : 0;
			if ( $cover > 0 ) {
				$item['cover']     = (string) $cover;
				$item['coverName'] = teammate_name( $cover );
			}
			$ooo[] = $item;
		}
		foreach ( upcoming_plans( $id ) as $plan ) {
			$day = wp_date( 'Y-m-d', (int) $plan['at'] );
			if ( $today !== $day ) {
				continue;
			}
			$plans[] = array(
				'id'    => (string) $id,
				'name'  => (string) $person['name'],
				'key'   => (string) $plan['key'],
				'emoji' => (string) $plan['emoji'],
				'label' => (string) $plan['label'],
				'note'  => (string) $plan['note'],
				'at'    => (int) $plan['at'],
			);
		}
	}

	return array(
		'online' => $online,
		'ooo'    => $ooo,
		'plans'  => $plans,
	);
}

/**
 * Filter chips for the hub and Team page. Sibling of team().
 *
 * @return array<int, array{id: string, emoji: string, label: string, count: int}>
 */
function team_chips(): array {
	$people = team();
	$all    = count( $people );
	$online = 0;
	$ooo_n  = 0;
	$labels = array();
	foreach ( $people as $person ) {
		if ( $person['online'] ) {
			++$online;
		}
		if ( is_ooo( (int) $person['id'] ) ) {
			++$ooo_n;
		}
		$label = (string) $person['label'];
		if ( ! isset( $labels[ $label ] ) ) {
			$labels[ $label ] = array(
				'id'    => 'label:' . $label,
				'emoji' => (string) $person['emoji'],
				'label' => $label,
				'count' => 0,
			);
		}
		++$labels[ $label ]['count'];
	}

	$chips = array(
		array(
			'id'    => 'all',
			'emoji' => '',
			'label' => __( 'All', 'team-status' ),
			'count' => $all,
		),
		array(
			'id'    => 'online',
			'emoji' => '',
			'label' => __( 'Online', 'team-status' ),
			'count' => $online,
		),
	);
	if ( $ooo_n > 0 ) {
		$chips[] = array(
			'id'    => 'ooo',
			'emoji' => '',
			'label' => __( 'OOO', 'team-status' ),
			'count' => $ooo_n,
		);
	}
	foreach ( $labels as $chip ) {
		$chips[] = $chip;
	}

	return $chips;
}

/**
 * Minutes past midnight as a 0–100 track percent.
 *
 * @param int $mins Minutes.
 */
function minutes_percent( int $mins ): float {
	if ( $mins <= 0 ) {
		return 0.0;
	}
	if ( $mins >= 1440 ) {
		return 100.0;
	}
	return ( $mins / 1440 ) * 100;
}

/**
 * CSS left/width for a 24-hour hours band. Overnight windows split in two.
 *
 * @param int $from_mins Start minutes past midnight, or -1.
 * @param int $to_mins   End minutes past midnight, or -1.
 * @return array{hidden: bool, hours: string, hours2: string, split: bool}
 */
function day_hours_layout( int $from_mins, int $to_mins ): array {
	$layout = array(
		'hidden' => ( $from_mins < 0 || $to_mins < 0 ),
		'hours'  => '',
		'hours2' => '',
		'split'  => false,
	);
	if ( $layout['hidden'] ) {
		return $layout;
	}
	if ( $from_mins === $to_mins ) {
		$layout['hours'] = 'left:0;width:100%;';
		return $layout;
	}
	if ( $from_mins < $to_mins ) {
		$layout['hours'] = sprintf(
			'left:%.4f%%;width:%.4f%%;',
			minutes_percent( $from_mins ),
			minutes_percent( $to_mins - $from_mins )
		);
		return $layout;
	}
	$layout['hours']  = sprintf(
		'left:%.4f%%;width:%.4f%%;',
		minutes_percent( $from_mins ),
		minutes_percent( 1440 - $from_mins )
	);
	$layout['hours2'] = sprintf(
		'left:0;width:%.4f%%;',
		minutes_percent( $to_mins )
	);
	$layout['split']  = true;
	return $layout;
}

/**
 * The viewer’s day strip: hours, clock, today’s plan, and OOO. Sibling of team().
 *
 * @param int $user_id User ID, or 0 for the current user.
 * @return array{from: string, to: string, off: bool, clock: string, tz: string, plan: array<string, mixed>, ooo: array<string, mixed>}
 */
function viewer_day( int $user_id = 0 ): array {
	$id  = $user_id > 0 ? $user_id : get_current_user_id();
	$tz  = person_timezone( $id );
	$row = array(
		'from'  => '',
		'to'    => '',
		'off'   => person_off_hours( $id ),
		'clock' => person_clock( $id ),
		'tz'    => person_timezone_name( $id ),
		'plan'  => array(),
		'ooo'   => array(),
	);
	$win = person_hours_window( $id );
	if ( $win['has'] ) {
		$row['from'] = $win['from'];
		$row['to']   = $win['to'];
	}
	if ( is_ooo( $id ) ) {
		$row['ooo'] = current_ooo( $id );
	}
	$today = ( new \DateTimeImmutable( 'today', $tz ) )->format( 'Y-m-d' );
	$hit   = array();
	foreach ( upcoming_plans( $id ) as $plan ) {
		$day = ( new \DateTimeImmutable( '@' . (int) $plan['at'] ) )->setTimezone( $tz )->format( 'Y-m-d' );
		if ( $today !== $day ) {
			continue;
		}
		if ( array() === $hit || (int) $plan['at'] < (int) $hit['at'] ) {
			$hit = $plan;
		}
	}
	$row['plan'] = $hit;

	return $row;
}

/**
 * One 24-hour strip per teammate. Sibling of team().
 *
 * @return array<int, array{id: int, name: string, from: string, to: string, off: bool, clock: string, tz: string, plan: array<string, mixed>, ooo: array<string, mixed>}>
 */
function team_days(): array {
	$out = array();
	foreach ( team() as $person ) {
		$id    = (int) $person['id'];
		$day   = viewer_day( $id );
		$out[] = array(
			'id'    => $id,
			'name'  => (string) $person['name'],
			'from'  => $day['from'],
			'to'    => $day['to'],
			'off'   => $day['off'],
			'clock' => $day['clock'],
			'tz'    => $day['tz'],
			'plan'  => $day['plan'],
			'ooo'   => $day['ooo'],
		);
	}

	return $out;
}

/**
 * Reactions received in the last four hours, keyed by target user id. Sibling of team().
 *
 * @return array<string, array<int, array{id: int, name: string, emoji: string, key: string}>>
 */
function team_cheers(): array {
	$catalogue = cheer_catalogue();
	$out       = array();
	foreach ( team() as $person ) {
		$id   = (int) $person['id'];
		$name = (string) $person['name'];
		foreach ( outgoing_cheers( $id ) as $target => $row ) {
			$tid = (string) $target;
			if ( ! isset( $out[ $tid ] ) ) {
				$out[ $tid ] = array();
			}
			$out[ $tid ][] = array(
				'id'    => $id,
				'name'  => $name,
				'emoji' => $catalogue[ $row['key'] ],
				'key'   => $row['key'],
			);
		}
	}

	return $out;
}

/**
 * Expiry timestamps for online teammates. Kept off team() so locked row shapes stay exact.
 *
 * @return array<string, int>
 */
function team_clocks(): array {
	$clocks = array();
	foreach ( team() as $person ) {
		if ( ! $person['online'] ) {
			continue;
		}
		$expires = get_status( (int) $person['id'] )['expires'];
		if ( $expires > 0 ) {
			$clocks[ (string) $person['id'] ] = $expires;
		}
	}
	return $clocks;
}

/**
 * DND and idle flags for online people. Sibling of team() so locked row shapes stay exact.
 *
 * @return array<string, array{dnd: bool, idle: bool}>
 */
function team_flags(): array {
	$flags = array();
	foreach ( team() as $person ) {
		if ( ! $person['online'] ) {
			continue;
		}
		$id   = (int) $person['id'];
		$dnd  = is_dnd( $id );
		$idle = is_idle( $id );
		if ( ! $dnd && ! $idle ) {
			continue;
		}
		$flags[ (string) $id ] = array(
			'dnd'  => $dnd,
			'idle' => $idle,
		);
	}
	return $flags;
}

/**
 * Title of the post an online teammate is editing. Sibling of team() so locked row shapes stay exact.
 * Hidden titles become a generic phrase so drafts are not leaked.
 *
 * @return array<string, array{title: string}>
 */
function team_screens(): array {
	$screens = array();
	foreach ( team() as $person ) {
		if ( ! $person['online'] ) {
			continue;
		}
		$row = screen_for_viewer( (int) $person['id'] );
		if ( $row ) {
			$screens[ (string) $person['id'] ] = $row;
		}
	}
	return $screens;
}

/**
 * Local clocks and off-hours flags. Sibling of team() so locked row shapes stay exact.
 *
 * @return array<string, array{tz: string, clock: string, off: bool, from: string, to: string}>
 */
function team_times(): array {
	$times = array();
	foreach ( team() as $person ) {
		$id                    = (int) $person['id'];
		$win                   = person_hours_window( $id );
		$row                   = array(
			'tz'    => person_timezone_name( $id ),
			'clock' => person_clock( $id ),
			'off'   => person_off_hours( $id ),
			'from'  => $win['has'] ? $win['from'] : '',
			'to'    => $win['has'] ? $win['to'] : '',
			'days'  => (object) person_week_days_payload( $id ),
		);
		$times[ (string) $id ] = $row;
	}
	return $times;
}

/**
 * Last segment of an IANA timezone, for a short city label.
 *
 * @param string $tz Timezone name.
 */
function world_city( string $tz ): string {
	$parts = explode( '/', $tz );
	$tail  = str_replace( '_', ' ', (string) $parts[ count( $parts ) - 1 ] );
	return '' !== $tail ? $tail : $tz;
}

/**
 * How far a zone sits from the site clock.
 *
 * @param int $minutes Signed minutes ahead of the site.
 */
function world_offset_label( int $minutes ): string {
	if ( 0 === $minutes ) {
		return __( 'Same time', 'team-status' );
	}

	$abs = abs( $minutes );
	$h   = (int) floor( $abs / 60 );
	$m   = $abs % 60;
	if ( $h > 0 && $m > 0 ) {
		$span = sprintf(
			/* translators: 1: hours, 2: minutes */
			__( '%1$dh %2$dm', 'team-status' ),
			$h,
			$m
		);
	} elseif ( $h > 0 ) {
		$span = sprintf(
			/* translators: %d: hours */
			_n( '%d hour', '%d hours', $h, 'team-status' ),
			$h
		);
	} else {
		$span = sprintf(
			/* translators: %d: minutes */
			_n( '%d minute', '%d minutes', $m, 'team-status' ),
			$m
		);
	}

	if ( $minutes > 0 ) {
		return sprintf(
			/* translators: %s: duration like 3 hours */
			__( '%s ahead', 'team-status' ),
			$span
		);
	}

	return sprintf(
		/* translators: %s: duration like 3 hours */
		__( '%s behind', 'team-status' ),
		$span
	);
}

/**
 * One clock per timezone on the team. Sibling of team() so locked row shapes stay exact.
 *
 * @return array<int, array{tz: string, city: string, clock: string, day: string, offset: int, label: string, names: array<int, string>}>
 */
function team_world(): array {
	$site   = wp_timezone();
	$groups = array();
	foreach ( team() as $person ) {
		$id      = (int) $person['id'];
		$tz_name = person_timezone_name( $id );
		if ( isset( $groups[ $tz_name ] ) ) {
			$groups[ $tz_name ]['names'][] = (string) $person['name'];
			continue;
		}

		$zone     = person_timezone( $id );
		$now      = new \DateTimeImmutable( 'now', $zone );
		$site_now = new \DateTimeImmutable( 'now', $site );
		$offset   = (int) round( ( $now->getOffset() - $site_now->getOffset() ) / 60 );

		$groups[ $tz_name ] = array(
			'tz'     => $tz_name,
			'city'   => world_city( $tz_name ),
			'clock'  => $now->format( 'H:i' ),
			'day'    => $now->format( 'D' ),
			'offset' => $offset,
			'label'  => world_offset_label( $offset ),
			'names'  => array( (string) $person['name'] ),
		);
	}

	$out = array_values( $groups );
	usort(
		$out,
		static function ( array $a, array $b ): int {
			if ( $a['offset'] !== $b['offset'] ) {
				return $a['offset'] < $b['offset'] ? -1 : 1;
			}
			return strcasecmp( $a['tz'], $b['tz'] );
		}
	);
	return $out;
}

/**
 * Online and interruptible: not DND, idle, OOO, off hours, or a heads-down status.
 *
 * @param int $user_id User ID.
 */
function is_free_now( int $user_id ): bool {
	if ( ! is_online( $user_id ) ) {
		return false;
	}
	if ( is_dnd( $user_id ) || is_idle( $user_id ) || is_ooo( $user_id ) ) {
		return false;
	}
	if ( person_off_hours( $user_id ) ) {
		return false;
	}

	$key  = get_status( $user_id )['key'];
	$busy = array( 'focus', 'call', 'meeting', 'deepwork' );
	return ! in_array( $key, $busy, true );
}

/**
 * People who can be interrupted right now. Sibling of team() so locked row shapes stay exact.
 *
 * @return array<int, array{id: int, name: string, emoji: string, label: string}>
 */
function team_free(): array {
	$out = array();
	foreach ( team() as $person ) {
		$id = (int) $person['id'];
		if ( ! is_free_now( $id ) ) {
			continue;
		}
		$status = get_status( $id );
		$out[]  = array(
			'id'    => $id,
			'name'  => (string) $person['name'],
			'emoji' => $status['emoji'],
			'label' => $status['label'],
		);
	}
	return $out;
}

/**
 * HH:MM for overlap bounds. 1440 is the end of the day.
 *
 * @param int $mins Minutes past midnight.
 */
function overlap_clock( int $mins ): string {
	if ( $mins >= 1440 ) {
		return '24:00';
	}
	if ( $mins < 0 ) {
		return '00:00';
	}
	return sprintf( '%02d:%02d', intdiv( $mins, 60 ), $mins % 60 );
}

/**
 * Shared working hours today. Daytime windows only; OOO and days off do not shrink the rest.
 *
 * @return array{from: string, to: string, from_mins: int, to_mins: int, count: int, people: array<int, array{id: int, name: string}>}
 */
function team_overlap(): array {
	return team_overlap_on( site_day() );
}

/**
 * Shared working hours on one calendar day. Holidays, OOO, and days off skip that person.
 *
 * @param string $day Y-m-d in the site timezone.
 * @return array{from: string, to: string, from_mins: int, to_mins: int, count: int, people: array<int, array{id: int, name: string}>}
 */
function team_overlap_on( string $day ): array {
	$empty  = array(
		'from'      => '',
		'to'        => '',
		'from_mins' => -1,
		'to_mins'   => -1,
		'count'     => 0,
		'people'    => array(),
	);
	$parsed = parse_day( $day );
	if ( ! $parsed ) {
		return $empty;
	}
	$key = $parsed->format( 'Y-m-d' );
	if ( is_holiday( $key ) ) {
		return $empty;
	}
	$w     = (int) $parsed->format( 'w' );
	$start = 0;
	$end   = 1440;
	$used  = array();
	foreach ( team() as $person ) {
		$id = (int) $person['id'];
		if ( ooo_covers_day( current_ooo( $id ), $key ) ) {
			continue;
		}
		$win = person_hours_window( $id, $w );
		if ( $win['off_all_day'] || ! $win['has'] ) {
			continue;
		}
		if ( $win['from_mins'] > $win['to_mins'] ) {
			continue;
		}
		if ( $win['from_mins'] < $win['to_mins'] ) {
			if ( $win['from_mins'] > $start ) {
				$start = $win['from_mins'];
			}
			if ( $win['to_mins'] < $end ) {
				$end = $win['to_mins'];
			}
		}
		$used[] = array(
			'id'   => $id,
			'name' => (string) $person['name'],
		);
	}
	if ( count( $used ) < 2 || $start >= $end ) {
		return $empty;
	}

	return array(
		'from'      => overlap_clock( $start ),
		'to'        => overlap_clock( $end ),
		'from_mins' => $start,
		'to_mins'   => $end,
		'count'     => count( $used ),
		'people'    => $used,
	);
}

/**
 * Shared hours for each day of the current calendar week. Sibling of team().
 *
 * @return array<int, array{day: string, from: string, to: string, from_mins: int, to_mins: int, count: int, people: array<int, array{id: int, name: string}>}>
 */
function team_week_overlap(): array {
	$out = array();
	foreach ( week_day_keys() as $day ) {
		$row        = team_overlap_on( $day );
		$row['day'] = $day;
		$out[]      = $row;
	}
	return $out;
}

/**
 * One availability cell for a teammate on a calendar day.
 *
 * @param int                              $user_id  User ID.
 * @param string                           $day      Y-m-d.
 * @param array<int, string>               $holidays Holiday dates.
 * @param array<int, array<string, mixed>> $shifts   duty_shifts() rows.
 * @return array{day: string, kind: string, label: string, duty: bool}
 */
function person_avail_cell( int $user_id, string $day, array $holidays, array $shifts ): array {
	$tz   = wp_timezone();
	$when = \DateTimeImmutable::createFromFormat( 'Y-m-d H:i:s', $day . ' 12:00:00', $tz );
	$w    = $when ? (int) $when->format( 'w' ) : 0;
	$duty = false;
	foreach ( $shifts as $shift ) {
		if ( $user_id === (int) $shift['user'] && duty_covers_day( $shift, $day ) ) {
			$duty = true;
			break;
		}
	}

	$cell = array(
		'day'   => $day,
		'kind'  => 'open',
		'label' => '',
		'duty'  => $duty,
	);
	if ( in_array( $day, $holidays, true ) ) {
		$cell['kind']  = 'holiday';
		$cell['label'] = __( 'Holiday', 'team-status' );
		return $cell;
	}
	if ( ooo_covers_day( current_ooo( $user_id ), $day ) ) {
		$cell['kind']  = 'ooo';
		$cell['label'] = __( 'OOO', 'team-status' );
		return $cell;
	}

	$win = person_hours_window( $user_id, $w );
	if ( $win['off_all_day'] ) {
		$cell['kind']  = 'off';
		$cell['label'] = __( 'Off', 'team-status' );
		return $cell;
	}
	if ( $win['has'] ) {
		$cell['kind']  = 'work';
		$cell['label'] = $win['from'] === $win['to'] ? __( 'All day', 'team-status' ) : $win['from'] . '–' . $win['to'];
		return $cell;
	}

	return $cell;
}

/**
 * Who is in each day this calendar week. Sibling of team() so locked row shapes stay exact.
 *
 * @return array<int, array{id: int, name: string, days: array<int, array{day: string, kind: string, label: string, duty: bool}>}>
 */
function team_avail(): array {
	$days     = week_day_keys();
	$holidays = holidays();
	$shifts   = duty_shifts();
	$out      = array();
	foreach ( team() as $person ) {
		$id    = (int) $person['id'];
		$cells = array();
		foreach ( $days as $day ) {
			$cells[] = person_avail_cell( $id, $day, $holidays, $shifts );
		}
		$out[] = array(
			'id'   => $id,
			'name' => (string) $person['name'],
			'days' => $cells,
		);
	}

	return $out;
}

/**
 * Escape text for an iCalendar quoted value.
 *
 * @param string $value Raw text.
 */
function ical_text( string $value ): string {
	$value = str_replace( '\\', '\\\\', $value );
	$value = str_replace( array( ';', ',', "\r\n", "\n", "\r" ), array( '\\;', '\\,', '\\n', '\\n', '\\n' ), $value );
	return $value;
}

/**
 * Fold a content line at 75 octets.
 *
 * @param string $line One ICS line.
 */
function ical_fold( string $line ): string {
	if ( strlen( $line ) <= 75 ) {
		return $line;
	}

	$out  = substr( $line, 0, 75 );
	$rest = substr( $line, 75 );
	while ( '' !== $rest ) {
		$chunk = substr( $rest, 0, 74 );
		$out  .= "\r\n " . $chunk;
		$rest  = substr( $rest, strlen( $chunk ) );
	}

	return $out;
}

/**
 * UTC stamp YmdTHisZ.
 *
 * @param int $at Unix time.
 */
function ical_utc( int $at ): string {
	$dt = ( new \DateTimeImmutable( '@' . $at ) )->setTimezone( new \DateTimeZone( 'UTC' ) );
	return $dt->format( 'Ymd\THis\Z' );
}

/**
 * One VEVENT as ICS lines. Sibling of team().
 *
 * @param string $uid         Unique id.
 * @param string $stamp       DTSTAMP UTC.
 * @param string $start       DTSTART value with params.
 * @param string $end         DTEND value with params.
 * @param string $summary     Title.
 * @param string $description Body.
 * @return array<int, string>
 */
function ical_event( string $uid, string $stamp, string $start, string $end, string $summary, string $description ): array {
	$lines = array(
		'BEGIN:VEVENT',
		'UID:' . $uid,
		'DTSTAMP:' . $stamp,
		$start,
		$end,
		'SUMMARY:' . ical_text( $summary ),
	);
	if ( '' !== $description ) {
		$lines[] = 'DESCRIPTION:' . ical_text( $description );
	}
	$lines[] = 'END:VEVENT';
	return $lines;
}

/**
 * Team out-of-office ranges and upcoming scheduled statuses as VEVENT lines.
 *
 * @return array<int, array<int, string>>
 */
function calendar_events(): array {
	$stamp  = ical_utc( time() );
	$events = array();
	foreach ( team() as $person ) {
		$id   = (int) $person['id'];
		$name = (string) $person['name'];
		$ooo  = current_ooo( $id );
		if ( array() !== $ooo ) {
			$from = \DateTimeImmutable::createFromFormat( 'Y-m-d', (string) $ooo['from'], wp_timezone() );
			$to   = \DateTimeImmutable::createFromFormat( 'Y-m-d', (string) $ooo['to'], wp_timezone() );
			if ( $from && $to ) {
				$desc = isset( $ooo['note'] ) ? (string) $ooo['note'] : '';
				if ( ! empty( $ooo['cover'] ) ) {
					$cover = teammate_name( absint( $ooo['cover'] ) );
					if ( '' !== $cover ) {
						$desc = trim(
							$desc . "\n" . sprintf(
								/* translators: %s: teammate name */
								__( 'Covered by %s', 'team-status' ),
								$cover
							)
						);
					}
				}
				$events[] = ical_event(
					'ooo-' . $id . '-' . $from->format( 'Ymd' ) . '@team-status',
					$stamp,
					'DTSTART;VALUE=DATE:' . $from->format( 'Ymd' ),
					'DTEND;VALUE=DATE:' . $to->modify( '+1 day' )->format( 'Ymd' ),
					sprintf(
						/* translators: %s: teammate name */
						__( '%s: Out of office', 'team-status' ),
						$name
					),
					$desc
				);
			}
		}

		foreach ( upcoming_plans( $id ) as $plan ) {
			$at = isset( $plan['at'] ) ? (int) $plan['at'] : 0;
			if ( $at <= time() ) {
				continue;
			}
			$mins = isset( $plan['minutes'] ) ? (int) $plan['minutes'] : 0;
			if ( $mins < 1 ) {
				$mins = 30;
			}
			$start    = ical_utc( $at );
			$end      = ical_utc( $at + ( $mins * 60 ) );
			$label    = trim( ( isset( $plan['emoji'] ) ? (string) $plan['emoji'] : '' ) . ' ' . ( isset( $plan['label'] ) ? (string) $plan['label'] : '' ) );
			$events[] = ical_event(
				'plan-' . $id . '-' . $at . '@team-status',
				$stamp,
				'DTSTART:' . $start,
				'DTEND:' . $end,
				trim( $name . ': ' . $label ),
				isset( $plan['note'] ) ? (string) $plan['note'] : ''
			);
		}
	}

	foreach ( holidays() as $day ) {
		$from = parse_day( $day );
		if ( ! $from ) {
			continue;
		}
		$events[] = ical_event(
			'holiday-' . $from->format( 'Ymd' ) . '@team-status',
			$stamp,
			'DTSTART;VALUE=DATE:' . $from->format( 'Ymd' ),
			'DTEND;VALUE=DATE:' . $from->modify( '+1 day' )->format( 'Ymd' ),
			__( 'Team holiday', 'team-status' ),
			''
		);
	}

	foreach ( duty_shifts() as $shift ) {
		$from = parse_day( (string) $shift['from'] );
		$to   = parse_day( (string) $shift['to'] );
		if ( ! $from || ! $to ) {
			continue;
		}
		$events[] = ical_event(
			'duty-' . (int) $shift['user'] . '-' . $from->format( 'Ymd' ) . '@team-status',
			$stamp,
			'DTSTART;VALUE=DATE:' . $from->format( 'Ymd' ),
			'DTEND;VALUE=DATE:' . $to->modify( '+1 day' )->format( 'Ymd' ),
			sprintf(
				/* translators: %s: teammate name */
				__( '%s: On call', 'team-status' ),
				(string) $shift['name']
			),
			''
		);
	}

	return $events;
}

/**
 * iCalendar document of the team’s out-of-office, holidays, on-call, and scheduled statuses.
 */
function calendar_ics(): string {
	$lines = array(
		'BEGIN:VCALENDAR',
		'VERSION:2.0',
		'PRODID:-//One Night//Team Status//EN',
		'CALSCALE:GREGORIAN',
		'METHOD:PUBLISH',
		'X-WR-CALNAME:' . ical_text( __( 'Team Status', 'team-status' ) ),
	);
	foreach ( calendar_events() as $event ) {
		foreach ( $event as $line ) {
			$lines[] = $line;
		}
	}
	$lines[] = 'END:VCALENDAR';
	$out     = array();
	foreach ( $lines as $line ) {
		$out[] = ical_fold( $line );
	}

	return implode( "\r\n", $out ) . "\r\n";
}

/**
 * People asking to be interrupted. Sibling of team() so locked row shapes stay exact.
 *
 * @return array<int, array{id: int, name: string, emoji: string, label: string}>
 */
function team_help(): array {
	$out = array();
	foreach ( team() as $person ) {
		$id = (int) $person['id'];
		if ( ! needs_help( $id ) ) {
			continue;
		}
		$status = get_status( $id );
		$out[]  = array(
			'id'    => $id,
			'name'  => (string) $person['name'],
			'emoji' => $status['emoji'],
			'label' => $status['label'],
		);
	}
	return $out;
}

/**
 * People who asked to stay quiet and whose hours have ended. Sibling of team().
 *
 * @return array<string, array{quiet: bool}>
 */
function team_quiet(): array {
	$rows = array();
	foreach ( team() as $person ) {
		if ( ! $person['online'] ) {
			continue;
		}
		$id = (int) $person['id'];
		if ( ! is_quiet( $id ) ) {
			continue;
		}
		$rows[ (string) $id ] = array(
			'quiet' => true,
		);
	}
	return $rows;
}

/**
 * Return times for teammates who are out, on a timer, or off hours. Sibling of team().
 *
 * @return array<string, array{label: string, at: int, kind: string}>
 */
function team_backs(): array {
	$out = array();
	foreach ( team() as $person ) {
		$id   = (int) $person['id'];
		$back = person_back( $id );
		if ( '' === $back['label'] ) {
			continue;
		}
		$out[ (string) $id ] = array(
			'label' => $back['label'],
			'at'    => $back['at'],
			'kind'  => $back['kind'],
		);
	}
	return $out;
}

/**
 * Strip rows for people with a known return time.
 *
 * @return array<int, array{id: int, name: string, emoji: string, label: string}>
 */
function team_back_rows(): array {
	$out = array();
	foreach ( team() as $person ) {
		$id   = (int) $person['id'];
		$back = person_back( $id );
		if ( '' === $back['label'] ) {
			continue;
		}
		$status = get_status( $id );
		$out[]  = array(
			'id'    => $id,
			'name'  => (string) $person['name'],
			'emoji' => $status['emoji'],
			'label' => $back['label'],
		);
	}
	return $out;
}

/**
 * Last-seen unix time: heartbeat stamp, or the logout time stored in choice.
 *
 * @param int $user_id User ID.
 */
function last_seen_stamp( int $user_id ): int {
	$seen = (int) get_user_meta( $user_id, META_SEEN, true );
	if ( $seen > 0 ) {
		return $seen;
	}

	$stored = read_choice( $user_id );
	return isset( $stored['last'] ) ? absint( $stored['last'] ) : 0;
}

/**
 * @param int $stamp Unix time.
 */
function seen_label( int $stamp ): string {
	if ( $stamp <= 0 ) {
		return '';
	}

	return sprintf(
		/* translators: %s: human time difference, e.g. 5 minutes */
		__( 'Last seen %s ago', 'team-status' ),
		human_time_diff( $stamp )
	);
}

/**
 * Last-seen phrases for offline teammates. Sibling of team() so locked row shapes stay exact.
 *
 * @return array<string, string>
 */
function team_seen(): array {
	$seen = array();
	foreach ( team() as $person ) {
		if ( $person['online'] ) {
			continue;
		}
		$label = seen_label( last_seen_stamp( (int) $person['id'] ) );
		if ( '' !== $label ) {
			$seen[ (string) $person['id'] ] = $label;
		}
	}
	return $seen;
}

/**
 * @param int $user_id User ID.
 * @return array{title: string, id?: int}|array{}
 */
function screen_for_viewer( int $user_id ): array {
	$stored  = read_choice( $user_id );
	$post_id = isset( $stored['screen'] ) ? absint( $stored['screen'] ) : 0;
	if ( $post_id <= 0 ) {
		return array();
	}

	$post = get_post( $post_id );
	if ( ! $post instanceof \WP_Post ) {
		return array();
	}
	if ( in_array( $post->post_status, array( 'trash', 'auto-draft' ), true ) ) {
		return array();
	}

	if ( ! current_user_can( 'read_post', $post_id ) ) {
		return array(
			'title' => __( 'a post', 'team-status' ),
		);
	}

	$title = wp_strip_all_tags( get_the_title( $post ) );
	$title = html_entity_decode( $title, ENT_QUOTES, 'UTF-8' );
	if ( '' === $title ) {
		$title = __( '(no title)', 'team-status' );
	}

	return array(
		'id'    => $post_id,
		'title' => $title,
	);
}

/**
 * A normal wp-admin load by a participant counts as being here.
 */
function mark_seen_on_admin(): void {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return;
	}
	apply_due_plan( get_current_user_id() );
	mark_seen( get_current_user_id() );
}

/**
 * Heartbeat from a participant refreshes last-seen and returns the team. Everyone else is ignored.
 *
 * @param array $response Heartbeat response.
 * @param array $data     Data sent from the browser.
 * @return array
 */
function heartbeat_received( $response, $data ) {
	if ( empty( $data['team_status'] ) ) {
		return $response;
	}
	if ( ! current_user_can( 'edit_posts' ) ) {
		return $response;
	}

	mark_seen( get_current_user_id() );
	apply_due_plans();
	apply_due_ooos();
	apply_due_standups();
	apply_due_duty();
	$payload = $data['team_status'];
	if ( is_array( $payload ) && array_key_exists( 'post', $payload ) ) {
		set_screen( get_current_user_id(), absint( $payload['post'] ) );
	}

	$response['team_status'] = array(
		'team'       => team(),
		'clocks'     => team_clocks(),
		'flags'      => team_flags(),
		'history'    => status_history( get_current_user_id() ),
		'screens'    => team_screens(),
		'times'      => team_times(),
		'seen'       => team_seen(),
		'plan'       => current_plan( get_current_user_id() ),
		'queue'      => current_queue( get_current_user_id() ),
		'week'       => team_week(),
		'cheers'     => team_cheers(),
		'ooo'        => (object) team_ooo(),
		'oooWeek'    => team_week_ooo(),
		'planWeek'   => team_week_plans(),
		'monthOoo'   => team_month_ooo(),
		'monthPlans' => team_month_plans(),
		'places'     => (object) team_places(),
		'squads'     => (object) team_squads(),
		'skills'     => (object) team_skills(),
		'blocks'     => (object) team_blocks(),
		'where'      => team_where(),
		'pairs'      => (object) team_pairs(),
		'standups'   => (object) team_standups(),
		'drives'     => (object) team_drives(),
		'inbox'      => (object) inbox_payload( get_current_user_id() ),
		'setup'      => (object) setup_state( get_current_user_id() ),
		'free'       => team_free(),
		'help'       => team_help(),
		'quiet'      => (object) team_quiet(),
		'wantsQuiet' => wants_quiet( get_current_user_id() ),
		'routines'   => (object) routines_payload( get_current_user_id() ),
		'backs'      => (object) team_backs(),
		'overlap'    => (object) team_overlap(),
		'holidays'   => holidays(),
		'meet'       => team_week_overlap(),
		'duty'       => duty_shifts(),
		'avail'      => team_avail(),
		'rooms'      => team_rooms(),
		'bulletin'   => (object) bulletin(),
	);
	return $response;
}

/**
 * Logging out must drop last-seen so the person is offline at once, not after 180 seconds.
 *
 * @param int $user_id User ID WordPress is logging out.
 */
function mark_offline_on_logout( $user_id ): void {
	$id     = (int) $user_id;
	$stored = read_choice( $id );
	if ( array() === $stored ) {
		$stored = array(
			'key'     => 'around',
			'note'    => '',
			'expires' => 0,
		);
	}
	$stored['last'] = time();
	update_user_meta( $id, META_CHOICE, $stored );
	delete_user_meta( $id, META_SEEN );
}

add_action( 'admin_init', __NAMESPACE__ . '\\mark_seen_on_admin' );
add_filter( 'heartbeat_received', __NAMESPACE__ . '\\heartbeat_received', 10, 2 );
add_action( 'wp_logout', __NAMESPACE__ . '\\mark_offline_on_logout' );
add_action( 'added_user_meta', __NAMESPACE__ . '\\forget_team_list_on_meta', 10, 3 );
add_action( 'updated_user_meta', __NAMESPACE__ . '\\forget_team_list_on_meta', 10, 3 );
add_action( 'deleted_user_meta', __NAMESPACE__ . '\\forget_team_list_on_meta', 10, 3 );
