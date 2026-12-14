"""Test the private fixture only, with separate FastCGI requests and an in-memory cookie jar."""
import html, os, pathlib, re, runpy, secrets, subprocess, sys, urllib.parse
from http.cookies import SimpleCookie
from html.parser import HTMLParser
d = pathlib.Path(sys.argv[1])
v = sys.argv[2]
root = d/'site'
assert d.name.startswith('mail31-'+v+'-') and (d/'db.sock').is_socket()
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
assert hashlib.sha256(manifest.read_bytes()).hexdigest()=='3a366e16d4a4135397382c19ba9d2cc81bb28b4f1fa1e3a68263bc0992ba8303'
rows={x['id']:x for x in json.loads(manifest.read_text())['addons']}
import socket, socketserver, threading, email, email.policy
assert socket.if_nameindex()==[(1,'lo')]
assert os.readlink('/proc/self/ns/net')!=os.readlink('/proc/1/ns/net')
payload={}
for name in ('cloudinary','better_mail'):
    src=work/'signed'/(name+'-10.x.tar')
    assert hashlib.sha256(src.read_bytes()).hexdigest()==rows[name]['sha256']
    if name=='better_mail':
        candidate=work/'policy/tars'/src.name
        with tarfile.open(src) as old, tarfile.open(candidate) as new:
            assert set(old.getnames())==set(new.getnames())
            changed={p for p in old.getnames() if p!='addon.inf' and old.extractfile(p).read()!=new.extractfile(p).read()}
            assert changed=={'sources_custom/mail.php','sources_custom/swift_mailer/lib/classes/Swift/Mime/ContentEncoder/Base64ContentEncoder.php'}
            for p in changed: assert new.extractfile(p).read()==(work/'policy/pinned'/p).read_bytes()
        src=candidate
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
for path,data in payload.items(): assert path.read_bytes()==data,path.name
print('payloads',len(payload),flush=True)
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
    for phase in ['disabled','html','banned','mixed','external']:
        start=len(messages)
        request(phase,phase=phase)
        copies=messages[start:]
        print(phase,len(copies),flush=True)
        if phase in ('disabled','banned'):
            assert not copies
            continue
        assert len(copies)==2
        assert sorted(x for r,_ in copies for x in r)==['bcc@fresh.invalid','cc@fresh.invalid','recipient@fresh.invalid']
        for i,(recipients,raw) in enumerate(copies):
            pathlib.Path(f'{phase}-{i}.eml').write_bytes(raw)
            m=email.message_from_bytes(raw,policy=email.policy.default)
            assert m['subject'].endswith('W15 '+phase+' café') and 'recipient@fresh.invalid' in m['Require-Recipient-Valid-Since']
            if 'recipient@fresh.invalid' in recipients: assert 'Bcc' not in m
            assert 'W15Body' in m.get_body(('html',)).get_content()
            if phase!='html': assert 'W15Body' in m.get_body(('plain',)).get_content()
            if phase=='mixed':
                expected={f'file{size}.txt':b'X'*size for size in (0,8192,8193,8194)}
                expected['mail.txt']=b'W15 attachment\n'
                actual={a.get_filename():a.get_payload(decode=True) for a in m.walk() if a.get_filename() in expected}
                assert actual==expected,{k:len(v) for k,v in actual.items()}
    assert not (d/'diagnostics').exists()
    server.shutdown()
print('verified',len(messages))
