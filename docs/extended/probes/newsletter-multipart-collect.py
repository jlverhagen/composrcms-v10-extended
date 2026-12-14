"""Collect actual PHP multipart imports and native missing-CSRF denials."""
from pathlib import Path
import hashlib,json,re,subprocess,tarfile,time
base=Path('/root/composr-newsletter-multipart-20261212');private=Path('/home/composr/w15-newsletter-multipart-live-20261212');site=Path('/home/composr/public_html');b=json.loads((base/'baseline.json').read_text())
def sha(p):return hashlib.sha256(p.read_bytes()).hexdigest()
after=base/'after-restored.tar.gz'
if not after.exists():
 r=subprocess.run(['/sbin/virtualmin','backup-domain','--domain','composr.duckdns.org','--dest',str(after),'--feature','mysql'],capture_output=True);(base/'after-backup.log').write_bytes(r.stdout+r.stderr);assert r.returncode==0
with tarfile.open(after)as t:
 for member in t.getmembers():
  if member.isfile():
   stream=t.extractfile(member)
   while stream.read(1048576):pass
state=json.loads(Path('/home/composr/w15-newsletter-multipart-reconcile-v2-live-20261212/state.json').read_text());names=[n for n in state['prior']if n not in('member_identity','balances')]+['incoming_uploads','logged_mail_messages','task_queue','post_tokens','autosave']
ns={};exec(Path('/root/composr-alpha28-installed-20261210/alpha28-sql-preservation.py').read_text().split('names=json.loads')[0],ns);comparison=ns['compare'](base/'before.tar.gz',after,names)
assert comparison['before_tables']==comparison['after_tables']==237 and comparison['added_tables']==comparison['removed_tables']==comparison['changed_schema']==[]
for n,row in comparison['tables'].items():
 if n=='post_tokens':assert row['removed_keys']==0 and set(row['changed_fields'])<={'usage_tally'};continue
 assert row['before_rows']==row['after_rows']and row['added_keys']==row['removed_keys']==0 and not row['changed_fields'],(n,row)
a,c=ns['sql'](base/'before.tar.gz'),ns['sql'](after);counter=lambda text:int(re.search(r'AUTO_INCREMENT=(\d+)',re.search(r'CREATE TABLE `cms_newsletter_subscribers`.*?;\n',text,re.S)[0])[1]);comparison['subscriber_counter']={'before':counter(a),'after':counter(c),'reset':False};assert comparison['subscriber_counter']=={'before':71,'after':75,'reset':False}
m={'end_epoch':time.time(),'before_backup_bytes':b['backup_bytes'],'after_backup_bytes':after.stat().st_size,'independent_sql':comparison,'native':{},'negative':{},'failed_reports':{},'logs':{},'syntax':{}}
for v in('82','83','84','85'):
 reports=[(p,json.loads(p.read_text()))for p in private.glob('route-php'+v+'.json*')];passing=[d for p,d in reports if d.get('checks')and not d.get('error')and all(d['checks'].values())];assert len(passing)==1
 d=passing[0];assert d['sapi']=='fpm-fcgi'and d['stage']=='after_native_route'and not d['native_plupload']and d['native_php_uploaded_file'];m['native'][v]=d
 d=json.loads((private/('negative-php'+v+'.json')).read_text());assert d['sapi']=='fpm-fcgi'and not d.get('error')and d.get('checks')and all(d['checks'].values());m['negative'][v]=d
 for p,d in reports:
  if d.get('error'):m['failed_reports'][p.name]=d
 for p in private.glob('route-preflight-php'+v+'*.json'):m['failed_reports'][p.name]=json.loads(p.read_text())
 checks=0
 for p in private.glob('newsletter-multipart-*.php'):
  r=subprocess.run(['/opt/remi/php'+v+'/root/usr/bin/php','-l',str(p)],capture_output=True);assert r.returncode==0 and not r.stderr;checks+=1
 m['syntax'][v]={'checks':checks,'failures':0}
m['browser']=json.loads((base/'browser.json').read_text());assert len(m['browser'])==8
assert sum(d['mode']=='positive'and d.get('imported_one',False)and d['csrf_inputs']==1 for d in m['browser'])==4
assert sum(d['mode']=='negative'and d.get('native_denial',False)and d['csrf_inputs']==0 for d in m['browser'])==4
for i,(n,start)in enumerate(b['logs'].items()):
 p=Path(n);st=p.stat();complete=st.st_ino==start['inode']and st.st_size>=start['offset']
 with p.open('rb')as stream:stream.seek(start['offset']if complete else 0);raw=stream.read()
 (base/('log-window-'+str(i)+'.txt')).write_bytes(raw);text=raw.decode(errors='replace');m['logs'][n]={'complete':complete,'start_inode':start['inode'],'end_inode':st.st_ino,'start_offset':start['offset'],'end_offset':st.st_size,'bytes':len(raw),'lines':len(raw.splitlines()),'php_diagnostic_lines':len(re.findall(r'^.*(?:PHP (?:Deprecated|Warning|Notice|Fatal)|ErrorException|TypeError|CMSException).*$',text,re.M|re.I)),'apache_codes':sorted(set(re.findall(r'AH\d+',text)))}
