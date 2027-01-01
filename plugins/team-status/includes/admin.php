<?php
/**
 * Admin bar, dashboard widget, users column and assets.
 *
 * @package OneNight\TeamStatus
 */

namespace OneNight\TeamStatus;

defined( 'ABSPATH' ) || exit;

/**
 * How many teammates are online right now.
 */
function online_count(): int {
	$count = 0;
	foreach ( team() as $person ) {
		if ( $person['online'] ) {
			++$count;
		}
	}
	return $count;
}

/**
 * First character of a name part, multibyte-safe when mbstring is present.
 *
 * @param string $part One word of a display name.
 */
function first_letter( string $part ): string {
	if ( function_exists( 'mb_substr' ) && function_exists( 'mb_strtoupper' ) ) {
		return mb_strtoupper( mb_substr( $part, 0, 1 ) );
	}
	return strtoupper( substr( $part, 0, 1 ) );
}

/**
 * Two-letter initials for a local avatar that never hits Gravatar.
 *
 * @param string $name Display name.
 */
function initials( string $name ): string {
	$parts = preg_split( '/\s+/u', trim( $name ) );
	if ( ! is_array( $parts ) || '' === $parts[0] ) {
		return '?';
	}

	$letters = first_letter( $parts[0] );
	if ( isset( $parts[1] ) && '' !== $parts[1] ) {
		$letters .= first_letter( $parts[1] );
	} elseif ( function_exists( 'mb_substr' ) && function_exists( 'mb_strtoupper' ) && function_exists( 'mb_strlen' ) && mb_strlen( $parts[0] ) > 1 ) {
		$letters .= mb_strtoupper( mb_substr( $parts[0], 1, 1 ) );
	} elseif ( strlen( $parts[0] ) > 1 ) {
		$letters .= strtoupper( substr( $parts[0], 1, 1 ) );
	}

	return $letters;
}

/**
 * Stable hue so the same person keeps the same avatar colour.
 *
 * @param int $user_id User ID.
 */
function avatar_hue( int $user_id ): int {
	return ( $user_id * 47 ) % 360;
}

/**
 * Translated primary role label for sorting and display. Empty when the user vanished.
 *
 * @param int $user_id User ID.
 */
function person_role( int $user_id ): string {
	$user = get_userdata( $user_id );
	if ( ! $user || empty( $user->roles[0] ) ) {
		return '';
	}

	$names = wp_roles()->get_names();
	$role  = $user->roles[0];
	if ( isset( $names[ $role ] ) ) {
		return translate_user_role( $names[ $role ] );
	}
	return $role;
}

/**
 * Inline SVG mark for the admin-bar hub. Static markup, not user content.
 */
function hub_icon_svg(): string {
	return '<svg class="ts-hub-icon" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><circle cx="9" cy="8" r="3.2" fill="currentColor"/><circle cx="16.2" cy="9.2" r="2.4" fill="currentColor" opacity=".75"/><path d="M3.6 18.2c.4-3 2.6-4.7 5.4-4.7s5 1.7 5.4 4.7" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="M14.2 17.6c.3-2 1.7-3.2 3.6-3.2 1.5 0 2.7.7 3.3 1.9" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" opacity=".75"/></svg>';
}

/**
 * Admin bar node id becomes #wp-admin-bar-team-status. top-secondary keeps it visible on a 390px screen.
 *
 * @param \WP_Admin_Bar $wp_admin_bar Admin bar.
 */
function add_admin_bar( $wp_admin_bar ): void {
	if ( ! is_admin() || ! current_user_can( 'edit_posts' ) ) {
		return;
	}

	$status    = get_status( get_current_user_id() );
	$count     = online_count();
	$hub_class = 'ts-hub';
	if ( needs_help( get_current_user_id() ) ) {
		$hub_class .= ' ts-hub-help';
	} elseif ( is_dnd( get_current_user_id() ) ) {
		$hub_class .= ' ts-hub-dnd';
	} elseif ( is_quiet( get_current_user_id() ) ) {
		$hub_class .= ' ts-hub-quiet';
	}
	if ( is_on_duty( get_current_user_id() ) ) {
		$hub_class .= ' ts-hub-duty';
	}
	$title = '<span class="' . esc_attr( $hub_class ) . '">'
		. '<span class="ts-hub-mark">'
		. hub_icon_svg()
		. '<span class="ts-hub-dot" aria-hidden="true"></span>'
		. '</span>'
		. '<span class="ts-hub-count" data-ts-online-count>' . esc_html( (string) $count ) . '</span>'
		. '<span class="ts-hub-status">' . esc_html( $status['emoji'] . ' ' . $status['label'] ) . '</span>'
		. '<span class="ts-hub-clock" data-ts-countdown data-ts-expires="' . esc_attr( (string) $status['expires'] ) . '" hidden></span>'
		. '</span>';

	$wp_admin_bar->add_node(
		array(
			'id'     => 'team-status',
			'parent' => 'top-secondary',
			'title'  => $title,
			'href'   => '#team-status-panel',
			'meta'   => array(
				'class' => 'ts-hub-node',
			),
		)
	);
}

/**
 * One person card used by the widget and the hub panel.
 *
 * @param array{id: int, name: string, online: bool, emoji: string, label: string, note: string} $person Team row.
 */
function render_person_card( array $person ): void {
	$online       = $person['online'] ? '1' : '0';
	$dnd          = $person['online'] && is_dnd( (int) $person['id'] );
	$quiet        = $person['online'] && is_quiet( (int) $person['id'] );
	$ooo          = is_ooo( (int) $person['id'] );
	$help         = needs_help( (int) $person['id'] );
	$duty         = is_on_duty( (int) $person['id'] );
	$place_text   = place_text( (int) $person['id'] );
	$pair_text    = pair_text( (int) $person['id'] );
	$squad_text   = squad_text( (int) $person['id'] );
	$skill_text   = skill_text( (int) $person['id'] );
	$room_text    = room_text( (int) $person['id'] );
	$standup_text = current_standup( (int) $person['id'] );
	$drive_text   = drive_text( (int) $person['id'] );
	$block_text   = block_text( (int) $person['id'] );
	$back_text    = person_back( (int) $person['id'] )['label'];
	$is_you       = get_current_user_id() === (int) $person['id'];
	$extra        = '';
	if ( $dnd ) {
		$extra .= ' ts-dnd';
	}
	if ( $quiet ) {
		$extra .= ' ts-quiet-card';
	}
	if ( $ooo ) {
		$extra .= ' ts-ooo';
	}
	if ( $help ) {
		$extra .= ' ts-help-card';
	}
	if ( '' !== $block_text ) {
		$extra .= ' ts-block-card';
	}
	if ( $duty ) {
		$extra .= ' ts-duty-card';
	}
	if ( '' !== $room_text ) {
		$extra .= ' ts-room-card';
	}
	if ( $is_you ) {
		$extra .= ' ts-you';
	}
	?>
	<div
		class="ts-card<?php echo esc_attr( $extra ); ?>"
		data-team-user="<?php echo esc_attr( (string) $person['id'] ); ?>"
		data-online="<?php echo esc_attr( $online ); ?>"
		data-ts-name="<?php echo esc_attr( $person['name'] ); ?>"
		data-ts-role="<?php echo esc_attr( person_role( (int) $person['id'] ) ); ?>"
		data-ts-dnd="<?php echo $dnd ? '1' : '0'; ?>"
		data-ts-quiet="<?php echo $quiet ? '1' : '0'; ?>"
		data-ts-ooo="<?php echo $ooo ? '1' : '0'; ?>"
		data-ts-help="<?php echo $help ? '1' : '0'; ?>"
		data-ts-duty="<?php echo $duty ? '1' : '0'; ?>"
		data-ts-squad="<?php echo esc_attr( current_squad( (int) $person['id'] ) ); ?>"
		data-ts-skills="<?php echo esc_attr( implode( ' ', current_skills( (int) $person['id'] ) ) ); ?>"
	>
		<span class="ts-avatar" style="--ts-hue: <?php echo esc_attr( (string) avatar_hue( (int) $person['id'] ) ); ?>" aria-hidden="true">
			<?php echo esc_html( initials( $person['name'] ) ); ?>
			<span class="ts-presence"></span>
		</span>
		<span class="ts-card-body">
			<span class="ts-card-head">
				<span class="team-status-name ts-card-name"><?php echo esc_html( $person['name'] ); ?></span>
				<?php if ( $is_you ) : ?>
					<span class="ts-you-badge"><?php esc_html_e( 'You', 'team-status' ); ?></span>
				<?php endif; ?>
			</span>
			<?php
			$when = array(
				'tz'    => person_timezone_name( (int) $person['id'] ),
				'clock' => person_clock( (int) $person['id'] ),
				'off'   => person_off_hours( (int) $person['id'] ),
			);
			?>
			<span class="ts-card-when" data-ts-tz="<?php echo esc_attr( $when['tz'] ); ?>">
				<span class="ts-card-clock"><?php echo esc_html( $when['clock'] ); ?></span>
				<span class="ts-off-hours"<?php echo $when['off'] ? '' : ' hidden'; ?>><?php esc_html_e( 'Off hours', 'team-status' ); ?></span>
			</span>
			<span class="ts-card-meta">
				<span class="team-status-emoji"><?php echo esc_html( $person['emoji'] ); ?></span>
				<span class="team-status-label"><?php echo esc_html( $person['label'] ); ?></span>
				<span class="ts-dnd-badge" <?php echo $dnd ? '' : 'hidden'; ?>><?php esc_html_e( 'DND', 'team-status' ); ?></span>
				<span class="ts-quiet-badge" <?php echo $quiet ? '' : 'hidden'; ?>><?php esc_html_e( 'Quiet', 'team-status' ); ?></span>
				<span class="ts-help-badge" <?php echo $help ? '' : 'hidden'; ?>><?php esc_html_e( 'Help', 'team-status' ); ?></span>
				<span class="ts-duty-badge" <?php echo $duty ? '' : 'hidden'; ?>><?php esc_html_e( 'On call', 'team-status' ); ?></span>
				<span class="ts-ooo-badge" <?php echo $ooo ? '' : 'hidden'; ?>><?php esc_html_e( 'OOO', 'team-status' ); ?></span>
				<span class="ts-place-badge" <?php echo '' !== $place_text ? '' : 'hidden'; ?>><?php echo esc_html( $place_text ); ?></span>
				<span class="ts-squad-badge" <?php echo '' !== $squad_text ? '' : 'hidden'; ?>><?php echo esc_html( $squad_text ); ?></span>
				<span class="ts-skill-badge" <?php echo '' !== $skill_text ? '' : 'hidden'; ?>><?php echo esc_html( $skill_text ); ?></span>
				<span class="ts-pair-badge" <?php echo '' !== $pair_text ? '' : 'hidden'; ?>><?php echo esc_html( $pair_text ); ?></span>
				<span class="ts-room-badge" <?php echo '' !== $room_text ? '' : 'hidden'; ?>><?php echo esc_html( $room_text ); ?></span>
				<span class="ts-block-badge" <?php echo '' !== $block_text ? '' : 'hidden'; ?>><?php esc_html_e( 'Blocked', 'team-status' ); ?></span>
			</span>
			<?php
			$expires = 0;
			if ( $person['online'] ) {
				$expires = get_status( (int) $person['id'] )['expires'];
			}
			?>
			<?php if ( '' !== $person['note'] ) : ?>
				<span class="team-status-note ts-card-note"><?php echo esc_html( $person['note'] ); ?></span>
			<?php else : ?>
				<span class="team-status-note ts-card-note" hidden></span>
			<?php endif; ?>
			<span class="ts-card-standup" <?php echo '' !== $standup_text ? '' : 'hidden'; ?>><?php echo esc_html( $standup_text ); ?></span>
			<span class="ts-card-drive" <?php echo '' !== $drive_text ? '' : 'hidden'; ?>><?php echo esc_html( $drive_text ); ?></span>
			<span class="ts-card-block" <?php echo '' !== $block_text ? '' : 'hidden'; ?>><?php echo esc_html( $block_text ); ?></span>
			<?php
			$screen = array();
			if ( $person['online'] ) {
				$screen = screen_for_viewer( (int) $person['id'] );
			}
			if ( $screen ) {
				echo '<span class="ts-card-editing">';
				echo esc_html(
					sprintf(
						/* translators: %s: post title */
						__( 'Editing %s', 'team-status' ),
						$screen['title']
					)
				);
				echo '</span>';
			} else {
				echo '<span class="ts-card-editing" hidden></span>';
			}
			$seen_text = ( '1' !== $online ) ? seen_label( last_seen_stamp( (int) $person['id'] ) ) : '';
			if ( '' !== $seen_text ) {
				echo '<span class="ts-card-seen">' . esc_html( $seen_text ) . '</span>';
			} else {
				echo '<span class="ts-card-seen" hidden></span>';
			}
			$cover_text    = cover_label_for( (int) $person['id'] );
			$handover_text = handover_label_for( (int) $person['id'] );
			if ( '' !== $cover_text ) {
				echo '<span class="ts-cover">' . esc_html( $cover_text ) . '</span>';
			} else {
				echo '<span class="ts-cover" hidden></span>';
			}
			if ( '' !== $handover_text ) {
				echo '<span class="ts-card-handover">' . esc_html( $handover_text ) . '</span>';
			} else {
				echo '<span class="ts-card-handover" hidden></span>';
			}
			if ( '' !== $back_text ) {
				echo '<span class="ts-card-back">' . esc_html( $back_text ) . '</span>';
			} else {
				echo '<span class="ts-card-back" hidden></span>';
			}
			?>
			<span class="ts-countdown" data-ts-countdown data-ts-expires="<?php echo esc_attr( (string) $expires ); ?>" hidden></span>
			<?php render_cheer_controls( $person, $is_you ); ?>
		</span>
	</div>
	<?php
}

/**
 * Incoming reactions and a picker. Keys stay off team() / get_status().
 *
 * @param array{id: int, name: string, online: bool, emoji: string, label: string, note: string} $person Team row.
 * @param bool                                                                                  $is_you Viewer.
 */
function render_cheer_controls( array $person, bool $is_you ): void {
	$tid      = (string) $person['id'];
	$cheers   = team_cheers();
	$incoming = isset( $cheers[ $tid ] ) ? $cheers[ $tid ] : array();
	$mine     = '';
	$me       = get_current_user_id();
	foreach ( $incoming as $row ) {
		if ( $me === (int) $row['id'] ) {
			$mine = $row['key'];
			break;
		}
	}
	?>
	<span class="ts-cheers"<?php echo $incoming ? '' : ' hidden'; ?>>
		<?php foreach ( $incoming as $row ) : ?>
			<span
				class="ts-cheer<?php echo $me === (int) $row['id'] ? ' is-mine' : ''; ?>"
				title="<?php echo esc_attr( $row['name'] ); ?>"
			><?php echo esc_html( $row['emoji'] ); ?></span>
		<?php endforeach; ?>
	</span>
	<?php if ( ! $is_you ) : ?>
		<span class="ts-cheer-bar">
			<button type="button" class="ts-cheer-toggle" aria-expanded="false" aria-label="<?php esc_attr_e( 'React', 'team-status' ); ?>">
				<?php esc_html_e( 'React', 'team-status' ); ?>
			</button>
			<span class="ts-cheer-picks" hidden>
				<?php foreach ( cheer_catalogue() as $key => $emoji ) : ?>
					<button
						type="button"
						data-ts-cheer="<?php echo esc_attr( $key ); ?>"
						aria-pressed="<?php echo $mine === $key ? 'true' : 'false'; ?>"
						aria-label="<?php echo esc_attr( $emoji ); ?>"
					><?php echo esc_html( $emoji ); ?></button>
				<?php endforeach; ?>
			</span>
		</span>
	<?php endif; ?>
	<?php
}

/**
 * Personal 24-hour strip for the hub Status pane. JS refills with textContent.
 */
function render_day_strip(): void {
	$day        = viewer_day();
	$from_mins  = parse_hhmm( $day['from'] );
	$to_mins    = parse_hhmm( $day['to'] );
	$clock_mins = parse_hhmm( $day['clock'] );
	$bits       = array();
	if ( $day['ooo'] ) {
		$bits[] = __( 'OOO', 'team-status' );
	} elseif ( $from_mins < 0 || $to_mins < 0 ) {
		$bits[] = __( 'No hours set', 'team-status' );
	} elseif ( $day['off'] ) {
		$bits[] = __( 'Off hours', 'team-status' );
	} else {
		$bits[] = __( 'In hours', 'team-status' );
	}
	if ( $day['plan'] ) {
		$bits[] = sprintf(
			/* translators: 1: status label, 2: time */
			__( '%1$s at %2$s', 'team-status' ),
			trim( $day['plan']['emoji'] . ' ' . $day['plan']['label'] ),
			wp_date( 'H:i', (int) $day['plan']['at'] )
		);
	}
	$layout       = day_hours_layout( $from_mins, $to_mins );
	$hours_hidden = $layout['hidden'];
	$hours_style  = $layout['hours'];
	$hours2_style = $layout['hours2'];
	$hours2_on    = $layout['split'];
	$now_style    = sprintf( 'left:%.4f%%;', minutes_percent( $clock_mins < 0 ? 0 : $clock_mins ) );
	$plan_on      = false;
	$plan_style   = '';
	if ( $day['plan'] ) {
		$plan_on    = true;
		$plan_stamp = ( new \DateTimeImmutable( '@' . (int) $day['plan']['at'] ) )->setTimezone( person_timezone( get_current_user_id() ) );
		$plan_mins  = ( (int) $plan_stamp->format( 'G' ) * 60 ) + (int) $plan_stamp->format( 'i' );
		$plan_style = sprintf( 'left:%.4f%%;', minutes_percent( $plan_mins ) );
	}
	?>
	<section class="ts-day" id="team-status-day" aria-labelledby="team-status-day-label">
		<h3 class="ts-day-heading" id="team-status-day-label"><?php esc_html_e( 'Your day', 'team-status' ); ?></h3>
		<p class="ts-day-caption" id="team-status-day-caption"><?php echo esc_html( implode( ' · ', $bits ) ); ?></p>
		<div class="ts-day-track" role="presentation">
			<span class="ts-day-hours" id="team-status-day-hours"<?php echo $hours_hidden ? ' hidden' : ''; ?><?php echo $hours_style ? ' style="' . esc_attr( $hours_style ) . '"' : ''; ?>></span>
			<span class="ts-day-hours ts-day-hours-2" id="team-status-day-hours-2"<?php echo $hours2_on ? '' : ' hidden'; ?><?php echo $hours2_style ? ' style="' . esc_attr( $hours2_style ) . '"' : ''; ?>></span>
			<span class="ts-day-ooo-band" id="team-status-day-ooo"<?php echo $day['ooo'] ? '' : ' hidden'; ?>></span>
			<span class="ts-day-plan" id="team-status-day-plan"<?php echo $plan_on ? '' : ' hidden'; ?><?php echo $plan_style ? ' style="' . esc_attr( $plan_style ) . '"' : ''; ?>></span>
			<span class="ts-day-now" id="team-status-day-now" style="<?php echo esc_attr( $now_style ); ?>"></span>
		</div>
		<p class="ts-day-scale" aria-hidden="true">
			<span>00</span><span>06</span><span>12</span><span>18</span><span>24</span>
		</p>
	</section>
	<?php
}

/**
 * One-click status + duration + DND. Hub Status pane only.
 */
function render_scenes(): void {
	?>
	<div class="ts-scenes" id="team-status-scenes">
		<p class="ts-group-label" id="team-status-scenes-label"><?php esc_html_e( 'Scenes', 'team-status' ); ?></p>
		<div class="team-status-choices ts-scene-choices" role="group" aria-labelledby="team-status-scenes-label">
			<?php foreach ( scenes() as $scene_key => $scene ) : ?>
				<button
					type="button"
					data-ts-scene="<?php echo esc_attr( $scene_key ); ?>"
					data-ts-scene-status="<?php echo esc_attr( $scene['status'] ); ?>"
					data-ts-scene-minutes="<?php echo esc_attr( (string) (int) $scene['minutes'] ); ?>"
					data-ts-scene-dnd="<?php echo ! empty( $scene['dnd'] ) ? '1' : '0'; ?>"
				>
					<span class="ts-choice-emoji" aria-hidden="true"><?php echo esc_html( $scene['emoji'] ); ?></span>
					<span class="ts-choice-label"><?php echo esc_html( $scene['label'] ); ?></span>
					<span class="ts-scene-hint"><?php echo esc_html( $scene['hint'] ); ?></span>
				</button>
			<?php endforeach; ?>
		</div>
	</div>
	<?php
}

