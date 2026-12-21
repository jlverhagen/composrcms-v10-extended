"""Check Core installer ownership, integrity and spreadsheet exclusions in private builds."""
import hashlib
import io
import json
import os
from pathlib import Path
import re
import subprocess
import sys
import tarfile
import zipfile
import zlib

ROOT = Path(__file__).resolve().parents[2]
GUARDS = ('sources/addon_install_policy.php', 'sources/addon_extraction.php')
OWNER = 'sources/hooks/systems/addon_registry/core_addon_management.php'
TASK = 'sources/hooks/systems/tasks/download_member_csv.php'


def inventory(data):
    code = """$map = unserialize(stream_get_contents(STDIN), ['allowed_classes'=>false]);
    if (!is_array($map)) exit(1);
    echo json_encode($map, JSON_THROW_ON_ERROR);"""
    return json.loads(subprocess.check_output([os.getenv('PHP', 'php'), '-r', code], input=data))


def check(label, names, read):
    if len(names) != len(set(names)):
        raise ValueError(f'{label}: duplicate paths')
    manifest = inventory(read('data/files.bin'))
    for path in set(names) | set(manifest):
        if any(word in path.lower() for word in ('member_xlsx_export', 'excel_support', 'sheet72_pack')):
            raise ValueError(f'{label}: unexpected non-bundled file {path}')
    for path in (*GUARDS, OWNER, TASK):
        data = read(path)
        checksum = str(zlib.crc32(re.sub(rb'[\r\n\t ]', b'', data)))
        if data != (ROOT / path).read_bytes() or manifest[path] != [checksum]:
            raise ValueError(f'{label}: source or integrity mismatch for {path}')
    registries = [p for p in names if p.startswith('sources/hooks/systems/addon_registry/') and p.endswith('.php')]
    for path in GUARDS:
        owners = [p for p in registries if ("'" + path + "'").encode() in read(p)]
        if owners != [OWNER]:
            raise ValueError(f'{label}: unexpected owners for {path}: {owners}')
    print(label, 'OK', hashlib.sha256(read('data/files.bin')).hexdigest())


def verify(directory, version):
    with zipfile.ZipFile(directory / f'composr_quick_installer-{version}.zip') as quick:
        with tarfile.open(fileobj=io.BytesIO(quick.read('data.cms'))) as data:
            check('quick', data.getnames(), lambda name: data.extractfile(name).read())
    with zipfile.ZipFile(directory / f'composr_manualextraction_installer-{version}.zip') as manual:
        check('manual', manual.namelist(), manual.read)
    for filename in (f'composr-{version}.tar.gz', f'composr_upgrader-{version}.cms'):
        with tarfile.open(directory / filename) as archive:
            check(filename, archive.getnames(), lambda name: archive.extractfile(name).read())


if __name__ == '__main__':
    verify(Path(sys.argv[1]), sys.argv[2])
