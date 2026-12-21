"""Check private #72 archives without installing, extracting or publishing them."""
from hashlib import sha256
from pathlib import Path
import subprocess
import sys
import tarfile
from tempfile import TemporaryDirectory

ROOT = Path(__file__).resolve().parent
CSV = ROOT.parents[1] / 'sources/hooks/systems/tasks/download_member_csv.php'
REGISTRY = 'sources_custom/hooks/systems/addon_registry/sheet72_pack.php'
COMMON = {
    REGISTRY, 'adminzone/pages/modules_custom/admin_sheet72_pack.php',
    'sources_custom/sheet72_pack_adapter.php', 'sources_custom/sheet72_pack_recovery.php',
    'sources_custom/sheet72_pack_workbook.php',
}
EXPORT = {
    'sources_custom/sheet72_pack_csv.php', 'sources_custom/sheet72_pack_scratch.php',
    'sources_custom/hooks/systems/tasks/sheet72_pack.php',
    'sources_custom/hooks/systems/cron/sheet72_pack.php',
}


def check(condition, message):
    if not condition:
        raise RuntimeError(message)


def verify(directory, revision):
    archives = []
    for n in (1, 2):
        path = directory / f'private-{revision}-{n}.tar'
        subprocess.run([sys.executable, str(ROOT / 'package_fixture.py'), '--standalone',
                        str(revision), str(path)], check=True)
        archives.append(path)
    data = archives[0].read_bytes()
    check(data == archives[1].read_bytes(), 'Non-reproducible archive')
    expected = COMMON | (EXPORT if revision == 2 else set())
    with tarfile.open(archives[0], 'r:') as tar:
        names = tar.getnames()
        check(len(names) == len(set(names)) and set(names) == expected | {'addon.inf'},
              'Review changed payload paths or duplicate entries')
        check(all(item.isfile() for item in tar), 'Expected regular files')
        files = {name: tar.extractfile(name).read().decode('utf-8') for name in names}
    for line in ('requires_absent="excel_support"', 'spreadsheet_install_api="2"',
                 'min_cms_version="2026.12.1-alpha.42"', 'finalise_registration="1"'):
        check(line in files['addon.inf'].splitlines(), 'Missing private installer declaration ' + line)
    for name in expected:
        check(repr(name) in files[REGISTRY], 'Unregistered payload ' + name)
    for marker in ('MemberImport', 'admin_import72', 'sheet72_import'):
        check(all(marker not in body for body in files.values()), 'Unexpected import reference ' + marker)
    workbook = (ROOT / 'Workbook.php').read_text(encoding='utf-8').replace(
        'Extended\\Spreadsheet72', 'Extended\\Packaged72')
    if revision == 2:
        workbook = workbook.replace('tmpfile()', 'Scratch::stream()')
        # Track the fixture dependency until the adapter uses the Core task directly.
        csv = CSV.read_text(encoding='utf-8').replace(
            'Hook_task_download_member_csv', 'Hook_task_sheet72_pack_csv').replace(
            'cms_tempnam()', r'\Extended\Packaged72\Scratch::path()')
        check(files['sources_custom/sheet72_pack_csv.php'] == csv, 'Unexpected CSV divergence')
    check(files['sources_custom/sheet72_pack_workbook.php'] == workbook, 'Stale workbook reader')
    print(f'Revision {revision}: {len(expected)} payload files, {len(data)} bytes, SHA-256 {sha256(data).hexdigest()}')


if __name__ == '__main__':
    with TemporaryDirectory() as tmp:
        for number in (1, 2):
            verify(Path(tmp), number)
