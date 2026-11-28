=== Contributor Photo Gallery ===
Contributors: hellosatya, mkrndmane, bhargavbhandari90, sajidansari65, phantomcluster, alkesh7
Tags: gallery, photography, portfolio, shortcode, responsive
Donate link: https://paypal.me/hellosatya
Requires at least: 5.8
Tested up to: 7.1
Stable tag: 3.1.2
Requires PHP: 8.0
License: GPLv3
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Showcase your WordPress.org photo contributions in fast, responsive, SEO-friendly galleries with modern card styles.

== Description ==

# Contributor Photo Gallery: Display, Customize & Share Your WordPress.org Photo Contributions

**Contributor Photo Gallery** is the easiest way to turn your [WordPress.org/photos](https://wordpress.org/photos/) contributions into a professional, responsive gallery.
Built for **photographers, agencies, and WordPress community members**, it helps you create a beautiful portfolio or add authentic visual credibility to your site, with no coding required.

### Why Use Contributor Photo Gallery?

**Fast & Easy**: Display your WordPress.org photos with a single shortcode.
**Username or ID**: Enter your WordPress.org username or numeric User ID; usernames are resolved automatically.
**Multiple Styles**: Choose from Modern, Polaroid, Circle, and Fixed Height card designs.
**Fully Customizable**: Adjust borders, shadows, backgrounds, and caption colors.
**Live Preview**: Configure and style in the admin with instant preview updates.
**SEO & Accessibility**: Semantic HTML, alt attributes, and WCAG-friendly controls.
**Performance-Minded**: Smart caching, lazy loading, and optimized API calls.
**Backwards Compatible**: Supports `[cp_gallery]` (new) and `[wpcontrib_photos]` (legacy).


### Perfect For:

- **Photographers**: build a WordPress-powered portfolio using your contributions.
- **Agencies & Professionals**: highlight team work beyond code.
- **Speakers & Community Members**: add credibility for profiles and bios.
- **Bloggers & Content Creators**: enrich content with authentic community photos.

Lightweight, privacy-friendly, and compatible with any WordPress theme, Contributor Photo Gallery gives you a polished way to showcase your WordPress.org photos with speed and style.

### New in 2.6

- Enter your **WordPress.org username or numeric User ID** in settings. Usernames are automatically resolved to the correct User ID on save and cached for performance.
- Security hardening: direct-access protection added to internal classes.
- PHP coding-standards fixes and improved output escaping.

### Highlights from 2.5

- Primary shortcode `[cp_gallery]` (legacy `[wpcontrib_photos]` still supported).
- Card styles: Modern, Polaroid, Circle, Fixed Height.
- Caption text color, borders, backgrounds, and shadows with live preview.

== Special Thanks ==
Special thanks to snilesh for his open-source WordPress.org photo contribution, which we are proud to feature in our plugin's identity and marketing visuals.

== Block ==

Add the **Contributor Photo Gallery** block from the Media category in the block editor.

- Live preview of your photos right in the editor.
- Sidebar controls for the WordPress.org username or user ID, number of photos (1-50) and columns (1-6).
- Leave the user empty to use the default from plugin settings.
- Supports wide and full alignment and margin controls.
- Existing `[cp_gallery]` and `[wpcontrib_photos]` shortcode blocks can be converted with Transform to.

Card styles, colors, borders and shadows still come from the plugin settings, so the block and shortcode always match.

== Shortcodes ==

**Primary Shortcode:**
`[cp_gallery]`

Examples:
- `[cp_gallery]` : uses your saved settings.
- `[cp_gallery per_page="12" columns="3"]`
- `[cp_gallery per_page="20" columns="4" user_id="21053005"]`

**Legacy Shortcode:**
- `[wpcontrib_photos]` : still supported for backward compatibility.

**Attributes:**
- `per_page` : photos per page (1-50). Example: `per_page="12"`
- `columns` : grid columns (1-6). Example: `columns="3"`
- `user_id` : override the saved contributor ID with a numeric WordPress.org User ID. Example: `user_id="21053005"`

Note: The settings screen accepts either a username or a numeric ID. The `user_id` shortcode attribute expects a numeric User ID.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/contributor-photo-gallery/` or install via the Plugin Installer.
2. Activate through the "Plugins" menu.
3. Open **Contributor Photo Gallery** in the admin menu and follow the three-step setup: connect your WordPress.org username or numeric User ID, pick a layout, pick a card style.
4. Adjust styling (card style, borders, shadows, caption color) and save.
5. Add the **Contributor Photo Gallery** block, or the `[cp_gallery]` shortcode, to any page, post, or widget.

== Frequently Asked Questions ==

= How do I connect my WordPress.org account? =
Open **Contributor Photo Gallery** in the admin menu. The first time, a short setup asks for your WordPress.org username (for example, `hellosatya`) or numeric user ID, shows the photos it found, then lets you pick a layout and a card style. To change the account later, use the **Source** tab on the settings screen, or click **Run setup again**.

= Do I need my numeric User ID? =
No. Enter your username and the plugin finds the ID for you; after you save, the **Source** tab shows it. To look it up yourself, open `https://wordpress.org/photos/wp-json/wp/v2/users?slug=YOUR-USERNAME` and look for `"id"`.

= Why don't my newest photos show yet? =
Photo data is cached for the time set on the **Advanced** tab (one hour by default). Click **Clear cache** on the settings screen to load the latest photos right away.

= Will my settings be preserved on update? =
Yes. Settings are kept on update, including the 3.1 redesign of the settings screen, and settings from versions before 2.5.0 are migrated automatically.

= Can I style the gallery with CSS? =
Yes. The plugin outputs predictable classes like:
- `.cpg-gallery-grid`
- `.cpg-photo-card`
- `.cpg-photo-content`

You can override these, or set the CSS variables `--cpg-card-bg`, `--cpg-card-border`, `--cpg-card-shadow`, `--cpg-caption-color` and `--cpg-caption-align` on `.cpg-gallery-grid`.

= Will this plugin slow down my site? =
No. It is optimized with:
- Smart caching (5 minutes to 24 hours, set on the **Advanced** tab).
- Lazy loading images.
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


== Changelog ==

= 3.1.2 - 2026-11-28 =

* Updated: FAQ for the new settings screen and guided setup.

= 3.1.1 - 2026-11-28 =

* Maintenance release.

= 3.1.0 - 2026-11-28 =

* New: Redesigned settings page with a guided first-run setup, tabbed settings and a live gallery preview for desktop, tablet and phone.
* New: Caption alignment option (left, center or right).
* Fixed: The setup notice can now be dismissed for good, and WordPress.org username lookups are safer.
* Updated: Plugin author details and contributors list.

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

= 2.6.1 =
Security and stability release: adds direct-access protection to internal classes and resolves PHP coding-standards issues. Recommended for all users.

= 2.6.0 =
You can now enter your WordPress.org username instead of a numeric User ID. Existing settings are preserved.

= 2.5.1 =
This update fixes visual inconsistencies in notices and photo cards.
Developers: the function prefix has changed from `cpg_` to `cpglry_`. Update custom code accordingly.

= 2.5.0 =
New `[cp_gallery]` shortcode with fresh styling and customization options. Legacy `[wpcontrib_photos]` still works, and all your settings are safe.

== Support ==

- Documentation: https://github.com/askhellosatya/contributor-photo-gallery/wiki
- Issues: https://github.com/askhellosatya/contributor-photo-gallery/issues
- Discussions: https://github.com/askhellosatya/contributor-photo-gallery/discussions

For commercial support, contact: [Satyam Vishwakarma](https://satyamvishwakarma.com)

== License ==

This plugin is licensed under the GPL v3. See the [LICENSE](https://www.gnu.org/licenses/gpl-3.0.html) for details.
