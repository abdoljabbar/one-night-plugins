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
 * People with edit_posts, online first, then by name. Offline rows hide the chosen status.
 *
 * @return array<int, array{id: int, name: string, online: bool, emoji: string, label: string, note: string}>
 */
function team(): array {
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

	usort(
		$rows,
		static function ( array $a, array $b ): int {
			if ( $a['online'] !== $b['online'] ) {
				return $a['online'] ? -1 : 1;
			}
			return strcasecmp( $a['name'], $b['name'] );
		}
	);

	return $rows;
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
 * A normal wp-admin load by a participant counts as being here.
 */
function mark_seen_on_admin(): void {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return;
	}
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
	$response['team_status'] = array(
		'team'    => team(),
		'clocks'  => team_clocks(),
		'flags'   => team_flags(),
		'history' => status_history( get_current_user_id() ),
	);
	return $response;
}

/**
 * Logging out must drop last-seen so the person is offline at once, not after 180 seconds.
 *
 * @param int $user_id User ID WordPress is logging out.
 */
function mark_offline_on_logout( $user_id ): void {
	delete_user_meta( (int) $user_id, META_SEEN );
}

add_action( 'admin_init', __NAMESPACE__ . '\\mark_seen_on_admin' );
add_filter( 'heartbeat_received', __NAMESPACE__ . '\\heartbeat_received', 10, 2 );
add_action( 'wp_logout', __NAMESPACE__ . '\\mark_offline_on_logout' );
