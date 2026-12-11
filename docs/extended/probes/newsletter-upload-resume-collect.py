"""Collect actual browser plupload/controller results, all failures and complete logs."""
import hashlib,json,re,subprocess,tarfile,time
from pathlib import Path
base=Path('/root/composr-newsletter-upload-resume-20261211');private=Path('/home/composr/w15-newsletter-upload-live-20261210');site=Path('/home/composr/public_html')
def sha(p):return hashlib.sha256(p.read_bytes()).hexdigest()
baseline=json.loads((base/'baseline.json').read_text());after=base/'after-restored.tar.gz';assert not after.exists()
r=subprocess.run(['/sbin/virtualmin','backup-domain','--domain','composr.duckdns.org','--dest',str(after),'--feature','mysql'],capture_output=True);(base/'after-backup.log').write_bytes(r.stdout+r.stderr);assert r.returncode==0
with tarfile.open(after)as t:
 for member in t.getmembers():
  if member.isfile():
   f=t.extractfile(member)
   while f.read(1048576):pass
ns={};exec(Path('/root/composr-alpha28-installed-20261210/alpha28-sql-preservation.py').read_text().split('names=json.loads')[0],ns)
names=list(json.loads(Path('/root/composr-newsletter-populated-20261210/csvpop-metrics.json').read_text())['independent_sql']['tables'])+['incoming_uploads','task_queue','autosave','actionlogs']
comparison=ns['compare'](base/'before.tar.gz',after,names);assert comparison['before_tables']==comparison['after_tables']==237 and comparison['added_tables']==comparison['removed_tables']==[]
a,b=ns['sql'](base/'before.tar.gz'),ns['sql'](after)
creates=lambda s:{m[1]:m[0]for m in re.finditer(r'CREATE TABLE `([^`]+)`.*?;\n',s,re.S)}
sa,sb=creates(a),creates(b);assert all(re.sub(r' AUTO_INCREMENT=\d+','',sa[n])==re.sub(r' AUTO_INCREMENT=\d+','',sb[n])for n in sa)
counter=lambda s:int(re.search(r'AUTO_INCREMENT=(\d+)',s)[1])if re.search(r'AUTO_INCREMENT=(\d+)',s)else 1
comparison['counter_changes']={n:{'before':counter(sa[n]),'after':counter(sb[n])}for n in sa if counter(sa[n])!=counter(sb[n])};assert set(comparison['counter_changes'])<={'cms_newsletter_subscribers','cms_incoming_uploads','cms_cache','cms_edit_pings','cms_stats'} and comparison['counter_changes']['cms_newsletter_subscribers']=={'before':23,'after':27}
comparison['schema_changes_ignoring_next_id']=[]
owned_incoming=[]
for name,x in comparison['tables'].items():
 assert x['removed_keys']==0 and not x['changed_fields']
 if name!='incoming_uploads':assert x['before_rows']==x['after_rows']and x['added_keys']==0
 else:
  _,_,old=ns['table'](a,'cms_incoming_uploads');_,_,new=ns['table'](b,'cms_incoming_uploads')
  for k in new.keys()-old.keys():
   row=new[k];match=re.fullmatch(r'owned-php(82|83|84|85)(?: \(\d+\))?\.csv',row['i_orig_filename']);assert match
   path=site/row['i_save_url'];assert row['i_save_url'].startswith('uploads/incoming/')and path.is_file();expected=json.loads((private/('expected-'+match[1]+'.json')).read_text());assert sha(path)==expected['sha256']
   owned_incoming.append({'id':row['id'],'runtime':match[1],'path':row['i_save_url'],'sha256':sha(path)})
  assert len(owned_incoming)<=4
# Native plupload may use UUID .bin files without incoming_uploads database rows.
owned_files={}
expected_hashes={json.loads((private/('expected-'+v+'.json')).read_text())['sha256']:v for v in ('82','83','84','85')}
for path in (site/'uploads/incoming').glob('*'):
 if not path.is_file()or path.stat().st_mtime<baseline['start_epoch']:continue
 h=sha(path)
 if h in expected_hashes:owned_files[str(path.relative_to(site))]={'runtime':expected_hashes[h],'sha256':h}
