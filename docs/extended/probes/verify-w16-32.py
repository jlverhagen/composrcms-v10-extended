"""Verify frozen alpha.32 and alpha.111 downloads. Use Python 3.11 with assertions enabled."""
import hashlib
import json
from pathlib import Path
import sys
import tarfile

if not __debug__:
    raise SystemExit('Enable assertions')
core, mirror, hub, selection = map(Path, sys.argv[1:])
pin = 'ac063cc667fefa046680510539c724ff6de7bb45'
tag = 'addons-2026.12.1-alpha.111'

def digest(path):
    with path.open('rb') as f:
        return hashlib.file_digest(f, 'sha256').hexdigest()

def verify(folder, expected, count):
    manifest = folder / 'SHA256SUMS'
    assert digest(manifest) == expected
    lines = manifest.read_text().splitlines()
    assert len(lines) == count
    names = set()
    for line in lines:
        sha, name = line.split()
        assert name == Path(name).name and name not in names
        names.add(name)
        assert digest(folder / name) == sha, name
    assert names | {'SHA256SUMS'} == {p.name for p in folder.iterdir()}

for source in (core, mirror):
    verify(source, 'dc9ebe9ccf737b156919926c06308ffcb88847aecf4081957a749febeda159f3', 5)
verify(hub, '50af45923b0c17bbb0e804d9f121d6a609c80eb79742f90028f0e3a4c0fa75f2', 104)
approved = json.loads(selection.read_bytes())
info = json.loads((hub/'build-info.json').read_bytes())
assert info['core_commit'] == info['reviewed_core_commit'] == approved['reviewed_core_commit'] == pin
assert info['tag'] == tag and info['catalogue_signed'] is False
ids = {item['id'] for item in approved['addons']}
assert len(ids) == len(approved['addons']) == len(info['addon_ids']) == 101
assert ids == set(info['addon_ids']) and not ids.intersection(approved['excluded'])
rows = json.loads((hub/'catalogue.json').read_bytes())['addons']
assert len(rows) == 101 and {row['id'] for row in rows} == ids
files = 0
for row in rows:
    archive = hub/(row['id']+'-10.x.tar')
    assert digest(archive) == row['sha256']
    assert row['download_url'].endswith('/'+tag+'/'+archive.name)
    with tarfile.open(archive) as tar:
        names = tar.getnames()
        assert len(names) == len(set(names)) and 'addon.inf' in names
        assert all(m.isfile() for m in tar)
        files += len(names)-1
assert files == 4689
print('Core and mirror match, Hub reviewed pin matches, 101 TARs and 4689 payload files verified')
