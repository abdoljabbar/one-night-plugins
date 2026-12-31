<?php
/**
 * Byte-mode QR encoder, versions 1–6, error correction M. No network.
 *
 * @package OneNight\PocketTools
 */

namespace OneNight\PocketTools;

defined( 'ABSPATH' ) || exit;

/**
 * @return array<int, array{size: int, data: int, ec: int, blocks: int}>
 */
function qr_versions(): array {
	return array(
		1 => array(
			'size'   => 21,
			'data'   => 16,
			'ec'     => 10,
			'blocks' => 1,
		),
		2 => array(
			'size'   => 25,
			'data'   => 28,
			'ec'     => 16,
			'blocks' => 1,
		),
		3 => array(
			'size'   => 29,
			'data'   => 44,
			'ec'     => 26,
			'blocks' => 1,
		),
		4 => array(
			'size'   => 33,
			'data'   => 64,
			'ec'     => 18,
			'blocks' => 2,
		),
		5 => array(
			'size'   => 37,
			'data'   => 86,
			'ec'     => 24,
			'blocks' => 2,
		),
		6 => array(
			'size'   => 41,
			'data'   => 108,
			'ec'     => 16,
			'blocks' => 4,
		),
	);
}

/**
 * @param string $text Payload, treated as raw bytes.
 * @return array{size: int, modules: list<list<int>>}|\WP_Error
 */
