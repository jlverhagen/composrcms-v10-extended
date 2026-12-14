from pathlib import Path
import json
import re
import sys

root = Path(sys.argv[1])
theme = root / 'site/themes/default'
used = set()
existing = set()
for f in (theme / 'templates').glob('*.tpl'):
    for value in re.findall(rb'class="([\w ]+)"', f.read_bytes()):
        used.update(value.decode('ascii').split(' '))
for f in (theme / 'css').glob('*.css'):
    for name in re.findall(rb'\.([a-z][a-z_\d]*)[ ,:]', f.read_bytes()):
        if name != b'txt':
            existing.add(name.decode('ascii'))

missing = {n for n in used - existing if 'box___' not in n}
unused = existing - used
for version in range(82, 86):
    rows = json.loads((root / f'css-{version}.json').read_text())
    assert len(rows) == 4
    for actual, expected in zip(rows, [used, existing, missing, unused]):
        assert actual == sorted(expected), (version, len(actual), len(expected))
    print(version, [len(row) for row in rows])
