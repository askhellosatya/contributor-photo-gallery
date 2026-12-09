=== Contributor Photo Gallery ===
Contributors: hellosatya, mkrndmane, bhargavbhandari90, sajidansari65, phantomcluster, alkesh7, snilesh
Tags: gallery, photography, portfolio, shortcode, responsive
Donate link: https://paypal.me/hellosatya
Requires at least: 5.8
Tested up to: 7.2
Stable tag: 3.2.3
Requires PHP: 8.0
License: GPLv3
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Show your WordPress.org Photo Directory contributions as a responsive gallery or as albums by category, with a block, a guided setup and a live preview.

== Description ==

**Contributor Photo Gallery** turns the photos you've contributed to the [WordPress.org Photo Directory](https://wordpress.org/photos/) into a polished, responsive gallery on your own site. Connect your account in about a minute, pick a look, and add the gallery to any page with a block or a shortcode. No code needed.

Your photos stay hosted on WordPress.org and link back to it, and the gallery picks up new photos as you publish them.

### New in 3.2

* **Style each block on its own.** The block sidebar now has the same styling as the settings screen: card style, background, border, shadow, captions (show or hide, color, alignment), new-tab links and lazy-loading. Anything you leave alone uses the plugin settings.

### New in 3.1

* **Guided setup.** Enter your WordPress.org username and the plugin finds your account, shows how many photos you have and a few of them, then helps you pick a layout and a card style.
* **A redesigned settings screen.** Tabbed settings next to a live preview of your real gallery, at desktop, tablet and phone widths, with a save bar that warns about unsaved changes.
* **Caption alignment.** Align photo titles left, center or right.
* **The Contributor Photo Gallery block** (added in 3.0). Add your gallery from the block editor's Media category, with a live preview and sidebar controls.

### Features

* **Block and shortcode.** Use the block in the block editor, or `[cp_gallery]` anywhere shortcodes work. The block supports wide and full alignment and margin.
* **Grid or albums.** Show your latest photos in a grid, or every photo grouped into albums by Photo Directory category (Nature, Animals, Food & Drink…). Each album card shows a cover, the category name and a photo count, and opens all of its photos in a lightbox with thumbnails, zoom, swipe and keyboard support.
* **Four card styles.** Modern, Polaroid, Circle and Fixed height, in 1 to 6 columns. Album cards use the same styles.
* **Styling without code.** Card background, border style, width and color, shadow, and caption color and alignment, all with a live preview. Set them once for every gallery, or per block.
* **Username or user ID.** Enter either; usernames are resolved for you.
* **Fast pages.** Photo data is cached (5 minutes to 24 hours) and images lazy-load by default. Albums keep showing the saved photos while they update in the background, so visitors never wait on WordPress.org.
* **Accessible and SEO-friendly.** Photo titles become `alt` text, links are real links to each photo, and colors are yours to set for good contrast.
* **Works with any theme.** Classes and CSS variables make it easy to restyle.
* **Backwards compatible.** The older `[wpcontrib_photos]` shortcode still works, and settings carry over on update.

### Who it's for

* **Photographers** showing a portfolio built from their contributions.
* **Speakers and community members** adding their photos to a bio or about page.
* **Agencies and teams** highlighting contributions beyond code.
* **Bloggers** adding authentic WordPress.org photography to posts.

### Add a gallery

**Block:** add **Contributor Photo Gallery** from the Media category. The editor shows a live preview, and the sidebar has:

* **Gallery settings:** the WordPress.org user, display mode (grid or albums), number of photos (1 to 50, grid only) and columns (1 to 6). Leave the user empty to use your saved settings.
* **Albums** (albums mode): which categories to show and the album order.
* **Cards:** card style, background, border style, width and color, and shadow.
* **Captions:** show or hide, color and alignment.
* **Links and loading:** open photos in a new tab, and lazy-load images.

The Albums, Cards, Captions, and Links and loading options apply to this block only. Each starts on the plugin setting, and **Reset to plugin settings** puts a panel back. The block also supports wide and full alignment and margin, and existing shortcode blocks can be turned into it with **Transform to**.

**Shortcode:** `[cp_gallery]` uses your saved settings. Attributes change a single gallery:

