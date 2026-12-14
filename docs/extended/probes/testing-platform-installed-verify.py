from pathlib import Path
import tarfile,sys,re
core,site=map(Path,sys.argv[1:3])
reg=core/'sources_custom/hooks/systems/addon_registry/testing_platform.php'
names=re.findall("'([^']+)'",reg.read_text().split('function get_file_list')[1])
assert len(names)==len(set(names))==463
with tarfile.open('package/testing_platform-10.x.tar') as a:
 assert sorted(a.getnames())==sorted(names+['addon.inf'])
 for n in names:
  assert a.getmember(n).isfile() and a.extractfile(n).read()==(core/n).read_bytes(),n
  if len(sys.argv)==3: assert not (site/n).exists(),n
  else: assert (site/n).read_bytes()==(core/n).read_bytes(),n
print(len(names),'verified')
Path('php.list').write_text(''.join(str(site/n)+'\n' for n in names if n.endswith('.php')))
