"""Test the private fixture only, with separate FastCGI requests and an in-memory cookie jar."""
import base64, hashlib, html, os, pathlib, re, runpy, secrets, subprocess, sys, urllib.parse
from http.cookies import SimpleCookie
from html.parser import HTMLParser
d = pathlib.Path(sys.argv[1])
v = sys.argv[2]
root = d/'site'
assert d.name.startswith('fresh-roles-'+v+'-') and (d/'db.sock').is_socket()
assert (d/(v+'.sock')).is_socket()
admin_password = runpy.run_path(sys.argv[3])['admin']
assert (root/'sources/permissions.php').is_file() and not (root/'check.php').exists()
(root/'sources/permissions.php').write_bytes(pathlib.Path(sys.argv[4]).read_bytes())
(root/'check.php').write_bytes(pathlib.Path(sys.argv[5]).read_bytes())
os.chown(root/'check.php',root.stat().st_uid,root.stat().st_gid)
jar = {}
password = secrets.token_hex(18)
target = 'http://fresh.invalid/index.php?page=start'
class Form(HTMLParser):
    def __init__(self):
        super().__init__()
        self.forms = []
        self.current = None
    def handle_starttag(self,tag,attrs):
        a = dict(attrs)
        if tag=='form':
            self.current = (a.get('action',''),{})
            self.forms.append(self.current)
        if self.current and tag=='input' and 'name' in a and a.get('type') in ('hidden','text','password'):
            self.current[1][a['name']] = a.get('value','')
    def handle_endtag(self,tag):
        if tag=='form':
            self.current = None

def request(label, query='page=start', fields=None, phase='', zone=''):
    script = 'check.php' if phase else zone+'index.php'
    body = urllib.parse.urlencode(fields).encode() if fields else b''
    env = dict(SCRIPT_FILENAME=str(root/script), SCRIPT_NAME='/'+script, DOCUMENT_ROOT=str(root),
        SERVER_NAME='fresh.invalid',HTTP_HOST='fresh.invalid',SERVER_PORT='80',W03_PHASE=phase,W04_CASE=case,W04_STEP=label,
        REMOTE_ADDR='127.0.0.1',SERVER_PROTOCOL='HTTP/1.1',REDIRECT_STATUS='200',
        REQUEST_METHOD='POST' if fields else 'GET',REQUEST_URI='/'+script+'?'+query,
        QUERY_STRING=query,CONTENT_TYPE='application/x-www-form-urlencoded',CONTENT_LENGTH=str(len(body)),
        HTTP_COOKIE='; '.join(k+'='+s for k,s in jar.items()))
    res = subprocess.run(['/bin/cgi-fcgi','-bind','-connect',str(d/(v+'.sock'))],
        env=env,input=body,capture_output=True,timeout=60,check=True)
    pathlib.Path(label+'.out').write_bytes(res.stdout)
    pathlib.Path(label+'.err').write_bytes(res.stderr)
    headers,_,raw = res.stdout.decode(errors='replace').partition('\r\n\r\n')
    for line in headers.splitlines():
        if line.lower().startswith('set-cookie:'):
            for key,m in SimpleCookie(line[11:].strip()).items():
                if m.value in ('deleted','') or m['max-age']=='0':
                    jar.pop(key,None)
                else:
                    jar[key] = m.coded_value
    status = re.search(r'Status: (\d+)',headers)
    code = int(status[1]) if status else 200
    print(label,code,len(raw),flush=True)
    assert code in (200,302) and not res.stderr
    assert not re.search(r'PHP (?:Fatal|Warning|Deprecated|Notice)|Stack trace:',raw)
    if phase:
        assert 'PASS '+phase+' 8.'+v[1]+'.' in raw
    return html.unescape(headers+'\n'+raw)

def login(label,value,user):
    form = Form()
    form.feed(request(label+'-form','page=login&type=browse&redirect='+urllib.parse.quote(target,safe='')))
    action,fields = next((a,f) for a,f in form.forms if 'login_username' in f and 'password' in f and 'type=login' in a)
    fields.update(login_username=user,password=value,redirect=target)
    return request(label,urllib.parse.urlsplit(action).query,fields)

def redirected(response,logout=False):
    headers = response.split('\n')
    return (any(line.strip().startswith('Status: 302') for line in headers) and
            any(line.strip() == 'Location: '+target or (logout and line.strip().startswith('Location: '+target+'&redirected=') and line.count('&') == 1) for line in headers))



case = sys.argv[6]
assert case in ['current','newer','offline']
ticket_source = pathlib.Path(sys.argv[7]).read_bytes()
assert hashlib.sha256(ticket_source).hexdigest() == '7c428179efb3cd7b09fc65e5f767032ff6c15ade721c5ba97e32691e3b1eeed6'
(root/'sources/tickets.php').write_bytes(ticket_source)
core = pathlib.Path(sys.argv[4]).parents[1]
for rel in ['sources/global3.php','sources/version2.php','sources/blocks/main_staff_new_version.php',
            'sources/hooks/blocks/main_staff_checklist/version.php','sources/addons2.php',
            'themes/default/templates/BLOCK_MAIN_STAFF_NEW_VERSION.tpl']:
    if rel == 'sources/addons2.php':
        # Bring the private overlay to the approved shared-site checkpoint.
        (root/rel).write_bytes((core/rel).read_bytes())
    assert (root/rel).read_bytes() == (core/rel).read_bytes(), rel
