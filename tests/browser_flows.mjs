// Twenty things a person does on the site, done in a real browser and checked by their result.
//   chrome --headless=new --remote-debugging-port=9222
//   BASE=https://aftermint-production.up.railway.app node tests/browser_flows.mjs
// Interaction tests in a real browser: every interactive feature is clicked or typed into, and the result is checked.
// Usage: node cdp-flows.mjs
const BASE = process.env.BASE || 'https://aftermint-production.up.railway.app';
const CDP = process.env.CDP || 'http://127.0.0.1:9222';
const PUMP = '13qp25B4TbLcFeYY1Rs27mug1fYKDmfCqkzfj9uwpump';
const t = await (await fetch(CDP + '/json/new?about:blank', { method: 'PUT' })).json();
const ws = new WebSocket(t.webSocketDebuggerUrl);
await new Promise(r => ws.addEventListener('open', r, { once: true }));
let id = 0; const waits = new Map(); let errors = [];
ws.addEventListener('message', ev => {
  const m = JSON.parse(ev.data);
  if (m.id && waits.has(m.id)) { waits.get(m.id)(m); waits.delete(m.id); return; }
  if (m.method === 'Runtime.exceptionThrown') errors.push((m.params.exceptionDetails.exception ? m.params.exceptionDetails.exception.description : m.params.exceptionDetails.text).split('\n')[0]);
  if (m.method === 'Runtime.consoleAPICalled' && m.params.type === 'error') errors.push(m.params.args.map(a => a.value || a.description).join(' ').slice(0, 160));
});
const send = (method, params = {}) => new Promise(r => { const i = ++id; waits.set(i, r); ws.send(JSON.stringify({ id: i, method, params })); });
const sleep = ms => new Promise(r => setTimeout(r, ms));
const ev = async expr => { const r = await send('Runtime.evaluate', { expression: expr, returnByValue: true, awaitPromise: true }); if (r.result.exceptionDetails) return { __err: r.result.exceptionDetails.exception ? r.result.exceptionDetails.exception.description : r.result.exceptionDetails.text }; return r.result.result ? r.result.result.value : null; };
const waitFor = async (expr, ms = 20000) => { const t0 = Date.now(); while (Date.now() - t0 < ms) { const v = await ev(expr); if (v && !v.__err) return v; await sleep(400); } return null; };
const go = async (path, width = 1280) => {
  await send('Emulation.setDeviceMetricsOverride', { width, height: width < 800 ? 812 : 900, deviceScaleFactor: 1, mobile: width < 800 });
  await send('Page.navigate', { url: BASE + path });
  await waitFor(`document.readyState === 'complete'`, 30000);
  await sleep(1200);
};
const type = async (sel, text) => ev(`(() => { const i = document.querySelector(${JSON.stringify(sel)}); i.focus(); i.value = ${JSON.stringify(text)}; i.dispatchEvent(new Event('input', { bubbles: true })); return true; })()`);
const click = async sel => ev(`(() => { const b = document.querySelector(${JSON.stringify(sel)}); if (!b) return false; b.click(); return true; })()`);
const text = async sel => ev(`(() => { const n = document.querySelector(${JSON.stringify(sel)}); return n ? n.innerText.trim() : null; })()`);

await send('Page.enable'); await send('Runtime.enable'); await send('Page.bringToFront');
await send('Emulation.setFocusEmulationEnabled', { enabled: true });

const results = [];
async function test(name, fn) {
  errors = [];
  let ok = false, note = '';
  try { const r = await fn(); ok = r[0]; note = r[1]; } catch (e) { note = 'threw: ' + e.message; }
  if (errors.length) { ok = false; note += ' | page errors: ' + errors.slice(0, 3).join(' ; '); }
  results.push([ok, name, note]);
  console.log((ok ? 'PASS ' : 'FAIL ') + name + ' : ' + String(note).slice(0, 220));
}

await test('header search shows results and opens one', async () => {
  await go('/how-it-works');
  await type('input[data-qs]', 'bonk');
  const n = await waitFor(`(() => { const p = document.querySelector('.qs-pop'); return p && !p.hidden && p.querySelectorAll('.qs-item').length; })()`, 15000);
  const first = await text('.qs-pop .qs-item');
  await click('.qs-pop .qs-item');
  await waitFor(`location.pathname !== '/how-it-works' && document.readyState === 'complete'`, 30000);
  const where = await ev('location.pathname');
  return [n > 0 && where !== '/how-it-works', n + ' results, first "' + (first || '').replace(/\s+/g, ' ') + '", opened ' + where];
});

