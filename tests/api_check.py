# Every API endpoint with real inputs (answers parsed, not just status codes), the Ask engine, the Blink, all MCP
# tools with arguments built from their own schema, and every internal link of every page.
#   BASE=https://aftermint-production.up.railway.app python tests/api_check.py
"""Functional check of every API endpoint, the Ask engine, the Blink, the MCP server and every internal link.
Not just status codes: each answer is parsed and checked for errors, emptiness and broken values."""
import base64, json, re, sys, time, urllib.request, urllib.error
from concurrent.futures import ThreadPoolExecutor

import os
BASE = os.environ.get('BASE', 'https://aftermint-production.up.railway.app')
PUMP = '13qp25B4TbLcFeYY1Rs27mug1fYKDmfCqkzfj9uwpump'      # graduated census token
DEAD = '3962srKKGnrrUKVuS9oaeTLUBrcPYB4kmoAS7SDipump'      # census token that stopped trading
BONK = 'DezXAZ8z7PnrnRJjz3wXBoRgixCa6xjnB7YaB1pPB263'      # big token outside the census
WALLET = 'DZfQgRFqU6msk7TJxFgwSAbeWfa62Qk4EniW9FRvYh3x'
DATE = '2026-12-02'  # measured: launches are checked again three days later
problems = []


def req(path, method='GET', body=None, headers=None, timeout=120):
    data = json.dumps(body).encode() if body is not None else None
    h = {'content-type': 'application/json'} if data else {}
    h.update(headers or {})
    r = urllib.request.Request(BASE + path if path.startswith('/') else path, data=data, method=method, headers=h)
    t = time.time()
    try:
        with urllib.request.urlopen(r, timeout=timeout) as resp:
            return resp.status, dict(resp.headers), resp.read(), time.time() - t
    except urllib.error.HTTPError as e:
        return e.code, dict(e.headers), e.read(), time.time() - t
    except Exception as e:
        return 0, {}, str(e).encode(), time.time() - t


BAD_STR = re.compile(r'^(NaN|undefined|null|\[object Object\]|-?INF|Infinity)$|\bNaN\b|\bundefined\b')


def scan(o, path='$', out=None):
    out = [] if out is None else out
    if isinstance(o, dict):
        for k, v in o.items():
            scan(v, path + '.' + str(k), out)
    elif isinstance(o, list):
        for i, v in enumerate(o[:200]):
            scan(v, path + '[%d]' % i, out)
    elif isinstance(o, str) and BAD_STR.search(o):
        out.append(path + '=' + o[:60])
    return out


def size(o):
    if isinstance(o, dict):
        return sum(size(v) for v in o.values()) + len(o)
    if isinstance(o, list):
        return sum(size(v) for v in o) + len(o)
    return 1


def check_json(label, path, expect=200, method='GET', body=None, need=None, allow_error=False):
    st, hd, raw, secs = req(path, method, body)
    note = '%s %s -> %s %.1fs' % (method, path, st, secs)
    if st != expect:
        problems.append('%s: %s %s' % (label, note, raw[:160].decode('utf-8', 'replace')))
        return None
    try:
        d = json.loads(raw)
    except Exception:
        problems.append('%s: %s not JSON: %s' % (label, note, raw[:120]))
        return None
    if isinstance(d, dict) and 'error' in d and not allow_error:
        problems.append('%s: %s error: %s' % (label, note, str(d)[:160]))
    if size(d) < 3 and not allow_error:
        problems.append('%s: %s almost empty: %s' % (label, note, str(d)[:120]))
    bad = scan(d)
    if bad:
        problems.append('%s: %s broken values: %s' % (label, note, '; '.join(bad[:4])))
    for k in (need or []):
        if not (isinstance(d, dict) and d.get(k) not in (None, '', [], {})):
            problems.append('%s: %s missing or empty "%s"' % (label, note, k))
    if secs > 20:
        problems.append('%s: %s slow' % (label, note))
    return d


def section(t):
    print('\n== ' + t, flush=True)


