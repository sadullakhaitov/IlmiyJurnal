#!/usr/bin/env python3
"""
IlmiyJurnal uchun to'liq jarayon testi (end-to-end).

Ishga tushirish (o'rnatilgan, toza sayt kerak):
    php -S 127.0.0.1:8080 index.php
    python3 tests/e2e_smoke.py http://127.0.0.1:8080 admin@test.uz secret123

Tekshiriladi: ochiq sahifalar (3 tilda), ro'yxatdan o'tish, maqola yuborish, taqrizchi tayinlash,
taqriz, qaror, to'lov cheki, admin tasdig'i, nashr, ochiq maqola sahifasi, PDF, qidiruv, sitemap,
huquqlar (begona foydalanuvchi boshqaning maqolasini ko'ra olmasligi).
"""
import re
import sys
import time

import requests

BASE = sys.argv[1].rstrip('/') if len(sys.argv) > 1 else 'http://127.0.0.1:8080'
ADMIN_EMAIL = sys.argv[2] if len(sys.argv) > 2 else 'admin@test.uz'
ADMIN_PASS = sys.argv[3] if len(sys.argv) > 3 else 'secret123'
RUN = str(int(time.time()))

PDF = b'%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj 2 0 obj<</Type/Pages/Kids[]/Count 0>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n'
DOCX = b'PK\x03\x04 fake docx content for testing'

passed = 0


def ok(cond, msg):
    global passed
    if not cond:
        print('FAIL:', msg)
        sys.exit(1)
    passed += 1
    print('  ok -', msg)


def csrf(html):
    m = re.search(r'name="_csrf" value="([^"]+)"', html)
    assert m, 'csrf token not found'
    return m.group(1)


class Client:
    def __init__(self):
        self.s = requests.Session()

    def get(self, path, **kw):
        return self.s.get(BASE + path, allow_redirects=kw.pop('follow', True), **kw)

    def post(self, path, data=None, files=None, page=None, follow=True):
        """CSRF tokenni `page` sahifasidan (yoki shu manzildan) olib POST yuboradi."""
        html = self.get(page or path).text
        data = dict(data or {})
        data['_csrf'] = csrf(html)
        return self.s.post(BASE + path, data=data, files=files, allow_redirects=follow)

    def login(self, email, password):
        r = self.post('/uz/login', {'email': email, 'password': password})
        ok('/uz/dashboard' in r.url, f'login {email}')
        return self


def register(name, email):
    c = Client()
    r = c.post('/uz/register', {
        'name': name, 'email': email, 'password': 'password1', 'password_confirm': 'password1',
        'affiliation': 'Buxoro davlat universiteti', 'agree': '1',
    })
    ok('/uz/dashboard' in r.url, f'register {email}')
    return c


print('1. Ochiq sahifalar')
anon = Client()
r = anon.get('/', follow=False)
ok(r.status_code == 302 and r.headers['Location'].endswith('/uz/'), 'root redirects to /uz/')
for lang in ('uz', 'ru', 'en'):
    for path in ('/', '/journals', '/services', '/search?q=test', '/page/about', '/page/author-guidelines', '/login', '/register'):
        r = anon.get(f'/{lang}{path}')
        ok(r.status_code == 200 and '</html>' in r.text, f'GET /{lang}{path}')
home = anon.get('/uz/').text
journal_slugs = re.findall(r'href="/uz/journal/([a-z0-9-]+)"', home)
ok(len(journal_slugs) > 0, 'home lists journals')
slug = journal_slugs[0]
for sub in ('', '/archive', '/info/about', '/info/guidelines', '/info/board'):
    ok(anon.get(f'/uz/journal/{slug}{sub}').status_code == 200, f'journal page {sub or "/"}')
