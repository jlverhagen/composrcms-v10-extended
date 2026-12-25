"""Exercise recovery with temporary files and simulated ownership rows only."""
import contextlib
import io
from pathlib import Path
import tempfile
from types import SimpleNamespace
import unittest

from migrate import Migration, encode, installed, sha


class Fixture(Migration):
    def __init__(self, root):
        self.args = SimpleNamespace(offline_backup_verified=True)
        self.site, self.vault = root / "site", root / "vault"
        self.site.mkdir()
        self.vault.mkdir()
        self.identity = {"version": 1}
        self.retired = ["first", "second"]
        for name in self.retired + ["current", "custom"]:
            (self.site / name).write_text(name)
        self.old = {name: installed(self.site, name) for name in self.retired}
        self.new = {"current": installed(self.site, "current")}
        self.claims = {"first": 1, "second": 2, "current": 3}
        self.plan = self.vault / "plan.json"
        data = encode(dict(version=1, rows=self.claims, other="fixed", retired=self.retired))
        self.plan.write_bytes(data)
        self.args.confirm = sha(data)

    def rows(self):
        return self.claims.copy(), "fixed", None

    def register(self, ids, names, restore):
        for name in names:
            if restore:
                self.claims[name] = ids[name]
            else:
                del self.claims[name]

    def execute(self, action):
        self.args.action = action
        with contextlib.redirect_stdout(io.StringIO()):
            self.run()


class Recovery(unittest.TestCase):
    def fixture(self):
        tmp = tempfile.TemporaryDirectory()
        self.addCleanup(tmp.cleanup)
        return Fixture(Path(tmp.name))

    def test_resume_or_reverse(self):
        for moved, removed in [(0, 0), (1, 0), (2, 0), (2, 1), (2, 2)]:
            for action in ["apply", "undo"]:
                with self.subTest(moved=moved, removed=removed, action=action):
                    f = self.fixture()
                    f.move(f.site, f.vault, f.retired[:moved])
                    f.register({}, f.retired[:removed], False)
                    f.execute(action)
                    f.execute(action)
                    expected = f.vault if action == "apply" else f.site
                    for name in f.retired:
                        self.assertEqual((expected / name).read_text(), name)
                        self.assertEqual(name in f.claims, action == "undo")
                    self.assertEqual((f.site / "custom").read_text(), "custom")

    def test_refusals_before_first_move(self):
        for change in ["confirmation", "backup", "duplicate", "edit", "id", "missing"]:
            with self.subTest(change=change):
                f = self.fixture()
                if change == "confirmation":
                    f.args.confirm = "incorrect"
                elif change == "backup":
                    f.args.offline_backup_verified = False
                elif change == "duplicate":
                    (f.vault / "second").write_text("second")
                elif change == "edit":
                    (f.site / "second").write_text("owner")
                elif change == "id":
                    f.claims["second"] = 8
                else:
                    del f.claims["second"]
                with self.assertRaises(ValueError):
                    f.execute("apply")
                self.assertTrue((f.site / "first").is_file())


if __name__ == "__main__":
    unittest.main()
