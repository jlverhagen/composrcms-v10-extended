"""Test the private fixture only, with separate FastCGI requests and an in-memory cookie jar."""
import html, os, pathlib, re, runpy, secrets, subprocess, sys, urllib.parse
from http.cookies import SimpleCookie
from html.parser import HTMLParser
d = pathlib.Path(sys.argv[1])
v = sys.argv[2]
root = d/'site'
assert d.name.startswith('nativeprofile31-'+v+'-') and (d/'db.sock').is_socket()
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
    if phase in ("cold","warm"):
        assert 'filename="mycustomprofile.tar"' in headers and "application/octet-stream" in headers
        return res.stdout.partition(b"\r\n\r\n")[2]
    if phase:
        assert 'PASS '+phase+' 8.'+v[1]+'.' in raw
    return html.unescape(headers+'\n'+raw)

import tarfile, hashlib, json
core,work=map(pathlib.Path,sys.argv[3:5])
manifest=core.parent/'hub/hub/manifests/addons.json'
assert hashlib.sha256(manifest.read_bytes()).hexdigest()=='3a366e16d4a4135397382c19ba9d2cc81bb28b4f1fa1e3a68263bc0992ba8303'
rows={x['id']:x for x in json.loads(manifest.read_text())['addons']}
payload={}
for name in ('installprofile_generator',):
    src=work/'signed'/(name+'-10.x.tar')
    assert hashlib.sha256(src.read_bytes()).hexdigest()==rows[name]['sha256']
    dest=d/(name+'.tar')
    assert not dest.exists()
    dest.write_bytes(src.read_bytes())
    dest.chmod(0o400)
    os.chown(dest,root.stat().st_uid,root.stat().st_gid)
    with tarfile.open(src) as archive:
        for member in archive:
            if member.name=='addon.inf': continue
            path=root/member.name
            assert member.isfile() and path.resolve().is_relative_to(root) and not path.exists(),member.name
            payload[path]=archive.extractfile(member).read()
    request(name,phase=name)
import io
hook='sources_custom/hooks/modules/admin_setupwizard_installprofiles/mycustomprofile.php'
previous=None
for phase in ['cold','warm']:
    body=request(phase,phase=phase)
    with tarfile.open(fileobj=io.BytesIO(body),mode='r:') as tar:
        assert sorted(tar.getnames())==['addon.inf',hook] and all(m.isfile() for m in tar)
        members={m.name:tar.extractfile(m).read() for m in tar}
    assert previous is None or members==previous
    previous=members
    php=members[hook]
    assert b'name="My Custom installprofile"' in members['addon.inf']
    assert b'Hook_admin_setupwizard_installprofiles_mycustomprofile' in php
    for method in ['info','get_addon_list','field_defaults','default_blocks','block_options','install_code']:
        assert ('function '+method+'()').encode() in php,method
    assert b'"main_news"' in php and b'"max"=>"7"' in php
    result=subprocess.run(['/opt/remi/php'+v+'/root/usr/bin/php','-n','-l'],input=php,capture_output=True)
    assert result.returncode==0 and b'No syntax errors' in result.stdout and not result.stderr
    print('validated',phase,len(php),flush=True)
target=d/'generated.php'
with target.open('xb') as out: out.write(php)
target.chmod(0o400)
os.chown(target,root.stat().st_uid,root.stat().st_gid)
request('inspect',phase='inspect')
for path,data in payload.items(): assert path.read_bytes()==data==(core/path.relative_to(root)).read_bytes()
print('verified',len(payload))
