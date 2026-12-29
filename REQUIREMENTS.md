# Requirements

What this project must do, for the people and the coding agents who change it.
Keep it short and true; update it in the same pull request as a change it describes.

## Purpose

A starter kit for WordPress plugins, and the reference for the repo standard:
working examples of the usual plugin parts, plus the tooling around them (coding
standards, tests, automatic releases, deploys, WordPress.org pre-submission checks).
`bin/rename.sh` turns a copy into a new plugin.

## Users

- Developers starting a new plugin from it.
- Maintainers bringing an existing plugin up to the standard (the
  `wp-repo-standard` Claude Code plugin copies its tooling).

## Must-have features

- Examples that work and pass every check: a settings page built from one array of
  fields, a custom post type with a taxonomy, a shortcode reading a REST API route,
  two blocks (server-rendered and Interactivity API), AJAX, a daily WP-Cron email,
  a custom table, theme-overridable templates and a "View details" popup.
  `bin/rename.sh --minimal` removes the larger ones.
- Clean uninstall: the scheduled event always goes; options, table and content
  go too when the user chose to delete the data.
- CI on every pull request; versioned releases and changelog made automatically
  from the issues each change closes; deploys behind an on/off switch.

## Out of scope

- Features for end users of a real site: the examples are there to be replaced.
- Paid upgrades, licensing or remote updates.

## Supported versions

- WordPress 6.5 or later (`Requires at least`), tested up to the latest release.
- PHP 7.4 to 8.5 (`Requires PHP`).
- Node.js 20.19+ or 22.12+ to build the blocks.

## Dependencies and outside services

- No runtime dependencies beyond WordPress; Composer and npm packages are for
  development only and don't ship.
- It does not connect to any outside service.

## Data stored

- Options: `myplugin_settings`, `myplugin_db_version`.
- A table, `{prefix}myplugin_log`; items (`myplugin_item` posts) and their
  categories (`myplugin_item_category` terms).
- A scheduled event, `myplugin_daily_report`.
- Uninstall clears the event, and deletes the rest when the settings page's
  "delete data" option is on, on every site of a multisite network.
