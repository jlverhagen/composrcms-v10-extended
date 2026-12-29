"""Offline CLI acceptance with synthetic inputs and an optional stock checkout."""
import json
from pathlib import Path
import subprocess
import sys
import tempfile

tool = Path(__file__).resolve().parents[1] / 'tools/transifex-preview.php'


def snapshot(root):
    return [(p.relative_to(root), p.lstat().st_mode, p.lstat().st_mtime_ns,
             p.read_bytes() if p.is_file() and not p.is_symlink() else None)
            for p in sorted(root.rglob('*'))]


def put(path, contents):
    path.parent.mkdir(parents=True, exist_ok=True)
    path.write_bytes(contents)
    path.chmod(0o600)


with tempfile.TemporaryDirectory() as temp:
    root = Path(temp).resolve()
    core = root / 'core'
    stage = root / 'stage'
    stage.mkdir(mode=0o700)
    src = core / 'lang/EN/example.ini'
    local = core / 'lang_custom/ES/example.ini'
    staged = stage / 'org/demo/messages/es_ES.ini'
    put(src, b'[descriptions]\nA=Note\n[strings]\nA=Hello {1}\\n\nB=b\nC=c\nD=d\nE=e\nF={1|x|y}\nG=g\nH=h\n')
    put(core / 'lang_custom/EN/example.ini', b'[strings]\nI=i\n')
    put(core / 'lang/ES/example.ini', b'[strings]\nB=old\nC=stock\nD=same\n')
    put(local, b'[strings]\nB=custom\nLOCAL=local\n')
    valid = '[strings]\r\n# test\r\nA=¡Hola! {1}=x\\n\r\nB=old\nC=new\nD=same\nE= \nF=x\nG=g\nI=translated\n'.encode()
    put(staged, valid)
    args = ['preview', core, stage, 'org', 'demo', 'messages', 'es_ES', 'ES', 'example']

    def run(params, ok=False):
        before = snapshot(root)
        result = subprocess.run([sys.argv[1], '-n', tool, *params], capture_output=True, timeout=10)
        if before != snapshot(root):
            raise RuntimeError('Input changed')
        if ok:
            if result.returncode or result.stderr or b'Hola' in result.stdout:
                raise RuntimeError((params[-1], result.stderr))
            return json.loads(result.stdout)
        if result.returncode != 1 or result.stdout or not result.stderr:
            raise RuntimeError('Expected clean rejection')

    report = run(args, True)
    if report != run(args, True) or report['groups'] != {
            'candidate': ['A', 'I'], 'custom_conflict': ['B'], 'stock_conflict': ['C'],
            'unchanged': ['D'], 'blank': ['E'], 'parameter_review': ['F'],
            'source_copy': ['G'], 'missing': ['H'], 'preserve': ['LOCAL']}:
        raise RuntimeError('Comparison or repeatability')
    put(local, b'[strings]\nB=edited\nLOCAL=local\n')
    if report['preview_id'] == run(args, True)['preview_id']:
        raise RuntimeError('Local change missed')
    for i, bad in [(0, 'apply'), (2, core), (3, '..'), (6, '../x'), (7, 'EN'), (8, '../example')]:
        run(args[:i] + [bad] + args[i+1:])
    for bad in [b'', b'\xff', b'\0', b'A=x\n', b'UNKNOWN=x\n', b'[runtime_processing]\nA=x\n',
                b'[strings]\nA=x\n', b'no_separator\n', b'#' * 1048576]:
        put(staged, valid + bad if bad else bad)
        run(args)
    put(staged, valid)
    put(staged, b'[strings]\n')
    run(args)
    put(staged, valid)
    put(local, b'[strings]\n')
    if run(args, True)['groups']['unchanged'] != ['B', 'D']:
        raise RuntimeError('Empty override masked stock')
    staged.chmod(0o644)
    run(args)
    staged.unlink()
    staged.symlink_to(src)
    run(args)
    staged.unlink()
    put(staged, valid)
    local.unlink()
    local.parent.rmdir()
    local.parent.symlink_to(core / 'lang/ES')
    run(args)
    if len(sys.argv) == 3:
        checkout = Path(sys.argv[2]).resolve()
        files = sorted((checkout / 'lang/EN').glob('*.ini'))
        if not files:
            raise RuntimeError('No stock files')
        for path in files:
            stem = path.stem
            lines = (checkout / 'lang/EN' / (stem + '.ini')).read_bytes().splitlines()
            key = next(row.split(b'=', 1)[0] for row in lines[lines.index(b'[strings]')+1:]
                       if b'=' in row and not row.startswith(b'#'))
            put(staged, b'[strings]\n' + key + b'=synthetic\n')
            result = run(['preview', checkout, *args[2:-1], stem], True)
            if stem == 'global' and 'locale' not in result['groups']['reserved']:
                raise RuntimeError('Locale setting missed')
    print('PASS', sys.argv[1], 'offline preview', f'{len(files)} stock files' if len(sys.argv) == 3 else 'synthetic only')
