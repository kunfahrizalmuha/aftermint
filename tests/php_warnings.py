# Opens every page in the sitemap, every API route and a few odd inputs on a copy of the site, and reports any 5xx
# answer. With the path of that copy's PHP error log, it also reports every PHP warning, notice or error written
# while it ran (the kind that becomes a fatal error on a newer PHP).
#   python tests/php_warnings.py [base] [php error log]
#   python tests/php_warnings.py http://127.0.0.1:8116 C:/xampp/apache/logs/aftermint-error.log
import os, re, sys, time, urllib.error, urllib.request
BASE = (sys.argv[1] if len(sys.argv) > 1 else 'http://127.0.0.1:8116').rstrip('/')
LOG = sys.argv[2] if len(sys.argv) > 2 else None
APP = os.path.abspath(os.path.join(os.path.dirname(__file__), '..'))
start = os.path.getsize(LOG) if LOG and os.path.exists(LOG) else 0


def get(path):
    try:
        r = urllib.request.urlopen(urllib.request.Request(BASE + path, headers={'User-Agent': 'aftermint-sweep'}), timeout=120)
        return r.status, r.read()
    except urllib.error.HTTPError as e:
        return e.code, e.read()
    except Exception as e:
        return 0, str(e).encode()


st, sm = get('/sitemap.xml')
paths = sorted(set(re.sub(r'^https?://[^/]+', '', u) or '/' for u in re.findall(r'<loc>([^<]+)</loc>', sm.decode('utf-8', 'replace'))))
src = open(os.path.join(APP, 'app', 'Api.php'), encoding='utf-8').read()
api = sorted(set(re.findall(r"case '([a-z0-9-]+)'", src)))
extra = ['/api/' + a for a in api] + ['/api/bot?d=m', '/api/bot?d=e', '/api/bot?d=hw', '/api/bot?q=how%20long%20do%20new%20coins%20last',
         '/check?q=bonk', '/check?q=how%20long%20do%20coins%20last', '/robots.txt', '/llms.txt', '/does-not-exist', '/feed.xml',
         '/reclaim', '/blink?action=%2Fapi%2Factions%2Freclaim', '/api/reclaim/DZfQgRFqU6msk7TJxFgwSAbeWfa62Qk4EniW9FRvYh3x',
         '/api/actions/reclaim', '/token/DezXAZ8z7PnrnRJjz3wXBoRgixCa6xjnB7YaB1pPB263', '/wallet/DZfQgRFqU6msk7TJxFgwSAbeWfa62Qk4EniW9FRvYh3x']
bad = []
t0 = time.time()
for p in paths + extra:
    code, body = get(p)
    if code >= 500 or code == 0:
        bad.append((code, p, body[:120]))
print('sitemap paths', len(paths), 'extra', len(extra), 'secs', round(time.time() - t0))
print('5xx or failed:', bad if bad else 'none')
if LOG:
    time.sleep(1)
    new = open(LOG, encoding='utf-8', errors='replace').read()[start:] if os.path.getsize(LOG) > start else ''
    lines = [l for l in new.splitlines() if re.search(r'PHP (Warning|Notice|Deprecated|Fatal|Parse)', l)]
    print('new PHP log lines:', len(lines))
    for l in lines[:20]:
        print('  ' + l[:220])
sys.exit(1 if bad or (LOG and lines) else 0)
