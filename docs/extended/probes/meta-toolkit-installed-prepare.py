"""Private VPS preinstall baseline; no credentials are printed or copied to Git."""
import hashlib,json,os,pathlib,pwd,subprocess,tarfile,time
base=pathlib.Path('/root/composr-meta-toolkit-live-20261209')
private=pathlib.Path('/home/composr/w15-meta-toolkit-live-20261209')
site=pathlib.Path('/home/composr/public_html')
core=pathlib.Path('/root/composr-catalogue-refresh-20261205/core')
os.umask(0o077)
base.mkdir(mode=0o700);private.mkdir(mode=0o700)
u=pwd.getpwnam('composr');os.chown(private,u.pw_uid,u.pw_gid)
def digest(p):
    with p.open('rb') as f:return hashlib.file_digest(f,'sha256').hexdigest()
logs=[site/'data_custom/errorlog.php',pathlib.Path('/home/composr/logs/php_log'),pathlib.Path('/home/composr/logs/error_log')]+[pathlib.Path('/var/opt/remi/php'+v+'/log/php-fpm/error.log') for v in ['82','83','84','85']]
state={'start_epoch':time.time(),'logs':{str(p):{'inode':p.stat().st_ino,'offset':p.stat().st_size} for p in logs}}
payload={'sources_custom/hooks/systems/addon_registry/meta_toolkit.php': '5998b70bb0be491b4feb02b22400d01bb86e3fb34fbd2e9bab28fe583ef38c0e', 'adminzone/pages/minimodules_custom/sql_schema_generate.php': '75668e2ba31d25340a1c24e873f462f8897adcec3314a99ad0614dc64b126c46', 'adminzone/pages/minimodules_custom/sql_schema_generate_by_addon.php': 'a6a078ab04d06a43782a65a7eadc210bcdad7e48441da2fd24a56b44c0254da8', 'adminzone/pages/minimodules_custom/sql_show_tables_by_addon.php': '3275ea2138b1e16c89a8f194a5573b6201fa9b1c72bce1a60d32745723233a14', 'adminzone/pages/minimodules_custom/sql_dump.php': 'a8fa951a38b4b84fd25b11f17bb63a9fd743576e03d29ffb431831e9e3c78af5', 'adminzone/pages/minimodules_custom/tar_dump.php': '1ab5a7fe892b74267a303bb1fb522ff867b54c40d7b68f2ff515aae86863c781', 'adminzone/pages/minimodules_custom/string_scan.php': 'f0979a42342c61340bee4aa2ff350dd44d0b1d51a94a535b9d724b1de8a1c107', 'sources_custom/string_scan.php': '7f7ab5997d1d4678f099455b1a4c275d24bdcc26cdfb8040be2187e870c982ec', 'sources_custom/hooks/systems/page_groupings/meta_toolkit.php': 'dfc79424c4d4728f05493ea3e13187cdb720ad6ad982872e56d433ec64d2d7f5', 'sources_custom/database_relations.php': '302e1e90c9b250b2f89c445885ff63cd9bb863884fd8ffd96d98bc42bc070bd0', 'data_custom/cleanout.php': '795a8c6e4f12a232c95059229b2fd181e99c5d06e43660a56df86064d3105d22', 'adminzone/pages/minimodules_custom/admin_generate_adhoc_upgrade.php': '05845e10874087938443904ffc9e2d2c544944f10ef9cb1d81a7560f49ec5015', 'delete_alien_files.php': '83de14b17dfd5d626843b66b1bd9dac25a7e12fb66a840545e8c7250aef90cf6', 'line_count.sh': '896efd8f911bf456f2c3ae77db1c3e65fcd337b80291d4de2f6721a768c729f7', 'sources_custom/install_headless.php': '29bb8800f1469ef82c896ca377b164606db6c065e01a21e69485a8a3ea5e1a18'}
state['existing_payloads']={p:digest(site/p) for p in payload if (site/p).is_file()}
with tarfile.open(base/'existing-payloads.tar.gz','w:gz') as t:
    for p in state['existing_payloads']:t.add(site/p,arcname=p)
previous=json.loads(pathlib.Path('/home/composr/w15-mentorr-live-20261209/metrics.json').read_text())
state['protected']={p:digest(site/p) for p in previous['protected']}
state['extra_guards']={p:digest(site/p) for p in ['uploads/filedump/.htaccess','uploads/filedump/index.html','sources/forum/cns.php','sources/hooks/systems/ajax_tree/choose_forum.php']}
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
