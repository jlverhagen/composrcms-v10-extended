"""#233 design probe. Synthetic data only. No CMS, network, configuration or live account I/O."""
from collections import Counter
import sqlite3
import unittest


def snapshot(db):
    """Classify link integrity before considering any direction or field changes."""
    links = db.execute('SELECT source,external_id,member,joined FROM links ORDER BY source,external_id,member,joined').fetchall()
    source = {(s, key): label for s, key, label in db.execute('SELECT source,external_id,label FROM upstream')}
    local = {key: (joined, label, protected) for key, joined, label, protected in db.execute('SELECT member,joined,label,protected FROM local')}
    by_source = Counter((s, key) for s, key, _, _ in links)
    by_member = Counter(member for _, _, member, _ in links)
    counts = Counter()
    for s, key, member, joined in links:
        if not s.strip() or not key.strip() or member <= 0 or joined <= 0:
            status = 'invalid_link'
        elif by_source[s, key] != 1 or by_member[member] != 1:
            status = 'ambiguous'
        elif member not in local:
            status = 'local_absent'
        elif local[member][0] != joined:
            status = 'identity_changed'
        elif local[member][2] != 0:
            status = 'protected'
        elif (s, key) not in source:
            status = 'source_absent'
        elif source[s, key] is None or local[member][1] is None:
            status = 'incomplete'
        elif source[s, key] != local[member][1]:
            status = 'review_difference'
        else:
            status = 'unchanged'
        counts[status] += 1
    counts['unlinked_source'] = len(source.keys() - by_source.keys())
    counts['unlinked_local'] = len(local.keys() - by_member.keys())
    return {k: v for k, v in sorted(counts.items()) if v}


class Preview(unittest.TestCase):
    def preview(self, upstream, local, links):
        db = sqlite3.connect(':memory:')
        self.addCleanup(db.close)
        db.executescript("""
            CREATE TABLE upstream(source TEXT NOT NULL,external_id TEXT NOT NULL,label TEXT,PRIMARY KEY(source,external_id));
            CREATE TABLE local(member INTEGER PRIMARY KEY,joined INTEGER NOT NULL,label TEXT,protected INTEGER NOT NULL);
            CREATE TABLE links(source TEXT NOT NULL,external_id TEXT NOT NULL,member INTEGER NOT NULL,joined INTEGER NOT NULL);
        """)
        with db:
            db.executemany('INSERT INTO upstream VALUES(?,?,?)', upstream)
            db.executemany('INSERT INTO local VALUES(?,?,?,?)', local)
            db.executemany('INSERT INTO links VALUES(?,?,?,?)', links)
        db.execute('PRAGMA query_only=ON')
        before = db.total_changes
        with db:
            db.execute('BEGIN')
            result = snapshot(db)
            self.assertEqual(result, snapshot(db))
        self.assertEqual(before, db.total_changes)
        self.assertNotIn('Synthetic', str(result))
        return result

    def test_same_name_never_links(self):
        self.assertEqual(self.preview([('a','01','Synthetic')], [(5,100,'Synthetic',0)], []),
                         {'unlinked_source':1, 'unlinked_local':1})

    def test_namespace_and_leading_zero(self):
        self.assertEqual(self.preview([('a','01','Synthetic'), ('a','1','Other'), ('b','01','Other')],
                                      [(5,100,'Synthetic',0)], [('a','01',5,100)]),
                         {'unchanged':1, 'unlinked_source':2})

    def test_change_requires_review(self):
        self.assertEqual(self.preview([('a','x','Synthetic rename')], [(5,100,'Previous',0)], [('a','x',5,100)]),
                         {'review_difference':1})

    def test_missing_accounts_are_never_deletes(self):
        self.assertEqual(self.preview([('a','x','Synthetic')], [(5,100,'Old',0)], [('a','x',6,80),('a','y',5,100)]),
                         {'local_absent':1, 'source_absent':1})

    def test_protected_reused_incomplete(self):
        self.assertEqual(self.preview([('a','x','Synthetic'),('a','y','Synthetic'),('a','z',None)],
                                     [(2,80,'Admin',1),(3,100,'Replacement',0),(4,10,'Synthetic',0)],
                                     [('a','x',2,80),('a','y',3,50),('a','z',4,10)]),
                         {'protected':1, 'identity_changed':1, 'incomplete':1})

    def test_conflicts_hold_entire_set(self):
        rows = [('a','x',2,10), ('a','x',3,10), ('b','y',3,10)]
        for order in [rows, rows[::-1]]:
            self.assertEqual(self.preview([], [], order), {'ambiguous':3})

    def test_invalid_keys(self):
        self.assertEqual(self.preview([], [], [('a',' ',2,10),('','x',3,10),('b','x',4,0)]), {'invalid_link':3})

    def test_duplicate_input_aborts(self):
        with self.assertRaises(sqlite3.IntegrityError):
            self.preview([('a','x','Synthetic'),('a','x','Other')], [], [])


if __name__ == '__main__':
    unittest.main()
