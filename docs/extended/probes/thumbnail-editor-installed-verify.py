from pathlib import Path
import json

errors = dict(zero='Invalid thumbnail dimensions', empty='Invalid crop dimensions',
              broken='Invalid source image', missing='Invalid source image')
for v in (82, 83, 84, 85):
    for case in ['template', 'guest', 'png', 'jpg', 'preview', 'large', *errors]:
        out = Path(f'{v}-{case}.out').read_text(errors='replace')
        assert 'W15 8.' + str(v % 10) + '.' in out
        if case in errors:
            assert errors[case] in out, (v, case)
        else:
            assert 'Status: 500' not in out and 'PASS ' + case in out, (v, case)
        if case not in ('template', 'guest'):
            changed = 'same' if case in ('zero', 'broken', 'missing') else 'changed'
            thumb = 'written' if case in ('png', 'jpg') else 'absent'
            assert f'FILES {case} {changed} {thumb}' in out, (v, case)
    rows = [json.loads(f.read_text()) for f in Path('.').glob(f'cli{v}-*.json')]
    assert len(rows) == 9 and all(not r['failures'] for r in rows)
    print(v, 'FPM 10, CLI cases, assertions', sum(r['cases'] for r in rows), sum(r['assertions'] for r in rows))
