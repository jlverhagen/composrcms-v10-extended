"""W07 private W03 installation and controlled fixture runner."""
import urllib.parse, runpy, os, subprocess, sys, re
from pathlib import Path
d, v, probes, core, work = Path(sys.argv[1]), sys.argv[2], Path(sys.argv[3]), Path(sys.argv[4]), Path(sys.argv[5])
root=d/'site'
assert d.name.startswith('fresh-roles-'+v+'-') and (d/'db.sock').is_socket()
sys.argv=[str(probes/'w03-roles.py'),str(d),v,str(probes/'w01-install.py'),str(core/'sources/permissions.php'),str(probes/'w03-fixture.php')]
env=runpy.run_path(sys.argv[0])
for name in ['sources/tickets.php','sources/addons2.php']:
    (root/name).write_bytes((core/name).read_bytes())
script=root/'check.php'
assert script.read_bytes()==(probes/'w03-fixture.php').read_bytes()
script.rename(root/'completed-w03.php')
assert not script.exists()
script.write_bytes((work/'fixture.php').read_bytes())
os.chown(script,root.stat().st_uid,root.stat().st_gid)
# Reuse W03 FastCGI transport and session with a separate fixture.
request=env['request']
def change(phase):
    data=request(phase,phase=phase)
    assert 'ROWS 8' in data and 'ARTICLE 1 ' in data
    for term,hit in [('quartzridge',phase=='create'),('ambermeadow',phase=='edit'),('café',True),('планета',True),('eacute',True)]:
        wanted = '[["8"]]' if term=='eacute' else ('[["1"]]' if hit else '[]')
        assert 'MATCH '+term+' '+wanted in data,term
    print(*[x for x in data.splitlines() if x.startswith(('ARTICLE ','MATCH ','ROWS ','ENGINE '))],sep='\n',flush=True)
    return re.search(r'CONTROL ([a-z0-9-]+)',data)[1]

for phase in ('create','edit'):
    slug=change(phase)
    if phase=='create':
        page=request('render-entity','page=news&type=view&id='+slug,zone='site/')
        assert 'café' in page
    for key,term in [('old','quartzridge'),('new','ambermeadow'),('accent','café'),('unicode','планета'),('exact','"café"'),('entity','eacute'),('empty','')]:
        q='page=search&type=results&id=news&specific=1&days=-1&content='+urllib.parse.quote(term)
        s=env['request'](phase+'-'+key,q,zone='site/')
        hit=key in ('accent','unicode','exact', 'old' if phase=='create' else 'new')
        target='article-fixture'+v+('r1' if phase=='create' else 'r2')
        assert set(re.findall(r'article-fixture\d+r[12]',s))==({target} if hit else set()),key
        assert ('id='+slug in s)==(key=='entity'),key
        assert ('yielded no results' in s)==(key in ('old','new') and not hit),key
        assert 'name="content"' in s
        print('CHECK',phase,key,sorted(set(re.findall(r'article-fixture\d+r[12]',s))), 'yielded no results' in s,'name="content"' in s,flush=True)
print('W07 PASS',v)
