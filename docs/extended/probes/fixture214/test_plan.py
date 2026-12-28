import copy
import json
from pathlib import Path
import subprocess
import sys
import tempfile
import unittest

from plan import MAX_INPUT, plan

ROOT = Path(__file__).resolve().parent
DATA = (ROOT / "example.json").read_bytes()


class Planner(unittest.TestCase):
    def setUp(self):
        self.snapshot = json.loads(DATA)

    def test_small_targets(self):
        for n in (0, 1, 2):
            result = plan(self.snapshot, "trial", n)
            self.assertEqual(len(result["entries"]), n)
            self.assertIsNone(result["next"])
            for row in result["entries"]:
                self.assertEqual(row["category"], 81)
                self.assertEqual(row["validated"], 0)
                self.assertEqual(set(row["map"]), {"19", "73"})
                for field, value in row["map"].items():
                    self.assertEqual(value, row["key"] + "-field-" + field)

    def test_resume_and_order(self):
        first = plan(self.snapshot, "trial", 1000)
        self.snapshot["fields"].reverse()
        self.assertEqual(first, plan(self.snapshot, "trial", 1000))
        page = first
        keys = []
        while True:
            self.assertLessEqual(len(page["entries"]), 50)
            keys.extend(r["key"] for r in page["entries"])
            if page["next"] is None:
                break
            self.assertEqual(page["next"], len(keys))
            page = plan(self.snapshot, "trial", 1000, len(keys), first["run"])
        self.assertEqual(len(keys), 1000)
        self.assertEqual(len(set(keys)), 1000)
        replay = plan(self.snapshot, "trial", 1000, 7, first["run"])
        self.assertEqual(keys[7:57], [r["key"] for r in replay["entries"]])

    def test_stale_resume(self):
        run = plan(self.snapshot, "trial", 60)["run"]
        for seed, target, previous in [("other", 60, run), ("trial", 59, run), ("trial", 60, None)]:
            with self.assertRaises(ValueError):
                plan(self.snapshot, seed, target, 50, previous)
        for path, value in [(("instance",), "other"), (("category", "id"), 82),
                            (("fields", 0, "id"), 999), (("fields", 0, "cf_type"), "short_text")]:
            changed = copy.deepcopy(self.snapshot)
            obj = changed
            for key in path[:-1]:
                obj = obj[key]
            obj[path[-1]] = value
            with self.assertRaises(ValueError):
                plan(changed, "trial", 60, 50, run)

    def test_preflight(self):
        for target in (-1, 1001, True, 1.1, "2"):
            with self.assertRaises(ValueError):
                plan(self.snapshot, "trial", target)
        for change in [{"disposable": 1}, {"catalogues_installed": False}, {"category": None},
                       {"fields": []}, {"fields": self.snapshot["fields"] * 17}, {"unexpected": 1}]:
            with self.assertRaises(ValueError):
                plan(self.snapshot | change, "trial", 0)
        for change in [{"id": 73}, {"id": True}, {"id": 0}, {"cf_type": "upload"},
                       {"cf_options": "custom"}, {"c_name": "other"}]:
            changed = copy.deepcopy(self.snapshot)
            changed["fields"][1].update(change)
            with self.assertRaises(ValueError):
                plan(changed, "trial", 2)

    def test_cli(self):
        with tempfile.TemporaryDirectory() as cwd:
            def invoke(data, *args):
                return subprocess.run([sys.executable, "-B", str(ROOT / "plan.py"), "--target", "1",
                                       "--seed", "trial", *args], input=data, cwd=cwd, capture_output=True)
            ack = "--ack-disposable"
            for result in (invoke(DATA), invoke(DATA, ack, "--apply"), invoke(b"{}", ack),
                           invoke(b" " * (MAX_INPUT + 1), ack),
                           invoke(DATA.replace(b'{', b'{"disposable":false,', 1), ack)):
                self.assertNotEqual(result.returncode, 0)
                self.assertEqual(result.stdout, b"")
            result = invoke(DATA, ack)
            self.assertEqual(result.returncode, 0)
            self.assertEqual(json.loads(result.stdout), plan(self.snapshot, "trial", 1))
            self.assertEqual(list(Path(cwd).iterdir()), [])


if __name__ == "__main__":
    unittest.main()