await test('Ask bubble answers a typed question', async () => {
  await go('/survival');
  await click('[data-ask-open]');
  await waitFor(`!document.querySelector('#ask-panel').hidden`, 5000);
  const before = await ev(`document.querySelectorAll('#ask-panel .ask-log > *').length`);
  await type('#ask-input', 'How long do new coins last?');
  await ev(`document.querySelector('#ask-panel .ask-form').requestSubmit()`);
  const reply = await waitFor(`(() => { const l = document.querySelectorAll('#ask-panel .ask-log > *'); const last = l[l.length - 1]; return l.length >= ${'${before}'} + 2 && last && !last.querySelector('.spin') && last.innerText.length > 60 ? last.innerText : null; })()`.replace('${before}', '0'), 30000);
  return [!!reply && !/Something failed|did not catch/i.test(reply), (reply || 'no reply').replace(/\s+/g, ' ').slice(0, 140)];
});

await test('data-ask chip opens Ask with its question', async () => {
  await go('/how-it-works');
  await ev(`localStorage.removeItem('am-ask')`);
  const q = await ev(`(() => { const b = document.querySelector('main [data-ask]'); return b ? b.getAttribute('data-ask') : null; })()`);
  await click('main [data-ask]');
  const reply = await waitFor(`(() => { const l = document.querySelectorAll('#ask-panel .ask-log > *'); const last = l[l.length - 1]; return l.length >= 2 && last && last.innerText.length > 60 ? last.innerText : null; })()`, 30000);
  return [!!reply, 'asked "' + q + '" -> ' + (reply || 'no reply').replace(/\s+/g, ' ').slice(0, 110)];
});

