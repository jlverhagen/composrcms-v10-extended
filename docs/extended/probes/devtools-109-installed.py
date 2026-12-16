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
for name in ('tester','meta_toolkit','testing_platform','theme_debug',):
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
probes=core/'docs/extended/probes'
for name,marker,output in [('tester','w15tester','workflow'),('testing-platform','w15platform','runner'),('theme-debug','w15themedebug','analyser')]:
    data=(probes/f'{name}-installed-{output}.php').read_text()
    assert data.count(marker)==1
    data=data.replace(marker,'fresh')
    if output=='workflow':
        for mode in ('test','section'):
            data=data.replace("$_SERVER['W15_NULL']==='"+mode+"'", "in_array($_SERVER['W15_NULL'],['"+mode+"','both'],true)")
    if output=='runner':
        data=data.replace("['simulated_wildcard_match',","['comcode_to_text','simulated_wildcard_match',")
    target=d/(output+'.php')
    with target.open('x') as f: f.write(data)
    target.chmod(0o400)
    os.chown(target,root.stat().st_uid,root.stat().st_gid)
def themes():
    return {f:hashlib.sha256(f.read_bytes()).digest() for f in (root/'themes').rglob('*')
            if f.is_file() and not any('cached' in part for part in f.parts)}
before=themes()
request('setup',phase='setup')
for mode,steps in [('assigned','add create add_test append go edit _edit fail stats pass filtered report update remove'),
                   ('section','create add_test stats remove'),('test','create stats remove'),
                   ('both','create add_test stats remove')]:
    for step in steps.split():
        body=request(mode+'_'+step,'mode='+mode+'&step='+step,phase='tester_step')
        assert '\nPASS '+step+' ' in body and 'FAIL ' not in body
for case,count in [('simulated_wildcard_match',16),('xhtml_substr',28),('comcode_to_text',1),('temporal_format_compatibility',819867)]:
    body=request(case,'case='+case,phase='suite')
    assert f'PASS {case} [{count},0,0]' in body and 'FAIL ' not in body
request('picker',phase='picker')
body=request('css',phase='css')
assert 'FAIL ' not in body
compare=(probes/'theme-debug-installed-compare.py').read_text().replace('range(82, 86)','[int(sys.argv[2])]')
subprocess.run([sys.executable,'-c',compare,str(d),v],check=True)
request('finish',phase='finish')
assert themes()==before
print('theme files',len(before))
for path,data in payload.items(): assert path.read_bytes()==data
print('verified',len(payload))
