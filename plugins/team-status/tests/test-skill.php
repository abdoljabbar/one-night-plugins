<?php
/**
 * Skills stay inside _team_status_choice and off team() / get_status().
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
function skill_ok( bool $ok, string $msg ): void {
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

skill_ok( array() === current_skills( $maya ), 'unset skills are empty' );
skill_ok( true === set_status( $maya, 'around', 'desk' ), 'base status saves' );
skill_ok( true === set_skills( $maya, array( 'php', 'js' ) ), 'php and js save' );
skill_ok( array( 'php', 'js' ) === current_skills( $maya ), 'php and js read back' );

$listed = team_skills();
skill_ok( isset( $listed[ (string) $maya ] ) && array( 'php', 'js' ) === $listed[ (string) $maya ]['keys'], 'team skills lists php and js' );
skill_ok( false !== strpos( $listed[ (string) $maya ]['text'], 'PHP' ), 'team skills names php' );

$live = get_status( $maya );
skill_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( $live ), 'get_status stays five keys' );
skill_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

$bad = set_skills( $maya, array( 'spaceship' ) );
skill_ok( is_wp_error( $bad ) && 400 === (int) $bad->get_error_data()['status'], 'unknown skill is 400' );
skill_ok( array( 'php', 'js' ) === current_skills( $maya ), 'rejected skill leaves the saved ones' );

set_status( $maya, 'lunch', 'canteen' );
skill_ok( array( 'php', 'js' ) === current_skills( $maya ), 'saving a status keeps the skills' );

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
skill_ok( false !== strpos( $card, 'class="ts-skill-badge"' ), 'card has a skill badge' );
skill_ok( false !== strpos( $card, 'PHP' ), 'card names php' );
skill_ok( false !== strpos( $card, 'data-ts-skills="php js"' ), 'card keeps the skill keys' );
skill_ok( false === strpos( $card, 'data-team-status' ), 'card does not add locked status buttons' );

$users = users_column_content( '', 'team_status', $maya );
skill_ok( false !== strpos( $users, 'PHP' ), 'users column shows the skills' );
skill_ok( false !== strpos( $users, 'class="ts-skill-badge"' ), 'users column keeps a skill badge' );

ob_start();
render_skill_chips( 'team-status-hub-skills' );
$hub_html = (string) ob_get_clean();
skill_ok( false !== strpos( $hub_html, 'id="team-status-hub-skills"' ), 'hub skill chips render' );
skill_ok( false !== strpos( $hub_html, 'data-ts-skill-chip="php"' ), 'hub lists php' );
skill_ok( false === strpos( $hub_html, 'data-team-status' ), 'skill chips do not add locked status buttons' );

ob_start();
render_skill_chips( 'team-status-page-skills' );
$page_html = (string) ob_get_clean();
skill_ok( false !== strpos( $page_html, 'id="team-status-page-skills"' ), 'team page skill chips use a distinct id' );

skill_ok( true === set_skills( $maya, array() ), 'empty skills clear' );
skill_ok( array() === current_skills( $maya ), 'cleared skills are empty' );

$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
skill_ok( '1' === $count, 'still a single choice meta key' );

delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'SKILL PHP FAILED' : 'SKILL PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
