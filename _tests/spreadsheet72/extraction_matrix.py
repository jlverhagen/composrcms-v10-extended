"""Private #72 extraction checks for a disposable, network-isolated supervisor.

The supervisor owns fixture creation, cleanup, process control and timeouts.
Never use a retained installation. Run with Python assertions enabled.
"""


def verify(fixture, version):
    """Exercise both installer entry points and a second interruption on undo."""
    if not __debug__ or version not in (82, 83, 84, 85):
        raise ValueError('Expected assertions and an isolated PHP 8.2-8.5 pool')
    fixture.reset()
    before = fixture.registration()
    for point, action in [('stage1', 'removeold'), ('extract1', 'two'),
                          ('extract5', 'old'), ('extract9', 'remove')]:
        fixture.interrupt(version, 'two', point)
        assert fixture.journal().is_file()
        assert fixture.request(version, action) == 'restored'
        fixture.verify({})
        assert fixture.registration() == before

    assert fixture.request(version, 'one') == 'ok'
    fixture.verify(fixture.one)
    custom = fixture.customize_and_grant()
    before = fixture.registration()
    fixture.interrupt(version, 'two', 'extract9')
    journal = fixture.journal()
    saved = journal.read_bytes()
    journal.write_bytes(saved[:40])
    assert fixture.request(version, 'remove') == 'review'
    assert journal.read_bytes() == saved[:40]
    journal.write_bytes(saved)

    module = 'adminzone/pages/modules_custom/admin_sheet72_pack.php'
    path = fixture.site / module
    edited = fixture.two[module] + b'\n// local edit\n'
    path.write_bytes(edited)
    assert fixture.request(version, 'two') == 'review'
    assert journal.read_bytes() == saved and path.read_bytes() == edited
    for name, data in fixture.two.items():
        if name != module:
            assert (fixture.site / name).read_bytes() == data
    path.write_bytes(fixture.two[module])
    fixture.interrupt(version, 'remove', 'recover1')
    assert journal.exists()
    assert fixture.request(version, 'two') == 'restored'
    fixture.verify(custom)
    assert path.stat().st_mode & 0o777 == 0o640
    assert fixture.registration() == before
    fixture.check_grant()

    rivals = ('remove', 'removeold', 'two', 'old')
    fixture.contend(version, 'two', 'install1', rivals)
    fixture.verify(fixture.two)
    fixture.contend(version, 'remove', 'remove1', rivals)
    fixture.verify({})
    fixture.check_grant()

    fixture.reset()
    assert fixture.request(version, 'old') == 'ok'
    fixture.contend(version, 'removeold', 'remove1', rivals)
    fixture.verify({})