# 1. Every documented endpoint, with real inputs.
section('API endpoints')
nft_id = (check_json('nfts', '/api/nfts') or {}).get('largest', [{}])[0].get('coingecko_id', '')
calls = [
    ('/api/summary?range=day', ['figures'] if False else None), ('/api/summary?range=week', None),
    ('/api/launchpads', None), ('/api/launchpad/pump-fun', None), ('/api/launchpad/pump-fun?range=week', None),
    ('/api/odds?launchpad=pump-fun&age=3600&horizon=86400', None), ('/api/range/' + DATE, None),
    ('/api/range/' + DATE + '?view=launchpads&lp=pump-fun', None), ('/api/daily', None), ('/api/daily/' + DATE, None),
    ('/api/trenches', None), ('/api/live', None), ('/api/token/' + PUMP, None), ('/api/token/' + DEAD, None),
    ('/api/token/' + BONK, None), ('/api/wallet/' + WALLET, None), ('/api/cohort?date=' + DATE, None),
    ('/api/cohort?date=' + DATE + '&launchpad=pump-fun&status=dead&page=2', None), ('/api/board', None),
    ('/api/market', None), ('/api/sectors', None), ('/api/sectors?sector=defi', None), ('/api/treasuries', None),
    ('/api/recap', None), ('/api/stablecoins', None), ('/api/staking', None), ('/api/perps', None),
    ('/api/sol-markets', None), ('/api/dominance', None), ('/api/trending', None), ('/api/listings', None),
    ('/api/holders', None), ('/api/coin/solana', None), ('/api/coin/bonk', None), ('/api/nft/' + nft_id, None),
    ('/api/weekly', None), ('/api/screener', None), ('/api/risk', None), ('/api/drawdowns', None),
    ('/api/holder-growth', None), ('/api/top-holders/' + PUMP, None), ('/api/trades/' + PUMP + '?min=10', None),
    ('/api/candles/' + PUMP, None), ('/api/rwa', None), ('/api/chains', None), ('/api/narratives', None),
    ('/api/mood', None), ('/api/today', None), ('/api/correlations', None), ('/api/treasury-league', None),
    ('/api/sector/defi', None), ('/api/report/bonk', None), ('/api/thread?topic=mix', None),
    ('/api/thread?topic=survival&v=3', None), ('/api/statements?topic=mix', None), ('/api/statement?topic=mix', None),
    ('/api/why', None), ('/api/changes', None), ('/api/creator/' + PUMP, None), ('/api/survivor-holders', None),
    ('/api/search?q=bonk', None), ('/api/search?q=pump', None), ('/api/alerts', None), ('/api/glossary?q=half-life', None),
    ('/api/glossary', None), ('/api/stories', None), ('/api/season', None), ('/api/dexes', None),
    ('/api/volume?verdict=suspect', None), ('/api/supply', None), ('/api/liquidity', None),
    ('/api/liquidity/pump-fun', None), ('/api/reclaim/' + WALLET, None), ('/api/bot?d=m', None), ('/api/bot?d=e', None), ('/api/bot?d=hw', None),
]
with ThreadPoolExecutor(6) as ex:
    list(ex.map(lambda c: check_json(c[0].split('?')[0], c[0], need=c[1]), calls))
print('endpoints called:', len(calls) + 1)

# Bad input must give a clear 4xx, never a 500.
for p, code in [('/api/token/notanaddress', 400), ('/api/wallet/xyz', 400), ('/api/creator/abc', 400),
                ('/api/daily/2001-01-01', 404), ('/api/coin/this-coin-does-not-exist-xyz', 404), ('/api/nope', 404)]:
    st, _, raw, _ = req(p)
    if st >= 500 or st == 200:
        problems.append('bad input %s -> %s (want a clear 4xx) %s' % (p, st, raw[:100]))

# /api/check classifies what was pasted.
for q, want in [('bonk', 'invalid'), (PUMP, 'token'), (WALLET, 'wallet')]:
    st, _, raw, _ = req('/api/check?q=' + q)
    got = json.loads(raw).get('type') if st == 200 else st
    if got != want:
        problems.append('/api/check?q=%s -> %s, want %s' % (q[:12], got, want))

# CSV export.
st, hd, raw, _ = req('/api/census.csv?date=' + DATE)
lines = raw.decode('utf-8', 'replace').splitlines()
if st != 200 or len(lines) < 10 or ',' not in lines[0]:
    problems.append('census.csv -> %s, %d lines, head %r' % (st, len(lines), lines[:1]))
else:
    print('census.csv rows:', len(lines) - 1)

