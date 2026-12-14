"""Check stopped private W12 copies, recovery evidence and six W13 target sources."""
from pathlib import Path
import hashlib, json, re, sys, tarfile
w, build = map(Path,sys.argv[1:3])
def sha(p):
    return hashlib.sha256(p.read_bytes()).hexdigest()
for v in ('82','83','84','85'):
    n=f'fresh-roles-{v}-quick-w12c'
    d=w/'copies'/n
    r=w/n
    assert not list(d.glob('*.sock')) and not (d/'db.pid').exists()
    assert 'Shutdown complete' in (r/'db.log').read_text().splitlines()[-1]
    assert not list(d.glob('php*.log'))
    assert (d/'site/data_custom/errorlog.php').read_bytes()==b'<?php return; ?>\n'
    assert len(list(r.glob('*.out')))==len(list(r.glob('*.err')))==15
    assert not any(f.stat().st_size for f in r.glob('*.err'))
    for p in list(d.glob('*.log'))+list(r.glob('run8?'))+list(r.glob('*.out')):
        assert not re.search(rb'PHP (?:Deprecated|Warning|Notice|Fatal|Parse)|Stack trace:|ERROR:|WARNING:',p.read_bytes()),p.name
    for line in (r/'SHA256SUMS').read_text().splitlines():
        checksum,path=line.split()
        assert sha(r/path)==checksum
    assert sha(r/'backup.sql')==sha(r/'restored.sql')
    assert len(json.loads((r/'extended.json').read_text()))==18
    for label in ('blank','trial','final','extended'):
        assert (r/(label+'.json')).read_bytes()==(w/'fresh-roles-85-quick-w12c'/(label+'.json')).read_bytes()
    log=(w/'inventory30'/(v+'-w12c.log')).read_text()
    assert f'RECOVERY PASS {v} 6306' in log
    print(v,'verified',flush=True)
    target=build/'packages'/v/'release/composr_upgrader-2026.12.1-alpha.31.cms'
    with tarfile.open(target) as archive:
        for module in ['addons2','mail','permissions','tickets','upgrade','version2']:
            path='sources/'+module+'.php'
            data=archive.extractfile(path).read()
            assert data==(build/'core'/path).read_bytes() and data!=(d/'site'/path).read_bytes(),module
        assert 'data_custom/errorlog.php' not in archive.getnames()
    print(v,sha(target),flush=True)