ok(anon.get('/uz/journal/nope').status_code == 404, '404 for unknown journal')
ok(anon.get('/sitemap.xml').status_code == 200, 'sitemap.xml')
ok('Sitemap:' in anon.get('/robots.txt').text, 'robots.txt')
ok(anon.get('/app/bootstrap.php').status_code == 403, 'app/ is not web-accessible')
ok(anon.get('/storage/db/ilmiyjurnal.sqlite').status_code == 403, 'database is not web-accessible')
r = anon.get('/uz/dashboard', follow=False)
ok(r.status_code == 302 and '/login' in r.headers['Location'], 'dashboard requires login')
r = anon.s.post(BASE + '/uz/login', data={'email': 'x', 'password': 'y'})
ok(r.status_code == 403 and 'Sessiya muddati' in r.text, 'POST without CSRF is rejected')

print('2. Admin: jurnalga to\'lov belgilash, taqrizchi roli')
admin = Client().login(ADMIN_EMAIL, ADMIN_PASS)
ok(admin.get('/uz/admin').status_code == 200, 'admin dashboard')
for p in ('/uz/admin/journals', '/uz/admin/issues', '/uz/admin/users', '/uz/admin/payments', '/uz/admin/orders',
          '/uz/admin/services', '/uz/admin/pages', '/uz/admin/settings', '/uz/editor', '/uz/admin/journals/new',
          '/uz/admin/issues/new', '/uz/admin/services/new', '/uz/admin/pages/new'):
    ok(admin.get(p).status_code == 200, f'admin GET {p}')
jpage = admin.get('/uz/admin/journals').text
jid = re.search(r'href="/uz/admin/journals/(\d+)"', jpage).group(1)
form = admin.get(f'/uz/admin/journals/{jid}').text
fields = dict(re.findall(r'<input name="([a-z_]+)" value="([^"]*)"', form))
fields.update({k: v for k, v in re.findall(r'<input type="(?:text|number)"[^>]*name="([a-z_]+)" value="([^"]*)"', form)})
for name, val in re.findall(r'<textarea name="([a-z_]+)"[^>]*>(.*?)</textarea>', form, re.S):
    fields[name] = val.replace('&lt;', '<').replace('&gt;', '>').replace('&quot;', '"').replace('&#039;', "'").replace('&amp;', '&')
fields.update({'fee': '150000', 'active': '1', 'issn_print': '2181-0000'})
r = admin.post(f'/uz/admin/journals/{jid}', fields)
ok('/uz/admin/journals' in r.url and 'Saqlandi' in r.text, 'journal fee saved')

reviewer = register('Taqrizchi Test', f'reviewer{RUN}@test.uz')
author = register('Muallif Test', f'author{RUN}@test.uz')
stranger = register('Begona Test', f'stranger{RUN}@test.uz')
users = admin.get('/uz/admin/users', params={'q': f'reviewer{RUN}'}).text
rid = re.search(r'href="/uz/admin/users/(\d+)"', users).group(1)
r = admin.post(f'/uz/admin/users/{rid}', {'name': 'Taqrizchi Test', 'is_reviewer': '1', 'active': '1'})
ok('Saqlandi' in r.text, 'reviewer role granted')

