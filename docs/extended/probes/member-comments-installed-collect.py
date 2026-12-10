"""Retain complete private log windows and publish only bounded audit metrics."""
import hashlib,json,pathlib,re,subprocess,time
base=pathlib.Path('/root/composr-member-comments-live-20261209')
private=pathlib.Path('/home/composr/w15-member-comments-live-20261209')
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
expected={'expected_payload_sha256': {'sources_custom/hooks/systems/addon_registry/member_comments.php': '0c6d31cf8588742f5c6626c15acb9c4c5a2b1722efb22fba5d42c5590f1c688e', 'sources_custom/hooks/systems/profiles_tabs/comments.php': '71251562ec3009d41bad4ad1bb5beafd4d03747979a10e1e341fa04d40b0fa96', 'lang_custom/EN/member_comments.ini': '0779d910e94206f2b53dcf416473435dfc589346c1e76f79d587fddbdd376700', 'themes/default/templates_custom/CNS_MEMBER_PROFILE_COMMENTS.tpl': '4ba6f2c16bda6ab5fa31d1ccb1943b24e5dd623d65481da110cdb64180330f9e'}}
metrics['payloads']={p:digest(site/p)==h for p,h in expected['expected_payload_sha256'].items()}
metrics['protected']={p:digest(site/p)==h for p,h in baseline['protected'].items()}
metrics['whitelist_preserved']=digest(site/'text_custom/comcode_whitelist.txt')==baseline['whitelist']
metrics['retained_fixtures']={p:(site/p).is_file() and digest(site/p)==h for p,h in baseline['retained_fixtures'].items()}
metrics['published_native']={};metrics['candidate_native']={}
for v in ['82','83','84','85']:
    p=private/('published-php'+v+'.json');r=json.loads(p.read_text())
    metrics['published_native'][v]={'php':r['php'],'sha256':digest(p),'report':r}
    p=private/('candidate-php'+v+'.json');r=json.loads(p.read_text());assert 'checks' in r and all(r['checks'].values()),r
    assert r['phase']=='candidate' and r['driver_sha256']=='3711f12f05facb477c4b53b410460f0215ce5192e8e2a7a763c5f49a3be40013'
    metrics['candidate_native'][v]={'php':r['php'],'sapi':r['sapi'],'phase':r['phase'],'checks':len(r['checks']),'all_passed':all(r['checks'].values()),'render_cases':r['native_render_cases'],'sha256':digest(p),'driver_sha256':r['driver_sha256']}
metrics['driver']={'published_sha256':digest(base/'cns-published.php'),'candidate_sha256':digest(base/'cns-candidate.php'),'live_sha256':digest(site/'sources/forum/cns.php'),'candidate_syntax':json.loads((base/'candidate-driver-syntax.json').read_text())}
assert metrics['driver']['published_sha256']==metrics['driver']['live_sha256']=='9ebaef6e5bcbd352901b30627e9bd19c291c861a440d7a55a58076b11056fd41'
metrics['final_syntax']=json.loads((private/'final-syntax-summary.json').read_text())
metrics['initial_reports']={}
for name in ['initial-preflight-key-order-php82.json','initial-lazy-lookup-stop-php82.json','initial-live-gate-whitespace-php82.json','initial-request-block-cache-php82.json','initial-null-smart-cache-php82.json','initial-preservation-stop-php82.json','initial-candidate-on-published-php82.json']:
    p=private/name;r=json.loads(p.read_text());metrics['initial_reports'][name]={'php':r.get('php'),'error':r.get('error'),'message':r.get('message'),'sha256':digest(p),'excluded_from_final_counts':True}
metrics['cli']=json.loads((private/'cli-results.json').read_text())
metrics['final']=json.loads((private/'final-php82.json').read_text())
metrics['preflight']=json.loads((private/'preflight-php82.json').read_text())
metrics['timer']=subprocess.run(['systemctl','is-active','w15-member-comments-restore-1209.timer'],capture_output=True,text=True).stdout.strip()
metrics['owned_pages']={p.name:digest(p) for p in (site/'adminzone/pages/comcode_custom/EN').glob('w15_member-comments*1209.txt')}
metrics['recover']=json.loads((private/'recover-php82.json').read_text())
metrics['reconcile_default']=json.loads((private/'reconcile_default-php82.json').read_text())
metrics['config_backup_comparison']=json.loads((private/'config-backup-comparison.json').read_text())
metrics['probe_hashes']={p.name:digest(p) for p in private.glob('member-comments-installed*.php')}
assert all(x['complete'] for x in metrics['logs'].values())
for name in ['payloads','protected','retained_fixtures']:assert all(metrics[name].values()),name
assert metrics['whitelist_preserved'] and metrics['timer']=='inactive'
(base/'metrics.json').write_text(json.dumps(metrics,indent=2))
(private/'metrics.json').write_text(json.dumps(metrics,indent=2))
print(json.dumps({'logs':metrics['logs'],'candidate_native':metrics['candidate_native'],'timer':metrics['timer'],'payloads':len(metrics['payloads']),'retained_fixture_files':len(metrics['retained_fixtures']),'protected':len(metrics['protected']),'whitelist_preserved':metrics['whitelist_preserved']}))
