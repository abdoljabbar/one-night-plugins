<?php
/**
 * Email lab. Nothing is stored or sent.
 *
 * @package OneNight\PocketTools
 */

namespace OneNight\PocketTools;

defined( 'ABSPATH' ) || exit;

$GLOBALS['pocket_tools_test_failures'] = 0;

/**
 * @param bool   $ok  Condition.
 * @param string $msg Label.
 */
function email_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['pocket_tools_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

$good = parse_email_lab( '  hello@example.com  ' );
email_ok( ! is_wp_error( $good ), 'valid address parses' );
email_ok( ! is_wp_error( $good ) && true === $good['valid'], 'is_email accepts example.com' );
email_ok( ! is_wp_error( $good ) && 'hello@example.com' === $good['sanitized'], 'sanitize keeps the address' );
email_ok( ! is_wp_error( $good ) && 'hello' === $good['local'], 'local part' );
email_ok( ! is_wp_error( $good ) && 'example.com' === $good['host'], 'host part' );
email_ok( ! is_wp_error( $good ) && false !== strpos( $good['spam'], '&#' ), 'antispambot is entities' );
email_ok( ! is_wp_error( $good ) && false === strpos( $good['spam'], '<a' ), 'antispambot is not a link' );

$bad = parse_email_lab( 'not-an-email' );
email_ok( ! is_wp_error( $bad ), 'junk still returns a payload' );
email_ok( ! is_wp_error( $bad ) && false === $bad['valid'], 'junk is not valid' );
email_ok( ! is_wp_error( $bad ) && '' === $bad['spam'], 'junk has no obfuscation' );

email_ok( is_wp_error( parse_email_lab( '' ) ), 'empty is rejected' );
email_ok( is_wp_error( parse_email_lab( '   ' ) ), 'whitespace is rejected' );

$maya = get_user_by( 'login', 'maya' );
wp_set_current_user( (int) $maya->ID );
ob_start();
render_page();
$html = ob_get_clean();
email_ok( false !== strpos( $html, 'id="pt-email"' ), 'email card' );

$request = new \WP_REST_Request( 'POST', '/pocket-tools/v1/email' );
$request->set_param( 'value', 'editor@example.com' );
$rest = rest_do_request( $request );
email_ok( 200 === $rest->get_status(), 'editor can check' );
email_ok( true === $rest->get_data()['valid'] && 'example.com' === $rest->get_data()['host'], 'rest splits the host' );

wp_set_current_user( 0 );
$guest = rest_do_request( $request );
email_ok( 401 === $guest->get_status() || 403 === $guest->get_status(), 'guest cannot check' );

$failed = (int) $GLOBALS['pocket_tools_test_failures'];
echo esc_html( $failed ? 'EMAIL PHP FAILED' : 'EMAIL PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
