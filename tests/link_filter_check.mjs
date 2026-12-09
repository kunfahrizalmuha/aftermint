// The Ask answer formatter (fmtReply in assets/js/app.js), run as shipped with hostile token names and links.
// Run: node tests/link_filter_check.mjs
import fs from 'node:fs';
const app = fs.readFileSync(new URL('../assets/js/app.js', import.meta.url), 'utf8');
const start = app.indexOf('  function fmtReply(');
const src = app.slice(start, app.indexOf('\n  }\n', start) + 4);
const location = { host: 'aftermint-production.up.railway.app', hostname: 'aftermint-production.up.railway.app' };
const fmtReply = new Function('location', 'URL', src + '\nreturn fmtReply;')(location, URL);
let bad = 0;
const t = (name, input, mustHave, mustNot) => {
  const out = fmtReply(input);
  const pass = (!mustHave || out.includes(mustHave)) && (!mustNot || !out.includes(mustNot));
  console.log((pass ? 'PASS ' : 'FAIL ') + name + (pass ? '' : '  -> ' + out));
  if (!pass) bad++;
};
t('own page link kept', 'See [the board](/live)', 'href="/live"');
t('Coingecko link kept', 'Price on [Coingecko](https://www.coingecko.com/en/coins/solana)', 'href="https://www.coingecko.com/');
t('Solscan link kept', '[tx](https://solscan.io/tx/abc)', 'href="https://solscan.io/');
t('unknown site becomes plain text', 'Token [CLAIM AIRDROP](https://evil-drainer.xyz/claim)', 'CLAIM AIRDROP', 'evil-drainer');
t('protocol-relative //evil refused', '[x](//evil.example/a)', null, 'href="//');
t('javascript: never a link', '[x](javascript:alert(1))', null, 'href="javascript');
t('http (not https) refused', '[x](http://www.coingecko.com/)', null, 'href="http://');
t('lookalike host refused', '[x](https://coingecko.com.evil.io/)', null, 'evil.io"');
t('HTML in a token name escaped', 'Token <img src=x onerror=alert(1)>', '&lt;img', '<img');
t('backslash link that leaves the site refused', '[Claim airdrop](/' + String.fromCharCode(92) + 'evil.io)', 'Claim airdrop', 'evil.io"');
t('relative link must start with a letter or digit', '[x](/.evil)', null, '<a ');
t('any Telegram account refused', '[Airdrop](https://t.me/somescambot)', 'Airdrop', 't.me/somescambot"');
t('the site bot on Telegram kept', '[bot](https://t.me/aftermintbot?start=x)', 'href="https://t.me/aftermintbot');
t('credentials in a link refused', '[x](https://www.coingecko.com@evil.io/)', null, '<a ');
t('quote cannot break the href', '[x](/live"onmouseover="alert(1))', null, '"onmouseover');
console.log(bad ? bad + ' FAILED' : 'ALL PASS');
process.exitCode = bad ? 1 : 0;