# 2. Ask engine (the Ask bubble and the bot share it).
section('Ask')
qs = ['How long do new coins last?', 'What is a half-life?', 'Why did SOL move today?', 'What changed today?',
      'bonk', PUMP, 'Which launchpad is best?', 'How many treasury companies are under water?',
      'Is this financial advice?', 'asdfghjkl', 'What is the Season Index?', 'Show me stablecoins on Solana']
def ask(q):
    d = check_json('ask', '/api/agent', method='POST', body={'messages': [{'role': 'user', 'text': q}]})
    if d is not None and not (d.get('reply') or '').strip():
        problems.append('ask "%s": empty reply %s' % (q, str(d)[:120]))
    return q, (d or {}).get('reply', '')[:90].replace('\n', ' ')
with ThreadPoolExecutor(4) as ex:
    for q, r in ex.map(ask, qs):
        print('  %-45s %s' % (q[:45], r))

# 3. Blink (Solana Actions spec).
section('Blink / Solana Actions')
st, hd, raw, _ = req('/actions.json')
aj = json.loads(raw) if st == 200 else {}
if not aj.get('rules'):
    problems.append('actions.json has no rules: %s %s' % (st, raw[:100]))
for path in ['/api/actions/reclaim', '/api/actions/token/' + BONK]:
    st, hd, raw, _ = req(path)
    h = {k.lower(): v for k, v in hd.items()}
    try:
        meta = json.loads(raw)
    except Exception:
        meta = {}
    miss = [k for k in ('type', 'icon', 'title', 'description', 'label') if not meta.get(k)]
    if st != 200 or miss:
        problems.append('blink GET %s -> %s missing %s' % (path, st, miss))
    if h.get('access-control-allow-origin') != '*':
        problems.append('blink GET %s: no CORS * header' % path)
    for k in ('x-action-version', 'x-blockchain-ids'):
        if k not in h:
            problems.append('blink GET %s: no %s header' % (path, k))
    print('  GET', path, st, meta.get('title'), '| actions:', [a.get('label') for a in (meta.get('links') or {}).get('actions', [])])
st, hd, raw, _ = req('/api/actions/reclaim', 'OPTIONS')
if st >= 400:
    problems.append('blink OPTIONS (CORS preflight) -> %s' % st)
st, hd, raw, _ = req('/api/actions/reclaim', 'POST', {'account': WALLET})
try:
    post = json.loads(raw)
except Exception:
    post = {}
if st == 200:
    tx = base64.b64decode(post.get('transaction', ''))
    nsig = tx[0] if tx else -1
    print('  POST reclaim -> 200, transaction %d bytes, %d signature slot(s), message: %s' % (len(tx), nsig, (post.get('message') or '')[:80]))
    if len(tx) < 100 or nsig < 1:
        problems.append('blink POST: transaction does not decode (%d bytes)' % len(tx))
elif st == 422:
    print('  POST reclaim -> 422 (this wallet has nothing to close):', post.get('message'))
else:
    problems.append('blink POST reclaim -> %s %s' % (st, raw[:160]))
st, hd, raw, _ = req('/api/actions/reclaim', 'POST', {'account': 'not-a-wallet'})
if st != 400 and st != 422:
    problems.append('blink POST bad account -> %s (want 400/422)' % st)

# 4. MCP server: every tool, with arguments built from its own schema.
section('MCP')
def rpc(method, params=None, i=1):
    st, hd, raw, secs = req('/mcp', 'POST', {'jsonrpc': '2.0', 'id': i, 'method': method, 'params': params or {}},
                            headers={'accept': 'application/json, text/event-stream'})
    txt = raw.decode('utf-8', 'replace')
    m = re.search(r'^data: (.*)$', txt, re.M)
    try:
        return st, json.loads(m.group(1) if m else txt), secs
    except Exception:
        return st, {'raw': txt[:200]}, secs
