<?php
/**
 * Today's focus stays inside _team_status_choice and off team() / get_status().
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
function standup_ok( bool $ok, string $msg ): void {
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

standup_ok( '' === current_standup( $maya ), 'unset standup is empty' );
standup_ok( true === set_status( $maya, 'around', 'desk' ), 'base status saves' );
standup_ok( true === set_standup( $maya, 'Ship the hub' ), 'standup saves' );
standup_ok( 'Ship the hub' === current_standup( $maya ), 'standup reads back' );

$listed = team_standups();
standup_ok( isset( $listed[ (string) $maya ] ) && 'Ship the hub' === $listed[ (string) $maya ]['note'], 'team standups lists the note' );

$live = get_status( $maya );
standup_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( $live ), 'get_status stays five keys' );
standup_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

set_status( $maya, 'lunch', 'canteen' );
standup_ok( 'Ship the hub' === current_standup( $maya ), 'saving a status keeps the standup' );

wp_set_current_user( $jabbar );
$card = '';
foreach ( team() as $person ) {
	if ( $maya === (int) $person['id'] ) {
		ob_start();
		render_person_card( $person );
		$card = (string) ob_get_clean();
		break;
	}
}
standup_ok( false !== strpos( $card, 'class="ts-card-standup"' ), 'card has a standup line' );
standup_ok( false !== strpos( $card, 'Ship the hub' ), 'card shows the standup' );
standup_ok( false === strpos( $card, 'data-team-status' ), 'card does not add locked status buttons' );

ob_start();
render_standups( 'team-status-hub-standup' );
$html = (string) ob_get_clean();
standup_ok( false !== strpos( $html, 'id="team-status-hub-standup"' ), 'hub standup strip renders' );
standup_ok( false !== strpos( $html, 'class="ts-standup-chip"' ), 'standup chips render' );
standup_ok( false === strpos( $html, 'data-team-status' ), 'standup strip does not add locked status buttons' );

$stored                   = read_choice( $maya );
$stored['standup']['day'] = '2020-01-01';
update_user_meta( $maya, META_CHOICE, $stored );
standup_ok( '' === current_standup( $maya ), 'stale day is empty' );
apply_due_standup( $maya );
$stored = read_choice( $maya );
standup_ok( empty( $stored['standup'] ), 'stale standup is cleared' );

standup_ok( true === set_standup( $maya, 'Ship the hub' ), 'standup restores' );
standup_ok( true === set_standup( $maya, '' ), 'empty standup clears' );
standup_ok( '' === current_standup( $maya ), 'cleared standup is empty' );

delete_user_meta( $maya, META_SEEN );
$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
standup_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'STANDUP PHP FAILED' : 'STANDUP PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
