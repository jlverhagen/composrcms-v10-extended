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
for name in ('twitter_support','under18s','user_simple_csv_sync','webdav',):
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
import csv
from xml.etree import ElementTree as ET
probes=core/'docs/extended/probes'
for phase,probe in [('twitter','twitter-support'),('age','under18s'),('csv','user-simple-csv-sync')]:
    target=d/(phase+'.php')
    with target.open('xb') as f: f.write((probes/(probe+'-installed-workflow.php')).read_bytes())
    target.chmod(0o400)
    os.chown(target,root.stat().st_uid,root.stat().st_gid)
for path,data in payload.items(): assert path.read_bytes()==data
for phase in ('setup','twitter','age'): request(phase,phase=phase)
source=root/'sources_custom/user_import.php'
sample=root/'data_custom/modules/user_export/in.csv'
output=sample.with_name('out.csv')
switch=b"define('USER_IMPORT_TEST_MODE', false);"
assert payload[source].count(switch)==1 and not output.exists()
try:
    source.write_bytes(payload[source].replace(switch,switch.replace(b'false',b'true')))
    request('csv',phase='csv')
    with output.open(newline='') as f: records=list(csv.reader(f))
    assert records[1:]==[['950001','FixtureTwo','second@example.invalid']]+[[str(950000+i),f'Fixture, "{i}"',f'row{i}@example.invalid'] for i in range(2,52)]
finally:
    source.write_bytes(payload[source])
    sample.write_bytes(payload[sample])
def dav(label,method,depth,guest=False,agent=True):
    script='data_custom/webdav.php'
    env=dict(SCRIPT_FILENAME=str(root/script),SCRIPT_NAME='/'+script,DOCUMENT_ROOT=str(root),
             SERVER_NAME='fresh.invalid',HTTP_HOST='fresh.invalid',SERVER_PORT='80',W15_PHASE='dav',
             REMOTE_ADDR='127.0.0.1',SERVER_PROTOCOL='HTTP/1.1',REDIRECT_STATUS='200',
             REQUEST_METHOD=method,REQUEST_URI='/webdav/',HTTP_DEPTH=str(depth),CONTENT_LENGTH='0',QUERY_STRING='')
    if agent: env['HTTP_USER_AGENT']='W15 compatibility fixture'
    if not guest: env['HTTP_COOKIE']='; '.join(k+'='+s for k,s in jar.items())
    res=subprocess.run(['/bin/cgi-fcgi','-bind','-connect',str(d/(v+'.sock'))],env=env,input=b'',capture_output=True,timeout=60,check=True)
    pathlib.Path(label+'.out').write_bytes(res.stdout)
    pathlib.Path(label+'.err').write_bytes(res.stderr)
    headers,raw=res.stdout.split(b'\r\n\r\n',1)
    status=re.search(rb'Status: (\d+)',headers)
    code=int(status[1]) if status else 200
    print(label,code,len(raw),flush=True)
    assert not res.stderr and b'FAIL ' not in raw
    if guest:
        assert code==401 and b'WWW-Authenticate: Basic ' in headers
        return
    assert b'DAV:' in headers
    if method=='OPTIONS':
        assert code==200 and b'PROPFIND' in headers and not raw.strip()
        return
    assert code==207
    xml=ET.fromstring(raw)
    assert xml.tag=='{DAV:}multistatus'
    nodes=xml.findall('{DAV:}response')
    paths=[n.findtext('{DAV:}href') for n in nodes]
    assert paths.count('/webdav/')==1 and len(paths)==len(set(paths))
    for node in nodes:
        assert any(' 200 ' in s.text for s in node.findall('{DAV:}propstat/{DAV:}status'))
    if depth==0: assert len(paths)==1
    else:
        assert '/webdav/home/' in paths and '/webdav/filedump/' in paths
        assert all(path.startswith('/webdav/') and path.endswith('/') for path in paths)
        print('collections',len(paths)-1)
dav('absent','OPTIONS',0,True,False)
dav('present','OPTIONS',0,True)
dav('options','OPTIONS',0)
for depth in (0,1): dav('prop'+str(depth),'PROPFIND',depth)
request('finish',phase='finish')
for path,data in payload.items(): assert path.read_bytes()==data
print('verified',len(payload))
