"""Verify stopped W09 sites without printing private response bodies."""
from pathlib import Path
import re, sys, hashlib
w, core = map(Path,sys.argv[1:3])
for v in ('82','83','84','85'):
    suffix=sys.argv[int(v)-79]
    name=f'fresh-roles-{v}-quick-{suffix}'
    r=w/name
    d=w/'copies'/name
    trace=(w/'mail30'/f'{v}-{suffix}.log').read_text()
    assert not (d/'db.pid').exists() and not list(d.glob('*.sock'))
    assert 'Shutdown complete' in (r/'db.log').read_text().splitlines()[-1]
    assert (d/'site/data_custom/errorlog.php').read_bytes()==b'<?php return; ?>\n'
    allowed = [d/'php85.log'] if v=='85' else []
    assert list(d.glob('php*.log'))==allowed
    if allowed:
        lines=allowed[0].read_text().splitlines()
        assert len(lines)==1 and re.search(r'PHP Warning:\s+mail\(\)',lines[0])
        assert lines[0].endswith(f'Sendmail exited with non-zero exit code 1 in {d}/site/sources/mail.php on line 1304')
    for module in ['tickets','permissions','addons2','version2']:
        path = 'sources/'+module+'.php'
        assert (d/'site'/path).read_bytes()==(core/path).read_bytes(),module
    for source in ('sources/hooks/systems/cron/mail_queue.php','sources/files2.php','sources/forum/cns.php'):
        assert (d/'site'/source).read_bytes()==(core/source).read_bytes(),source
    for path in list(d.glob('*.log'))+list(r.glob('run8?'))+list(r.glob('*.out')):
        if path in allowed: continue
        assert not re.search(rb'PHP (?:Deprecated|Warning|Notice|Fatal|Parse)|Stack trace:|ERROR:|WARNING:',path.read_bytes()),path.name
    assert len(list(r.glob('*.out')))==45
    assert len(list(r.glob('*.err')))==45 and not any(p.stat().st_size for p in r.glob('*.err'))
    assert trace.endswith('W09 PASS '+v+'\n') and 'Traceback' not in trace
    assert hashlib.sha256((d/'site/sources/mail.php').read_bytes()).hexdigest()=='89fd59b6dcd718a81e744f359249f9b2e154352ff25caeeeaf97d87335f726c1'
    for phase in ('compose','banned','queue','fail','retry','idle','disabled'):
        assert f'mail-{phase} 200 ' in trace
        pending=int(phase in ('queue','fail'))
        warning=int(phase=='fail' and v=='85')
        data=(r/f'mail-{phase}.out').read_text()
        assert f'PASS {phase} 8.{v[1]}.' in data and f'pending={pending} transport_warning={warning}' in data
    local=w/'mail30'/(v+'-local')
    assert (d/'attempts').read_text().splitlines()==['compose','fail','retry']
    captured={(d/(p+'.eml')).read_bytes().replace(b'\r\n',b'\n') for p in ('compose','retry')}
    assert len(captured)==2 and captured=={p.read_bytes() for p in local.glob('*.message')}
    assert len(list((local/'spool/maildrop').iterdir()))==2
    assert len(list(local.glob('*.envelope')))==2
    for p in local.glob('*.envelope'):
        lines=p.read_text().splitlines()
        assert [x for x in lines if x.startswith(('sender:', 'recipient:'))]==['sender: sender@fresh.invalid','recipient: recipient@fresh.invalid']
    log=(local/'handoff.log').read_text().splitlines()
    assert log==['postdrop: warning: unable to look up public/pickup: No such file or directory']*2+['Postfix accepted two isolated maildrop files']
    print(name,'verified',re.search(r'PASS compose (\S+)',(r/'mail-compose.out').read_text())[1])
