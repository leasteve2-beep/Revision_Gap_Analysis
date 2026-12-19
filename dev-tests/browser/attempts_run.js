const {chromium} = require('playwright');
const fs = require('fs');
const S = '/tmp/claude-0/-home-claude/72fb8bcc-5130-54bb-87d5-4b1da3c07a75/scratchpad';
const css = fs.readFileSync('/home/claude/build/gaps/styles.css', 'utf8');
const frag = fs.readFileSync(S + '/h/attempts.html', 'utf8');
const layout = 'body{font-family:sans-serif;margin:16px}table{border-collapse:collapse;width:100%}td,th{border:1px solid #ccc;padding:2px 6px}.accesshide{position:absolute;left:-9999px}.d-none{display:none}tbody tr:nth-of-type(odd){background:#f2f2f2}';
const row = (id, n, name) => `<tr><td>${name}</td><td>g</td><td>${n ? '<button type="button" class="btn btn-link p-0 gaps-attempts-toggle" data-userid="' + id + '" aria-expanded="false">' + n + '</button>' : 0}</td><td>x</td><td>y</td></tr>`;
const html = `<!doctype html><html><head><meta charset="utf-8"><style>${layout}${css}</style></head><body>
<table class="generaltable table table-striped"><thead><tr><th>Name</th><th>G</th><th>Att</th><th>x</th><th>y</th></tr></thead><tbody>
${row(1,3,'Ava')}${row(2,0,'Ben')}${row(3,2,'Cara')}${row(4,1,'Dev')}${row(5,1,'Elle')}</tbody></table>
<script>
window.__calls = [];
window.define = function (name, deps, factory) {
  var exp = {};
  var mods = {'core/fragment': {loadFragment: function (c, cb, ctx, p) { window.__calls.push([c, cb, ctx, p]);
      return {then: function (ok, bad) { setTimeout(function () { if (p.userid === '5') { bad(new Error('boom')); } else { ok(${JSON.stringify(frag)}); } }, 150); }}; }},
    'core/notification': {exception: function (e) { window.__exc = String(e); }}};
  factory.apply(null, deps.map(function (d) { return d === 'exports' ? exp : mods[d]; }));
  window.__mod = exp;
};
</script>
<script src="file:///home/claude/build/gaps/amd/build/attempts.min.js"></script>
<script>window.__mod.init({contextid: 42, loading: 'Loading attempts…', error: 'The attempts could not be loaded.'});</script>
</body></html>`;
fs.writeFileSync(S + '/browser/attempts-page.html', html);
let failures = 0;
const check = (n, ok, d) => { if (!ok) { failures++; console.log('FAIL:', n, d === undefined ? '' : JSON.stringify(d)); } else console.log('ok  :', n); };
(async () => {
  const b = await chromium.launch();
  const page = await b.newPage({viewport: {width: 1250, height: 800}});
  const errors = [];
  page.on('pageerror', (e) => errors.push(e.message));
  await page.goto('file://' + S + '/browser/attempts-page.html');
  const btn = (id) => page.locator(`.gaps-attempts-toggle[data-userid="${id}"]`);
  const bodyRows = () => page.locator('table.table-striped > tbody > tr');
  check('5 student rows to start', (await bodyRows().count()) === 5);
  check('student with 0 attempts has no button', (await btn(2).count()) === 0);

  await btn(1).click();
  check('loading text shown first', (await page.locator('.gaps-breakout-body').first().textContent()).includes('Loading attempts'));
  check('aria-expanded true', (await btn(1).getAttribute('aria-expanded')) === 'true');
  await page.waitForTimeout(400);
  check('fragment requested with context and user', JSON.stringify(await page.evaluate(() => window.__calls)) === JSON.stringify([['quiz_gaps', 'attempts', 42, {userid: '1'}]]));
  check('break-out table sits directly under Ava', await page.evaluate(() => { const r = document.querySelector('table.table-striped > tbody > tr'); return r.nextElementSibling.classList.contains('gaps-spacer') && r.nextElementSibling.nextElementSibling.classList.contains('gaps-breakout'); }));
  check('Ben row pushed down below the break-out', await page.evaluate(() => { const rows = [...document.querySelectorAll('table.table-striped > tbody > tr')]; return rows[3].textContent.startsWith('Ben'); }));
  check('break-out spans all 5 columns', (await page.locator('.gaps-breakout > td').getAttribute('colspan')) === '5');
  check('4 attempts listed', (await page.locator('.gaps-breakout tbody tr').count()) === 4);
  check('spacer row is hidden', !(await page.locator('.gaps-spacer').isVisible()));
  check('shading of Cara unchanged (parity kept)', await page.evaluate(() => { const rows = [...document.querySelectorAll('table.table-striped > tbody > tr')]; const cara = rows.find((r) => r.textContent.startsWith('Cara')); return [...cara.parentNode.children].indexOf(cara) % 2 === 0; }));
  await page.screenshot({path: S + '/browser/attempts-open.png'});

  await btn(3).click();
  await page.waitForTimeout(400);
  check('two break-outs can be open', (await page.locator('.gaps-breakout').count()) === 2);
  await btn(1).click();
  check('second click closes Ava only', (await page.locator('.gaps-breakout').count()) === 1 && (await btn(1).getAttribute('aria-expanded')) === 'false');
  check('page back to 5 + 2 rows', (await bodyRows().count()) === 5 + 2 && true, await bodyRows().count());

  await btn(5).click();
  await page.waitForTimeout(400);
  check('failed load shows message', (await page.locator('.gaps-breakout-body').last().textContent()).includes('could not be loaded'));
  check('error reported to Moodle notification', (await page.evaluate(() => window.__exc)) === 'Error: boom');
  check('no JS errors', errors.length === 0, errors);
  await b.close();
  console.log(failures ? 'ATTEMPTS BROWSER FAIL' : 'ATTEMPTS BROWSER OK');
})();
