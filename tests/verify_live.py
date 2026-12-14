"""Independent check of the live Aftermint site: it reads the site, reads Coingecko and Solana directly, and compares.
It shares no code with the app, so a pass means the site's numbers and transactions hold up on their own.

    python tests/verify_live.py                       # the live site
    python tests/verify_live.py --base http://127.0.0.1:8000 --samples 10
    COINGECKO_API_KEY=CG-... python tests/verify_live.py   # also cross-checks against Coingecko (Pro API key)

Standard library only. Exit code 1 if any check fails.
"""
import argparse, base64, calendar, csv, json, os, random, sys, time, urllib.error, urllib.request
import ssl

# Certificates: the system's, plus certifi's when it is installed. Some older Pythons (3.9 with OpenSSL 1.1.1 on
# Windows) cannot verify the newer certificate chain the Solana devnet RPC moved to in December 2026; certifi's
# bundle can. Verification is never turned off.
CTX = ssl.create_default_context()
try:
    import certifi
    CTX.load_verify_locations(certifi.where())
except Exception:
    pass

ap = argparse.ArgumentParser()
ap.add_argument('--base', default='https://aftermint-production.up.railway.app')
ap.add_argument('--samples', type=int, default=8, help='random census tokens to check against Coingecko')
ap.add_argument('--day', default='2026-12-02', help='a fully measured launch day')
ap.add_argument('--wallet', default='DZfQgRFqU6msk7TJxFgwSAbeWfa62Qk4EniW9FRvYh3x', help='a wallet with empty token accounts')
args = ap.parse_args()
BASE = args.base.rstrip('/')
KEY = os.environ.get('COINGECKO_API_KEY', '')
CG = 'https://pro-api.coingecko.com/api/v3'
DEVNET = 'https://api.devnet.solana.com'
MAINNET = 'https://api.mainnet-beta.solana.com'
TOKEN = 'TokenkegQfeZyiNwAJbNbGKPFXCWuBvf9Ss623VQ5DA'
TOKEN22 = 'TokenzQdBNbLqP5VEhdkAS6EPFLC1PHnBqCXEpPxuEb'
MEMO = 'MemoSq4gqABAXKb96qnH8TysNcWxMyWCqXgDLGmfcHr'
COMPUTE = 'ComputeBudget111111111111111111111111111111'
# A Reclaim transaction must leave this much of Solana's 1,232 bytes free: on mainnet a wallet adds its own safety
# instructions before sending, and a wallet that runs out of room answers only "Unexpected error".
MAX_TX_BYTES = 800
# Reclaim transactions sent and confirmed on Solana devnet on December 7, 2026, with a test wallet:
# three through the Blink (POST /api/actions/reclaim), three through the web page (/reclaim) with a Wallet Standard wallet.
DEVNET_TXS = [
    ('blink', '3XWzw3eQdKKKbNVmhDC5bCjcdswupcmgqGPry2GRwx9Gbche4jzowLRoJuES1539HjReZeSUev8H11YTPagiK3Wg'),
    ('blink', '5sLdxAkyapYxiaAjDhgHE8RrH4snbUrCqmXkwgGgn1m9a76ChxfuQaA9PJxAXPxKWwRJXHS2e9ryV96RLLJpjcyL'),
    ('blink', '2oJkJviFNUSeUdgGzatCDZM6BjBQowNnjLhk4D6qGMhHWroUcKpnh8waEBGQhfFA3z3joj4D5FzshtzcM8rGh4cb'),
    ('web page', '4yTMntt1EFvunDQa3VEDXezGL5j4nFaAy6n6e7g4XEaz4wcRDQvSDTQoUcxj9SY2xccdyM3qGq6rojXdmjyNL58U'),
    ('web page', 'SfZSF3S5bKEwLVN9PxsdFpxCKCA1C13ZgCuXY1vU6ek1M1fL6TnXQemmnEXLFhtRegwEv8PQ7j3o29tukuQcJ7c'),
    ('web page', 'x7V47zY1vbZ4NVe9PNuv6QvYDz3Pkd7YSoVPc8KWu5QV4YtRs6urKJqKqa6c24Fi3v6BpTmiy7XbvczPq4hjydN'),
    # December 13, 2026: the format that sets its own network fee and stays under 800 bytes.
    ('blink, network fee set', 'WYQpxt95RjbJotkgNKMfTkcva23KxiHJmbbADs44wY1rFj3pbF2Bx7mLuAWjLuhYBydVRjuS8x7aNphVNrSzBhu'),
]
# December 15, 2026: a Reclaim built by the live Blink for a test wallet, checked instruction by instruction, signed by
# that wallet and confirmed on mainnet (three empty token accounts closed, rent back to the signer).
MAINNET_TXS = [
    ('live Blink, test wallet', '49HT3y6Cn4BdTTwnKtE35ziCSjMK7JPqSuQfRQQ135dn2AaxvGdhNizzTxVpxAb6afx5cXmvSxCAURXEL5rUDioe'),
]
results = []


