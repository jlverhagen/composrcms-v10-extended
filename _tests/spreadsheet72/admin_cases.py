"""Offline Admin Zone tests. The adapter must check its disposable socket and data directory."""
import hashlib
import json
import os
import time
from pathlib import Path


def verify_admin(f):
    if not __debug__ or not f.is_disposable():
        raise RuntimeError('Requires disposable offline import fixture and assertions')
    sql, ui, flags = f.sql, f.ui, f.flags
    folder = Path(f.root) / 'uploads72'
    assert folder.resolve() == folder and folder.stat().st_mode & 0o777 == 0o700
    book = ('preferences.xlsx', f.write(f.rows))

    def preview():
        s = ui('preview', file=book, confirm=False)
        assert 'Confirmed 0 of 3' in s and flags() == '010'
        for row in f.rows[1:]:
            assert '<td>%s</td><td>%s</td><td>%d</td><td>%s</td>' % (
                row[0], row[1], 1 - int(row[2]), row[2]) in s
        return f.field(s, 'plan')

    def count():
        return int(sql('select count(*) from cms_sheet72_import'))

    def staged():
        return list(folder.glob('2-*.xlsx'))

    def interrupted(step, new=False, expired=False):
        # Model durable journal states, without a worker kill or a real-time expiry wait.
        f.reset()
        key = preview()
        body = sql('select body from cms_sheet72_import')
        if expired:
            plan = json.loads(body)
            plan['expires'] = int(time.time()) - 90000
            body = json.dumps(plan, separators=(',', ':'))
            key = hashlib.sha256(body.encode()).hexdigest()
            os.utime(staged()[0], (plan['expires'], plan['expires']))
        stamp = hashlib.sha256(f'{key}:{step}'.encode()).hexdigest()
        sql(f"update cms_sheet72_import set body=unhex('{body.encode().hex()}'),plan_id='{key}',"
            f"step_no={step},stamp='{stamp}',history=concat(history,char(10),'1 intent')")
        if new:
            sql('update cms_f_members set m_auto_mark_read=1 where id=7201')
        return key

    f.reset()
    assert 'Preview changes' in f.page() and 'Preview changes' not in f.page(c='')
    for bad in [('wrong.csv', book[1]), ('empty.xlsx', b''), ('large.xlsx', b'x' * 1048577),
                ('invalid.xlsx', f.write(f.rows[:-1] + [['7203', 'Import72C', '7']]))]:
        assert 'Import stopped' in ui('preview', file=bad)
        assert not staged() and not count() and flags() == '010'
    key = preview()
    source, = staged()
    assert source.stat().st_mode & 0o777 == 0o400 and source.read_bytes() == book[1]
    assert 'Check the confirmation' in ui('apply', key, 0, confirm=False)
    other = f.req('session.php', actor=3)
    assert key not in f.page(c=other)
    foreign = f.req(cookie=other)['token']
    response = ui('status', key, c=other, token=foreign)
    assert 'Confirmed 0 of 3' not in response and 'Import72A' not in response
    assert 'Import stopped' in ui('apply', key, 0, token=foreign)
    proof = f.field(f.page(), 'csrf_token')
    sql('update cms_sheet72_import_grants set enabled=0 where actor=2')
    assert 'Import stopped' in ui('apply', key, 0, token=proof)
    sql('update cms_sheet72_import_grants set enabled=1 where actor=2')
    assert flags() == '010'
    for step, expected in [(0, '110'), (2, '100'), (4, '101')]:
        result = ui('apply', key, step)
        assert f'Confirmed {step // 2 + 1} of 3' in result and flags() == expected
        if step == 0:
            assert 'Import stopped' in ui('apply', key, 0) and flags() == expected
    assert 'Import complete' in result and 'Import complete' in ui('apply', key, 0)
    history = f.page()
    assert key in history and history.count('UTC intent') == history.count('UTC apply') == 3
    assert 'Cleanup complete' in ui('cleanup') and count() == 1
    print(f.version, 'PASS upload, preview, confirmation, owner, grant, progress, history, replay', flush=True)

    for new, resolution in [(False, 'retry'), (True, 'accept')]:
        key = interrupted(1, new)
        assert f'value="{resolution}"' in ui('status', key)
        assert 'Import stopped' in ui('preview', file=book)
        assert 'Import stopped' in ui('apply', key, 1)
        assert 'Confirmed 1 of 3' in ui(resolution, key, 1) and flags() == '110'
        assert 'UTC ' + resolution in f.page()
    for step, new, action in [(0, False, 'close'), (1, False, 'close_old'),
                              (1, True, 'close_new'), (2, True, 'close')]:
        key = interrupted(step, new, True)
        before = flags()
        assert 'Import stopped' in ui('apply', key, step)
        assert f'value="{action}"' in ui('status', key)
        if step:
            assert 'Cleanup complete' in ui('cleanup') and count() == len(staged()) == 1
        assert 'Import stopped' in ui(action, key, step, confirm=False)
        assert 'Expired plan closed' in ui(action, key, step)
        assert 'Expired plan closed' in ui('apply', key, step) and flags() == before
        assert 'UTC ' + action in f.page()
        assert 'Cleanup complete' in ui('cleanup') and count() == 1
        old = int(time.time()) - 90000
        sql(f'update cms_sheet72_import set closed_at={old}')
        assert 'Import stopped' in ui('cleanup') and count() == len(staged()) == 1
        stamp = hashlib.sha256(f'{key}:{step}:closed:{old}'.encode()).hexdigest()
        sql(f"update cms_sheet72_import set stamp='{stamp}'")
        assert 'Cleanup complete' in ui('cleanup') and not count() and not staged()
    print(f.version, 'PASS simulated interruption, expiry, closure and retention', flush=True)
    f.reset()
    orphan = folder / ('2-' + 'a' * 32 + '.xlsx')
    with orphan.open('xb') as stream:
        stream.write(b'orphan')
    assert 'Cleanup complete' in ui('cleanup') and orphan.exists()
    os.utime(orphan, (1, 1))
    assert 'Cleanup complete' in ui('cleanup') and not orphan.exists()
    keys = {preview() for _ in range(8)}
    assert len(keys) == len(staged()) == 8 and 'Storage full' in ui('preview', file=book)
    source = staged()[0]
    source.write_bytes(b'changed')
    key = sql("select plan_id from cms_sheet72_import where body like '%" + source.name + "%'")
    assert 'Import stopped' in ui('apply', key, 0) and flags() == '010'
    f.reset()
    print(f.version, 'PASS separate files, capacity and changed source', flush=True)
