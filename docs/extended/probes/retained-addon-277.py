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
import hashlib,tarfile,io
archive=root/'imports/addons/tickets.tar'
assert hashlib.sha256((d/'upgrade.tar').read_bytes()).hexdigest()=='4a5e7aa171703ed78160f98cf21ad8dabf3404df327b44c7c5e48ff37211f303'
assert hashlib.sha256((d/'old.php').read_bytes()).hexdigest()=='b54df538df647797892b857b299242aca02ab25053bd316176bb6583b0f1770b'
request('prepare',phase='prepare')
request('baseline',phase='baseline')
original=archive.read_bytes()
def backup(data):
    return archive.with_name(archive.name+'.'+hashlib.sha256(data).hexdigest()+'.bak')
request('dry',phase='dry')
assert not backup(original).exists()
request('apply',phase='apply')
assert backup(original).read_bytes()==original
updated=archive.read_bytes()
assert updated!=original
request('repeat',phase='repeat')
def members(data):
    with tarfile.open(fileobj=io.BytesIO(data)) as t:
        return {m.name:(m.mode,m.mtime,t.extractfile(m).read()) for m in t}
a,b=members(original),members(updated)
assert list(a)==list(b) and [k for k in a if a[k]!=b[k]]==['sources/tickets.php']
assert a['sources/tickets.php'][:2]==b['sources/tickets.php'][:2]
def variant(changes):
    buf=io.BytesIO()
    with tarfile.open(fileobj=io.BytesIO(original)) as src,tarfile.open(fileobj=buf,mode='w',format=tarfile.USTAR_FORMAT) as dst:
        for m in src:
            data=changes.get(m.name,src.extractfile(m).read())
            m.size=len(data)
            dst.addfile(m,io.BytesIO(data))
        extra=tarfile.TarInfo('text_custom/operator.ini')
        local=b'version=preserve\n'
        extra.size=len(local)
        dst.addfile(extra,io.BytesIO(local))
    return buf.getvalue()
custom=variant({'sources/tickets.php':b'version=local\n'})
archive.write_bytes(custom)
request('custom',phase='custom')
assert archive.read_bytes()==custom and not backup(custom).exists()
# The ordinary stock path is identified by the installed integrity manifest.
lang='lang/EN/tickets.ini'
stock=custom
with tarfile.open(d/'next.tar','w',format=tarfile.USTAR_FORMAT) as t:
    for name,data in [(lang,a[lang][2]+b'\n; new release\n'),('sources/hooks/systems/addon_registry/tickets.php',a['sources/hooks/systems/addon_registry/tickets.php'][2]),('sources/tickets.php',b['sources/tickets.php'][2]),('text_custom/operator.ini',b'not owned')]:
        item=tarfile.TarInfo(name)
        item.size=len(data)
        t.addfile(item,io.BytesIO(data))
os.chown(d/'next.tar',root.stat().st_uid,root.stat().st_gid)
request('direct',phase='direct')
expected=members(stock)
expected[lang]=(*expected[lang][:2],a[lang][2]+b'\n; new release\n')
assert members(archive.read_bytes())==expected and backup(stock).read_bytes()==stock
archive.write_bytes(original)
request('retry',phase='retry')
assert backup(original).read_bytes()==original and archive.read_bytes()==updated
request('install',phase='install')
request('verify',phase='verify')
print('verified')
