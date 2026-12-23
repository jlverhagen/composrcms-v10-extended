"""Exercise the Meta Toolkit language report against disposable INI files."""
from pathlib import Path
import argparse
import subprocess
import tempfile

ROOT = Path(__file__).resolve().parents[2]
PROBE = ROOT / "docs/extended/probes/meta-toolkit-isolated.php"


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("--php", default="php")
    args = parser.parse_args()
    with tempfile.TemporaryDirectory() as directory:
        base = Path(directory)
        for name, text in {
            "lang/EN/a.ini": "DUPLICATE=one\nEMPTY_VALUE=two\nZERO_VALUE=three",
            "lang/ZZ/a.ini": "EMPTY_VALUE=filled",
            "lang/EN/b.ini": "DUPLICATE=one",
            "lang/ZZ/b.ini": "DUPLICATE=PRIVATE_FIXTURE_VALUE",
            "lang/EN/a&b.ini": "MORE_KEYS=value",
            "lang_custom/EN/addon.ini": "CUSTOM_ONLY=one",
            "lang_custom/ZZ/a.ini": "EMPTY_VALUE=\nZERO_VALUE=0\nEXTRA=one",
            "lang_custom/ZZ/pack.ini": "PACK_KEY=one",
            "lang/EN/pack.ini": "PACK_KEY=english",
        }.items():
            path = base / name
            path.parent.mkdir(parents=True, exist_ok=True)
            path.write_text("[strings]\n" + text + "\n", encoding="utf-8")
        (base / "lang/EN/linked.ini").symlink_to("a.ini")
        subprocess.run([args.php, str(PROBE), str(ROOT), directory, "coverage"], check=True)


if __name__ == "__main__":
    main()
