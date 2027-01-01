<?php
/**
 * OOO handover stays inside _team_status_choice and off team() / get_status().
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
function handover_ok( bool $ok, string $msg ): void {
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
$tz     = wp_timezone();
$from   = ( new \DateTimeImmutable( 'today', $tz ) )->format( 'Y-m-d' );
$to     = ( new \DateTimeImmutable( 'tomorrow', $tz ) )->format( 'Y-m-d' );
global $wpdb;

wp_set_current_user( $jabbar );
handover_ok( true === set_status( $maya, 'around', 'desk' ), 'base status saves' );
handover_ok( true === set_ooo( $maya, $from, $to, 'conference', $jabbar, 'Watch the deploy' ), 'handover saves' );
$got = current_ooo( $maya );
handover_ok( (string) $jabbar === $got['cover'], 'cover id is stored' );
handover_ok( 'Watch the deploy' === $got['handover'], 'handover reads back' );

$live = get_status( $maya );
handover_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( $live ), 'get_status stays five keys' );
handover_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

handover_ok( true === set_ooo( $maya, $from, $to, 'conference', 0, 'Watch the deploy' ), 'coverless save is allowed' );
handover_ok( ! isset( current_ooo( $maya )['handover'] ), 'handover needs a cover' );
handover_ok( true === set_ooo( $maya, $from, $to, 'conference', $jabbar, 'Watch the deploy' ), 'cover and handover restore' );

$long = str_repeat( 'x', 90 );
handover_ok( true === set_ooo( $maya, $from, $to, 'conference', $jabbar, $long ), 'long handover saves' );
handover_ok( HANDOVER_MAX === strlen( current_ooo( $maya )['handover'] ), 'handover clips to 80' );

$own = set_ooo( $maya, $from, $to, 'conference', $maya, 'Watch the deploy' );
handover_ok( is_wp_error( $own ) && 400 === (int) $own->get_error_data()['status'], 'self cover is 400' );
handover_ok( HANDOVER_MAX === strlen( current_ooo( $maya )['handover'] ), 'rejected cover leaves the handover' );

set_status( $maya, 'vacation', 'beach' );
handover_ok( HANDOVER_MAX === strlen( current_ooo( $maya )['handover'] ), 'saving a status keeps the handover' );

handover_ok( true === set_ooo( $maya, $from, $to, 'conference', $jabbar, 'Watch the deploy' ), 'short handover restores' );

$card = '';
foreach ( team() as $person ) {
	if ( $maya === (int) $person['id'] ) {
		ob_start();
		render_person_card( $person );
		$card = (string) ob_get_clean();
		break;
	}
}
handover_ok( false !== strpos( $card, 'class="ts-card-handover"' ), 'card has a handover line' );
handover_ok( false !== strpos( $card, 'Watch the deploy' ), 'card names the handover' );
handover_ok( false === strpos( $card, 'data-team-status' ), 'card does not add locked status buttons' );

$users = users_column_content( '', 'team_status', $maya );
handover_ok( false !== strpos( $users, 'class="ts-user-handover">' ), 'users column shows the handover' );
handover_ok( false !== strpos( $users, 'Watch the deploy' ), 'users column names the handover' );

$cover_users = users_column_content( '', 'team_status', $jabbar );
handover_ok( false !== strpos( $cover_users, 'Watch the deploy' ), 'coverer users column shows the handover' );

ob_start();
render_covering();
$cover_html = (string) ob_get_clean();
handover_ok( false !== strpos( $cover_html, 'id="team-status-covering"' ), 'covering inbox renders' );
handover_ok( false !== strpos( $cover_html, 'Watch the deploy' ), 'covering inbox lists the handover' );
handover_ok( false === strpos( $cover_html, 'data-team-status' ), 'covering inbox does not add locked status buttons' );

ob_start();
render_panel();
$hub_html = (string) ob_get_clean();
handover_ok( false !== strpos( $hub_html, 'id="team-status-ooo-handover"' ), 'hub handover field renders' );

$covering = covering_for( $jabbar );
handover_ok( isset( $covering[0]['note'] ) && 'Watch the deploy' === $covering[0]['note'], 'covering list names the note' );

handover_ok( true === set_ooo( $maya, $from, $to, 'conference', $jabbar, '' ), 'empty handover clears' );
handover_ok( ! isset( current_ooo( $maya )['handover'] ), 'cleared handover is gone' );

$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
handover_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'HANDOVER PHP FAILED' : 'HANDOVER PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
