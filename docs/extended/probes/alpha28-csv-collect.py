"""Collect complete private windows and independent SQL preservation evidence."""
import hashlib
import ast
import json
from pathlib import Path
import re
import subprocess
import tarfile
import time

base=Path('/root/composr-alpha28-installed-20261210')
private=Path('/home/composr/w15-alpha28-live-20261210')
site=Path('/home/composr/public_html')
def sha(p):
    with p.open('rb') as f:return hashlib.file_digest(f,'sha256').hexdigest()
after=base/'after-csv.tar.gz'
assert not after.exists()
r=subprocess.run(['/sbin/virtualmin','backup-domain','--domain','composr.duckdns.org','--dest',str(after),'--feature','mysql'],capture_output=True)
(base/'after-csv-backup.log').write_bytes(r.stdout+r.stderr)
assert r.returncode==0
with tarfile.open(after) as t:
    for member in t.getmembers():
        if member.isfile():
            f=t.extractfile(member)
            while f.read(1048576):pass
scope={}
exec((base/'alpha28-sql-preservation.py').read_text().split('names=json.loads')[0],scope)
names=json.loads((private/'snapshot-diagnostic.json').read_text())['changed_keys']
names+=['config','db_meta','db_meta_indices','newsletters','newsletter_archive','newsletter_subscribers','newsletter_subscribe','newsletter_drip_send','newsletter_periodic']
comparison=scope['compare'](base/'before-csv-initialized.tar.gz',after,names)
assert comparison['before_tables']==comparison['after_tables']==237
assert comparison['added_tables']==comparison['removed_tables']==comparison['changed_schema']==[]
assert all(x['before_rows']==x['after_rows'] and x['added_keys']==x['removed_keys']==0 and not x['changed_fields'] for x in comparison['tables'].values())
(base/'csv-sql-preservation.json').write_text(json.dumps(comparison,indent=2)+'\n')
m={'end_epoch':time.time(),'native':{},'logs':{},'upgrade_logs':{},'syntax':{},'after_backup_bytes':after.stat().st_size,'independent_sql':comparison,'native_default':json.loads((base/'native-default-config-comparison.json').read_text()),'upgrade_cache_comparison':json.loads((base/'upgrade-data-field-comparison.json').read_text())}
for v in ('82','83','84','85'):
    r=json.loads((private/('matrix-php'+v+'.json')).read_text())
    assert all(r['checks'].values()) and all(r['isolated_installed_admin_fragment'].values())
    assert r['sapi']=='fpm-fcgi' and r['sql_write_attempts']==0
    m['native'][v]=r
    rows=[]
    for name in ('newsletter-csv-installed.php','newsletter-csv-commandr.php','csv-preservation.php'):
        lint=subprocess.run(['/opt/remi/php'+v+'/root/usr/bin/php','-l',str(private/name)],capture_output=True,text=True)
        rows.append({'file':name,'exit':lint.returncode,'stdout':lint.stdout,'stderr':lint.stderr})
    (base/('final-syntax-'+v+'.json')).write_text(json.dumps(rows,indent=2))
    assert all(x['exit']==0 and not x['stderr'] for x in rows)
    m['syntax'][v]={'checks':len(rows),'failures':0}
