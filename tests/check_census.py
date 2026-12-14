"""Recount the census half-life from the raw rows, with none of the app's code.

The site says half of the tokens launched on Solana launchpads stop trading within about two minutes. This script
downloads the public CSV of every census token for each launch day (one row per token: launch time, last trade,
status when measured), recounts the half-life itself and compares it with the number the site shows.

    python tests/check_census.py                 # the last 7 days the site uses for its headline
    python tests/check_census.py --range day     # the latest complete launch day
    python tests/check_census.py --range all     # the whole census, also the real liquidity share (large download)
    python tests/check_census.py --date 2026-12-05
    python tests/check_census.py --base http://127.0.0.1:8000

Standard library only. Exit code 1 if the recount and the site differ by more than 5%.

How the half-life is counted: a token has stopped trading when Coingecko shows no trade for 24 hours at the moment it
is measured (three days or more after launch); its lifespan is the time from launch to its last trade. A token still
trading when measured has a lifespan of at least two days, so it never counts as stopped in the first minutes. The
half-life is the lifespan that half of all tokens did not outlive: the median, with still-trading tokens counted as
longer than any stopped one. The site draws the same thing as a Kaplan-Meier curve on a grid of time points and reads
the 50% point between two grid points on a log time scale, so the two numbers agree within a few percent.
"""
import argparse, calendar, csv, io, json, math, ssl, sys, time, urllib.request

ap = argparse.ArgumentParser()
ap.add_argument('--base', default='https://aftermint-production.up.railway.app')
ap.add_argument('--range', default='week', choices=['week', 'day', 'all'])
ap.add_argument('--date', default='', help='one launch day, YYYY-MM-DD')
args = ap.parse_args()
BASE = args.base.rstrip('/')

CTX = ssl.create_default_context()
try:
    import certifi
    CTX.load_verify_locations(certifi.where())
except Exception:
    pass


def get(path, tries=4):
    for i in range(tries):
        try:
            req = urllib.request.Request(BASE + path, headers={'user-agent': 'aftermint-check-census'})
            with urllib.request.urlopen(req, timeout=180, context=CTX) as r:
                return r.read()
        except Exception:
            if i == tries - 1:
                raise
            time.sleep(2 + 3 * i)


def ts(s):
    return calendar.timegm(time.strptime(s, '%Y-%m-%d %H:%M:%S'))


board = json.loads(get('/api/board'))
if args.date:
    rng = None
    site_hl = (board.get('days') or {}).get(args.date, {}).get('half_life')
    frm = calendar.timegm(time.strptime(args.date, '%Y-%m-%d'))
    to = frm + 86400
    label = args.date
else:
    rng = board['ranges'][args.range]
    frm, to = int(rng['from']), int(rng['to'])
    site_hl = rng['all']['half_life']
    label = 'range "%s"' % args.range
print('Site: %s, %s to %s UTC, half-life %s' % (label, time.strftime('%Y-%m-%d %H:%M', time.gmtime(frm)),
      time.strftime('%Y-%m-%d %H:%M', time.gmtime(to)), '%.1f s' % site_hl if site_hl else 'none'), flush=True)

INF = float('inf')
life = []   # lifespan in seconds for stopped tokens, INF for tokens still trading when measured
liquid = 0  # still trading at the day 3 measurement, with $1,000 or more in its pools
has_liq = True
rows = 0
day = frm - frm % 86400
while day < to:
    d = time.strftime('%Y-%m-%d', time.gmtime(day))
    raw = get('/api/census.csv?date=' + d).decode('utf-8')
    n_day = 0
    for r in csv.DictReader(io.StringIO(raw)):
        t = ts(r['launched_at_utc'])
        if t < frm or t >= to:
            continue
        n_day += 1
        life.append(int(r['lifespan_seconds']) if r['status_when_measured'] == 'dead' else INF)
        if 'liquidity_usd_at_day3' not in r:
            has_liq = False
        elif r['liquidity_usd_at_day3'] and float(r['liquidity_usd_at_day3']) >= 1000:
            # Recorded only for tokens still trading at the day 3 measurement (0 otherwise). A later re-check can mark
            # the token stopped, so today's status is not part of this count.
            liquid += 1
    rows += n_day
    print('  %s.csv: %s tokens in range' % (d, format(n_day, ',')), flush=True)
    day += 86400

n = len(life)
if not n:
    print('No tokens in this range.')
    sys.exit(1)
life.sort()
median = life[(n - 1) // 2] if n % 2 else (life[n // 2 - 1] + life[n // 2]) / 2
stopped = lambda sec: sum(1 for x in life if x <= sec)
print('Recount: %s tokens' % format(n, ','))
for sec, name in ((60, '1 minute'), (120, '2 minutes'), (300, '5 minutes'), (3600, '1 hour'), (86400, '1 day')):
    k = stopped(sec)
    print('  stopped within %-9s %s (%.1f%%)' % (name + ':', format(k, ','), 100.0 * k / n))
print('  still trading when measured: %s (%.1f%%)' % (format(sum(1 for x in life if x == INF), ','), 100.0 * sum(1 for x in life if x == INF) / n))
if has_liq:
    print('  real liquidity at day 3 ($1,000 or more in its pools): %s (%.2f%%)' % (format(liquid, ','), 100.0 * liquid / n))
print('  median lifespan (the half-life): %.1f s = %.2f min' % (median, median / 60))

if site_hl is None:
    print('The site shows no half-life for this range.')
    sys.exit(1)
diff = abs(median - site_hl) / site_hl
ok = diff <= 0.05
print('%s: half-life, site %.1f s, recount %.1f s, %.1f%% apart' % ('PASS' if ok else 'FAIL', site_hl, median, 100 * diff))
if args.range == 'all' and not args.date and has_liq:
    # The real liquidity share the site publishes is over the whole census.
    pub = json.loads(get('/api/liquidity'))
    same = pub.get('liquid_day3') == liquid if pub.get('liquid_day3') is not None else abs(pub['day3'] - liquid / n) < 0.0005
    ok = ok and same
    print('%s: real liquidity at day 3, site %s, recount %.4f (%s of %s)' % ('PASS' if same else 'FAIL', pub['day3'], liquid / n, format(liquid, ','), format(n, ',')))
sys.exit(0 if ok else 1)
