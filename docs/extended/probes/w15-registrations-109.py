from pathlib import Path
import sys,tarfile,re,json,hashlib
a,s=map(Path,sys.argv[1:])
dump=tarfile.open(a/'site.tar.gz').extractfile('./composr.duckdns.org_mysql_composr').read()
insert=[r for r in dump.splitlines() if r.startswith(b'INSERT INTO `cms_addons` VALUES ')]
assert len(insert)==1
names=re.findall(rb"(?:VALUES |\),)\('([a-zA-Z0-9_ ]+)',",insert[0])
assert len(names)==len(set(names))==1+insert[0].count(b"),(")
db={n.decode() for n in names}
f=a/'after/inventory.json'
assert hashlib.sha256(f.read_bytes()).hexdigest()=='1c79e50c29809ea10b9f453d214a0f6a97b7515fe141554553d29a4833bfadad'
core,addons=json.loads(f.read_bytes())
files={p.stem for p in (s/'sources_custom/hooks/systems/addon_registry').glob('*.php')}
print('rows',len(names),'selected',len(db&addons.keys()),'hooks',len(files&addons.keys()))
print('disagree',sorted((db^files)&addons.keys()))
print('complete unregistered',[n for n,m in addons.items() if n not in db and set(m.values())=={'same'}])
print('registered incomplete',[n for n,m in addons.items() if n in db and set(m.values())!={'same'}])
print('not registered',','.join(sorted(addons.keys()-db)))
