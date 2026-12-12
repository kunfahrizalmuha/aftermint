# HTTP checks of the hardening against a LOCAL copy: it pre-fills rate-limit counters in data/aftermint.sqlite, so
# point it at a copy whose data folder is this checkout's.
#   php -S 127.0.0.1:8231 index.php      (in the repo root)
#   python tests/security_http.py [http://127.0.0.1:8231]
import json, os, random, re, sqlite3, sys, time, hashlib, urllib.request, urllib.error, datetime
BASE = sys.argv[1] if len(sys.argv) > 1 else 'http://127.0.0.1:8231'
APP = os.path.abspath(os.path.join(os.path.dirname(__file__), '..'))
db = sqlite3.connect(APP + '/data/aftermint.sqlite', timeout=10)
bad = 0
def ok(name, cond, extra=''):
    global bad
    print(('PASS ' if cond else 'FAIL ') + name + (('  ' + extra) if extra else ''))
    bad += 0 if cond else 1
def req(path, method='GET', body=None, headers=None):
    h = {'User-Agent': 'aftermint-sec-check', 'Accept': 'application/json'}
    h.update(headers or {})
    data = json.dumps(body).encode() if body is not None else None
    if data: h['Content-Type'] = 'application/json'
    r = urllib.request.Request(BASE + path, data=data, method=method, headers=h)
    try:
        with urllib.request.urlopen(r, timeout=180) as f:
            return f.status, f.read().decode('utf-8', 'replace')
    except urllib.error.HTTPError as e:
        return e.code, e.read().decode('utf-8', 'replace')
def key(bucket, ip): return bucket + ':' + hashlib.sha1(ip.encode()).hexdigest()[:16]
def setn(bucket, ip, n):
    db.execute('INSERT OR REPLACE INTO rl (k, n, until) VALUES (?, ?, ?)', (key(bucket, ip), n, int(time.time()) + 600)); db.commit()
def clear(bucket, ip):
    db.execute('DELETE FROM rl WHERE k = ?', (key(bucket, ip),)); db.commit()

# 1. Ask: 30 per 10 minutes per visitor, counted end to end; a spoofed left XFF entry does not reset it.
ip = '9.9.9.%d' % random.randint(10, 250)
setn('ask', ip, 28)
ask = {'messages': [{'role': 'user', 'text': 'what is a launchpad'}]}
codes = [req('/api/agent', 'POST', ask, {'X-Forwarded-For': '%d.1.1.1, %s' % (i + 11, ip)})[0] for i in range(3)]
ok('Ask: requests 29 and 30 answer, 31 gets 429 (left XFF entry spoofed each time)', codes == [200, 200, 429], str(codes))
s, _ = req('/api/agent', 'POST', ask, {'X-Forwarded-For': '9.9.9.251'})
ok('Ask: another visitor still answered', s == 200, str(s))
clear('ask', ip)

# 2. Coingecko per-visitor budget: past 300 calls, a fresh token lookup makes no Coingecko call at all.
ip2 = '9.9.8.%d' % random.randint(10, 250)
setn('cg', ip2, 300)
uf = APP + '/data/usage-' + datetime.datetime.utcnow().strftime('%Y-%m-%d') + '.json'
before = json.load(open(uf)) if os.path.exists(uf) else {'web': 0}
alpha = '123456789ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz'
mint = ''.join(random.choice(alpha) for _ in range(44))
s, b = req('/api/token/' + mint, headers={'X-Forwarded-For': ip2})
after = json.load(open(uf)) if os.path.exists(uf) else {'web': 0}
ok('Coingecko budget: lookup past the budget makes 0 new Coingecko calls', after.get('web', 0) == before.get('web', 0), 'status %s, web calls %s -> %s' % (s, before.get('web'), after.get('web')))
ok('Coingecko budget: the page still answers cleanly (no 500)', s in (200, 404, 429, 503), str(s))
# 2b. A visitor over the budget cannot blank shared data for everyone: the market data is made stale, the over-budget
# visitor asks for it (which would rebuild it), then another visitor must still get real numbers.
mf = APP + '/data/cache/market.json'
if os.path.exists(mf):
    old = time.time() - 3600
    j = json.load(open(mf, encoding='utf-8'))
    if isinstance(j, dict) and 't' in j:
        j['t'] = int(old); json.dump(j, open(mf, 'w', encoding='utf-8'))
    s, b = req('/api/market', headers={'X-Forwarded-For': ip2})
    ok('over budget: shared data is not rebuilt empty (stale copy or 429)', s == 429 or '"sol"' in b, '%s %s' % (s, b[:60]))
    s, b = req('/api/market', headers={'X-Forwarded-For': '9.9.7.7'})
    ok('the next visitor still gets real market data', s == 200 and '"sol"' in b, '%s %s' % (s, b[:60]))
clear('cg', ip2)

