"""End-to-end check of every role against a LOCAL copy with demo data. It changes data, so never point it at the live site.

    php database/install.php --demo
    python tests/e2e.py http://localhost/pmdc
"""
import datetime as dt, html, http.cookiejar, json, pathlib, random, re, sys, urllib.error, urllib.parse, urllib.request
from concurrent.futures import ThreadPoolExecutor
from html.parser import HTMLParser

BASE = (sys.argv[1] if len(sys.argv) > 1 else 'http://localhost/pmdc').rstrip('/').replace('//localhost', '//127.0.0.1')   # Windows tries IPv6 first for "localhost", 2 s a request
HOST = urllib.parse.urlparse(BASE)
if HOST.hostname not in ('localhost', '127.0.0.1'): sys.exit('This test only runs against localhost.')
ORIGIN = f'{HOST.scheme}://{HOST.netloc}'
ROOT = pathlib.Path(__file__).resolve().parent.parent
LOGINS = {}
for line in (ROOT / 'database/demo-logins.txt').read_text().splitlines()[2:]:
    role, user, pw = line.split(); LOGINS.setdefault(role, []).append((user, pw))
JPG = bytes.fromhex('ffd8ffe000104a46494600010100000100010000ffdb004300' + '08' * 64 + 'ffc0000b080001000101011100ffc4001400010000000000000000000000000000000affc40014100100000000000000000000000000000000ffda0008010100003f0037ffd9')
PDF = b'%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF'
fails = []; count = 0
today = dt.date.today(); day = lambda n: (today + dt.timedelta(days=n)).isoformat()

def ok(cond, name, info=''):
    global count; count += 1
    if not cond: fails.append(name); print('FAIL', name, str(info)[:300])

class Forms(HTMLParser):
    """Collects each form with the values a browser would send."""
    def __init__(s): super().__init__(); s.forms = []; s.f = s.sel = s.ta = None
    def handle_starttag(s, t, a):
        a = {k: v or '' for k, v in a}; raw = a
        if t == 'form': s.f = {'action': a.get('action', ''), 'v': [], 'opts': {}, 'files': []}; s.forms.append(s.f)
        if not s.f: return
        n = a.get('name')
        if t == 'input' and n and 'disabled' not in a:
            k = a.get('type', 'text')
            if k == 'file': s.f['files'].append(n)
            elif k not in ('checkbox', 'radio', 'submit') or (k in ('checkbox', 'radio') and 'checked' in a): s.f['v'].append([n, a.get('value', '')])
        elif t == 'select' and n: s.sel = [n, None, None]
        elif t == 'option' and s.sel:
            v = a.get('value', ''); s.f['opts'].setdefault(s.sel[0], []).append(v)
            if s.sel[1] is None: s.sel[1] = v
            if 'selected' in a: s.sel[2] = v
        elif t == 'textarea' and n: s.ta = [n, '']
    def handle_data(s, d):
        if s.ta: s.ta[1] += d
    def handle_endtag(s, t):
        if t == 'form': s.f = None
        elif t == 'select' and s.sel and s.f: s.f['v'].append([s.sel[0], s.sel[1] if s.sel[2] is None else s.sel[2]]); s.sel = None
        elif t == 'textarea' and s.ta and s.f: s.f['v'].append(s.ta); s.ta = None

