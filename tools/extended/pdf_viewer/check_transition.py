#!/usr/bin/env python3
"""Read-only comparison of installed PDF viewer paths against two trusted Hub TARs."""
import argparse
import hashlib
import json
from pathlib import Path
import stat
import tarfile

REQUIRED = {
    "sources_custom/hooks/systems/addon_registry/pdf_viewer.php",
    "themes/default/templates_custom/MEDIA_PDF.tpl",
    "data_custom/pdf_viewer/web/viewer.html",
}


def digest(stream):
    result = hashlib.sha256()
    for chunk in iter(lambda: stream.read(65536), b""):
        result.update(chunk)
    return result.digest()


def inventory(archive):
    files = {}
    with tarfile.open(archive) as package:
        for entry in package:
            name = entry.name
            if (not entry.isfile() or name in files or "\\" in name
                    or any(part in ("", ".", "..") for part in name.split("/"))
                    or not (name in REQUIRED or name == "addon.inf"
                            or name.startswith("data_custom/pdf_viewer/"))):
                raise ValueError(f"Unexpected package entry {name!r}")
            with package.extractfile(entry) as stream:
                files[name] = digest(stream)
    if "addon.inf" not in files or not REQUIRED.issubset(files):
        raise ValueError("Incomplete viewer package")
    del files["addon.inf"]
    return files


def installed(root, name):
    path = root
    try:
        for part in name.split("/"):
            path = path / part
            mode = path.lstat().st_mode
            if stat.S_ISLNK(mode):
                raise ValueError(f"Review linked path {path}")
        if not stat.S_ISREG(mode):
            raise ValueError(f"Expected ordinary file at {path}")
        with path.open("rb") as stream:
            return digest(stream)
    except FileNotFoundError:
        return None


def compare(root, source, target):
    missing, modified, conflicts = [], [], []
    present = 0
    for name in sorted(source.keys() | target.keys()):
        actual = installed(root, name)
        if name in source:
            if actual is None:
                missing.append(name)
            elif actual != source[name]:
                modified.append(name)
        elif actual is not None:
            if actual != target[name]:
                conflicts.append(name)
            else:
                present += 1
    clean = not (missing or modified or conflicts)
    return dict(source_files=len(source), target_files=len(target),
                shared=len(source.keys() & target.keys()),
                source_only=len(source.keys() - target.keys()),
                target_only=len(target.keys() - source.keys()),
                matching_target_only=present, missing=missing, modified=modified,
                conflicts=conflicts, exact_source=clean and present == 0)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("site", type=Path)
    parser.add_argument("source", type=Path)
    parser.add_argument("target", type=Path)
    args = parser.parse_args()
    try:
        if args.site.is_symlink() or not args.site.is_dir():
            parser.error("Supply the physical installation directory")
        report = compare(args.site, inventory(args.source), inventory(args.target))
    except (OSError, ValueError, tarfile.TarError) as error:
        parser.error(str(error))
    print(json.dumps(report, indent=2))
    return int(not report["exact_source"])


if __name__ == "__main__":
    raise SystemExit(main())
