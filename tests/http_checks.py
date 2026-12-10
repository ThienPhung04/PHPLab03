"""Run against localhost using isolated cookie jars and uniquely named test users.

Requires Python standard library, local PHP PDO runtime and the configured test DBs.
Only records belonging to users created by this run are cleaned up.
"""
from pathlib import Path
import html
import http.cookiejar
import json
import mimetypes
import re
import subprocess
import sys
import urllib.error
import urllib.parse
import urllib.request
import uuid

ROOT = Path(__file__).resolve().parents[1]
BASE = (sys.argv[1] if len(sys.argv) > 1 else 'http://localhost/PHPLab03/').rstrip('/') + '/'
PHP = 'C:/xampp/php/php.exe'
DEPLOY = Path('C:/xampp/htdocs/PHPLab03')
RUN = 'qa' + uuid.uuid4().hex[:9]
RESULTS = []
CREATED = []


class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        return None


class Client:
    def __init__(self, app):
        self.app = app
        self.cookies = http.cookiejar.CookieJar()
        self.opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(self.cookies), NoRedirect())

    def request(self, path='', data=None, files=None, method=None):
        headers = {}
        body = None
        if files:
            boundary = 'Lab03' + uuid.uuid4().hex
            chunks = []
            for key, value in (data or {}).items():
                chunks.append(f'--{boundary}\r\nContent-Disposition: form-data; name="{key}"\r\n\r\n{value}\r\n'.encode())
            for key, (name, content, mime) in files.items():
                chunks.append(f'--{boundary}\r\nContent-Disposition: form-data; name="{key}"; filename="{name}"\r\nContent-Type: {mime}\r\n\r\n'.encode() + content + b'\r\n')
            chunks.append(f'--{boundary}--\r\n'.encode())
            body = b''.join(chunks)
            headers['Content-Type'] = 'multipart/form-data; boundary=' + boundary
        elif data is not None:
            body = urllib.parse.urlencode(data).encode()
        req = urllib.request.Request(BASE + self.app + '/' + path, data=body, headers=headers, method=method)
        try:
            response = self.opener.open(req, timeout=15)
        except urllib.error.HTTPError as error:
            response = error
        text = response.read().decode('utf-8', errors='replace')
        assert not any(s in text for s in ['Warning:', 'Fatal error:', 'Parse error:', 'Notice:', 'Uncaught ']), (path, text[:500])
        return response.code, response.headers, text

    def token(self, path='index.php'):
        text = self.request(path)[2]
        match = re.search(r'name="csrf_token" value="([^"]+)"', text)
        assert match, (path, text[:200])
        return html.unescape(match[1])

    def login(self, username, password):
        before = {c.name: c.value for c in self.cookies}
        result = self.request('login.php', {'csrf_token': self.token('login.php'), 'username': username, 'password': password})
        assert result[0] == 303, result
        after = {c.name: c.value for c in self.cookies}
        check(self.app + ' regenerate session ID', True, before != after)
        return result


def check(name, expected, actual):
    assert expected == actual, (name, expected, actual)
    RESULTS.append({'test': name, 'expected': expected, 'actual': actual, 'result': 'PASS'})
    print('PASS ' + name, flush=True)


def db(app, sql, values=()):
    code = ('$c=require $argv[1];$d=$c["db"];'
            '$p=new PDO("mysql:host={$d[\'host\']};port={$d[\'port\']};dbname={$d[\'name\']};charset=utf8mb4",$d["user"],$d["pass"],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);'
            '$s=$p->prepare($argv[2]);$s->execute(json_decode($argv[3],true));echo json_encode($s->columnCount() ? $s->fetchAll() : []);')
    result = subprocess.check_output([PHP, '-r', code, str(ROOT / app / 'config.php'), sql, json.dumps(list(values))])
    return json.loads(result)


def account(app, suffix):
    username = RUN + suffix
    client = Client(app)
    token = client.token('register.php')
    data = {'csrf_token': token, 'username': username, 'email': username + '@example.com',
            'full_name': 'Người kiểm thử ' + suffix, 'password': 'TestPass@123', 'password_confirm': 'TestPass@123', 'role': 'admin'}
    check(app + ' register success', 303, client.request('register.php', data)[0])
    row = db(app, 'SELECT * FROM users WHERE username = ?', [username])[0]
    CREATED.append((app, row['id']))
    check(app + ' role injection ignored', 'user', row['role'])
    check(app + ' password is hash', True, row['password_hash'].startswith('$2y$'))
    client.login(username, 'TestPass@123')
    return client, row