class Client:
    def __init__(s): s.jar = http.cookiejar.CookieJar(); s.o = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(s.jar))
    def req(s, path, data=None, headers=None, origin=ORIGIN):
        url = path if path.startswith('http') else BASE + path
        r = urllib.request.Request(url, data, headers or {})
        if not any(k.name == 'lang' for k in s.jar): s.jar.set_cookie(http.cookiejar.Cookie(0, 'lang', 'en', None, False, urllib.parse.urlparse(BASE).hostname + ('.local' if '.' not in urllib.parse.urlparse(BASE).hostname else ''), True, False, '/', True, False, None, True, None, None, {}))
        if data is not None and origin: r.add_header('Origin', origin)
        try: x = s.o.open(r, timeout=30)
        except urllib.error.HTTPError as e: x = e
        s.code, s.url, s.head, s.raw = x.status, x.url, x.headers, x.read(); s.text = s.raw.decode('utf-8', 'replace')
        ok(s.code != 500 and not re.search(r'<b>(Warning|Notice|Deprecated|Fatal error)</b>|Uncaught ', s.text), f'no server error: {path.split("?")[0]}', s.text[-300:])
        return s
    get = lambda s, p: s.req(p)
    def post(s, path, data, files=None, origin=ORIGIN):
        items = list(data.items()) if isinstance(data, dict) else data
        if not files: return s.req(path, urllib.parse.urlencode([tuple(i) for i in items]).encode(), origin=origin)
        b = 'x' + str(random.random())[2:]; out = b''
        for k, v in items: out += f'--{b}\r\nContent-Disposition: form-data; name="{k}"\r\n\r\n{v}\r\n'.encode()
        for k, (fn, c) in files.items(): out += f'--{b}\r\nContent-Disposition: form-data; name="{k}"; filename="{fn}"\r\nContent-Type: image/jpeg\r\n\r\n'.encode() + c + b'\r\n'
        return s.req(path, out + f'--{b}--\r\n'.encode(), {'Content-Type': f'multipart/form-data; boundary={b}'}, origin)
    def json(s, path, d, origin=ORIGIN):
        s.req(path, json.dumps(d).encode(), {'Content-Type': 'application/json'}, origin); s.data = json.loads(s.text) if s.text.startswith('{') else {}; return s
    def form(s, path, want, over, files=None):
        """Open a page, fill in the form that contains the hidden/action value or field `want`, and send it."""
        s.get(path); p = Forms(); p.feed(s.text)
        f = next((f for f in p.forms if ['action', want] in f['v'] or any(k == want for k, _ in f['v']) and want not in ('action',)), None)
        if not f: ok(False, f'form {want} on {path}', s.url); return s
        multi = {k for k, v in over.items() if isinstance(v, list)}
        v = [x for x in f['v'] if x[0] not in over] + [[k, y] for k, x in over.items() for y in (x if k in multi else [x])]
        return s.post(f['action'] or s.url, v, files)
    def login(s, role, user, pw): s.json('/pages/portal/api/auth.php', {'username': user, 'password': pw, 'portal': role}); return s

def signed(role, i=0): c = Client().login(role, *LOGINS[role][i]); ok(c.data.get('success'), f'{role} {i} can sign in', c.text); return c

def crawl(c, role):
    seen, todo = set(), [f'/{role}']
    while todo and len(seen) < 90:
        p = todo.pop(0); k = re.sub(r'=[^&]*', '=', p)
        if k in seen: continue
        seen.add(k); c.get(p); ok(c.code == 200, f'{role} page {p}', c.code)
        if 'text/html' not in (c.head.get('Content-Type') or ''): continue
        for u in re.findall(r'href="([^"#]+)"', c.text):
            u = urllib.parse.urljoin(c.url, html.unescape(u))
            if u.startswith(f'{BASE}/{role}') and 'login' not in u: todo.append(u[len(BASE):])
    return seen

guest = Client()
# 1. Access control
for p in ('/admin', '/admin/students', '/teacher/grades', '/student/fees', '/account', '/file?student=stu-demo-261001'):
    guest.get(p); ok('/login' in guest.url or guest.code in (401, 403), f'guest is kept out of {p}', guest.url)
for p in ('/includes/config.php', '/database/schema.sql', '/database/demo-logins.txt', '/tests/e2e.py', '/.git/HEAD', '/README.md'): ok(guest.get(p).code in (403, 404), f'{p} is private', guest.code)
admin, t1, t2, s1, s2, s3 = signed('admin'), signed('teacher', 0), signed('teacher', 1), signed('student', 0), signed('student', 1), signed('student', 2)
for who, c in (('student', s1), ('teacher', t1)):
    for p in ('/admin', '/admin/students', '/admin/results', '/admin/accounts', '/student' if who == 'teacher' else '/teacher/grades'):
        c.get(p); ok(c.code == 403 or not re.search(re.escape(p) + r'($|\?)', c.url), f'{who} is kept out of {p}', (c.code, c.url))
    c.post('/admin/accounts', {'action': 'create', 'role': 'admin', 'name': 'x', 'email': 'evil@x.test'}); ok('evil@x.test' not in admin.get('/admin/accounts?q=evil').text, f'{who} cannot create an admin')
