<?php
/**
 * Dashboard page, widget, and the toast setting.
 *
 * @package OneNight\ScrollMeter
 */

namespace OneNight\ScrollMeter;

defined( 'ABSPATH' ) || exit;

/**
 * Editors may look. Administrators may change the toast.
 */
function can_view(): bool {
	return current_user_can( 'edit_posts' );
}

/**
 * Toast and anything that writes plugin options.
 */
function can_manage(): bool {
	return current_user_can( 'manage_options' );
}

/**
 * Top-level menu so the page is not buried under Tools.
 */
function register_menu(): void {
	add_menu_page(
		__( 'Scroll Meter', 'scroll-meter' ),
		__( 'Scroll Meter', 'scroll-meter' ),
		'edit_posts',
		'scroll-meter',
		__NAMESPACE__ . '\\render_page',
		'dashicons-chart-area',
		58
	);
}

/**
 * Save the toast, progress (atlas + finish recap), height, and mileage flags. Capability is checked again, not only the menu.
 */
function handle_settings(): void {
	if ( ! isset( $_POST['scroll_meter_save'] ) ) {
		return;
	}
	if ( ! can_manage() ) {
		wp_die( esc_html__( 'You are not allowed to change Scroll Meter settings.', 'scroll-meter' ) );
	}
	check_admin_referer( 'scroll_meter_settings' );
	save_settings(
		array(
			'toast'    => ! empty( $_POST['scroll_meter_toast'] ),
			'progress' => ! empty( $_POST['scroll_meter_progress'] ),
			'tall'     => ! empty( $_POST['scroll_meter_tall'] ),
			'badge'    => ! empty( $_POST['scroll_meter_badge'] ),
		)
	);
	wp_safe_redirect(
		add_query_arg(
			array(
				'page'               => 'scroll-meter',
				'scroll_meter_saved' => '1',
			),
			admin_url( 'admin.php' )
		)
	);
	exit;
}

/**
 * Save the named night ride. Capability is checked again, not only the menu.
 */
function handle_ride(): void {
	if ( ! isset( $_POST['scroll_meter_ride_save'] ) ) {
		return;
	}
	if ( ! can_manage() ) {
		wp_die( esc_html__( 'You are not allowed to change Scroll Meter settings.', 'scroll-meter' ) );
	}
	check_admin_referer( 'scroll_meter_ride' );
	$name  = isset( $_POST['scroll_meter_ride_name'] ) ? sanitize_text_field( wp_unslash( $_POST['scroll_meter_ride_name'] ) ) : '';
	$pitch = isset( $_POST['scroll_meter_ride_pitch'] ) ? sanitize_text_field( wp_unslash( $_POST['scroll_meter_ride_pitch'] ) ) : '';
	$ids   = array();
	if ( isset( $_POST['scroll_meter_ride_stop'] ) && is_array( $_POST['scroll_meter_ride_stop'] ) ) {
		$ids = array_map( 'absint', wp_unslash( $_POST['scroll_meter_ride_stop'] ) );
	}
	save_ride( $name, $pitch, $ids );
	wp_safe_redirect(
		add_query_arg(
			array(
				'page'               => 'scroll-meter',
				'scroll_meter_saved' => '1',
			),
			admin_url( 'admin.php' )
		)
	);
	exit;
}

/**
 * One RFC-style CSV row.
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
 * Daily totals and the leaderboard as CSV.
 */