/**
 * Saved one-click combos. Hub Status pane only; kept off the locked six buttons.
 */
function render_routines(): void {
	$listed = routines_payload( get_current_user_id() );
	$max    = ROUTINE_MAX;
	?>
	<div class="ts-routines" id="team-status-routines">
		<p class="ts-group-label" id="team-status-routines-label"><?php esc_html_e( 'Routines', 'team-status' ); ?></p>
		<div class="ts-routine-slots" role="group" aria-labelledby="team-status-routines-label">
			<?php
			for ( $slot = 0; $slot < $max; $slot++ ) :
				$row = isset( $listed[ $slot ] ) ? $listed[ $slot ] : null;
				?>
				<span class="ts-routine-slot">
					<?php if ( $row ) : ?>
						<button
							type="button"
							data-ts-routine="<?php echo esc_attr( (string) $slot ); ?>"
							data-ts-routine-status="<?php echo esc_attr( $row['status'] ); ?>"
							data-ts-routine-minutes="<?php echo esc_attr( (string) (int) $row['minutes'] ); ?>"
							data-ts-routine-until="<?php echo esc_attr( $row['until'] ); ?>"
							data-ts-routine-dnd="<?php echo ! empty( $row['dnd'] ) ? '1' : '0'; ?>"
						>
							<span class="ts-choice-emoji" aria-hidden="true"><?php echo esc_html( $row['emoji'] ); ?></span>
							<span class="ts-choice-label"><?php echo esc_html( $row['name'] ); ?></span>
						</button>
						<button
							type="button"
							class="ts-routine-clear"
							data-ts-routine-clear="<?php echo esc_attr( (string) $slot ); ?>"
							aria-label="<?php esc_attr_e( 'Clear routine', 'team-status' ); ?>"
						>
							<?php echo esc_html( '×' ); ?>
						</button>
					<?php else : ?>
						<button type="button" data-ts-routine-save="<?php echo esc_attr( (string) $slot ); ?>">
							<?php esc_html_e( 'Save here', 'team-status' ); ?>
						</button>
					<?php endif; ?>
				</span>
			<?php endfor; ?>
		</div>
	</div>
	<?php
}

/**
 * Status filter chips. Hub and Team page share the markup; JS refills with textContent.
 *
 * @param string $wrap_id Element id, unique per surface.
 */
function render_status_chips( string $wrap_id ): void {
	$chips = team_chips();
	?>
	<div class="ts-chips" id="<?php echo esc_attr( $wrap_id ); ?>" data-ts-active="all" role="toolbar" aria-label="<?php esc_attr_e( 'Filter by status', 'team-status' ); ?>">
		<?php foreach ( $chips as $chip ) : ?>
			<button
				type="button"
				data-ts-chip="<?php echo esc_attr( $chip['id'] ); ?>"
				aria-pressed="<?php echo 'all' === $chip['id'] ? 'true' : 'false'; ?>"
			>
				<?php if ( '' !== $chip['emoji'] ) : ?>
					<span class="ts-chip-emoji"><?php echo esc_html( $chip['emoji'] ); ?></span>
				<?php endif; ?>
				<span class="ts-chip-label"><?php echo esc_html( $chip['label'] ); ?></span>
				<span class="ts-chip-count"><?php echo esc_html( (string) $chip['count'] ); ?></span>
			</button>
		<?php endforeach; ?>
	</div>
	<?php
}

/**
 * Squad filter chips. Hub and Team page share the markup.
 *
 * @param string $wrap_id Element id, unique per surface.
 */
function render_squad_chips( string $wrap_id ): void {
	?>
	<div class="ts-chips ts-squad-chips" id="<?php echo esc_attr( $wrap_id ); ?>" data-ts-active="all" role="toolbar" aria-label="<?php esc_attr_e( 'Filter by squad', 'team-status' ); ?>">
		<button type="button" data-ts-squad-chip="all" aria-pressed="true">
			<span class="ts-chip-label"><?php esc_html_e( 'All', 'team-status' ); ?></span>
		</button>
		<?php foreach ( squads() as $key => $meta ) : ?>
			<button type="button" data-ts-squad-chip="<?php echo esc_attr( $key ); ?>" aria-pressed="false">
				<span class="ts-chip-emoji"><?php echo esc_html( $meta['emoji'] ); ?></span>
				<span class="ts-chip-label"><?php echo esc_html( $meta['label'] ); ?></span>
				<span class="ts-chip-count">0</span>
			</button>
		<?php endforeach; ?>
	</div>
	<?php
}

/**
 * Filter the roster by skill. Hub and Team page use distinct ids.
 *
 * @param string $wrap_id Element id.
 */
function render_skill_chips( string $wrap_id ): void {
	?>
	<div class="ts-chips ts-skill-chips" id="<?php echo esc_attr( $wrap_id ); ?>" data-ts-active="all" role="toolbar" aria-label="<?php esc_attr_e( 'Filter by skill', 'team-status' ); ?>">
		<button type="button" data-ts-skill-chip="all" aria-pressed="true">
			<span class="ts-chip-label"><?php esc_html_e( 'All', 'team-status' ); ?></span>
		</button>
		<?php foreach ( skills() as $key => $meta ) : ?>
			<button type="button" data-ts-skill-chip="<?php echo esc_attr( $key ); ?>" aria-pressed="false">
				<span class="ts-chip-emoji"><?php echo esc_html( $meta['emoji'] ); ?></span>
				<span class="ts-chip-label"><?php echo esc_html( $meta['label'] ); ?></span>
				<span class="ts-chip-count">0</span>
			</button>
		<?php endforeach; ?>
	</div>
	<?php
}

/**
 * One 24-hour track per teammate. Hub and Team page share the markup; JS refills with textContent.
 *
 * @param string $wrap_id Element id, unique per surface.
 */
function render_team_days( string $wrap_id ): void {
	$heading_id = $wrap_id . '-label';
	?>
	<aside class="ts-days" id="<?php echo esc_attr( $wrap_id ); ?>" aria-labelledby="<?php echo esc_attr( $heading_id ); ?>">
		<h3 class="ts-days-heading" id="<?php echo esc_attr( $heading_id ); ?>"><?php esc_html_e( 'Team day', 'team-status' ); ?></h3>
		<p class="ts-days-scale" aria-hidden="true">
			<span>00</span><span>06</span><span>12</span><span>18</span><span>24</span>
		</p>
		<ul class="ts-days-list">
			<?php foreach ( team_days() as $row ) : ?>
				<?php
				$id         = (int) $row['id'];
				$layout     = day_hours_layout( parse_hhmm( $row['from'] ), parse_hhmm( $row['to'] ) );
				$clock_mins = parse_hhmm( $row['clock'] );
				$now_style  = sprintf( 'left:%.4f%%;', minutes_percent( $clock_mins < 0 ? 0 : $clock_mins ) );
				$plan_on    = false;
				$plan_style = '';
				if ( $row['plan'] ) {
					$plan_on    = true;
					$plan_stamp = ( new \DateTimeImmutable( '@' . (int) $row['plan']['at'] ) )->setTimezone( person_timezone( $id ) );
					$plan_mins  = ( (int) $plan_stamp->format( 'G' ) * 60 ) + (int) $plan_stamp->format( 'i' );
					$plan_style = sprintf( 'left:%.4f%%;', minutes_percent( $plan_mins ) );
				}
				?>
				<li class="ts-days-row<?php echo get_current_user_id() === $id ? ' ts-you' : ''; ?>" data-team-user="<?php echo esc_attr( (string) $id ); ?>">
					<span class="ts-days-who"><?php echo esc_html( $row['name'] ); ?></span>
					<span class="ts-day-track ts-days-track" dir="ltr" role="presentation">
						<span class="ts-day-hours"<?php echo $layout['hidden'] ? ' hidden' : ''; ?><?php echo $layout['hours'] ? ' style="' . esc_attr( $layout['hours'] ) . '"' : ''; ?>></span>
						<span class="ts-day-hours ts-day-hours-2"<?php echo $layout['split'] ? '' : ' hidden'; ?><?php echo $layout['hours2'] ? ' style="' . esc_attr( $layout['hours2'] ) . '"' : ''; ?>></span>
						<span class="ts-day-ooo-band"<?php echo $row['ooo'] ? '' : ' hidden'; ?>></span>
						<span class="ts-day-plan"<?php echo $plan_on ? '' : ' hidden'; ?><?php echo $plan_style ? ' style="' . esc_attr( $plan_style ) . '"' : ''; ?>></span>
						<span class="ts-day-now" style="<?php echo esc_attr( $now_style ); ?>"></span>
					</span>
				</li>
			<?php endforeach; ?>
		</ul>
	</aside>
	<?php
}

/**
 * Who can be interrupted right now. Hub Team pane and Team page share the markup.
 *
 * @param string $wrap_id Element id, unique per surface.
 */
function render_free( string $wrap_id ): void {
	$rows       = team_free();
	$heading_id = $wrap_id . '-label';
	?>
	<aside class="ts-free" id="<?php echo esc_attr( $wrap_id ); ?>" aria-labelledby="<?php echo esc_attr( $heading_id ); ?>">
		<h3 class="ts-free-heading" id="<?php echo esc_attr( $heading_id ); ?>"><?php esc_html_e( 'Free now', 'team-status' ); ?></h3>
		<ul class="ts-free-list"<?php echo $rows ? '' : ' hidden'; ?>>
			<?php foreach ( $rows as $row ) : ?>
				<li class="ts-free-chip" data-team-user="<?php echo esc_attr( (string) $row['id'] ); ?>">
					<span class="ts-avatar" style="--ts-hue: <?php echo esc_attr( (string) avatar_hue( (int) $row['id'] ) ); ?>" aria-hidden="true">
						<?php echo esc_html( initials( $row['name'] ) ); ?>
						<span class="ts-presence"></span>
					</span>
					<span class="ts-free-name"><?php echo esc_html( $row['name'] ); ?></span>
					<span class="team-status-emoji"><?php echo esc_html( $row['emoji'] ); ?></span>
				</li>
			<?php endforeach; ?>
		</ul>
		<p class="ts-free-empty"<?php echo $rows ? ' hidden' : ''; ?>><?php esc_html_e( 'Nobody is free right now.', 'team-status' ); ?></p>
	</aside>
	<?php
}

/**
 * Shared working hours today. Hub Team pane and Team page share the markup.
 *
 * @param string $wrap_id Element id, unique per surface.
 */
function render_overlap( string $wrap_id ): void {
	$row        = team_overlap();
	$has        = '' !== $row['from'] && '' !== $row['to'];
	$heading_id = $wrap_id . '-label';
	$layout     = day_hours_layout( (int) $row['from_mins'], (int) $row['to_mins'] );
	$range      = '';
	if ( $has ) {
		$range = sprintf(
			/* translators: 1: start time HH:MM, 2: end time HH:MM */
			__( 'Shared hours %1$s–%2$s', 'team-status' ),
			$row['from'],
			$row['to']
		);
	}
	?>
	<aside class="ts-overlap" id="<?php echo esc_attr( $wrap_id ); ?>" aria-labelledby="<?php echo esc_attr( $heading_id ); ?>">
		<h3 class="ts-overlap-heading" id="<?php echo esc_attr( $heading_id ); ?>"><?php esc_html_e( 'Shared hours', 'team-status' ); ?></h3>
		<p class="ts-overlap-range"<?php echo $has ? '' : ' hidden'; ?>><?php echo esc_html( $range ); ?></p>
		<div class="ts-overlap-track" dir="ltr"<?php echo $has ? '' : ' hidden'; ?>>
			<span class="ts-overlap-band"<?php echo $layout['hours'] ? ' style="' . esc_attr( $layout['hours'] ) . '"' : ''; ?>></span>
		</div>
		<ul class="ts-overlap-list"<?php echo $has ? '' : ' hidden'; ?>>
			<?php foreach ( $row['people'] as $person ) : ?>
				<li class="ts-overlap-chip" data-team-user="<?php echo esc_attr( (string) $person['id'] ); ?>">
					<span class="ts-avatar" style="--ts-hue: <?php echo esc_attr( (string) avatar_hue( (int) $person['id'] ) ); ?>" aria-hidden="true">
						<?php echo esc_html( initials( $person['name'] ) ); ?>
						<span class="ts-presence"></span>
					</span>
					<span class="ts-overlap-name"><?php echo esc_html( $person['name'] ); ?></span>
				</li>
			<?php endforeach; ?>
		</ul>
		<p class="ts-overlap-empty"<?php echo $has ? ' hidden' : ''; ?>><?php esc_html_e( 'No shared hours today.', 'team-status' ); ?></p>
	</aside>
	<?php
}

/**
 * Shared hours for each day of this calendar week. Hub Week pane and Team page share the markup.
 *
 * @param string $wrap_id Element id, unique per surface.
 */
function render_meet( string $wrap_id ): void {
	$rows       = team_week_overlap();
	$tz         = wp_timezone();
	$today      = site_day();
	$heading_id = $wrap_id . '-label';
	$any        = false;
	foreach ( $rows as $row ) {
		if ( '' !== $row['from'] && '' !== $row['to'] ) {
			$any = true;
			break;
		}
	}
	?>
	<aside class="ts-meet" id="<?php echo esc_attr( $wrap_id ); ?>" aria-labelledby="<?php echo esc_attr( $heading_id ); ?>">
		<h3 class="ts-meet-heading" id="<?php echo esc_attr( $heading_id ); ?>"><?php esc_html_e( 'Shared this week', 'team-status' ); ?></h3>
		<div class="ts-meet-days" dir="ltr">
			<?php foreach ( $rows as $row ) : ?>
				<?php
				$day     = (string) $row['day'];
				$has     = '' !== $row['from'] && '' !== $row['to'];
				$stamp   = ( new \DateTimeImmutable( $day . ' 12:00:00', $tz ) )->getTimestamp();
				$layout  = day_hours_layout( (int) $row['from_mins'], (int) $row['to_mins'] );
				$classes = 'ts-meet-day';
				if ( $today === $day ) {
					$classes .= ' is-today';
				}
				if ( is_holiday( $day ) ) {
					$classes .= ' is-holiday';
				}
				?>
				<div class="<?php echo esc_attr( $classes ); ?>" data-ts-day="<?php echo esc_attr( $day ); ?>">
					<p class="ts-meet-label">
						<span class="ts-meet-dow"><?php echo esc_html( wp_date( 'D', $stamp ) ); ?></span>
						<span class="ts-meet-num"><?php echo esc_html( wp_date( 'j', $stamp ) ); ?></span>
					</p>
					<p class="ts-meet-range" dir="ltr"<?php echo $has ? '' : ' hidden'; ?>>
						<?php echo $has ? esc_html( $row['from'] . '–' . $row['to'] ) : ''; ?>
					</p>
					<div class="ts-meet-track" dir="ltr"<?php echo $has ? '' : ' hidden'; ?>>
						<span class="ts-meet-band"<?php echo $has && $layout['hours'] ? ' style="' . esc_attr( $layout['hours'] ) . '"' : ''; ?>></span>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
		<p class="ts-meet-empty"<?php echo $any ? ' hidden' : ''; ?>><?php esc_html_e( 'No shared hours this week.', 'team-status' ); ?></p>
	</aside>
	<?php
}

/**
 * Who is in each day this calendar week. Hub Week pane and Team page share the markup.
 *
 * @param string $wrap_id Element id, unique per surface.
 */
function render_avail( string $wrap_id ): void {
	$rows       = team_avail();
	$days       = week_day_keys();
	$tz         = wp_timezone();
	$today      = site_day();
	$heading_id = $wrap_id . '-label';
	?>
	<aside class="ts-avail" id="<?php echo esc_attr( $wrap_id ); ?>" aria-labelledby="<?php echo esc_attr( $heading_id ); ?>">
		<h3 class="ts-avail-heading" id="<?php echo esc_attr( $heading_id ); ?>"><?php esc_html_e( 'Who’s in this week', 'team-status' ); ?></h3>
		<div class="ts-avail-board" dir="ltr">
			<div class="ts-avail-head">
				<span class="ts-avail-spacer"></span>
				<?php foreach ( $days as $day ) : ?>
					<?php
					$stamp      = ( new \DateTimeImmutable( $day . ' 12:00:00', $tz ) )->getTimestamp();
					$head_class = 'ts-avail-dow';
					if ( $today === $day ) {
						$head_class .= ' is-today';
					}
					?>
					<span class="<?php echo esc_attr( $head_class ); ?>" data-ts-day="<?php echo esc_attr( $day ); ?>">
						<span class="ts-avail-dow-name"><?php echo esc_html( wp_date( 'D', $stamp ) ); ?></span>
						<span class="ts-avail-dow-num"><?php echo esc_html( wp_date( 'j', $stamp ) ); ?></span>
					</span>
				<?php endforeach; ?>
			</div>
			<div class="ts-avail-body">
				<?php foreach ( $rows as $row ) : ?>
					<div class="ts-avail-row" data-team-user="<?php echo esc_attr( (string) $row['id'] ); ?>">
						<span class="ts-avail-who">
							<span class="ts-avatar" style="--ts-hue: <?php echo esc_attr( (string) avatar_hue( (int) $row['id'] ) ); ?>" aria-hidden="true">
								<?php echo esc_html( initials( $row['name'] ) ); ?>
								<span class="ts-presence"></span>
							</span>
							<span class="ts-avail-name"><?php echo esc_html( $row['name'] ); ?></span>
						</span>
						<?php foreach ( $row['days'] as $cell ) : ?>
							<?php
							$kind    = isset( $cell['kind'] ) ? (string) $cell['kind'] : 'open';
							$classes = 'ts-avail-cell is-' . sanitize_html_class( $kind );
							if ( ! empty( $cell['duty'] ) ) {
								$classes .= ' is-duty';
							}
							if ( $today === (string) $cell['day'] ) {
								$classes .= ' is-today';
							}
							?>
							<span
								class="<?php echo esc_attr( $classes ); ?>"
								data-ts-day="<?php echo esc_attr( (string) $cell['day'] ); ?>"
								data-team-user="<?php echo esc_attr( (string) $row['id'] ); ?>"
							>
								<span class="ts-avail-kind"><?php echo esc_html( (string) $cell['label'] ); ?></span>
								<?php if ( ! empty( $cell['duty'] ) ) : ?>
									<span class="ts-avail-duty"><?php esc_html_e( 'On call', 'team-status' ); ?></span>
								<?php endif; ?>
							</span>
						<?php endforeach; ?>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</aside>
	<?php
}

/**
 * Who you are covering, and any handover they left. You pane only.
 */
function render_covering(): void {
	$rows       = covering_for( get_current_user_id() );
	$heading_id = 'team-status-covering-label';
	?>
	<aside class="ts-covering" id="team-status-covering" aria-labelledby="<?php echo esc_attr( $heading_id ); ?>">
		<h3 class="ts-covering-heading" id="<?php echo esc_attr( $heading_id ); ?>"><?php esc_html_e( 'You are covering', 'team-status' ); ?></h3>
		<ul class="ts-covering-list"<?php echo $rows ? '' : ' hidden'; ?>>
			<?php foreach ( $rows as $row ) : ?>
				<li class="ts-covering-row" data-team-user="<?php echo esc_attr( $row['id'] ); ?>">
					<span class="ts-covering-name"><?php echo esc_html( $row['name'] ); ?></span>
					<?php if ( '' !== $row['note'] ) : ?>
						<span class="ts-covering-note"><?php echo esc_html( $row['note'] ); ?></span>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
		<p class="ts-covering-empty"<?php echo $rows ? ' hidden' : ''; ?>><?php esc_html_e( 'Nobody left you a handover.', 'team-status' ); ?></p>
	</aside>
	<?php
}

/**
 * First-run guide. You pane only; kept visible so tests can find the id.
 */
