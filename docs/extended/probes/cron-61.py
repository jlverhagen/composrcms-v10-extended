"""Private network-isolated W04 clones only, never a configured web root."""
import concurrent.futures, hashlib, os, pathlib, subprocess, sys, time
P=pathlib.Path
d,v,core=P(sys.argv[1]),sys.argv[2],P(sys.argv[3])
root=d/'site'
assert d.name.startswith('cron61-'+v+'-') and (d/'db.sock').is_socket()
hooks=root/'sources/hooks/systems/cron'
assert (d/'disabled').is_dir() and not (root/'sources_custom/hooks/systems/cron').exists()
def sql(query):
    return subprocess.check_output(['mariadb','--no-defaults','--socket='+str(d/'db.sock'),'-Nse',query,'fresh'],text=True).strip()
assert sql('SELECT @@datadir')==str(d)+'/db/' and sql('SELECT @@skip_networking')=='1'
src=root/'sources/misc_scripts.php'
original=(core/'sources/misc_scripts.php').read_bytes()
assert hashlib.sha256(original).hexdigest()=='0f46b422c04c19881824030b6af5c5056a847ac15318411d44fb8898fd346307'
def install(path,data):
    path.write_bytes(data)
    os.chown(path,root.stat().st_uid,root.stat().st_gid)
install(src,original)
hook="""<?php
if (PHP_SAPI!=='fpm-fcgi' || !isset($_SERVER['TEST61'])) exit;
class Hook_cron_NAME {
    public function run() {
        $dir=dirname(get_file_base());
        file_put_contents($dir.'/calls61',"NAME ".($_SERVER['TEST61'])."\\n",FILE_APPEND|LOCK_EX);
        if ('NAME'!=='a61') return;
        switch ($_SERVER['TEST61']) {
            case 'throw': throw new RuntimeException('controlled cron fixture');
            case 'error': throw new Error('controlled cron error');
            case 'exit': exit('INTERRUPTED');
            case 'hold':
                for($i=0;$i<250 && !is_file($dir.'/release61');$i++) usleep(40000);
                if(!is_file($dir.'/release61')) throw new RuntimeException('hold timeout');
        }
    }
}
"""
for name in ('a61','b61'):
    install(hooks/(name+'.php'),hook.replace('NAME',name).encode())
assert sorted(f.name for f in hooks.glob('*.php'))==['a61.php','b61.php']
wrapper="""<?php
$dir=dirname(__DIR__);
if (PHP_SAPI!=='fpm-fcgi'||!isset($_SERVER['TEST61'])||ini_get('mysqli.default_socket')!==$dir.'/db.sock'||ini_get('sendmail_path')!=='/bin/false')exit('guard');
chdir(__DIR__);
$FILE_BASE=__DIR__;
$RELATIVE_PATH='';
$EXTERNAL_CALL=true;
require __DIR__.'/sources/global.php';
require_code('misc_scripts');
if (count(find_all_hooks('systems','cron'))!==2 || $GLOBALS['DEV_MODE'] || !empty($GLOBALS['SITE_INFO']['custom_share_domain'])) exit('hooks');
try {
 cron_bridge_script(__FILE__);
 echo 'RETURNED';
} catch(Throwable $e) {
 echo 'CAUGHT '.get_class($e).' '.$e->getMessage();
}
"""
install(root/'fixture61.php',wrapper.encode())
calls=d/'calls61'
log=root/'data_custom/cron_log.txt'
def reset():
    sql("DELETE FROM cms_values_elective WHERE the_name IN ('cron_currently_running__a61','cron_currently_running__b61','last_cron_finished','last_cron_started')")
    install(calls,b'')
    install(log,b'')
def value(k='cron_currently_running__a61'):
    return sql("SELECT the_value FROM cms_values_elective WHERE the_name='"+k+"'")
def req(mode='ok',query='limit_hook=a61',direct=False):
    script='data/cron_bridge.php' if direct else 'fixture61.php'
    env=dict(SCRIPT_FILENAME=str(root/script),SCRIPT_NAME='/'+script,DOCUMENT_ROOT=str(root),
        SERVER_NAME='fresh.invalid',HTTP_HOST='fresh.invalid',SERVER_PORT='80',TEST61=mode,
        REMOTE_ADDR='127.0.0.1',SERVER_PROTOCOL='HTTP/1.1',REDIRECT_STATUS='200',
        REQUEST_METHOD='GET',REQUEST_URI='/'+script+'?'+query,QUERY_STRING=query)
    res=subprocess.run(['/bin/cgi-fcgi','-bind','-connect',str(d/(v+'.sock'))],env=env,capture_output=True,timeout=22,check=True)
    head,_,body=res.stdout.decode(errors='replace').partition('\r\n\r\n')
    if direct:
        assert 'Status: 500' in head, head.splitlines()[0][:25]
        print('direct',head.splitlines()[0][:25],len(body),len(res.stderr))
        return body
    assert not res.stderr and ('RETURNED' in body or 'CAUGHT' in body or 'INTERRUPTED' in body), (res.stderr[:100],body[:120])
    return body
