"""Collect native browser upgrade preservation evidence without exporting raw logs."""
from pathlib import Path
import hashlib,io,json,re,subprocess,tarfile,time
base=Path('/root/composr-alpha29-installed-20261211');private=Path('/home/composr/w15-alpha29-preparation-20261211');site=Path('/home/composr/public_html');b=json.loads((base/'baseline.json').read_text())
def sha(p):return hashlib.sha256(p.read_bytes()).hexdigest()
m={'end_epoch':time.time(),'version':'2026.12.1-alpha.29','release_commit':'86e2b183d769a0bbc2fc39acdc386185ebdc2e72','workflow_run':48849752880,'published_hashes':json.loads((base/'published-hashes.json').read_text()),'before_backup_bytes':b['backup_bytes'],'permission_check':json.loads((base/'permission-check.json').read_text()),'browser_extraction':{'selected_files':5445,'checked_files':5445,'done_observed':True,'cache_clear_success_observed':True},'logs':{}}
package=base/'published/composr_upgrader-2026.12.1-alpha.29.cms';targets=['data/upgrader2.php','sources/upgrade.php','sources/hooks/systems/tasks/import_newsletter_subscribers.php','adminzone/pages/modules/admin_newsletter.php','sources/newsletter.php','imports/addons/newsletter.tar','sources_custom/extended_version.php','data/files.bin','sources/hooks/systems/addon_registry/core.php']
with tarfile.open(package)as t:
 assert 'data_custom/errorlog.php'not in t.getnames();m['targeted_published_bytes']={n:(site/n).read_bytes()==t.extractfile(n).read()for n in targets}
assert all(m['targeted_published_bytes'].values())
with tarfile.open(site/'imports/addons/newsletter.tar')as t:
 m['newsletter_installed_payloads']={x.name:(site/x.name).is_file()and(site/x.name).read_bytes()==t.extractfile(x).read()for x in t.getmembers()if x.name!='addon.inf'}
m['newsletter_archive_sha256']=sha(site/'imports/addons/newsletter.tar')
m['retained_fixtures']={n:sha(site/n)==h for n,h in b['fixtures'].items()};m['pending_files']={n:sha(site/n)==h for n,h in b['pending_files'].items()};assert len(m['retained_fixtures'])==121 and all(m['retained_fixtures'].values())and len(m['pending_files'])==21 and all(m['pending_files'].values())
m['config_preserved']=sha(site/'_config.php')==b['config_sha256'];m['float_preserved']=sha(site/'sources_custom/hooks/systems/fields/float.php')==b['float_sha256'];assert m['config_preserved']and m['float_preserved']
log=site/'data_custom/errorlog.php';old=(base/'errorlog-before.php').read_bytes();m['errorlog']={'old_bytes':len(old),'current_bytes':log.stat().st_size,'old_sha256':hashlib.sha256(old).hexdigest(),'current_sha256':sha(log),'prefix_preserved':log.read_bytes().startswith(old),'exact_bytes_preserved':log.read_bytes()==old};assert m['errorlog']['prefix_preserved']
subprocess.run(['systemctl','stop','w15-alpha29-errorlog-1211.service'],check=True);capture=(base/'continuous-errorlog.txt').read_bytes();m['continuous_errorlog']={'bytes':len(capture),'old_prefix_preserved':capture.startswith(old),'complete_current_log_captured':capture.startswith(log.read_bytes())};assert all(m['continuous_errorlog'][n]for n in('old_prefix_preserved','complete_current_log_captured'))
for i,(name,start)in enumerate(b['logs'].items()):
 p=Path(name);st=p.stat();complete=st.st_ino==start['inode']and st.st_size>=start['offset']
 with p.open('rb')as f:f.seek(start['offset']if complete else 0);raw=f.read()
 (base/('upgrade-log-window-'+str(i)+'.txt')).write_bytes(raw);text=raw.decode(errors='replace');m['logs'][name]={'complete':complete,'start_inode':start['inode'],'end_inode':st.st_ino,'start_offset':start['offset'],'end_offset':st.st_size,'bytes':len(raw),'lines':len(raw.splitlines()),'php_diagnostic_lines':len(re.findall(r'^.*(?:PHP (?:Deprecated|Warning|Notice|Fatal)|ErrorException|TypeError|CMSException).*$',text,re.M|re.I)),'apache_codes':sorted(set(re.findall(r'AH\d+',text)))}
assert len(m['logs'])==7 and all(d['complete']for d in m['logs'].values())
j=subprocess.run(['journalctl','-t','composr-v10-test-cron','--since','@'+str(b['start_epoch']),'--until','@'+str(m['end_epoch']),'-o','json','--no-pager'],capture_output=True,check=True);(base/'upgrade-cron-journal.jsonl').write_bytes(j.stdout);m['cron_journal_lines']=len(j.stdout.splitlines())
m['independent_cache_clear_sql']=json.loads(Path('/home/composr/w15-alpha29-language-live-20261211/upgrade-proof.json').read_text());m['post_upgrade_backup_bytes']=Path('/root/composr-alpha29-language-20261211/before.tar.gz').stat().st_size
m['scope']='Published package and native browser extraction/cache clear on the closed test site. Actual existing-log preservation; fresh/missing/symlink/FTP/addon-ownership routing variants are not certified by this installed upgrade. Native fixed Newsletter task retest is a separate batch.'
for p in(base/'upgrade-metrics.json',private/'upgrade-metrics.json'):p.write_text(json.dumps(m,indent=2)+'\n')
print(json.dumps({'errorlog':m['errorlog'],'continuous':m['continuous_errorlog'],'installed_newsletter_payloads':sum(m['newsletter_installed_payloads'].values()),'missing_or_different':[n for n,v in m['newsletter_installed_payloads'].items()if not v],'logs':m['logs']}))
