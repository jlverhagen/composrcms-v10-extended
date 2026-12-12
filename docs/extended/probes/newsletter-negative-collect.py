"""Collect native outer-zone and unknown/empty-CSRF denial cases; preserve complete windows."""
from pathlib import Path
import hashlib,json,re,subprocess,tarfile,time
base=Path('/root/composr-newsletter-negative-20261212');private=Path('/home/composr/w15-newsletter-negative-live-20261212');site=Path('/home/composr/public_html');b=json.loads((base/'baseline.json').read_text())
def sha(p):return hashlib.sha256(p.read_bytes()).hexdigest()
after=base/'after-restored.tar.gz'
if not after.exists():
 r=subprocess.run(['/sbin/virtualmin','backup-domain','--domain','composr.duckdns.org','--dest',str(after),'--feature','mysql'],capture_output=True);(base/'after-backup.log').write_bytes(r.stdout+r.stderr);assert r.returncode==0
for path in (base/'before.tar.gz',after):
 with tarfile.open(path)as t:
  for member in t.getmembers():
   if member.isfile():
    stream=t.extractfile(member)
    while stream.read(1048576):pass
state=json.loads(Path('/home/composr/w15-newsletter-multipart-reconcile-v2-live-20261212/state.json').read_text());names=[n for n in state['prior']if n not in('member_identity','balances')]+['incoming_uploads','logged_mail_messages','task_queue','post_tokens','autosave','group_zone_access','member_zone_access','group_page_access','member_page_access','f_custom_fields']
ns={};exec(Path('/root/composr-alpha28-installed-20261210/alpha28-sql-preservation.py').read_text().split('names=json.loads')[0],ns);comparison=ns['compare'](base/'before.tar.gz',after,names)
assert comparison['before_tables']==comparison['after_tables']==237 and comparison['added_tables']==comparison['removed_tables']==comparison['changed_schema']==[]
for n,row in comparison['tables'].items():
 if n=='post_tokens':assert set(row['changed_fields'])<={'usage_tally'};continue
 assert row['before_rows']==row['after_rows']and row['added_keys']==row['removed_keys']==0 and not row['changed_fields'],(n,row)
a,c=ns['sql'](base/'before.tar.gz'),ns['sql'](after);counter=lambda text:int(re.search(r'AUTO_INCREMENT=(\d+)',re.search(r'CREATE TABLE `cms_newsletter_subscribers`.*?;\n',text,re.S)[0])[1]);comparison['subscriber_counter']={'before':counter(a),'after':counter(c),'reset':False};assert comparison['subscriber_counter']=={'before':75,'after':75,'reset':False}
m={'end_epoch':time.time(),'before_backup_bytes':b['backup_bytes'],'after_backup_bytes':after.stat().st_size,'independent_sql':comparison,'native':{},'forms':{},'failed_reports':{},'logs':{},'syntax':{}}
_,_,oldtokens=ns['table'](a,'cms_post_tokens');_,_,newtokens=ns['table'](c,'cms_post_tokens');_,_,config=ns['table'](a,'cms_config');hours=max(int(r['c_value'])for r in config.values()if r['c_name']in('csrf_token_expire_new','csrf_token_expire_fresh'));expired=[oldtokens[k]for k in oldtokens.keys()-newtokens.keys()];assert all(int(r['generation_time'])<m['end_epoch']-3600*hours for r in expired);m['normal_transient_token_expiry']={'removed_rows':len(expired),'maximum_age_hours':hours,'all_removed_expired_by_end':True,'restored':False}
for v in('82','83','84','85'):
 m['native'][v]={};m['forms'][v]={}
 for mode in('unknown','empty','member','guest'):
  path=private/('case-php'+v+'-'+mode+'.json');d=json.loads(path.read_text());assert d.get('checks')and not d.get('error')and all(d['checks'].values())and d['sapi']=='fpm-fcgi'and d['case']==mode;m['native'][v][mode]=d
  forms=list(private.glob('form-'+v+'-'+mode+'.json*'));assert len(forms)==1;m['forms'][v][mode]=json.loads(forms[0].read_text())
 checks=0
 for path in private.glob('newsletter-negative-*.php'):
  r=subprocess.run(['/opt/remi/php'+v+'/root/usr/bin/php','-l',str(path)],capture_output=True);assert r.returncode==0 and not r.stderr;checks+=1
 m['syntax'][v]={'checks':checks,'failures':0}
for path in private.glob('*.json*'):
 if path.name.startswith('token-'):continue
 d=json.loads(path.read_text())
 if isinstance(d,dict)and (d.get('error')or d.get('unexpected_after_native_filters')):m['failed_reports'][path.name]=d
