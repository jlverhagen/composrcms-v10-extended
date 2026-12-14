"""Check captured FastCGI responses for the closed W15 WebDAV clone."""
from pathlib import Path
from xml.etree import ElementTree as ET


def response(version, method, depth):
    raw = Path(f"{version}-{method}-{depth}").read_bytes()
    headers, body = raw.split(b"\r\n\r\n", 1)
    fields = dict(line.split(b": ", 1) for line in headers.splitlines())
    assert b"DAV" in fields
    if method == "OPTIONS":
        assert fields.get(b"Status", b"200").startswith(b"200")
        assert b"PROPFIND" in fields[b"Allow"] and not body.strip()
        return
    assert fields[b"Status"].startswith(b"207")
    xml = ET.fromstring(body)
    assert xml.tag == "{DAV:}multistatus"
    nodes = xml.findall("{DAV:}response")
    paths = [n.findtext("{DAV:}href") for n in nodes]
    assert paths.count("/webdav/") == 1 and len(paths) == len(set(paths))
    for node in nodes:
        assert any(" 200 " in s.text for s in node.findall("{DAV:}propstat/{DAV:}status"))
    if depth == 0:
        assert len(paths) == 1
    else:
        assert "/webdav/filedump/" in paths and "/webdav/home/" in paths
        assert all(path.startswith("/webdav/") and path.endswith("/") for path in paths)
    return sorted(paths)


baseline = None
for version in (82, 83, 84, 85):
    for agent in ("absent", "present"):
        headers = Path(f"guest-{version}-{agent}").read_bytes().split(b"\r\n\r\n", 1)[0]
        assert b"Status: 401 " in headers
        assert b"WWW-Authenticate: Basic " in headers
    response(version, "OPTIONS", 0)
    response(version, "PROPFIND", 0)
    listing = response(version, "PROPFIND", 1)
    if baseline is None:
        baseline = listing
    assert listing == baseline
    print(version, "PASS", len(listing) - 1, "collections")
