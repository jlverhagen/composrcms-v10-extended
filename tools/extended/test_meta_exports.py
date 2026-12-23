"""Check export workflow and TAR round trips with local synthetic data only."""
import argparse
import io
from pathlib import Path
import subprocess
import tarfile
import tempfile

ROOT = Path(__file__).resolve().parents[2]


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("--php", default="php")
    args = parser.parse_args()
    with tempfile.TemporaryDirectory() as tmp:
        folder = Path(tmp) / "uploads/fixture"
        folder.mkdir(parents=True)
        (folder / "empty").touch()
        (folder / "sample.bin").write_bytes(bytes(range(256)) * 3)
        (folder / "omit.php").write_text("excluded", encoding="ascii")
        (folder / ".private").touch()
        probe = ROOT / "docs/extended/probes/meta-export.php"

        def run(fmt, case, reject=None):
            proc = subprocess.run([args.php, str(probe), tmp, fmt, case],
                                  timeout=20, capture_output=True)
            if reject:
                if (proc.returncode, proc.stdout, proc.stderr) != (4, b"", reject):
                    raise RuntimeError((fmt, case, proc.returncode, proc.stderr[:200]))
            elif proc.returncode or proc.stderr:
                raise RuntimeError((fmt, case, proc.returncode, proc.stderr[:200]))
            return proc.stdout

        for fmt in ("sql", "tar"):
            if b"Preview export" not in run(fmt, "start") or b"export_confirm" not in run(fmt, "preview"):
                raise RuntimeError("Missing selection or confirmation")
            for case, message in (("ordinary", b"denied"), ("token", b"token"), ("unlisted", b"stopped"),
                                  ("unchecked", b"stopped"), ("changed", b"stopped")):
                run(fmt, case, message)
        for case in ("partial", "large", "overflow"):
            run("sql", case, b"stopped")
        if run("sql", "download") != b"fixture SQL\n":
            raise RuntimeError("SQL response mismatch")
        with tarfile.open(fileobj=io.BytesIO(run("tar", "download")), mode="r:") as archive:
            expected = ["uploads/fixture/empty", "uploads/fixture/sample.bin"]
            if archive.getnames() != expected:
                raise RuntimeError("Unexpected archive selection")
            for name in expected:
                if archive.extractfile(name).read() != (Path(tmp) / name).read_bytes():
                    raise RuntimeError("TAR round trip mismatch")
        (folder / "loop").symlink_to(folder, target_is_directory=True)
        run("tar", "preview", b"stopped")
        (folder / "loop").unlink()
        with (folder / "large").open("wb") as file:
            file.truncate(8388609)
        run("tar", "preview", b"stopped")
        print(args.php, "export checks passed")


if __name__ == "__main__":
    main()
