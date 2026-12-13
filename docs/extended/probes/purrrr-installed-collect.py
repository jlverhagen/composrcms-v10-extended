"""Collect native purrrr startup/parser GET and POST evidence with complete preservation."""
from pathlib import Path
import json,hashlib,re,subprocess,tarfile,time
base=Path('/root/composr-purrrr-20261212');private=Path('/home/composr/w15-purrrr-live-20261212');site=Path('/home/composr/public_html');b=json.loads((base/'baseline.json').read_text())
def sha(p):return hashlib.sha256(p.read_bytes()).hexdigest()
after=base/'after-restored.tar.gz'
if not after.exists():
 r=subprocess.run(['/sbin/virtualmin','backup-domain','--domain','composr.duckdns.org','--dest',str(after),'--feature','mysql'],capture_output=True);(base/'after-backup.log').write_bytes(r.stdout+r.stderr);assert r.returncode==0
with tarfile.open(after)as t:
 for member in t.getmembers():
  if member.isfile():
   stream=t.extractfile(member)
   while stream.read(1048576):pass
ns={};exec(Path('/root/composr-alpha28-installed-20261210/alpha28-sql-preservation.py').read_text().split('names=json.loads')[0],ns);state=json.loads(Path('/home/composr/w15-purrrr-live-20261212/state.json').read_text());names=[n for n in state['prior']if n not in('member_identity','balances')]+['incoming_uploads','logged_mail_messages','task_queue','post_tokens','autosave','group_zone_access','member_zone_access','group_page_access','member_page_access','f_custom_fields','addons','addons_files','addons_dependencies','values','alternative_ids','sitemap_cache','actionlogs'];names=list(dict.fromkeys(names));comparison=ns['compare'](base/'before.tar.gz',after,names);a,c=ns['sql'](base/'before.tar.gz'),ns['sql'](after)
assert comparison['before_tables']==comparison['after_tables']==237 and not comparison['added_tables']and not comparison['removed_tables']and not comparison['changed_schema']
additions={}
for n,row in comparison['tables'].items():
 if n=='values':
  _,_,old=ns['table'](a,'cms_values');_,_,new=ns['table'](c,'cms_values');assert {k:r for k,r in old.items()if r['the_name'] not in ('users_online','last_cron','site_maintenance_lock','user_peak_week')}=={k:r for k,r in new.items()if r['the_name'] not in ('users_online','last_cron','site_maintenance_lock','user_peak_week')};paused=[r for r in new.values()if r['the_name']=='last_password_censor_time'];assert len(paused)==1 and paused[0]['the_value']=='2147483647';continue
 if n=='post_tokens':assert not row['removed_keys']and set(row['changed_fields'])<={'usage_tally'};continue
 if n=='iotd':
  _,_,old=ns['table'](a,'cms_iotd');_,_,new=ns['table'](c,'cms_iotd');assert all(new[k]==r for k,r in old.items());owned=json.loads((private/'owned-seeds.json').read_text());assert len(new)==len(old)+40 and {r['id']for k,r in new.items()if k not in old}=={str(r['id'])for r in owned}
  assert sorted(new.values(),key=lambda r:r['id'])==sorted(json.loads((private/'expected-render-iotd.json').read_text()),key=lambda r:r['id']);assert all(new[(str(r['id']),)]['is_current']=='0' and new[(str(r['id']),)]['used']=='0' and new[(str(r['id']),)]['iotd_views']=='0' for r in owned);continue
 if n=='sitemap_cache':
  _,_,old=ns['table'](a,'cms_'+n);_,_,new=ns['table'](c,'cms_'+n);assert all(new[k]==r for k,r in old.items())and len(new)==len(old)+40;additions[n]=[new[k]for k in new.keys()-old.keys()];assert {r['page_link']for r in additions[n]}=={':iotds:view:'+str(r['id'])for r in owned} and all(r['guest_access']=='0'for r in additions[n]);continue
 assert not row['removed_keys']and not row['changed_fields'],(n,row)
 if n in('addons','addons_files','addons_dependencies'):
  _,_,old=ns['table'](a,'cms_'+n);_,_,new=ns['table'](c,'cms_'+n);added=[new[k]for k in new.keys()-old.keys()];assert all(r['addon_name']=='purrrr'for r in added);additions[n]=added
  if n=='addons':assert len(added)==1
  if n=='addons_dependencies':assert len(added)==1 and added[0]['addon_name']=='purrrr'
  if n=='addons_files':assert len(added)==83 and {r['filename']for r in added}==set(b['target_expected'])
 else:assert row['added_keys']==0 and row['before_rows']==row['after_rows'],(n,row)
