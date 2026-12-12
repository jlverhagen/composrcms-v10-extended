"""Collect native password-censor startup/parser GET and POST evidence with complete preservation."""
from pathlib import Path
import json,hashlib,re,subprocess,tarfile,time
base=Path('/root/composr-password-censor-20261212');private=Path('/home/composr/w15-password-censor-live-20261212');site=Path('/home/composr/public_html');b=json.loads((base/'baseline.json').read_text())
def sha(p):return hashlib.sha256(p.read_bytes()).hexdigest()
after=base/'after-restored.tar.gz'
if not after.exists():
 r=subprocess.run(['/sbin/virtualmin','backup-domain','--domain','composr.duckdns.org','--dest',str(after),'--feature','mysql'],capture_output=True);(base/'after-backup.log').write_bytes(r.stdout+r.stderr);assert r.returncode==0
with tarfile.open(after)as t:
 for member in t.getmembers():
  if member.isfile():
   stream=t.extractfile(member)
   while stream.read(1048576):pass
ns={};exec(Path('/root/composr-alpha28-installed-20261210/alpha28-sql-preservation.py').read_text().split('names=json.loads')[0],ns);state=json.loads(Path('/home/composr/w15-newsletter-multipart-reconcile-v2-live-20261212/state.json').read_text());names=[n for n in state['prior']if n not in('member_identity','balances')]+['incoming_uploads','logged_mail_messages','task_queue','post_tokens','autosave','group_zone_access','member_zone_access','group_page_access','member_page_access','f_custom_fields','addons','addons_files','addons_dependencies','values'];comparison=ns['compare'](base/'before.tar.gz',after,names);a,c=ns['sql'](base/'before.tar.gz'),ns['sql'](after)
assert comparison['before_tables']==comparison['after_tables']==237 and not comparison['added_tables']and not comparison['removed_tables']and not comparison['changed_schema']
additions={}
for n,row in comparison['tables'].items():
 if n=='values':
  _,_,old=ns['table'](a,'cms_values');_,_,new=ns['table'](c,'cms_values');assert {k:r for k,r in old.items()if r['the_name'] not in ('last_password_censor_time','users_online','last_cron','site_maintenance_lock','user_peak_week')}=={k:r for k,r in new.items()if r['the_name'] not in ('last_password_censor_time','users_online','last_cron','site_maintenance_lock','user_peak_week')};paused=[r for r in new.values()if r['the_name']=='last_password_censor_time'];assert len(paused)==1 and paused[0]['the_value']=='2147483647';continue
 if n=='post_tokens':assert not row['removed_keys']and set(row['changed_fields'])<={'usage_tally'};continue
 assert not row['removed_keys']and not row['changed_fields'],(n,row)
 if n in('addons','addons_files','addons_dependencies'):
  _,_,old=ns['table'](a,'cms_'+n);_,_,new=ns['table'](c,'cms_'+n);added=[new[k]for k in new.keys()-old.keys()];assert all(r['addon_name']=='password_censor'for r in added);additions[n]=added
  if n=='addons':assert len(added)==1
  if n=='addons_files':assert len(added)==11 and {r['filename']for r in added}==set(b['target_expected'])
 else:assert row['added_keys']==0 and row['before_rows']==row['after_rows'],(n,row)
m={'end_epoch':time.time(),'before_backup_bytes':b['backup_bytes'],'after_backup_bytes':after.stat().st_size,'independent_sql':comparison,'native_addon_metadata_additions':additions,'native':{},'failed_reports':{},'additional_reports':{},'syntax':{},'logs':{}}
for v in('82','83','84','85'):
 m['native'][v]={}
 for method in('get','post'):
  files=list(private.glob(method+'-php'+v+'.json*'));passed=[]
  for p in files:
   d=json.loads(p.read_text())
   if d.get('error'):m['failed_reports'][p.name]=d
   elif d.get('checks')and all(d['checks'].values()):passed.append(d)
  assert passed and all(d['sapi']=='fpm-fcgi' and d['method']==method.upper() and d['checks']==passed[0]['checks'] for d in passed);m['native'][v][method]=passed[0]
  for i,d in enumerate(passed[1:]):m['additional_reports'][v+'-'+method+'-'+str(i+1)]=d
 checks=0
 for p in [*private.glob('password-censor-*.php'),*[site/n for n in b['target_expected']if n.endswith('.php')]]:
  r=subprocess.run(['/opt/remi/php'+v+'/root/usr/bin/php','-l',str(p)],capture_output=True);assert r.returncode==0 and not r.stderr;checks+=1
 m['syntax'][v]={'checks':checks,'failures':0}
