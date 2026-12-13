"""Collect native referrals startup/parser GET and POST evidence with complete preservation."""
from pathlib import Path
import json,hashlib,re,subprocess,tarfile,time
base=Path('/root/composr-referrals-20261212');private=Path('/home/composr/w15-referrals-live-20261212');site=Path('/home/composr/public_html');b=json.loads((base/'baseline.json').read_text())
def sha(p):return hashlib.sha256(p.read_bytes()).hexdigest()
after=base/'after-restored.tar.gz'
if not after.exists():
 r=subprocess.run(['/sbin/virtualmin','backup-domain','--domain','composr.duckdns.org','--dest',str(after),'--feature','mysql'],capture_output=True);(base/'after-backup.log').write_bytes(r.stdout+r.stderr);assert r.returncode==0
with tarfile.open(after)as t:
 for member in t.getmembers():
  if member.isfile():
   stream=t.extractfile(member)
   while stream.read(1048576):pass
ns={};exec(Path('/root/composr-alpha28-installed-20261210/alpha28-sql-preservation.py').read_text().split('names=json.loads')[0],ns);state=json.loads(Path('/home/composr/w15-referrals-live-20261212/state.json').read_text());names=[n for n in state['prior']if n not in('member_identity','balances')]+['incoming_uploads','logged_mail_messages','task_queue','post_tokens','autosave','group_zone_access','member_zone_access','group_page_access','member_page_access','f_custom_fields','addons','addons_files','addons_dependencies','values','actionlogs','alternative_ids','sitemap_cache','f_invites','modules'];names=list(dict.fromkeys(names));comparison=ns['compare'](base/'before-resume.tar.gz',after,names);a,c=ns['sql'](base/'before-resume.tar.gz'),ns['sql'](after)
assert comparison['before_tables']==237 and comparison['after_tables']==239 and set(comparison['added_tables'])=={'cms_referrer_override','cms_referees_qualified_for'}and not comparison['removed_tables']and not comparison['changed_schema']
additions={}
for n,row in comparison['tables'].items():
 if n=='values':
  _,_,old=ns['table'](a,'cms_values');_,_,new=ns['table'](c,'cms_values');assert {k:r for k,r in old.items()if r['the_name'] not in ('users_online','last_cron','site_maintenance_lock','user_peak_week','last_classified_refresh')}=={k:r for k,r in new.items()if r['the_name'] not in ('users_online','last_cron','site_maintenance_lock','user_peak_week','last_classified_refresh')};paused=[r for r in new.values()if r['the_name']=='last_password_censor_time'];assert len(paused)==1 and paused[0]['the_value']=='2147483647';continue
 if n=='post_tokens':assert not row['removed_keys']and set(row['changed_fields'])<={'usage_tally'};continue
 if n in('db_meta','db_meta_indices','actionlogs','modules'):
  _,_,old=ns['table'](a,'cms_'+n);_,_,new=ns['table'](c,'cms_'+n);assert all(new[k]==r for k,r in old.items());added=[new[k]for k in new.keys()-old.keys()];additions[n]=added
  if n=='db_meta':assert len(added)==11 and all(r['m_table']in('referrer_override','referees_qualified_for')for r in added)
  if n=='db_meta_indices':assert not added
  if n=='actionlogs':assert sorted((r['the_type'],r['param_a'],r['param_b'])for r in added)==sorted([('MODULE_UNINSTALLED','admin_referrals',''),('MODULE_INSTALLED','admin_referrals',''),('INSTALL_ADDON','referrals','')])
  if n=='modules':assert len(added)==1 and added[0]['module_the_name']=='admin_referrals'and added[0]['module_version']=='1'
  continue
 assert not row['removed_keys']and not row['changed_fields'],(n,row)
 if n in('addons','addons_files','addons_dependencies'):
  _,_,old=ns['table'](a,'cms_'+n);_,_,new=ns['table'](c,'cms_'+n);added=[new[k]for k in new.keys()-old.keys()];assert all(r['addon_name']=='referrals'for r in added);additions[n]=added
  if n=='addons':assert len(added)==1
  if n=='addons_dependencies':assert len(added)==1 and added[0]['addon_name_dependant_upon']=='cns_forum'
  if n=='addons_files':assert len(added)==17 and {r['filename']for r in added}==set(b['target_expected'])
 else:assert row['added_keys']==0 and row['before_rows']==row['after_rows'],(n,row)
