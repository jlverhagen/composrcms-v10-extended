from pathlib import Path
import json,hashlib
p=Path('/home/composr/public_html')
b=json.load(open('baseline.json'))
t=p.parent/'w15-static-export-live-20261213'
files={**b['files'],**json.load(open(t/'expected.json')),**json.load(open(t/'staff.json'))}
assert len(files)==761 and all(hashlib.sha256((p/n).read_bytes()).hexdigest()==h for n,h in files.items())
json.dump(files,open('retained-fixture-manifest.json','w'))
for i,(n,(ino,offset)) in enumerate(b['logs'].items()):
 f=Path(n)
 assert f.stat().st_ino==ino and f.stat().st_size>=offset
 with f.open('rb') as h:
  h.seek(offset);x=h.read()
 Path('log-%s.txt'%i).write_bytes(x)
 print(i,len(x),len(x.splitlines()),[k for k in ['deprecated','fatal','warning','notice','exception','error'] if k.encode() in x.lower()])
for v in range(82,86):
 for phase in (['pre','matrix','restored'] if v==82 else ['matrix']):
  r=json.load(open(t/f'{phase}-php{v}.json'))
  assert 'error' not in r and r['php'].startswith('8.'+str(v%10)+'.') and all(r['checks'].values())
  if phase!='pre':assert len(r['checks'])==50 and r['variants']==1
  print(v,phase,len(r['checks']))
ns={}
exec(Path('/root/composr-alpha28-installed-20261210/alpha28-sql-preservation.py').read_text().split('names=json.loads')[0],ns)
names=list(json.load(open('/root/composr-simplified-emails-20261213/comparison.json'))['tables'])
names=sorted(set(names+['f_members','f_member_custom_fields','f_groups','f_group_members']))
a,c=Path('before.tar.gz'),Path('after.tar.gz')
r=ns['compare'](a,c,names)
json.dump(r,open('comparison.json','w'))
tables=r.pop('tables')
print(r,len(tables))
for n,x in tables.items():
 if x['added_keys'] or x['removed_keys'] or x['changed_fields']:
  print(n,x['added_keys'],x['removed_keys'],x['changed_fields'])
  if n=='values':
   old,new=[ns['table'](ns['sql'](f),'cms_'+n)[-1] for f in (a,c)]
   print([v['the_name'] for k,v in new.items() if old.get(k)!=v])
post=ns['compare'](Path('installed.tar.gz'),c,names)
for n,x in post['tables'].items():
 if x['added_keys'] or x['removed_keys'] or x['changed_fields']:
  print('post-install',n,x['added_keys'],x['removed_keys'],x['changed_fields'])
json.dump(post,open('post-install.json','w'))