* `per_page`: photos to show, 1 to 50. Example: `[cp_gallery per_page="12"]`
* `columns`: grid columns, 1 to 6. Example: `[cp_gallery columns="3"]`
* `user_id`: a numeric WordPress.org user ID, to show someone else's photos. Example: `[cp_gallery user_id="21053005"]`
* `layout`: `grid` or `albums`. Example: `[cp_gallery layout="albums"]`
* `categories`: albums only, the category slugs to show, separated by commas. Example: `[cp_gallery layout="albums" categories="nature,animals"]`
* `order`: albums only, `count` (most photos first), `name` (A to Z) or `custom` (the order set on the settings screen). Example: `[cp_gallery layout="albums" order="name"]`

### Albums

Switch **Display mode** to **Albums** on the **Layout** tab. Every photo you've contributed is grouped by its Photo Directory category, with one card per category; a photo in two categories shows in both albums. There is no photo limit in albums mode. On the Layout tab you can:

* Tick the categories to show. Each shows how many photos it has, and new categories appear automatically.
* Order albums by most photos (the default), A to Z, or your own order: drag the categories or use their arrow buttons.
* Pick a cover photo for each album. The newest photo is the default.

Album cards use your card style, columns, colors, border, shadow and captions. Clicking a card opens its photos in a lightbox; each caption has the photo's title and a link to it on WordPress.org.

### Credits