function handle_csv(): void {
	if ( ! isset( $_GET['scroll_meter_csv'] ) ) {
		return;
	}
	if ( ! can_view() ) {
		wp_die( esc_html__( 'You are not allowed to export Scroll Meter.', 'scroll-meter' ) );
	}
	check_admin_referer( 'scroll_meter_csv' );
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="scroll-meter.csv"' );
	echo csv_line( array( 'section', 'key', 'pixels', 'meters', 'hits' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV download, quoted by csv_line().
	$row = state();
	foreach ( $row['daily'] as $day => $px ) {
		echo csv_line( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV download, quoted by csv_line().
			array(
				'daily',
				(string) $day,
				(string) (int) $px,
				(string) px_to_meters( (float) $px ),
				'',
			)
		);
	}
	foreach ( leaderboard( BOARD_SIZE ) as $item ) {
		echo csv_line( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV download, quoted by csv_line().
			array(
				'post',
				(string) $item['title'],
				(string) (int) $item['px'],
				(string) px_to_meters( (float) $item['px'] ),
				(string) (int) $item['hits'],
			)
		);
	}
	foreach ( sanitize_viewports( $row['viewports'] ) as $bucket => $item ) {
		echo csv_line( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV download, quoted by csv_line().
			array(
				'viewport',
				(string) $bucket,
				(string) (int) $item['px'],
				(string) px_to_meters( (float) $item['px'] ),
				(string) (int) $item['hits'],
			)
		);
	}
	foreach ( sanitize_kinds( $row['kinds'] ) as $kind => $item ) {
		echo csv_line( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV download, quoted by csv_line().
			array(
				'kind',
				(string) $kind,
				(string) (int) $item['px'],
				(string) px_to_meters( (float) $item['px'] ),
				(string) (int) $item['hits'],
			)
		);
	}
	foreach ( sanitize_weekdays( $row['weekdays'] ) as $weekday => $item ) {
		echo csv_line( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV download, quoted by csv_line().
			array(
				'weekday',
				weekday_label( (int) $weekday ),
				(string) (int) $item['px'],
				(string) px_to_meters( (float) $item['px'] ),
				(string) (int) $item['hits'],
			)
		);
	}
	foreach ( author_board( $row['authors'], 40 ) as $item ) {
		echo csv_line( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV download, quoted by csv_line().
			array(
				'author',
				(string) $item['name'],
				(string) (int) $item['px'],
				(string) px_to_meters( (float) $item['px'] ),
				(string) (int) $item['hits'],
			)
		);
	}
	foreach ( sanitize_skips( $row['skips'] ) as $reason => $n ) {
		echo csv_line( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV download, quoted by csv_line().
			array(
				'skip',
				(string) $reason,
				'',
				'',
				(string) (int) $n,
			)
		);
	}
	foreach ( sanitize_lengths( $row['lengths'] ) as $bucket => $item ) {
		echo csv_line( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV download, quoted by csv_line().
			array(
				'length',
				(string) $bucket,
				(string) (int) $item['px'],
				(string) px_to_meters( (float) $item['px'] ),
				(string) (int) $item['hits'],
			)
		);
	}
	foreach ( dayparts_from_hours( $row['hours'] ) as $part => $item ) {
		echo csv_line( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV download, quoted by csv_line().
			array(
				'daypart',
				(string) $part,
				'',
				'',
				(string) (int) $item['hits'],
			)
		);
	}
	foreach ( brief_posts() as $item ) {
		echo csv_line( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV download, quoted by csv_line().
			array(
				'brief',
				(string) $item['title'],
				(string) (int) $item['from'],
				(string) (int) $item['lost'],
				(string) (int) $item['hits'],
			)
		);
		echo csv_line( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV download, quoted by csv_line().
			array(
				'brief-fix',
				(string) $item['title'],
				(string) $item['fix'],
				(string) $item['advice'],
				(string) (int) $item['hits'],
			)
		);
	}
	foreach ( desk_csv_rows( desk_posts() ) as $cells ) {
		echo csv_line( $cells ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV download, quoted by csv_line().
	}
	foreach ( work_csv_rows( work_posts() ) as $cells ) {
		echo csv_line( $cells ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV download, quoted by csv_line().
	}
	exit;
}

/**
 * CSV download URL with a nonce.
 */
function csv_url(): string {
	return wp_nonce_url(
		add_query_arg(
			array(
				'page'             => 'scroll-meter',
				'scroll_meter_csv' => '1',
			),
			admin_url( 'admin.php' )
		),
		'scroll_meter_csv'
	);
}

/**
 * Compact total in the admin bar so editors do not have to open the page.
 *
 * @param \WP_Admin_Bar $bar Toolbar.
 */
function admin_bar( \WP_Admin_Bar $bar ): void {
	if ( ! can_view() || ! is_admin_bar_showing() ) {
		return;
	}
	$meters = format_meters( px_to_meters( (float) state()['total_px'] ) );
	$bar->add_node(
		array(
			'id'    => 'scroll-meter',
			'title' => esc_html( $meters ),
			'href'  => admin_url( 'admin.php?page=scroll-meter' ),
			'meta'  => array(
				'title' => __( 'Scroll Meter', 'scroll-meter' ),
			),
		)
	);
}

/**
 * Colour the admin-bar total without a second stylesheet on the front.
 */
function admin_bar_css(): void {
	if ( ! can_view() || ! is_admin_bar_showing() ) {
		return;
	}
	echo '<style id="scroll-meter-ab-css">#wp-admin-bar-scroll-meter .ab-item{font-variant-numeric:tabular-nums;font-weight:700}#wp-admin-bar-scroll-meter .ab-item,#wp-admin-bar-scroll-meter .ab-item:hover,#wp-admin-bar-scroll-meter .ab-item:focus{color:#2ee6c8}</style>';
}

/**
 * Assets only on our page and the dashboard widget.
 *
 * @param string $hook Current admin page.
 */
function enqueue_admin( string $hook ): void {
	$on_page = ( 'toplevel_page_scroll-meter' === $hook );
	$on_dash = ( 'index.php' === $hook );
	$on_list = ( 'edit.php' === $hook );
	$on_post = ( 'post.php' === $hook || 'post-new.php' === $hook );
	if ( ! can_view() ) {
		return;
	}
	if ( ! $on_page && ! $on_dash && ! $on_list && ! $on_post ) {
		return;
	}
	wp_enqueue_style(
		'scroll-meter-admin',
		plugins_url( 'assets/admin.css', PLUGIN_FILE ),
		array(),
		VERSION
	);
	if ( ! $on_page && ! $on_dash ) {
		return;
	}
	wp_enqueue_script(
		'scroll-meter-admin',
		plugins_url( 'assets/admin.js', PLUGIN_FILE ),
		array(),
		VERSION,
		true
	);
}

/**
 * Compact totals on the main dashboard.
 */
function register_widget(): void {
	if ( ! can_view() ) {
		return;
	}
	wp_add_dashboard_widget(
		'scroll_meter_widget',
		__( 'Scroll Meter', 'scroll-meter' ),
		__NAMESPACE__ . '\\render_widget'
	);
}

/**
 * Widget markup. Numbers come from the same store as the full page.
 */
function render_widget(): void {
	if ( ! can_view() ) {
		return;
	}
	$row    = state();
	$meters = px_to_meters( (float) $row['total_px'] );
	$index  = site_interest( $row );
	$page   = admin_url( 'admin.php?page=scroll-meter' );
	?>
	<div id="scroll-meter-widget" class="sm-widget">
		<p class="sm-widget-total" data-sm-total><?php echo esc_html( format_meters( $meters ) ); ?></p>
		<p class="sm-widget-index">
			<span data-sm-index><?php echo esc_html( (string) $index ); ?></span>
			<span><?php echo esc_html( interest_label( $index ) ); ?></span>
		</p>
		<p class="sm-widget-hits">
			<?php
			echo esc_html(
				sprintf(
					/* translators: %s: number of beacons */
					_n( '%s ping from the front end', '%s pings from the front end', $row['hits'], 'scroll-meter' ),
					number_format_i18n( $row['hits'] )
				)
			);
			?>
		</p>
		<p class="sm-widget-depth" data-sm-widget-depth>
			<?php
			echo esc_html(
				sprintf(
					/* translators: %s: percent of pings that reached the end of the page */
					__( '%s%% reached the ending', 'scroll-meter' ),
					number_format_i18n( depth_rate( $row['depth'], (int) $row['hits'], 100 ) )
				)
			);
			?>
		</p>
		<?php
		$work_top = work_top_row( work_posts() );
		$desk_top = desk_top_row( desk_posts() );
		if ( $work_top || $desk_top ) :
			?>
		<div class="sm-widget-rewrite">
			<?php if ( $work_top ) : ?>
			<p id="scroll-meter-widget-work" data-sm-work="<?php echo esc_attr( (string) (int) $work_top['id'] ); ?>" data-sm-work-pings="<?php echo esc_attr( (string) (int) $work_top['pings'] ); ?>" data-sm-work-head="<?php echo esc_attr( (string) $work_top['head'] ); ?>">
				<?php echo esc_html( (string) $work_top['advice'] ); ?>
			</p>
			<?php endif; ?>
			<?php if ( $desk_top ) : ?>
			<p id="scroll-meter-widget-desk" data-sm-desk="<?php echo esc_attr( (string) (int) $desk_top['id'] ); ?>" data-sm-desk-head="<?php echo esc_attr( (string) $desk_top['head'] ); ?>">
				<?php echo esc_html( (string) $desk_top['advice'] ); ?>
			</p>
			<?php endif; ?>
		</div>
		<?php endif; ?>
		<p><a class="sm-widget-link" href="<?php echo esc_url( $page ); ?>"><?php esc_html_e( 'Open the meter', 'scroll-meter' ); ?></a></p>
	</div>
	<?php
}

/**
 * Dashboard panes. Every existing card stays reachable.
 *
 * @return array<string, string>
 */
function report_tabs(): array {
	return array(
		'overview' => __( 'Overview', 'scroll-meter' ),
		'brief'    => __( 'Brief', 'scroll-meter' ),
		'time'     => __( 'Calendars', 'scroll-meter' ),
		'posts'    => __( 'Posts', 'scroll-meter' ),
		'share'    => __( 'Share', 'scroll-meter' ),
	);
}

/**
 * Sticky tab strip. Logical CSS so RTL stays in order.
 */
function render_tab_nav(): void {
	echo '<div class="sm-tabs" id="scroll-meter-tabs" role="tablist" aria-label="' . esc_attr__( 'Report sections', 'scroll-meter' ) . '">';
	$first = true;
	foreach ( report_tabs() as $key => $label ) {
		echo '<button type="button" class="sm-tab' . ( $first ? ' is-on' : '' ) . '" role="tab" id="scroll-meter-tab-' . esc_attr( $key ) . '" data-sm-tab="' . esc_attr( $key ) . '" aria-selected="' . ( $first ? 'true' : 'false' ) . '" tabindex="' . ( $first ? '0' : '-1' ) . '">';
		echo esc_html( $label );
		echo '</button>';
		$first = false;
	}
	echo '</div>';
}

/**
 * Hide non-overview cards until their tab is clicked.
 *
 * @param string $key overview, brief, time, posts, or share.
 */
function pane_attr( string $key ): void {
	echo ' data-sm-pane="' . esc_attr( $key ) . '"';
	if ( 'overview' !== $key ) {
		echo ' hidden';
	}
}

/**
 * Full admin page.
 */
function render_page(): void {
	if ( ! can_view() ) {
		wp_die( esc_html__( 'You are not allowed to view Scroll Meter.', 'scroll-meter' ) );
	}

	$load_t0 = microtime( true );
	$load_q0 = function_exists( 'get_num_queries' ) ? get_num_queries() : 0;
	prime_scrolled_cache();
	$row        = state();
	$meters     = px_to_meters( (float) $row['total_px'] );
	$index      = site_interest( $row );
	$board      = leaderboard();
	$week       = week_compare( $row['daily'] );
	$peak       = peak_hour( $row['hours'] );
	$next       = next_landmark( $meters );
	$viewports  = sanitize_viewports( $row['viewports'] );
	$kinds      = sanitize_kinds( $row['kinds'] );
	$weekdays   = sanitize_weekdays( $row['weekdays'] );
	$left       = abandoned_posts();
	$writers    = author_board( $row['authors'] );
	$topics     = topic_board();
	$written    = written_board();
	$plot       = plot_points();
	$silent     = silent_posts();
	$lab_rows   = lab_board();
	$line_rows  = line_board();
	$ride_rows  = ride_board();
	$ride       = ride_get();
	$stick      = stick_posts();
	$dense      = density_posts();
	$funnel     = funnel_tally();
	$brief      = brief_posts();
	$desk       = desk_posts();
	$work       = work_posts();
	$skips      = sanitize_skips( $row['skips'] );
	$lengths    = sanitize_lengths( $row['lengths'] );
	$forecast   = landmark_forecast( $row );
	$dayparts   = dayparts_from_hours( $row['hours'] );
	$done       = finishers_posts();
	$streak     = scroll_streak( $row['daily'] );
	$quiet      = quiet_days( $row['daily'] );
	$quiet_run  = quiet_run( $row['daily'] );
	$badge      = next_badge( $meters );
	$busy       = busiest_day( $row['daily'] );
	$mix        = engagement_mix( $row['depth'], (int) $row['hits'] );
	$settings   = settings();
	$site_depth = sanitize_depth_buckets( isset( $row['depth'] ) ? $row['depth'] : array() );
	$saved      = isset( $_GET['scroll_meter_saved'] ) && '1' === $_GET['scroll_meter_saved']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only flag after a verified POST redirect.
	$load_ms    = (int) max( 0, round( ( microtime( true ) - $load_t0 ) * 1000 ) );
	$load_q     = function_exists( 'get_num_queries' ) ? max( 0, get_num_queries() - $load_q0 ) : 0;
	$load_n     = count( scrolled_query_posts() );
	?>
	<div class="wrap" id="scroll-meter-page">
		<div id="scroll-meter-app" class="sm-app">
			<header class="sm-head">
				<div class="sm-mark" aria-hidden="true"><?php echo mark_svg(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></div>
				<div>
					<p class="sm-kicker"><?php esc_html_e( 'One Night Plugins', 'scroll-meter' ); ?></p>
					<h1><?php esc_html_e( 'Scroll Meter', 'scroll-meter' ); ?></h1>
					<p class="sm-lede"><?php esc_html_e( 'How far people actually travelled down the page, in honest CSS pixels converted to meters. The briefing names how many stored pings fade and which heading to rewrite.', 'scroll-meter' ); ?></p>
				</div>
				<a class="sm-csv" id="scroll-meter-csv" href="<?php echo esc_url( csv_url() ); ?>"><?php esc_html_e( 'Download CSV', 'scroll-meter' ); ?></a>
			</header>

			<?php if ( $saved ) : ?>
				<p class="sm-flash" role="status"><?php esc_html_e( 'Settings saved. Front-end extras follow on the next visit.', 'scroll-meter' ); ?></p>
			<?php endif; ?>

			<section class="sm-hero" aria-label="<?php esc_attr_e( 'Site-wide distance', 'scroll-meter' ); ?>">
				<div class="sm-hero-main">
					<p class="sm-label"><?php esc_html_e( 'Distance scrolled', 'scroll-meter' ); ?></p>
					<p id="scroll-meter-total" class="sm-total"><?php echo esc_html( format_meters( $meters ) ); ?></p>
					<p class="sm-sub">
						<?php
						echo esc_html(
							sprintf(
								/* translators: 1: beacon count, 2: date */
								_n( '%1$s ping since %2$s', '%1$s pings since %2$s', $row['hits'], 'scroll-meter' ),
								number_format_i18n( $row['hits'] ),
								wp_date( get_option( 'date_format' ), (int) $row['since'] )
							)
						);
						?>
					</p>
					<div id="scroll-meter-spark" class="sm-spark">
						<?php echo spark_svg( $row['daily'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- spark_svg() uses numeric points only. ?>
						<p class="sm-spark-caption"><?php esc_html_e( 'Last fourteen days', 'scroll-meter' ); ?></p>
					</div>
				</div>
				<div id="scroll-meter-index" class="sm-index" data-sm-index="<?php echo esc_attr( (string) $index ); ?>">
					<?php echo interest_ring_svg( $index ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- numbers formatted into static SVG. ?>
					<div>
						<p class="sm-label"><?php esc_html_e( 'Scroll Interest Index', 'scroll-meter' ); ?></p>
						<p class="sm-index-score"><?php echo esc_html( (string) $index ); ?></p>
						<p class="sm-sub"><?php echo esc_html( interest_label( $index ) ); ?></p>
					</div>
				</div>
			</section>
			<?php render_tab_nav(); ?>
			<p id="scroll-meter-load" class="sm-load" data-sm-load-ms="<?php echo esc_attr( (string) $load_ms ); ?>" data-sm-load-queries="<?php echo esc_attr( (string) $load_q ); ?>" data-sm-load-posts="<?php echo esc_attr( (string) $load_n ); ?>"<?php pane_attr( 'overview' ); ?>>
				<?php echo esc_html( load_story( $load_ms, $load_q, $load_n ) ); ?>
			</p>

			<?php
			$work_top = work_top_row( $work );
			?>
			<div class="sm-rewrite-strip"<?php pane_attr( 'overview' ); ?>>
			<section id="scroll-meter-work-glance" class="sm-card sm-brief-glance sm-work-glance"<?php pane_attr( 'overview' ); ?> aria-labelledby="scroll-meter-work-glance-title">
				<h2 id="scroll-meter-work-glance-title"><?php esc_html_e( 'Next rewrite', 'scroll-meter' ); ?></h2>
				<p class="sm-sub" id="scroll-meter-work-glance-story"><?php echo esc_html( work_story( $work ) ); ?></p>
				<?php if ( $work_top ) : ?>
					<p id="scroll-meter-work-glance-fix" data-sm-work-pings="<?php echo esc_attr( (string) (int) $work_top['pings'] ); ?>" data-sm-work-head="<?php echo esc_attr( (string) $work_top['head'] ); ?>" data-sm-work="<?php echo esc_attr( (string) (int) $work_top['id'] ); ?>">
						<?php echo esc_html( (string) $work_top['advice'] ); ?>
					</p>
					<button type="button" class="sm-save" id="scroll-meter-work-open" data-sm-open-tab="brief"><?php esc_html_e( 'Open the rewrite queue', 'scroll-meter' ); ?></button>
				<?php endif; ?>
			</section>
			<?php
			$brief_top = array();
			foreach ( $brief as $brief_row ) {
				if ( 'keep' !== (string) $brief_row['fix'] ) {
					$brief_top = $brief_row;
					break;
				}
			}
			if ( array() === $brief_top && $brief ) {
				$brief_top = $brief[0];
			}
			?>
			<section id="scroll-meter-brief-glance" class="sm-card sm-brief-glance"<?php pane_attr( 'overview' ); ?> aria-labelledby="scroll-meter-brief-glance-title">
				<h2 id="scroll-meter-brief-glance-title"><?php esc_html_e( 'Editorial briefing', 'scroll-meter' ); ?></h2>
				<p class="sm-sub" id="scroll-meter-brief-glance-story"><?php echo esc_html( brief_story( $brief ) ); ?></p>
				<?php if ( $brief_top ) : ?>
					<p id="scroll-meter-brief-glance-fix" data-sm-brief-fix="<?php echo esc_attr( (string) $brief_top['fix'] ); ?>" data-sm-brief="<?php echo esc_attr( (string) (int) $brief_top['id'] ); ?>">
						<?php echo esc_html( (string) $brief_top['advice'] ); ?>
					</p>
					<button type="button" class="sm-save" id="scroll-meter-brief-open" data-sm-open-tab="brief"><?php esc_html_e( 'Open the briefing', 'scroll-meter' ); ?></button>
				<?php endif; ?>
			</section>
			<?php
			$desk_top = desk_top_row( $desk );
			?>
			<section id="scroll-meter-desk-glance" class="sm-card sm-brief-glance"<?php pane_attr( 'overview' ); ?> aria-labelledby="scroll-meter-desk-glance-title">
				<h2 id="scroll-meter-desk-glance-title"><?php esc_html_e( 'Heading desk', 'scroll-meter' ); ?></h2>
				<p class="sm-sub" id="scroll-meter-desk-glance-story"><?php echo esc_html( desk_story( $desk ) ); ?></p>
				<?php if ( $desk_top ) : ?>
					<p id="scroll-meter-desk-glance-fix" data-sm-desk-head="<?php echo esc_attr( (string) $desk_top['head'] ); ?>" data-sm-desk="<?php echo esc_attr( (string) (int) $desk_top['id'] ); ?>">
						<?php echo esc_html( (string) $desk_top['advice'] ); ?>
					</p>
					<button type="button" class="sm-save" id="scroll-meter-desk-open" data-sm-open-tab="brief"><?php esc_html_e( 'Open the heading desk', 'scroll-meter' ); ?></button>
				<?php endif; ?>
			</section>
			</div>

			<section id="scroll-meter-brief-mix" class="sm-card"<?php pane_attr( 'brief' ); ?> aria-labelledby="scroll-meter-brief-mix-title">
				<h2 id="scroll-meter-brief-mix-title"><?php esc_html_e( 'Where the site goes cold', 'scroll-meter' ); ?></h2>
				<p class="sm-sub" id="scroll-meter-brief-mix-story"><?php echo esc_html( brief_mix_story( $site_depth, (int) $row['hits'] ) ); ?></p>
				<?php echo drop_atlas_html( heat_rates( $site_depth, (int) $row['hits'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- drop_atlas_html() escapes its story and uses plugin colours. ?>
			</section>

			<div class="sm-rewrite-desk"<?php pane_attr( 'brief' ); ?>>
			<section id="scroll-meter-work" class="sm-card sm-work"<?php pane_attr( 'brief' ); ?> aria-labelledby="scroll-meter-work-title">
				<h2 id="scroll-meter-work-title"><?php esc_html_e( 'How many pings fade', 'scroll-meter' ); ?></h2>
				<p class="sm-sub" id="scroll-meter-work-story"><?php echo esc_html( work_story( $work ) ); ?></p>
				<?php if ( ! $work ) : ?>
					<p class="sm-empty"><?php esc_html_e( 'Two pings on a post and this names how many stored pings fade, and which heading to rewrite. Totals only — never a visitor.', 'scroll-meter' ); ?></p>
				<?php else : ?>
					<?php
					if ( $work_top ) :
						$work_fix = isset( $work_top['fix'] ) ? (string) $work_top['fix'] : '';
						?>
						<div id="scroll-meter-work-now" class="sm-work-now" data-sm-work="<?php echo esc_attr( (string) (int) $work_top['id'] ); ?>" data-sm-work-pings="<?php echo esc_attr( (string) (int) $work_top['pings'] ); ?>" data-sm-work-head="<?php echo esc_attr( (string) $work_top['head'] ); ?>" data-sm-work-fix="<?php echo esc_attr( $work_fix ); ?>">
							<p class="sm-brief-kicker"><?php esc_html_e( 'Start here', 'scroll-meter' ); ?></p>
							<p id="scroll-meter-work-now-title"><?php echo esc_html( (string) $work_top['title'] ); ?></p>
							<?php echo work_bar_html( (int) $work_top['pings'], (int) $work_top['hits'], true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- work_bar_html() uses numeric widths. ?>
							<p id="scroll-meter-work-now-fix"><?php echo esc_html( (string) $work_top['advice'] ); ?></p>
							<?php if ( ! empty( $work_top['edit'] ) ) : ?>
								<p>
									<a class="sm-widget-link" id="scroll-meter-work-now-edit" href="<?php echo esc_url( (string) $work_top['edit'] ); ?>"><?php esc_html_e( 'Edit this post', 'scroll-meter' ); ?></a>
								</p>
							<?php endif; ?>
						</div>
					<?php endif; ?>
					<?php echo work_markup( $work ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- work_markup() escapes every text node. ?>
					<p class="sm-cal-note" id="scroll-meter-work-note" role="status"></p>
					<p>
						<a class="sm-widget-link" id="scroll-meter-work-edit" hidden href="#"><?php esc_html_e( 'Edit this heading', 'scroll-meter' ); ?></a>
					</p>
				<?php endif; ?>
			</section>

			<section id="scroll-meter-brief" class="sm-card"<?php pane_attr( 'brief' ); ?> aria-labelledby="scroll-meter-brief-title">
				<h2 id="scroll-meter-brief-title"><?php esc_html_e( 'What to rewrite', 'scroll-meter' ); ?></h2>
				<p class="sm-sub" id="scroll-meter-brief-story"><?php echo esc_html( brief_story( $brief ) ); ?></p>
				<?php if ( ! $brief ) : ?>
					<p class="sm-empty"><?php esc_html_e( 'Two pings on a post and this names a rewrite. Totals only — never a visitor.', 'scroll-meter' ); ?></p>
				<?php else : ?>
					<?php echo brief_markup( $brief ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- brief_markup() escapes every text node. ?>
					<p class="sm-cal-note" id="scroll-meter-brief-note" role="status"></p>
					<p>
						<a class="sm-widget-link" id="scroll-meter-brief-edit" hidden href="#"><?php esc_html_e( 'Edit this post', 'scroll-meter' ); ?></a>
					</p>
				<?php endif; ?>
			</section>

			<section id="scroll-meter-desk" class="sm-card"<?php pane_attr( 'brief' ); ?> aria-labelledby="scroll-meter-desk-title">
				<h2 id="scroll-meter-desk-title"><?php esc_html_e( 'Where the heading goes cold', 'scroll-meter' ); ?></h2>
				<p class="sm-sub" id="scroll-meter-desk-story"><?php echo esc_html( desk_story( $desk ) ); ?></p>
				<?php if ( ! $desk ) : ?>
					<p class="sm-empty"><?php esc_html_e( 'Two pings on a post and this names the heading in the fade. Totals and the writing — never a visitor.', 'scroll-meter' ); ?></p>
				<?php else : ?>
					<?php echo desk_markup( $desk ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- desk_markup() escapes every text node. ?>
					<p class="sm-cal-note" id="scroll-meter-desk-note" role="status"></p>
					<p>
						<a class="sm-widget-link" id="scroll-meter-desk-edit" hidden href="#"><?php esc_html_e( 'Edit this heading', 'scroll-meter' ); ?></a>
					</p>
				<?php endif; ?>
			</section>
			</div>

			<section id="scroll-meter-landmarks" class="sm-card"<?php pane_attr( 'overview' ); ?> aria-labelledby="scroll-meter-landmarks-title">
				<h2 id="scroll-meter-landmarks-title"><?php esc_html_e( 'In human units', 'scroll-meter' ); ?></h2>
				<ul class="sm-landmarks">
					<?php foreach ( landmarks() as $key => $landmark ) : ?>
						<li class="sm-landmark" data-sm-landmark="<?php echo esc_attr( $key ); ?>">
							<div class="sm-landmark-top">
								<strong><?php echo esc_html( $landmark['label'] ); ?></strong>
								<span><?php echo esc_html( comparison_line( $meters, $landmark ) ); ?></span>
							</div>
							<?php echo landmark_track( $meters, (float) $landmark['meters'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- numeric width only. ?>
						</li>
					<?php endforeach; ?>
				</ul>
			</section>

			<section id="scroll-meter-journey" class="sm-card"<?php pane_attr( 'overview' ); ?> aria-labelledby="scroll-meter-journey-title">
				<h2 id="scroll-meter-journey-title"><?php esc_html_e( 'The journey', 'scroll-meter' ); ?></h2>
				<p class="sm-sub" id="scroll-meter-journey-note"><?php echo esc_html( journey_story( $meters ) ); ?></p>
				<div class="sm-journey-frame">
					<?php echo journey_svg( $meters ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- journey_svg() escapes every text node. ?>
				</div>
			</section>

			<section id="scroll-meter-share" class="sm-card"<?php pane_attr( 'share' ); ?> aria-labelledby="scroll-meter-share-title">
				<h2 id="scroll-meter-share-title"><?php esc_html_e( 'Share the joke', 'scroll-meter' ); ?></h2>
				<p class="sm-sub"><?php esc_html_e( 'A postcard of the site-wide journey. Totals only — no visitors on it.', 'scroll-meter' ); ?></p>
				<div class="sm-share-frame">
					<?php echo share_card_svg( share_card_payload( $meters, $index ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- share_card_svg() escapes every text node. ?>
				</div>
				<div class="sm-share-actions">
					<button type="button" class="sm-save" id="scroll-meter-share-svg-dl"><?php esc_html_e( 'Download SVG', 'scroll-meter' ); ?></button>
					<button type="button" class="sm-save" id="scroll-meter-share-png"><?php esc_html_e( 'Download PNG', 'scroll-meter' ); ?></button>
				</div>
			</section>

			<section id="scroll-meter-ticket" class="sm-card"<?php pane_attr( 'share' ); ?> aria-labelledby="scroll-meter-ticket-title">
				<h2 id="scroll-meter-ticket-title"><?php esc_html_e( 'Boarding pass', 'scroll-meter' ); ?></h2>
				<p class="sm-sub"><?php esc_html_e( 'A sample of the pass visitors get at the ending. This one uses site-wide totals. A next stop is editorial, never a person.', 'scroll-meter' ); ?></p>
				<div class="sm-share-frame sm-ticket-frame">
					<?php echo ticket_svg( ticket_payload( $meters, $index, (string) get_bloginfo( 'name' ), $line_rows ? (string) $line_rows[0]['next_title'] : '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- ticket_svg() escapes every text node. ?>
				</div>
			</section>

			<div class="sm-night-desk"<?php pane_attr( 'share' ); ?>>
			<section id="scroll-meter-ride-card" class="sm-card"<?php pane_attr( 'share' ); ?> aria-labelledby="scroll-meter-ride-card-title">
				<h2 id="scroll-meter-ride-card-title"><?php esc_html_e( 'Night ride', 'scroll-meter' ); ?></h2>
				<p class="sm-sub"><?php esc_html_e( 'A named line of posts. Visitors see the stations on the page. Stamps stay in this browser. Totals on the map are stored miles, never people.', 'scroll-meter' ); ?></p>
				<?php if ( $ride_rows ) : ?>
					<div class="sm-share-frame sm-ride-frame">
						<?php echo ride_map_svg( $ride_rows, (string) $ride['name'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- ride_map_svg() escapes every text node. ?>
					</div>
				<?php else : ?>
					<p class="sm-empty"><?php echo esc_html( ride_story( array() ) ); ?></p>
				<?php endif; ?>
			</section>

			<section id="scroll-meter-sky-card" class="sm-card"<?php pane_attr( 'share' ); ?> aria-labelledby="scroll-meter-sky-card-title">
				<h2 id="scroll-meter-sky-card-title"><?php esc_html_e( 'Night sky', 'scroll-meter' ); ?></h2>
				<p class="sm-sub" id="scroll-meter-sky-story"><?php echo esc_html( sky_story( $ride_rows ) ); ?></p>
				<?php if ( $ride_rows ) : ?>
					<div class="sm-share-frame sm-sky-frame">
						<?php echo sky_svg( $ride_rows, (string) $ride['name'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- sky_svg() escapes every text node. ?>
					</div>
				<?php else : ?>
					<p class="sm-empty"><?php echo esc_html( sky_story( array() ) ); ?></p>
				<?php endif; ?>
				<p class="sm-cal-note" id="scroll-meter-sky-note" role="status"></p>
			</section>

			<section id="scroll-meter-harbour-card" class="sm-card"<?php pane_attr( 'share' ); ?> aria-labelledby="scroll-meter-harbour-card-title">
				<h2 id="scroll-meter-harbour-card-title"><?php esc_html_e( 'Night harbour', 'scroll-meter' ); ?></h2>
				<p class="sm-sub" id="scroll-meter-harbour-story"><?php echo esc_html( harbour_story( $ride_rows ) ); ?></p>
				<?php if ( $ride_rows ) : ?>
					<div class="sm-share-frame sm-harbour-frame">
						<?php echo harbour_svg( $ride_rows, (string) $ride['name'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- harbour_svg() escapes every text node. ?>
					</div>
				<?php else : ?>
					<p class="sm-empty"><?php echo esc_html( harbour_story( array() ) ); ?></p>
				<?php endif; ?>
				<p class="sm-cal-note" id="scroll-meter-harbour-note" role="status"></p>
			</section>

			<section id="scroll-meter-ferry-card" class="sm-card"<?php pane_attr( 'share' ); ?> aria-labelledby="scroll-meter-ferry-card-title">
				<h2 id="scroll-meter-ferry-card-title"><?php esc_html_e( 'Night ferry', 'scroll-meter' ); ?></h2>
				<p class="sm-sub" id="scroll-meter-ferry-story"><?php echo esc_html( ferry_story( $ride_rows ) ); ?></p>
				<?php if ( $ride_rows ) : ?>
					<div class="sm-share-frame sm-ferry-frame">
						<?php echo ferry_svg( $ride_rows, (string) $ride['name'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- ferry_svg() escapes every text node. ?>
					</div>
				<?php else : ?>
					<p class="sm-empty"><?php echo esc_html( ferry_story( array() ) ); ?></p>
				<?php endif; ?>
				<p class="sm-cal-note" id="scroll-meter-ferry-note" role="status"></p>
			</section>
			</div>

			<?php render_depth_card( $row['depth'], (int) $row['hits'], 'scroll-meter-depth' ); ?>

			<section id="scroll-meter-hours" class="sm-card"<?php pane_attr( 'time' ); ?> data-sm-peak="<?php echo esc_attr( (string) $peak ); ?>" aria-labelledby="scroll-meter-hours-title">
				<h2 id="scroll-meter-hours-title"><?php esc_html_e( 'When they scroll', 'scroll-meter' ); ?></h2>
				<p class="sm-sub">
					<?php
					echo esc_html(
						sprintf(
							/* translators: %s: hour 0-23 in the site timezone */
							__( 'Peak hour (site timezone): %s:00. Counts pings, not people.', 'scroll-meter' ),
							number_format_i18n( $peak )
						)
					);
					?>
				</p>
				<?php echo hours_chart_svg( $row['hours'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG from integers. ?>
			</section>

			<section id="scroll-meter-dayparts" class="sm-card"<?php pane_attr( 'time' ); ?> aria-labelledby="scroll-meter-dayparts-title">
				<h2 id="scroll-meter-dayparts-title"><?php esc_html_e( 'Night, morning, afternoon, evening', 'scroll-meter' ); ?></h2>
				<p class="sm-sub"><?php esc_html_e( 'Same hour buckets, folded into four parts of the site timezone. Still pings, never people.', 'scroll-meter' ); ?></p>
				<ul class="sm-depth-list">
					<?php foreach ( daypart_keys() as $part ) : ?>
						<?php
						$share = daypart_share( $dayparts, $part );
						$item  = $dayparts[ $part ];
						?>
						<li data-sm-daypart="<?php echo esc_attr( $part ); ?>">
							<div class="sm-depth-top">
								<strong><?php echo esc_html( daypart_label( $part ) ); ?></strong>
								<span><?php echo esc_html( number_format_i18n( (int) $item['hits'] ) ); ?> · <?php echo esc_html( number_format_i18n( $share ) ); ?>%</span>
							</div>
							<?php echo landmark_track( (float) $share, 100.0 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- numeric width only. ?>
						</li>
					<?php endforeach; ?>
				</ul>
			</section>

			<div class="sm-pace-strip"<?php pane_attr( 'overview' ); ?>>
			<section id="scroll-meter-week" class="sm-card"<?php pane_attr( 'overview' ); ?> data-sm-delta="<?php echo esc_attr( (string) $week['delta'] ); ?>" aria-labelledby="scroll-meter-week-title">
				<h2 id="scroll-meter-week-title"><?php esc_html_e( 'This week versus last week', 'scroll-meter' ); ?></h2>
				<div class="sm-week">
					<div>
						<p class="sm-label"><?php esc_html_e( 'Last 7 days', 'scroll-meter' ); ?></p>
						<p class="sm-week-total" data-sm-week-this><?php echo esc_html( format_meters( px_to_meters( (float) $week['this'] ) ) ); ?></p>
					</div>
					<div>
						<p class="sm-label"><?php esc_html_e( 'The 7 days before', 'scroll-meter' ); ?></p>
						<p class="sm-week-total" data-sm-week-last><?php echo esc_html( format_meters( px_to_meters( (float) $week['last'] ) ) ); ?></p>
					</div>
					<p class="sm-week-delta" data-sm-week-delta>
						<?php
						echo esc_html(
							sprintf(
								/* translators: %s: signed percent change */
								__( '%s%% versus last week', 'scroll-meter' ),
								( $week['delta'] > 0 ? '+' : '' ) . number_format_i18n( $week['delta'] )
							)
						);
						?>
					</p>
				</div>
			</section>

			<section id="scroll-meter-next" class="sm-card"<?php pane_attr( 'overview' ); ?> data-sm-next="<?php echo esc_attr( $next['key'] ); ?>" aria-labelledby="scroll-meter-next-title">
				<h2 id="scroll-meter-next-title"><?php esc_html_e( 'Next landmark', 'scroll-meter' ); ?></h2>
				<?php if ( '' === $next['key'] ) : ?>
					<p class="sm-sub"><?php esc_html_e( 'They passed every landmark. Time to invent a taller mountain.', 'scroll-meter' ); ?></p>
				<?php else : ?>
					<p class="sm-next-line">
						<?php
						echo esc_html(
							sprintf(
								/* translators: 1: remaining distance, 2: landmark name */
								__( 'Still %1$s short of the %2$s.', 'scroll-meter' ),
								format_meters( $next['remain'] ),
								$next['label']
							)
						);
						?>
					</p>
					<?php
					$marks = landmarks();
					$goal  = isset( $marks[ $next['key'] ] ) ? (float) $marks[ $next['key'] ]['meters'] : 0.0;
					echo landmark_track( $meters, $goal ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- numeric width only.
					?>
				<?php endif; ?>
			</section>

			<section id="scroll-meter-forecast" class="sm-card"<?php pane_attr( 'overview' ); ?> data-sm-forecast="<?php echo esc_attr( $forecast['key'] ); ?>" aria-labelledby="scroll-meter-forecast-title">
				<h2 id="scroll-meter-forecast-title"><?php esc_html_e( 'At this week\'s pace', 'scroll-meter' ); ?></h2>
				<?php if ( $forecast['avg_px'] <= 0 ) : ?>
					<p class="sm-sub"><?php esc_html_e( 'Not enough scrolling this week to guess a landing date.', 'scroll-meter' ); ?></p>
				<?php elseif ( '' === $forecast['key'] ) : ?>
					<p class="sm-sub"><?php esc_html_e( 'They already passed every landmark. Invent a taller mountain.', 'scroll-meter' ); ?></p>
				<?php else : ?>
					<p class="sm-next-line" data-sm-forecast-days="<?php echo esc_attr( (string) $forecast['days'] ); ?>">
						<?php
						echo esc_html(
							sprintf(
								/* translators: 1: number of days, 2: landmark name */
								_n( '%1$s day to the %2$s', '%1$s days to the %2$s', (int) $forecast['days'], 'scroll-meter' ),
								number_format_i18n( (int) $forecast['days'] ),
								$forecast['label']
							)
						);
						?>
					</p>
					<p class="sm-sub" data-sm-forecast-pace>
						<?php
						echo esc_html(
							sprintf(
								/* translators: %s: formatted distance per day */
								__( '%s a day, from this week\'s moving days only.', 'scroll-meter' ),
								format_px( (float) $forecast['avg_px'] )
							)
						);
						?>
					</p>
				<?php endif; ?>
			</section>

			<section id="scroll-meter-quiet" class="sm-card"<?php pane_attr( 'overview' ); ?> data-sm-quiet-days="<?php echo esc_attr( (string) $quiet ); ?>" aria-labelledby="scroll-meter-quiet-title">
				<h2 id="scroll-meter-quiet-title"><?php esc_html_e( 'Quiet days', 'scroll-meter' ); ?></h2>
				<p class="sm-sub"><?php esc_html_e( 'Site-timezone days in the last thirty with no pixels at all. Still no people.', 'scroll-meter' ); ?></p>
				<p class="sm-next-line" data-sm-quiet-count>
					<?php
					echo esc_html(
						sprintf(
							/* translators: %s: number of quiet days */
							_n( '%s quiet day in the last 30', '%s quiet days in the last 30', $quiet, 'scroll-meter' ),
							number_format_i18n( $quiet )
						)
					);
					?>
				</p>
				<p class="sm-sub" data-sm-quiet-run="<?php echo esc_attr( (string) $quiet_run ); ?>">
					<?php
					echo esc_html(
						sprintf(
							/* translators: %s: consecutive quiet days ending today */
							_n( '%s-day quiet run ending today', '%s-day quiet run ending today', $quiet_run, 'scroll-meter' ),
							number_format_i18n( $quiet_run )
						)
					);
					?>
				</p>
			</section>

			<section id="scroll-meter-next-badge" class="sm-card"<?php pane_attr( 'overview' ); ?> data-sm-next-badge="<?php echo esc_attr( $badge['key'] ); ?>" aria-labelledby="scroll-meter-next-badge-title">
				<h2 id="scroll-meter-next-badge-title"><?php esc_html_e( 'Next badge', 'scroll-meter' ); ?></h2>
				<?php if ( '' === $badge['key'] ) : ?>
					<p class="sm-sub"><?php esc_html_e( 'Every badge is already lit. Invent a taller mountain.', 'scroll-meter' ); ?></p>
				<?php else : ?>
					<p class="sm-next-line" data-sm-next-badge-remain>
						<?php
						echo esc_html(
							sprintf(
								/* translators: 1: remaining distance, 2: badge name */
								__( 'Still %1$s short of %2$s.', 'scroll-meter' ),
								format_meters( (float) $badge['remain'] ),
								$badge['label']
							)
						);
						?>
					</p>
					<?php echo landmark_track( $meters, (float) $badge['need'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- numeric width only. ?>
				<?php endif; ?>
			</section>
			</div>

			<?php
			$cal_days = cal_days( $row['daily'] );
			$cal_now  = end( $cal_days );
			?>
			<section id="scroll-meter-cal" class="sm-card"<?php pane_attr( 'time' ); ?> aria-labelledby="scroll-meter-cal-title">
				<h2 id="scroll-meter-cal-title"><?php esc_html_e( 'Last thirty days', 'scroll-meter' ); ?></h2>
				<p class="sm-sub" id="scroll-meter-cal-story"><?php echo esc_html( cal_story( $cal_days ) ); ?></p>
				<?php echo cal_markup( $row['daily'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- cal_markup() escapes every text node. ?>
				<p class="sm-cal-note" id="scroll-meter-cal-note"><?php echo esc_html( is_array( $cal_now ) ? cal_note( $cal_now ) : '' ); ?></p>
			</section>

			<?php
			$year_cells = year_months( isset( $row['months'] ) ? $row['months'] : array() );
			$year_now   = end( $year_cells );
			?>
			<section id="scroll-meter-year" class="sm-card"<?php pane_attr( 'time' ); ?> aria-labelledby="scroll-meter-year-title">
				<h2 id="scroll-meter-year-title"><?php esc_html_e( 'Last twelve months', 'scroll-meter' ); ?></h2>
				<p class="sm-sub" id="scroll-meter-year-story"><?php echo esc_html( year_story( $year_cells ) ); ?></p>
				<?php echo year_markup( isset( $row['months'] ) ? $row['months'] : array() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- year_markup() escapes every text node. ?>
				<p class="sm-cal-note" id="scroll-meter-year-note"><?php echo esc_html( is_array( $year_now ) ? year_note( $year_now ) : '' ); ?></p>
			</section>

			<section id="scroll-meter-pace" class="sm-card"<?php pane_attr( 'posts' ); ?> data-sm-streak="<?php echo esc_attr( (string) $streak ); ?>" aria-labelledby="scroll-meter-pace-title">
				<h2 id="scroll-meter-pace-title"><?php esc_html_e( 'How they actually read', 'scroll-meter' ); ?></h2>
				<ul class="sm-depth-list">
					<?php foreach ( array( 'post', 'page' ) as $kind ) : ?>
						<li data-sm-kind="<?php echo esc_attr( $kind ); ?>">
							<div class="sm-depth-top">
								<strong><?php echo esc_html( kind_label( $kind ) ); ?></strong>
								<span><?php echo esc_html( format_px( (float) $kinds[ $kind ]['px'] ) ); ?></span>
							</div>
							<?php echo landmark_track( (float) $kinds[ $kind ]['px'], max( 1.0, (float) $row['total_px'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- numeric width only. ?>
						</li>
					<?php endforeach; ?>
				</ul>
				<p class="sm-pace-line" id="scroll-meter-streak">
					<?php
					echo esc_html(
						sprintf(
							/* translators: %s: number of consecutive days */
							_n( '%s-day streak of any scrolling', '%s-day streak of any scrolling', $streak, 'scroll-meter' ),
							number_format_i18n( $streak )
						)
					);
					?>
				</p>
				<?php if ( $busy['day'] ) : ?>
					<p class="sm-sub" id="scroll-meter-busy" data-sm-busy="<?php echo esc_attr( $busy['day'] ); ?>">
						<?php
						echo esc_html(
							sprintf(
								/* translators: 1: date, 2: distance */
								__( 'Busiest day: %1$s (%2$s).', 'scroll-meter' ),
								$busy['day'],
								format_px( (float) $busy['px'] )
							)
						);
						?>
					</p>
				<?php endif; ?>
				<ul class="sm-depth-list">
					<li data-sm-mix="bounce">
						<div class="sm-depth-top">
							<strong><?php esc_html_e( 'Bounced before a glance', 'scroll-meter' ); ?></strong>
							<span><?php echo esc_html( number_format_i18n( $mix['bounce'] ) ); ?></span>
						</div>
					</li>
					<li data-sm-mix="ending">
						<div class="sm-depth-top">
							<strong><?php esc_html_e( 'Reached the ending', 'scroll-meter' ); ?></strong>
							<span><?php echo esc_html( number_format_i18n( $mix['ending'] ) ); ?></span>
						</div>
					</li>
				</ul>
			</section>

			<section id="scroll-meter-weekdays" class="sm-card"<?php pane_attr( 'time' ); ?> aria-labelledby="scroll-meter-weekdays-title">
				<h2 id="scroll-meter-weekdays-title"><?php esc_html_e( 'Which day of the week', 'scroll-meter' ); ?></h2>
				<p class="sm-sub"><?php esc_html_e( 'Site timezone. Pixels and pings, never people.', 'scroll-meter' ); ?></p>
				<ul class="sm-weekdays">
					<?php for ( $weekday = 0; $weekday < 7; $weekday++ ) : ?>
						<?php
						$share = weekday_share( $weekdays, $weekday );
						$item  = $weekdays[ $weekday ];
						?>
						<li data-sm-weekday="<?php echo esc_attr( (string) $weekday ); ?>">
							<span class="sm-weekday-bar" aria-hidden="true">
								<span class="sm-weekday-fill" style="height: <?php echo esc_attr( (string) ( $share > 0 ? max( 8, $share ) : 0 ) ); ?>%"></span>
							</span>
							<strong><?php echo esc_html( weekday_label( $weekday ) ); ?></strong>
							<span><?php echo esc_html( format_px( (float) $item['px'] ) ); ?></span>
						</li>
					<?php endfor; ?>
				</ul>
			</section>

			<section id="scroll-meter-abandoned" class="sm-card"<?php pane_attr( 'posts' ); ?> aria-labelledby="scroll-meter-abandoned-title">
				<h2 id="scroll-meter-abandoned-title"><?php esc_html_e( 'Started, rarely finished', 'scroll-meter' ); ?></h2>
				<p class="sm-sub"><?php esc_html_e( 'At least two pings, and fewer than half of them reached the ending.', 'scroll-meter' ); ?></p>
				<?php if ( ! $left ) : ?>
					<p class="sm-empty"><?php esc_html_e( 'Every tracked post is finishing at a respectable rate. Suspicious.', 'scroll-meter' ); ?></p>
				<?php else : ?>
					<ol class="sm-board">
						<?php foreach ( $left as $item ) : ?>
							<li class="sm-row" data-sm-abandoned="<?php echo esc_attr( (string) $item['id'] ); ?>">
								<a href="<?php echo esc_url( $item['url'] ); ?>"><?php echo esc_html( $item['title'] ); ?></a>
								<span>
									<?php
									echo esc_html(
										sprintf(
											/* translators: %s: percent of pings that reached the end */
											__( '%s%% finished', 'scroll-meter' ),
											number_format_i18n( (int) $item['ending'] )
										)
									);
									?>
								</span>
							</li>
						<?php endforeach; ?>
					</ol>
				<?php endif; ?>
			</section>

			<section id="scroll-meter-finishers" class="sm-card"<?php pane_attr( 'posts' ); ?> aria-labelledby="scroll-meter-finishers-title">
				<h2 id="scroll-meter-finishers-title"><?php esc_html_e( 'They actually finished', 'scroll-meter' ); ?></h2>
				<p class="sm-sub"><?php esc_html_e( 'At least two pings, and at least half of them reached the ending.', 'scroll-meter' ); ?></p>
				<?php if ( ! $done ) : ?>
					<p class="sm-empty"><?php esc_html_e( 'Nobody has finished a post often enough to brag. Keep scrolling.', 'scroll-meter' ); ?></p>
				<?php else : ?>
					<ol class="sm-board">
						<?php foreach ( $done as $item ) : ?>
							<li class="sm-row" data-sm-finisher="<?php echo esc_attr( (string) $item['id'] ); ?>">
								<a href="<?php echo esc_url( $item['url'] ); ?>"><?php echo esc_html( $item['title'] ); ?></a>
								<span>
									<?php
									echo esc_html(
										sprintf(
											/* translators: %s: percent of pings that reached the end */
											__( '%s%% finished', 'scroll-meter' ),
											number_format_i18n( (int) $item['ending'] )
										)
									);
									?>
								</span>
							</li>
						<?php endforeach; ?>
					</ol>
				<?php endif; ?>
			</section>

			<section id="scroll-meter-topics" class="sm-card"<?php pane_attr( 'posts' ); ?> aria-labelledby="scroll-meter-topics-title">
				<h2 id="scroll-meter-topics-title"><?php esc_html_e( 'Which shelves they climbed', 'scroll-meter' ); ?></h2>
				<p class="sm-sub" id="scroll-meter-topics-story"><?php echo esc_html( topic_story( $topics ) ); ?></p>
				<?php if ( ! $topics ) : ?>
					<p class="sm-empty"><?php esc_html_e( 'No categories on scrolled posts yet.', 'scroll-meter' ); ?></p>
				<?php else : ?>
					<ul class="sm-depth-list">
						<?php foreach ( $topics as $item ) : ?>
							<li>
								<button type="button" class="sm-topic" data-sm-topic="<?php echo esc_attr( (string) $item['id'] ); ?>" data-sm-topic-note="<?php echo esc_attr( topic_note( $item ) ); ?>">
									<div class="sm-depth-top">
										<strong><?php echo esc_html( $item['name'] ); ?></strong>
										<span><?php echo esc_html( format_px( (float) $item['px'] ) ); ?></span>
									</div>
									<?php echo landmark_track( (float) $item['px'], max( 1.0, (float) $row['total_px'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- numeric width only. ?>
								</button>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
				<p class="sm-cal-note" id="scroll-meter-topics-note" role="status"></p>
			</section>

			<section id="scroll-meter-written" class="sm-card"<?php pane_attr( 'posts' ); ?> aria-labelledby="scroll-meter-written-title">
				<h2 id="scroll-meter-written-title"><?php esc_html_e( 'How old was the writing', 'scroll-meter' ); ?></h2>
				<p class="sm-sub" id="scroll-meter-written-story"><?php echo esc_html( written_story( $written ) ); ?></p>
				<ul class="sm-depth-list">
					<?php foreach ( $written as $item ) : ?>
						<li>
							<button type="button" class="sm-topic" data-sm-written="<?php echo esc_attr( (string) $item['key'] ); ?>" data-sm-written-note="<?php echo esc_attr( written_note( $item ) ); ?>">
								<div class="sm-depth-top">
									<strong><?php echo esc_html( $item['name'] ); ?></strong>
									<span><?php echo esc_html( format_px( (float) $item['px'] ) ); ?></span>
								</div>
								<?php echo landmark_track( (float) $item['px'], max( 1.0, (float) $row['total_px'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- numeric width only. ?>
							</button>
						</li>
					<?php endforeach; ?>
				</ul>
				<p class="sm-cal-note" id="scroll-meter-written-note" role="status"></p>
			</section>

			<section id="scroll-meter-plot" class="sm-card"<?php pane_attr( 'posts' ); ?> aria-labelledby="scroll-meter-plot-title">
				<h2 id="scroll-meter-plot-title"><?php esc_html_e( 'Words versus metres', 'scroll-meter' ); ?></h2>
				<p class="sm-sub" id="scroll-meter-plot-story"><?php echo esc_html( plot_story( $plot ) ); ?></p>
				<?php if ( ! $plot ) : ?>
					<p class="sm-empty"><?php esc_html_e( 'No scrolled writing to plot yet.', 'scroll-meter' ); ?></p>
				<?php else : ?>
					<?php echo plot_svg( $plot ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- plot_svg() escapes every text node. ?>
				<?php endif; ?>
				<p class="sm-cal-note" id="scroll-meter-plot-note" role="status"></p>
			</section>

			<section id="scroll-meter-lab" class="sm-card"<?php pane_attr( 'posts' ); ?> aria-labelledby="scroll-meter-lab-title">
				<h2 id="scroll-meter-lab-title"><?php esc_html_e( 'Reading experiments', 'scroll-meter' ); ?></h2>
				<p class="sm-sub" id="scroll-meter-lab-story"><?php echo esc_html( lab_story( $lab_rows ) ); ?></p>
				<?php if ( $lab_rows ) : ?>
					<?php echo lab_markup( $lab_rows ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- lab_markup() escapes every text node. ?>
				<?php endif; ?>
				<p class="sm-cal-note" id="scroll-meter-lab-note" role="status"></p>
			</section>

			<section id="scroll-meter-line" class="sm-card"<?php pane_attr( 'posts' ); ?> aria-labelledby="scroll-meter-line-title">
				<h2 id="scroll-meter-line-title"><?php esc_html_e( 'Next stop', 'scroll-meter' ); ?></h2>
				<p class="sm-sub" id="scroll-meter-line-story"><?php echo esc_html( line_story( $line_rows ) ); ?></p>
				<?php if ( $line_rows ) : ?>
					<?php echo line_markup( $line_rows ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- line_markup() escapes every text node. ?>
				<?php endif; ?>
				<p class="sm-cal-note" id="scroll-meter-line-note" role="status"></p>
			</section>

			<section id="scroll-meter-ride-board" class="sm-card"<?php pane_attr( 'posts' ); ?> aria-labelledby="scroll-meter-ride-board-title">
				<h2 id="scroll-meter-ride-board-title"><?php esc_html_e( 'Night ride', 'scroll-meter' ); ?></h2>
				<p class="sm-sub" id="scroll-meter-ride-story"><?php echo esc_html( ride_story( $ride_rows ) ); ?></p>
				<?php if ( $ride_rows ) : ?>
					<?php echo ride_markup( $ride_rows ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- ride_markup() escapes every text node. ?>
				<?php endif; ?>
				<p class="sm-cal-note" id="scroll-meter-ride-note" role="status"></p>
			</section>

			<section id="scroll-meter-ferry-board" class="sm-card"<?php pane_attr( 'posts' ); ?> aria-labelledby="scroll-meter-ferry-board-title">
				<h2 id="scroll-meter-ferry-board-title"><?php esc_html_e( 'Night ferry', 'scroll-meter' ); ?></h2>
				<p class="sm-sub" id="scroll-meter-ferry-board-story"><?php echo esc_html( ferry_story( $ride_rows ) ); ?></p>
				<?php if ( $ride_rows ) : ?>
					<?php echo ferry_markup( ferry_board() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- ferry_markup() escapes every text node. ?>
				<?php endif; ?>
				<p class="sm-cal-note" id="scroll-meter-ferry-board-note" role="status"></p>
			</section>

			<section id="scroll-meter-silent" class="sm-card"<?php pane_attr( 'posts' ); ?> aria-labelledby="scroll-meter-silent-title">
				<h2 id="scroll-meter-silent-title"><?php esc_html_e( 'Published, never travelled', 'scroll-meter' ); ?></h2>
				<p class="sm-sub" id="scroll-meter-silent-story"><?php echo esc_html( silent_story( $silent ) ); ?></p>
				<?php if ( $silent ) : ?>
					<?php echo silent_markup( $silent ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- silent_markup() escapes every text node. ?>
				<?php endif; ?>
				<p class="sm-cal-note" id="scroll-meter-silent-note" role="status"></p>
			</section>

			<section id="scroll-meter-stick" class="sm-card"<?php pane_attr( 'posts' ); ?> aria-labelledby="scroll-meter-stick-title">
				<h2 id="scroll-meter-stick-title"><?php esc_html_e( 'How far each ping travelled', 'scroll-meter' ); ?></h2>
				<p class="sm-sub" id="scroll-meter-stick-story"><?php echo esc_html( stick_story( $stick ) ); ?></p>
				<?php if ( $stick ) : ?>
					<?php echo stick_markup( $stick ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- stick_markup() escapes every text node. ?>
				<?php endif; ?>
				<p class="sm-cal-note" id="scroll-meter-stick-note" role="status"></p>
			</section>

			<section id="scroll-meter-dense" class="sm-card"<?php pane_attr( 'posts' ); ?> aria-labelledby="scroll-meter-dense-title">
				<h2 id="scroll-meter-dense-title"><?php esc_html_e( 'Metres packed into the writing', 'scroll-meter' ); ?></h2>
				<p class="sm-sub" id="scroll-meter-dense-story"><?php echo esc_html( density_story( $dense ) ); ?></p>
				<?php if ( $dense ) : ?>
					<?php echo density_markup( $dense ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- density_markup() escapes every text node. ?>
				<?php endif; ?>
				<p class="sm-cal-note" id="scroll-meter-dense-note" role="status"></p>
			</section>

			<section id="scroll-meter-funnel" class="sm-card"<?php pane_attr( 'posts' ); ?> aria-labelledby="scroll-meter-funnel-title">
				<h2 id="scroll-meter-funnel-title"><?php esc_html_e( 'How far the writing goes', 'scroll-meter' ); ?></h2>
				<p class="sm-sub" id="scroll-meter-funnel-story"><?php echo esc_html( funnel_story( $funnel ) ); ?></p>
				<?php echo funnel_markup( $funnel ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- funnel_markup() escapes every text node. ?>
				<p class="sm-cal-note" id="scroll-meter-funnel-note" role="status"></p>
			</section>

			<section id="scroll-meter-authors" class="sm-card"<?php pane_attr( 'posts' ); ?> aria-labelledby="scroll-meter-authors-title">
				<h2 id="scroll-meter-authors-title"><?php esc_html_e( 'Who they scrolled', 'scroll-meter' ); ?></h2>
				<p class="sm-sub"><?php esc_html_e( 'Post authors, not visitors. The byline of the writing people actually travelled.', 'scroll-meter' ); ?></p>
				<?php if ( ! $writers ) : ?>
					<p class="sm-empty"><?php esc_html_e( 'No authored posts have been scrolled yet.', 'scroll-meter' ); ?></p>
				<?php else : ?>
					<ul class="sm-depth-list">
						<?php foreach ( $writers as $item ) : ?>
							<li data-sm-author="<?php echo esc_attr( (string) $item['id'] ); ?>">
								<div class="sm-depth-top">
									<strong><?php echo esc_html( '' !== $item['name'] ? $item['name'] : (string) $item['id'] ); ?></strong>
									<span><?php echo esc_html( format_px( (float) $item['px'] ) ); ?></span>
								</div>
								<?php echo landmark_track( (float) $item['px'], max( 1.0, (float) $row['total_px'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- numeric width only. ?>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</section>

			<section id="scroll-meter-skips" class="sm-card"<?php pane_attr( 'posts' ); ?> aria-labelledby="scroll-meter-skips-title">
				<h2 id="scroll-meter-skips-title"><?php esc_html_e( 'Quiet refusals', 'scroll-meter' ); ?></h2>
				<p class="sm-sub"><?php esc_html_e( 'How often the meter stayed silent. Counts only — never who was skipped.', 'scroll-meter' ); ?></p>
				<ul class="sm-depth-list">
					<?php foreach ( skip_keys() as $reason ) : ?>
						<li data-sm-skip="<?php echo esc_attr( $reason ); ?>">
							<div class="sm-depth-top">
								<strong><?php echo esc_html( skip_label( $reason ) ); ?></strong>
								<span><?php echo esc_html( number_format_i18n( (int) $skips[ $reason ] ) ); ?></span>
							</div>
						</li>
					<?php endforeach; ?>
				</ul>
			</section>

			<section id="scroll-meter-lengths" class="sm-card"<?php pane_attr( 'posts' ); ?> aria-labelledby="scroll-meter-lengths-title">
				<h2 id="scroll-meter-lengths-title"><?php esc_html_e( 'How long was the writing', 'scroll-meter' ); ?></h2>
				<p class="sm-sub"><?php esc_html_e( 'Word count of the post, never of the visitor. Short notes, essays, and the novels.', 'scroll-meter' ); ?></p>
				<ul class="sm-depth-list">
					<?php foreach ( length_keys() as $bucket ) : ?>
						<?php
						$item  = $lengths[ $bucket ];
						$share = length_finish( $item );
						?>
						<li data-sm-length="<?php echo esc_attr( $bucket ); ?>">
							<div class="sm-depth-top">
								<strong><?php echo esc_html( length_label( $bucket ) ); ?></strong>
								<span><?php echo esc_html( format_px( (float) $item['px'] ) ); ?> · <?php echo esc_html( number_format_i18n( $share ) ); ?>%</span>
							</div>
							<?php echo landmark_track( (float) $share, 100.0 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- numeric width only. ?>
						</li>
					<?php endforeach; ?>
				</ul>
			</section>

			<section id="scroll-meter-viewports" class="sm-card"<?php pane_attr( 'posts' ); ?> aria-labelledby="scroll-meter-viewports-title">
				<h2 id="scroll-meter-viewports-title"><?php esc_html_e( 'Where the thumbs live', 'scroll-meter' ); ?></h2>
				<p class="sm-sub"><?php esc_html_e( 'CSS innerWidth buckets only. No user-agent, no device model.', 'scroll-meter' ); ?></p>
				<ul class="sm-depth-list">
					<?php foreach ( viewport_keys() as $bucket ) : ?>
						<?php
						$share = viewport_share( $viewports, $bucket );
						$item  = $viewports[ $bucket ];
						?>
						<li data-sm-viewport="<?php echo esc_attr( $bucket ); ?>">
							<div class="sm-depth-top">
								<strong><?php echo esc_html( viewport_label( $bucket ) ); ?></strong>
								<span><?php echo esc_html( format_px( (float) $item['px'] ) ); ?> · <?php echo esc_html( number_format_i18n( $share ) ); ?>%</span>
							</div>
							<?php echo landmark_track( (float) $share, 100.0 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- numeric width only. ?>
						</li>
					<?php endforeach; ?>
				</ul>
			</section>

			<div class="sm-grid">
				<section id="scroll-meter-chart" class="sm-card"<?php pane_attr( 'time' ); ?> aria-labelledby="scroll-meter-chart-title">
					<h2 id="scroll-meter-chart-title"><?php esc_html_e( 'Last two weeks', 'scroll-meter' ); ?></h2>
					<?php echo daily_chart_svg( $row['daily'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG from integers. ?>
				</section>

				<section id="scroll-meter-badges" class="sm-card"<?php pane_attr( 'overview' ); ?> aria-labelledby="scroll-meter-badges-title">
					<h2 id="scroll-meter-badges-title"><?php esc_html_e( 'Milestones', 'scroll-meter' ); ?></h2>
					<ul class="sm-badges">
						<?php foreach ( badges() as $key => $badge ) : ?>
							<?php $earned = $meters >= (float) $badge['meters']; ?>
							<li class="sm-badge<?php echo $earned ? ' is-on' : ''; ?>" data-sm-badge="<?php echo esc_attr( $key ); ?>" data-sm-on="<?php echo $earned ? '1' : '0'; ?>">
								<strong><?php echo esc_html( $badge['label'] ); ?></strong>
								<span><?php echo esc_html( $badge['hint'] ); ?></span>
							</li>
						<?php endforeach; ?>
					</ul>
				</section>
			</div>

			<section id="scroll-meter-board" class="sm-card" aria-labelledby="scroll-meter-board-title">
				<div class="sm-card-head">
					<h2 id="scroll-meter-board-title"><?php esc_html_e( 'Posts people actually finished scrolling', 'scroll-meter' ); ?></h2>
					<label class="sm-filter">
						<span class="screen-reader-text"><?php esc_html_e( 'Filter posts', 'scroll-meter' ); ?></span>
						<input id="scroll-meter-filter" type="search" autocomplete="off" placeholder="<?php esc_attr_e( 'Filter posts', 'scroll-meter' ); ?>">
					</label>
				</div>
				<?php if ( ! $board ) : ?>
					<p id="scroll-meter-empty" class="sm-empty" role="status"><?php esc_html_e( 'Nobody has scrolled a post yet. Publish something long and wait.', 'scroll-meter' ); ?></p>
				<?php else : ?>
					<ol class="sm-board">
						<?php foreach ( $board as $item ) : ?>
							<?php
							$heat = heat_rates( $item['depth'], (int) $item['hits'] );
							?>
							<li class="sm-row" data-sm-post="<?php echo esc_attr( (string) $item['id'] ); ?>" data-sm-lab="<?php echo post_has_lab( (int) $item['id'] ) ? '1' : '0'; ?>" data-sm-topics="<?php echo esc_attr( post_topic_attr( (int) $item['id'] ) ); ?>" data-sm-written="<?php echo esc_attr( post_written_bucket( (int) $item['id'] ) ); ?>" data-sm-depths="<?php echo esc_attr( funnel_attr( (int) $item['id'] ) ); ?>" data-sm-heat="1" data-sm-heat-25="<?php echo esc_attr( (string) $heat[25] ); ?>" data-sm-heat-50="<?php echo esc_attr( (string) $heat[50] ); ?>" data-sm-heat-75="<?php echo esc_attr( (string) $heat[75] ); ?>" data-sm-heat-100="<?php echo esc_attr( (string) $heat[100] ); ?>" data-sm-heat-title="<?php echo esc_attr( (string) $item['title'] ); ?>" data-sm-heat-story="<?php echo esc_attr( heat_story( $heat ) ); ?>">
								<a href="<?php echo esc_url( $item['url'] ); ?>"><?php echo esc_html( $item['title'] ); ?></a>
								<span class="sm-row-meta">
									<?php
									echo esc_html( format_px( (float) $item['px'] ) );
									echo ' · ';
									echo esc_html(
										sprintf(
											/* translators: %s: percent of pings that reached the end of this post */
											__( '%s%% finished', 'scroll-meter' ),
											number_format_i18n( depth_rate( $item['depth'], (int) $item['hits'], 100 ) )
										)
									);
									?>
								</span>
								<?php echo heat_strip_svg( $heat ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- heat_strip_svg() uses plugin colours and labels. ?>
							</li>
						<?php endforeach; ?>
					</ol>
					<p id="scroll-meter-board-empty" class="sm-empty" hidden role="status"><?php esc_html_e( 'No posts match that filter.', 'scroll-meter' ); ?></p>
				<?php endif; ?>
			</section>

			<?php render_heat_card( $board ); ?>

			<?php if ( can_manage() ) : ?>
				<section id="scroll-meter-settings" class="sm-card"<?php pane_attr( 'share' ); ?> aria-labelledby="scroll-meter-settings-title">
					<h2 id="scroll-meter-settings-title"><?php esc_html_e( 'Front-end extras', 'scroll-meter' ); ?></h2>
					<p class="sm-sub"><?php esc_html_e( 'Optional notes on the public page. All are off by default, and none of them store a visitor.', 'scroll-meter' ); ?></p>
					<form method="post" action="">
						<?php wp_nonce_field( 'scroll_meter_settings' ); ?>
						<label class="sm-switch" for="scroll-meter-toast">
							<input id="scroll-meter-toast" name="scroll_meter_toast" type="checkbox" value="1" <?php checked( $settings['toast'] ); ?>>
							<span><?php esc_html_e( 'Show visitors how far they scrolled', 'scroll-meter' ); ?></span>
						</label>
						<label class="sm-switch" for="scroll-meter-reading">
							<input id="scroll-meter-reading" name="scroll_meter_progress" type="checkbox" value="1" <?php checked( $settings['progress'] ); ?>>
							<span><?php esc_html_e( 'Show one page map: remaining metres, heading jumps, a local continue button, a boarding pass at the ending, and this post’s stored mileage when that extra is on. Off by default. The progress bar lives in the map. The place stays in this browser only.', 'scroll-meter' ); ?></span>
						</label>
						<label class="sm-switch" for="scroll-meter-tall">
							<input id="scroll-meter-tall" name="scroll_meter_tall" type="checkbox" value="1" <?php checked( $settings['tall'] ); ?>>
							<span><?php esc_html_e( 'Show how tall this page is, in CSS meters', 'scroll-meter' ); ?></span>
						</label>
						<label class="sm-switch" for="scroll-meter-badge">
							<input id="scroll-meter-badge" name="scroll_meter_badge" type="checkbox" value="1" <?php checked( $settings['badge'] ); ?>>
							<span><?php esc_html_e( 'Show how far this post has already been travelled. Totals only.', 'scroll-meter' ); ?></span>
						</label>
						<button id="scroll-meter-save" class="sm-save" type="submit" name="scroll_meter_save" value="1"><?php esc_html_e( 'Save', 'scroll-meter' ); ?></button>
					</form>
				</section>

				<section id="scroll-meter-ride-form" class="sm-card"<?php pane_attr( 'share' ); ?> aria-labelledby="scroll-meter-ride-form-title">
					<h2 id="scroll-meter-ride-form-title"><?php esc_html_e( 'Compose the night ride', 'scroll-meter' ); ?></h2>
					<p class="sm-sub"><?php esc_html_e( 'Name a line of up to eight published posts. Visitors on those pages see the stations. A finish stamps this browser, lights a star, and lights a dock. The last station is the harbour. The boarding pass uses the next station when no per-post next stop is set.', 'scroll-meter' ); ?></p>
					<form method="post" action="">
						<?php wp_nonce_field( 'scroll_meter_ride' ); ?>
						<label class="sm-box-lab" for="scroll-meter-ride-name">
							<span><?php esc_html_e( 'Ride name', 'scroll-meter' ); ?></span>
							<input id="scroll-meter-ride-name" name="scroll_meter_ride_name" type="text" maxlength="<?php echo esc_attr( (string) RIDE_NAME ); ?>" value="<?php echo esc_attr( (string) $ride['name'] ); ?>">
						</label>
						<label class="sm-box-lab" for="scroll-meter-ride-pitch">
							<span><?php esc_html_e( 'One-line pitch', 'scroll-meter' ); ?></span>
							<input id="scroll-meter-ride-pitch" name="scroll_meter_ride_pitch" type="text" maxlength="<?php echo esc_attr( (string) RIDE_PITCH ); ?>" value="<?php echo esc_attr( (string) $ride['pitch'] ); ?>">
						</label>
						<ol class="sm-ride-picks">
							<?php
							$picks = ride_choices();
							for ( $slot = 0; $slot < RIDE_MAX; $slot++ ) :
								$current = isset( $ride['stops'][ $slot ] ) ? (int) $ride['stops'][ $slot ] : 0;
								$field   = 'scroll-meter-ride-stop-' . (string) ( $slot + 1 );
								?>
								<li>
									<label class="sm-box-lab" for="<?php echo esc_attr( $field ); ?>">
										<span>
											<?php
											echo esc_html(
												sprintf(
													/* translators: %s: station number */
													__( 'Station %s', 'scroll-meter' ),
													number_format_i18n( $slot + 1 )
												)
											);
											?>
										</span>
										<select id="<?php echo esc_attr( $field ); ?>" name="scroll_meter_ride_stop[]">
											<option value="0"><?php esc_html_e( 'Empty', 'scroll-meter' ); ?></option>
											<?php foreach ( $picks as $choice ) : ?>
												<option value="<?php echo esc_attr( (string) (int) $choice['id'] ); ?>" <?php selected( $current, (int) $choice['id'] ); ?>><?php echo esc_html( (string) $choice['title'] ); ?></option>
											<?php endforeach; ?>
										</select>
									</label>
								</li>
							<?php endfor; ?>
						</ol>
						<button id="scroll-meter-ride-save" class="sm-save" type="submit" name="scroll_meter_ride_save" value="1"><?php esc_html_e( 'Save the ride', 'scroll-meter' ); ?></button>
					</form>
				</section>
			<?php endif; ?>
		</div>
	</div>
	<?php
}

/**
 * Static mark for the header. Not user content.
 */
function mark_svg(): string {
	return '<svg class="sm-logo" viewBox="0 0 48 48" width="48" height="48" aria-hidden="true" focusable="false"><defs><linearGradient id="smGrad" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#2ee6c8"/><stop offset="1" stop-color="#ffb020"/></linearGradient></defs><rect width="48" height="48" rx="16" fill="#10182a"/><path d="M10 34c6-12 10-18 14-18s8 10 14 18" fill="none" stroke="url(#smGrad)" stroke-width="3" stroke-linecap="round"/><circle cx="24" cy="14" r="3.2" fill="#2ee6c8"/></svg>';
}

/**
 * Ring around the interest score. Stroke length is computed from the integer.
 *
 * @param int $index 0–100.
 */
function interest_ring_svg( int $index ): string {
	$index = max( 0, min( 100, $index ) );
	$c     = 2 * M_PI * 18;
	$dash  = $c * ( $index / 100 );
	$gap   = $c - $dash;
	return sprintf(
		'<svg class="sm-ring" viewBox="0 0 48 48" width="104" height="104" aria-hidden="true"><circle class="sm-ring-track" cx="24" cy="24" r="18" fill="none" stroke="rgba(255,255,255,.14)" stroke-width="5"/><circle class="sm-ring-value" cx="24" cy="24" r="18" fill="none" stroke="#2ee6c8" stroke-width="5" stroke-linecap="round" stroke-dasharray="%s %s" transform="rotate(-90 24 24)"/></svg>',
		esc_attr( number_format( $dash, 2, '.', '' ) ),
		esc_attr( number_format( $gap, 2, '.', '' ) )
	);
}

/**
 * Compact fourteen-day sparkline for the hero. Totals only, never people.
 *
 * @param array<string, int> $daily Day => pixels.
 */
function spark_svg( array $daily ): string {
	$days = array();
	$now  = time();
	for ( $i = 13; $i >= 0; $i-- ) {
		$key    = wp_date( 'Y-m-d', $now - ( $i * DAY_IN_SECONDS ) );
		$days[] = isset( $daily[ $key ] ) ? (int) $daily[ $key ] : 0;
	}
	$max = 1;
	foreach ( $days as $px ) {
		if ( $px > $max ) {
			$max = $px;
		}
	}
	$width  = 280;
	$height = 56;
	$pad    = 6;
	$count  = count( $days );
	$span   = max( 1, $count - 1 );

	$inner = $width - ( 2 * $pad );

	$line = array();
	foreach ( $days as $i => $px ) {
		$x = $pad + ( ( $i / $span ) * $inner );
		$y = ( $height - 6 ) - ( ( $px / $max ) * ( $height - 12 ) );

		$line[] = number_format( $x, 2, '.', '' ) . ',' . number_format( $y, 2, '.', '' );
	}
	$points = implode( ' ', $line );
	$area   = (string) $pad . ',' . (string) $height . ' ' . $points . ' ' . (string) ( $width - $pad ) . ',' . (string) $height;
	return '<svg class="sm-spark-svg" id="scroll-meter-spark-svg" viewBox="0 0 280 56" width="100%" height="56" role="img"><title>' . esc_html__( 'Last fourteen days of scrolling', 'scroll-meter' ) . '</title><defs><linearGradient id="smSparkFill" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#2ee6c8" stop-opacity="0.38"/><stop offset="1" stop-color="#2ee6c8" stop-opacity="0"/></linearGradient></defs><polygon class="sm-spark-fill" points="' . esc_attr( $area ) . '" fill="url(#smSparkFill)"/><polyline class="sm-spark-line" points="' . esc_attr( $points ) . '" fill="none" stroke="#2ee6c8" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>';
}

/**
 * Progress track for one landmark. Width is a percentage of the landmark height.
 *
 * @param float $meters Total meters.
 * @param float $goal   Landmark meters.
 */
function landmark_track( float $meters, float $goal ): string {
	$pct = 0.0;
	if ( $goal > 0.0 ) {
		$pct = min( 100.0, ( $meters / $goal ) * 100.0 );
	}
	return sprintf(
		'<span class="sm-track" role="presentation"><span class="sm-track-fill" style="width:%s%%"></span></span>',
		esc_attr( number_format( $pct, 2, '.', '' ) )
	);
}

/**
 * SVG bar chart for the last 14 site-local days.
 *
 * @param array<string, int> $daily Day => pixels.
 */
function daily_chart_svg( array $daily ): string {
	$days = array();
	$now  = time();
	for ( $i = 13; $i >= 0; $i-- ) {
		$key          = wp_date( 'Y-m-d', $now - ( $i * DAY_IN_SECONDS ) );
		$days[ $key ] = isset( $daily[ $key ] ) ? (int) $daily[ $key ] : 0;
	}
	$max = 1;
	foreach ( $days as $px ) {
		if ( $px > $max ) {
			$max = $px;
		}
	}
	$width  = 640;
	$height = 160;
	$count  = count( $days );
	$slot   = $width / $count;
	$bar    = $slot * 0.62;
	$x      = ( $slot - $bar ) / 2;
	$parts  = array();
	foreach ( $days as $day => $px ) {
		$h       = ( $px / $max ) * 120;
		$y       = 132 - $h;
		$parts[] = sprintf(
			'<g><title>%s</title><rect class="sm-bar" x="%s" y="%s" width="%s" height="%s" rx="5"/></g>',
			esc_attr( $day . ' · ' . format_px( (float) $px ) ),
			esc_attr( number_format( $x, 2, '.', '' ) ),
			esc_attr( number_format( $y, 2, '.', '' ) ),
			esc_attr( number_format( $bar, 2, '.', '' ) ),
			esc_attr( number_format( max( $h, $px > 0 ? 4 : 0 ), 2, '.', '' ) )
		);
		$x      += $slot;
	}
	return '<svg class="sm-chart" id="scroll-meter-chart-svg" viewBox="0 0 640 160" width="100%" height="160" role="img"><title>' . esc_html__( 'Daily scroll distance', 'scroll-meter' ) . '</title><line x1="0" y1="132" x2="640" y2="132" stroke="rgba(255,255,255,0.12)" /><line x1="0" y1="72" x2="640" y2="72" stroke="rgba(255,255,255,0.06)" />' . implode( '', $parts ) . '</svg>';
}

/**
 * Twenty-four bars for hour-of-day ping counts.
 *
 * @param array<int, int> $hours Hour => pings.
 */
function hours_chart_svg( array $hours ): string {
	$hours = sanitize_hours( $hours );
	$max   = 1;
	foreach ( $hours as $n ) {
		if ( $n > $max ) {
			$max = $n;
		}
	}
	$peak  = peak_hour( $hours );
	$width = 640;
	$count = 24;
	$slot  = $width / $count;
	$bar   = $slot * 0.62;
	$x     = ( $slot - $bar ) / 2;
	$parts = array();
	foreach ( $hours as $hour => $n ) {
		$h       = ( $n / $max ) * 120;
		$y       = 132 - $h;
		$class   = ( (int) $hour === $peak && $n > 0 ) ? 'sm-bar sm-bar-peak' : 'sm-bar';
		$parts[] = sprintf(
			'<g><title>%s</title><rect class="%s" x="%s" y="%s" width="%s" height="%s" rx="3"/></g>',
			esc_attr( sprintf( '%02d:00 · %s', (int) $hour, number_format_i18n( (int) $n ) ) ),
			esc_attr( $class ),
			esc_attr( number_format( $x, 2, '.', '' ) ),
			esc_attr( number_format( $y, 2, '.', '' ) ),
			esc_attr( number_format( $bar, 2, '.', '' ) ),
			esc_attr( number_format( max( $h, $n > 0 ? 4 : 0 ), 2, '.', '' ) )
		);
		$x      += $slot;
	}
	return '<svg class="sm-chart" id="scroll-meter-hours-svg" viewBox="0 0 640 160" width="100%" height="160" role="img"><title>' . esc_html__( 'Pings by hour of day', 'scroll-meter' ) . '</title><line x1="0" y1="132" x2="640" y2="132" stroke="rgba(255,255,255,0.12)" />' . implode( '', $parts ) . '</svg>';
}

/**
 * Interactive reading heat for one post. Click a leaderboard row to switch.
 *
 * @param list<array{id: int, title: string, px: int, hits: int, depth: array<int, int>, url: string}> $board Leaderboard.
 */
function render_heat_card( array $board ): void {
	$first = $board ? $board[0] : array();
	$heat  = array();
	if ( $first ) {
		$heat = heat_rates( $first['depth'], (int) $first['hits'] );
	}
	$post_id = isset( $first['id'] ) ? (int) $first['id'] : 0;
	$title   = isset( $first['title'] ) ? (string) $first['title'] : '';
	?>
	<section id="scroll-meter-heat" class="sm-card" data-sm-heat-post="<?php echo esc_attr( (string) $post_id ); ?>" aria-labelledby="scroll-meter-heat-heading">
		<h2 id="scroll-meter-heat-heading"><?php esc_html_e( 'Reading heat', 'scroll-meter' ); ?></h2>
		<p class="sm-sub"><?php esc_html_e( 'Where pings go cold on one post. Totals only — click a row on the board. No visitors on this map.', 'scroll-meter' ); ?></p>
		<?php if ( ! $first ) : ?>
			<p class="sm-empty"><?php esc_html_e( 'No post has a heat map yet.', 'scroll-meter' ); ?></p>
		<?php else : ?>
			<?php
			$cold = true;
			foreach ( $heat as $rate ) {
				if ( (int) $rate > 0 ) {
					$cold = false;
					break;
				}
			}
			?>
			<p id="scroll-meter-heat-title" class="sm-heat-title"><?php echo esc_html( $title ); ?></p>
			<div id="scroll-meter-heat-strip" class="sm-heat-strip<?php echo $cold ? ' is-cold' : ''; ?>">
				<?php echo heat_strip_svg( $heat ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- heat_strip_svg() uses plugin colours and labels. ?>
			</div>
			<p id="scroll-meter-heat-story" class="sm-heat-story"><?php echo esc_html( heat_story( $heat ) ); ?></p>
			<ul class="sm-heat-legend">
				<?php foreach ( depth_steps() as $step ) : ?>
					<li data-sm-heat-step="<?php echo esc_attr( (string) $step ); ?>">
						<strong><?php echo esc_html( depth_label( $step ) ); ?></strong>
						<span data-sm-heat-rate="<?php echo esc_attr( (string) $step ); ?>"><?php echo esc_html( number_format_i18n( isset( $heat[ $step ] ) ? (int) $heat[ $step ] : 0 ) ); ?></span>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</section>
	<?php
}

/**
 * Four depth checkpoints as stacked rates.
 *
 * @param array<int, int> $buckets Counts per checkpoint.
 * @param int             $hits    Ping count.
 * @param string          $id      Section id.
 */
function render_depth_card( array $buckets, int $hits, string $id ): void {
	?>
	<section id="<?php echo esc_attr( $id ); ?>" class="sm-card sm-depth"<?php pane_attr( 'posts' ); ?> aria-labelledby="<?php echo esc_attr( $id ); ?>-title">
		<h2 id="<?php echo esc_attr( $id ); ?>-title"><?php esc_html_e( 'How far they actually read', 'scroll-meter' ); ?></h2>
		<p class="sm-sub"><?php esc_html_e( 'Each ping counts toward every checkpoint it reached. “The ending” is 98% of the page, so a sticky footer does not steal the last metre.', 'scroll-meter' ); ?></p>
		<ul class="sm-depth-list">
			<?php foreach ( depth_steps() as $step ) : ?>
				<?php $rate = depth_rate( $buckets, $hits, $step ); ?>
				<li class="sm-depth-row" data-sm-depth="<?php echo esc_attr( (string) $step ); ?>">
					<div class="sm-depth-top">
						<strong><?php echo esc_html( depth_label( $step ) ); ?></strong>
						<span>
							<?php
							echo esc_html(
								sprintf(
									/* translators: %s: percent of pings that reached this checkpoint */
									__( '%s%% of pings', 'scroll-meter' ),
									number_format_i18n( $rate )
								)
							);
							?>
						</span>
					</div>
					<?php echo landmark_track( (float) $rate, 100.0 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- numeric width only. ?>
				</li>
			<?php endforeach; ?>
		</ul>
	</section>
	<?php
}

/**
 * @param array<string, string> $columns List table columns.
 * @return array<string, string>
 */
function posts_columns( array $columns ): array {
	$columns['scroll_meter'] = __( 'Scroll', 'scroll-meter' );
	return $columns;
}

/**
 * Distance and finish rate on Posts and Pages.
 *
 * @param string $column  Column key.
 * @param int    $post_id Row.
 */
function posts_column( string $column, int $post_id ): void {
	if ( 'scroll_meter' !== $column ) {
		return;
	}
	if ( ! can_view() ) {
		return;
	}
	$px   = (int) get_post_meta( $post_id, META_PX, true );
	$hits = (int) get_post_meta( $post_id, META_HITS, true );
	if ( $px <= 0 ) {
		echo '<span class="sm-col-empty">' . esc_html__( 'No pings yet', 'scroll-meter' ) . '</span>';
		return;
	}
	echo '<span class="sm-col" data-sm-col="' . esc_attr( (string) $post_id ) . '">';
	echo '<strong>' . esc_html( format_px( (float) $px ) ) . '</strong>';
	echo '<span>' . esc_html(
		sprintf(
			/* translators: %s: percent of pings that reached the end of this post */
			__( '%s%% finished', 'scroll-meter' ),
			number_format_i18n( depth_rate( post_depth( $post_id ), $hits, 100 ) )
		)
	) . '</span>';
	echo '</span>';
}

/**
 * @param array<string, string> $columns Sortable columns.
 * @return array<string, string>
 */
function posts_sortable( array $columns ): array {
	$columns['scroll_meter'] = 'scroll_meter';
	return $columns;
}

/**
 * Sort the list table by stored pixels when the Scroll heading is clicked.
 *
 * @param \WP_Query $query Main admin query.
 */
function posts_orderby( \WP_Query $query ): void {
	if ( ! is_admin() || ! $query->is_main_query() ) {
		return;
	}
	if ( 'scroll_meter' !== $query->get( 'orderby' ) ) {
		return;
	}
	$query->set( 'meta_key', META_PX ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- list-table sort is a one-off admin query.
	$query->set( 'orderby', 'meta_value_num' );
}

/**
 * Side panel on posts and pages so editors see depth without leaving the editor.
 */
function register_metabox(): void {
	if ( ! can_view() ) {
		return;
	}
	foreach ( array( 'post', 'page' ) as $type ) {
		add_meta_box(
			'scroll-meter-metabox',
			__( 'Scroll Meter', 'scroll-meter' ),
			__NAMESPACE__ . '\\render_metabox',
			$type,
			'side',
			'default'
		);
	}
}

/**
 * @param \WP_Post $post Current post.
 */
function render_metabox( \WP_Post $post ): void {
	if ( ! can_view() ) {
		return;
	}
	$px    = (int) get_post_meta( $post->ID, META_PX, true );
	$hits  = (int) get_post_meta( $post->ID, META_HITS, true );
	$depth = post_depth( (int) $post->ID );
	?>
	<div id="scroll-meter-metabox-body" class="sm-box">
		<?php if ( current_user_can( 'edit_post', (int) $post->ID ) ) : ?>
			<?php wp_nonce_field( 'scroll_meter_pause_' . (int) $post->ID, 'scroll_meter_pause_nonce' ); ?>
			<label class="sm-box-pause" for="scroll-meter-pause">
				<input id="scroll-meter-pause" name="scroll_meter_pause" type="checkbox" value="1" <?php checked( post_is_paused( (int) $post->ID ) ); ?>>
				<span><?php esc_html_e( 'Do not measure this post. Visitors still see the local bar if it is on.', 'scroll-meter' ); ?></span>
			</label>
			<?php $lab = lab_get( (int) $post->ID ); ?>
			<label class="sm-box-pause" for="scroll-meter-lab-on">
				<input id="scroll-meter-lab-on" name="scroll_meter_lab_on" type="checkbox" value="1" <?php checked( ! empty( $lab['on'] ) ); ?>>
				<span><?php esc_html_e( 'Run a reading experiment. Visitors see one of two leads. Totals only — never who saw which.', 'scroll-meter' ); ?></span>
			</label>
			<label class="sm-box-lab" for="scroll-meter-lab-a">
				<span><?php esc_html_e( 'Version A', 'scroll-meter' ); ?></span>
				<textarea id="scroll-meter-lab-a" name="scroll_meter_lab_a" rows="3"><?php echo esc_textarea( (string) $lab['a'] ); ?></textarea>
			</label>
			<label class="sm-box-lab" for="scroll-meter-lab-b">
				<span><?php esc_html_e( 'Version B', 'scroll-meter' ); ?></span>
				<textarea id="scroll-meter-lab-b" name="scroll_meter_lab_b" rows="3"><?php echo esc_textarea( (string) $lab['b'] ); ?></textarea>
			</label>
			<?php $notes = notes_get( (int) $post->ID ); ?>
			<p class="sm-box-hits"><?php esc_html_e( 'Mile notes appear as the visitor crosses each depth. Local copy only — no extra beacon.', 'scroll-meter' ); ?></p>
			<?php foreach ( depth_steps() as $step ) : ?>
				<label class="sm-box-lab" for="scroll-meter-note-<?php echo esc_attr( (string) $step ); ?>">
					<span><?php echo esc_html( depth_label( $step ) ); ?></span>
					<input id="scroll-meter-note-<?php echo esc_attr( (string) $step ); ?>" name="scroll_meter_note_<?php echo esc_attr( (string) $step ); ?>" type="text" maxlength="<?php echo esc_attr( (string) NOTE_TEXT ); ?>" value="<?php echo esc_attr( (string) $notes[ $step ] ); ?>">
				</label>
			<?php endforeach; ?>
			<label class="sm-box-lab" for="scroll-meter-next-post">
				<span><?php esc_html_e( 'Next stop after they finish. The boarding pass links here. Editorial only.', 'scroll-meter' ); ?></span>
				<select id="scroll-meter-next-post" name="scroll_meter_next">
					<option value="0"><?php esc_html_e( 'End of the line', 'scroll-meter' ); ?></option>
					<?php foreach ( next_stop_choices( (int) $post->ID ) as $choice ) : ?>
						<option value="<?php echo esc_attr( (string) (int) $choice['id'] ); ?>" <?php selected( next_stop_id( (int) $post->ID ), (int) $choice['id'] ); ?>><?php echo esc_html( (string) $choice['title'] ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<p class="sm-box-hits" id="scroll-meter-lantern-meta">
				<?php esc_html_e( 'Finishing lights a star in this browser\'s night sky. The sky never leaves the visitor\'s machine.', 'scroll-meter' ); ?>
			</p>
			<?php
			$ride_at = ride_index( (int) $post->ID );
			if ( $ride_at >= 0 && ride_is_live() ) :
				$ride_now = ride_get();
				?>
				<p class="sm-box-hits" id="scroll-meter-ride-meta">
					<?php
					echo esc_html(
						sprintf(
							/* translators: 1: station number, 2: how many stations, 3: ride name */
							__( 'Station %1$s of %2$s on %3$s. Compose the ride on the Scroll Meter Share tab.', 'scroll-meter' ),
							number_format_i18n( $ride_at + 1 ),
							number_format_i18n( count( $ride_now['stops'] ) ),
							$ride_now['name']
						)
					);
					?>
				</p>
				<p class="sm-box-hits" id="scroll-meter-harbour-meta">
					<?php echo esc_html( harbour_meta_text( (int) $post->ID ) ); ?>
				</p>
				<p class="sm-box-hits" id="scroll-meter-ferry-meta">
					<?php echo esc_html( ferry_meta_text( (int) $post->ID ) ); ?>
				</p>
			<?php endif; ?>
			<?php if ( (int) $lab['a_hits'] + (int) $lab['b_hits'] > 0 ) : ?>
				<p class="sm-box-hits" data-sm-lab-score>
					<?php echo esc_html( lab_note( array_merge( $lab, array( 'title' => get_the_title( $post ) ) ) ) ); ?>
				</p>
			<?php endif; ?>
		<?php endif; ?>
		<p class="sm-box-total"><?php echo esc_html( format_meters( px_to_meters( (float) $px ) ) ); ?></p>
		<p class="sm-box-hits">
			<?php
			echo esc_html(
				sprintf(
					/* translators: %s: number of beacons */
					_n( '%s ping', '%s pings', $hits, 'scroll-meter' ),
					number_format_i18n( $hits )
				)
			);
			?>
		</p>
		<ul class="sm-box-depth">
			<?php foreach ( depth_steps() as $step ) : ?>
				<li data-sm-depth="<?php echo esc_attr( (string) $step ); ?>">
					<span><?php echo esc_html( depth_label( $step ) ); ?></span>
					<strong><?php echo esc_html( number_format_i18n( depth_rate( $depth, $hits, $step ) ) ); ?>%</strong>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php echo drop_atlas_html( heat_rates( $depth, $hits ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- drop_atlas_html() escapes its story and uses plugin colours. ?>
		<div class="sm-box-rewrite">
		<?php echo work_box_html( work_for_post( (int) $post->ID ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- work_box_html() escapes the rewrite line. ?>
		<?php echo brief_box_html( brief_for_post( (int) $post->ID ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- brief_box_html() escapes the rewrite line. ?>
		<?php echo desk_box_html( desk_for_post( (int) $post->ID ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- desk_box_html() escapes the heading line. ?>
		</div>
	</div>
	<?php
}

/**
 * Pause or resume the beacon for one post. Missing nonce leaves the flag alone.
 *
 * @param int      $post_id Post ID.
 * @param \WP_Post $post    Post.
 * @param bool     $update  Whether this is an existing post.
 */
function save_post_pause( $post_id, $post, $update ): void {
	unset( $update );
	$post_id = (int) $post_id;
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( wp_is_post_revision( $post_id ) ) {
		return;
	}
	if ( ! $post instanceof \WP_Post ) {
		return;
	}
	if ( ! in_array( $post->post_type, array( 'post', 'page' ), true ) ) {
		return;
	}
	if ( ! isset( $_POST['scroll_meter_pause_nonce'] ) ) {
		return;
	}
	$nonce = sanitize_text_field( wp_unslash( $_POST['scroll_meter_pause_nonce'] ) );
	if ( ! wp_verify_nonce( $nonce, 'scroll_meter_pause_' . $post_id ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$raw    = isset( $_POST['scroll_meter_pause'] ) ? sanitize_text_field( wp_unslash( $_POST['scroll_meter_pause'] ) ) : '';
	$paused = ( '1' === $raw );
	set_post_paused( $post_id, $paused );
	$lab_on = isset( $_POST['scroll_meter_lab_on'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['scroll_meter_lab_on'] ) );
	$lab_a  = isset( $_POST['scroll_meter_lab_a'] ) ? sanitize_textarea_field( wp_unslash( $_POST['scroll_meter_lab_a'] ) ) : '';
	$lab_b  = isset( $_POST['scroll_meter_lab_b'] ) ? sanitize_textarea_field( wp_unslash( $_POST['scroll_meter_lab_b'] ) ) : '';
	save_lab( $post_id, $lab_on, $lab_a, $lab_b );
	$notes = array();
	foreach ( depth_steps() as $step ) {
		$key            = 'scroll_meter_note_' . (string) $step;
		$notes[ $step ] = isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
	}
	save_notes( $post_id, $notes );
	$next_raw = isset( $_POST['scroll_meter_next'] ) ? absint( sanitize_text_field( wp_unslash( $_POST['scroll_meter_next'] ) ) ) : 0;
	save_next_stop( $post_id, $next_raw );
}
