"""Fresh pre-install backup/baselines; corrected diagnostic footer, not rerun over retained directories."""
from pathlib import Path
import hashlib,json,os,subprocess,tarfile,time
assert os.geteuid()==0
base=Path('/root/composr-reported-content-20261213');private=Path('/home/composr/w15-reported-content-live-20261213');site=Path('/home/composr/public_html')
assert not base.exists() and not private.exists()
base.mkdir(mode=0o700);private.mkdir(mode=0o700);os.chown(private,1003,1003)
def sha(p):return hashlib.sha256(p.read_bytes()).hexdigest()
old=json.loads(Path('/root/composr-remote-grabber-20261213/retained-fixture-manifest.json').read_text());assert len(old)==723 and all(sha(site/n)==h for n,h in old.items())
assert sha(Path('/home/composr/w15-nusearch-live-20261209/held-composr_fulltext_indexer.php'))=='b92490e04a181ddc7b4848b3e91af4801c6916f24dec507394b3af1158554306' and not(site/'sources_custom/hooks/systems/cron/composr_fulltext_indexer.php').exists()
b={'start_epoch':int(time.time()),'fixtures':old,'logs':{},'config_sha256':sha(site/'_config.php'),'float_sha256':sha(site/'sources_custom/hooks/systems/fields/float.php')}
prior=json.loads(Path('/root/composr-remote-grabber-20261213/baseline.json').read_text())
for n in prior['logs']:
 st=Path(n).stat();b['logs'][n]={'inode':st.st_ino,'offset':st.st_size}
assert len(b['logs'])==7
f=base/'before.tar.gz';r=subprocess.run(['/sbin/virtualmin','backup-domain','--domain','composr.duckdns.org','--dest',str(f),'--feature','mysql'],capture_output=True);(base/'backup.log').write_bytes(r.stdout+r.stderr);assert r.returncode==0
with tarfile.open(f)as t:
 for m in t.getmembers():
  if m.isfile():
   s=t.extractfile(m)
   while s.read(1048576):pass
b['backup_bytes']=f.stat().st_size
ns={};exec(Path('/root/composr-alpha28-installed-20261210/alpha28-sql-preservation.py').read_text().split('names=json.loads')[0],ns);sql=ns['sql'](f)
_,_,pending=ns['table'](sql,'cms_incoming_uploads');assert len(pending)==25
(private/'incoming-before.json').write_text(json.dumps(list(pending.values()),indent=2));b['pending_files']={r['i_save_url']:sha(site/r['i_save_url'])for r in pending.values()}
with tarfile.open(base/'pending-before.tar.gz','x:gz')as t:
 for n in b['pending_files']:t.add(site/n,arcname=n,recursive=False)
with tarfile.open(base/'pending-before.tar.gz')as t:
 for n,h in b['pending_files'].items():assert hashlib.sha256(t.extractfile(n).read()).hexdigest()==h
repo=Path('/root/composr-catalogue-refresh-20261205/core');import re
names=re.findall(r"'([^']+)'",(repo/'sources_custom/hooks/systems/addon_registry/reported_content.php').read_text().split('public function get_file_list()')[1].split(');',1)[0]);expected={n:sha(repo/n)for n in names};assert len(expected)==5 and all(not(site/n).exists()for n in expected)
b['target_expected']=expected
for n in('preservation.php','state.json','preservation-commandr.php'):(private/n).write_bytes((Path('/home/composr/w15-referrals-live-20261212')/n).read_bytes())
(private/'original-state.json').write_bytes((private/'state.json').read_bytes());(private/'expected.json').write_text(json.dumps(expected,indent=2))
for p in private.iterdir():p.chmod(0o600);os.chown(p,1003,1003)
(base/'baseline.json').write_text(json.dumps(b,indent=2))
_,_,config=ns['table'](sql,'cms_config');opts=[r for r in config.values()if r['c_name']in('reported_times','reported_posts_forum','site_closed','default_lang','allow_international')]
_,_,mods=ns['table'](sql,'cms_modules');modules=[r for r in mods.values()if r['module_the_name']=='report_content']
_,_,rows=ns['table'](sql,'cms_w15_rg_1213');assert len(rows)==424 and sum(r['content']is None for r in rows.values())==404
_,_,vals=ns['table'](sql,'cms_values');paused={r['the_name']:r['the_value']for r in vals.values()if r['the_name']in('last_insult_time','last_disastr_time','last_downloads_followup_email_send','last_password_censor_time')};assert len(paused)==4 and set(paused.values())=={'2147483647'}
print('REPORTED_CONTENT_BASELINE',json.dumps({'backup_bytes':b['backup_bytes'],'seven_logs':len(b['logs']),'retained':len(old),'pending':len(pending),'config_rows':len(config),'options':opts,'modules':modules,'owned_prior_rows':len(rows),'paused':paused}))
