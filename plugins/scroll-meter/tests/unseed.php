<?php
/**
 * Remove the screenshot seed post. Leaves plugin options for a lived-in sandbox.
 *
 * @package OneNight\ScrollMeter
 */

namespace OneNight\ScrollMeter;

defined( 'ABSPATH' ) || exit;

$old = (int) get_option( 'scroll_meter_seed_id', 0 );
if ( $old > 0 ) {
	wp_delete_post( $old, true );
	delete_option( 'scroll_meter_seed_id' );
}
echo "UNSEED OK\n";