ok(not Client().login('admin', *LOGINS['student'][0]).data.get('success'), 'student cannot sign in to the admin portal')
# 2. Forged request from another site
admin.post('/admin/exams', {'action': 'create', 'name': 'Forged', 'year': '2026'}, origin='https://evil.example'); ok(admin.code == 403, 'cross-site POST is refused', admin.code)
admin.post('/admin/exams', {'action': 'create', 'name': 'Forged', 'year': '2026'}, origin=None); ok('Forged' not in admin.get('/admin/exams').text, 'POST without an origin is refused')
# 3. Every page opens
with ThreadPoolExecutor() as ex:
    for role, n in [(r, ex.submit(crawl, c, r)) for r, c in (('admin', admin), ('teacher', t1), ('student', s1))]: print(role, len(n.result()), 'pages opened')
# 4. Admission: open the form, apply, approve, first sign-in
ses = f'{today.year}-{today.year + 1}'
admin.form('/admin/registration?settings=1', 'settings', {'status': 'open', 'session': ses, 'fee': '500', 'open_date': day(-1), 'close_date': day(30), 'bkash': '01712345678'})
tag = str(random.randrange(10**9, 10**10))
per = {'full_name_en': 'Test Applicant', 'full_name_bn': 'পরীক্ষা', 'dob': '2009-05-05', 'religion': 'Islam', 'birth_cert_num': '2009000' + tag, 'father_name': 'A <script>alert(1)</script>', 'mother_name': 'B', 'guardian_phone': '01712345678', 'email': 'a@example.com', 'present_address': 'Phulpur'}
page = guest.get('/apply/hsc').text; ok('bKash' in page and '01712345678' in page, 'admission form is open with the payment number')
subj = json.loads(re.search(r'=\s*(\{.*?"?optional.*?\});', page, re.S).group(1)) if re.search(r'=\s*(\{.*?"?optional.*?\});', page, re.S) else {}
def science(o):
    if isinstance(o, dict):
        for k, v in o.items():
            if k.lower() == 'science': return v
            r = science(v)
            if r: return r
sci = science(subj) or {}
opts, fourths = (sci.get('optional') or sci.get('optional_subjects') or []), (sci.get('fourth') or sci.get('fourth_subjects') or [])
ok(len(opts) >= 3, 'admission page lists science electives', page[page.find('optional') - 100:page.find('optional') + 300])
opts = opts[:3]; fourth = next((x for x in fourths if x not in opts), '')
aca = {'ssc_roll': '123456', 'ssc_reg': tag, 'ssc_board': 'Mymensingh', 'ssc_year': str(today.year), 'ssc_gpa': '5.00', 'ssc_group': 'Science', 'prev_institution': 'Phulpur High School', 'desired_group': 'Science', 'optional_subjects': opts, 'fourth_subject': fourth}
app = {'type': 'hsc', 'personal_data': json.dumps(per), 'academic_data': json.dumps(aca), 'payment_method': 'bKash', 'transaction_id': 'TX' + tag, 'amount_paid': '500', 'payment_date': day(0)}
docs = {'photo': ('p.jpg', JPG), 'certificate': ('c.pdf', PDF), 'birth_cert': ('b.pdf', PDF)}
def apply(d, f): guest.post('/api/registration-submit.php', d, f); return json.loads(guest.text) if guest.text.startswith('{') else {'raw': guest.text}
r = apply({**app, 'personal_data': json.dumps({**per, 'guardian_phone': '12', 'dob': '2025-01-01'})}, docs); ok({'guardian_phone', 'dob'} <= set(r.get('errors') or {}), 'bad admission fields are reported', r)
r = apply(app, {**docs, 'photo': ('evil.php.jpg', b'<?php echo 1;')}); ok(not r.get('success'), 'a script posing as a photo is refused', r)
r = apply(app, docs); ref = r.get('ref_number', ''); ok(ref, 'application is accepted', r)
r = apply(app, docs); ok(not r.get('success'), 'the same payment cannot be used twice', r)
ok('being reviewed' in guest.form('/apply/status', 'ref', {'ref': ref, 'dob': '2009-05-05'}).text, 'applicant sees the status')
ok('being reviewed' not in guest.form('/apply/status', 'ref', {'ref': ref, 'dob': '2009-05-06'}).text, 'status needs the right birth date')
admin.get(f'/admin/registration?ref={ref}'); ok('&lt;script&gt;alert(1)' in admin.text and '<script>alert(1)' not in admin.text, 'applicant text is escaped')
ok(admin.get(f'/file?reg={ref}&doc=certificate').raw == PDF, 'admin opens the certificate'); ok(t1.get(f'/file?reg={ref}&doc=certificate').code == 404, 'a teacher cannot open it')
slip = admin.form(f'/admin/registration?ref={ref}', 'approve', {}).text; codes = re.findall(r'<code>([^<]+)</code>', slip); ok(len(codes) >= 2, 'approval shows a login slip', slip[-600:])
if len(codes) >= 2:
    roll, pw = html.unescape(codes[0]), html.unescape(codes[1]); new = Client().login('student', roll, pw)
    ok(new.data.get('redirect', '').endswith('/account'), 'first sign-in asks for a new password', new.text); new.get('/student/fees'); ok(new.url.endswith('/account'), 'other pages wait until it is changed', new.url)
    fresh = 'quiet river ' + tag; new.form('/account', 'current', {'current': pw, 'new': fresh, 'confirm': fresh}); ok(new.url.endswith('/student'), 'new password is saved', new.url)
    ok(not Client().login('student', roll, pw).data.get('success'), 'the one-time password stops working')
    ok('admitted' in guest.form('/apply/status', 'ref', {'ref': ref, 'dob': '2009-05-05'}).text, 'applicant sees the approval')
