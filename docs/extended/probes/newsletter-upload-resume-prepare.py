"""Fresh resume baseline; reuse and preserve all previously prepared fixtures."""
from pathlib import Path
import hashlib,json,os,subprocess,tarfile,time
base=Path('/root/composr-newsletter-upload-resume-20261211');site=Path('/home/composr/public_html');private=Path('/home/composr/w15-newsletter-upload-live-20261210')
assert os.geteuid()==0 and not base.exists();base.mkdir(mode=0o700)
def sha(p):return hashlib.sha256(p.read_bytes()).hexdigest()
old=json.loads(Path('/root/composr-newsletter-upload-20261210/baseline.json').read_text())
b={'start_epoch':int(time.time()),'fixtures':{n:sha(site/n)for n in old['fixtures']},'logs':{},'config_sha256':sha(site/'_config.php'),'protected_float_sha256':sha(site/'sources_custom/hooks/systems/fields/float.php'),'private_expected':{n:sha(private/n)for n in old['private_expected']},'probe_hashes':{p.name:sha(p)for p in private.glob('newsletter-upload-*.php')}}
assert b['fixtures']==old['fixtures']and b['private_expected']==old['private_expected']and len(b['fixtures'])==89
assert sha(Path('/home/composr/w15-nusearch-live-20261209/held-composr_fulltext_indexer.php'))=='b92490e04a181ddc7b4848b3e91af4801c6916f24dec507394b3af1158554306'and not(site/'sources_custom/hooks/systems/cron/composr_fulltext_indexer.php').exists()
for name in old['logs']:
 st=Path(name).stat();b['logs'][name]={'inode':st.st_ino,'offset':st.st_size}
f=base/'before.tar.gz';r=subprocess.run(['/sbin/virtualmin','backup-domain','--domain','composr.duckdns.org','--dest',str(f),'--feature','mysql'],capture_output=True);(base/'before-backup.log').write_bytes(r.stdout+r.stderr);assert r.returncode==0
with tarfile.open(f)as t:
 for member in t.getmembers():
  if member.isfile():
   stream=t.extractfile(member)
   while stream.read(1048576):pass
b['backup_bytes']=f.stat().st_size;(base/'baseline.json').write_text(json.dumps(b,indent=2))
r=subprocess.run(['systemd-run','--unit=w15-csvupload-resume-restore-1211','--on-active=45m','/sbin/virtualmin','modify-web','--domain','composr.duckdns.org','--php-version','8.2'],capture_output=True);(base/'timer.log').write_bytes(r.stdout+r.stderr);assert r.returncode==0
print('RESUME_READY readable backup',f.stat().st_size,'logs',len(b['logs']),'retained fixtures',len(b['fixtures']))
