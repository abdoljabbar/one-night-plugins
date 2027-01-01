<?php
/**
 * Site pantry: leftover transients with preview, empty, and undo.
 *
 * @package OneNight\PocketTools
 */

namespace OneNight\PocketTools;

defined( 'ABSPATH' ) || exit;

/**
 * Transient names WordPress needs to keep.
 *
 * @return list<string>
 */
function pantry_denied(): array {
	return array(
		'update_core',
		'update_plugins',
		'update_themes',
	);
}

/**
 * Safe transient key. Letters, numbers, underscore, hyphen.
 *
 * @param string $key Raw key.
 */
function pantry_key( string $key ): string {
	$key = trim( $key );
	if ( '' === $key || strlen( $key ) > 172 ) {
		return '';
	}
	if ( ! preg_match( '/^[a-zA-Z0-9_-]+$/', $key ) ) {
		return '';
	}
	return $key;
}

/**
 * @param mixed $value Incoming keys.
 * @return list<string>
 */
function sanitize_pantry_keys( $value ): array {
	if ( ! is_array( $value ) ) {
		$value = array( $value );
	}
	$out = array();
	foreach ( $value as $item ) {
		$name = pantry_key( (string) $item );
		if ( '' === $name || in_array( $name, $out, true ) ) {
			continue;
		}
		$out[] = $name;
		if ( count( $out ) >= PANTRY_MAX ) {
			break;
		}
	}
	return $out;
}

/**
 * Whether this leftover may be emptied.
 *
 * @param string $key   Transient.
 * @param int    $bytes Serialized size.
 */
function pantry_can_empty( string $key, int $bytes ): bool {
	if ( '' === pantry_key( $key ) ) {
		return false;
	}
	if ( in_array( $key, pantry_denied(), true ) ) {
		return false;
	}
	if ( $bytes > PANTRY_BYTES ) {
		return false;
	}
	return true;
}

/**
 * Human remaining time. Names only — never the stored value.
 *
 * @param int $ttl Seconds left.
 */
function pantry_ttl_label( int $ttl ): string {
	$ttl = max( 0, $ttl );
	if ( $ttl <= 0 ) {
		return __( 'No timer', 'pocket-tools' );
	}
	if ( $ttl < HOUR_IN_SECONDS ) {
		$mins = max( 1, (int) round( $ttl / MINUTE_IN_SECONDS ) );
		return sprintf(
			/* translators: %s: minutes remaining */
			_n( '%s min left', '%s min left', $mins, 'pocket-tools' ),
			number_format_i18n( $mins )
		);
	}
	if ( $ttl < DAY_IN_SECONDS ) {
		$hours = max( 1, (int) round( $ttl / HOUR_IN_SECONDS ) );
		return sprintf(
			/* translators: %s: hours remaining */
			_n( '%s h left', '%s h left', $hours, 'pocket-tools' ),
			number_format_i18n( $hours )
		);
	}
	$days = max( 1, (int) round( $ttl / DAY_IN_SECONDS ) );
	return sprintf(
		/* translators: %s: days remaining */
		_n( '%s day left', '%s days left', $days, 'pocket-tools' ),
		number_format_i18n( $days )
	);
}

/**
 * Capability-closed error.
 *
 * @return \WP_Error
 */
function pantry_cap_error(): \WP_Error {
	return new \WP_Error( 'pocket_tools_cap', __( 'You cannot manage this site.', 'pocket-tools' ), array( 'status' => 403 ) );
}

/**
 * Leftover transients as jars. Names and sizes only.
 *
 * @return array{jars: list<array{key: string, bytes: int, size: string, fill: int, open: int, ttl: int, ttl_label: string}>, scanned: int, bytes: int, bytes_label: string}|\WP_Error
 */
