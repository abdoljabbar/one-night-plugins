<?php
/**
 * Hub inputs keep an accessible name without extra meta or locked-button changes.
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
function a11y_ok( bool $ok, string $msg ): void {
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
global $wpdb;

a11y_ok( true === set_status( $maya, 'around', 'desk' ), 'base status saves' );
a11y_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( get_status( $maya ) ), 'get_status stays five keys' );
a11y_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );
a11y_ok( 6 === count( statuses() ), 'six locked statuses' );

wp_set_current_user( $jabbar );
ob_start();
render_panel();
$html = (string) ob_get_clean();

a11y_ok( false !== strpos( $html, 'id="team-status-custom-label"' ), 'custom label input exists' );
a11y_ok(
	(bool) preg_match(
		'/id="team-status-custom-label"[^>]*aria-label="' . preg_quote( esc_attr( __( 'Custom label', 'team-status' ) ), '/' ) . '"/',
		$html
	),
	'custom label is named'
);

$day_labels = weekday_labels();
for ( $w = 0; $w <= 6; $w++ ) {
	/* translators: %s: weekday name */
	$from_name = sprintf( __( 'From, %s', 'team-status' ), $day_labels[ $w ] );
	/* translators: %s: weekday name */
	$to_name = sprintf( __( 'Until, %s', 'team-status' ), $day_labels[ $w ] );
	a11y_ok(
		(bool) preg_match(
			'/id="team-status-day-from-' . $w . '"[^>]*aria-label="' . preg_quote( esc_attr( $from_name ), '/' ) . '"/',
			$html
		),
		'day ' . $w . ' from is named'
	);
	a11y_ok(
		(bool) preg_match(
			'/id="team-status-day-to-' . $w . '"[^>]*aria-label="' . preg_quote( esc_attr( $to_name ), '/' ) . '"/',
			$html
		),
		'day ' . $w . ' until is named'
	);
}

a11y_ok( 6 === substr_count( $html, 'data-team-status="' ), 'six locked status buttons' );

delete_user_meta( $maya, META_SEEN );
$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
a11y_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'A11Y PHP FAILED' : 'A11Y PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