function render_setup(): void {
	$state      = setup_state( get_current_user_id() );
	$done       = ! empty( $state['done'] );
	$heading_id = 'team-status-setup-label';
	?>
	<aside class="ts-setup" id="team-status-setup" aria-labelledby="<?php echo esc_attr( $heading_id ); ?>">
		<h3 class="ts-setup-heading" id="<?php echo esc_attr( $heading_id ); ?>"><?php esc_html_e( 'Get started', 'team-status' ); ?></h3>
		<ol class="ts-setup-steps">
			<li data-ts-setup="status" class="<?php echo ! empty( $state['status'] ) ? 'is-done' : ''; ?>">
				<button type="button" id="team-status-setup-status"><?php esc_html_e( 'Pick a status', 'team-status' ); ?></button>
			</li>
			<li data-ts-setup="hours" class="<?php echo ! empty( $state['hours'] ) ? 'is-done' : ''; ?>">
				<button type="button" id="team-status-setup-hours"><?php esc_html_e( 'Set your hours', 'team-status' ); ?></button>
			</li>
			<li data-ts-setup="place" class="<?php echo ! empty( $state['place'] ) ? 'is-done' : ''; ?>">
				<button type="button" id="team-status-setup-place"><?php esc_html_e( 'Where you work', 'team-status' ); ?></button>
			</li>
		</ol>
		<p class="ts-setup-actions">
			<button type="button" id="team-status-setup-skip"<?php echo $done ? ' hidden' : ''; ?>><?php esc_html_e( 'Skip for now', 'team-status' ); ?></button>
		</p>
		<p class="ts-setup-done" id="team-status-setup-done"<?php echo $done ? '' : ' hidden'; ?>><?php esc_html_e( 'You are ready.', 'team-status' ); ?></p>
	</aside>
	<?php
}

/**
 * Incoming post handoff. You pane only; kept visible so tests can find the id.
 */
function render_inbox(): void {
	$row        = inbox_payload( get_current_user_id() );
	$heading_id = 'team-status-inbox-label';
	$has        = array() !== $row;
	?>
	<aside class="ts-inbox" id="team-status-inbox" aria-labelledby="<?php echo esc_attr( $heading_id ); ?>">
		<h3 class="ts-inbox-heading" id="<?php echo esc_attr( $heading_id ); ?>"><?php esc_html_e( 'Handoff for you', 'team-status' ); ?></h3>
		<div class="ts-inbox-row"<?php echo $has ? '' : ' hidden'; ?>>
			<span class="ts-inbox-title"><?php echo $has ? esc_html( $row['title'] ) : ''; ?></span>
			<span class="ts-inbox-from"><?php echo $has ? esc_html( $row['fromName'] ) : ''; ?></span>
			<span class="ts-inbox-note"<?php echo $has && '' !== $row['note'] ? '' : ' hidden'; ?>><?php echo $has ? esc_html( $row['note'] ) : ''; ?></span>
			<p class="ts-inbox-actions">
				<button type="button" id="team-status-inbox-take"><?php esc_html_e( 'Take it', 'team-status' ); ?></button>
				<button type="button" id="team-status-inbox-pass"><?php esc_html_e( 'Pass', 'team-status' ); ?></button>
			</p>
		</div>
		<p class="ts-inbox-empty"<?php echo $has ? ' hidden' : ''; ?>><?php esc_html_e( 'Nobody handed you a post.', 'team-status' ); ?></p>
	</aside>
	<?php
}

/**
 * Claim a post and hand it off. You pane Work cluster.
 */
