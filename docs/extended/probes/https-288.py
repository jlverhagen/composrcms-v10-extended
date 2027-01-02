"""Private cross-repository transport test. Only disposable copies use .test DNS and loopback."""
import hashlib
from http.server import BaseHTTPRequestHandler, HTTPServer
import json
import os
from pathlib import Path
import socket
import ssl
import subprocess
import sys
import tempfile
import threading
from unittest.mock import patch

HERE = Path(__file__).resolve().parent
CORE = HERE.parents[2]


def synthetic(source):
    return source.replace('github.com', 'github.test').replace('githubusercontent.com', 'githubusercontent.test')


def serve(work, hub, runtimes):
    for source in (hub / 'hub/publisher').glob('*.py'):
        dest = work / 'hub/publisher' / source.name
        dest.parent.mkdir(parents=True, exist_ok=True)
        dest.write_text(synthetic(source.read_text()))
    schema = Path('hub/schemas/addon-catalogue.schema.json')
    (work/schema).parent.mkdir(parents=True)
    (work/schema).write_bytes((hub/schema).read_bytes())
    sys.path.insert(0, str(work/'hub/publisher'))
    from test_github_authority import Replica
    from github_authority import sync
    case = Replica('test_atomic')
    case.setUp()
    # Keep the rate-limit and failover checks inside the signed lifetime.
    case.cat['expires_at'] = case.now + 3600
    case.sign()
    case.checkout()
    inventory = case.stage()
    if inventory.read_bytes() != case.files[case.sums]:
        raise AssertionError('candidate and offline inventories differ')
    (work/'pin.json').write_text(json.dumps(case.pin))
    mode = work/'mode'
    mode.write_text('normal')
    events = []
    asset = 'https://release-assets.githubusercontent.test/archive'
    mirror = 'https://mirror.example.test/archives/' + case.tag + '/' + case.name

    class Handler(BaseHTTPRequestHandler):
        def log_message(self, *args):
            pass

        def do_GET(self):
            url = 'https://' + self.headers['Host'] + self.path
            state = mode.read_text()
            status, data, location = 200, b'', None
            if url == case.url:
                if state in ('unavailable', 'corrupt'):
                    status = 503
                else:
                    status = 302
                    location = mirror if state == 'redirect' else asset
            elif url == asset:
                data = case.files[case.url]
            elif url == mirror:
                data = (work/'replica/current/archives'/case.tag/case.name).read_bytes()
                if state == 'corrupt':
                    data = b'x' + data[1:]
            elif url not in case.files:
                status = 404
            elif state in ('rate', 'unavailable'):
                status = 429 if state == 'rate' else 503
            else:
                data = case.files[url]
            etag = '"' + hashlib.sha256(data).hexdigest() + '"'
            if status == 200 and self.headers.get('If-None-Match') == etag:
                status, data = 304, b''
            events.append((url, status))
            self.send_response(status)
            if location:
                self.send_header('Location', location)
            self.send_header('ETag', etag)
            self.send_header('Content-Length', str(len(data)))
            self.end_headers()
            self.wfile.write(data)

    names = ['github.test', 'raw.githubusercontent.test', 'release-assets.githubusercontent.test', 'mirror.example.test']
    cert, key = work/'cert.pem', work/'key.pem'
    subprocess.run(['openssl', 'req', '-newkey', 'rsa:2048', '-nodes', '-x509', '-days', '1',
                    '-subj', '/CN=github.test', '-addext', 'subjectAltName=' + ','.join('DNS:'+n for n in names),
                    '-keyout', key, '-out', cert], check=True, stderr=subprocess.DEVNULL)
    context = ssl.SSLContext(ssl.PROTOCOL_TLS_SERVER)
    context.load_cert_chain(cert, key)
    server = HTTPServer(('127.0.0.1', 0), Handler)
    server.socket = context.wrap_socket(server.socket, server_side=True)
    port = server.server_port
    (work/'test-port').write_text(str(port))
    thread = threading.Thread(target=server.serve_forever, daemon=True)
    thread.start()
    try:
        replica = work/'replica'
        replica.mkdir(mode=0o700)
        connect = socket.create_connection

        def local(address, *args, **kwargs):
            if address[0] not in names or address[1] != 443:
                raise AssertionError('unexpected target')
            return connect(('127.0.0.1', port), *args, **kwargs)

        with patch.object(socket, 'create_connection', local), patch.dict(os.environ, SSL_CERT_FILE=str(cert)):
            sync(replica, case.pin)
        if (asset, 200) not in events or (case.url, 302) not in events:
            raise AssertionError('missing replica redirect')
        print('PASS HTTPS replica and asset redirect', flush=True)
        for name in ['addon_authority', 'addon_catalogue', 'addon_download', 'manifest_verify',
                     'registry_trust', 'catalogue_high_water', 'http_transport', 'github_cache']:
            filename = 'extended_' + name + '.php'
            source = synthetic((CORE/'sources_custom'/filename).read_text())
            if name == 'http_transport':
                # Strictly test-only routing. Keep the URL checks, TLS checks and IP comparison intact.
                resolution = '$addresses = extended_transport_resolve_public($host);'
                if source.count(resolution) != 1 or source.count('CURLOPT_RESOLVE =>') != 1:
                    raise AssertionError('transport layout changed')
                source = source.replace(resolution, "$addresses = ['127.0.0.1'];")
                source = source.replace('CURLOPT_RESOLVE =>',
                    "CURLOPT_CONNECT_TO => [$host . ':443:127.0.0.1:" + str(port) + "'], CURLOPT_RESOLVE =>")
            (work/filename).write_text(source)
        (work/'probe.php').write_bytes((HERE/'https-288.php').read_bytes())
        for php in runtimes:
            events.clear()
            subprocess.run([php, '-d', 'curl.cainfo='+str(cert), '-d', 'error_reporting=-1',
                            work/'probe.php'], check=True, timeout=60)
            if sorted(url for url, code in events if code == 304) != sorted(set(case.files)-{case.url}):
                raise AssertionError('expected three path-specific validators')
            if (asset, 200) not in events or events.count((mirror, 200)) != 2:
                raise AssertionError('unexpected archive routes')
    finally:
        server.shutdown()
        server.server_close()
        thread.join()
        case.doCleanups()


if __name__ == '__main__':
    if len(sys.argv) < 3:
        sys.exit('usage: https-288.py HUB_CHECKOUT PHP_BINARY [PHP_BINARY ...]')
    with tempfile.TemporaryDirectory() as directory:
        serve(Path(directory), Path(sys.argv[1]).resolve(), sys.argv[2:])
