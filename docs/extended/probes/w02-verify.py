"""Check private W02 evidence without displaying cookies or response content."""
import pathlib, re, sys
w = pathlib.Path(sys.argv[1])
for kind in ('quick','manualextraction'):
    for v in range(82,86):
        name = f'session-{v}-{kind}-fixed'
        r = w/name
        d = w/'copies'/name
        old = w/'copies'/f'fresh-{kind}-{v}-3'
        assert (d/'site/sources/permissions.php').read_bytes() == (w/'session30/permissions.php').read_bytes()
        assert not (d/'db.pid').exists() and not list(d.glob('*.sock'))
        assert 'Shutdown complete' in (r/'db.log').read_text().splitlines()[-1]
        assert (r/'before.db').read_bytes() == (r/'after.db').read_bytes()
        assert len((r/'before.db').read_text().splitlines()) == 6
        assert (d/'site/data_custom/errorlog.php').read_bytes()==b'<?php return; ?>\n'
        assert not list(d.glob('php*.log'))
        for path in d.glob('*.log'):
            initial = (old/path.name).read_bytes()
            actual = path.read_bytes()
            assert actual.startswith(initial)
            assert not re.search(rb'PHP (?:Deprecated|Warning|Notice|Fatal|Parse)|Stack trace|ERROR:|WARNING:',actual[len(initial):])
        assert len(list(r.glob('*.out'))) == 20
        assert len(list(r.glob('*.err'))) == 20 and not any(p.stat().st_size for p in r.glob('*.err'))
        for path in r.glob('*.out'):
            headers, body = path.read_bytes().split(b'\r\n\r\n',1)
            if path.stem in ('logout-login','expiry-login','logout'):
                assert b'Status: 302' in headers
                assert b'Location: http://fresh.invalid/index.php?page=start' in headers
            else:
                assert not re.search(rb'Status: (?!200)',headers)
            if path.stem in ('guest','logout-after','expiry-after'):
                assert b'currently closed' not in body and b'W02Member' not in body and b'login_username' in body
            if path.stem in ('expiry-home','logout-home'):
                assert b'W02Member' in body and b'logout' in body
        print(kind,v,'verified')
