"""Verify stopped W05/W06 sites without printing private response bodies."""
from pathlib import Path
import re, sys, hashlib
w, core = map(Path,sys.argv[1:3])
for v in ('83','84','85'):
    for kind in ('quick','manualextraction'):
        retry = kind=='manualextraction' and v!='84'
        name = f'fresh-roles-{v}-{kind}-w56'+('b' if retry else '')
        r = w/name
        d = w/'copies'/name
        trace = (w/'content30'/(v+'-'+kind+('-b' if retry else '')+'.log')).read_text()
        assert not (d/'db.pid').exists() and not list(d.glob('*.sock'))
        assert 'Shutdown complete' in (r/'db.log').read_text().splitlines()[-1]
        assert (d/'site/data_custom/errorlog.php').read_bytes()==b'<?php return; ?>\n'
        assert not list(d.glob('php*.log'))
        for module in ['tickets','permissions','addons2','version2']:
            path = 'sources/'+module+'.php'
            assert (d/'site'/path).read_bytes()==(core/path).read_bytes(),module
        for path in list(d.glob('*.log'))+list(r.glob('run8?'))+list(r.glob('*.out')):
            assert not re.search(rb'PHP (?:Deprecated|Warning|Notice|Fatal|Parse)|Stack trace:|ERROR:|WARNING:',path.read_bytes()),path.name
        assert len(list(r.glob('*.out')))==64
        assert len(list(r.glob('*.err')))==64 and not any(p.stat().st_size for p in r.glob('*.err'))
        assert f'W05 PASS {v}\nW06 downloaded {v}\n' in trace and 'Traceback' not in trace
        for phase in ['create','edit','clear']:
            assert f'PASS {phase} 8.{v[1]}.' in (r/(phase+'.out')).read_text()
        for phase in ['initial','edited','clean','warm']:
            for key in ['article','page']:
                assert f'{phase}-{key} 200 ' in trace
        for fmt in ['png','jpg','gif']:
            hashes=dict(re.findall(rb'SHA (\w+) ([0-9a-f]{64})',(r/f'upload{fmt}.out').read_bytes()))
            for mode,size in zip(['original','box','crop','small'],['160 120','80 60','80 80','40 30']):
                file = f'{fmt}-{mode}.bin'
                assert f'PASS {file} {size}\n' in trace
                assert hashlib.sha256((r/file).read_bytes()).hexdigest().encode()==hashes[mode.encode()]
        print(name,'verified',re.search(r'PASS create (\S+)',(r/'create.out').read_text())[1])
