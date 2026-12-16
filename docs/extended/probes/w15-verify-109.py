from pathlib import Path
import re,sys
w,b=map(Path,sys.argv[1:])
for group,suffix,requests,files in [('early31','cpf109',13,39),('pair31','pub109b',3,27),('social31','pub109',4,58),('render31','pub109',4,277),('bill31','pub109',7,23)]:
  for v in ('82','83','84','85'):
    n=group+'-'+v+'-'+suffix
    run=b if group=='early31' else b/'final'/group if group=='pair31' else b/group
    d=w/'copies'/n
    r=w/n
    log=(run/(n+'.log')).read_text()
    assert log.splitlines()[-1].split()[:2]==['verified',str(files)] and 'Traceback' not in log
    assert not list(d.glob('*.sock')) and not (d/'db.pid').exists()
    assert 'Shutdown complete' in (r/'db.log').read_text().splitlines()[-1]
    assert (d/'site/data_custom/errorlog.php').read_bytes()==b'<?php return; ?>\n'
    assert not list(d.glob('php*.log'))
    assert len(list(r.glob('*.out')))==len(list(r.glob('*.err')))==requests
    assert not any(f.stat().st_size for f in r.glob('*.err'))
    for f in list(r.glob('*.out'))+list(r.glob('run8?'))+list(d.glob('*.log')):
        assert not re.search(rb'PHP (?:Deprecated|Warning|Notice|Fatal|Parse)|Stack trace:|ERROR:|WARNING:',f.read_bytes()),f.name
    assert len(re.findall(r'^\w+ 200 \d+$',log,re.M))==requests
  print(group,requests*4,'clean',flush=True)