m['final']=json.loads((private/'final-php82.json').read_text())
assert m['final']['php'].startswith('8.2.') and all(m['final']['checks'].values())
m['preflight']=json.loads((private/'preflight-php82.json').read_text())
m['initial_results']={p.name:json.loads(p.read_text()) for p in private.glob('*.json') if p.name.startswith(('initial-','post-upgrade-preflight-','diagnostic-'))}
for baseline_name,target in [('csv-log-baseline.json','logs'),('baseline.json','upgrade_logs')]:
    baseline=json.loads((base/baseline_name).read_text())
    for i,(name,start) in enumerate(baseline['logs'].items()):
        f=Path(name);stat=f.stat();complete=stat.st_ino==start['inode'] and stat.st_size>=start['offset']
        with f.open('rb') as stream:
            stream.seek(start['offset'] if complete else 0);raw=stream.read()
        (base/(target+'-window-'+str(i)+'.txt')).write_bytes(raw)
        text=raw.decode(errors='replace')
        m[target][name]={'complete':complete,'start_inode':start['inode'],'end_inode':stat.st_ino,'start_offset':start['offset'],'end_offset':stat.st_size,'bytes':len(raw),'lines':len(raw.splitlines()),'php_diagnostic_lines':len(re.findall(r'^.*(?:PHP (?:Deprecated|Warning|Notice|Fatal)|ErrorException|TypeError|CMSException).*$',text,re.M|re.I)),'external_db_null_offset_lines':len([line for line in text.splitlines() if 'external_db.php' in line and 'null as an array offset' in line]),'apache_codes':sorted(set(re.findall(r'AH\d+',text)))}
    journal=subprocess.run(['journalctl','-t','composr-v10-test-cron','--since','@'+str(baseline['start_epoch']),'--until','@'+str(m['end_epoch']),'-o','json','--no-pager'],capture_output=True,check=True)
    (base/(target+'-cron-journal.jsonl')).write_bytes(journal.stdout)
    m[target+'_cron_journal_lines']=len(journal.stdout.splitlines())
assert all(x['complete'] for x in m['logs'].values())
old=json.loads((base/'baseline.json').read_text())
m['retained_fixture_files']={name:(site/name).is_file() and sha(site/name)==value for name,value in old['retained_fixtures'].items()}
assert all(m['retained_fixture_files'].values())
m['config_file_preserved']=sha(site/'_config.php')==old['config_sha256']
assert m['config_file_preserved']
baseline=json.loads((base/'csv-log-baseline.json').read_text())
m['installed_sources_preserved']={name:sha(site/name)==value for name,value in baseline['installed_sources'].items()}
assert all(m['installed_sources_preserved'].values())
held=Path('/home/composr/w15-nusearch-live-20261209/held-composr_fulltext_indexer.php')
m['indexer_held']=held.is_file() and not (site/'sources_custom/hooks/systems/cron/composr_fulltext_indexer.php').exists()
m['held_sha256']=sha(held)
assert m['indexer_held'] and m['held_sha256']=='b92490e04a181ddc7b4848b3e91af4801c6916f24dec507394b3af1158554306'
m['timer']=subprocess.run(['systemctl','is-active','w15-alpha28-csv-restore-1210.timer'],capture_output=True,text=True).stdout.strip()
assert m['timer']=='inactive'
m['native_checks']=sum(len(x['checks']) for x in m['native'].values())
m['native_csv_cases']=sum(x['native_csv_cases'] for x in m['native'].values())
m['isolated_fragment_cases']=sum(len(x['isolated_installed_admin_fragment']) for x in m['native'].values())
definitions={}
for node in ast.walk(ast.parse((private/'newsletter-csv-owned-files.py').read_text())):
    if isinstance(node,ast.Assign):
        for target in node.targets:
            if isinstance(target,ast.Name) and target.id in ('inputs','cases'):
                definitions[target.id]=ast.literal_eval(node.value)
for name,text in definitions['inputs'].items():
    assert (private/'csv/input-masters'/(name+'.csv')).read_text()==text
for name,(text,_) in definitions['cases'].items():
    f=private/'csv/block-cases'/name/'uploads/website_specific/newsletter_blocked.csv'
    assert (not f.exists()) if text is None else f.read_text()==text
assert json.loads((private/'csv/expected-blocks.json').read_text())=={k:v[1] for k,v in definitions['cases'].items()}
m['private_fixture_checks']={'import_masters':4,'block_cases':7,'expected_map':True,'preserved':True}
m['probe_hashes']={p.name:sha(p) for p in private.glob('*.php')}
(base/'csv-metrics.json').write_text(json.dumps(m,indent=2)+'\n')
(private/'csv-metrics.json').write_text(json.dumps(m,indent=2)+'\n')
print(json.dumps({'native_checks':m['native_checks'],'native_csv_cases':m['native_csv_cases'],'isolated_fragment_cases':m['isolated_fragment_cases'],'backup_bytes':m['after_backup_bytes'],'logs':m['logs'],'upgrade_logs_complete':all(x['complete'] for x in m['upgrade_logs'].values()),'timer':m['timer']}))
