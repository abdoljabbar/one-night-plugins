<?php
/**
 * Find promise phrases in post HTML and keep a sentence around each hit.
 *
 * @package OneNight\PromiseKeeper
 */

namespace OneNight\PromiseKeeper;

defined( 'ABSPATH' ) || exit;

/**
 * @param string $haystack Text.
 * @param string $needle   Phrase.
 * @param int    $offset   Byte or char offset depending on mbstring.
 */
function pk_stripos( string $haystack, string $needle, int $offset = 0 ) {
	if ( function_exists( 'mb_stripos' ) ) {
		return mb_stripos( $haystack, $needle, $offset );
	}
	return stripos( $haystack, $needle, $offset );
}

/**
 * @param string $text Text.
 */
function pk_len( string $text ): int {
	if ( function_exists( 'mb_strlen' ) ) {
		return mb_strlen( $text );
	}
	return strlen( $text );
}

/**
 * @param string $text   Text.
 * @param int    $start  Start.
 * @param int    $length Length.
 */
function pk_sub( string $text, int $start, ?int $length = null ): string {
	if ( function_exists( 'mb_substr' ) ) {
		return null === $length ? mb_substr( $text, $start ) : mb_substr( $text, $start, $length );
	}
	return null === $length ? substr( $text, $start ) : substr( $text, $start, $length );
}

/**
 * @param string $text Text.
 */
function pk_lower( string $text ): string {
	if ( function_exists( 'mb_strtolower' ) ) {
		return mb_strtolower( $text );
	}
	return strtolower( $text );
}

/**
 * Plain text of a post, blocks stripped, entities decoded.
 *
 * @param string $html Post content.
 */
function plain_content( string $html ): string {
	$html = preg_replace( '/<!--.*?-->/s', ' ', $html );
	$text = wp_strip_all_tags( (string) $html );
	$text = html_entity_decode( $text, ENT_QUOTES, 'UTF-8' );
	$text = preg_replace( '/\s+/u', ' ', $text );
	return trim( (string) $text );
}

/**
 * A short window around a match, snapped to punctuation when we can.
 *
 * @param string $text   Plain content.
 * @param int    $at     Match offset.
 * @param int    $length Phrase length.
 */
function extract_sentence( string $text, int $at, int $length ): string {
	$start = 0;
	$from  = pk_sub( $text, 0, $at );
	if ( preg_match( '/.*[.!?؟\n](\s*)/u', $from, $match ) ) {
		$start = pk_len( $match[0] );
	} elseif ( $at > 80 ) {
		$start = $at - 80;
	}
	$end_search = pk_sub( $text, $at );
	$end        = pk_len( $text );
	if ( preg_match( '/^.{0,180}[.!?؟]/u', $end_search, $match ) ) {
		$end = $at + pk_len( $match[0] );
	} else {
		$end = min( pk_len( $text ), $at + $length + 80 );
	}
	$slice = trim( pk_sub( $text, $start, max( 1, $end - $start ) ) );
	if ( pk_len( $slice ) > 220 ) {
		$slice = trim( pk_sub( $slice, 0, 217 ) ) . '…';
	}
	return $slice;
}

/**
 * @param string       $html    Post content.
 * @param list<string> $phrases Phrases.
 * @return list<array{phrase: string, sentence: string, hash: string}>
 */
function find_promises( string $html, array $phrases ): array {
	$text = plain_content( $html );
	if ( '' === $text ) {
		return array();
	}
	$hits = array();
	$seen = array();
	foreach ( $phrases as $phrase ) {
		$phrase = trim( $phrase );
		if ( '' === $phrase ) {
			continue;
		}
		$offset = 0;
		$len    = pk_len( $phrase );
		$at     = pk_stripos( $text, $phrase, $offset );
		while ( false !== $at ) {
			$sentence = extract_sentence( $text, (int) $at, $len );
			$hash     = substr( sha1( pk_lower( $phrase ) . '|' . pk_lower( $sentence ) ), 0, 16 );
			if ( ! isset( $seen[ $hash ] ) ) {
				$seen[ $hash ] = true;
				$hits[]        = array(
					'phrase'   => $phrase,
					'sentence' => $sentence,
					'hash'     => $hash,
				);
			}
			$offset = (int) $at + max( 1, $len );
			if ( $offset > pk_len( $text ) ) {
				break;
			}
			$at = pk_stripos( $text, $phrase, $offset );
		}
	}
	return $hits;
}

/**
 * fresh < 30 days, aging < 1 year, ancient after that.
 *
 * @param int $when Post date GMT as Unix time.
 */
function age_bucket( int $when ): string {
	if ( $when <= 0 ) {
		return 'aging';
	}
	$days = (int) floor( max( 0, time() - $when ) / DAY_IN_SECONDS );
	if ( $days < 30 ) {
		return 'fresh';
	}
	if ( $days < 365 ) {
		return 'aging';
	}
	return 'ancient';
}

/**
 * Label for an age bucket.
 *
 * @param string $bucket fresh, aging or ancient.
 */
function age_bucket_label( string $bucket ): string {
	if ( 'fresh' === $bucket ) {
		return __( 'This month', 'promise-keeper' );
	}
	if ( 'ancient' === $bucket ) {
		return __( 'Ancient', 'promise-keeper' );
	}
	return __( 'This year', 'promise-keeper' );
}

/**
 * Witty age line from a Unix timestamp.
 *
 * @param int $when Post date GMT as Unix time.
 */
function age_line( int $when ): string {
	if ( $when <= 0 ) {
		return __( 'You made this promise at some point. Memory is hazy.', 'promise-keeper' );
	}
	$days = (int) floor( max( 0, time() - $when ) / DAY_IN_SECONDS );
	if ( $days < 1 ) {
		return __( 'You made this promise today. There is still time to look clever.', 'promise-keeper' );
	}
	if ( $days < 7 ) {
		return sprintf(
			/* translators: %s: number of days */
			_n( 'You made this promise %s day ago.', 'You made this promise %s days ago.', $days, 'promise-keeper' ),
			number_format_i18n( $days )
		);
	}
	$months = (int) floor( $days / 30 );
	$years  = (int) floor( $days / 365 );
	if ( $years >= 1 ) {
		return sprintf(
			/* translators: %s: number of years */
			_n( 'You made this promise %s year ago.', 'You made this promise %s years ago.', $years, 'promise-keeper' ),
			number_format_i18n( $years )
		);
	}
	if ( $months >= 1 ) {
		return sprintf(
			/* translators: %s: number of months */
			_n( 'You made this promise %s month ago.', 'You made this promise %s months ago.', $months, 'promise-keeper' ),
			number_format_i18n( $months )
		);
	}
	return sprintf(
		/* translators: %s: number of days */
		__( 'You made this promise %s days ago.', 'promise-keeper' ),
		number_format_i18n( $days )
	);
}

/**
 * Highlight a known phrase inside an escaped sentence.
 *
 * @param string $sentence Sentence.
 * @param string $phrase   Phrase.
 */
function highlight( string $sentence, string $phrase ): string {
	$safe   = esc_html( $sentence );
	$needle = preg_quote( esc_html( $phrase ), '/' );
	if ( '' === $needle ) {
		return $safe;
	}
	$marked = preg_replace( '/(' . $needle . ')/iu', '<mark>$1</mark>', $safe, 1 );
	return is_string( $marked ) ? $marked : $safe;
}