print('3. Muallif: maqola yuborish')
r = author.post('/uz/submit', {
    'journal_id': jid, 'language': 'uz',
    'title': f'Buxoro vohasida suv resurslaridan foydalanish samaradorligi {RUN}',
    'title_en': 'Efficiency of water use in the Bukhara oasis',
    'abstract': 'Ushbu maqolada Buxoro vohasida suv resurslaridan oqilona foydalanish masalalari tahlil qilinadi. ' * 2,
    'abstract_en': 'This article analyses water resource management in the Bukhara oasis.',
    'keywords': 'suv resurslari, irrigatsiya, Buxoro', 'keywords_en': 'water, irrigation, Bukhara',
    'author_name[]': ['Muallif Test', 'Hammuallif Ikkinchi'],
    'author_affiliation[]': ['BuxDU', 'BuxDU'], 'author_email[]': ['', ''], 'author_orcid[]': ['', ''],
    'agree': '1',
}, files={'manuscript': ('maqola.docx', DOCX, 'application/octet-stream')})
m = re.search(r'/uz/submission/(\d+)$', r.url)
ok(m is not None, 'submission created')
sid = m.group(1)
ok('Yangi' in r.text, 'status is New')
ok(stranger.get(f'/uz/submission/{sid}').status_code == 403, 'stranger cannot view submission')
file_id = re.search(r'href="/uz/file/(\d+)"', r.text).group(1)
ok(author.get(f'/uz/file/{file_id}').content == DOCX, 'author downloads own file')
ok(stranger.get(f'/uz/file/{file_id}').status_code == 403, 'stranger cannot download file')
r = author.post('/uz/submit', {'journal_id': jid, 'title': 'x'}, files={'manuscript': ('bad.exe', b'MZ', 'application/octet-stream')})
ok('Sarlavhani kiriting' in r.text, 'validation errors shown')

print('4. Muharrir: taqrizchi tayinlash')
page = admin.get(f'/uz/submission/{sid}').text
ok('Taqrizchi Test' in page, 'reviewer listed for editor')
r = admin.post(f'/uz/submission/{sid}/assign', {'reviewer_id': rid, 'due_date': '2030-01-01'}, page=f'/uz/submission/{sid}')
ok('Taqrizda' in r.text, 'status Under review')

print('5. Taqrizchi: taqriz')
rv = reviewer.get('/uz/reviews').text
review_id = re.search(r'href="/uz/review/(\d+)"', rv).group(1)
rpage = reviewer.get(f'/uz/review/{review_id}').text
ok('Muallif Test' not in rpage, 'blind review: author name hidden from reviewer')
ok(reviewer.get(f'/uz/file/{file_id}').status_code == 200, 'reviewer downloads manuscript')
r = reviewer.post(f'/uz/review/{review_id}', {
    'recommendation': 'minor', 'comments_author': 'Maqola dolzarb, lekin adabiyotlar ro\'yxatini kengaytirish kerak.',
    'comments_editor': 'Nashrga tavsiya etaman.',
})
ok('Rahmat' in r.text, 'review submitted')

print('6. Muharrir: tuzatishga qaytarish -> muallif tuzatadi -> qabul')
r = admin.post(f'/uz/submission/{sid}/decision', {'decision': 'revision', 'note': 'Taqrizchi izohlarini inobatga oling.'}, page=f'/uz/submission/{sid}')
ok('Tuzatish kerak' in r.text, 'status Revision')
apage = author.get(f'/uz/submission/{sid}').text
ok('adabiyotlar ro' in apage and 'Taqrizchi Test' not in apage, 'author sees review comments but not reviewer name')
ok('Nashrga tavsiya etaman' not in apage, 'confidential editor comment hidden from author')
r = author.post(f'/uz/submission/{sid}/revision', {'note': 'Tuzatildi'}, files={'revision': ('v2.pdf', PDF, 'application/pdf')}, page=f'/uz/submission/{sid}')
ok('Tahrirlangan variant yuborildi' in r.text, 'revision uploaded')
r = admin.post(f'/uz/submission/{sid}/decision', {'decision': 'accepted', 'note': 'Qabul qilindi'}, page=f'/uz/submission/{sid}')
ok('Qabul qilindi' in r.text, 'status Accepted')
ok('To\'lov kutilmoqda' in r.text or 'To&#039;lov kutilmoqda' in r.text, 'payment awaiting created')