assert not ns['table'](c,'cms_referrer_override')[2]and not ns['table'](c,'cms_referees_qualified_for')[2]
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
 for p in [*[p for p in private.glob('referrals-*.php')if '.failed-'not in p.name],private/'preservation.php',private/'preservation-commandr.php',*[site/n for n in b['target_expected']if n.endswith('.php')]]:
  r=subprocess.run(['/opt/remi/php'+v+'/root/usr/bin/php','-l',str(p)],capture_output=True);assert r.returncode==0 and not r.stderr;checks+=1
 m['syntax'][v]={'checks':checks,'failures':0}
m['browser']=json.loads((base/'browser.json').read_text());assert len(m['browser'])==4 and len({d['php']for d in m['browser']})==4 and all(d['all_passed']for d in m['browser'])
m['web_images_loaded']=sum(len(d['images'])for d in m['browser'])
for i,(n,start)in enumerate(b['logs'].items()):
 p=Path(n);st=p.stat();complete=st.st_ino==start['inode']and st.st_size>=start['offset']
 with p.open('rb')as f:f.seek(start['offset']if complete else 0);raw=f.read()
 (base/('log-window-'+str(i)+'.txt')).write_bytes(raw);text=raw.decode(errors='replace');m['logs'][n]={'complete':complete,'start_inode':start['inode'],'end_inode':st.st_ino,'start_offset':start['offset'],'end_offset':st.st_size,'bytes':len(raw),'lines':len(raw.splitlines()),'php_diagnostic_lines':len(re.findall(r'^.*(?:PHP (?:Deprecated|Warning|Notice|Fatal)|ErrorException|TypeError|CMSException).*$',text,re.M|re.I)),'apache_codes':sorted(set(re.findall(r'AH\d+',text)))}
assert len(m['logs'])==7 and all(d['complete']for d in m['logs'].values())
old=json.loads((base/'baseline-before-login.json').read_text());m['preparation_log_windows']={}
for i,(name,start)in enumerate(old['logs'].items()):
 end=b['logs'][name];complete=start['inode']==end['inode']and end['offset']>=start['offset']
 if not complete:
  m['preparation_log_windows'][name]={'complete':False,'start_inode':start['inode'],'end_inode':end['inode'],'start_offset':start['offset'],'end_offset':end['offset'],'scope':'Rotation during pre-login delay; refreshed seven-window native batch is independently complete. No complete preparation-history claim.'};continue
 with Path(name).open('rb')as f:f.seek(start['offset']);raw=f.read(end['offset']-start['offset'])
 assert len(raw)==end['offset']-start['offset'];(base/('log-preparation-window-'+str(i)+'.txt')).write_bytes(raw);m['preparation_log_windows'][name]={'complete':True,'bytes':len(raw),'start_inode':start['inode'],'start_offset':start['offset'],'end_offset':end['offset'],'php_diagnostic_lines':len(re.findall(r'^.*(?:PHP (?:Deprecated|Warning|Notice|Fatal)|ErrorException|TypeError|CMSException).*$',raw.decode(errors='replace'),re.M|re.I))}

j=subprocess.run(['journalctl','-t','composr-v10-test-cron','--since','@'+str(b['start_epoch']),'--until','@'+str(m['end_epoch']),'-o','json','--no-pager'],capture_output=True,check=True);(base/'cron-journal.jsonl').write_bytes(j.stdout);m['cron_journal_lines']=len(j.stdout.splitlines())
m['fixtures']={n:sha(site/n)==h for n,h in b['fixtures'].items()};assert len(m['fixtures'])==691 and all(m['fixtures'].values());m['payloads']={n:sha(site/n)==h for n,h in b['target_expected'].items()};assert len(m['payloads'])==17 and all(m['payloads'].values());manifest=b['fixtures']|b['target_expected'];assert len(manifest)==708;(base/'retained-fixture-manifest.json').write_text(json.dumps(manifest,indent=2));m['retained_manifest_count']=708
m['pending_files']={n:sha(site/n)==h for n,h in b['pending_files'].items()};assert len(m['pending_files'])==25 and all(m['pending_files'].values());archive=base/'pending-before.tar.gz'
with tarfile.open(archive)as t:
 assert len(t.getmembers())==25
 for n,h in b['pending_files'].items():assert hashlib.sha256(t.extractfile(n).read()).hexdigest()==h