m['browser']=json.loads((base/'browser.json').read_text());assert len(m['browser'])==16 and all(d['submitted']and d['native_denial']for d in m['browser']);assert {d['mode']for d in m['browser']}=={'unknown','empty','member','guest'};assert len({(d['php'],d['mode'])for d in m['browser']})==16 and len({d['php']for d in m['browser']})==4
assert all(d['form']['csrf_empty']==(d['mode']=='empty')and d['form']['csrf_count']==1 and d['form']['encoding']=='multipart/form-data'for d in m['browser'])
assert all('keep_su_strict=1'in d['form']['action']for d in m['browser']if d['mode']in('member','guest'))
for i,(n,start)in enumerate(b['logs'].items()):
 path=Path(n);st=path.stat();complete=st.st_ino==start['inode']and st.st_size>=start['offset']
 with path.open('rb')as stream:stream.seek(start['offset']if complete else 0);raw=stream.read()
 (base/('log-window-'+str(i)+'.txt')).write_bytes(raw);text=raw.decode(errors='replace');m['logs'][n]={'complete':complete,'start_inode':start['inode'],'end_inode':st.st_ino,'start_offset':start['offset'],'end_offset':st.st_size,'bytes':len(raw),'lines':len(raw.splitlines()),'php_diagnostic_lines':len(re.findall(r'^.*(?:PHP (?:Deprecated|Warning|Notice|Fatal)|ErrorException|TypeError|CMSException).*$',text,re.M|re.I)),'apache_codes':sorted(set(re.findall(r'AH\d+',text)))}
assert len(m['logs'])==7 and all(d['complete']for d in m['logs'].values())
j=subprocess.run(['journalctl','-t','composr-v10-test-cron','--since','@'+str(b['start_epoch']),'--until','@'+str(m['end_epoch']),'-o','json','--no-pager'],capture_output=True,check=True);(base/'cron-journal.jsonl').write_bytes(j.stdout);m['cron_journal_lines']=len(j.stdout.splitlines())
m['retained_fixtures']={n:sha(site/n)==h for n,h in b['fixtures'].items()};assert len(m['retained_fixtures'])==142 and all(m['retained_fixtures'].values());(base/'retained-fixture-manifest.json').write_text(json.dumps(b['fixtures'],indent=2));m['retained_manifest_count']=142
_,_,pending=ns['table'](c,'cms_incoming_uploads');assert len(pending)==25;m['original_pending_files']={n:sha(site/n)==h for n,h in b['pending_files'].items()};assert len(m['original_pending_files'])==25 and all(m['original_pending_files'].values())
archive=base/'pending-before.tar.gz'
with tarfile.open(archive)as t:
 assert len(t.getmembers())==25
 for n,h in b['pending_files'].items():assert hashlib.sha256(t.extractfile(n).read()).hexdigest()==h
m['pending_backup_archive']={'files':25,'bytes':archive.stat().st_size,'sha256':sha(archive),'readable':True};m['expected_preserved']=sha(private/'expected.json')==b['expected_sha256'];assert m['expected_preserved']
m['lease']=json.loads((private/'lease.json').read_text());assert not m['lease']['enabled']and set(m['lease']['cases'].values())=={'done'}
m['config_preserved']=sha(site/'_config.php')==b['config_sha256'];m['float_preserved']=sha(site/'sources_custom/hooks/systems/fields/float.php')==b['float_sha256'];assert m['config_preserved']and m['float_preserved']
m['restored']=json.loads((private/'final-php82.json').read_text());assert m['restored']['php']=='8.2.36'and all(m['restored']['checks'].values())
m['timer']=subprocess.run(['systemctl','is-active','w15-newsletter-negative-restore-1212.timer'],capture_output=True,text=True).stdout.strip();assert m['timer']=='inactive'
m['indexer_held']=sha(Path('/home/composr/w15-nusearch-live-20261209/held-composr_fulltext_indexer.php'))=='b92490e04a181ddc7b4848b3e91af4801c6916f24dec507394b3af1158554306'and not(site/'sources_custom/hooks/systems/cron/composr_fulltext_indexer.php').exists();assert m['indexer_held']
m['native_checks']=sum(len(d['checks'])for runtime in m['native'].values()for d in runtime.values());m['ordinary_browser_post_cases']=16;m['guard_current']='/home/composr/w15-newsletter-multipart-reconcile-v2-live-20261212/preservation.php'
m['browser_pre_submit_stop']={'case':'82-empty','reason':'Initial DOM attribute check treated absent empty value attribute as nonempty; property check confirmed empty string before upload/submission. No case request was sent by the stopped check; original form reused, no server code change.'}
m['scope']='Sixteen actual ordinary negative multipart POSTs across PHP8.2-8.5: unknown token, empty token, strict native SU owned inactive member and Guest. Native outer adminzone denial runs before CSRF/startup; generated native auth-case tokens remain unused. Alternate owned forms; no separate account login, validated role matrix, finer page/entry permissions, expired/mismatched-token variants or original-form JS-disabled UI acceptance. No controller/task invocation or mail/scheduling. Native auth/CSRF services and request fields are not replaced; late startup tripwire would stop unexpected passage and is required never to execute.'
for path in(base/'negative-metrics.json',private/'negative-metrics.json'):path.write_text(json.dumps(m,indent=2)+'\n')
print(json.dumps({'checks':m['native_checks'],'posts':16,'tables':len(comparison['tables']),'tokens':comparison['tables']['post_tokens'],'logs':m['logs'],'failed_reports':len(m['failed_reports'])}))