function render_drive_fields(): void {
	$mine    = current_drive( get_current_user_id() );
	$choices = driveable_posts();
	?>
	<div class="ts-drive" id="team-status-drive-wrap">
		<p class="ts-field ts-drive-field">
			<label for="team-status-drive"><?php esc_html_e( 'Driving', 'team-status' ); ?></label>
			<select id="team-status-drive">
				<option value="0"><?php esc_html_e( 'Nothing', 'team-status' ); ?></option>
				<?php foreach ( $choices as $choice ) : ?>
					<option value="<?php echo esc_attr( (string) $choice['id'] ); ?>" <?php selected( $mine, (int) $choice['id'] ); ?>><?php echo esc_html( $choice['title'] ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<p class="ts-field ts-drive-to-field">
			<label for="team-status-drive-to"><?php esc_html_e( 'Hand off to', 'team-status' ); ?></label>
			<select id="team-status-drive-to">
				<option value="0"><?php esc_html_e( 'Choose a teammate', 'team-status' ); ?></option>
				<?php
				foreach ( team() as $mate ) :
					if ( get_current_user_id() === (int) $mate['id'] ) {
						continue;
					}
					?>
					<option value="<?php echo esc_attr( (string) $mate['id'] ); ?>"><?php echo esc_html( $mate['name'] ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<p class="ts-field ts-drive-note-field">
			<label for="team-status-drive-note"><?php esc_html_e( 'Handoff note', 'team-status' ); ?></label>
			<input
				type="text"
				id="team-status-drive-note"
				maxlength="<?php echo esc_attr( (string) DRIVE_NOTE_MAX ); ?>"
				placeholder="<?php esc_attr_e( 'What should they finish?', 'team-status' ); ?>"
			/>
		</p>
		<p class="ts-actions ts-drive-actions">
			<button type="button" id="team-status-drive-send"><?php esc_html_e( 'Hand off', 'team-status' ); ?></button>
		</p>
	</div>
	<?php
}

/**
 * Who is driving which post. Hub Team pane and Users → Team share the markup.
 *
 * @param string $wrap_id Element id, unique per surface.
 */
function render_drives( string $wrap_id ): void {
	$rows       = team_drive_rows();
	$heading_id = $wrap_id . '-label';
	?>
	<aside class="ts-drives" id="<?php echo esc_attr( $wrap_id ); ?>" aria-labelledby="<?php echo esc_attr( $heading_id ); ?>">
		<h3 class="ts-drives-heading" id="<?php echo esc_attr( $heading_id ); ?>"><?php esc_html_e( 'Driving', 'team-status' ); ?></h3>
		<ul class="ts-drives-list"<?php echo $rows ? '' : ' hidden'; ?>>
			<?php foreach ( $rows as $row ) : ?>
				<li class="ts-drive-chip" data-team-user="<?php echo esc_attr( (string) $row['id'] ); ?>">
					<span class="ts-avatar" style="--ts-hue: <?php echo esc_attr( (string) avatar_hue( (int) $row['id'] ) ); ?>" aria-hidden="true">
						<?php echo esc_html( initials( $row['name'] ) ); ?>
						<span class="ts-presence"></span>
					</span>
					<span class="ts-drive-name"><?php echo esc_html( $row['name'] ); ?></span>
					<span class="ts-drive-title"><?php echo esc_html( $row['title'] ); ?></span>
				</li>
			<?php endforeach; ?>
		</ul>
		<p class="ts-drives-empty"<?php echo $rows ? ' hidden' : ''; ?>><?php esc_html_e( 'Nobody is driving a post.', 'team-status' ); ?></p>
	</aside>
	<?php
}

/**
 * Save stays next to the live status, not under identity fields.
 */
function render_you_save(): void {
	?>
	<p class="ts-actions">
		<button type="button" id="team-status-save"><?php esc_html_e( 'Save', 'team-status' ); ?></button>
		<button type="button" id="team-status-copy" aria-label="<?php esc_attr_e( 'Copy status', 'team-status' ); ?>">
			<?php esc_html_e( 'Copy', 'team-status' ); ?>
		</button>
	</p>
	<p id="team-status-message" role="status"></p>
	<p class="ts-shortcut"><?php esc_html_e( 'Shortcut: Alt+Shift+S', 'team-status' ); ?></p>
	<?php
}

/**
 * Group You-pane extras without hiding them, so locked tests still see every control.
 */
function render_you_clusters(): void {
	$mine      = read_choice( get_current_user_id() );
	$my_tz     = isset( $mine['tz'] ) ? (string) $mine['tz'] : '';
	$work_from = isset( $mine['work_from'] ) ? (string) $mine['work_from'] : '';
	$work_to   = isset( $mine['work_to'] ) ? (string) $mine['work_to'] : '';
	?>
	<div class="ts-you-clusters">
		<div class="ts-you-cluster" id="team-status-you-now" aria-labelledby="team-status-you-now-label">
			<h4 class="ts-you-cluster-heading" id="team-status-you-now-label"><?php esc_html_e( 'Now', 'team-status' ); ?></h4>
			<?php
			render_setup();
			render_day_strip();
			render_scenes();
			render_routines();
			render_covering();
			render_inbox();
			?>
			<p class="ts-field ts-dnd-field">
				<label for="team-status-dnd">
					<input type="checkbox" id="team-status-dnd" value="1" <?php checked( is_dnd( get_current_user_id() ) ); ?> />
					<?php esc_html_e( 'Do not disturb', 'team-status' ); ?>
				</label>
			</p>
			<p class="ts-field ts-quiet-field">
				<label for="team-status-quiet">
					<input type="checkbox" id="team-status-quiet" value="1" <?php checked( wants_quiet( get_current_user_id() ) ); ?> />
					<?php esc_html_e( 'Quiet after hours', 'team-status' ); ?>
				</label>
			</p>
			<p class="ts-field ts-help-field">
				<label for="team-status-help">
					<input type="checkbox" id="team-status-help" value="1" <?php checked( needs_help( get_current_user_id() ) ); ?> />
					<?php esc_html_e( 'Need help', 'team-status' ); ?>
				</label>
			</p>
			<?php $blocked = current_blocks( get_current_user_id() ); ?>
			<div class="ts-blocks-field" id="team-status-blocks-wrap">
				<p class="ts-group-label" id="team-status-blocks-label"><?php esc_html_e( 'Blocked on', 'team-status' ); ?></p>
				<ol id="team-status-blocks" class="ts-block-list"<?php echo $blocked ? '' : ' hidden'; ?>>
					<?php foreach ( $blocked as $line ) : ?>
						<li data-ts-block="<?php echo esc_attr( $line ); ?>">
							<span class="ts-block-item"><?php echo esc_html( $line ); ?></span>
							<button type="button" class="ts-block-drop" data-ts-block-drop="<?php echo esc_attr( $line ); ?>">
								<?php esc_html_e( 'Remove', 'team-status' ); ?>
							</button>
						</li>
					<?php endforeach; ?>
				</ol>
				<p class="ts-field ts-block-add-row">
					<label for="team-status-block"><?php esc_html_e( 'Add a blocker', 'team-status' ); ?></label>
					<input
						type="text"
						id="team-status-block"
						maxlength="60"
						placeholder="<?php esc_attr_e( 'Waiting on review…', 'team-status' ); ?>"
					/>
					<button type="button" id="team-status-block-add"><?php esc_html_e( 'Add', 'team-status' ); ?></button>
				</p>
			</div>
		</div>
		<div class="ts-you-cluster" id="team-status-you-away" aria-labelledby="team-status-you-away-label">
			<h4 class="ts-you-cluster-heading" id="team-status-you-away-label"><?php esc_html_e( 'Away', 'team-status' ); ?></h4>
			<details class="ts-hours">
				<summary><?php esc_html_e( 'Hours and timezone', 'team-status' ); ?></summary>
				<p class="ts-field">
					<label for="team-status-tz"><?php esc_html_e( 'Timezone', 'team-status' ); ?></label>
					<select id="team-status-tz">
						<option value=""><?php esc_html_e( 'Site default', 'team-status' ); ?></option>
						<?php foreach ( timezone_choices() as $zone ) : ?>
							<option value="<?php echo esc_attr( $zone ); ?>" <?php selected( $my_tz, $zone ); ?>><?php echo esc_html( str_replace( '_', ' ', $zone ) ); ?></option>
						<?php endforeach; ?>
					</select>
				</p>
				<p class="ts-field ts-hours-row">
					<label for="team-status-work-from"><?php esc_html_e( 'Working hours', 'team-status' ); ?></label>
					<span class="ts-hours-inputs">
						<input type="time" id="team-status-work-from" value="<?php echo esc_attr( $work_from ); ?>" />
						<span aria-hidden="true">–</span>
						<input type="time" id="team-status-work-to" value="<?php echo esc_attr( $work_to ); ?>" aria-label="<?php esc_attr_e( 'Until', 'team-status' ); ?>" />
					</span>
				</p>
				<?php
				$day_labels  = weekday_labels();
				$stored_days = current_week_days( get_current_user_id() );
				$start_n     = (int) get_option( 'start_of_week' );
				?>
				<div id="team-status-hours-days" class="ts-hours-days">
					<p class="ts-hours-days-lead"><?php esc_html_e( 'Different hours on some days', 'team-status' ); ?></p>
					<?php
					for ( $i = 0; $i < 7; $i++ ) {
						$w        = ( $start_n + $i ) % 7;
						$slot     = array_key_exists( (string) $w, $stored_days ) ? $stored_days[ (string) $w ] : null;
						$is_off   = false === $slot;
						$from_v   = ( is_array( $slot ) && isset( $slot['from'] ) ) ? (string) $slot['from'] : '';
						$to_v     = ( is_array( $slot ) && isset( $slot['to'] ) ) ? (string) $slot['to'] : '';
						$on_id    = 'team-status-day-on-' . $w;
						$from_id  = 'team-status-day-from-' . $w;
						$to_id    = 'team-status-day-to-' . $w;
						$day_name = isset( $day_labels[ $w ] ) ? $day_labels[ $w ] : (string) $w;
						/* translators: %s: weekday name */
						$from_name = sprintf( __( 'From, %s', 'team-status' ), $day_name );
						/* translators: %s: weekday name */
						$to_name = sprintf( __( 'Until, %s', 'team-status' ), $day_name );
						?>
						<p class="ts-hours-day" data-ts-w="<?php echo esc_attr( (string) $w ); ?>">
							<label class="ts-hours-day-on" for="<?php echo esc_attr( $on_id ); ?>">
								<input type="checkbox" id="<?php echo esc_attr( $on_id ); ?>" <?php checked( ! $is_off ); ?> />
								<?php echo esc_html( $day_name ); ?>
							</label>
							<span class="ts-hours-inputs">
								<input
									type="time"
									id="<?php echo esc_attr( $from_id ); ?>"
									data-ts-day-from="<?php echo esc_attr( (string) $w ); ?>"
									value="<?php echo esc_attr( $from_v ); ?>"
									aria-label="<?php echo esc_attr( $from_name ); ?>"
									<?php disabled( $is_off ); ?>
								/>
								<span aria-hidden="true">–</span>
								<input
									type="time"
									id="<?php echo esc_attr( $to_id ); ?>"
									data-ts-day-to="<?php echo esc_attr( (string) $w ); ?>"
									value="<?php echo esc_attr( $to_v ); ?>"
									aria-label="<?php echo esc_attr( $to_name ); ?>"
									<?php disabled( $is_off ); ?>
								/>
							</span>
						</p>
						<?php
					}
					?>
				</div>
			</details>
			<?php
			$planned       = current_plan( get_current_user_id() );
			$queued_rows   = current_queue( get_current_user_id() );
			$plan_timezone = wp_timezone();
			$plan_repeat   = ( $planned && ! empty( $planned['repeat'] ) ) ? (string) $planned['repeat'] : '';
			if ( $planned ) {
				$plan_at_value = ( new \DateTimeImmutable( '@' . (int) $planned['at'] ) )->setTimezone( $plan_timezone )->format( 'Y-m-d\TH:i' );
			} else {
				$plan_at_value = ( new \DateTimeImmutable( 'tomorrow 09:00:00', $plan_timezone ) )->format( 'Y-m-d\TH:i' );
			}
			?>
			<details class="ts-schedule"<?php echo $planned ? ' open' : ''; ?>>
				<summary><?php esc_html_e( 'Schedule a status', 'team-status' ); ?></summary>
				<p class="ts-field">
					<label for="team-status-plan-at"><?php esc_html_e( 'Starts at', 'team-status' ); ?></label>
					<input type="datetime-local" id="team-status-plan-at" value="<?php echo esc_attr( $plan_at_value ); ?>" />
				</p>
				<p class="ts-field">
					<label for="team-status-plan-repeat"><?php esc_html_e( 'Repeat', 'team-status' ); ?></label>
					<select id="team-status-plan-repeat">
						<option value=""><?php esc_html_e( 'Once', 'team-status' ); ?></option>
						<option value="daily" <?php selected( $plan_repeat, 'daily' ); ?>><?php esc_html_e( 'Every day', 'team-status' ); ?></option>
						<option value="weekly" <?php selected( $plan_repeat, 'weekly' ); ?>><?php esc_html_e( 'Every week', 'team-status' ); ?></option>
					</select>
				</p>
				<p id="team-status-plan-summary" class="ts-plan-summary"<?php echo $planned ? '' : ' hidden'; ?>>
					<?php
					if ( $planned ) {
						echo esc_html(
							sprintf(
								/* translators: 1: status label, 2: scheduled time */
								__( 'Scheduled: %1$s at %2$s', 'team-status' ),
								$planned['emoji'] . ' ' . $planned['label'],
								wp_date( 'j M H:i', (int) $planned['at'] )
							)
						);
						$repeat_text = repeat_label( isset( $planned['repeat'] ) ? (string) $planned['repeat'] : '' );
						if ( '' !== $repeat_text ) {
							echo ' <span class="ts-repeat-badge">' . esc_html( $repeat_text ) . '</span>';
						}
					}
					?>
				</p>
				<p class="ts-actions ts-plan-actions">
					<button type="button" id="team-status-plan-save"><?php esc_html_e( 'Schedule', 'team-status' ); ?></button>
					<button type="button" id="team-status-plan-clear"<?php echo $planned ? '' : ' hidden'; ?>>
						<?php esc_html_e( 'Cancel schedule', 'team-status' ); ?>
					</button>
				</p>
				<ol id="team-status-queue" class="ts-queue"<?php echo $queued_rows ? '' : ' hidden'; ?>>
					<?php foreach ( $queued_rows as $queued ) : ?>
						<li data-ts-queue="<?php echo esc_attr( (string) $queued['at'] ); ?>">
							<span class="team-status-emoji"><?php echo esc_html( $queued['emoji'] ); ?></span>
							<span class="team-status-label"><?php echo esc_html( $queued['label'] ); ?></span>
							<span class="ts-queue-when"><?php echo esc_html( wp_date( 'j M H:i', (int) $queued['at'] ) ); ?></span>
							<?php
							$queued_repeat = repeat_label( isset( $queued['repeat'] ) ? (string) $queued['repeat'] : '' );
							if ( '' !== $queued_repeat ) {
								echo '<span class="ts-repeat-badge">' . esc_html( $queued_repeat ) . '</span>';
							}
							?>
							<button type="button" class="ts-queue-drop" data-ts-queue-drop="<?php echo esc_attr( (string) $queued['at'] ); ?>">
								<?php esc_html_e( 'Remove', 'team-status' ); ?>
							</button>
						</li>
					<?php endforeach; ?>
				</ol>
				<p class="ts-actions">
					<button type="button" id="team-status-queue-add"<?php echo $planned && count( $queued_rows ) < QUEUE_MAX ? '' : ' hidden'; ?>>
						<?php esc_html_e( 'Add another', 'team-status' ); ?>
					</button>
				</p>
			</details>
			<?php
			$away         = current_ooo( get_current_user_id() );
			$ooo_timezone = wp_timezone();
			if ( $away ) {
				$ooo_from_value = $away['from'];
				$ooo_to_value   = $away['to'];
			} else {
				$ooo_from_value = ( new \DateTimeImmutable( 'today', $ooo_timezone ) )->format( 'Y-m-d' );
				$ooo_to_value   = ( new \DateTimeImmutable( 'tomorrow', $ooo_timezone ) )->format( 'Y-m-d' );
			}
			?>
			<details class="ts-ooo"<?php echo $away ? ' open' : ''; ?>>
				<summary><?php esc_html_e( 'Out of office', 'team-status' ); ?></summary>
				<p class="ts-field ts-ooo-row">
					<label for="team-status-ooo-from"><?php esc_html_e( 'From', 'team-status' ); ?></label>
					<span class="ts-ooo-inputs">
						<input type="date" id="team-status-ooo-from" value="<?php echo esc_attr( $ooo_from_value ); ?>" />
						<span aria-hidden="true">–</span>
						<input type="date" id="team-status-ooo-to" value="<?php echo esc_attr( $ooo_to_value ); ?>" aria-label="<?php esc_attr_e( 'Until', 'team-status' ); ?>" />
					</span>
				</p>
				<p class="ts-field">
					<label for="team-status-ooo-note"><?php esc_html_e( 'Note', 'team-status' ); ?></label>
					<input
						type="text"
						id="team-status-ooo-note"
						maxlength="60"
						value="<?php echo $away ? esc_attr( $away['note'] ) : ''; ?>"
						placeholder="<?php esc_attr_e( 'Back after the long weekend', 'team-status' ); ?>"
					/>
				</p>
				<p class="ts-field">
					<label for="team-status-ooo-cover"><?php esc_html_e( 'Covering', 'team-status' ); ?></label>
					<select id="team-status-ooo-cover">
						<option value="0"><?php esc_html_e( 'Nobody', 'team-status' ); ?></option>
						<?php
						$cover_id = ( $away && isset( $away['cover'] ) ) ? absint( $away['cover'] ) : 0;
						foreach ( team() as $person ) :
							if ( get_current_user_id() === (int) $person['id'] ) {
								continue;
							}
							?>
							<option value="<?php echo esc_attr( (string) $person['id'] ); ?>" <?php selected( $cover_id, (int) $person['id'] ); ?>><?php echo esc_html( $person['name'] ); ?></option>
						<?php endforeach; ?>
					</select>
				</p>
				<p class="ts-field">
					<label for="team-status-ooo-handover"><?php esc_html_e( 'Handover', 'team-status' ); ?></label>
					<input
						type="text"
						id="team-status-ooo-handover"
						maxlength="<?php echo esc_attr( (string) HANDOVER_MAX ); ?>"
						value="<?php echo ( $away && ! empty( $away['handover'] ) ) ? esc_attr( $away['handover'] ) : ''; ?>"
						placeholder="<?php esc_attr_e( 'What the covering teammate should know', 'team-status' ); ?>"
					/>
				</p>
				<p id="team-status-ooo-summary" class="ts-ooo-summary"<?php echo $away ? '' : ' hidden'; ?>>
					<?php
					if ( $away ) {
						$from_stamp = parse_day( $away['from'] );
						$to_stamp   = parse_day( $away['to'] );
						echo esc_html(
							sprintf(
								/* translators: 1: first day, 2: last day */
								__( 'Out %1$s – %2$s', 'team-status' ),
								$from_stamp ? wp_date( 'j M', $from_stamp->getTimestamp() ) : $away['from'],
								$to_stamp ? wp_date( 'j M', $to_stamp->getTimestamp() ) : $away['to']
							)
						);
					}
					?>
				</p>
				<p class="ts-actions ts-ooo-actions">
					<button type="button" id="team-status-ooo-save"><?php esc_html_e( 'Save dates', 'team-status' ); ?></button>
					<button type="button" id="team-status-ooo-clear"<?php echo $away ? '' : ' hidden'; ?>>
						<?php esc_html_e( 'Clear dates', 'team-status' ); ?>
					</button>
				</p>
			</details>
		</div>
		<div class="ts-you-cluster" id="team-status-you-work" aria-labelledby="team-status-you-work-label">
			<h4 class="ts-you-cluster-heading" id="team-status-you-work-label"><?php esc_html_e( 'Work', 'team-status' ); ?></h4>
			<?php $here = current_place( get_current_user_id() ); ?>
			<div class="ts-place" id="team-status-place">
				<p class="ts-group-label" id="team-status-place-label"><?php esc_html_e( 'Working from', 'team-status' ); ?></p>
				<div class="team-status-choices ts-place-choices" role="group" aria-labelledby="team-status-place-label">
					<?php foreach ( places() as $place_key => $place_info ) : ?>
						<button
							type="button"
							data-ts-place="<?php echo esc_attr( $place_key ); ?>"
							aria-pressed="<?php echo $place_key === $here ? 'true' : 'false'; ?>"
						>
							<span class="ts-choice-emoji" aria-hidden="true"><?php echo esc_html( $place_info['emoji'] ); ?></span>
							<span class="ts-choice-label"><?php echo esc_html( $place_info['label'] ); ?></span>
						</button>
					<?php endforeach; ?>
				</div>
			</div>
			<?php $squad = current_squad( get_current_user_id() ); ?>
			<div class="ts-squad" id="team-status-squad">
				<p class="ts-group-label" id="team-status-squad-label"><?php esc_html_e( 'Squad', 'team-status' ); ?></p>
				<div class="team-status-choices ts-squad-choices" role="group" aria-labelledby="team-status-squad-label">
					<?php foreach ( squads() as $squad_key => $squad_info ) : ?>
						<button
							type="button"
							data-ts-squad="<?php echo esc_attr( $squad_key ); ?>"
							aria-pressed="<?php echo $squad_key === $squad ? 'true' : 'false'; ?>"
						>
							<span class="ts-choice-emoji" aria-hidden="true"><?php echo esc_html( $squad_info['emoji'] ); ?></span>
							<span class="ts-choice-label"><?php echo esc_html( $squad_info['label'] ); ?></span>
						</button>
					<?php endforeach; ?>
				</div>
			</div>
			<?php $mine_skills = current_skills( get_current_user_id() ); ?>
			<div class="ts-skills" id="team-status-skills">
				<p class="ts-group-label" id="team-status-skills-label"><?php esc_html_e( 'Can help with', 'team-status' ); ?></p>
				<div class="team-status-choices ts-skill-choices" role="group" aria-labelledby="team-status-skills-label">
					<?php foreach ( skills() as $skill_key => $skill_info ) : ?>
						<button
							type="button"
							data-ts-skill="<?php echo esc_attr( $skill_key ); ?>"
							aria-pressed="<?php echo in_array( $skill_key, $mine_skills, true ) ? 'true' : 'false'; ?>"
						>
							<span class="ts-choice-emoji" aria-hidden="true"><?php echo esc_html( $skill_info['emoji'] ); ?></span>
							<span class="ts-choice-label"><?php echo esc_html( $skill_info['label'] ); ?></span>
						</button>
					<?php endforeach; ?>
				</div>
			</div>
			<?php $paired = current_pair( get_current_user_id() ); ?>
			<p class="ts-field ts-pair">
				<label for="team-status-pair"><?php esc_html_e( 'Working with', 'team-status' ); ?></label>
				<select id="team-status-pair">
					<option value="0"><?php esc_html_e( 'Nobody', 'team-status' ); ?></option>
					<?php
					foreach ( team() as $mate ) :
						if ( get_current_user_id() === (int) $mate['id'] ) {
							continue;
						}
						?>
						<option value="<?php echo esc_attr( (string) $mate['id'] ); ?>" <?php selected( $paired, (int) $mate['id'] ); ?>><?php echo esc_html( $mate['name'] ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>
			<?php $room_name = current_room( get_current_user_id() ); ?>
			<p class="ts-field ts-room-field">
				<label for="team-status-room"><?php esc_html_e( 'Focus room', 'team-status' ); ?></label>
				<input
					type="text"
					id="team-status-room"
					maxlength="24"
					value="<?php echo esc_attr( $room_name ); ?>"
					placeholder="<?php esc_attr_e( 'Launch, incident…', 'team-status' ); ?>"
				/>
				<button type="button" id="team-status-room-join"><?php esc_html_e( 'Join', 'team-status' ); ?></button>
				<button type="button" id="team-status-room-leave"><?php esc_html_e( 'Leave', 'team-status' ); ?></button>
			</p>
			<?php $standup = current_standup( get_current_user_id() ); ?>
			<p class="ts-field ts-standup-field">
				<label for="team-status-standup"><?php esc_html_e( "Today's focus", 'team-status' ); ?></label>
				<input
					type="text"
					id="team-status-standup"
					maxlength="60"
					value="<?php echo esc_attr( $standup ); ?>"
					placeholder="<?php esc_attr_e( 'What are you shipping today?', 'team-status' ); ?>"
				/>
			</p>
			<?php
			render_drive_fields();
			?>
			<?php $posted = bulletin(); ?>
			<p class="ts-field ts-bulletin-field">
				<label for="team-status-bulletin"><?php esc_html_e( 'Team note', 'team-status' ); ?></label>
				<input
					type="text"
					id="team-status-bulletin"
					maxlength="120"
					value="<?php echo esc_attr( isset( $posted['text'] ) ? (string) $posted['text'] : '' ); ?>"
					placeholder="<?php esc_attr_e( 'Ship the beta, office closed…', 'team-status' ); ?>"
				/>
				<button type="button" id="team-status-bulletin-clear"><?php esc_html_e( 'Clear', 'team-status' ); ?></button>
			</p>
		</div>
	</div>
	<?php
}

/**
 * Who is asking to be interrupted. Hub Team pane and Team page share the markup.
 *
 * @param string $wrap_id Element id, unique per surface.
 */
function render_help( string $wrap_id ): void {
	$rows       = team_help();
	$heading_id = $wrap_id . '-label';
	?>
	<aside class="ts-help" id="<?php echo esc_attr( $wrap_id ); ?>" aria-labelledby="<?php echo esc_attr( $heading_id ); ?>">
		<h3 class="ts-help-heading" id="<?php echo esc_attr( $heading_id ); ?>"><?php esc_html_e( 'Need help', 'team-status' ); ?></h3>
		<ul class="ts-help-list"<?php echo $rows ? '' : ' hidden'; ?>>
			<?php foreach ( $rows as $row ) : ?>
				<li class="ts-help-chip" data-team-user="<?php echo esc_attr( (string) $row['id'] ); ?>">
					<span class="ts-avatar" style="--ts-hue: <?php echo esc_attr( (string) avatar_hue( (int) $row['id'] ) ); ?>" aria-hidden="true">
						<?php echo esc_html( initials( $row['name'] ) ); ?>
						<span class="ts-presence"></span>
					</span>
					<span class="ts-help-name"><?php echo esc_html( $row['name'] ); ?></span>
					<span class="team-status-emoji"><?php echo esc_html( $row['emoji'] ); ?></span>
				</li>
			<?php endforeach; ?>
		</ul>
		<p class="ts-help-empty"<?php echo $rows ? ' hidden' : ''; ?>><?php esc_html_e( 'Nobody is asking for help.', 'team-status' ); ?></p>
	</aside>
	<?php
}

/**
 * Who is blocked. Hub Team pane and Team page use distinct ids.
 *
 * @param string $wrap_id Element id, unique per surface.
 */
function render_blocks( string $wrap_id ): void {
	$rows       = team_block_rows();
	$heading_id = $wrap_id . '-label';
	?>
	<aside class="ts-blocks" id="<?php echo esc_attr( $wrap_id ); ?>" aria-labelledby="<?php echo esc_attr( $heading_id ); ?>">
		<h3 class="ts-blocks-heading" id="<?php echo esc_attr( $heading_id ); ?>"><?php esc_html_e( 'Blocked', 'team-status' ); ?></h3>
		<ul class="ts-blocks-list"<?php echo $rows ? '' : ' hidden'; ?>>
			<?php foreach ( $rows as $row ) : ?>
				<li class="ts-block-chip" data-team-user="<?php echo esc_attr( (string) $row['id'] ); ?>">
					<span class="ts-avatar" style="--ts-hue: <?php echo esc_attr( (string) avatar_hue( (int) $row['id'] ) ); ?>" aria-hidden="true">
						<?php echo esc_html( initials( $row['name'] ) ); ?>
						<span class="ts-presence"></span>
					</span>
					<span class="ts-block-name"><?php echo esc_html( $row['name'] ); ?></span>
					<span class="ts-block-note"><?php echo esc_html( $row['text'] ); ?></span>
				</li>
			<?php endforeach; ?>
		</ul>
		<p class="ts-blocks-empty"<?php echo $rows ? ' hidden' : ''; ?>><?php esc_html_e( 'Nobody is blocked.', 'team-status' ); ?></p>
	</aside>
	<?php
}

/**
 * On-call rotation. Hub Team pane and Team page use distinct ids.
 *
 * @param string $wrap_id Element id for the strip.
 * @param string $user_id Select id, unique per surface.
 * @param string $from_id First-day input id, unique per surface.
 * @param string $to_id   Last-day input id, unique per surface.
 * @param string $add_id  Add button id, unique per surface.
 */
function render_duty( string $wrap_id, string $user_id, string $from_id, string $to_id, string $add_id ): void {
	$rows       = duty_shifts();
	$heading_id = $wrap_id . '-label';
	$has        = array() !== $rows;
	$today      = site_day();
	?>
	<aside class="ts-duty" id="<?php echo esc_attr( $wrap_id ); ?>" aria-labelledby="<?php echo esc_attr( $heading_id ); ?>">
		<h3 class="ts-duty-heading" id="<?php echo esc_attr( $heading_id ); ?>"><?php esc_html_e( 'On call', 'team-status' ); ?></h3>
		<ul class="ts-duty-list"<?php echo $has ? '' : ' hidden'; ?>>
			<?php foreach ( $rows as $row ) : ?>
				<?php
				$now = duty_covers_day( $row, $today );
				?>
				<li class="ts-duty-chip<?php echo $now ? ' is-now' : ''; ?>" data-team-user="<?php echo esc_attr( (string) $row['user'] ); ?>" data-ts-from="<?php echo esc_attr( (string) $row['from'] ); ?>">
					<span class="ts-avatar" style="--ts-hue: <?php echo esc_attr( (string) avatar_hue( (int) $row['user'] ) ); ?>" aria-hidden="true">
						<?php echo esc_html( initials( $row['name'] ) ); ?>
						<span class="ts-presence"></span>
					</span>
					<span class="ts-duty-name"><?php echo esc_html( $row['name'] ); ?></span>
					<span class="ts-duty-when"><?php echo esc_html( (string) $row['from'] === (string) $row['to'] ? $row['from'] : $row['from'] . '–' . $row['to'] ); ?></span>
					<button type="button" class="ts-duty-clear" data-team-user="<?php echo esc_attr( (string) $row['user'] ); ?>" data-ts-from="<?php echo esc_attr( (string) $row['from'] ); ?>">
						<?php esc_html_e( 'Remove', 'team-status' ); ?>
					</button>
				</li>
			<?php endforeach; ?>
		</ul>
		<p class="ts-duty-empty"<?php echo $has ? ' hidden' : ''; ?>><?php esc_html_e( 'Nobody is on call.', 'team-status' ); ?></p>
		<div class="ts-duty-form">
			<label class="screen-reader-text" for="<?php echo esc_attr( $user_id ); ?>"><?php esc_html_e( 'On-call teammate', 'team-status' ); ?></label>
			<select class="ts-duty-user" id="<?php echo esc_attr( $user_id ); ?>">
				<?php foreach ( team() as $mate ) : ?>
					<option value="<?php echo esc_attr( (string) $mate['id'] ); ?>"><?php echo esc_html( $mate['name'] ); ?></option>
				<?php endforeach; ?>
			</select>
			<label class="screen-reader-text" for="<?php echo esc_attr( $from_id ); ?>"><?php esc_html_e( 'First day', 'team-status' ); ?></label>
			<input type="date" class="ts-duty-from" id="<?php echo esc_attr( $from_id ); ?>" />
			<label class="screen-reader-text" for="<?php echo esc_attr( $to_id ); ?>"><?php esc_html_e( 'Last day', 'team-status' ); ?></label>
			<input type="date" class="ts-duty-to" id="<?php echo esc_attr( $to_id ); ?>" />
			<button type="button" class="ts-duty-add" id="<?php echo esc_attr( $add_id ); ?>">
				<?php esc_html_e( 'Add on-call', 'team-status' ); ?>
			</button>
		</div>
	</aside>
	<?php
}

/**
 * Who is coming back, from duration, out of office, or daytime hours.
 *
 * @param string $wrap_id Element id, unique per surface.
 */
function render_backs( string $wrap_id ): void {
	$rows       = team_back_rows();
	$heading_id = $wrap_id . '-label';
	?>
	<aside class="ts-backs" id="<?php echo esc_attr( $wrap_id ); ?>" aria-labelledby="<?php echo esc_attr( $heading_id ); ?>">
		<h3 class="ts-backs-heading" id="<?php echo esc_attr( $heading_id ); ?>"><?php esc_html_e( 'Back at', 'team-status' ); ?></h3>
		<ul class="ts-backs-list"<?php echo $rows ? '' : ' hidden'; ?>>
			<?php foreach ( $rows as $row ) : ?>
				<li class="ts-back-chip" data-team-user="<?php echo esc_attr( (string) $row['id'] ); ?>">
					<span class="ts-avatar" style="--ts-hue: <?php echo esc_attr( (string) avatar_hue( (int) $row['id'] ) ); ?>" aria-hidden="true">
						<?php echo esc_html( initials( $row['name'] ) ); ?>
						<span class="ts-presence"></span>
					</span>
					<span class="ts-back-name"><?php echo esc_html( $row['name'] ); ?></span>
					<span class="ts-back-when"><?php echo esc_html( $row['label'] ); ?></span>
				</li>
			<?php endforeach; ?>
		</ul>
		<p class="ts-backs-empty"<?php echo $rows ? ' hidden' : ''; ?>><?php esc_html_e( 'Nobody has a return time.', 'team-status' ); ?></p>
	</aside>
	<?php
}

/**
 * Who is pairing with whom. Hub Team pane and Team page share the markup.
 *
 * @param string $wrap_id Element id, unique per surface.
 */
function render_pairs( string $wrap_id ): void {
	$rows       = team_pair_rows();
	$heading_id = $wrap_id . '-label';
	?>
	<aside class="ts-pairs" id="<?php echo esc_attr( $wrap_id ); ?>" aria-labelledby="<?php echo esc_attr( $heading_id ); ?>">
		<h3 class="ts-pairs-heading" id="<?php echo esc_attr( $heading_id ); ?>"><?php esc_html_e( 'Working with', 'team-status' ); ?></h3>
		<ul class="ts-pairs-list"<?php echo $rows ? '' : ' hidden'; ?>>
			<?php foreach ( $rows as $row ) : ?>
				<li class="ts-pair-chip" data-team-user="<?php echo esc_attr( (string) $row['id'] ); ?>">
					<span class="ts-avatar" style="--ts-hue: <?php echo esc_attr( (string) avatar_hue( (int) $row['id'] ) ); ?>" aria-hidden="true">
						<?php echo esc_html( initials( $row['name'] ) ); ?>
						<span class="ts-presence"></span>
					</span>
					<span class="ts-pair-name"><?php echo esc_html( $row['name'] ); ?></span>
					<span class="ts-pair-with"><?php echo esc_html( $row['with'] ); ?></span>
				</li>
			<?php endforeach; ?>
		</ul>
		<p class="ts-pairs-empty"<?php echo $rows ? ' hidden' : ''; ?>><?php esc_html_e( 'Nobody is pairing right now.', 'team-status' ); ?></p>
	</aside>
	<?php
}

/**
 * Named focus rooms. Hub Team pane and Team page use distinct ids.
 *
 * @param string $wrap_id Element id for the strip.
 * @param string $name_id Input id, unique per surface.
 * @param string $join_id Join button id, unique per surface.
 */
function render_rooms( string $wrap_id, string $name_id, string $join_id ): void {
	$rows       = team_rooms();
	$heading_id = $wrap_id . '-label';
	$mine       = get_current_user_id();
	$has        = array() !== $rows;
	?>
	<aside class="ts-rooms" id="<?php echo esc_attr( $wrap_id ); ?>" aria-labelledby="<?php echo esc_attr( $heading_id ); ?>">
		<h3 class="ts-rooms-heading" id="<?php echo esc_attr( $heading_id ); ?>"><?php esc_html_e( 'Focus rooms', 'team-status' ); ?></h3>
		<ul class="ts-rooms-list"<?php echo $has ? '' : ' hidden'; ?>>
			<?php foreach ( $rows as $row ) : ?>
				<?php
				$in_room = false;
				foreach ( $row['people'] as $person ) {
					if ( $mine === (int) $person['id'] ) {
						$in_room = true;
						break;
					}
				}
				?>
				<li class="ts-room-group" data-ts-room="<?php echo esc_attr( $row['name'] ); ?>">
					<span class="ts-room-title"><?php echo esc_html( $row['name'] ); ?></span>
					<ul class="ts-room-people">
						<?php foreach ( $row['people'] as $person ) : ?>
							<li class="ts-room-chip" data-team-user="<?php echo esc_attr( (string) $person['id'] ); ?>">
								<span class="ts-avatar" style="--ts-hue: <?php echo esc_attr( (string) avatar_hue( (int) $person['id'] ) ); ?>" aria-hidden="true">
									<?php echo esc_html( initials( $person['name'] ) ); ?>
									<span class="ts-presence"></span>
								</span>
								<span class="ts-room-who"><?php echo esc_html( $person['name'] ); ?></span>
							</li>
						<?php endforeach; ?>
					</ul>
					<?php if ( $in_room ) : ?>
						<button type="button" class="ts-room-leave" data-ts-room="<?php echo esc_attr( $row['name'] ); ?>">
							<?php esc_html_e( 'Leave', 'team-status' ); ?>
						</button>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
		<p class="ts-rooms-empty"<?php echo $has ? ' hidden' : ''; ?>><?php esc_html_e( 'Nobody is in a room.', 'team-status' ); ?></p>
		<div class="ts-rooms-form">
			<label class="screen-reader-text" for="<?php echo esc_attr( $name_id ); ?>"><?php esc_html_e( 'Room name', 'team-status' ); ?></label>
			<input
				type="text"
				class="ts-room-name"
				id="<?php echo esc_attr( $name_id ); ?>"
				maxlength="24"
				placeholder="<?php esc_attr_e( 'Launch, incident…', 'team-status' ); ?>"
			/>
			<button type="button" class="ts-room-join" id="<?php echo esc_attr( $join_id ); ?>">
				<?php esc_html_e( 'Join', 'team-status' ); ?>
			</button>
		</div>
	</aside>
	<?php
}

/**
 * Working-from board. Hub Team pane and Team page share the markup.
 *
 * @param string $wrap_id Element id, unique per surface.
 */
function render_where( string $wrap_id ): void {
	$rows       = team_where();
	$heading_id = $wrap_id . '-label';
	?>
	<aside class="ts-where" id="<?php echo esc_attr( $wrap_id ); ?>" aria-labelledby="<?php echo esc_attr( $heading_id ); ?>">
		<h3 class="ts-where-heading" id="<?php echo esc_attr( $heading_id ); ?>"><?php esc_html_e( 'Where we work', 'team-status' ); ?></h3>
		<div class="ts-where-cols">
			<?php foreach ( $rows as $row ) : ?>
				<section class="ts-where-col" data-ts-place="<?php echo esc_attr( $row['key'] ); ?>">
					<h4 class="ts-where-col-head">
						<span class="ts-where-emoji"><?php echo esc_html( $row['emoji'] ); ?></span>
						<span class="ts-where-label"><?php echo esc_html( $row['label'] ); ?></span>
						<span class="ts-where-count"><?php echo esc_html( (string) $row['count'] ); ?></span>
					</h4>
					<ul class="ts-where-list"<?php echo $row['people'] ? '' : ' hidden'; ?>>
						<?php foreach ( $row['people'] as $person ) : ?>
							<li class="ts-where-chip" data-team-user="<?php echo esc_attr( (string) $person['id'] ); ?>">
								<span class="ts-avatar" style="--ts-hue: <?php echo esc_attr( (string) avatar_hue( (int) $person['id'] ) ); ?>" aria-hidden="true">
									<?php echo esc_html( initials( $person['name'] ) ); ?>
									<span class="ts-presence"></span>
								</span>
								<span class="ts-where-name"><?php echo esc_html( $person['name'] ); ?></span>
							</li>
						<?php endforeach; ?>
					</ul>
					<p class="ts-where-empty"<?php echo $row['people'] ? ' hidden' : ''; ?>><?php esc_html_e( 'Nobody here.', 'team-status' ); ?></p>
				</section>
			<?php endforeach; ?>
		</div>
	</aside>
	<?php
}

/**
 * Shared team note. Hub Team pane and Team page use distinct ids.
 *
 * @param string $wrap_id Element id, unique per surface.
 */
function render_bulletin( string $wrap_id ): void {
	$row        = bulletin();
	$has        = array() !== $row;
	$heading_id = $wrap_id . '-label';
	$text       = $has && isset( $row['text'] ) ? (string) $row['text'] : '';
	$who        = $has && isset( $row['name'] ) ? (string) $row['name'] : '';
	?>
	<aside class="ts-bulletin" id="<?php echo esc_attr( $wrap_id ); ?>" aria-labelledby="<?php echo esc_attr( $heading_id ); ?>">
		<h3 class="ts-bulletin-heading" id="<?php echo esc_attr( $heading_id ); ?>"><?php esc_html_e( 'Team note', 'team-status' ); ?></h3>
		<p class="ts-bulletin-body"<?php echo $has ? '' : ' hidden'; ?>>
			<span class="ts-bulletin-text"><?php echo esc_html( $text ); ?></span>
			<span class="ts-bulletin-by"<?php echo '' !== $who ? '' : ' hidden'; ?>><?php echo esc_html( $who ); ?></span>
		</p>
		<p class="ts-bulletin-empty"<?php echo $has ? ' hidden' : ''; ?>><?php esc_html_e( 'No team note yet.', 'team-status' ); ?></p>
	</aside>
	<?php
}

/**
 * Today's focus lines. Hub Team pane and Team page share the markup.
 *
 * @param string $wrap_id Element id, unique per surface.
 */
function render_standups( string $wrap_id ): void {
	$rows       = team_standup_rows();
	$heading_id = $wrap_id . '-label';
	?>
	<aside class="ts-standups" id="<?php echo esc_attr( $wrap_id ); ?>" aria-labelledby="<?php echo esc_attr( $heading_id ); ?>">
		<h3 class="ts-standups-heading" id="<?php echo esc_attr( $heading_id ); ?>"><?php esc_html_e( "Today's focus", 'team-status' ); ?></h3>
		<ul class="ts-standups-list"<?php echo $rows ? '' : ' hidden'; ?>>
			<?php foreach ( $rows as $row ) : ?>
				<li class="ts-standup-chip" data-team-user="<?php echo esc_attr( (string) $row['id'] ); ?>">
					<span class="ts-avatar" style="--ts-hue: <?php echo esc_attr( (string) avatar_hue( (int) $row['id'] ) ); ?>" aria-hidden="true">
						<?php echo esc_html( initials( $row['name'] ) ); ?>
						<span class="ts-presence"></span>
					</span>
					<span class="ts-standup-name"><?php echo esc_html( $row['name'] ); ?></span>
					<span class="ts-standup-note"><?php echo esc_html( $row['note'] ); ?></span>
				</li>
			<?php endforeach; ?>
		</ul>
		<p class="ts-standups-empty"<?php echo $rows ? ' hidden' : ''; ?>><?php esc_html_e( 'No focus set for today.', 'team-status' ); ?></p>
	</aside>
	<?php
}

/**
 * One clock per teammate timezone. Hub Team pane and Team page share the markup.
 *
 * @param string $wrap_id Element id, unique per surface.
 */
function render_world( string $wrap_id ): void {
	$rows       = team_world();
	$heading_id = $wrap_id . '-label';
	?>
	<aside class="ts-world" id="<?php echo esc_attr( $wrap_id ); ?>" aria-labelledby="<?php echo esc_attr( $heading_id ); ?>">
		<h3 class="ts-world-heading" id="<?php echo esc_attr( $heading_id ); ?>"><?php esc_html_e( 'Around the clock', 'team-status' ); ?></h3>
		<ul class="ts-world-list"<?php echo $rows ? '' : ' hidden'; ?>>
			<?php foreach ( $rows as $row ) : ?>
				<li class="ts-world-row" data-ts-tz="<?php echo esc_attr( $row['tz'] ); ?>">
					<span class="ts-world-clock" dir="ltr"><?php echo esc_html( $row['clock'] ); ?></span>
					<span class="ts-world-city"><?php echo esc_html( $row['city'] ); ?></span>
					<span class="ts-world-meta">
						<span class="ts-world-day"><?php echo esc_html( $row['day'] ); ?></span>
						<span class="ts-world-offset"><?php echo esc_html( $row['label'] ); ?></span>
					</span>
					<span class="ts-world-who"><?php echo esc_html( implode( ', ', $row['names'] ) ); ?></span>
				</li>
			<?php endforeach; ?>
		</ul>
		<p class="ts-world-empty"<?php echo $rows ? ' hidden' : ''; ?>><?php esc_html_e( 'No timezones to show.', 'team-status' ); ?></p>
	</aside>
	<?php
}

/**
 * Chronological upcoming schedules for this week. Hub Team pane and Team page share the markup.
 *
 * @param string $wrap_id Element id, unique per surface.
 */
function render_upcoming( string $wrap_id ): void {
	$rows       = team_upcoming();
	$heading_id = $wrap_id . '-label';
	?>
	<aside class="ts-upcoming" id="<?php echo esc_attr( $wrap_id ); ?>" aria-labelledby="<?php echo esc_attr( $heading_id ); ?>">
		<h3 class="ts-upcoming-heading" id="<?php echo esc_attr( $heading_id ); ?>"><?php esc_html_e( 'Coming up', 'team-status' ); ?></h3>
		<ul class="ts-upcoming-list"<?php echo $rows ? '' : ' hidden'; ?>>
			<?php foreach ( $rows as $row ) : ?>
				<li class="ts-upcoming-row" data-team-user="<?php echo esc_attr( (string) $row['id'] ); ?>">
					<span class="ts-week-who"><?php echo esc_html( $row['name'] ); ?></span>
					<span class="ts-plan-badge"><?php esc_html_e( 'Scheduled', 'team-status' ); ?></span>
					<span class="team-status-emoji"><?php echo esc_html( $row['emoji'] ); ?></span>
					<span class="team-status-label"><?php echo esc_html( $row['label'] ); ?></span>
					<span class="ts-upcoming-when"><?php echo esc_html( wp_date( 'D H:i', (int) $row['at'] ) ); ?></span>
					<?php
					$repeat_text = repeat_label( isset( $row['repeat'] ) ? (string) $row['repeat'] : '' );
					if ( '' !== $repeat_text ) {
						echo '<span class="ts-repeat-badge">' . esc_html( $repeat_text ) . '</span>';
					}
					?>
				</li>
			<?php endforeach; ?>
		</ul>
		<p class="ts-upcoming-empty"<?php echo $rows ? ' hidden' : ''; ?>><?php esc_html_e( 'Nothing scheduled this week.', 'team-status' ); ?></p>
	</aside>
	<?php
}

/**
 * Group Team boards without hiding them, so locked tests still see every strip.
 *
 * @param string $surface hub or page.
 */
function render_team_clusters( string $surface ): void {
	$hub = 'hub' === $surface;
	$now = $hub ? 'team-status-hub-now' : 'team-status-page-now';
	$tog = $hub ? 'team-status-hub-together' : 'team-status-page-together';
	$aro = $hub ? 'team-status-hub-around' : 'team-status-page-around';
	?>
	<div class="ts-team-clusters">
		<div class="ts-team-cluster" id="<?php echo esc_attr( $now ); ?>" aria-labelledby="<?php echo esc_attr( $now ); ?>-label">
			<h4 class="ts-team-cluster-heading" id="<?php echo esc_attr( $now ); ?>-label"><?php esc_html_e( 'Now', 'team-status' ); ?></h4>
			<?php
			render_bulletin( $hub ? 'team-status-hub-bulletin' : 'team-status-page-bulletin' );
			render_free( $hub ? 'team-status-hub-free' : 'team-status-page-free' );
			render_help( $hub ? 'team-status-hub-help' : 'team-status-page-help' );
			render_blocks( $hub ? 'team-status-hub-blocks' : 'team-status-page-blocks' );
			if ( $hub ) {
				render_duty( 'team-status-hub-duty', 'team-status-hub-duty-user', 'team-status-hub-duty-from', 'team-status-hub-duty-to', 'team-status-hub-duty-add' );
			} else {
				render_duty( 'team-status-page-duty', 'team-status-page-duty-user', 'team-status-page-duty-from', 'team-status-page-duty-to', 'team-status-page-duty-add' );
			}
			render_backs( $hub ? 'team-status-hub-back' : 'team-status-page-back' );
			?>
		</div>
		<div class="ts-team-cluster" id="<?php echo esc_attr( $tog ); ?>" aria-labelledby="<?php echo esc_attr( $tog ); ?>-label">
			<h4 class="ts-team-cluster-heading" id="<?php echo esc_attr( $tog ); ?>-label"><?php esc_html_e( 'Together', 'team-status' ); ?></h4>
			<?php
			if ( $hub ) {
				render_rooms( 'team-status-hub-rooms', 'team-status-hub-room-name', 'team-status-hub-room-join' );
			} else {
				render_rooms( 'team-status-page-rooms', 'team-status-page-room-name', 'team-status-page-room-join' );
			}
			render_pairs( $hub ? 'team-status-hub-pairs' : 'team-status-page-pairs' );
			render_standups( $hub ? 'team-status-hub-standup' : 'team-status-page-standup' );
			render_drives( $hub ? 'team-status-hub-drive' : 'team-status-page-drive' );
			?>
		</div>
		<div class="ts-team-cluster" id="<?php echo esc_attr( $aro ); ?>" aria-labelledby="<?php echo esc_attr( $aro ); ?>-label">
			<h4 class="ts-team-cluster-heading" id="<?php echo esc_attr( $aro ); ?>-label"><?php esc_html_e( 'Around', 'team-status' ); ?></h4>
			<?php
			render_overlap( $hub ? 'team-status-hub-overlap' : 'team-status-page-overlap' );
			render_world( $hub ? 'team-status-hub-world' : 'team-status-page-world' );
			render_where( $hub ? 'team-status-hub-where' : 'team-status-page-where' );
			render_upcoming( $hub ? 'team-status-hub-next' : 'team-status-page-next' );
			?>
		</div>
	</div>
	<?php
}

/**
 * Group Week-pane boards without hiding them, so locked tests still see every strip.
 *
 * @param string $surface hub or page.
 */
function render_week_clusters( string $surface ): void {
	$hub = 'hub' === $surface;
	$now = $hub ? 'team-status-hub-week-now' : 'team-status-page-week-now';
	$tog = $hub ? 'team-status-hub-week-together' : 'team-status-page-week-together';
	$aro = $hub ? 'team-status-hub-week-around' : 'team-status-page-week-around';
	?>
	<div class="ts-week-clusters">
		<div class="ts-week-cluster" id="<?php echo esc_attr( $now ); ?>" aria-labelledby="<?php echo esc_attr( $now ); ?>-label">
			<h4 class="ts-week-cluster-heading" id="<?php echo esc_attr( $now ); ?>-label"><?php esc_html_e( 'Now', 'team-status' ); ?></h4>
			<?php
			render_today_briefing( $hub ? 'team-status-hub-today' : 'team-status-page-today' );
			render_feed( $hub ? 'team-status-hub-feed' : 'team-status-page-feed' );
			?>
		</div>
		<div class="ts-week-cluster" id="<?php echo esc_attr( $tog ); ?>" aria-labelledby="<?php echo esc_attr( $tog ); ?>-label">
			<h4 class="ts-week-cluster-heading" id="<?php echo esc_attr( $tog ); ?>-label"><?php esc_html_e( 'Together', 'team-status' ); ?></h4>
			<?php
			render_team_days( $hub ? 'team-status-hub-days' : 'team-status-page-days' );
			render_meet( $hub ? 'team-status-hub-meet' : 'team-status-page-meet' );
			render_avail( $hub ? 'team-status-hub-avail' : 'team-status-page-avail' );
			?>
		</div>
		<div class="ts-week-cluster" id="<?php echo esc_attr( $aro ); ?>" aria-labelledby="<?php echo esc_attr( $aro ); ?>-label">
			<h4 class="ts-week-cluster-heading" id="<?php echo esc_attr( $aro ); ?>-label"><?php esc_html_e( 'Around', 'team-status' ); ?></h4>
			<?php
			if ( $hub ) {
				render_holidays( 'team-status-hub-holidays', 'team-status-hub-holiday-day', 'team-status-hub-holiday-add' );
			} else {
				render_holidays( 'team-status-page-holidays', 'team-status-page-holiday-day', 'team-status-page-holiday-add' );
			}
			render_month_board( $hub ? 'team-status-hub-month' : 'team-status-page-month' );
			?>
		</div>
	</div>
	<?php
}

/**
 * Newest status changes this week. Hub Week pane and Team page share the markup.
 *
 * @param string $wrap_id Element id, unique per surface.
 */
function render_feed( string $wrap_id ): void {
	$rows       = team_feed();
	$heading_id = $wrap_id . '-label';
	?>
	<aside class="ts-feed" id="<?php echo esc_attr( $wrap_id ); ?>" aria-labelledby="<?php echo esc_attr( $heading_id ); ?>">
		<h3 class="ts-feed-heading" id="<?php echo esc_attr( $heading_id ); ?>"><?php esc_html_e( 'Activity', 'team-status' ); ?></h3>
		<ol class="ts-feed-list"<?php echo $rows ? '' : ' hidden'; ?>>
			<?php foreach ( $rows as $row ) : ?>
				<li class="ts-feed-row" data-team-user="<?php echo esc_attr( (string) $row['id'] ); ?>">
					<span class="ts-feed-when" dir="ltr"><?php echo esc_html( wp_date( 'D H:i', (int) $row['at'] ) ); ?></span>
					<span class="ts-week-who"><?php echo esc_html( $row['name'] ); ?></span>
					<span class="team-status-emoji"><?php echo esc_html( $row['emoji'] ); ?></span>
					<span class="team-status-label"><?php echo esc_html( $row['label'] ); ?></span>
					<?php if ( '' !== (string) $row['note'] ) : ?>
						<span class="team-status-note"><?php echo esc_html( (string) $row['note'] ); ?></span>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ol>
		<p class="ts-feed-empty"<?php echo $rows ? ' hidden' : ''; ?>><?php esc_html_e( 'No activity this week.', 'team-status' ); ?></p>
	</aside>
	<?php
}

/**
 * Today’s briefing. Hub and Team page share the markup; JS refills with textContent.
 *
 * @param string $wrap_id Element id, unique per surface.
 */
function render_today_briefing( string $wrap_id ): void {
	$today      = team_today();
	$online     = (int) $today['online'];
	$heading_id = $wrap_id . '-label';
	$today_key  = ( new \DateTimeImmutable( 'today', wp_timezone() ) )->format( 'Y-m-d' );
	?>
	<aside class="ts-today" id="<?php echo esc_attr( $wrap_id ); ?>" data-ts-today="<?php echo esc_attr( $today_key ); ?>" aria-labelledby="<?php echo esc_attr( $heading_id ); ?>">
		<h3 class="ts-today-heading" id="<?php echo esc_attr( $heading_id ); ?>"><?php esc_html_e( 'Today', 'team-status' ); ?></h3>
		<p class="ts-today-online">
			<?php
			echo esc_html(
				sprintf(
					/* translators: %s: number of people online */
					__( '%s online', 'team-status' ),
					number_format_i18n( $online )
				)
			);
			?>
		</p>
		<ul class="ts-today-ooo-list"<?php echo $today['ooo'] ? '' : ' hidden'; ?>>
			<?php foreach ( $today['ooo'] as $row ) : ?>
				<li class="ts-today-ooo" data-team-user="<?php echo esc_attr( (string) $row['id'] ); ?>">
					<span class="ts-week-who"><?php echo esc_html( $row['name'] ); ?></span>
					<span class="ts-ooo-badge"><?php esc_html_e( 'OOO', 'team-status' ); ?></span>
					<?php if ( ! empty( $row['coverName'] ) ) : ?>
						<span class="ts-today-cover">
							<?php
							echo esc_html(
								sprintf(
									/* translators: %s: teammate name */
									__( 'Covered by %s', 'team-status' ),
									$row['coverName']
								)
							);
							?>
						</span>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
		<ul class="ts-today-plan-list"<?php echo $today['plans'] ? '' : ' hidden'; ?>>
			<?php foreach ( $today['plans'] as $row ) : ?>
				<li class="ts-today-plan" data-team-user="<?php echo esc_attr( (string) $row['id'] ); ?>">
					<span class="ts-week-who"><?php echo esc_html( $row['name'] ); ?></span>
					<span class="ts-plan-badge"><?php esc_html_e( 'Scheduled', 'team-status' ); ?></span>
					<span class="team-status-emoji"><?php echo esc_html( $row['emoji'] ); ?></span>
					<span class="team-status-label"><?php echo esc_html( $row['label'] ); ?></span>
					<span class="ts-week-plan-when"><?php echo esc_html( wp_date( 'H:i', (int) $row['at'] ) ); ?></span>
				</li>
			<?php endforeach; ?>
		</ul>
	</aside>
	<?php
}

/**
 * Download the team calendar. Hub Week pane and Team page use distinct ids.
 *
 * @param string $button_id Element id, unique per surface.
 */
function render_calendar_button( string $button_id ): void {
	?>
	<p class="ts-ics-wrap">
		<button type="button" class="ts-ics" id="<?php echo esc_attr( $button_id ); ?>">
			<?php esc_html_e( 'Download calendar', 'team-status' ); ?>
		</button>
	</p>
	<?php
}

/**
 * Shared team holidays. Hub Week pane and Team page use distinct ids.
 *
 * @param string $wrap_id Element id for the strip.
 * @param string $day_id  Date input id, unique per surface.
 * @param string $add_id  Add button id, unique per surface.
 */
function render_holidays( string $wrap_id, string $day_id, string $add_id ): void {
	$days       = holidays();
	$heading_id = $wrap_id . '-label';
	$has        = array() !== $days;
	?>
	<aside class="ts-holidays" id="<?php echo esc_attr( $wrap_id ); ?>" aria-labelledby="<?php echo esc_attr( $heading_id ); ?>">
		<h3 class="ts-holidays-heading" id="<?php echo esc_attr( $heading_id ); ?>"><?php esc_html_e( 'Team holidays', 'team-status' ); ?></h3>
		<ul class="ts-holidays-list"<?php echo $has ? '' : ' hidden'; ?>>
			<?php foreach ( $days as $day ) : ?>
				<li class="ts-holiday-chip" data-ts-day="<?php echo esc_attr( $day ); ?>">
					<span class="ts-holiday-day"><?php echo esc_html( $day ); ?></span>
					<button type="button" class="ts-holiday-clear" data-ts-day="<?php echo esc_attr( $day ); ?>">
						<?php esc_html_e( 'Remove', 'team-status' ); ?>
					</button>
				</li>
			<?php endforeach; ?>
		</ul>
		<p class="ts-holidays-empty"<?php echo $has ? ' hidden' : ''; ?>><?php esc_html_e( 'No team holidays.', 'team-status' ); ?></p>
		<div class="ts-holidays-form">
			<label class="screen-reader-text" for="<?php echo esc_attr( $day_id ); ?>"><?php esc_html_e( 'Holiday date', 'team-status' ); ?></label>
			<input type="date" class="ts-holiday-day-input" id="<?php echo esc_attr( $day_id ); ?>" />
			<button type="button" class="ts-holiday-add" id="<?php echo esc_attr( $add_id ); ?>">
				<?php esc_html_e( 'Add holiday', 'team-status' ); ?>
			</button>
		</div>
	</aside>
	<?php
}

/**
 * Seven-day activity board. Hub and Team page share the markup; JS refills with textContent.
 *
 * @param string $board_id Element id, unique per surface.
 */
function render_week_board( string $board_id ): void {
	$days      = week_day_keys();
	$tz        = wp_timezone();
	$today     = ( new \DateTimeImmutable( 'today', $tz ) )->format( 'Y-m-d' );
	$by_day    = array();
	$ooo_rows  = team_week_ooo();
	$plan_rows = team_week_plans();
	foreach ( $days as $day ) {
		$by_day[ $day ] = array();
	}
	foreach ( team_week() as $event ) {
		$day = wp_date( 'Y-m-d', (int) $event['at'] );
		if ( ! isset( $by_day[ $day ] ) ) {
			continue;
		}
		$by_day[ $day ][] = $event;
	}
	$hours_rows = team_week_hours();
	$duty_rows  = duty_shifts();
	?>
	<div class="ts-week" id="<?php echo esc_attr( $board_id ); ?>">
		<div class="ts-week-days">
			<?php foreach ( $days as $day ) : ?>
				<?php
				$stamp      = ( new \DateTimeImmutable( $day . ' 12:00:00', $tz ) )->getTimestamp();
				$is_today   = $day === $today;
				$is_holiday = is_holiday( $day );
				$is_duty    = false;
				$classes    = 'ts-week-day';
				foreach ( $duty_rows as $shift ) {
					if ( duty_covers_day( $shift, $day ) ) {
						$is_duty = true;
						break;
					}
				}
				if ( $is_today ) {
					$classes .= ' is-today';
				}
				if ( $is_holiday ) {
					$classes .= ' is-holiday';
				}
				if ( $is_duty ) {
					$classes .= ' is-duty';
				}
				?>
				<div class="<?php echo esc_attr( $classes ); ?>" data-ts-day="<?php echo esc_attr( $day ); ?>">
					<p class="ts-week-label">
						<span class="ts-week-dow"><?php echo esc_html( wp_date( 'D', $stamp ) ); ?></span>
						<span class="ts-week-num"><?php echo esc_html( wp_date( 'j', $stamp ) ); ?></span>
					</p>
					<span class="ts-week-holiday"<?php echo $is_holiday ? '' : ' hidden'; ?>><?php esc_html_e( 'Holiday', 'team-status' ); ?></span>
					<span class="ts-week-duty"<?php echo $is_duty ? '' : ' hidden'; ?>><?php esc_html_e( 'On call', 'team-status' ); ?></span>
					<ol class="ts-week-hours-list" aria-label="<?php echo esc_attr__( 'Working hours', 'team-status' ); ?>">
						<?php foreach ( $hours_rows as $hours_row ) : ?>
							<?php
							if ( isset( $hours_row['day'] ) && $day !== $hours_row['day'] ) {
								continue;
							}
							?>
							<li class="ts-week-hours" data-team-user="<?php echo esc_attr( (string) $hours_row['id'] ); ?>">
								<span class="ts-week-who"><?php echo esc_html( $hours_row['name'] ); ?></span>
								<span class="ts-week-hours-track" dir="ltr">
									<span class="ts-day-hours"<?php echo $hours_row['hours'] ? ' style="' . esc_attr( $hours_row['hours'] ) . '"' : ''; ?>></span>
									<span class="ts-day-hours ts-day-hours-2"<?php echo $hours_row['split'] ? '' : ' hidden'; ?><?php echo $hours_row['hours2'] ? ' style="' . esc_attr( $hours_row['hours2'] ) . '"' : ''; ?>></span>
								</span>
								<span class="ts-week-hours-range"><?php echo esc_html( $hours_row['from'] . '–' . $hours_row['to'] ); ?></span>
							</li>
						<?php endforeach; ?>
					</ol>
					<ol class="ts-week-events">
						<?php foreach ( $by_day[ $day ] as $event ) : ?>
							<li
								class="ts-week-event"
								data-team-user="<?php echo esc_attr( (string) $event['id'] ); ?>"
								style="--ts-hue: <?php echo esc_attr( (string) avatar_hue( (int) $event['id'] ) ); ?>"
							>
								<span class="ts-week-who"><?php echo esc_html( $event['name'] ); ?></span>
								<span class="team-status-emoji"><?php echo esc_html( $event['emoji'] ); ?></span>
								<span class="team-status-label"><?php echo esc_html( $event['label'] ); ?></span>
							</li>
						<?php endforeach; ?>
					</ol>
					<ol class="ts-week-ooo-list" aria-label="<?php echo esc_attr__( 'Out of office', 'team-status' ); ?>">
						<?php foreach ( $ooo_rows as $row ) : ?>
							<?php if ( ooo_covers_day( $row, $day ) ) : ?>
								<li
									class="ts-week-ooo"
									data-team-user="<?php echo esc_attr( (string) $row['id'] ); ?>"
								>
									<span class="ts-week-who"><?php echo esc_html( $row['name'] ); ?></span>
									<span class="ts-ooo-badge"><?php echo esc_html__( 'OOO', 'team-status' ); ?></span>
									<?php if ( '' !== $row['note'] ) : ?>
										<span class="ts-week-ooo-note"><?php echo esc_html( $row['note'] ); ?></span>
									<?php endif; ?>
									<?php if ( ! empty( $row['coverName'] ) ) : ?>
										<span class="ts-week-ooo-cover">
											<?php
											echo esc_html(
												sprintf(
													/* translators: %s: teammate name */
													__( 'Covered by %s', 'team-status' ),
													$row['coverName']
												)
											);
											?>
										</span>
									<?php endif; ?>
								</li>
							<?php endif; ?>
						<?php endforeach; ?>
					</ol>
					<ol class="ts-week-plan-list" aria-label="<?php echo esc_attr__( 'Scheduled', 'team-status' ); ?>">
						<?php foreach ( $plan_rows as $plan_row ) : ?>
							<?php if ( isset( $plan_row['day'] ) && $day === $plan_row['day'] ) : ?>
								<li
									class="ts-week-plan"
									data-team-user="<?php echo esc_attr( (string) $plan_row['id'] ); ?>"
								>
									<span class="ts-week-who"><?php echo esc_html( $plan_row['name'] ); ?></span>
									<span class="ts-plan-badge"><?php echo esc_html__( 'Scheduled', 'team-status' ); ?></span>
									<span class="team-status-emoji"><?php echo esc_html( $plan_row['emoji'] ); ?></span>
									<span class="team-status-label"><?php echo esc_html( $plan_row['label'] ); ?></span>
									<span class="ts-week-plan-when"><?php echo esc_html( wp_date( 'H:i', (int) $plan_row['at'] ) ); ?></span>
								</li>
							<?php endif; ?>
						<?php endforeach; ?>
					</ol>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
	<?php
}

/**
 * Current-month board for out of office and scheduled statuses. Hub Week pane and Team page share the markup.
 *
 * @param string $wrap_id Element id, unique per surface.
 */
function render_month_board( string $wrap_id ): void {
	$cells      = month_grid_cells();
	$tz         = wp_timezone();
	$today      = ( new \DateTimeImmutable( 'today', $tz ) )->format( 'Y-m-d' );
	$ooo_rows   = team_month_ooo();
	$plan_rows  = team_month_plans();
	$duty_rows  = duty_shifts();
	$heading_id = $wrap_id . '-label';
	?>
	<aside class="ts-month" id="<?php echo esc_attr( $wrap_id ); ?>" aria-labelledby="<?php echo esc_attr( $heading_id ); ?>">
		<h3 class="ts-month-heading" id="<?php echo esc_attr( $heading_id ); ?>">
			<?php esc_html_e( 'This month', 'team-status' ); ?>
			<span class="ts-month-name"><?php echo esc_html( wp_date( 'F Y' ) ); ?></span>
		</h3>
		<div class="ts-month-weekdays" dir="ltr">
			<?php foreach ( week_day_keys() as $weekday ) : ?>
				<?php $stamp = ( new \DateTimeImmutable( $weekday . ' 12:00:00', $tz ) )->getTimestamp(); ?>
				<span><?php echo esc_html( wp_date( 'D', $stamp ) ); ?></span>
			<?php endforeach; ?>
		</div>
		<div class="ts-month-days" dir="ltr">
			<?php foreach ( $cells as $cell ) : ?>
				<?php
				$day        = (string) $cell['day'];
				$stamp      = ( new \DateTimeImmutable( $day . ' 12:00:00', $tz ) )->getTimestamp();
				$in_month   = ! empty( $cell['in'] );
				$is_holiday = is_holiday( $day );
				$is_duty    = false;
				$classes    = 'ts-month-day';
				foreach ( $duty_rows as $shift ) {
					if ( duty_covers_day( $shift, $day ) ) {
						$is_duty = true;
						break;
					}
				}
				if ( $in_month ) {
					$classes .= ' is-in';
				} else {
					$classes .= ' is-out';
				}
				if ( $today === $day ) {
					$classes .= ' is-today';
				}
				if ( $is_holiday ) {
					$classes .= ' is-holiday';
				}
				if ( $is_duty ) {
					$classes .= ' is-duty';
				}
				?>
				<div class="<?php echo esc_attr( $classes ); ?>" data-ts-day="<?php echo esc_attr( $day ); ?>">
					<p class="ts-month-num"><?php echo esc_html( wp_date( 'j', $stamp ) ); ?></p>
					<span class="ts-month-holiday"<?php echo $is_holiday ? '' : ' hidden'; ?>><?php esc_html_e( 'Holiday', 'team-status' ); ?></span>
					<span class="ts-month-duty"<?php echo $is_duty ? '' : ' hidden'; ?>><?php esc_html_e( 'On call', 'team-status' ); ?></span>
					<ol class="ts-month-ooo-list" aria-label="<?php echo esc_attr__( 'Out of office', 'team-status' ); ?>">
						<?php foreach ( $ooo_rows as $row ) : ?>
							<?php if ( ooo_covers_day( $row, $day ) ) : ?>
								<li class="ts-month-ooo" data-team-user="<?php echo esc_attr( (string) $row['id'] ); ?>">
									<span class="ts-week-who"><?php echo esc_html( $row['name'] ); ?></span>
									<span class="ts-ooo-badge"><?php echo esc_html__( 'OOO', 'team-status' ); ?></span>
								</li>
							<?php endif; ?>
						<?php endforeach; ?>
					</ol>
					<ol class="ts-month-plan-list" aria-label="<?php echo esc_attr__( 'Scheduled', 'team-status' ); ?>">
						<?php foreach ( $plan_rows as $plan_row ) : ?>
							<?php if ( isset( $plan_row['day'] ) && $day === $plan_row['day'] ) : ?>
								<li class="ts-month-plan" data-team-user="<?php echo esc_attr( (string) $plan_row['id'] ); ?>">
									<span class="team-status-emoji"><?php echo esc_html( $plan_row['emoji'] ); ?></span>
									<span class="team-status-label"><?php echo esc_html( $plan_row['label'] ); ?></span>
								</li>
							<?php endif; ?>
						<?php endforeach; ?>
					</ol>
				</div>
			<?php endforeach; ?>
		</div>
	</aside>
	<?php
}

/**
 * Panel lives in the footer so #wpadminbar overflow rules cannot clip it.
 */
function render_panel(): void {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return;
	}

	$current = get_status( get_current_user_id() );
	$people  = team();
	$online  = online_count();
	$theme   = current_theme( get_current_user_id() );
	$light   = 'light' === $theme;
	?>
	<div id="team-status-panel" hidden role="dialog" aria-modal="false" aria-labelledby="team-status-panel-title" data-ts-theme="<?php echo esc_attr( $theme ); ?>">
		<div class="ts-panel-glow" aria-hidden="true"></div>
		<header class="ts-panel-head">
			<div>
				<p class="ts-kicker"><?php esc_html_e( 'Team Status', 'team-status' ); ?></p>
				<h2 id="team-status-panel-title"><?php esc_html_e( 'Who is around', 'team-status' ); ?></h2>
				<a class="ts-skip-team" href="#team-status-filter"><?php esc_html_e( 'Skip to the team', 'team-status' ); ?></a>
			</div>
			<div class="ts-panel-head-meta">
				<p class="ts-online-pill">
					<span class="ts-online-pill-dot" aria-hidden="true"></span>
					<span data-ts-online-count><?php echo esc_html( (string) $online ); ?></span>
					<?php esc_html_e( 'online', 'team-status' ); ?>
				</p>
				<button
					type="button"
					id="team-status-theme"
					class="ts-panel-theme"
					aria-pressed="<?php echo $light ? 'true' : 'false'; ?>"
					aria-label="<?php echo $light ? esc_attr__( 'Switch to dark appearance', 'team-status' ) : esc_attr__( 'Switch to light appearance', 'team-status' ); ?>"
				>
					<svg class="ts-theme-sun" viewBox="0 0 20 20" width="16" height="16" aria-hidden="true" focusable="false"<?php echo $light ? ' hidden' : ''; ?>>
						<circle cx="10" cy="10" r="3.2" fill="currentColor" />
						<path fill="currentColor" d="M9.2 1.5h1.6v2.6H9.2zm0 14.4h1.6v2.6H9.2zM1.5 9.2h2.6v1.6H1.5zm14.4 0h2.6v1.6h-2.6zM3.4 3.4l1.8 1.8-1.1 1.1-1.8-1.8zm10.5 10.5 1.8 1.8-1.1 1.1-1.8-1.8zM4.1 14.8l1.8-1.8 1.1 1.1-1.8 1.8zm10.7-10.7 1.8-1.8 1.1 1.1-1.8 1.8z" />
					</svg>
					<svg class="ts-theme-moon" viewBox="0 0 20 20" width="16" height="16" aria-hidden="true" focusable="false"<?php echo $light ? '' : ' hidden'; ?>>
						<path fill="currentColor" d="M8.2 2.4a7.4 7.4 0 1 0 9.4 9.3A6.2 6.2 0 0 1 8.2 2.4z" />
					</svg>
				</button>
				<button type="button" id="team-status-close" class="ts-panel-close" aria-label="<?php esc_attr_e( 'Close', 'team-status' ); ?>">
					<svg viewBox="0 0 20 20" width="16" height="16" aria-hidden="true" focusable="false">
						<path fill="currentColor" d="M14.95 6.46 11.41 10l3.54 3.54-1.41 1.41L10 11.41 6.46 14.95 5.05 13.54 8.59 10 5.05 6.46l1.41-1.41L10 8.59l3.54-3.54z" />
					</svg>
				</button>
			</div>
			<nav id="team-status-tabs" class="ts-panel-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Hub sections', 'team-status' ); ?>">
				<button type="button" role="tab" id="team-status-tab-you" aria-controls="team-status-pane-you" aria-selected="true">
					<?php esc_html_e( 'Status', 'team-status' ); ?>
				</button>
				<button type="button" role="tab" id="team-status-tab-team" aria-controls="team-status-pane-team" aria-selected="false">
					<?php esc_html_e( 'Team', 'team-status' ); ?>
				</button>
				<button type="button" role="tab" id="team-status-tab-week" aria-controls="team-status-pane-week" aria-selected="false">
					<?php esc_html_e( 'Week', 'team-status' ); ?>
				</button>
			</nav>
		</header>

		<div class="ts-panel-body">
		<div id="team-status-pane-you" class="ts-pane is-active" role="tabpanel" aria-labelledby="team-status-tab-you">
		<section class="ts-section" aria-labelledby="team-status-you-label">
			<h3 id="team-status-you-label"><?php esc_html_e( 'Your status', 'team-status' ); ?></h3>
			<p class="ts-field ts-command">
				<label class="screen-reader-text" for="team-status-command"><?php esc_html_e( 'Find a status', 'team-status' ); ?></label>
				<input
					type="search"
					id="team-status-command"
					placeholder="<?php esc_attr_e( 'Find a status…', 'team-status' ); ?>"
					autocomplete="off"
					role="combobox"
					aria-autocomplete="list"
					aria-expanded="false"
					aria-controls="team-status-command-list"
				/>
				<ul id="team-status-command-list" class="ts-command-list" hidden role="listbox" aria-label="<?php esc_attr_e( 'Matching statuses', 'team-status' ); ?>"></ul>
			</p>
			<div class="team-status-choices">
				<?php foreach ( statuses() as $key => $info ) : ?>
					<button
						type="button"
						data-team-status="<?php echo esc_attr( $key ); ?>"
						aria-pressed="<?php echo $key === $current['key'] ? 'true' : 'false'; ?>"
					>
						<span class="ts-choice-emoji" aria-hidden="true"><?php echo esc_html( $info['emoji'] ); ?></span>
						<span class="ts-choice-label"><?php echo esc_html( $info['label'] ); ?></span>
					</button>
				<?php endforeach; ?>
			</div>
			<?php
			$extras = extra_statuses();
			$custom = $extras['custom'];
			if ( 'custom' === $current['key'] ) {
				$custom['emoji'] = $current['emoji'];
				$custom['label'] = $current['label'];
			}
			?>
			<details class="ts-more"<?php echo isset( $extras[ $current['key'] ] ) ? ' open' : ''; ?>>
				<summary><?php esc_html_e( 'More statuses', 'team-status' ); ?></summary>
				<?php foreach ( extra_status_groups() as $group ) : ?>
					<p class="ts-group-label"><?php echo esc_html( $group['label'] ); ?></p>
					<div class="team-status-choices ts-extra-choices">
						<?php foreach ( $group['keys'] as $key ) : ?>
							<?php if ( ! isset( $extras[ $key ] ) ) : ?>
								<?php continue; ?>
							<?php endif; ?>
							<button
								type="button"
								data-ts-preset="<?php echo esc_attr( $key ); ?>"
								aria-pressed="<?php echo $key === $current['key'] ? 'true' : 'false'; ?>"
							>
								<span class="ts-choice-emoji" aria-hidden="true"><?php echo esc_html( $extras[ $key ]['emoji'] ); ?></span>
								<span class="ts-choice-label"><?php echo esc_html( $extras[ $key ]['label'] ); ?></span>
							</button>
						<?php endforeach; ?>
					</div>
				<?php endforeach; ?>
				<p class="ts-field ts-custom">
					<label for="team-status-custom-emoji"><?php esc_html_e( 'Custom status', 'team-status' ); ?></label>
					<span class="ts-custom-row">
						<input
							type="text"
							id="team-status-custom-emoji"
							maxlength="8"
							value="<?php echo esc_attr( $custom['emoji'] ); ?>"
							aria-label="<?php esc_attr_e( 'Custom emoji', 'team-status' ); ?>"
						/>
						<input
							type="text"
							id="team-status-custom-label"
							maxlength="24"
							value="<?php echo 'custom' === $current['key'] ? esc_attr( $custom['label'] ) : ''; ?>"
							placeholder="<?php esc_attr_e( 'Your own label', 'team-status' ); ?>"
							aria-label="<?php esc_attr_e( 'Custom label', 'team-status' ); ?>"
						/>
						<button
							type="button"
							id="team-status-custom-apply"
							data-ts-preset="custom"
							aria-pressed="<?php echo 'custom' === $current['key'] ? 'true' : 'false'; ?>"
						>
							<?php esc_html_e( 'Use', 'team-status' ); ?>
						</button>
					</span>
				</p>
			</details>
			<p class="ts-field">
				<label for="team-status-note"><?php esc_html_e( 'Note', 'team-status' ); ?></label>
				<input
					type="text"
					id="team-status-note"
					maxlength="60"
					value="<?php echo esc_attr( $current['note'] ); ?>"
					placeholder="<?php esc_attr_e( 'What are you up to?', 'team-status' ); ?>"
					aria-describedby="team-status-note-count"
				/>
				<span id="team-status-note-count" class="ts-note-count" aria-live="polite"></span>
			</p>
			<p class="ts-field">
				<label for="team-status-minutes"><?php esc_html_e( 'Keep this status for', 'team-status' ); ?></label>
				<select id="team-status-minutes">
					<?php
					$duration_value = minutes_select_value( (int) $current['expires'] );
					$durations      = array(
						'0'      => __( 'Does not expire', 'team-status' ),
						'15'     => __( '15 minutes', 'team-status' ),
						'30'     => __( '30 minutes', 'team-status' ),
						'60'     => __( '1 hour', 'team-status' ),
						'120'    => __( '2 hours', 'team-status' ),
						'240'    => __( '4 hours', 'team-status' ),
						'today'  => __( 'Rest of today', 'team-status' ),
						'week'   => __( 'This week', 'team-status' ),
						'custom' => __( 'Custom…', 'team-status' ),
					);
					foreach ( $durations as $value => $label ) {
						?>
						<option value="<?php echo esc_attr( (string) $value ); ?>" <?php selected( $duration_value, (string) $value ); ?>>
							<?php echo esc_html( $label ); ?>
						</option>
						<?php
					}
					$custom_minutes = minutes_remaining( (int) $current['expires'] );
					if ( $custom_minutes < 15 ) {
						$custom_minutes = 45;
					}
					?>
				</select>
			</p>
			<p class="ts-field ts-custom-minutes" id="team-status-custom-minutes-wrap" <?php echo 'custom' === $duration_value ? '' : 'hidden'; ?>>
				<label for="team-status-minutes-custom"><?php esc_html_e( 'Minutes', 'team-status' ); ?></label>
				<input
					type="number"
					id="team-status-minutes-custom"
					min="15"
					max="10080"
					step="1"
					value="<?php echo esc_attr( (string) $custom_minutes ); ?>"
				/>
			</p>
			<?php
			render_you_save();
			render_you_clusters();
			?>
		</section>

		<?php $recent = status_history( get_current_user_id() ); ?>
		<section class="ts-section ts-history-wrap" aria-labelledby="team-status-history-label"<?php echo $recent ? '' : ' hidden'; ?>>
			<h3 id="team-status-history-label"><?php esc_html_e( 'Recent', 'team-status' ); ?></h3>
			<ol id="team-status-history" class="ts-history">
				<?php foreach ( $recent as $item ) : ?>
					<li>
						<button
							type="button"
							data-ts-history-key="<?php echo esc_attr( $item['key'] ); ?>"
							data-ts-history-note="<?php echo esc_attr( $item['note'] ); ?>"
							data-ts-history-emoji="<?php echo esc_attr( $item['emoji'] ); ?>"
							data-ts-history-label="<?php echo esc_attr( $item['label'] ); ?>"
						>
							<span class="team-status-emoji"><?php echo esc_html( $item['emoji'] ); ?></span>
							<span class="team-status-label"><?php echo esc_html( $item['label'] ); ?></span>
							<?php if ( '' !== $item['note'] ) : ?>
								<span class="ts-history-note"><?php echo esc_html( $item['note'] ); ?></span>
							<?php endif; ?>
						</button>
					</li>
				<?php endforeach; ?>
			</ol>
		</section>
		</div>

		<div id="team-status-pane-team" class="ts-pane is-active" role="tabpanel" aria-labelledby="team-status-tab-team">
		<section class="ts-section ts-section-team" aria-labelledby="team-status-team-label">
			<h3 id="team-status-team-label"><?php esc_html_e( 'The team', 'team-status' ); ?></h3>
			<div class="ts-hub-toolbar">
				<label class="screen-reader-text" for="team-status-filter"><?php esc_html_e( 'Filter the team', 'team-status' ); ?></label>
				<input type="search" id="team-status-filter" placeholder="<?php esc_attr_e( 'Filter people or statuses', 'team-status' ); ?>" />
				<label class="screen-reader-text" for="team-status-hub-sort"><?php esc_html_e( 'Sort', 'team-status' ); ?></label>
				<select id="team-status-hub-sort">
					<option value="online"><?php esc_html_e( 'Online first', 'team-status' ); ?></option>
					<option value="name"><?php esc_html_e( 'Name', 'team-status' ); ?></option>
					<option value="role"><?php esc_html_e( 'Role', 'team-status' ); ?></option>
				</select>
			</div>
			<?php render_status_chips( 'team-status-hub-chips' ); ?>
			<?php render_squad_chips( 'team-status-hub-squads' ); ?>
			<?php render_skill_chips( 'team-status-hub-skills' ); ?>
			<div class="team-status-list ts-panel-list">
				<?php foreach ( $people as $person ) : ?>
					<?php render_person_card( $person ); ?>
				<?php endforeach; ?>
			</div>
			<p id="team-status-panel-empty" class="ts-empty" role="status" hidden><?php esc_html_e( 'No one matches that search.', 'team-status' ); ?></p>
			<p class="ts-hub-more">
				<a id="team-status-hub-team" href="<?php echo esc_url( admin_url( 'users.php?page=team-status' ) ); ?>">
					<?php esc_html_e( 'Open the Team page', 'team-status' ); ?>
				</a>
				<a id="team-status-hub-wall" href="<?php echo esc_url( admin_url( 'users.php?page=team-status-wall' ) ); ?>">
					<?php esc_html_e( 'Open the wall', 'team-status' ); ?>
				</a>
			</p>
			<?php render_team_clusters( 'hub' ); ?>
		</section>
		</div>

		<div id="team-status-pane-week" class="ts-pane" role="tabpanel" aria-labelledby="team-status-tab-week" hidden>
		<section class="ts-section ts-section-week" aria-labelledby="team-status-week-label">
			<h3 id="team-status-week-label"><?php esc_html_e( 'This week', 'team-status' ); ?></h3>
			<?php render_calendar_button( 'team-status-hub-ics' ); ?>
			<?php render_week_board( 'team-status-hub-week' ); ?>
			<?php render_week_clusters( 'hub' ); ?>
		</section>
		</div>
		</div>
	</div>
	<?php
}

/**
 * Dashboard widget id is team_status_widget so tests can find #team_status_widget.
 */
function add_widget(): void {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return;
	}

	wp_add_dashboard_widget(
		'team_status_widget',
		__( 'Team Status', 'team-status' ),
		__NAMESPACE__ . '\\render_widget'
	);
}

/**
 * One row per teammate, with data-team-user and data-online for the live updater.
 */
function render_widget(): void {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return;
	}

	$online = online_count();
	?>
	<div class="ts-widget-head">
		<p class="ts-online-pill">
			<span class="ts-online-pill-dot" aria-hidden="true"></span>
			<span data-ts-online-count><?php echo esc_html( (string) $online ); ?></span>
			<?php esc_html_e( 'online', 'team-status' ); ?>
		</p>
	</div>
	<div class="ts-widget-toolbar">
		<label class="screen-reader-text" for="team-status-widget-filter"><?php esc_html_e( 'Filter the team', 'team-status' ); ?></label>
		<input type="search" id="team-status-widget-filter" placeholder="<?php esc_attr_e( 'Filter people or statuses', 'team-status' ); ?>" />
		<label class="screen-reader-text" for="team-status-widget-sort"><?php esc_html_e( 'Sort', 'team-status' ); ?></label>
		<select id="team-status-widget-sort">
			<option value="online"><?php esc_html_e( 'Online first', 'team-status' ); ?></option>
			<option value="name"><?php esc_html_e( 'Name', 'team-status' ); ?></option>
			<option value="role"><?php esc_html_e( 'Role', 'team-status' ); ?></option>
		</select>
	</div>
	<div class="team-status-list">
		<?php foreach ( team() as $person ) : ?>
			<?php render_person_card( $person ); ?>
		<?php endforeach; ?>
	</div>
	<p id="team-status-widget-empty" class="ts-empty" role="status" hidden><?php esc_html_e( 'No one matches that search.', 'team-status' ); ?></p>
	<p class="ts-widget-more">
		<a id="team-status-widget-team" href="<?php echo esc_url( admin_url( 'users.php?page=team-status' ) ); ?>">
			<?php esc_html_e( 'Open the Team page', 'team-status' ); ?>
		</a>
	</p>
	<?php
}

