#!/usr/bin/env python3
"""Check a stopped PDF viewer installation against a full addons_files export."""
import argparse
from collections import defaultdict
import json
from pathlib import Path
import tarfile

from check_transition import installed, inventory


def read_owners(lines):
    owners = defaultdict(list)
    for line in lines:
        fields = line.rstrip("\n").split("\t")
        if len(fields) != 2 or not all(fields):
            raise ValueError("Expected filename and addon_name in every row")
        name, owner = fields
        if ("\\" in name or any(p in ("", ".", "..") for p in name.split("/"))
                or name != name.strip() or owner != owner.strip()):
            raise ValueError(f"Review noncanonical ownership row for {name!r}")
        owners[name].append(owner)
    return owners


def audit(site, old, new, owners, phase):
    expected = dict(old)
    if phase != "before":
        expected.update(new)
    if phase == "reconciled":
        expected = new
    paths = old.keys() | new.keys()
    folded = {name.casefold() for name in paths}
    if len(folded) != len(paths):
        raise ValueError("Package paths differ only by case")
    extra = sorted(name for name, claims in owners.items()
                   if name not in paths and (name.casefold() in folded or
                                             "pdf_viewer" in claims))
    ownership, content = [], []
    for name in sorted(paths):
        wanted = ["pdf_viewer"] if name in expected else []
        claims = owners.get(name, [])
        if claims != wanted:
            ownership.append(dict(path=name, expected=wanted, actual=claims))
        if installed(site, name) != expected.get(name):
            content.append(name)
    return dict(phase=phase, expected_paths=len(expected),
                ownership_errors=ownership, content_errors=content,
                unexpected_claims=extra, matches=not (ownership or content or extra))


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("site", type=Path)
    parser.add_argument("old", type=Path)
    parser.add_argument("new", type=Path)
    parser.add_argument("owners", type=Path)
    parser.add_argument("phase", choices=["before", "additive", "reconciled"])
    args = parser.parse_args()
    try:
        if args.site.is_symlink() or not args.site.is_dir():
            parser.error("Supply the physical site directory")
        with args.owners.open(encoding="utf-8") as rows:
            owners = read_owners(rows)
        report = audit(args.site, inventory(args.old), inventory(args.new),
                       owners, args.phase)
    except (OSError, ValueError, tarfile.TarError) as error:
        parser.error(str(error))
    print(json.dumps(report, indent=2))
    return int(not report["matches"])


if __name__ == "__main__":
    raise SystemExit(main())
