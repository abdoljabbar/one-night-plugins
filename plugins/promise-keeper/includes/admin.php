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
	save_settings(
		array(
			'notice' => ! empty( $_POST['promise_keeper_notice'] ),
			'owed'   => ! empty( $_POST['promise_keeper_owed'] ),
		)
	);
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
	$on_list = ( 'edit.php' === $hook );
	if ( ! $on_page && ! $on_dash && ! $on_list ) {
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
				'scanning'    => __( 'Scanning…', 'promise-keeper' ),
				'done'        => __( 'Scan finished.', 'promise-keeper' ),
				'failed'      => __( 'The scan stumbled.', 'promise-keeper' ),
				'none'        => __( 'Select a promise first.', 'promise-keeper' ),
				'followEdit'  => __( 'Edit follow-up', 'promise-keeper' ),
				'followFail'  => __( 'Could not open a follow-up.', 'promise-keeper' ),
				'planNeed'    => __( 'Pick a day on the next thirty-day calendar.', 'promise-keeper' ),
				'planFail'    => __( 'Could not schedule that follow-up.', 'promise-keeper' ),
				'planDone'    => __( 'Follow-up scheduled.', 'promise-keeper' ),
				'fulfilNeed'  => __( 'Choose a promise and write what shipped first.', 'promise-keeper' ),
				'fulfilUndo'  => __( 'Undo public keep', 'promise-keeper' ),
				'pointNeed'   => __( 'Choose a promise and the post that kept it.', 'promise-keeper' ),
				'pointUndo'   => __( 'Undo pointer', 'promise-keeper' ),
				'retireNeed'  => __( 'Choose a promise and write the kept wording first.', 'promise-keeper' ),
				'retireUndo'  => __( 'Undo retirement', 'promise-keeper' ),
				'linkNeed'    => __( 'Choose a promise and the post that kept it.', 'promise-keeper' ),
				'linkUndo'    => __( 'Undo answer link', 'promise-keeper' ),
				'boardNeed'   => __( 'Choose a promise and a different lane first.', 'promise-keeper' ),
				'boardUndo'   => __( 'Undo board move', 'promise-keeper' ),
				'briefNeed'   => __( 'Pick at least one open promise first.', 'promise-keeper' ),
				'briefCopied' => __( 'Copied the huddle.', 'promise-keeper' ),
				'pressNeed'   => __( 'Pick a front-page title first.', 'promise-keeper' ),
				'pressLead'   => __( 'Lead', 'promise-keeper' ),
				'pressCopied' => __( 'Copied the morning edition.', 'promise-keeper' ),
				'hallCopied'  => __( 'Copied the public link.', 'promise-keeper' ),
			),
		)
	);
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
 * CSV of the open list. Capability is checked again, not only the menu.
 */