overlay = pathlib.Path(sys.argv[8])
for rel in ['sources/blocks/main_staff_checklist.php','sources/blocks/main_staff_website_monitoring.php',
            'sources/comcode_renderer.php','themes/default/templates/BLOCK_MAIN_STAFF_WEBSITE_MONITORING.tpl','lang/EN/menus.ini']:
    (root/rel).write_bytes((overlay/rel).read_bytes())
transport = root/'sources/global3.php'
original = transport.read_bytes()
assert hashlib.sha256(original).hexdigest() == 'd3ae84fc0afa98369092cd15a0d25ec154efa719b05305958f057de4adb6fa66'
at = original.index(b'\n{',original.index(b'function http_download_file('))+2
# Request observation and synthetic responses are confined to the offline worker.
fixture = b"""
    $endpoint = 'https://api.github.com/repos/jlverhagen/composrcms-v10-extended/releases?per_page=30';
    $source = $url === $endpoint ? $url : ((parse_url($url, PHP_URL_HOST) ?: 'local:') . parse_url($url, PHP_URL_PATH));
    file_put_contents(dirname(get_file_base()).'/observed', $_SERVER['W04_STEP'].' '.$source."\\n", FILE_APPEND);
    if ($url === $endpoint) {
        if ($accept !== 'application/vnd.github+json' || $ua !== 'ComposrCMS-Extended') throw new RuntimeException('request');
        if ($_SERVER['W04_CASE'] === 'offline') return null;
        $tag = $_SERVER['W04_CASE'] === 'newer' ? '2026.12.1-alpha.31' : '2026.12.1-alpha.30';
        return json_encode([['tag_name'=>$tag,'draft'=>false,'prerelease'=>true,'assets'=>[
            ['name'=>'composr_upgrader-'.$tag.'.cms','state'=>'uploaded'],
            ['name'=>'SHA256SUMS','state'=>'uploaded']]]]);
    }
"""
transport.write_bytes(original[:at]+fixture+original[at:])
try:
    request('setup',fields={'fixture_value':password},phase='setup')
    jar.clear()
    assert redirected(login('admin-login',admin_password,'W01Admin'))
    request('admin-state',phase='admin')
    for name in ['dashboard','admin_actionlog','admin_addons','return']:
        page = name if name.startswith('admin_') else 'start'
        body = request(name,'page='+page,zone='adminzone/')
        assert '</html>' in body
        title = re.search(r'<title>(.*?)</title>',body,re.I|re.S)[1]
        if page != 'start':
            assert title.startswith('Addons' if name=='admin_addons' else 'Action logs')
            continue
        assert title.startswith('Admin Dashboard')
        assert 'Version 2026.12.1-alpha.30 information' in body
        links = re.findall(r'href="([^"]+)"',body)
        assert 'https://uptimerobot.com/' in links, 'manual link missing'
        assert 'Alexa Rank' not in body and 'Alexa Traffic' not in body
        assert 'compo.sr/uploads/website_specific/compo.sr/facebook.html' not in body
        assert 'https://web.archive.org/web/*/http://fresh.invalid' in body
        buttons = [link for link in links if 'upgrader.php?type=file_upgrade' in link]
        assert not any('compo.sr/' in link and 'version.php' in link for link in links)
        if case == 'newer':
            tag = '2026.12.1-alpha.31'
            releases = 'https://github.com/jlverhagen/composrcms-v10-extended/releases/'
            assert releases+'tag/'+tag in links and 'Upgrade to '+tag in body
            assert len(buttons)==1
            path = urllib.parse.urlsplit(buttons[0])
            assert (path.scheme,path.netloc,path.path)==('http','fresh.invalid','/upgrader.php')
            params = urllib.parse.parse_qs(path.query)
            assert params['type']==['file_upgrade']
            assert base64.b64decode(params['tar_url'][0],validate=True).decode()==releases+'download/'+tag+'/composr_upgrader-'+tag+'.cms'
        else:
            assert not buttons
            assert ('No newer ComposrCMS Extended release was found.' if case=='current' else 'Could not check for ComposrCMS Extended releases.') in body
    request('admin-end',phase='admin')
    observed=(d/'observed').read_text().splitlines()
    expected='https://api.github.com/repos/jlverhagen/composrcms-v10-extended/releases?per_page=30'
    unexpected = [s.split(' ',1)[1] for s in observed if not s.endswith(' '+expected) and not s.split(' ',1)[1].startswith('local:')]
    assert not unexpected, unexpected
    hits=[s for s in observed if s.endswith(' '+expected)]
    assert hits and not any('compo.sr/' in s and 'version.php' in s for s in observed)
    assert len(hits) == (2 if case == 'offline' else 1)
    print(case, v, len(hits), 'PASS')
finally:
    transport.write_bytes(original)
