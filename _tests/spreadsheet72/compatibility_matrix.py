"""Private #72 acceptance helpers. Caller supplies an isolated CMS fixture."""

import io
import tarfile


MODES = ('full', 'partial', 'files', 'db', 'local')
FLOOR = 'min_cms_version="2026.12.1-alpha.42"'
API = 'spreadsheet_install_api="2"'
INVALID = {
    'future': (FLOOR, FLOOR.replace('.42', '.43')),
    'lower': (FLOOR, FLOOR.replace('.42', '.9')),
    'malformed': (FLOOR, FLOOR.replace('.42', '.42-extra')),
    'nomin': (FLOOR, ''),
    'noapi': (API, ''),
    'wrongapi': (API, API.replace('2', '1')),
}


def variants(source, directory):
    """Make incompatible copies of a trusted fixture without unpacking it."""
    with tarfile.open(source) as archive:
        for name, (old, new) in INVALID.items():
            found = False
            with tarfile.open(directory / (name + '.tar'), 'x', format=tarfile.USTAR_FORMAT) as out:
                for member in archive.getmembers():
                    data = archive.extractfile(member).read()
                    if member.name == 'addon.inf':
                        if data.count(old.encode()) != 1:
                            raise ValueError(old)
                        data = data.replace(old.encode(), new.encode())
                        found = True
                    entry = tarfile.TarInfo(member.name)
                    entry.size = len(data)
                    out.addfile(entry, io.BytesIO(data))
            if not found:
                raise ValueError('Missing addon.inf')


def refuse(fixture, php, package, modes=MODES):
    """Require the version warning AND unchanged state after each request."""
    before = fixture.state()
    for mode in modes:
        result = fixture.call(php, mode, package)
        if result != 'blocked' or before != fixture.state():
            raise AssertionError((php, package, mode, result))
