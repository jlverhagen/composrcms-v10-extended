"""Retain known-incorrect native witnesses separately from isolated fixed-source checks."""
from pathlib import Path
import hashlib,json,re,subprocess,tarfile,time
base=Path('/root/composr-newsletter-language-20261211');private=Path('/home/composr/w15-newsletter-language-live-20261211');site=Path('/home/composr/public_html')
def sha(p):return hashlib.sha256(p.read_bytes()).hexdigest()
b=json.loads((base/'baseline.json').read_text());after=base/'after.tar.gz'
if not after.exists():
 r=subprocess.run(['/sbin/virtualmin','backup-domain','--domain','composr.duckdns.org','--dest',str(after),'--feature','mysql'],capture_output=True);(base/'after-backup.log').write_bytes(r.stdout+r.stderr);assert r.returncode==0
with tarfile.open(after)as t:
 for member in t.getmembers():
  if member.isfile():
   stream=t.extractfile(member)
   while stream.read(1048576):pass
ns={};exec(Path('/root/composr-alpha28-installed-20261210/alpha28-sql-preservation.py').read_text().split('names=json.loads')[0],ns)
names=list(json.loads(Path('/root/composr-newsletter-preview-20261211/preview-metrics.json').read_text())['independent_sql']['tables']);comparison=ns['compare'](base/'before.tar.gz',after,names)
a,c=ns['sql'](base/'before.tar.gz'),ns['sql'](after)
schemas=lambda text:{m[1]:m[0]for m in re.finditer(r'CREATE TABLE `([^`]+)`.*?;\n',text,re.S)}
sa,sb=schemas(a),schemas(c);assert len(sa)==len(sb)==237 and set(sa)==set(sb)
assert all(re.sub(r' AUTO_INCREMENT=\d+','',sa[n])==re.sub(r' AUTO_INCREMENT=\d+','',sb[n])for n in sa)
counter=lambda text:int(re.search(r'AUTO_INCREMENT=(\d+)',text)[1])if re.search(r'AUTO_INCREMENT=(\d+)',text)else 1
comparison['normalized_schema_changes']=[];comparison['subscriber_counter']={'before':counter(sa['cms_newsletter_subscribers']),'after':counter(sb['cms_newsletter_subscribers']),'reset':False};assert comparison['subscriber_counter']=={'before':27,'after':35,'reset':False}
for name,row in comparison['tables'].items():
 if name=='post_tokens':assert not row['changed_fields']and row['removed_keys']==0;continue
 assert row['before_rows']==row['after_rows']and row['added_keys']==row['removed_keys']==0 and not row['changed_fields'],name
m={'end_epoch':time.time(),'before_backup_bytes':b['backup_bytes'],'after_backup_bytes':after.stat().st_size,'independent_sql':comparison,'native_known_failure_witnesses':{},'isolated_regressions':{},'logs':{},'syntax':{},'failed_harness_reports':{}}
for v in ('82','83','84','85'):
 reports=[(p,json.loads(p.read_text()))for p in private.glob('test-php'+v+'.json*')];successful=[d for p,d in reports if d.get('diagnostic_checks')and all(d['diagnostic_checks'].values())];assert len(successful)==1
 d=successful[0];assert d['sapi']=='fpm-fcgi'and d['all_new_rows_removed']and d['unexpected_writes']==0 and len(d['cases'])==2
 assert all(not x['language_correct']for x in d['known_failures'].values());assert not d['known_failures']['hash-before-language']['password_matches_intended']
 m['native_known_failure_witnesses'][v]=d
 for p,d in reports:
  if d.get('error'):m['failed_harness_reports'][p.name]=d
 m['isolated_regressions'][v]=json.loads((base/('isolated-'+v+'.json')).read_text());assert m['isolated_regressions'][v]['fixed']['exit']==0 and m['isolated_regressions'][v]['original']['exit']==1
 rows=[]
 for name in ('newsletter-language-witness.php','newsletter-language-commandr.php','newsletter-language-isolated.php','corrected-import.php'):
  r=subprocess.run(['/opt/remi/php'+v+'/root/usr/bin/php','-l',str(private/name)],capture_output=True,text=True);assert r.returncode==0 and not r.stderr;rows.append({'file':name,'exit':r.returncode})
 m['syntax'][v]=rows