m['browser']=json.loads((base/'browser.json').read_text());assert len(m['browser'])==8 and len({(d['php'],d['method'])for d in m['browser']})==8 and all(d['all_passed']for d in m['browser'])
for i,(n,start)in enumerate(b['logs'].items()):
 p=Path(n);st=p.stat();complete=st.st_ino==start['inode']and st.st_size>=start['offset']
 with p.open('rb')as f:f.seek(start['offset']if complete else 0);raw=f.read()
 (base/('log-window-'+str(i)+'.txt')).write_bytes(raw);text=raw.decode(errors='replace');m['logs'][n]={'complete':complete,'start_inode':start['inode'],'end_inode':st.st_ino,'start_offset':start['offset'],'end_offset':st.st_size,'bytes':len(raw),'lines':len(raw.splitlines()),'php_diagnostic_lines':len(re.findall(r'^.*(?:PHP (?:Deprecated|Warning|Notice|Fatal)|ErrorException|TypeError|CMSException).*$',text,re.M|re.I)),'apache_codes':sorted(set(re.findall(r'AH\d+',text)))}
assert len(m['logs'])==7 and all(d['complete']for d in m['logs'].values())
j=subprocess.run(['journalctl','-t','composr-v10-test-cron','--since','@'+str(b['start_epoch']),'--until','@'+str(m['end_epoch']),'-o','json','--no-pager'],capture_output=True,check=True);(base/'cron-journal.jsonl').write_bytes(j.stdout);m['cron_journal_lines']=len(j.stdout.splitlines())
m['fixtures']={n:sha(site/n)==h for n,h in b['fixtures'].items()};assert len(m['fixtures'])==162 and all(m['fixtures'].values());m['payloads']={n:sha(site/n)==h for n,h in b['target_expected'].items()};assert len(m['payloads'])==11 and all(m['payloads'].values());manifest=b['fixtures']|b['target_expected'];assert len(manifest)==173;(base/'retained-fixture-manifest.json').write_text(json.dumps(manifest,indent=2));m['retained_manifest_count']=173
m['pending_files']={n:sha(site/n)==h for n,h in b['pending_files'].items()};assert len(m['pending_files'])==25 and all(m['pending_files'].values());archive=base/'pending-before.tar.gz'
with tarfile.open(archive)as t:
 assert len(t.getmembers())==25
 for n,h in b['pending_files'].items():assert hashlib.sha256(t.extractfile(n).read()).hexdigest()==h
m['pending_backup_archive']={'files':25,'bytes':archive.stat().st_size,'sha256':sha(archive),'readable':True};m['config_preserved']=sha(site/'_config.php')==b['config_sha256'];m['float_preserved']=sha(site/'sources_custom/hooks/systems/fields/float.php')==b['float_sha256'];assert m['config_preserved']and m['float_preserved']
m['restored']=json.loads((private/'final-php82.json').read_text());assert m['restored']['php']=='8.2.36'and all(m['restored']['checks'].values());m['timer']=subprocess.run(['systemctl','is-active','w15-password-censor-restore-1212.timer'],capture_output=True,text=True).stdout.strip();assert m['timer']=='inactive'
m['indexer_held']=sha(Path('/home/composr/w15-nusearch-live-20261209/held-composr_fulltext_indexer.php'))=='b92490e04a181ddc7b4848b3e91af4801c6916f24dec507394b3af1158554306'and not(site/'sources_custom/hooks/systems/cron/composr_fulltext_indexer.php').exists();assert m['indexer_held']
m['native_checks']=sum(len(d['checks'])for runtime in m['native'].values()for d in runtime.values());m['ordinary_request_cases']=8;m['additional_native_checks']=sum(len(d['checks'])for d in m['additional_reports'].values())
m['values_scope']={'allowed_changed_names':['last_password_censor_time','users_online','last_cron','site_maintenance_lock','user_peak_week'],'other_rows_exact':True,'paused_value':'2147483647'}
m['scheduler_before']=json.loads((private/'scheduler-before.json').read_text());m['native_cases']=sum(d['cases']for runtime in m['native'].values()for d in runtime.values())
m['scope']='Actual native signed-catalogue installation and eight planned ordinary owned-page requests across PHP8.2-8.5 (GET plus CSRF-protected POST each). Native startup hook executes without manual replay; encryption disabled/empty real key options. Actual native Comcode renders, loaded notification override without dispatch, paused cron not-due gate, malformed DECRYPT and synthetic in-memory helper cases. No real post scan/redaction/manual endpoint, notification dispatch/delivery, real keys or crypto/decryption or security completeness. Owned request-local logging/mail containment; original services and POST unchanged. Extra passing reports separately retained.'
for p in(base/'password-censor-metrics.json',private/'password-censor-metrics.json'):p.write_text(json.dumps(m,indent=2)+'\n')
print(json.dumps({'checks':m['native_checks'],'cases':m['ordinary_request_cases'],'tables':len(comparison['tables']),'metadata_additions':{n:len(r)for n,r in additions.items()},'logs':m['logs'],'failed_reports':len(m['failed_reports'])}))
