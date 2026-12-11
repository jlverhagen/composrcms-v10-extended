"""Fresh backup and private populated CSV masters; no subscriber writes here."""
import base64,csv,hashlib,io,json,os,subprocess,tarfile,time
from pathlib import Path
base=Path('/root/composr-newsletter-language-20261211');private=Path('/home/composr/w15-newsletter-language-live-20261211');site=Path('/home/composr/public_html')
assert os.geteuid()==0 and not base.exists()and not private.exists()
base.mkdir(mode=0o700);private.mkdir(mode=0o700);os.chown(private,1003,1003)
def sha(p):return hashlib.sha256(p.read_bytes()).hexdigest()
held=Path('/home/composr/w15-nusearch-live-20261209/held-composr_fulltext_indexer.php');assert sha(held)=='b92490e04a181ddc7b4848b3e91af4801c6916f24dec507394b3af1158554306'and not(site/'sources_custom/hooks/systems/cron/composr_fulltext_indexer.php').exists()
for name,raw in json.loads(Path('/root/csvlanguage-transfer.json').read_text()).items():(private/name).write_bytes(base64.b64decode(raw))
for v in ('82','83','84','85'):
 folder=private/'fixtures'/v;folder.mkdir(parents=True);emails=[];cases={}
 for i,name in enumerate(('hash-before-language','language-before-hash')):
  email='w15_csv_language_1211_'+v+'_'+str(i)+'@example.invalid';emails.append(email)
  header=['email','hash','language','confirm code'] if i==0 else ['email','language','hash','confirm code']
  row=[email,'owned-language-hash','TA',9321]if i==0 else[email,'TA','owned-language-hash',9321]
  out=io.StringIO(newline='');csv.writer(out,lineterminator='\n').writerows([header,row]);(folder/(name+'.csv')).write_bytes(out.getvalue().encode());cases[name]={'email':email,'buggy_hash':'TA'if i==0 else'owned-language-hash'}
 (folder/'expected.json').write_text(json.dumps({'emails':emails,'cases':cases},indent=2))
previous={'fixtures':json.loads(Path('/root/composr-newsletter-preview-20261211/retained-fixture-manifest.json').read_text()),'logs':json.loads(Path('/root/composr-newsletter-preview-20261211/baseline.json').read_text())['logs']}
baseline={'start_epoch':int(time.time()),'fixtures':{n:sha(site/n)for n in previous['fixtures']},'logs':{},'config_sha256':sha(site/'_config.php'),'protected_float_sha256':sha(site/'sources_custom/hooks/systems/fields/float.php')}
assert baseline['fixtures']==previous['fixtures'] and len(baseline['fixtures'])==121
for name in previous['logs']:
 st=Path(name).stat();baseline['logs'][name]={'inode':st.st_ino,'offset':st.st_size}
baseline['masters']={str(f.relative_to(private)):sha(f)for f in(private/'fixtures').rglob('*')if f.is_file()}
backup=base/'before.tar.gz';r=subprocess.run(['/sbin/virtualmin','backup-domain','--domain','composr.duckdns.org','--dest',str(backup),'--feature','mysql'],capture_output=True);(base/'before-backup.log').write_bytes(r.stdout+r.stderr);assert r.returncode==0
with tarfile.open(backup)as t:
 for member in t.getmembers():
  if member.isfile():
   stream=t.extractfile(member)
   while stream.read(1048576):pass
baseline['backup_bytes']=backup.stat().st_size;(base/'baseline.json').write_text(json.dumps(baseline,indent=2))
for f in [private,*private.rglob('*')]:f.chmod(0o700 if f.is_dir()else 0o600);os.chown(f,1003,1003)
r=subprocess.run(['systemd-run','--unit=w15-csvlanguage-restore-1211','--on-active=45m','/sbin/virtualmin','modify-web','--domain','composr.duckdns.org','--php-version','8.2'],capture_output=True);(base/'restore-timer.log').write_bytes(r.stdout+r.stderr);assert r.returncode==0
print('PREPARED readable backup',backup.stat().st_size,'seven logs',len(baseline['logs']),'website fixtures',len(baseline['fixtures']),'private masters',len(baseline['masters']))
