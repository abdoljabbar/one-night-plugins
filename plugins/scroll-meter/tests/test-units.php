<?php
/**
 * Pixel geometry, interest index, landmarks.
 *
 * @package OneNight\ScrollMeter
 */

namespace OneNight\ScrollMeter;

defined( 'ABSPATH' ) || exit;

$GLOBALS['scroll_meter_test_failures'] = 0;

/**
 * @param bool   $ok  Condition.
 * @param string $msg Label.
 */
function units_ok( bool $ok, string $msg ): void {
	if ( $ok ) {
		echo esc_html( 'ok    ' . $msg ) . "\n";
		return;
	}
	++$GLOBALS['scroll_meter_test_failures'];
	echo esc_html( 'FAIL  ' . $msg ) . "\n";
}

units_ok( abs( px_to_cm( 96.0 ) - 2.54 ) < 0.0001, '96 CSS pixels are one inch' );
units_ok( abs( px_to_meters( 9600.0 / 2.54 ) - 1.0 ) < 0.00001, 'exact meter from CSS pixels' );
units_ok( 0 === interest_index( 0.0, 0.0 ), 'zero interest' );
units_ok( 100 === interest_index( 10.0, 1.0 ), 'capped interest' );
units_ok( 36 === interest_index( 1.0, 0.5 ), 'mid interest' );
units_ok( 'Just browsing' === interest_label( 0 ), 'low label' );
units_ok( 'Scroll scholar' === interest_label( 90 ), 'high label' );

$marks = landmarks();
units_ok( 330.0 === $marks['eiffel']['meters'], 'Eiffel height' );
units_ok( 435.0 === $marks['milad']['meters'], 'Milad height' );
units_ok( 8849.0 === $marks['everest']['meters'], 'Everest height' );
units_ok( 42195.0 === $marks['marathon']['meters'], 'marathon distance' );

$line = comparison_line( 990.0, $marks['eiffel'] );
units_ok( false !== strpos( $line, '3' ) && false !== strpos( $line, 'Eiffel' ), 'Eiffel comparison uses the name and a multiple' );

$short = comparison_line( 33.0, $marks['eiffel'] );
units_ok( false !== strpos( $short, '%' ) && false !== strpos( $short, 'Eiffel' ), 'short of a landmark is a percent' );

units_ok( false !== strpos( format_meters( 0.4 ), 'cm' ), 'centimetres below a meter' );
units_ok( false !== strpos( format_meters( 12.5 ), 'm' ), 'meters in the middle' );
units_ok( false !== strpos( format_meters( 2500.0 ), 'km' ), 'kilometres at scale' );

$next = next_landmark( 0.0 );
units_ok( 'eiffel' === $next['key'] && abs( $next['remain'] - 330.0 ) < 0.0001, 'zero metres aims at Eiffel' );
$after_eiffel = next_landmark( 330.0 );
units_ok( 'milad' === $after_eiffel['key'], 'Eiffel unlocks Milad next' );
$done = next_landmark( 50000.0 );
units_ok( '' === $done['key'] && 100 === $done['progress'], 'past the marathon is done' );

$badge0 = next_badge( 0.0 );
units_ok( 'first' === $badge0['key'] && abs( $badge0['remain'] - 1.0 ) < 0.0001, 'zero metres aims at first steps' );
$badge_eiffel = next_badge( 1.0 );
units_ok( 'eiffel' === $badge_eiffel['key'], 'one metre unlocks the Eiffel badge next' );
$badge_done = next_badge( 50000.0 );
units_ok( '' === $badge_done['key'], 'past the marathon has every badge' );

units_ok( abs( meters_to_px( 1.0 ) - ( 9600.0 / 2.54 ) ) < 0.0001, 'one metre inverts to CSS pixels' );
units_ok( abs( px_to_meters( meters_to_px( 12.5 ) ) - 12.5 ) < 0.0001, 'metres round-trip' );
units_ok( 'short' === length_from_words( 12 ), 'postcard length' );
units_ok( 'medium' === length_from_words( 120 ), 'essay length' );
units_ok( 'long' === length_from_words( 500 ), 'novel length' );
units_ok( '' === length_from_words( 0 ), 'empty has no length' );

$failed = (int) $GLOBALS['scroll_meter_test_failures'];
echo esc_html( $failed ? 'UNITS PHP FAILED' : 'UNITS PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
