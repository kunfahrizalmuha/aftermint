// The Reclaim page in a real Chrome with a test wallet that behaves like a mainnet wallet.
//
// The test wallet registers through the Wallet Standard (as Phantom, Solflare and Backpack do), connects, and on
// "signAndSendTransaction" does what Phantom does on mainnet: it adds its own instructions before sending (Lighthouse
// safety checks and a priority fee). If the transaction then passes Solana's 1,232 byte limit it refuses with code
// -32603 "Unexpected error", the only thing Phantom says in that case. ROOM is the room this test reserves for those
// additions; Phantom does not publish an exact figure, so this is a safety margin, not a measurement.
//
// Checks: the wallet is offered and connects; the scan shows the accounts; the transaction the page sends to the
// wallet fits with room to spare; a wallet error is explained in plain words; a cancel says nothing was sent.
// Nothing is signed or sent to Solana: the test wallet answers itself.
//   chrome --headless=new --remote-debugging-port=9222 ;  node tests/wallet_flow.mjs
// BASE (default the live site), CDP (default http://127.0.0.1:9222), WALLET (a mainnet wallet with empty accounts).
const BASE = process.env.BASE || 'https://aftermint-production.up.railway.app';
const CDP = process.env.CDP || 'http://127.0.0.1:9222';
const WALLET = process.env.WALLET || 'DZfQgRFqU6msk7TJxFgwSAbeWfa62Qk4EniW9FRvYh3x';
const ROOM = 350;
const sleep = ms => new Promise(r => setTimeout(r, ms));

const MOCK = `(() => {
  const ADDR = ${JSON.stringify(WALLET)}, ROOM = ${ROOM};
  const A = '123456789ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz';
  const dec = s => { let n = 0n; for (const c of s) n = n * 58n + BigInt(A.indexOf(c)); const b = []; while (n > 0n) { b.unshift(Number(n & 255n)); n >>= 8n; } for (const c of s) { if (c !== '1') break; b.unshift(0); } return new Uint8Array(b); };
  const account = { address: ADDR, publicKey: dec(ADDR), chains: ['solana:mainnet'], features: ['solana:signAndSendTransaction'] };
  window.__wallet = { mode: 'error', sizes: [] };
  const wallet = {
    version: '1.0.0', name: 'Test Wallet', icon: 'data:image/svg+xml;base64,PHN2Zy8+', chains: ['solana:mainnet'], accounts: [],
    features: {
      'standard:connect': { version: '1.0.0', connect: async () => { wallet.accounts = [account]; return { accounts: [account] }; } },
      'standard:disconnect': { version: '1.0.0', disconnect: async () => { wallet.accounts = []; } },
      'standard:events': { version: '1.0.0', on: () => () => {} },
      'solana:signAndSendTransaction': { version: '1.0.0', supportedTransactionVersions: ['legacy', 0], signAndSendTransaction: async (...inputs) => {
        const tx = inputs[0].transaction;
        window.__wallet.sizes.push(tx.length);
        if (tx.length + ROOM > 1232) { const e = new Error('Unexpected error'); e.code = -32603; throw e; }
        if (window.__wallet.mode === 'cancel') { const e = new Error('User rejected the request.'); e.code = 4001; throw e; }
        const e = new Error('Unexpected error'); e.code = -32603; throw e;
      } },
    },
  };
  const reg = api => api.register(wallet);
  window.addEventListener('wallet-standard:app-ready', e => reg(e.detail));
  try { window.dispatchEvent(new CustomEvent('wallet-standard:register-wallet', { detail: reg })); } catch (e) {}
})();`;

const t = await (await fetch(CDP + '/json/new?about:blank', { method: 'PUT' })).json();
const ws = new WebSocket(t.webSocketDebuggerUrl);
await new Promise(r => ws.addEventListener('open', r, { once: true }));
let id = 0; const waits = new Map(); const errors = [];
ws.addEventListener('message', ev => {
  const m = JSON.parse(ev.data);
  if (m.id && waits.has(m.id)) { waits.get(m.id)(m); waits.delete(m.id); return; }
  if (m.method === 'Runtime.exceptionThrown') errors.push(m.params.exceptionDetails.exception ? m.params.exceptionDetails.exception.description.split('\n')[0] : m.params.exceptionDetails.text);
});
const send = (method, params = {}) => new Promise(r => { const i = ++id; waits.set(i, r); ws.send(JSON.stringify({ id: i, method, params })); });
const ev = async (expr) => { const r = await send('Runtime.evaluate', { expression: expr, awaitPromise: true, returnByValue: true }); return r.result && r.result.result ? r.result.result.value : undefined; };
const until = async (expr, ms = 45000) => { const t0 = Date.now(); while (Date.now() - t0 < ms) { const v = await ev(expr); if (v) return v; await sleep(300); } return null; };
await send('Page.enable'); await send('Runtime.enable');
await send('Emulation.setDeviceMetricsOverride', { width: 1280, height: 900, deviceScaleFactor: 1, mobile: false });
// Start like a first visit: no wallet remembered from an earlier run.
await send('Storage.clearDataForOrigin', { origin: new URL(BASE).origin, storageTypes: 'local_storage' });
await send('Page.addScriptToEvaluateOnNewDocument', { source: MOCK });
await send('Page.navigate', { url: BASE + '/reclaim' });

let bad = 0;
const ok = (name, cond, detail) => { console.log((cond ? 'PASS ' : 'FAIL ') + name + (detail ? '  ' + detail : '')); if (!cond) bad++; };

ok('test wallet offered on the page', !!(await until(`[...document.querySelectorAll('.wallet-choice')].some(b => b.textContent.includes('Test Wallet'))`)));
await ev(`[...document.querySelectorAll('.wallet-choice')].find(b => b.textContent.includes('Test Wallet')).click()`);
const go = await until(`(() => { const b = document.querySelector('.rc-go'); return b && !b.disabled ? b.textContent.trim() : null; })()`, 60000);
ok('scan finds the empty accounts and offers Reclaim', !!go, go || '');

// 1. A wallet error is explained in plain words.
await ev(`document.querySelector('.rc-go').click()`);
const msg1 = await until(`(() => { const l = document.querySelector('.rc-log'); return l && /wallet|Declined|fee/i.test(l.textContent) && !/Approve it in your wallet/.test(l.textContent) ? l.textContent : null; })()`, 60000);
const sizes = await ev(`window.__wallet.sizes`);
ok('the transaction sent to the wallet leaves room for its own checks', sizes && sizes.length === 1 && sizes[0] + ROOM <= 1232, sizes ? sizes[0] + ' bytes' : 'none');
ok('"Unexpected error" from the wallet is explained in plain words', !!msg1 && /could not finish this transaction/.test(msg1) && /Press the button again/.test(msg1), msg1 || '');
ok('the button can be pressed again', await ev(`!document.querySelector('.rc-go').disabled`));

// 2. A cancel in the wallet says nothing was sent.
await ev(`window.__wallet.mode = 'cancel'; document.querySelector('.rc-log').textContent = ''; document.querySelector('.rc-go').click()`);
const msg2 = await until(`(() => { const l = document.querySelector('.rc-log'); return l && /Declined/.test(l.textContent) ? l.textContent : null; })()`, 60000);
ok('a cancel in the wallet says nothing was sent', !!msg2, msg2 || '');

ok('no JavaScript errors on the page', errors.length === 0, errors.slice(0, 3).join(' | '));
await fetch(CDP + '/json/close/' + t.id);
console.log(bad ? bad + ' FAILED' : 'ALL PASS');
process.exit(bad ? 1 : 0);
