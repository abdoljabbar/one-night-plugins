<?php
/**
 * Team note stays off team() / get_status() and does not add locked buttons.
 *
 * @package OneNight\TeamStatus
 */

namespace OneNight\TeamStatus;

defined( 'ABSPATH' ) || exit;

$GLOBALS['team_status_test_failures'] = 0;

/**
 * @param bool   $ok  Condition.
 * @param string $msg Label.
 */
function bulletin_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['team_status_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );
delete_option( OPTION_BULLETIN );

$maya   = (int) get_user_by( 'login', 'maya' )->ID;
$jabbar = (int) get_user_by( 'login', 'jabbar' )->ID;
$sam    = (int) get_user_by( 'login', 'sam' )->ID;
global $wpdb;

bulletin_ok( true === set_status( $maya, 'around', 'desk' ), 'base status saves' );
bulletin_ok( array() === bulletin(), 'unset note is empty' );
bulletin_ok( true === set_bulletin( $maya, 'Ship the beta' ), 'note saves' );

$listed = bulletin();
bulletin_ok( isset( $listed['text'] ) && 'Ship the beta' === $listed['text'], 'note reads back' );
bulletin_ok( isset( $listed['by'] ) && $maya === (int) $listed['by'], 'note keeps the author' );
bulletin_ok( isset( $listed['name'] ) && false !== strpos( $listed['name'], 'Maya' ), 'note names the author' );

$live = get_status( $maya );
bulletin_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( $live ), 'get_status stays five keys' );
bulletin_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

$sub = set_bulletin( $sam, 'Nope' );
bulletin_ok( is_wp_error( $sub ) && 400 === (int) $sub->get_error_data()['status'], 'subscriber is 400' );
bulletin_ok( 'Ship the beta' === bulletin()['text'], 'rejected note leaves the saved one' );

$long = set_bulletin( $maya, 'abcdefghijklmnopqrstuvwxyzabcdefghijklmnopqrstuvwxyzabcdefghijklmnopqrstuvwxyzabcdefghijklmnopqrstuvwxyzabcdefghijklmnopqrstuv' );
bulletin_ok( true === $long, 'a long note is clipped, not rejected' );
bulletin_ok( 120 === strlen( bulletin()['text'] ), 'note is cut to 120 characters' );

set_status( $maya, 'lunch', 'canteen' );
bulletin_ok( 120 === strlen( bulletin()['text'] ), 'saving a status keeps the note' );

wp_set_current_user( $jabbar );
ob_start();
render_bulletin( 'team-status-hub-bulletin' );
$hub_html = (string) ob_get_clean();
bulletin_ok( false !== strpos( $hub_html, 'id="team-status-hub-bulletin"' ), 'hub bulletin strip renders' );
bulletin_ok( false !== strpos( $hub_html, 'abcdefghijklmnopqrstuvwxyzabcdefghijklmnopqrstuvwxyzabcdefghijklmnopqrstuvwxyzabcdefghijklmnopqrstuvwxyzabcdefghijklmnop' ), 'hub lists the note' );
bulletin_ok( false === strpos( $hub_html, 'data-team-status' ), 'bulletin strip does not add locked status buttons' );

ob_start();
render_bulletin( 'team-status-page-bulletin' );
$page_html = (string) ob_get_clean();
bulletin_ok( false !== strpos( $page_html, 'id="team-status-page-bulletin"' ), 'team page bulletin strip uses a distinct id' );

bulletin_ok( true === set_bulletin( $maya, '' ), 'empty note clears' );
bulletin_ok( array() === bulletin(), 'cleared note is gone' );

$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
bulletin_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );
delete_option( OPTION_BULLETIN );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'BULLETIN PHP FAILED' : 'BULLETIN PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
