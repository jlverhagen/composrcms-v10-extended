import tempfile
from pathlib import Path
import unittest

from check_ownership import audit, read_owners
from check_transition import installed


class ViewerOwnership(unittest.TestCase):
    def setUp(self):
        tmp = tempfile.TemporaryDirectory()
        self.addCleanup(tmp.cleanup)
        self.root = Path(tmp.name)
        self.old = {name: self.write(name, "old") for name in ("shared", "legacy")}
        self.new = {"shared": self.write("shared", "new"), "modern": self.write("modern", "new")}
        self.write("shared", "old")
        (self.root / "modern").unlink()
        self.write("custom", "preserve")

    def write(self, name, value):
        (self.root / name).write_text(value)
        return installed(self.root, name)

    def check(self, names, phase="before", extra=""):
        rows = [name + "\tpdf_viewer" for name in names] + extra.splitlines()
        return audit(self.root, self.old, self.new, read_owners(rows), phase)["matches"]

    def test_phases(self):
        self.assertTrue(self.check(self.old, extra="custom\tother"))
        for name in self.new:
            self.write(name, "new")
        self.assertFalse(self.check(self.old, "additive"))
        self.assertTrue(self.check(self.old | self.new, "additive"))
        self.assertFalse(self.check(self.old | self.new, "reconciled"))
        (self.root / "legacy").unlink()
        self.assertTrue(self.check(self.new, "reconciled"))
        self.assertEqual((self.root / "custom").read_text(), "preserve")

    def test_claims(self):
        for row in ("legacy\tother", "shared\tpdf_viewer", "modern\tother",
                    "unlisted\tpdf_viewer", "SHARED\tother"):
            with self.subTest(row=row):
                self.assertFalse(self.check(self.old, extra=row))
        self.assertFalse(self.check(["shared"]))
        with self.assertRaises(ValueError):
            read_owners(["bad"])

    def test_content(self):
        self.write("modern", "new")
        self.assertFalse(self.check(self.old))
        (self.root / "modern").unlink()
        self.write("shared", "custom")
        self.assertFalse(self.check(self.old))
        self.assertEqual((self.root / "shared").read_text(), "custom")


if __name__ == "__main__":
    unittest.main()
