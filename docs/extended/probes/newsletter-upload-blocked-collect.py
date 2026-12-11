"""Save complete preflight evidence when Chrome file attachment is unavailable."""
from pathlib import Path
import hashlib,json,re,subprocess,tarfile,time
base=Path('/root/composr-newsletter-upload-20261210');private=Path('/home/composr/w15-newsletter-upload-live-20261210');site=Path('/home/composr/public_html')
def sha(p):return hashlib.sha256(p.read_bytes()).hexdigest()
baseline=json.loads((base/'baseline.json').read_text())
subprocess.run(['systemctl','stop','w15-csvupload-restore-1210.timer'],check=True)
after=base/'blocked-after.tar.gz';assert not after.exists()
r=subprocess.run(['/sbin/virtualmin','backup-domain','--domain','composr.duckdns.org','--dest',str(after),'--feature','mysql'],capture_output=True);(base/'blocked-backup.log').write_bytes(r.stdout+r.stderr);assert r.returncode==0
with tarfile.open(after)as t:
 for member in t.getmembers():
  if member.isfile():
   f=t.extractfile(member)
   while f.read(1048576):pass
scope={};exec(Path('/root/composr-alpha28-installed-20261210/alpha28-sql-preservation.py').read_text().split('names=json.loads')[0],scope)
names=list(json.loads(Path('/root/composr-newsletter-populated-20261210/csvpop-metrics.json').read_text())['independent_sql']['tables'])+['incoming_uploads','task_queue','autosave','actionlogs']
comparison=scope['compare'](base/'before.tar.gz',after,names)
assert comparison['before_tables']==comparison['after_tables']==237 and comparison['added_tables']==comparison['removed_tables']==comparison['changed_schema']==[]
assert all(x['before_rows']==x['after_rows'] and x['added_keys']==x['removed_keys']==0 and not x['changed_fields']for x in comparison['tables'].values())
preflight=json.loads((private/'preflight-php82.json').read_text());assert preflight['php']=='8.2.36'and preflight['sapi']=='fpm-fcgi'and all(preflight['checks'].values())
m={'end_epoch':time.time(),'status':'blocked_before_attachment','reason':'Chrome ChatGPT extension requires Allow access to file URLs for fileChooser.setFiles. File chooser reached, attachment rejected. No CSV upload/controller POST or import ran.','before_backup_bytes':baseline['backup_bytes'],'after_backup_bytes':after.stat().st_size,'preflight':preflight,'installed_upload_cases':0,'php_matrix_started':False,'independent_sql':comparison,'logs':{}}
for i,(name,start)in enumerate(baseline['logs'].items()):
 f=Path(name);st=f.stat();assert st.st_ino==start['inode']and st.st_size>=start['offset']
 with f.open('rb')as stream:stream.seek(start['offset']);raw=stream.read()
 (base/('blocked-log-window-'+str(i)+'.txt')).write_bytes(raw)
 m['logs'][name]={'complete':True,'start_inode':start['inode'],'end_inode':st.st_ino,'start_offset':start['offset'],'end_offset':st.st_size,'bytes':len(raw),'lines':len(raw.splitlines()),'php_diagnostic_lines':len(re.findall(r'^.*(?:PHP (?:Deprecated|Warning|Notice|Fatal)|ErrorException|TypeError|CMSException).*$',raw.decode(errors='replace'),re.M|re.I))}
j=subprocess.run(['journalctl','-t','composr-v10-test-cron','--since','@'+str(baseline['start_epoch']),'--until','@'+str(m['end_epoch']),'-o','json','--no-pager'],capture_output=True,check=True);(base/'blocked-cron-journal.jsonl').write_bytes(j.stdout);m['cron_journal_lines']=len(j.stdout.splitlines())
m['retained_fixtures']={n:sha(site/n)==h for n,h in baseline['fixtures'].items()};assert len(m['retained_fixtures'])==89 and all(m['retained_fixtures'].values())
m['private_expected_preserved']={n:sha(private/n)==h for n,h in baseline['private_expected'].items()};assert all(m['private_expected_preserved'].values())
m['config_file_preserved']=sha(site/'_config.php')==baseline['config_sha256'];m['shared_float_preserved']=sha(site/'sources_custom/hooks/systems/fields/float.php')==baseline['protected_float_sha256'];assert m['config_file_preserved']and m['shared_float_preserved']
m['syntax']=json.loads((base/'initial-lints.json').read_text());assert len(m['syntax'])==12 and all(r['exit']==0 and not r['stderr']for r in m['syntax'])
m['timer']=subprocess.run(['systemctl','is-active','w15-csvupload-restore-1210.timer'],capture_output=True,text=True).stdout.strip();assert m['timer']=='inactive'
m['indexer_held']=sha(Path('/home/composr/w15-nusearch-live-20261209/held-composr_fulltext_indexer.php'))=='b92490e04a181ddc7b4848b3e91af4801c6916f24dec507394b3af1158554306'and not(site/'sources_custom/hooks/systems/cron/composr_fulltext_indexer.php').exists();assert m['indexer_held']
m['probe_hashes']={p.name:sha(p)for p in private.glob('*.php')}
for dest in (base/'upload-metrics.json',private/'upload-metrics.json'):dest.write_text(json.dumps(m,indent=2)+'\n')
print('BLOCKED_CHECKPOINT_SAVED',len(comparison['tables']),'unchanged tables;',len(m['logs']),'complete windows;',m['timer'])
