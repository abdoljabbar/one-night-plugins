<?php
/**
 * Line-level diff. Nothing is stored.
 *
 * @package OneNight\PocketTools
 */

namespace OneNight\PocketTools;

defined( 'ABSPATH' ) || exit;

const DIFF_MAX_LINES = 400;
const DIFF_MAX_CHARS = 80000;

/**
 * Cap pasted text without turning it into HTML.
 *
 * @param mixed $value Raw REST value.
 */
function sanitize_diff_text( $value ): string {
	$value = is_string( $value ) ? $value : '';
	$value = wp_unslash( $value );
	$value = str_replace( "\0", '', $value );
	if ( strlen( $value ) > DIFF_MAX_CHARS ) {
		$value = substr( $value, 0, DIFF_MAX_CHARS );
	}
	return $value;
}

/**
 * @param string $text Raw text.
 * @param bool   $trim Strip trailing spaces per line.
 * @return array{lines: list<string>, truncated: bool}
 */
function split_diff_lines( string $text, bool $trim ): array {
	$text  = str_replace( array( "\r\n", "\r" ), "\n", $text );
	$lines = explode( "\n", $text );
	$cut   = count( $lines ) > DIFF_MAX_LINES;
	if ( $cut ) {
		$lines = array_slice( $lines, 0, DIFF_MAX_LINES );
	}
	if ( $trim ) {
		foreach ( $lines as $i => $line ) {
			$lines[ $i ] = rtrim( $line );
		}
	}
	return array(
		'lines'     => $lines,
		'truncated' => $cut,
	);
}

/**
 * Longest-common-subsequence line diff. Caps at DIFF_MAX_LINES.
 *
 * @param string $left  Before.
 * @param string $right After.
 * @param bool   $trim  Ignore trailing spaces.
 * @return array{rows: list<array{op: string, text: string}>, added: int, removed: int, same: int, truncated: bool}
 */
function line_diff( string $left, string $right, bool $trim = false ): array {
	$left_split  = split_diff_lines( $left, $trim );
	$right_split = split_diff_lines( $right, $trim );
	$a           = $left_split['lines'];
	$b           = $right_split['lines'];
	$n           = count( $a );
	$m           = count( $b );
	$dp          = array();
	for ( $i = 0; $i <= $n; $i++ ) {
		$dp[ $i ] = array_fill( 0, $m + 1, 0 );
	}
	for ( $i = $n - 1; $i >= 0; $i-- ) {
		for ( $j = $m - 1; $j >= 0; $j-- ) {
			if ( $a[ $i ] === $b[ $j ] ) {
				$dp[ $i ][ $j ] = 1 + $dp[ $i + 1 ][ $j + 1 ];
			} else {
				$dp[ $i ][ $j ] = max( $dp[ $i + 1 ][ $j ], $dp[ $i ][ $j + 1 ] );
			}
		}
	}

	$rows    = array();
	$added   = 0;
	$removed = 0;
	$same    = 0;
	$i       = 0;
	$j       = 0;
	while ( $i < $n && $j < $m ) {
		if ( $a[ $i ] === $b[ $j ] ) {
			$rows[] = array(
				'op'   => 'same',
				'text' => $a[ $i ],
			);
			++$same;
			++$i;
			++$j;
		} elseif ( $dp[ $i + 1 ][ $j ] >= $dp[ $i ][ $j + 1 ] ) {
			$rows[] = array(
				'op'   => 'del',
				'text' => $a[ $i ],
			);
			++$removed;
			++$i;
		} else {
			$rows[] = array(
				'op'   => 'add',
				'text' => $b[ $j ],
			);
			++$added;
			++$j;
		}
	}
	while ( $i < $n ) {
		$rows[] = array(
			'op'   => 'del',
			'text' => $a[ $i ],
		);
		++$removed;
		++$i;
	}
	while ( $j < $m ) {
		$rows[] = array(
			'op'   => 'add',
			'text' => $b[ $j ],
		);
		++$added;
		++$j;
	}

	return array(
		'rows'      => $rows,
		'added'     => $added,
		'removed'   => $removed,
		'same'      => $same,
		'truncated' => $left_split['truncated'] || $right_split['truncated'],
	);
}
