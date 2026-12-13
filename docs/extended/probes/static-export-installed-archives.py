from pathlib import Path
import tarfile,hashlib,json
p=Path('/home/composr/public_html')
t=p.parent/'w15-static-export-live-20261213'
f=p/'uploads/catalogues/w15_static_1213.txt'
b=json.load(open('/root/composr-reported-content-20261213/baseline-test.json'))
for n,k in [('_config.php','config'),('sources_custom/hooks/systems/fields/float.php','float')]:
 assert hashlib.sha256((p/n).read_bytes()).hexdigest()==b[k+'_sha256']
archives=list(t.glob('owned-*.tar'))
assert len(archives)==6 and not (p/'exports/static').exists()
name='catalogue_files/'+hashlib.md5(f.name.encode()).hexdigest()+'__sample.txt'
for x in archives:
 with tarfile.open(x) as tar:
  assert tar.getnames()==[name] and tar.getmember(name).isfile()
  assert tar.extractfile(name).read()==f.read_bytes()==b'W15 static export fixture\n'
  assert tar.getmember(name).mtime==int(f.stat().st_mtime)
print('six verified, protected files exact')
