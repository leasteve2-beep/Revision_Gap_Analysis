# Development checks

Not part of the Moodle plugin. These were run from a scratch folder and contain absolute paths
(`/home/claude/build/gaps`, a scratch folder, Chart.js from `node_modules`), so adjust the paths before reuse.

- `php/` unit-style checks that run the real plugin classes against stand-ins for Moodle functions
  (percentage rounding, colour bands, chart config, question-type/level breakdown, pace and flags, break-out table).
- `sql/` print the plugin's SQL so it can be run against a small SQLite fixture (attempt/step/tag tables).
- `browser/` Playwright (Chromium) checks of the charts and of the click-to-open break-out.
- `build-amd.js` rebuilds `gaps/amd/build/*.min.js` from `gaps/amd/src/*.js`
  (babel + `@babel/plugin-transform-modules-amd` + terser); usage: `node build-amd.js <src.js> <out.min.js> quiz_gaps/<name>`.

Real Moodle testing is still needed for every version.