m={'end_epoch':time.time(),'before_backup_bytes':b['backup_bytes'],'after_backup_bytes':after.stat().st_size,'independent_sql':comparison,'native_addon_metadata_additions':additions,'native':{},'failed_reports':{},'additional_reports':{},'syntax':{},'logs':{}}
for v in('82','83','84','85'):
 files=list(private.glob('accept-php'+v+'.json*'));passed=[]
 for p in files:
  d=json.loads(p.read_text())
  if d.get('error'):m['failed_reports'][p.name]=d
  elif d.get('checks')and all(d['checks'].values()):passed.append(d)
 assert passed and all(d['sapi']=='fpm-fcgi'and d['checks']==passed[0]['checks']for d in passed);m['native'][v]=passed[0]
 for i,d in enumerate(passed[1:]):m['additional_reports'][v+'-'+str(i+1)]=d
 checks=0
 for p in [*private.glob('purrrr-*.php'),*[site/n for n in b['target_expected']if n.endswith('.php')],private/'preservation.php',private/'preservation-commandr.php']:
  r=subprocess.run(['/opt/remi/php'+v+'/root/usr/bin/php','-l',str(p)],capture_output=True);assert r.returncode==0 and not r.stderr;checks+=1
 m['syntax'][v]={'checks':checks,'failures':0}
m['browser']=json.loads((base/'browser.json').read_text());assert len(m['browser'])==4 and len({d['php']for d in m['browser']})==4 and all(d['all_passed']for d in m['browser'])
m['web_images_loaded']=sum(len(d['images'])for d in m['browser'])
for i,(n,start)in enumerate(b['logs'].items()):
 p=Path(n);st=p.stat();complete=st.st_ino==start['inode']and st.st_size>=start['offset']
 with p.open('rb')as f:f.seek(start['offset']if complete else 0);raw=f.read()
 (base/('log-window-'+str(i)+'.txt')).write_bytes(raw);text=raw.decode(errors='replace');m['logs'][n]={'complete':complete,'start_inode':start['inode'],'end_inode':st.st_ino,'start_offset':start['offset'],'end_offset':st.st_size,'bytes':len(raw),'lines':len(raw.splitlines()),'php_diagnostic_lines':len(re.findall(r'^.*(?:PHP (?:Deprecated|Warning|Notice|Fatal)|ErrorException|TypeError|CMSException).*$',text,re.M|re.I)),'apache_codes':sorted(set(re.findall(r'AH\d+',text)))}
assert len(m['logs'])==7 and all(d['complete']for d in m['logs'].values())
j=subprocess.run(['journalctl','-t','composr-v10-test-cron','--since','@'+str(b['start_epoch']),'--until','@'+str(m['end_epoch']),'-o','json','--no-pager'],capture_output=True,check=True);(base/'cron-journal.jsonl').write_bytes(j.stdout);m['cron_journal_lines']=len(j.stdout.splitlines())
m['fixtures']={n:sha(site/n)==h for n,h in b['fixtures'].items()};assert len(m['fixtures'])==606 and all(m['fixtures'].values());m['payloads']={n:sha(site/n)==h for n,h in b['target_expected'].items()};assert len(m['payloads'])==83 and all(m['payloads'].values());manifest=b['fixtures']|b['target_expected'];assert len(manifest)==689;(base/'retained-fixture-manifest.json').write_text(json.dumps(manifest,indent=2));m['retained_manifest_count']=689
m['pending_files']={n:sha(site/n)==h for n,h in b['pending_files'].items()};assert len(m['pending_files'])==25 and all(m['pending_files'].values());archive=base/'pending-before.tar.gz'
with tarfile.open(archive)as t:
 assert len(t.getmembers())==25
 for n,h in b['pending_files'].items():assert hashlib.sha256(t.extractfile(n).read()).hexdigest()==h
