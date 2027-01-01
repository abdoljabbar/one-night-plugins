<?php
/**
 * Preview is_email / sanitize_email / antispambot. Nothing is stored or sent.
 *
 * @package OneNight\PocketTools
 */

namespace OneNight\PocketTools;

defined( 'ABSPATH' ) || exit;

const EMAIL_MAX_CHARS = 320;

/**
 * Cap pasted text. Do not call sanitize_email here — the lab is the point.
 *
 * @param mixed $value Raw REST value.
 */
function sanitize_email_value( $value ): string {
	$value = is_string( $value ) ? $value : '';
	$value = str_replace( "\0", '', $value );
	if ( strlen( $value ) > EMAIL_MAX_CHARS ) {
		$value = substr( $value, 0, EMAIL_MAX_CHARS );
	}
	return $value;
}

/**
 * Split a sanitized address after WordPress has accepted it.
 *
 * @param string $email Address that already passed is_email.
 * @return array{local: string, host: string}
 */
function email_parts( string $email ): array {
	$at = strrpos( $email, '@' );
	if ( false === $at ) {
		return array(
			'local' => '',
			'host'  => '',
		);
	}
	return array(
		'local' => substr( $email, 0, $at ),
		'host'  => substr( $email, $at + 1 ),
	);
}

/**
 * Run WordPress email helpers. Never mail(), never store.
 *
 * @param string $raw Pasted address.
 * @return array{raw: string, valid: bool, sanitized: string, local: string, host: string, spam: string}|\WP_Error
 */
function parse_email_lab( string $raw ) {
	$raw = trim( $raw );
	if ( '' === $raw ) {
		return new \WP_Error( 'pocket_tools_email', __( 'Paste an email address first.', 'pocket-tools' ), array( 'status' => 400 ) );
	}
	$san   = sanitize_email( $raw );
	$valid = (bool) is_email( $san );
	$local = '';
	$host  = '';
	$spam  = '';
	if ( $valid ) {
		$parts = email_parts( $san );
		$local = $parts['local'];
		$host  = $parts['host'];
		$spam  = antispambot( $san );
	}
	return array(
		'raw'       => $raw,
		'valid'     => $valid,
		'sanitized' => $san,
		'local'     => $local,
		'host'      => $host,
		'spam'      => $spam,
	);
}
