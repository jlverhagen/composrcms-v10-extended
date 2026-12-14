"""Collect ordinary native POST cases, exact pending recovery, SQL and all seven logs."""
from pathlib import Path
import hashlib,json,re,subprocess,tarfile,time
base=Path('/root/composr-newsletter-route-20261211');private=Path('/home/composr/w15-newsletter-route-live-20261211');site=Path('/home/composr/public_html');b=json.loads((base/'baseline.json').read_text())
def sha(p):return hashlib.sha256(p.read_bytes()).hexdigest()
after=base/'after-restored.tar.gz'
if not after.exists():
 r=subprocess.run(['/sbin/virtualmin','backup-domain','--domain','composr.duckdns.org','--dest',str(after),'--feature','mysql'],capture_output=True);(base/'after-backup.log').write_bytes(r.stdout+r.stderr);assert r.returncode==0
with tarfile.open(after)as t:
 for member in t.getmembers():
  if member.isfile():
   stream=t.extractfile(member)
   while stream.read(1048576):pass
state=json.loads(Path('/home/composr/w15-newsletter-guards-resume-live-20261211/state.json').read_text());names=[n for n in state['prior']if n not in('member_identity','balances')]+['incoming_uploads','logged_mail_messages','task_queue','post_tokens','autosave']
ns={};exec(Path('/root/composr-alpha28-installed-20261210/alpha28-sql-preservation.py').read_text().split('names=json.loads')[0],ns);comparison=ns['compare'](base/'before.tar.gz',after,names);a,c=ns['sql'](base/'before.tar.gz'),ns['sql'](after)
assert comparison['before_tables']==comparison['after_tables']==237 and comparison['added_tables']==comparison['removed_tables']==comparison['changed_schema']==[]
uploads=[]
for n,row in comparison['tables'].items():
 if n=='post_tokens':assert set(row['changed_fields'])<={'usage_tally'};continue
 assert row['removed_keys']==0 and not row['changed_fields'],n
 if n!='incoming_uploads':assert row['before_rows']==row['after_rows']and row['added_keys']==0,n;continue
 _,_,old=ns['table'](a,'cms_incoming_uploads');_,_,new=ns['table'](c,'cms_incoming_uploads')
 for key in new.keys()-old.keys():
  d=new[key];match=re.fullmatch(r'route-(82|83|84|85)(?: \(\d+\))?\.csv',d['i_orig_filename']);assert match
  expected=json.loads((private/('expected-'+match[1]+'.json')).read_text());assert sha(site/d['i_save_url'])==expected['sha256'];uploads.append({'id':d['id'],'path':d['i_save_url'],'php':match[1],'sha256':sha(site/d['i_save_url'])})
assert len(uploads)==4
schemas=lambda text:{m[1]:m[0]for m in re.finditer(r'CREATE TABLE `([^`]+)`.*?;\n',text,re.S)}
counter=lambda text:int(re.search(r'AUTO_INCREMENT=(\d+)',text)[1])if re.search(r'AUTO_INCREMENT=(\d+)',text)else 1
sa,sb=schemas(a),schemas(c);comparison['subscriber_counter']={'before':counter(sa['cms_newsletter_subscribers']),'after':counter(sb['cms_newsletter_subscribers']),'reset':False};assert comparison['subscriber_counter']=={'before':67,'after':71,'reset':False}
m={'end_epoch':time.time(),'before_backup_bytes':b['backup_bytes'],'after_backup_bytes':after.stat().st_size,'independent_sql':comparison,'native':{},'failed_reports':{},'new_uploads_retained':uploads,'logs':{},'syntax':{}}
for v in('82','83','84','85'):
 reports=[(p,json.loads(p.read_text()))for p in private.glob('route-php'+v+'.json*')];passing=[d for p,d in reports if d.get('checks')and not d.get('error')and all(d['checks'].values())];assert len(passing)==1
 d=passing[0];assert d['sapi']=='fpm-fcgi'and d['stage']=='after_native_route'and d['native_plupload']and not d['native_php_uploaded_file'];m['native'][v]=d
 for p,d in reports:
  if d.get('error'):m['failed_reports'][p.name]=d
 for p in private.glob('route-preflight-php'+v+'*.json'):m['failed_reports'][p.name]=json.loads(p.read_text())
 checks=0
 for n in('newsletter-route-observer.php','newsletter-route-startup.php','newsletter-route-preflight.php','newsletter-route-restore-pending.php','newsletter-route-report.php'):
  r=subprocess.run(['/opt/remi/php'+v+'/root/usr/bin/php','-l',str(private/n)],capture_output=True);assert r.returncode==0 and not r.stderr;checks+=1
 m['syntax'][v]={'checks':checks,'failures':0}
