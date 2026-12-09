"""Private VPS preinstall baseline; no credentials are printed or copied to Git."""
import hashlib,json,os,pathlib,pwd,subprocess,tarfile,time
base=pathlib.Path('/root/composr-member-filedumps-live-20261209')
private=pathlib.Path('/home/composr/w15-member-filedumps-live-20261209')
site=pathlib.Path('/home/composr/public_html')
core=pathlib.Path('/root/composr-catalogue-refresh-20261205/core')
os.umask(0o077)
base.mkdir(mode=0o700);private.mkdir(mode=0o700)
u=pwd.getpwnam('composr');os.chown(private,u.pw_uid,u.pw_gid)
def digest(p):
    with p.open('rb') as f:return hashlib.file_digest(f,'sha256').hexdigest()
logs=[site/'data_custom/errorlog.php',pathlib.Path('/home/composr/logs/php_log'),pathlib.Path('/home/composr/logs/error_log')]+[pathlib.Path('/var/opt/remi/php'+v+'/log/php-fpm/error.log') for v in ['82','83','84','85']]
state={'start_epoch':time.time(),'logs':{str(p):{'inode':p.stat().st_ino,'offset':p.stat().st_size} for p in logs}}
payload={'sources_custom/hooks/systems/addon_registry/member_filedumps.php': '6f58bfd17cd282a4393845af7534a3b0ad997a8d6b7e8043d674739370dda137', 'sources_custom/hooks/modules/members/filedump.php': '215fe222ce8795f4be925750d89ca116e80d33b6b6257c35c45f988f52572cb0', 'sources_custom/miniblocks/myfiles.php': 'f53a534cd1b45e91519e83646a9fcc1fe6acfdf56191fbb46247d6e1d98fa896', 'sources_custom/hooks/systems/profiles_tabs/filedump.php': '5d1d2d71687d7d6ddc6adbb57c8c440b163e32e09db5d1c474175d82bf5c15bc', 'themes/default/templates_custom/CNS_MEMBER_PROFILE_FILEDUMP.tpl': 'c937f9a085ff66987ef604fc9c95021b6f9e7400c4018fa4086868ce6fe31b96'}
state['existing_payloads']={p:digest(site/p) for p in payload if (site/p).is_file()}
with tarfile.open(base/'existing-payloads.tar.gz','w:gz') as t:
    for p in state['existing_payloads']:t.add(site/p,arcname=p)
previous=json.loads(pathlib.Path('/home/composr/w15-member-comments-live-20261209/metrics.json').read_text())
state['protected']={p:digest(site/p) for p in previous['protected']}
state['extra_guards']={p:digest(site/p) for p in ['uploads/filedump/.htaccess','uploads/filedump/index.html','sources/forum/cns.php']}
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
