"""Verify the retained W13 responses and snapshots after private services stop."""
from pathlib import Path
import hashlib, json, re, sys, tarfile
w, build = map(Path,sys.argv[1:3])
for v in ('82','83','84','85'):
    n=f'fresh-roles-{v}-quick-w12c'
    d=w/'copies'/n
    r=w/'upgrade31'/('upgrade-'+v)
    pre=w/n
    log=(r.parent/(v+'.log')).read_text()
    assert not list(d.glob('*.sock')) and not (d/'db.pid').exists()
    assert 'Shutdown complete' in (r/'db.log').read_text().splitlines()[-1]
    assert not list(d.glob('php*.log'))
    assert (d/'site/data_custom/errorlog.php').read_bytes()==b'<?php return; ?>\n'
    assert len(list(r.glob('*.out')))==len(list(r.glob('*.err')))==70
    assert not any(f.stat().st_size for f in r.glob('*.err'))
    for p in list(d.glob('*.log'))+list(r.glob('run8?'))+list(r.glob('*.out')):
        assert not re.search(rb'PHP (?:Deprecated|Warning|Notice|Fatal|Parse)|Stack trace:|ERROR:|WARNING:',p.read_bytes()),p.name
    assert len(re.findall(r'^\w+ 200 \d+ 0 0$',log,re.M))==70
    assert 'EXTRACTED '+v in log and "['config']" in log
    if v=='85' and 'Traceback' in log:
        # First private run stopped on the exact config equality assertion.
        assert log.count('Traceback')==1 and 'assert current==initial' in log and log.endswith('AssertionError\n')
    else:
        assert log.endswith('W13 PASS '+v+'\n') and 'Traceback' not in log
    for label in ['before','cold','warm']:
        assert b'this site is currently closed' in (r/(label+'.out')).read_bytes().lower()
    initial=json.loads((pre/'baseline.json').read_text())
    after=json.loads((r/'after.json').read_text())
    assert after['modules']==initial['modules'] and after['addons']==initial['addons']
    added='tasks_background\t0\t0\t\t0'
    rows=after['config'].splitlines()
    assert len(rows)==79 and rows.count(added)==1
    assert [s for s in rows if s!=added]==initial['config'].splitlines()
    assert json.loads((r/'scan.json').read_text())==[json.loads((pre/'final.json').read_text())['unknown'],['sources_custom/hooks/systems/fields/float.php']]
    before=json.loads((pre/'files.json').read_text())
    current=json.loads((r/'files.json').read_text())
    expected=['data/files.bin','sources_custom/extended_version.php']+['sources/'+s+'.php' for s in ['addons2','mail','permissions','tickets','upgrade','version2']]
    diff=[p for p in sorted(before.keys()|current.keys()) if before.get(p)!=current.get(p)]
    assert [p for p in diff if not p.startswith(('caches/','themes/default/templates_cached/'))]==sorted(expected)
    with tarfile.open(build/'packages'/v/'release/composr_upgrader-2026.12.1-alpha.31.cms') as tar:
        for path in expected+json.loads((pre/'extended.json').read_text()):
            assert current[path]==hashlib.sha256(tar.extractfile(path).read()).hexdigest(),path
    assert current=={str(p.relative_to(d/'site')):hashlib.sha256(p.read_bytes()).hexdigest() for p in (d/'site').rglob('*') if p.is_file()}
    print(v,'verified',len(diff),'changed',flush=True)
