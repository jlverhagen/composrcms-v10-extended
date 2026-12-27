"""Run only with a new scratch directory. The server binds only to loopback."""
import base64
import http.server
import os
import pathlib
import ssl
import subprocess
import sys
import threading

root = pathlib.Path(sys.argv[1]).resolve()
root.mkdir(mode=0o700)
cert = root / 'cert.pem'
key = root / 'key.pem'
subprocess.run(['openssl','req','-new','-newkey','rsa:2048','-nodes','-x509','-days','1',
                '-subj','/CN=images.invalid','-addext','subjectAltName=DNS:images.invalid',
                '-keyout',str(key),'-out',str(cert)],check=True,stderr=subprocess.DEVNULL)
png = base64.b64decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=')
(root / 'original.png').write_bytes(png)
requests = []
subprocess.run([sys.argv[2], '-r', '''
$image = imagecreatetruecolor(2, 2);
imagejpeg($image, $argv[1] . '/test.jpg');
imagegif($image, $argv[1] . '/test.gif');
imagewebp($image, $argv[1] . '/test.webp');
''',str(root)],check=True)

class Handler(http.server.BaseHTTPRequestHandler):
    def log_message(self, *args):
        pass

    def do_GET(self):
        requests.append(self.path)
        assert self.headers['Host'] == 'images.invalid'
        assert not any(k in self.headers for k in ('Cookie','Authorization','Proxy-Authorization'))
        case = self.path.split('?')[0][1:].split('.')[0]
        data = {'zero':b'0', 'empty':b'', 'tail':png[:-1], 'truncated':png[:32], 'text':b'not an image'}.get(case, png)
        mime = 'image/png'
        if case == 'format':
            ext = self.path.split('.')[-1]
            mime = 'image/' + ('jpeg' if ext == 'jpg' else ext)
            data = (root / ('test.' + ext)).read_bytes()
        if case in ('big','total'):
            data = b'x' * (5242881 if case == 'big' else 5242880)
        self.send_response({'redirect':302, 'error':404, 'partial':206}.get(case, 200))
        if case == 'redirect':
            self.send_header('Location','https://images.invalid/forbidden.png')
        self.send_header('Content-Type','image/jpeg' if case == 'mime' else mime)
        self.send_header('Content-Length',str(len(data) + int(case == 'short')))
        if case != 'missing':
            name = {'reserved':'CON.png','double':'x.php.png','path':'dir/a.png','wrong':'a.jpg'}.get(case,'header.png')
            self.send_header('Content-Disposition','attachment; filename="' + name + '"')
        if case == 'duplicate':
            self.send_header('Content-Disposition','attachment; filename="another.png"')
        if case == 'long':
            self.send_header('X-Padding','X'*17000)
        self.end_headers()
        try:
            self.wfile.write(data)
        except (ConnectionError, ssl.SSLError):
            pass

ctx = ssl.SSLContext(ssl.PROTOCOL_TLS_SERVER)
ctx.load_cert_chain(cert, key)
with http.server.HTTPServer(('127.0.0.1',0), Handler) as server:
    server.socket = ctx.wrap_socket(server.socket, server_side=True)
    threading.Thread(target=server.serve_forever, daemon=True).start()
    for php in sys.argv[2:]:
        requests.clear()
        subprocess.run([php, str(pathlib.Path(__file__).with_name('remote-grabber-download.php')),
                        str(root),str(server.server_port)],check=True)
        assert '/forbidden.png' not in requests
        assert requests.count('/budget.png') == 32 and requests.count('/total.png') == 7
        assert requests.count('/ok.png?secret=1') == 1
        assert requests.count('/parallel.png') == 2
        assert not set(requests).intersection({'/identical.png','/partialfile.png','/old.png','/leaf.png','/other.png'})
        assert not any('blocked' in u for u in requests)
        print(php, len(requests), 'loopback GETs, budgets and destinations verified', flush=True)
        if os.environ.get('GRAB200_SOCKET'):
            requests.clear()
            subprocess.run([php, str(pathlib.Path(__file__).with_name('remote-grabber-rewrite.php')),
                            str(root),str(server.server_port),os.environ['GRAB200_SOCKET']],check=True)
            assert requests.count('/one.png') == 1 and '/one.png?variant=2' not in requests
            assert requests.count('/stale.png') == 2 and requests.count('/worker.png') == 5
            assert requests.count('/journal.png') == 17 and requests.count('/second.png') == 16, requests
            assert requests.count('/mix.png?a=1&b=2') == 1, requests
            assert requests.count('/raw.png?a=1&amp;b=2') == 1, requests
            assert not any('blocked' in u for u in requests)
            print(php, len(requests), 'rewrite GETs verified', flush=True)
    server.shutdown()
