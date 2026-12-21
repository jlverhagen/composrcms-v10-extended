"""Build two offline Core upgrade fixtures. Never publish these synthetic versions."""

import argparse
import copy
import hashlib
import io
import json
from pathlib import Path
import subprocess
import tarfile
import zlib

STOCK = '58d3e5df51307ebf34714ba35b5e2b49aa5e69bd065b399a081f290cd33ab3ed'
HELPERS = ('sources/addon_extraction.php', 'sources/addon_install_policy.php')
VERSION = 'sources_custom/extended_version.php'
INDEX = 'data/files.bin'
OVERLAY = (
    'sources/zones.php',
    'sources/upgrade.php',
    'data/upgrader2.php',
    'sources/addons2.php',
    *HELPERS,
    'sources/hooks/systems/tasks/download_member_csv.php',
    'sources/hooks/systems/addon_registry/core_addon_management.php',
    'lang/EN/upgrade.ini',
    'lang/EN/addons.ini',
)


def inventory(original, changes):
    # Match the whitespace normalization used by the Core integrity check.
    crc = {name: str(zlib.crc32(data.translate(None, b'\r\n\t ')))
           for name, data in changes.items()}
    code = """
    $index = unserialize(stream_get_contents(STDIN), ['allowed_classes' => false]);
    if (!is_array($index)) exit(1);
    foreach (json_decode($argv[1], true, 512, JSON_THROW_ON_ERROR) as $path => $value) {
        $index[$path] = [$value];
    }
    echo serialize($index);
    """
    return subprocess.check_output(['php', '-r', code, json.dumps(crc)], input=original)


def build(source, root, output, revision):
    names = source.getnames()
    if set(HELPERS).intersection(names) or 'sources/spreadsheet_extraction.php' in names or any('excel_support' in n or 'sheet72' in n for n in names):
        raise ValueError('Unexpected spreadsheet payload in stock Core')
    changes = {name: (root / name).read_bytes() for name in OVERLAY}
    version = source.extractfile(VERSION).read()
    if version.count(b'2026.12.1-alpha.42') != 1:
        raise ValueError('Wrong baseline')
    changes[VERSION] = version.replace(b'alpha.42', f'alpha.{revision}'.encode())
    changes[INDEX] = inventory(source.extractfile(INDEX).read(), changes)
    with tarfile.open(output, 'x', format=tarfile.GNU_FORMAT) as target:
        for entry in source.getmembers() + [tarfile.TarInfo(name) for name in HELPERS]:
            member = copy.copy(entry)
            if member.name in changes:
                data = changes.pop(member.name)
                member.size = len(data)
                member.mode = 0o644
                target.addfile(member, io.BytesIO(data))
            else:
                target.addfile(member, source.extractfile(entry) if entry.isfile() else None)
    if changes:
        raise ValueError(f'Missing Core entries: {sorted(changes)}')


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('stock', type=Path)
    parser.add_argument('output', type=Path)
    args = parser.parse_args()
    with args.stock.open('rb') as stream:
        if hashlib.file_digest(stream, 'sha256').hexdigest() != STOCK:
            raise ValueError('Expected the published Extended alpha.42 upgrader')
        stream.seek(0)
        with tarfile.open(fileobj=stream) as archive:
            for number in (43, 44):
                build(archive, Path(__file__).resolve().parents[2],
                      args.output / f'private-{number}.cms', number)
