# Contributor Photo Gallery

[![WordPress.org version](https://img.shields.io/wordpress/plugin/v/contributor-photo-gallery?label=WordPress.org)](https://wordpress.org/plugins/contributor-photo-gallery/)
[![Tested up to](https://img.shields.io/wordpress/plugin/tested/contributor-photo-gallery?label=WordPress)](https://wordpress.org/plugins/contributor-photo-gallery/)
[![Active installs](https://img.shields.io/wordpress/plugin/installs/contributor-photo-gallery)](https://wordpress.org/plugins/contributor-photo-gallery/)
[![License: GPL v3](https://img.shields.io/badge/license-GPL%20v3-blue)](LICENSE)

**Show the photos you've contributed to the [WordPress.org Photo Directory](https://wordpress.org/photos/) as a polished, responsive gallery on your own site. Setup takes about a minute and needs no code.**

[Install from WordPress.org](https://wordpress.org/plugins/contributor-photo-gallery/) · [Try it in your browser](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/askhellosatya/contributor-photo-gallery/main/.wordpress-org/blueprints/blueprint.json) · [Report an issue](https://github.com/askhellosatya/contributor-photo-gallery/issues)

![A four-column gallery of WordPress.org photo contributions on a site](https://raw.githubusercontent.com/askhellosatya/contributor-photo-gallery/main/.wordpress-org/screenshot-2.png)

## Why use it

- **Your work, on your site.** Photos stay hosted on WordPress.org and link back to it. Your gallery updates as you publish more.
- **Looks good without effort.** Four card styles (Modern, Polaroid, Circle, Fixed height), 1–6 columns, and colors, borders, shadows and captions you can tune with a live preview, once for every gallery or per block.
- **Works the way you build pages.** Use the block in the block editor or the `[cp_gallery]` shortcode anywhere.
- **Light on your site.** Photo data is cached (5 minutes to 24 hours) and images lazy-load by default.

Good for photographers' portfolios, speaker and community bios, agency team pages and blog posts.

## Get started in 3 steps

1. **Install** Contributor Photo Gallery from **Plugins → Add New** and activate it.
2. **Connect your account.** Open **Contributor Photo Gallery** in the admin menu. A short setup asks for your WordPress.org username (or numeric user ID), shows the photos it found, then lets you pick a layout and a card style.
3. **Add your gallery** to any page: the **Contributor Photo Gallery** block (Media category), or this shortcode:

   ```text
   [cp_gallery]
   ```

![Guided setup: connect your WordPress.org account](https://raw.githubusercontent.com/askhellosatya/contributor-photo-gallery/main/.wordpress-org/screenshot-11.png)

## Make it yours

Everything is on one screen, with a live preview of your real gallery at desktop, tablet and phone widths.

![Settings with a live preview](https://raw.githubusercontent.com/askhellosatya/contributor-photo-gallery/main/.wordpress-org/screenshot-1.png)

| Tab | What you can set |
|---|---|
| Source | WordPress.org username or user ID |
| Layout | Columns (1–6), photos per gallery (1–50) |
| Cards | Card style, background color, border style, width and color, shadow |
| Captions | Show or hide, color, alignment (left, center, right) |
| Advanced | Cache duration, open photos in a new tab, lazy-loading |

These settings are the defaults for every gallery. A block can change everything except the cache duration for itself; the shortcode can change the contributor, number of photos and columns.

## The block and the shortcode

**Block:** add **Contributor Photo Gallery** from the Media category. The editor shows a live preview, and the sidebar has:

| Panel | What it sets for this block |
|---|---|
| Gallery settings | WordPress.org user, photos (1–50), columns (1–6) |
| Cards | Card style, background, border style, width and color, shadow |
| Captions | Show or hide, color, alignment |
| Links and loading | Open photos in a new tab, lazy-load images |

Each option starts on the plugin setting, and **Reset to plugin settings** puts a panel back. The block also supports wide and full alignment and margin, and existing shortcode blocks can be turned into it with **Transform to**.

![The Contributor Photo Gallery block in the editor](https://raw.githubusercontent.com/askhellosatya/contributor-photo-gallery/main/.wordpress-org/screenshot-12.png)

![Styling a single block in the block sidebar](https://raw.githubusercontent.com/askhellosatya/contributor-photo-gallery/main/.wordpress-org/screenshot-13.png)

**Shortcode:** `[cp_gallery]` uses your saved settings. Add attributes to change a single gallery:

| Attribute | Values | Example |
|---|---|---|
| `per_page` | 1–50 | `[cp_gallery per_page="12"]` |
| `columns` | 1–6 | `[cp_gallery columns="3"]` |
| `user_id` | A numeric WordPress.org user ID | `[cp_gallery user_id="21053005"]` |

<details>
<summary>Ready-made examples</summary>

| Where | Shortcode |
|---|---|
| Portfolio page | `[cp_gallery per_page="20" columns="4"]` |
| About page | `[cp_gallery per_page="12" columns="3"]` |
| Blog post | `[cp_gallery per_page="6" columns="2"]` |
| Sidebar | `[cp_gallery per_page="4" columns="1"]` |

The older `[wpcontrib_photos]` shortcode still works and shows the same gallery.

</details>

## What's new

**3.2:** style each block on its own: card style, colors, border, shadow, captions, links and lazy-loading.

**3.1:**

- **Guided setup** that finds your account and shows your photos before you start.
- **Redesigned settings** with tabs, a live preview at three screen widths, and a save bar that warns about unsaved changes.
- **Caption alignment:** left, center or right.

3.0 added the block. See the full history in the [changelog](readme.txt) or on the [releases page](https://github.com/askhellosatya/contributor-photo-gallery/releases).

## FAQ

<details>
<summary>Do I need my numeric user ID?</summary>

No. Enter your WordPress.org username and the plugin finds the ID for you. Once you've saved, the **Source** tab shows the ID. To look it up yourself, open `https://wordpress.org/photos/wp-json/wp/v2/users?slug=YOUR-USERNAME` and look for `"id"`.

</details>

<details>
<summary>Why don't my newest photos show yet?</summary>

Photo data is cached for the time set under **Advanced** (one hour by default). Click **Clear cache** on the settings screen to load the latest photos right away.

</details>

<details>
<summary>Can different galleries look different?</summary>

Yes. Each block has its own Cards, Captions, and Links and loading options, so one page can show a Polaroid gallery and another circles. Anything you don't change on a block uses the plugin settings. The `[cp_gallery]` shortcode always uses the plugin settings for styling.

</details>

<details>
<summary>Will my settings survive updates?</summary>

Yes. Settings are kept on update, and settings from older versions are migrated automatically.

</details>

<details>
<summary>Can I style the gallery with my own CSS?</summary>

Yes. Target `.cpg-gallery-grid`, `.cpg-photo-card` and `.cpg-photo-content`, or set these CSS variables on the grid:

```css
.cpg-gallery-grid {
	--cpg-card-bg: #ffffff;
	--cpg-card-border: 1px solid #e5e5e5;
	--cpg-card-shadow: 0 1px 4px rgba(0, 0, 0, 0.12);
	--cpg-caption-color: #0f1724;
	--cpg-caption-align: center;
}
```

</details>

<details>
<summary>Is it accessible?</summary>

Photo titles are used as `alt` text, links are real links to each photo on WordPress.org, and the caption and card colors are yours to set for good contrast. The settings screen has labelled fields and tabs you can move through with the keyboard.

</details>

## Contributing

Bug reports, ideas and pull requests are welcome. Start with an [issue](https://github.com/askhellosatya/contributor-photo-gallery/issues) and see [CONTRIBUTING.md](CONTRIBUTING.md). Report security problems privately, as described in [SECURITY.md](SECURITY.md).

<details>
<summary>Local development</summary>

A Docker setup runs WordPress with the plugin mounted. You need [Docker](https://docs.docker.com/get-started/).

```bash
cp .env.example .env
```

```bash
docker compose up -d
```

WordPress opens at http://localhost:8000 and phpMyAdmin at http://localhost:8080.

Checks: `composer install`, then `composer lint`, `composer phpcs` and `composer phpstan`; `npm ci`, then `npm run lint`.

</details>

<details>
<summary>How changes ship</summary>

```
issue → branch → pull request (Closes #N) → squash merge to main → automatic release → WordPress.org deploy
```

- `main` is protected: changes go through pull requests, and every pull request closes an issue.
- CI runs PHP 8.0–8.5 syntax checks, PHPCS, PHPStan, JS/CSS lint and WordPress Plugin Check on every pull request.
- A merge that changes the plugin zip releases automatically: the version goes up (patch, or minor/major with a `release:minor` or `release:major` label), the changelog is written from the closed issues, and a GitHub release is published with the zip.
- Forks don't release, so syncing `main` in a fork does nothing; a fork that is a project of its own sets the repository variable `RELEASE_ON_FORK` to `true`.
- The release is then deployed to WordPress.org while the repository variable `DEPLOY_ENABLED` is `true`.

</details>

### Contributors

Thanks to everyone who has contributed code, testing and reviews.

<a href="https://github.com/askhellosatya/contributor-photo-gallery/graphs/contributors">
  <img height="36" src="https://contrib.rocks/image?repo=askhellosatya/contributor-photo-gallery" alt="Contributors" />
</a>

## Support the project

- Star the repository so others can find it.
- Contribute photos to the [WordPress.org Photo Directory](https://wordpress.org/photos/).
- [Support development](https://paypal.me/hellosatya).

Maintained by [Satyam Vishwakarma](https://satyamvishwakarma.com). Licensed under the [GPL v3](LICENSE).
