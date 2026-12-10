"""Retain complete private log windows and publish only bounded audit metrics."""
import hashlib,json,pathlib,re,subprocess,time
base=pathlib.Path('/root/composr-newsletter-no-members-live-20261209')
private=pathlib.Path('/home/composr/w15-newsletter-no-members-live-20261209')
site=pathlib.Path('/home/composr/public_html')
core=pathlib.Path('/root/composr-catalogue-refresh-20261205/core')
baseline=json.loads((base/'log-baseline.json').read_text())
def digest(p):
    with p.open('rb') as f:return hashlib.file_digest(f,'sha256').hexdigest()
metrics={'start_epoch':baseline['start_epoch'],'end_epoch':time.time(),'backup_bytes':baseline['backup_bytes'],'logs':{}}
for i,(name,b) in enumerate(baseline['logs'].items()):
    p=pathlib.Path(name);s=p.stat();complete=s.st_ino==b['inode'] and s.st_size>=b['offset']
    with p.open('rb') as f:
        f.seek(b['offset'] if complete else 0);data=f.read()
    (base/('log-window-'+str(i)+'.txt')).write_bytes(data)
    text=data.decode(errors='replace')
    metrics['logs'][name]={'complete':complete,'start_inode':b['inode'],'end_inode':s.st_ino,'start_offset':b['offset'],'end_offset':s.st_size,'bytes':len(data),'lines':len(data.splitlines()),'php_diagnostic_lines':len(re.findall(r'^.*(?:PHP(?:Deprecated|Warning|Fatal|Notice)|PHP (?:Deprecated|Warning|Fatal|Notice)|ErrorException|ParseError).*$',text,re.M|re.I)),'apache_codes':sorted(set(re.findall(r'AH\d+',text)))}
payload_root=private/'payload-root'
expected={str(p.relative_to(payload_root)):digest(p) for p in payload_root.rglob('*') if p.is_file() and not str(p.relative_to(payload_root)).startswith('sources/')}
metrics['payloads']={p:digest(site/p)==h for p,h in expected.items()}
metrics['extra_guards']={p:digest(site/p)==h for p,h in baseline['extra_guards'].items()}
metrics['protected']={p:digest(site/p)==h for p,h in baseline['protected'].items()}
metrics['whitelist_preserved']=digest(site/'text_custom/comcode_whitelist.txt')==baseline['whitelist']
metrics['retained_fixtures']={p:(site/p).is_file() and digest(site/p)==h for p,h in baseline['retained_fixtures'].items()}
metrics['native']={}
for v in ['82','83','84','85']:
    p=private/('accept-php'+v+'.json');r=json.loads(p.read_text());assert 'checks' in r,r
    metrics['native'][v]={'php':r['php'],'sapi':r['sapi'],'phase':r['phase'],'checks':len(r['checks']),'all_passed':all(r['checks'].values()),'native_cases':r['native_cases'],'snapshot_keys':r['snapshot_keys'],'recent_members':r['recent_members'],'blocked_writes':r['blocked_writes'],'newsletter_counts':r['newsletter_counts'],'sha256':digest(p)}
metrics['cli']=json.loads((private/'cli-results.json').read_text())
for v in metrics['cli']:
    assert metrics['cli'][v]['exit']==0 and not metrics['cli'][v]['stderr'] and metrics['cli'][v]['result']['failures']==[] and metrics['cli'][v]['syntax_failures']==0
    assert metrics['native'][v]['all_passed']
for v in metrics['cli']:metrics['cli'][v]['result'].pop('sql_records',None)
metrics['raw_cli_results_retained']=True
metrics['prerequisite_native_state']=json.loads((private/'state.json').read_text())['newsletter_installed_state']
metrics['final']=json.loads((private/'final-php82.json').read_text())
metrics['preflight']=json.loads((private/'preflight-php82.json').read_text())
metrics['timer']=subprocess.run(['systemctl','is-active','w15-newsletter-no-members-restore-1209.timer'],capture_output=True,text=True).stdout.strip()
metrics['prerequisite']=json.loads((private/'prerequisite-php82.json').read_text())
metrics['config_backup_comparison']=json.loads((private/'config-backup-comparison.json').read_text())
metrics['prerequisite_files']=json.loads((private/'newsletter-prerequisite-files.json').read_text())
metrics['prerequisite_source_differences']=json.loads((private/'newsletter-prerequisite-source-differences.json').read_text())
metrics['stock_archive']=json.loads((private/'newsletter-stock-archive.json').read_text())
metrics['prerequisite_payloads_preserved']={n:digest(site/n)==h for n,h in metrics['prerequisite_files']['present'].items()}
metrics['initial_reports']={n:json.loads((private/n).read_text()) for n in ['initial-preflight-php82.json','initial-accept-php82.json','initial-accept-php83.json']}
metrics['probe_hashes']={p.name:digest(p) for p in private.glob('newsletter-no-members-installed*.php')}
assert all(x['complete'] for x in metrics['logs'].values())
for name in ['payloads','protected','retained_fixtures','prerequisite_payloads_preserved','extra_guards']:assert all(metrics[name].values()),name
assert metrics['whitelist_preserved'] and metrics['timer']=='inactive'
(base/'metrics.json').write_text(json.dumps(metrics,indent=2))
(private/'metrics.json').write_text(json.dumps(metrics,indent=2))
print(json.dumps({'logs':metrics['logs'],'native':metrics['native'],'timer':metrics['timer'],'payloads':len(metrics['payloads']),'retained_fixture_files':len(metrics['retained_fixtures']),'protected':len(metrics['protected']),'whitelist_preserved':metrics['whitelist_preserved']}))
