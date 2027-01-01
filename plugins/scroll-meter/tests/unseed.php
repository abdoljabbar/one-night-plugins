<?php
/**
 * Remove the screenshot seed post. Leaves plugin options for a lived-in sandbox.
 *
 * @package OneNight\ScrollMeter
 */

namespace OneNight\ScrollMeter;

defined( 'ABSPATH' ) || exit;

$old = get_option( 'scroll_meter_seed_id', 0 );
if ( is_array( $old ) ) {
	foreach ( $old as $pid ) {
		wp_delete_post( (int) $pid, true );
	}
} elseif ( (int) $old > 0 ) {
	wp_delete_post( (int) $old, true );
}
delete_option( 'scroll_meter_seed_id' );
echo "UNSEED OK\n";
