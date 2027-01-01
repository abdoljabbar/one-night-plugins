=== Pocket Tools ===
Contributors: abdoljabbar
Tags: tools, media, qr, webp, utilities
Requires at least: 6.4
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 4.8.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A toolbox in wp-admin: compress images, convert to WebP, generate QR codes, chart a CSV, sideload a public file, jump with a command palette, and a few text utilities.

== Description ==

Pocket Tools lives under **Tools → Pocket Tools**. Each card is a separate tool with its own capability check and nonce. Media you save stays in the library. Favorite tools are stored in your user meta.

The toolbox is split into Media, Text, Make, Favorites, All, and Site tabs so the cards stay reachable without a mile of scrolling. Media opens first. The command palette jumps to the tool's own tab.

Server tools:

* Compress an image from the Media Library through `WP_Image_Editor`
* Convert an image to WebP
* Batch compress or convert up to eight images; originals stay
* Duplicate image finder: same original bytes, preview only, nothing deleted
* Twin studio: visual compare of duplicate originals, preview unused extras, move them to trash, undo restores them. One copy always stays. Never force-delete.
* Unused image cleanup: preview recent orphans, optional trash (never force-delete)
* Missing files: recent images whose original is gone from disk, preview only
* Where used: parent post, featured slot, and content mention (titles only)
* Heaviest files: original bytes among recent images, preview only
* Colour sampler: downsample a recent image and show the common hex buckets; originals stay
* Generated sizes: original plus WordPress intermediates, preview only
* Rebuild sizes: regenerate WordPress intermediates from the original; originals stay
* JPEG quality ladder: dry-run sizes at four qualities; originals stay, nothing is saved to the library
* Copy as JPEG: write a JPEG copy through the WordPress image editor; originals stay
* Grayscale copy: write a grayscale copy through GD; originals stay
* Crop and resize: write a copy at a new size or crop box; originals stay
* Rotate and flip: write a turned or mirrored copy; originals stay
* Strip camera metadata: re-encode a copy so EXIF does not come along; originals stay
* Alt text clinic for recent images missing alternative text
* Sideload a public http(s) URL (size and MIME limits, private hosts refused)
* Paste an image from a drop, file pick, or clipboard. Images only, 2 MB, no remote fetch
* Replace file: swap the original bytes of an existing image. The attachment ID stays
* Image recipe: stack rotate, flip, grayscale, and JPEG, preview, save one copy, undo that copy. Originals stay
* Pin to a post: preview, set a library image as the featured image, undo restores the previous one
* Place in a post: preview the figure as text, append it to the content, undo restores the previous content
* Swap the picture: preview the new figure as text, replace the first image in the post, undo restores the previous content
* Content auditor: missing in-content alt, empty links, empty excerpts, and a missing featured image. Preview selected local fixes, apply them, undo. Never fetches URLs.
* Heading outline: lift a late start, close skipped levels, and collapse extra heading 1s. Preview, apply, undo.
* Internal stitch: hubs beside unlinked posts, preview a mention, append a title link, undo. Same-site links only.
* Site pantry: leftover transients as jars. Preview, empty, undo. Core update caches stay. Administrators only.
* QR codes from a bundled encoder (no external API)
* Slug tester using `sanitize_title`
* WP-Cron viewer for administrators
* Site pulse: autoloaded option sizes, transients, rewrite rules (administrators)
* Line diff of two drafts (nothing stored)
* Revision compare: two stored copies of a post you can edit. Same line engine. Nothing extra is stored.
* Timestamp lab in the site timezone
* URL lab (parse only, never fetch)
* Permalink lab: same-site path → rewrite rule and public post (never fetch)
* KSES lab: preview `wp_kses_post` as text (never injected)
* Email lab: `is_email` / `sanitize_email` / `antispambot` as text (never mailed)

Browser tools (never leave the page):

* Colour converter
* Regex tester
* Base64
* SHA-256
* JSON formatter
* CSV → SVG chart, with SVG/PNG download
* Command palette (Ctrl/Cmd+K) and per-user favorite stars

== Installation ==

1. Copy the `pocket-tools` folder into `wp-content/plugins`.
2. Activate Pocket Tools.
3. Open Tools → Pocket Tools as anyone who can upload files.

== Frequently Asked Questions ==

= Does sideload fetch intranet URLs? =

No. Loopback, private, and link-local hosts are rejected before the request. The fetch itself uses `wp_safe_remote_get`.

= Where do QR codes come from? =

A byte-mode encoder bundled in the plugin. Versions 1–6, error correction M.

== Changelog ==

= 4.8.0 =
* Site pantry: leftover transients as jars, preview emptying the ones you pick, toss them, undo restores the previous values. Core update caches stay. Administrators only.