/**
 * @param array $columns Users table columns.
 * @return array
 */
function users_columns( $columns ) {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return $columns;
	}
	$columns['team_status'] = __( 'Status', 'team-status' );
	return $columns;
}

/**
 * @param string $output      Current column output.
 * @param string $column_name Column id.
 * @param int    $user_id     Row user ID.
 * @return string
 */
function users_column_content( $output, $column_name, $user_id ) {
	if ( 'team_status' !== $column_name || ! current_user_can( 'edit_posts' ) ) {
		return $output;
	}

	$user_id       = (int) $user_id;
	$status        = get_status( $user_id );
	$online        = is_online( $user_id );
	$dnd           = $online && is_dnd( $user_id );
	$quiet         = $online && is_quiet( $user_id );
	$ooo           = is_ooo( $user_id );
	$help          = needs_help( $user_id );
	$duty          = is_on_duty( $user_id );
	$seen_text     = $online ? '' : seen_label( last_seen_stamp( $user_id ) );
	$cover_text    = cover_label_for( $user_id );
	$handover_text = handover_label_for( $user_id );
	$place_text    = place_text( $user_id );
	$pair_text     = pair_text( $user_id );
	$squad_text    = squad_text( $user_id );
	$skill_text    = skill_text( $user_id );
	$block_text    = block_text( $user_id );
	$room_text     = room_text( $user_id );
	$back_text     = person_back( $user_id )['label'];

	return sprintf(
		'<span class="ts-user-status"><span class="ts-user-pill" data-team-user="%1$s" data-online="%2$s" data-ts-dnd="%3$s" data-ts-quiet="%38$s" data-ts-ooo="%10$s" data-ts-help="%19$s" data-ts-duty="%24$s" data-ts-skills="%33$s"><span class="ts-presence" aria-hidden="true"></span><span class="team-status-emoji">%4$s</span> <span class="team-status-label">%5$s</span><span class="ts-dnd-badge"%6$s>%7$s</span><span class="ts-quiet-badge"%39$s>%40$s</span><span class="ts-help-badge"%20$s>%21$s</span><span class="ts-duty-badge"%25$s>%26$s</span><span class="ts-ooo-badge"%11$s>%12$s</span><span class="ts-place-badge"%15$s>%16$s</span><span class="ts-squad-badge"%29$s>%30$s</span><span class="ts-skill-badge"%31$s>%32$s</span><span class="ts-pair-badge"%17$s>%18$s</span><span class="ts-room-badge"%27$s>%28$s</span><span class="ts-block-badge"%34$s>%35$s</span></span><span class="ts-user-seen"%8$s>%9$s</span><span class="ts-user-cover"%13$s>%14$s</span><span class="ts-user-handover"%36$s>%37$s</span><span class="ts-user-back"%22$s>%23$s</span></span>',
		esc_attr( (string) $user_id ),
		$online ? '1' : '0',
		$dnd ? '1' : '0',
		esc_html( $status['emoji'] ),
		esc_html( $status['label'] ),
		$dnd ? '' : ' hidden',
		esc_html__( 'DND', 'team-status' ),
		'' !== $seen_text ? '' : ' hidden',
		esc_html( $seen_text ),
		$ooo ? '1' : '0',
		$ooo ? '' : ' hidden',
		esc_html__( 'OOO', 'team-status' ),
		'' !== $cover_text ? '' : ' hidden',
		esc_html( $cover_text ),
		'' !== $place_text ? '' : ' hidden',
		esc_html( $place_text ),
		'' !== $pair_text ? '' : ' hidden',
		esc_html( $pair_text ),
		$help ? '1' : '0',
		$help ? '' : ' hidden',
		esc_html__( 'Help', 'team-status' ),
		'' !== $back_text ? '' : ' hidden',
		esc_html( $back_text ),
		$duty ? '1' : '0',
		$duty ? '' : ' hidden',
		esc_html__( 'On call', 'team-status' ),
		'' !== $room_text ? '' : ' hidden',
		esc_html( $room_text ),
		'' !== $squad_text ? '' : ' hidden',
		esc_html( $squad_text ),
		'' !== $skill_text ? '' : ' hidden',
		esc_html( $skill_text ),
		esc_attr( implode( ' ', current_skills( $user_id ) ) ),
		'' !== $block_text ? '' : ' hidden',
		esc_html__( 'Blocked', 'team-status' ),
		'' !== $handover_text ? '' : ' hidden',
		esc_html( $handover_text ),
		$quiet ? '1' : '0',
		$quiet ? '' : ' hidden',
		esc_html__( 'Quiet', 'team-status' )
	);
}