assert len(m['logs'])==7 and all(d['complete']for d in m['logs'].values())
j=subprocess.run(['journalctl','-t','composr-v10-test-cron','--since','@'+str(b['start_epoch']),'--until','@'+str(m['end_epoch']),'-o','json','--no-pager'],capture_output=True,check=True);(base/'cron-journal.jsonl').write_bytes(j.stdout);m['cron_journal_lines']=len(j.stdout.splitlines())
m['retained_fixtures']={n:sha(site/n)==h for n,h in b['fixtures'].items()};assert len(m['retained_fixtures'])==141 and all(m['retained_fixtures'].values());(base/'retained-fixture-manifest.json').write_text(json.dumps(b['fixtures'],indent=2));m['retained_manifest_count']=141
m['original_pending_rows']=json.loads((private/'pending-restored.json').read_text());assert m['original_pending_rows']['original_rows']==25 and m['original_pending_rows']['exact_original_rows']and m['original_pending_rows']['total_rows']==25
m['original_pending_files']=json.loads((base/'pending-files-restored.json').read_text());assert len(m['original_pending_files'])==25 and all(sha(site/d['path'])==d['exact_prebatch_sha256']for d in m['original_pending_files'])
m['expected_files']={n:sha(private/n)==h for n,h in b['expected_hashes'].items()};assert all(m['expected_files'].values())
m['lease']=json.loads((private/'lease.json').read_text());assert not m['lease']['enabled']and set(m['lease']['cases'].values())=={'done'}
m['config_preserved']=sha(site/'_config.php')==b['config_sha256'];m['float_preserved']=sha(site/'sources_custom/hooks/systems/fields/float.php')==b['float_sha256'];assert m['config_preserved']and m['float_preserved']
m['restored']=json.loads((private/'final-php82.json').read_text());assert m['restored']['php']=='8.2.36'and all(m['restored']['checks'].values())
m['timer']=subprocess.run(['systemctl','is-active','w15-newsletter-multipart-restore-1212.timer'],capture_output=True,text=True).stdout.strip();assert m['timer']=='inactive'
m['indexer_held']=sha(Path('/home/composr/w15-nusearch-live-20261209/held-composr_fulltext_indexer.php'))=='b92490e04a181ddc7b4848b3e91af4801c6916f24dec507394b3af1158554306'and not(site/'sources_custom/hooks/systems/cron/composr_fulltext_indexer.php').exists();assert m['indexer_held']
m['positive_native_checks']=sum(len(d['checks'])for d in m['native'].values());m['negative_native_checks']=sum(len(d['checks'])for d in m['negative'].values());m['ordinary_browser_post_cases']=8
m['prebatch_drift']=json.loads(Path('/root/composr-newsletter-multipart-reconcile-20261212/proof.json').read_text());m['guard_current']='/home/composr/w15-newsletter-multipart-reconcile-v2-live-20261212/preservation.php'
m['adapter_failed_form']=json.loads((base/'failed-form-get.json').read_text());m['scope']='Four actual ordinary native PHP multipart imports and four native missing-CSRF denials across PHP8.2-8.5; alternate owned form generated using native non-plupload field helper and native positive token. No original form JS-disabled fallback rendering or negative auth/send/delivery/scheduling acceptance. Supported immediate selector, conditional observer request-local no-email/logging containment. All data preserved against fresh pre-batch baseline; one preexisting visiting-points counter drift retained without reverting. Failed adapter GET and raw seven logs retained.'
log0=(base/'log-window-0.txt').read_text();assert len(log0.splitlines())==2 and all('ob_clean()'in line and 'newsletter-multipart-observer.php' in line for line in log0.splitlines())
assert all(d['php_diagnostic_lines']==(2 if n.endswith('/data_custom/errorlog.php')else 0)for n,d in m['logs'].items())
m['log_classification']={'audit_form_adapter_notice_lines':2,'unexpected_native_import_php_diagnostic_lines':0,'note':'Two CMS errorlog entries are one retained failed form GET ob_clean notice and its CMS mirror. Corrected before any POST. No native import/CSRF PHP diagnostics.'}
archive=base/'pending-before.tar.gz';m['pending_backup_archive']={'files':25,'bytes':archive.stat().st_size,'sha256':sha(archive),'readable':True}
m['preflight_stop']={'php':'8.2.36','error':'RuntimeException','message':'Nusearch helper: all_baseline_rows_before','changed_snapshot_keys':['f_member_custom_fields'],'independent_changed_column':'field_15','metadata_name':'cms_points_gained_visiting','changed_rows':1,'cause':'Not independently attributed; preexisting live value retained. All other75 snapshot keys matched; old guard/state unchanged.'}
for p in(base/'multipart-metrics.json',private/'multipart-metrics.json'):p.write_text(json.dumps(m,indent=2)+'\n')
print(json.dumps({'positive_checks':m['positive_native_checks'],'negative_checks':m['negative_native_checks'],'posts':8,'tables':len(comparison['tables']),'logs':m['logs'],'failed_import_reports':len(m['failed_reports'])}))
