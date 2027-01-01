<?php
/**
 * Read-only cron list. No scheduling from this plugin.
 *
 * @package OneNight\PocketTools
 */

namespace OneNight\PocketTools;

defined( 'ABSPATH' ) || exit;

/**
 * @return list<array{hook: string, when: int, schedule: string}>
 */
function cron_events(): array {
	if ( ! current_user_can( 'manage_options' ) ) {
		return array();
	}
	$cron = _get_cron_array();
	if ( ! is_array( $cron ) ) {
		return array();
	}
	$rows = array();
	foreach ( $cron as $timestamp => $hooks ) {
		if ( ! is_array( $hooks ) ) {
			continue;
		}
		foreach ( $hooks as $hook => $events ) {
			if ( ! is_array( $events ) ) {
				continue;
			}
			foreach ( $events as $event ) {
				if ( ! is_array( $event ) ) {
					continue;
				}
				$schedule = isset( $event['schedule'] ) && is_string( $event['schedule'] ) && '' !== $event['schedule']
					? $event['schedule']
					: 'once';
				$rows[]   = array(
					'hook'     => sanitize_text_field( (string) $hook ),
					'when'     => (int) $timestamp,
					'schedule' => sanitize_key( $schedule ),
				);
			}
		}
	}
	usort(
		$rows,
		static function ( $a, $b ) {
			return $a['when'] <=> $b['when'];
		}
	);
	return array_slice( $rows, 0, 80 );
}
