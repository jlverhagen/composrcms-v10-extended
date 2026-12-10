"""Private VPS preinstall baseline; no credentials are printed or copied to Git."""
import hashlib,json,os,pathlib,pwd,subprocess,tarfile,time
base=pathlib.Path('/root/composr-nusearch-live-20261209')
private=pathlib.Path('/home/composr/w15-nusearch-live-20261209')
site=pathlib.Path('/home/composr/public_html')
core=pathlib.Path('/root/composr-catalogue-refresh-20261205/core')
os.umask(0o077)
base.mkdir(mode=0o700);private.mkdir(mode=0o700)
u=pwd.getpwnam('composr');os.chown(private,u.pw_uid,u.pw_gid)
def digest(p):
    with p.open('rb') as f:return hashlib.file_digest(f,'sha256').hexdigest()
logs=[site/'data_custom/errorlog.php',pathlib.Path('/home/composr/logs/php_log'),pathlib.Path('/home/composr/logs/error_log')]+[pathlib.Path('/var/opt/remi/php'+v+'/log/php-fpm/error.log') for v in ['82','83','84','85']]
state={'start_epoch':time.time(),'logs':{str(p):{'inode':p.stat().st_ino,'offset':p.stat().st_size} for p in logs}}
payload={'sources_custom/hooks/systems/addon_registry/nusearch.php': '94a5e9237c4a0b7e8d638235b126b058d0426e7c572edd8b617caf9d07a8ffb1', 'sources_custom/hooks/systems/cron/composr_fulltext_indexer.php': 'b92490e04a181ddc7b4848b3e91af4801c6916f24dec507394b3af1158554306', 'sources_custom/lang_tokeniser_EN.php': 'd7934f235bf6c61347ce0930d24b202f1daff832ef4e38c26d44efefd7bff953', 'sources_custom/search.php': 'f48cdf5a51a9fa5173882e6de52eba4b8f6545b6cf3cdbd58b53b08deec1b469', 'sources_custom/hooks/modules/search/cns_posts.php': '2ea35acb9962ba6e73af8174294dfd5fc655066dbf00687372164a1f9b628cf7', 'sources_custom/hooks/modules/search/cns_own_pt.php': '9acdc7a6dbc6a6e13c2098fc1e88e08152707c78d42a539ff19e840d03b94943', 'sources_custom/hooks/modules/search/catalogue_entries.php': 'fcd8e6b23e41ac59555a6facf1c9d614467bd279c300f7844cebcd8917ceedba', 'sources_custom/hooks/modules/search/comcode_pages.php': '7034907ca2e8751eb590c724388f1fc15bd1576bc50ba56f24f7458679e8d2bd', 'data_custom/search_test.php': 'b1505fa64e3769e7630b4ce858d45c113e6c2b29dae1ae856f9bf794b8ffd3c3'}
state['existing_payloads']={p:digest(site/p) for p in payload if (site/p).is_file()}
with tarfile.open(base/'existing-payloads.tar.gz','w:gz') as t:
    for p in state['existing_payloads']:t.add(site/p,arcname=p)
previous=json.loads(pathlib.Path('/home/composr/w15-newsletter-no-members-live-20261209/metrics.json').read_text())
state['protected']={p:digest(site/p) for p in previous['protected']}
state['extra_guards']={p:digest(site/p) for p in ['uploads/filedump/.htaccess','uploads/filedump/index.html','sources/forum/cns.php','sources/hooks/systems/ajax_tree/choose_forum.php','_config.php']}
state['whitelist']=digest(site/'text_custom/comcode_whitelist.txt') if (site/'text_custom/comcode_whitelist.txt').exists() else None
state['retained_fixtures']={str(p.relative_to(site)):digest(p) for p in site.rglob('*') if p.is_file() and any(x.startswith('w15_') for x in p.relative_to(site).parts)}
(base/'log-baseline.json').write_text(json.dumps(state,indent=2))
result=subprocess.run(['/sbin/virtualmin','backup-domain','--domain','composr.duckdns.org','--dest',str(base/'before-addon.tar.gz'),'--feature','mysql'],stdout=subprocess.PIPE,stderr=subprocess.STDOUT)
(base/'backup.log').write_bytes(result.stdout)
assert result.returncode==0,'backup failed; read private backup.log'
with tarfile.open(base/'before-addon.tar.gz') as t:
    names=t.getnames();assert names
    for m in t.getmembers():
        if m.isfile():
            f=t.extractfile(m)
            while f.read(1048576):pass
(base/'archive-list.txt').write_text('\n'.join(names))
state['backup_bytes']=(base/'before-addon.tar.gz').stat().st_size
(base/'log-baseline.json').write_text(json.dumps(state,indent=2))
print(json.dumps({'baseline_logs':len(logs),'existing_payloads':state['existing_payloads'],'protected':len(state['protected']),'retained_fixture_files':len(state['retained_fixtures']),'backup_bytes':state['backup_bytes'],'backup_members':len(names)}))
