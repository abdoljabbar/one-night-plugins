<?php
/**
 * Tools → Pocket Tools page.
 *
 * @package OneNight\PocketTools
 */

namespace OneNight\PocketTools;

defined( 'ABSPATH' ) || exit;

/**
 * Under Tools so it sits with the other utilities.
 */
function register_menu(): void {
	add_management_page(
		__( 'Pocket Tools', 'pocket-tools' ),
		__( 'Pocket Tools', 'pocket-tools' ),
		'upload_files',
		'pocket-tools',
		__NAMESPACE__ . '\\render_page'
	);
}

/**
 * @param string $hook Current admin page.
 */
function enqueue_admin( string $hook ): void {
	if ( 'tools_page_pocket-tools' !== $hook ) {
		return;
	}
	if ( ! can_view_page() ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_style(
		'pocket-tools-admin',
		plugins_url( 'assets/admin.css', PLUGIN_FILE ),
		array(),
		VERSION
	);
	wp_enqueue_script(
		'pocket-tools-admin',
		plugins_url( 'assets/admin.js', PLUGIN_FILE ),
		array(),
		VERSION,
		true
	);
	wp_localize_script(
		'pocket-tools-admin',
		'pocketTools',
		array(
			'rest'      => esc_url_raw( rest_url( REST_NS ) ),
			'nonce'     => wp_create_nonce( 'wp_rest' ),
			'canCron'   => can_manage(),
			'tools'     => tools_payload(),
			'favorites' => favorites(),
			'strings'   => array(
				'copied'        => __( 'Copied', 'pocket-tools' ),
				'failed'        => __( 'That did not work.', 'pocket-tools' ),
				'pick'          => __( 'Choose image', 'pocket-tools' ),
				'done'          => __( 'Saved to the Media Library', 'pocket-tools' ),
				'emptyQr'       => __( 'Type something to encode.', 'pocket-tools' ),
				'saveAlt'       => __( 'Save alt', 'pocket-tools' ),
				'saved'         => __( 'Saved', 'pocket-tools' ),
				'noAlt'         => __( 'Every recent image already has alternative text. Nice.', 'pocket-tools' ),
				'altNeed'       => __( 'Write a short description first.', 'pocket-tools' ),
				'openMedia'     => __( 'Open in Media', 'pocket-tools' ),
				'altCount'      => __( '%1$s of the last %2$s images are missing alternative text.', 'pocket-tools' ),
				'diffStats'     => __( '%1$s added, %2$s removed, %3$s unchanged.', 'pocket-tools' ),
				'diffTrunc'     => __( 'Stopped at 400 lines so the compare stays snappy.', 'pocket-tools' ),
				'clockUnix'     => __( 'Unix', 'pocket-tools' ),
				'clockLocal'    => __( 'Site time', 'pocket-tools' ),
				'clockUtc'      => __( 'UTC', 'pocket-tools' ),
				'clockRfc'      => __( 'RFC 3339', 'pocket-tools' ),
				'clockRel'      => __( 'Relative', 'pocket-tools' ),
				'clockTz'       => __( 'Timezone', 'pocket-tools' ),
				'urlScheme'     => __( 'Scheme', 'pocket-tools' ),
				'urlHost'       => __( 'Host', 'pocket-tools' ),
				'urlPort'       => __( 'Port', 'pocket-tools' ),
				'urlPath'       => __( 'Path', 'pocket-tools' ),
				'urlQuery'      => __( 'Query', 'pocket-tools' ),
				'urlFrag'       => __( 'Fragment', 'pocket-tools' ),
				'urlPairs'      => __( 'Pairs', 'pocket-tools' ),
				'rewPath'       => __( 'Path', 'pocket-tools' ),
				'rewQuery'      => __( 'Query', 'pocket-tools' ),
				'rewRule'       => __( 'Rule', 'pocket-tools' ),
				'rewMatch'      => __( 'Rewrite', 'pocket-tools' ),
				'rewPost'       => __( 'Post', 'pocket-tools' ),
				'rewVars'       => __( 'Vars', 'pocket-tools' ),
				'rewNone'       => __( 'No public post for that path.', 'pocket-tools' ),
				'ksesKept'      => __( 'Kept', 'pocket-tools' ),
				'ksesTags'      => __( 'Tags', 'pocket-tools' ),
				'ksesDrop'      => __( 'Dropped', 'pocket-tools' ),
				'ksesBytes'     => __( 'Bytes', 'pocket-tools' ),
				'ksesNone'      => __( 'Nothing dropped.', 'pocket-tools' ),
				'emailOk'       => __( 'Valid', 'pocket-tools' ),
				'emailNo'       => __( 'Not an email', 'pocket-tools' ),
				'emailSan'      => __( 'Sanitized', 'pocket-tools' ),
				'emailLocal'    => __( 'Local', 'pocket-tools' ),
				'emailHost'     => __( 'Host', 'pocket-tools' ),
				'emailSpam'     => __( 'antispambot', 'pocket-tools' ),
				'batchPick'     => __( 'Choose images', 'pocket-tools' ),
				'batchNone'     => __( 'Choose at least one image first.', 'pocket-tools' ),
				'batchOk'       => __( 'Saved', 'pocket-tools' ),
				'batchFail'     => __( 'Failed', 'pocket-tools' ),
				'batchCount'    => __( '%1$s saved, %2$s failed.', 'pocket-tools' ),
				'dupNone'       => __( 'No duplicate files in the last forty images.', 'pocket-tools' ),
				'dupCount'      => __( '%1$s duplicate groups in the last %2$s images.', 'pocket-tools' ),
				'dupBytes'      => __( '%s each', 'pocket-tools' ),
				'dupOpen'       => __( 'Open in Media', 'pocket-tools' ),
				'twinsNeed'     => __( 'Choose extras to move.', 'pocket-tools' ),
				'twinsNone'     => __( 'No duplicate files in the last forty images.', 'pocket-tools' ),
				'twinsCount'    => __( '%1$s twin sets in the last %2$s images.', 'pocket-tools' ),
				'twinsBytes'    => __( '%s each', 'pocket-tools' ),
				'twinsKeep'     => __( 'Keep', 'pocket-tools' ),
				'twinsExtra'    => __( 'Extra', 'pocket-tools' ),
				'twinsUsed'     => __( 'On the site', 'pocket-tools' ),
				'twinsOpen'     => __( 'Open in Media', 'pocket-tools' ),
				'twinsMeta'     => __( '%1$s copies · %2$s each', 'pocket-tools' ),
				'twinsSize'     => __( '%1$s × %2$s · %3$s', 'pocket-tools' ),
				'unusedNone'    => __( 'No unused images in the last forty.', 'pocket-tools' ),
				'unusedCount'   => __( '%1$s unused images in the last %2$s.', 'pocket-tools' ),
				'unusedTrash'   => __( 'Move to trash', 'pocket-tools' ),
				'unusedGone'    => __( 'In the trash', 'pocket-tools' ),
				'unusedOpen'    => __( 'Open in Media', 'pocket-tools' ),
				'missingNone'   => __( 'No missing originals in the last forty.', 'pocket-tools' ),
				'missingCount'  => __( '%1$s missing originals in the last %2$s.', 'pocket-tools' ),
				'missingOpen'   => __( 'Open in Media', 'pocket-tools' ),
				'whereNeed'     => __( 'Choose an image first.', 'pocket-tools' ),
				'whereNone'     => __( 'This image is not on a post.', 'pocket-tools' ),
				'whereCount'    => __( '%1$s places on the site.', 'pocket-tools' ),
				'whereList'     => __( '%1$s used images in the last %2$s.', 'pocket-tools' ),
				'whereEmpty'    => __( 'No used images in the last forty.', 'pocket-tools' ),
				'whereParent'   => __( 'Parent', 'pocket-tools' ),
				'whereFeatured' => __( 'Featured', 'pocket-tools' ),
				'whereContent'  => __( 'Content', 'pocket-tools' ),
				'whereEdit'     => __( 'Edit', 'pocket-tools' ),
				'whereOpen'     => __( 'Open in Media', 'pocket-tools' ),
				'weightNone'    => __( 'No images in the last forty.', 'pocket-tools' ),
				'weightCount'   => __( '%1$s heaviest files in the last %2$s.', 'pocket-tools' ),
				'weightOpen'    => __( 'Open in Media', 'pocket-tools' ),
				'weightWide'    => __( 'Wide', 'pocket-tools' ),
				'swatchNeed'    => __( 'Choose an image first.', 'pocket-tools' ),
				'swatchNone'    => __( 'No images in the last forty.', 'pocket-tools' ),
				'swatchCount'   => __( '%1$s recent images in the last %2$s.', 'pocket-tools' ),
				'swatchOpen'    => __( 'Open in Media', 'pocket-tools' ),
				'swatchEmpty'   => __( 'No colours sampled.', 'pocket-tools' ),
				'sizesNeed'     => __( 'Choose an image first.', 'pocket-tools' ),
				'sizesNone'     => __( 'No images in the last forty.', 'pocket-tools' ),
				'sizesCount'    => __( '%1$s recent images in the last %2$s.', 'pocket-tools' ),
				'sizesOpen'     => __( 'Open in Media', 'pocket-tools' ),
				'sizesEmpty'    => __( 'No generated sizes.', 'pocket-tools' ),
				'rebuildNeed'   => __( 'Choose an image first.', 'pocket-tools' ),
				'rebuildNone'   => __( 'No images in the last forty.', 'pocket-tools' ),
				'rebuildCount'  => __( '%1$s recent images in the last %2$s.', 'pocket-tools' ),
				'rebuildOpen'   => __( 'Open in Media', 'pocket-tools' ),
				'ladderNeed'    => __( 'Choose an image first.', 'pocket-tools' ),
				'ladderNone'    => __( 'No images in the last forty.', 'pocket-tools' ),
				'ladderCount'   => __( '%1$s recent images in the last %2$s.', 'pocket-tools' ),
				'ladderOpen'    => __( 'Open in Media', 'pocket-tools' ),
				'ladderEmpty'   => __( 'No JPEG estimates.', 'pocket-tools' ),
				'jpegNeed'      => __( 'Choose an image first.', 'pocket-tools' ),
				'jpegNone'      => __( 'No images in the last forty.', 'pocket-tools' ),
				'jpegCount'     => __( '%1$s recent images in the last %2$s.', 'pocket-tools' ),
				'jpegOpen'      => __( 'Open in Media', 'pocket-tools' ),
				'grayNeed'      => __( 'Choose an image first.', 'pocket-tools' ),
				'grayNone'      => __( 'No images in the last forty.', 'pocket-tools' ),
				'grayCount'     => __( '%1$s recent images in the last %2$s.', 'pocket-tools' ),
				'grayOpen'      => __( 'Open in Media', 'pocket-tools' ),
				'reshapeNeed'   => __( 'Set a width, a height, or a crop box.', 'pocket-tools' ),
				'rotateNeed'    => __( 'Choose an image first.', 'pocket-tools' ),
				'rotateTurn'    => __( 'Choose a turn or a flip.', 'pocket-tools' ),
				'exifNeed'      => __( 'Choose an image first.', 'pocket-tools' ),
				'exifHad'       => __( 'Camera metadata was present. Copy is clean.', 'pocket-tools' ),
				'exifNone'      => __( 'No camera metadata on the original. Copy still saved.', 'pocket-tools' ),
				'pasteNeed'     => __( 'Choose an image first.', 'pocket-tools' ),
				'pasteOk'       => __( 'Saved', 'pocket-tools' ),
				'revNeed'       => __( 'Pick two different revisions first.', 'pocket-tools' ),
				'revNone'       => __( 'No recent posts with revisions.', 'pocket-tools' ),
				'revCount'      => __( '%1$s posts with revisions in the last %2$s.', 'pocket-tools' ),
				'revOpen'       => __( 'Edit', 'pocket-tools' ),
				'replaceNeed'   => __( 'Choose an image and a replacement file first.', 'pocket-tools' ),
				'replaceNone'   => __( 'No images in the last forty.', 'pocket-tools' ),
				'replaceCount'  => __( '%1$s recent images in the last %2$s.', 'pocket-tools' ),
				'replaceOpen'   => __( 'Open in Media', 'pocket-tools' ),
				'recipeNeed'    => __( 'Choose an image and at least one step first.', 'pocket-tools' ),
				'recipeNone'    => __( 'No images in the last forty.', 'pocket-tools' ),
				'recipeCount'   => __( '%1$s recent images in the last %2$s.', 'pocket-tools' ),
				'recipeOpen'    => __( 'Open in Media', 'pocket-tools' ),
				'pinNeed'       => __( 'Choose an image and a post first.', 'pocket-tools' ),
				'pinNone'       => __( 'No images or posts in the last twenty.', 'pocket-tools' ),
				'pinImages'     => __( '%1$s recent images in the last %2$s.', 'pocket-tools' ),
				'pinPosts'      => __( '%1$s recent posts you can edit.', 'pocket-tools' ),
				'pinOpen'       => __( 'Open in Media', 'pocket-tools' ),
				'pinEdit'       => __( 'Edit', 'pocket-tools' ),
				'placeNeed'     => __( 'Choose an image and a post first.', 'pocket-tools' ),
				'placeNone'     => __( 'No images or posts in the last twenty.', 'pocket-tools' ),
				'placeImages'   => __( '%1$s recent images in the last %2$s.', 'pocket-tools' ),
				'placePosts'    => __( '%1$s recent posts you can edit.', 'pocket-tools' ),
				'placeOpen'     => __( 'Open in Media', 'pocket-tools' ),
				'placeEdit'     => __( 'Edit', 'pocket-tools' ),
				'swapNeed'      => __( 'Choose an image and a post with a picture first.', 'pocket-tools' ),
				'swapNone'      => __( 'No images or pictured posts in the last twenty.', 'pocket-tools' ),
				'swapImages'    => __( '%1$s recent images in the last %2$s.', 'pocket-tools' ),
				'swapPosts'     => __( '%1$s pictured posts you can edit.', 'pocket-tools' ),
				'swapOpen'      => __( 'Open in Media', 'pocket-tools' ),
				'swapEdit'      => __( 'Edit', 'pocket-tools' ),
				'auditNeed'     => __( 'Choose a post first.', 'pocket-tools' ),
				'auditNone'     => __( 'No local content issues in the last forty posts.', 'pocket-tools' ),
				'auditCount'    => __( '%1$s posts with issues in the last %2$s.', 'pocket-tools' ),
				'auditEdit'     => __( 'Edit', 'pocket-tools' ),
				'outlineNeed'   => __( 'Choose a post first.', 'pocket-tools' ),
				'outlineNone'   => __( 'No crooked outlines in the last forty posts.', 'pocket-tools' ),
				'outlineCount'  => __( '%1$s outlines in the last %2$s.', 'pocket-tools' ),
				'outlineEdit'   => __( 'Edit', 'pocket-tools' ),
				'outlineHead'   => __( 'Heading', 'pocket-tools' ),
				'stitchNeed'    => __( 'Choose a hub and an unlinked post first.', 'pocket-tools' ),
				'stitchNone'    => __( 'No posts to stitch in the last forty.', 'pocket-tools' ),
				'stitchCount'   => __( '%1$s unlinked in the last %2$s.', 'pocket-tools' ),
				'stitchOut'     => __( '%s outbound', 'pocket-tools' ),
				'pantryNeed'    => __( 'Choose a leftover jar first.', 'pocket-tools' ),
				'pantryNone'    => __( 'No leftover transients on this site.', 'pocket-tools' ),
				'pantryCount'   => __( '%1$s leftovers · %2$s.', 'pocket-tools' ),
				'star'          => __( 'Favorite this tool', 'pocket-tools' ),
				'paletteEmpty'  => __( 'No tool matches that.', 'pocket-tools' ),
				'emptyFav'      => __( 'Star a tool, then this shelf fills.', 'pocket-tools' ),
				'emptyShelf'    => __( 'Nothing on this shelf. Try All.', 'pocket-tools' ),
			),
		)
	);
}

/**
 * Tool groups. Media opens first so the toolbox is not a mile of cards.
 *
 * @return array<string, string>
 */
function report_tabs(): array {
	$tabs = array(
		'media' => __( 'Media', 'pocket-tools' ),
		'text'  => __( 'Text', 'pocket-tools' ),
		'fun'   => __( 'Make', 'pocket-tools' ),
		'fav'   => __( 'Favorites', 'pocket-tools' ),
		'all'   => __( 'All', 'pocket-tools' ),
	);
	if ( can_manage() ) {
		$tabs['site'] = __( 'Site', 'pocket-tools' );
	}
	return $tabs;
}

/**
 * Sticky tab strip. Logical CSS so RTL stays in order.
 */
function render_tab_nav(): void {
	echo '<nav class="pt-tabs" id="pt-tabs" role="tablist" aria-label="' . esc_attr__( 'Tool groups', 'pocket-tools' ) . '">';
	$first = true;
	foreach ( report_tabs() as $key => $label ) {
		echo '<button type="button" class="pt-tab' . ( $first ? ' is-on' : '' ) . '" role="tab" id="pt-tab-' . esc_attr( $key ) . '" data-pt-filter="' . esc_attr( $key ) . '" aria-selected="' . ( $first ? 'true' : 'false' ) . '" tabindex="' . ( $first ? '0' : '-1' ) . '">';
		echo esc_html( $label );
		echo '</button>';
		$first = false;
	}
	echo '</nav>';
}

/**
 * Hide cards that are not on the Media tab until JS (or a click) shows them.
 *
 * @param string $group media, text, fun, or site.
 */
function card_hidden( string $group ): void {
	if ( 'media' !== $group ) {
		echo ' hidden';
	}
}

/**
 * Full page.
 */
function render_page(): void {
	if ( ! can_view_page() ) {
		wp_die( esc_html__( 'You are not allowed to use Pocket Tools.', 'pocket-tools' ) );
	}
	?>
	<div class="wrap" id="pocket-tools-page">
		<div id="pocket-tools-app" class="pt-app">
			<header class="pt-head">
				<div class="pt-mark" aria-hidden="true"><?php echo mark_svg(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></div>
				<div>
					<p class="pt-kicker"><?php esc_html_e( 'One Night Plugins', 'pocket-tools' ); ?></p>
					<h1><?php esc_html_e( 'Pocket Tools', 'pocket-tools' ); ?></h1>
					<p class="pt-lede"><?php esc_html_e( 'Small tools that stay on this site. No accounts, no outbound APIs, no extra tables.', 'pocket-tools' ); ?></p>
					<ol class="pt-start" id="pt-start">
						<li><a href="#pt-stage"><?php esc_html_e( 'Pin, place, or swap a picture', 'pocket-tools' ); ?></a></li>
						<li><?php esc_html_e( 'Star a tool for later', 'pocket-tools' ); ?></li>
						<li><a href="#pt-copy-desk"><?php esc_html_e( 'Open the copy desk', 'pocket-tools' ); ?></a></li>
					</ol>
				</div>
				<button type="button" class="pt-btn" id="pt-palette-open"><?php esc_html_e( 'Jump to a tool', 'pocket-tools' ); ?></button>
			</header>
			<?php render_hero(); ?>
			<?php render_tab_nav(); ?>
			<div class="pt-grid">
				<?php render_compress_card(); ?>
				<?php render_webp_card(); ?>
				<?php render_batch_card(); ?>
				<?php render_dup_card(); ?>
				<?php render_twins_card(); ?>
				<?php render_unused_card(); ?>
				<?php render_missing_card(); ?>
				<?php render_where_card(); ?>
				<?php render_weight_card(); ?>
				<?php render_swatch_card(); ?>
				<?php render_sizes_card(); ?>
				<?php render_rebuild_card(); ?>
				<?php render_ladder_card(); ?>
				<?php render_jpeg_card(); ?>
				<?php render_gray_card(); ?>
				<?php render_reshape_card(); ?>
				<?php render_rotate_card(); ?>
				<?php render_exif_card(); ?>
				<?php render_sideload_card(); ?>
				<?php render_paste_card(); ?>
				<?php render_replace_card(); ?>
				<?php render_recipe_card(); ?>
				<?php render_stage(); ?>
				<?php render_alt_card(); ?>
				<?php render_qr_card(); ?>
				<?php render_chart_card(); ?>
				<?php render_copy_desk(); ?>
				<?php render_color_card(); ?>
				<?php render_slug_card(); ?>
				<?php render_regex_card(); ?>
				<?php render_base64_card(); ?>
				<?php render_hash_card(); ?>
				<?php render_json_card(); ?>
				<?php render_diff_card(); ?>
				<?php render_revisions_card(); ?>
				<?php render_clock_card(); ?>
				<?php render_url_card(); ?>
				<?php render_rewrite_card(); ?>
				<?php render_kses_card(); ?>
				<?php render_email_card(); ?>
				<?php if ( can_manage() ) : ?>
					<?php render_pulse_card(); ?>
					<?php render_pantry_card(); ?>
					<?php render_cron_card(); ?>
				<?php endif; ?>
			</div>
			<p id="pt-empty" class="pt-empty" hidden role="status"><?php esc_html_e( 'Star a tool, then this shelf fills.', 'pocket-tools' ); ?></p>
			<div id="pt-palette" class="pt-palette" hidden>
				<div class="pt-palette-panel" role="dialog" aria-modal="true" aria-labelledby="pt-palette-title">
					<p id="pt-palette-title" class="pt-kicker"><?php esc_html_e( 'Jump to a tool', 'pocket-tools' ); ?></p>
					<label>
						<span class="screen-reader-text"><?php esc_html_e( 'Search tools', 'pocket-tools' ); ?></span>
						<input id="pt-palette-q" type="search" autocomplete="off" placeholder="<?php esc_attr_e( 'Type a tool name', 'pocket-tools' ); ?>">
					</label>
					<ul id="pt-palette-list"></ul>
				</div>
			</div>
		</div>
	</div>
	<?php
}

/**
 * Bench totals for the hero. Counts come from the catalog the user can see.
 */
function render_hero(): void {
	$counts  = tool_counts();
	$shelves = array(
		'media' => __( 'Media', 'pocket-tools' ),
		'text'  => __( 'Text', 'pocket-tools' ),
		'fun'   => __( 'Make', 'pocket-tools' ),
	);
	if ( can_manage() ) {
		$shelves['site'] = __( 'Site', 'pocket-tools' );
	}
	?>
	<section class="pt-hero" id="pt-hero" aria-label="<?php esc_attr_e( 'Toolbox size', 'pocket-tools' ); ?>">
		<div class="pt-hero-main">
			<p class="pt-label"><?php esc_html_e( 'Tools on this site', 'pocket-tools' ); ?></p>
			<p id="pt-bench-total" class="pt-total"><?php echo esc_html( number_format_i18n( (int) $counts['all'] ) ); ?></p>
			<p class="pt-sub"><?php esc_html_e( 'No outbound APIs. Media you save stays in the library.', 'pocket-tools' ); ?></p>
			<ul class="pt-shelves" id="pt-shelves">
				<?php
				$first = true;
				foreach ( $shelves as $key => $label ) {
					echo '<li><button type="button" class="pt-shelf' . ( $first ? ' is-on' : '' ) . '" data-pt-shelf="' . esc_attr( $key ) . '">';
					echo '<strong>' . esc_html( number_format_i18n( (int) $counts[ $key ] ) ) . '</strong>';
					echo '<span>' . esc_html( $label ) . '</span>';
					echo '</button></li>';
					$first = false;
				}
				?>
			</ul>
		</div>
		<button type="button" class="pt-hero-side" id="pt-hero-jump">
			<span class="pt-label"><?php esc_html_e( 'Command palette', 'pocket-tools' ); ?></span>
			<span class="pt-jump-word"><?php esc_html_e( 'Jump', 'pocket-tools' ); ?></span>
			<span class="pt-sub"><?php esc_html_e( 'Type a tool name. Stars stay on your account.', 'pocket-tools' ); ?></span>
		</button>
	</section>
	<?php
}

/**
 * Static mark.
 */
function mark_svg(): string {
	return '<svg class="pt-logo" viewBox="0 0 48 48" width="48" height="48" aria-hidden="true" focusable="false"><rect width="48" height="48" rx="16" fill="#161022"/><rect x="11" y="14" width="26" height="20" rx="6" fill="none" stroke="#f5a623" stroke-width="2.4"/><path d="M18 14v-2.2a6 6 0 0 1 12 0V14" fill="none" stroke="#7c5cff" stroke-width="2.4" stroke-linecap="round"/></svg>';
}

/**
 * Compress card.
 */
function render_compress_card(): void {
	?>
	<section class="pt-card" data-pt-tool="compress" data-pt-group="media">
		<h2><?php esc_html_e( 'Compress image', 'pocket-tools' ); ?></h2>
		<p><?php esc_html_e( 'Re-encode an image from the Media Library at a quality you pick. The original stays.', 'pocket-tools' ); ?></p>
		<label>
			<span><?php esc_html_e( 'Quality', 'pocket-tools' ); ?></span>
			<input id="pt-compress-quality" type="number" min="10" max="95" value="75">
		</label>
		<button type="button" class="pt-btn" id="pt-compress-pick"><?php esc_html_e( 'Choose image', 'pocket-tools' ); ?></button>
		<button type="button" class="pt-btn pt-btn-accent" id="pt-compress-go" disabled><?php esc_html_e( 'Compress', 'pocket-tools' ); ?></button>
		<p class="pt-out" id="pt-compress-out" role="status"></p>
	</section>
	<?php
}

/**
 * WebP card.
 */
function render_webp_card(): void {
	?>
	<section class="pt-card" data-pt-tool="webp" data-pt-group="media">
		<h2><?php esc_html_e( 'Convert to WebP', 'pocket-tools' ); ?></h2>
		<p><?php esc_html_e( 'Write a WebP copy through the WordPress image editor.', 'pocket-tools' ); ?></p>
		<label>
			<span><?php esc_html_e( 'Quality', 'pocket-tools' ); ?></span>
			<input id="pt-webp-quality" type="number" min="10" max="95" value="75">
		</label>
		<button type="button" class="pt-btn" id="pt-webp-pick"><?php esc_html_e( 'Choose image', 'pocket-tools' ); ?></button>
		<button type="button" class="pt-btn pt-btn-accent" id="pt-webp-go" disabled><?php esc_html_e( 'Convert', 'pocket-tools' ); ?></button>
		<p class="pt-out" id="pt-webp-out" role="status"></p>
	</section>
	<?php
}

/**
 * Compress or convert several images in one pass. Originals stay.
 */
function render_batch_card(): void {
	?>
	<section class="pt-card pt-card-wide" data-pt-tool="batch" data-pt-group="media" id="pt-batch">
		<h2><?php esc_html_e( 'Batch images', 'pocket-tools' ); ?></h2>
		<p><?php esc_html_e( 'Pick up to eight images, then compress them or write WebP copies. Each original stays in the library.', 'pocket-tools' ); ?></p>
		<label>
			<span><?php esc_html_e( 'Quality', 'pocket-tools' ); ?></span>
			<input id="pt-batch-quality" type="number" min="10" max="95" value="75">
		</label>
		<div class="pt-row">
			<button type="button" class="pt-btn" id="pt-batch-pick"><?php esc_html_e( 'Choose images', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn pt-btn-accent" id="pt-batch-compress" disabled><?php esc_html_e( 'Compress selected', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn" id="pt-batch-webp" disabled><?php esc_html_e( 'Convert selected to WebP', 'pocket-tools' ); ?></button>
		</div>
		<p id="pt-batch-status" class="pt-out" role="status"></p>
		<ol id="pt-batch-out" class="pt-batch-out"></ol>
	</section>
	<?php
}

/**
 * Identical files in the recent library. Preview only.
 */
function render_dup_card(): void {
	$report = duplicate_groups();
	if ( is_wp_error( $report ) ) {
		$report = array(
			'groups'  => array(),
			'scanned' => 0,
		);
	}
	?>
	<section class="pt-card pt-card-wide" data-pt-tool="duplicates" data-pt-group="media" id="pt-dup">
		<h2><?php esc_html_e( 'Duplicate images', 'pocket-tools' ); ?></h2>
		<p><?php esc_html_e( 'Same bytes in the original file, among the last forty images you can edit. Nothing is deleted.', 'pocket-tools' ); ?></p>
		<p id="pt-dup-status" class="pt-out" role="status">
			<?php
			if ( empty( $report['groups'] ) ) {
				esc_html_e( 'No duplicate files in the last forty images.', 'pocket-tools' );
			} else {
				echo esc_html(
					sprintf(
						/* translators: 1: duplicate groups, 2: images scanned */
						__( '%1$s duplicate groups in the last %2$s images.', 'pocket-tools' ),
						number_format_i18n( count( $report['groups'] ) ),
						number_format_i18n( (int) $report['scanned'] )
					)
				);
			}
			?>
		</p>
		<button type="button" class="pt-btn" id="pt-dup-scan"><?php esc_html_e( 'Scan again', 'pocket-tools' ); ?></button>
		<div id="pt-dup-out" class="pt-dup-out">
			<?php foreach ( $report['groups'] as $group ) : ?>
				<section class="pt-dup-group" data-pt-dup="<?php echo esc_attr( (string) $group['hash'] ); ?>">
					<p class="pt-dup-meta">
						<?php
						echo esc_html(
							sprintf(
								/* translators: %s: file size in bytes */
								__( '%s each', 'pocket-tools' ),
								size_format( (int) $group['bytes'] )
							)
						);
						?>
					</p>
					<ul>
						<?php foreach ( $group['items'] as $item ) : ?>
							<li data-pt-dup-id="<?php echo esc_attr( (string) $item['id'] ); ?>">
								<?php if ( $item['thumb'] ) : ?>
									<img src="<?php echo esc_url( $item['thumb'] ); ?>" alt="" width="48" height="48">
								<?php endif; ?>
								<strong><?php echo esc_html( $item['title'] ); ?></strong>
								<?php if ( $item['edit'] ) : ?>
									<a href="<?php echo esc_url( $item['edit'] ); ?>"><?php esc_html_e( 'Open in Media', 'pocket-tools' ); ?></a>
								<?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ul>
				</section>
			<?php endforeach; ?>
		</div>
	</section>
	<?php
}

/**
 * Visual compare of duplicate originals. Trash is opt-in and never empties a set.
 */
function render_twins_card(): void {
	$report = twin_groups();
	if ( is_wp_error( $report ) ) {
		$report = array(
			'groups'  => array(),
			'scanned' => 0,
		);
	}
	?>
	<section class="pt-card pt-card-wide pt-twins" data-pt-tool="twins" data-pt-group="media" id="pt-twins">
		<p class="pt-kicker"><?php esc_html_e( 'Twin studio', 'pocket-tools' ); ?></p>
		<h2><?php esc_html_e( 'Compare twins', 'pocket-tools' ); ?></h2>
		<p><?php esc_html_e( 'Same original bytes, shown large so you can compare. Mark unused extras, preview the titles that would go to trash, then move them. One copy always stays. Undo restores those extras.', 'pocket-tools' ); ?></p>
		<p id="pt-twins-status" class="pt-out" role="status">
			<?php
			if ( empty( $report['groups'] ) ) {
				esc_html_e( 'No duplicate files in the last forty images.', 'pocket-tools' );
			} else {
				echo esc_html(
					sprintf(
						/* translators: 1: twin sets, 2: images scanned */
						__( '%1$s twin sets in the last %2$s images.', 'pocket-tools' ),
						number_format_i18n( count( $report['groups'] ) ),
						number_format_i18n( (int) $report['scanned'] )
					)
				);
			}
			?>
		</p>
		<div class="pt-row">
			<button type="button" class="pt-btn" id="pt-twins-scan"><?php esc_html_e( 'Scan again', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn" id="pt-twins-preview" disabled><?php esc_html_e( 'Preview extras', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn pt-btn-go" id="pt-twins-go" disabled><?php esc_html_e( 'Move extras to trash', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn" id="pt-twins-undo" disabled><?php esc_html_e( 'Undo', 'pocket-tools' ); ?></button>
		</div>
		<p id="pt-twins-note" class="pt-out" role="status"></p>
		<pre id="pt-twins-copy" class="pt-pre" hidden></pre>
		<div id="pt-twins-out" class="pt-twins-board">
			<?php foreach ( $report['groups'] as $group ) : ?>
				<section class="pt-twins-set" data-pt-twins="<?php echo esc_attr( (string) $group['hash'] ); ?>">
					<p class="pt-twins-meta">
						<?php
						echo esc_html(
							sprintf(
								/* translators: 1: copies in the set, 2: file size */
								__( '%1$s copies · %2$s each', 'pocket-tools' ),
								number_format_i18n( (int) $group['n'] ),
								size_format( (int) $group['bytes'] )
							)
						);
						?>
					</p>
					<div class="pt-twins-stage">
						<?php foreach ( $group['items'] as $item ) : ?>
							<?php
							$can   = ! empty( $item['canTrash'] );
							$class = 'pt-twins-shot';
							if ( ! empty( $item['used'] ) ) {
								$class .= ' is-used';
							}
							$mark = __( 'Keep', 'pocket-tools' );
							if ( ! empty( $item['used'] ) ) {
								$mark = __( 'On the site', 'pocket-tools' );
							} elseif ( $can ) {
								$mark = __( 'Extra', 'pocket-tools' );
							}
							?>
							<button type="button" class="<?php echo esc_attr( $class ); ?>"<?php echo $can ? ' data-pt-twin-id="' . esc_attr( (string) $item['id'] ) . '"' : ' disabled="disabled"'; ?>>
								<?php if ( $item['stage'] ) : ?>
									<img src="<?php echo esc_url( $item['stage'] ); ?>" alt="" width="160" height="160">
								<?php endif; ?>
								<strong><?php echo esc_html( $item['title'] ); ?></strong>
								<span class="pt-twins-mark"><?php echo esc_html( $mark ); ?></span>
								<span class="pt-twins-size">
									<?php
									echo esc_html(
										sprintf(
											/* translators: 1: width, 2: height, 3: file size */
											__( '%1$s × %2$s · %3$s', 'pocket-tools' ),
											number_format_i18n( (int) $item['width'] ),
											number_format_i18n( (int) $item['height'] ),
											size_format( (int) $item['bytes'] )
										)
									);
									?>
								</span>
							</button>
						<?php endforeach; ?>
					</div>
				</section>
			<?php endforeach; ?>
		</div>
	</section>
	<?php
}

/**
 * Images that do not appear on a post. Preview, then trash is opt-in.
 */
function render_unused_card(): void {
	$report = unused_images();
	if ( is_wp_error( $report ) ) {
		$report = array(
			'items'   => array(),
			'scanned' => 0,
		);
	}
	?>
	<section class="pt-card pt-card-wide" data-pt-tool="unused" data-pt-group="media" id="pt-unused">
		<h2><?php esc_html_e( 'Unused images', 'pocket-tools' ); ?></h2>
		<p><?php esc_html_e( 'Recent images with no parent post, featured slot, or content mention. Preview first. Trash is optional and never permanent from here.', 'pocket-tools' ); ?></p>
		<p id="pt-unused-status" class="pt-out" role="status">
			<?php
			if ( empty( $report['items'] ) ) {
				esc_html_e( 'No unused images in the last forty.', 'pocket-tools' );
			} else {
				echo esc_html(
					sprintf(
						/* translators: 1: unused images, 2: images scanned */
						__( '%1$s unused images in the last %2$s.', 'pocket-tools' ),
						number_format_i18n( count( $report['items'] ) ),
						number_format_i18n( (int) $report['scanned'] )
					)
				);
			}
			?>
		</p>
		<button type="button" class="pt-btn" id="pt-unused-scan"><?php esc_html_e( 'Scan again', 'pocket-tools' ); ?></button>
		<ul id="pt-unused-out" class="pt-unused-out">
			<?php foreach ( $report['items'] as $item ) : ?>
				<li data-pt-unused-id="<?php echo esc_attr( (string) $item['id'] ); ?>">
					<?php if ( $item['thumb'] ) : ?>
						<img src="<?php echo esc_url( $item['thumb'] ); ?>" alt="" width="48" height="48">
					<?php endif; ?>
					<strong><?php echo esc_html( $item['title'] ); ?></strong>
					<?php if ( $item['edit'] ) : ?>
						<a href="<?php echo esc_url( $item['edit'] ); ?>"><?php esc_html_e( 'Open in Media', 'pocket-tools' ); ?></a>
					<?php endif; ?>
					<?php if ( ! empty( $item['canTrash'] ) ) : ?>
						<button type="button" class="pt-btn" data-pt-unused-trash="<?php echo esc_attr( (string) $item['id'] ); ?>"><?php esc_html_e( 'Move to trash', 'pocket-tools' ); ?></button>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
	</section>
	<?php
}

/**
 * Images whose original file is gone from disk. Preview only.
 */
function render_missing_card(): void {
	$report = missing_images();
	if ( is_wp_error( $report ) ) {
		$report = array(
			'items'   => array(),
			'scanned' => 0,
		);
	}
	?>
	<section class="pt-card pt-card-wide" data-pt-tool="missing" data-pt-group="media" id="pt-missing">
		<h2><?php esc_html_e( 'Missing files', 'pocket-tools' ); ?></h2>
		<p><?php esc_html_e( 'Recent images whose original file is gone from disk. Preview only. Nothing is deleted from here.', 'pocket-tools' ); ?></p>
		<p id="pt-missing-status" class="pt-out" role="status">
			<?php
			if ( empty( $report['items'] ) ) {
				esc_html_e( 'No missing originals in the last forty.', 'pocket-tools' );
			} else {
				echo esc_html(
					sprintf(
						/* translators: 1: missing images, 2: images scanned */
						__( '%1$s missing originals in the last %2$s.', 'pocket-tools' ),
						number_format_i18n( count( $report['items'] ) ),
						number_format_i18n( (int) $report['scanned'] )
					)
				);
			}
			?>
		</p>
		<div class="pt-row">
			<button type="button" class="pt-btn" id="pt-missing-scan"><?php esc_html_e( 'Scan again', 'pocket-tools' ); ?></button>
		</div>
		<ul id="pt-missing-out" class="pt-missing-out">
			<?php foreach ( $report['items'] as $item ) : ?>
				<li>
					<button type="button" data-pt-missing-id="<?php echo esc_attr( (string) $item['id'] ); ?>" data-pt-missing-note="<?php echo esc_attr( (string) $item['note'] ); ?>">
						<strong><?php echo esc_html( $item['title'] ); ?></strong>
						<span><?php echo esc_html( $item['name'] ); ?></span>
					</button>
					<?php if ( $item['edit'] ) : ?>
						<a href="<?php echo esc_url( $item['edit'] ); ?>"><?php esc_html_e( 'Open in Media', 'pocket-tools' ); ?></a>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
		<p id="pt-missing-note" class="pt-out" role="status"></p>
	</section>
	<?php
}

/**
 * Images that still appear on a live post. Preview only.
 */
function render_where_card(): void {
	$report = where_preview();
	if ( is_wp_error( $report ) ) {
		$report = array(
			'items'   => array(),
			'scanned' => 0,
		);
	}
	?>
	<section class="pt-card pt-card-wide" data-pt-tool="where" data-pt-group="media" id="pt-where">
		<h2><?php esc_html_e( 'Where is this image used?', 'pocket-tools' ); ?></h2>
		<p><?php esc_html_e( 'Parent post, featured image slot, and content mention among the last forty images you can edit. Titles only. Nothing is changed.', 'pocket-tools' ); ?></p>
		<p id="pt-where-status" class="pt-out" role="status">
			<?php
			if ( empty( $report['items'] ) ) {
				esc_html_e( 'No used images in the last forty.', 'pocket-tools' );
			} else {
				echo esc_html(
					sprintf(
						/* translators: 1: used images, 2: images scanned */
						__( '%1$s used images in the last %2$s.', 'pocket-tools' ),
						number_format_i18n( count( $report['items'] ) ),
						number_format_i18n( (int) $report['scanned'] )
					)
				);
			}
			?>
		</p>
		<div class="pt-row">
			<button type="button" class="pt-btn" id="pt-where-scan"><?php esc_html_e( 'Scan again', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn" id="pt-where-pick"><?php esc_html_e( 'Choose image', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn pt-btn-accent" id="pt-where-go" disabled><?php esc_html_e( 'Find uses', 'pocket-tools' ); ?></button>
		</div>
		<ul id="pt-where-out" class="pt-where-out">
			<?php foreach ( $report['items'] as $item ) : ?>
				<li>
					<?php if ( $item['thumb'] ) : ?>
						<img src="<?php echo esc_url( $item['thumb'] ); ?>" alt="" width="48" height="48">
					<?php endif; ?>
					<button type="button" data-pt-where-id="<?php echo esc_attr( (string) $item['id'] ); ?>">
						<?php echo esc_html( $item['title'] ); ?>
					</button>
					<?php if ( $item['edit'] ) : ?>
						<a href="<?php echo esc_url( $item['edit'] ); ?>"><?php esc_html_e( 'Open in Media', 'pocket-tools' ); ?></a>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
		<p id="pt-where-note" class="pt-out" role="status"></p>
		<ul id="pt-where-hits" class="pt-where-hits"></ul>
	</section>
	<?php
}

/**
 * Heaviest original files. Preview only.
 */
function render_weight_card(): void {
	$report = heaviest_images();
	if ( is_wp_error( $report ) ) {
		$report = array(
			'items'   => array(),
			'scanned' => 0,
		);
	}
	?>
	<section class="pt-card pt-card-wide" data-pt-tool="weight" data-pt-group="media" id="pt-weight">
		<h2><?php esc_html_e( 'Heaviest files', 'pocket-tools' ); ?></h2>
		<p><?php esc_html_e( 'Original bytes among the last forty images you can edit. Click a row for the size. Nothing is changed.', 'pocket-tools' ); ?></p>
		<p id="pt-weight-status" class="pt-out" role="status">
			<?php
			if ( empty( $report['items'] ) ) {
				esc_html_e( 'No images in the last forty.', 'pocket-tools' );
			} else {
				echo esc_html(
					sprintf(
						/* translators: 1: listed images, 2: images scanned */
						__( '%1$s heaviest files in the last %2$s.', 'pocket-tools' ),
						number_format_i18n( count( $report['items'] ) ),
						number_format_i18n( (int) $report['scanned'] )
					)
				);
			}
			?>
		</p>
		<div class="pt-row">
			<button type="button" class="pt-btn" id="pt-weight-scan"><?php esc_html_e( 'Scan again', 'pocket-tools' ); ?></button>
		</div>
		<ul id="pt-weight-out" class="pt-weight-out">
			<?php foreach ( $report['items'] as $item ) : ?>
				<li>
					<?php if ( $item['thumb'] ) : ?>
						<img src="<?php echo esc_url( $item['thumb'] ); ?>" alt="" width="48" height="48">
					<?php endif; ?>
					<button type="button" data-pt-weight-id="<?php echo esc_attr( (string) $item['id'] ); ?>" data-pt-weight-note="<?php echo esc_attr( (string) $item['note'] ); ?>" data-pt-weight-wide="<?php echo esc_attr( $item['wide'] ? '1' : '0' ); ?>">
						<strong><?php echo esc_html( $item['title'] ); ?></strong>
						<span><?php echo esc_html( $item['size'] ); ?></span>
						<span class="pt-weight-bar" style="width: <?php echo esc_attr( (string) (int) $item['share'] ); ?>%"></span>
					</button>
					<?php if ( $item['edit'] ) : ?>
						<a href="<?php echo esc_url( $item['edit'] ); ?>"><?php esc_html_e( 'Open in Media', 'pocket-tools' ); ?></a>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
		<p id="pt-weight-note" class="pt-out" role="status"></p>
	</section>
	<?php
}

/**
 * Dominant colour chips from a recent image. Preview only.
 */
function render_swatch_card(): void {
	$report = swatch_preview();
	if ( is_wp_error( $report ) ) {
		$report = array(
			'items'   => array(),
			'scanned' => 0,
		);
	}
	?>
	<section class="pt-card pt-card-wide" data-pt-tool="swatch" data-pt-group="media" id="pt-swatch">
		<h2><?php esc_html_e( 'Colour sampler', 'pocket-tools' ); ?></h2>
		<p><?php esc_html_e( 'Downsample a recent image and read the five most common colour buckets. Click a chip for the hex. Nothing is changed.', 'pocket-tools' ); ?></p>
		<p id="pt-swatch-status" class="pt-out" role="status">
			<?php
			if ( empty( $report['items'] ) ) {
				esc_html_e( 'No images in the last forty.', 'pocket-tools' );
			} else {
				echo esc_html(
					sprintf(
						/* translators: 1: listed images, 2: images scanned */
						__( '%1$s recent images in the last %2$s.', 'pocket-tools' ),
						number_format_i18n( count( $report['items'] ) ),
						number_format_i18n( (int) $report['scanned'] )
					)
				);
			}
			?>
		</p>
		<div class="pt-row">
			<button type="button" class="pt-btn" id="pt-swatch-scan"><?php esc_html_e( 'Scan again', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn" id="pt-swatch-pick"><?php esc_html_e( 'Choose image', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn pt-btn-accent" id="pt-swatch-go" disabled><?php esc_html_e( 'Sample colours', 'pocket-tools' ); ?></button>
		</div>
		<ul id="pt-swatch-out" class="pt-swatch-out">
			<?php foreach ( $report['items'] as $item ) : ?>
				<li>
					<?php if ( $item['thumb'] ) : ?>
						<img src="<?php echo esc_url( $item['thumb'] ); ?>" alt="" width="48" height="48">
					<?php endif; ?>
					<button type="button" data-pt-swatch-id="<?php echo esc_attr( (string) $item['id'] ); ?>">
						<?php echo esc_html( $item['title'] ); ?>
					</button>
					<?php if ( $item['edit'] ) : ?>
						<a href="<?php echo esc_url( $item['edit'] ); ?>"><?php esc_html_e( 'Open in Media', 'pocket-tools' ); ?></a>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
		<p id="pt-swatch-note" class="pt-out" role="status"></p>
		<ul id="pt-swatch-chips" class="pt-swatch-chips"></ul>
	</section>
	<?php
}

/**
 * Original plus registered intermediates. Preview only.
 */
function render_sizes_card(): void {
	$report = size_preview();
	if ( is_wp_error( $report ) ) {
		$report = array(
			'items'   => array(),
			'scanned' => 0,
		);
	}
	?>
	<section class="pt-card pt-card-wide" data-pt-tool="sizes" data-pt-group="media" id="pt-sizes">
		<h2><?php esc_html_e( 'Generated sizes', 'pocket-tools' ); ?></h2>
		<p><?php esc_html_e( 'Original plus WordPress intermediates for a recent image. Click a size. Nothing is changed.', 'pocket-tools' ); ?></p>
		<p id="pt-sizes-status" class="pt-out" role="status">
			<?php
			if ( empty( $report['items'] ) ) {
				esc_html_e( 'No images in the last forty.', 'pocket-tools' );
			} else {
				echo esc_html(
					sprintf(
						/* translators: 1: listed images, 2: images scanned */
						__( '%1$s recent images in the last %2$s.', 'pocket-tools' ),
						number_format_i18n( count( $report['items'] ) ),
						number_format_i18n( (int) $report['scanned'] )
					)
				);
			}
			?>
		</p>
		<div class="pt-row">
			<button type="button" class="pt-btn" id="pt-sizes-scan"><?php esc_html_e( 'Scan again', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn" id="pt-sizes-pick"><?php esc_html_e( 'Choose image', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn pt-btn-accent" id="pt-sizes-go" disabled><?php esc_html_e( 'List sizes', 'pocket-tools' ); ?></button>
		</div>
		<ul id="pt-sizes-list" class="pt-sizes-list">
			<?php foreach ( $report['items'] as $item ) : ?>
				<li>
					<?php if ( $item['thumb'] ) : ?>
						<img src="<?php echo esc_url( $item['thumb'] ); ?>" alt="" width="48" height="48">
					<?php endif; ?>
					<button type="button" data-pt-sizes-id="<?php echo esc_attr( (string) $item['id'] ); ?>">
						<?php echo esc_html( $item['title'] ); ?>
					</button>
					<?php if ( $item['edit'] ) : ?>
						<a href="<?php echo esc_url( $item['edit'] ); ?>"><?php esc_html_e( 'Open in Media', 'pocket-tools' ); ?></a>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
		<p id="pt-sizes-note" class="pt-out" role="status"></p>
		<ul id="pt-sizes-out" class="pt-sizes-out"></ul>
	</section>
	<?php
}

/**
 * Rebuild registered intermediates from the original. Original stays.
 */
function render_rebuild_card(): void {
	$report = size_preview();
	if ( is_wp_error( $report ) ) {
		$report = array(
			'items'   => array(),
			'scanned' => 0,
		);
	}
	?>
	<section class="pt-card pt-card-wide" data-pt-tool="rebuild" data-pt-group="media" id="pt-rebuild">
		<h2><?php esc_html_e( 'Rebuild sizes', 'pocket-tools' ); ?></h2>
		<p><?php esc_html_e( 'Regenerate WordPress intermediates from the original. The original stays.', 'pocket-tools' ); ?></p>
		<p id="pt-rebuild-status" class="pt-out" role="status">
			<?php
			if ( empty( $report['items'] ) ) {
				esc_html_e( 'No images in the last forty.', 'pocket-tools' );
			} else {
				echo esc_html(
					sprintf(
						/* translators: 1: listed images, 2: images scanned */
						__( '%1$s recent images in the last %2$s.', 'pocket-tools' ),
						number_format_i18n( count( $report['items'] ) ),
						number_format_i18n( (int) $report['scanned'] )
					)
				);
			}
			?>
		</p>
		<div class="pt-row">
			<button type="button" class="pt-btn" id="pt-rebuild-scan"><?php esc_html_e( 'Scan again', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn" id="pt-rebuild-pick"><?php esc_html_e( 'Choose image', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn pt-btn-accent" id="pt-rebuild-go" disabled><?php esc_html_e( 'Rebuild sizes', 'pocket-tools' ); ?></button>
		</div>
		<ul id="pt-rebuild-list" class="pt-sizes-list">
			<?php foreach ( $report['items'] as $item ) : ?>
				<li>
					<?php if ( $item['thumb'] ) : ?>
						<img src="<?php echo esc_url( $item['thumb'] ); ?>" alt="" width="48" height="48">
					<?php endif; ?>
					<button type="button" data-pt-rebuild-id="<?php echo esc_attr( (string) $item['id'] ); ?>">
						<?php echo esc_html( $item['title'] ); ?>
					</button>
					<?php if ( $item['edit'] ) : ?>
						<a href="<?php echo esc_url( $item['edit'] ); ?>"><?php esc_html_e( 'Open in Media', 'pocket-tools' ); ?></a>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
		<p id="pt-rebuild-note" class="pt-out" role="status"></p>
	</section>
	<?php
}

/**
 * Dry-run JPEG sizes. Original stays. Nothing is saved to the library.
 */
function render_ladder_card(): void {
	$report = size_preview();
	if ( is_wp_error( $report ) ) {
		$report = array(
			'items'   => array(),
			'scanned' => 0,
		);
	}
	?>
	<section class="pt-card pt-card-wide" data-pt-tool="ladder" data-pt-group="media" id="pt-ladder">
		<h2><?php esc_html_e( 'JPEG quality ladder', 'pocket-tools' ); ?></h2>
		<p><?php esc_html_e( 'Estimate JPEG sizes at four qualities. Temp files only. The original stays, and nothing is saved to the library.', 'pocket-tools' ); ?></p>
		<p id="pt-ladder-status" class="pt-out" role="status">
			<?php
			if ( empty( $report['items'] ) ) {
				esc_html_e( 'No images in the last forty.', 'pocket-tools' );
			} else {
				echo esc_html(
					sprintf(
						/* translators: 1: listed images, 2: images scanned */
						__( '%1$s recent images in the last %2$s.', 'pocket-tools' ),
						number_format_i18n( count( $report['items'] ) ),
						number_format_i18n( (int) $report['scanned'] )
					)
				);
			}
			?>
		</p>
		<div class="pt-row">
			<button type="button" class="pt-btn" id="pt-ladder-scan"><?php esc_html_e( 'Scan again', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn" id="pt-ladder-pick"><?php esc_html_e( 'Choose image', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn pt-btn-accent" id="pt-ladder-go" disabled><?php esc_html_e( 'Run ladder', 'pocket-tools' ); ?></button>
		</div>
		<ul id="pt-ladder-list" class="pt-sizes-list">
			<?php foreach ( $report['items'] as $item ) : ?>
				<li>
					<?php if ( $item['thumb'] ) : ?>
						<img src="<?php echo esc_url( $item['thumb'] ); ?>" alt="" width="48" height="48">
					<?php endif; ?>
					<button type="button" data-pt-ladder-id="<?php echo esc_attr( (string) $item['id'] ); ?>">
						<?php echo esc_html( $item['title'] ); ?>
					</button>
					<?php if ( $item['edit'] ) : ?>
						<a href="<?php echo esc_url( $item['edit'] ); ?>"><?php esc_html_e( 'Open in Media', 'pocket-tools' ); ?></a>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
		<p id="pt-ladder-note" class="pt-out" role="status"></p>
		<ul id="pt-ladder-out" class="pt-ladder-out"></ul>
	</section>
	<?php
}

/**
 * Write a JPEG copy. Original stays.
 */
function render_jpeg_card(): void {
	$report = size_preview();
	if ( is_wp_error( $report ) ) {
		$report = array(
			'items'   => array(),
			'scanned' => 0,
		);
	}
	?>
	<section class="pt-card pt-card-wide" data-pt-tool="jpeg" data-pt-group="media" id="pt-jpeg">
		<h2><?php esc_html_e( 'Copy as JPEG', 'pocket-tools' ); ?></h2>
		<p><?php esc_html_e( 'Write a JPEG copy through the WordPress image editor. The original stays.', 'pocket-tools' ); ?></p>
		<p id="pt-jpeg-status" class="pt-out" role="status">
			<?php
			if ( empty( $report['items'] ) ) {
				esc_html_e( 'No images in the last forty.', 'pocket-tools' );
			} else {
				echo esc_html(
					sprintf(
						/* translators: 1: listed images, 2: images scanned */
						__( '%1$s recent images in the last %2$s.', 'pocket-tools' ),
						number_format_i18n( count( $report['items'] ) ),
						number_format_i18n( (int) $report['scanned'] )
					)
				);
			}
			?>
		</p>
		<div class="pt-rotate-angles" role="group" aria-label="<?php esc_attr_e( 'JPEG quality', 'pocket-tools' ); ?>">
			<button type="button" data-pt-jpeg-q="60"><?php esc_html_e( 'JPEG 60', 'pocket-tools' ); ?></button>
			<button type="button" data-pt-jpeg-q="75"><?php esc_html_e( 'JPEG 75', 'pocket-tools' ); ?></button>
			<button type="button" class="is-on" data-pt-jpeg-q="82"><?php esc_html_e( 'JPEG 82', 'pocket-tools' ); ?></button>
			<button type="button" data-pt-jpeg-q="90"><?php esc_html_e( 'JPEG 90', 'pocket-tools' ); ?></button>
		</div>
		<div class="pt-row">
			<button type="button" class="pt-btn" id="pt-jpeg-scan"><?php esc_html_e( 'Scan again', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn" id="pt-jpeg-pick"><?php esc_html_e( 'Choose image', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn pt-btn-accent" id="pt-jpeg-go" disabled><?php esc_html_e( 'Save JPEG', 'pocket-tools' ); ?></button>
		</div>
		<ul id="pt-jpeg-list" class="pt-sizes-list">
			<?php foreach ( $report['items'] as $item ) : ?>
				<li>
					<?php if ( $item['thumb'] ) : ?>
						<img src="<?php echo esc_url( $item['thumb'] ); ?>" alt="" width="48" height="48">
					<?php endif; ?>
					<button type="button" data-pt-jpeg-id="<?php echo esc_attr( (string) $item['id'] ); ?>">
						<?php echo esc_html( $item['title'] ); ?>
					</button>
					<?php if ( $item['edit'] ) : ?>
						<a href="<?php echo esc_url( $item['edit'] ); ?>"><?php esc_html_e( 'Open in Media', 'pocket-tools' ); ?></a>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
		<p id="pt-jpeg-note" class="pt-out" role="status"></p>
	</section>
	<?php
}

/**
 * Write a grayscale copy. Original stays.
 */
function render_gray_card(): void {
	$report = size_preview();
	if ( is_wp_error( $report ) ) {
		$report = array(
			'items'   => array(),
			'scanned' => 0,
		);
	}
	?>
	<section class="pt-card pt-card-wide" data-pt-tool="gray" data-pt-group="media" id="pt-gray">
		<h2><?php esc_html_e( 'Grayscale copy', 'pocket-tools' ); ?></h2>
		<p><?php esc_html_e( 'Write a grayscale copy through GD. The original stays.', 'pocket-tools' ); ?></p>
		<p id="pt-gray-status" class="pt-out" role="status">
			<?php
			if ( empty( $report['items'] ) ) {
				esc_html_e( 'No images in the last forty.', 'pocket-tools' );
			} else {
				echo esc_html(
					sprintf(
						/* translators: 1: listed images, 2: images scanned */
						__( '%1$s recent images in the last %2$s.', 'pocket-tools' ),
						number_format_i18n( count( $report['items'] ) ),
						number_format_i18n( (int) $report['scanned'] )
					)
				);
			}
			?>
		</p>
		<div class="pt-row">
			<button type="button" class="pt-btn" id="pt-gray-scan"><?php esc_html_e( 'Scan again', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn" id="pt-gray-pick"><?php esc_html_e( 'Choose image', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn pt-btn-accent" id="pt-gray-go" disabled><?php esc_html_e( 'Save grayscale', 'pocket-tools' ); ?></button>
		</div>
		<ul id="pt-gray-list" class="pt-sizes-list">
			<?php foreach ( $report['items'] as $item ) : ?>
				<li>
					<?php if ( $item['thumb'] ) : ?>
						<img src="<?php echo esc_url( $item['thumb'] ); ?>" alt="" width="48" height="48">
					<?php endif; ?>
					<button type="button" data-pt-gray-id="<?php echo esc_attr( (string) $item['id'] ); ?>">
						<?php echo esc_html( $item['title'] ); ?>
					</button>
					<?php if ( $item['edit'] ) : ?>
						<a href="<?php echo esc_url( $item['edit'] ); ?>"><?php esc_html_e( 'Open in Media', 'pocket-tools' ); ?></a>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
		<p id="pt-gray-note" class="pt-out" role="status"></p>
	</section>
	<?php
}

/**
 * Crop and resize. Originals stay in the library.
 */
function render_reshape_card(): void {
	?>
	<section class="pt-card pt-card-wide" data-pt-tool="reshape" data-pt-group="media" id="pt-reshape">
		<h2><?php esc_html_e( 'Crop & resize', 'pocket-tools' ); ?></h2>
		<p><?php esc_html_e( 'Write a cropped or resized copy through the WordPress image editor. The original stays.', 'pocket-tools' ); ?></p>
		<div class="pt-reshape-grid">
			<label>
				<span><?php esc_html_e( 'Width', 'pocket-tools' ); ?></span>
				<input id="pt-reshape-w" type="number" min="0" max="4096" value="0">
			</label>
			<label>
				<span><?php esc_html_e( 'Height', 'pocket-tools' ); ?></span>
				<input id="pt-reshape-h" type="number" min="0" max="4096" value="0">
			</label>
			<label>
				<span><?php esc_html_e( 'Crop X', 'pocket-tools' ); ?></span>
				<input id="pt-reshape-x" type="number" min="0" max="4096" value="0">
			</label>
			<label>
				<span><?php esc_html_e( 'Crop Y', 'pocket-tools' ); ?></span>
				<input id="pt-reshape-y" type="number" min="0" max="4096" value="0">
			</label>
			<label>
				<span><?php esc_html_e( 'Crop width', 'pocket-tools' ); ?></span>
				<input id="pt-reshape-cw" type="number" min="0" max="4096" value="0">
			</label>
			<label>
				<span><?php esc_html_e( 'Crop height', 'pocket-tools' ); ?></span>
				<input id="pt-reshape-ch" type="number" min="0" max="4096" value="0">
			</label>
		</div>
		<button type="button" class="pt-btn" id="pt-reshape-pick"><?php esc_html_e( 'Choose image', 'pocket-tools' ); ?></button>
		<button type="button" class="pt-btn pt-btn-accent" id="pt-reshape-go" disabled><?php esc_html_e( 'Save copy', 'pocket-tools' ); ?></button>
		<p class="pt-out" id="pt-reshape-out" role="status"></p>
	</section>
	<?php
}

/**
 * Rotate or flip. Originals stay in the library.
 */
function render_rotate_card(): void {
	?>
	<section class="pt-card pt-card-wide" data-pt-tool="rotate" data-pt-group="media" id="pt-rotate">
		<h2><?php esc_html_e( 'Rotate & flip', 'pocket-tools' ); ?></h2>
		<p><?php esc_html_e( 'Write a turned or mirrored copy through the WordPress image editor. The original stays.', 'pocket-tools' ); ?></p>
		<div class="pt-rotate-angles" role="group" aria-label="<?php esc_attr_e( 'Turn', 'pocket-tools' ); ?>">
			<button type="button" class="is-on" data-pt-angle="90"><?php esc_html_e( '90°', 'pocket-tools' ); ?></button>
			<button type="button" data-pt-angle="180"><?php esc_html_e( '180°', 'pocket-tools' ); ?></button>
			<button type="button" data-pt-angle="270"><?php esc_html_e( '270°', 'pocket-tools' ); ?></button>
		</div>
		<div class="pt-rotate-flips">
			<label>
				<input id="pt-rotate-h" type="checkbox" value="h">
				<?php esc_html_e( 'Flip horizontal', 'pocket-tools' ); ?>
			</label>
			<label>
				<input id="pt-rotate-v" type="checkbox" value="v">
				<?php esc_html_e( 'Flip vertical', 'pocket-tools' ); ?>
			</label>
		</div>
		<button type="button" class="pt-btn" id="pt-rotate-pick"><?php esc_html_e( 'Choose image', 'pocket-tools' ); ?></button>
		<button type="button" class="pt-btn pt-btn-accent" id="pt-rotate-go" disabled><?php esc_html_e( 'Save copy', 'pocket-tools' ); ?></button>
		<p class="pt-out" id="pt-rotate-out" role="status"></p>
	</section>
	<?php
}

/**
 * Re-encode without camera metadata. Original stays.
 */
function render_exif_card(): void {
	?>
	<section class="pt-card" data-pt-tool="exif" data-pt-group="media" id="pt-exif">
		<h2><?php esc_html_e( 'Strip metadata', 'pocket-tools' ); ?></h2>
		<p><?php esc_html_e( 'Write a re-encoded copy through the WordPress image editor. Camera EXIF does not come along. The original stays.', 'pocket-tools' ); ?></p>
		<button type="button" class="pt-btn" id="pt-exif-pick"><?php esc_html_e( 'Choose image', 'pocket-tools' ); ?></button>
		<button type="button" class="pt-btn pt-btn-accent" id="pt-exif-go" disabled><?php esc_html_e( 'Save clean copy', 'pocket-tools' ); ?></button>
		<p class="pt-out" id="pt-exif-out" role="status"></p>
	</section>
	<?php
}

/**
 * Sideload card.
 */
function render_sideload_card(): void {
	?>
	<section class="pt-card" data-pt-tool="sideload" data-pt-group="media">
		<h2><?php esc_html_e( 'Sideload a file', 'pocket-tools' ); ?></h2>
		<p><?php esc_html_e( 'Fetch a public http(s) URL into the Media Library. Private hosts are refused.', 'pocket-tools' ); ?></p>
		<label>
			<span><?php esc_html_e( 'Direct URL', 'pocket-tools' ); ?></span>
			<input id="pt-sideload-url" type="url" placeholder="https://example.com/photo.jpg" autocomplete="off">
		</label>
		<button type="button" class="pt-btn pt-btn-accent" id="pt-sideload-go"><?php esc_html_e( 'Sideload', 'pocket-tools' ); ?></button>
		<p class="pt-out" id="pt-sideload-out" role="status"></p>
	</section>
	<?php
}

/**
 * Paste or drop a local image. No remote fetch.
 */
function render_paste_card(): void {
	?>
	<section class="pt-card pt-card-wide" data-pt-tool="paste" data-pt-group="media" id="pt-paste">
		<h2><?php esc_html_e( 'Paste an image', 'pocket-tools' ); ?></h2>
		<p><?php esc_html_e( 'Drop a file, pick one, or paste a screenshot. It stays on this site. JPEG, PNG, GIF, and WebP, up to 2 MB. Nothing is fetched from the network.', 'pocket-tools' ); ?></p>
		<label class="pt-drop" id="pt-paste-drop" for="pt-paste-file">
			<span><?php esc_html_e( 'Drop an image here, or choose a file', 'pocket-tools' ); ?></span>
			<input id="pt-paste-file" type="file" accept="image/jpeg,image/png,image/gif,image/webp">
		</label>
		<p class="pt-out" id="pt-paste-out" role="status"></p>
	</section>
	<?php
}

/**
 * Replace the bytes of an existing image. The attachment ID stays.
 */
function render_replace_card(): void {
	$report = size_preview();
	if ( is_wp_error( $report ) ) {
		$report = array(
			'items'   => array(),
			'scanned' => 0,
		);
	}
	?>
	<section class="pt-card pt-card-wide" data-pt-tool="replace" data-pt-group="media" id="pt-replace">
		<h2><?php esc_html_e( 'Replace file', 'pocket-tools' ); ?></h2>
		<p><?php esc_html_e( 'Swap the original bytes of an existing library image. The ID stays, so every post that already uses it keeps the same attachment. JPEG, PNG, GIF, and WebP, up to 2 MB.', 'pocket-tools' ); ?></p>
		<p id="pt-replace-status" class="pt-out" role="status">
			<?php
			if ( empty( $report['items'] ) ) {
				esc_html_e( 'No images in the last forty.', 'pocket-tools' );
			} else {
				echo esc_html(
					sprintf(
						/* translators: 1: listed images, 2: images scanned */
						__( '%1$s recent images in the last %2$s.', 'pocket-tools' ),
						number_format_i18n( count( $report['items'] ) ),
						number_format_i18n( (int) $report['scanned'] )
					)
				);
			}
			?>
		</p>
		<div class="pt-row">
			<button type="button" class="pt-btn" id="pt-replace-scan"><?php esc_html_e( 'Scan again', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn" id="pt-replace-pick"><?php esc_html_e( 'Choose image', 'pocket-tools' ); ?></button>
			<label class="pt-drop" for="pt-replace-file">
				<span><?php esc_html_e( 'Replacement file', 'pocket-tools' ); ?></span>
				<input id="pt-replace-file" type="file" accept="image/jpeg,image/png,image/gif,image/webp">
			</label>
			<button type="button" class="pt-btn pt-btn-accent" id="pt-replace-go" disabled><?php esc_html_e( 'Replace in place', 'pocket-tools' ); ?></button>
		</div>
		<ul id="pt-replace-list" class="pt-sizes-list">
			<?php foreach ( $report['items'] as $item ) : ?>
				<li>
					<?php if ( $item['thumb'] ) : ?>
						<img src="<?php echo esc_url( $item['thumb'] ); ?>" alt="" width="48" height="48">
					<?php endif; ?>
					<button type="button" data-pt-replace-id="<?php echo esc_attr( (string) $item['id'] ); ?>">
						<?php echo esc_html( $item['title'] ); ?>
					</button>
					<?php if ( $item['edit'] ) : ?>
						<a href="<?php echo esc_url( $item['edit'] ); ?>"><?php esc_html_e( 'Open in Media', 'pocket-tools' ); ?></a>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
		<p id="pt-replace-note" class="pt-out" role="status"></p>
	</section>
	<?php
}

/**
 * Stack rotate, flip, grayscale, and JPEG, then preview or undo.
 */
function render_recipe_card(): void {
	$report = size_preview();
	if ( is_wp_error( $report ) ) {
		$report = array(
			'items'   => array(),
			'scanned' => 0,
		);
	}
	?>
	<section class="pt-card pt-card-wide" data-pt-tool="recipe" data-pt-group="media" id="pt-recipe">
		<h2><?php esc_html_e( 'Image recipe', 'pocket-tools' ); ?></h2>
		<p><?php esc_html_e( 'Stack rotate, flip, grayscale, and JPEG on one library image. Preview writes temp files only. Save makes one copy. Undo moves that copy to the trash. The original stays.', 'pocket-tools' ); ?></p>
		<p id="pt-recipe-status" class="pt-out" role="status">
			<?php
			if ( empty( $report['items'] ) ) {
				esc_html_e( 'No images in the last forty.', 'pocket-tools' );
			} else {
				echo esc_html(
					sprintf(
						/* translators: 1: listed images, 2: images scanned */
						__( '%1$s recent images in the last %2$s.', 'pocket-tools' ),
						number_format_i18n( count( $report['items'] ) ),
						number_format_i18n( (int) $report['scanned'] )
					)
				);
			}
			?>
		</p>
		<div class="pt-rotate-angles" id="pt-recipe-steps" role="group" aria-label="<?php esc_attr_e( 'Recipe steps', 'pocket-tools' ); ?>">
			<button type="button" data-pt-recipe-step="rotate90"><?php esc_html_e( 'Rotate 90°', 'pocket-tools' ); ?></button>
			<button type="button" data-pt-recipe-step="flip"><?php esc_html_e( 'Flip horizontal', 'pocket-tools' ); ?></button>
			<button type="button" data-pt-recipe-step="gray"><?php esc_html_e( 'Grayscale', 'pocket-tools' ); ?></button>
			<button type="button" data-pt-recipe-step="jpeg"><?php esc_html_e( 'Save as JPEG', 'pocket-tools' ); ?></button>
		</div>
		<div class="pt-row">
			<button type="button" class="pt-btn" id="pt-recipe-scan"><?php esc_html_e( 'Scan again', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn" id="pt-recipe-pick"><?php esc_html_e( 'Choose image', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn" id="pt-recipe-preview" disabled><?php esc_html_e( 'Preview', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn pt-btn-accent" id="pt-recipe-go" disabled><?php esc_html_e( 'Save copy', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn" id="pt-recipe-undo" disabled><?php esc_html_e( 'Undo copy', 'pocket-tools' ); ?></button>
		</div>
		<ul id="pt-recipe-list" class="pt-sizes-list">
			<?php foreach ( $report['items'] as $item ) : ?>
				<li>
					<?php if ( $item['thumb'] ) : ?>
						<img src="<?php echo esc_url( $item['thumb'] ); ?>" alt="" width="48" height="48">
					<?php endif; ?>
					<button type="button" data-pt-recipe-id="<?php echo esc_attr( (string) $item['id'] ); ?>">
						<?php echo esc_html( $item['title'] ); ?>
					</button>
					<?php if ( $item['edit'] ) : ?>
						<a href="<?php echo esc_url( $item['edit'] ); ?>"><?php esc_html_e( 'Open in Media', 'pocket-tools' ); ?></a>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
		<div class="pt-recipe-frame">
			<img id="pt-recipe-thumb" alt="" width="64" height="64" hidden>
			<p id="pt-recipe-note" class="pt-out" role="status"></p>
		</div>
	</section>
	<?php
}

/**
 * Pin, place, and swap sit on one Media-tab stage.
 */
function render_stage(): void {
	?>
	<section class="pt-stage" id="pt-stage" data-pt-desk="stage" data-pt-group="media" aria-labelledby="pt-stage-title">
		<header class="pt-desk-head">
			<p class="pt-kicker"><?php esc_html_e( 'Picture stage', 'pocket-tools' ); ?></p>
			<h2 id="pt-stage-title"><?php esc_html_e( 'Pin, place, swap', 'pocket-tools' ); ?></h2>
			<p class="pt-sub"><?php esc_html_e( 'Put a library image on a post you can edit. Preview first. Undo restores the previous featured image or content.', 'pocket-tools' ); ?></p>
		</header>
		<div class="pt-stage-grid">
			<?php
			render_pin_card();
			render_place_card();
			render_swap_card();
			?>
		</div>
	</section>
	<?php
}

/**
 * Pin a library image as the featured image of a post you can edit.
 */
function render_pin_card(): void {
	$images = size_preview();
	if ( is_wp_error( $images ) ) {
		$images = array(
			'items'   => array(),
			'scanned' => 0,
		);
	}
	$posts = pin_posts();
	if ( is_wp_error( $posts ) ) {
		$posts = array(
			'items'   => array(),
			'scanned' => 0,
		);
	}
	?>
	<section class="pt-card pt-card-wide" data-pt-tool="pin" data-pt-group="media" id="pt-pin">
		<h2><?php esc_html_e( 'Pin to a post', 'pocket-tools' ); ?></h2>
		<p><?php esc_html_e( 'Pick a library image and a post you can edit. Preview names the swap. Pin sets the featured image. Undo restores the previous one.', 'pocket-tools' ); ?></p>
		<p id="pt-pin-status" class="pt-out" role="status">
			<?php
			if ( empty( $images['items'] ) || empty( $posts['items'] ) ) {
				esc_html_e( 'No images or posts in the last twenty.', 'pocket-tools' );
			} else {
				echo esc_html(
					sprintf(
						/* translators: 1: listed images, 2: images scanned */
						__( '%1$s recent images in the last %2$s.', 'pocket-tools' ),
						number_format_i18n( count( $images['items'] ) ),
						number_format_i18n( (int) $images['scanned'] )
					)
				);
			}
			?>
		</p>
		<div class="pt-row">
			<button type="button" class="pt-btn" id="pt-pin-scan"><?php esc_html_e( 'Scan again', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn" id="pt-pin-pick"><?php esc_html_e( 'Choose image', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn" id="pt-pin-preview" disabled><?php esc_html_e( 'Preview', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn pt-btn-accent" id="pt-pin-go" disabled><?php esc_html_e( 'Pin', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn" id="pt-pin-undo" disabled><?php esc_html_e( 'Undo pin', 'pocket-tools' ); ?></button>
		</div>
		<ul id="pt-pin-images" class="pt-sizes-list">
			<?php foreach ( $images['items'] as $item ) : ?>
				<li>
					<?php if ( $item['thumb'] ) : ?>
						<img src="<?php echo esc_url( $item['thumb'] ); ?>" alt="" width="48" height="48">
					<?php endif; ?>
					<button type="button" data-pt-pin-image="<?php echo esc_attr( (string) $item['id'] ); ?>">
						<?php echo esc_html( $item['title'] ); ?>
					</button>
					<?php if ( $item['edit'] ) : ?>
						<a href="<?php echo esc_url( $item['edit'] ); ?>"><?php esc_html_e( 'Open in Media', 'pocket-tools' ); ?></a>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
		<ul id="pt-pin-posts" class="pt-sizes-list">
			<?php foreach ( $posts['items'] as $item ) : ?>
				<li>
					<button type="button" data-pt-pin-post="<?php echo esc_attr( (string) $item['id'] ); ?>">
						<?php echo esc_html( $item['title'] ); ?>
					</button>
				</li>
			<?php endforeach; ?>
		</ul>
		<p id="pt-pin-note" class="pt-out" role="status"></p>
	</section>
	<?php
}

/**
 * Place a library image into a post you can edit.
 */
function render_place_card(): void {
	$images = size_preview();
	if ( is_wp_error( $images ) ) {
		$images = array(
			'items'   => array(),
			'scanned' => 0,
		);
	}
	$posts = pin_posts();
	if ( is_wp_error( $posts ) ) {
		$posts = array(
			'items'   => array(),
			'scanned' => 0,
		);
	}
	?>
	<section class="pt-card pt-card-wide" data-pt-tool="place" data-pt-group="media" id="pt-place">
		<h2><?php esc_html_e( 'Place in a post', 'pocket-tools' ); ?></h2>
		<p><?php esc_html_e( 'Pick a library image and a post you can edit. Preview shows the figure as text. Place appends it. Undo restores the previous content.', 'pocket-tools' ); ?></p>
		<p id="pt-place-status" class="pt-out" role="status">
			<?php
			if ( empty( $images['items'] ) || empty( $posts['items'] ) ) {
				esc_html_e( 'No images or posts in the last twenty.', 'pocket-tools' );
			} else {
				echo esc_html(
					sprintf(
						/* translators: 1: listed images, 2: images scanned */
						__( '%1$s recent images in the last %2$s.', 'pocket-tools' ),
						number_format_i18n( count( $images['items'] ) ),
						number_format_i18n( (int) $images['scanned'] )
					)
				);
			}
			?>
		</p>
		<div class="pt-row">
			<button type="button" class="pt-btn" id="pt-place-scan"><?php esc_html_e( 'Scan again', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn" id="pt-place-pick"><?php esc_html_e( 'Choose image', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn" id="pt-place-preview" disabled><?php esc_html_e( 'Preview', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn pt-btn-accent" id="pt-place-go" disabled><?php esc_html_e( 'Place', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn" id="pt-place-undo" disabled><?php esc_html_e( 'Undo place', 'pocket-tools' ); ?></button>
		</div>
		<ul id="pt-place-images" class="pt-sizes-list">
			<?php foreach ( $images['items'] as $item ) : ?>
				<li>
					<?php if ( $item['thumb'] ) : ?>
						<img src="<?php echo esc_url( $item['thumb'] ); ?>" alt="" width="48" height="48">
					<?php endif; ?>
					<button type="button" data-pt-place-image="<?php echo esc_attr( (string) $item['id'] ); ?>">
						<?php echo esc_html( $item['title'] ); ?>
					</button>
					<?php if ( $item['edit'] ) : ?>
						<a href="<?php echo esc_url( $item['edit'] ); ?>"><?php esc_html_e( 'Open in Media', 'pocket-tools' ); ?></a>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
		<ul id="pt-place-posts" class="pt-sizes-list">
			<?php foreach ( $posts['items'] as $item ) : ?>
				<li>
					<button type="button" data-pt-place-post="<?php echo esc_attr( (string) $item['id'] ); ?>">
						<?php echo esc_html( $item['title'] ); ?>
					</button>
				</li>
			<?php endforeach; ?>
		</ul>
		<p id="pt-place-copy" class="pt-out" hidden></p>
		<p id="pt-place-note" class="pt-out" role="status"></p>
	</section>
	<?php
}

/**
 * Swap the first picture in a post you can edit.
 */
function render_swap_card(): void {
	$images = size_preview();
	if ( is_wp_error( $images ) ) {
		$images = array(
			'items'   => array(),
			'scanned' => 0,
		);
	}
	$posts = swap_posts();
	if ( is_wp_error( $posts ) ) {
		$posts = array(
			'items'   => array(),
			'scanned' => 0,
		);
	}
	?>
	<section class="pt-card pt-card-wide" data-pt-tool="swap" data-pt-group="media" id="pt-swap">
		<h2><?php esc_html_e( 'Swap the picture', 'pocket-tools' ); ?></h2>
		<p><?php esc_html_e( 'Pick a library image and a post that already has a picture. Preview shows the new figure as text. Swap replaces the first one. Undo restores the previous content.', 'pocket-tools' ); ?></p>
		<p id="pt-swap-status" class="pt-out" role="status">
			<?php
			if ( empty( $images['items'] ) || empty( $posts['items'] ) ) {
				esc_html_e( 'No images or pictured posts in the last twenty.', 'pocket-tools' );
			} else {
				echo esc_html(
					sprintf(
						/* translators: 1: listed images, 2: images scanned */
						__( '%1$s recent images in the last %2$s.', 'pocket-tools' ),
						number_format_i18n( count( $images['items'] ) ),
						number_format_i18n( (int) $images['scanned'] )
					)
				);
			}
			?>
		</p>
		<div class="pt-row">
			<button type="button" class="pt-btn" id="pt-swap-scan"><?php esc_html_e( 'Scan again', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn" id="pt-swap-pick"><?php esc_html_e( 'Choose image', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn" id="pt-swap-preview" disabled><?php esc_html_e( 'Preview', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn pt-btn-accent" id="pt-swap-go" disabled><?php esc_html_e( 'Swap', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn" id="pt-swap-undo" disabled><?php esc_html_e( 'Undo swap', 'pocket-tools' ); ?></button>
		</div>
		<ul id="pt-swap-images" class="pt-sizes-list">
			<?php foreach ( $images['items'] as $item ) : ?>
				<li>
					<?php if ( $item['thumb'] ) : ?>
						<img src="<?php echo esc_url( $item['thumb'] ); ?>" alt="" width="48" height="48">
					<?php endif; ?>
					<button type="button" data-pt-swap-image="<?php echo esc_attr( (string) $item['id'] ); ?>">
						<?php echo esc_html( $item['title'] ); ?>
					</button>
					<?php if ( $item['edit'] ) : ?>
						<a href="<?php echo esc_url( $item['edit'] ); ?>"><?php esc_html_e( 'Open in Media', 'pocket-tools' ); ?></a>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
		<ul id="pt-swap-posts" class="pt-sizes-list">
			<?php foreach ( $posts['items'] as $item ) : ?>
				<li>
					<button type="button" data-pt-swap-post="<?php echo esc_attr( (string) $item['id'] ); ?>">
						<?php echo esc_html( $item['title'] ); ?>
					</button>
				</li>
			<?php endforeach; ?>
		</ul>
		<p id="pt-swap-copy" class="pt-out" hidden></p>
		<p id="pt-swap-note" class="pt-out" role="status"></p>
	</section>
	<?php
}

/**
 * Images missing alternative text, with an inline save field.
 */
function render_alt_card(): void {
	$report = missing_alt_images( 12 );
	?>
	<section class="pt-card pt-card-wide" data-pt-tool="alt" data-pt-group="media" id="pt-alt">
		<h2><?php esc_html_e( 'Alt text clinic', 'pocket-tools' ); ?></h2>
		<p><?php esc_html_e( 'Recent images whose alternative text is empty. Saving writes the same field the Media Library uses — nothing extra is stored.', 'pocket-tools' ); ?></p>
		<p id="pt-alt-count" class="pt-out">
			<?php
			echo esc_html(
				sprintf(
					/* translators: 1: images missing alt, 2: images scanned */
					__( '%1$s of the last %2$s images are missing alternative text.', 'pocket-tools' ),
					number_format_i18n( (int) $report['missing'] ),
					number_format_i18n( (int) $report['scanned'] )
				)
			);
			?>
		</p>
		<div id="pt-alt-list">
			<?php if ( ! $report['items'] ) : ?>
				<p id="pt-alt-empty" class="pt-out"><?php esc_html_e( 'Every recent image already has alternative text. Nice.', 'pocket-tools' ); ?></p>
			<?php else : ?>
				<?php foreach ( $report['items'] as $item ) : ?>
					<div class="pt-alt-row" data-pt-alt="<?php echo esc_attr( (string) $item['id'] ); ?>">
						<?php if ( $item['thumb'] ) : ?>
							<img src="<?php echo esc_url( $item['thumb'] ); ?>" alt="" width="48" height="48">
						<?php endif; ?>
						<div class="pt-alt-meta">
							<strong><?php echo esc_html( $item['title'] ); ?></strong>
							<?php if ( $item['edit'] ) : ?>
								<a href="<?php echo esc_url( $item['edit'] ); ?>"><?php esc_html_e( 'Open in Media', 'pocket-tools' ); ?></a>
							<?php endif; ?>
						</div>
						<label>
							<span class="screen-reader-text"><?php esc_html_e( 'Alternative text', 'pocket-tools' ); ?></span>
							<input type="text" data-pt-alt-input autocomplete="off" placeholder="<?php esc_attr_e( 'Describe the image', 'pocket-tools' ); ?>">
						</label>
						<button type="button" class="pt-btn pt-btn-accent" data-pt-alt-save><?php esc_html_e( 'Save alt', 'pocket-tools' ); ?></button>
					</div>
				<?php endforeach; ?>
			<?php endif; ?>
		</div>
	</section>
	<?php
}

/**
 * QR card.
 */
function render_qr_card(): void {
	?>
	<section class="pt-card" data-pt-tool="qr" data-pt-group="fun"<?php card_hidden( 'fun' ); ?>>
		<h2><?php esc_html_e( 'QR code', 'pocket-tools' ); ?></h2>
		<p><?php esc_html_e( 'Encoded here, not by a third-party API.', 'pocket-tools' ); ?></p>
		<label>
			<span><?php esc_html_e( 'Text or URL', 'pocket-tools' ); ?></span>
			<textarea id="pt-qr-text" rows="3"></textarea>
		</label>
		<button type="button" class="pt-btn pt-btn-accent" id="pt-qr-go"><?php esc_html_e( 'Generate', 'pocket-tools' ); ?></button>
		<div id="pt-qr-out" class="pt-qr" aria-live="polite"></div>
	</section>
	<?php
}

/**
 * Chart card.
 */
function render_chart_card(): void {
	?>
	<section class="pt-card pt-card-wide" data-pt-tool="chart" data-pt-group="fun"<?php card_hidden( 'fun' ); ?>>
		<h2><?php esc_html_e( 'Chart from table', 'pocket-tools' ); ?></h2>
		<p><?php esc_html_e( 'Paste CSV. First column is the label; the rest should be numbers.', 'pocket-tools' ); ?></p>
		<label>
			<span><?php esc_html_e( 'CSV', 'pocket-tools' ); ?></span>
			<textarea id="pt-chart-csv" rows="6">Month,Views
Jan,120
Feb,180
Mar,150
Apr,240</textarea>
		</label>
		<div class="pt-row">
			<button type="button" class="pt-btn pt-btn-accent" id="pt-chart-go"><?php esc_html_e( 'Draw', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn" id="pt-chart-svg"><?php esc_html_e( 'Download SVG', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn" id="pt-chart-png"><?php esc_html_e( 'Download PNG', 'pocket-tools' ); ?></button>
		</div>
		<div id="pt-chart-out" class="pt-chart"></div>
	</section>
	<?php
}

/**
 * Auditor, outline, and stitch sit on one Text-tab desk.
 */
function render_copy_desk(): void {
	?>
	<section class="pt-copy-desk" id="pt-copy-desk" data-pt-desk="copy" data-pt-group="text"<?php card_hidden( 'text' ); ?> aria-labelledby="pt-copy-desk-title">
		<header class="pt-desk-head">
			<p class="pt-kicker"><?php esc_html_e( 'Copy desk', 'pocket-tools' ); ?></p>
			<h2 id="pt-copy-desk-title"><?php esc_html_e( 'Audit, outline, stitch', 'pocket-tools' ); ?></h2>
			<p class="pt-sub"><?php esc_html_e( 'Three local reports on one desk. Preview, apply, undo. Nothing is fetched from the web.', 'pocket-tools' ); ?></p>
		</header>
		<div class="pt-copy-desk-grid">
			<?php
			render_audit_card();
			render_outline_card();
			render_stitch_card();
			?>
		</div>
	</section>
	<?php
}

/**
 * Local content-link and SEO desk. Never fetches URLs.
 */
function render_audit_card(): void {
	$report = audit_posts();
	if ( is_wp_error( $report ) ) {
		$report = array(
			'items'   => array(),
			'scanned' => 0,
		);
	}
	?>
	<section class="pt-card pt-card-wide pt-audit" data-pt-tool="audit" data-pt-group="text"<?php card_hidden( 'text' ); ?> id="pt-audit">
		<p class="pt-kicker"><?php esc_html_e( 'Content desk', 'pocket-tools' ); ?></p>
		<h2><?php esc_html_e( 'Content auditor', 'pocket-tools' ); ?></h2>
		<p><?php esc_html_e( 'Scan recent posts for missing alternative text, empty links, empty excerpts, and a missing featured image. Preview the local fixes, apply the ones you pick, then undo. Nothing is fetched from the web.', 'pocket-tools' ); ?></p>
		<p id="pt-audit-status" class="pt-out" role="status">
			<?php
			if ( empty( $report['items'] ) ) {
				esc_html_e( 'No local content issues in the last forty posts.', 'pocket-tools' );
			} else {
				echo esc_html(
					sprintf(
						/* translators: 1: posts with issues, 2: posts scanned */
						__( '%1$s posts with issues in the last %2$s.', 'pocket-tools' ),
						number_format_i18n( count( $report['items'] ) ),
						number_format_i18n( (int) $report['scanned'] )
					)
				);
			}
			?>
		</p>
		<div class="pt-row">
			<button type="button" class="pt-btn" id="pt-audit-scan"><?php esc_html_e( 'Scan again', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn" id="pt-audit-preview" disabled><?php esc_html_e( 'Preview fixes', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn pt-btn-go" id="pt-audit-go" disabled><?php esc_html_e( 'Fix selected issues', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn" id="pt-audit-undo" disabled><?php esc_html_e( 'Undo', 'pocket-tools' ); ?></button>
		</div>
		<p id="pt-audit-note" class="pt-out" role="status"></p>
		<pre id="pt-audit-copy" class="pt-pre" hidden></pre>
		<div id="pt-audit-out" class="pt-audit-board">
			<?php foreach ( $report['items'] as $item ) : ?>
				<button type="button" class="pt-audit-post" data-pt-audit-id="<?php echo esc_attr( (string) $item['id'] ); ?>" data-pt-audit-codes="<?php echo esc_attr( implode( ',', wp_list_pluck( $item['issues'], 'code' ) ) ); ?>">
					<strong><?php echo esc_html( (string) $item['title'] ); ?></strong>
					<span class="pt-audit-n">
						<?php
						$issue_n = (int) $item['n'];
						echo esc_html(
							sprintf(
								/* translators: %s: issue count */
								_n( '%s issue', '%s issues', $issue_n, 'pocket-tools' ),
								number_format_i18n( $issue_n )
							)
						);
						?>
					</span>
					<span class="pt-audit-chips">
						<?php foreach ( $item['issues'] as $issue ) : ?>
							<span class="pt-audit-chip" data-pt-audit-code="<?php echo esc_attr( (string) $issue['code'] ); ?>">
								<?php echo esc_html( (string) $issue['label'] ); ?>
							</span>
						<?php endforeach; ?>
					</span>
				</button>
			<?php endforeach; ?>
		</div>
	</section>
	<?php
}

/**
 * Heading outline desk. Local markup only.
 */
function render_outline_card(): void {
	$report = outline_posts();
	if ( is_wp_error( $report ) ) {
		$report = array(
			'items'   => array(),
			'scanned' => 0,
		);
	}
	?>
	<section class="pt-card pt-card-wide pt-outline" data-pt-tool="outline" data-pt-group="text"<?php card_hidden( 'text' ); ?> id="pt-outline">
		<p class="pt-kicker"><?php esc_html_e( 'Outline desk', 'pocket-tools' ); ?></p>
		<h2><?php esc_html_e( 'Heading outline', 'pocket-tools' ); ?></h2>
		<p><?php esc_html_e( 'Scan recent posts for outlines that start too deep, skip a level, or use more than one heading 1. Preview the straightened headings, apply the ones you pick, then undo.', 'pocket-tools' ); ?></p>
		<p id="pt-outline-status" class="pt-out" role="status">
			<?php
			if ( empty( $report['items'] ) ) {
				esc_html_e( 'No crooked outlines in the last forty posts.', 'pocket-tools' );
			} else {
				echo esc_html(
					sprintf(
						/* translators: 1: posts with outline issues, 2: posts scanned */
						__( '%1$s outlines in the last %2$s.', 'pocket-tools' ),
						number_format_i18n( count( $report['items'] ) ),
						number_format_i18n( (int) $report['scanned'] )
					)
				);
			}
			?>
		</p>
		<div class="pt-row">
			<button type="button" class="pt-btn" id="pt-outline-scan"><?php esc_html_e( 'Scan again', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn" id="pt-outline-preview" disabled><?php esc_html_e( 'Preview outline', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn pt-btn-go" id="pt-outline-go" disabled><?php esc_html_e( 'Straighten selected', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn" id="pt-outline-undo" disabled><?php esc_html_e( 'Undo', 'pocket-tools' ); ?></button>
		</div>
		<p id="pt-outline-note" class="pt-out" role="status"></p>
		<pre id="pt-outline-copy" class="pt-pre" hidden></pre>
		<div id="pt-outline-out" class="pt-outline-board">
			<?php foreach ( $report['items'] as $item ) : ?>
				<button type="button" class="pt-outline-post" data-pt-outline-id="<?php echo esc_attr( (string) $item['id'] ); ?>" data-pt-outline-codes="<?php echo esc_attr( implode( ',', wp_list_pluck( $item['issues'], 'code' ) ) ); ?>">
					<strong><?php echo esc_html( (string) $item['title'] ); ?></strong>
					<span class="pt-outline-n">
						<?php
						$issue_n = (int) $item['n'];
						echo esc_html(
							sprintf(
								/* translators: %s: outline issue count */
								_n( '%s issue', '%s issues', $issue_n, 'pocket-tools' ),
								number_format_i18n( $issue_n )
							)
						);
						?>
					</span>
					<span class="pt-outline-ladder">
						<?php foreach ( $item['heads'] as $head ) : ?>
							<span class="pt-outline-head" data-pt-outline-level="<?php echo esc_attr( (string) $head['level'] ); ?>">
								<em><?php echo esc_html( 'H' . (string) $head['level'] ); ?></em>
								<span><?php echo esc_html( '' !== (string) $head['text'] ? (string) $head['text'] : __( 'Heading', 'pocket-tools' ) ); ?></span>
							</span>
						<?php endforeach; ?>
					</span>
					<span class="pt-outline-chips">
						<?php foreach ( $item['issues'] as $issue ) : ?>
							<span class="pt-outline-chip" data-pt-outline-code="<?php echo esc_attr( (string) $issue['code'] ); ?>">
								<?php echo esc_html( (string) $issue['label'] ); ?>
							</span>
						<?php endforeach; ?>
					</span>
				</button>
			<?php endforeach; ?>
		</div>
	</section>
	<?php
}

/**
 * Internal stitch desk. Local markup only.
 */
function render_stitch_card(): void {
	$report = stitch_board();
	if ( is_wp_error( $report ) ) {
		$report = array(
			'hubs'    => array(),
			'orphans' => array(),
			'scanned' => 0,
		);
	}
	?>
	<section class="pt-card pt-card-wide pt-stitch" data-pt-tool="stitch" data-pt-group="text"<?php card_hidden( 'text' ); ?> id="pt-stitch">
		<p class="pt-kicker"><?php esc_html_e( 'Link desk', 'pocket-tools' ); ?></p>
		<h2><?php esc_html_e( 'Internal stitch', 'pocket-tools' ); ?></h2>
		<p><?php esc_html_e( 'See which recent posts are never mentioned by the others. Pick a hub and an unlinked title, preview the mention, stitch it in, then undo. Same-site links only — nothing is fetched.', 'pocket-tools' ); ?></p>
		<p id="pt-stitch-status" class="pt-out" role="status">
			<?php
			if ( empty( $report['orphans'] ) ) {
				esc_html_e( 'No unlinked posts in the last forty.', 'pocket-tools' );
			} else {
				echo esc_html(
					sprintf(
						/* translators: 1: unlinked posts, 2: posts scanned */
						__( '%1$s unlinked in the last %2$s.', 'pocket-tools' ),
						number_format_i18n( count( $report['orphans'] ) ),
						number_format_i18n( (int) $report['scanned'] )
					)
				);
			}
			?>
		</p>
		<div class="pt-row">
			<button type="button" class="pt-btn" id="pt-stitch-scan"><?php esc_html_e( 'Scan again', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn" id="pt-stitch-preview" disabled><?php esc_html_e( 'Preview stitch', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn pt-btn-go" id="pt-stitch-go" disabled><?php esc_html_e( 'Stitch mention', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn" id="pt-stitch-undo" disabled><?php esc_html_e( 'Undo', 'pocket-tools' ); ?></button>
		</div>
		<p id="pt-stitch-note" class="pt-out" role="status"></p>
		<pre id="pt-stitch-copy" class="pt-pre" hidden></pre>
		<div class="pt-stitch-lanes">
			<section class="pt-stitch-lane">
				<h3><?php esc_html_e( 'Hubs', 'pocket-tools' ); ?></h3>
				<div id="pt-stitch-hubs" class="pt-stitch-stack">
					<?php foreach ( $report['hubs'] as $item ) : ?>
						<button type="button" class="pt-stitch-card" data-pt-stitch-role="hub" data-pt-stitch-id="<?php echo esc_attr( (string) $item['id'] ); ?>">
							<em><?php echo esc_html( number_format_i18n( (int) $item['inbound'] ) ); ?></em>
							<strong><?php echo esc_html( (string) $item['title'] ); ?></strong>
							<span><?php echo esc_html( sprintf( /* translators: %s: outbound count */ _n( '%s outbound', '%s outbound', (int) $item['outbound'], 'pocket-tools' ), number_format_i18n( (int) $item['outbound'] ) ) ); ?></span>
						</button>
					<?php endforeach; ?>
				</div>
			</section>
			<section class="pt-stitch-lane">
				<h3><?php esc_html_e( 'Unlinked', 'pocket-tools' ); ?></h3>
				<div id="pt-stitch-orphans" class="pt-stitch-stack">
					<?php foreach ( $report['orphans'] as $item ) : ?>
						<button type="button" class="pt-stitch-card" data-pt-stitch-role="orphan" data-pt-stitch-id="<?php echo esc_attr( (string) $item['id'] ); ?>">
							<em><?php echo esc_html( number_format_i18n( (int) $item['inbound'] ) ); ?></em>
							<strong><?php echo esc_html( (string) $item['title'] ); ?></strong>
							<span><?php echo esc_html( sprintf( /* translators: %s: outbound count */ _n( '%s outbound', '%s outbound', (int) $item['outbound'], 'pocket-tools' ), number_format_i18n( (int) $item['outbound'] ) ) ); ?></span>
						</button>
					<?php endforeach; ?>
				</div>
			</section>
		</div>
	</section>
	<?php
}

/**
 * Colour card.
 */
function render_color_card(): void {
	?>
	<section class="pt-card" data-pt-tool="color" data-pt-group="text"<?php card_hidden( 'text' ); ?>>
		<h2><?php esc_html_e( 'Colour converter', 'pocket-tools' ); ?></h2>
		<label>
			<span><?php esc_html_e( 'Hex, rgb(), or hsl()', 'pocket-tools' ); ?></span>
			<input id="pt-color-in" type="text" value="#2ee6c8" autocomplete="off">
		</label>
		<div id="pt-color-swatch" class="pt-swatch" aria-hidden="true"></div>
		<pre id="pt-color-out" class="pt-pre"></pre>
	</section>
	<?php
}

/**
 * Slug card.
 */
function render_slug_card(): void {
	?>
	<section class="pt-card" data-pt-tool="slug" data-pt-group="text"<?php card_hidden( 'text' ); ?>>
		<h2><?php esc_html_e( 'Slug tester', 'pocket-tools' ); ?></h2>
		<p><?php esc_html_e( 'Uses WordPress sanitize_title, including Persian-friendly dashes.', 'pocket-tools' ); ?></p>
		<label>
			<span><?php esc_html_e( 'Title', 'pocket-tools' ); ?></span>
			<input id="pt-slug-in" type="text" autocomplete="off">
		</label>
		<p id="pt-slug-out" class="pt-pre"></p>
	</section>
	<?php
}

/**
 * Regex card.
 */
function render_regex_card(): void {
	?>
	<section class="pt-card" data-pt-tool="regex" data-pt-group="text"<?php card_hidden( 'text' ); ?>>
		<h2><?php esc_html_e( 'Regex tester', 'pocket-tools' ); ?></h2>
		<label>
			<span><?php esc_html_e( 'Pattern', 'pocket-tools' ); ?></span>
			<input id="pt-regex-pattern" type="text" value="\b[A-Z]{2,}\b" autocomplete="off">
		</label>
		<label>
			<span><?php esc_html_e( 'Sample', 'pocket-tools' ); ?></span>
			<textarea id="pt-regex-sample" rows="3">Hello WP and PHP.</textarea>
		</label>
		<p id="pt-regex-out" class="pt-pre" role="status"></p>
	</section>
	<?php
}

/**
 * Base64 card.
 */
function render_base64_card(): void {
	?>
	<section class="pt-card" data-pt-tool="base64" data-pt-group="text"<?php card_hidden( 'text' ); ?>>
		<h2><?php esc_html_e( 'Base64', 'pocket-tools' ); ?></h2>
		<label>
			<span><?php esc_html_e( 'Text', 'pocket-tools' ); ?></span>
			<textarea id="pt-b64-in" rows="3"></textarea>
		</label>
		<div class="pt-row">
			<button type="button" class="pt-btn" id="pt-b64-enc"><?php esc_html_e( 'Encode', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn" id="pt-b64-dec"><?php esc_html_e( 'Decode', 'pocket-tools' ); ?></button>
		</div>
		<pre id="pt-b64-out" class="pt-pre"></pre>
	</section>
	<?php
}

/**
 * Hash card.
 */
function render_hash_card(): void {
	?>
	<section class="pt-card" data-pt-tool="hash" data-pt-group="text"<?php card_hidden( 'text' ); ?>>
		<h2><?php esc_html_e( 'Hash', 'pocket-tools' ); ?></h2>
		<label>
			<span><?php esc_html_e( 'Text', 'pocket-tools' ); ?></span>
			<textarea id="pt-hash-in" rows="3"></textarea>
		</label>
		<p id="pt-hash-out" class="pt-pre"></p>
	</section>
	<?php
}

/**
 * JSON card.
 */
function render_json_card(): void {
	?>
	<section class="pt-card" data-pt-tool="json" data-pt-group="text"<?php card_hidden( 'text' ); ?>>
		<h2><?php esc_html_e( 'JSON formatter', 'pocket-tools' ); ?></h2>
		<label>
			<span><?php esc_html_e( 'JSON', 'pocket-tools' ); ?></span>
			<textarea id="pt-json-in" rows="5">{ "ok": true }</textarea>
		</label>
		<button type="button" class="pt-btn pt-btn-accent" id="pt-json-go"><?php esc_html_e( 'Format', 'pocket-tools' ); ?></button>
		<pre id="pt-json-out" class="pt-pre"></pre>
	</section>
	<?php
}

/**
 * Line-level compare. The texts never leave this request.
 */
function render_diff_card(): void {
	?>
	<section class="pt-card pt-card-wide" data-pt-tool="diff" data-pt-group="text"<?php card_hidden( 'text' ); ?> id="pt-diff">
		<h2><?php esc_html_e( 'Line diff', 'pocket-tools' ); ?></h2>
		<p><?php esc_html_e( 'Compare two drafts. Nothing is stored; the result is lines, not HTML.', 'pocket-tools' ); ?></p>
		<div class="pt-diff-pair">
			<label>
				<span><?php esc_html_e( 'Before', 'pocket-tools' ); ?></span>
				<textarea id="pt-diff-left" rows="8"></textarea>
			</label>
			<label>
				<span><?php esc_html_e( 'After', 'pocket-tools' ); ?></span>
				<textarea id="pt-diff-right" rows="8"></textarea>
			</label>
		</div>
		<label class="pt-check" for="pt-diff-trim">
			<input id="pt-diff-trim" type="checkbox" value="1">
			<?php esc_html_e( 'Ignore trailing spaces', 'pocket-tools' ); ?>
		</label>
		<button type="button" class="pt-btn pt-btn-accent" id="pt-diff-go"><?php esc_html_e( 'Compare', 'pocket-tools' ); ?></button>
		<p id="pt-diff-stats" class="pt-out" role="status"></p>
		<ol id="pt-diff-out" class="pt-diff-out"></ol>
	</section>
	<?php
}

/**
 * Compare stored revisions of a post the user can edit.
 */
function render_revisions_card(): void {
	$report = revision_posts();
	if ( is_wp_error( $report ) ) {
		$report = array(
			'items'   => array(),
			'scanned' => 0,
		);
	}
	?>
	<section class="pt-card pt-card-wide" data-pt-tool="revisions" data-pt-group="text"<?php card_hidden( 'text' ); ?> id="pt-revisions">
		<h2><?php esc_html_e( 'Revision compare', 'pocket-tools' ); ?></h2>
		<p><?php esc_html_e( 'Pick a post you can edit, then two stored copies. The line diff is the same engine as the paste compare. Nothing extra is stored.', 'pocket-tools' ); ?></p>
		<p id="pt-rev-status" class="pt-out" role="status">
			<?php
			if ( empty( $report['items'] ) ) {
				esc_html_e( 'No recent posts with revisions.', 'pocket-tools' );
			} else {
				echo esc_html(
					sprintf(
						/* translators: 1: listed posts, 2: posts scanned */
						__( '%1$s posts with revisions in the last %2$s.', 'pocket-tools' ),
						number_format_i18n( count( $report['items'] ) ),
						number_format_i18n( (int) $report['scanned'] )
					)
				);
			}
			?>
		</p>
		<div class="pt-row">
			<button type="button" class="pt-btn" id="pt-rev-scan"><?php esc_html_e( 'Scan again', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn pt-btn-accent" id="pt-rev-go" disabled><?php esc_html_e( 'Compare revisions', 'pocket-tools' ); ?></button>
		</div>
		<ul id="pt-rev-posts" class="pt-sizes-list">
			<?php foreach ( $report['items'] as $item ) : ?>
				<li>
					<button type="button" data-pt-rev-post="<?php echo esc_attr( (string) $item['id'] ); ?>">
						<?php echo esc_html( $item['title'] ); ?>
					</button>
					<?php if ( $item['edit'] ) : ?>
						<a href="<?php echo esc_url( $item['edit'] ); ?>"><?php esc_html_e( 'Edit', 'pocket-tools' ); ?></a>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
		<ul id="pt-rev-list" class="pt-sizes-list"></ul>
		<p id="pt-rev-note" class="pt-out" role="status"></p>
		<ol id="pt-rev-out" class="pt-diff-out"></ol>
	</section>
	<?php
}

/**
 * Unix / site-local clock. Nothing is stored.
 */
function render_clock_card(): void {
	?>
	<section class="pt-card" data-pt-tool="clock" data-pt-group="text"<?php card_hidden( 'text' ); ?> id="pt-clock">
		<h2><?php esc_html_e( 'Timestamp lab', 'pocket-tools' ); ?></h2>
		<p><?php esc_html_e( 'Unix seconds, milliseconds, or a datetime in the site timezone. Nothing is stored.', 'pocket-tools' ); ?></p>
		<label>
			<span><?php esc_html_e( 'When', 'pocket-tools' ); ?></span>
			<input id="pt-clock-in" type="text" autocomplete="off" placeholder="1609459200">
		</label>
		<div class="pt-row">
			<button type="button" class="pt-btn pt-btn-accent" id="pt-clock-go"><?php esc_html_e( 'Convert', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn" id="pt-clock-now"><?php esc_html_e( 'Now', 'pocket-tools' ); ?></button>
		</div>
		<p id="pt-clock-status" class="pt-out" role="status"></p>
		<dl id="pt-clock-out" class="pt-clock-out"></dl>
	</section>
	<?php
}

/**
 * Split a URL. Nothing is stored and nothing is fetched.
 */
function render_url_card(): void {
	?>
	<section class="pt-card" data-pt-tool="url" data-pt-group="text"<?php card_hidden( 'text' ); ?> id="pt-url">
		<h2><?php esc_html_e( 'URL lab', 'pocket-tools' ); ?></h2>
		<p><?php esc_html_e( 'Split a URL into host, path, and query. Nothing is fetched, and passwords in the URL are dropped.', 'pocket-tools' ); ?></p>
		<label>
			<span><?php esc_html_e( 'URL', 'pocket-tools' ); ?></span>
			<input id="pt-url-in" type="text" autocomplete="off" placeholder="https://example.com/path?x=1">
		</label>
		<div class="pt-row">
			<button type="button" class="pt-btn pt-btn-accent" id="pt-url-go"><?php esc_html_e( 'Parse', 'pocket-tools' ); ?></button>
		</div>
		<p id="pt-url-status" class="pt-out" role="status"></p>
		<dl id="pt-url-out" class="pt-clock-out"></dl>
	</section>
	<?php
}

/**
 * Match a local path. Nothing is stored and nothing is fetched.
 */
function render_rewrite_card(): void {
	?>
	<section class="pt-card" data-pt-tool="rewrite" data-pt-group="text"<?php card_hidden( 'text' ); ?> id="pt-rewrite">
		<h2><?php esc_html_e( 'Permalink lab', 'pocket-tools' ); ?></h2>
		<p><?php esc_html_e( 'Paste a path or a URL on this site. See the rewrite rule and the public post, if any. Nothing is fetched.', 'pocket-tools' ); ?></p>
		<label>
			<span><?php esc_html_e( 'Path or URL', 'pocket-tools' ); ?></span>
			<input id="pt-rewrite-in" type="text" autocomplete="off" placeholder="/hello-world/?p=1">
		</label>
		<div class="pt-row">
			<button type="button" class="pt-btn pt-btn-accent" id="pt-rewrite-go"><?php esc_html_e( 'Match', 'pocket-tools' ); ?></button>
		</div>
		<p id="pt-rewrite-status" class="pt-out" role="status"></p>
		<dl id="pt-rewrite-out" class="pt-clock-out"></dl>
	</section>
	<?php
}

/**
 * Preview wp_kses_post. The result is shown as text, never injected as HTML.
 */
function render_kses_card(): void {
	?>
	<section class="pt-card pt-card-wide" data-pt-tool="kses" data-pt-group="text"<?php card_hidden( 'text' ); ?> id="pt-kses">
		<h2><?php esc_html_e( 'KSES lab', 'pocket-tools' ); ?></h2>
		<p><?php esc_html_e( 'Paste HTML and see what WordPress would keep in a post. The preview is text, never injected.', 'pocket-tools' ); ?></p>
		<label>
			<span><?php esc_html_e( 'HTML', 'pocket-tools' ); ?></span>
			<textarea id="pt-kses-in" rows="6"></textarea>
		</label>
		<div class="pt-row">
			<button type="button" class="pt-btn pt-btn-accent" id="pt-kses-go"><?php esc_html_e( 'Filter', 'pocket-tools' ); ?></button>
		</div>
		<p id="pt-kses-status" class="pt-out" role="status"></p>
		<dl id="pt-kses-out" class="pt-clock-out"></dl>
	</section>
	<?php
}

/**
 * Preview is_email and antispambot. Nothing is mailed or stored.
 */
function render_email_card(): void {
	?>
	<section class="pt-card" data-pt-tool="email" data-pt-group="text"<?php card_hidden( 'text' ); ?> id="pt-email">
		<h2><?php esc_html_e( 'Email lab', 'pocket-tools' ); ?></h2>
		<p><?php esc_html_e( 'See what WordPress would accept as an email. The obfuscated form is text, never a mailto, and nothing is sent.', 'pocket-tools' ); ?></p>
		<label>
			<span><?php esc_html_e( 'Address', 'pocket-tools' ); ?></span>
			<input id="pt-email-in" type="text" autocomplete="off" placeholder="editor@example.com">
		</label>
		<div class="pt-row">
			<button type="button" class="pt-btn pt-btn-accent" id="pt-email-go"><?php esc_html_e( 'Check', 'pocket-tools' ); ?></button>
		</div>
		<p id="pt-email-status" class="pt-out" role="status"></p>
		<dl id="pt-email-out" class="pt-clock-out"></dl>
	</section>
	<?php
}

/**
 * Autoload weight and a few other site-health numbers. Read-only.
 */
function render_pulse_card(): void {
	$pulse = site_pulse();
	?>
	<section class="pt-card pt-card-wide" data-pt-tool="pulse" data-pt-group="site"<?php card_hidden( 'site' ); ?> id="pt-pulse">
		<h2><?php esc_html_e( 'Site pulse', 'pocket-tools' ); ?></h2>
		<p><?php esc_html_e( 'What WordPress loads on every request. Names and sizes only — this card does not edit options.', 'pocket-tools' ); ?></p>
		<ul class="pt-pulse-stats" id="pt-pulse-stats">
			<li data-pt-pulse="autoload">
				<strong><?php echo esc_html( format_bytes( (int) $pulse['autoload_bytes'] ) ); ?></strong>
				<span><?php esc_html_e( 'Autoloaded options', 'pocket-tools' ); ?></span>
			</li>
			<li data-pt-pulse="transients">
				<strong><?php echo esc_html( number_format_i18n( (int) $pulse['transients'] ) ); ?></strong>
				<span><?php esc_html_e( 'Transients', 'pocket-tools' ); ?></span>
			</li>
			<li data-pt-pulse="rewrites">
				<strong><?php echo esc_html( number_format_i18n( (int) $pulse['rewrites'] ) ); ?></strong>
				<span><?php esc_html_e( 'Rewrite rules', 'pocket-tools' ); ?></span>
			</li>
			<li data-pt-pulse="cron">
				<strong><?php echo esc_html( number_format_i18n( (int) $pulse['cron'] ) ); ?></strong>
				<span><?php esc_html_e( 'Cron events', 'pocket-tools' ); ?></span>
			</li>
		</ul>
		<?php if ( $pulse['autoload'] ) : ?>
			<table class="pt-table" id="pt-pulse-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Option', 'pocket-tools' ); ?></th>
						<th><?php esc_html_e( 'Size', 'pocket-tools' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $pulse['autoload'] as $row ) : ?>
						<tr data-pt-option="<?php echo esc_attr( $row['name'] ); ?>">
							<td><?php echo esc_html( $row['name'] ); ?></td>
							<td><?php echo esc_html( format_bytes( (int) $row['bytes'] ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</section>
	<?php
}

/**
 * Leftover transients as jars. Preview, empty, undo.
 */
function render_pantry_card(): void {
	$report = pantry_jars();
	if ( is_wp_error( $report ) ) {
		$report = array(
			'jars'    => array(),
			'scanned' => 0,
			'bytes'   => 0,
		);
	}
	?>
	<section class="pt-card pt-card-wide pt-pantry" data-pt-tool="pantry" data-pt-group="site"<?php card_hidden( 'site' ); ?> id="pt-pantry">
		<p class="pt-kicker"><?php esc_html_e( 'Site desk', 'pocket-tools' ); ?></p>
		<h2><?php esc_html_e( 'Site pantry', 'pocket-tools' ); ?></h2>
		<p><?php esc_html_e( 'Leftover transients as jars. Pick the ones that can go, preview the empty, toss them, then undo. Core update caches stay on the shelf. Values never leave this card.', 'pocket-tools' ); ?></p>
		<p id="pt-pantry-status" class="pt-out" role="status">
			<?php
			if ( empty( $report['jars'] ) ) {
				esc_html_e( 'No leftover transients on this site.', 'pocket-tools' );
			} else {
				echo esc_html(
					sprintf(
						/* translators: 1: jar count, 2: total size */
						__( '%1$s leftovers · %2$s.', 'pocket-tools' ),
						number_format_i18n( count( $report['jars'] ) ),
						format_bytes( (int) $report['bytes'] )
					)
				);
			}
			?>
		</p>
		<div class="pt-row">
			<button type="button" class="pt-btn" id="pt-pantry-scan"><?php esc_html_e( 'Scan again', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn" id="pt-pantry-preview" disabled><?php esc_html_e( 'Preview empty', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn pt-btn-go" id="pt-pantry-go" disabled><?php esc_html_e( 'Empty jars', 'pocket-tools' ); ?></button>
			<button type="button" class="pt-btn" id="pt-pantry-undo" disabled><?php esc_html_e( 'Undo', 'pocket-tools' ); ?></button>
		</div>
		<p id="pt-pantry-note" class="pt-out" role="status"></p>
		<pre id="pt-pantry-copy" class="pt-pre" hidden></pre>
		<div id="pt-pantry-shelf" class="pt-pantry-shelf">
			<?php foreach ( $report['jars'] as $item ) : ?>
				<button type="button" class="pt-pantry-jar<?php echo empty( $item['open'] ) ? ' is-locked' : ''; ?>" data-pt-pantry-key="<?php echo esc_attr( (string) $item['key'] ); ?>" data-pt-pantry-open="<?php echo empty( $item['open'] ) ? '0' : '1'; ?>">
					<span class="pt-pantry-fill" style="height: <?php echo esc_attr( (string) max( 8, min( 100, (int) $item['fill'] ) ) ); ?>%"></span>
					<em><?php echo esc_html( format_bytes( (int) $item['bytes'] ) ); ?></em>
					<strong><?php echo esc_html( (string) $item['key'] ); ?></strong>
					<span><?php echo esc_html( (string) $item['ttl_label'] ); ?></span>
				</button>
			<?php endforeach; ?>
		</div>
	</section>
	<?php
}

/**
 * Cron card.
 */
function render_cron_card(): void {
	$events = cron_events();
	?>
	<section class="pt-card pt-card-wide" data-pt-tool="cron" data-pt-group="site"<?php card_hidden( 'site' ); ?> id="pt-cron">
		<h2><?php esc_html_e( 'Cron viewer', 'pocket-tools' ); ?></h2>
		<p><?php esc_html_e( 'Upcoming WP-Cron hooks. This list is read-only.', 'pocket-tools' ); ?></p>
		<?php if ( ! $events ) : ?>
			<p class="pt-out"><?php esc_html_e( 'Nothing is scheduled right now.', 'pocket-tools' ); ?></p>
		<?php else : ?>
			<table class="pt-table" id="pt-cron-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'When', 'pocket-tools' ); ?></th>
						<th><?php esc_html_e( 'Hook', 'pocket-tools' ); ?></th>
						<th><?php esc_html_e( 'Schedule', 'pocket-tools' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $events as $event ) : ?>
						<tr>
							<td><?php echo esc_html( wp_date( 'Y-m-d H:i', (int) $event['when'] ) ); ?></td>
							<td><?php echo esc_html( $event['hook'] ); ?></td>
							<td><?php echo esc_html( $event['schedule'] ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</section>
	<?php
}
