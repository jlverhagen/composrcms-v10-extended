"""Read-only pre-batch proof; retain current data and previous guard/state unchanged."""
from pathlib import Path
import json,os,subprocess,tarfile,time,hashlib
base=Path('/root/composr-pointstore-preflight-20261212');private=Path('/home/composr/w15-pointstore-preflight-live-20261212');site=Path('/home/composr/public_html');old=Path('/home/composr/w15-newsletter-multipart-reconcile-v2-live-20261212')
assert os.geteuid()==0 and not base.exists()and not private.exists();base.mkdir(mode=0o700);private.mkdir(mode=0o700);os.chown(private,1003,1003)
b={'start_epoch':time.time(),'logs':{}};prior=json.loads(Path('/root/composr-pdf-viewer-20261212/baseline.json').read_text())
for n in prior['logs']:
 st=Path(n).stat();b['logs'][n]={'inode':st.st_ino,'offset':st.st_size}
f=base/'current.tar.gz';r=subprocess.run(['/sbin/virtualmin','backup-domain','--domain','composr.duckdns.org','--dest',str(f),'--feature','mysql'],capture_output=True);(base/'backup.log').write_bytes(r.stdout+r.stderr);assert r.returncode==0
with tarfile.open(f)as t:
 for m in t.getmembers():
  if m.isfile():
   stream=t.extractfile(m)
   while stream.read(1048576):pass
ns={};exec(Path('/root/composr-alpha28-installed-20261210/alpha28-sql-preservation.py').read_text().split('names=json.loads')[0],ns);prior_report=json.loads(Path('/root/composr-pdf-viewer-20261212/pdf-viewer-metrics.json').read_text());before=Path('/root/composr-pdf-viewer-20261212/after-restored.tar.gz');names=list(prior_report['independent_sql']['tables']);proof=ns['compare'](before,f,names);(base/'proof.json').write_text(json.dumps(proof,indent=2));assert proof['before_tables']==proof['after_tables']==237 and not proof['added_tables']and not proof['removed_tables']and not proof['changed_schema']
a,c=ns['sql'](before),ns['sql'](f);_,_,oldrows=ns['table'](a,'cms_f_member_custom_fields');_,_,newrows=ns['table'](c,'cms_f_member_custom_fields');witness=[]
for k in oldrows.keys()|newrows.keys():
 if oldrows.get(k)!=newrows.get(k):
  assert k in oldrows and k in newrows;fields=[n for n in oldrows[k]if oldrows[k][n]!=newrows[k][n]];witness.append({'fields':fields,'old_counter':oldrows[k].get('field_15'),'new_counter':newrows[k].get('field_15')})
(base/'counter-witness.json').write_text(json.dumps(witness,indent=2));b['backup_bytes']=f.stat().st_size;(base/'baseline.json').write_text(json.dumps(b,indent=2))
print(json.dumps({'backup_bytes':b['backup_bytes'],'changed_tables':{n:r for n,r in proof['tables'].items()if r['added_keys']or r['removed_keys']or r['changed_fields']},'counter_witness':witness}))