/**
 * @param array $columns Posts or pages table columns.
 * @return array
 */
function posts_here_columns( $columns ) {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return $columns;
	}

	$out = array();
	foreach ( $columns as $key => $label ) {
		if ( 'date' === $key ) {
			$out['team_status_here'] = __( 'Here', 'team-status' );
		}
		$out[ $key ] = $label;
	}
	if ( ! isset( $out['team_status_here'] ) ) {
		$out['team_status_here'] = __( 'Here', 'team-status' );
	}
	return $out;
}

/**
 * Who is on this post right now. Uses screen inside META_CHOICE; hides people the viewer cannot read.
 *
 * @param string $column      Column id.
 * @param int    $post_id     Row post ID.
 * @param string $extra_class Extra class on the slot, for comments vs posts.
 */
function posts_here_column_content( $column, $post_id, $extra_class = '' ): void {
	if ( 'team_status_here' !== $column || ! current_user_can( 'edit_posts' ) ) {
		return;
	}

	$post_id = (int) $post_id;
	$found   = array();
	foreach ( team() as $person ) {
		if ( ! $person['online'] ) {
			continue;
		}
		$screen = screen_for_viewer( (int) $person['id'] );
		if ( empty( $screen['id'] ) || $post_id !== (int) $screen['id'] ) {
			continue;
		}
		$found[] = $person;
	}

	$class = 'ts-post-editors';
	if ( is_string( $extra_class ) && '' !== $extra_class ) {
		$class .= ' ' . sanitize_html_class( $extra_class );
	}

	echo '<span class="' . esc_attr( $class ) . '" data-ts-post="' . esc_attr( (string) $post_id ) . '"';
	if ( array() === $found ) {
		echo ' hidden';
	}
	echo '>';
	foreach ( $found as $person ) {
		echo '<span class="ts-here-pill" data-team-user="' . esc_attr( (string) $person['id'] ) . '">';
		echo '<span class="ts-avatar" style="--ts-hue: ' . esc_attr( (string) avatar_hue( (int) $person['id'] ) ) . '" aria-hidden="true">';
		echo esc_html( initials( (string) $person['name'] ) );
		echo '</span>';
		echo '<span class="ts-here-name">' . esc_html( (string) $person['name'] ) . '</span>';
		echo '</span>';
	}
	echo '</span>';
}

