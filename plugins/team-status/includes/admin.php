<?php
/**
 * Admin bar, dashboard widget, users column and assets.
 *
 * @package OneNight\TeamStatus
 */

namespace OneNight\TeamStatus;

defined( 'ABSPATH' ) || exit;

/**
 * Admin bar node id becomes #wp-admin-bar-team-status. top-secondary keeps it visible on a 390px screen.
 *
 * @param \WP_Admin_Bar $wp_admin_bar Admin bar.
 */
function add_admin_bar( $wp_admin_bar ): void {
	if ( ! is_admin() || ! current_user_can( 'edit_posts' ) ) {
		return;
	}

	$status = get_status( get_current_user_id() );
	$wp_admin_bar->add_node(
		array(
			'id'     => 'team-status',
			'parent' => 'top-secondary',
			'title'  => esc_html( $status['emoji'] . ' ' . $status['label'] ),
			'href'   => '#team-status-panel',
		)
	);
}

/**
 * Panel lives in the footer so #wpadminbar overflow rules cannot clip it.
 */
function render_panel(): void {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return;
	}

	$current = get_status( get_current_user_id() );
	?>
	<div id="team-status-panel" hidden>
		<div class="team-status-choices">
			<?php foreach ( statuses() as $key => $info ) : ?>
				<button
					type="button"
					data-team-status="<?php echo esc_attr( $key ); ?>"
					aria-pressed="<?php echo $key === $current['key'] ? 'true' : 'false'; ?>"
				>
					<?php echo esc_html( $info['emoji'] . ' ' . $info['label'] ); ?>
				</button>
			<?php endforeach; ?>
		</div>
		<p>
			<label for="team-status-note"><?php esc_html_e( 'Note', 'team-status' ); ?></label>
			<input
				type="text"
				id="team-status-note"
				maxlength="60"
				value="<?php echo esc_attr( $current['note'] ); ?>"
			/>
		</p>
		<p>
			<label for="team-status-minutes"><?php esc_html_e( 'Keep this status for', 'team-status' ); ?></label>
			<select id="team-status-minutes">
				<option value="0"><?php esc_html_e( 'Does not expire', 'team-status' ); ?></option>
				<option value="30"><?php esc_html_e( '30 minutes', 'team-status' ); ?></option>
				<option value="60"><?php esc_html_e( '1 hour', 'team-status' ); ?></option>
				<option value="240"><?php esc_html_e( '4 hours', 'team-status' ); ?></option>
			</select>
		</p>
		<p>
			<button type="button" id="team-status-save"><?php esc_html_e( 'Save', 'team-status' ); ?></button>
		</p>
		<p id="team-status-message" role="status"></p>
	</div>
	<?php
}

/**
 * Dashboard widget id is team_status_widget so tests can find #team_status_widget.
 */
function add_widget(): void {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return;
	}

	wp_add_dashboard_widget(
		'team_status_widget',
		__( 'Team Status', 'team-status' ),
		__NAMESPACE__ . '\\render_widget'
	);
}

/**
 * One row per teammate, with data-team-user and data-online for the live updater.
 */
function render_widget(): void {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return;
	}

	echo '<div class="team-status-list">';
	foreach ( team() as $person ) {
		printf(
			'<div data-team-user="%s" data-online="%s">',
			esc_attr( (string) $person['id'] ),
			$person['online'] ? '1' : '0'
		);
		echo '<span class="team-status-emoji">' . esc_html( $person['emoji'] ) . '</span> ';
		echo '<span class="team-status-name">' . esc_html( $person['name'] ) . '</span> ';
		echo '<span class="team-status-label">' . esc_html( $person['label'] ) . '</span> ';
		echo '<span class="team-status-note">' . esc_html( $person['note'] ) . '</span>';
		echo '</div>';
	}
	echo '</div>';
}

/**
 * @param array $columns Users table columns.
 * @return array
 */
function users_columns( $columns ) {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return $columns;
	}
	$columns['team_status'] = __( 'Status', 'team-status' );
	return $columns;
}

/**
 * @param string $output      Current column output.
 * @param string $column_name Column id.
 * @param int    $user_id     Row user ID.
 * @return string
 */
function users_column_content( $output, $column_name, $user_id ) {
	if ( 'team_status' !== $column_name || ! current_user_can( 'edit_posts' ) ) {
		return $output;
	}

	$status = get_status( (int) $user_id );
	return esc_html( $status['emoji'] . ' ' . $status['label'] );
}

/**
 * Scripts and styles only for participants, and only in wp-admin.
 */
function enqueue_assets(): void {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return;
	}

	$version = '1.0.0';
	$url     = plugins_url( 'assets/', PLUGIN_FILE );

	wp_enqueue_style(
		'team-status',
		$url . 'team-status.css',
		array(),
		$version
	);

	wp_enqueue_script(
		'team-status',
		$url . 'team-status.js',
		array( 'heartbeat' ),
		$version,
		true
	);

	wp_localize_script(
		'team-status',
		'teamStatusSettings',
		array(
			'statusUrl' => rest_url( 'team-status/v1/status' ),
			'nonce'     => wp_create_nonce( 'wp_rest' ),
			'saved'     => __( 'Status saved.', 'team-status' ),
			'failed'    => __( 'Could not save status.', 'team-status' ),
		)
	);
}

add_action( 'admin_bar_menu', __NAMESPACE__ . '\\add_admin_bar', 80 );
add_action( 'admin_footer', __NAMESPACE__ . '\\render_panel' );
add_action( 'wp_dashboard_setup', __NAMESPACE__ . '\\add_widget' );
add_action( 'admin_enqueue_scripts', __NAMESPACE__ . '\\enqueue_assets' );
add_filter( 'manage_users_columns', __NAMESPACE__ . '\\users_columns' );
add_filter( 'manage_users_custom_column', __NAMESPACE__ . '\\users_column_content', 10, 3 );
