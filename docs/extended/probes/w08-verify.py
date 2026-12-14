"""Verify stopped W08 sites without printing private response bodies."""
from pathlib import Path
import re, sys
w, core = map(Path,sys.argv[1:3])
for v in ('82','83','84','85'):
    suffix=sys.argv[int(v)-79]
    name=f'fresh-roles-{v}-quick-{suffix}'
    r=w/name
    d=w/'copies'/name
    trace=(w/'tasks30'/f'{v}-{suffix}.log').read_text()
    assert not (d/'db.pid').exists() and not list(d.glob('*.sock'))
    assert 'Shutdown complete' in (r/'db.log').read_text().splitlines()[-1]
    assert (d/'site/data_custom/errorlog.php').read_bytes()==b'<?php return; ?>\n'
    assert not list(d.glob('php*.log'))
    for module in ['tickets','permissions','addons2','version2']:
        path = 'sources/'+module+'.php'
        assert (d/'site'/path).read_bytes()==(core/path).read_bytes(),module
    for source in ('sources/tasks.php','sources/hooks/systems/cron/tasks.php','sources/hooks/systems/tasks/cns_members_recache.php','sources/notifications.php'):
        assert (d/'site'/source).read_bytes()==(core/source).read_bytes(),source
    for path in list(d.glob('*.log'))+list(r.glob('run8?'))+list(r.glob('*.out')):
        assert not re.search(rb'PHP (?:Deprecated|Warning|Notice|Fatal|Parse)|Stack trace:|ERROR:|WARNING:',path.read_bytes()),path.name
    assert len(list(r.glob('*.out')))==44
    assert len(list(r.glob('*.err')))==44 and not any(p.stat().st_size for p in r.glob('*.err'))
    assert trace.endswith('W08 PASS '+v+'\n') and 'Traceback' not in trace
    for phase in ('queue','run','idle','repeat','reject','end'):
        assert f'task-{phase} 200 ' in trace
        report={'run':'TASK_COMPLETED_BODY_SIMPLE','repeat':'TASK_COMPLETED_BODY_SIMPLE','reject':'TASK_FAILED_BODY'}.get(phase,'none')
        state='jobs=1 posts=37' if phase=='queue' else 'jobs=0 posts=0'
        data=(r/f'task-{phase}.out').read_text()
        assert f'PASS {phase} 8.{v[1]}.' in data and state+' report='+report in data
    parked = re.search(r'PARKED (\d+)',(r/'task-queue.out').read_text())[1]
    assert 'RESTORED '+parked+'\n' in (r/'task-end.out').read_text()
    print('restored',parked)
    print(name,'verified',re.search(r'PASS queue (\S+)',(r/'task-queue.out').read_text())[1])
