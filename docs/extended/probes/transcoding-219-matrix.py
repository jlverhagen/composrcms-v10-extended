"""Private #219 integration fixture. Run only in a dedicated disposable worker219.* batch."""
import fcntl
import hashlib
import json
import os
from pathlib import Path
import secrets
import subprocess
import sys

import av

root = Path.cwd()
home = root / 'spool'
cfg = json.loads((home / 'worker.json').read_text())
worker = root / 'core/docs/extended/tools/local-video-worker.php'
assert not sys.flags.optimize and os.geteuid() != 0
assert root.name.startswith('worker219.') and (root / 'allow-private-matrix').is_file()
assert cfg['database'] == 'private219' and cfg['prefix'] == 'cms_'
assert cfg['site'] == str(root / 'site') and cfg['socket'] == str(root / 'db.sock')
assert cfg['user'] == 'worker219' and cfg['enabled'] is True
db = ['mariadb', '--no-defaults', '-unobody', '-S', cfg['socket'], '-NBe']


def sql(statement):
    return subprocess.check_output(db + [statement], text=True).strip()


assert sql('SELECT @@datadir,@@skip_networking') == str(root / 'db') + '/\t1'
db.insert(-1, 'private219')
assert sql("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=database() AND table_name IN ('cms_videos','cms_attachments','cms_video_transcoding') AND engine='MyISAM'") == '3'
assert 'GRANT SELECT ON `private219`.*' in sql('SHOW GRANTS FOR worker219@localhost')
env = {'COMPOSR_219_HOME': str(home), 'PATH': '/usr/bin:/bin'}
php = root / ('php' + sys.argv[1])
assert sys.argv[1] in ('82', '83', '84', '85')
calls = 0


def sha(path):
    return hashlib.sha256(path.read_bytes()).hexdigest()


def execute(*args, error=None, script=worker, settings=env):
    global calls
    calls += 1
    p = subprocess.run([php, script, *map(str, args)], capture_output=True, text=True, env=settings, timeout=140)
    if error is not None:
        assert p.returncode == 1 and not p.stdout and error in p.stderr, (args, p)
        return
    assert p.returncode == 0 and not p.stderr, (args, p)
    return json.loads(p.stdout)


def seed(src, gallery=True):
    key = 'extended219_' + secrets.token_hex(16)
    folder = 'galleries' if gallery else 'attachments'
    kind = 'videos' if gallery else 'attachments'
    field = 'url' if gallery else 'a_url'
    url = 'uploads/' + folder + '/' + src.name
    target = root / 'site' / url
    if not target.exists():
        with target.open('xb') as f:
            f.write(src.read_bytes())
    assert sha(target) == sha(src)
    row = sql(f"SET sql_mode='';INSERT INTO cms_{kind} ({field}) VALUES ('{url}');SELECT LAST_INSERT_ID()")
    assert row.isdigit()
    extras = "'','video_width','video_height'" if gallery else "'a_original_filename','',''"
    sql(f"""INSERT INTO cms_video_transcoding
    (t_id,t_local_id,t_local_id_field,t_url,t_table,t_url_field,t_error,t_orig_filename_field,t_width_field,t_height_field,t_output_filename)
    VALUES ('{key}',{row},'id','{url}','{kind}','{field}','',{extras},'{key}.mp4')""")
    return key, kind, row, sha(src)


def interrupted(key, marker):
    # Stop a test-only copy at an exact boundary without production switches.
    content = worker.read_text()
    assert content.count(marker) == 1
    path = root / (key + '-stop.php')
    with path.open('x') as f:
        f.write(content.replace(marker, marker + '\n            exit(86);'))
    p = subprocess.run([php, path, 'run', key], capture_output=True, env=env, timeout=140)
    assert p.returncode == 86, p


def decode(path):
    with av.open(str(path)) as media:
        video = media.streams.video[0]
        codecs = tuple(s.codec_context.name for s in media.streams)
        size = video.width, video.height
        frames, samples = [], 0
        for frame in media.decode():
            if isinstance(frame, av.VideoFrame):
                y = frame.planes[0]
                plane = bytes(y)
                frames.append(b''.join(plane[r*y.line_size:r*y.line_size+frame.width] for r in range(frame.height)))
            else:
                samples += frame.samples
    return codecs, size, frames, samples


def acceptance(src, gallery):
    plan = seed(src, gallery)
    key, kind, row, digest = plan
    directory = home / key
    before = sql(f"SELECT * FROM cms_video_transcoding WHERE t_id='{key}'")
    execute('prepare', key, kind, int(row)+1, digest, error='job conflict')
    execute('prepare', key, kind, row, '0'*64, error='source changed')
    assert not directory.exists()
    assert execute('prepare', *plan)['phase'] == 'queued'
    with (home / 'worker.lock').open('r+') as lock:
        fcntl.flock(lock, fcntl.LOCK_EX)
        execute('run', key, error='busy')
    assert execute('prepare', *plan)['attempts'] == 0
    result = execute('run', key)
    out = directory / 'result.mp4'
    assert result['phase'] == 'ready' and sha(out) == result['output']
    assert sha(directory/'input') == digest == sha(src)
    original, converted = decode(src), decode(out)
    assert converted[0] == (('h264', 'aac') if original[3] else ('h264',))
    assert original[1] == converted[1] and len(original[2]) == len(converted[2]) == result['media']['frames']
    assert abs(original[3]-converted[3]) <= 2048
    for i in (0, -1):
        a, b = original[2][i], converted[2][i]
        assert len(a) == len(b) and sum(abs(x-y) for x,y in zip(a,b))/len(a) < 8
    assert execute('run', key) == result
    execute('ack', key, '0'*64, error='receipt mismatch')
    ack = execute('ack', key, sha(out))
    assert ack['phase'] == 'acknowledged' and ack['attempts'] == 1
    assert execute('ack', key, sha(out)) == execute('run', key) == ack
    assert before == sql(f"SELECT * FROM cms_video_transcoding WHERE t_id='{key}'")
    field = 'url' if gallery else 'a_url'
    assert sql(f'SELECT {field} FROM cms_{kind} WHERE id={row}') == 'uploads/' + ('galleries' if gallery else kind) + '/' + src.name