/**
 * Who is on the parent post of this comment. Same screen meta as the posts list.
 *
 * @param string $column     Column id.
 * @param int    $comment_id Comment ID.
 */
function comments_here_column_content( $column, $comment_id ): void {
	$row = get_comment( (int) $comment_id );
	if ( ! $row ) {
		return;
	}

	posts_here_column_content( $column, (int) $row->comment_post_ID, 'ts-comment-editors' );
}

/**
 * Scripts and styles only for participants, and only in wp-admin.
 */
function enqueue_assets( $hook = '' ): void {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return;
	}

	$version = '2.0.0';
	$url     = plugins_url( 'assets/', PLUGIN_FILE );
	$hook    = (string) $hook;
	$deps    = array( 'heartbeat' );
	if ( 'post.php' === $hook || 'post-new.php' === $hook ) {
		$deps[] = 'wp-plugins';
		$deps[] = 'wp-edit-post';
		$deps[] = 'wp-element';
		$deps[] = 'wp-data';
	}

	wp_enqueue_style(
		'team-status',
		$url . 'team-status.css',
		array(),
		$version
	);

	wp_enqueue_script(
		'team-status',
		$url . 'team-status.js',
		$deps,
		$version,
		true
	);

	$hues = array();
	foreach ( team() as $person ) {
		$hues[ (string) $person['id'] ] = array(
			'initials' => initials( $person['name'] ),
			'hue'      => avatar_hue( (int) $person['id'] ),
			'role'     => person_role( (int) $person['id'] ),
		);
	}

	wp_localize_script(
		'team-status',
		'teamStatusSettings',
		array(
			'statusUrl'       => rest_url( 'team-status/v1/status' ),
			'planUrl'         => rest_url( 'team-status/v1/plan' ),
			'queueUrl'        => rest_url( 'team-status/v1/queue' ),
			'queue'           => current_queue( get_current_user_id() ),
			'queueMax'        => QUEUE_MAX,
			'queueAdded'      => __( 'Added to the schedule.', 'team-status' ),
			'queueRemoved'    => __( 'Removed from the schedule.', 'team-status' ),
			'queueRemove'     => __( 'Remove', 'team-status' ),
			'historyUrl'      => rest_url( 'team-status/v1/history' ),
			'nonce'           => wp_create_nonce( 'wp_rest' ),
			'saved'           => __( 'Status saved.', 'team-status' ),
			'planned'         => __( 'Status scheduled.', 'team-status' ),
			'planCleared'     => __( 'Schedule cancelled.', 'team-status' ),
			/* translators: 1: status label, 2: scheduled time */
			'planSummary'     => __( 'Scheduled: %1$s at %2$s', 'team-status' ),
			'repeatDaily'     => __( 'Every day', 'team-status' ),
			'repeatWeekly'    => __( 'Every week', 'team-status' ),
			'failed'          => __( 'Could not save status.', 'team-status' ),
			'copied'          => __( 'Status copied.', 'team-status' ),
			'copyFailed'      => __( 'Could not copy status.', 'team-status' ),
			/* translators: 1: current note length, 2: maximum note length */
			'noteCount'       => __( '%1$s / %2$s', 'team-status' ),
			'people'          => $hues,
			'now'             => time(),
			'clocks'          => team_clocks(),
			'flags'           => team_flags(),
			'history'         => status_history( get_current_user_id() ),
			'plan'            => current_plan( get_current_user_id() ),
			'week'            => team_week(),
			'weekDays'        => week_day_keys(),
			'oooWeek'         => team_week_ooo(),
			'planWeek'        => team_week_plans(),
			'planWeekLabel'   => __( 'Scheduled', 'team-status' ),
			'monthOoo'        => team_month_ooo(),
			'monthPlans'      => team_month_plans(),
			/* translators: %s: number of people online */
			'todayOnline'     => __( '%s online', 'team-status' ),
			'screens'         => team_screens(),
			/* translators: %s: post title */
			'editingTemplate' => __( 'Editing %s', 'team-status' ),
			'times'           => team_times(),
			'siteTz'          => wp_timezone()->getName(),
			'siteToday'       => ( new \DateTimeImmutable( 'today', wp_timezone() ) )->format( 'Y-m-d' ),
			'seen'            => team_seen(),
			'offHoursLabel'   => __( 'Off hours', 'team-status' ),
			'dayInHours'      => __( 'In hours', 'team-status' ),
			'dayNoHours'      => __( 'No hours set', 'team-status' ),
			'currentId'       => get_current_user_id(),
			'idleAfter'       => 5 * MINUTE_IN_SECONDS * 1000,
			'dndLabel'        => __( 'DND', 'team-status' ),
			'helpLabel'       => __( 'Help', 'team-status' ),
			'quietLabel'      => __( 'Quiet', 'team-status' ),
			'youLabel'        => __( 'You', 'team-status' ),
			'chipAll'         => __( 'All', 'team-status' ),
			'chipOnline'      => __( 'Online', 'team-status' ),
			'roster'          => team(),
			'editorTitle'     => __( 'Team Status', 'team-status' ),
			'editorHere'      => __( 'On this post', 'team-status' ),
			'editorAround'    => __( 'The team', 'team-status' ),
			'editorOnline'    => __( 'online', 'team-status' ),
			'cheerUrl'        => rest_url( 'team-status/v1/cheer' ),
			'cheerEmojis'     => cheer_catalogue(),
			'cheers'          => team_cheers(),
			'cheerLabel'      => __( 'React', 'team-status' ),
			'themeUrl'        => rest_url( 'team-status/v1/theme' ),
			'theme'           => current_theme( get_current_user_id() ),
			'themeLightLabel' => __( 'Switch to light appearance', 'team-status' ),
			'themeDarkLabel'  => __( 'Switch to dark appearance', 'team-status' ),
			'oooUrl'          => rest_url( 'team-status/v1/ooo' ),
			'ooo'             => (object) team_ooo(),
			'oooLabel'        => __( 'OOO', 'team-status' ),
			/* translators: 1: first day, 2: last day */
			'oooSummary'      => __( 'Out %1$s – %2$s', 'team-status' ),
			'oooSaved'        => __( 'Out of office saved.', 'team-status' ),
			'oooCleared'      => __( 'Out of office cleared.', 'team-status' ),
			/* translators: %s: teammate name */
			'coveredBy'       => __( 'Covered by %s', 'team-status' ),
			/* translators: %s: teammate name */
			'coveringLabel'   => __( 'Covering %s', 'team-status' ),
			'coveringEmpty'   => __( 'Nobody left you a handover.', 'team-status' ),
			'placeUrl'        => rest_url( 'team-status/v1/place' ),
			'places'          => (object) team_places(),
			'squadUrl'        => rest_url( 'team-status/v1/squad' ),
			'squads'          => (object) team_squads(),
			'squadSaved'      => __( 'Squad saved.', 'team-status' ),
			'squadCleared'    => __( 'Squad cleared.', 'team-status' ),
			'skillUrl'        => rest_url( 'team-status/v1/skill' ),
			'skills'          => (object) team_skills(),
			'skillSaved'      => __( 'Skills saved.', 'team-status' ),
			'skillCleared'    => __( 'Skills cleared.', 'team-status' ),
			'placeSaved'      => __( 'Working from saved.', 'team-status' ),
			'placeCleared'    => __( 'Working from cleared.', 'team-status' ),
			'where'           => team_where(),
			'whereEmpty'      => __( 'Nobody here.', 'team-status' ),
			'pairUrl'         => rest_url( 'team-status/v1/pair' ),
			'pairs'           => (object) team_pairs(),
			'pairSaved'       => __( 'Working with saved.', 'team-status' ),
			'pairCleared'     => __( 'Working with cleared.', 'team-status' ),
			/* translators: %s: teammate name */
			'pairWith'        => __( 'With %s', 'team-status' ),
			'pairsEmpty'      => __( 'Nobody is pairing right now.', 'team-status' ),
			'standupUrl'      => rest_url( 'team-status/v1/standup' ),
			'standups'        => (object) team_standups(),
			'standupSaved'    => __( "Today's focus saved.", 'team-status' ),
			'standupCleared'  => __( "Today's focus cleared.", 'team-status' ),
			'standupsEmpty'   => __( 'No focus set for today.', 'team-status' ),
			'driveUrl'        => rest_url( 'team-status/v1/drive' ),
			'drives'          => (object) team_drives(),
			'driveSaved'      => __( 'Driving saved.', 'team-status' ),
			'driveCleared'    => __( 'Driving cleared.', 'team-status' ),
			'drivesEmpty'     => __( 'Nobody is driving a post.', 'team-status' ),
			/* translators: %s: post title */
			'driveLabel'      => __( 'Driving %s', 'team-status' ),
			'handoffUrl'      => rest_url( 'team-status/v1/handoff' ),
			'handoffSaved'    => __( 'Handoff sent.', 'team-status' ),
			'inboxUrl'        => rest_url( 'team-status/v1/inbox' ),
			'inbox'           => (object) inbox_payload( get_current_user_id() ),
			'inboxEmpty'      => __( 'Nobody handed you a post.', 'team-status' ),
			'inboxTaken'      => __( 'Handoff taken.', 'team-status' ),
			'inboxPassed'     => __( 'Handoff passed.', 'team-status' ),
			'setupUrl'        => rest_url( 'team-status/v1/setup' ),
			'setup'           => (object) setup_state( get_current_user_id() ),
			'setupSaved'      => __( 'Setup skipped.', 'team-status' ),
			'setupCleared'    => __( 'Setup is on again.', 'team-status' ),
			'worldSame'       => __( 'Same time', 'team-status' ),
			/* translators: %s: duration like 3h */
			'worldAhead'      => __( '%s ahead', 'team-status' ),
			/* translators: %s: duration like 3h */
			'worldBehind'     => __( '%s behind', 'team-status' ),
			'free'            => team_free(),
			'freeEmpty'       => __( 'Nobody is free right now.', 'team-status' ),
			'overlap'         => (object) team_overlap(),
			'overlapEmpty'    => __( 'No shared hours today.', 'team-status' ),
			/* translators: 1: start time HH:MM, 2: end time HH:MM */
			'overlapLabel'    => __( 'Shared hours %1$s–%2$s', 'team-status' ),
			'helpUrl'         => rest_url( 'team-status/v1/help' ),
			'help'            => team_help(),
			'helpSaved'       => __( 'Need help is on.', 'team-status' ),
			'helpCleared'     => __( 'Need help is off.', 'team-status' ),
			'helpEmpty'       => __( 'Nobody is asking for help.', 'team-status' ),
			'quietUrl'        => rest_url( 'team-status/v1/quiet' ),
			'quiet'           => (object) team_quiet(),
			'wantsQuiet'      => wants_quiet( get_current_user_id() ),
			'quietSaved'      => __( 'Quiet after hours is on.', 'team-status' ),
			'quietCleared'    => __( 'Quiet after hours is off.', 'team-status' ),
			'blockUrl'        => rest_url( 'team-status/v1/block' ),
			'blocks'          => (object) team_blocks(),
			'blockMax'        => BLOCK_MAX,
			'blockSaved'      => __( 'Blocker saved.', 'team-status' ),
			'blockCleared'    => __( 'Blocker removed.', 'team-status' ),
			'blockEmpty'      => __( 'Nobody is blocked.', 'team-status' ),
			'blockRemove'     => __( 'Remove', 'team-status' ),
			'blockLabel'      => __( 'Blocked', 'team-status' ),
			'backs'           => (object) team_backs(),
			'backsEmpty'      => __( 'Nobody has a return time.', 'team-status' ),
			'hoursDaysUrl'    => rest_url( 'team-status/v1/hours-days' ),
			'hoursDays'       => (object) current_week_days( get_current_user_id() ),
			'hoursDaysSaved'  => __( 'Weekday hours saved.', 'team-status' ),
			'feedMax'         => FEED_MAX,
			'feedEmpty'       => __( 'No activity this week.', 'team-status' ),
			'sceneUrl'        => rest_url( 'team-status/v1/scene' ),
			'sceneSaved'      => __( 'Scene applied.', 'team-status' ),
			'routineUrl'      => rest_url( 'team-status/v1/routine' ),
			'routineSaveUrl'  => rest_url( 'team-status/v1/routine-save' ),
			'routines'        => (object) routines_payload( get_current_user_id() ),
			'routineMax'      => ROUTINE_MAX,
			'routineSaved'    => __( 'Routine saved.', 'team-status' ),
			'routineApplied'  => __( 'Routine applied.', 'team-status' ),
			'routineCleared'  => __( 'Routine cleared.', 'team-status' ),
			'routineSaveHere' => __( 'Save here', 'team-status' ),
			'routineClear'    => __( 'Clear routine', 'team-status' ),
			'calendarUrl'     => rest_url( 'team-status/v1/calendar' ),
			'calendarSaved'   => __( 'Calendar downloaded.', 'team-status' ),
			'calendarFailed'  => __( 'Could not download the calendar.', 'team-status' ),
			'holidaysUrl'     => rest_url( 'team-status/v1/holidays' ),
			'holidays'        => holidays(),
			'holidaySaved'    => __( 'Team holiday saved.', 'team-status' ),
			'holidayCleared'  => __( 'Team holiday removed.', 'team-status' ),
			'holidayFailed'   => __( 'Could not save the holiday.', 'team-status' ),
			'holidayRemove'   => __( 'Remove', 'team-status' ),
			'holidayEmpty'    => __( 'No team holidays.', 'team-status' ),
			'meet'            => team_week_overlap(),
			'meetEmpty'       => __( 'No shared hours this week.', 'team-status' ),
			'dutyUrl'         => rest_url( 'team-status/v1/duty' ),
			'duty'            => duty_shifts(),
			'dutySaved'       => __( 'On-call saved.', 'team-status' ),
			'dutyCleared'     => __( 'On-call removed.', 'team-status' ),
			'dutyFailed'      => __( 'Could not save the on-call shift.', 'team-status' ),
			'dutyRemove'      => __( 'Remove', 'team-status' ),
			'dutyEmpty'       => __( 'Nobody is on call.', 'team-status' ),
			'dutyLabel'       => __( 'On call', 'team-status' ),
			'avail'           => team_avail(),
			'availHoliday'    => __( 'Holiday', 'team-status' ),
			'availOoo'        => __( 'OOO', 'team-status' ),
			'availOff'        => __( 'Off', 'team-status' ),
			'availAllDay'     => __( 'All day', 'team-status' ),
			'roomUrl'         => rest_url( 'team-status/v1/room' ),
			'rooms'           => team_rooms(),
			'roomSaved'       => __( 'Joined the room.', 'team-status' ),
			'roomCleared'     => __( 'Left the room.', 'team-status' ),
			'roomFailed'      => __( 'Could not join the room.', 'team-status' ),
			'roomLeave'       => __( 'Leave', 'team-status' ),
			'roomEmpty'       => __( 'Nobody is in a room.', 'team-status' ),
			/* translators: %s: room name */
			'roomIn'          => __( 'In %s', 'team-status' ),
			'bulletinUrl'     => rest_url( 'team-status/v1/bulletin' ),
			'bulletin'        => (object) bulletin(),
			'bulletinSaved'   => __( 'Team note saved.', 'team-status' ),
			'bulletinCleared' => __( 'Team note cleared.', 'team-status' ),
			'bulletinEmpty'   => __( 'No team note yet.', 'team-status' ),
			/* translators: %s: teammate name */
			'bulletinBy'      => __( 'Posted by %s', 'team-status' ),
		)
	);
}