def report(status, name, detail):
    results.append((status, name, detail))
    print('%-5s %s: %s' % (status, name, detail), flush=True)


def http(url, body=None, headers=None, timeout=60):
    h = {'accept': 'application/json', 'user-agent': 'aftermint-verify'}
    h.update(headers or {})
    data = None
    if body is not None:
        data = json.dumps(body).encode()
        h['content-type'] = 'application/json'
    req = urllib.request.Request(url, data=data, headers=h, method='POST' if data else 'GET')
    # Public RPC endpoints sit behind several edge servers and one can drop a connection or send an incomplete
    # certificate chain: retry a network error a few times (certificates are still fully verified, never skipped).
    for attempt in range(5):
        try:
            with urllib.request.urlopen(req, timeout=timeout, context=CTX) as r:
                return r.status, dict(r.headers), r.read()
        except urllib.error.HTTPError as e:
            return e.code, dict(e.headers), e.read()
        except urllib.error.URLError as e:
            if attempt == 4:
                if isinstance(getattr(e, 'reason', None), ssl.SSLCertVerificationError):
                    raise RuntimeError('this Python cannot verify the certificate of %s. Fix: pip install certifi, '
                                       'or run the script with Python 3.10 or newer' % url.split('/')[2])
                raise
            time.sleep(1 + attempt)


def site(path, body=None):
    st, hd, raw = http(BASE + path, body)
    return st, hd, (json.loads(raw) if raw[:1] in (b'{', b'[') else raw)


def cg(path):
    st, hd, raw = http(CG + path, headers={'x-cg-pro-api-key': KEY})
    if st != 200:
        raise RuntimeError('Coingecko %s answered %s' % (path.split('?')[0], st))
    return json.loads(raw)


def rpc(url, method, params):
    st, hd, raw = http(url, {'jsonrpc': '2.0', 'id': 1, 'method': method, 'params': params})
    return json.loads(raw).get('result')


A = '123456789ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz'


def b58(b):
    n = int.from_bytes(b, 'big')
    s = ''
    while n:
        n, r = divmod(n, 58)
        s = A[r] + s
    return '1' * (len(b) - len(b.lstrip(b'\0'))) + s


def shortvec(buf, i):
    n = shift = 0
    while True:
        b = buf[i]
        i += 1
        n |= (b & 0x7f) << shift
        shift += 7
        if not b & 0x80:
            return n, i


def parse_tx(b64):
    """A legacy Solana transaction: header, account keys, and each instruction's program, accounts and data."""
    raw = base64.b64decode(b64)
    nsig, i = shortvec(raw, 0)
    msg = raw[i + 64 * nsig:]
    header = tuple(msg[0:3])
    nkeys, j = shortvec(msg, 3)
    keys = [b58(msg[j + 32 * k:j + 32 * k + 32]) for k in range(nkeys)]
    j += 32 * nkeys + 32
    nix, j = shortvec(msg, j)
    ixs = []
    for _ in range(nix):
        prog = keys[msg[j]]
        j += 1
        nacc, j = shortvec(msg, j)
        accs = [keys[a] for a in msg[j:j + nacc]]
        j += nacc
        dlen, j = shortvec(msg, j)
        ixs.append((prog, accs, msg[j:j + dlen]))
        j += dlen
    return nsig, header, keys, ixs


