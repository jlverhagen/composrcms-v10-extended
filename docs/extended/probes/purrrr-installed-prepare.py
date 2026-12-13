"""Fresh readable backup and exact pending-file/row backup before native Purrrr installation."""
from pathlib import Path
import base64,csv,hashlib,io,json,os,subprocess,tarfile,time
base=Path('/root/composr-purrrr-20261212');private=Path('/home/composr/w15-purrrr-live-20261212');site=Path('/home/composr/public_html');page=site/'adminzone/pages/minimodules_custom/w15_purrrr_1212.php';hook=site/'sources_custom/hooks/systems/startup/w15_purrrr_1212.php'
assert os.geteuid()==0 and all(not p.exists()for p in(base,private,page,hook));base.mkdir(mode=0o700);private.mkdir(mode=0o700);os.chown(private,1003,1003)
def sha(p):return hashlib.sha256(p.read_bytes()).hexdigest()
old=json.loads(Path('/root/composr-psds-20261212/retained-fixture-manifest.json').read_text());prior=json.loads(Path('/root/composr-newsletter-guards-resume-20261211/baseline.json').read_text());assert len(old)==604 and all(sha(site/n)==h for n,h in old.items())
b={'start_epoch':int(time.time()),'fixtures':old,'logs':{},'config_sha256':sha(site/'_config.php'),'float_sha256':sha(site/'sources_custom/hooks/systems/fields/float.php')}
for n in prior['logs']:
 st=Path(n).stat();b['logs'][n]={'inode':st.st_ino,'offset':st.st_size}
f=base/'before.tar.gz';r=subprocess.run(['/sbin/virtualmin','backup-domain','--domain','composr.duckdns.org','--dest',str(f),'--feature','mysql'],capture_output=True);(base/'backup.log').write_bytes(r.stdout+r.stderr);assert r.returncode==0
with tarfile.open(f)as t:
 for member in t.getmembers():
  if member.isfile():
   stream=t.extractfile(member)
   while stream.read(1048576):pass
b['backup_bytes']=f.stat().st_size
ns={};exec(Path('/root/composr-alpha28-installed-20261210/alpha28-sql-preservation.py').read_text().split('names=json.loads')[0],ns);_,_,rows=ns['table'](ns['sql'](f),'cms_incoming_uploads');assert len(rows)==25
(private/'incoming-before.json').write_text(json.dumps(list(rows.values()),indent=2));b['pending_files']={r['i_save_url']:sha(site/r['i_save_url'])for r in rows.values()}
with tarfile.open(base/'pending-before.tar.gz','x:gz')as t:
 for n in b['pending_files']:t.add(site/n,arcname=n,recursive=False)
with tarfile.open(base/'pending-before.tar.gz')as t:
 for n,h in b['pending_files'].items():assert hashlib.sha256(t.extractfile(n).read()).hexdigest()==h
(base/'baseline-pre-payload.json').write_text(json.dumps(b,indent=2))
transfer=json.loads(Path('/root/purrrr-transfer.json').read_text())
for name,raw in transfer.items():(private/name).write_bytes(base64.b64decode(raw))
repo=Path('/root/composr-catalogue-refresh-20261205/core');import re
names=re.findall(r"'([^']+)'",(repo/'sources_custom/hooks/systems/addon_registry/purrrr.php').read_text().split('public function get_file_list()')[1].split(');',1)[0]);expected={n:sha(repo/n)for n in names};assert len(expected)==83 and all(not(site/n).exists()for n in expected)
_,_,iotds=ns['table'](ns['sql'](f),'cms_iotd');(private/'before-iotd.json').write_text(json.dumps(list(iotds.values())));b['before_iotd_ids']=[r['id']for r in iotds.values()];b['before_iotd_rows']=list(iotds.values());
(private/'install-lease.json').write_text(json.dumps({'enabled':True}));(private/'expected-seeds.json').write_text(json.dumps(json.loads(Path('/root/purrrr-seeds.json').read_text())));
(private/'expected.json').write_text(json.dumps(expected,indent=2))
for target,source in ((page,'purrrr-owned-page.php'),(hook,'purrrr-owned-startup.php')):
 target.write_bytes((private/source).read_bytes());target.chmod(0o644);os.chown(target,1003,1003);b['fixtures'][str(target.relative_to(site))]=sha(target)
assert len(b['fixtures'])==606
b['target_expected']=expected;(base/'baseline.json').write_text(json.dumps(b,indent=2))
for p in private.iterdir():p.chmod(0o600);os.chown(p,1003,1003)
for v in('82','83','84','85'):
 for p in private.glob('*.php'):
  r=subprocess.run(['/opt/remi/php'+v+'/root/usr/bin/php','-l',str(p)],capture_output=True);assert r.returncode==0 and not r.stderr
r=subprocess.run(['systemd-run','--unit=w15-purrrr-restore-1212','--on-active=45m','/sbin/virtualmin','modify-web','--domain','composr.duckdns.org','--php-version','8.2'],capture_output=True);(base/'timer.log').write_bytes(r.stdout+r.stderr);assert r.returncode==0
print('PURRRR_READY',json.dumps({'backup_bytes':b['backup_bytes'],'logs':len(b['logs']),'pending_rows_files':len(b['pending_files']),'fixtures':len(b['fixtures'])}))