function pantry_jars() {
	if ( ! can_manage() ) {
		return pantry_cap_error();
	}

	global $wpdb;
	$limit = (int) PANTRY_LIST;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- leftover transients live in options, no extra table.
	$rows = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT option_name AS name, LENGTH(option_value) AS bytes FROM {$wpdb->options} WHERE option_name LIKE %s AND option_name NOT LIKE %s ORDER BY bytes DESC LIMIT %d",
			$wpdb->esc_like( '_transient_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_' ) . '%',
			$limit
		)
	);

	$jars    = array();
	$scanned = 0;
	$total   = 0;
	$widest  = 1;
	if ( is_array( $rows ) ) {
		foreach ( $rows as $row ) {
			$option = isset( $row->name ) ? (string) $row->name : '';
			if ( 0 !== strpos( $option, '_transient_' ) ) {
				continue;
			}
			$key = pantry_key( substr( $option, 11 ) );
			if ( '' === $key ) {
				continue;
			}
			$bytes = isset( $row->bytes ) ? max( 0, (int) $row->bytes ) : 0;
			++$scanned;
			$total  += $bytes;
			$widest  = max( $widest, $bytes );
			$timeout = (int) get_option( '_transient_timeout_' . $key, 0 );
			$ttl     = $timeout > time() ? $timeout - time() : 0;
			$jars[]  = array(
				'key'       => $key,
				'bytes'     => $bytes,
				'size'      => format_bytes( $bytes ),
				'fill'      => 8,
				'open'      => pantry_can_empty( $key, $bytes ) ? 1 : 0,
				'ttl'       => $ttl,
				'ttl_label' => pantry_ttl_label( $ttl ),
			);
		}
	}

	foreach ( $jars as $i => $jar ) {
		$fill               = (int) round( 100 * (int) $jar['bytes'] / $widest );
		$jars[ $i ]['fill'] = max( 8, min( 100, $fill ) );
	}

	return array(
		'jars'        => $jars,
		'scanned'     => $scanned,
		'bytes'       => $total,
		'bytes_label' => format_bytes( $total ),
	);
}

/**
 * @param list<string> $keys Selected keys.
 * @return string
 */
function pantry_names_copy( array $keys ): string {
	return implode( ', ', $keys );
}

/**
 * Snapshot a live transient so undo can put it back.
 *
 * @param string $key Transient.
 * @return array{key: string, value: mixed, timeout: int}|null
 */
function pantry_snapshot( string $key ) {
	$key = pantry_key( $key );
	if ( '' === $key ) {
		return null;
	}
	$option = '_transient_' . $key;
	$found  = get_option( $option, '__pt_missing__' );
	if ( '__pt_missing__' === $found ) {
		return null;
	}
	$timeout = (int) get_option( '_transient_timeout_' . $key, 0 );
	$packed  = maybe_serialize( $found );
	if ( strlen( (string) $packed ) > PANTRY_BYTES ) {
		return null;
	}
	return array(
		'key'     => $key,
		'value'   => $found,
		'timeout' => $timeout,
	);
}

/**
 * Dry-run empty. Does not delete.
 *
 * @param mixed $keys Transient names.
 * @return array{keys: list<string>, copy: string, note: string}|\WP_Error
 */