function qr_matrix( $text ) {
	if ( ! is_string( $text ) ) {
		return new \WP_Error( 'pocket_tools_qr', __( 'Nothing to encode.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	if ( function_exists( 'mb_convert_encoding' ) ) {
		$converted = mb_convert_encoding( $text, 'UTF-8', 'UTF-8' );
		if ( is_string( $converted ) ) {
			$text = $converted;
		}
	}
	$bytes = array_values( unpack( 'C*', $text ) );
	if ( ! is_array( $bytes ) ) {
		$bytes = array();
	}
	$needed = 2 + count( $bytes );
	$picked = 0;
	foreach ( qr_versions() as $version => $spec ) {
		if ( $needed <= $spec['data'] ) {
			$picked = $version;
			break;
		}
	}
	if ( 0 === $picked ) {
		return new \WP_Error( 'pocket_tools_qr', __( 'That text is too long for the bundled encoder.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$spec    = qr_versions()[ $picked ];
	$data    = qr_data_codewords( $bytes, $spec['data'] );
	$blocks  = qr_ec_blocks( $data, $spec['blocks'], $spec['ec'] );
	$stream  = qr_interleave( $blocks );
	$modules = qr_place( $picked, $spec['size'], $stream );
	return array(
		'size'    => $spec['size'],
		'modules' => $modules,
	);
}

/**
 * @param list<int> $bytes Payload.
 * @param int       $capacity Data codewords.
 * @return list<int>
 */
function qr_data_codewords( array $bytes, int $capacity ): array {
	$bits = '0100' . str_pad( decbin( count( $bytes ) ), 8, '0', STR_PAD_LEFT );
	foreach ( $bytes as $byte ) {
		$bits .= str_pad( decbin( $byte ), 8, '0', STR_PAD_LEFT );
	}
	$limit = $capacity * 8;
	$bits .= '0000';
	if ( strlen( $bits ) > $limit ) {
		$bits = substr( $bits, 0, $limit );
	}
	$mod = strlen( $bits ) % 8;
	if ( 0 !== $mod && strlen( $bits ) < $limit ) {
		$bits .= str_repeat( '0', min( 8 - $mod, $limit - strlen( $bits ) ) );
	}
	$pads = array( '11101100', '00010001' );
	$need = $limit - strlen( $bits );
	$full = (int) floor( $need / 8 );
	for ( $p = 0; $p < $full; $p++ ) {
		$bits .= $pads[ $p % 2 ];
	}
	$bits = substr( $bits, 0, $limit );
	$out  = array();
	for ( $i = 0; $i < $capacity; $i++ ) {
		$out[] = bindec( substr( $bits, $i * 8, 8 ) );
	}
	return $out;
}

/**
 * @param list<int> $data Data codewords.
 * @param int       $block_count Block count.
 * @param int       $ec_per_block EC codewords per block.
 * @return list<array{data: list<int>, ec: list<int>}>
 */
function qr_ec_blocks( array $data, int $block_count, int $ec_per_block ): array {
	$block_len = (int) floor( count( $data ) / $block_count );
	$gen       = qr_rs_generator( $ec_per_block );
	$blocks    = array();
	for ( $b = 0; $b < $block_count; $b++ ) {
		$slice    = array_slice( $data, $b * $block_len, $block_len );
		$blocks[] = array(
			'data' => $slice,
			'ec'   => qr_rs_encode( $slice, $gen, $ec_per_block ),
		);
	}
	return $blocks;
}

/**
 * @param list<array{data: list<int>, ec: list<int>}> $blocks Blocks.
 * @return list<int>
 */
function qr_interleave( array $blocks ): array {
	$out      = array();
	$data_max = 0;
	$ec_max   = 0;
	foreach ( $blocks as $block ) {
		$data_max = max( $data_max, count( $block['data'] ) );
		$ec_max   = max( $ec_max, count( $block['ec'] ) );
	}
	for ( $i = 0; $i < $data_max; $i++ ) {
		foreach ( $blocks as $block ) {
			if ( isset( $block['data'][ $i ] ) ) {
				$out[] = $block['data'][ $i ];
			}
		}
	}
	for ( $i = 0; $i < $ec_max; $i++ ) {
		foreach ( $blocks as $block ) {
			if ( isset( $block['ec'][ $i ] ) ) {
				$out[] = $block['ec'][ $i ];
			}
		}
	}
	return $out;
}

/**
 * GF(256) tables for Reed–Solomon, polynomial 0x11d.
 *
 * @return array{exp: list<int>, log: array<int, int>}
 */
function qr_gf(): array {
	static $tables = null;
	if ( is_array( $tables ) ) {
		return $tables;
	}
	$exp = array_fill( 0, 512, 0 );
	$log = array_fill( 0, 256, 0 );
	$x   = 1;
	for ( $i = 0; $i < 255; $i++ ) {
		$exp[ $i ] = $x;
		$log[ $x ] = $i;
		$x       <<= 1;
		if ( $x & 0x100 ) {
			$x ^= 0x11d;
		}
	}
	for ( $i = 255; $i < 512; $i++ ) {
		$exp[ $i ] = $exp[ $i - 255 ];
	}
	$tables = array(
		'exp' => $exp,
		'log' => $log,
	);
	return $tables;
}

/**
 * @param int $degree EC symbols.
 * @return list<int>
 */
function qr_rs_generator( int $degree ): array {
	$gf   = qr_gf();
	$poly = array( 1 );
	for ( $i = 0; $i < $degree; $i++ ) {
		$poly_len = count( $poly );
		$next     = array_fill( 0, $poly_len + 1, 0 );
		$term     = $gf['exp'][ $i ];
		for ( $j = 0; $j < $poly_len; $j++ ) {
			$next[ $j ]     ^= $poly[ $j ];
			$next[ $j + 1 ] ^= qr_gf_mul( $poly[ $j ], $term, $gf );
		}
		$poly = $next;
	}
	return $poly;
}

/**
 * @param list<int> $data Data.
 * @param list<int> $gen  Generator.
 * @param int       $ec   EC length.
 * @return list<int>
 */
function qr_rs_encode( array $data, array $gen, int $ec ): array {
	$gf     = qr_gf();
	$result = array_merge( $data, array_fill( 0, $ec, 0 ) );
	$g_len  = count( $gen );
	$data_n = count( $data );
	for ( $i = 0; $i < $data_n; $i++ ) {
		$coef = $result[ $i ];
		if ( 0 === $coef ) {
			continue;
		}
		for ( $j = 0; $j < $g_len; $j++ ) {
			$result[ $i + $j ] ^= qr_gf_mul( $gen[ $j ], $coef, $gf );
		}
	}
	return array_slice( $result, count( $data ) );
}

/**
 * @param int                  $a  Factor.
 * @param int                  $b  Factor.
 * @param array{exp: list<int>, log: array<int, int>} $gf Tables.
 */
function qr_gf_mul( int $a, int $b, array $gf ): int {
	if ( 0 === $a || 0 === $b ) {
		return 0;
	}
	return $gf['exp'][ $gf['log'][ $a ] + $gf['log'][ $b ] ];
}

/**
 * @param int       $version Version.
 * @param int       $size    Modules per side.
 * @param list<int> $stream  Interleaved codewords.
 * @return list<list<int>>
 */
function qr_place( int $version, int $size, array $stream ): array {
	$grid = array();
	$lock = array();
	for ( $y = 0; $y < $size; $y++ ) {
		$grid[ $y ] = array_fill( 0, $size, 0 );
		$lock[ $y ] = array_fill( 0, $size, 0 );
	}
	qr_finder( $grid, $lock, 0, 0 );
	qr_finder( $grid, $lock, $size - 7, 0 );
	qr_finder( $grid, $lock, 0, $size - 7 );
	qr_separators( $lock, $size );
	qr_timing( $grid, $lock, $size );
	qr_alignment( $grid, $lock, $version, $size );
	qr_reserve_format( $lock, $size );
	$grid[ ( 4 * $version ) + 9 ][8] = 1;
	$lock[ ( 4 * $version ) + 9 ][8] = 1;

	$bits = '';
	foreach ( $stream as $word ) {
		$bits .= str_pad( decbin( $word ), 8, '0', STR_PAD_LEFT );
	}
	$bit_i = 0;
	$bit_n = strlen( $bits );
	$col   = $size - 1;
	$up    = true;
	while ( $col > 0 ) {
		if ( 6 === $col ) {
			--$col;
		}
		for ( $n = 0; $n < $size; $n++ ) {
			$row = $up ? ( $size - 1 - $n ) : $n;
			for ( $dx = 0; $dx < 2; $dx++ ) {
				$x = $col - $dx;
				if ( $lock[ $row ][ $x ] ) {
					continue;
				}
				$val = 0;
				if ( $bit_i < $bit_n ) {
					$val = ( '1' === $bits[ $bit_i ] ) ? 1 : 0;
					++$bit_i;
				}
				if ( 0 === ( ( $row + $x ) % 2 ) ) {
					$val = $val ? 0 : 1;
				}
				$grid[ $row ][ $x ] = $val;
			}
		}
		$up   = ! $up;
		$col -= 2;
	}
	qr_format( $grid, $size );
	return $grid;
}

/**
 * @param list<list<int>> $grid Grid.
 * @param list<list<int>> $lock Reserved.
 * @param int             $x    Left.
 * @param int             $y    Top.
 */
function qr_finder( array &$grid, array &$lock, int $x, int $y ): void {
	for ( $dy = 0; $dy < 7; $dy++ ) {
		for ( $dx = 0; $dx < 7; $dx++ ) {
			$edge                         = ( 0 === $dx || 6 === $dx || 0 === $dy || 6 === $dy );
			$core                         = ( $dx >= 2 && $dx <= 4 && $dy >= 2 && $dy <= 4 );
			$grid[ $y + $dy ][ $x + $dx ] = ( $edge || $core ) ? 1 : 0;
			$lock[ $y + $dy ][ $x + $dx ] = 1;
		}
	}
}

/**
 * @param list<list<int>> $lock Reserved.
 * @param int             $size Size.
 */
function qr_separators( array &$lock, int $size ): void {
	for ( $i = 0; $i < 8; $i++ ) {
		$lock[7][ $i ]             = 1;
		$lock[ $i ][7]             = 1;
		$lock[7][ $size - 8 + $i ] = 1;
		$lock[ $i ][ $size - 8 ]   = 1;
		$lock[ $size - 8 ][ $i ]   = 1;
		$lock[ $size - 8 + $i ][7] = 1;
	}
}

/**
 * @param list<list<int>> $grid Grid.
 * @param list<list<int>> $lock Reserved.
 * @param int             $size Size.
 */
function qr_timing( array &$grid, array &$lock, int $size ): void {
	for ( $i = 8; $i < $size - 8; $i++ ) {
		$grid[6][ $i ] = ( 0 === $i % 2 ) ? 1 : 0;
		$grid[ $i ][6] = ( 0 === $i % 2 ) ? 1 : 0;
		$lock[6][ $i ] = 1;
		$lock[ $i ][6] = 1;
	}
}

/**
 * @param list<list<int>> $grid    Grid.
 * @param list<list<int>> $lock    Reserved.
 * @param int             $version Version.
 * @param int             $size    Size.
 */
function qr_alignment( array &$grid, array &$lock, int $version, int $size ): void {
	if ( $version < 2 ) {
		return;
	}
	$pos = 4 * $version + 10;
	$x   = $pos;
	$y   = $pos;
	for ( $dy = -2; $dy <= 2; $dy++ ) {
		for ( $dx = -2; $dx <= 2; $dx++ ) {
			$edge                         = ( abs( $dx ) === 2 || abs( $dy ) === 2 );
			$core                         = ( 0 === $dx && 0 === $dy );
			$grid[ $y + $dy ][ $x + $dx ] = ( $edge || $core ) ? 1 : 0;
			$lock[ $y + $dy ][ $x + $dx ] = 1;
		}
	}
	unset( $size );
}

/**
 * @param list<list<int>> $lock Reserved.
 * @param int             $size Size.
 */
function qr_reserve_format( array &$lock, int $size ): void {
	for ( $i = 0; $i < 9; $i++ ) {
		$lock[8][ $i ] = 1;
		$lock[ $i ][8] = 1;
	}
	for ( $i = 0; $i < 8; $i++ ) {
		$lock[8][ $size - 1 - $i ] = 1;
		$lock[ $size - 1 - $i ][8] = 1;
	}
}

/**
 * EC level M, mask 0. Value 0x5412 is the masked format string.
 *
 * @param list<list<int>> $grid Grid.
 * @param int             $size Size.
 */
function qr_format( array &$grid, int $size ): void {
	$bits = str_pad( decbin( 0x5412 ), 15, '0', STR_PAD_LEFT );
	$map  = array(
		array( 8, 0 ),
		array( 8, 1 ),
		array( 8, 2 ),
		array( 8, 3 ),
		array( 8, 4 ),
		array( 8, 5 ),
		array( 8, 7 ),
		array( 8, 8 ),
		array( 7, 8 ),
		array( 5, 8 ),
		array( 4, 8 ),
		array( 3, 8 ),
		array( 2, 8 ),
		array( 1, 8 ),
		array( 0, 8 ),
	);
	foreach ( $map as $i => $pos ) {
		$bit                        = ( '1' === $bits[ $i ] ) ? 1 : 0;
		$grid[ $pos[0] ][ $pos[1] ] = $bit;
	}
	$second = array(
		array( $size - 1, 8 ),
		array( $size - 2, 8 ),
		array( $size - 3, 8 ),
		array( $size - 4, 8 ),
		array( $size - 5, 8 ),
		array( $size - 6, 8 ),
		array( $size - 7, 8 ),
		array( 8, $size - 8 ),
		array( 8, $size - 7 ),
		array( 8, $size - 6 ),
		array( 8, $size - 5 ),
		array( 8, $size - 4 ),
		array( 8, $size - 3 ),
		array( 8, $size - 2 ),
		array( 8, $size - 1 ),
	);
	foreach ( $second as $i => $pos ) {
		$bit                        = ( '1' === $bits[ $i ] ) ? 1 : 0;
		$grid[ $pos[0] ][ $pos[1] ] = $bit;
	}
}
