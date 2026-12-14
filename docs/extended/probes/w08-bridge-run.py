"""W08 private W03 installation and controlled fixture runner."""
import runpy, os, sys
from pathlib import Path
d, v, probes, core, work = Path(sys.argv[1]), sys.argv[2], Path(sys.argv[3]), Path(sys.argv[4]), Path(sys.argv[5])
root=d/'site'
assert d.name.startswith('fresh-roles-'+v+'-') and (d/'db.sock').is_socket()
sys.argv=[str(probes/'w03-roles.py'),str(d),v,str(probes/'w01-install.py'),str(core/'sources/permissions.php'),str(probes/'w03-fixture.php')]
env=runpy.run_path(sys.argv[0])
for name in ['sources/tickets.php','sources/addons2.php']:
    (root/name).write_bytes((core/name).read_bytes())
script=root/'check.php'
assert script.read_bytes()==(probes/'w03-fixture.php').read_bytes()
script.rename(root/'completed-w03.php')
assert not script.exists()
script.write_bytes((work/'fixture.php').read_bytes())
os.chown(script,root.stat().st_uid,root.stat().st_gid)
for key,value in [('throw','w08_calls'),('other','w08_other_runs')]:
    hook=root/f'sources/hooks/systems/cron/w08_{key}.php'
    assert not hook.exists()
    hook.write_text("""<?php
if (PHP_SAPI!=='fpm-fcgi' || !isset($_SERVER['W03_PHASE'])) exit;
class Hook_cron_w08_%s {
    public function run() {
        set_value('%s',strval(intval(get_value('%s',null,true))+1),true);
        %s
    }
}
""" % (key,value,value,"throw new RuntimeException('W08 expected exception');" if key=='throw' else ''))
    os.chown(hook,root.stat().st_uid,root.stat().st_gid)
for phase in ('throw','retry','other'):
    key='other' if phase=='other' else 'throw'
    data=env['request']('bridge-'+phase,'page=start&limit_hook=w08_'+key,phase=phase)
    print(next(line for line in data.splitlines() if line.startswith('PASS ')),flush=True)
log=(root/'data_custom/cron_log.txt').read_text()
assert log.count('STARTING w08_throw')==1 and 'FINISHED w08_throw' not in log
assert log.count('WAS LOCKED w08_throw')==1 and log.count('FINISHED w08_other')==1
assert log.count('  STARTING ')==2
print('BRIDGE PASS',v)
