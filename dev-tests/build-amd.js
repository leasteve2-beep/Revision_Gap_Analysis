const babel = require('@babel/core');
const {minify} = require('terser');
const fs = require('fs');
const [src, out, name] = process.argv.slice(2);   // e.g. charts.js charts.min.js quiz_gaps/charts
const res = babel.transformSync(fs.readFileSync(src, 'utf8'), {
  babelrc: false, configFile: false, sourceType: 'module', comments: true,
  plugins: ['@babel/plugin-transform-modules-amd'],
});
if (!/^\s*define\(\[/m.test(res.code)) { throw new Error('unexpected AMD output: ' + res.code.slice(0, 200)); }
const named = res.code.replace(/define\(\[/, 'define("' + name + '", [');
minify(named, {ecma: 2020, format: {comments: false}}).then((m) => {
  fs.writeFileSync(out, '/* ' + name + ' - built from amd/src. Edit the source, then rebuild. */\n' + m.code + '\n');
  console.log('built', out, m.code.length, 'bytes');
});
