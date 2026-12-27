"""Private FastCGI acceptance only. Run from the disposable parent with loopback networking."""
import base64, hashlib, http.server, json, pathlib, re, secrets, ssl, subprocess, sys, threading
d = pathlib.Path.cwd()
if not __debug__ or len(sys.argv) < 2 or not set(sys.argv[1:]) <= {'82','83','84','85'}:
    raise SystemExit('Run with assertions enabled and specify PHP socket versions')
assert d.name.startswith('fresh-rg200.') and (d/'db.sock').is_socket()
assert (d/'site/_config.php').is_file() and (d/'probe.php').is_file()
batch = secrets.token_hex(4)
requests = []
png = base64.b64decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=')
class Handler(http.server.BaseHTTPRequestHandler):
    def do_GET(self):
        assert self.headers['Host']=='images.invalid' and not self.headers.get('Cookie') and not self.headers.get('Authorization')
        requests.append(self.path)
        self.send_response(200)
        self.send_header('Content-Type','image/png')
        self.send_header('Content-Length',str(len(png)))
        self.end_headers()
        self.wfile.write(png)
    def log_message(self,*args):
        pass
if not (d/'cert.pem').exists():
    subprocess.run(['openssl','req','-new','-newkey','rsa:2048','-nodes','-x509','-days','1','-subj','/CN=images.invalid','-addext','subjectAltName=DNS:images.invalid','-keyout','key.pem','-out','cert.pem'],check=True,stderr=subprocess.DEVNULL)
ctx=ssl.SSLContext(ssl.PROTOCOL_TLS_SERVER)
ctx.load_cert_chain('cert.pem','key.pem')
server=http.server.HTTPServer(('127.0.0.1',0),Handler)
server.socket=ctx.wrap_socket(server.socket,server_side=True)
threading.Thread(target=server.serve_forever,daemon=True).start()
def sql(statement):
    return subprocess.check_output(['mariadb','--no-defaults','-S',str(d/'db.sock'),'-ufixture','-NB','fresh_rehearsal','-e',statement]).decode().strip()
assert sql('SELECT @@datadir,@@skip_networking')==str(d/'db')+'/\t1'
def witness():
    names=['cms_f_posts','cms_f_members','cms_f_groups','cms_f_group_members','cms_addons','cms_addons_files']
    return {n:hashlib.sha256(sql('SELECT * FROM '+n+' ORDER BY 1,2').encode()).hexdigest() for n in names}
def call(act,key=''):
    env=dict(SCRIPT_FILENAME=str(d/'probe.php'),SCRIPT_NAME='/probe.php',DOCUMENT_ROOT=str(d/'site'),SERVER_NAME='fresh.invalid',HTTP_HOST='fresh.invalid',SERVER_PORT='80',REMOTE_ADDR='127.0.0.1',SERVER_PROTOCOL='HTTP/1.1',REDIRECT_STATUS='200',REQUEST_METHOD='GET',REQUEST_URI='/probe.php',QUERY_STRING='',RG200=act,RGKEY=key,RGBATCH=batch,RGPORT=str(server.server_port))
    r=subprocess.run(['/bin/cgi-fcgi','-bind','-connect',str(d/(v+'.sock'))],input=b'',env=env,capture_output=True,timeout=90)
    m=re.search(rb'RG200 (\[.*\])',r.stdout)
    print(v,act,len(requests),m[1][:380] if m else 'NO MARKER',flush=True)
    if not m or r.stderr or r.returncode or json.loads(m[1])[1]!='pass' or b'Status: 5' in r.stdout:
        (d/(name+'.failure')).write_bytes(r.stdout+r.stderr)
        raise RuntimeError('FastCGI '+act)
for v in sys.argv[1:]:
    requests.clear()
    name='rg200_'+batch+'_'+v
    print(name,flush=True)
    journal=d/name
    journal.mkdir(0o700)
    dest=d/'site/uploads/website_specific'/name
    table='cms_'+name
    source='https://images.invalid/a.png?x=1&y=2'
    before='Café ' + source + ' [img]' + source + '[/img] <img src="'+source.replace('&','&amp;')+'"> <img src="https://images.invalid/b.png">'
    path='http://fresh.invalid/uploads/website_specific/'+name+'/101/'
    after='Café ' + source + ' [img]' +path+'a.png[/img] <img src="'+path+'a.png"> <img src="'+path+'b.png">'
    sql('CREATE TABLE '+table+' (id INT PRIMARY KEY,active INT,body TEXT) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4; INSERT INTO '+table+' VALUES '+','.join('(%d,1,%s)'%(i,("0x"+before.encode().hex()) if i in (101,104) else 'NULL') for i in range(1,107)))
    def verify(body):
        assert sql('SELECT id,HEX(body) FROM '+table+' WHERE body IS NOT NULL ORDER BY id')=='101\t'+body.encode().hex().upper()+'\n104\t'+before.encode().hex().upper()
        assert sql('SELECT COUNT(*) FROM '+table)=='106'
    prior=witness()
    call('plan')
    verify(before)
    assert not requests and not dest.exists() and not list(journal.iterdir())
    call('linked' if v in ('82','84') else 'updated')
    key,=list(journal.iterdir())
    verify(before if v in ('82','84') else after)
    call('resume',key.name)
    verify(after)
    call('replay')
    call('resume',key.name)
    verify(after)
    assert sorted(requests)==['/a.png?x=1&y=2','/b.png']
    if v in ('82','85'):
        call('restored',key.name)
        call('finish',key.name)
        call('rollback',key.name)
        verify(before)
    else:
        sql("UPDATE "+table+" SET body='editor' WHERE id=101")
        call('conflict',key.name)
        verify('editor')
    assert len(requests)==2 and all((dest/'101'/f).read_bytes()==png for f in ('a.png','b.png'))
    assert witness()==prior
    assert sorted(p.name for p in (dest/'101').iterdir())==['a.png','b.png']
    assert list(journal.iterdir())==[key]
    assert [p.name for p in key.iterdir()]==['state.json']
    print('PASS',name,'six CMS tables unchanged',flush=True)
server.shutdown()