print('7. To\'lov: chek yuklash va admin tasdig\'i')
pp = author.get('/uz/payments').text
pay_id = re.search(r'action="/uz/payment/(\d+)/receipt"', pp).group(1)
r = author.post(f'/uz/payment/{pay_id}/receipt', {'note': 'Click orqali'}, files={'receipt': ('chek.pdf', PDF, 'application/pdf')}, page='/uz/payments')
ok('Chek yuborildi' in r.text, 'receipt uploaded')
ok(stranger.get(f'/uz/payment/{pay_id}/receipt').status_code == 404, 'stranger cannot view receipt')
r = admin.post(f'/uz/admin/payments/{pay_id}', {'status': 'paid', 'note': 'OK'}, page='/uz/admin/payments')
ok('Saqlandi' in r.text, 'payment confirmed by admin')

print('8. Nashr')
issues = admin.get(f'/uz/submission/{sid}').text
issue_id = re.search(r'<select name="issue_id" required>\s*<option value="(\d+)"', issues).group(1)
r = admin.post(f'/uz/submission/{sid}/publish', {'issue_id': issue_id, 'publish_issue': '1', 'pages': '10-18', 'doi': '10.1234/buxdu.' + RUN},
               files={'final_file': ('final.pdf', PDF, 'application/pdf')}, page=f'/uz/submission/{sid}')
ok('Maqola chop etildi' in r.text, 'article published')

print('9. Ochiq maqola sahifasi')
art = anon.get(f'/uz/article/{sid}')
ok(art.status_code == 200, 'public article page')
ok('citation_title' in art.text and 'citation_pdf_url' in art.text and 'citation_doi' in art.text, 'Google Scholar meta tags')
ok('Hammuallif Ikkinchi' in art.text, 'co-author shown')
pdf = anon.get(f'/uz/article/{sid}/pdf')
ok(pdf.status_code == 200 and pdf.content.startswith(b'%PDF'), 'public PDF download')
ok(RUN in anon.get('/uz/search', params={'q': RUN}).text, 'search finds article')
ok(f'/article/{sid}' in anon.get('/sitemap.xml').text, 'sitemap contains article')
ok(f'/article/{sid}' in anon.get('/ru/').text, 'home shows latest article')
ok(anon.get(f'/en/journal/{slug}').status_code == 200, 'journal page (en)')

print('10. Xizmat buyurtmasi')
r = author.post('/uz/services/plagiarism/order', {'details': 'Maqolani plagiatga tekshirib bering'}, page='/uz/services/plagiarism/order')
ok('/uz/payments' in r.url and 'qabul qilindi' in r.text, 'service order created with payment')
ok('Plagiatga tekshirish' in admin.get('/uz/admin/orders').text, 'admin sees order')

print('11. Bildirishnomalar')
n = author.get('/uz/notifications').text
ok('chop etildi' in n, 'author notified about publication')

print('12. Tuzatilgan xatolar (regressiya)')
r = author.post('/uz/submit', {
    'journal_id': jid, 'language': 'uz', 'title': f'Ikkinchi maqola {RUN}',
    'abstract': 'Ikkinchi bosqich taqrizini tekshirish uchun yuborilgan sinov maqolasi annotatsiyasi. ' * 2,
    'keywords': 'sinov', 'author_name[]': ['Muallif Test'], 'agree': '1',
}, files={'manuscript': ('Muallif_Test_maqola.pdf', PDF, 'application/pdf')})
sid2 = re.search(r'/uz/submission/(\d+)$', r.url).group(1)
fid2 = re.search(r'href="/uz/file/(\d+)"', r.text).group(1)
admin.post(f'/uz/submission/{sid2}/assign', {'reviewer_id': rid}, page=f'/uz/submission/{sid2}')
cd = reviewer.get(f'/uz/file/{fid2}').headers.get('Content-Disposition', '')
ok('Muallif_Test' not in cd, 'blind review: original file name hidden from reviewer')
ok('Muallif_Test' in author.get(f'/uz/file/{fid2}').headers.get('Content-Disposition', ''), 'author still gets original file name')
rev2 = max(map(int, re.findall(r'href="/uz/review/(\d+)"', reviewer.get('/uz/reviews').text)))
reviewer.post(f'/uz/review/{rev2}', {'recommendation': 'major', 'comments_author': 'Jiddiy tuzatishlar kerak, metodikani yoritib bering.'})
admin.post(f'/uz/submission/{sid2}/decision', {'decision': 'revision'}, page=f'/uz/submission/{sid2}')
author.post(f'/uz/submission/{sid2}/revision', {'note': 'v2'}, files={'revision': ('v2.pdf', PDF, 'application/pdf')}, page=f'/uz/submission/{sid2}')
r = admin.post(f'/uz/submission/{sid2}/assign', {'reviewer_id': rid}, page=f'/uz/submission/{sid2}')
ok('allaqachon' not in r.text and 'Taqrizda' in r.text, 'same reviewer can be assigned again after revision')
rev3 = max(map(int, re.findall(r'href="/uz/review/(\d+)"', reviewer.get('/uz/reviews').text)))
ok(rev3 > rev2, 'second-round review created')
admin.post(f'/uz/submission/{sid2}/decision', {'decision': 'rejected'}, page=f'/uz/submission/{sid2}')
ok('name="recommendation"' not in reviewer.get(f'/uz/review/{rev3}').text, 'pending review cancelled when submission rejected')