# 5. Attendance
t1.get('/teacher/attendance'); stu = re.findall(r'name="s\[([^\]]+)\]"', t1.text); ok(stu, 'teacher sees a class list')
if stu:
    cls = 'hsc-science|xi|A'; q = urllib.parse.urlencode({'class': cls, 'date': day(0), 'period': 8})
    t1.post(f'/teacher/attendance?{q}', {'s[stu-demo-261001]': 'absent'}); ok('1 absent' in t1.text, 'attendance is saved', t1.url)
    t1.post(f'/teacher/attendance?{q}', {}); ok(' 0 absent' in t1.text, 'attendance can be corrected')
    t1.post('/teacher/attendance?' + urllib.parse.urlencode({'class': cls, 'date': day(-30), 'period': 8}), {}); ok('last 7 days' in t1.text, 'old attendance is closed')
# 6. Marks to result
admin.form('/admin/exams', 'create', {'name': 'E2E ' + tag, 'year': str(today.year), 'class_year': 'xi'})
t1.get('/teacher/grades'); exam = re.search(r'value="(\d+)"[^>]*>E2E ' + tag, t1.text); ok(exam, 'teacher sees the new exam'); exam = exam and exam.group(1)
if exam:
    mine = re.findall(r'<select id="f_subject".*?</select>', t1.text, re.S)[0]; aid = re.findall(r'value="(\d+)"', mine)[0]; url = f'/teacher/grades?exam={exam}&subject={aid}'
    ids = re.findall(r'name="m\[([^\]]+)\]"', t1.get(url).text); ok('stu-demo-261001' in ids, 'marks sheet lists the class', ids)
    t1.post(url, {'full': '100', 'm[stu-demo-261001]': '140', 'do': 'draft'}); ok('between 0 and 100' in t1.text, 'an impossible mark is refused')
    t1.post(url, {'full': '100', **{f'm[{i}]': '72' for i in ids}, 'do': 'submit'}); ok('locked' in t1.text, 'marks are submitted')
    t1.post(url, {'full': '100', 'm[stu-demo-261001]': '99', 'do': 'draft'}); ok('are submitted and locked' in t1.text, 'submitted marks are locked')
    t2.post(url, {'full': '100', 'm[stu-demo-261001]': '99', 'do': 'draft'}); ok('Choose an exam and a subject' in t2.text, "a teacher cannot open another teacher's marks")
    s1.get(f'/student/exams?result={exam}'); ok('Marksheet: ' not in s1.text, 'result is hidden before release')
    look = {'exam': exam, 'roll': '261001', 'regno': '2026100177'}
    ok('Marksheet: ' not in guest.post('/results', look).text, 'public result is hidden before release')
    admin.form(f'/admin/results?exam={exam}&program=hsc-science', 'release', {}); ok('Marksheet: E2E' in s1.get(f'/student/exams?result={exam}').text, 'result is shown after release')
    ok('Marksheet: E2E' in guest.post('/results', look).text, 'public result works with roll and registration'); ok('Marksheet: ' not in guest.post('/results', {**look, 'regno': '1'}).text, 'public result needs the registration number')
    admin.form(f'/admin/results?exam={exam}&program=hsc-science', 'withdraw', {}); ok('Marksheet: ' not in s1.get(f'/student/exams?result={exam}').text, 'a withdrawn result is hidden')
    admin.form('/admin/exams', 'create', {'name': 'x', 'year': ''}); ok(True, 'exam form handles an empty year')
