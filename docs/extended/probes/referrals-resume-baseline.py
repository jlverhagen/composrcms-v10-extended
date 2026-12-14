"""Refresh pre-install backup/log offsets after login delay, preserving all original preparation evidence."""
from pathlib import Path
import json,subprocess,tarfile,time,hashlib
b=Path('/root/composr-referrals-20261212');p=Path('/home/composr/w15-referrals-live-20261212');site=Path('/home/composr/public_html');old=json.loads((b/'baseline.json').read_text());assert not(b/'baseline-before-login.json').exists();(b/'baseline-before-login.json').write_bytes((b/'baseline.json').read_bytes())
assert all(hashlib.sha256((site/n).read_bytes()).hexdigest()==h for n,h in old['fixtures'].items())and all(not(site/n).exists()for n in old['target_expected'])
new=dict(old);new['start_epoch']=int(time.time());new['logs']={n:{'inode':Path(n).stat().st_ino,'offset':Path(n).stat().st_size}for n in old['logs']};f=b/'before-resume.tar.gz';assert not f.exists();r=subprocess.run(['/sbin/virtualmin','backup-domain','--domain','composr.duckdns.org','--dest',str(f),'--feature','mysql'],capture_output=True);(b/'resume-backup.log').write_bytes(r.stdout+r.stderr);assert r.returncode==0
with tarfile.open(f)as t:
 for m in t.getmembers():
  if m.isfile():
   stream=t.extractfile(m)
   while stream.read(1048576):pass
new['backup_bytes']=f.stat().st_size;new['backup_path']=str(f);(b/'baseline.json').write_text(json.dumps(new,indent=2))
ns={};exec(Path('/root/composr-alpha28-installed-20261210/alpha28-sql-preservation.py').read_text().split('names=json.loads')[0],ns);a,c=[ns['sql'](x)for x in(b/'before.tar.gz',f)];_,_,x=ns['table'](a,'cms_config');_,_,y=ns['table'](c,'cms_config');diff={'added':[y[k]for k in y.keys()-x.keys()],'removed':[x[k]for k in x.keys()-y.keys()],'changed':[{'name':x[k]['c_name'],'fields':[n for n in x[k]if x[k][n]!=y[k][n]]}for k in x.keys()&y.keys()if x[k]!=y[k]]};(b/'resume-config-diagnostic.json').write_text(json.dumps(diff,indent=2));print(json.dumps({'backup_bytes':new['backup_bytes'],'before_config_rows':len(x),'after_config_rows':len(y),'added_names':[r['c_name']for r in diff['added']],'removed_names':[r['c_name']for r in diff['removed']],'changed':diff['changed']}))
