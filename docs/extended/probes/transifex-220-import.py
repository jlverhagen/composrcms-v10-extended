"""Exercise the offline importer in a disposable directory. Pass PHP and checkout."""
import fcntl
import json
import hashlib
import tarfile
import os
from pathlib import Path
import subprocess
import sys
import tempfile

php, checkout = sys.argv[1:]
tools = Path(__file__).resolve().parents[1] / 'tools'
cli = tools / 'transifex-preview.php'
parser = Path(checkout).resolve() / 'sources/lang_compile.php'


def put(path, data):
    path.parent.mkdir(parents=True, exist_ok=True)
    path.write_bytes(data)
    path.chmod(0o600)


def run(*args, code=0, script=cli):
    result = subprocess.run([php, '-n', script, *args], capture_output=True, timeout=10)
    if result.returncode != code or (code and result.stdout) or (not code and result.stderr):
        raise RuntimeError((args[0], code, result.returncode, result.stderr, result.stdout[:120]))
    if not code:
        return json.loads(result.stdout)


def expect(value):
    if not value:
        raise RuntimeError('Unexpected import state')


with tempfile.TemporaryDirectory() as tmp:
    root = Path(tmp).resolve()
    core, stage = root / 'core', root / 'stage'
    stage.mkdir(mode=0o700)
    args = [core, stage, 'org', 'demo', 'messages', 'es_ES', 'ES', 'example']
    src = core / 'lang/EN/example.ini'
    dest = core / 'lang_custom/ES/example.ini'
    incoming = stage / 'org/demo/messages/es_ES.ini'
    original = b'# note\r\n[strings]\r\nLOCAL=kept\r\n[runtime_processing]\r\nLOCAL=entry_in_param_1'
    english = b'[strings]\nA=[b]Hello[/b] {1}=x\\n\nB=World\nLOCAL=old\nS=Stock\nX=Hello\n'
    translated = '[strings]\nA=[b]¡Hola![/b] {1}=x\\n\nB=世界\nLOCAL=overwrite\nS=overwrite\nX=[html]text[/html]\n'.encode()
    put(src, english)
    put(dest, original)
    dest.chmod(0o640)
    put(core / 'lang/ES/example.ini', b'[strings]\nS=stock\n')
    put(incoming, translated)
    report = run('preview', *args)
    expect(report['groups']['candidate'] == ['A', 'B'] and report['groups']['markup_review'] == ['X'])
    ident = report['preview_id']
    confirm = ['--confirm', ident]
    apply = ['apply', *args, *confirm]
    undo = ['rollback', core, stage, *confirm]
    journal = stage / ('.translation-' + ident + '.json')
    run('apply', *args, code=1)
    run('apply', *args, '--confirm', '0' * 64, code=1)
    for path in [src, dest, incoming]:
        old = path.read_bytes()
        path.write_bytes(old + b'\n# change\n')
        run(*apply, code=1)
        path.write_bytes(old)
    fd = os.open(core, os.O_RDONLY)
    try:
        fcntl.flock(fd, fcntl.LOCK_EX)
        run(*apply, code=1)
    finally:
        os.close(fd)
    expect(not journal.exists() and dest.read_bytes() == original)
    # Instrument a disposable copy only. Exit immediately before and after publication.
    copy = root / cli.name
    put(copy, cli.read_bytes())
    helper = tools / 'transifex-import.php'
    line = '    publish($path, $output, $mode, $report[\'sha256\'][$target]);'
    for before in (True, False):
        body = helper.read_text().replace(line, '    exit(77);' if before else line + '\n    exit(77);')
        put(root / helper.name, body.encode())
        run(*apply, script=copy, code=77)
        expect(journal.is_file() and (dest.read_bytes() == original) == before)
    expected = original.replace(b'[runtime_processing]', '[b]¡Hola![/b] {1}=x\\n\r\nB=世界\r\n[runtime_processing]'.encode())
    expected = expected.replace(b'\r\n[b]', b'\r\nA=[b]')
    expect(dest.read_bytes() == expected and dest.stat().st_mode & 0o777 == 0o640)
    reader = 'require $argv[1]; $m=[]; _get_lang_file_map($argv[2],$m,"strings",false,false); echo json_encode($m);'
    native = subprocess.check_output([php, '-n', '-r', reader, parser, dest])
    expect(json.loads(native) == {'LOCAL': 'kept', 'A': '[b]¡Hola![/b] {1}=x\n', 'B': '世界'})
    expect('candidate' not in run('preview', *args)['groups'])
    run(*apply, code=1)
    incoming.unlink()
    receipt = journal.read_bytes()
    journal.write_bytes(receipt + b' ')
    run(*undo, code=1)
    journal.write_bytes(receipt)
    dest.write_bytes(expected + b'\n# edited')
    run(*undo, code=1)
    expect(dest.read_bytes().endswith(b'# edited'))
    dest.write_bytes(expected)
    expect(run(*undo)['status'] == 'restored' and dest.read_bytes() == original)
    expect(run(*undo)['status'] == 'already_restored')
    put(incoming, translated)
    run(*apply, code=1)
    # New overrides and root Comcode pages have independent approvals.
    dest.unlink()
    fresh = run('preview', *args)['preview_id']
    run('apply', *args, '--confirm', fresh)
    expect(dest.read_bytes().startswith(b'[strings]\nA='))
    package = ['package-plan', core, stage, fresh]
    plan = run(*package)
    artifact = stage / plan['filename']
    expect(not artifact.exists())
    def build(*tokens):
        return ['package', core, stage, *tokens, '--confirm', plan['sha256']]
    run(*build(fresh, fresh), code=1)
    run(*build(ident), code=1)
    run('package', core, stage, fresh, '--confirm', '0' * 64, code=1)
    expect(not artifact.exists())
    data = dest.read_bytes()
    dest.write_bytes(data + b'# changed')
    run(*build(fresh), code=1)
    dest.write_bytes(data)
    put(artifact, b'preserve')
    run(*build(fresh), code=1)
    expect(artifact.read_bytes() == b'preserve')
    artifact.unlink()
    run(*build(fresh))
    expect(hashlib.sha256(artifact.read_bytes()).hexdigest() == plan['sha256'])
    with tarfile.open(artifact, 'r:') as archive:
        expect(archive.getnames() == list(plan['members']))
        for member in archive:
            expect(member.isreg() and member.mtime == 0 and member.mode == 0o644)
            body = archive.extractfile(member).read()
            expect(hashlib.sha256(body).hexdigest() == plan['members'][member.name])
            if member.name.endswith('.php'):
                subprocess.run([php, '-n', '-l'], input=body, check=True, capture_output=True)
    run(*build(fresh))
    put(core / 'sources_custom/hooks/systems/addon_registry/language_ES.php', b'existing')
    run(*package, code=1)
    run('rollback', core, stage, '--confirm', fresh)
    run(*package, code=1)
    expect(not dest.exists())
    page = core / 'pages/comcode_custom/ES/example.txt'
    page.parent.mkdir(parents=True)
    text = incoming.with_suffix('.txt')
    put(core / 'pages/comcode/EN/example.txt', b'[title]Hello[/title]\n[b][i]World[/i][/b]\n')
    good = '[title]¡Hola![/title]\r\n[b][i]世界[/i][/b]\r\n'.encode()
    for bad in [b'[/b]', b'[i]x', b'[block]x[/block]', b'[url=x]x[/url]', b'{!KEY}',
                b'<b>x</b>', b'&#91;', b'[b]x[/b]', b'[i]x[/b][/i]', b'\\[i]', b'']:
        put(text, good.replace('世界'.encode(), bad))
        plan = run('preview-page', *args)
        expect('markup_review' in plan['groups'])
        run('apply-page', *args, '--confirm', plan['preview_id'], code=1)
    put(text, good)
    page_id = run('preview-page', *args)['preview_id']
    write_page = ['apply-page', *args, '--confirm', page_id]
    page.parent.chmod(0o777)
    run(*write_page, code=1)
    page.parent.chmod(0o700)
    page.symlink_to(src)
    run(*write_page, code=1)
    page.unlink()
    expect(run(*write_page)['status'] == 'applied' and page.read_bytes() == good)
    expect('unchanged' in run('preview-page', *args)['groups'])
    page.write_bytes(b'edited')
    expect('custom_conflict' in run('preview-page', *args)['groups'])
    run('rollback', core, stage, '--confirm', page_id, code=1)
    page.write_bytes(good)
    run('rollback', core, stage, '--confirm', page_id)
    expect(not page.exists())
    stock = (Path(checkout) / 'pages/comcode/EN/404.txt').read_bytes()
    put(core / 'pages/comcode/EN/404.txt', stock)
    translated404 = stock.replace(b'404 Not Found', b'404 No encontrado').replace(b']Search[', b']Buscar[')
    args[-1] = '404'
    for bad in [translated404.replace(b'main_search', b'menu'),
                translated404.replace(b'quick_cache="1"', b'quick_cache="0"'),
                translated404.replace(b'[title="2"]', b'[title]')]:
        put(text, bad)
        expect('markup_review' in run('preview-page', *args)['groups'])
    put(text, translated404)
    token = run('preview-page', *args)['preview_id']
    run('apply-page', *args, '--confirm', token)
    expect(page.with_name('404.txt').read_bytes() == translated404)
    run('rollback', core, stage, '--confirm', token)
    expect(not page.with_name('404.txt').exists())
    print('PASS', php, 'native INI, Comcode and stock 404, confirmations, interruption, rollback')
