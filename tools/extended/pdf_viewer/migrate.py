#!/usr/bin/env python3
"""Offline, opt-in rehearsal for reviewed PDF viewer archives only."""
import argparse
import fcntl
import hashlib
import json
import os
from pathlib import Path
import re
import subprocess
import tarfile

from check_transition import installed, inventory
from check_ownership import audit, read_owners

LEGACY, PREVIOUS = (
    "0e0427817c36cdab0db111b450f2973dc467d9017b9ec5b85f6c610882688120",
    "cbc65d224ee147f8f8888e100d99f6d57e4d50c511358f74cd9afcc51c4f6972",
)
CURRENT = "2e363d74fd232016169b28d8b57724786172567ca9f83271e527a21dc530dd29"


def require(condition, reason):
    if not condition:
        raise ValueError(reason)


def sha(data):
    return hashlib.sha256(data).hexdigest()


def encode(value):
    return (json.dumps(value, sort_keys=True, indent=2) + "\n").encode()


def sync_dir(path):
    fd = os.open(path, os.O_DIRECTORY)
    try:
        os.fsync(fd)
    finally:
        os.close(fd)


class Migration:
    def __init__(self, args):
        self.args = args
        self.site, self.vault = args.site.absolute(), args.vault.absolute()
        for root in (self.site, self.vault):
            require(root.is_dir() and root.resolve() == root, "Use physical directories")
        require(not self.vault.is_relative_to(self.site) and
                not self.site.is_relative_to(self.vault), "Separate vault required")
        st = self.vault.stat()
        require(st.st_uid == os.getuid() and st.st_mode & 0o777 == 0o700 and
                st.st_dev == self.site.stat().st_dev, "Use a private same-device vault (0700)")
        require(args.socket.is_socket(), "Expected local database socket")
        for word in (args.database, args.table, args.user):
            require(re.fullmatch(r"[a-zA-Z0-9_]+", word), "Invalid identifier")
        require(args.table.endswith("addons_files"), "Expected addons_files table")
        self.table = args.table
        self.plan = self.vault / "plan.json"
        candidate = sha(args.new.read_bytes())
        require(sha(args.old.read_bytes()) == LEGACY, "Unreviewed legacy TAR")
        # Existing recovery plans retain their original digest binding.
        require(candidate == CURRENT or (args.action != "plan" and candidate == PREVIOUS),
                "Unreviewed candidate for this operation")
        self.old, self.new = inventory(args.old), inventory(args.new)
        self.retired = sorted(self.old.keys() - self.new.keys())
        require(len(self.retired) == 400 and len(self.new) == 419, "Unexpected inventory")
        self.identity = dict(version=1, archives=[LEGACY, candidate], site=str(self.site),
                             vault=str(self.vault), database=args.database, table=self.table,
                             socket=str(args.socket.resolve()), datadir=self.sql("SELECT @@datadir"))

    def sql(self, query):
        return subprocess.run(
            ["mariadb", "--no-defaults", "--protocol=socket", "--socket=" + str(self.args.socket),
             "--user=" + self.args.user, "--database=" + self.args.database,
             "--batch", "--skip-column-names", "--default-character-set=utf8mb4"],
            input=query + ";\n", text=True, check=True, stdout=subprocess.PIPE).stdout

    def rows(self):
        columns = self.sql(f"SHOW COLUMNS FROM {self.table}")
        require([line.split("\t")[0] for line in columns.splitlines()] ==
                ["id", "addon_name", "filename"], "Unexpected ownership schema")
        records = self.sql(f"SELECT id,filename,addon_name FROM {self.table} ORDER BY id")
        viewer, other, lines = {}, [], []
        for record in records.splitlines():
            key, name, owner = record.split("\t")
            lines.append(name + "\t" + owner)
            if owner == "pdf_viewer":
                require(name not in viewer and int(key) > 0, "Duplicate or invalid viewer claim")
                viewer[name] = int(key)
            else:
                other.append(record)
        return viewer, sha(encode(other)), read_owners(lines)

    def prepare(self):
        require(not any(self.vault.iterdir()), "Plan requires an empty vault")
        rows, other, owners = self.rows()
        report = audit(self.site, self.old, self.new, owners, "additive")
        require(report["matches"], "Run check_ownership.py additive and resolve differences")
        for name in self.retired:
            st = (self.site / name).stat()
            require(st.st_nlink == 1 and st.st_dev == self.vault.stat().st_dev,
                    "Review hard link or filesystem boundary: " + name)
        data = encode(dict(**self.identity, rows=rows, other=other, retired=self.retired))
        with self.plan.open("xb") as stream:
            stream.write(data)
            stream.flush()
            os.fsync(stream.fileno())
        sync_dir(self.vault)
        print("Plan SHA-256", sha(data))

    def inspect(self, plan):
        rows, other, _ = self.rows()
        expected = plan["rows"]
        require(other == plan["other"], "Other ownership records changed")
        require(all(expected.get(name) == key for name, key in rows.items()),
                "Viewer ownership changed")
        for name, digest in self.new.items():
            require(name in rows and installed(self.site, name) == digest,
                    "Candidate changed: " + name)
        parked, absent = set(), set()
        for name in self.retired:
            live = installed(self.site, name)
            saved = installed(self.vault, name)
            if live is None and saved == self.old[name]:
                parked.add(name)
            else:
                require(live == self.old[name] and saved is None,
                        "Missing, ambiguous or modified: " + name)
            if name not in rows:
                absent.add(name)
        require(not absent or len(parked) == len(self.retired),
                "Unregistered path before quarantine completed")
        return parked, absent

    def move(self, source, target, names):
        for name in sorted(names):
            src, dst = source / name, target / name
            require(installed(source, name) == self.old[name] and
                    installed(target, name) is None, "Changed during move: " + name)
            dst.parent.mkdir(mode=0o700, parents=True, exist_ok=True)
            require(src.stat().st_nlink == 1, "Review hard link: " + name)
            src.rename(dst)
            sync_dir(src.parent)
            sync_dir(dst.parent)

    def register(self, ids, names, restore):
        statements = []
        for name in sorted(names):
            key = int(ids[name])
            filename = "0x" + name.encode().hex()
            if restore:
                statements.append(f"INSERT INTO {self.table} (id,addon_name,filename) "
                                  f"VALUES ({key},'pdf_viewer',{filename})")
            else:
                statements.append(f"DELETE FROM {self.table} WHERE id={key} "
                                  f"AND BINARY addon_name='pdf_viewer' AND BINARY filename={filename}")
        if statements:
            self.sql(";\n".join(statements))

    def run(self):
        action = self.args.action
        if action == "plan":
            self.prepare()
            return
        require(self.plan.is_file() and not self.plan.is_symlink(), "Expected saved plan")
        data = self.plan.read_bytes()
        plan = json.loads(data)
        require(isinstance(plan, dict) and
                all(plan.get(k) == v for k, v in self.identity.items())
                and plan.get("retired") == self.retired
                and set(plan["rows"]) == self.old.keys() | self.new.keys(), "Wrong plan or target")
        parked, absent = self.inspect(plan)
        print(f"Quarantined {len(parked)}, unregistered {len(absent)}")
        if action == "status":
            return
        require(self.args.confirm == sha(data) and self.args.offline_backup_verified,
                "Confirm the original plan digest, stopped writers and verified paired backup")
        retired = set(self.retired)
        if action == "apply":
            self.move(self.site, self.vault, retired - parked)
            parked, absent = self.inspect(plan)
            require(parked == retired, "Incomplete quarantine")
            self.register(plan["rows"], retired - absent, False)
            result = retired
        else:
            self.register(plan["rows"], absent, True)
            parked, absent = self.inspect(plan)
            require(not absent, "Incomplete ownership restoration")
            self.move(self.vault, self.site, parked)
            result = set()
        require(self.inspect(plan) == (result, result), "Incomplete migration")
        print(action, "verified")


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("action", choices=["plan", "status", "apply", "undo"])
    for name in ("site", "vault", "old", "new", "socket"):
        parser.add_argument("--" + name, type=Path, required=True)
    for name in ("database", "table", "user"):
        parser.add_argument("--" + name, required=True)
    parser.add_argument("--confirm")
    parser.add_argument("--offline-backup-verified", action="store_true")
    args = parser.parse_args()
    os.umask(0o077)
    try:
        fd = os.open(args.site, os.O_DIRECTORY)
        try:
            fcntl.flock(fd, fcntl.LOCK_EX | fcntl.LOCK_NB)
            Migration(args).run()
        finally:
            os.close(fd)
    except (OSError, ValueError, KeyError, TypeError, tarfile.TarError,
            subprocess.CalledProcessError) as error:
        parser.error(str(error))


if __name__ == "__main__":
    main()
