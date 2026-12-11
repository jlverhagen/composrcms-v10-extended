"""Collect native populated imports, cleanup proof and seven full log windows."""
import hashlib,json,re,subprocess,tarfile,time
from pathlib import Path
base=Path('/root/composr-newsletter-populated-20261210')
private=Path('/home/composr/w15-newsletter-populated-live-20261210')
site=Path('/home/composr/public_html')
def sha(p):
 h=hashlib.sha256()
 with p.open('rb')as f:
  for block in iter(lambda:f.read(1048576),b''):h.update(block)
 return h.hexdigest()
baseline=json.loads((base/'baseline.json').read_text())
after=base/'after.tar.gz'
if not after.exists():
 r=subprocess.run(['/sbin/virtualmin','backup-domain','--domain','composr.duckdns.org','--dest',str(after),'--feature','mysql'],capture_output=True)
 (base/'after-backup.log').write_bytes(r.stdout+r.stderr);assert r.returncode==0
with tarfile.open(after)as t:
 for member in t.getmembers():
  if member.isfile():
   f=t.extractfile(member)
   while f.read(1048576):pass
scope={};exec((Path('/root/composr-alpha28-installed-20261210/alpha28-sql-preservation.py')).read_text().split('names=json.loads')[0],scope)
prior=json.loads(Path('/root/composr-alpha28-installed-20261210/csv-metrics.json').read_text())
names=list(prior['independent_sql']['tables'])+['w15_nu_1209_content','w15_nu_fulltext_index','ce_fulltext_index','f_posts_fulltext_index','ft_index_commonality']+['content_privacy','f_read_logs','catalogue_efv_short','catalogue_efv_integer','catalogue_efv_float']+['f_topics','f_forum_groupings','f_groups','f_group_members','notifications_enabled','gifts','chargelog','group_points','members_gifts','db_meta','db_meta_indices']
comparison=scope['compare'](base/'before.tar.gz',after,list(dict.fromkeys(names)))
assert comparison['before_tables']==comparison['after_tables']==237
assert comparison['added_tables']==comparison['removed_tables']==[]
assert comparison['changed_schema']==['cms_newsletter_subscribers']
a,b=scope['sql'](base/'before.tar.gz'),scope['sql'](after)
create=lambda text:{m[1]:m[0]for m in re.finditer(r'CREATE TABLE `([^`]+)`.*?;\n',text,re.S)}
sa,sb=create(a),create(b)
normalized_changes=[n for n in sa if re.sub(r' AUTO_INCREMENT=\d+','',sa[n])!=re.sub(r' AUTO_INCREMENT=\d+','',sb[n])]
assert normalized_changes==[]
comparison['changed_schema_ignoring_auto_increment']=normalized_changes
counter=lambda text:int(re.search(r'AUTO_INCREMENT=(\d+)',text)[1])if re.search(r'AUTO_INCREMENT=(\d+)',text)else 1
comparison['auto_increment_metadata']={'table':'cms_newsletter_subscribers','before':counter(sa['cms_newsletter_subscribers']),'after':counter(sb['cms_newsletter_subscribers']),'reset_performed':False}
assert comparison['auto_increment_metadata']['before']==1 and comparison['auto_increment_metadata']['after']==23
assert all(x['before_rows']==x['after_rows'] and x['added_keys']==x['removed_keys']==0 and not x['changed_fields'] for x in comparison['tables'].values())
m={'end_epoch':time.time(),'before_backup_bytes':baseline['backup_bytes'],'after_backup_bytes':after.stat().st_size,'native':{},'logs':{},'syntax':{},'independent_sql':comparison,'initial_failures':{}}
for v in ('82','83','84','85'):
 m['native'][v]={}
 for phase in ('test',):
  reports=[(p,json.loads(p.read_text())) for p in private.glob(phase+'-php'+v+'.json*')]
  passing=[(p,d) for p,d in reports if d.get('checks') and all(d['checks'].values())]
  assert len(passing)==1,(v,phase,len(passing))
  p,d=passing[0];assert d['sapi']=='fpm-fcgi' and d['unexpected_writes']==0 and d['all_new_rows_removed'] and len(d['cases'])==7
  m['native'][v][phase]=d
  for p,d in reports:
   if d.get('error'):m['initial_failures'][p.name]=d
 rows=[]
 for name in ('newsletter-populated-installed.php','newsletter-populated-commandr.php'):
  r=subprocess.run(['/opt/remi/php'+v+'/root/usr/bin/php','-l',str(private/name)],capture_output=True,text=True)
  rows.append({'file':name,'exit':r.returncode,'stdout':r.stdout,'stderr':r.stderr})
 (base/('final-syntax-'+v+'.json')).write_text(json.dumps(rows,indent=2));assert all(x['exit']==0 and not x['stderr'] for x in rows)
 m['syntax'][v]={'checks':len(rows),'failures':0}
