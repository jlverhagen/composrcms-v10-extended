"""Exercise the read-only Meta Toolkit operations in a synthetic directory."""
import argparse
import json
from pathlib import Path
import shutil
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
            "site/top.php": "// do_lang('PUBLIC') {!TEMPLATE}",
            "site/nested/deep.php": "// do_lang_tempcode('DEEP')",
            "lang/EN/fixture.ini": "[strings]\nPUBLIC=visible\nDEEP=inside",
            "lang/ZZ/fixture.ini": "[strings]\nPUBLIC=visible",
            "sources/blocks/fixture.php": "// create_table('group_page_access') create_table('sample') create_table('sample')",
            "sources_custom/blocks/fixture.php": "// create_table('custom_table')",
            "uploads/synthetic.txt": "retain",
            "_config.php": "synthetic configuration",
        }.items():
            path = base / name
            path.parent.mkdir(parents=True, exist_ok=True)
            path.write_text(text + "\n", encoding="utf-8")
        (base / "site/nested/loop").symlink_to(base, target_is_directory=True)
        command = [args.php, str(PROBE), str(ROOT), directory]
        subprocess.run(command + ["preview"], check=True)
        result = subprocess.run(command, check=True, stdout=subprocess.PIPE, text=True)
        report = json.loads(result.stdout)
        print(report["php"], report["checks"], "checks", report["cases"], "cases")
        if report["failures"]:
            raise RuntimeError(report["failures"])

        inventory = base / "delete_alien_files.php"
        shutil.copyfile(ROOT / inventory.name, inventory)
        core = base / "core.txt"
        core.write_text("site/top.php\n", encoding="utf-8")
        addon = base / "addon.txt"
        addon.write_text("delete_alien_files.php\n", encoding="utf-8")
        before = {p: p.read_bytes() for p in base.rglob("*") if p.is_file()}
        output = subprocess.check_output([args.php, str(inventory), str(core), str(addon)], text=True, timeout=20)
        for expected in ['Unlisted "site/nested/deep.php"', 'Skipped link "site/nested/loop"', 'Preserved "uploads"']:
            if expected not in output:
                raise RuntimeError(output)
        if any(value in output for value in ("site/top.php", inventory.name, "synthetic.txt")):
            raise RuntimeError(output)
        after = {p: p.read_bytes() for p in base.rglob("*") if p.is_file()}
        if before != after:
            raise RuntimeError("Inventory changed the fixture")
        core.write_text("../invalid\n", encoding="utf-8")
        invalid = subprocess.run([args.php, str(inventory), str(core)], capture_output=True)
        if invalid.returncode != 2 or invalid.stdout:
            raise RuntimeError("Invalid path list accepted")


if __name__ == "__main__":
    main()
