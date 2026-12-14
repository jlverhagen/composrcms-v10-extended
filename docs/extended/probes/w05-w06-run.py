"""W05/W06 private W03 installation and controlled fixture runner."""
import hashlib, runpy, os, subprocess, sys, re
from pathlib import Path
d, v, probes, core, work = Path(sys.argv[1]), sys.argv[2], Path(sys.argv[3]), Path(sys.argv[4]), Path(sys.argv[5])
root=d/'site'
assert d.name.startswith('fresh-roles-'+v+'-') and (d/'db.sock').is_socket()
sys.argv=[str(probes/'w03-roles.py'),str(d),v,str(probes/'w01-install.py'),str(core/'sources/permissions.php'),str(probes/'w03-fixture.php')]
env=runpy.run_path(sys.argv[0])
for name in ['sources/tickets.php','sources/addons2.php']:
    (root/name).write_bytes((core/name).read_bytes())
script=root/'media56.php'
assert not script.exists()
script.write_bytes((work/'fixture.php').read_bytes())
os.chown(script,root.stat().st_uid,root.stat().st_gid)
def call(phase,fmt='',mode=''):
    body=b''
    mime='application/x-www-form-urlencoded'
    if phase=='upload':
        mime='multipart/form-data; boundary=W06Sep'
        typ='jpeg' if fmt=='jpg' else fmt
        body=(f'--W06Sep\r\nContent-Disposition: form-data; name="asset"; filename="pattern.{fmt}"\r\nContent-Type: image/{typ}\r\n\r\n'.encode()
              +Path('pattern.'+fmt).read_bytes()+b'\r\n--W06Sep--\r\n')
    config=dict(SCRIPT_FILENAME=str(script),SCRIPT_NAME='/media56.php',DOCUMENT_ROOT=str(root),
        SERVER_NAME='fresh.invalid',HTTP_HOST='fresh.invalid',SERVER_PORT='80',REMOTE_ADDR='127.0.0.1',
        SERVER_PROTOCOL='HTTP/1.1',REDIRECT_STATUS='200',REQUEST_METHOD='POST' if body else 'GET',
        REQUEST_URI='/media56.php?page=start',QUERY_STRING='page=start',CONTENT_TYPE=mime,CONTENT_LENGTH=str(len(body)),
        W56_HASH=hashlib.sha256(Path('pattern.'+fmt).read_bytes()).hexdigest() if body else '',W56_PHASE=phase,W56_FORMAT=fmt,W56_MODE=mode,HTTP_COOKIE='; '.join(k+'='+s for k,s in env['jar'].items()))
    res=subprocess.run(['/bin/cgi-fcgi','-bind','-connect',str(d/(v+'.sock'))],env=config,input=body,capture_output=True,timeout=100,check=True)
    headers,_,data=res.stdout.partition(b'\r\n\r\n')
    label=phase+fmt+mode
    Path(label+'.out').write_bytes(res.stdout)
    Path(label+'.err').write_bytes(res.stderr)
    assert not res.stderr and b'Status: 5' not in headers,label
    if phase=='download':
        assert b'Content-Type: image/' in headers or b'Content-type: image/' in headers,label
        Path(fmt+'-'+mode+'.bin').write_bytes(data)
    else:
        assert ('PASS '+phase+' 8.'+v[1]+'.').encode() in data,label
    return data

def view(stage,rev):
    for key,zone,query in [('page','','page=wfive'+v),('article','site/','page=news&type=view&id='+slug)]:
        s=env['request'](stage+'-'+key,query,zone=zone)
        token='Fixture'+v+rev
        assert token in s and 'café Ω' in s,key
        assert re.search(r'<strong\b[^>]*>\s*<em\b[^>]*>'+token+r' café Ω</em>\s*</strong>',s),key
        if rev=='R2':
            assert 'Fixture'+v+'R1' not in s,key
        if key=='page':
            assert 'Tempcode=42' in s,key

def content():
    global slug
    news,slug=re.search(r'ARTICLE (\d+) ([a-z0-9-]+)',call('create').decode()).groups()
    print('news',news,flush=True)
    view('initial','R1')
    second,slug=re.search(r'ARTICLE (\d+) ([a-z0-9-]+)',call('edit').decode()).groups()
    assert second==news
    view('edited','R2')
    call('clear')
    view('clean','R2')
    view('warm','R2')
    print('W05 PASS',v,flush=True)

def images():
    for fmt in ('png','jpg','gif'):
        hashes=dict(re.findall(rb'SHA (\w+) ([a-f0-9]{64})',call('upload',fmt)))
        for mode in ('original','box','crop','small'):
            assert hashlib.sha256(call('download',fmt,mode)).hexdigest().encode()==hashes[mode.encode()]
    print('W06 downloaded',v,flush=True)

failed=False
for test in [content,images]:
    try:
        test()
    except Exception:
        import traceback
        traceback.print_exc()
        failed=True
assert not failed