= 4.7.0 =
* Internal stitch: scan recent posts, show hubs beside titles that nobody mentions, preview a local title link, stitch it onto the hub, undo restores the previous content. Never fetches URLs.

= 4.6.0 =
* Heading outline: scan recent posts for outlines that start too deep, skip a level, or use more than one heading 1. Preview the straightened headings, apply them, undo restores the previous content.

= 4.5.0 =
* Content auditor: scan recent posts for missing alternative text, empty links, empty excerpts, and a missing featured image. Preview selected local fixes, apply them, undo restores the previous content.

= 4.4.0 =
* Twin studio: compare duplicate originals side by side, preview unused extras, move them to trash, undo restores them. One copy always stays.

= 4.3.0 =
* Swap the picture: pick a post that already has an image and a library image, preview the new figure as text, replace the first picture, undo restores the previous content.

= 4.2.0 =
* Place in a post: pick a library image and a post you can edit, preview the figure as text, append it, undo restores the previous content.

= 4.1.0 =
* Pin to a post: pick a library image and a post you can edit, preview the swap, set the featured image, undo restores the previous one.

= 4.0.0 =
* Bench dashboard: a stronger hero with tool counts, sticky tabs that stay above the cards, and an empty Favorites shelf.
* Plugin GitHub page with banner, screenshots, a demo GIF, and a Playground button.

= 3.9.0 =
* Image recipe: stack rotate, flip, grayscale, and JPEG on one library image. Preview is a dry-run. Save writes one copy. Undo trashes that copy. Original stays.

= 3.8.0 =
* Revision compare: two stored copies of a post you can edit. Same line engine as the paste diff. Nothing extra is stored.

= 3.7.0 =
* Replace file: swap the original bytes of an existing library image. The attachment ID stays. Images only, 2 MB.

= 3.6.0 =
* Paste an image: drop, file pick, or clipboard into the Media Library. Images only, 2 MB. Nothing is fetched from the network.

= 3.5.0 =
* Tabbed toolbox: Media, Text, Make, Favorites, All, and Site. Every existing card stays. Media opens first.

= 3.4.0 =
* Grayscale copy: write a grayscale copy through GD. Original stays.

= 3.3.0 =
* Copy as JPEG: write a JPEG copy through the WordPress image editor. Original stays.

= 3.2.0 =
* JPEG quality ladder: dry-run sizes at 40/60/80/90. Temp files only. Original stays. Nothing is saved to the library.

= 3.1.0 =
* Rebuild sizes: regenerate WordPress intermediates from the original. Original stays.

= 3.0.0 =
* Generated sizes: original plus registered intermediates among recent images. Click a size. Nothing is edited.

= 2.9.0 =
* Missing files: last forty images whose original is gone from disk. Click a row. Nothing is deleted.

= 2.8.0 =
* Colour sampler: downsample a recent image through GD and show up to five hex chips. Click a chip. Nothing is edited.

= 2.7.0 =
* Heaviest files: original bytes among the last forty images. Click a row. Nothing is edited.

= 2.6.0 =
* Where used: parent post, featured image slot, and content mention among recent images. Titles only. Nothing is edited.

= 2.5.0 =
* Rotate and flip: write a turned or mirrored copy through the WordPress image editor. Originals stay.

= 2.4.0 =
* Strip camera metadata: re-encode a copy through the WordPress image editor. Originals stay.
* WordPress Playground blueprint with demo-only sample data.

= 2.3.0 =
* Crop and resize: write a copy at a new size or crop box. Originals stay.

= 2.2.0 =
* Unused images: preview recent files that are not on a post. Optional trash, never force-delete.

= 2.1.0 =
* Command palette to jump to a tool. Favorite stars live in user meta. Uninstall deletes that list.

= 2.0.0 =
* Duplicate images: find identical files among the last forty images you can edit. Preview only.

= 1.9.0 =
* Batch images: compress or convert up to eight Media Library images at once. Originals stay.

= 1.8.0 =
* Email lab: see what WordPress would accept, plus an antispambot preview shown as text. Nothing is sent.

= 1.7.0 =
* KSES lab: paste HTML, see what WordPress would keep in a post. The preview is text, never injected.

= 1.6.0 =
* Permalink lab: match a path on this site against rewrite rules and `url_to_postid`. Foreign hosts are refused.

= 1.5.0 =
* URL lab: split host, path, and query. Nothing is fetched; userinfo is dropped.

= 1.4.0 =
* Timestamp lab: unix seconds, milliseconds, or a datetime, nothing stored.

= 1.3.0 =
* Line diff card: compare two drafts, ignore trailing spaces, nothing stored.

= 1.2.0 =
* Site pulse card: autoload weight, transients, rewrite rules, and cron count.

= 1.1.0 =
* Alt text clinic: scan recent images, write `_wp_attachment_image_alt` inline.

= 1.0.0 =
* First release.
