"""Verify stopped W07 sites without printing private response bodies."""
from pathlib import Path
import re, sys
w, core = map(Path,sys.argv[1:3])
for v in ('82','83','84','85'):
    suffix=sys.argv[int(v)-79]
    name=f'fresh-roles-{v}-quick-{suffix}'
    r=w/name
    d=w/'copies'/name
    trace=(w/'search30'/f'{v}-{suffix}.log').read_text()
    assert not (d/'db.pid').exists() and not list(d.glob('*.sock'))
    assert 'Shutdown complete' in (r/'db.log').read_text().splitlines()[-1]
    assert (d/'site/data_custom/errorlog.php').read_bytes()==b'<?php return; ?>\n'
    assert not list(d.glob('php*.log'))
    for module in ['tickets','permissions','addons2','version2']:
        path = 'sources/'+module+'.php'
        assert (d/'site'/path).read_bytes()==(core/path).read_bytes(),module
    for path in list(d.glob('*.log'))+list(r.glob('run8?'))+list(r.glob('*.out')):
        assert not re.search(rb'PHP (?:Deprecated|Warning|Notice|Fatal|Parse)|Stack trace:|ERROR:|WARNING:',path.read_bytes()),path.name
    assert len(list(r.glob('*.out')))==55
    assert len(list(r.glob('*.err')))==55 and not any(p.stat().st_size for p in r.glob('*.err'))
    assert trace.endswith('W07 PASS '+v+'\n') and 'Traceback' not in trace
    assert trace.count('CHECK ')==14 and trace.count('ENGINE MyISAM')==2
    assert 'render-entity 200 ' in trace
    for phase in ['create','edit']:
        assert f'PASS {phase} 8.{v[1]}.' in (r/(phase+'.out')).read_text()
        for term in ('old','new','accent','unicode','exact','entity','empty'):
            assert f'{phase}-{term} 200 ' in trace
    print(name,'verified',re.search(r'PASS create (\S+)',(r/'create.out').read_text())[1])