def check(name, fn):
    try:
        fn()
    except Exception as e:
        report('FAIL', name, 'error: %s' % e)


# 1. Pages and API answer.
def pages():
    bad = []
    for p in ['/', '/how-it-works', '/survival', '/live', '/reclaim', '/blink', '/alerts', '/docs', '/datasets', '/sitemap.xml', '/llms.txt', '/openapi.json']:
        st, hd, raw = http(BASE + p, timeout=90)
        if st != 200:
            bad.append('%s %s' % (p, st))
    report('PASS' if not bad else 'FAIL', 'pages', 'all 12 answer 200' if not bad else ', '.join(bad))
check('pages', pages)


# 2. Private files are never served.
def private():
    leaks = []
    paths = ['/.env', '/.ENV', '/data/aftermint.sqlite', '/DATA/aftermint.sqlite', '/data/aftermint.sqlite-wal',
             '/app/Db.php', '/App/Db.php', '/bin/collect.php', '/deploy/railway/start.sh', '/Dockerfile', '/dockerfile',
             '/.git/config', '/README.md', '/AUDIT.md', '/tests/verify_live.py', '/railway.json', '/.dockerignore']
    for p in paths:
        st, hd, raw = http(BASE + p)
        if st == 200:
            leaks.append(p)
    report('PASS' if not leaks else 'FAIL', 'private files', 'none of %d private paths is served (upper and lower case tried)' % len(paths) if not leaks else 'served: ' + ', '.join(leaks))

    # Security headers the site sends on every page.
    st, hd, raw = http(BASE + '/')
    h = {k.lower(): v for k, v in hd.items()}
    want = {'x-content-type-options': 'nosniff', 'strict-transport-security': 'max-age=', 'referrer-policy': 'strict-origin', 'permissions-policy': 'camera=()'}
    miss = [k for k, v in want.items() if v not in h.get(k, '')]
    report('PASS' if not miss else 'FAIL', 'security headers', 'HSTS, nosniff, Referrer-Policy and Permissions-Policy sent' if not miss else 'missing: ' + ', '.join(miss))

    # Page views never start collector work on a server whose scheduler runs the collector.
    st, hd, t = site('/api/tick')
    report('PASS' if isinstance(t, dict) and t.get('ran') is False else 'FAIL', 'collector not callable by visitors', '/api/tick answers %s' % json.dumps(t))
check('private files', private)


# 3. The census day in the CSV and in the cohort API agree.
def census_consistency():
    st, hd, raw = http('%s/api/census.csv?date=%s' % (BASE, args.day), timeout=120)
    rows = raw.decode('utf-8', 'replace').strip().count('\n')
    st2, hd2, c = site('/api/cohort?date=%s' % args.day)
    ok = rows == c['total'] and rows > 1000
    report('PASS' if ok else 'FAIL', 'census CSV vs API', '%s: CSV has %s rows, API says %s tokens' % (args.day, f'{rows:,}', f"{c['total']:,}"))
check('census CSV vs API', census_consistency)


