"""Read retained W01 results. Arguments are the private workspace and candidate directory."""
from pathlib import Path
import hashlib, json, re, sys

w, f = map(Path, sys.argv[1:])
reference = (w/'fresh-manualextraction-82-2/tables').read_bytes()
assert len(reference.splitlines()) == 206
assert set(b'cms_config cms_modules cms_addons cms_f_members cms_f_groups cms_f_forums'.split()) <= set(reference.splitlines())
for run in [2,3]:
    for kind in ['quick','manualextraction']:
        for v in range(82,86):
            name = f'fresh-{kind}-{v}-{run}'
            d = w/'copies'/name
            r = w/name
            site = d/'site'
            assert not (d/'db.pid').exists() and not list(d.glob('*.sock'))
            assert 'Shutdown complete' in (r/'db.log').read_text().splitlines()[-1]
            assert (r/'tables').read_bytes() == reference
            assert (r/'counts').read_text().split() == ['77','1','119','119']
            assert (site/'data_custom/errorlog.php').read_bytes() == b'<?php return; ?>\n'
            assert (site/'sources/version2.php').read_bytes() == ((w/'build30-source' if run==2 else f/'candidate')/'sources/version2.php').read_bytes()
            assert len(list(r.glob('*.out'))) == 12 and not any(p.stat().st_size for p in r.glob('*.err'))
            logs = '\n'.join(p.read_text(errors='replace') for p in d.glob('*.log'))
            alerts = [line for line in logs.splitlines() if re.search(r'PHP (?:Deprecated|Warning|Notice|Fatal|Parse)|Stack trace|ERROR:|WARNING:',line)]
            assert len(alerts) == int(run==2 and kind=='manualextraction'), name
            assert all('preg_match(): Passing null' in line and 'version2.php on line 319' in line for line in alerts)
            for page in ['cold','warm']:
                body = (r/(page+'.out')).read_bytes().lower()
                assert b'this site is currently closed' in body
                assert b'<title>' in body and b'</html>' in body and b'an error has occurred</' not in body
            print(name,len(alerts))
print('schema names',hashlib.sha256(reference).hexdigest())