assert len(owned_files)==4 and sorted(d['runtime']for d in owned_files.values())==['82','83','84','85']
reconstructed=json.loads((base/'reconstructed-original-incoming-files.json').read_text());assert len(reconstructed)==8 and all(sha(site/d['path'])==d['sha256']for d in reconstructed)
m={'end_epoch':time.time(),'before_backup_bytes':baseline['backup_bytes'],'after_backup_bytes':after.stat().st_size,'native':{},'logs':{},'syntax':{},'independent_sql':comparison,'owned_incoming_rows':owned_incoming,'original_pending_rows_restored':json.loads((private/'incoming-originals-restored.json').read_text()),'reconstructed_original_temp_files':reconstructed,'retained_owned_upload_files':owned_files,'failed_page_reports':{p.name:json.loads(p.read_text())for p in private.glob('page-error-*.json')},'initial_loader_failure':json.loads((base/'initial-php83-get-failure.json').read_text())}
for v in ('82','83','84','85'):
 reports=[json.loads(p.read_text())for p in private.glob('upload-php'+v+'.json*')];passing=[d for d in reports if d.get('checks')and all(d['checks'].values())and not d.get('error')];assert len(passing)==1
 d=passing[0];assert d['sapi']=='fpm-fcgi'and d['native_plupload']is True and d['native_php_uploaded_file']is False and d['owned_write_statements']==5 and d['unexpected_writes']==0 and d['all_new_rows_removed'];m['native'][v]=d
 rows=[]
 for name in ('newsletter-upload-controller.php','newsletter-upload-page.php','newsletter-upload-commandr.php'):
  r=subprocess.run(['/opt/remi/php'+v+'/root/usr/bin/php','-l',str(private/name)],capture_output=True,text=True);rows.append({'file':name,'exit':r.returncode,'stdout':r.stdout,'stderr':r.stderr})
 assert all(r['exit']==0 and not r['stderr']for r in rows);(base/('final-syntax-'+v+'.json')).write_text(json.dumps(rows,indent=2));m['syntax'][v]={'checks':len(rows),'failures':0}
for i,(name,start)in enumerate(baseline['logs'].items()):
 f=Path(name);st=f.stat();complete=st.st_ino==start['inode']and st.st_size>=start['offset']
 with f.open('rb')as stream:stream.seek(start['offset']if complete else 0);raw=stream.read()
 (base/('log-window-'+str(i)+'.txt')).write_bytes(raw);text=raw.decode(errors='replace')
 m['logs'][name]={'complete':complete,'start_inode':start['inode'],'end_inode':st.st_ino,'start_offset':start['offset'],'end_offset':st.st_size,'bytes':len(raw),'lines':len(raw.splitlines()),'php_diagnostic_lines':len(re.findall(r'^.*(?:PHP (?:Deprecated|Warning|Notice|Fatal)|ErrorException|TypeError|CMSException).*$',text,re.M|re.I)),'duplicate_class_lines':sum('Cannot declare class Module_admin_newsletter' in s for s in text.splitlines()),'apache_codes':sorted(set(re.findall(r'AH\d+',text)))}
assert len(m['logs'])==7 and all(d['complete']for d in m['logs'].values())
j=subprocess.run(['journalctl','-t','composr-v10-test-cron','--since','@'+str(baseline['start_epoch']),'--until','@'+str(m['end_epoch']),'-o','json','--no-pager'],capture_output=True,check=True);(base/'cron-journal.jsonl').write_bytes(j.stdout);m['cron_journal_lines']=len(j.stdout.splitlines())
m['retained_fixtures']={n:sha(site/n)==h for n,h in baseline['fixtures'].items()};assert len(m['retained_fixtures'])==89 and all(m['retained_fixtures'].values())
manifest=dict(baseline['fixtures']);manifest.update({n:d['sha256']for n,d in owned_files.items()});manifest.update({d['path']:d['sha256']for d in reconstructed});assert len(manifest)==101;(base/'retained-fixture-manifest.json').write_text(json.dumps(manifest,indent=2));m['retained_website_fixture_count']=len(manifest)
m['private_expected_preserved']={n:sha(private/n)==h for n,h in baseline['private_expected'].items()};assert all(m['private_expected_preserved'].values())
m['config_file_preserved']=sha(site/'_config.php')==baseline['config_sha256'];m['shared_float_preserved']=sha(site/'sources_custom/hooks/systems/fields/float.php')==baseline['protected_float_sha256'];assert m['config_file_preserved']and m['shared_float_preserved']
m['native_checks']=sum(len(d['checks'])for d in m['native'].values());m['native_browser_upload_cases']=4
m['browser_results']=json.loads((base/'browser-results.json').read_text());assert m['browser_results']==list(m['native'].values())
m['timer']=subprocess.run(['systemctl','is-active','w15-csvupload-resume-restore-1211.timer'],capture_output=True,text=True).stdout.strip();assert m['timer']=='inactive'
m['restored']=json.loads((private/'resume-final-php82.json').read_text());assert m['restored']['php']=='8.2.36'and all(m['restored']['checks'].values())
m['indexer_held']=sha(Path('/home/composr/w15-nusearch-live-20261209/held-composr_fulltext_indexer.php'))=='b92490e04a181ddc7b4848b3e91af4801c6916f24dec507394b3af1158554306'and not(site/'sources_custom/hooks/systems/cron/composr_fulltext_indexer.php').exists();assert m['indexer_held']
m['probe_hashes']={p.name:sha(p)for p in private.glob('newsletter-upload-*.php')}
for dest in (base/'upload-metrics.json',private/'resume-upload-metrics.json'):dest.write_text(json.dumps(m,indent=2)+'\n')
print(json.dumps({'native_checks':m['native_checks'],'browser_upload_cases':4,'backup_bytes':m['after_backup_bytes'],'incoming_rows':owned_incoming,'logs':m['logs'],'timer':m['timer']}))