# 4. The Reclaim Blink follows the Solana Actions spec, and its transaction can only close the caller's empty accounts.
def blink():
    st, hd, meta = site('/api/actions/reclaim')
    h = {k.lower(): v for k, v in hd.items()}
    miss = [k for k in ('type', 'icon', 'title', 'description', 'label') if not meta.get(k)]
    hdr = [k for k in ('access-control-allow-origin', 'x-action-version', 'x-blockchain-ids') if k not in h]
    report('PASS' if st == 200 and not miss and not hdr else 'FAIL', 'Blink metadata', 'GET answers the Actions spec fields and headers' if not miss and not hdr else 'missing %s %s' % (miss, hdr))
    st, hd, post = site('/api/actions/reclaim', {'account': args.wallet})
    if st == 422:
        report('INFO', 'Blink transaction', 'the sample wallet has nothing to close right now: ' + post.get('message', ''))
        return
    nsig, header, keys, ixs = parse_tx(post['transaction'])
    size = len(base64.b64decode(post['transaction']))
    problems = []
    if nsig != 1 or header[0] != 1 or keys[0] != args.wallet:
        problems.append('signer is not only the wallet')
    if size > MAX_TX_BYTES:
        problems.append('%d bytes leaves too little room for the wallet (keep it under %d)' % (size, MAX_TX_BYTES))
    closes = 0
    budget = {}
    for prog, accs, data in ixs:
        if prog == COMPUTE:
            # Only the fee settings: SetComputeUnitLimit (2, u32) and SetComputeUnitPrice (3, u64), each at most once.
            if accs or not data or data[0] not in (2, 3) or len(data) != (5 if data[0] == 2 else 9) or data[0] in budget:
                problems.append('a compute budget instruction other than one unit limit and one unit price')
            else:
                budget[data[0]] = int.from_bytes(data[1:], 'little')
            continue
        if prog in (TOKEN, TOKEN22):
            if data != b'\x09':
                problems.append('a token instruction other than CloseAccount')
            elif len(accs) != 3 or accs[1] != args.wallet or accs[2] != args.wallet:
                problems.append('rent not returned to the wallet, or another owner')
            else:
                closes += 1
        elif prog == MEMO:
            if not data.startswith(b'Aftermint Reclaim'):
                problems.append('unexpected memo')
        else:
            problems.append('unexpected program ' + prog)
    if budget and (budget.get(3, 0) > 1000000 or budget.get(2, 0) > 1400000):
        problems.append('network fee set too high: %s micro-lamports per unit, %s units' % (budget.get(3), budget.get(2)))
    fee = 5000 + budget.get(3, 0) * budget.get(2, 0) // 1000000
    report('PASS' if not problems else 'FAIL', 'Blink transaction safety',
           ('%d CloseAccount instructions, each returning the rent to the wallet that signs, plus a memo and the network fee setting (at most %.6f SOL); no transfers, no other program; %d bytes, so the wallet has room for its own checks' % (closes, fee / 1e9, size)) if not problems else '; '.join(problems))
check('Blink', blink)


# 5. The MCP server answers and lists its tools.
def mcp():
    st, hd, raw = http(BASE + '/mcp', {'jsonrpc': '2.0', 'id': 1, 'method': 'tools/list', 'params': {}}, headers={'accept': 'application/json, text/event-stream'})
    txt = raw.decode('utf-8', 'replace')
    if txt.startswith('event:') or '\ndata:' in txt or txt.startswith('data:'):
        txt = [l[5:].strip() for l in txt.splitlines() if l.startswith('data:')][0]
    tools = json.loads(txt)['result']['tools']
    report('PASS' if len(tools) >= 50 else 'FAIL', 'MCP server', '%d tools listed' % len(tools))
check('MCP', mcp)


# 6. Reclaim on chain: every transaction confirmed, with the Aftermint memo, on mainnet and on devnet.
def onchain(net, url, txs):
    for kind, sig in txs:
        tx = rpc(url, 'getTransaction', [sig, {'encoding': 'json', 'maxSupportedTransactionVersion': 0, 'commitment': 'confirmed'}])
        if not tx:
            report('FAIL', net + ' ' + sig[:8], 'not found on ' + net)
            continue
        logs = ' '.join(tx['meta']['logMessages'] or [])
        keys = tx['transaction']['message']['accountKeys']
        # CloseAccount is instruction 9 of both token programs; base58 of the single byte 9 is "A". (The current
        # Token program no longer logs the instruction name, so the instructions themselves are counted.)
        closes = sum(1 for ix in tx['transaction']['message']['instructions'] if keys[ix['programIdIndex']] in (TOKEN, TOKEN22) and ix['data'] == 'A')
        others = [keys[ix['programIdIndex']] for ix in tx['transaction']['message']['instructions'] if keys[ix['programIdIndex']] not in (TOKEN, TOKEN22, MEMO, COMPUTE)]
        back = (tx['meta']['postBalances'][0] - tx['meta']['preBalances'][0] + tx['meta']['fee']) / 1e9
        # Every CloseAccount sends the rent to the signer (account index 0) and is authorized by it.
        to_signer = all(ix['accounts'][1] == 0 and ix['accounts'][2] == 0 for ix in tx['transaction']['message']['instructions'] if keys[ix['programIdIndex']] in (TOKEN, TOKEN22) and ix['data'] == 'A')
        ok = tx['meta']['err'] is None and 'Aftermint Reclaim' in logs and closes > 0 and not others and to_signer
        report('PASS' if ok else 'FAIL', '%s Reclaim (%s)' % (net, kind), '%s... confirmed, %d CloseAccount, %.6f SOL rent back to the signer, fee %d lamports, memo present, no other program: https://explorer.solana.com/tx/%s%s' % (sig[:10], closes, back, tx['meta']['fee'], sig, '?cluster=devnet' if net == 'devnet' else ''))
        time.sleep(0.4)
