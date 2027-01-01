<?php
/**
 * Comments-list presence stays off team() / get_status() and does not leak draft ids.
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
function comment_here_ok( bool $ok, string $msg ): void {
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
$leo    = (int) get_user_by( 'login', 'leo' )->ID;
$sam    = (int) get_user_by( 'login', 'sam' )->ID;
global $wpdb;

wp_set_current_user( $jabbar );
$cols = posts_here_columns(
	array(
		'author'  => 'Author',
		'comment' => 'Comment',
	)
);
comment_here_ok( isset( $cols['team_status_here'] ), 'editor gets a Here column' );

wp_set_current_user( $sam );
$sub_cols = posts_here_columns(
	array(
		'author'  => 'Author',
		'comment' => 'Comment',
	)
);
comment_here_ok( ! isset( $sub_cols['team_status_here'] ), 'subscriber has no Here column' );

wp_set_current_user( $maya );
$demo_id = (int) wp_insert_post(
	array(
		'post_title'  => 'Presence comment',
		'post_status' => 'publish',
		'post_author' => $maya,
		'post_type'   => 'post',
	)
);
comment_here_ok( $demo_id > 0, 'published post exists' );

$note_id = (int) wp_insert_comment(
	array(
		'comment_post_ID'  => $demo_id,
		'comment_content'  => 'Presence list comment',
		'comment_author'   => 'Maya',
		'comment_approved' => 1,
		'user_id'          => $maya,
	)
);
comment_here_ok( $note_id > 0, 'comment exists' );

set_status( $maya, 'shipping', 'v1' );
set_screen( $maya, $demo_id );
mark_seen( $maya );

$live = get_status( $maya );
comment_here_ok( array( 'key', 'emoji', 'label', 'note', 'expires' ) === array_keys( $live ), 'get_status stays five keys' );
comment_here_ok( array( 'id', 'name', 'online', 'emoji', 'label', 'note' ) === array_keys( team()[0] ), 'team row keys unchanged' );

wp_set_current_user( $jabbar );
ob_start();
comments_here_column_content( 'team_status_here', $note_id );
$html = (string) ob_get_clean();
comment_here_ok( false !== strpos( $html, 'class="ts-post-editors ts-comment-editors"' ), 'comments column emits the slot' );
comment_here_ok( false !== strpos( $html, 'class="ts-here-pill"' ), 'comments column shows who is here' );
comment_here_ok( false === strpos( $html, 'data-team-status' ), 'comments column does not add locked status buttons' );

$draft_id   = (int) wp_insert_post(
	array(
		'post_title'  => 'Secret comment draft',
		'post_status' => 'draft',
		'post_author' => $maya,
		'post_type'   => 'post',
	)
);
$draft_note = (int) wp_insert_comment(
	array(
		'comment_post_ID'  => $draft_id,
		'comment_content'  => 'Secret draft comment',
		'comment_author'   => 'Maya',
		'comment_approved' => 1,
		'user_id'          => $maya,
	)
);
set_screen( $maya, $draft_id );
wp_set_current_user( $leo );
ob_start();
comments_here_column_content( 'team_status_here', $draft_note );
$hidden = (string) ob_get_clean();
comment_here_ok( false === strpos( $hidden, 'class="ts-here-pill"' ), 'other authors do not see the draft editor' );

$like  = $wpdb->esc_like( '_team_status' ) . '%';
$count = $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM $wpdb->usermeta WHERE user_id = %d AND meta_key LIKE %s",
		$maya,
		$like
	)
);
comment_here_ok( '2' === $count, 'still only choice and seen meta keys' );

wp_delete_comment( $note_id, true );
wp_delete_comment( $draft_note, true );
wp_delete_post( $demo_id, true );
wp_delete_post( $draft_id, true );
delete_metadata( 'user', 0, '_team_status_choice', '', true );
delete_metadata( 'user', 0, '_team_status_seen', '', true );

$failed = (int) $GLOBALS['team_status_test_failures'];
echo esc_html( $failed ? 'COMMENT HERE PHP FAILED' : 'COMMENT HERE PHP PASSED' ) . "\n";
exit( $failed ? 1 : 0 );