PNG = (ROOT / 'sample-images/electronics.png').read_bytes()
WEBP = (ROOT / 'sample-images/valid.webp').read_bytes()
PHOTO = {'photo': ('sample.png', PNG, 'image/png')}
try:
    guest = Client('FoundIt')
    initial_open = len(db('FoundIt', "SELECT id FROM items WHERE status='open'"))
    listing = guest.request()[2]
    check('T01 default open / 8 per page', min(initial_open, 8), listing.count('class="item-card"'))
    check('T01 no returned cards', False, 'tag returned' in listing)
    check('T02 electronics and all status', len(db('FoundIt', "SELECT id FROM items WHERE category='electronics'")),
          guest.request('index.php?category=electronics&status=all')[2].count('class="item-card"'))
    query = urllib.parse.urlencode({'q': "' OR 1=1 -- ", 'status': 'all'})
    check('T03 SQL injection treated as text', 0, guest.request('index.php?' + query)[2].count('class="item-card"'))
    check('T04 invalid category/status fallback', min(initial_open, 8), guest.request('index.php?category=hack&status=zzz')[2].count('class="item-card"'))
    check('Array filters safe', 200, guest.request('index.php?q[]=x&category[]=x&status[]=x&page[]=1')[0])
    check('Paging preserved filter', True, 'status=all&amp;page=2' in guest.request('index.php?status=all')[2])
    check('Paging out of range clamped', 200, guest.request('index.php?page=99999')[0])
    for raw in ['999999', 'abc', '-1', '1%20OR%201=1']:
        check('T05 detail invalid ID ' + raw, 404, guest.request('item.php?id=' + raw)[0])
    check('T05 array ID', 404, guest.request('item.php?id[]=1')[0])
    check('T06 guest create redirects', 303, guest.request('item_create.php')[0])
    a, user_a = account('FoundIt', 'a')
    b, user_b = account('FoundIt', 'b')
    admin = Client('FoundIt'); admin.login('admin', 'Admin@123')
    token_a = a.token('item_create.php'); token_b = b.token('my_items.php')
    valid = {'csrf_token': token_a, 'title': RUN + ' Tai nghe kiểm thử', 'description': 'Mô tả đồ vật dùng để kiểm tra nghiệp vụ và phân quyền.',
             'category': 'electronics', 'location': 'Thư viện tầng 2', 'found_date': '2026-01-10'}
    invalid = {**valid, 'title': 'ab', 'category': '', 'found_date': '2099-01-01'}
    status, _, body = a.request('item_create.php', invalid, PHOTO)
    check('T07 invalid fields rejected', 422, status)
    check('T07 multiple field errors', True, 'Tiêu đề phải' in body and 'danh mục hợp lệ' in body and 'tương lai' in body)
    for date in ['2026-02-30', '2026-01-10\0bad']:
        check('Invalid real/calendar date', 422, a.request('item_create.php', {**valid, 'found_date': date}, PHOTO)[0])
    upload_dir = DEPLOY / 'FoundIt/uploads/items'
    before = set(upload_dir.iterdir())
    check('T08 missing required photo', 422, a.request('item_create.php', valid)[0])
    for name in ['shell.jpg', 'big-photo.jpg']:
        content = (ROOT / 'sample-images' / name).read_bytes()
        check('T08 reject ' + name, 422, a.request('item_create.php', valid, {'photo': (name, content, 'image/jpeg')})[0])
    check('T08 rejected uploads leave no files', before, set(upload_dir.iterdir()))
    status, headers, _ = a.request('item_create.php', {**valid, 'user_id': '1', 'status': 'returned'}, PHOTO)
    check('T09 create valid/PRG', 303, status)
    item_id = int(re.search(r'id=(\d+)', headers['Location'])[1])
    item = db('FoundIt', 'SELECT * FROM items WHERE id=?', [item_id])[0]
    check('T09 owner from session', user_a['id'], item['user_id'])
    check('New item always open', 'open', item['status'])
    check('Random filename', True, re.fullmatch(r'[0-9a-f]{32}\.png', item['photo']) is not None)
    check('Guest email private in HTML', False, user_a['email'] in guest.request('item.php?id=' + str(item_id))[2])
    check('Logged-in user sees contact email', True, user_a['email'] in b.request('item.php?id=' + str(item_id))[2])
    check('T10 other user GET edit', 403, b.request('item_edit.php?id=' + str(item_id))[0])
    check('Other user POST edit', 403, b.request('item_edit.php?id=' + str(item_id), {**valid, 'csrf_token': token_b})[0])
    for endpoint in ['item_delete.php', 'item_status.php']:
        check('T11 other user ' + endpoint, 403, b.request(endpoint, {'csrf_token': token_b, 'id': str(item_id), 'status': 'returned'})[0])
        check('T12 GET ' + endpoint, 405, a.request(endpoint + '?id=' + str(item_id))[0])
        check('T12 missing token ' + endpoint, 403, a.request(endpoint, {'id': str(item_id), 'status': 'returned'})[0])
    check('Forbidden requests do not mutate', item, db('FoundIt', 'SELECT * FROM items WHERE id=?', [item_id])[0])
    check('T13 mark returned', 303, a.request('item_status.php', {'csrf_token': token_a, 'id': str(item_id), 'status': 'returned'})[0])
    check('T13 DB status', 'returned', db('FoundIt', 'SELECT status FROM items WHERE id=?', [item_id])[0]['status'])
    check('T13 hidden from default open search', 0, guest.request('index.php?' + urllib.parse.urlencode({'q': RUN}))[2].count('class="item-card"'))
    check('Returned filter finds record', 1, guest.request('index.php?' + urllib.parse.urlencode({'q': RUN, 'status': 'returned'}))[2].count('class="item-card"'))
    old_photo = item['photo']
    edit_data = {**valid, 'title': RUN + ' Sửa tên tiếng Việt', 'user_id': str(user_b['id'])}
    check('Owner edit with replacement photo', 303, a.request('item_edit.php?id=' + str(item_id), edit_data, {'photo': ('new.webp', WEBP, 'image/webp')})[0])
    updated = db('FoundIt', 'SELECT * FROM items WHERE id=?', [item_id])[0]
    check('Edit cannot change owner', user_a['id'], updated['user_id'])
    check('Old image removed after edit', False, (upload_dir / old_photo).exists())
    check('New image exists', True, (upload_dir / updated['photo']).is_file())
    check('Owner edit can retain image', 303, a.request('item_edit.php?id=' + str(item_id), edit_data)[0])
    check('Invalid edit keeps record/photo', 422, a.request('item_edit.php?id=' + str(item_id), {**edit_data, 'title': 'x'}, PHOTO)[0])
    check('Image preserved on invalid edit', updated['photo'], db('FoundIt', 'SELECT photo FROM items WHERE id=?', [item_id])[0]['photo'])
    check('T15 normal user admin gate', 403, a.request('admin_users.php')[0])
    admin_token = admin.token('admin_users.php')
    check('Admin cannot change own role', 422, admin.request('admin_users.php', {'csrf_token': admin_token, 'id': '1', 'role': 'user'})[0])
    check('Admin promote user', 303, admin.request('admin_users.php', {'csrf_token': admin_token, 'id': str(user_b['id']), 'role': 'admin'})[0])
    check('Role promotion effective without relogin', 200, b.request('admin_users.php')[0])
    admin.request('admin_users.php', {'csrf_token': admin_token, 'id': str(user_b['id']), 'role': 'user'})
    check('Role demotion effective without relogin', 403, b.request('admin_users.php')[0])
    check('T14 admin deletes other user item', 303, admin.request('item_delete.php', {'csrf_token': admin_token, 'id': str(item_id)})[0])
    check('T14 deleted from database', [], db('FoundIt', 'SELECT id FROM items WHERE id=?', [item_id]))
    check('T14 image deleted', False, (upload_dir / updated['photo']).exists())
    admin_before = db('FoundIt', 'SELECT full_name FROM users WHERE id=1')[0]
    check('Profile update own user/avatar', 303, a.request('profile.php', {'csrf_token': token_a, 'full_name': 'Tên mới kiểm thử', 'id': '1'}, {'avatar': ('avatar.png', PNG, 'image/png')})[0])
    check('Profile forged ID ignored', admin_before, db('FoundIt', 'SELECT full_name FROM users WHERE id=1')[0])
    avatar = db('FoundIt', 'SELECT avatar FROM users WHERE id=?', [user_a['id']])[0]['avatar']
    check('Avatar stored under random name', True, re.fullmatch(r'[0-9a-f]{32}\.png', avatar) is not None)
    check('My items not another user list', False, 'admin@foundit.local' in a.request('my_items.php')[2])
    check('Logout GET rejected', 405, a.request('logout.php')[0])
    check('Logout requires CSRF', 403, a.request('logout.php', {})[0])
    check('Logout POST success', 303, a.request('logout.php', {'csrf_token': token_a})[0])
    check('After logout profile redirects', 303, a.request('profile.php')[0])
    mini_guest = Client('MiniShop')
    check('MiniShop initial 6 cards', 6, mini_guest.request()[2].count('class="card"'))
    check('MiniShop q chuot', 1, mini_guest.request('index.php?' + urllib.parse.urlencode({'q': 'chuột'}))[2].count('class="card"'))
    check('MiniShop SQL injection literal', 0, mini_guest.request('index.php?' + query)[2].count('class="card"'))
    check('MiniShop sort whitelist', 200, mini_guest.request('index.php?sort=id%3BDROP%20TABLE%20products')[0])
    check('MiniShop page 2', 2, mini_guest.request('index.php?page=2')[2].count('class="card"'))
    mini_user, mini_row = account('MiniShop', 'm')
    for path in ['product_create.php', 'admin_users.php', 'product_edit.php?id=1']:
        check('MiniShop user forbidden ' + path, 403, mini_user.request(path)[0])
    check('MiniShop guest redirect admin page', 303, mini_guest.request('product_create.php')[0])
    bad1 = Client('MiniShop').request('login.php')
    bad_client = Client('MiniShop'); bad_token = bad_client.token('login.php')
    wrong_user = bad_client.request('login.php', {'csrf_token': bad_token, 'username': 'nonexistent_' + RUN, 'password': 'wrong'})[2]
    wrong_pw = bad_client.request('login.php', {'csrf_token': bad_token, 'username': 'admin', 'password': 'wrong'})[2]
    check('MiniShop login generic error', True, 'Sai username hoặc mật khẩu.' in wrong_user and 'Sai username hoặc mật khẩu.' in wrong_pw)
    mini_admin = Client('MiniShop'); mini_admin.login('admin', 'Admin@123')
    mt = mini_admin.token('product_create.php')
    count_before = len(db('MiniShop', 'SELECT id FROM products'))
    invalid_product = mini_admin.request('product_create.php', {'csrf_token': mt, 'name': '', 'price': 'abc', 'qty': '-1'})[2]
    check('MiniShop invalid text reports 3 errors', True, 'Tên sản phẩm' in invalid_product and 'Giá phải' in invalid_product and 'Số lượng phải' in invalid_product)
    check('MiniShop no INSERT when invalid', count_before, len(db('MiniShop', 'SELECT id FROM products')))
    product_data = {'csrf_token': mt, 'name': RUN + ' Product', 'price': '450000', 'qty': '2'}
    shell = (ROOT / 'sample-images/shell.jpg').read_bytes()
    rejected = mini_admin.request('product_create.php', product_data, {'image': ('shell.jpg', shell, 'image/jpeg')})[2]
    check('MiniShop rejects fake JPG', True, 'Chỉ chấp nhận ảnh' in rejected)
    check('MiniShop valid create', 303, mini_admin.request('product_create.php', product_data, {'image': ('real.png', PNG, 'image/png')})[0])
    product = db('MiniShop', 'SELECT * FROM products WHERE name=?', [product_data['name']])[0]
    pdir = DEPLOY / 'MiniShop/uploads/products'
    check('MiniShop invalid edit 404', 404, mini_admin.request('product_edit.php?id=999999')[0])
    check('MiniShop edit', 303, mini_admin.request('product_edit.php?id=' + str(product['id']), {**product_data, 'price': '500000', 'remove_image': '1'})[0])
    check('MiniShop edited price', 500000, db('MiniShop', 'SELECT price FROM products WHERE id=?', [product['id']])[0]['price'])
    check('MiniShop removed old image', False, (pdir / product['image']).exists())
    check('MiniShop GET delete 405', 405, mini_admin.request('product_delete.php?id=' + str(product['id']))[0])
    check('MiniShop delete missing token 403', 403, mini_admin.request('product_delete.php', {'id': str(product['id'])})[0])
    check('MiniShop user cannot POST delete', 403, mini_user.request('product_delete.php', {'id': str(product['id']), 'csrf_token': mini_user.token('profile.php')})[0])
    check('MiniShop delete product', 303, mini_admin.request('product_delete.php', {'csrf_token': mt, 'id': str(product['id'])})[0])
    check('MiniShop product deleted', [], db('MiniShop', 'SELECT id FROM products WHERE id=?', [product['id']]))
