"""Private synthetic fixture. Pass a staged Core directory and a unique stop file."""
from http.server import BaseHTTPRequestHandler, HTTPServer
from pathlib import Path
import sys, time
root=Path(sys.argv[1])
stop=Path(sys.argv[2])
theme=root/'themes/default'
css=(theme/'css_custom/unslider.css').read_text().replace('{$BETA_CSS_PROPERTY,box-sizing: border-box;}','box-sizing:border-box;').replace('{!dir}','ltr')
files={
    '/':('text/html',Path(__file__).with_name('unslider-media.html').read_bytes()),
    '/slider.css':('text/css',css.encode()),
    '/jquery.js':('application/javascript',(theme/'javascript/jquery.js').read_bytes()),
    '/slider.js':('application/javascript',(theme/'javascript_custom/unslider.js').read_bytes())
}
class Handler(BaseHTTPRequestHandler):
    def do_GET(self):
        if self.headers.get('Host') not in ('localhost:18884','127.0.0.1:18884') or self.path not in files:
            return self.send_error(404)
        mime,body=files[self.path]
        self.send_response(200)
        self.send_header('Content-Type',mime+'; charset=UTF-8')
        self.send_header('Cache-Control','no-store')
        self.send_header('Content-Security-Policy',"default-src 'self' 'unsafe-inline'; connect-src 'none'; frame-ancestors 'none'; form-action 'none'")
        self.end_headers()
        self.wfile.write(body)
with HTTPServer(('127.0.0.1',18884),Handler) as server:
    server.timeout=1
    print('Ready',flush=True)
    until=time.monotonic()+600
    while time.monotonic()<until and not stop.exists():
        server.handle_request()
