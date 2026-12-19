const {chromium} = require('playwright'); const fs = require('fs');
const S = '/tmp/claude-0/-home-claude/72fb8bcc-5130-54bb-87d5-4b1da3c07a75/scratchpad';
const sc = JSON.parse(fs.readFileSync(S + '/h/breakdown.json', 'utf8'));
const css = fs.readFileSync('/home/claude/build/gaps/styles.css', 'utf8');
const layout = '.row{display:flex;gap:1.5rem;align-items:flex-start}.col-lg-6{width:50%}.accesshide{position:absolute;left:-9999px}body{font-family:sans-serif;margin:16px;max-width:1200px}table{border-collapse:collapse}td,th{border:1px solid #ccc;padding:2px 6px}';
const page = `<!doctype html><html><head><meta charset="utf-8"><style>${layout}${css}</style></head><body>${sc.html}
<script src="file://${S}/jsbuild/node_modules/chart.js/dist/chart.umd.js"></script>
<script>window.define=function(n,d,f){var e={};f.apply(null,d.map(function(x){return x==='exports'?e:window.Chart}));window.__mod=e;};</script>
<script src="file:///home/claude/build/gaps/amd/build/charts.min.js"></script>
<script>window.__mod.init(${JSON.stringify(sc.config)});</script></body></html>`;
fs.writeFileSync(S + '/browser/bars.html', page);
let fails = 0; const check = (n, ok, d) => { if (!ok) { fails++; console.log('FAIL:', n, JSON.stringify(d)); } else console.log('ok  :', n); };
(async () => {
  const b = await chromium.launch(); const p = await b.newPage({viewport: {width: 1250, height: 800}});
  const errs = []; p.on('pageerror', e => errs.push(e.message));
  await p.goto('file://' + S + '/browser/bars.html'); await p.waitForTimeout(800);
  await p.evaluate(() => document.querySelectorAll('details').forEach(d => d.open = true));
  check('two canvases', (await p.locator('canvas').count()) === 2);
  const hover = (id, ds, i) => p.evaluate(async ({id, ds, i}) => {
    const ch = Chart.getChart(document.getElementById(id)); const m = ch.getDatasetMeta(ds).data[i];
    const pos = m.getCenterPoint(); const r = ch.canvas.getBoundingClientRect();
    ch.tooltip.setActiveElements([{datasetIndex: ds, index: i}], {x: pos.x, y: pos.y}); ch.update();
    await new Promise(r => setTimeout(r, 100)); const t = ch.tooltip;
    return {title: t.title, lines: t.body.map(x => x.lines).flat(), footer: t.footer, indexAxis: ch.options.indexAxis};
  }, {id, ds, i});
  const ids = await p.evaluate(() => [...document.querySelectorAll('canvas')].map(c => c.id));
  let t = await hover(ids[1], 0, 0);
  check('level 1 hover: title, wording, footer', t.title[0] === 'Level 1: 25 questions' && /^Correct: 18 \(\d+%\)$/.test(t.lines[0]) && t.footer[0] === 'Includes not answered: 1' && t.indexAxis === 'y', t);
  t = await hover(ids[0], 2, 0);
  check('type hover incorrect', t.lines[0].startsWith('Incorrect: 11 ('), t);
  check('errors', errs.length === 0, errs);
  await p.screenshot({path: S + '/browser/bars.png', fullPage: true});
  await b.close(); console.log(fails ? 'BARS FAIL' : 'BARS OK');
})();