The albums lightbox is [Foldbox](https://github.com/wpgenius/foldbox) 2.0.0 by WPGenius, MIT licence, bundled in `assets/vendor/foldbox/`. Its readable source is at [github.com/wpgenius/foldbox](https://github.com/wpgenius/foldbox/tree/v2.0.0/src).

### Support

* Documentation: [README on GitHub](https://github.com/askhellosatya/contributor-photo-gallery#readme)
* Questions and ideas: [GitHub Discussions](https://github.com/askhellosatya/contributor-photo-gallery/discussions)
* Bug reports: [GitHub Issues](https://github.com/askhellosatya/contributor-photo-gallery/issues)

Special thanks to [snilesh](https://profiles.wordpress.org/snilesh/) for the WordPress.org photo contribution featured in the plugin’s screenshots.

== Installation ==

1. In your WordPress admin, go to **Plugins → Add New**, search for "Contributor Photo Gallery", then install and activate it.
2. Open **Contributor Photo Gallery** in the admin menu. A three-step setup connects your WordPress.org username or user ID, then lets you pick a layout and a card style.
3. Fine-tune the look on the settings screen, with a live preview, and save. You can also style each block on its own in the editor.
4. Add the **Contributor Photo Gallery** block, or the `[cp_gallery]` shortcode, to any page, post or widget.

== Frequently Asked Questions ==

= How do I connect my WordPress.org account? =
Open **Contributor Photo Gallery** in the admin menu. The first time, a short setup asks for your WordPress.org username (for example, `hellosatya`) or numeric user ID, shows the photos it found, then lets you pick a layout and a card style. To change the account later, use the **Source** tab on the settings screen, or click **Run setup again**.

= Do I need my numeric User ID? =
No. Enter your username and the plugin finds the ID for you; after you save, the **Source** tab shows it. To look it up yourself, open `https://wordpress.org/photos/wp-json/wp/v2/users?slug=YOUR-USERNAME` and look for `"id"`.

= Why don't my newest photos show yet? =
Photo data is cached for the time set on the **Advanced** tab (one hour by default). Click **Clear cache** on the settings screen, or **Refresh photos now** on the **Advanced** tab, to load the latest photos right away. Albums keep showing the saved photos while they refresh in the background.

= Will my settings be preserved on update? =
Yes. Settings are kept on update, including the 3.1 redesign of the settings screen, and settings from versions before 2.5.0 are migrated automatically.

= Can different galleries look different? =
Yes. Each block has its own Cards, Captions, and Links and loading options, so one page can show a Polaroid gallery and another circles. Anything you don't change on a block uses the plugin settings. The `[cp_gallery]` shortcode always uses the plugin settings for styling.

= I have more than 50 photos. Can I show them all? =
Yes. Switch the **Display mode** to **Albums** on the **Layout** tab, or use `[cp_gallery layout="albums"]`. Albums show every photo, grouped by category, and each album opens in a lightbox, so the page stays short.

= Can I style the gallery with CSS? =
Yes. The plugin outputs predictable classes like:
- `.cpg-gallery-grid`
- `.cpg-photo-card`
- `.cpg-photo-content`
- `.cpg-albums`, `.cpg-album-card`, `.cpg-album-name` and `.cpg-album-count` (albums)

You can override these, or set the CSS variables `--cpg-card-bg`, `--cpg-card-border`, `--cpg-card-shadow`, `--cpg-caption-color` and `--cpg-caption-align` on `.cpg-gallery-grid`.

= Will this plugin slow down my site? =
No. It is optimized with:
- Smart caching (5 minutes to 24 hours, set on the **Advanced** tab).
- Lazy loading images (on by default).
- Lightweight, semantic markup.

== Screenshots ==

1. Settings page with tabbed settings and a live preview of your gallery
2. Modern card style display on the frontend
3. Polaroid card style display on the frontend
4. Circle card style display on the frontend
5. Fixed Height card style display on the frontend
6. Responsive gallery layout across devices
7. Portfolio showcase using [cp_gallery per_page="20" columns="4"]
8. About page with contributor photos in a 3-column grid
9. Blog post enhanced with a compact gallery
10. Sidebar widget display with a single-column gallery
11. Guided first-run setup: connect your WordPress.org account
12. The Contributor Photo Gallery block in the block editor
13. Styling a single block: the Cards and Captions panels in the block sidebar


== Changelog ==

= 3.2.3 - 2026-11-29 =

* Fixed: Uninstalling now removes cached photos and leftover settings, including those from earlier versions and on every site of a multisite network.

= 3.2.2 - 2026-11-29 =

* Fixed: Photo alt text is no longer cut off at 30 characters; long captions now end on a whole line with an ellipsis.
* Improved: The gallery stylesheet loads only on pages that show a gallery.
* Tested with WordPress 7.2.

= 3.2.1 - 2026-11-28 =

* New: Style each gallery block on its own: card style, background, border, shadow, captions, new-tab links and lazy-loading. Anything left alone uses the plugin settings.
* New: Redesigned settings page with a guided first-run setup, tabbed settings and a live gallery preview for desktop, tablet and phone.
* New: Caption alignment option (left, center or right).
* Fixed: The Lazy-load images setting is now respected; images were always lazy-loaded.
* Fixed: The setup notice can now be dismissed for good, and WordPress.org username lookups are safer.
* Updated: Plugin description, FAQ and screenshots for the new settings screen and per-block styling.
* Updated: Plugin author details, photo credit and contributors list.

= 3.0.0 - 2026-11-28 =

* New: Contributor Photo Gallery block for the block editor.
* Fixed: The Reset button next to the background color.
* Fixed: Custom hex background and caption colors not saving.
* Security: Added ABSPATH guards to the API and Cache classes to block direct file access.
* Fixed: PHP coding-standards issues flagged by Plugin Check and PHPCS.
* Improved: Output escaping of inline styles and layout consistency in the gallery grid template.
* Improved: Tested with WordPress 7.1.
* Developer: Development files are left out of the plugin zip.
* Developer: Added a Docker-based local development environment and GitHub Actions release-build workflow.

= 2.6.0 - 2026-06-23 =
* New: Enter a WordPress.org username or a numeric contributor User ID in settings.
* New: Usernames are automatically converted to the correct User ID on save, then cached for performance.
* Improved: Updated field placeholder, help text, and validation for username support.

= 2.5.1 - 2025-09-10 =
* Fixed: Review notice styling inconsistencies (spacing, alignment, and typography).
* Fixed: Uneven photo card layouts by standardizing aspect ratios and scaling.
* Fixed: Overlapping and stacking issues in edge cases.
* Changed: Function prefix updated from `cpg_` to `cpglry_` for clarity and conflict avoidance.
* Improved: Cross-browser and cross-device reliability.
* Improved: Polaroid-style font for a more authentic vintage look.

= 2.5.0 - 2025-08-16 =
* New primary shortcode `[cp_gallery]`.
* Legacy shortcode `[wpcontrib_photos]` preserved.
* Caption text color option with live preview.
* New gallery styles: Polaroid, Circle, Fixed Height.
* Advanced card customization (backgrounds, borders, shadows).
* Auto-refresh preview (removed manual refresh button).
* Minimum WordPress version bumped to 5.8.

= 2.0.3 - 2025-08-07 =
* Security improvements and caching refinements.

= 2.0.0 =
* Major UI/UX overhaul, responsive grids, live preview, performance updates.

= 1.0.0 =
* Initial release with gallery fetch from WordPress.org/photos.

== Upgrade Notice ==

= 3.2.1 =
Style each gallery block on its own, plus 3.1's guided setup, redesigned settings with a live preview and caption alignment. Existing blocks and settings carry over.

= 2.6.0 =
You can now enter your WordPress.org username instead of a numeric User ID. Existing settings are preserved.

= 2.5.1 =
This update fixes visual inconsistencies in notices and photo cards.
Developers: the function prefix has changed from `cpg_` to `cpglry_`. Update custom code accordingly.
