"""Disposable #233 CMS worker test. Requires dedicated closed fixture and CLI driver."""
import os
import subprocess
import sys
import selectors
from pathlib import Path

root = Path.cwd()
if (os.geteuid() == 0 or not root.name.startswith('inbound233.') or not (root/'worker-only.flag').is_file()
        or (root/'router.php').exists() or not (root/'db.sock').is_socket()):
    raise RuntimeError('Dedicated non-web worker fixture required')
src = (root/'core/sources_custom/inbound_members.php').read_text()
for marker, phase in [("            // On interruption", "before"), ("            self::invalidate($id);\n            $after =", "after")]:
    if src.count(marker) != 1:
        raise RuntimeError('Review code changed. Inspect test boundaries.')
    src = src.replace(marker, "            \\boundary233('"+phase+"');\n"+marker)
(root/'worker-service.php').write_text(src)
php = [sys.argv[1], '-d', f'mysqli.default_socket={root}/db.sock', '-d', 'sendmail_path=/bin/false',
       '-d', f'session.save_path={root}', '-d', 'allow_url_fopen=0', '-d',
       'disable_functions=curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client', 'driver.php']


def expect(actual, expected):
    if actual != expected:
        raise RuntimeError((actual, expected))


def run(*args):
    return subprocess.check_output(php + list(map(str,args)), text=True, timeout=15).strip()


def race(action, phase, terminate):
    with subprocess.Popen(php+[action], stdin=subprocess.PIPE, stdout=subprocess.PIPE,
                          env=dict(os.environ, STOP233=phase), text=True) as proc:
        try:
            with selectors.DefaultSelector() as sel:
                sel.register(proc.stdout, selectors.EVENT_READ)
                if not sel.select(15):
                    raise RuntimeError('No pause')
                expect(proc.stdout.readline(), 'BARRIER\n')
            expect(run(action), 'Another review is running.')
            expect(run('preview', rev+1), 'Another review is running.')
            if terminate:
                proc.kill()
                expect(proc.wait(timeout=5), -9)
            else:
                output, _ = proc.communicate('continue\n', timeout=15)
                expect(proc.returncode, 0)
                expect(output.strip(), 'applied' if action == 'apply' else 'reverted')
        finally:
            if proc.poll() is None:
                proc.kill()


rev = int(run('status').split()[-1])+10
expect(run('preview',rev), 'pending')
race('apply','before',False)
expect(run('status'), f'applied Europe/London {rev}')
race('undo','after',False)
expect(run('status'), f'reverted UTC {rev}')
print('PASS competing apply, undo, preview', flush=True)
for action in ['apply','undo']:
    for phase in ['before','after']:
        rev += 10
        expect(run('preview',rev), 'pending')
        if action == 'undo':
            expect(run('apply'), 'applied')
        race(action, phase, True)
        state = 'applying' if action == 'apply' else 'undoing'
        zone = 'Europe/London' if (phase == 'after') == (action == 'apply') else 'UTC'
        expected = f'{state} {zone} {rev}'
        expect(run('status'), expected)
        expect(run(action), 'Decision no longer available.')
        expect(run('preview',rev+1), 'held')
        expect(run('status'), expected)
        print('PASS interrupted', action, phase, expected, flush=True)
        expect(run('resolve',zone,'no'), 'Explicit review confirmation required.')
        wrong = 'UTC' if zone != 'UTC' else 'Europe/London'
        expect(run('resolve',wrong,'yes'), 'Verify the current time zone, eligibility and module upgrade before resolving.')
        expect(run('status'), expected)
        expect(run('resolve',zone,'yes'), 'resolved')
        expect(run('resolve',zone,'yes'), 'Decision no longer available.')
        expect(run('status'), f'resolved {zone} {rev}')
        expect(run('preview',rev), 'previous')
        if zone != 'UTC':
            expect(run('restore-preview',rev+2), 'pending')
            expect(run('apply'), 'applied')
            expect(run('status'), f'applied UTC {rev+2}')
        print('PASS reviewed resolution', action, phase, flush=True)
