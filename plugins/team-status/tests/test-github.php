<?php
/**
 * Presentation files the GitHub page and Playground button rely on.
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
function github_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['team_status_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

$dir       = dirname( __DIR__ );
$blueprint = $dir . '/blueprint.json';
$readme    = $dir . '/readme.txt';
$root_md   = dirname( $dir, 2 ) . '/README.md';
$banner    = $dir . '/docs/banner.png';
$gif       = $dir . '/docs/demo.gif';
$decoded   = null;
if ( is_readable( $blueprint ) ) {
	// Local plugin file, not an HTTP URL.
	$decoded = json_decode( (string) file_get_contents( $blueprint ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
}
$readme_txt = '';
if ( is_readable( $readme ) ) {
	$readme_txt = (string) file_get_contents( $readme ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
}
$plugin_path = '';
if ( is_array( $decoded ) && isset( $decoded['steps'][0]['pluginData']['path'] ) && is_string( $decoded['steps'][0]['pluginData']['path'] ) ) {
	$plugin_path = $decoded['steps'][0]['pluginData']['path'];
}

$root_txt = '';
if ( is_readable( $root_md ) ) {
	$root_txt = (string) file_get_contents( $root_md ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local README, not a remote URL.
}

$seed = '';
if ( is_array( $decoded ) && isset( $decoded['steps'] ) && is_array( $decoded['steps'] ) ) {
	foreach ( $decoded['steps'] as $step ) {
		if ( is_array( $step ) && isset( $step['step'], $step['code'] ) && 'runPHP' === $step['step'] && is_string( $step['code'] ) ) {
			$seed = $step['code'];
		}
	}
}

github_ok( is_array( $decoded ), 'blueprint.json parses' );
github_ok( 'plugins/team-status' === $plugin_path, 'blueprint installs this plugin folder' );
github_ok( false !== strpos( $seed, 'deepwork' ), 'blueprint seeds an extra preset' );
github_ok( false !== strpos( $seed, 'set_dnd' ), 'blueprint seeds do not disturb' );
github_ok( false !== strpos( $seed, 'set_hours' ), 'blueprint seeds working hours' );
github_ok( false !== strpos( $seed, 'set_screen' ), 'blueprint seeds who is editing' );
github_ok( false !== strpos( $seed, '_team_status_seen' ), 'blueprint seeds last seen' );
github_ok( false !== strpos( $seed, 'set_cheer' ), 'blueprint seeds a reaction' );
github_ok( false !== strpos( $seed, 'set_ooo' ), 'blueprint seeds out of office' );
github_ok( false !== strpos( $seed, 'set_place' ), 'blueprint seeds working from' );
github_ok( false !== strpos( $seed, 'set_plan' ), 'blueprint seeds a scheduled status' );
github_ok( false !== strpos( $seed, 'seed_demo_week' ), 'blueprint seeds a week of activity' );
github_ok( false !== strpos( $readme_txt, '== Screenshots ==' ), 'readme.txt has Screenshots' );
github_ok( false !== strpos( $root_txt, '## Contributing' ), 'root README has Contributing' );
github_ok( false !== strpos( $root_txt, '## Changelog' ), 'root README has Changelog' );
github_ok( false !== strpos( $root_txt, 'leftover AI tokens' ), 'root README says leftover tokens' );
github_ok( false === strpos( $root_txt, 'not a product' ), 'root README does not call the plugins not a product' );
$nav_at    = strpos( $root_txt, 'href="plugins/team-status/README.md"' );
$banner_at = strpos( $root_txt, 'docs/collection-banner.png' );
github_ok( false !== $nav_at && false !== $banner_at && $nav_at < $banner_at, 'nav links come before the banner' );
github_ok( false !== strpos( $root_txt, 'docs/collection-banner.png' ), 'root README uses the collection banner' );
github_ok( false !== strpos( $root_txt, 'plugins/team-status/README.md' ), 'root README links Team Status' );
github_ok( false !== strpos( $root_txt, 'plugins/scroll-meter/README.md' ), 'root README links Scroll Meter' );
github_ok( false !== strpos( $root_txt, 'plugins/pocket-tools/README.md' ), 'root README links Pocket Tools' );
github_ok( false !== strpos( $root_txt, 'plugins/promise-keeper/README.md' ), 'root README links Promise Keeper' );
github_ok( false === strpos( $root_txt, '/home/user' ), 'root README has no machine path' );
github_ok( false === strpos( $root_txt, '127.0.0.1' ), 'root README has no local sandbox host' );
github_ok( false !== strpos( $root_txt, 'phpcs' ), 'root README documents phpcs' );
github_ok( false !== strpos( $root_txt, 'actions/workflows/check.yml' ), 'root README links workflow zips' );
github_ok( false !== strpos( $root_txt, 'Playground is a demo' ), 'root README says Playground is not an installer' );
github_ok( false !== strpos( $root_txt, 'command palette' ), 'root README mentions Pocket Tools command palette' );
$docs_root         = dirname( $dir, 2 ) . '/docs/';
$collection_banner = $docs_root . 'collection-banner.png';
github_ok( is_readable( $collection_banner ) && filesize( $collection_banner ) > 1000, 'collection banner exists' );
foreach ( array( 'look-team-status.png', 'look-scroll-meter.png', 'look-pocket-tools.png', 'look-promise-keeper.png' ) as $look ) {
	$full = $docs_root . $look;
	github_ok( is_readable( $full ) && filesize( $full ) > 1000, $look . ' exists' );
	github_ok( false !== strpos( $root_txt, 'docs/' . $look ), 'root README uses ' . $look );
}
$plugin_md  = $dir . '/README.md';
$plugin_txt = '';
if ( is_readable( $plugin_md ) ) {
	$plugin_txt = (string) file_get_contents( $plugin_md ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin README.
}
github_ok( '' !== $plugin_txt, 'plugin README exists' );
github_ok( false !== strpos( $plugin_txt, 'src="docs/banner.png"' ), 'plugin README uses the local banner' );
github_ok( false !== strpos( $plugin_txt, 'Try it live' ), 'plugin README has a Playground button' );
github_ok( false !== strpos( $plugin_txt, '## Test results' ), 'plugin README has test results' );
github_ok( is_readable( $banner ) && filesize( $banner ) > 1000, 'banner.png exists' );
github_ok( is_readable( $gif ) && filesize( $gif ) > 1000 && filesize( $gif ) < 5 * 1024 * 1024, 'demo.gif under 5 MB' );
foreach ( array( 'hub.png', 'hub-panel.png', 'hub-week.png', 'dashboard.png', 'team-page.png', 'users.png' ) as $shot ) {
	$full = $dir . '/docs/' . $shot;
	github_ok( is_readable( $full ) && filesize( $full ) > 1000, $shot . ' exists' );
}
foreach ( array( 'screenshot-1.png', 'screenshot-2.png', 'screenshot-3.png' ) as $shot ) {
	$full = $dir . '/.wordpress-org/' . $shot;
	github_ok( is_readable( $full ) && filesize( $full ) > 1000, $shot . ' exists' );
}

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'GITHUB PHP FAILED' : 'GITHUB PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
