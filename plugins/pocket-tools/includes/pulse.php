<?php
/**
 * Read-only site pulse: autoload weight, transients, rewrites, cron count.
 *
 * @package OneNight\PocketTools
 */

namespace OneNight\PocketTools;

defined( 'ABSPATH' ) || exit;

/**
 * Human size for a byte count.
 *
 * @param int $bytes Length.
 */
function format_bytes( int $bytes ): string {
	$bytes = max( 0, $bytes );
	if ( $bytes < 1024 ) {
		return sprintf(
			/* translators: %s: byte count */
			__( '%s B', 'pocket-tools' ),
			number_format_i18n( $bytes )
		);
	}
	$kb = $bytes / 1024;
	if ( $kb < 1024 ) {
		return sprintf(
			/* translators: %s: kilobytes */
			__( '%s KB', 'pocket-tools' ),
			number_format_i18n( $kb, 1 )
		);
	}
	return sprintf(
		/* translators: %s: megabytes */
		__( '%s MB', 'pocket-tools' ),
		number_format_i18n( $kb / 1024, 2 )
	);
}

/**
 * Snapshot of things that make a WordPress site feel slow. Names and sizes only.
 *
 * @return array{autoload_bytes: int, autoload: list<array{name: string, bytes: int}>, transients: int, rewrites: int, cron: int}
 */
function site_pulse(): array {
	$empty = array(
		'autoload_bytes' => 0,
		'autoload'       => array(),
		'transients'     => 0,
		'rewrites'       => 0,
		'cron'           => 0,
	);
	if ( ! can_manage() ) {
		return $empty;
	}

	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- read-only admin diagnostic, no extra table.
	$total = $wpdb->get_var( "SELECT COALESCE(SUM(LENGTH(option_value)),0) FROM {$wpdb->options} WHERE autoload IN ('yes','on','auto','auto-on')" );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- read-only admin diagnostic, no extra table.
	$heavy = $wpdb->get_results( "SELECT option_name AS name, LENGTH(option_value) AS bytes FROM {$wpdb->options} WHERE autoload IN ('yes','on','auto','auto-on') ORDER BY bytes DESC LIMIT 12" );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- read-only admin diagnostic, no extra table.
	$transients = $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE '_transient_%' AND option_name NOT LIKE '_transient_timeout_%'" );

	$autoload = array();
	if ( is_array( $heavy ) ) {
		foreach ( $heavy as $row ) {
			$name = isset( $row->name ) ? sanitize_text_field( (string) $row->name ) : '';
			if ( '' === $name ) {
				continue;
			}
			$autoload[] = array(
				'name'  => $name,
				'bytes' => isset( $row->bytes ) ? max( 0, (int) $row->bytes ) : 0,
			);
		}
	}

	$rules = get_option( 'rewrite_rules' );
	return array(
		'autoload_bytes' => max( 0, (int) $total ),
		'autoload'       => $autoload,
		'transients'     => max( 0, (int) $transients ),
		'rewrites'       => is_array( $rules ) ? count( $rules ) : 0,
		'cron'           => count( cron_events() ),
	);
}