execute('status', 'sync_defer_17', error='invalid key')
execute('status', 'cmstrans_old', error='invalid key')
execute('status', 'x', settings={}, error='disabled')
acceptance(root/'sample.mov', True)
acceptance(root/'silent.webm', False)
acceptance(root/'sample.mp4', True)

for phase, marker in [('encoding', 'mkdir($attempt, 0700);'),
                      ('verified', "$job['phase'] = 'verified';\n        record($dir, $job);"),
                      ('verified', "link($stage, $output);")]:
    plan = seed(root/'sample.mov')
    key = plan[0]
    execute('prepare', *plan)
    interrupted(key, marker)
    assert execute('status', key)['phase'] == phase
    out = home / key / 'result.mp4'
    prior = out.stat().st_ino if out.exists() else None
    result = execute('run', key)
    assert result['phase'] == 'ready' and result['attempts'] == (2 if phase == 'encoding' else 1)
    assert prior is None or out.stat().st_ino == prior
    assert sha(out) == result['output']

plan = seed(root/'sample.mov')
key, kind, row, digest = plan
execute('prepare', *plan)
sql(f"UPDATE cms_videos SET url='uploads/galleries/new.mov' WHERE id={row}")
execute('run', key, error='media conflict')
assert execute('status', key)['attempts'] == 0
sql(f"UPDATE cms_videos SET url='uploads/galleries/sample.mov' WHERE id={row}")
sql(f"UPDATE cms_video_transcoding SET t_error='hold' WHERE t_id='{key}'")
execute('run', key, error='job conflict')
assert not (home/key/'result.mp4').exists()

plan = seed(root/'sample.mov')
execute('prepare', *plan)
foreign = home / plan[0] / 'result.mp4'
with foreign.open('xb') as f:
    f.write(b'unrelated')
execute('run', plan[0], error='review required')
assert foreign.read_bytes() == b'unrelated'

# A changed live file and a changed private snapshot must both stop the operation.
src = root / (secrets.token_hex(8)+'.mov')
with src.open('xb') as f:
    f.write((root/'sample.mov').read_bytes())
plan = seed(src)
execute('prepare', *plan)
live = root/'site/uploads/galleries'/src.name
with live.open('ab') as f:
    f.write(b'new revision')
changed = sha(live)
execute('run', plan[0], error='source changed')
assert sha(live) == changed and sha(home/plan[0]/'input') == plan[3]

plan = seed(root/'sample.mov')
execute('prepare', *plan)
with (home/plan[0]/'input').open('ab') as f:
    f.write(b'changed snapshot')
execute('run', plan[0], error='snapshot changed')
assert not (home/plan[0]/'result.mp4').exists()

plan = seed(root/'sample.mov')
execute('prepare', *plan)
ready = execute('run', plan[0])
with (home/plan[0]/'result.mp4').open('ab') as f:
    f.write(b'changed result')
execute('ack', plan[0], ready['output'], error='result changed')
execute('prepare', *plan, error='result changed')
assert execute('status', plan[0])['phase'] == 'ready'

# An inaccessible sandbox binary must not cause an unsandboxed retry.
plan = seed(root/'sample.mov')
execute('prepare', *plan)
temporary = root / ('optin-' + secrets.token_hex(12))
temporary.mkdir(mode=0o700)
cfg_file = temporary/'worker.json'
cfg_file.touch(mode=0o600)
settings = dict(env, COMPOSR_219_HOME=str(temporary))
cfg_file.write_text(json.dumps({'enabled': False}))
execute('run', plan[0], error='disabled', settings=settings)
cfg_file.write_text(json.dumps(dict(cfg, password='', encoder=str(root/'missing-encoder'))))
execute('run', plan[0], error='invalid runtime', settings=settings)
assert execute('status', plan[0])['attempts'] == 0

bad = root / (secrets.token_hex(8)+'.mp4')
with bad.open('xb') as f:
    f.write(b'not video')
plan = seed(bad)
execute('prepare', *plan)
for _ in range(3):
    execute('run', plan[0], error='sandbox or codec failure')
execute('run', plan[0], error='review required')
status = execute('status', plan[0])
assert status['phase'] == 'failed' and status['attempts'] == 3
assert sha(home/plan[0]/'input') == sha(bad) == sha(root/'site/uploads/galleries'/bad.name)
assert not (home/plan[0]/'result.mp4').exists()
print('PASS', sys.argv[1], calls, 'CLI calls, 3 media profiles, 3 interruptions, preservation and conflicts')