# 7. Leave, fees
off = random.randrange(8, 85)   # a second run must not overlap the first request
s1.form('/student/leave', 'from', {'from': day(off), 'to': day(off), 'reason': 'Sick ' + tag}); ok('Sick ' + tag in s1.text, 'leave request is sent')
ok('Sick ' + tag in admin.get('/admin/leave').text, 'admin sees the request'); ok('Sick ' + tag not in s2.get('/student/leave').text, 'another student does not')
admin.form('/admin/fees', 'charge', {'title': 'Lab ' + tag, 'amount': '300', 'due': day(10), 'class': '', 'roll': '261001'}); ok('Lab ' + tag in s1.get('/student/fees').text, 'student sees the new fee'); ok('Lab ' + tag not in s2.get('/student/fees').text, 'only that student is charged')
fee = re.search(r'\?receipt=\d+', admin.get('/admin/fees?' + urllib.parse.urlencode({'q': 'Lab ' + tag})).text); ok(fee, 'admin finds the unpaid fee')
if fee: admin.form('/admin/fees' + fee.group(), 'pay', {'method': 'Cash', 'paid_at': day(0)})
rec = re.findall(r'receipt=(\d+)', s1.get('/student/fees').text); ok(rec, 'paid fee has a receipt'); 
if rec: ok('Payment receipt' in s1.get(f'/student/fees?receipt={max(rec, key=int)}').text, 'receipt opens'); ok('Payment receipt no' not in s2.get(f'/student/fees?receipt={max(rec, key=int)}').text, "another student cannot open it")
# 8. Materials and handed-in work
t1.get('/teacher/materials'); f = Forms(); f.feed(t1.text); sub = [o for o in next((x for x in f.forms if ['action', 'create'] in x['v']), {'opts': {'subject': ['']}})['opts']['subject'] if o][0]
t1.form('/teacher/materials', 'create', {'subject': sub, 'year': 'xi', 'section': '', 'kind': 'assignment', 'title': 'Task ' + tag, 'body': '<img src=x onerror=alert(1)>', 'due': day(3)}, {'file': ('n.pdf', PDF)}); ok('Task ' + tag in t1.text, 'assignment is published')
t1.form('/teacher/materials', 'create', {'subject': sub, 'year': 'xi', 'section': '', 'kind': 'material', 'title': 'Bad ' + tag, 'body': '', 'due': ''}, {'file': ('shell.php', b'<?php system($_GET[1]);')}); ok('>Bad ' + tag not in t1.get('/teacher/materials').text, 'a script upload is refused')
s1.get('/student/materials'); ok('Task ' + tag in s1.text and '<img src=x' not in s1.text, 'student sees it, with text escaped'); ok('Task ' + tag not in s3.get('/student/materials').text, 'another class does not')
mats = [int(x) for x in re.findall(r'file\?material=(\d+)', s1.text)]; ok(mats, 'attachment is linked')
if mats:
    m = max(mats); ok(s1.get(f'/file?material={m}').raw == PDF, 'student opens the attachment'); ok(s3.get(f'/file?material={m}').code == 404, 'another class cannot open it')
    s1.post('/student/materials', {'id': m, 'note': 'My answer'}, {'file': ('a.pdf', PDF)}); subs = re.findall(r'file\?submission=(\d+)', t1.get(f'/teacher/materials?id={m}').text); ok(subs, 'teacher receives the work', s1.text[-900:])
    if subs: ok(s2.get(f'/file?submission={subs[0]}').code == 404, "a student cannot open another student's work"); t1.form(f'/teacher/materials?id={m}', 'review', {'mark': '9/10', 'feedback': 'Good'}); ok('9/10' in s1.get('/student/materials').text, 'student sees the mark')
