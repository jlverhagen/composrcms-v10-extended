"""Run with the disposable Admin Zone adapter from admin-import.md."""
from pathlib import Path


def verify(f):
    if not __debug__ or not f.is_disposable():
        raise RuntimeError('Disposable import fixture required')
    for source in ['inline.xlsx', 'shared.xlsx', 'calc.xlsx', 'back.xlsx']:
        f.reset()
        s = f.ui('preview', file=(source, Path(source).read_bytes()), confirm=False)
        assert 'Confirmed 0 of 3' in s and f.flags() == '010'
        for member, name, new in f.rows[1:]:
            assert '<td>%s</td><td>%s</td><td>%d</td><td>%s</td>' % (
                member, name, 1 - int(new), new) in s
        key = f.field(s, 'plan')
        for step, values in [(0, '110'), (2, '100'), (4, '101')]:
            # Deliberately discard the confirmation response. Recover only from history.
            f.ui('apply', key, step)
            history = f.page()
            assert key in history and f.flags() == values
            status = f.ui('status', key, confirm=False)
            assert f'Confirmed {step // 2 + 1} of 3' in status
            if step < 4:
                assert 'Import stopped' in f.ui('apply', key, step)
            else:
                assert 'Import complete' in f.ui('apply', key, step)
            assert f.flags() == values and history.count('UTC apply') == step // 2 + 1
        assert f.page().count('UTC intent') == f.page().count('UTC apply') == 3
        print(f.version, source, 'PASS preview, discard, review, replay, complete', flush=True)
    f.reset()
