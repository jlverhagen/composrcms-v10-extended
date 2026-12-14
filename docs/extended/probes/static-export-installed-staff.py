from pathlib import Path
import json,tarfile,hashlib
p=Path('/home/composr/public_html')
c=Path('/root/composr-catalogue-refresh-20261205/core')
with tarfile.open(p/'imports/addons/staff_messaging.tar') as a:
 files={m.name:a.extractfile(m).read() for m in a if m.isfile() and m.name!='addon.inf'}
 assert len(files)==18
 print('conflicts',[n for n in files if (p/n).exists()])
 print('diffs',[n for n,b in files.items() if b.replace(b'\r\n',b'\n')!=(c/n).read_bytes().replace(b'\r\n',b'\n')])
 json.dump({n:hashlib.sha256(b).hexdigest() for n,b in files.items()},open('staff.json','w'))
ns={}
exec(Path('/root/composr-alpha28-installed-20261210/alpha28-sql-preservation.py').read_text().split('names=json.loads')[0],ns)
sql=ns['sql'](Path('before.tar.gz'))
forums=ns['table'](sql,'cms_f_forums')[-1]
print('forums',len(forums),'existing contact forums',sum('Contact Us' in r['f_name'] for r in forums.values()))