# 9. Notices and messages
admin.get('/admin/announcement?edit=new'); f = Forms(); f.feed(admin.text); aud = next((x['opts'].get('audience', []) for x in f.forms if ['action', 'save'] in x['v']), []); ok('teachers' in aud or 'teacher' in aud, 'notice form offers audiences', aud)
for a in aud: admin.form('/admin/announcement?edit=new', 'save', {'title': f'N-{a}-{tag}', 'body': 'Text <b>x</b>', 'audience': a, 'published': '1', 'date': day(0)})
pub, tn, sn = guest.get('/announcement').text, t1.get('/teacher/notices').text, s1.get('/student/notices').text
for a in aud:
    n = f'N-{a}-{tag}'; teach, stud = a.startswith('teacher'), a.startswith('student'); ok((n in pub) == (not teach and not stud), f'public site and notice for {a}'); ok((n in tn) == (not stud), f'teachers and notice for {a}'); ok((n in sn) == (not teach), f'students and notice for {a}')
guest.json('/api/contact-submit.php', {'name': 'V', 'email': 'v@example.com', 'subject': 'other', 'message': 'Hello ' + tag}); ok('Hello ' + tag in admin.get('/admin/contact-messages').text, 'contact message reaches the office', guest.text)
# 10. Student records
admin.form('/admin/students?edit=new', 'save', {'name': 'Zed <i>', 'roll': 'T' + tag, 'class': 'hsc-science|xi'}); ok('Zed &lt;i&gt;' in admin.text and 'Saved' in admin.text, 'admin adds a student', admin.url); sid = urllib.parse.parse_qs(urllib.parse.urlparse(admin.url).query).get('id', [''])[0]
admin.form('/admin/students?edit=new', 'save', {'name': 'Dup', 'roll': 'T' + tag, 'class': 'hsc-science|xi'}); ok('belongs to another student' in admin.text, 'a roll cannot be used twice')
admin.form(f'/admin/students?edit={sid}', 'save', {'phone': '123'}); ok('Check the Phone' in admin.text, 'a wrong phone number is refused')
admin.post('/admin/students', {'action': 'import'}, {'csv': ('s.csv', f'roll,name,programme,year\nC{tag},Csv One,hsc-science,xi\nD{tag},Csv Two,nope,xi\n'.encode())}); ok('Row 3' in admin.text and 'Csv One' not in admin.get(f'/admin/students?q=C{tag}').text, 'a file with a bad row imports nothing')
admin.post('/admin/students', {'action': 'import'}, {'csv': ('s.csv', f'roll,name,programme,year\nC{tag},Csv One,hsc-science,xi\n'.encode())}); ok('1 students imported' in admin.text, 'a clean file imports')
admin.form(f'/admin/students?id={sid}', 'delete', {}); ok('No students match' in admin.get(f'/admin/students?q=T{tag}').text, 'admin deletes a student')
admin.post('/admin/students', {'action': 'delete', 'sid': 'stu-demo-261001'}); ok('must keep' in admin.text, 'a student with results is kept')
# 11. Password guessing, last because it locks this login for 15 minutes
bad = [Client().login('student', LOGINS['student'][3][0], 'wrong') for _ in range(7)]; ok(bad[-1].code == 429, 'repeated wrong passwords are blocked', bad[-1].code)
s1.post('/logout', {}); s1.get('/student'); ok('/login' in s1.url, 'sign out works', s1.url)
print(f'{count - len(fails)} of {count} checks passed'); sys.exit(bool(fails))
