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

$front = landmark_front();
units_ok( isset( $front[0]['meters'], $front[0]['label'], $front[0]['kind'] ), 'front landmarks are a list of metres and labels' );
$you = session_line( 33.0, $marks['eiffel'] );
units_ok( false !== strpos( $you, '%' ) && false !== strpos( $you, 'Eiffel' ) && false !== strpos( $you, 'You' ), 'session line is a visitor joke' );
$you_big = session_headline( 990.0 );
units_ok( false !== strpos( $you_big, 'Milad' ) && false !== strpos( $you_big, 'You' ), 'session headline is the tallest unlocked landmark' );

$head = share_headline( 990.0 );
units_ok( false !== strpos( $head, 'Milad' ) && false !== strpos( $head, '2' ), 'share headline is the tallest unlocked landmark' );
$head_short = share_headline( 33.0 );
units_ok( false !== strpos( $head_short, '%' ) && false !== strpos( $head_short, 'Eiffel' ), 'below the first landmark is an Eiffel percent' );
units_ok( 2 === journey_percent( 990.0 ), '990 m is 2 percent of a marathon' );
units_ok( abs( journey_x( 0.0 ) - 80.0 ) < 0.001, 'journey starts at the left of the track' );
units_ok( abs( journey_x( 42195.0 ) - 1120.0 ) < 0.001, 'marathon sits at the right of the track' );

$payload = share_card_payload( 990.0, 42, 'Test <b>Site</b>' );
units_ok( 'Test <b>Site</b>' === $payload['site'], 'payload keeps the site name for later escape' );
units_ok( false !== strpos( $payload['headline'], 'Milad' ), 'payload headline matches the share line' );
units_ok( 42 === $payload['index'], 'payload keeps the interest index' );

$svg = share_card_svg( $payload );
units_ok( false !== strpos( $svg, 'id="scroll-meter-share-svg"' ), 'share svg has a stable id' );
units_ok( false === strpos( $svg, '<b>' ), 'share svg does not keep raw tags' );
units_ok( false !== strpos( $svg, 'Test &lt;b&gt;Site&lt;/b&gt;' ), 'share svg escapes the site name' );
units_ok( false !== strpos( $svg, 'data-sm-share-stop="eiffel"' ), 'share svg marks the Eiffel station' );
units_ok( false !== strpos( $svg, 'data-sm-share-stop="marathon"' ), 'share svg marks the marathon station' );

$pass = ticket_payload( 33.0, 42, 'Walk <b>On</b>', 'Next <i>Ridge</i>', 'Site <b>X</b>' );
units_ok( 'Walk On' === $pass['title'], 'ticket title strips tags' );
units_ok( 'Next Ridge' === $pass['next'], 'ticket next strips tags' );
units_ok( 'Site X' === $pass['site'], 'ticket site strips tags' );
units_ok( 42 === $pass['index'], 'ticket keeps the interest index' );
$ticket = ticket_svg( $pass );
units_ok( false !== strpos( $ticket, 'id="scroll-meter-ticket-svg"' ), 'ticket svg has a stable id' );
units_ok( false === strpos( $ticket, '<b>' ) && false === strpos( $ticket, '<i>' ), 'ticket svg does not keep raw tags' );
units_ok( false !== strpos( $ticket, 'data-sm-ticket-next="1"' ), 'ticket svg flags a next stop' );
units_ok( false !== strpos( $ticket, 'data-sm-ticket-dest="1"' ), 'ticket svg marks the destination' );
$end_ticket = ticket_svg( ticket_payload( 12.0, 8, 'Quiet Walk', '', 'Demo' ) );
units_ok( false !== strpos( $end_ticket, 'data-sm-ticket-next="0"' ), 'empty next is the end of the line' );
units_ok( 'Quiet Walk' === ticket_text( "  Quiet   Walk  " ), 'ticket text collapses space' );

units_ok( abs( journey_y( 0.0 ) - 150.0 ) < 0.001, 'journey start sits on the midline' );
units_ok( abs( journey_lane_t( 0.0 ) ) < 0.001, 'lane starts at zero' );
units_ok( abs( journey_lane_t( 330.0 ) - 0.25 ) < 0.001, 'Eiffel is a quarter of the lane' );
units_ok( abs( journey_lane_t( 435.0 ) - 0.5 ) < 0.001, 'Milad is halfway along the lane' );
units_ok( ( journey_lane_x( 435.0 ) - journey_lane_x( 330.0 ) ) > 50.0, 'Eiffel and Milad are not stacked' );
units_ok( abs( journey_lane_y( 0.0 ) - 150.0 ) < 0.001, 'lane start sits on the midline' );
$stops = journey_stops( 400.0 );
units_ok( 5 === count( $stops ), 'journey has start plus four landmarks' );
units_ok( 'start' === $stops[0]['key'] && true === $stops[0]['unlocked'], 'start is unlocked' );
units_ok( 'eiffel' === $stops[1]['key'] && true === $stops[1]['unlocked'], '400 m unlocks Eiffel' );
units_ok( 'everest' === $stops[3]['key'] && false === $stops[3]['unlocked'], '400 m has not climbed Everest' );
units_ok( false !== strpos( journey_story( 0.0 ), 'Eiffel' ), 'empty journey aims at the Eiffel Tower' );
$j_svg = journey_svg( 400.0 );
units_ok( false !== strpos( $j_svg, 'id="scroll-meter-journey-svg"' ), 'journey svg has a stable id' );
units_ok( false !== strpos( $j_svg, 'data-sm-journey-stop="eiffel"' ), 'journey svg marks the Eiffel station' );
units_ok( false !== strpos( $j_svg, 'data-sm-journey-here="1"' ), 'journey svg marks you-are-here' );
units_ok( false !== strpos( $j_svg, 'data-sm-journey-on="1"' ), 'journey svg flags an unlocked pin' );

units_ok( abs( meters_to_px( 1.0 ) - ( 9600.0 / 2.54 ) ) < 0.0001, 'one metre inverts to CSS pixels' );
units_ok( abs( px_to_meters( meters_to_px( 12.5 ) ) - 12.5 ) < 0.0001, 'metres round-trip' );
units_ok( 'short' === length_from_words( 12 ), 'postcard length' );
units_ok( 'medium' === length_from_words( 120 ), 'essay length' );
units_ok( 'long' === length_from_words( 500 ), 'novel length' );
units_ok( '' === length_from_words( 0 ), 'empty has no length' );
units_ok( 0 === ferry_minutes( 0 ), 'empty writing has no crossing time' );
units_ok( 1 === ferry_minutes( 1 ), 'a glance still takes a minute' );
units_ok( 1 === ferry_minutes( 200 ), 'two hundred words is one minute' );
units_ok( 2 === ferry_minutes( 201 ), 'two hundred and one words is two minutes' );

$failed = (int) $GLOBALS['scroll_meter_test_failures'];
echo esc_html( $failed ? 'UNITS PHP FAILED' : 'UNITS PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