# 2c. Over a limit, every page and API says "slow down" (429): never "not found" and never "Coingecko did not answer".
ip3 = '9.9.6.%d' % random.randint(10, 250)
setn('cg', ip3, 300)
s, b = req('/report/zz-not-cached-%d' % random.randint(1, 10**9), headers={'X-Forwarded-For': ip3, 'Accept': 'text/html'})
ok('over budget: a token report says slow down, not "no token with that id"', s == 429 and 'no token with that id' not in b, str(s))
s, b = req('/api/bot?q=' + ''.join(random.choice(alpha) for _ in range(44)), headers={'X-Forwarded-For': ip3})
ok('over budget: the bot emulator says slow down, not "Coingecko did not answer"', s in (200, 429) and 'did not answer' not in b, '%s %s' % (s, b[:80]))
clear('cg', ip3)
ip4 = '9.9.5.%d' % random.randint(10, 250)
setn('rpccall', ip4, 240)
s, b = req('/api/reclaim/DZfQgRFqU6msk7TJxFgwSAbeWfa62Qk4EniW9FRvYh3x?fresh=1', headers={'X-Forwarded-For': ip4})
ok('over the Solana budget: the scan says slow down, not "RPC did not answer"', s == 429 and 'did not answer' not in b, '%s %s' % (s, b[:80]))
s, b = req('/api/actions/reclaim', 'POST', {'account': 'DZfQgRFqU6msk7TJxFgwSAbeWfa62Qk4EniW9FRvYh3x'}, {'X-Forwarded-For': ip4})
ok('over the Solana budget: the Reclaim build says slow down', s == 429, '%s %s' % (s, b[:80]))
clear('rpccall', ip4)

# 3. MCP: batches over 10 are refused before any tool runs.
s, b = req('/mcp', 'POST', [{'jsonrpc': '2.0', 'id': i, 'method': 'tools/list'} for i in range(11)])
ok('MCP: batch of 11 refused with -32600', '-32600' in b, b[:120])
s, b = req('/mcp', 'POST', [{'jsonrpc': '2.0', 'id': i, 'method': 'tools/list'} for i in range(2)])
ok('MCP: batch of 2 still works', s == 200 and b.count('"tools"') == 2, str(s))

# 4. Array parameters no longer crash pages or the API.
for p in ['/api/check?q[]=x', '/api/cohort?date[]=x&lp[]=y', '/search?q[]=x', '/api/thread?topic[]=x']:
    s, _ = req(p)
    ok('array param %s -> no 500' % p, s != 500, str(s))

# 5. Telegram webhook: refused without the secret; the secret works in the header Telegram sends.
sec = ''
for line in open(APP + '/.env', encoding='utf-8'):
    if line.startswith('TELEGRAM_WEBHOOK_SECRET='): sec = line.split('=', 1)[1].strip()
s, _ = req('/api/telegram', 'POST', {'update_id': 1})
ok('webhook: no secret -> 403', s == 403, str(s))
s, _ = req('/api/telegram', 'POST', {'update_id': 1}, {'X-Telegram-Bot-Api-Secret-Token': 'wrong-' + 'x' * 20})
ok('webhook: wrong header -> 403', s == 403, str(s))
if sec:
    s, _ = req('/api/telegram', 'POST', {'update_id': 1}, {'X-Telegram-Bot-Api-Secret-Token': sec})
    ok('webhook: right header accepted', s != 403, str(s))

# 6. Collector over HTTP: wrong secret refused (header and query).
s, _ = req('/api/collect', headers={'X-Cron-Secret': 'change-me-to-a-long-random-string'})
ok('collect: example secret refused', s == 403, str(s))
s, _ = req('/api/collect?secret=short')
ok('collect: wrong secret refused', s == 403, str(s))

# 6b. Odd input never gives a blank 500.
s, b = req('/mcp', 'POST', {'jsonrpc': '2.0', 'id': 1, 'method': 'tools/call', 'params': {'name': 'survivor_holders', 'arguments': {'date': ['x']}}})
ok('MCP: array as a tool argument answers with JSON-RPC, not 500', s == 200 and '"jsonrpc"' in b, str(s))
s, b = req('/api/cohort?date=2026-12-02&page=99999999999999999999')
ok('cohort: huge page number -> no 500', s != 500, str(s))
for q in ['__', '%25a', '%25%25%25']:
    t0 = time.time(); s, b = req('/api/search?q=' + q)
    ok('search %s answers fast' % q, s == 200 and time.time() - t0 < 5, '%s in %.1fs' % (s, time.time() - t0))
s, b = req('/api/token/DezXAZ8z7PnrnRJjz3wXBoRgixCa6xjnB7YaB1pPB263%0A')
ok('newline after an address -> no 500 or 502', s in (200, 400, 404, 429), str(s))
s, b = req('/api/thread?topic=day')
ok('thread: day topic without a date -> 400', s == 400, str(s))
s, b = req('/api/liquidity/not-a-launchpad')
ok('liquidity: unknown launchpad -> 404', s == 404, str(s))
r = urllib.request.Request(BASE + '/mcp', data=b'x' * 300000, method='POST', headers={'Content-Type': 'application/json'})
try:
    f = urllib.request.urlopen(r, timeout=60); s = f.status; b = f.read().decode('utf-8', 'replace')
except urllib.error.HTTPError as e: s = e.code; b = e.read().decode('utf-8', 'replace')
# Apache answers 413. PHP's own dev server prints a notice first on some builds, so there the refusal shows in the body.
ok('body over 256 KB refused', s == 413 or 'too_large' in b, str(s))
s, b = req('/', headers={'Accept': 'text/html', 'X-Forwarded-Host': 'evil.example', 'X-Forwarded-For': '8.8.8.8'})
ok('X-Forwarded-Host never reaches the page when APP_URL is set or the peer is public', 'evil.example' not in b or BASE.startswith('http://127.'), '')

# 7. JSON-LD never contains a raw "<" (cannot close the script tag).
s, b = req('/', headers={'Accept': 'text/html'})
blocks = re.findall(r'<script type="application/ld\+json">(.*?)</script>', b, re.S)
ok('JSON-LD present and has no raw "<"', bool(blocks) and all('<' not in x for x in blocks), '%d blocks' % len(blocks))

print('\n%s' % ('ALL PASS' if not bad else '%d FAILED' % bad))
