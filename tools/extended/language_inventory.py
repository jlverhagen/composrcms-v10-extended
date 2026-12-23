#!/usr/bin/env python3
"""Inventory registry-owned ES/TA translations against matching English files."""
import argparse
import hashlib
import json
import re
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
PLACEHOLDER = re.compile(r"\{(\d+)\}")


def strings(path):
    """Read literal, single-line entries in the Composr [strings] section."""
    result = {}
    active = False
    for number, line in enumerate(path.read_text(encoding="utf-8-sig").splitlines(), 1):
        if line.startswith("[") and line.endswith("]"):
            active = line == "[strings]"
        elif active and line.strip() and not line.lstrip().startswith((";", "#")):
            key, sep, value = line.partition("=")
            if not sep or not key or key in result:
                raise ValueError(f"{path}:{number}: malformed or duplicate key {key!r}")
            result[key] = value
    return result


def compare(source, local):
    shared = source.keys() & local.keys()
    differences = {}
    for key in sorted(shared):
        expected, found = (sorted(set(PLACEHOLDER.findall(line))) for line in
                           (source[key], local[key]))
        if expected != found:
            differences[key] = {"EN": expected, "pack": found}
    return {
        "matched": len(shared),
        "missing": sorted(source.keys() - local.keys()),
        "orphan": sorted(local.keys() - source.keys()),
        "empty": sorted(k for k in local if not local[k]),
        "placeholders": differences,
    }


def inventory(root, code):
    registry = f"sources_custom/hooks/systems/addon_registry/language_{code}.php"
    hook = (root / registry).read_text(encoding="utf-8")
    body = hook.split("function get_file_list()", 1)[1].split(");", 1)[0]
    files = re.findall(r"^\s*'([^']+)',?\s*$", body, re.M)
    if registry not in files or len(files) != len(set(files)):
        raise ValueError(f"Check registry format or duplicate paths in {registry}")
    digest = hashlib.sha256()
    rows = {}
    prefix = f"lang_custom/{code}/"
    for name in sorted(files):
        path = root / name
        digest.update(f"{hashlib.sha256(path.read_bytes()).hexdigest()}  {name}\n".encode())
        if not name.startswith(prefix) or not name.endswith(".ini"):
            continue
        base = name[len(prefix):]
        source = {}
        refs = []
        for folder in ("lang", "lang_custom"):
            ref = root / folder / "EN" / base
            if ref.is_file():
                refs.append(str(ref.relative_to(root).as_posix()))
                source.update(strings(ref))
        rows[base] = dict(compare(source, strings(path)), references=refs)
    if not rows:
        raise ValueError(f"No registered INI files for {code}")
    counts = {field: sum(len(row[field]) for row in rows.values())
              for field in ("missing", "orphan", "empty", "placeholders")}
    matched = sum(row["matched"] for row in rows.values())
    counts.update(files=len(files), ini=len(rows), matched=matched,
                  entries=matched + counts["orphan"], english=matched + counts["missing"])
    unlisted = sorted(p.name for p in (root / prefix).glob("*.ini") if p.name not in rows)
    return {"counts": counts, "payload_sha256": digest.hexdigest(),
            "outside_pack": unlisted, "files": rows}


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--json", action="store_true", help="Include per-file key inventories")
    parser.add_argument("--review", action="store_true", help="List numeric placeholder differences")
    args = parser.parse_args()
    packs = {code: inventory(ROOT, code) for code in ("ES", "TA")}
    if args.json:
        print(json.dumps(packs, ensure_ascii=False, sort_keys=True, indent=2))
        return
    for code, pack in packs.items():
        print(code, " ".join(f"{k}={v}" for k, v in sorted(pack["counts"].items())))
        print("payload_sha256", pack["payload_sha256"], "outside_pack", len(pack["outside_pack"]))
        if args.review:
            for name, row in pack["files"].items():
                for key, diff in row["placeholders"].items():
                    print(f"{code}/{name} {key} EN={diff['EN']} {code}={diff['pack']}")


if __name__ == "__main__":
    main()
