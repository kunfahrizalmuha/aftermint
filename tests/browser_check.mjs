// Every page of the site in a real browser (Chrome DevTools Protocol): JS exceptions, console errors, failed
// requests, loaders that never finish, error text, NaN or undefined shown to people, broken images, overflow.
//   chrome --headless=new --remote-debugging-port=9222      (then, in another terminal)
//   BASE=https://aftermint-production.up.railway.app node tests/browser_check.mjs out.json 1280
//   BASE=... node tests/browser_check.mjs out.json 390          (phone width)
// Node 22+ (global fetch and WebSocket). CDP=http://127.0.0.1:9222 by default.
// Functional sweep in a real browser: JS exceptions, console errors, failed requests, loaders that never finish,
// error text on the page, NaN / undefined / [object Object] shown to people, broken images.
// Usage: node cdp-func.mjs <out.json> <width> [extra paths...]
import { writeFileSync } from 'node:fs';

const BASE = process.env.BASE || 'https://aftermint-production.up.railway.app';
const CDP = process.env.CDP || 'http://127.0.0.1:9222';
const [, , outFile, wArg, ...extra] = process.argv;
const width = parseInt(wArg || '1280', 10);
const mobile = width < 800;
const sm = await (await fetch(BASE + '/sitemap.xml')).text();
let paths = [...sm.matchAll(/<loc>([^<]+)<\/loc>/g)].map(m => m[1].replace(/^https?:\/\/[^/]+/, '') || '/');
paths = [...new Set(paths.concat(extra))];
if (process.env.ONLY) paths = extra;
const sleep = ms => new Promise(r => setTimeout(r, ms));

const CHECK = `(() => {
  const vis = n => { const r = n.getBoundingClientRect(); const cs = getComputedStyle(n); return r.width > 0 && r.height > 0 && cs.visibility !== 'hidden' && cs.display !== 'none'; };
  const d = n => n.tagName.toLowerCase() + (n.id ? '#' + n.id : '') + (typeof n.className === 'string' && n.className.trim() ? '.' + n.className.trim().split(/\\s+/).slice(0, 2).join('.') : '');
  const stuck = [...document.querySelectorAll('[aria-busy="true"], .is-loading, .skeleton')].filter(vis).map(d).slice(0, 5);
  const main = document.querySelector('main') || document.body;
  const text = main.innerText || '';
  const errs = (text.match(/[^\\n]*(Something failed|Something went wrong|Could not [a-z]|Couldn.t [a-z]|did not answer|failed to load|Error:)[^\\n]*/gi) || []).slice(0, 4).map(s => s.slice(0, 160));
  // "Infinity" only where it reads as a broken number (-Infinity, $Infinity, Infinity%, alone in a cell), not in a
  // token name such as "Infinity Gaming".
  const bad = (text.match(/[^\\n]{0,40}(\\bNaN\\b|\\bundefined\\b|\\[object Object\\]|\\bnull\\b|[-+$]Infinity\\b|\\bInfinity\\s?[%x]|^\\s*-?Infinity\\s*$)[^\\n]{0,40}/gm) || []).slice(0, 4);
  const imgs = [...document.images].filter(i => i.complete && i.naturalWidth === 0 && vis(i)).map(i => i.currentSrc || i.src).slice(0, 4);
  const empties = [...document.querySelectorAll('.empty-state, .empty-note')].filter(vis).map(n => n.innerText.trim().replace(/\\s+/g, ' ').slice(0, 90)).slice(0, 3);
  const overflow = document.documentElement.scrollWidth > window.innerWidth + 1;
  return { stuck, errs, bad, imgs, empties, overflow, h1: ((document.querySelector('h1') || {}).innerText || '').slice(0, 80), len: text.length };
})()`;

async function openTab() {
  const t = await (await fetch(CDP + '/json/new?about:blank', { method: 'PUT' })).json();
  const ws = new WebSocket(t.webSocketDebuggerUrl);
  await new Promise(r => ws.addEventListener('open', r, { once: true }));
  let id = 0;
  const waits = new Map();
  const state = { cur: null };
  ws.addEventListener('message', ev => {
    const m = JSON.parse(ev.data);
    if (m.id && waits.has(m.id)) { waits.get(m.id)(m); waits.delete(m.id); return; }
    if (state.cur) state.cur(m);
  });
  const send = (method, params = {}) => new Promise(r => { const i = ++id; waits.set(i, r); ws.send(JSON.stringify({ id: i, method, params })); });
  for (const d of ['Page', 'Runtime', 'Network', 'Log']) await send(d + '.enable');
  await send('Page.bringToFront');
  await send('Emulation.setFocusEmulationEnabled', { enabled: true });
  await send('Emulation.setDeviceMetricsOverride', { width, height: mobile ? 812 : 900, deviceScaleFactor: 1, mobile });
  return { send, state, id: t.id };
}

