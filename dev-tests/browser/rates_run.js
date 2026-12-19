const {chromium} = require('playwright'); const fs = require('fs');
const S = '/tmp/claude-0/-home-claude/72fb8bcc-5130-54bb-87d5-4b1da3c07a75/scratchpad';
const sc = JSON.parse(fs.readFileSync(S + '/skip/skipped.json', 'utf8'));
const css = fs.readFileSync('/home/claude/build/gaps/styles.css', 'utf8');
const layout = '.row{display:flex;gap:1.5rem;align-items:flex-start}.col-lg-6{width:50%}.accesshide{position:absolute;left:-9999px}body{font-family:sans-serif;margin:16px;max-width:1200px}table{border-collapse:collapse}td,th{border:1px solid #ccc;padding:2px 6px}.alert{padding:10px;background:#d1ecf1;margin-bottom:12px}.badge{display:inline-block}.text-muted{color:#666}';
const page = `<!doctype html><html><head><meta charset="utf-8"><style>${layout}${css}</style></head><body>${sc.html}
<script src="file://${S}/jsbuild/node_modules/chart.js/dist/chart.umd.js"></script>
<script>window.define=function(n,d,f){var e={};f.apply(null,d.map(function(x){return x==='exports'?e:window.Chart}));window.__mod=e;};</script>
<script src="file:///home/claude/build/gaps/amd/build/charts.min.js"></script>
<script>window.__mod.init(${JSON.stringify(sc.config)});</script></body></html>`;
fs.writeFileSync(S + '/browser/rates.html', page);
let fails = 0; const check = (n, ok, d) => { if (!ok) { fails++; console.log('FAIL:', n, JSON.stringify(d)); } else console.log('ok  :', n); };
(async () => {
  const b = await chromium.launch(); const p = await b.newPage({viewport: {width: 1250, height: 900}});
  const errs = []; p.on('pageerror', e => errs.push(e.message));
  await p.goto('file://' + S + '/browser/rates.html'); await p.waitForTimeout(800);
  await p.evaluate(() => document.querySelectorAll('details').forEach(d => d.open = true));
  check('two canvases', (await p.locator('canvas').count()) === 2);
  const ids = await p.evaluate(() => [...document.querySelectorAll('canvas')].map(c => c.id));
  const hover = (id, i) => p.evaluate(async ({id, i}) => {
    const ch = Chart.getChart(document.getElementById(id)); const m = ch.getDatasetMeta(0).data[i]; const pos = m.getCenterPoint();
    ch.tooltip.setActiveElements([{datasetIndex: 0, index: i}], {x: pos.x, y: pos.y}); ch.update(); await new Promise(r => setTimeout(r, 100));
    const t = ch.tooltip; return {title: t.title, lines: t.body.map(x => x.lines).flat(), axisMax: ch.scales.x.max, axisMin: ch.scales.x.min, labels: ch.data.labels};
  }, {id, i});
  let t = await hover(ids[0], 9);
  check('Q10 hover', t.title[0] === 'Q10' && t.lines[0] === '2 of 5 left blank (40%)' && t.axisMin === 0, t);
  check('axis runs to at least 10 but not forced to 100', t.axisMax >= 10 && t.axisMax <= 50, t.axisMax);
  t = await hover(ids[1], 1);
  check('Short answer hover', t.title[0] === 'Short answer' && t.lines[0] === '5 of 15 left blank (33%)', t);
  check('no JS errors', errs.length === 0, errs);
  await p.screenshot({path: S + '/browser/rates.png', fullPage: true});
  await b.close(); console.log(fails ? 'RATES FAIL' : 'RATES OK');
})();
