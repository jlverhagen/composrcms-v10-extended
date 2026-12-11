"""Prepare contained published NuSearch retest; never restore/run the cron hook."""
import base64,hashlib,json,os,subprocess,tarfile,time,urllib.request
from pathlib import Path
base=Path('/root/composr-nusearch-alpha105-20261210');private=Path('/home/composr/w15-nusearch-alpha105-live-20261210');site=Path('/home/composr/public_html')
assert os.geteuid()==0 and not base.exists() and not private.exists()
base.mkdir(mode=0o700);private.mkdir(mode=0o700);os.chown(private,1003,1003)
def sha(p):return hashlib.sha256(p.read_bytes()).hexdigest()
held=Path('/home/composr/w15-nusearch-live-20261209/held-composr_fulltext_indexer.php')
assert sha(held)=='b92490e04a181ddc7b4848b3e91af4801c6916f24dec507394b3af1158554306' and not(site/'sources_custom/hooks/systems/cron/composr_fulltext_indexer.php').exists()
release=json.load(urllib.request.urlopen('https://api.github.com/repos/jlverhagen/composrcms-v10-extended-hub/releases/tags/addons-2026.12.1-alpha.105'))
asset=next(a for a in release['assets']if a['name']=='nusearch-10.x.tar');pkg=base/asset['name'];pkg.write_bytes(urllib.request.urlopen(asset['browser_download_url']).read());assert sha(pkg)=='5909698edb72cf4b375316145f254270043199a0fc3fe96883c42bb0ba59100e'
rows=[]
with tarfile.open(pkg)as t:
 for member in t.getmembers():
  if not member.isfile() or member.name=='addon.inf':continue
  name=member.name;assert not name.startswith('/') and '..' not in Path(name).parts
  raw=t.extractfile(member).read();dest=held if name=='sources_custom/hooks/systems/cron/composr_fulltext_indexer.php'else site/name
  h=hashlib.sha256(raw).hexdigest();assert dest.is_file()and sha(dest)==h,(name,'unexpected installed difference')
  rows.append({'path':name,'packaged_sha256':h,'installed_path':str(dest),'held':dest==held})
assert len(rows)==9 and sum(r['held']for r in rows)==1
for dest in (base/'payload-comparison.json',private/'payload-comparison.json'):dest.write_text(json.dumps(rows,indent=2));dest.chmod(0o600)
os.chown(private/'payload-comparison.json',1003,1003)
repo=Path('/root/composr-catalogue-refresh-20261205/core/docs/extended/probes')
# Updated probes are supplied separately in the reviewed transfer bundle.
bundle=json.loads(Path('/root/nu105-transfer.json').read_text())
for name,raw in bundle.items():
 f=private/name;f.write_bytes(base64.b64decode(raw));f.chmod(0o600);os.chown(f,1003,1003)
previous=json.loads(Path('/root/composr-data-mappr-alpha105-20261210/baseline.json').read_text())
baseline={'start_epoch':int(time.time()),'fixtures':{n:sha(site/n)for n in previous['fixtures']},'logs':{},'config_sha256':sha(site/'_config.php'),'protected_float_sha256':sha(site/'sources_custom/hooks/systems/fields/float.php')}
assert baseline['fixtures']==previous['fixtures']
for name in previous['logs']:
 st=Path(name).stat();baseline['logs'][name]={'inode':st.st_ino,'offset':st.st_size}
backup=base/'before.tar.gz';r=subprocess.run(['/sbin/virtualmin','backup-domain','--domain','composr.duckdns.org','--dest',str(backup),'--feature','mysql'],capture_output=True);(base/'before-backup.log').write_bytes(r.stdout+r.stderr);assert r.returncode==0
with tarfile.open(backup)as t:
 for member in t.getmembers():
  if member.isfile():
   stream=t.extractfile(member)
   while stream.read(1048576):pass
baseline['backup_bytes']=backup.stat().st_size;(base/'baseline.json').write_text(json.dumps(baseline,indent=2))
r=subprocess.run(['systemd-run','--unit=w15-nusearch-alpha105-restore-1210','--on-active=45m','/sbin/virtualmin','modify-web','--domain','composr.duckdns.org','--php-version','8.2'],capture_output=True);(base/'restore-timer.log').write_bytes(r.stdout+r.stderr);assert r.returncode==0
print('PREPARED',len(rows),'payloads, 8 live + 1 held; readable backup bytes',backup.stat().st_size,'logs',len(baseline['logs']),'fixtures',len(baseline['fixtures']))
