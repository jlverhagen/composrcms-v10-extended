"""Synthetic only. Run under unshare -n with PHP binary and checkout arguments."""
import fcntl
import json
import os
from pathlib import Path
import subprocess
import sys
import tempfile

php, root = sys.argv[1:]
tools = Path(root).resolve() / 'docs/extended/tools'
api = 'https://rest.api.transifex.com'
project = 'o:demo:p:site'
listing = api + '/resources?filter[project]=o%3Ademo%3Ap%3Asite'
next_page = listing + '&page[cursor]=abc'
kind = 'resource_translations_async_downloads'
jobs = api + '/' + kind
media = 'application/vnd.api+json'
location = 'https://delivery.invalid/file?signature=CANARY'
ini = '[strings]\nHELLO=¡Hola {1}!\\nA=B\nCOUNT={1|uno|varios}\n'
page = '[b]Página[/b]\n'
mapping = ['demo', 'site', 'es', 'ES', [['one', 'ini', 'sample'], ['two', 'txt', 'welcome']]]

def reply(url, status, body='', mime=media, post=None, **extra):
    if not isinstance(body, str):
        body = json.dumps(body)
    return dict(request=['POST' if post else 'GET', url, url != location, post],
                response=dict(status=status, body=body, type=mime, **extra))

def resources(names, link=None, url=listing, parent=project):
    rows = [dict(type='resources', id=project + ':r:' + name, relationships=dict(
        project=dict(data=dict(type='projects', id=parent)))) for name in names]
    return reply(url, 200, dict(data=rows, links=dict(next=link)))

def submit(name):
    relations = dict(resource=dict(data=dict(type='resources', id=project + ':r:' + name)),
                     language=dict(data=dict(type='languages', id='l:es')))
    return reply(jobs, 202, dict(data=dict(type=kind, id=name)),
                 post=dict(data=dict(type=kind, relationships=relations)))

def poll(status):
    return reply(jobs+'/one', 200, dict(data=dict(type=kind, id='one', attributes=dict(status=status))))

def redirect(name='one', url=location):
    return reply(jobs+'/'+name, 303, location=url)

def deliver(value):
    return reply(location, 200, value, 'text/plain')

def interrupt(row):
    return dict(row, response='interrupt')

def write(path, data):
    path.parent.mkdir(parents=True, exist_ok=True)
    path.write_text(data if isinstance(data, str) else json.dumps(data), encoding='utf8')

def invoke(*args, result=0, tool='transifex-v3.php'):
    p = subprocess.run([php, '-n', tools/tool, *args], capture_output=True, timeout=15)
    assert b'CANARY' not in p.stdout+p.stderr
    assert p.returncode == result, (p.returncode, p.stdout[:200], p.stderr[:200])
    if result == 0:
        return json.loads(p.stdout)

def batch(config=mapping, fail=False):
    global work, digest
    work = Path(tempfile.mkdtemp(dir=base))
    write(config_file, config)
    plan = invoke('plan', core, work, config_file, result=int(fail))
    assert not list(work.iterdir())
    if not fail:
        digest = plan['selection']

def run(rows, result=0, confirm=None):
    write(script, rows)
    data = invoke('simulate', core, work, config_file, script, confirm or digest, result=result)
    if (work/'jobs.json').exists():
        assert 'CANARY' not in (work/'jobs.json').read_text()
    return data

def reject(rows):
    batch()
    run(rows, 1)
    assert not (work/'ready').exists()

