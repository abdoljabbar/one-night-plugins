<?php
/**
 * 2.0.0 wrap: plugin page, locked shapes, and subscriber REST stay closed.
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
function wrap_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['team_status_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$maya   = (int) get_user_by( 'login', 'maya' )->ID;
$jabbar = (int) get_user_by( 'login', 'jabbar' )->ID;
$sam    = (int) get_user_by( 'login', 'sam' )->ID;

$head = (string) file_get_contents( PLUGIN_FILE ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin header.
wrap_ok( false !== strpos( $head, 'Version:           2.0.0' ), 'plugin header is 2.0.0' );

$plugin_md  = dirname( PLUGIN_FILE ) . '/README.md';
$plugin_txt = '';
if ( is_readable( $plugin_md ) ) {
	$plugin_txt = (string) file_get_contents( $plugin_md ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin README.
}
wrap_ok( '' !== $plugin_txt, 'plugin README exists' );
wrap_ok( false !== strpos( $plugin_txt, 'src="docs/banner.png"' ), 'plugin README uses the local banner' );
wrap_ok( false !== strpos( $plugin_txt, 'src="docs/demo.gif"' ), 'plugin README uses the local gif' );
wrap_ok( false !== strpos( $plugin_txt, 'Try it live' ), 'plugin README has a Playground button' );
wrap_ok( false !== strpos( $plugin_txt, 'Get started' ), 'plugin README lists Get started' );
wrap_ok( false !== strpos( $plugin_txt, 'Driving a post' ), 'plugin README lists Driving a post' );

wrap_ok( true === set_status( $maya, 'around', 'desk' ), 'base status saves' );
wrap_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( get_status( $maya ) ), 'get_status stays five keys' );
wrap_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );
wrap_ok( 6 === count( statuses() ), 'six locked statuses' );

wp_set_current_user( $jabbar );
ob_start();
render_panel();
$html = (string) ob_get_clean();
wrap_ok( false !== strpos( $html, 'id="team-status-setup"' ), 'setup stays on the status pane' );
wrap_ok( false !== strpos( $html, 'id="team-status-drive"' ), 'drive stays on the status pane' );
wrap_ok( false !== strpos( $html, 'id="team-status-inbox"' ), 'inbox stays on the status pane' );
wrap_ok( false !== strpos( $html, 'id="team-status-covering"' ), 'covering stays on the status pane' );
wrap_ok( false !== strpos( $html, 'id="team-status-save"' ), 'save stays on the status pane' );
wrap_ok( 1 === substr_count( $html, 'id="team-status-theme"' ), 'theme toggle is unique' );
wrap_ok( 6 === substr_count( $html, 'data-team-status="' ), 'six locked status buttons' );

$sun_hidden  = (bool) preg_match( '/class="ts-theme-sun"[^>]*\shidden>/', $html );
$moon_hidden = (bool) preg_match( '/class="ts-theme-moon"[^>]*\shidden>/', $html );
wrap_ok( $sun_hidden !== $moon_hidden, 'exactly one theme icon starts hidden' );

wp_set_current_user( $sam );
wrap_ok( false === rest_can_participate(), 'subscriber cannot participate' );
foreach ( array( '/setup', '/drive', '/quiet', '/inbox', '/handoff' ) as $route ) {
	$request = new \WP_REST_Request( 'POST', '/team-status/v1' . $route );
	$request->set_param( 'on', true );
	$code = (int) rest_do_request( $request )->get_status();
	wrap_ok( 403 === $code, 'subscriber POST ' . $route . ' is 403' );
}
$team_code = (int) rest_do_request( new \WP_REST_Request( 'GET', '/team-status/v1/team' ) )->get_status();
wrap_ok( 403 === $team_code, 'subscriber GET /team is 403' );

wp_set_current_user( 0 );
$anon_code = (int) rest_do_request( new \WP_REST_Request( 'GET', '/team-status/v1/team' ) )->get_status();
wrap_ok( 401 === $anon_code, 'anonymous GET /team is 401' );

$rest = (string) file_get_contents( dirname( PLUGIN_FILE ) . '/includes/rest.php' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local REST file.
wrap_ok( false === strpos( $rest, '__return_true' ), 'no open REST permission callback' );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'WRAP PHP FAILED' : 'WRAP PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
