"""Stage a standalone addon payload from Mozilla's pinned archive, without editing Core."""
import argparse
import hashlib
from pathlib import Path
from zipfile import ZipFile

VERSION = "6.5.438"
ARCHIVE = f"pdfjs-{VERSION}-legacy-dist.zip"
SHA256 = "55138aa33b5f1f6f68809895338b947f395f344eb6381d424b2420d6daa6a844"
HERE = Path(__file__).resolve().parent
CORE = HERE.parents[2]
REGISTRY = Path("sources_custom/hooks/systems/addon_registry/pdf_viewer.php")
TEMPLATE = Path("themes/default/templates_custom/MEDIA_PDF.tpl")
BASE = Path("data_custom/pdf_viewer")


def stage(archive, output):
    if hashlib.sha256(archive.read_bytes()).hexdigest() != SHA256:
        raise ValueError(f"Expected Mozilla {ARCHIVE}")
    output.mkdir(parents=True, exist_ok=False)
    paths = []

    def write(path, data):
        target = output / path
        target.parent.mkdir(exist_ok=True, parents=True)
        with target.open("xb") as stream:
            stream.write(data)
        paths.append(path.as_posix())

    versioned = BASE / VERSION
    with ZipFile(archive) as distribution:
        for item in distribution.infolist():
            if item.is_dir() or item.filename == "web/compressed.tracemonkey-pldi-09.pdf":
                continue
            data = distribution.read(item)
            if item.filename == "web/viewer.html":
                marker = b"</head>"
                if data.count(marker) != 1:
                    raise ValueError("Unexpected viewer markup")
                # Keep document redirects under the same origin policy as the wrapper.
                policy = b"connect-src * blob: data:;"
                if data.count(policy) != 1:
                    raise ValueError("Unexpected viewer connection policy")
                data = data.replace(policy, b"connect-src 'self' blob: data:;")
                data = data.replace(marker, b'<meta name="referrer" content="no-referrer">\n' + marker)
                data = data.replace(marker, b'<link rel="stylesheet" href="composr.css">\n</head>')
            write(versioned / item.filename, data)
    write(versioned / "web/composr.css", (HERE / "composr.css").read_bytes())
    write(BASE / "web/viewer.html", (HERE / "viewer.html").read_bytes())
    write(BASE / f"web/document-{VERSION}.js",
          (HERE / "document.js").read_bytes().replace(b"@VERSION@", VERSION.encode()))
    template = (CORE / TEMPLATE).read_text().replace("viewer.html?file=", f"viewer.html?v={VERSION}&amp;file=")
    write(TEMPLATE, template.encode())
    registry = (CORE / REGISTRY).read_text().split("    public function get_file_list()", 1)[0]
    registry = registry.replace("Apache Licence", "Apache License 2.0 and bundled third-party licences")
    registry = registry.replace("will be displayed inline using an inline PDF viewer.",
                                "opens inline for same-origin documents. External PDFs use a link.")
    registry += "    public function get_file_list()\n    {\n        return array(\n"
    for path in [REGISTRY.as_posix()] + sorted(paths):
        registry += f"            '{path}',\n"
    write(REGISTRY, (registry + "        );\n    }\n}\n").encode())
    print(f"Staged {len(paths)} files for PDF.js {VERSION}")


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("archive", type=Path)
    parser.add_argument("output", type=Path)
    args = parser.parse_args()
    stage(args.archive, args.output)
