"""Independently verify W03 private results without printing session contents."""
import pathlib, re, sys
w = pathlib.Path(sys.argv[1])
for kind in ('quick','manualextraction'):
    for v in range(82,86):
        name = f'fresh-roles-{v}-{kind}-4'
        r = w/name
        d = w/'copies'/name
        assert not (d/'db.pid').exists() and not list(d.glob('*.sock'))
        assert 'Shutdown complete' in (r/'db.log').read_text().splitlines()[-1]
        assert (d/'site/data_custom/errorlog.php').read_bytes()==b'<?php return; ?>\n'
        assert not list(d.glob('php*.log'))
        for path in d.glob('*.log'):
            assert not re.search(rb'PHP (?:Deprecated|Warning|Notice|Fatal|Parse)|Stack trace|ERROR:|WARNING:',path.read_bytes())
        assert len(list(r.glob('*.out'))) == 38
        assert len(list(r.glob('*.err'))) == 38 and not any(p.stat().st_size for p in r.glob('*.err'))
        trace = (w/'roles30'/f'{v}-{kind}.log').read_text()
        assert trace.endswith(f'PASS {v}\n{name} DONE\n')
        for role in ('guest','member','admin'):
            for check in ('state','end'):
                assert f'PASS {role} 8.{v%10}.' in (r/f'{role}-{check}.out').read_text()
            for page in ('bookmarks','notifications','admin_errorlog','admin_addons'):
                headers,body = (r/f'{role}-{page}.out').read_bytes().split(b'\r\n\r\n',1)
                allowed = role=='admin' or (role=='member' and not page.startswith('admin_'))
                if allowed:
                    assert b'Status: 401' not in headers and b'<title>Log in ' not in body
                else:
                    assert b'Status: 401' in headers and b'<title>Log in ' in body
        print(name,'verified')
