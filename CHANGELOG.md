# Changelog
A record of the changes made to `ALPS Gutenberg Blocks`.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [3.12.0]

### Added
- Links in Pamokų sąrašas and Pamokų navigacija open without a page reload: only the page's content is replaced, the address, title, Back and Forward work as usual. The page loads the lessons of the quarter in the background, one after another (the next and previous one first; on slow connections or with data saving only a pointed-at or pressed one; signed-in users only those two and one they point at), and keeps them in memory for 30 minutes (signed-in users: one minute), so they also open without a connection. A page that cannot be shown this way opens normally. This replaces the prefetching on hover from 3.10.0.

## [3.11.0]

### Added
- Pamokų sąrašas and the lesson posts do not show private or deleted YouTube videos: such a lesson looks like one without a video. WP-Cron checks them on YouTube's image server at most every 12 hours and, when something changed, purges the quarter from Cloudflare, so a video made public again appears by itself.
- YouTube Channel Videos uses the API key of the YouTube Embed Plus plugin when it has no key of its own.
- YouTube Channel Videos fits a narrow column: smaller paddings and one video in view instead of three.

### Fixed
- Pamokų sąrašas showed no week (and could not mark this week's lesson) for about half of the longer lessons: the text was cut at 3000 bytes, which could fall inside a Lithuanian letter.

## [3.10.1]

### Fixed
- YouTube Channel Videos played the next video in the list instead of the chosen one: YouTube's player now opens the first video of the `playlist` parameter, so the chosen video is listed first.

## [3.10.0]

### Added
- Links in Pamokų sąrašas and Pamokų navigacija prefetch the lesson page when the pointer rests on them (Chromium browsers, through the speculative loading of WordPress 6.8+; visitors who are not logged in). Other links keep WordPress's default. While Cloudflare's Speed Brain is on, Cloudflare answers a prefetch only for pages it already has in its cache.
- With the Cloudflare plugin, publishing, editing or removing a lesson also purges the other lessons of its quarter and its quarter page, whose navigation shows it; a changed quarter page purges the pages with the list of all quarters. The purged pages are then requested once by WP-Cron, so that visitors find them in the cache.

### Changed
- Pamokų navigacija, list: only the quarter's title stands above the lessons, without the line „5 pamoka iš 13“.

## [3.9.0]

### Added
- Pamokų navigacija block (`alps-gutenberg-blocks/lesson-nav`) for the lesson posts on dievozodis.lt, in place of their plain latest-posts list. The list layout shows the quarter's lessons as numbers and titles beside the text, with this lesson marked and lessons not yet published muted and without a link; the previous/next layout stands above and below the text. The lessons come from the post's own category. In windows from 700 to 1100 px, where the ALPS theme stacks Columns, the column with the list stays beside the text and the list gets smaller; up to 900 px it shows the numbers only, with the title on hover or focus. Whatever follows the list in its column, such as the support banner, gets narrower with it and up to 900 px goes to the very end, under the lesson.
- The same block has a list of all quarters for the quarter pages, by year, with this quarter marked. It reads the pages' titles ("(2026/IV)", "(2026-03)", "2025/III"), so a new quarter page appears by itself.
- In a post with this block, the lesson's own YouTube embed (the one the lesson list also shows) becomes a thumbnail that opens the large player, instead of a small player; it is meant for the top of the text, centred. YouTube's player loads only after a click. Other embeds, feeds and archives are unchanged.
- Pamokų sąrašas, media layout: in a narrow column the picture stays small beside the text instead of filling the card's width; on phones the text runs around it.
- Works with the Bible verse popup (wp-bible 1.1.11): lesson titles and the navigation carry `data-bible-skip`, so "Danieliaus 8" in a title stays a link to the lesson, while the references in readings, verses and lesson text open the popup.

## [3.8.0]

### Changed
- Pamokų sąrašas: a lesson's video now plays on the page. The thumbnails (media and side layouts) and the „Vaizdo įrašas“ link under the hero open a large youtube-nocookie.com player (up to 1280 px) in a dialog instead of a new YouTube tab; the hero video still plays in place. It closes with „Uždaryti“, a click beside the player or Esc; closing removes the player, so the sound stops, and focus returns to the link. Without JavaScript, or with Ctrl/Cmd/Shift-click, the link opens YouTube. The script (1.4 KB) loads only when the list has a video.
- Pamokų sąrašas, media layout, lessons without a video: the whole cover stands in the middle of the tile over a blurred copy of itself (the same file) instead of a cropped cover. Upcoming lessons are muted, no longer fully grey. On narrow screens the tile is upright and shows the whole cover, with the number badge in the same corner.

## [3.7.0]

### Added
- Pamokų sąrašas block (`alps-gutenberg-blocks/lesson-list`): the Sabbath School lessons of one quarter (one category) for the dievozodis.lt quarter pages, in place of the plain latest-posts list. Each lesson shows its number, week dates (read from the "Gruodžio 26–sausio 1 d." line in the post, the year taken nearest to the post date), title, readings and memory verse, and the current week's lesson is highlighted (`aria-current="date"`). Posts titled "#N Title" are lessons; the one without a number is the introduction, shown first as a light card after the ALPS CTA Block pattern.
- Each lesson's YouTube video: the first YouTube embed (`wp:embed` or `[embedyt]`) in the post; plain links are ignored. Thumbnails come from `i.ytimg.com`; the player is never loaded until a visitor asks for it.
- Three layouts (sidebar „Išdėstymas“): **hero** (default; this week's lesson large on top in the theme colour, its video playing in place from youtube-nocookie.com after a click, falling back to „Kita pamoka“ before the quarter and „Naujausia pamoka“ after it, compact rows below with a „Vaizdo įrašas“ link), **media** (a 16:9 tile on the left: the video's thumbnail with the lesson number as a corner badge), **side** (the thumbnail on the right).
- Media layout, lessons without a video (sidebar „Kai vaizdo įrašo nėra“): the page's featured image (the quarter cover) cropped and dimmed with the same number badge (default), the number on the theme colour, or nothing. Upcoming lessons show grey. On narrow screens the tile becomes a small square beside the title.
- Until a category is set, editors see a reminder and visitors nothing (an empty query would list unrelated posts). Titles are `<h2>`, or `<h3>` under the block's optional heading. The inline player sends a referrer (`strict-origin-when-cross-origin`), which YouTube needs.
- Optional: scheduled (future) lessons without a link („Netrukus“, never marked as this week's), heading, and switches for introduction, readings, memory verse and videos. Password-protected posts show no excerpt. Category by ID or slug, at most 30 posts.
- When the page's columns contain the list (`.text .wp-block-columns` with the block in a column), up to 1280 px they stack with the list first and the other columns (the support banner) below it at most 360 px wide, so a narrow side column with small text does not sit beside or above the lessons.
- The stylesheet loads only where the block renders; the 1 KB script only with a hero video. Theme colours come from the ALPS `u-theme--*` classes, with fallbacks.

## [3.6.0]

### Added
- Vienas balsas block (`alps-gutenberg-blocks/vienas-balsas`): the "Vienas balsas 2027" panel of the adventistai.lt v4 homepage mock-up. A light grey panel with a heading (h2 by default, H2–H4 in the editor) and a "Kaip prisidėti →" link, one to three project cards (Media Library image at 16:9, eyebrow, title, text and a "Daugiau →" link) and a call-to-action card in the campaign navy `#27306E` with a white button, which can be switched off. Defaults are the mock-up's texts; addresses start empty, and a link or button without an address is not shown. Every text, link and image is edited in the sidebar (labels in Lithuanian); cards can be added and removed in the sidebar (at least one always shows: an empty list falls back to the default cards). Without a heading, card titles take the heading's level and the panel is a `<div>`, not an unnamed `<section>`.
- Three columns on desktops, two on tablets (with two project cards the call-to-action card goes below them), one on phones (600 px and narrower); the same steps apply when the panel itself is narrower than 720 or 460 px (a narrow column, the editor's content width). Fonts come from the theme. Image alt text comes from the Media Library item. Each "Daugiau" link includes its card title for screen readers ("Daugiau: Marijos sūnaus gyvenimas"); arrows are hidden from them. Focus is visible (a Denim ring on the panel, a white ring on the navy card) and text contrast is at least 6.9:1. Everything is escaped on the server and links accept only http(s) and relative addresses. The 4 KB stylesheet loads only where the block renders; there is no front-end JavaScript.

### Changed
- YouTube Channel Videos and Podcast Season: Denim `#2F557F` (the adventistai.lt logo colour) instead of Tailwind blue `#1E3A8A` for titles, profile buttons, arrows, counter, play buttons, duration badges, borders, shadows, hover and focus states, and the podcast's editor notice. Denim has 7.7:1 contrast on white (7.2:1 on the card background).

## [3.5.3]

### Security
- Updates: a release is offered only when GitHub lists a SHA-256 digest for its `alps-gutenberg-blocks-vX.Y.Z.zip` asset (GitHub records one for every uploaded asset, so `publish.yml` needs no change), and the ZIP is installed only when its size, ZIP header and SHA-256 match. The asset must belong to this repository's release (its API and `github.com/…/releases/download/` addresses are checked) and be at most 20 MB. The plugin now downloads it itself (`upgrader_pre_download`): the optional `ALPS_GUTENBERG_GITHUB_TOKEN` is sent only to `api.github.com`, whose one redirect must lead to `release-assets.githubusercontent.com` or `objects.githubusercontent.com` over HTTPS and is followed without the token and without further redirects. Before, the token was added to every request for the asset and WordPress kept it when following GitHub's redirect to its download host. The release lookup follows no redirects and reads at most 1 MB. A release cached by an earlier version (no digest) is looked up again.
- YouTube Channel Videos, Podcast Season and External Posts: in the editor, previews, wp-admin and REST requests (including the block renderer, which accepts any attributes from anyone who can edit posts), a channel, feed or season with nothing cached yet is fetched only for users who can publish posts. A Contributor could otherwise make the site spend YouTube API quota on, download, and keep a list (and thumbnails or a cover) for every value typed. They now get cached lists, or a note saying the list loads when someone who can publish previews or views the page. Published pages still fetch for every reader, so nothing changes for visitors.

## [3.5.2]

### Fixed
- Podcast Season: a new episode no longer stays missing for days. Spotify for Creators (anchor.fm) lets its CDN serve a cached copy of the feed for up to a week, so "Marijos Sūnaus gyvenimas. 2" published on 27 October was not in the feed the block read (built 22 October). For anchor.fm feeds the block now adds a query that changes every hour (`alps_gb_t`, placed before any `#fragment` and replacing one already there), so each refresh gets a current copy; other feeds keep their address, since a signed or strict feed may reject an extra query. Every feed request also sends `Cache-Control: no-cache`. The list still refreshes at most hourly through WP-Cron.

## [3.5.1]

### Changed
- YouTube Channel Videos: thumbnails also come as AVIF (PageSpeed "Serve images in modern formats" on adventistai.lt, where a phone downloaded a 96 KB `sddefault.jpg` for the poster). YouTube offers only JPEG and WebP, so when WP-Cron saves a thumbnail it also writes an AVIF copy beside it with WordPress's image editor, at the theme's AVIF quality (`_alps_image_avif_quality`) or 60. YouTube's 4:3 `hqdefault`/`sddefault` images carry black bars that the block's 16:9 frames crop off (`object-fit: cover`); the AVIF copies leave them out, so nothing visible changes. The poster and cards become a `<picture>` with an AVIF source (same widths and sizes) and the JPEG as fallback, once every width has a copy; until then the JPEG or YouTube's address is used as before. Thumbnails already saved get their AVIF copy on the next run; sites whose WordPress cannot write AVIF keep the JPEGs only. Old AVIF copies are pruned with the JPEGs. A file that fails to convert is skipped and retried on the next run; a run stops converting when the editor cannot write AVIF at all (none available, or it writes another format) or after 3 failures in a row, and stops after about 20 seconds to continue a minute later. The editor is chosen for AVIF output even on sites that map JPEG to another format (`image_editor_output_format`). Temporary files a broken run leaves behind are removed after a day.
- YouTube Channel Videos: `sizes` follows the block's real widths (its padding, the 1000 px limit, one, two or three cards per row) instead of `100vw`/`80vw`, and starts with `auto` on the AVIF source too, so browsers that size lazy images from the layout pick the same width for both formats. Phones fetching both `hqdefault` and `sddefault` was two elements (the poster at about 640 device pixels and the first card at about 480), not one image downloaded twice.

## [3.5.0]

### Added
- Podcast Season block: one season of a podcast from its RSS feed (the `itunes:season` tag, e.g. Spotify for Creators), as one audio player and the episode list. New episodes of that season appear by themselves. Settings: feed, season, title, order (first or newest episode first), episodes shown before a native "Show all" list, text removed from the start of titles (such as the series name), episode numbers, descriptions and their length, cover, and playing the next episode automatically.
- Built to load little: the page has one `<audio preload="none">` element, so no audio is downloaded until a visitor presses play; each episode is a link to its audio file that view.js (2 KB, deferred) plays in that player, and that still works without JavaScript; screen readers hear "Play: number title duration" ("Pause:" while playing). A season keeps its newest 200 episodes. The list is cached in a non-autoloaded option and refreshed hourly by WP-Cron while the stale list is served; only the first render of a feed and season waits for the feed (10 s timeout, 10 MB cap, `wp_safe_remote_get`). Feed covers (often 3000 px, ~2 MB) are not loaded from the feed host: WP-Cron saves a 240 px copy in `uploads/alps-podcast/` (AVIF, WebP or JPEG, whichever the server can write), and the cover appears once that copy exists. A cover that cannot be saved is retried after a day, not on every view; copies older than 90 days are removed when another is saved. The stylesheet (4 KB) and script load only where the block renders.

## [3.4.0]

### Added
- YouTube Channel Videos: optional "Main website" setting. The site appears under the block title as a link showing its address (for example `example.lt`, without `https://` and `www.`) with a globe icon, or as custom link text. An address typed without `https://` is completed; anything other than an http(s) address is ignored.

## [3.3.0]

### Added
- External Posts Aggregator block, adapted from Darius's GPL-2.0+ plugin v4.1.3: up to eight RSS/Atom sources, lists/cards, thumbnails, excerpts, configurable cache, and administrator diagnostics.
- Existing [external_posts] shortcodes continue working when the standalone plugin is disabled; an active handler is preserved.

## [3.2.2]
### Changed
- YouTube Channel Videos: thumbnails are served from the site. YouTube serves them with a 2-hour cache lifetime (PageSpeed "Use efficient cache lifetimes": 139 KiB on adventistai.lt) from another host. After a list is fetched, WP-Cron copies its thumbnails into `uploads/alps-ytc/` (up to 640 px, and the first video's 1280 px for wide blocks), 40 per run, keeping only JPEGs from `i.ytimg.com` under names built from the validated video ID. Until a copy exists the page uses YouTube's address and asks for the copy; lists cached by earlier versions are copied on their next view. Copies unused for 90 days are removed.

## [3.2.1]
### Fixed
- YouTube Channel Videos: pages with the block no longer lose their Largest Contentful Paint (PageSpeed desktop reported `NO_LCP` and no performance score for adventistai.lt). The video row snaps to its first card while the page lays out (it moves 4 px), and with `scroll-behavior: smooth` that snap was an animated scroll, which Chrome treats as a scroll that ends LCP measurement. The row no longer sets smooth scrolling in CSS; the arrows and the jump to the player still scroll smoothly from the script, and instantly for visitors who prefer reduced motion. Checked on a copy of the live homepage: no LCP before, LCP reported at 1350 and 375 px after.

## [3.2.0]
### Added
- Dynamic Newspaper Posts block with category slug, bounded post count, date/excerpt controls, server preview, medium thumbnails and scoped styles. Excerpts preserve the original shortcode cleanup; protected excerpts remain hidden.
- Add the dynamic Book Showcase block, matching the PDF books grid with category, count, sorting, responsive columns, gap, width, accent, caption/title and animation settings.
- Keep book links keyboard accessible, respect reduced motion, use responsive WordPress cover images and a local missing-cover fallback.

## [3.1.5]
### Fixed
- Updates: "Check again" on Dashboard → Updates now finds a new release straight away. WordPress' button only forces its own core check, so this plugin kept answering from its one-hour release cache; on `update-core.php?force-check=1` the cache is now dropped for users who can update plugins.

## [3.1.4]
### Changed
- YouTube Channel Videos: the poster offers YouTube's 1280 px image only when the block is set to wide or full width. In a content column 640 px is enough (the poster shows at ~536 px on desktop and ~300 CSS px on phones), so phones with 3x screens and PageSpeed no longer download the ~250-300 KB image.

## [3.1.3]
### Fixed
- YouTube Channel Videos: text contrast meets WCAG AA. The "Watch on YouTube" link is darker gold (#8a6508, 5.3:1 on white) and dates and the list label are darker grey (#556274, 5.8:1 on the card colour); PageSpeed flagged 3.25:1 and 4.44:1.
- YouTube Channel Videos: no forced reflow on page load. The row's arrows and counter are measured in an animation frame (first through a ResizeObserver, after layout), with every layout read before any change; PageSpeed listed the start-up measurement as forced reflow.

## [3.1.2]
### Fixed
- YouTube Channel Videos inside ALPS page content: the social icons no longer overlap (the theme's -10px list indent squeezed them), the line under the player keeps its space below (the theme's `p:last-of-type` rule removed it), and the video row keeps its padding, so the active card's ring and the scrollbar are not cramped.

### Changed
- Slightly more space between the parts of the block: header, player, title line, list header, cards and card text.

## [3.1.1]
### Fixed
- YouTube Channel Videos: a key with a website (HTTP referrer) restriction for this site now works. API requests send the site's address as the referrer.
- A failed fetch is no longer remembered for 10 minutes after the API key changes; a new key is tried at once.

### Added
- The editor note for a failed fetch names the key that was used (its last four characters and where it is set) and, for a referrer error, how to fix the key's website restriction. Settings → Media shows which key is in use.

## [3.1.0]
New block: **YouTube Channel Videos** (`alps-gutenberg-blocks/youtube-channel`), replacing the front page's "Trijų Angelų Studija" code snippet.

### Added
- A player with the channel's newest video and a scrollable row of the next ones, with the channel's social links. Settings: channel (link, @handle or ID), title (defaults to the channel name), number of videos (up to 25) and "Leave out Shorts" (videos of 3 minutes or less, as before).
- Nothing loads from YouTube until a visitor presses play. Then a youtube-nocookie.com player plays that video and continues with the following ones. A "Watch on YouTube" link stays under the player.
- The video list is fetched on the server with the YouTube Data API and cached for an hour; stale lists are refreshed by WP-Cron in the background, and a failed refresh keeps the old list. Visitors make no API requests, and the API key never appears in the page.
- The API key is set under Settings → Media, or with the `ALPS_YOUTUBE_API_KEY` constant. If neither is set, the WP YouTube plugin's key is used.
- Thumbnails come in responsive sizes (up to 480 px wide in the row) instead of 1280 px images. The block's CSS (9 KB) and script (4 KB) load only on pages that use it, and it loads no web fonts.
- Lithuanian translations of the front-end and settings texts (`languages/alps-gutenberg-blocks-lt_LT.l10n.php`, WordPress 6.5+). Video dates are shown relative ("prieš 3 dienas") in the page language.
- Editors see a short note when the channel or API key is missing or the videos cannot be loaded; visitors see nothing.

## [3.0.0]
This fork keeps only the ALPS Latest Posts block, the one block adventistai.lt uses.

### Removed
- The other 17 blocks (accordion, blockquote, content block/expand/read-more/show-more/step, CTA, gallery, highlight blocks, highlighted paragraph, image 2-up/breakout, media block/testimonies/testimony, split content). Content made with them still shows its saved HTML on the front end, but they can no longer be edited as blocks.
- The front-end script (`src/front.js`, which loaded jQuery on every page) and the front-end stylesheet. The ALPS theme already provides those styles.
- The de/es/ko/ru translations and i18n tooling, Composer, the CDN/SFTP release path, `plugin.json` and the custom tags REST route (`/alps-gutenberg-blocks/latest-posts/tags`, which was public).
- lodash, classnames and nine build/release npm packages.

### Changed
- The block is defined in `block.json` (block API version 3), and the editor is a function component using current WordPress APIs.
- Updates come from this repository's GitHub releases, and the `Update URI` header stops WordPress.org offering a same-named plugin.
- Releases are built by `devtools/build.js`, which checks that all version strings and the tag agree.
- New "Button label" setting. The editor no longer resets the label to "Read More" each time it opens.

### Fixed
- Block attributes are validated: at most 100 posts (`-1` used to mean all posts), `asc`/`desc` and `date`/`title` only, numeric category and tag IDs only, sanitized custom classes.
- Password-protected posts no longer show an excerpt.
- Excerpts no longer show the current page's content, and no longer print double-escaped entities such as `&amp;hellip;`.
- Image URLs and alt text are escaped for attributes, and missing image sizes fall back to `large` instead of raising PHP warnings.
- The Yoast primary category is read for each listed post, not for the current page.
- An empty "see all" link is no longer printed.
- The editor no longer loads a placeholder image from a third-party site.

## [2.1.12]
### Fix
- Alps latest-post block issue [#799](https://github.com/adventistchurch/alps-wordpress/issues/799)

## [2.1.11]
### Fixed
- German language support for Gutenberg Blocks [#549](https://github.com/adventistchurch/alps-gutenberg-blocks/pull/108);

## [2.1.10]
### Fixed
- Fix plugin build process.

## [2.1.9]
### Update
- German language support for Gutenberg Blocks [#549](https://github.com/adventistchurch/alps-gutenberg-blocks/pull/108);
- Add permission_callback for register_rest_route[#109](https://github.com/adventistchurch/alps-gutenberg-blocks/pull/109).

## [2.1.8]
### Update
- New Blocks used on Adventist.org Homepage (Content-read-more, Content-step, Highlights-blocks, aplit-content).
- Update Media-block.
- NOTE! - Changes From NAD repository.

## [2.1.7]
### Fixed
- Fixed ALPS Blockquote empty citation field (remove previous logic).
- [#87](https://app.zenhub.com/workspaces/alps---core-and-wp-583365a5f9e6361b5cc5f5f6/issues/gh/adventistchurch/alps-gutenberg-blocks/87)

## [2.1.6]
### Fixed
- Fixed ALPS Blockquote empty citation field (add new rule).
- [#87](https://app.zenhub.com/workspaces/alps---core-and-wp-583365a5f9e6361b5cc5f5f6/issues/gh/adventistchurch/alps-gutenberg-blocks/87)

## [2.1.5]
### Fixed
- Fixed ALPS Blockquote color for blockquote.
- Fixed ALPS Blockquote empty citation field.
- [#87](https://app.zenhub.com/workspaces/alps---core-and-wp-583365a5f9e6361b5cc5f5f6/issues/gh/adventistchurch/alps-gutenberg-blocks/87)

## [2.1.4]
### Fixed
- Fixed ALPS Content Show More block Upload Issue. Check media.
- Fixed ALPS Image Breakout block Upload Issue. Check media. 
- [#77](https://github.com/adventistchurch/alps-gutenberg-blocks/issues/77)

## [2.1.3]
### Fixed
- Fixed ALPS CTA block Upload Issue. Check media. [#77](https://github.com/adventistchurch/alps-gutenberg-blocks/issues/77)

## [2.1.2]
### Fixed
- Fixed CTA component for resizing image. [#77](https://github.com/adventistchurch/alps-gutenberg-blocks/issues/77)

## [2.1.1]
### Fixed
- Fixed CTA component in the uploading image part. [#77](https://github.com/adventistchurch/alps-gutenberg-blocks/issues/77)

## [2.1.0]
### Added
- Added support for Korean internationalization.


## [2.0.1]
### Fixed
- Fixed the display of html in descriptions. [#69](https://github.com/adventistchurch/alps-gutenberg-blocks/issues/69)


## [2.0.0]
### Added
- Added: Major rewrite of the plugin to provide a consistency in the code of how the blocks are written and give a consistent user-interface for the edit side. [#64](https://github.com/adventistchurch/alps-gutenberg-blocks/pull/64)


## [1.9.4]
### Fixed
- Fixed: Incorrectly spelled class name on the Testimonies Media block.
- Fixed: Refactored code to make the blocks more consistent. [#52](https://github.com/adventistchurch/alps-gutenberg-blocks/pull/52)


## [1.9.1]
### Fixed
- HOTFIX: Added missing front.js file.


## [1.9.0]
### Added
- Added the Inline Sidebar block that creates a collapsible block inside the page. [#511](https://github.com/adventistchurch/alps-wordpress/issues/511)


## [1.8.1]
### Fixed
- Version increment.


## [1.8.0]
### Added 
- ALPS Media Block adds a new block component that supports an image along with text beside or below. [#523](https://github.com/adventistchurch/alps-wordpress/issues/523)
- Added Spanish localization to the plugin. (es_US)


## [1.7.0]
### Added 
- ALPS Latest Posts limited dropdown of categories and tags in ALPS Gutenberg Blocks [#502](https://github.com/adventistchurch/alps-wordpress/issues/502)


## [1.6.2]
### Added 
- Added Russian localization.
- Fixed bugs with localization process.

### Fixed
- Fixed the `alps.pot` generation files to remove the ` msgctxt "alps" ` lines. [#516](https://github.com/adventistchurch/alps-wordpress/issues/516)


## [1.6.1]
### Fixed
- Fix plugin author name.


## [1.6.0]
### Add
- Rebuild the deployment system. 
- Build the new the i18n system. [#36](https://github.com/adventistchurch/alps-gutenberg-blocks/pull/36)


## [1.5.2]
### Fixed
- Gallery: fix image size select. [#503](https://github.com/adventistchurch/alps-wordpress/issues/503)


## [1.5.1]
### Fixed
- ALPS Latest Posts settings do nothing. [#499](https://github.com/adventistchurch/alps-wordpress/issues/499)
- Changed the size of the title font to make it more consistent with the theme.


## [1.5.0]
### Added
- Add the "Strong" property to the ALPS Blockquote block. [#340](https://github.com/adventistchurch/alps-wordpress/issues/340)
- Add the "See All" link to the "Latest Posts" block. [#324](https://github.com/adventistchurch/alps-wordpress/issues/324)


## [1.4.4]
### Fixed
- Fixed the Image 2up block on singe post and page.


## [1.4.3]
### Fixed
- Fixed version numbering.


## [1.4.2]
### Fixed
- Fixed a bug with the `image-2up` block not spacing right on the Sabbath columns. [#29](https://github.com/adventistchurch/alps-gutenberg-blocks/issues/29)


## [1.4.1]
### Fixed
- Cleanup of the blocks to improve their usage: Interface, copy/paste, and adding limited text styling. [#28](https://github.com/adventistchurch/alps-gutenberg-blocks/pull/28)


## [1.4.0]
### Added
- Added the Media Testimonies Gutenberg Block. [#23](https://github.com/adventistchurch/alps-gutenberg-blocks/issues/23)


## [1.3.8]
### Fixed
- Fixed version numbering.


## [1.3.7]
### Added
- Added a "Open in New Window" option to the CTA block. [#404](https://github.com/adventistchurch/alps-wordpress/issues/404)


## [1.3.6]
### Added
- Added: More html formatting options to the highlight block.


## [1.3.5]
### Fixed
- Fixing the filter by tag options.


## [1.3.4]
### Fixed
- Version number increment.


## [1.3.3]
### Fixed
- Image Sizing on image blocks [#334](https://github.com/adventistchurch/alps-wordpress/issues/334)


## [1.3.2]
### Fixed
- Added the ALPS prefix to all the blocks provided here. [#344](https://github.com/adventistchurch/alps-wordpress/issues/344)


## [1.3.1]
### Fixed
- Version number increment.


## [1.3.0]
### Added
- Added a `Call to Action` block. [#342](https://github.com/adventistchurch/alps-wordpress/issues/342)


## [1.2.0]
### Added
- Added a feature to the `Latest Posts` block that allows you filter posts by `tags`. [#336](https://github.com/adventistchurch/alps-wordpress/issues/336)


## [1.1.3]
### Fixed
- Fixes the 2up Images not going full width on pages without the Sabbath column. [#332](https://github.com/adventistchurch/alps-wordpress/issues/332)


## [1.1.2]
### Fixed
- Fixes the Latest Posts not displaying more the one block on a page. [#323](https://github.com/adventistchurch/alps-wordpress/issues/323)


## [1.1.1]
### Fixed
- Fixes the breakout block on the wrong grid alignment. [#307](https://github.com/adventistchurch/alps-wordpress/issues/307)


##[1.1.0]
### Added
- Adds a Latest Posts block [#285](https://github.com/adventistchurch/alps-wordpress/issues/285)


## [1.0.2]
### Fixed
- Removes the custom paragraph block. [#282](https://github.com/adventistchurch/alps-wordpress/issues/282)