check('mainnet', lambda: onchain('mainnet', MAINNET, MAINNET_TXS))
check('devnet', lambda: onchain('devnet', DEVNET, DEVNET_TXS))


# 6b. Anyone can inspect a real Reclaim transaction without a wallet: the preview decodes one for a public example
# wallet. Its bytes are decoded again here, independently, and must say the same.
def preview():
    st, hd, d = site('/api/reclaim/preview')
    p = d.get('decoded') or (d.get('example') or {}).get('decoded')
    tx = d.get('transaction') or (d.get('example') or {}).get('transaction')
    owner = d['wallet'] if d.get('decoded') else d['example']['wallet']
    nsig, header, keys, ixs = parse_tx(tx)
    closes = [a for prog, a, data in ixs if prog in (TOKEN, TOKEN22) and data == b'\x09']
    ok = (st == 200 and p['all_checks_pass'] and header[0] == 1 and keys[0] == owner and closes and len(closes) == p['closes']
          and all(a[1] == owner and a[2] == owner for a in closes) and all(prog in (TOKEN, TOKEN22, MEMO, COMPUTE) for prog, a, data in ixs))
    report('PASS' if ok else 'FAIL', 'Reclaim preview', '/api/reclaim/preview decodes a real unsigned transaction (%d CloseAccount, %d bytes) and its six checks pass; decoded again here, it agrees' % (len(closes), p['bytes']) if ok else json.dumps(p.get('checks')))
check('Reclaim preview', preview)


