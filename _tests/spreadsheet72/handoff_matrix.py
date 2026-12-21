"""Offline #72 tests. The private supervisor owns restore and worker control."""


def verify_handoff(fixture, version, start, point):
    """Require a full same-package retry to finish exactly once."""
    if not __debug__ or version not in (82, 83, 84, 85):
        raise ValueError('Use an isolated PHP 8.2 through 8.5 supervisor with assertions')
    if start not in ('one', 'two', 'upgrade') or point not in (
            'extracted', 'modules', 'blocks', 'registration', 'finish'):
        raise ValueError('Unexpected package or interruption')
    fixture.reset()
    if start == 'upgrade':
        assert fixture.call(version, 'one') == 'ok'
        fixture.verify(fixture.one)
        fixture.seed_grant()
    before = fixture.db()
    mode = 'one' if start == 'one' else 'two'
    files = fixture.one if mode == 'one' else fixture.two
    fixture.instrument()
    fixture.run(version, mode, point + '1')
    fixture.unchanged()
    assert not list(fixture.p.glob('extract-*'))
    assert all((fixture.s / name).read_bytes() == data for name, data in files.items())
    if point in ('extracted', 'modules'):
        assert fixture.db() == before
    assert fixture.call(version, 'old') == 'blocked'
    fixture.restore_installer()
    assert fixture.call(version, mode) == 'ok'
    fixture.verify(files)
    assert fixture.state() == ['1', str(len(files)), '1' if mode == 'one' else '2', '-']
    if start == 'upgrade':
        fixture.check_grant()
