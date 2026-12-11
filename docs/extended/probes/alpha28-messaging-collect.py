"""Collect complete messaging windows and prove existing rows/new owned IDs independently."""
import hashlib,json,re,subprocess,tarfile,time
from pathlib import Path
base=Path('/root/composr-alpha28-messaging-20261210')
private=Path('/home/composr/w15-alpha28-messaging-20261210')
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
names=list(prior['independent_sql']['tables'])+['f_read_logs']+['f_topics','f_forum_groupings','f_groups','f_group_members','notifications_enabled','gifts','chargelog','group_points','members_gifts','db_meta','db_meta_indices']
comparison=scope['compare'](base/'before.tar.gz',after,list(dict.fromkeys(names)))
assert comparison['before_tables']==comparison['after_tables']==237
assert comparison['added_tables']==comparison['removed_tables']==comparison['changed_schema']==[]
state=json.loads((private/'state.json').read_text())
assert len(state['runs'])==4 and all(r['complete'] and len(r['posts'])==2 for r in state['runs'].values())
for name,t in comparison['tables'].items():
 assert t['removed_keys']==0
 if name in ('f_topics','f_posts','f_read_logs'):
  assert not t['changed_fields']
  if name!='f_read_logs':assert t['added_keys']==(4 if name=='f_topics' else 8)
 elif name=='f_member_custom_fields':
  assert t['added_keys']==0 and all(k.endswith('__text_parsed') for k in t['changed_fields'])
 else:assert t['added_keys']==0 and not t['changed_fields']
a=scope['sql'](base/'before.tar.gz');b=scope['sql'](after)
expected_topics={str(r['topic']) for r in state['runs'].values()};expected_posts={str(i) for r in state['runs'].values()for i in r['posts']}
for name,expected in [('f_topics',expected_topics),('f_posts',expected_posts)]:
 _,_,before=scope['table'](a,'cms_'+name);_,_,now=scope['table'](b,'cms_'+name)
 assert {k[0] for k in now.keys()-before.keys()}==expected
_,_,before=scope['table'](a,'cms_f_read_logs');_,_,now=scope['table'](b,'cms_f_read_logs')
assert all(now[k]['l_topic_id'] in expected_topics and now[k]['l_member_id'] in ('7','8') for k in now.keys()-before.keys())
m={'end_epoch':time.time(),'before_backup_bytes':baseline['backup_bytes'],'after_backup_bytes':after.stat().st_size,'native':{},'logs':{},'syntax':{},'independent_sql':comparison,'initial_failures':{}}
for v in ('82','83','84','85'):
 m['native'][v]={}
 for phase in ('create','first','reply','read'):
  reports=[(p,json.loads(p.read_text())) for p in private.glob(phase+'-php'+v+'.json*')]
  passing=[(p,d) for p,d in reports if d.get('checks') and all(d['checks'].values())]
  assert len(passing)==1,(v,phase,len(passing))
  p,d=passing[0];assert d['sapi']=='fpm-fcgi'
  m['native'][v][phase]=d
  for p,d in reports:
   if d.get('error'):m['initial_failures'][p.name]=d
 rows=[]
 for name in ('alpha28-messaging-installed.php','alpha28-messaging-commandr.php'):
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
m['timer']=subprocess.run(['systemctl','is-active','w15-alpha28-messaging-restore-1210.timer'],capture_output=True,text=True).stdout.strip();assert m['timer']=='inactive'
preflights=[json.loads(p.read_text())for p in sorted(private.glob('preflight-php82.json*'),key=lambda p:p.stat().st_mtime)]
m['restored']=preflights[-1];assert m['restored']['php'].startswith('8.2.') and all(m['restored']['checks'].values())
m['native_checks']=sum(len(d['checks'])for batch in m['native'].values()for d in batch.values())
m['native_cases']=sum(len(batch)for batch in m['native'].values())
m['owned_runs']=state['runs'];m['snapshot_keys']=len(state['before']);m['derived_cache_proof']=json.loads((base/'custom-field-cache-proof.json').read_text())
m['probe_hashes']={p.name:sha(p)for p in private.glob('*.php')}
held=Path('/home/composr/w15-nusearch-live-20261209/held-composr_fulltext_indexer.php')
m['indexer_held']=sha(held)=='b92490e04a181ddc7b4848b3e91af4801c6916f24dec507394b3af1158554306' and not(site/'sources_custom/hooks/systems/cron/composr_fulltext_indexer.php').exists();assert m['indexer_held']
for dest in (base/'messaging-metrics.json',private/'messaging-metrics.json'):dest.write_text(json.dumps(m,indent=2)+'\n')
print(json.dumps({'native_checks':m['native_checks'],'native_cases':m['native_cases'],'backup_bytes':m['after_backup_bytes'],'logs':m['logs'],'failed_harness_reports':len(m['initial_failures']),'timer':m['timer']}))
