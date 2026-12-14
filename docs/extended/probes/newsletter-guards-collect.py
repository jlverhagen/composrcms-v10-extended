"""Collect full published payload checks, ordinary form GETs and preservation evidence."""
from pathlib import Path
import hashlib,json,re,subprocess,tarfile,time
base=Path('/root/composr-newsletter-guards-resume-20261211');private=Path('/home/composr/w15-newsletter-guards-resume-live-20261211');site=Path('/home/composr/public_html');b=json.loads((base/'baseline.json').read_text())
def sha(p):return hashlib.sha256(p.read_bytes()).hexdigest()
after=base/'after.tar.gz'
if not after.exists():
 r=subprocess.run(['/sbin/virtualmin','backup-domain','--domain','composr.duckdns.org','--dest',str(after),'--feature','mysql'],capture_output=True);(base/'after-backup.log').write_bytes(r.stdout+r.stderr);assert r.returncode==0
with tarfile.open(after)as t:
 for member in t.getmembers():
  if member.isfile():
   stream=t.extractfile(member)
   while stream.read(1048576):pass
state=json.loads((private/'state.json').read_text());names=[n for n in state['prior']if n not in('balances','member_identity')]+['incoming_uploads','logged_mail_messages','task_queue','post_tokens']
ns={};exec(Path('/root/composr-alpha28-installed-20261210/alpha28-sql-preservation.py').read_text().split('names=json.loads')[0],ns);comparison=ns['compare'](base/'before.tar.gz',after,names)
assert comparison['before_tables']==comparison['after_tables']==237 and comparison['added_tables']==comparison['removed_tables']==comparison['changed_schema']==[]
for n,row in comparison['tables'].items():
 assert row['removed_keys']==0 and not row['changed_fields'],n
 if n!='post_tokens':assert row['before_rows']==row['after_rows']and row['added_keys']==0,n
m={'end_epoch':time.time(),'before_backup_bytes':b['backup_bytes'],'after_backup_bytes':after.stat().st_size,'independent_sql':comparison,'native':{},'logs':{},'failed_reports':{},'scope':'Native published file/registry/hook checks and ordinary authenticated browser import-form GET only. No upload, controller POST, subscription, mail, send or scheduling. Remaining authorization and multipart scope is not certified.'}
for v in('82','83','84','85'):
 reports=[(p,json.loads(p.read_text()))for p in private.glob('test-php'+v+'.json*')];passed=[d for p,d in reports if d.get('checks')and not d.get('error')and all(d['checks'].values())];assert len(passed)==1
 d=passed[0];assert d['sapi']=='fpm-fcgi'and d['payloads']==57 and d['added_guards']==2;m['native'][v]=d
 for p,d in reports:
  if d.get('error'):m['failed_reports'][p.name]=d
m['browser']=json.loads((base/'browser.json').read_text());assert len(m['browser'])==4 and all(d['heading']and d['upload']and d['proceed']and d['status']=='4'and not d['submitted']for d in m['browser'])
for i,(n,start)in enumerate(b['logs'].items()):
 p=Path(n);st=p.stat();complete=st.st_ino==start['inode']and st.st_size>=start['offset']
 with p.open('rb')as stream:stream.seek(start['offset']if complete else 0);raw=stream.read()
 (base/('log-window-'+str(i)+'.txt')).write_bytes(raw);text=raw.decode(errors='replace');m['logs'][n]={'complete':complete,'start_inode':start['inode'],'end_inode':st.st_ino,'start_offset':start['offset'],'end_offset':st.st_size,'bytes':len(raw),'lines':len(raw.splitlines()),'php_diagnostic_lines':len(re.findall(r'^.*(?:PHP (?:Deprecated|Warning|Notice|Fatal)|ErrorException|TypeError|CMSException).*$',text,re.M|re.I)),'apache_codes':sorted(set(re.findall(r'AH\d+',text)))}
assert len(m['logs'])==7 and all(d['complete']for d in m['logs'].values())
j=subprocess.run(['journalctl','-t','composr-v10-test-cron','--since','@'+str(b['start_epoch']),'--until','@'+str(m['end_epoch']),'-o','json','--no-pager'],capture_output=True,check=True);(base/'cron-journal.jsonl').write_bytes(j.stdout);m['cron_journal_lines']=len(j.stdout.splitlines())
expected=json.loads((private/'expected.json').read_text());m['published_payloads']={n:sha(site/n)==h for n,h in expected['payloads'].items()};assert len(m['published_payloads'])==57 and all(m['published_payloads'].values())
m['retained_fixtures']={n:sha(site/n)==h for n,h in b['fixtures'].items()};m['pending_files']={n:sha(site/n)==h for n,h in b['pending_files'].items()};assert len(m['retained_fixtures'])==121 and all(m['retained_fixtures'].values())and len(m['pending_files'])==21 and all(m['pending_files'].values())
m['manifest_count']=len(json.loads((base/'retained-fixture-manifest.json').read_text()));assert m['manifest_count']==123
m['config_preserved']=sha(site/'_config.php')==b['config_sha256'];m['float_preserved']=sha(site/'sources_custom/hooks/systems/fields/float.php')==b['float_sha256'];assert m['config_preserved']and m['float_preserved']
m['restored']=json.loads((private/'final-php82.json').read_text());assert m['restored']['php']=='8.2.36'and all(m['restored']['checks'].values())
m['timer']=subprocess.run(['systemctl','is-active','w15-newsletter-guards-restore-1211.timer'],capture_output=True,text=True).stdout.strip();assert m['timer']=='inactive'
m['indexer_held']=sha(Path('/home/composr/w15-nusearch-live-20261209/held-composr_fulltext_indexer.php'))=='b92490e04a181ddc7b4848b3e91af4801c6916f24dec507394b3af1158554306'and not(site/'sources_custom/hooks/systems/cron/composr_fulltext_indexer.php').exists();assert m['indexer_held']
m['guard_reconciliation_sql']=json.loads((private/'guard-proof.json').read_text());m['initial_stops']=json.loads((base/'initial-stops.json').read_text());m['native_checks']=sum(len(d['checks'])for d in m['native'].values());m['native_payload_batches']=4;m['browser_get_cases']=4
m['syntax_checks']=0
for v in('82','83','84','85'):
 for n in('newsletter-guards-native.php','newsletter-guards-commandr.php','preservation.php','preservation-commandr.php'):
  r=subprocess.run(['/opt/remi/php'+v+'/root/usr/bin/php','-l',str(private/n)],capture_output=True);assert r.returncode==0 and not r.stderr;m['syntax_checks']+=1
for p in(base/'guards-metrics.json',private/'guards-metrics.json'):p.write_text(json.dumps(m,indent=2)+'\n')
print(json.dumps({'native_checks':m['native_checks'],'browser_get_cases':4,'tables':len(comparison['tables']),'logs':m['logs'],'failed_native_reports':len(m['failed_reports'])}))
