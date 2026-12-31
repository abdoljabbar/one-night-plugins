<?php
/**
 * Report page, phrase settings, dashboard widget.
 *
 * @package OneNight\PromiseKeeper
 */

namespace OneNight\PromiseKeeper;

defined( 'ABSPATH' ) || exit;

/**
 * Top-level menu. The jokes need room.
 */
function register_menu(): void {
	add_menu_page(
		__( 'Promise Keeper', 'promise-keeper' ),
		__( 'Promises', 'promise-keeper' ),
		'edit_posts',
		'promise-keeper',
		__NAMESPACE__ . '\\render_page',
		'dashicons-flag',
		58
	);
}

/**
 * Save the phrase list.
 */
function handle_settings(): void {
	if ( ! isset( $_POST['promise_keeper_save'] ) ) {
		return;
	}
	if ( ! can_manage() ) {
		wp_die( esc_html__( 'You are not allowed to change that list.', 'promise-keeper' ) );
	}
	check_admin_referer( 'promise_keeper_settings' );
	$raw = isset( $_POST['promise_keeper_phrases'] ) ? wp_unslash( (string) $_POST['promise_keeper_phrases'] ) : '';
	save_phrases_text( $raw );
	wp_safe_redirect(
		add_query_arg(
			array(
				'page'                 => 'promise-keeper',
				'promise_keeper_saved' => '1',
			),
			admin_url( 'admin.php' )
		)
	);
	exit;
}

/**
 * @param string $hook Hook.
 */
function enqueue_admin( string $hook ): void {
	$on_page = ( 'toplevel_page_promise-keeper' === $hook );
	$on_dash = ( 'index.php' === $hook );
	if ( ! $on_page && ! $on_dash ) {
		return;
	}
	if ( ! can_view() ) {
		return;
	}
	wp_enqueue_style(
		'promise-keeper-admin',
		plugins_url( 'assets/admin.css', PLUGIN_FILE ),
		array(),
		VERSION
	);
	if ( $on_page ) {
		wp_enqueue_script(
			'promise-keeper-admin',
			plugins_url( 'assets/admin.js', PLUGIN_FILE ),
			array(),
			VERSION,
			true
		);
		wp_localize_script(
			'promise-keeper-admin',
			'promiseKeeper',
			array(
				'rest'    => esc_url_raw( rest_url( REST_NS ) ),
				'nonce'   => wp_create_nonce( 'wp_rest' ),
				'strings' => array(
					'scanning' => __( 'Scanning…', 'promise-keeper' ),
					'done'     => __( 'Scan finished.', 'promise-keeper' ),
					'failed'   => __( 'The scan stumbled.', 'promise-keeper' ),
				),
			)
		);
	}
}

/**
 * Dashboard widget.
 */
function register_widget(): void {
	if ( ! can_view() ) {
		return;
	}
	wp_add_dashboard_widget(
		'promise_keeper_widget',
		__( 'Broken promises', 'promise-keeper' ),
		__NAMESPACE__ . '\\render_widget'
	);
}

/**
 * Oldest open promises.
 */
function render_widget(): void {
	if ( ! can_view() ) {
		return;
	}
	$rows = open_promises( 5 );
	$page = admin_url( 'admin.php?page=promise-keeper' );
	echo '<div id="promise-keeper-widget" class="pk-widget">';
	if ( ! $rows ) {
		echo '<p>' . esc_html__( 'No broken promises on file. Scan from the Promises screen.', 'promise-keeper' ) . '</p>';
	} else {
		echo '<ul class="pk-widget-list">';
		foreach ( $rows as $row ) {
			echo '<li><strong>' . esc_html( (string) $row['title'] ) . '</strong><span>' . esc_html( age_line( (int) $row['when'] ) ) . '</span></li>';
		}
		echo '</ul>';
	}
	echo '<p><a class="pk-widget-link" href="' . esc_url( $page ) . '">' . esc_html__( 'Open the report', 'promise-keeper' ) . '</a></p>';
	echo '</div>';
}

/**
 * Full report.
 */
