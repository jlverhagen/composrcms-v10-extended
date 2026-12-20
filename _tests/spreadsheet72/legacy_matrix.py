"""Offline #72 checks. Use a stopped-copy baseline and a private FastCGI supervisor."""
from hashlib import sha256
from pathlib import Path
import tarfile


def verify(root, sql, request, version, legacy, modes):
    """Check all protected bytes before and after each incompatible install request."""
    root = Path(root).resolve()
    if not __debug__ or not root.name.startswith('legacy.'):
        raise RuntimeError('Expected the isolated legacy fixture with assertions enabled')
    assert sql('SELECT @@datadir') == str(root / 'db') + '/'
    assert sql('SELECT @@skip_networking') == '1'
    assert sql("SELECT c_value FROM cms_config WHERE c_name='site_closed'") == '1'
    assert not sql('SELECT id FROM cms_task_queue')
    installed, absent = ('excel_support', 'sheet72_pack') if legacy else ('sheet72_pack', 'excel_support')
    assert request(version, 'status') == ('1,0' if legacy else '0,1')
    site = root / 'site'
    with tarfile.open(root / ('new2.tar' if legacy else 'old.tar')) as archive:
        incoming = [item.name for item in archive if item.isfile() and item.name != 'addon.inf']
    assert incoming

    def fingerprint():
        files = sql(f"SELECT filename FROM cms_addons_files WHERE addon_name='{installed}' ORDER BY id").splitlines()
        assert len(files) == len(set(files)) == (89 if legacy else 9)
        assert not set(incoming).intersection(files)
        assert not any((site / name).exists() for name in incoming)
        if legacy:
            files.extend(['uploads/legacy72.csv', 'imports/addons/excel_support.tar'])
        hashes = {}
        for name in files:
            path = (site / name).resolve()
            assert site in path.parents
            hashes[name] = sha256(path.read_bytes()).digest()
        for table in ('addons', 'addons_files', 'addons_dependencies'):
            assert not sql(f"SELECT addon_name FROM cms_{table} WHERE addon_name='{absent}'")
            hashes[table] = sql(f"SELECT * FROM cms_{table} WHERE addon_name='{installed}' ORDER BY 1")
        hashes['controls'] = sql('CHECKSUM TABLE cms_parked72,cms_sheet72_jobs,cms_sheet72_grants')
        if legacy:
            assert not sql("SHOW TABLES LIKE 'cms_sheet72_pack%'")
            assert not sql("SELECT module_version FROM cms_modules WHERE module_the_name='admin_sheet72_pack'")
        else:
            hashes['pilot'] = sql('CHECKSUM TABLE cms_sheet72_pack_jobs,cms_sheet72_pack_grants')
            hashes['journal'] = sql("SELECT * FROM cms_values WHERE the_name LIKE 'sheet72_pack%' ORDER BY 1")
        assert not sql("SELECT the_name FROM cms_values WHERE the_name='site_maintenance_lock' AND the_value<>''")
        return hashes

    expected = fingerprint()
    csv = request(version, 'csv')
    assert len(csv) == 64
    for mode in modes:
        assert request(version, mode, False) == 'blocked'
        assert fingerprint() == expected
        assert request(version, 'csv') == csv
