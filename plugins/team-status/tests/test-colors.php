<?php
/**
 * Hub CSS names every core admin colour scheme so the presence ring matches the bar.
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
function colors_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['team_status_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

$css_path = dirname( __DIR__ ) . '/assets/team-status.css';
$css      = is_readable( $css_path )
	? (string) file_get_contents( $css_path ) // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin CSS, not a remote URL.
	: '';

$schemes = array(
	'fresh'     => '#1d2327',
	'light'     => '#e5e5e5',
	'modern'    => '#1e1e1e',
	'blue'      => '#245278',
	'coffee'    => '#5c4c40',
	'ectoplasm' => '#4a3369',
	'midnight'  => '#333c42',
	'ocean'     => '#39535a',
	'sunrise'   => '#8a312d',
);

foreach ( $schemes as $name => $bar ) {
	$needle = 'body.admin-color-' . $name;
	colors_ok( false !== strpos( $css, $needle ), $name . ' scheme is named' );
	colors_ok( false !== strpos( $css, $bar ), $name . ' bar colour is listed' );
}

colors_ok( false !== strpos( $css, '--wp-admin-theme-color' ), 'hub uses the admin theme colour' );
colors_ok( 6 === count( statuses() ), 'locked catalogue stays six' );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'COLORS PHP FAILED' : 'COLORS PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
