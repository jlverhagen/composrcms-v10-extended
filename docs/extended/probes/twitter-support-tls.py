"""Run with only loopback enabled. Arguments are twitter.php followed by PHP binaries."""
import http.server
import os
from pathlib import Path
import ssl
import subprocess
import sys
import tempfile
import threading

class Fixture(http.server.BaseHTTPRequestHandler):
    def log_message(self, *args):
        pass

    def do_POST(self):
        self.rfile.read(int(self.headers.get('Content-Length', '0')))
        self.reply(b'oauth_token=local&oauth_token_secret=fixture')

    def do_GET(self):
        self.reply(b'[{"text":"local"}]')

    def reply(self, data):
        self.server.hits.append(self.command)
        self.send_response(200)
        self.end_headers()
        self.wfile.write(data)

source = Path(sys.argv[1]).read_text()
with tempfile.TemporaryDirectory() as work:
    os.chdir(work)
    subprocess.run(['openssl', 'req', '-x509', '-newkey', 'rsa:2048', '-nodes',
                    '-keyout', 'key', '-out', 'cert', '-days', '1', '-subj', '/CN=localhost',
                    '-addext', 'subjectAltName=DNS:localhost'], check=True, stderr=subprocess.DEVNULL)
    server = http.server.HTTPServer(('127.0.0.1', 0), Fixture)
    context = ssl.SSLContext(ssl.PROTOCOL_TLS_SERVER)
    context.load_cert_chain('cert', 'key')
    server.socket = context.wrap_socket(server.socket, server_side=True)
    threading.Thread(target=server.serve_forever, daemon=True).start()
    code = r"""
require 'client.php';
error_reporting(E_ALL);
set_error_handler(function ($n,$s) { throw new ErrorException($s); });
foreach (['oauth','timeline'] as $route) {
    $client = new Twitter('local','fixture');
    $client->setTimeOut(3);
    $ok = false;
    try {
        if ($route === 'oauth') {
            $ok = $client->oAuthRequestToken('https://example.invalid/')['oauth_token'] === 'local';
        } else {
            $ok = $client->statusesHomeTimeline(1)[0]['text'] === 'local';
        }
    } catch (ErrorException $e) {
        throw $e;
    } catch (Exception $e) {
        if ($argv[1] === 'valid') throw $e;
    }
    $handle = (new ReflectionProperty($client, 'curl'))->getValue($client);
    if ($ok !== ($argv[1] === 'valid') || curl_errno($handle) !== ($ok ? 0 : 60)) exit(1);
}
echo PHP_VERSION.' '.$argv[1]." OK\n";
"""
    for binary in sys.argv[2:]:
        for case in ['valid', 'untrusted', 'mismatch']:
            host = '127.0.0.1' if case == 'mismatch' else 'localhost'
            Path('client.php').write_text(source.replace('https://api.twitter.com', 'https://' + host)
                                          .replace('PORT = 443;', 'PORT = %d;' % server.server_port))
            server.hits = []
            ca = [] if case == 'untrusted' else ['-d', 'curl.cainfo=' + os.path.abspath('cert')]
            subprocess.run([binary, *ca, '-r', code, case], check=True, env={'NO_PROXY': '*'})
            if server.hits != (['POST', 'GET'] if case == 'valid' else []):
                raise RuntimeError((case, server.hits))
    server.shutdown()
    server.server_close()
