# The rate limit on the LIVE site, tested the way an attacker would: 34 Ask questions in a row, each with a new forged
# X-Forwarded-For, X-Real-IP and CF-Connecting-IP. The 31st must be refused (30 per 10 minutes per real visitor).
# Run it from a connection that has not used Ask in the last 10 minutes:  python tests/rate_limit_live.py [base]
import json, random, sys, urllib.request, urllib.error
BASE = sys.argv[1] if len(sys.argv) > 1 else 'https://aftermint-production.up.railway.app'
codes = []
for i in range(34):
    r = urllib.request.Request(BASE + '/api/agent', data=json.dumps({'messages': [{'role': 'user', 'text': 'what is a launchpad'}]}).encode(), method='POST', headers={
        'Content-Type': 'application/json', 'User-Agent': 'aftermint-rate-limit-check',
        'X-Forwarded-For': '.'.join(str(random.randint(11, 200)) for _ in range(4)), 'X-Real-IP': '8.8.%d.%d' % (i, i), 'CF-Connecting-IP': '9.9.9.%d' % i})
    try:
        codes.append(urllib.request.urlopen(r, timeout=90).status)
    except urllib.error.HTTPError as e:
        codes.append(e.code)
first = codes.index(429) + 1 if 429 in codes else None
print('%d answered, %d refused with 429, first refusal at request %s' % (codes.count(200), codes.count(429), first))
ok = first is not None and first <= 31
print('PASS' if ok else 'FAIL: forged headers got past the limit')
sys.exit(0 if ok else 1)