reset()
assert 'CAUGHT RuntimeException' in req('throw') and value()=='1'
assert 'RETURNED' in req() and calls.read_text().count('a61')==1 and 'WAS LOCKED' in log.read_text()
print(v,'baseline reproduced')
reset()
candidate=P('candidate.php').read_bytes()
install(src,candidate)
assert 'CAUGHT RuntimeException controlled cron fixture' in req('throw',''),log.read_text()
assert calls.read_text().splitlines()==['a61 throw','b61 throw'] and value().startswith('failed:') and not value('last_cron_finished'),(calls.read_text(),value(),log.read_text())
assert 'RETURNED' in req() and len(calls.read_text().splitlines())==2 and not value('last_cron_finished')
assert 'CRON FAILED' in log.read_text() and 'CRON INCOMPLETE' in log.read_text()
sql("UPDATE cms_values_elective SET date_and_time=UNIX_TIMESTAMP()-301 WHERE the_name='cron_currently_running__a61'")
assert 'RETURNED' in req() and not value() and value('last_cron_finished')=='-'
print(v,'failure continuation cooldown recovery PASS')
reset()
assert 'CAUGHT Error controlled cron error' in req('error') and value().startswith('failed:')
assert 'RETURNED' in req('forced','limit_hook=a61&force=1') and not value()
reset()
assert 'INTERRUPTED' in req('exit') and len(value())==32
owner=value()
req()
assert calls.read_text().splitlines()==['a61 exit'] and value()==owner
sql("UPDATE cms_values_elective SET date_and_time=UNIX_TIMESTAMP()-18001 WHERE the_name='cron_currently_running__a61'")
req()
assert not value() and calls.read_text().splitlines()==['a61 exit','a61 ok']
print(v,'error force interruption expiry PASS')
for takeover in (False,True):
    reset()
    (d/'release61').unlink(missing_ok=True)
    with concurrent.futures.ThreadPoolExecutor(4) as pool:
        workers=[pool.submit(req,'hold') for _ in range(4)]
        try:
            for _ in range(150):
                if calls.stat().st_size and sum(w.done() for w in workers)>=3: break
                time.sleep(.04)
            assert calls.read_text().splitlines()==['a61 hold'],calls.read_text()
            owner=value()
            assert len(owner)==32
            req('nested','limit_hook=a61&force=1')
            assert value()==owner and calls.read_text().splitlines()==['a61 hold','a61 nested']
            if takeover:
                sql("UPDATE cms_values_elective SET the_value='replacement' WHERE the_name='cron_currently_running__a61'")
        finally:
            (d/'release61').touch()
        for w in workers:assert 'RETURNED' in w.result()
    assert value()==('replacement' if takeover else ''),value()
    assert log.read_text().count('WAS LOCKED')==3
print(v,'four workers, nested force and replacement PASS')
reset()
sql("INSERT INTO cms_values_elective(the_name,the_value,date_and_time) VALUES('cron_currently_running__a61','1',UNIX_TIMESTAMP())")
req()
assert value()=='1' and not calls.read_text()
sql("UPDATE cms_values_elective SET date_and_time=UNIX_TIMESTAMP()-18001 WHERE the_name='cron_currently_running__a61'")
req()
assert not value() and calls.read_text().splitlines()==['a61 ok']
reset()
log.unlink()
assert 'CAUGHT RuntimeException' in req('throw') and value().startswith('failed:')
assert 'RETURNED' in req() and len(calls.read_text().splitlines())==1
assert not log.exists()
reset()
sql("INSERT INTO cms_values_elective(the_name,the_value,date_and_time) VALUES('cron_currently_running__a61','failed:old',UNIX_TIMESTAMP()-301)")
(d/'release61').unlink(missing_ok=True)
with concurrent.futures.ThreadPoolExecutor(4) as pool:
    workers=[pool.submit(req,'hold') for _ in range(4)]
    try:
        for _ in range(150):
            if calls.stat().st_size and sum(w.done() for w in workers)>=3: break
            time.sleep(.04)
        assert calls.read_text().splitlines()==['a61 hold'] and len(value())==32
    finally:
        (d/'release61').touch()
    for w in workers:assert 'RETURNED' in w.result()
assert not value() and log.read_text().count('WAS LOCKED')==3
print(v,'no log and expired cooldown contention PASS')
reset()
req('throw',direct=True)
assert value().startswith('failed:') and 'FAILED a61 (RuntimeException)' in log.read_text()
assert not value('last_cron_finished')
print(v,'legacy and uncaught PASS')