finally:
    # Only clean the users we created, and files owned by those records.
    for app, user_id in CREATED:
        if app == 'FoundIt':
            for item in db(app, 'SELECT photo FROM items WHERE user_id=?', [user_id]):
                photo = DEPLOY / app / 'uploads/items' / Path(item['photo']).name
                if photo.is_file(): photo.unlink()
        row = db(app, 'SELECT avatar FROM users WHERE id=?', [user_id])
        if row and row[0]['avatar']:
            photo = DEPLOY / app / 'uploads/avatars' / Path(row[0]['avatar']).name
            if photo.is_file(): photo.unlink()
        db(app, 'DELETE FROM users WHERE id=?', [user_id])

out = ROOT / 'docs'
(out / 'test-results.json').write_text(json.dumps(RESULTS, ensure_ascii=False, indent=2, default=lambda value: sorted(str(p) for p in value)), encoding='utf-8')
summary = '# Kết quả kiểm tra HTTP\n\nURL: ' + BASE + '\n\n| Kiểm tra | Kết quả |\n|---|---|\n'
summary += '\n'.join('| ' + row['test'] + ' | PASS |' for row in RESULTS) + '\n'
(out / 'TEST-RESULTS.md').write_text(summary, encoding='utf-8')
print('\n' + str(len(RESULTS)) + ' checks passed.')