function render_page(): void {
	if ( ! can_view() ) {
		wp_die( esc_html__( 'You are not allowed to see those promises.', 'promise-keeper' ) );
	}
	$rows  = open_promises( 80 );
	$saved = isset( $_GET['promise_keeper_saved'] ) && '1' === $_GET['promise_keeper_saved']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display flag after verified POST.
	?>
	<div class="wrap" id="promise-keeper-page">
		<div id="promise-keeper-app" class="pk-app">
			<header class="pk-head">
				<div class="pk-mark" aria-hidden="true"><?php echo mark_svg(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></div>
				<div>
					<p class="pk-kicker"><?php esc_html_e( 'One Night Plugins', 'promise-keeper' ); ?></p>
					<h1><?php esc_html_e( 'Promise Keeper', 'promise-keeper' ); ?></h1>
					<p class="pk-lede"><?php esc_html_e( 'The archive of things you said would happen next week. Next week was ambitious.', 'promise-keeper' ); ?></p>
				</div>
			</header>
			<?php if ( $saved ) : ?>
				<p class="pk-flash" role="status"><?php esc_html_e( 'Phrase list saved.', 'promise-keeper' ); ?></p>
			<?php endif; ?>
			<div class="pk-toolbar">
				<button type="button" class="pk-btn pk-btn-accent" id="pk-scan"><?php esc_html_e( 'Scan posts', 'promise-keeper' ); ?></button>
				<p id="pk-scan-status" class="pk-status" role="status"></p>
			</div>
			<section id="pk-list" class="pk-card" aria-labelledby="pk-list-title">
				<h2 id="pk-list-title"><?php esc_html_e( 'Outstanding promises', 'promise-keeper' ); ?></h2>
				<?php if ( ! $rows ) : ?>
					<p id="pk-empty" class="pk-empty"><?php esc_html_e( 'Nothing on the list. Run a scan, or enjoy the silence.', 'promise-keeper' ); ?></p>
				<?php else : ?>
					<ul class="pk-rows">
						<?php foreach ( $rows as $row ) : ?>
							<?php render_row( $row ); ?>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</section>
			<?php if ( can_manage() ) : ?>
				<section class="pk-card" id="pk-settings" aria-labelledby="pk-settings-title">
					<h2 id="pk-settings-title"><?php esc_html_e( 'Phrase list', 'promise-keeper' ); ?></h2>
					<p class="pk-lede"><?php esc_html_e( 'One phrase per line. English and Persian both work. The scan is case-insensitive.', 'promise-keeper' ); ?></p>
					<form method="post" action="">
						<?php wp_nonce_field( 'promise_keeper_settings' ); ?>
						<textarea id="pk-phrases" name="promise_keeper_phrases" rows="10"><?php echo esc_textarea( phrases_text() ); ?></textarea>
						<button class="pk-btn pk-btn-accent" type="submit" name="promise_keeper_save" value="1"><?php esc_html_e( 'Save phrases', 'promise-keeper' ); ?></button>
					</form>
				</section>
			<?php endif; ?>
		</div>
	</div>
	<?php
}

/**
 * @param array<string, mixed> $row Index row.
 */
function render_row( array $row ): void {
	$post_id = (int) $row['post_id'];
	$hash    = (string) $row['hash'];
	?>
	<li class="pk-row" data-pk-hash="<?php echo esc_attr( $hash ); ?>" data-pk-post="<?php echo esc_attr( (string) $post_id ); ?>">
		<div class="pk-row-main">
			<a class="pk-title" href="<?php echo esc_url( (string) $row['edit'] ); ?>"><?php echo esc_html( (string) $row['title'] ); ?></a>
			<p class="pk-age"><?php echo esc_html( age_line( (int) $row['when'] ) ); ?></p>
			<p class="pk-sentence"><?php echo highlight( (string) $row['sentence'], (string) $row['phrase'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- highlight() escapes then wraps <mark>. ?></p>
		</div>
		<div class="pk-actions">
			<button type="button" class="pk-btn" data-pk-do="kept"><?php esc_html_e( 'Mark kept', 'promise-keeper' ); ?></button>
			<button type="button" class="pk-btn" data-pk-do="snooze"><?php esc_html_e( 'Snooze', 'promise-keeper' ); ?></button>
			<button type="button" class="pk-btn" data-pk-do="dismiss"><?php esc_html_e( 'Dismiss', 'promise-keeper' ); ?></button>
			<a class="pk-btn" href="<?php echo esc_url( (string) $row['url'] ); ?>"><?php esc_html_e( 'View', 'promise-keeper' ); ?></a>
		</div>
	</li>
	<?php
}

/**
 * Static mark.
 */
function mark_svg(): string {
	return '<svg class="pk-logo" viewBox="0 0 48 48" width="48" height="48" aria-hidden="true" focusable="false"><rect width="48" height="48" rx="16" fill="#1a1014"/><path d="M14 18h20v18a4 4 0 0 1-4 4H18a4 4 0 0 1-4-4V18z" fill="none" stroke="#fb7185" stroke-width="2.2"/><path d="M18 18v-3a6 6 0 0 1 12 0v3" fill="none" stroke="#fbbf24" stroke-width="2.2" stroke-linecap="round"/></svg>';
}
