const {chromium} = require('playwright');
const fs = require('fs');
const S = '/tmp/claude-0/-home-claude/72fb8bcc-5130-54bb-87d5-4b1da3c07a75/scratchpad';
const scenarios = JSON.parse(fs.readFileSync(S + '/h/scenarios.json', 'utf8'));
const css = fs.readFileSync('/home/claude/build/gaps/styles.css', 'utf8');
const layout = '.row{display:flex;gap:1.5rem;align-items:flex-start}.col-lg-4{width:33%}.col-lg-8{width:67%}.accesshide{position:absolute;left:-9999px}body{font-family:sans-serif;margin:16px;max-width:1200px}table{border-collapse:collapse}td,th{border:1px solid #ccc;padding:2px 6px}.alert{padding:12px;border:1px solid #9ec5d8;background:#e7f3f8}';

function pageFor(name) {
  const sc = scenarios[name];
  return `<!doctype html><html><head><meta charset="utf-8"><style>${layout}${css}</style></head><body>
<div id="root">${sc.html}</div>
<script src="file://${S}/jsbuild/node_modules/chart.js/dist/chart.umd.js"></script>
<script>
  window.define = function (name, deps, factory) {
    var exp = {}; factory.apply(null, deps.map(function (d) { return d === 'exports' ? exp : window.Chart; }));
    window.__mod = exp; window.__modname = name;
  };
</script>
<script src="file:///home/claude/build/gaps/amd/build/charts.min.js"></script>
<script>window.__mod.init(${JSON.stringify(sc.config)});</script>
</body></html>`;
}

let failures = 0;
const check = (name, ok, detail) => { if (!ok) { failures++; console.log('FAIL:', name, detail === undefined ? '' : JSON.stringify(detail)); } else { console.log('ok  :', name); } };

