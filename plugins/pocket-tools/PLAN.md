# Pocket Tools: plan

A toolbox page in wp-admin with small, practical cards. Each tool is isolated, capability-checked, and nonce-protected.

## Fixed decisions

| Topic | Decision |
| --- | --- |
| Folder and main file | `plugins/pocket-tools/pocket-tools.php` |
| Namespace / text domain | `OneNight\PocketTools` / `pocket-tools` |
| Where | Tools → Pocket Tools. Tabbed toolbox (Media / Text / Make / Favorites / All, plus Site for administrators). Media opens first. |
| Who sees the page | `upload_files`. Cron list also needs `manage_options`. Sideload and alt clinic need `upload_files`. Saving alt also needs `edit_post` on the attachment. Favorites are per user. |
| Server tools | Image compress, WebP, batch compress/WebP, copy as JPEG, grayscale copy, crop and resize, rotate and flip, EXIF strip, duplicate image finder, visual twin studio (compare duplicates, trash unused extras, preview and undo), unused image cleanup, missing original files, where-used lookup, heaviest files, colour sampler, generated sizes inspector, rebuild intermediates, JPEG quality ladder, sideload, paste an image, replace a library file, multi-step image recipe with preview and undo, pin an image as a post featured image with preview and undo, place an image into post content with preview and undo, swap the first picture in a post with preview and undo, content-link and SEO auditor (local alt / empty-link / excerpt / featured-image fixes with preview and undo, never fetches URLs), heading outline desk (lift a late start, close skipped levels, collapse extra H1s, preview and undo), internal stitch desk (hubs vs unlinked posts, preview a mention, append a local title link, undo, never fetches URLs), QR matrix, slug, cron, alt clinic, site pulse, site pantry (leftover transients as jars, preview, empty, undo; core update caches stay), line diff, revision compare, timestamp lab, URL lab, permalink lab, KSES lab, email lab |
| Browser tools | Colour, regex, Base64, hash, JSON, CSV chart, command palette |
| Sideload | `wp_safe_remote_get`, public http(s) only, 2 MB, image/PDF MIME, no credentials in the URL |
| QR | Bundled byte-mode encoder, versions 1–6, EC level M, no external API |
| Storage | User meta `pocket_tools_favs` for the command-palette stars. User meta `pocket_tools_twins` remembers the last extras moved to trash so undo can restore them. Post meta `_pocket_tools_pin` remembers the previous featured image for undo. Post meta `_pocket_tools_place` remembers the previous post content for undo. Post meta `_pocket_tools_swap` remembers the previous post content for an in-content image swap. Post meta `_pocket_tools_audit` remembers the previous content, excerpt, and featured image for the content auditor undo. Post meta `_pocket_tools_outline` remembers the previous content for the heading outline undo. Post meta `_pocket_tools_stitch` remembers the previous hub content for the internal stitch undo. User meta `pocket_tools_pantry` remembers the last emptied transients so undo can restore them. Uninstall deletes those keys. Media the user saves stays in the library. |
| Dependencies | None |

## Phases