m['pending_backup_archive']={'files':25,'bytes':archive.stat().st_size,'sha256':sha(archive),'readable':True};m['config_preserved']=sha(site/'_config.php')==b['config_sha256'];m['float_preserved']=sha(site/'sources_custom/hooks/systems/fields/float.php')==b['float_sha256'];assert m['config_preserved']and m['float_preserved']
m['restored']=json.loads((private/'final-php82.json').read_text());assert m['restored']['php']=='8.2.36'and all(m['restored']['checks'].values());m['timer']=subprocess.run(['systemctl','is-active','w15-referrals-resume-restore-1213.timer'],capture_output=True,text=True).stdout.strip();assert m['timer']=='inactive'
m['indexer_held']=sha(Path('/home/composr/w15-nusearch-live-20261209/held-composr_fulltext_indexer.php'))=='b92490e04a181ddc7b4848b3e91af4801c6916f24dec507394b3af1158554306'and not(site/'sources_custom/hooks/systems/cron/composr_fulltext_indexer.php').exists();assert m['indexer_held']
m['native_checks']=sum(len(d['checks'])for d in m['native'].values());m['ordinary_request_cases']=4;m['additional_native_checks']=sum(len(d['checks'])for d in m['additional_reports'].values());m['native_cases']=sum(d['cases']for d in m['native'].values())
m['values_scope']={'allowed_changed_names':['users_online','last_cron','site_maintenance_lock','user_peak_week','last_classified_refresh'],'other_rows_exact':True,'password_censor_pause_unchanged':'2147483647'}
m['preparation_backup_bytes']=json.loads((base/'baseline-before-login.json').read_text())['backup_bytes'];m['dashboard_default_proof']=json.loads((base/'dashboard-default-proof.json').read_text());m['installation_proof']=json.loads((base/'installation-proof.json').read_text());m['new_referral_tables_empty']=True;m['failed_requests_without_json']={'forced_optional_cart_loader':{'php':'8.2.36','response':(base/'failed-cart-parent-response.txt').read_text(),'scope':'Stock Shopping cart parent absent. Forced orphan override load terminated via critical_error; no completed private observer JSON. Retained and untested cart integration, follow-up198.'}}
m['preparation_failures']=[{'phase':'second collector','error':'Stopped on pre-login php_log inode rotation (both observed endpoints zero); native refreshed test windows all complete. Historical preparation gaps separately marked incomplete, never relabelled complete.'},{'phase':'first final collector','error':'Stopped on native last_classified_refresh timestamp drift; exact changed-name comparison and classified refresh source inspected, protected catalogue/content tables unchanged. Original collector/output retained. Only this routine value name added to allowed five-name set.'},{'phase':'first metadata reconciliation','error':'Stopped on three native installer actionlog additions before changing guard; exact MODULE_UNINSTALLED/MODULE_INSTALLED admin_referrals and INSTALL_ADDON referrals confirmed; original script/output/backup retained.'}]
m['scope']='Native signed catalogue install once on82; two new empty tables and11physical metadata rows. Ordinary owned CMS/FPM/Chrome installed read/render checks across82-85, real signup and installed usergroup code-modifier loading without invoking signup or purchase/awards. Shopping stock cart parent is absent; forced orphan loader produced retained critical response, optional cart integration explicitly untested (#198). Zero accepted invites/backfill. No adjustment POST, registrations, points, payments, notifications, CSV/report correctness/privacy/security acceptance. Known #198 counting/qualification/reporting/lifecycle remains open. Early Commandr XML/CSP transport is #261 workaround. Two failed82adapter requests retained: expected function renaming that does not apply to code modifiers; missing form_templates prerequisite normally loaded by native signup form. Corrected only private observer prerequisites/assertions; production unchanged.'
m['native_addon_metadata_additions']['actionlogs']=[{k:r[k]for k in('the_type','param_a','param_b')}for r in m['native_addon_metadata_additions']['actionlogs']];m['publication_redactions']='Native installer event IP/member identifiers omitted from exported summaries; complete rows preserved in private readable SQL backups.'
for p in(base/'referrals-metrics.json',private/'referrals-metrics.json'):p.write_text(json.dumps(m,indent=2)+'\n')
print(json.dumps({'checks':m['native_checks'],'cases':m['native_cases'],'tables':len(comparison['tables']),'metadata_additions':{n:len(r)for n,r in additions.items()},'logs':m['logs'],'failed_reports':len(m['failed_reports'])}))
