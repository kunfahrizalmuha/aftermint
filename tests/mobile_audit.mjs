// Every page of the sitemap at phone width, checked for what makes a site hard to use on a phone:
//   - sideways scrolling (and the element that causes it),
//   - controls too small to tap (under 44 px tall on a phone: buttons, form fields, menus, chips; links inside a
//     sentence are left out, as WCAG allows),
//   - text too small to read (under 13 px),
//   - more or fewer than one H1.
// Also saves screenshots of chosen pages for a person to look at.
//   node tests/mobile_audit.mjs [width] [out dir for screenshots] [path ...]
// BASE (default the live site), CDP (default http://127.0.0.1:9222), POOL (parallel tabs, default 3), SHOTS (comma
// separated paths to screenshot; default none).
import fs from 'node:fs';
const BASE = process.env.BASE || 'https://aftermint-production.up.railway.app';
const CDP = process.env.CDP || 'http://127.0.0.1:9222';
const [, , wArg, shotDir, ...only] = process.argv;
const width = parseInt(wArg || '375', 10);
const mobile = width < 800;
const POOL = parseInt(process.env.POOL || '3', 10);
const SHOTS = (process.env.SHOTS || '').split(',').filter(Boolean);
const sleep = ms => new Promise(r => setTimeout(r, ms));

let paths = only;
if (!paths.length) {
  const sm = await (await fetch(BASE + '/sitemap.xml')).text();
  paths = [...new Set([...sm.matchAll(/<loc>([^<]+)<\/loc>/g)].map(m => m[1].replace(/^https?:\/\/[^/]+/, '') || '/'))];
}

const CHECK = `(() => {
  const W = window.innerWidth, out = { tiny: [], small: [], wide: [] };
  const vis = n => { const r = n.getBoundingClientRect(); const cs = getComputedStyle(n); return r.width > 0 && r.height > 0 && cs.visibility !== 'hidden' && cs.display !== 'none' && cs.opacity !== '0'; };
  const name = n => (n.tagName.toLowerCase() + (n.id ? '#' + n.id : '') + (typeof n.className === 'string' && n.className.trim() ? '.' + n.className.trim().split(/\\s+/).slice(0, 2).join('.') : '') + ' "' + (n.innerText || n.value || n.getAttribute('aria-label') || '').trim().replace(/\\s+/g, ' ').slice(0, 30) + '"');
  const inScroller = n => { for (let p = n.parentElement; p && p !== document.body; p = p.parentElement) { const o = getComputedStyle(p).overflowX; if (o === 'auto' || o === 'scroll' || o === 'hidden' || o === 'clip') return true; } return false; };
  const inSentence = n => { const p = n.parentElement; return n.tagName === 'A' && p && /^(P|LI|TD|SPAN|SMALL|DD|FIGCAPTION|LABEL|B|EM|STRONG)$/.test(p.tagName) && (p.innerText || '').trim().length > (n.innerText || '').trim().length + 8; };
  out.overflow = document.documentElement.scrollWidth > W + 1;
  if (out.overflow) {
    for (const n of document.querySelectorAll('body *')) {
      const r = n.getBoundingClientRect();
      if (r.right > W + 1 && r.width > 0 && !inScroller(n) && vis(n)) { out.wide.push(name(n) + ' right=' + Math.round(r.right)); if (out.wide.length >= 4) break; }
    }
  }
  for (const n of document.querySelectorAll('a[href], button, input:not([type=hidden]), select, textarea, summary, [role=button], [tabindex="0"]')) {
    if (!vis(n) || inSentence(n) || n.closest('[aria-hidden="true"], .sr-only')) continue;
    const r = n.getBoundingClientRect();
    if (${mobile} && (r.height < 44 || r.width < 44) && !(n.tagName === 'A' && r.height >= 44)) out.tiny.push(name(n) + ' ' + Math.round(r.width) + 'x' + Math.round(r.height));
  }
  const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
  const seen = new Set();
  while (walker.nextNode()) {
    const t = walker.currentNode; const el = t.parentElement;
    if (!el || seen.has(el) || !t.textContent.trim() || !vis(el) || el.closest('.sr-only, svg, [aria-hidden="true"]')) continue;
    seen.add(el);
    const fs = parseFloat(getComputedStyle(el).fontSize);
    if (fs < 13) out.small.push(name(el) + ' ' + fs + 'px');
  }
  out.h1 = document.querySelectorAll('h1').length;
  out.title = document.title.slice(0, 70);
  return out;
})()`;

