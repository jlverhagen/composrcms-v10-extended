"""Check the December 15 W15 decision against the pinned alpha.109 manifest."""
import hashlib
import json
import re
import sys
from collections import Counter
from pathlib import Path

if not __debug__:
    raise SystemExit('Use Python with assertions enabled')
docs = Path(__file__).resolve().parents[1]
raw = Path(sys.argv[1]).read_bytes()
assert hashlib.sha256(raw).hexdigest() == '3324479ba4aec40f133d4e8b0f4689674f9584d8a8229b778b116c8324280e4f'
manifest = json.loads(raw)['addons']
index = (docs / 'php-w15-coverage-109.md').read_text()
rows = [[x.strip() for x in line.split('|')] for line in index.splitlines() if line.startswith('| `')]
ids = {row[1].strip('`') for row in rows}
assert len(ids) == len(rows) == len(manifest) == 101
assert ids == {entry['id'] for entry in manifest}
registry = docs.parents[1] / 'sources_custom/hooks/systems/addon_registry'
excluded = set('addon_publish cloudinary composr_homesite composr_homesite_support_credits composr_release_build excel_support git_status nested_cpf_csv_lists performance_compile stress_test transcoder transifex twitter_feed_integration_block user_sync weather workflows'.split())
assert not ids.intersection(excluded | {'composr_mobile_sdk'})
assert {f.stem for f in registry.glob('*.php')} == ids | excluded | {'composr_mobile_sdk'}
assert sum(int(row[2]) for row in rows) == 4689
assert Counter(r[4] for r in rows) == {'Exact':68, 'Local':2, 'Held':1, 'Unregistered':30}
assert [r[1] for r in rows if not r[5].startswith('[alpha.109]')] == ['`nusearch`']
batches = [line.split('|') for line in index.split('**Total**')[0].splitlines() if line.startswith('| [')]
assert sum(int(r[2]) for r in batches) == 100
assert sum(int(r[3].replace(',', '')) for r in batches) == 1696
assert '| **Total** | **100** | **1,696** |' in index
for path in re.findall(r'\]\(([^)#]+)', index):
    if not path.startswith('https://'):
        assert (docs / path).is_file(), path
ledger = json.loads((docs / 'php-workflow-acceptance.json').read_text())
assert len(ledger['cases']) == 16
for case in ledger['cases']:
    assert set(case['results']) == {'8.2','8.3','8.4','8.5'}
    for result in case['results'].values():
        if case['id'] == 'W15':
            assert result['status'] == 'blocked' and (docs / result['evidence']).is_file()
        else:
            assert result['status'] == 'pass'
print('118 hooks, 101 selected, 100 direct replays, 1696 requests, 60 passes and 4 blocked')