1. Page shell, registry, capabilities.
2. SSRF-safe sideload + image compress/WebP.
3. QR encoder + SVG draw.
4. Browser tools (colour, regex, Base64, hash, JSON, chart).
5. Cron viewer.
6. readme, tests, screenshot.
7. Alt text clinic: list recent images with empty `_wp_attachment_image_alt` and write that field inline.
8. Site pulse: autoload sizes, transients, rewrite count, cron count (manage_options, read-only).
9. Line diff: LCS compare of two drafts, nothing stored, textContent only.
10. Timestamp lab: unix / site timezone / RFC 3339, nothing stored.
11. URL lab: parse host/path/query, drop userinfo, never fetch.
12. Permalink lab: match a same-site path against rewrite rules and url_to_postid, never fetch.
13. KSES lab: preview wp_kses_post, show the result as text, never inject it.
14. Email lab: is_email, sanitize_email, antispambot as text, never mail.
15. Batch compress / WebP: up to eight images, originals stay, each still needs edit_post.
16. Duplicate images: MD5 of original files among the last forty, preview only, nothing deleted.
17. Command palette and favorites: jump to a tool, star a card, filter Favorites. Per-user meta, capability-checked.
18. Unused images: last forty, preview, optional trash. Parent / featured / content mention counts as used.
19. Crop and resize: WP_Image_Editor crop box and/or target size. Original stays.
20. Strip camera metadata: re-encode a copy, original stays. Playground blueprint plus demo-only sample data.
21. Rotate and flip: WP_Image_Editor turn or mirror. Original stays.
22. Where used: parent post, featured slot, and content mention among the last forty. Titles only. Nothing is edited.
23. Heaviest files: last forty images, sort by original bytes, click for a size note. Preview only. Nothing is edited.
24. Colour sampler: GD downsample of a recent image, up to five hex swatches. Click a chip. Nothing is edited.
25. Missing originals: last forty images whose original file is gone from disk. Preview only. Nothing is deleted.
26. Generated sizes: last forty images, list original plus registered intermediates. Click a size. Nothing is edited.
27. Rebuild intermediates: regenerate WordPress sizes from the original. Original stays.
28. JPEG quality ladder: dry-run sizes at 40/60/80/90. Temp files only. Original stays. Nothing is saved to the library.
29. Copy as JPEG: write a JPEG copy through WP_Image_Editor. Original stays.
30. Grayscale copy: GD IMAGEFILTER_GRAYSCALE into a new attachment. Original stays.
31. Tab the crowded toolbox: Media first, then Text, Make, Favorites, All, and Site. Every existing card stays. Palettes jump to the tool's own tab.
32. Paste an image: drop, file pick, or clipboard into the Media Library. Images only, 2 MB, `upload_files`. No remote fetch.
33. Replace file: swap the original bytes of an existing image. The attachment ID stays. Images only, 2 MB, `edit_post`.
34. Revision compare: two stored copies of a post the user can `edit_post`. Same LCS engine as the paste diff. Nothing extra is stored.
35. Image recipe: pick one library image, toggle rotate / flip / grayscale / JPEG in order, dry-run preview (temp files only), save one copy, undo by trashing that copy. Original stays.
36. Bench dashboard: a stronger hero with catalog counts, sticky tabs that do not cover cards, an empty Favorites shelf, reduced-motion, and a plugin GitHub page at `README.md`.
37. Pin to a post: pick a library image and a post you can edit, dry-run preview, set it as the featured image, undo restores the previous one. Nothing extra is stored except the undo pointer.
38. Place in a post: pick a library image and a post you can edit, dry-run preview of the figure as text, append it to the content, undo restores the previous content. Nothing extra is stored except the undo pointer.
39. Swap the picture: pick a post that already has an image in the content and a library image, dry-run preview of the new figure as text, replace the first picture, undo restores the previous content. Nothing extra is stored except the undo pointer.
40. Twin studio: visual compare of duplicate originals among the last forty, select unused extras, dry-run preview, move them to trash (never force-delete, always keep one copy), undo restores those extras.
41. Content auditor: scan recent posts for missing in-content alt, empty/hash links, empty excerpts, and a missing featured image when the content already has a library image. Preview selected local fixes, apply them, undo restores the previous content/excerpt/thumbnail. Never fetch URLs.
42. Heading outline: scan recent posts for outlines that start below H1, skip a heading level, or use more than one H1. Preview the straightened headings, apply selected fixes, undo restores the previous content. Never fetch URLs.
43. Internal stitch: scan recent posts, resolve same-site links locally, show hubs beside unlinked titles, preview a mention, append a title link on the hub, undo restores the previous content. Never fetch URLs.
44. Site pantry: list leftover transients as jars, preview emptying the ones you pick, delete them, undo restores the previous values. Core update caches stay. Administrators only.
