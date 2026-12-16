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
        SERVER_NAME='fresh.invalid',HTTP_HOST='fresh.invalid',SERVER_PORT='80',W15_PHASE=phase,ADDON_TEST=name,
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
import hashlib, shutil, tarfile
source=pathlib.Path(sys.argv[3])
names=['installer','recommend','failover','supermember_directory','tickets']
def sha(f): return hashlib.sha256(f.read_bytes()).hexdigest()
assert sha(d/'upgrade.tar')=='0b8edc080d1eabe354b78d3dc9dfa999c08db4d11b8187fd16573ba3a7a68533'
for name in names:
    request('remove-'+name,phase='remove')
    archive=root/'imports/addons'/(name+'.tar')
    assert not archive.exists()
    shutil.copyfile(source/'originals'/archive.name,archive)
    os.chown(archive,root.stat().st_uid,root.stat().st_gid)
request('first',phase='first')
for name in names:
    assert sha(root/'imports/addons'/(name+'.tar'))==sha(source/'originals'/(name+'.tar'))
with tarfile.open(d/'upgrade.tar') as t:
    for k in ['sources/upgrade.php','data/files.bin','sources_custom/extended_version.php']:
        assert (root/k).read_bytes()==t.extractfile(k).read()
request('upgrade',phase='upgrade')
for name in names:
    archive=root/'imports/addons'/(name+'.tar')
    original=sha(source/'originals'/archive.name)
    expected=source/('replay'+v[1])/archive.name
    if name=='supermember_directory':
        # Only the new header uses the current site account instead of the CLI checkout owner.
        local=archive.read_bytes()
        cli=expected.read_bytes()
        assert local[:108]==cli[:108] and local[124:148]==cli[124:148] and local[156:]==cli[156:]
        with tarfile.open(archive) as t:
            module=t.getmember('collaboration/pages/modules/supermembers.php')
            owner=(root/'sources/global.php').stat()
            assert (module.uid,module.gid)==(owner.st_uid,owner.st_gid)
    else:
        assert sha(archive)==sha(expected)
    assert sha(archive.with_name(archive.name+'.'+original+'.bak'))==original
    request('install-'+name,phase='install')
request('verify',phase='verify')
with tarfile.open(d/'upgrade.tar') as t:
    for k in ['collaboration/pages/modules/supermembers.php','pages/modules/recommend.php','data/failover_script.php','themes/default/templates/INSTALLER_STEP_2.tpl','sources/tickets.php']:
        assert (root/k).read_bytes()==t.extractfile(k).read()
print('verified')