function pantry_preview( $keys ) {
	if ( ! can_manage() ) {
		return pantry_cap_error();
	}
	$keys = sanitize_pantry_keys( $keys );
	if ( ! $keys ) {
		return new \WP_Error( 'pocket_tools_pantry', __( 'Choose a leftover jar first.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$board = pantry_jars();
	if ( is_wp_error( $board ) ) {
		return $board;
	}
	$known = array();
	foreach ( $board['jars'] as $jar ) {
		$known[ $jar['key'] ] = $jar;
	}
	$picked = array();
	$lines  = array();
	foreach ( $keys as $key ) {
		if ( ! isset( $known[ $key ] ) ) {
			return new \WP_Error( 'pocket_tools_pantry', __( 'That leftover is not on the shelf.', 'pocket-tools' ), array( 'status' => 400 ) );
		}
		$jar = $known[ $key ];
		if ( empty( $jar['open'] ) ) {
			return new \WP_Error( 'pocket_tools_pantry', __( 'That leftover stays on the shelf.', 'pocket-tools' ), array( 'status' => 400 ) );
		}
		$picked[] = $key;
		$lines[]  = $key . ' · ' . format_bytes( (int) $jar['bytes'] ) . ' · ' . (string) $jar['ttl_label'];
	}
	$copy = implode( "\n", $lines );
	return array(
		'keys' => $picked,
		'copy' => $copy,
		'note' => sprintf(
			/* translators: %s: transient names */
			__( 'Preview: would empty %s.', 'pocket-tools' ),
			pantry_names_copy( $picked )
		),
	);
}

/**
 * Delete selected transients and remember them for undo.
 *
 * @param mixed $keys Transient names.
 * @return array{keys: list<string>, note: string}|\WP_Error
 */
function pantry_empty( $keys ) {
	$prep = pantry_preview( $keys );
	if ( is_wp_error( $prep ) ) {
		return $prep;
	}
	$saved = array();
	foreach ( $prep['keys'] as $key ) {
		$snap = pantry_snapshot( $key );
		$gone = delete_transient( $key );
		if ( ! $gone && false !== get_transient( $key ) ) {
			if ( $saved ) {
				update_user_meta( get_current_user_id(), META_PANTRY, $saved );
			}
			return new \WP_Error( 'pocket_tools_pantry', __( 'WordPress would not empty that leftover.', 'pocket-tools' ), array( 'status' => 500 ) );
		}
		if ( is_array( $snap ) ) {
			$saved[] = $snap;
		}
	}
	update_user_meta( get_current_user_id(), META_PANTRY, $saved );
	return array(
		'keys' => $prep['keys'],
		'note' => sprintf(
			/* translators: %s: transient names */
			__( 'Emptied %s.', 'pocket-tools' ),
			pantry_names_copy( $prep['keys'] )
		),
	);
}

/**
 * Restore the jars this administrator last emptied.
 *
 * @return array{keys: list<string>, note: string}|\WP_Error
 */
function pantry_undo() {
	if ( ! can_manage() ) {
		return pantry_cap_error();
	}
	$uid  = get_current_user_id();
	$rows = get_user_meta( $uid, META_PANTRY, true );
	if ( ! is_array( $rows ) || ! $rows ) {
		return new \WP_Error( 'pocket_tools_pantry', __( 'No pantry leftovers to restore.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$restored = array();
	foreach ( $rows as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$key = isset( $row['key'] ) ? pantry_key( (string) $row['key'] ) : '';
		if ( '' === $key || in_array( $key, pantry_denied(), true ) ) {
			continue;
		}
		$value   = array_key_exists( 'value', $row ) ? $row['value'] : '';
		$timeout = isset( $row['timeout'] ) ? (int) $row['timeout'] : 0;
		$ttl     = $timeout > time() ? $timeout - time() : HOUR_IN_SECONDS;
		$ttl     = max( 60, min( YEAR_IN_SECONDS, $ttl ) );
		$set     = set_transient( $key, $value, $ttl );
		if ( ! $set ) {
			return new \WP_Error( 'pocket_tools_pantry', __( 'WordPress would not restore that leftover.', 'pocket-tools' ), array( 'status' => 500 ) );
		}
		$restored[] = $key;
	}
	delete_user_meta( $uid, META_PANTRY );
	if ( ! $restored ) {
		return new \WP_Error( 'pocket_tools_pantry', __( 'No pantry leftovers to restore.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	return array(
		'keys' => $restored,
		'note' => sprintf(
			/* translators: %s: transient names */
			__( 'Restored %s to the pantry.', 'pocket-tools' ),
			pantry_names_copy( $restored )
		),
	);
}
