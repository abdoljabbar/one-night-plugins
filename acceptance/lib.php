<?php
/** Tiny assertion helpers for the acceptance files. Exit code 1 on any failure. */

$GLOBALS['ts_failures'] = 0;

function ts_same( $expected, $actual, string $what ): void {
	if ( $expected === $actual ) {
		return;
	}
	++$GLOBALS['ts_failures'];
	echo "  not ok: $what\n    expected " . var_export( $expected, true ) . "\n    got      " . var_export( $actual, true ) . "\n";
}

function ts_user( string $login ): int {
	return (int) get_user_by( 'login', $login )->ID;
}

function ts_reset(): void {
	delete_metadata( 'user', 0, '_team_status_choice', '', true );
	delete_metadata( 'user', 0, '_team_status_seen', '', true );
}

function ts_finish(): void {
	ts_reset();
	exit( $GLOBALS['ts_failures'] ? 1 : 0 );
}

ts_reset();
