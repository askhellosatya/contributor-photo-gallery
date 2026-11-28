# Contributing

Thanks for helping improve Contributor Photo Gallery.

## How a change gets in

Every change starts with an issue, and the changelog of each release is built
from the issues it closes.

1. **Open an issue** (or comment on an existing one) describing the bug or
   the change. For anything large, wait for a reply before you start.
2. **Fork and branch** from `main`. Use a short descriptive branch name, such
   as `fix-uninstall` or `settings-radio-field`.
3. **Make the change** and run the checks below.
4. **Open a pull request** whose description says what changed and includes
   `Closes #<issue number>` (one line per issue). The *Linked issue* check
   fails without it.
5. A maintainer squash-merges it. If the plugin itself changed, a new version
   is released automatically.

## Local setup

```bash
composer install
```

```bash
npm ci
```

A WordPress site to try it in: `cp .env.example .env && docker compose up -d`,
then open http://localhost:8000.

## Checks to run before a pull request

| Command | What it checks |
|---|---|
| `composer lint` | PHP syntax |
| `composer phpcs` | WordPress Coding Standards (`composer phpcbf` fixes most issues) |
| `composer phpstan` | Static analysis |
| `npm run lint` | JS and CSS |

CI runs the same checks, plus WordPress Plugin Check, on every pull request.
PHPCS, PHPStan and JS/CSS lint are report-only for now: they annotate the pull
request but don't block it. Fixing what they report is welcome.

## Code style

- Follow the [WordPress Coding Standards](https://developer.wordpress.org/coding-standards/);
  PHPCS enforces them.
- Keep logic in `includes/` and markup in `templates/`; avoid inline CSS/JS,
  enqueue files from `assets/`.
- Prefix functions, classes, options and hooks with `cpglry_` / `CPGLRY_`.
- Escape output, sanitise input, check nonces and capabilities.
- Keep PHP 8.0 and WordPress 5.8 compatible (the minimums in the plugin header).
- Don't edit the version or the changelog in `readme.txt`: the release
  workflow writes them.

## Reporting a security issue

Please don't open a public issue. See [SECURITY.md](SECURITY.md).

## Repo structure

- Main file: `contributor-photo-gallery.php`
- Cleanup: `uninstall.php`
- PHP classes: `includes/`
- Templates: `templates/`
- Assets: `assets/`
- Translations: `languages/`