(async () => {
  const browser = await chromium.launch();
  const ctx = await browser.newContext({viewport: {width: 1250, height: 900}, deviceScaleFactor: 1});
  const errors = [];

  async function open(name) {
    const file = S + '/browser/' + name + '.html';
    fs.writeFileSync(file, pageFor(name));
    const page = await ctx.newPage();
    page.on('pageerror', (e) => errors.push(name + ': ' + e.message));
    page.on('console', (m) => { if (m.type() === 'error') errors.push(name + ' console: ' + m.text()); });
    await page.goto('file://' + file);
    await page.waitForTimeout(900);
    return page;
  }

  async function hover(page, canvasId, ds, idx) {
    return page.evaluate(async ({canvasId, ds, idx}) => {
      const canvas = document.getElementById(canvasId);
      canvas.scrollIntoView({block: 'center'});
      const chart = Chart.getChart(canvas);
      const el = chart.getDatasetMeta(ds).data[idx];
      const p = el.getCenterPoint();
      const r = canvas.getBoundingClientRect();
      return {x: r.left + p.x, y: r.top + p.y};
    }, {canvasId, ds, idx}).then(async (pt) => {
      await page.mouse.move(pt.x - 30, pt.y - 30); await page.mouse.move(pt.x, pt.y);
      await page.waitForTimeout(450);
      return page.evaluate((canvasId) => {
        const t = Chart.getChart(document.getElementById(canvasId)).tooltip;
        return {opacity: t.opacity, title: t.title, lines: (t.body || []).map((b) => b.lines.join(' / ')), footer: t.footer};
      }, canvasId);
    });
  }

  // ---------- Scenario A: eight students, no pending ----------
  let page = await open('A');
  const cfg = scenarios.A.config;
  const pieId = cfg.pie.canvasid, colId = cfg.column.canvasid;
  const info = await page.evaluate(({pieId, colId}) => {
    const pie = Chart.getChart(document.getElementById(pieId)), col = Chart.getChart(document.getElementById(colId));
    return {pie: !!pie, col: !!col, rotation: col && col.scales.x.labelRotation, ymax: col && col.scales.y.max,
      datasets: col && col.data.datasets.map((d) => d.label), legend: col && col.legend.legendItems.map((i) => i.text),
      stacked: col && col.scales.x.options.stacked && col.scales.y.options.stacked, canvases: document.querySelectorAll('canvas').length,
      ticksFit: col && col.scales.x.ticks.length};
  }, {pieId, colId});
  check('both charts created', info.pie && info.col, info);
  check('student names rotated 90 degrees', info.rotation === 90, info.rotation);
  check('all 8 names are drawn (autoSkip off)', info.ticksFit === 8, info.ticksFit);
  check('y axis 0-100 and stacked', info.ymax === 100 && info.stacked === true, info);
  check('series order + placeholder "No data"', JSON.stringify(info.datasets) === JSON.stringify(['Correct', 'Partially correct', 'Incorrect', 'No data']), info.datasets);

  let t = await hover(page, colId, 0, 0);
  check('column hover Ava/Correct', t.title[0] === 'Ava Adams' && t.lines[0] === 'Correct: 11 (27%)' && t.footer[0] === 'Includes not answered: 2', t);
  t = await hover(page, colId, 2, 0);
  check('column hover Ava/Incorrect', t.lines[0] === 'Incorrect: 29 (73%)', t);
  t = await hover(page, colId, 2, 2);
  check('column hover Cara thirds (never flatter correct)', t.lines[0] === 'Incorrect: 1 (34%)', t);
  t = await hover(page, colId, 3, 3);
  check('empty column: student with no attempts', t.title[0] === 'Dev Dhillon' && t.lines[0] === 'No submitted attempts' && t.footer.length === 0, t);
  t = await hover(page, colId, 2, 4);
  check('all-skipped student: 100% incorrect column', t.title[0] === 'Elle Evans' && t.lines[0] === 'Incorrect: 10 (100%)' && t.footer[0] === 'Includes not answered: 10', t);
  t = await hover(page, pieId, 0, 0);
  check('pie hover has the same wording', t.lines[0] === 'Correct: 66 (52%)' && t.footer[0] === 'Includes not answered: 15' && (t.title.length === 0 || t.title[0] === ''), t);
  t = await hover(page, pieId, 0, 2);
  check('pie hover incorrect', t.lines[0] === 'Incorrect: 51 (41%)', t);

  const tables = await page.evaluate(() => ({details: document.querySelectorAll('details').length,
    rows: [...document.querySelectorAll('.gaps-chart-table')].map((tb) => tb.querySelectorAll('tbody tr').length),
    noAttemptsTag: document.querySelectorAll('.gaps-noattempts').length}));
  check('two data tables behind the charts', tables.details === 2 && tables.rows[0] === 5 && tables.rows[1] === 9, tables);
  await page.evaluate(() => document.querySelectorAll('details').forEach((d) => (d.open = true)));
  await page.evaluate(() => window.scrollTo(0, 0));
  await page.screenshot({path: S + '/browser/A-charts.png', fullPage: true});
  await page.close();

  // ---------- Scenario D: awaiting marking is a fourth outcome ----------
  page = await open('D');
  const cd = scenarios.D.config;
  const d = await page.evaluate((id) => Chart.getChart(document.getElementById(id)).data.datasets.map((x) => x.label), cd.column.canvasid);
  check('D four outcome series incl. Awaiting marking', JSON.stringify(d) === JSON.stringify(['Correct', 'Partially correct', 'Incorrect', 'Awaiting marking']), d);
  await page.close();

  // ---------- Scenario B: 31 students -> message ----------
  page = await open('B');
  const b = await page.evaluate(() => ({canvases: document.querySelectorAll('canvas').length, msg: (document.querySelector('.gaps-toomany') || {}).innerText}));
  check('B 31 students: one canvas (pie) and the message', b.canvases === 1 && /There are too many results to display/.test(b.msg), b);
  await page.screenshot({path: S + '/browser/B-toomany.png', fullPage: true});
  await page.close();

  // ---------- Scenario B2: exactly 30 -> chart ----------
  page = await open('B2');
  const b2 = await page.evaluate(() => ({canvases: document.querySelectorAll('canvas').length}));
  check('B2 exactly 30 students: both charts', b2.canvases === 2, b2);
  await page.screenshot({path: S + '/browser/B2-thirty.png', fullPage: true});
  await page.close();

  check('no JavaScript errors', errors.length === 0, errors);
  await browser.close();
  console.log(failures ? 'BROWSER TEST FAIL (' + failures + ')' : 'BROWSER TEST OK');
})();