# 6c. The census half-life recounted from the raw CSV rows, with no code from the app, against what the site shows.
def survival():
    st, hd, v = site('/api/verify/survival?range=day')
    frm = calendar.timegm(time.strptime(v['range']['from'], '%Y-%m-%d %H:%M UTC'))
    to = calendar.timegm(time.strptime(v['range']['to'], '%Y-%m-%d %H:%M UTC'))
    life = []
    for url in v['raw_data']['csv']:
        st, hd, raw = http(url, timeout=180)
        lines = raw.decode('utf-8').splitlines()
        cols = lines[0].split(',')
        i_l, i_s = cols.index('lifespan_seconds'), cols.index('status_when_measured')
        for r in csv.reader(lines[1:]):
            t = calendar.timegm(time.strptime(r[cols.index('launched_at_utc')], '%Y-%m-%d %H:%M:%S'))
            if frm <= t < to:
                life.append(int(r[i_l]) if r[i_s] == 'dead' else float('inf'))
    life.sort()
    n = len(life)
    med = life[(n - 1) // 2] if n % 2 else (life[n // 2 - 1] + life[n // 2]) / 2
    site_hl = v['half_life_seconds']['site']
    ok = n == v['tokens'] and site_hl and abs(med - site_hl) / site_hl <= 0.05
    report('PASS' if ok else 'FAIL', 'census half-life', '%s to %s: %s tokens in the CSV, recounted half-life %.1f s, site %.1f s (%.1f%% apart; within 5%% passes)' % (v['range']['from'], v['range']['to'], f'{n:,}', med, site_hl or 0, 100 * abs(med - (site_hl or med)) / (site_hl or 1)))
check('census half-life', survival)


# 6d. The collector keeps the census moving.
def health():
    st, hd, h = site('/api/health')
    ok = st == 200 and h['collector']['ok']
    report('PASS' if ok else 'FAIL', 'collector running', 'last run %s minutes ago (every 15 minutes), census %s tokens to %s' % (h['collector']['minutes_ago'], f"{h['census']['tokens']:,}", h['census']['newest_window_end']))
check('health', health)


# 7. Against Coingecko directly (needs a Pro API key).
def against_coingecko():
    if not KEY:
        report('SKIP', 'Coingecko cross-checks', 'set COINGECKO_API_KEY to compare with Coingecko directly')
        return
    st, hd, m = site('/api/market')
    ref = cg('/simple/price?ids=solana&vs_currencies=usd')['solana']['usd']
    diff = abs(m['sol']['usd'] - ref) / ref
    report('PASS' if diff < 0.03 else 'FAIL', 'SOL price', 'site $%.2f, Coingecko $%.2f (%.2f%% apart; the site caches for minutes)' % (m['sol']['usd'], ref, diff * 100))

    st, hd, t = site('/api/treasuries')
    ct = cg('/companies/public_treasury/solana')
    held = ct.get('total_holdings') or sum(c.get('total_holdings', 0) for c in ct.get('companies', []))
    diff = abs(t['total_sol_held'] - held) / held
    report('PASS' if diff < 0.02 else 'FAIL', 'treasury SOL', 'site %s SOL, Coingecko %s SOL (%.2f%% apart)' % (f"{t['total_sol_held']:,.0f}", f'{held:,.0f}', diff * 100))

    st, hd, c = site('/api/cohort?date=%s' % args.day)
    pages_n = max(1, c['total'] // c['per_page'])
    checked = bad = masked = 0
    for _ in range(args.samples):
        st, hd, pg = site('/api/cohort?date=%s&page=%d' % (args.day, random.randint(1, pages_n)))
        row = random.choice(pg['rows'])
        info = cg('/onchain/networks/solana/tokens/%s' % row['address'])['data']['attributes']
        pools = cg('/onchain/networks/solana/tokens/%s/pools?page=1' % row['address'])['data']
        first = min(calendar.timegm(time.strptime(p['attributes']['pool_created_at'][:19], '%Y-%m-%dT%H:%M:%S')) for p in pools) if pools else None
        # The site masks a short list of slurs in token names on purpose (Display::safeName); the CSV keeps the raw
        # value. A masked token is matched by its address and launch time only.
        hidden = row.get('name') == 'Name hidden (offensive)'
        masked += 1 if hidden else 0
        name_ok = hidden or (info.get('symbol') or '').lower() == (row['symbol'] or '').lower() or (info.get('name') or '').lower() == (row['name'] or '').lower()
        time_ok = first is not None and abs(first - row['created']) <= 1800
        checked += 1
        if not (name_ok and time_ok):
            bad += 1
            report('FAIL', 'census token', '%s: site %s / %s, Coingecko %s / %s, launch gap %s s' % (row['address'], row['symbol'], row['created'], info.get('symbol'), first, None if first is None else first - row['created']))
    report('PASS' if bad == 0 else 'FAIL', 'census sample', '%d random tokens of %s: each exists on Coingecko with the same name or symbol and the same launch time%s' % (checked, args.day, ' (%d with an offensive name the site masks on purpose, matched by address and launch time)' % masked if masked else ''))

    st, hd, tok = site('/api/token/DezXAZ8z7PnrnRJjz3wXBoRgixCa6xjnB7YaB1pPB263')
    gp = float(cg('/onchain/networks/solana/tokens/DezXAZ8z7PnrnRJjz3wXBoRgixCa6xjnB7YaB1pPB263')['data']['attributes']['price_usd'])
    diff = abs(tok['price'] - gp) / gp
    report('PASS' if diff < 0.10 else 'FAIL', 'token check price', 'BONK on the site $%.10f, Coingecko $%.10f (%.2f%% apart)' % (tok['price'], gp, diff * 100))
check('Coingecko', against_coingecko)

n = {s: sum(1 for r in results if r[0] == s) for s in ('PASS', 'FAIL', 'INFO', 'SKIP')}
print('\n%d passed, %d failed, %d info, %d skipped. Site: %s, %s UTC' % (n['PASS'], n['FAIL'], n['INFO'], n['SKIP'], BASE, time.strftime('%Y-%m-%d %H:%M', time.gmtime())))
sys.exit(1 if n['FAIL'] else 0)