async function openTab() {
  const t = await (await fetch(CDP + '/json/new?about:blank', { method: 'PUT' })).json();
  const ws = new WebSocket(t.webSocketDebuggerUrl);
  await new Promise(r => ws.addEventListener('open', r, { once: true }));
  let id = 0; const waits = new Map(); let onLoad = null;
  ws.addEventListener('message', ev => { const m = JSON.parse(ev.data); if (m.id && waits.has(m.id)) { waits.get(m.id)(m); waits.delete(m.id); } else if (m.method === 'Page.loadEventFired' && onLoad) onLoad(); });
  const send = (method, params = {}) => new Promise(r => { const i = ++id; waits.set(i, r); ws.send(JSON.stringify({ id: i, method, params })); });
  await send('Page.enable'); await send('Runtime.enable');
  await send('Emulation.setDeviceMetricsOverride', { width, height: mobile ? 812 : 900, deviceScaleFactor: 1, mobile });
  if (mobile) await send('Emulation.setTouchEmulationEnabled', { enabled: true });
  return { send, id: t.id, waitLoad: () => new Promise(r => { onLoad = r; setTimeout(r, 30000); }) };
}

async function visit(tab, path) {
  const loaded = tab.waitLoad();
  await tab.send('Page.navigate', { url: BASE + path });
  await loaded; await sleep(1800);
  const r = await tab.send('Runtime.evaluate', { expression: CHECK, returnByValue: true });
  const v = (r.result && r.result.result && r.result.result.value) || { error: 'eval failed' };
  if (SHOTS.includes(path) && shotDir) {
    const m = await tab.send('Page.getLayoutMetrics');
    const h = Math.min(Math.ceil((m.result.cssContentSize || m.result.contentSize).height), 6000);
    const s = await tab.send('Page.captureScreenshot', { format: 'png', captureBeyondViewport: true, clip: { x: 0, y: 0, width, height: h, scale: 1 } });
    fs.mkdirSync(shotDir, { recursive: true });
    fs.writeFileSync(shotDir + '/' + width + '_' + (path.replace(/[^a-z0-9]+/gi, '_').replace(/^_|_$/g, '') || 'home') + '.png', Buffer.from(s.result.data, 'base64'));
  }
  return { path, ...v };
}

const tabs = await Promise.all(Array.from({ length: Math.min(POOL, paths.length) }, openTab));
const results = []; let next = 0;
await Promise.all(tabs.map(async tab => { while (next < paths.length) { const p = paths[next++]; try { results.push(await visit(tab, p)); } catch (e) { results.push({ path: p, error: String(e) }); } } }));
for (const t of tabs) await fetch(CDP + '/json/close/' + t.id);
results.sort((a, b) => a.path.localeCompare(b.path));
const bad = results.filter(r => r.overflow || r.error || r.h1 !== 1);
const tinyTotal = results.reduce((n, r) => n + (r.tiny ? r.tiny.length : 0), 0);
const smallTotal = results.reduce((n, r) => n + (r.small ? r.small.length : 0), 0);
fs.writeFileSync((shotDir || '.') + '/audit_' + width + '.json', JSON.stringify(results, null, 1));
console.log(`pages ${results.length} at ${width}px: sideways scroll ${results.filter(r => r.overflow).length}, H1 not exactly one ${results.filter(r => r.h1 !== 1).length}, small tap targets ${tinyTotal}, text under 13px ${smallTotal}`);
for (const r of bad.slice(0, 30)) console.log('- ' + r.path + (r.overflow ? ' OVERFLOW ' + r.wide.join(' | ') : '') + (r.h1 !== 1 ? ' h1=' + r.h1 : '') + (r.error ? ' ' + r.error : ''));
process.exit(0);