users = admin.get('/uz/admin/users', params={'q': f'stranger{RUN}'}).text
eid = re.search(r'href="/uz/admin/users/(\d+)"', users).group(1)
admin.post(f'/uz/admin/users/{eid}', {'name': 'Begona Test', 'is_editor': '1', 'active': '1', 'journals[]': [jid]})
r = stranger.post('/uz/submit', {
    'journal_id': jid, 'language': 'uz', 'title': f'Muharrirning o\'z maqolasi {RUN}',
    'abstract': 'Muharrir o\'z maqolasi bo\'yicha qaror chiqara olmasligini tekshiruvchi sinov annotatsiyasi.',
    'keywords': 'sinov', 'author_name[]': ['Begona Test'], 'agree': '1',
}, files={'manuscript': ('m.pdf', PDF, 'application/pdf')})
sid3 = re.search(r'/uz/submission/(\d+)$', r.url).group(1)
ok('name="decision"' not in r.text, 'editor sees no decision form on own submission')
r = stranger.post(f'/uz/submission/{sid3}/decision', {'decision': 'accepted'}, page=f'/uz/submission/{sid3}')
ok(r.status_code == 403, 'editor cannot decide own submission')

r = admin.post('/uz/admin/pages/new', {
    'title_uz': f'XSS sinov {RUN}', 'slug': f'xss-{RUN}', 'in_footer': '1', 'sort': '0',
    'body_uz': '<p>Matn</p><a href="https://buxdu.uz">BuxDU</a><a href="jav&#x61;script:alert(1)">x</a><img src=x onerror=alert(2)>'
               '<meta http-equiv="refresh" content="0;url=https://evil.example"><svg/onload=alert(1)>',
}, page='/uz/admin/pages/new')
pg = anon.get(f'/uz/page/xss-{RUN}')
body = pg.text.split('class="prose"', 1)[1].split('</div>', 1)[0]
ok('<p>Matn</p>' in body and 'href="https://buxdu.uz"' in body, 'safe HTML kept')
ok('onload' not in body and 'onerror' not in body and 'javascript' not in body.lower() and 'refresh' not in body, 'dangerous HTML removed')
ok("script-src 'self'" in pg.headers.get('Content-Security-Policy', ''), 'Content-Security-Policy header')

for i in range(10):
    Client().post('/uz/login', {'email': f'stranger{RUN}@test.uz', 'password': f'wrong{i}'})
r = Client().post('/uz/login', {'email': f'stranger{RUN}@test.uz', 'password': 'password1'})
ok('/uz/dashboard' not in r.url and 'Juda ko' in r.text, 'login throttled across fresh sessions')

print(f'\nHAMMASI O\'TDI: {passed} ta tekshiruv')
