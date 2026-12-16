import tarfile, hashlib
from pathlib import Path
def members(f):
    with tarfile.open(f) as t:
        return {m.name:(m.mode,m.mtime,m.uid,m.gid,hashlib.sha256(t.extractfile(m).read().replace(b'\r\n',b'\n')).digest()) for m in t if m.isfile()}
targets={'installer':'themes/default/templates/INSTALLER_STEP_2.tpl','failover':'data/failover_script.php','supermember_directory':'collaboration/pages/modules/supermembers.php','recommend':'pages/modules/recommend.php','tickets':'sources/tickets.php'}
pkg=members('upgrade.tar')
for v in '2345':
    folder=Path('replay'+v)
    for n,path in targets.items():
        a=members(Path('originals')/(n+'.tar'))
        b=members(folder/(n+'.tar'))
        assert set(a)-set(b)==set()
        assert [k for k in b if a.get(k)!=b[k]]==[path]
        if path in a: assert a[path][:-1]==b[path][:-1]
        assert all(pkg[k][-1]==m[-1] for k,m in b.items() if k!='addon.inf')
    print('8.'+v,'all five payloads match')
