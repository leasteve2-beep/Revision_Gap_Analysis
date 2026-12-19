# Revision Gap Analysis

A Moodle 4.5+ **quiz report plugin** (`quiz_gaps`, "Knowledge gaps") that shows teachers *gaps in knowledge*, not just
performance. It appears under a quiz's **Results** menu. Built for the Revize 365 GCSE revision site.

See [`gaps/README.md`](gaps/README.md) for what the report shows and [`CHANGELOG.md`](CHANGELOG.md) for the version history.

## Install
The plugin folder must be named exactly `gaps`.
1. Zip the `gaps` folder (the zip must contain `gaps/version.php` at its top level), or copy it to `mod/quiz/report/gaps`.
2. Site administration > Plugins > Install plugins (or copy the folder), then run the upgrade.
3. Purge caches (needed for the JavaScript and CSS).

## Layout
- `gaps/` the plugin.
- `gaps/amd/src` JavaScript source; `gaps/amd/build` the built, minified files Moodle loads. Rebuild with
  `dev-tests/build-amd.js` after changing the source.
- `dev-tests/` the checks used during development (PHP, SQL on SQLite, headless-browser). They are not part of the
  plugin and have local paths in them; see `dev-tests/README.md`.

## Status
Alpha. Tested outside Moodle (PHP/SQL/browser checks); each version still needs a test on a real Moodle site.