st, init, _ = rpc('initialize', {'protocolVersion': '2025-06-18', 'capabilities': {}, 'clientInfo': {'name': 'check', 'version': '1'}})
print('  initialize ->', st, (init.get('result') or {}).get('serverInfo'))
st, tl, _ = rpc('tools/list', i=2)
tools = (tl.get('result') or {}).get('tools', [])
print('  tools:', len(tools))
SAMPLE = {'address': PUMP, 'mint': PUMP, 'token': PUMP, 'wallet': WALLET, 'owner': WALLET, 'account': WALLET,
          'id': 'bonk', 'coin': 'bonk', 'coin_id': 'bonk', 'launchpad': 'pump-fun', 'slug': 'pump-fun', 'sector': 'defi',
          'date': DATE, 'term': 'half-life', 'q': 'half-life', 'query': 'bonk', 'topic': 'mix', 'company': '',
          'collection': nft_id, 'nft': nft_id, 'nft_id': nft_id, 'range': 'week', 'age': 3600, 'horizon': 86400, 'verdict': 'suspect',
          'status': 'all', 'min': 10, 'question': 'How long do new coins last?'}
def args_for(t):
    sch = t.get('inputSchema') or {}
    props, req_ = sch.get('properties', {}), sch.get('required', [])
    a = {}
    for k in req_:
        p = props.get(k, {})
        if t['name'].startswith('nft') and k == 'id':
            a[k] = nft_id
        elif k in SAMPLE:
            a[k] = SAMPLE[k]
        elif p.get('type') == 'array':
            a[k] = ['bonk', 'solana'] if 'id' in k or 'coin' in k or 'token' in k else [PUMP]
        elif 'enum' in p:
            a[k] = p['enum'][0]
        elif p.get('type') in ('integer', 'number'):
            a[k] = p.get('default', 1)
        else:
            a[k] = 'bonk'
    return a
def call_tool(job):
    i, t = job
    a = args_for(t)
    st, r, secs = rpc('tools/call', {'name': t['name'], 'arguments': a}, i=100 + i)
    res = r.get('result') or {}
    text = ''.join(c.get('text', '') for c in res.get('content', []) if isinstance(c, dict))
    if st != 200 or 'error' in r or res.get('isError') or len(text) < 20 or BAD_STR.search(text):
        problems.append('mcp %s(%s) -> %s %s' % (t['name'], json.dumps(a)[:80], st, (str(r.get('error')) if 'error' in r else text)[:160]))
    if secs > 25:
        problems.append('mcp %s slow %.0fs' % (t['name'], secs))
    return t['name'], len(text), secs
with ThreadPoolExecutor(4) as ex:
    done = list(ex.map(call_tool, enumerate(tools)))
print('  tools called:', len(done), '| shortest answer:', min(done, key=lambda x: x[1])[:2] if done else None)

# 5. Every internal link on every page (dynamic families sampled), so nothing points to a 404.
section('Internal links')
st, hd, raw, _ = req('/sitemap.xml')
pages = sorted(set(re.sub(r'^https?://[^/]+', '', u) or '/' for u in re.findall(r'<loc>([^<]+)</loc>', raw.decode())))
links = {}
def harvest(p):
    st, hd, raw, _ = req(p)
    found = set()
    for href in re.findall(r'(?:href|src)="([^"#]+)"', raw.decode('utf-8', 'replace')):
        href = href.replace('&amp;', '&')
        if href.startswith(('mailto:', 'javascript:', 'data:', 'tel:')):
            continue
        href = re.sub(r'^https?://(127\.0\.0\.1:8116|[a-z0-9-]+\.trycloudflare\.com|aftermint-production\.up\.railway\.app)', '', href)
        if href.startswith('/') and not href.startswith('//'):
            found.add(href)
    return p, found
with ThreadPoolExecutor(6) as ex:
    for p, found in ex.map(harvest, pages):
        for f in found:
            links.setdefault(f, p)
fam = {}
picked = []
for l in sorted(links):
    m = re.match(r'^/(token|wallet|coin|nft|report|sector|launchpad|daily|story|statement|api/[a-z-]+)/', l)
    key = m.group(1) if m else None
    if key:
        fam[key] = fam.get(key, 0) + 1
        if fam[key] > 3:
            continue
    picked.append(l)
def head(l):
    st, hd, raw, secs = req(l, timeout=90)
    return l, st
bad_links = []
with ThreadPoolExecutor(6) as ex:
    for l, st in ex.map(head, picked):
        if st >= 400 or st == 0:
            bad_links.append('%s %s (linked from %s)' % (st, l, links[l]))
print('  unique internal links: %d, checked: %d, broken: %d' % (len(links), len(picked), len(bad_links)))
problems += ['broken link ' + b for b in bad_links]

section('RESULT')
print('problems: %d' % len(problems))
for p in problems:
    print(' - ' + p)
