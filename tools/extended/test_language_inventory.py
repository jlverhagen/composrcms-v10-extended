import tempfile
import unittest
from pathlib import Path

from language_inventory import compare, inventory, strings


class LanguageInventoryTests(unittest.TestCase):
    def test_compare(self):
        result = compare({"a": "{1}{2}", "b": "{1}", "c": "", "d": "missing"},
                         {"a": "{2}{1}{2}", "b": "{3}", "c": "", "e": "extra"})
        self.assertEqual(result["matched"], 3)
        self.assertEqual(result["placeholders"], {"b": {"EN": ["1"], "pack": ["3"]}})
        self.assertEqual(result["missing"], ["d"])
        self.assertEqual(result["orphan"], ["e"])
        self.assertEqual(result["empty"], ["c"])

    def test_sections_and_duplicates(self):
        with tempfile.TemporaryDirectory() as directory:
            path = Path(directory) / "example.ini"
            path.write_text("[descriptions]\na=ignored\n[strings]\na=தமிழ்=x\n", encoding="utf-8-sig")
            self.assertEqual(strings(path), {"a": "தமிழ்=x"})
            path.write_text("[strings]\na=one\na=two\n", encoding="utf-8")
            with self.assertRaises(ValueError):
                strings(path)

    def test_custom_overlay_and_unlisted_file(self):
        with tempfile.TemporaryDirectory() as directory:
            root = Path(directory)
            registry = "sources_custom/hooks/systems/addon_registry/language_ES.php"
            files = {
                registry: f"function get_file_list() {{ return array(\n'{registry}',\n'lang_custom/ES/a.ini',\n); }}",
                "lang/EN/a.ini": "[strings]\na={1}\nb=base",
                "lang_custom/EN/a.ini": "[strings]\na={2}\nc=custom",
                "lang_custom/ES/a.ini": "[strings]\na={2}\nb=base",
                "lang_custom/ES/extra.ini": "[strings]\nz=extra",
            }
            for name, data in files.items():
                path = root / name
                path.parent.mkdir(parents=True, exist_ok=True)
                path.write_text(data, encoding="utf-8")
            result = inventory(root, "ES")
            self.assertEqual(result["counts"]["english"], 3)
            self.assertEqual(result["files"]["a.ini"]["missing"], ["c"])
            self.assertEqual(result["counts"]["placeholders"], 0)
            self.assertEqual(result["outside_pack"], ["extra.ini"])
