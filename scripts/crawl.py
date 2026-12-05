# Crawls the local site as guest, admin, employer and seeker and reports broken links / PHP warnings.
import re, sys, subprocess, urllib.request, urllib.parse, urllib.error, collections
B = "http://localhost:8000/"
class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *a, **k): return None
def session(email, pw):
    op = urllib.request.build_opener(NoRedirect)
    try: op.open(B + 'login.php')
    except urllib.error.HTTPError: pass
    r = urllib.request.urlopen(B + 'login.php'); html = r.read().decode(); ck = r.headers.get('Set-Cookie', '').split(';')[0]
    tok = re.search(r'name="csrf" value="([^"]+)"', html).group(1)
    req = urllib.request.Request(B + 'login.php', data=urllib.parse.urlencode({'csrf': tok, 'email': email, 'password': pw}).encode(), headers={'Cookie': ck})
    try: op.open(req)
    except urllib.error.HTTPError as e: ck2 = e.headers.get('Set-Cookie', '').split(';')[0] or ck; return ck2
    return ck
def crawl(label, cookie, limit=300):
    op = urllib.request.build_opener(NoRedirect)
    if cookie: op.addheaders = [('Cookie', cookie)]
    seen, q, bad, warn = set(), collections.deque([B]), [], []
    while q and len(seen) < limit:
        u = q.popleft()
        if u in seen: continue
        seen.add(u)
        try: r = op.open(u, timeout=20); code = r.status; body = r.read().decode('utf-8', 'replace')
        except urllib.error.HTTPError as e:
            code, body = e.code, ''
            if code in (301, 302, 303): continue
        if code >= 400 and 'id=99' not in u: bad.append((code, u))
        if re.search(r'(Warning|Notice|Deprecated|Fatal error)</b>:|Uncaught', body): warn.append(u)
        bm = re.search(r'<base href="([^"]+)"', body)
        base = urllib.parse.urljoin(u, bm.group(1)) if bm else u
        for h in re.findall(r'(?:href|src)="([^"#]+)', body):
            h = h.replace('&amp;', '&')
            if h.startswith(('mailto:', 'tel:', 'javascript:', 'http')) and not h.startswith(B): continue
            if any(x in h for x in ('logout', 'print=1', 'lang=', 'oauth.php', 'unsubscribe', 'open=')): continue
            full = urllib.parse.urljoin(base, h)
            if full.startswith(B) and full not in seen: q.append(full)
    print(f"{label:9} crawled {len(seen):3} URLs | broken: {len(bad)} | PHP warnings: {len(warn)}")
    for b in bad[:10]: print("    BROKEN", b)
    for w in warn[:5]: print("    WARN", w)
crawl('guest', None)
for label, e, p in [('admin', 'hello@talentfreelancer.com', 'Admin@12345'), ('employer', 'rahul@sweetbakes.test', 'brandnew789'), ('seeker', 'priya@test.com', 'password123')]:
    crawl(label, session(e, p))