m['pending_backup_archive']={'files':25,'bytes':archive.stat().st_size,'sha256':sha(archive),'readable':True};m['config_preserved']=sha(site/'_config.php')==b['config_sha256'];m['float_preserved']=sha(site/'sources_custom/hooks/systems/fields/float.php')==b['float_sha256'];assert m['config_preserved']and m['float_preserved']
m['restored']=json.loads((private/'final-php82.json').read_text());assert m['restored']['php']=='8.2.36'and all(m['restored']['checks'].values());m['timer']=subprocess.run(['systemctl','is-active','w15-purrrr-restore-1212.timer'],capture_output=True,text=True).stdout.strip();assert m['timer']=='inactive'
m['indexer_held']=sha(Path('/home/composr/w15-nusearch-live-20261209/held-composr_fulltext_indexer.php'))=='b92490e04a181ddc7b4848b3e91af4801c6916f24dec507394b3af1158554306'and not(site/'sources_custom/hooks/systems/cron/composr_fulltext_indexer.php').exists();assert m['indexer_held']
m['native_checks']=sum(len(d['checks'])for d in m['native'].values());m['ordinary_request_cases']=4;m['additional_native_checks']=sum(len(d['checks'])for d in m['additional_reports'].values());m['native_cases']=sum(d['cases']for d in m['native'].values())
m['values_scope']={'allowed_changed_names':['users_online','last_cron','site_maintenance_lock','user_peak_week'],'other_rows_exact':True,'password_censor_pause_unchanged':'2147483647'}
m['preparation_failures']=[{'phase':'read-only baseline discovery','error':'Nonexistent cms_adminlogs table queried; corrected to actionlogs; no data writes.'},{'phase':'first prepare','error':'Registry file-list parser read beyond method; failed before website fixture or addon installation. Entire staging directories and backup retained with .prepare-failed suffix. Parser bounded at first array terminator.'},{'phase':'first cache reconciliation request','error':'Commandr request arrived before proof script finished writing extended helper; preservation assertion stopped; repeated only after proof script completed.'}];m['seed_witness']=json.loads((base/'native-seed-witness.json').read_text());m['seed_proof']=json.loads((base/'seed-proof.json').read_text());m['render_cache_proof']=json.loads((base/'render-cache-proof.json').read_text());m['lease_disabled']=json.loads((private/'install-lease.json').read_text())['enabled']is False;assert m['lease_disabled'];m['installer_containment']=json.loads((private/'installer-containment.json').read_text());assert m['installer_containment']['native_confirm']and m['installer_containment']['post_unchanged']
m['scope']='Fresh native catalogue seed installation once on PHP82. 40 retained seeds;3new current flags captured then cleared, original4rows exact. Installed runtime checks across82-85:83payload hashes,80JPEG header/GD decodes and browser natural dimensions,40seed reads,4native boxes and nonnull upgrade no-op. First82failure retained: four owned caption parsed caches generated; exact independent proof before private audit hash reconciliation. No fresh reseeding/reinstall/uninstall/choose/publish/deduplication or image-rights/fullsecurity acceptance. #196 remains open. Early Commandr XML/CSP adapters are #261 workarounds.'
for p in(base/'purrrr-metrics.json',private/'purrrr-metrics.json'):p.write_text(json.dumps(m,indent=2)+'\n')
print(json.dumps({'checks':m['native_checks'],'cases':m['native_cases'],'tables':len(comparison['tables']),'metadata_additions':{n:len(r)for n,r in additions.items()},'logs':m['logs'],'failed_reports':len(m['failed_reports'])}))
