"""Test the private fixture only, with separate FastCGI requests and an in-memory cookie jar."""
import html, os, pathlib, re, runpy, secrets, subprocess, sys, urllib.parse
from http.cookies import SimpleCookie
from html.parser import HTMLParser
d = pathlib.Path(sys.argv[1])
v = sys.argv[2]
root = d/'site'
assert d.name.startswith('points31-'+v+'-') and (d/'db.sock').is_socket()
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
assert hashlib.sha256(manifest.read_bytes()).hexdigest()=='3324479ba4aec40f133d4e8b0f4689674f9584d8a8229b778b116c8324280e4f'
rows={x['id']:x for x in json.loads(manifest.read_text())['addons']}
payload={}
for name in ('remote_content_grabber','reported_content','static_export',):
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
folder=root/'uploads/catalogues'
for key in 'ab':
    path=folder/f'w15-{key}.txt'
    with path.open('xb') as f: f.write(b'Private test '+key.encode()+b'\n')
    os.chown(path,root.stat().st_uid,root.stat().st_gid)
for phase in ['setup','files','repeat']:
    request(phase,phase=phase)
    if phase=='setup': continue
    with tarfile.open(d/(phase+'.tar')) as tar:
        assert len(tar.getmembers())==2
        for key in 'ab':
            path=folder/f'w15-{key}.txt'
            name='catalogue_files/'+hashlib.md5(path.name.encode()).hexdigest()+'__'+key+'.txt'
            member=tar.getmember(name)
            assert member.isfile() and member.mtime==int(path.stat().st_mtime)
            assert tar.extractfile(member).read()==path.read_bytes()==b'Private test '+key.encode()+b'\n'
news,members=json.loads((d/'reports.json').read_text())
assert len(set(members))==3
for i in range(3):
    jar.clear()
    request('login'+str(i),phase='login')
    body=request('report'+str(i),'page=report_content&type=actual',dict(content_type='news',content_id=news,post='Private report '+str(i)),phase='report')
    assert 'reports '+str(i+1) in body
request('verify',phase='verify')
for path,data in payload.items(): assert path.read_bytes()==data
print('verified',len(payload))