for i,(name,start)in enumerate(b['logs'].items()):
 p=Path(name);st=p.stat();complete=st.st_ino==start['inode']and st.st_size>=start['offset']
 with p.open('rb')as f:f.seek(start['offset']if complete else 0);raw=f.read()
 (base/('log-window-'+str(i)+'.txt')).write_bytes(raw);text=raw.decode(errors='replace');m['logs'][name]={'complete':complete,'start_inode':start['inode'],'end_inode':st.st_ino,'start_offset':start['offset'],'end_offset':st.st_size,'bytes':len(raw),'lines':len(raw.splitlines()),'php_diagnostic_lines':len(re.findall(r'^.*(?:PHP (?:Deprecated|Warning|Notice|Fatal)|ErrorException|TypeError|CMSException).*$',text,re.M|re.I)),'apache_codes':sorted(set(re.findall(r'AH\d+',text)))}
assert len(m['logs'])==7 and all(d['complete']for d in m['logs'].values())
j=subprocess.run(['journalctl','-t','composr-v10-test-cron','--since','@'+str(b['start_epoch']),'--until','@'+str(m['end_epoch']),'-o','json','--no-pager'],capture_output=True,check=True);(base/'cron-journal.jsonl').write_bytes(j.stdout);m['cron_journal_lines']=len(j.stdout.splitlines())
m['retained_fixtures']={n:sha(site/n)==h for n,h in b['fixtures'].items()};assert len(m['retained_fixtures'])==121 and all(m['retained_fixtures'].values())
m['retained_masters']={n:sha(private/n)==h for n,h in b['masters'].items()};assert len(m['retained_masters'])==12 and all(m['retained_masters'].values())
m['config_preserved']=sha(site/'_config.php')==b['config_sha256'];m['float_preserved']=sha(site/'sources_custom/hooks/systems/fields/float.php')==b['protected_float_sha256'];assert m['config_preserved']and m['float_preserved']
m['restored']=json.loads((private/'final-php82.json').read_text());assert m['restored']['php']=='8.2.36'and all(m['restored']['checks'].values())
m['timer']=subprocess.run(['systemctl','is-active','w15-csvlanguage-restore-1211.timer'],capture_output=True,text=True).stdout.strip();assert m['timer']=='inactive'
m['indexer_held']=sha(Path('/home/composr/w15-nusearch-live-20261209/held-composr_fulltext_indexer.php'))=='b92490e04a181ddc7b4848b3e91af4801c6916f24dec507394b3af1158554306'and not(site/'sources_custom/hooks/systems/cron/composr_fulltext_indexer.php').exists();assert m['indexer_held']
m['native_diagnostic_checks']=sum(len(d['diagnostic_checks'])for d in m['native_known_failure_witnesses'].values());m['native_known_incorrect_cases']=8;m['native_semantically_passing_cases']=0;m['isolated_fixed_cases']=sum(d['fixed']['report']['cases']for d in m['isolated_regressions'].values());m['isolated_fixed_checks']=sum(d['fixed']['report']['checks']for d in m['isolated_regressions'].values())
m['fixed_source_installed']=False;m['probe_hashes']={p.name:sha(p)for p in private.glob('*.php')}
for p in (base/'language-metrics.json',private/'language-metrics.json'):p.write_text(json.dumps(m,indent=2)+'\n')
print(json.dumps({'diagnostic_checks':m['native_diagnostic_checks'],'known_incorrect_cases':8,'isolated_fixed_cases':m['isolated_fixed_cases'],'isolated_fixed_checks':m['isolated_fixed_checks'],'logs':m['logs'],'counter':comparison['subscriber_counter']}))
