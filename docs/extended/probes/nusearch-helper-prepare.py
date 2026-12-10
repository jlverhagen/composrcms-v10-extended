"""Fresh readable backup and seven-log baseline for the retained nusearch checkpoint."""
import pathlib,json,subprocess,tarfile,time,os,pwd
assert os.geteuid()==0
os.umask(0o077)
base=pathlib.Path('/root/composr-nusearch-helper-live-20261210');private=pathlib.Path('/home/composr/w15-nusearch-helper-live-20261210');base.mkdir(mode=0o700);private.mkdir(mode=0o700);u=pwd.getpwnam('composr');os.chown(private,u.pw_uid,u.pw_gid)
logs=['/home/composr/public_html/data_custom/errorlog.php','/home/composr/logs/php_log','/home/composr/logs/error_log']+['/var/opt/remi/php'+v+'/log/php-fpm/error.log' for v in ['82','83','84','85']]
state={'start_epoch':time.time(),'logs':{f:{'inode':pathlib.Path(f).stat().st_ino,'offset':pathlib.Path(f).stat().st_size}for f in logs}};(base/'baseline.json').write_text(json.dumps(state,indent=2))
r=subprocess.run(['/sbin/virtualmin','backup-domain','--domain','composr.duckdns.org','--dest',str(base/'before-resume.tar.gz'),'--feature','mysql'],capture_output=True);(base/'backup.log').write_bytes(r.stdout+r.stderr);assert r.returncode==0
with tarfile.open(base/'before-resume.tar.gz') as archive:
 names=archive.getnames()
 for member in archive.getmembers():
  if member.isfile():
   stream=archive.extractfile(member)
   while stream.read(1048576):pass
state['backup_bytes']=(base/'before-resume.tar.gz').stat().st_size;state['backup_members']=len(names);(base/'baseline.json').write_text(json.dumps(state,indent=2));print(json.dumps({'backup_bytes':state['backup_bytes'],'members':len(names),'logs':len(logs)}))

import hashlib
site=pathlib.Path('/home/composr/public_html');f=site/'sources_custom/search.php';assert hashlib.sha256(f.read_bytes()).hexdigest()=='2b3bc3c7eca5fa94868e8c17b6a389517036d0f59c571843b9107ce4e6f794c2';(base/'before-search.php').write_bytes(f.read_bytes())
