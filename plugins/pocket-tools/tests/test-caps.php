<?php
/**
 * Page and cron capabilities.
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
function cap_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['pocket_tools_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

$jabbar = get_user_by( 'login', 'jabbar' );
$maya   = get_user_by( 'login', 'maya' );
$leo    = get_user_by( 'login', 'leo' );
$sam    = get_user_by( 'login', 'sam' );

wp_set_current_user( (int) $jabbar->ID );
cap_ok( can_view_page(), 'admin sees page' );
cap_ok( can_manage(), 'admin sees cron' );

wp_set_current_user( (int) $maya->ID );
cap_ok( can_view_page(), 'editor sees page' );
cap_ok( ! can_manage(), 'editor has no cron' );
ob_start();
render_page();
$editor = ob_get_clean();
cap_ok( false !== strpos( $editor, 'id="pocket-tools-app"' ), 'editor markup' );
cap_ok( false !== strpos( $editor, 'id="pt-start"' ), 'first-run steps' );
cap_ok( false !== strpos( $editor, 'id="pt-hero"' ), 'hero bench' );
cap_ok( false !== strpos( $editor, 'id="pt-bench-total"' ), 'hero total' );
cap_ok( false !== strpos( $editor, 'id="pt-shelves"' ), 'hero shelves' );
cap_ok( false !== strpos( $editor, 'id="pt-empty"' ), 'empty shelf' );
$hero_at = strpos( $editor, 'id="pt-hero"' );
$tabs_at = strpos( $editor, 'id="pt-tabs"' );
cap_ok( false !== $hero_at && false !== $tabs_at && $hero_at < $tabs_at, 'hero sits above the tabs' );
cap_ok( false !== strpos( $editor, 'id="pt-tabs"' ), 'tab strip' );
cap_ok( false !== strpos( $editor, 'data-pt-filter="media"' ), 'media tab' );
cap_ok( false !== strpos( $editor, 'data-pt-filter="text"' ), 'text tab' );
cap_ok( false !== strpos( $editor, 'id="pt-alt"' ), 'editor sees alt clinic' );
cap_ok( false !== strpos( $editor, 'id="pt-diff"' ), 'editor sees line diff' );
cap_ok( false !== strpos( $editor, 'id="pt-revisions"' ), 'editor sees revision compare' );
cap_ok( false !== strpos( $editor, 'id="pt-clock"' ), 'editor sees timestamp lab' );
cap_ok( false !== strpos( $editor, 'id="pt-url"' ), 'editor sees url lab' );
cap_ok( false !== strpos( $editor, 'id="pt-rewrite"' ), 'editor sees permalink lab' );
cap_ok( false !== strpos( $editor, 'id="pt-kses"' ), 'editor sees kses lab' );
cap_ok( false !== strpos( $editor, 'id="pt-email"' ), 'editor sees email lab' );
cap_ok( false !== strpos( $editor, 'id="pt-batch"' ), 'editor sees batch images' );
cap_ok( false !== strpos( $editor, 'id="pt-dup"' ), 'editor sees duplicate finder' );
cap_ok( false !== strpos( $editor, 'id="pt-unused"' ), 'editor sees unused images' );
cap_ok( false !== strpos( $editor, 'id="pt-missing"' ), 'editor sees missing files' );
cap_ok( false !== strpos( $editor, 'id="pt-where"' ), 'editor sees where used' );
cap_ok( false !== strpos( $editor, 'id="pt-weight"' ), 'editor sees heaviest files' );
cap_ok( false !== strpos( $editor, 'id="pt-swatch"' ), 'editor sees colour sampler' );
cap_ok( false !== strpos( $editor, 'id="pt-sizes"' ), 'editor sees generated sizes' );
cap_ok( false !== strpos( $editor, 'id="pt-rebuild"' ), 'editor sees rebuild sizes' );
cap_ok( false !== strpos( $editor, 'id="pt-ladder"' ), 'editor sees jpeg ladder' );
cap_ok( false !== strpos( $editor, 'id="pt-jpeg"' ), 'editor sees copy as jpeg' );
cap_ok( false !== strpos( $editor, 'id="pt-gray"' ), 'editor sees grayscale copy' );
cap_ok( false !== strpos( $editor, 'id="pt-reshape"' ), 'editor sees crop and resize' );
cap_ok( false !== strpos( $editor, 'id="pt-rotate"' ), 'editor sees rotate and flip' );
cap_ok( false !== strpos( $editor, 'id="pt-exif"' ), 'editor sees metadata strip' );
cap_ok( false !== strpos( $editor, 'id="pt-paste"' ), 'editor sees paste image' );
cap_ok( false !== strpos( $editor, 'id="pt-replace"' ), 'editor sees replace file' );
cap_ok( false !== strpos( $editor, 'id="pt-recipe"' ), 'editor sees image recipe' );
cap_ok( false !== strpos( $editor, 'id="pt-stage"' ), 'editor sees picture stage' );
cap_ok( false !== strpos( $editor, 'id="pt-pin"' ), 'editor sees pin to a post' );
cap_ok( false !== strpos( $editor, 'id="pt-place"' ), 'editor sees place in a post' );
cap_ok( false !== strpos( $editor, 'id="pt-swap"' ), 'editor sees swap the picture' );
cap_ok( false !== strpos( $editor, 'id="pt-twins"' ), 'editor sees compare twins' );
cap_ok( false !== strpos( $editor, 'id="pt-copy-desk"' ), 'editor sees copy desk' );
cap_ok( false !== strpos( $editor, 'id="pt-audit"' ), 'editor sees content auditor' );
cap_ok( false !== strpos( $editor, 'id="pt-outline"' ), 'editor sees heading outline' );
cap_ok( false !== strpos( $editor, 'id="pt-stitch"' ), 'editor sees internal stitch' );
cap_ok( false === strpos( $editor, 'id="pt-pantry"' ), 'editor has no pantry card' );
cap_ok( false !== strpos( $editor, 'id="pt-palette"' ), 'editor sees command palette' );
cap_ok( false !== strpos( $editor, 'id="pt-palette-open"' ), 'editor sees jump button' );
cap_ok( false !== strpos( $editor, 'data-pt-filter="fav"' ), 'editor sees favorites chip' );
cap_ok( false === strpos( $editor, 'id="pt-cron"' ), 'editor has no cron card' );
cap_ok( false === strpos( $editor, 'id="pt-pulse"' ), 'editor has no pulse card' );

wp_set_current_user( (int) $leo->ID );
cap_ok( can_view_page(), 'author sees page' );

wp_set_current_user( (int) $sam->ID );
cap_ok( ! can_view_page(), 'subscriber is out' );

wp_set_current_user( (int) $jabbar->ID );
$readme = dirname( __DIR__ ) . '/README.md';
cap_ok( is_readable( $readme ), 'plugin github page exists' );

$uninstall = dirname( __DIR__ ) . '/uninstall.php';
cap_ok( is_readable( $uninstall ), 'uninstall exists' );
$uninstall_src = (string) file_get_contents( $uninstall ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.
cap_ok( false !== strpos( $uninstall_src, 'pocket_tools_favs' ), 'uninstall deletes favorites' );
cap_ok( false !== strpos( $uninstall_src, '_pocket_tools_pin' ), 'uninstall deletes pin meta' );
cap_ok( false !== strpos( $uninstall_src, '_pocket_tools_place' ), 'uninstall deletes place meta' );
cap_ok( false !== strpos( $uninstall_src, '_pocket_tools_swap' ), 'uninstall deletes swap meta' );
cap_ok( false !== strpos( $uninstall_src, 'pocket_tools_twins' ), 'uninstall deletes twin extras' );
cap_ok( false !== strpos( $uninstall_src, '_pocket_tools_audit' ), 'uninstall deletes audit meta' );
cap_ok( false !== strpos( $uninstall_src, '_pocket_tools_outline' ), 'uninstall deletes outline meta' );
cap_ok( false !== strpos( $uninstall_src, '_pocket_tools_stitch' ), 'uninstall deletes stitch meta' );
cap_ok( false !== strpos( $uninstall_src, 'pocket_tools_pantry' ), 'uninstall deletes pantry leftovers' );

$counts = tool_counts();
cap_ok( (int) $counts['all'] > 0, 'catalog has a total' );
cap_ok( (int) $counts['media'] > 0, 'media shelf has tools' );

$blueprint = dirname( __DIR__ ) . '/blueprint.json';
cap_ok( is_readable( $blueprint ), 'playground blueprint exists' );
$blueprint_json = json_decode( (string) file_get_contents( $blueprint ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.
cap_ok( is_array( $blueprint_json ) && isset( $blueprint_json['steps'] ), 'blueprint is json' );
cap_ok( false !== strpos( (string) wp_json_encode( $blueprint_json ), 'seed_playground' ), 'blueprint seeds demo data' );

wp_set_current_user( (int) $jabbar->ID );
$request = new \WP_REST_Request( 'POST', '/pocket-tools/v1/slug' );
$request->set_param( 'text', 'Hello World' );
$slug = rest_do_request( $request );
cap_ok( 200 === $slug->get_status(), 'slug route' );
cap_ok( 'hello-world' === $slug->get_data()['slug'], 'slug value' );

$failed = (int) $GLOBALS['pocket_tools_test_failures'];
echo esc_html( $failed ? 'CAPS PHP FAILED' : 'CAPS PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
