"""Collect native no-delivery previews and exact pending-file/row recovery evidence."""
from pathlib import Path
import hashlib,json,re,subprocess,tarfile,time
base=Path('/root/composr-newsletter-preview-20261211');private=Path('/home/composr/w15-newsletter-preview-live-20261211');site=Path('/home/composr/public_html')
def sha(p):return hashlib.sha256(p.read_bytes()).hexdigest()
b=json.loads((base/'baseline.json').read_text());after=base/'after-restored.tar.gz';assert not after.exists()
r=subprocess.run(['/sbin/virtualmin','backup-domain','--domain','composr.duckdns.org','--dest',str(after),'--feature','mysql'],capture_output=True);(base/'after-backup.log').write_bytes(r.stdout+r.stderr);assert r.returncode==0
with tarfile.open(after)as t:
 for member in t.getmembers():
  if member.isfile():
   f=t.extractfile(member)
   while f.read(1048576):pass
ns={};exec(Path('/root/composr-alpha28-installed-20261210/alpha28-sql-preservation.py').read_text().split('names=json.loads')[0],ns)
names=list(json.loads(Path('/root/composr-newsletter-upload-resume-20261211/upload-metrics.json').read_text())['independent_sql']['tables'])+['logged_mail_messages','post_tokens'];a,c=ns['sql'](base/'before.tar.gz'),ns['sql'](after);comparison=ns['compare'](base/'before.tar.gz',after,names)
assert comparison['before_tables']==comparison['after_tables']==237 and comparison['added_tables']==comparison['removed_tables']==comparison['changed_schema']==[]
new_uploads=[]
for name,row in comparison['tables'].items():
 if name=='post_tokens':assert set(row['changed_fields'])<={'usage_tally'};continue
 assert row['removed_keys']==0 and not row['changed_fields']
 if name!='incoming_uploads':assert row['before_rows']==row['after_rows']and row['added_keys']==0;continue
 _,_,old=ns['table'](a,'cms_incoming_uploads');_,_,new=ns['table'](c,'cms_incoming_uploads')
 for key in new.keys()-old.keys():
  x=new[key];match=re.fullmatch(r'preview-(82|83|84|85)-(text|html)(?: \(\d+\))?\.csv',x['i_orig_filename']);assert match
  p=site/x['i_save_url'];expected=json.loads((private/('expected-'+match[1]+'-'+match[2]+'.json')).read_text());assert sha(p)==expected['sha256'];new_uploads.append({'id':x['id'],'path':x['i_save_url'],'php':match[1],'case':match[2],'sha256':sha(p)})
assert len(new_uploads)==9
m={'end_epoch':time.time(),'before_backup_bytes':b['backup_bytes'],'after_backup_bytes':after.stat().st_size,'independent_sql':comparison,'native':{},'failed_reports':{},'new_uploads_retained':new_uploads,'logs':{},'syntax':{}}
for v in ('82','83','84','85'):
 m['native'][v]={}
 for case in ('text','html'):
  reports=[(p,json.loads(p.read_text()))for p in private.glob('preview-php'+v+'-'+case+'.json*')];passing=[d for p,d in reports if d.get('checks')and all(d['checks'].values())and not d.get('error')];assert len(passing)==1
  d=passing[0];assert d['sapi']=='fpm-fcgi'and d['write_attempts']==0 and d['native_csrf_inserts']==1 and d['native_plupload']and not d['native_php_uploaded_file']and d['csv_rows']==2;m['native'][v][case]=d
  for p,d in reports:
   if d.get('error')or not all(d['checks'].values()):m['failed_reports'][p.name]=d
 rows=[]
 for name in ('newsletter-preview-controller.php','newsletter-preview-page.php','newsletter-preview-commandr.php','newsletter-preview-restore-pending.php'):
  r=subprocess.run(['/opt/remi/php'+v+'/root/usr/bin/php','-l',str(private/name)],capture_output=True,text=True);rows.append({'file':name,'exit':r.returncode,'stderr':r.stderr});assert r.returncode==0 and not r.stderr
 (base/('syntax-'+v+'.json')).write_text(json.dumps(rows,indent=2));m['syntax'][v]={'checks':len(rows),'failures':0}