function handle_csv(): void {
	if ( ! isset( $_GET['promise_keeper_csv'] ) ) {
		return;
	}
	if ( ! can_view() ) {
		wp_die( esc_html__( 'You are not allowed to export those promises.', 'promise-keeper' ) );
	}
	check_admin_referer( 'promise_keeper_csv' );
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="promise-keeper.csv"' );
	echo csv_line( array( 'title', 'author', 'type', 'phrase', 'age', 'url', 'when' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV download, quoted by csv_line().
	foreach ( open_promises( 500 ) as $row ) {
		$author = row_author( $row );
		echo csv_line( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV download, quoted by csv_line().
			array(
				(string) $row['title'],
				$author['name'],
				row_type( $row ),
				(string) $row['phrase'],
				age_line( (int) $row['when'] ),
				(string) $row['url'],
				gmdate( 'Y-m-d', (int) $row['when'] ),
			)
		);
	}
	exit;
}

/**
 * One RFC-style CSV row. Avoids php://output file handles.
 *
 * @param list<string> $cells Cells.
 */
function csv_line( array $cells ): string {
	$out = array();
	foreach ( $cells as $cell ) {
		$cell = (string) $cell;
		if ( 1 === preg_match( '/[",\r\n]/', $cell ) ) {
			$cell = '"' . str_replace( '"', '""', $cell ) . '"';
		}
		$out[] = $cell;
	}
	return implode( ',', $out ) . "\n";
}

/**
 * CSV download URL with a nonce.
 */
function csv_url(): string {
	return wp_nonce_url(
		add_query_arg(
			array(
				'page'               => 'promise-keeper',
				'promise_keeper_csv' => '1',
			),
			admin_url( 'admin.php' )
		),
		'promise_keeper_csv'
	);
}

/**
 * Dashboard panes. Every existing card stays reachable.
 *
 * @return array<string, string>
 */
function report_tabs(): array {
	return array(
		'inbox'  => __( 'Overview', 'promise-keeper' ),
		'time'   => __( 'Calendars', 'promise-keeper' ),
		'people' => __( 'People', 'promise-keeper' ),
		'share'  => __( 'Share', 'promise-keeper' ),
	);
}

/**
 * Sticky tab strip. Logical CSS so RTL stays in order.
 */
function render_tab_nav(): void {
	echo '<div class="pk-tabs" id="pk-tabs" role="tablist" aria-label="' . esc_attr__( 'Report sections', 'promise-keeper' ) . '">';
	$first = true;
	foreach ( report_tabs() as $key => $label ) {
		echo '<button type="button" class="pk-tab' . ( $first ? ' is-on' : '' ) . '" role="tab" id="pk-tab-' . esc_attr( $key ) . '" data-pk-tab="' . esc_attr( $key ) . '" aria-controls="pk-pane-' . esc_attr( $key ) . '" aria-selected="' . ( $first ? 'true' : 'false' ) . '" tabindex="' . ( $first ? '0' : '-1' ) . '">';
		echo esc_html( $label );
		echo '</button>';
		$first = false;
	}
	echo '</div>';
}

/**
 * Open a tab panel. Overview starts visible.
 *
 * @param string $key inbox, time, people, or share.
 */
function open_pane( string $key ): void {
	$on = ( 'inbox' === $key );
	echo '<div class="pk-pane" id="pk-pane-' . esc_attr( $key ) . '" data-pk-pane="' . esc_attr( $key ) . '" role="tabpanel" aria-labelledby="pk-tab-' . esc_attr( $key ) . '"' . ( $on ? '' : ' hidden' ) . '>';
}

/**
 * Close the current tab panel.
 */
function close_pane(): void {
	echo '</div>';
}

/**
 * Full report.
 */
function render_page(): void {
	if ( ! can_view() ) {
		wp_die( esc_html__( 'You are not allowed to see those promises.', 'promise-keeper' ) );
	}
	$rows      = open_promises( 80 );
	$counts    = age_counts( $rows );
	$types     = type_counts( $rows );
	$authors   = authors_in_rows( $rows );
	$freq      = phrase_counts( $rows );
	$oldest    = oldest_open();
	$board     = author_scoreboard( $rows );
	$serial    = serial_posts( $rows );
	$years     = year_counts( $rows );
	$months    = month_counts( $rows );
	$waking    = waking_snoozes();
	$kept      = promises_by_status( 'kept', 80 );
	$dismissed = promises_by_status( 'dismissed', 80 );
	$snoozed   = promises_by_status( 'snoozed', 80 );
	$saved     = isset( $_GET['promise_keeper_saved'] ) && '1' === $_GET['promise_keeper_saved']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display flag after verified POST.
	?>
	<div class="wrap" id="promise-keeper-page">
		<div id="promise-keeper-app" class="pk-app">
			<header class="pk-head">
				<div class="pk-mark" aria-hidden="true"><?php echo mark_svg(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></div>
				<div>
					<p class="pk-kicker"><?php esc_html_e( 'One Night Plugins', 'promise-keeper' ); ?></p>
					<h1><?php esc_html_e( 'Promise Keeper', 'promise-keeper' ); ?></h1>
					<p class="pk-lede"><?php esc_html_e( 'Scan for forgotten “coming soon” lines. Keep them, snooze them, or put the titles on the private newsroom desk. Next week was ambitious.', 'promise-keeper' ); ?></p>
					<ol class="pk-start" id="pk-start">
						<li><a href="#pk-scan"><?php esc_html_e( 'Scan the archive', 'promise-keeper' ); ?></a></li>
						<li><?php esc_html_e( 'Keep, snooze, or assign from the list', 'promise-keeper' ); ?></li>
						<li><a href="#pk-newsroom"><?php esc_html_e( 'Huddle, then go to press', 'promise-keeper' ); ?></a></li>
					</ol>
				</div>
			</header>
			<?php if ( $saved ) : ?>
				<p class="pk-flash" role="status"><?php esc_html_e( 'Phrase list saved.', 'promise-keeper' ); ?></p>
			<?php endif; ?>
			<?php
			$tally = debt_tally();
			render_debt_card( $tally );
			render_tab_nav();
			open_pane( 'inbox' );
			render_reminder_card();
			render_week_card();
			?>
			<section id="pk-oldest" class="pk-card pk-oldest" aria-labelledby="pk-oldest-title">
				<h2 id="pk-oldest-title"><?php esc_html_e( 'Hall of shame', 'promise-keeper' ); ?></h2>
				<?php if ( ! $oldest ) : ?>
					<p class="pk-empty"><?php esc_html_e( 'Nothing old enough to shame. Scan, or enjoy the silence.', 'promise-keeper' ); ?></p>
				<?php else : ?>
					<p class="pk-oldest-age" data-pk-oldest-age><?php echo esc_html( age_line( (int) $oldest['when'] ) ); ?></p>
					<a class="pk-oldest-title" data-pk-oldest-title href="<?php echo esc_url( (string) $oldest['edit'] ); ?>"><?php echo esc_html( (string) $oldest['title'] ); ?></a>
					<p class="pk-sentence"><?php echo highlight( (string) $oldest['sentence'], (string) $oldest['phrase'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- highlight() escapes then wraps <mark>. ?></p>
				<?php endif; ?>
			</section>
			<?php
			render_fulfil_card();
			render_point_card();
			render_retire_card();
			render_link_card();
			close_pane();
			open_pane( 'time' );
			render_plan_card();
			render_board_card();
			render_wake_card();
			render_kept_card();
			?>
			<section id="pk-waking" class="pk-card" aria-labelledby="pk-waking-title">
				<h2 id="pk-waking-title"><?php esc_html_e( 'Waking this week', 'promise-keeper' ); ?></h2>
				<p class="pk-sub"><?php esc_html_e( 'Snoozed promises whose alarm rings in the next seven days.', 'promise-keeper' ); ?></p>
				<?php if ( ! $waking ) : ?>
					<p class="pk-empty"><?php esc_html_e( 'Nothing is snoozed for the coming week. Either you are brave, or you never snooze.', 'promise-keeper' ); ?></p>
				<?php else : ?>
					<ul class="pk-score">
						<?php foreach ( $waking as $item ) : ?>
							<li data-pk-waking="<?php echo esc_attr( (string) (int) $item['post_id'] ); ?>">
								<a href="<?php echo esc_url( (string) $item['edit'] ); ?>"><?php echo esc_html( (string) $item['title'] ); ?></a>
								<span><?php echo esc_html( wp_date( get_option( 'date_format' ), (int) $item['snooze'] ) ); ?></span>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</section>
			<section id="pk-timeline" class="pk-card" aria-labelledby="pk-timeline-title">
				<h2 id="pk-timeline-title"><?php esc_html_e( 'When you promised', 'promise-keeper' ); ?></h2>
				<p class="pk-sub"><?php esc_html_e( 'Open promises by publication month. A bar is a month you still owe.', 'promise-keeper' ); ?></p>
				<?php if ( ! $months ) : ?>
					<p class="pk-empty"><?php esc_html_e( 'Nothing on the timeline yet. Scan, then come back to wince.', 'promise-keeper' ); ?></p>
				<?php else : ?>
					<?php $time_max = timeline_max( $months ); ?>
					<div class="pk-timeline" role="group" aria-label="<?php esc_attr_e( 'Filter by month on the timeline', 'promise-keeper' ); ?>">
						<?php foreach ( $months as $month => $n ) : ?>
							<?php
							$stamp = strtotime( (string) $month . '-01 12:00:00' );
							$label = $stamp ? (string) wp_date( 'M Y', $stamp ) : (string) $month;
							$pct   = timeline_height( (int) $n, $time_max );
							?>
							<button type="button" class="pk-time" data-pk-month-filter="<?php echo esc_attr( (string) $month ); ?>" data-pk-time="<?php echo esc_attr( (string) $month ); ?>">
								<span class="pk-time-bar" style="height: <?php echo esc_attr( (string) $pct ); ?>%"></span>
								<span class="pk-time-n"><?php echo esc_html( number_format_i18n( (int) $n ) ); ?></span>
								<span class="pk-time-label"><?php echo esc_html( $label ); ?></span>
							</button>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</section>
			<?php
			close_pane();
			open_pane( 'people' );
			?>
			<?php render_newsroom_card(); ?>
			<?php render_who_card(); ?>
			<div class="pk-split">
				<section id="pk-authors" class="pk-card" aria-labelledby="pk-authors-title">
					<h2 id="pk-authors-title"><?php esc_html_e( 'Who still owes', 'promise-keeper' ); ?></h2>
					<p class="pk-sub"><?php esc_html_e( 'Open promises, grouped by the byline — not by who is reading this page.', 'promise-keeper' ); ?></p>
					<?php if ( ! $board ) : ?>
						<p class="pk-empty"><?php esc_html_e( 'No authors on the open list yet.', 'promise-keeper' ); ?></p>
					<?php else : ?>
						<ul class="pk-score">
							<?php foreach ( $board as $item ) : ?>
								<li>
									<button type="button" class="pk-score-btn" data-pk-author-board="<?php echo esc_attr( (string) $item['id'] ); ?>">
										<strong><?php echo esc_html( '' !== $item['name'] ? $item['name'] : (string) $item['id'] ); ?></strong>
										<span>
											<?php
											echo esc_html(
												sprintf(
													/* translators: %s: open promise count */
													_n( '%s open', '%s open', (int) $item['n'], 'promise-keeper' ),
													number_format_i18n( (int) $item['n'] )
												)
											);
											?>
										</span>
									</button>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</section>
				<section id="pk-serial" class="pk-card" aria-labelledby="pk-serial-title">
					<h2 id="pk-serial-title"><?php esc_html_e( 'Repeat offenders', 'promise-keeper' ); ?></h2>
					<p class="pk-sub"><?php esc_html_e( 'The same post promised more than once. Ambition, or a copy-paste accident.', 'promise-keeper' ); ?></p>
					<?php if ( ! $serial ) : ?>
						<p class="pk-empty"><?php esc_html_e( 'Every post on the list only promised once. Cute.', 'promise-keeper' ); ?></p>
					<?php else : ?>
						<ul class="pk-score">
							<?php foreach ( $serial as $item ) : ?>
								<li data-pk-serial="<?php echo esc_attr( (string) $item['id'] ); ?>">
									<a href="<?php echo esc_url( (string) $item['edit'] ); ?>"><?php echo esc_html( (string) $item['title'] ); ?></a>
									<span>
										<?php
										echo esc_html(
											sprintf(
												/* translators: %s: open promise count on one post */
												_n( '%s promises', '%s promises', (int) $item['n'], 'promise-keeper' ),
												number_format_i18n( (int) $item['n'] )
											)
										);
										?>
									</span>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</section>
			</div>
			<?php
			render_lag_card();
			render_speed_card();
			render_topics_card();
			render_waiting_card();
			render_plot_card();
			close_pane();
			open_pane( 'share' );
			render_share_card( $tally );
			render_hall_card();
			?>
			<?php if ( can_manage() ) : ?>
				<section class="pk-card" id="pk-settings" aria-labelledby="pk-settings-title">
					<h2 id="pk-settings-title"><?php esc_html_e( 'Phrase list', 'promise-keeper' ); ?></h2>
					<p class="pk-lede"><?php esc_html_e( 'One phrase per line. English and Persian both work. The scan is case-insensitive.', 'promise-keeper' ); ?></p>
					<form method="post" action="">
						<?php wp_nonce_field( 'promise_keeper_settings' ); ?>
						<textarea id="pk-phrases" name="promise_keeper_phrases" rows="10"><?php echo esc_textarea( phrases_text() ); ?></textarea>
						<label class="pk-switch" for="pk-kept-notice">
							<input id="pk-kept-notice" name="promise_keeper_notice" type="checkbox" value="1" <?php checked( settings()['notice'] ); ?>>
							<span><?php esc_html_e( 'Show a kept notice on published posts and pages. Off by default. It never quotes the promise.', 'promise-keeper' ); ?></span>
						</label>
						<label class="pk-switch" for="pk-owed-notice">
							<input id="pk-owed-notice" name="promise_keeper_owed" type="checkbox" value="1" <?php checked( settings()['owed'] ); ?>>
							<span><?php esc_html_e( 'Show an owed notice on published posts and pages that still have open promises. Off by default. It never quotes the promise.', 'promise-keeper' ); ?></span>
						</label>
						<button class="pk-btn pk-btn-accent" type="submit" name="promise_keeper_save" value="1"><?php esc_html_e( 'Save phrases', 'promise-keeper' ); ?></button>
					</form>
				</section>
			<?php endif; ?>
			<?php close_pane(); ?>
			<div class="pk-toolbar">
				<button type="button" class="pk-btn pk-btn-accent" id="pk-scan"><?php esc_html_e( 'Scan posts', 'promise-keeper' ); ?></button>
				<a class="pk-btn" id="pk-csv" href="<?php echo esc_url( csv_url() ); ?>"><?php esc_html_e( 'Download CSV', 'promise-keeper' ); ?></a>
				<button type="button" class="pk-btn" id="pk-bulk-kept"><?php esc_html_e( 'Keep selected', 'promise-keeper' ); ?></button>
				<button type="button" class="pk-btn" id="pk-bulk-dismiss"><?php esc_html_e( 'Dismiss selected', 'promise-keeper' ); ?></button>
				<p id="pk-scan-status" class="pk-status" role="status"></p>
			</div>
			<section id="pk-find" class="pk-card" aria-labelledby="pk-find-title">
				<h2 id="pk-find-title"><?php esc_html_e( 'Find a promise', 'promise-keeper' ); ?></h2>
				<label class="pk-search" for="pk-search">
					<span><?php esc_html_e( 'Search', 'promise-keeper' ); ?></span>
					<input type="search" id="pk-search" placeholder="<?php esc_attr_e( 'Title or sentence', 'promise-keeper' ); ?>" />
				</label>
				<div class="pk-filters" role="group" aria-label="<?php esc_attr_e( 'Filter by status', 'promise-keeper' ); ?>">
					<button type="button" class="pk-chip is-on" data-pk-status-filter="open">
						<?php esc_html_e( 'Open', 'promise-keeper' ); ?>
						<span><?php echo esc_html( number_format_i18n( count( $rows ) ) ); ?></span>
					</button>
					<button type="button" class="pk-chip" data-pk-status-filter="kept">
						<?php esc_html_e( 'Kept', 'promise-keeper' ); ?>
						<span><?php echo esc_html( number_format_i18n( count( $kept ) ) ); ?></span>
					</button>
					<button type="button" class="pk-chip" data-pk-status-filter="dismissed">
						<?php esc_html_e( 'Dismissed', 'promise-keeper' ); ?>
						<span><?php echo esc_html( number_format_i18n( count( $dismissed ) ) ); ?></span>
					</button>
					<button type="button" class="pk-chip" data-pk-status-filter="snoozed">
						<?php esc_html_e( 'Snoozed', 'promise-keeper' ); ?>
						<span><?php echo esc_html( number_format_i18n( count( $snoozed ) ) ); ?></span>
					</button>
				</div>
			</section>
			<section id="pk-ages" class="pk-card" aria-labelledby="pk-ages-title">
				<h2 id="pk-ages-title"><?php esc_html_e( 'How late are we?', 'promise-keeper' ); ?></h2>
				<div class="pk-filters" role="group" aria-label="<?php esc_attr_e( 'Filter by age', 'promise-keeper' ); ?>">
					<button type="button" class="pk-chip is-on" data-pk-age-filter="all"><?php esc_html_e( 'All', 'promise-keeper' ); ?></button>
					<?php foreach ( array( 'fresh', 'aging', 'ancient' ) as $bucket ) : ?>
						<button type="button" class="pk-chip" data-pk-age-filter="<?php echo esc_attr( $bucket ); ?>">
							<?php echo esc_html( age_bucket_label( $bucket ) ); ?>
							<span><?php echo esc_html( number_format_i18n( (int) $counts[ $bucket ] ) ); ?></span>
						</button>
					<?php endforeach; ?>
				</div>
				<div class="pk-filters" role="group" aria-label="<?php esc_attr_e( 'Filter by type', 'promise-keeper' ); ?>">
					<button type="button" class="pk-chip is-on" data-pk-type-filter="all"><?php esc_html_e( 'All types', 'promise-keeper' ); ?></button>
					<?php foreach ( array( 'post', 'page' ) as $kind ) : ?>
						<button type="button" class="pk-chip" data-pk-type-filter="<?php echo esc_attr( $kind ); ?>">
							<?php echo esc_html( type_label( $kind ) ); ?>
							<span><?php echo esc_html( number_format_i18n( (int) $types[ $kind ] ) ); ?></span>
						</button>
					<?php endforeach; ?>
				</div>
				<div id="pk-years" class="pk-filters" role="group" aria-label="<?php esc_attr_e( 'Filter by year', 'promise-keeper' ); ?>">
					<button type="button" class="pk-chip is-on" data-pk-year-filter="all"><?php esc_html_e( 'Any year', 'promise-keeper' ); ?></button>
					<?php foreach ( $years as $year => $n ) : ?>
						<button type="button" class="pk-chip" data-pk-year-filter="<?php echo esc_attr( (string) (int) $year ); ?>">
							<?php echo esc_html( (string) (int) $year ); ?>
							<span><?php echo esc_html( number_format_i18n( (int) $n ) ); ?></span>
						</button>
					<?php endforeach; ?>
				</div>
				<div id="pk-months" class="pk-filters" role="group" aria-label="<?php esc_attr_e( 'Filter by month', 'promise-keeper' ); ?>">
					<button type="button" class="pk-chip is-on" data-pk-month-filter="all"><?php esc_html_e( 'Any month', 'promise-keeper' ); ?></button>
					<?php foreach ( $months as $month => $n ) : ?>
						<button type="button" class="pk-chip" data-pk-month-filter="<?php echo esc_attr( (string) $month ); ?>">
							<?php echo esc_html( (string) $month ); ?>
							<span><?php echo esc_html( number_format_i18n( (int) $n ) ); ?></span>
						</button>
					<?php endforeach; ?>
				</div>
				<?php if ( $authors ) : ?>
					<label class="pk-author-filter" for="pk-author">
						<span><?php esc_html_e( 'Author', 'promise-keeper' ); ?></span>
						<select id="pk-author">
							<option value="all"><?php esc_html_e( 'Anyone', 'promise-keeper' ); ?></option>
							<?php foreach ( $authors as $author_id => $author_name ) : ?>
								<option value="<?php echo esc_attr( (string) $author_id ); ?>"><?php echo esc_html( $author_name ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
				<?php endif; ?>
			</section>
			<section id="pk-list" class="pk-card" aria-labelledby="pk-list-title">
				<h2 id="pk-list-title"><?php esc_html_e( 'Outstanding promises', 'promise-keeper' ); ?></h2>
				<?php if ( ! $rows ) : ?>
					<p id="pk-empty" class="pk-empty"><?php esc_html_e( 'Nothing on the list. Run a scan, or enjoy the silence.', 'promise-keeper' ); ?></p>
				<?php else : ?>
					<ul class="pk-rows">
						<?php foreach ( $rows as $row ) : ?>
							<?php render_row( $row, 'open' ); ?>
						<?php endforeach; ?>
					</ul>
					<p id="pk-filter-empty" class="pk-empty" hidden><?php esc_html_e( 'No promises match that filter.', 'promise-keeper' ); ?></p>
				<?php endif; ?>
			</section>
			<section id="pk-archive" class="pk-card" hidden aria-labelledby="pk-archive-title">
				<h2 id="pk-archive-title"><?php esc_html_e( 'The archive', 'promise-keeper' ); ?></h2>
				<?php if ( ! $kept && ! $dismissed && ! $snoozed ) : ?>
					<p id="pk-archive-empty" class="pk-empty"><?php esc_html_e( 'Nothing kept, dismissed, or snoozed yet.', 'promise-keeper' ); ?></p>
				<?php else : ?>
					<ul class="pk-rows">
						<?php foreach ( $kept as $row ) : ?>
							<?php render_row( $row, 'archive' ); ?>
						<?php endforeach; ?>
						<?php foreach ( $dismissed as $row ) : ?>
							<?php render_row( $row, 'archive' ); ?>
						<?php endforeach; ?>
						<?php foreach ( $snoozed as $row ) : ?>
							<?php render_row( $row, 'archive' ); ?>
						<?php endforeach; ?>
					</ul>
					<p id="pk-archive-empty" class="pk-empty" hidden><?php esc_html_e( 'No promises match that filter.', 'promise-keeper' ); ?></p>
				<?php endif; ?>
			</section>
			<section id="pk-freq" class="pk-card" aria-labelledby="pk-freq-title">
				<h2 id="pk-freq-title"><?php esc_html_e( 'Favourite excuses', 'promise-keeper' ); ?></h2>
				<p class="pk-lede"><?php esc_html_e( 'Tap a phrase to keep only those promises.', 'promise-keeper' ); ?></p>
				<div class="pk-filters pk-freq" role="group" aria-label="<?php esc_attr_e( 'Filter by phrase', 'promise-keeper' ); ?>">
					<button type="button" class="pk-chip is-on" data-pk-phrase-filter="all">
						<?php esc_html_e( 'Any phrase', 'promise-keeper' ); ?>
					</button>
					<?php foreach ( $freq as $phrase => $n ) : ?>
						<button type="button" class="pk-chip" data-pk-phrase-filter="<?php echo esc_attr( $phrase ); ?>">
							<span class="pk-freq-phrase"><?php echo esc_html( $phrase ); ?></span>
							<span><?php echo esc_html( number_format_i18n( (int) $n ) ); ?></span>
						</button>
					<?php endforeach; ?>
				</div>
			</section>
		</div>
	</div>
	<?php
}

/**
 * Human label for a finding status.
 *
 * @param string $status open, kept, dismissed, snoozed.
 */
function status_label( string $status ): string {
	switch ( $status ) {
		case 'kept':
			return __( 'Kept', 'promise-keeper' );
		case 'dismissed':
			return __( 'Dismissed', 'promise-keeper' );
		case 'snoozed':
			return __( 'Snoozed', 'promise-keeper' );
		default:
			return __( 'Open', 'promise-keeper' );
	}
}

/**
 * @param array<string, mixed> $row  Index row.
 * @param string               $mode open or archive.
 */
function render_row( array $row, string $mode = 'open' ): void {
	$post_id     = (int) $row['post_id'];
	$hash        = (string) $row['hash'];
	$author      = row_author( $row );
	$bucket      = age_bucket( (int) $row['when'] );
	$status      = isset( $row['status'] ) ? sanitize_key( (string) $row['status'] ) : 'open';
	$phrase      = isset( $row['phrase'] ) ? (string) $row['phrase'] : '';
	$kind        = row_type( $row );
	$month       = row_month( $row );
	$follow      = isset( $row['follow'] ) ? absint( $row['follow'] ) : 0;
	$follow_post = ( $follow > 0 ) ? get_post( $follow ) : null;
	if ( $follow_post instanceof \WP_Post && 'trash' === $follow_post->post_status ) {
		$follow_post = null;
		$follow      = 0;
	}
	if ( ! in_array( $status, array( 'open', 'kept', 'dismissed', 'snoozed' ), true ) ) {
		$status = 'open';
	}
	?>
	<li class="pk-row<?php echo 'open' === $mode ? ' pk-row-open' : ''; ?>" data-pk-hash="<?php echo esc_attr( $hash ); ?>" data-pk-post="<?php echo esc_attr( (string) $post_id ); ?>" data-pk-age="<?php echo esc_attr( $bucket ); ?>" data-pk-author="<?php echo esc_attr( (string) $author['id'] ); ?>" data-pk-who="<?php echo esc_attr( (string) row_who( $row ) ); ?>" data-pk-status="<?php echo esc_attr( $status ); ?>" data-pk-phrase="<?php echo esc_attr( $phrase ); ?>" data-pk-type="<?php echo esc_attr( $kind ); ?>" data-pk-year="<?php echo esc_attr( (string) row_year( $row ) ); ?>" data-pk-month="<?php echo esc_attr( $month ); ?>" data-pk-acted="<?php echo esc_attr( row_acted_day( $row ) ); ?>" data-pk-wake-on="<?php echo esc_attr( row_wake_day( $row ) ); ?>" data-pk-plan="<?php echo esc_attr( row_plan_day( $row ) ); ?>" data-pk-topics="<?php echo esc_attr( post_topic_attr( $post_id ) ); ?>" data-pk-follow="<?php echo esc_attr( (string) $follow ); ?>" data-pk-lag="<?php echo esc_attr( row_lag_bucket( $row ) ); ?>">
		<?php if ( 'open' === $mode ) : ?>
			<label class="pk-pick">
				<input type="checkbox" data-pk-pick value="1">
				<span class="screen-reader-text"><?php esc_html_e( 'Select this promise', 'promise-keeper' ); ?></span>
			</label>
		<?php endif; ?>
		<div class="pk-row-main">
			<a class="pk-title" href="<?php echo esc_url( (string) $row['edit'] ); ?>"><?php echo esc_html( (string) $row['title'] ); ?></a>
			<p class="pk-age"><?php echo esc_html( age_line( (int) $row['when'] ) ); ?></p>
			<?php if ( $author['name'] ) : ?>
				<p class="pk-author"><?php echo esc_html( $author['name'] ); ?></p>
			<?php endif; ?>
			<p class="pk-who-note" data-pk-who-note><?php echo esc_html( assign_note( row_who( $row ) ) ); ?></p>
			<?php if ( 'open' !== $status ) : ?>
				<p class="pk-status-label"><?php echo esc_html( status_label( $status ) ); ?></p>
			<?php endif; ?>
			<?php if ( 'snoozed' === $status && ! empty( $row['snooze'] ) ) : ?>
				<p class="pk-snooze-until" data-pk-snooze-until="<?php echo esc_attr( (string) (int) $row['snooze'] ); ?>">
					<?php
					echo esc_html(
						sprintf(
							/* translators: %s: wake date */
							__( 'Wakes %s', 'promise-keeper' ),
							wp_date( get_option( 'date_format' ), (int) $row['snooze'] )
						)
					);
					?>
				</p>
			<?php endif; ?>
			<?php if ( $follow_post instanceof \WP_Post ) : ?>
				<p class="pk-follow-note" data-pk-follow-note>
					<?php
					$plan_day = follow_plan_day( (int) $follow_post->ID );
					if ( 'publish' === $follow_post->post_status ) {
						esc_html_e( 'Follow-up published.', 'promise-keeper' );
					} elseif ( '' !== $plan_day ) {
						echo esc_html(
							sprintf(
								/* translators: %s: Y-m-d */
								__( 'Follow-up scheduled for %s.', 'promise-keeper' ),
								$plan_day
							)
						);
					} else {
						esc_html_e( 'Follow-up draft waiting.', 'promise-keeper' );
					}
					?>
				</p>
			<?php else : ?>
				<p class="pk-follow-note" data-pk-follow-note hidden></p>
			<?php endif; ?>
			<p class="pk-sentence"><?php echo highlight( (string) $row['sentence'], (string) $row['phrase'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- highlight() escapes then wraps <mark>. ?></p>
		</div>
		<div class="pk-actions">
			<?php if ( 'open' === $mode ) : ?>
				<button type="button" class="pk-btn" data-pk-do="kept"><?php esc_html_e( 'Mark kept', 'promise-keeper' ); ?></button>
				<label class="pk-snooze">
					<span class="screen-reader-text"><?php esc_html_e( 'Snooze for', 'promise-keeper' ); ?></span>
					<select data-pk-snooze-days>
						<option value="1"><?php esc_html_e( '1 day', 'promise-keeper' ); ?></option>
						<option value="7" selected="selected"><?php esc_html_e( '1 week', 'promise-keeper' ); ?></option>
						<option value="30"><?php esc_html_e( '1 month', 'promise-keeper' ); ?></option>
					</select>
				</label>
				<label class="pk-until">
					<span class="screen-reader-text"><?php esc_html_e( 'Snooze until a day', 'promise-keeper' ); ?></span>
					<input type="date" data-pk-until min="<?php echo esc_attr( snooze_min_day() ); ?>" max="<?php echo esc_attr( snooze_max_day() ); ?>">
				</label>
				<button type="button" class="pk-btn" data-pk-do="snooze"><?php esc_html_e( 'Snooze', 'promise-keeper' ); ?></button>
				<button type="button" class="pk-btn" data-pk-do="dismiss"><?php esc_html_e( 'Dismiss', 'promise-keeper' ); ?></button>
				<label class="pk-until">
					<span class="screen-reader-text"><?php esc_html_e( 'Schedule follow-up on', 'promise-keeper' ); ?></span>
					<input type="date" data-pk-plan-on min="<?php echo esc_attr( plan_min_day() ); ?>" max="<?php echo esc_attr( plan_max_day() ); ?>" value="<?php echo esc_attr( $follow_post instanceof \WP_Post ? follow_plan_day( (int) $follow_post->ID ) : '' ); ?>">
				</label>
				<button type="button" class="pk-btn" data-pk-plan-go><?php esc_html_e( 'Schedule follow-up', 'promise-keeper' ); ?></button>
				<?php if ( $follow_post instanceof \WP_Post ) : ?>
					<a class="pk-btn pk-btn-accent" data-pk-follow-link href="<?php echo esc_url( (string) get_edit_post_link( $follow_post->ID, 'raw' ) ); ?>"><?php esc_html_e( 'Edit follow-up', 'promise-keeper' ); ?></a>
				<?php else : ?>
					<button type="button" class="pk-btn pk-btn-accent" data-pk-follow-up><?php esc_html_e( 'Write follow-up', 'promise-keeper' ); ?></button>
				<?php endif; ?>
			<?php elseif ( 'archive' === $mode ) : ?>
				<button type="button" class="pk-btn" data-pk-do="reopen"><?php esc_html_e( 'Reopen', 'promise-keeper' ); ?></button>
			<?php endif; ?>
			<label class="pk-who">
				<span class="screen-reader-text"><?php esc_html_e( 'Assign to', 'promise-keeper' ); ?></span>
				<select data-pk-who-select>
					<option value="0" <?php selected( row_who( $row ), 0 ); ?>><?php esc_html_e( 'Unassigned', 'promise-keeper' ); ?></option>
					<?php foreach ( editors_for_assign() as $editor ) : ?>
						<option value="<?php echo esc_attr( (string) $editor['id'] ); ?>" <?php selected( row_who( $row ), (int) $editor['id'] ); ?>><?php echo esc_html( $editor['name'] ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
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

/**
 * @param array<string, string> $columns List table columns.
 * @return array<string, string>
 */
function posts_columns( array $columns ): array {
	$columns['promise_keeper'] = __( 'Promises', 'promise-keeper' );
	return $columns;
}

/**
 * Open promise count on Posts and Pages.
 *
 * @param string $column  Column key.
 * @param int    $post_id Row.
 */
function posts_column( string $column, int $post_id ): void {
	if ( 'promise_keeper' !== $column ) {
		return;
	}
	if ( ! can_view() ) {
		return;
	}
	$n = open_count_for_post( $post_id );
	if ( $n <= 0 ) {
		echo '<span class="pk-col-empty">—</span>';
		return;
	}
	echo '<span class="pk-col" data-pk-col="' . esc_attr( (string) $post_id ) . '">';
	echo esc_html(
		sprintf(
			/* translators: %s: number of open promises */
			_n( '%s open', '%s open', $n, 'promise-keeper' ),
			number_format_i18n( $n )
		)
	);
	echo '</span>';
}

/**
 * Ancient-promise count in the admin bar.
 *
 * @param \WP_Admin_Bar $bar Toolbar.
 */
/**
 * Dashboard and Posts/Pages nag of the oldest open promises you can edit.
 */
function render_reminder_notice(): void {
	if ( ! can_view() || ! reminders_due() ) {
		return;
	}
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || ! in_array( $screen->id, array( 'dashboard', 'edit-post', 'edit-page' ), true ) ) {
		return;
	}
	$rows = reminder_rows( 3 );
	if ( ! $rows ) {
		return;
	}
	echo '<div id="pk-remind" class="notice notice-warning pk-remind" data-pk-remind="1">';
	echo '<p><strong>' . esc_html__( 'Editorial reminder', 'promise-keeper' ) . '</strong></p>';
	echo '<p>' . esc_html__( 'These promises are still open on posts you can edit.', 'promise-keeper' ) . '</p>';
	render_reminder_items( $rows );
	echo '<p class="pk-remind-actions">';
	echo '<a class="button" href="' . esc_url( admin_url( 'admin.php?page=promise-keeper' ) ) . '">' . esc_html__( 'Open the report', 'promise-keeper' ) . '</a> ';
	echo '<button type="button" class="button" id="pk-remind-dismiss">' . esc_html__( 'Remind me tomorrow', 'promise-keeper' ) . '</button>';
	echo '</p></div>';
}

/**
 * Site-wide overdue days and a clickable age pyramid.
 *
 * @param array<string, mixed> $tally Debt numbers. Empty means compute.
 */
function render_debt_card( array $tally = array() ): void {
	if ( array() === $tally ) {
		$tally = debt_tally();
	}
	echo '<section id="pk-debt" class="pk-hero" data-pk-debt-open="' . esc_attr( (string) $tally['open'] ) . '" data-pk-debt-days="' . esc_attr( (string) $tally['days'] ) . '" data-pk-debt-index="' . esc_attr( (string) $tally['index'] ) . '" aria-labelledby="pk-debt-title">';
	echo '<div class="pk-hero-main">';
	echo '<h2 id="pk-debt-title">' . esc_html__( 'The debt clock', 'promise-keeper' ) . '</h2>';
	echo '<p class="pk-debt-days" id="pk-debt-days">' . esc_html( number_format_i18n( $tally['days'] ) ) . '</p>';
	echo '<p class="pk-sub" id="pk-debt-story">' . esc_html( debt_story( $tally ) ) . '</p>';
	echo debt_bars( $tally['pyramid'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- debt_bars() escapes every text node.
	echo '</div>';
	echo '<div class="pk-hero-side">';
	echo '<p class="pk-label">' . esc_html__( 'Kept ratio', 'promise-keeper' ) . '</p>';
	echo '<p class="pk-debt-index" id="pk-debt-index">' . esc_html( (string) $tally['index'] ) . '</p>';
	echo '<p class="pk-sub">' . esc_html( debt_label( (int) $tally['index'] ) ) . '</p>';
	echo '</div></section>';
}

/**
 * Shareable postcard of the same totals. Never quotes a sentence.
 *
 * @param array<string, mixed> $tally Debt numbers. Empty means compute.
 */
function render_share_card( array $tally = array() ): void {
	if ( array() === $tally ) {
		$tally = debt_tally();
	}
	echo '<section id="pk-share" class="pk-card" aria-labelledby="pk-share-title">';
	echo '<h2 id="pk-share-title">' . esc_html__( 'Share the shame', 'promise-keeper' ) . '</h2>';
	echo '<p class="pk-sub">' . esc_html__( 'A postcard of the pile. Totals only — never the sentence.', 'promise-keeper' ) . '</p>';
	echo share_card_svg( share_payload( $tally ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- share_card_svg() escapes every text node.
	echo '<div class="pk-share-actions">';
	echo '<button type="button" class="pk-btn" id="pk-share-svg-dl">' . esc_html__( 'Download SVG', 'promise-keeper' ) . '</button> ';
	echo '<button type="button" class="pk-btn" id="pk-share-png">' . esc_html__( 'Download PNG', 'promise-keeper' ) . '</button>';
	echo '</div></section>';
}

/**
 * Public hall of kept titles. Never quotes a sentence.
 */
function render_hall_card(): void {
	$payload = hall_payload();
	$items   = $payload['items'];
	echo '<section id="pk-hall" class="pk-card pk-hall-card" aria-labelledby="pk-hall-title">';
	echo '<p class="pk-kicker">' . esc_html__( 'Public hall', 'promise-keeper' ) . '</p>';
	echo '<h2 id="pk-hall-title">' . esc_html__( 'Promises we kept', 'promise-keeper' ) . '</h2>';
	echo '<p class="pk-sub">' . esc_html__( 'A public page of kept titles. Visitors never see the original sentence.', 'promise-keeper' ) . '</p>';
	echo '<p class="pk-out" id="pk-hall-story">' . esc_html( $payload['story'] ) . '</p>';
	echo '<p><a class="pk-btn" id="pk-hall-link" href="' . esc_url( hall_plain_url() ) . '">' . esc_html__( 'Open the public hall', 'promise-keeper' ) . '</a> ';
	echo '<button type="button" class="pk-btn" id="pk-hall-copy">' . esc_html__( 'Copy public link', 'promise-keeper' ) . '</button></p>';
	echo '<p id="pk-hall-note" class="pk-status" role="status"></p>';
	if ( ! $items ) {
		echo '<p class="pk-empty">' . esc_html__( 'Nothing kept in public yet. Keep one, then this hall lights up.', 'promise-keeper' ) . '</p>';
	} else {
		echo '<ul id="pk-hall-preview" class="pk-score">';
		foreach ( $items as $item ) {
			echo '<li data-pk-hall-id="' . esc_attr( (string) $item['id'] ) . '"><a href="' . esc_url( $item['url'] ) . '">' . esc_html( $item['title'] ) . '</a></li>';
		}
		echo '</ul>';
	}
	echo '</section>';
}

/**
 * Private huddle and morning edition on one desk. Titles only.
 */
function render_newsroom_card(): void {
	echo '<section id="pk-newsroom" class="pk-newsroom" aria-labelledby="pk-newsroom-title">';
	echo '<header class="pk-newsroom-head">';
	echo '<p class="pk-kicker">' . esc_html__( 'Private desk', 'promise-keeper' ) . '</p>';
	echo '<h2 id="pk-newsroom-title">' . esc_html__( 'Newsroom', 'promise-keeper' ) . '</h2>';
	echo '<p class="pk-sub">' . esc_html__( 'Huddle the open titles, then go to press. Both pages stay private. Titles only — never the sentence.', 'promise-keeper' ) . '</p>';
	echo '</header>';
	echo '<div class="pk-newsroom-grid">';
	render_brief_card();
	render_press_card();
	echo '</div></section>';
}

/**
 * Private morning newspaper of titles. Never the sentence.
 */
function render_press_card(): void {
	$report = press_payload();
	if ( is_wp_error( $report ) ) {
		$report = array(
			'pool'     => array(),
			'lead'     => null,
			'columns'  => array(),
			'kept'     => array(),
			'story'    => '',
			'copy'     => '',
			'url'      => press_plain_url(),
			'undo'     => false,
			'date'     => (string) wp_date( get_option( 'date_format' ) ),
			'masthead' => get_bloginfo( 'name' ),
		);
	}
	$lead = isset( $report['lead'] ) && is_array( $report['lead'] ) ? $report['lead'] : null;
	echo '<section id="pk-press" class="pk-card pk-press" aria-labelledby="pk-press-title">';
	echo '<p class="pk-kicker">' . esc_html__( 'Edition', 'promise-keeper' ) . '</p>';
	echo '<h2 id="pk-press-title">' . esc_html__( 'Morning edition', 'promise-keeper' ) . '</h2>';
	echo '<p class="pk-sub">' . esc_html__( 'Pick the front-page title. The paper fills columns of still-open work and a late-city strip of kept titles. Preview, go to press, undo. Private — titles only, never the sentence.', 'promise-keeper' ) . '</p>';
	echo '<p class="pk-sub" id="pk-press-story">' . esc_html( (string) $report['story'] ) . '</p>';
	echo '<div class="pk-toolbar">';
	echo '<button type="button" class="pk-btn" id="pk-press-scan">' . esc_html__( 'Scan again', 'promise-keeper' ) . '</button> ';
	echo '<button type="button" class="pk-btn" id="pk-press-preview" disabled>' . esc_html__( 'Preview edition', 'promise-keeper' ) . '</button> ';
	echo '<button type="button" class="pk-btn pk-btn-accent" id="pk-press-go" disabled>' . esc_html__( 'Go to press', 'promise-keeper' ) . '</button> ';
	echo '<button type="button" class="pk-btn" id="pk-press-undo" disabled>' . esc_html__( 'Undo', 'promise-keeper' ) . '</button> ';
	echo '<button type="button" class="pk-btn" id="pk-press-copy-btn">' . esc_html__( 'Copy edition', 'promise-keeper' ) . '</button> ';
	echo '<a class="pk-btn" id="pk-press-link" href="' . esc_url( (string) $report['url'] ) . '">' . esc_html__( 'Open edition', 'promise-keeper' ) . '</a>';
	echo '</div>';
	echo '<p class="pk-cal-note" id="pk-press-note" role="status"></p>';
	echo '<pre id="pk-press-copy" class="pk-out" hidden></pre>';
	echo '<div class="pk-press-sheet" id="pk-press-sheet">';
	echo '<p class="pk-press-brand" id="pk-press-brand">' . esc_html( (string) $report['masthead'] ) . '</p>';
	echo '<p class="pk-press-date" id="pk-press-date">' . esc_html( (string) $report['date'] ) . '</p>';
	echo '<div id="pk-press-lead-slot" class="pk-press-lead-slot">';
	if ( is_array( $lead ) ) {
		echo '<button type="button" class="pk-press-lead is-on" data-pk-press-post="' . esc_attr( (string) $lead['id'] ) . '" data-pk-press-hash="' . esc_attr( (string) $lead['hash'] ) . '">';
		echo '<em>' . esc_html__( 'Lead', 'promise-keeper' ) . '</em>';
		echo '<strong>' . esc_html( (string) $lead['title'] ) . '</strong>';
		echo '<span>' . esc_html( (string) $lead['who'] . ' · ' . (string) $lead['age'] ) . '</span>';
		echo '</button>';
	} else {
		echo '<p class="pk-empty">' . esc_html__( 'No front page yet. Pick a title below.', 'promise-keeper' ) . '</p>';
	}
	echo '</div>';
	echo '<div id="pk-press-cols-slot" class="pk-press-cols-slot">';
	foreach ( $report['columns'] as $item ) {
		echo '<p class="pk-press-col-card" data-pk-press-col="' . esc_attr( (string) $item['id'] ) . '"><strong>' . esc_html( (string) $item['title'] ) . '</strong><span>' . esc_html( (string) $item['age'] ) . '</span></p>';
	}
	echo '</div>';
	echo '<div id="pk-press-late-slot" class="pk-press-late-slot">';
	foreach ( $report['kept'] as $item ) {
		echo '<span data-pk-press-kept="' . esc_attr( (string) $item['id'] ) . '">' . esc_html( (string) $item['title'] ) . '</span>';
	}
	echo '</div></div>';
	echo '<p class="pk-kicker">' . esc_html__( 'Front-page candidates', 'promise-keeper' ) . '</p>';
	echo '<div id="pk-press-pool" class="pk-press-pool">';
	foreach ( $report['pool'] as $item ) {
		$on = ( is_array( $lead ) && (int) $item['id'] === (int) $lead['id'] ) ? ' is-on' : '';
		echo '<button type="button" class="pk-press-ticket' . esc_attr( $on ) . '" data-pk-press-post="' . esc_attr( (string) $item['id'] ) . '" data-pk-press-hash="' . esc_attr( (string) $item['hash'] ) . '">';
		echo '<strong>' . esc_html( (string) $item['title'] ) . '</strong>';
		echo '<span>' . esc_html( (string) $item['who'] ) . '</span>';
		echo '<span>' . esc_html( (string) $item['age'] ) . '</span>';
		echo '</button>';
	}
	echo '</div></section>';
}

/**
 * Write what shipped, preview the stamp, keep in public, undo.
 */
function render_fulfil_card(): void {
	$open = open_promises( FULFIL_LIST );
	$done = fulfil_undo_rows();
	echo '<section id="pk-fulfil" class="pk-card" aria-labelledby="pk-fulfil-title">';
	echo '<h2 id="pk-fulfil-title">' . esc_html__( 'Keep it in public', 'promise-keeper' ) . '</h2>';
	echo '<p class="pk-sub">' . esc_html__( 'Write what you actually shipped. Preview the stamp, then keep the promise on the post. Undo takes the stamp off and reopens. Never quotes the original sentence.', 'promise-keeper' ) . '</p>';
	if ( $open ) {
		echo '<ul id="pk-fulfil-list" class="pk-score">';
		foreach ( $open as $row ) {
			echo '<li><button type="button" class="pk-score-btn" data-pk-fulfil-post="' . esc_attr( (string) (int) $row['post_id'] ) . '" data-pk-fulfil-hash="' . esc_attr( (string) $row['hash'] ) . '">' . esc_html( (string) $row['title'] ) . '</button></li>';
		}
		echo '</ul>';
	} else {
		echo '<p class="pk-empty">' . esc_html__( 'Nothing open to keep in public.', 'promise-keeper' ) . '</p>';
	}
	echo '<label class="pk-search" for="pk-fulfil-text"><span>' . esc_html__( 'What shipped', 'promise-keeper' ) . '</span>';
	echo '<textarea id="pk-fulfil-text" rows="3" maxlength="' . esc_attr( (string) FULFIL_MAX ) . '" placeholder="' . esc_attr__( 'The handbook shipped on Friday.', 'promise-keeper' ) . '"></textarea></label>';
	echo '<div class="pk-toolbar">';
	echo '<button type="button" class="pk-btn" id="pk-fulfil-preview" disabled>' . esc_html__( 'Preview stamp', 'promise-keeper' ) . '</button> ';
	echo '<button type="button" class="pk-btn pk-btn-accent" id="pk-fulfil-go" disabled>' . esc_html__( 'Keep in public', 'promise-keeper' ) . '</button>';
	echo '</div>';
	echo '<p id="pk-fulfil-kicker" class="pk-kicker" hidden></p>';
	echo '<p id="pk-fulfil-copy" class="pk-out" hidden></p>';
	echo '<p id="pk-fulfil-note" class="pk-status" role="status"></p>';
	echo '<ul id="pk-fulfil-done" class="pk-score">';
	foreach ( $done as $row ) {
		echo '<li><button type="button" class="pk-score-btn" data-pk-fulfil-undo data-pk-fulfil-post="' . esc_attr( (string) (int) $row['post_id'] ) . '" data-pk-fulfil-hash="' . esc_attr( (string) $row['hash'] ) . '">';
		echo esc_html(
			sprintf(
				/* translators: %s: post title */
				__( 'Undo public keep of %s', 'promise-keeper' ),
				(string) $row['title']
			)
		);
		echo '</button></li>';
	}
	echo '</ul></section>';
}

/**
 * Point an open promise at a published answer. Preview, keep, undo.
 */
function render_point_card(): void {
	$open  = point_open_rows();
	$posts = point_posts();
	$done  = point_undo_rows();
	echo '<section id="pk-point" class="pk-card" aria-labelledby="pk-point-title">';
	echo '<h2 id="pk-point-title">' . esc_html__( 'Point to the answer', 'promise-keeper' ) . '</h2>';
	echo '<p class="pk-sub">' . esc_html__( 'The sequel already lives in another post. Preview the pointer, keep the promise, undo to reopen. Titles only — never the original sentence.', 'promise-keeper' ) . '</p>';
	if ( $open ) {
		echo '<ul id="pk-point-open" class="pk-score">';
		foreach ( $open as $row ) {
			echo '<li><button type="button" class="pk-score-btn" data-pk-point-post="' . esc_attr( (string) (int) $row['post_id'] ) . '" data-pk-point-hash="' . esc_attr( (string) $row['hash'] ) . '">' . esc_html( (string) $row['title'] ) . '</button></li>';
		}
		echo '</ul>';
	} else {
		echo '<p class="pk-empty">' . esc_html__( 'Nothing open to point at an answer.', 'promise-keeper' ) . '</p>';
	}
	if ( $posts ) {
		echo '<ul id="pk-point-posts" class="pk-score">';
		foreach ( $posts as $row ) {
			echo '<li><button type="button" class="pk-score-btn" data-pk-point-answer="' . esc_attr( (string) (int) $row['id'] ) . '">' . esc_html( (string) $row['title'] ) . '</button></li>';
		}
		echo '</ul>';
	} else {
		echo '<p class="pk-empty">' . esc_html__( 'No published post you can edit.', 'promise-keeper' ) . '</p>';
	}
	echo '<div class="pk-toolbar">';
	echo '<button type="button" class="pk-btn" id="pk-point-preview" disabled>' . esc_html__( 'Preview pointer', 'promise-keeper' ) . '</button> ';
	echo '<button type="button" class="pk-btn pk-btn-accent" id="pk-point-go" disabled>' . esc_html__( 'Keep by pointing', 'promise-keeper' ) . '</button>';
	echo '</div>';
	echo '<p id="pk-point-kicker" class="pk-kicker" hidden></p>';
	echo '<p id="pk-point-copy" class="pk-out" hidden></p>';
	echo '<p id="pk-point-note" class="pk-status" role="status"></p>';
	echo '<ul id="pk-point-done" class="pk-score">';
	foreach ( $done as $row ) {
		echo '<li><button type="button" class="pk-score-btn" data-pk-point-undo data-pk-point-post="' . esc_attr( (string) (int) $row['post_id'] ) . '" data-pk-point-hash="' . esc_attr( (string) $row['hash'] ) . '">';
		echo esc_html(
			sprintf(
				/* translators: %s: post title */
				__( 'Undo pointer on %s', 'promise-keeper' ),
				(string) $row['title']
			)
		);
		echo '</button></li>';
	}
	echo '</ul></section>';
}

/**
 * Replace the promise sentence, preview as text, keep, undo.
 */
function render_retire_card(): void {
	$open = open_promises( RETIRE_LIST );
	$done = retire_undo_rows();
	echo '<section id="pk-retire" class="pk-card" aria-labelledby="pk-retire-title">';
	echo '<h2 id="pk-retire-title">' . esc_html__( 'Retire the sentence', 'promise-keeper' ) . '</h2>';
	echo '<p class="pk-sub">' . esc_html__( 'Write the wording that should live in the post. Preview it as text, replace the promise, undo to restore. Never quotes the original sentence.', 'promise-keeper' ) . '</p>';
	if ( $open ) {
		echo '<ul id="pk-retire-list" class="pk-score">';
		foreach ( $open as $row ) {
			echo '<li><button type="button" class="pk-score-btn" data-pk-retire-post="' . esc_attr( (string) (int) $row['post_id'] ) . '" data-pk-retire-hash="' . esc_attr( (string) $row['hash'] ) . '">' . esc_html( (string) $row['title'] ) . '</button></li>';
		}
		echo '</ul>';
	} else {
		echo '<p class="pk-empty">' . esc_html__( 'Nothing open to retire.', 'promise-keeper' ) . '</p>';
	}
	echo '<label class="pk-search" for="pk-retire-text"><span>' . esc_html__( 'Kept wording', 'promise-keeper' ) . '</span>';
	echo '<textarea id="pk-retire-text" rows="3" maxlength="' . esc_attr( (string) FULFIL_MAX ) . '" placeholder="' . esc_attr__( 'The handbook shipped on Friday.', 'promise-keeper' ) . '"></textarea></label>';
	echo '<div class="pk-toolbar">';
	echo '<button type="button" class="pk-btn" id="pk-retire-preview" disabled>' . esc_html__( 'Preview wording', 'promise-keeper' ) . '</button> ';
	echo '<button type="button" class="pk-btn pk-btn-accent" id="pk-retire-go" disabled>' . esc_html__( 'Retire sentence', 'promise-keeper' ) . '</button>';
	echo '</div>';
	echo '<p id="pk-retire-kicker" class="pk-kicker" hidden></p>';
	echo '<p id="pk-retire-copy" class="pk-out" hidden></p>';
	echo '<p id="pk-retire-note" class="pk-status" role="status"></p>';
	echo '<ul id="pk-retire-done" class="pk-score">';
	foreach ( $done as $row ) {
		echo '<li><button type="button" class="pk-score-btn" data-pk-retire-undo data-pk-retire-post="' . esc_attr( (string) (int) $row['post_id'] ) . '" data-pk-retire-hash="' . esc_attr( (string) $row['hash'] ) . '">';
		echo esc_html(
			sprintf(
				/* translators: %s: post title */
				__( 'Undo retirement of %s', 'promise-keeper' ),
				(string) $row['title']
			)
		);
		echo '</button></li>';
	}
	echo '</ul></section>';
}

/**
 * Replace the promise with a link to a published answer. Preview, keep, undo.
 */
function render_link_card(): void {
	$open  = point_open_rows();
	$posts = point_posts();
	$done  = link_undo_rows();
	echo '<section id="pk-link" class="pk-card" aria-labelledby="pk-link-title">';
	echo '<h2 id="pk-link-title">' . esc_html__( 'Link the answer', 'promise-keeper' ) . '</h2>';
	echo '<p class="pk-sub">' . esc_html__( 'Swap the leftover teaser for a link to the post that kept it. Preview titles only, replace the promise, undo to restore. Never quotes the original sentence.', 'promise-keeper' ) . '</p>';
	if ( $open ) {
		echo '<ul id="pk-link-open" class="pk-score">';
		foreach ( $open as $row ) {
			echo '<li><button type="button" class="pk-score-btn" data-pk-link-post="' . esc_attr( (string) (int) $row['post_id'] ) . '" data-pk-link-hash="' . esc_attr( (string) $row['hash'] ) . '">' . esc_html( (string) $row['title'] ) . '</button></li>';
		}
		echo '</ul>';
	} else {
		echo '<p class="pk-empty">' . esc_html__( 'Nothing open to turn into a link.', 'promise-keeper' ) . '</p>';
	}
	if ( $posts ) {
		echo '<ul id="pk-link-posts" class="pk-score">';
		foreach ( $posts as $row ) {
			echo '<li><button type="button" class="pk-score-btn" data-pk-link-answer="' . esc_attr( (string) (int) $row['id'] ) . '">' . esc_html( (string) $row['title'] ) . '</button></li>';
		}
		echo '</ul>';
	} else {
		echo '<p class="pk-empty">' . esc_html__( 'No published post you can edit.', 'promise-keeper' ) . '</p>';
	}
	echo '<div class="pk-toolbar">';
	echo '<button type="button" class="pk-btn" id="pk-link-preview" disabled>' . esc_html__( 'Preview link', 'promise-keeper' ) . '</button> ';
	echo '<button type="button" class="pk-btn pk-btn-accent" id="pk-link-go" disabled>' . esc_html__( 'Link the answer', 'promise-keeper' ) . '</button>';
	echo '</div>';
	echo '<p id="pk-link-kicker" class="pk-kicker" hidden></p>';
	echo '<p id="pk-link-copy" class="pk-out" hidden></p>';
	echo '<p id="pk-link-note" class="pk-status" role="status"></p>';
	echo '<ul id="pk-link-done" class="pk-score">';
	foreach ( $done as $row ) {
		echo '<li><button type="button" class="pk-score-btn" data-pk-link-undo data-pk-link-post="' . esc_attr( (string) (int) $row['post_id'] ) . '" data-pk-link-hash="' . esc_attr( (string) $row['hash'] ) . '">';
		echo esc_html(
			sprintf(
				/* translators: %s: post title */
				__( 'Undo answer link on %s', 'promise-keeper' ),
				(string) $row['title']
			)
		);
		echo '</button></li>';
	}
	echo '</ul></section>';
}

/**
 * Next thirty days of scheduled follow-ups. Click a square to filter open promises.
 */
function render_plan_card(): void {
	$days  = plan_days();
	$story = plan_story( $days );
	echo '<section id="pk-plan" class="pk-card" aria-labelledby="pk-plan-title">';
	echo '<h2 id="pk-plan-title">' . esc_html__( 'Follow-up calendar', 'promise-keeper' ) . '</h2>';
	echo '<p class="pk-sub" id="pk-plan-story">' . esc_html( $story ) . '</p>';
	echo plan_markup( $days ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- plan_markup() escapes every text node.
	echo '<p class="pk-cal-note" id="pk-plan-note" role="status"></p>';
	echo '</section>';
}

/**
 * Open, snoozed, and kept lanes. Click a title, then a lane. Titles only.
 */
function render_board_card(): void {
	$report = board_lanes();
	if ( is_wp_error( $report ) ) {
		$report = array(
			'lanes' => array(),
		);
	}
	echo '<section id="pk-board" class="pk-card pk-board" aria-labelledby="pk-board-title">';
	echo '<p class="pk-kicker">' . esc_html__( 'Kanban', 'promise-keeper' ) . '</p>';
	echo '<h2 id="pk-board-title">' . esc_html__( 'Move a promise', 'promise-keeper' ) . '</h2>';
	echo '<p class="pk-sub">' . esc_html__( 'Open, snoozed, and kept, as a board. Click a title, click a lane, preview, then move it. Undo puts it back. Titles only — never the sentence.', 'promise-keeper' ) . '</p>';
	echo '<div class="pk-toolbar">';
	echo '<button type="button" class="pk-btn" id="pk-board-scan">' . esc_html__( 'Scan again', 'promise-keeper' ) . '</button> ';
	echo '<button type="button" class="pk-btn" id="pk-board-preview" disabled>' . esc_html__( 'Preview move', 'promise-keeper' ) . '</button> ';
	echo '<button type="button" class="pk-btn pk-btn-accent" id="pk-board-go" disabled>' . esc_html__( 'Move', 'promise-keeper' ) . '</button> ';
	echo '<button type="button" class="pk-btn" id="pk-board-undo" disabled>' . esc_html__( 'Undo', 'promise-keeper' ) . '</button>';
	echo '</div>';
	echo '<p class="pk-cal-note" id="pk-board-note" role="status"></p>';
	echo '<p id="pk-board-copy" class="pk-out" hidden></p>';
	echo '<div id="pk-board-lanes" class="pk-board-lanes">';
	foreach ( $report['lanes'] as $lane ) {
		echo '<section class="pk-board-lane" data-pk-board-lane="' . esc_attr( (string) $lane['key'] ) . '">';
		echo '<h3>' . esc_html( (string) $lane['label'] ) . '</h3>';
		echo '<div class="pk-board-stack">';
		foreach ( $lane['items'] as $item ) {
			echo '<button type="button" class="pk-board-card" draggable="true" data-pk-board-card data-pk-board-post="' . esc_attr( (string) $item['id'] ) . '" data-pk-board-hash="' . esc_attr( (string) $item['hash'] ) . '" data-pk-board-from="' . esc_attr( (string) $item['lane'] ) . '">';
			echo '<strong>' . esc_html( (string) $item['title'] ) . '</strong>';
			echo '<span>' . esc_html( (string) $item['age'] ) . '</span>';
			echo '</button>';
		}
		echo '</div></section>';
	}
	echo '</div></section>';
}

/**
 * Next thirty days of snooze alarms. Click a square to filter the snoozed archive.
 */
function render_wake_card(): void {
	$days  = wake_days();
	$story = wake_story( $days );
	echo '<section id="pk-wake" class="pk-card" aria-labelledby="pk-wake-title">';
	echo '<h2 id="pk-wake-title">' . esc_html__( 'When the alarms ring', 'promise-keeper' ) . '</h2>';
	echo '<p class="pk-sub" id="pk-wake-story">' . esc_html( $story ) . '</p>';
	echo wake_markup( $days ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wake_markup() escapes every text node.
	echo '<p class="pk-cal-note" id="pk-wake-note" role="status"></p>';
	echo '</section>';
}

/**
 * Last thirty days of kept promises. Click a square to filter the kept archive.
 */
function render_kept_card(): void {
	$days  = kept_days();
	$story = kept_story( $days );
	echo '<section id="pk-kept" class="pk-card" aria-labelledby="pk-kept-title">';
	echo '<h2 id="pk-kept-title">' . esc_html__( 'When you actually kept them', 'promise-keeper' ) . '</h2>';
	echo '<p class="pk-sub" id="pk-kept-story">' . esc_html( $story ) . '</p>';
	echo kept_markup( $days ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- kept_markup() escapes every text node.
	echo '<p class="pk-cal-note" id="pk-kept-note" role="status"></p>';
	echo '</section>';
}

/**
 * How long kept promises sat open. Click a bar to filter. Never quotes a sentence.
 */
function render_lag_card(): void {
	$rows  = lag_board();
	$story = lag_story( $rows );
	echo '<section id="pk-lag" class="pk-card" aria-labelledby="pk-lag-title">';
	echo '<h2 id="pk-lag-title">' . esc_html__( 'How long until you kept it', 'promise-keeper' ) . '</h2>';
	echo '<p class="pk-sub" id="pk-lag-story">' . esc_html( $story ) . '</p>';
	if ( $rows ) {
		echo lag_markup( $rows ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- lag_markup() escapes every text node.
	}
	echo '<p class="pk-cal-note" id="pk-lag-note" role="status"></p>';
	echo '</section>';
}

/**
 * Private speaking order of open titles. Never the sentence.
 */
function render_brief_card(): void {
	$report = brief_payload();
	if ( is_wp_error( $report ) ) {
		$report = array(
			'pool'  => array(),
			'run'   => array(),
			'story' => '',
			'copy'  => '',
			'url'   => brief_plain_url(),
			'undo'  => false,
		);
	}
	$run_keys = array();
	foreach ( $report['run'] as $item ) {
		$run_keys[ (int) $item['id'] . ':' . (string) $item['hash'] ] = true;
	}
	echo '<section id="pk-brief" class="pk-card pk-brief" aria-labelledby="pk-brief-title">';
	echo '<p class="pk-kicker">' . esc_html__( 'Huddle', 'promise-keeper' ) . '</p>';
	echo '<h2 id="pk-brief-title">' . esc_html__( 'Today’s huddle', 'promise-keeper' ) . '</h2>';
	echo '<p class="pk-sub">' . esc_html__( 'Pick open titles, set the speaking order, preview the sheet, then save it. The huddle page is private. Titles only — never the sentence.', 'promise-keeper' ) . '</p>';
	echo '<p class="pk-sub" id="pk-brief-story">' . esc_html( (string) $report['story'] ) . '</p>';
	echo '<div class="pk-toolbar">';
	echo '<button type="button" class="pk-btn" id="pk-brief-scan">' . esc_html__( 'Scan again', 'promise-keeper' ) . '</button> ';
	echo '<button type="button" class="pk-btn" id="pk-brief-preview" disabled>' . esc_html__( 'Preview huddle', 'promise-keeper' ) . '</button> ';
	echo '<button type="button" class="pk-btn pk-btn-accent" id="pk-brief-go" disabled>' . esc_html__( 'Save huddle', 'promise-keeper' ) . '</button> ';
	echo '<button type="button" class="pk-btn" id="pk-brief-undo" disabled>' . esc_html__( 'Undo', 'promise-keeper' ) . '</button> ';
	echo '<button type="button" class="pk-btn" id="pk-brief-copy-btn">' . esc_html__( 'Copy huddle', 'promise-keeper' ) . '</button> ';
	echo '<a class="pk-btn" id="pk-brief-link" href="' . esc_url( (string) $report['url'] ) . '">' . esc_html__( 'Open huddle', 'promise-keeper' ) . '</a>';
	echo '</div>';
	echo '<p class="pk-cal-note" id="pk-brief-note" role="status"></p>';
	echo '<pre id="pk-brief-copy" class="pk-out" hidden></pre>';
	echo '<p class="pk-kicker">' . esc_html__( 'Speaking order', 'promise-keeper' ) . '</p>';
	echo '<div id="pk-brief-run" class="pk-brief-run">';
	$n = 1;
	foreach ( $report['run'] as $item ) {
		echo '<button type="button" class="pk-brief-ticket is-on" data-pk-brief-post="' . esc_attr( (string) $item['id'] ) . '" data-pk-brief-hash="' . esc_attr( (string) $item['hash'] ) . '">';
		echo '<em>' . esc_html( number_format_i18n( $n ) ) . '</em>';
		echo '<strong>' . esc_html( (string) $item['title'] ) . '</strong>';
		echo '<span>' . esc_html( (string) $item['who'] ) . '</span>';
		echo '</button>';
		++$n;
	}
	echo '</div>';
	echo '<p class="pk-kicker">' . esc_html__( 'Open titles', 'promise-keeper' ) . '</p>';
	echo '<div id="pk-brief-pool" class="pk-brief-pool">';
	foreach ( $report['pool'] as $item ) {
		$key = (int) $item['id'] . ':' . (string) $item['hash'];
		$on  = isset( $run_keys[ $key ] ) ? ' is-on' : '';
		echo '<button type="button" class="pk-brief-ticket' . esc_attr( $on ) . '" data-pk-brief-post="' . esc_attr( (string) $item['id'] ) . '" data-pk-brief-hash="' . esc_attr( (string) $item['hash'] ) . '">';
		echo '<strong>' . esc_html( (string) $item['title'] ) . '</strong>';
		echo '<span>' . esc_html( (string) $item['who'] ) . '</span>';
		echo '<span>' . esc_html( (string) $item['age'] ) . '</span>';
		echo '</button>';
	}
	echo '</div></section>';
}

/**
 * Who is supposed to keep an open promise. Click a bar to filter. Never quotes a sentence.
 */
function render_who_card(): void {
	$rows  = who_board();
	$story = who_story( $rows );
	echo '<section id="pk-who" class="pk-card" aria-labelledby="pk-who-title">';
	echo '<h2 id="pk-who-title">' . esc_html__( 'Who is on it', 'promise-keeper' ) . '</h2>';
	echo '<p class="pk-sub" id="pk-who-story">' . esc_html( $story ) . '</p>';
	if ( $rows ) {
		echo who_markup( $rows ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- who_markup() escapes every text node.
	}
	echo '<p class="pk-cal-note" id="pk-who-note" role="status"></p>';
	echo '</section>';
}

/**
 * How fast each byline kept a promise. Click a bar to filter. Never quotes a sentence.
 */
function render_speed_card(): void {
	$rows  = speed_board();
	$story = speed_story( $rows );
	echo '<section id="pk-speed" class="pk-card" aria-labelledby="pk-speed-title">';
	echo '<h2 id="pk-speed-title">' . esc_html__( 'Who kept it fastest', 'promise-keeper' ) . '</h2>';
	echo '<p class="pk-sub" id="pk-speed-story">' . esc_html( $story ) . '</p>';
	if ( $rows ) {
		echo speed_markup( $rows ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- speed_markup() escapes every text node.
	}
	echo '<p class="pk-cal-note" id="pk-speed-note" role="status"></p>';
	echo '</section>';
}

/**
 * Public categories on the open list. Click a bar to filter. Never quotes a sentence.
 */
function render_topics_card(): void {
	$rows  = topic_board();
	$story = topic_story( $rows );
	echo '<section id="pk-topics" class="pk-card" aria-labelledby="pk-topics-title">';
	echo '<h2 id="pk-topics-title">' . esc_html__( 'Which topics still owe', 'promise-keeper' ) . '</h2>';
	echo '<p class="pk-sub" id="pk-topics-story">' . esc_html( $story ) . '</p>';
	echo topic_markup( $rows ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- topic_markup() escapes every text node.
	echo '<p class="pk-cal-note" id="pk-topics-note" role="status"></p>';
	echo '</section>';
}

/**
 * Unpublished follow-up drafts. Click a row to filter. Never quotes a sentence.
 */
function render_waiting_card(): void {
	$rows  = waiting_drafts();
	$story = waiting_story( $rows );
	echo '<section id="pk-waiting" class="pk-card" aria-labelledby="pk-waiting-title">';
	echo '<h2 id="pk-waiting-title">' . esc_html__( 'Follow-ups still waiting', 'promise-keeper' ) . '</h2>';
	echo '<p class="pk-sub" id="pk-waiting-story">' . esc_html( $story ) . '</p>';
	if ( $rows ) {
		echo waiting_markup( $rows ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- waiting_markup() escapes every text node.
	}
	echo '<p class="pk-cal-note" id="pk-waiting-note" role="status"></p>';
	echo '</section>';
}

/**
 * Words versus overdue days. Click a dot to filter. Never quotes a sentence.
 */
function render_plot_card(): void {
	$rows  = plot_points();
	$story = plot_story( $rows );
	echo '<section id="pk-plot" class="pk-card" aria-labelledby="pk-plot-title">';
	echo '<h2 id="pk-plot-title">' . esc_html__( 'Words versus overdue days', 'promise-keeper' ) . '</h2>';
	echo '<p class="pk-sub" id="pk-plot-story">' . esc_html( $story ) . '</p>';
	if ( $rows ) {
		echo plot_svg( $rows ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- plot_svg() escapes every text node.
	}
	echo '<p class="pk-cal-note" id="pk-plot-note" role="status"></p>';
	echo '</section>';
}

/**
 * Seven-day kept strip and recent editorial actions.
 */
function render_week_card(): void {
	$days      = week_kept_days();
	$max       = timeline_max( $days );
	$actions   = week_actions();
	$birthdays = ancient_this_week();
	echo '<section id="pk-week" class="pk-card" aria-labelledby="pk-week-title">';
	echo '<h2 id="pk-week-title">' . esc_html__( 'This week', 'promise-keeper' ) . '</h2>';
	echo '<p class="pk-sub" id="pk-week-story">' . esc_html( week_story( $days ) ) . '</p>';
	echo '<div class="pk-week" role="group" aria-label="' . esc_attr__( 'Kept promises by day this week', 'promise-keeper' ) . '">';
	foreach ( $days as $day => $n ) {
		$stamp = strtotime( (string) $day . ' 12:00:00' );
		$label = $stamp ? (string) wp_date( 'D j', $stamp ) : (string) $day;
		$pct   = timeline_height( (int) $n, $max );
		echo '<button type="button" class="pk-time" data-pk-week-day="' . esc_attr( (string) $day ) . '">';
		echo '<span class="pk-time-bar" style="height: ' . esc_attr( (string) $pct ) . '%"></span>';
		echo '<span class="pk-time-n">' . esc_html( number_format_i18n( (int) $n ) ) . '</span>';
		echo '<span class="pk-time-label">' . esc_html( $label ) . '</span>';
		echo '</button>';
	}
	echo '</div>';
	if ( $actions ) {
		echo '<ul class="pk-score">';
		foreach ( $actions as $item ) {
			$status = isset( $item['status'] ) ? sanitize_key( (string) $item['status'] ) : 'open';
			echo '<li data-pk-week-id="' . esc_attr( (string) (int) $item['post_id'] ) . '">';
			echo '<a href="' . esc_url( (string) $item['edit'] ) . '">' . esc_html( (string) $item['title'] ) . '</a>';
			echo '<span>' . esc_html( status_label( $status ) ) . '</span>';
			echo '</li>';
		}
		echo '</ul>';
	}
	if ( $birthdays ) {
		echo '<p class="pk-sub">' . esc_html__( 'Promises that turned a year old this week.', 'promise-keeper' ) . '</p>';
		echo '<ul class="pk-score">';
		foreach ( $birthdays as $item ) {
			echo '<li data-pk-week-ancient="' . esc_attr( (string) (int) $item['post_id'] ) . '">';
			echo '<a href="' . esc_url( (string) $item['edit'] ) . '">' . esc_html( (string) $item['title'] ) . '</a>';
			echo '<span>' . esc_html( age_line( (int) $item['when'] ) ) . '</span>';
			echo '</li>';
		}
		echo '</ul>';
	}
	echo '</section>';
}

/**
 * Always-on pile on the report, even after the nag is postponed.
 */
function render_reminder_card(): void {
	$rows = reminder_rows( 3 );
	echo '<section id="pk-remind-card" class="pk-card" aria-labelledby="pk-remind-card-title">';
	echo '<h2 id="pk-remind-card-title">' . esc_html__( 'Editorial pile', 'promise-keeper' ) . '</h2>';
	if ( ! $rows ) {
		echo '<p class="pk-empty">' . esc_html__( 'Nothing on your desk. Scan, or enjoy the silence.', 'promise-keeper' ) . '</p>';
	} else {
		echo '<p class="pk-sub">' . esc_html__( 'Oldest open promises you can still edit.', 'promise-keeper' ) . '</p>';
		render_reminder_items( $rows );
	}
	echo '</section>';
}

/**
 * @param list<array<string, mixed>> $rows Open rows.
 */
function render_reminder_items( array $rows ): void {
	echo '<ul class="pk-remind-list">';
	foreach ( $rows as $row ) {
		$id    = isset( $row['post_id'] ) ? (int) $row['post_id'] : 0;
		$title = isset( $row['title'] ) ? (string) $row['title'] : '';
		$edit  = isset( $row['edit'] ) ? (string) $row['edit'] : '';
		$when  = isset( $row['when'] ) ? (int) $row['when'] : 0;
		echo '<li data-pk-remind-id="' . esc_attr( (string) $id ) . '">';
		if ( '' !== $edit ) {
			echo '<a href="' . esc_url( $edit ) . '">' . esc_html( $title ) . '</a>';
		} else {
			echo esc_html( $title );
		}
		echo '<span>' . esc_html( age_line( $when ) ) . '</span>';
		echo '</li>';
	}
	echo '</ul>';
}

/**
 * Ancient-promise count in the admin bar.
 *
 * @param \WP_Admin_Bar $bar Toolbar.
 */
function admin_bar( \WP_Admin_Bar $bar ): void {
	if ( ! can_view() || ! is_admin_bar_showing() ) {
		return;
	}
	$n = ancient_open_count();
	$bar->add_node(
		array(
			'id'    => 'promise-keeper',
			'title' => esc_html(
				sprintf(
					/* translators: %s: number of open promises older than a year */
					_n( '%s ancient', '%s ancient', $n, 'promise-keeper' ),
					number_format_i18n( $n )
				)
			),
			'href'  => admin_url( 'admin.php?page=promise-keeper&pk_age=ancient' ),
			'meta'  => array(
				'title' => __( 'Promise Keeper', 'promise-keeper' ),
			),
		)
	);
}

/**
 * Colour the admin-bar count without a second stylesheet on the front.
 */
function admin_bar_css(): void {
	if ( ! can_view() || ! is_admin_bar_showing() ) {
		return;
	}
	echo '<style id="promise-keeper-ab-css">#wp-admin-bar-promise-keeper .ab-item{font-variant-numeric:tabular-nums;font-weight:700}#wp-admin-bar-promise-keeper .ab-item,#wp-admin-bar-promise-keeper .ab-item:hover,#wp-admin-bar-promise-keeper .ab-item:focus{color:#fb7185}</style>';
}
