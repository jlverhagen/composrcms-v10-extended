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
hook=root/'sources/hooks/systems/tasks/w08_reject.php'
assert not hook.exists()
hook.write_text("""<?php
if (PHP_SAPI!=='fpm-fcgi' || ($_SERVER['W03_PHASE']??'')!=='reject' || empty($GLOBALS['RUNNING_TASK'])) exit;
class Hook_task_w08_reject {
    public function run() {
        $db = $GLOBALS['SITE_DB'];
        if ($db->query_select_value('task_queue','t_locked',['t_hook'=>'w08_reject'])!==1) exit;
        return [null,'W08 controlled rejection'];
    }
}
""")
os.chown(hook,root.stat().st_uid,root.stat().st_gid)
for phase in ('queue','run','idle','repeat','reject','end'):
    data=env['request']('task-'+phase,phase=phase)
    print(next(line for line in data.splitlines() if line.startswith('PASS ')),flush=True)
print('W08 PASS',v)