m['browser']=json.loads((base/'browser.json').read_text());assert len(m['browser'])==4 and all(d['ordinary_route']and d['uploaded_complete']and d['submitted']and d['imported_one']for d in m['browser'])
for i,(n,start)in enumerate(b['logs'].items()):
 p=Path(n);st=p.stat();complete=st.st_ino==start['inode']and st.st_size>=start['offset']
 with p.open('rb')as stream:stream.seek(start['offset']if complete else 0);raw=stream.read()
 (base/('log-window-'+str(i)+'.txt')).write_bytes(raw);text=raw.decode(errors='replace');m['logs'][n]={'complete':complete,'start_inode':start['inode'],'end_inode':st.st_ino,'start_offset':start['offset'],'end_offset':st.st_size,'bytes':len(raw),'lines':len(raw.splitlines()),'php_diagnostic_lines':len(re.findall(r'^.*(?:PHP (?:Deprecated|Warning|Notice|Fatal)|ErrorException|TypeError|CMSException).*$',text,re.M|re.I)),'apache_codes':sorted(set(re.findall(r'AH\d+',text)))}
assert len(m['logs'])==7 and all(d['complete']for d in m['logs'].values())
j=subprocess.run(['journalctl','-t','composr-v10-test-cron','--since','@'+str(b['start_epoch']),'--until','@'+str(m['end_epoch']),'-o','json','--no-pager'],capture_output=True,check=True);(base/'cron-journal.jsonl').write_bytes(j.stdout);m['cron_journal_lines']=len(j.stdout.splitlines())
m['retained_fixtures']={n:sha(site/n)==h for n,h in b['fixtures'].items()};assert len(m['retained_fixtures'])==130 and all(m['retained_fixtures'].values());manifest=dict(b['fixtures']);manifest.update({d['path']:d['sha256']for d in uploads});assert len(manifest)==134;(base/'retained-fixture-manifest.json').write_text(json.dumps(manifest,indent=2));m['retained_manifest_count']=134
m['original_pending_rows']=json.loads((private/'pending-restored.json').read_text());assert m['original_pending_rows']['original_rows']==21 and m['original_pending_rows']['exact_original_rows']and m['original_pending_rows']['total_rows']==25
m['original_pending_files']=json.loads((base/'pending-files-restored.json').read_text());assert len(m['original_pending_files'])==21 and all(sha(site/d['path'])==d['exact_prebatch_sha256']for d in m['original_pending_files'])
m['expected_files']={n:sha(private/n)==h for n,h in b['expected_hashes'].items()};assert all(m['expected_files'].values())
m['lease']=json.loads((private/'lease.json').read_text());assert not m['lease']['enabled']and set(m['lease']['cases'].values())=={'done'}
m['config_preserved']=sha(site/'_config.php')==b['config_sha256'];m['float_preserved']=sha(site/'sources_custom/hooks/systems/fields/float.php')==b['float_sha256'];assert m['config_preserved']and m['float_preserved']
m['restored']=json.loads((private/'final-php82.json').read_text());assert m['restored']['php']=='8.2.36'and all(m['restored']['checks'].values())
m['timer']=subprocess.run(['systemctl','is-active','w15-newsletter-route-restore-1211.timer'],capture_output=True,text=True).stdout.strip();assert m['timer']=='inactive'
m['indexer_held']=sha(Path('/home/composr/w15-nusearch-live-20261209/held-composr_fulltext_indexer.php'))=='b92490e04a181ddc7b4848b3e91af4801c6916f24dec507394b3af1158554306'and not(site/'sources_custom/hooks/systems/cron/composr_fulltext_indexer.php').exists();assert m['indexer_held']
m['native_checks']=sum(len(d['checks'])for d in m['native'].values());m['ordinary_browser_post_cases']=4;m['scope']='Four actual ordinary admin-route POSTs with native CSRF filtering, real native-plupload CSV handling, actual controller/task and MySQL; supported immediate-task selector and conditional observer request-local logging/no-email containment. No auth/CSRF/upload/controller/task substitutes. Positive super-admin route only; negative authorization/CSRF, plain multipart fallback and delivery/scheduling untested.'
for p in(base/'route-metrics.json',private/'route-metrics.json'):p.write_text(json.dumps(m,indent=2)+'\n')
archive=base/'pending-upload-fixtures-final.tar.gz';paths={d['path']for d in m['original_pending_files']}|{d['path']for d in uploads};assert len(paths)==25
if not archive.exists():
 with tarfile.open(archive,'w:gz')as t:
  for n in sorted(paths):t.add(site/n,arcname='site/'+n,recursive=False)
  t.add(base/'retained-fixture-manifest.json',arcname='retained-fixture-manifest.json',recursive=False);t.add(base/'route-metrics.json',arcname='pre-archive-route-metrics.json',recursive=False);t.add(private/'incoming-before.json',arcname='incoming-before.json',recursive=False)
with tarfile.open(archive)as t:
 assert len(t.getmembers())==28
 for member in t.getmembers():
  if member.isfile():
   stream=t.extractfile(member)
   while stream.read(1048576):pass
m['final_pending_archive']={'files':25,'members':28,'bytes':archive.stat().st_size,'sha256':sha(archive)}
for p in(base/'route-metrics.json',private/'route-metrics.json'):p.write_text(json.dumps(m,indent=2)+'\n')
print(json.dumps({'native_checks':m['native_checks'],'ordinary_posts':4,'tables':len(comparison['tables']),'logs':m['logs'],'failed_reports':len(m['failed_reports'])}))
