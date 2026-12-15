from itertools import product
from pathlib import Path
import sys

base = Path(sys.argv[1])
for version in range(82, 86):
    name = f'log-{version}'
    d = base / 'copies' / name
    results = base / name
    assert (results/'before.db').read_bytes() == (results/'after.db').read_bytes()
    assert not (d/'db.pid').exists()
    assert 'Shutdown complete' in (results/'db.log').read_text().splitlines()[-1]
    assert not (d/'site/data_custom/errorlog.php').exists()
    reg = (d/'registry.php').read_bytes()
    assert reg == (base/'copies/log-82/registry.php').read_bytes()
    kept = created = absent = 0
    for package, route, owner, prior in product(('manual','quick','full','upgrade'),('local','queue','adapter'),range(2),range(2)):
        key = f'{package}-{route}-{owner}-{prior}'
        registry = d/(key+'.registry')
        assert registry.exists() == bool(owner)
        if owner:
            assert registry.read_bytes() == reg
        log = d/(key+'.log')
        header = b'<?php return; ?>\n'
        if prior:
            assert log.read_bytes() == header + f'owned-{key}\nnext\n'.encode()
            kept += 1
        elif owner and package != 'upgrade':
            assert log.read_bytes() == header
            created += 1
        else:
            assert not log.exists()
            absent += 1
    print(version, kept, created, absent)