for i,(name,start)in enumerate(baseline['logs'].items()):
 f=Path(name);st=f.stat();complete=st.st_ino==start['inode'] and st.st_size>=start['offset']
 with f.open('rb')as stream:stream.seek(start['offset'] if complete else 0);raw=stream.read()
 (base/('logs-window-'+str(i)+'.txt')).write_bytes(raw);text=raw.decode(errors='replace')
 m['logs'][name]={'complete':complete,'start_inode':start['inode'],'end_inode':st.st_ino,'start_offset':start['offset'],'end_offset':st.st_size,'bytes':len(raw),'lines':len(raw.splitlines()),'php_diagnostic_lines':len(re.findall(r'^.*(?:PHP (?:Deprecated|Warning|Notice|Fatal)|ErrorException|TypeError|CMSException).*$',text,re.M|re.I)),'external_db_null_offset_lines':sum('external_db.php' in x and 'null as an array offset' in x for x in text.splitlines()),'apache_codes':sorted(set(re.findall(r'AH\d+',text)))}
assert len(m['logs'])==7 and all(x['complete'] for x in m['logs'].values())
j=subprocess.run(['journalctl','-t','composr-v10-test-cron','--since','@'+str(baseline['start_epoch']),'--until','@'+str(m['end_epoch']),'-o','json','--no-pager'],capture_output=True,check=True)
(base/'logs-cron-journal.jsonl').write_bytes(j.stdout);m['cron_journal_lines']=len(j.stdout.splitlines())
m['retained_fixtures']={n:(site/n).is_file() and sha(site/n)==h for n,h in baseline['fixtures'].items()};assert len(m['retained_fixtures'])==82 and all(m['retained_fixtures'].values())
m['timer']=subprocess.run(['systemctl','is-active','w15-csvpop-restore-1210.timer'],capture_output=True,text=True).stdout.strip();assert m['timer']=='inactive'
preflights=[json.loads(p.read_text())for p in sorted(private.glob('preflight-php82.json*'),key=lambda p:p.stat().st_mtime)]
m['restored']=json.loads((private/'final-php82.json').read_text());assert m['restored']['php'].startswith('8.2.') and all(m['restored']['checks'].values())
m['native_checks']=sum(len(d['checks'])for batch in m['native'].values()for d in batch.values())
m['native_workflow_runs']=4
m['native_cases']=sum(len(d['cases'])for batch in m['native'].values()for d in batch.values())
m['cleanup_reports']={p.name:json.loads(p.read_text())for p in private.glob('cleanup-php*.json*')}
assert all(all(d['rows_removed'].values())for d in m['cleanup_reports'].values())
m['retained_masters']={n:sha(private/n)==h for n,h in baseline['masters'].items()};assert len(m['retained_masters'])==32 and all(m['retained_masters'].values())
m['browser_form']=json.loads((base/'browser-form.json').read_text());assert len(m['browser_form'])==4 and all(d['heading']and d['upload']and d['proceed']and not d['submitted']and 'Not subscribed' in d['statusOptions']and 'New subscribers' in d['statusOptions']for d in m['browser_form'])
m['config_file_preserved']=sha(site/'_config.php')==baseline['config_sha256'];assert m['config_file_preserved']
m['released_sources']={n:sha(site/n)==h for n,h in {'sources/hooks/systems/tasks/import_newsletter_subscribers.php':'e91b0ef3bda7deee7e9155ed8306e34e8060dec181dec5bb33c0e2edd6c16bc9','adminzone/pages/modules/admin_newsletter.php':'0b7420187a33654a6a7677b96c90c9dbaa409edfbe637413d4e4076e94276400','sources/newsletter.php':'769faa40f9fb4107c7f3d5254b9c2a0c9e9e9fb20148ac951c8cebe2e9ab21ec'}.items()};assert all(m['released_sources'].values())
m['shared_float_preserved']=sha(site/'sources_custom/hooks/systems/fields/float.php')==baseline['protected_float_sha256'];assert m['shared_float_preserved']
m['probe_hashes']={p.name:sha(p)for p in private.glob('*.php')}
held=Path('/home/composr/w15-nusearch-live-20261209/held-composr_fulltext_indexer.php')
m['indexer_held']=sha(held)=='b92490e04a181ddc7b4848b3e91af4801c6916f24dec507394b3af1158554306' and not(site/'sources_custom/hooks/systems/cron/composr_fulltext_indexer.php').exists();assert m['indexer_held']
for dest in (base/'csvpop-metrics.json',private/'csvpop-metrics.json'):dest.write_text(json.dumps(m,indent=2)+'\n')
print(json.dumps({'native_checks':m['native_checks'],'native_workflow_runs':m['native_workflow_runs'],'backup_bytes':m['after_backup_bytes'],'logs':m['logs'],'failed_harness_reports':len(m['initial_failures']),'timer':m['timer']}))
