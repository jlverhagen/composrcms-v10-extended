"""Fresh backup and private populated CSV masters; no subscriber writes here."""
import base64,csv,hashlib,io,json,os,subprocess,tarfile,time
from pathlib import Path
base=Path('/root/composr-newsletter-populated-20261210');private=Path('/home/composr/w15-newsletter-populated-live-20261210');site=Path('/home/composr/public_html')
assert os.geteuid()==0 and not base.exists()and not private.exists()
base.mkdir(mode=0o700);private.mkdir(mode=0o700);os.chown(private,1003,1003)
def sha(p):return hashlib.sha256(p.read_bytes()).hexdigest()
held=Path('/home/composr/w15-nusearch-live-20261209/held-composr_fulltext_indexer.php');assert sha(held)=='b92490e04a181ddc7b4848b3e91af4801c6916f24dec507394b3af1158554306'and not(site/'sources_custom/hooks/systems/cron/composr_fulltext_indexer.php').exists()
for name,raw in json.loads(Path('/root/csvpop-transfer.json').read_text()).items():(private/name).write_bytes(base64.b64decode(raw))
for v in ('82','83','84','85'):
 folder=private/'fixtures'/v;folder.mkdir(parents=True)
 emails=['w15_csv_pop_1210_'+v+'_'+c+'@example.invalid'for c in 'abcd']
 common={'join_time':1796126400,'code_confirm':9321,'the_password':'owned-synthetic-hash','pass_salt':'owned-salt','language':'EN'}
 names=[('Zoë, "Alpha"','Müller'),('Back\\slash','Quote "Beta"'),('Tamil தமிழ்','semi;colon'),('Reordered','Owned')]
 expected={e:dict(common,n_forename=f,n_surname=s)for e,(f,s)in zip(emails,names)}
 header=['email','forename','surname','hash','salt','confirm code','join date']
 rows=[[e,f,s,common['the_password'],common['pass_salt'],9321,'2026-12-01T12:00:00+00:00']for e,(f,s)in zip(emails,names)]
 def write(name,rows,delimiter=',',ending='\n'):
  out=io.StringIO(newline='');w=csv.writer(out,delimiter=delimiter,lineterminator=ending);w.writerows(rows);(folder/(name+'.csv')).write_bytes(out.getvalue().encode())
 write('comma-create',[header,*rows[:2]])
 write('semicolon-create',[header,rows[2]],';','\r\n')
 order=[1,0,2,5,6,3,4];write('reordered-create',[[header[i]for i in order],[rows[3][i]for i in order]])
 update=[['email','forename','surname'],[emails[0],'Updated Ω','Owned update']]
 write('update-existing',update);write('duplicate-existing',update)
 write('change-level',[['email','level'],[emails[0],3]])
 write('unsubscribe',[['email'],[emails[0]]])
 (folder/'expected.json').write_text(json.dumps({'emails':emails,'initial':expected},ensure_ascii=False,indent=2))
previous=json.loads(Path('/root/composr-nusearch-alpha105-20261210/baseline.json').read_text())
baseline={'start_epoch':int(time.time()),'fixtures':{n:sha(site/n)for n in previous['fixtures']},'logs':{},'config_sha256':sha(site/'_config.php'),'protected_float_sha256':sha(site/'sources_custom/hooks/systems/fields/float.php')}
assert baseline['fixtures']==previous['fixtures']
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
r=subprocess.run(['systemd-run','--unit=w15-csvpop-restore-1210','--on-active=45m','/sbin/virtualmin','modify-web','--domain','composr.duckdns.org','--php-version','8.2'],capture_output=True);(base/'restore-timer.log').write_bytes(r.stdout+r.stderr);assert r.returncode==0
print('PREPARED readable backup',backup.stat().st_size,'seven logs',len(baseline['logs']),'website fixtures',len(baseline['fixtures']),'private masters',len(baseline['masters']))
