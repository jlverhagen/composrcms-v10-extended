"""Offline process interruption and capacity checks. Use a fresh private directory per case."""
import argparse
import json
import os
from pathlib import Path
import select
import signal
import subprocess
import tempfile
import time
import zipfile

parser = argparse.ArgumentParser()
parser.add_argument('php', type=Path)
parser.add_argument('scratch', type=Path)
parser.add_argument('--clean-orphans', action='store_true')
args = parser.parse_args()
script = Path(__file__).resolve().with_suffix('.php')


def run(n, stop=False):
    work = Path(tempfile.mkdtemp(dir=args.scratch)).resolve()
    cmd = [args.php.resolve(), '-d', 'sys_temp_dir=' + str(work), script, str(n), 'stop' if stop else 'retry']
    peak = 0
    with subprocess.Popen(cmd, cwd=work, stdout=subprocess.PIPE) as child:
        if stop:
            if not select.select([child.stdout], [], [], 20)[0] or child.stdout.readline() != b'writing\n':
                raise RuntimeError('Missing writer checkpoint')
            child.kill()
            if child.wait(timeout=10) != -signal.SIGKILL:
                raise RuntimeError('Writer did not stop at checkpoint')
            files = list(work.iterdir())
            if (work / 'pending').stat().st_size != 0 or (work / 'complete').exists():
                raise RuntimeError('Partial bytes published')
            total = 0
            for file in files:
                info = file.lstat()
                if (file.is_symlink() or not file.is_file() or info.st_nlink != 1 or info.st_uid != os.getuid()
                        or not (file.name.startswith('php') or file.name == 'pending')):
                    raise RuntimeError('Unexpected scratch entry')
                total += info.st_size
            if args.clean_orphans:
                for file in files:
                    file.unlink()
            print('killed', len(files), total, 'remaining', len(list(work.iterdir())), flush=True)
            return
        while child.poll() is None:
            size = 0
            for file in work.iterdir():
                try:
                    size += file.stat().st_size
                except FileNotFoundError:
                    pass  # libzip replaces the destination
            peak = max(peak, size)
            time.sleep(0.005)
        if child.returncode:
            raise RuntimeError('Failed retry or benchmark')
        metrics = json.loads(child.stdout.read())
    with zipfile.ZipFile(work / 'complete') as archive:
        if archive.testzip() is not None or metrics[0] != n:
            raise RuntimeError('Bad result')
    print('ok', *metrics, peak, flush=True)


run(25000, True)
for rows in (25000, 1000, 10000, 50000, 100000):
    run(rows)
