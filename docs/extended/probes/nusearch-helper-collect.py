"""Retain complete resumed windows and independently verify unchanged physical schema."""
import pathlib,json,hashlib,re,subprocess,tarfile,time
base=pathlib.Path('/root/composr-nusearch-helper-live-20261210');private=pathlib.Path('/home/composr/w15-nusearch-helper-live-20261210');site=pathlib.Path('/home/composr/public_html');old=pathlib.Path('/root/composr-nusearch-live-20261209');baseline=json.loads((base/'baseline.json').read_text());previous=json.loads((old/'log-baseline.json').read_text())
def sha(p):
 with p.open('rb') as f:return hashlib.file_digest(f,'sha256').hexdigest()
after=base/'after-resume.tar.gz'
if not after.exists():
 r=subprocess.run(['/sbin/virtualmin','backup-domain','--domain','composr.duckdns.org','--dest',str(after),'--feature','mysql'],capture_output=True);(base/'after-backup.log').write_bytes(r.stdout+r.stderr);assert r.returncode==0
sqls=[];schemas=[]
for path in [base/'before-resume.tar.gz',after]:
 with tarfile.open(path) as archive:
  members=[archive.extractfile(m).read() for m in archive.getmembers() if m.isfile()];matches=[x.decode('utf-8') for x in members if b'CREATE TABLE `cms_config`' in x];assert len(matches)==1;sql=matches[0];sqls.append(sql)
  schemas.append({m.group(1):re.sub(r'AUTO_INCREMENT=\d+','AUTO_INCREMENT=COUNTER',m.group(0)) for m in re.finditer(r'CREATE TABLE `([^`]+)`.*?;\n',sql,re.S)})
prior,current=schemas
comparison={'before_tables':len(prior),'after_tables':len(current),'added_tables':sorted(current.keys()-prior.keys()),'removed_tables':sorted(prior.keys()-current.keys()),'changed_existing_schema':sorted(k for k in prior.keys()&current.keys() if prior[k]!=current[k]),'metadata_insert_statements_unchanged':{}}
for table in ['cms_db_meta','cms_db_meta_indices']:
 parts=[re.findall(r'INSERT INTO `'+table+r'` VALUES .*?;\n',sql,re.S) for sql in sqls];comparison['metadata_insert_statements_unchanged'][table]=bool(parts[0]) and parts[0]==parts[1]
assert not comparison['added_tables'] and not comparison['removed_tables'] and not comparison['changed_existing_schema'];assert all(comparison['metadata_insert_statements_unchanged'].values())
(base/'independent-schema-comparison.json').write_text(json.dumps(comparison,indent=2))
m={'start_epoch':baseline['start_epoch'],'end_epoch':time.time(),'backup_bytes':baseline['backup_bytes'],'backup_members':baseline['backup_members'],'after_backup_bytes':after.stat().st_size,'independent_schema':comparison,'native':{},'logs':{}}
for v in ['82','83','84','85']:
 p=private/('accept-php'+v+'.json');r=json.loads(p.read_text());assert all(r['checks'].values()) and r['sapi']=='fpm-fcgi' and r['metadata_included'] and r['blocked_writes']==0;r.pop('private_package_directory',None);m['native'][v]=r
m['final']=json.loads((private/'final-php82.json').read_text());assert m['final']['php'].startswith('8.2.') and all(m['final']['checks'].values());m['preflight']=json.loads((private/'preflight-php82.json').read_text());m['preflight'].pop('private_package_directory',None)
for key in ['protected','extra_guards','retained_fixtures']:m[key]={name:(site/name).is_file() and sha(site/name)==value for name,value in previous[key].items()};assert all(m[key].values()),key
m['whitelist_preserved']=sha(site/'text_custom/comcode_whitelist.txt')==previous['whitelist'];assert m['whitelist_preserved']
old_metrics=json.loads((old/'metrics.json').read_text());m['payloads_preserved']={name:sha(pathlib.Path('/home/composr/w15-nusearch-live-20261209/held-composr_fulltext_indexer.php') if row['held_outside_discovery'] else site/name)==row['retained_sha256'] for name,row in old_metrics['payloads'].items() if name!='sources_custom/search.php'};m['payloads_preserved']['sources_custom/search.php']=sha(site/'sources_custom/search.php')=='63ebb7dad57bd9029e7ae50998ea7f5eea7c259d0716c488bd811c638c534959';assert all(m['payloads_preserved'].values());m['candidate_sha256']=sha(site/'sources_custom/search.php');held=pathlib.Path('/home/composr/w15-nusearch-live-20261209/held-composr_fulltext_indexer.php');m['indexer_held']=held.is_file() and not (site/'sources_custom/hooks/systems/cron/composr_fulltext_indexer.php').exists();m['held_indexer_sha256']=sha(held);m['syntax']={}
for v in ['82','83','84','85']:
 rows=[]
 for p in [private/'nusearch-helper-installed.php',private/'nusearch-helper-commandr.php']:
  r=subprocess.run(['/opt/remi/php'+v+'/root/usr/bin/php','-l',str(p)],capture_output=True,text=True);rows.append({'path':p.name,'exit':r.returncode,'stdout':r.stdout,'stderr':r.stderr})
 (private/('syntax-php'+v+'.json')).write_text(json.dumps(rows,indent=2));assert all(x['exit']==0 and not x['stderr'] for x in rows);m['syntax'][v]={'checks':len(rows),'failures':0}
for i,(name,b) in enumerate(baseline['logs'].items()):
 p=pathlib.Path(name);s=p.stat();complete=s.st_ino==b['inode'] and s.st_size>=b['offset']
 with p.open('rb') as f:f.seek(b['offset'] if complete else 0);raw=f.read()
 (base/('log-window-'+str(i)+'.txt')).write_bytes(raw);text=raw.decode(errors='replace');m['logs'][name]={'complete':complete,'start_inode':b['inode'],'end_inode':s.st_ino,'start_offset':b['offset'],'end_offset':s.st_size,'bytes':len(raw),'lines':len(raw.splitlines()),'apache_codes':sorted(set(re.findall(r'AH\d+',text))),'php_diagnostic_lines':len(re.findall(r'^.*(?:PHP (?:Deprecated|Warning|Notice|Fatal)|ErrorException|TypeError|CMSException).*$',text,re.I|re.M))}
m['timer']=subprocess.run(['systemctl','is-active','w15-nusearch-helper-restore-1210.timer'],capture_output=True,text=True).stdout.strip();assert m['timer']=='inactive' and all(x['complete'] for x in m['logs'].values());m['baseline_failure']=json.loads((private/'baseline-failed-php82.json').read_text());m['selected_owned']=json.loads((private/'state.json').read_text())['selected']['owned'];assert m['selected_owned'];r=subprocess.run(['journalctl','-t','composr-v10-test-cron','--since','@'+str(int(baseline['start_epoch'])),'--until','@'+str(int(time.time())),'--no-pager','-o','json'],capture_output=True,text=True);(base/'site-cron-journal-window.jsonl').write_text(r.stdout);assert r.returncode==0;m['cron_journal_lines']=len(r.stdout.splitlines());m['probe_hashes']={p.name:sha(p) for p in private.glob('nusearch-helper*') if p.is_file()};(base/'metrics.json').write_text(json.dumps(m,indent=2));(private/'metrics.json').write_text(json.dumps(m,indent=2));print(json.dumps({'native_checks':sum(len(x['checks'])for x in m['native'].values()),'native_cases':sum(x['native_cases']for x in m['native'].values()),'schema':comparison,'logs':m['logs'],'timer':m['timer']}))
