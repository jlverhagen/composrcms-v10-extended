"""Check private #275 runs using the W04 layout. Do not emit response or session content."""
from pathlib import Path
from urllib.parse import urlsplit
from html.parser import HTMLParser
import sys,re
w,core,run=map(Path,sys.argv[1:])

class Resources(HTMLParser):
    def handle_starttag(self,tag,attrs):
        for key,val in attrs:
            if val and (key in ('src','action','poster') or (key=='href' and tag=='link')):
                host=urlsplit(val).hostname
                assert host in (None,'fresh.invalid'), (tag,key,host)

for case in ('current','newer','offline'):
    for v in range(82,86):
        kind='manualextraction' if case=='newer' else 'quick'
        suffix='w04-275fix' if (v,case)==(82,'current') else 'w04-275-'+case
        name=f'fresh-roles-{v}-{kind}-{suffix}'
        d=w/'copies'/name
        r=w/name
        log=run/('w04-275fix.log' if suffix=='w04-275fix' else f'{v}-{case}.log')
        assert log.exists() and ' DONE' in log.read_text(), (name,'incomplete')
        assert not (d/'db.pid').exists() and not list(d.glob('*.sock'))
        assert 'Shutdown complete' in (r/'db.log').read_text().splitlines()[-1]
        assert (d/'site/data_custom/errorlog.php').read_bytes()==b'<?php return; ?>\n'
        assert not list(d.glob('php*.log'))
        assert (d/'site/sources/global3.php').read_bytes()==(core/'sources/global3.php').read_bytes()
        for path in d.glob('*.log'):
            assert not re.search(rb'PHP (?:Deprecated|Warning|Notice|Fatal|Parse)|Stack trace|ERROR:|WARNING:',path.read_bytes())
        assert len(list(r.glob('*.err'))) == 21 and not any(p.stat().st_size for p in r.glob('*.err'))
        trace=log.read_text()
        assert trace.endswith(f'PASS\n{name} DONE\n')
        for page in ('dashboard','admin_actionlog','admin_addons','return'):
            assert f'{page} 200 ' in trace
        for page in ('dashboard','return'):
            html=(r/(page+'.out')).read_text()
            Resources().feed(html)
            assert 'https://www.php.net/docs.php' in html
        hits=(d/'observed').read_text().splitlines()
        assert all(' local:' in s or ' https://api.github.com/repos/jlverhagen/composrcms-v10-extended/releases?per_page=30' in s for s in hits)
        assert sum('api.github.com/' in s for s in hits)==(2 if case=='offline' else 1)
        print(v,case,'PASS')
