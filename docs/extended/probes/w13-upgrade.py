"""Upgrade only verified, disposable W12 instances. Keep private responses outside the site."""
import base64, hashlib, html, json, os, pathlib, re, shutil, subprocess, sys, tarfile, urllib.parse
from pathlib import Path
os.umask(0o077)
d,v,build=Path(sys.argv[1]),sys.argv[2],Path(sys.argv[3])
root=d/'site'
pre=d.parents[1]/d.name
assert v in ('82','83','84','85') and d.name=='fresh-roles-'+v+'-quick-w12c'
assert d.parent.name=='copies' and not d.is_symlink() and not root.is_symlink()
assert Path.cwd().name=='upgrade-'+v and (d/(v+'.sock')).is_socket()
assert 'sendmail_path]=/bin/false' in (d/(v+'.conf')).read_text()
def sha(p):
    return hashlib.sha256(p.read_bytes()).hexdigest()
def files():
    return {str(p.relative_to(root)):sha(p) for p in sorted(root.rglob('*')) if p.is_file()}
def sql(q):
    return subprocess.check_output(['mariadb','--no-defaults','--socket='+str(d/'db.sock'),'-N','-B','-e',q]).decode().strip()
assert sql('SELECT @@datadir,@@skip_networking')==str(d)+'/db/\t1'
def tables(db):
    return sql("SELECT TABLE_NAME,ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA='"+db+"' ORDER BY TABLE_NAME")
def baseline(db):
    return {t:sql('SELECT * FROM '+db+'.cms_'+t+' ORDER BY 1') for t in ['config','addons','modules']}
for line in (pre/'SHA256SUMS').read_text().splitlines():
    checksum,path=line.split()
    assert sha(pre/path)==checksum
assert sha(pre/'backup.sql')==sha(pre/'restored.sql')
assert tables('fresh')==tables('w13_restore')
initial=json.loads((pre/'baseline.json').read_text())
before=json.loads((pre/'files.json').read_text())
package=build/'packages'/v/'release/composr_upgrader-2026.12.1-alpha.31.cms'
assert sha(package)=='e83d87777c2c215ff6f9ff07f40eb71db0f0ff47adf76773ba10163d15d0e3e2'
login={'given_password':(pre/'private-master').read_text()}
def request(name, script, query, fields=None):
    body = urllib.parse.urlencode(fields).encode() if fields else b''
    env = dict(SCRIPT_FILENAME=str(root/script), SCRIPT_NAME='/'+script, DOCUMENT_ROOT=str(root),
        SERVER_NAME='fresh.invalid', HTTP_HOST='fresh.invalid', SERVER_PORT='80',
        REMOTE_ADDR='127.0.0.1',SERVER_PROTOCOL='HTTP/1.1',REDIRECT_STATUS='200',
        REQUEST_METHOD='POST' if fields else 'GET',REQUEST_URI='/'+script+'?'+query,
        QUERY_STRING=query,CONTENT_TYPE='application/x-www-form-urlencoded',CONTENT_LENGTH=str(len(body)))
    result = subprocess.run(['/bin/cgi-fcgi','-bind','-connect',str(d/(v+'.sock'))],
        env=env,input=body,capture_output=True,timeout=240)
    pathlib.Path(name+'.out').write_bytes(result.stdout)
    pathlib.Path(name+'.err').write_bytes(result.stderr)
    headers,_,html = result.stdout.partition(b'\r\n\r\n')
    status = re.search(rb'Status: (\d+)',headers)
    code = int(status[1]) if status else 200
    visible = re.sub(rb'<(script|style)\b.*?</\1>', b'', html, flags=re.S|re.I)
    bad = re.findall(rb'An error has occurred|PHP (?:Fatal|Warning|Deprecated|Notice)|Stack trace:|Fatal error:|Uncaught \w+',visible,re.I)
    print(name,code,len(html),len(result.stderr),len(bad),flush=True)
    assert result.returncode==0 and code==200 and html and not bad and not result.stderr
    return html


