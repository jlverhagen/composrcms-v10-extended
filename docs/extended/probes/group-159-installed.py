"""Private disposable FPM copies only. Run from the private build directory."""
import concurrent.futures as futures
import pathlib, shutil, subprocess, sys, tarfile
P = pathlib.Path
d, v, core = P(sys.argv[1]), sys.argv[2], P(sys.argv[3])
site = d/'site'
assert d.name.startswith('group159-'+v+'-') and (d/'db.sock').is_socket() and (d/'disabled').is_dir()
assert (d/(v+'.sock')).is_socket() and not (d/'state.json').exists()
def copy(source, path):
    assert not path.is_symlink()
    shutil.copyfile(source, path)
    shutil.chown(path, 'composr', 'composr')
def request(phase):
    env = dict(SCRIPT_FILENAME=str(site/'check159.php'), SCRIPT_NAME='/check159.php', DOCUMENT_ROOT=str(site),
               SERVER_NAME='fresh.invalid', HTTP_HOST='fresh.invalid', SERVER_PORT='80', W15_PHASE=phase,
               REMOTE_ADDR='127.0.0.1', SERVER_PROTOCOL='HTTP/1.1', REDIRECT_STATUS='200',
               REQUEST_METHOD='GET', REQUEST_URI='/check159.php', QUERY_STRING='')
    res = subprocess.run(['/bin/cgi-fcgi','-bind','-connect',str(d/(v+'.sock'))],input=b'',env=env,
                         capture_output=True,timeout=120,check=True)
    h,_,body = res.stdout.partition(b'\r\n\r\n')
    print(v, phase, body.strip()[:180], res.stderr[:100], flush=True)
    assert ('PASS '+phase+' 8.'+v[1]+'.').encode() in body and not res.stderr
    assert b'Status:' not in h or b'Status: 200' in h
copy(core/'docs/extended/probes/group-159-installed.php',site/'check159.php')
copy(core/'sources/points2.php',site/'sources/points2.php')
copy(P('out'+v)/'group_points-10.x.tar',d/'group_points.tar')
request('group_points')
with tarfile.open(d/'group_points.tar') as archive:
    for member in archive:
        if member.name != 'addon.inf':
            assert member.isfile() and (site/member.name).read_bytes()==archive.extractfile(member).read(),member.name
hook = (site/'sources_custom/hooks/systems/cron/group_points.php').read_text()
prefix = """<?php namespace Group159; use RuntimeException;
function date($fmt,$time) {
    $day = ['leave'=>'02','rejoin'=>'03','check'=>'04'][$_SERVER['W15_PHASE']] ?? '01';
    return $fmt==='j' ? strval(intval($day)) : '202612'.$day;
}
"""
(d/'clock.php').write_text(prefix+hook[5:])
shutil.chown(d/'clock.php','composr','composr')
request('seed')
with futures.ThreadPoolExecutor(2) as pool:
    list(pool.map(request,['race','race']))
for phase in ('repeat','leave','rejoin','check','credits'):
    request(phase)