for i,(name,start)in enumerate(b['logs'].items()):
 p=Path(name);st=p.stat();complete=st.st_ino==start['inode']and st.st_size>=start['offset']
 with p.open('rb')as f:f.seek(start['offset']if complete else 0);raw=f.read()
 (base/('log-window-'+str(i)+'.txt')).write_bytes(raw);text=raw.decode(errors='replace');m['logs'][name]={'complete':complete,'start_inode':start['inode'],'end_inode':st.st_ino,'start_offset':start['offset'],'end_offset':st.st_size,'bytes':len(raw),'lines':len(raw.splitlines()),'php_diagnostic_lines':len(re.findall(r'^.*(?:PHP (?:Deprecated|Warning|Notice|Fatal)|ErrorException|TypeError|CMSException).*$',text,re.M|re.I)),'apache_codes':sorted(set(re.findall(r'AH\d+',text)))}
assert len(m['logs'])==7 and all(d['complete']for d in m['logs'].values())
j=subprocess.run(['journalctl','-t','composr-v10-test-cron','--since','@'+str(b['start_epoch']),'--until','@'+str(m['end_epoch']),'-o','json','--no-pager'],capture_output=True,check=True);(base/'cron-journal.jsonl').write_bytes(j.stdout);m['cron_journal_lines']=len(j.stdout.splitlines())
m['original_pending_rows']=json.loads((private/'pending-restored.json').read_text());assert m['original_pending_rows']['exact_original_rows']and m['original_pending_rows']['original_rows']==12
m['original_pending_files']=json.loads((base/'pending-files-restored.json').read_text());assert len(m['original_pending_files'])==12 and all(sha(site/x['path'])==x['exact_prebatch_sha256']for x in m['original_pending_files'])
m['original_pending_archive']={'bytes':(base/'pending-before.tar.gz').stat().st_size,'sha256':sha(base/'pending-before.tar.gz'),'files':12}
m['retained_fixtures']={n:sha(site/n)==h for n,h in b['fixtures'].items()};assert len(m['retained_fixtures'])==112 and all(m['retained_fixtures'].values());manifest=dict(b['fixtures']);manifest.update({r['path']:r['sha256']for r in new_uploads});assert len(manifest)==121;(base/'retained-fixture-manifest.json').write_text(json.dumps(manifest,indent=2));m['retained_fixture_count']=len(manifest)
m['expected_files_preserved']={n:sha(private/n)==h for n,h in b['expected_hashes'].items()};assert all(m['expected_files_preserved'].values())
m['config_file_preserved']=sha(site/'_config.php')==b['config_sha256'];m['original_float_preserved']=sha(site/'sources_custom/hooks/systems/fields/float.php')==b['float_sha256'];assert m['config_file_preserved']and m['original_float_preserved']
m['native_checks']=sum(len(d['checks'])for matrix in m['native'].values()for d in matrix.values());m['native_browser_preview_cases']=8;m['native_csrf_inserts_in_passing_cases']=8
m['restored']=json.loads((private/'final-php82.json').read_text());assert m['restored']['php']=='8.2.36'and all(m['restored']['checks'].values())
m['timer']=subprocess.run(['systemctl','is-active','w15-preview-restore-1211.timer'],capture_output=True,text=True).stdout.strip();assert m['timer']=='inactive'
m['indexer_held']=sha(Path('/home/composr/w15-nusearch-live-20261209/held-composr_fulltext_indexer.php'))=='b92490e04a181ddc7b4848b3e91af4801c6916f24dec507394b3af1158554306'and not(site/'sources_custom/hooks/systems/cron/composr_fulltext_indexer.php').exists();assert m['indexer_held'];m['probe_hashes']={p.name:sha(p)for p in private.glob('*.php')}
for p in (base/'preview-metrics.json',private/'preview-metrics.json'):p.write_text(json.dumps(m,indent=2)+'\n')
print(json.dumps({'native_checks':m['native_checks'],'preview_cases':8,'failed_reports':len(m['failed_reports']),'pending_restored':m['original_pending_rows'],'files_verified':len(m['original_pending_files']),'backup_bytes':m['after_backup_bytes'],'logs':m['logs']}))
