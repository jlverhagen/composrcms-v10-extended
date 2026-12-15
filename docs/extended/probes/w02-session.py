"""Test the private fixture only, with separate FastCGI requests and an in-memory cookie jar."""
import html, pathlib, re, secrets, subprocess, sys, urllib.parse
from http.cookies import SimpleCookie
from html.parser import HTMLParser
d = pathlib.Path(sys.argv[1])
v = sys.argv[2]
root = d/'site'
assert d.name.startswith('session-'+v+'-') and (d/'db.sock').is_socket()
assert (d/(v+'.sock')).is_socket()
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

def request(label, query='page=start', fields=None, phase=''):
    script = 'check.php' if phase else 'index.php'
    body = urllib.parse.urlencode(fields).encode() if fields else b''
    env = dict(SCRIPT_FILENAME=str(root/script), SCRIPT_NAME='/'+script, DOCUMENT_ROOT=str(root),
        SERVER_NAME='fresh.invalid',HTTP_HOST='fresh.invalid',SERVER_PORT='80',W02_PHASE=phase,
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
    assert code in (200,302,303) and not res.stderr
    assert not re.search(r'PHP (?:Fatal|Warning|Deprecated|Notice)|Stack trace:',raw)
    if phase:
        assert 'PASS '+phase+' 8.'+v[1]+'.' in raw
    return html.unescape(headers+'\n'+raw)

def login(label,value):
    form = Form()
    form.feed(request(label+'-form','page=login&type=browse&redirect='+urllib.parse.quote(target,safe='')))
    action,fields = next((a,f) for a,f in form.forms if 'login_username' in f and 'password' in f and 'type=login' in a)
    fields.update(login_username='W02Member',password=value,redirect=target)
    return request(label,urllib.parse.urlsplit(action).query,fields)

def redirected(response,logout=False):
    headers = response.split('\n')
    return (any(line.strip().startswith('Status: 302') for line in headers) and
            any(line.strip() == 'Location: '+target or (logout and line.strip().startswith('Location: '+target+'&redirected=') and line.count('&') == 1) for line in headers))

request('setup',fields={'fixture_value':password},phase='setup')
jar.clear()
guest = request('guest')
assert 'W02Member' not in guest and 'currently closed' not in guest and '</html>' in guest
request('guest-state',phase='guest')
bad = login('invalid','invalid-fixture-only')
assert 'Login error' in bad and 'name="login_username"' in bad
request('rejected-state',phase='guest')
for label in ('logout','expiry'):
    ok = login(label+'-login',password)
    assert redirected(ok)
    page = request(label+'-home')
    assert 'W02Member' in page
    request(label+'-state',phase='member')
    if label=='logout':
        out = request('logout','page=login&type=logout&redirect='+urllib.parse.quote(target,safe=''))
        assert redirected(out,True)
    else:
        request('age',phase='age')
    after = request(label+'-after')
    assert 'W02Member' not in after and '</html>' in after
    request(label+'-guest',phase='guest')
print('PASS',v)