/**
 * Users → Team grid. edit_posts matches the rest of the plugin.
 */
function add_team_page(): void {
	add_users_page(
		__( 'Team', 'team-status' ),
		__( 'Team', 'team-status' ),
		'edit_posts',
		'team-status',
		__NAMESPACE__ . '\\render_team_page'
	);
	add_users_page(
		__( 'Team wall', 'team-status' ),
		__( 'Team wall', 'team-status' ),
		'edit_posts',
		'team-status-wall',
		__NAMESPACE__ . '\\render_wall_page'
	);
}

/**
 * Full-screen kiosk board. Distinct ids from Users → Team.
 */
function is_wall_screen(): bool {
	if ( ! function_exists( 'get_current_screen' ) ) {
		return false;
	}
	$screen = get_current_screen();
	if ( ! $screen || empty( $screen->id ) ) {
		return false;
	}

	return false !== strpos( (string) $screen->id, 'team-status-wall' );
}

/**
 * Hide the wp-admin chrome so the wall can fill the screen.
 *
 * @param string $classes Body classes.
 */
function wall_body_class( $classes ) {
	if ( is_wall_screen() ) {
		$classes .= ' team-status-wall';
	}
	return $classes;
}

/**
 * Full-screen live board. Cards reuse the hub markup; no locked status buttons.
 */
function render_wall_page(): void {
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_die( esc_html__( 'You cannot view the team.', 'team-status' ) );
	}

	$people = team();
	$online = online_count();
	$theme  = current_theme( get_current_user_id() );
	?>
	<div class="ts-wall" id="team-status-wall" data-ts-theme="<?php echo esc_attr( $theme ); ?>">
		<header class="ts-wall-head">
			<p class="ts-wall-brand"><?php esc_html_e( 'Team Status', 'team-status' ); ?></p>
			<p class="ts-wall-online">
				<span class="ts-online-pill-dot" aria-hidden="true"></span>
				<span data-ts-online-count><?php echo esc_html( (string) $online ); ?></span>
				<?php esc_html_e( 'online', 'team-status' ); ?>
			</p>
			<p class="ts-wall-clock" id="team-status-wall-clock" data-ts-tz="<?php echo esc_attr( wp_timezone()->getName() ); ?>"></p>
			<a id="team-status-wall-back" href="<?php echo esc_url( admin_url( 'users.php?page=team-status' ) ); ?>">
				<?php esc_html_e( 'Back to Team', 'team-status' ); ?>
			</a>
		</header>
		<?php render_bulletin( 'team-status-wall-bulletin' ); ?>
		<div id="team-status-wall-grid" class="ts-wall-grid">
			<?php foreach ( $people as $person ) : ?>
				<?php render_person_card( $person ); ?>
			<?php endforeach; ?>
		</div>
	</div>
	<?php
}

/**
 * Full-page team board with search and sort. Cards reuse the hub markup.
 */
function render_team_page(): void {
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_die( esc_html__( 'You cannot view the team.', 'team-status' ) );
	}

	$people = team();
	$online = online_count();
	?>
	<div class="wrap ts-page">
		<h1><?php esc_html_e( 'Team', 'team-status' ); ?></h1>
		<p class="ts-online-pill">
			<span class="ts-online-pill-dot" aria-hidden="true"></span>
			<span data-ts-online-count><?php echo esc_html( (string) $online ); ?></span>
			<?php esc_html_e( 'online', 'team-status' ); ?>
		</p>
		<div class="ts-toolbar">
			<label class="screen-reader-text" for="team-status-search"><?php esc_html_e( 'Search the team', 'team-status' ); ?></label>
			<input type="search" id="team-status-search" placeholder="<?php esc_attr_e( 'Search people or statuses', 'team-status' ); ?>" />
			<label class="screen-reader-text" for="team-status-sort"><?php esc_html_e( 'Sort', 'team-status' ); ?></label>
			<select id="team-status-sort">
				<option value="online"><?php esc_html_e( 'Online first', 'team-status' ); ?></option>
				<option value="name"><?php esc_html_e( 'Name', 'team-status' ); ?></option>
				<option value="role"><?php esc_html_e( 'Role', 'team-status' ); ?></option>
			</select>
			<a id="team-status-page-wall" class="ts-page-wall" href="<?php echo esc_url( admin_url( 'users.php?page=team-status-wall' ) ); ?>">
				<?php esc_html_e( 'Open the wall', 'team-status' ); ?>
			</a>
		</div>
		<?php render_status_chips( 'team-status-page-chips' ); ?>
		<?php render_squad_chips( 'team-status-page-squads' ); ?>
		<?php render_skill_chips( 'team-status-page-skills' ); ?>
		<div id="team-status-grid" class="ts-grid">
			<?php foreach ( $people as $person ) : ?>
				<?php render_person_card( $person ); ?>
			<?php endforeach; ?>
		</div>
		<p id="team-status-empty" class="ts-empty" role="status" hidden><?php esc_html_e( 'No one matches that search.', 'team-status' ); ?></p>
		<?php render_team_clusters( 'page' ); ?>
		<section class="ts-week-wrap" aria-labelledby="team-status-week-heading">
			<h2 id="team-status-week-heading"><?php esc_html_e( 'This week', 'team-status' ); ?></h2>
			<?php render_calendar_button( 'team-status-ics' ); ?>
			<?php render_week_board( 'team-status-week' ); ?>
			<?php render_week_clusters( 'page' ); ?>
		</section>
	</div>
	<?php
}

/**
 * Presence card on profile.php and user-edit.php. Read-only; the hub still changes status.
 *
 * @param \WP_User $user Profile user.
 */
function render_profile_status( $user ): void {
	if ( ! current_user_can( 'edit_posts' ) || ! $user instanceof \WP_User ) {
		return;
	}

	$user_id = (int) $user->ID;
	$person  = null;
	foreach ( team() as $row ) {
		if ( $user_id === (int) $row['id'] ) {
			$person = $row;
			break;
		}
	}
	if ( ! $person ) {
		return;
	}

	$stored          = get_status( $user_id );
	$person['emoji'] = $stored['emoji'];
	$person['label'] = $stored['label'];
	$person['note']  = $stored['note'];
	$day             = viewer_day( $user_id );
	?>
	<div class="ts-profile" id="team-status-profile">
		<h2><?php esc_html_e( 'Team Status', 'team-status' ); ?></h2>
		<div class="ts-profile-card">
			<?php render_person_card( $person ); ?>
		</div>
		<?php if ( '' !== $day['from'] && '' !== $day['to'] ) : ?>
			<p class="ts-profile-hours">
				<?php
				echo esc_html(
					sprintf(
						/* translators: 1: start time, 2: end time, 3: timezone name */
						__( 'Hours %1$s–%2$s · %3$s', 'team-status' ),
						$day['from'],
						$day['to'],
						$day['tz']
					)
				);
				?>
			</p>
		<?php endif; ?>
		<?php if ( ! empty( $day['ooo']['from'] ) && ! empty( $day['ooo']['to'] ) ) : ?>
			<p class="ts-profile-ooo">
				<?php
				echo esc_html(
					sprintf(
						/* translators: 1: first day, 2: last day */
						__( 'Out %1$s – %2$s', 'team-status' ),
						$day['ooo']['from'],
						$day['ooo']['to']
					)
				);
				?>
			</p>
		<?php endif; ?>
		<?php if ( ! empty( $day['plan']['at'] ) ) : ?>
			<p class="ts-profile-plan">
				<span class="ts-plan-badge"><?php esc_html_e( 'Scheduled', 'team-status' ); ?></span>
				<span class="team-status-emoji"><?php echo esc_html( (string) $day['plan']['emoji'] ); ?></span>
				<span class="team-status-label"><?php echo esc_html( (string) $day['plan']['label'] ); ?></span>
				<span class="ts-profile-when"><?php echo esc_html( wp_date( 'D H:i', (int) $day['plan']['at'] ) ); ?></span>
			</p>
		<?php endif; ?>
	</div>
	<?php
}

add_action( 'admin_bar_menu', __NAMESPACE__ . '\\add_admin_bar', 80 );
add_action( 'admin_footer', __NAMESPACE__ . '\\render_panel' );
add_action( 'wp_dashboard_setup', __NAMESPACE__ . '\\add_widget' );
add_action( 'admin_enqueue_scripts', __NAMESPACE__ . '\\enqueue_assets' );
add_action( 'admin_menu', __NAMESPACE__ . '\\add_team_page' );
add_filter( 'admin_body_class', __NAMESPACE__ . '\\wall_body_class' );
add_filter( 'manage_users_columns', __NAMESPACE__ . '\\users_columns' );
add_filter( 'manage_users_custom_column', __NAMESPACE__ . '\\users_column_content', 10, 3 );
add_filter( 'manage_posts_columns', __NAMESPACE__ . '\\posts_here_columns' );
add_action( 'manage_posts_custom_column', __NAMESPACE__ . '\\posts_here_column_content', 10, 2 );
add_filter( 'manage_pages_columns', __NAMESPACE__ . '\\posts_here_columns' );
add_action( 'manage_pages_custom_column', __NAMESPACE__ . '\\posts_here_column_content', 10, 2 );
add_filter( 'manage_edit-comments_columns', __NAMESPACE__ . '\\posts_here_columns' );
add_action( 'manage_comments_custom_column', __NAMESPACE__ . '\\comments_here_column_content', 10, 2 );
add_action( 'show_user_profile', __NAMESPACE__ . '\\render_profile_status' );
add_action( 'edit_user_profile', __NAMESPACE__ . '\\render_profile_status' );
