"""Test the private fixture only, with separate FastCGI requests and an in-memory cookie jar."""
import html, os, pathlib, re, runpy, secrets, subprocess, sys, urllib.parse
from http.cookies import SimpleCookie
from html.parser import HTMLParser
d = pathlib.Path(sys.argv[1])
v = sys.argv[2]
root = d/'site'
assert d.name.startswith('ownership31-'+v+'-') and (d/'db.sock').is_socket()
assert (d/(v+'.sock')).is_socket()
jar = {}
def request(label, query='page=start', fields=None, phase='', zone=''):
    script = 'check.php' if phase else zone+'index.php'
    body = urllib.parse.urlencode(fields).encode() if fields else b''
    env = dict(SCRIPT_FILENAME=str(root/script), SCRIPT_NAME='/'+script, DOCUMENT_ROOT=str(root),
        SERVER_NAME='fresh.invalid',HTTP_HOST='fresh.invalid',SERVER_PORT='80',W15_PHASE=phase,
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
    assert code in (200,) and not res.stderr
    assert not re.search(r'PHP (?:Fatal|Warning|Deprecated|Notice)|Stack trace:',raw)
    if phase:
        assert 'PASS '+phase+' 8.'+v[1]+'.' in raw
    return html.unescape(headers+'\n'+raw)

import tarfile, hashlib, json
core,work=map(pathlib.Path,sys.argv[3:5])
manifest=core.parent/'hub/hub/manifests/addons.json'
assert hashlib.sha256(manifest.read_bytes()).hexdigest()=='3a366e16d4a4135397382c19ba9d2cc81bb28b4f1fa1e3a68263bc0992ba8303'
rows={x['id']:x for x in json.loads(manifest.read_text())['addons']}
assert all(not os.path.lexists(root/p) for p in ('composer.json','composer.lock','vendor'))
src=work/'signed/composer-10.x.tar'
assert hashlib.sha256(src.read_bytes()).hexdigest()==rows['composer']['sha256']
def fixture(path,data):
    with path.open('xb') as stream: stream.write(data)
    path.chmod(0o400)
    os.chown(path,root.stat().st_uid,root.stat().st_gid)
fixture(d/'composer.tar',src.read_bytes())
with tarfile.open(src) as t:
    files={m.name:t.extractfile(m).read() for m in t if m.name!='addon.inf'}
assert len(files)==3 and json.loads(files['composer.json']) == {}
del files['composer.json']
assert set(files)=={'sources_custom/hooks/systems/'+h+'/composer.php' for h in ('startup','addon_registry')}
assert all(not os.path.lexists(root/p) for p in files)
marker=b'{"name":"w15/private-fixture"}'
fixture(d/'synthetic.json',marker)
manifest=root/'composer.json'
fixture(manifest,marker)
manifest.chmod(0o600)
fixture(root/'composer.lock',b'{}')
vendor=root/'vendor'
vendor.mkdir(mode=0o700)
os.chown(vendor,root.stat().st_uid,root.stat().st_gid)
loader=b"<?php $GLOBALS['w15_owned']=1;"
fixture(vendor/'autoload.php',loader)
request('install',phase='install')
assert all((root/p).read_bytes()==b for p,b in files.items())
assert manifest.read_bytes()==marker
assert (root/'composer.lock').read_bytes()==b'{}' and (vendor/'autoload.php').read_bytes()==loader
edited=b'{"name":"w15/private-edited"}'
manifest.write_bytes(edited)
request('remove',phase='remove')
request('after',phase='after')
assert all(not (root/p).exists() for p in files)
assert (root/'composer.lock').read_bytes()==b'{}' and (vendor/'autoload.php').read_bytes()==loader
assert manifest.read_bytes()==edited
print('edited manifest, lock and loader preserved')
