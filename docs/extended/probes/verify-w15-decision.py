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
assert [r[1] for r in rows if not r[5].startswith('[alpha.109]')] == []
batches = [line.split('|') for line in index.split('**Total**')[0].splitlines() if line.startswith('| [')]
assert sum(int(r[2]) for r in batches) == 101
assert sum(int(r[3].replace(',', '')) for r in batches) == 2272
assert '| **Total** | **101** | **2,272** |' in index
for path in re.findall(r'\]\(([^)#]+)', index):
    if not path.startswith('https://'):
        assert (docs / path).is_file(), path
ledger = json.loads((docs / 'php-workflow-acceptance.json').read_text())
assert len(ledger['cases']) == 16
w15, = [case for case in ledger['cases'] if case['id'] == 'W15']
assert w15['acceptance_gaps'] == {} and w15['deferred_integration'] is None
generator = w15['additional_reviewed_addons']['installprofile_generator']
assert generator['issue'] == 166 and generator['status'] == 'bounded_php_and_browser_delivery_pass'
assert (docs / generator['browser_evidence']).is_file()
assert {'external_db_login','installprofile_generator'} <= ids
related, = [r for r in batches if 'php-w15-related-109.md' in r[1]]
assert int(related[2]) == 0 and int(related[3]) == 52 * len(w15['results'])
profile, = [r for r in batches if 'php-w15-profile-safe-109.md' in r[1]]
assert int(profile[2]) == 0 and int(profile[3]) == 13 * len(w15['results'])
wizard, = [r for r in batches if 'php-w15-profile-wizard-109.md' in r[1]]
assert int(wizard[2]) == 0 and int(wizard[3]) == 13 * len(w15['results'])
external = w15['additional_reviewed_addons']['external_db_login']
assert external['status'] == 'configured_direct_login_pass_chrome_82_pass'
assert external['issue'] == 152 and not external['issue_remains_open']
assert 'Closed-site Chrome acceptance' in (docs / external['configured_evidence']).read_text()
assert hashlib.sha256((docs.parents[1] / 'sources/hooks/systems/sitemap/zone.php').read_bytes()).hexdigest() == '15d30bdc71e84c0b5b4503d1d2e6a0dc81a57d5df7c028e9f44f77d8810d448b'
login, = [r for r in batches if external['configured_evidence'] in r[1]]
assert int(login[2]) == 0 and int(login[3]) == 8 * len(w15['results'])
nu = w15['additional_reviewed_addons']['nusearch']
assert nu['issue'] == 185 and nu['functional_followup'] == 184
replay = nu['installed_replay']
assert replay['status'] == 'bounded_php_complete' and replay['shared_indexer'] == 'held'
assert (docs / replay['evidence']).is_file()
runs = {'nuvtwo':4, 'nuhook7':5, 'nuview4':8, 'nupublic4':7, 'nuregress4':8, 'numove3':11, 'numoveviewer':8, 'numovepublic':7}
nu_batch, = [r for r in batches if replay['evidence'] in r[1]]
assert len(w15['results']) * sum(runs.values()) == replay['requests_including_baselines'] == int(nu_batch[3])
for version, result in w15['results'].items():
    prefix = 'points31-' + version.replace('.', '') + '-'
    assert prefix + 'extdb5' in result['fixture_ids']
    assert prefix + 'wiz2' in result['fixture_ids']
    assert prefix + 'safeprof4' in result['fixture_ids']
    assert prefix + 'rel5' in result['fixture_ids']
    assert all(prefix + suffix in result['fixture_ids'] for suffix in runs)
for case in ledger['cases']:
    assert set(case['results']) == {'8.2','8.3','8.4','8.5'}
    for result in case['results'].values():
        if case['id'] == 'W15':
            assert result['status'] == 'pass' and (docs / result['evidence']).is_file()
        else:
            assert result['status'] == 'pass'
print('118 hooks, 101 selected, 101 direct replays, 2272 requests, 64 passes and 0 blocked')
