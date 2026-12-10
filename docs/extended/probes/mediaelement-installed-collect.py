"""Retain complete private log windows and publish only bounded audit metrics."""
import hashlib,json,pathlib,re,subprocess,time
base=pathlib.Path('/root/composr-mediaelement-live-20261209')
private=pathlib.Path('/home/composr/w15-mediaelement-live-20261209')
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
expected=json.loads((core/'docs/extended/php-w15-mediaelement-preparation-2026-12-09.json').read_text())
metrics['payloads']={p:digest(site/p)==h for p,h in expected['expected_payload_sha256'].items()}
metrics['protected']={p:digest(site/p)==h for p,h in baseline['protected'].items()}
metrics['whitelist_preserved']=digest(site/'text_custom/comcode_whitelist.txt')==baseline['whitelist']
metrics['retained_fixtures']={p:(site/p).is_file() and digest(site/p)==h for p,h in baseline['retained_fixtures'].items()}
metrics['owned_assets']={p:digest(site/'uploads/website_specific/w15_mediaelement_1209'/p)==m['sha256'] for p,m in expected['fixture_files'].items()}
metrics['native']={}
for v in ['82','83','84','85']:
    p=private/('accept-php'+v+'.json');r=json.loads(p.read_text());assert 'checks' in r,r
    metrics['native'][v]={'php':r['php'],'sapi':r['sapi'],'phase':r['phase'],'checks':len(r['checks']),'all_passed':all(r['checks'].values()),'render_cases':r['render_cases'],'sha256':digest(p)}
metrics['cli']=json.loads((private/'cli-results.json').read_text())
metrics['final']=json.loads((private/'final-php82.json').read_text())
metrics['preflight']=json.loads((private/'preflight-php82.json').read_text())
metrics['timer']=subprocess.run(['systemctl','is-active','w15-mediaelement-restore-1209.timer'],capture_output=True,text=True).stdout.strip()
metrics['owned_pages']={p.name:digest(p) for p in (site/'adminzone/pages/comcode_custom/EN').glob('w15_mediaelement*1209.txt')}
metrics['probe_hashes']={p.name:digest(p) for p in private.glob('mediaelement-installed*.php')}
assert all(x['complete'] for x in metrics['logs'].values())
for name in ['payloads','protected','retained_fixtures','owned_assets']:assert all(metrics[name].values()),name
assert metrics['whitelist_preserved'] and metrics['timer']=='inactive'
(base/'metrics.json').write_text(json.dumps(metrics,indent=2))
(private/'metrics.json').write_text(json.dumps(metrics,indent=2))
print(json.dumps({'logs':metrics['logs'],'native':metrics['native'],'timer':metrics['timer'],'payloads':len(metrics['payloads']),'retained_fixture_files':len(metrics['retained_fixtures']),'protected':len(metrics['protected']),'whitelist_preserved':metrics['whitelist_preserved']}))
