# Instructions for coding agents

Read this before changing anything. What the plugin must do is in
[REQUIREMENTS.md](REQUIREMENTS.md); how to use and set it up is in README.md.

<!-- Boilerplate only (start) -->
This repo is the boilerplate itself: a starter kit and the reference for the repo
standard. Changes here reach every plugin made from it, and `bin/rename.sh` must
keep working on them (CI's "Rename script" job renames a copy, full and minimal).
<!-- Boilerplate only (end) -->

## Before changing plugin code

Read `.claude/skills/wp-plugin-development` (architecture, hooks, security, data,
packaging). For anything about the WordPress.org directory (naming, licensing,
readme, review findings) read `.claude/skills/wp-plugin-directory-guidelines`.

## Commands

| Command | What it does |
|---|---|
| `composer install` / `npm ci` | Install the development tools |
| `composer lint` | PHP syntax of every file |
| `composer phpcs` / `composer phpcbf` | WordPress Coding Standards / fix what can be fixed |
| `composer security` | Every security finding (escaping, input, nonces, SQL) |
| `composer phpstan` | Static analysis |
| `composer test` | Unit tests (no WordPress needed) |
| `npm run test:integration` | Integration tests in WordPress (wp-env, Docker) |
| `npm run lint` | JS and CSS lint |
| `npm run build` | Build `blocks/` into `build/`; commit `build/` after block changes |
| `composer make-pot` | Refresh the translation template in `languages/` |
| `bin/presubmit/run.sh` | WordPress.org pre-submission checks (Plugin Check, `WP_DEBUG` runs, name check) |

Run lint, PHPCS, PHPStan and the tests before opening a pull request; CI runs
all of them, plus the security sniffs on the lines a change touches.

## Layout

- `myplugin.php`: plugin header and bootstrap. `uninstall.php`: cleanup.
- `src/`: PHP classes, one per file, autoloaded (`src/Plugin.php` wires them up).
- `blocks/`: block sources; `build/`: their compiled output (committed).
- `assets/`: CSS and JS that ship as written. `templates/`: theme-overridable templates.
- `languages/`: translation template. `tests/`: unit and integration tests.
- `bin/`: developer scripts. `.github/`: CI, release and deploy workflows.
- `.distignore` decides what ships: anything not listed there is in the zip.

## Rules for this repo

- Every change starts with a GitHub issue, one per change, with a type label
  (`enhancement`, `bug`, `security`, `maintenance`).
- Work on a branch and open a pull request that closes the issues (`Closes #N`,
  one line each). It is squash-merged; `main` is protected.
- Releases are automatic: a merge that changes the shipped files makes one. Never
  edit the version, `Stable tag` or the changelog by hand; the changelog comes
  from the closed issues' titles.
- Escape output late, validate and sanitize input, check nonces and capabilities
  on every action, prepare SQL. Prefix everything global with `myplugin`.
- No credits to an AI tool in commits or pull requests, and never write the
  phrases that skip CI in a pull request title or body.
