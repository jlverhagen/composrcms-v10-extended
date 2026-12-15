"""Test the private fixture only, with separate FastCGI requests and an in-memory cookie jar."""
import html, os, pathlib, re, runpy, secrets, subprocess, sys, urllib.parse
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
        SERVER_NAME='fresh.invalid',HTTP_HOST='fresh.invalid',SERVER_PORT='80',W03_PHASE=phase,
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
    assert code in (200,302,303,401,403) and not res.stderr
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


def snapshot():
    sql = ("SELECT id,m_primary_group,m_validated FROM cms_f_members ORDER BY id; "
           "CHECKSUM TABLE cms_f_groups,cms_group_privileges,cms_group_category_access,"
           "cms_group_zone_access,cms_addons,cms_modules")
    result = subprocess.check_output(['mariadb','--no-defaults','--socket='+str(d/'db.sock'),
                                      'fresh','-Nse',sql])
    assert b'NULL' not in result and len(result.splitlines()) >= 9
    return result

titles = {'bookmarks':'Manage bookmarks','notifications':'Notifications',
          'admin_errorlog':'Error log','admin_addons':'Addons'}
request('setup',fields={'fixture_value':password},phase='setup')
before = snapshot()
for role in ('guest','member','admin'):
    jar.clear()
    if role != 'guest':
        user = 'W03Member' if role=='member' else 'W01Admin'
        assert redirected(login(role+'-login',password if role=='member' else admin_password,user))
    request(role+'-state',phase=role)
    home=request(role+'-home')
    assert '</html>' in home and 'currently closed' not in home
    for zone,page in [('site/','bookmarks'),('site/','notifications'),('adminzone/','admin_errorlog'),('adminzone/','admin_addons')]:
        response=request(role+'-'+page,'page='+page,zone=zone)
        title=re.search(r'<title>(.*?)</title>',response,re.S|re.I)
        allowed = role=='admin' or (role=='member' and zone=='site/')
        expected = titles[page] if allowed else 'Log in'
        assert title and title[1].startswith(expected+' '), (role,page)
        status = re.search(r'^Status: (\d+)',response,re.M)
        assert (int(status[1]) if status else 200) == (200 if allowed else 401)
        if not allowed:
            assert 'name="login_username"' in response and 'name="password"' in response
    request(role+'-end',phase=role)
    assert snapshot() == before
print('PASS',v)