async function visit(tab, path) {
  const issues = { path, exceptions: [], console: [], http: [], failed: [] };
  const inflight = new Map();
  let lastActivity = Date.now();
  let loaded = false;
  const h = m => {
    const p = m.params || {};
    switch (m.method) {
      case 'Runtime.exceptionThrown':
        issues.exceptions.push(((p.exceptionDetails.exception && p.exceptionDetails.exception.description) || p.exceptionDetails.text || '').split('\n')[0].slice(0, 200));
        break;
      case 'Runtime.consoleAPICalled':
        if (p.type === 'error' || p.type === 'assert') issues.console.push(p.args.map(a => a.value || a.description || '').join(' ').slice(0, 200));
        break;
      case 'Log.entryAdded':
        if (p.entry.level === 'error' && !/Failed to load resource/.test(p.entry.text)) issues.console.push(('log: ' + p.entry.text).slice(0, 200));
        break;
      case 'Network.requestWillBeSent':
        inflight.set(p.requestId, p.request.url); lastActivity = Date.now();
        break;
      case 'Network.responseReceived':
        if (p.response.status >= 400) issues.http.push(p.response.status + ' ' + p.response.url.replace(BASE, '').slice(0, 160));
        break;
      case 'Network.loadingFinished':
        inflight.delete(p.requestId); lastActivity = Date.now();
        break;
      case 'Network.loadingFailed':
        if (!p.canceled && p.errorText !== 'net::ERR_ABORTED') issues.failed.push(p.errorText + ' ' + (inflight.get(p.requestId) || '').replace(BASE, '').slice(0, 160));
        inflight.delete(p.requestId); lastActivity = Date.now();
        break;
      case 'Page.loadEventFired':
        loaded = true;
        break;
    }
  };
  await tab.send('Page.navigate', { url: 'about:blank' });
  tab.state.cur = h;
  const t0 = Date.now();
  await tab.send('Page.navigate', { url: BASE + path });
  while (Date.now() - t0 < 45000) {
    await sleep(250);
    if (loaded && inflight.size === 0 && Date.now() - lastActivity > 2000) break;
  }
  // Scroll to the bottom like a reader, so lazy images and iframes load, then wait for the network to settle again.
  await tab.send('Runtime.evaluate', { expression: 'new Promise(async r => { for (let y = 0; y < document.body.scrollHeight; y += 600) { scrollTo(0, y); await new Promise(s => setTimeout(s, 120)); } scrollTo(0, 0); r(1); })', awaitPromise: true });
  const t1 = Date.now();
  lastActivity = Date.now();
  while (Date.now() - t1 < 20000) {
    await sleep(250);
    if (inflight.size === 0 && Date.now() - lastActivity > 1500) break;
  }
  issues.ms = Date.now() - t0;
  issues.timedOut = !(loaded && inflight.size === 0);
  if (issues.timedOut) issues.pending = [...inflight.values()].map(u => u.replace(BASE, '').slice(0, 120)).slice(0, 4);
  const r = await tab.send('Runtime.evaluate', { expression: CHECK, returnByValue: true });
  Object.assign(issues, (r.result && r.result.result && r.result.result.value) || { evalFailed: true });
  tab.state.cur = null;
  return issues;
}

const tabs = [];
const POOL = parseInt(process.env.POOL || '1', 10);
for (let i = 0; i < POOL; i++) tabs.push(await openTab());
const results = [];
let next = 0;
await Promise.all(tabs.map(async tab => {
  while (next < paths.length) {
    const p = paths[next++];
    const res = await visit(tab, p);
    results.push(res);
  }
}));
for (const t of tabs) await fetch(CDP + '/json/close/' + t.id);

const problems = results.filter(r => r.exceptions.length || r.console.length || r.http.length || r.failed.length || r.stuck.length || r.errs.length || r.bad.length || r.imgs.length || r.timedOut || r.overflow || r.evalFailed);
writeFileSync(outFile, JSON.stringify({ width, total: results.length, results }, null, 1));
console.log(`pages ${results.length} at ${width}px, with something to look at: ${problems.length}`);
for (const r of problems) {
  const parts = [];
  for (const k of ['exceptions', 'console', 'http', 'failed', 'stuck', 'errs', 'bad', 'imgs']) if (r[k] && r[k].length) parts.push(k + ': ' + r[k].join(' | '));
  if (r.timedOut) parts.push('timed out, pending: ' + (r.pending || []).join(' '));
  if (r.overflow) parts.push('horizontal overflow');
  console.log('- ' + r.path + '  ' + parts.join('  ;  '));
}
const slow = results.filter(r => r.ms > 8000).map(r => r.path + ' ' + Math.round(r.ms / 1000) + 's');
if (slow.length) console.log('slow (>8s): ' + slow.join(', '));