assert before==files()
assert baseline('fresh')==baseline('w13_restore')==initial
assert b'2026.12.1-alpha.30' in (root/'sources_custom/extended_version.php').read_bytes()
assert b'this site is currently closed' in request('before','index.php','page=start').lower()
temp=root/'data_custom/w13-local.cms'
assert not temp.exists() and not temp.is_symlink()
assert not any((root/'data_custom'/p).exists() for p in ('upgrader.tmp','upgrader.cms.tmp'))
shutil.copyfile(package,temp)
os.chown(temp,root.stat().st_uid,root.stat().st_gid)
assert sha(temp)==sha(package)
body=request('upgrade','upgrader.php','type=_file_upgrade',dict(login,url='http://fresh.invalid/data_custom/w13-local.cms',close_site_before_upgrade=1))
m=re.search(rb'<iframe[^>]*src="([^"]+)"',body)
assert m,'no extraction window'
for i in range(100):
    url=urllib.parse.urlsplit(html.unescape(m[1].decode()))
    assert url.netloc in ('fresh.invalid','') and url.path in ('/data/upgrader2.php','upgrader2.php')
    args=urllib.parse.parse_qs(url.query)
    assert args['file_offset']==[str(100*i)] and args['tmp_data_path']==[str(root/'data_custom/upgrader.tmp')]
    body=request('extract'+str(i),'data/upgrader2.php',url.query)
    m=re.search(rb'<a href="([^"]+)">force continue</a>',body)
    if not m:
        assert b'<strong>Done!</strong>' in body or b'<strong>Done' in body,'no completion marker'
        break
else:
    raise RuntimeError('cycle limit')
assert not temp.exists() and not (root/'data_custom/upgrader.tmp').exists()
print('EXTRACTED',v,flush=True)
dbpage=request('database','upgrader.php','type=db_upgrade',login)
assert b'No specific upgrade needed' in dbpage or b'Upgraded/installed:' in dbpage
request('cache','upgrader.php','type=decache',login)
scan=request('scan','upgrader.php','type=integrity_scan',login)
unknown=sorted(base64.b64decode(x).decode() for x in re.findall(rb'value="delete:([^"]+)"',scan))
listed=sorted(x.decode() for x in re.findall(rb'<li>\s*<kbd>([^<]+)</kbd>',scan))
Path('scan.json').write_text(json.dumps([unknown,listed]))
for label in ('cold','warm'):
    assert b'this site is currently closed' in request(label,'index.php','page=start').lower()
after=files()
diff=[p for p in sorted(before.keys()|after.keys()) if before.get(p)!=after.get(p)]
Path('files.json').write_text(json.dumps(after))
Path('diff.json').write_text(json.dumps(diff,indent=2))
with tarfile.open(package) as tar:
    for p in ['sources/'+name+'.php' for name in ['addons2','mail','permissions','tickets','upgrade','version2']]+['data/files.bin','sources_custom/extended_version.php']:
        assert (root/p).read_bytes()==tar.extractfile(p).read(),p
for p in ['_config.php','data_custom/errorlog.php','sources_custom/hooks/systems/fields/float.php','w12-private.txt']:
    assert before[p]==after[p],p
assert b'2026.12.1-alpha.31' in (root/'sources_custom/extended_version.php').read_bytes()
assert tables('fresh')==tables('w13_restore')
current=baseline('fresh')
Path('after.json').write_text(json.dumps(current))
print('CHANGED',len(diff),[k for k in initial if current[k]!=initial[k]],flush=True)
assert current['addons']==initial['addons'] and current['modules']==initial['modules']
added='tasks_background\t0\t0\t\t0'
assert (
    added not in initial['config'].splitlines() and current['config'].splitlines().count(added)==1 and
    [s for s in current['config'].splitlines() if s!=added]==initial['config'].splitlines())
assert unknown==json.loads((pre/'final.json').read_text())['unknown']
assert listed==['sources_custom/hooks/systems/fields/float.php']
print('W13 PASS',v,flush=True)
