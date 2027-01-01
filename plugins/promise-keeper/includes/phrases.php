<?php
/**
 * Phrase list. Stored as one option, one phrase per line.
 *
 * @package OneNight\PromiseKeeper
 */

namespace OneNight\PromiseKeeper;

defined( 'ABSPATH' ) || exit;

/**
 * Built-in English and Persian promises.
 *
 * @return list<string>
 */
function default_phrases(): array {
	return array(
		'coming soon',
		'next week',
		'part 2 is on the way',
		'stay tuned',
		'to be continued',
		'coming shortly',
		'watch this space',
		'in a follow-up',
		'به‌زودی',
		'به زودی',
		'هفته‌ی بعد',
		'هفته بعد',
		'قسمت دوم در راه است',
		'منتظر باشید',
		'ادامه دارد',
	);
}

/**
 * @return list<string>
 */
function phrases(): array {
	$saved = get_option( OPTION_PHRASES, null );
	if ( ! is_array( $saved ) ) {
		return default_phrases();
	}
	$out = array();
	foreach ( $saved as $phrase ) {
		if ( ! is_string( $phrase ) ) {
			continue;
		}
		$phrase = trim( $phrase );
		if ( '' === $phrase ) {
			continue;
		}
		$out[] = $phrase;
	}
	return $out ? array_values( array_unique( $out ) ) : default_phrases();
}

/**
 * @param string $raw Textarea, one phrase per line.
 */
function save_phrases_text( string $raw ): void {
	$lines = preg_split( '/\R/u', $raw );
	if ( ! is_array( $lines ) ) {
		$lines = array();
	}
	$clean = array();
	foreach ( $lines as $line ) {
		$line = sanitize_text_field( trim( (string) $line ) );
		if ( '' !== $line ) {
			$clean[] = $line;
		}
	}
	update_option( OPTION_PHRASES, array_values( array_unique( $clean ) ), false );
}

/**
 * Textarea value.
 */
function phrases_text(): string {
	return implode( "\n", phrases() );
}