os.umask(0o077)
with tempfile.TemporaryDirectory() as tmp:
    base = Path(tmp)
    core, config_file, script = base/'cms', base/'map', base/'responses'
    write(core/'lang/EN/sample.ini', '[strings]\nHELLO=Hello {1}!\\nA=B\nCOUNT={1|one|many}\n')
    write(core/'pages/comcode/EN/welcome.txt', '[b]Welcome[/b]\n')
    for files in [[], [['One','ini','x'], ['one','txt','y']], [['one','ini','x'], ['two','ini','x']],
                  [['bad/path','txt','x']], [['one','ini','../x']], [['x','ini','x']]*129]:
        batch(mapping[:4]+[files], True)
    batch(mapping[:3]+['EN', mapping[4]], True)
    batch()
    run([], 1, 'x'*64)
    fd = os.open(work, os.O_RDONLY)
    fcntl.flock(fd, fcntl.LOCK_EX)
    run([], 1)
    os.close(fd)
    assert not list(work.iterdir())
    both = resources(['one', 'two'])
    start = [both, submit('one')]
    finish = [submit('two'), redirect('two'), deliver(page)]
    for bad in [resources(['one']), resources(['one','one','two']), resources(['one','two'], parent='other'),
                resources([], listing), resources([], 'https://other.invalid/'), resources([], listing+'&filter[x]=1'),
                reply(listing, 200, '{'), reply(listing, 200, 'x'*2097153), reply(listing, 200, 'CANARY','text/html'),
                reply(listing, 401), reply(listing, 403), reply(listing, 404), reply(listing, 429, retry='301')]:
        reject([bad, both]+start[1:]+[redirect(),deliver(ini)]+finish)
    reject([reply(listing, 503)]*4 + start+[redirect(),deliver(ini)]+finish)
    for bad in [poll('failed'),poll('cancelled'),poll('unknown'),redirect(url='http://delivery.invalid/a'),
                redirect(url='https://delivery.invalid@other.invalid/a'),reply(jobs+'/one', 401)]:
        reject(start+[bad,redirect(),deliver(ini)]+finish)
    for bad in [deliver('x'*1048577), deliver('<html>CANARY'), deliver('PK\x03\x04'), deliver('[strings]\nBAD=x'),
                reply(location,200,ini,'text/plain',encoding='gzip'),reply(location,302,location=location)]:
        reject(start+[redirect(),bad]+finish)
    reject(start+[poll('pending')]*20+[redirect(),deliver(ini)]+finish)
    reject(start+[redirect(),deliver(ini)]+finish[:2]+[deliver('<html>')])
    # Exercise the actual page and batch ceilings with otherwise valid tails.
    links = [listing] + [listing+'&page[cursor]='+str(i) for i in range(20)]
    reject([resources([], links[i+1], links[i]) for i in range(20)] +
           [resources(['one','two'], None, links[-1])] + start[1:] + [redirect(), deliver(ini)] + finish)
    names = ['r'+str(i) for i in range(9)]
    rows = [resources(names)]
    large = ini+'#'+'x'*940000
    for name in names:
        write(core/('lang/EN/'+name+'.ini'), (core/'lang/EN/sample.ini').read_text())
        rows.extend([submit(name),redirect(name),deliver(large)])
    batch(mapping[:4]+[[[name,'ini',name] for name in names]])
    run(rows,1)
    assert len(json.loads((work/'jobs.json').read_text())['files']) == 8 and not (work/'ready').exists()
    batch()
    run([both, interrupt(submit('one'))], 75)
    assert json.loads((work/'jobs.json').read_text())['phase'] == 'intent'
    run(start+[redirect(),deliver(ini)]+finish, 1)
    batch()
    run([reply(listing,429,retry='2'), resources(['one'],next_page), resources(['two'],None,next_page),
         submit('one'),interrupt(poll('pending'))],75)
    run([reply(jobs+'/one',0), poll('pending'),poll('processing'),redirect(),reply(location,410),
         redirect(),interrupt(deliver(ini))],75)
    report = run([redirect(),reply(location,503),deliver(ini)]+finish)
    assert run([]) == report
    stage = work/'ready'
    assert (stage/'demo/site/one/es.ini').read_text() == ini
    assert (stage/'demo/site/two/es.txt').read_text() == page
    groups = report['review']['demo/site/one/es.ini']
    assert groups['candidate'] == ['HELLO'] and groups['markup_review'] == ['COUNT'], groups
    assert report['review']['demo/site/two/es.txt']['candidate'] == ['welcome']
    assert not (core/'lang_custom').exists() and not (core/'pages/comcode_custom').exists()
    # The adapter never supplies import approval. Obtain fresh IDs after publication.
    for name, ext, stem in mapping[4]:
        suffix = '-page' if ext == 'txt' else ''
        dest = core/('pages/comcode_custom' if suffix else 'lang_custom')/'ES'/(stem+'.'+ext)
        dest.parent.mkdir(parents=True, exist_ok=True)
        args = [core, stage, 'demo', 'site', name, 'es', 'ES', stem]
        tool = 'transifex-preview.php'
        approval = invoke('preview'+suffix, *args, tool=tool)['preview_id']
        invoke('apply'+suffix, *args, '--confirm', digest, result=1, tool=tool)
        assert not dest.exists()
        invoke('apply'+suffix, *args, '--confirm', approval, tool=tool)
        assert ('Página' if suffix else '¡Hola') in dest.read_text() and 'COUNT=' not in dest.read_text()
        invoke('rollback', core, stage, '--confirm', approval, tool=tool)
        assert not dest.exists()
    # Recreate interruption between journal sync and file publication.
    stage.rename(work/'pending')
    journal = work/'jobs.json'
    state = json.loads(journal.read_text())
    write(journal, dict(state, phase='writing'))
    (work/'pending/demo/site/two/es.txt').unlink()
    run([redirect('two'), deliver('changed')], 1)
    assert run([redirect('two'), deliver(page)]) == report
    write(journal, dict(state, jobs={}))
    run([],1)
    write(journal, state)
    write(stage/'demo/site/one/es.ini', 'user change')
    run([],1)
    assert (stage/'demo/site/one/es.ini').read_text() == 'user change'
    print('PASS synthetic v3 mapping, pagination, retries, isolation, recovery, review, repeatability')
