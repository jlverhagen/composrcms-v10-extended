"""Test the private fixture only, with separate FastCGI requests and an in-memory cookie jar."""
import html, os, pathlib, re, runpy, secrets, subprocess, sys, urllib.parse
from http.cookies import SimpleCookie
from html.parser import HTMLParser
d = pathlib.Path(sys.argv[1])
v = sys.argv[2]
root = d/'site'
assert d.name.startswith('points31-'+v+'-') and (d/'db.sock').is_socket()
assert (d/(v+'.sock')).is_socket()
jar = {}
def request(label, query='page=start', fields=None, phase='', zone=''):
    script = 'check.php' if phase else zone+'index.php'
    body = urllib.parse.urlencode(fields).encode() if fields else b''
    env = dict(SCRIPT_FILENAME=str(root/script), SCRIPT_NAME='/'+script, DOCUMENT_ROOT=str(root),
        SERVER_NAME='fresh.invalid',HTTP_HOST='fresh.invalid',SERVER_PORT='80',W15_PHASE=phase,
        REMOTE_ADDR='127.0.0.1',SERVER_PROTOCOL='HTTP/1.1',REDIRECT_STATUS='200',
        REQUEST_METHOD='POST' if fields else 'GET',REQUEST_URI='/'+script+'?'+query,
        QUERY_STRING=query,CONTENT_TYPE='application/x-www-form-urlencoded',CONTENT_LENGTH=str(len(body)),
        HTTP_COOKIE='; '.join(k+'='+s for k,s in jar.items()))
    res = subprocess.run(['/bin/cgi-fcgi','-bind','-connect',str(d/(v+'.sock'))],
        env=env,input=body,capture_output=True,timeout=60,check=True)
    pathlib.Path(label+'.out').write_bytes(res.stdout)
    pathlib.Path(label+'.err').write_bytes(res.stderr)
    headers,_,raw = res.stdout.decode(errors='replace').partition('\r\n\r\n')
    for line in headers.splitlines():
        if line.lower().startswith('set-cookie:'):
            for key,m in SimpleCookie(line[11:].strip()).items():
                if m.value in ('deleted','') or m['max-age']=='0':
                    jar.pop(key,None)
                else:
                    jar[key] = m.coded_value
    status = re.search(r'Status: (\d+)',headers)
    code = int(status[1]) if status else 200
    print(label,code,len(raw),flush=True)
    assert code in (200,) and not res.stderr
    assert not re.search(r'PHP (?:Fatal|Warning|Deprecated|Notice)|Stack trace:',raw)
    if phase:
        assert 'PASS '+phase+' 8.'+v[1]+'.' in raw
    return html.unescape(headers+'\n'+raw)

import tarfile, hashlib, json
core,work=map(pathlib.Path,sys.argv[3:5])
manifest=core.parent/'hub/hub/manifests/addons.json'
assert hashlib.sha256(manifest.read_bytes()).hexdigest()=='3324479ba4aec40f133d4e8b0f4689674f9584d8a8229b778b116c8324280e4f'
rows={x['id']:x for x in json.loads(manifest.read_text())['addons']}
import socket, socketserver, threading, email, email.policy
assert socket.if_nameindex()==[(1,'lo')]
assert os.readlink('/proc/self/ns/net')!=os.readlink('/proc/1/ns/net')
payload={}
for name in ('newsletter_no_members','simplified_emails','better_mail',):
    src=work/'signed'/(name+'-10.x.tar')
    assert hashlib.sha256(src.read_bytes()).hexdigest()==rows[name]['sha256']
    dest=d/(name+'.tar')
    assert not dest.exists()
    dest.write_bytes(src.read_bytes())
    dest.chmod(0o400)
    os.chown(dest,root.stat().st_uid,root.stat().st_gid)
    with tarfile.open(src) as archive:
        for member in archive:
            if member.name=='addon.inf': continue
            path=root/member.name
            assert member.isfile() and path.resolve().is_relative_to(root) and not path.exists(),member.name
            payload[path]=archive.extractfile(member).read()
    request(name,phase=name)
messages=[]
class Sink(socketserver.StreamRequestHandler):
    def handle(self):
        self.connection.settimeout(100)
        self.wfile.write(b'220 local.invalid SMTP\r\n')
        rcpts=[]
        while line:=self.rfile.readline():
            cmd=line.split()[0].upper()

            if cmd==b'QUIT':
                self.wfile.write(b'221 bye\r\n')
                return
            if cmd==b'MAIL': rcpts=[]
            if cmd==b'RCPT': rcpts.append(line.split(b'<')[1].split(b'>')[0].decode())
            if cmd==b'DATA':
                self.wfile.write(b'354 proceed\r\n')
                raw=[]
                while part:=self.rfile.readline():

                    if part==b'QUIT\r\n':
                        self.wfile.write(b'221 bye\r\n')
                        return
                    if part==b'.\r\n': break
                    raw.append(part[1:] if part.startswith(b'..') else part)
                messages.append((rcpts,b''.join(raw)))
            self.wfile.write(b'250 local.invalid\r\n')
with socketserver.ThreadingTCPServer(('127.0.0.1',25252),Sink) as server:
    server.daemon_threads=True
    threading.Thread(target=server.serve_forever,daemon=True).start()

    for phase in ['seed','daily','again','backlog','repeat','render','confirm']:
        query='page=start&backlog=1' if phase in ('backlog','repeat') else 'page=start'
        request(phase,query=query,phase=phase)
        assert len(messages)=={'render':1,'confirm':2}.get(phase,0),len(messages)
    for (recipients,raw),name in zip(messages,['reader','confirm']):
        assert recipients==[name+'@fresh.invalid']
        m=email.message_from_bytes(raw,policy=email.policy.default)
        rich=m.get_body(('html',)).get_content()
        plain=m.get_body(('plain',)).get_content()
        assert 'class="email_body"' in rich and plain.strip()
        if name=='reader':
            assert 'W15Body' in rich and plain.strip()=='**W15Body**' and 'W15 café' in m['subject']
        else:
            for part in [rich,plain]:
                assert 'confirm' in part
                assert any(hashlib.sha256(code.encode()).hexdigest()==(d/'confirmation.sha').read_text() for code in re.findall('[0-9]+',part))
    server.shutdown()
for path,data in payload.items(): assert path.read_bytes()==data,path.name
print('verified',len(payload))
