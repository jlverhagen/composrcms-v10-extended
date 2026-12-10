import pathlib,subprocess,json,tarfile,hashlib,time,os,pwd,urllib.request
assert os.geteuid()==0
os.umask(0o077)
b=pathlib.Path('/root/composr-alpha28-installed-20261210');b.mkdir(mode=0o700)
p=pathlib.Path('/home/composr/w15-alpha28-live-20261210');p.mkdir(mode=0o700);u=pwd.getpwnam('composr');os.chown(p,u.pw_uid,u.pw_gid)
site=pathlib.Path('/home/composr/public_html')
logs=[site/'data_custom/errorlog.php',pathlib.Path('/home/composr/logs/php_log'),pathlib.Path('/home/composr/logs/error_log')]+[pathlib.Path('/var/opt/remi/php'+v+'/log/php-fpm/error.log') for v in ('82','83','84','85')]
s={'start_epoch':time.time(),'logs':{str(f):{'inode':f.stat().st_ino,'offset':f.stat().st_size} for f in logs},'retained_fixtures':{str(f.relative_to(site)):hashlib.sha256(f.read_bytes()).hexdigest() for f in site.rglob('*') if f.is_file() and any(x.startswith('w15_') for x in f.relative_to(site).parts)}}
(b/'baseline.json').write_text(json.dumps(s,indent=2))
r=subprocess.run(['/sbin/virtualmin','backup-domain','--domain','composr.duckdns.org','--dest',str(b/'before-upgrade.tar.gz'),'--feature','mysql'],capture_output=True);(b/'backup.log').write_bytes(r.stdout+r.stderr);assert r.returncode==0
with tarfile.open(b/'before-upgrade.tar.gz') as t:
 names=t.getnames()
 for m in t.getmembers():
  if m.isfile():
   f=t.extractfile(m)
   while f.read(1048576):pass
s['backup_bytes']=(b/'before-upgrade.tar.gz').stat().st_size;s['backup_members']=len(names)
(b/'baseline.json').write_text(json.dumps(s,indent=2));print('BACKUP_READABLE',s['backup_bytes'],'MEMBERS',len(names),'SEVEN_LOGS',len(logs),'FIXTURES',len(s['retained_fixtures']))
release=json.load(urllib.request.urlopen('https://api.github.com/repos/jlverhagen/composrcms-v10-extended/releases/tags/2026.12.1-alpha.28'))
assert not release['draft'] and release['prerelease'];assert release['target_commitish']=='46ad6aa41e03fa4be034d8ead8a9528d814fb8f3'
(b/'release.json').write_text(json.dumps(release,indent=2))
out=b/'published';out.mkdir()
for asset in release['assets']:
 name=asset['name'];assert '/' not in name
 subprocess.run(['curl','-fsSL','--proto','=https','--proto-redir','=https','--output',str(out/name),asset['browser_download_url']],check=True)
 actual='sha256:'+hashlib.sha256((out/name).read_bytes()).hexdigest();assert actual==asset['digest'],name
prior=pathlib.Path('/root/composr-newsletter-package-20261210/matrix/82/release')
assert {f.name for f in out.iterdir()}=={f.name for f in prior.iterdir()}
for f in out.iterdir():assert f.read_bytes()==(prior/f.name).read_bytes(),f.name
with tarfile.open(out/'composr_upgrader-2026.12.1-alpha.28.cms') as t,tarfile.open(b/'before-existing-release-files.tar.gz','w:gz') as backup:
 existing={}
 for m in t.getmembers():
  f=site/m.name
  if f.is_file():existing[m.name]=hashlib.sha256(f.read_bytes()).hexdigest();backup.add(f,arcname=m.name)
 backup.add(site/'_config.php',arcname='_config.php')
s['existing_release_hashes']=existing;s['config_sha256']=hashlib.sha256((site/'_config.php').read_bytes()).hexdigest();(b/'baseline.json').write_text(json.dumps(s,indent=2))
print('PUBLIC_ALPHA28_VERIFIED',len(release['assets']),'assets match offline candidate','EXISTING_FILES_BACKED_UP',len(existing))
