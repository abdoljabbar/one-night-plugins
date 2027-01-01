<?php
/**
 * Site-timezone clock. Nothing is stored.
 *
 * @package OneNight\PocketTools
 */

namespace OneNight\PocketTools;

defined( 'ABSPATH' ) || exit;

/**
 * @param mixed $value Raw REST value.
 */
function sanitize_clock_value( $value ): string {
	$value = is_string( $value ) ? $value : '';
	$value = sanitize_text_field( $value );
	if ( strlen( $value ) > 80 ) {
		$value = substr( $value, 0, 80 );
	}
	return $value;
}

/**
 * @param int $ts Unix seconds.
 * @return array{unix: int, local: string, utc: string, rfc3339: string, relative: string, tz: string}|\WP_Error
 */
function format_clock( int $ts ) {
	if ( $ts <= 0 ) {
		return new \WP_Error( 'pocket_tools_clock', __( 'That is not a time this site understands.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$now  = time();
	$diff = human_time_diff( $ts, $now );
	if ( $ts >= $now ) {
		$relative = sprintf(
			/* translators: %s: human time difference */
			__( '%s from now', 'pocket-tools' ),
			$diff
		);
	} else {
		$relative = sprintf(
			/* translators: %s: human time difference */
			__( '%s ago', 'pocket-tools' ),
			$diff
		);
	}
	return array(
		'unix'     => $ts,
		'local'    => wp_date( 'Y-m-d H:i:s', $ts ),
		'utc'      => gmdate( 'Y-m-d H:i:s', $ts ),
		'rfc3339'  => wp_date( DATE_RFC3339, $ts ),
		'relative' => $relative,
		'tz'       => wp_timezone_string(),
	);
}

/**
 * Parse unix seconds, milliseconds, or a datetime. Empty means now.
 *
 * @param string $raw Input.
 * @return array{unix: int, local: string, utc: string, rfc3339: string, relative: string, tz: string}|\WP_Error
 */
function parse_clock( string $raw ) {
	$raw = trim( $raw );
	if ( '' === $raw ) {
		return format_clock( time() );
	}
	if ( preg_match( '/^\d{10}$/', $raw ) ) {
		return format_clock( (int) $raw );
	}
	if ( preg_match( '/^\d{13}$/', $raw ) ) {
		return format_clock( (int) floor( ( (int) $raw ) / 1000 ) );
	}
	$tz = wp_timezone();
	$dt = \date_create( $raw, $tz );
	if ( ! $dt instanceof \DateTimeInterface ) {
		return new \WP_Error( 'pocket_tools_clock', __( 'That is not a time this site understands.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	return format_clock( $dt->getTimestamp() );
}
