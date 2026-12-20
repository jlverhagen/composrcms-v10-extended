"""Verify the private Core #63 News matrix. Pass a directory of CGI responses."""
import itertools
import json
from pathlib import Path
import re
import sys


def verify(path, driver, converted):
    raw = re.findall(r'RESULT63(.*?)END63', path.read_text(encoding='utf-8'))
    if len(raw) != 1:
        raise ValueError(path)
    guest, db, engine, minimum, rows = json.loads(raw[0])
    if [guest, db, engine, minimum] != [1, driver, str(int(converted)), 3 if converted else 4]:
        raise ValueError(f'{path}: wrong environment')
    visible = set(range(1, 86)) - {8, 9, 10}
    rare = visible & set(range(1, 13))
    short = {1, 2, 3, 4} if converted else set()
    expected = {
        'quartzmark': rare, 'evergreen': visible, 'fox': short,
        'cms': {7} if converted else set(), 'PHP': {7} if converted else set(),
        'the': set(), 'café': {1, 2, 3, 4}, 'naïve': {6, 7}, '東京': set(),
        'forbiddenmark': set(), 'draftmark': set(), 'nomatch': set(),
        '+quartzmark -nebula': rare - {1, 2, 3}, '"red fox"': short - {4},
        'fox*': short | {5}, '+fox +nebula': {1, 2, 3}, '+quartzmark +evergreen': rare,
    }
    windows = {(w, sort, 150, 0) for w in expected for sort in ('add_date', 'relevance')}
    windows.update(itertools.product(('quartzmark', 'evergreen'), ('add_date', 'relevance'), [4], [0, 4, 8]))
    results = {(w, s, size, start): ids for w, s, size, start, _, ids, _ in rows}
    if results.keys() != windows or len(rows) != len(windows):
        raise ValueError(f'{path}: unexpected matrix')
    for word, sort, size, start, total, ids, match in rows:
        full = results[word, sort, 150, 0]
        target = expected[word]
        if ((match != (word != 'the')) or total != len(target) or len(full) != total or set(full) != target
                or ids != full[:size + start] or (sort == 'add_date' and full != sorted(target, reverse=True))):
            raise ValueError((path, word, sort, size, start, total, ids, match))
    return results


def main(folder):
    reference = {}
    count = 0
    for server, schema, driver, php in itertools.product(
            ('ma', 'my'), ('fresh', 'fresh_rehearsal', 'pop63_rehearsal'),
            ('mysqli', 'mysql_pdo'), range(82, 86)):
        path = folder / f'{server}-{schema}-{driver}-{php}.res'
        key = server, schema != 'fresh'
        result = verify(path, driver, key[1])
        if reference.setdefault(key, result) != result:
            raise ValueError(f'{path}: inconsistent order')
        count += len(result)
    print(f'Passed {count} News search windows')


if __name__ == '__main__':
    main(Path(sys.argv[1]))
