"""Disposable private copies only. No public routes or forwarded browser credentials."""
import pathlib, re, shutil, subprocess, sys, tarfile
P=pathlib.Path
d,v,core=P(sys.argv[1]),sys.argv[2],P(sys.argv[3])
root=d/'site'
assert d.name.startswith('unslider229-'+v+'-') and (d/'db.sock').is_socket() and (d/'disabled').is_dir()
assert (d/(v+'.sock')).is_socket() and sys.flags.optimize==0
def copy(src,dst):
    assert not dst.is_symlink()
    shutil.copyfile(src,dst)
    shutil.chown(dst,'composr','composr')
def get(script,query='',phase=''):
    env=dict(SCRIPT_FILENAME=str(root/script),SCRIPT_NAME='/'+script,DOCUMENT_ROOT=str(root),
             SERVER_NAME='fresh.invalid',HTTP_HOST='fresh.invalid',SERVER_PORT='80',W15_PHASE=phase,
             REMOTE_ADDR='127.0.0.1',SERVER_PROTOCOL='HTTP/1.1',REDIRECT_STATUS='200',
             REQUEST_METHOD='GET',REQUEST_URI='/'+script+'?'+query,QUERY_STRING=query)
    res=subprocess.run(['/bin/cgi-fcgi','-bind','-connect',str(d/(v+'.sock'))],input=b'',env=env,capture_output=True,timeout=100,check=True)
    h,_,body=res.stdout.partition(b'\r\n\r\n')
    print(v,phase or script,len(body),body.strip()[:128] if phase else re.findall(b'<title>(.*?)</title>',body)[:1],res.stderr[:90])
    assert not res.stderr and (b'Status:' not in h or b'Status: 200' in h),h[:55]
    assert not re.search(rb'PHP (Fatal|Warning|Deprecated|Notice)|Stack trace:',body)
    if phase: assert ('PASS '+phase+' 8.'+v[1]+'.').encode() in body
    return body
def fixture(phase): get('probe229.php',phase=phase)
copy(core/'docs/extended/probes/unslider-package.php',root/'probe229.php')
archive=d/'unslider.tar'
if not (root/'sources_custom/blocks/main_unslider.php').exists():
    copy(P('out'+v)/'unslider-10.x.tar',archive)
    fixture('unslider')
with tarfile.open(archive) as tar:
    files=[m for m in tar if m.name!='addon.inf']
    assert len(files)==17,len(files)
    for item in files:
        assert item.isfile() and (root/item.name).read_bytes()==tar.extractfile(item).read(),item.name
fixture('stock')
print('PASS',v,'17 files and six samples')
