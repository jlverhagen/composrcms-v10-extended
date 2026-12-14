"""Verify stopped W08 sites without printing private response bodies."""
from pathlib import Path
import re, sys
w, core = map(Path,sys.argv[1:3])
for v in ('82','83','84','85'):
    suffix=sys.argv[int(v)-79]
    name=f'fresh-roles-{v}-quick-{suffix}'
    r=w/name
    d=w/'copies'/name
    trace=(w/'bridge30'/f'{v}-{suffix}.log').read_text()
    assert not (d/'db.pid').exists() and not list(d.glob('*.sock'))
    assert 'Shutdown complete' in (r/'db.log').read_text().splitlines()[-1]
    assert (d/'site/data_custom/errorlog.php').read_bytes()==b'<?php return; ?>\n'
    assert not list(d.glob('php*.log'))
    for module in ['tickets','permissions','addons2','version2']:
        path = 'sources/'+module+'.php'
        assert (d/'site'/path).read_bytes()==(core/path).read_bytes(),module
    for source in ('sources/misc_scripts.php','sources/config.php'):
        assert (d/'site'/source).read_bytes()==(core/source).read_bytes(),source
    for path in list(d.glob('*.log'))+list(r.glob('run8?'))+list(r.glob('*.out')):
        assert not re.search(rb'PHP (?:Deprecated|Warning|Notice|Fatal|Parse)|Stack trace:|ERROR:|WARNING:',path.read_bytes()),path.name
    assert len(list(r.glob('*.out')))==41
    assert len(list(r.glob('*.err')))==41 and not any(p.stat().st_size for p in r.glob('*.err'))
    assert trace.endswith('BRIDGE PASS '+v+'\n') and 'Traceback' not in trace
    for phase in ('throw','retry','other'):
        assert f'bridge-{phase} 200 ' in trace
        data=(r/f'bridge-{phase}.out').read_text()
        state=f'lock=1 calls=1 caught={int(phase=="throw")} finished={int(phase!="throw")} other={int(phase=="other")}'
        assert f'PASS {phase} 8.{v[1]}.' in data and state in data
    log=(d/'site/data_custom/cron_log.txt').read_text()
    assert [line[21:] for line in log.splitlines()]==[
        '(CRON STARTING)','STARTING w08_throw',
        '(CRON STARTING)','WAS LOCKED w08_throw','(CRON ENDING)',
        '(CRON STARTING)','STARTING w08_other','FINISHED w08_other','(CRON ENDING)']
    print(name,'verified')
