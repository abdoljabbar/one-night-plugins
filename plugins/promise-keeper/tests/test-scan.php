<?php
/**
 * Phrase matching, Persian, age jokes.
 *
 * @package OneNight\PromiseKeeper
 */

namespace OneNight\PromiseKeeper;

defined( 'ABSPATH' ) || exit;

$GLOBALS['promise_keeper_test_failures'] = 0;

/**
 * @param bool   $ok  Condition.
 * @param string $msg Label.
 */
function scan_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['promise_keeper_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

$phrases = default_phrases();
scan_ok( in_array( 'coming soon', $phrases, true ), 'english default' );
scan_ok( in_array( 'به‌زودی', $phrases, true ), 'persian default' );

$html = '<p>Part two is coming soon, friends.</p><p>Stay tuned for charts.</p>';
$hits = find_promises( $html, $phrases );
$found = array();
foreach ( $hits as $hit ) {
	$found[] = $hit['phrase'];
}
scan_ok( in_array( 'coming soon', $found, true ), 'finds coming soon' );
scan_ok( in_array( 'stay tuned', $found, true ), 'finds stay tuned' );

$fa = find_promises( '<p>اپیزود بعدی به‌زودی منتشر می‌شود. منتظر باشید.</p>', $phrases );
$fa_found = array();
foreach ( $fa as $hit ) {
	$fa_found[] = $hit['phrase'];
}
scan_ok( in_array( 'به‌زودی', $fa_found, true ), 'finds به‌زودی' );
scan_ok( in_array( 'منتظر باشید', $fa_found, true ), 'finds منتظر باشید' );

$none = find_promises( '<p>Nothing to see. The post is finished.</p>', $phrases );
scan_ok( array() === $none, 'clean post' );

$marked = highlight( 'This is coming soon really', 'coming soon' );
scan_ok( false !== strpos( $marked, '<mark>' ), 'highlight wraps' );
scan_ok( false === strpos( highlight( '<b>x</b> coming soon', 'coming soon' ), '<b>' ), 'highlight escapes html' );

$today = age_line( time() );
scan_ok( false !== strpos( $today, 'today' ), 'today joke' );
$old = age_line( time() - ( 3 * 365 * DAY_IN_SECONDS ) - 86400 );
scan_ok( false !== strpos( $old, 'year' ), 'year joke' );

$failed = (int) $GLOBALS['promise_keeper_test_failures'];
echo esc_html( $failed ? 'SCAN PHP FAILED' : 'SCAN PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
