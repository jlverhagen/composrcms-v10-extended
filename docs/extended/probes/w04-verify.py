"""Check W04 private evidence. No raw responses or session fields are printed."""
from pathlib import Path
import sys,re
w,core=map(Path,sys.argv[1:])
for case in ('current','newer','offline'):
    for v in range(82,86):
        kind='manualextraction' if case=='newer' else 'quick'
        name=f'fresh-roles-{v}-{kind}-w04fix-{case}'
        d=w/'copies'/name
        r=w/name
        assert not (d/'db.pid').exists() and not list(d.glob('*.sock'))
        assert 'Shutdown complete' in (r/'db.log').read_text().splitlines()[-1]
        assert (d/'site/data_custom/errorlog.php').read_bytes()==b'<?php return; ?>\n'
        assert not list(d.glob('php*.log'))
        assert (d/'site/sources/tickets.php').read_bytes()==(w/'dashboard30/tickets.php').read_bytes()
        assert (d/'site/sources/global3.php').read_bytes()==(core/'sources/global3.php').read_bytes()
        for path in d.glob('*.log'):
            assert not re.search(rb'PHP (?:Deprecated|Warning|Notice|Fatal|Parse)|Stack trace|ERROR:|WARNING:',path.read_bytes())
        assert len(list(r.glob('*.out'))) == 21
        assert len(list(r.glob('*.err'))) == 21 and not any(p.stat().st_size for p in r.glob('*.err'))
        trace=(w/'dashboard30'/f'{v}-{case}-fixed.log').read_text()
        assert trace.endswith(f'PASS\n{name} DONE\n')
        for page in ('dashboard','admin_actionlog','admin_addons','return'):
            assert f'{page} 200 ' in trace
        hits=(d/'observed').read_text().splitlines()
        legacy=[s for s in hits if 'compo.sr/' in s]
        assert all(s.endswith('compo.sr/site/contributions.htm') for s in legacy)
        print(case,v,sum('api.github.com/' in s for s in hits),len(legacy),sum('www.alexa.com/' in s for s in hits))