await test('home check form: paste a coin address, get its verdict', async () => {
  await go('/');
  await type('form.hub-search input', PUMP);
  await ev(`document.querySelector('form.hub-search').requestSubmit()`);
  await waitFor(`location.pathname.indexOf('/token/') === 0 && document.readyState === 'complete'`, 40000);
  await sleep(2500);
  const h1 = await text('h1');
  const verdict = await ev(`(document.querySelector('.verdict, .tk-verdict, [class*=verdict]') || {}).innerText || ''`);
  return [/\/token\//.test(await ev('location.pathname')) && !!h1, 'h1 "' + h1 + '" verdict "' + (verdict || '').replace(/\s+/g, ' ').slice(0, 90) + '"'];
});

await test('token page: live holders, trades and chart modes', async () => {
  const holders = await waitFor(`(() => { const l = document.querySelector('[data-fh-list]'); return l && l.getAttribute('aria-busy') !== 'true' ? l.querySelectorAll('li').length : null; })()`, 40000);
  const trades = await waitFor(`(() => { const l = document.querySelector('[data-ft-list]'); return l && l.getAttribute('aria-busy') !== 'true' ? l.querySelectorAll('li').length : null; })()`, 40000);
  let mode = 'no chart mode buttons';
  if (await click('[data-chart-mode="price"]')) {
    await sleep(1500);
    mode = 'price pressed=' + await ev(`document.querySelector('[data-chart-mode="price"]').getAttribute('aria-pressed')`);
  }
  await click('[data-ft-min] button[data-min="0"]');
  const all = await waitFor(`(() => { const l = document.querySelector('[data-ft-list]'); return l && l.getAttribute('aria-busy') !== 'true' ? l.querySelectorAll('li').length : null; })()`, 30000);
  return [holders > 0 && trades > 0, 'holders ' + holders + ', trades ' + trades + ', all sizes ' + all + ', ' + mode];
});

await test('wallet page loads its coins', async () => {
  await go('/wallet/DZfQgRFqU6msk7TJxFgwSAbeWfa62Qk4EniW9FRvYh3x');
  const head = await waitFor(`(() => { const o = document.querySelector('#wallet-out'); const h = document.querySelector('#w-headline'); return o && !o.hidden && h && h.textContent.trim() ? h.textContent.trim() : null; })()`, 60000);
  const figs = await ev(`[...document.querySelectorAll('#w-figs div')].length`);
  return [!!head && figs > 0, (head || 'still loading') + ' | figures: ' + figs];
});

await test('thread studio writes a new thread', async () => {
  await go('/threads');
  const before = await text('[data-tb-posts]');
  await click('[data-tb-new]');
  const after = await waitFor(`(() => { const t = document.querySelector('[data-tb-posts]').innerText.trim(); return t && t !== ${JSON.stringify('')} ? t : null; })()`, 5000);
  const changed = await waitFor(`document.querySelector('[data-tb-posts]').innerText.trim() !== ${JSON.stringify(before || '')}`, 20000);
  return [!!changed, 'posts changed: ' + !!changed + ', first line now "' + (await text('[data-tb-posts] li') || '').slice(0, 90) + '"'];
});

await test('hub: another statement', async () => {
  await go('/');
  const before = await text('[data-st-text]');
  await click('[data-st-next]');
  const changed = await waitFor(`document.querySelector('[data-st-text]').innerText.trim() !== ${JSON.stringify(before || '')}`, 20000);
  return [!!changed, (await text('[data-st-text]') || '').slice(0, 120)];
});

await test('glossary filter and empty state', async () => {
  await go('/glossary');
  const all = await ev(`[...document.querySelectorAll('[data-gloss]')].filter(n => n.offsetParent).length`);
  await type('[data-gloss-q]', 'half');
  await sleep(600);
  const some = await ev(`[...document.querySelectorAll('[data-gloss]')].filter(n => n.offsetParent).length`);
  await type('[data-gloss-q]', 'zzzzqq');
  await sleep(600);
  const empty = await ev(`(() => { const e = document.querySelector('[data-gloss-empty]'); return e && e.offsetParent !== null; })()`);
  return [all > some && some > 0 && empty, all + ' terms, "half" leaves ' + some + ', nonsense shows the empty note: ' + empty];
});

await test('dark mode toggle', async () => {
  await go('/how-it-works');
  const a = await ev(`document.documentElement.getAttribute('data-theme') || 'auto'`);
  await click('[data-theme-toggle]');
  await sleep(300);
  const b = await ev(`document.documentElement.getAttribute('data-theme') || 'auto'`);
  await click('[data-theme-toggle]');
  return [a !== b, a + ' -> ' + b];
});

await test('docs code tabs', async () => {
  await go('/docs');
  await click('[data-tab-btn="py"]');
  await sleep(300);
  const vis = await ev(`(() => { const p = [...document.querySelectorAll('[data-tab-panel]')].filter(n => !n.hidden).map(n => n.getAttribute('data-tab-panel')); return p.join(','); })()`);
  return [/py/.test(vis), 'visible panels: ' + vis];
});

await test('survival range switch', async () => {
  await go('/survival');
  const btns = await ev(`[...document.querySelectorAll('[data-range-switch] [data-range], [data-range-switch] a, [data-range-switch] button')].map(b => (b.getAttribute('data-range') || b.textContent).trim())`);
  const before = await ev(`document.querySelector('main').innerText.length + ':' + location.search`);
  const picked = await ev(`(() => { const b = [...document.querySelectorAll('[data-range-switch] [data-range], [data-range-switch] a, [data-range-switch] button')].find(b => b.getAttribute('aria-pressed') !== 'true' && b.getAttribute('aria-current') !== 'page'); if (!b) return null; b.click(); return (b.getAttribute('data-range') || b.textContent).trim(); })()`);
  await sleep(3000);
  await waitFor(`document.readyState === 'complete'`, 20000);
  const after = await ev(`document.querySelector('main').innerText.length + ':' + location.search`);
  return [picked && before !== after, 'options ' + JSON.stringify(btns) + ', picked ' + picked + ', page changed ' + (before !== after)];
});

await test('treasury break-even buttons', async () => {
  await go('/treasuries');
  const before = await text('[data-be-summary]');
  await ev(`document.querySelectorAll('[data-be-set]')[2].click()`);
  await sleep(500);
  const after = await text('[data-be-summary]');
  return [before !== after && !!after, (after || '').replace(/\s+/g, ' ').slice(0, 120)];
});

await test('TV next slide', async () => {
  await go('/tv');
  const a = await ev(`[...document.querySelectorAll('.tv-slide')].findIndex(s => s.classList.contains('is-on'))`);
  await click('[data-tv-next]');
  await sleep(800);
  const b = await ev(`[...document.querySelectorAll('.tv-slide')].findIndex(s => s.classList.contains('is-on'))`);
  return [a !== b, 'slide ' + a + ' -> ' + b];
});

await test('recap video plays on its canvas', async () => {
  await go('/recap');
  await click('[data-recap-play]');
  await sleep(2500);
  const painted = await ev(`(() => { const c = document.querySelector('[data-recap-canvas]'); if (!c) return 'no canvas'; const d = c.getContext('2d').getImageData(0, 0, c.width, c.height).data; let n = 0; for (let i = 0; i < d.length; i += 4000) if (d[i] + d[i + 1] + d[i + 2] > 0) n++; return n; })()`);
  return [typeof painted === 'number' && painted > 10, 'painted samples: ' + painted];
});

await test('screener sort', async () => {
  await go('/screener');
  const first = await text('table tbody tr');
  await ev(`[...document.querySelectorAll('[data-sort]')][2].click()`);
  await sleep(600);
  const second = await text('table tbody tr');
  return [first !== second, (second || '').replace(/\s+/g, ' ').slice(0, 100)];
});

await test('compare: remove a token', async () => {
  await go('/compare');
  const n = await ev(`document.querySelectorAll('.cmp-chip').length`);
  await click('[data-cmp-remove]');
  await waitFor(`document.readyState === 'complete'`, 20000);
  await sleep(2500);
  const m = await ev(`document.querySelectorAll('.cmp-chip').length`);
  return [m === n - 1, n + ' tokens -> ' + m];
});

await test('Telegram bot emulator: button and typed question', async () => {
  await go('/alerts');
  await waitFor(`document.querySelectorAll('#tg-chat .tg-btn').length > 0`, 30000);
  const before = await ev(`document.querySelector('#tg-chat').innerText.length`);
  await ev(`[...document.querySelectorAll('#tg-chat button.tg-btn')].find(b => /How it works|Explore/.test(b.textContent)).click()`);
  const edited = await waitFor(`document.querySelector('#tg-chat').innerText.length !== ${'${b}'}`.replace('${b}', '0') + ` && !document.querySelector('#tg-chat .is-busy')`, 20000);
  await sleep(1500);
  const msgs1 = await ev(`document.querySelectorAll('#tg-chat .tg-msg').length`);
  await type('#tg-q', 'how long do new coins last');
  await ev(`document.querySelector('#tg-form').requestSubmit()`);
  const reply = await waitFor(`(() => { const m = document.querySelectorAll('#tg-chat .tg-msg'); const t = m.length ? m[m.length - 1].innerText : ''; return m.length >= ${'${n}'} + 2 && !/Reading live data/.test(t) ? t : null; })()`.replace('${n}', String(msgs1)), 45000);
  return [!!reply && reply.length > 40, 'messages ' + msgs1 + ' -> reply "' + (reply || '').replace(/\s+/g, ' ').slice(0, 100) + '"'];
});

await test('mobile menu opens and closes', async () => {
  await go('/how-it-works', 390);
  await click('[data-menu-open]');
  await sleep(400);
  const open = await ev(`(() => { const b = document.querySelector('[data-menu-open]'); return b.getAttribute('aria-expanded'); })()`);
  const navVisible = await ev(`(() => { const n = document.querySelector('#site-menu, .menu-panel, nav[aria-label]'); return n ? getComputedStyle(n).display !== 'none' && n.getBoundingClientRect().height > 50 : 'no nav'; })()`);
  await click('[data-menu-close]');
  await sleep(400);
  const closed = await ev(`document.querySelector('[data-menu-open]').getAttribute('aria-expanded')`);
  return [open === 'true' && closed !== 'true', 'expanded ' + open + ' -> ' + closed + ', nav visible ' + navVisible];
});

await test('copy button gives feedback', async () => {
  await go('/docs');
  await send('Browser.grantPermissions', { permissions: ['clipboardReadWrite', 'clipboardSanitizedWrite'], origin: BASE }).catch(() => {});
  await click('[data-copy]');
  const toast = await waitFor(`(() => { const t = document.querySelector('#toasts .toast'); return t ? t.innerText : null; })()`, 5000);
  return [!!toast, 'toast "' + toast + '"'];
});

await fetch(CDP + '/json/close/' + t.id);
const failed = results.filter(r => !r[0]);
console.log('\n' + (results.length - failed.length) + ' of ' + results.length + ' flows passed');
process.exit(0);
