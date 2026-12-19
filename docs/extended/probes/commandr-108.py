"""Private #108 CGI checks. Run from a stopped #65 clone with its own socket server started."""
from pathlib import Path
import os, re, subprocess as sp, sys

d = Path.cwd()
site = d / 'site'
sock = d / 'private.sock'
if not __debug__ or os.getuid() == 0:
    raise RuntimeError('Use an unprivileged private fixture with assertions enabled')
assert d.parent == Path('/tmp') and d.name.startswith('commandr108.') and not d.stat().st_mode & 0o077
assert sock.is_socket() and not any(p.is_symlink() for p in d.rglob('*'))
assert sp.check_output(['mariadb', '--no-defaults', '--socket='+str(sock), '-NB', 'cms193', '-e',
                        'SELECT @@datadir,@@skip_networking']).decode().strip() == str(d/'db')+'/\t1'
assert not (site/'install.php').exists()
config = (site/'_config.php').read_text()
assert all(s in config for s in ["'cms193'", "'c193_'", "'localhost'"])
assert sys.argv[1] in ('stock', 'fixed')
runner = d / 'check108.php'
runner.write_text(r"""<?php
if (PHP_SAPI !== 'cgi-fcgi' || getenv('TEST108') !== 'private') exit;
$FILE_BASE=__DIR__.'/site';
chdir($FILE_BASE);
$RELATIVE_PATH='';
require $FILE_BASE.'/sources/global.php';
require_code('commandr');
$mode=getenv('CASE108');
if ($mode==='small') {
    $shell = new Virtual_shell(':$sample108="normal"; echo "saved";');
} elseif ($mode==='read') {
    $shell = new Virtual_shell(':echo $sample108 ?? "empty";');
} elseif ($mode==='large') {
    $shell = new Virtual_shell(':$sample108=str_repeat("x",1700); $GLOBALS["REQUIRED_CODE"][str_repeat("c",1700)]=true; $GLOBALS["LANGS_REQUESTED"][str_repeat("l",1700)]=true; echo "large";');
} else {
    $values = array('test'=>str_repeat(chr(255), 36));
    if ($mode==='pending') cms_setcookie('test_other',str_repeat('p',2000),true);
    $code = array('commandr');
    $lang = array('global');
    if ($mode==='code') $code[]=str_repeat('c',3100);
    if ($mode==='lang') $lang[]=str_repeat('l',3100);
    if ($mode==='vars') $values['more']=str_repeat('x',3100);
    commandr_save_state($values, $code, $lang);
    echo 'OK108-direct';
    exit;
}
echo 'OK108-'.$shell->return_output()[STREAM_STDOUT];
""")
names = {'commandr_state', 'commandr_state_lang', 'commandr_state_code'}

def call(mode, jar, expect):
    env = dict(TEST108='private', CASE108=mode, SCRIPT_FILENAME=str(runner), DOCUMENT_ROOT=str(site),
               SCRIPT_NAME='/index.php', REQUEST_URI='/index.php?page=start', QUERY_STRING='page=start',
               SERVER_NAME='localhost', HTTP_HOST='localhost', SERVER_PORT='80', SERVER_PROTOCOL='HTTP/1.1',
               REMOTE_ADDR='127.0.0.1', SERVER_ADDR='127.0.0.1', REQUEST_METHOD='GET', REDIRECT_STATUS='200',
               HTTP_COOKIE='; '.join(k+'='+v for k,v in jar.items()), HTTP_USER_AGENT='private108', PATH='/usr/bin:/bin')
    cmd = ['/opt/remi/php'+version+'/root/usr/bin/php-cgi']
    for setting in ['mysqli.default_socket='+str(sock), 'pdo_mysql.default_socket='+str(sock),
                    'sendmail_path=/bin/false','display_errors=1','allow_url_fopen=0','memory_limit=512M']:
        cmd.extend(['-d',setting])
    r = sp.run(cmd, env=env, cwd=site, capture_output=True, timeout=60)
    headers, _, body = r.stdout.partition(b'\r\n\r\n')
    assert not r.returncode and not r.stderr and b'OK108-'+expect.encode() in body, (mode,len(body),len(r.stderr))
    assert not re.search(rb'(Warning:|Deprecated:|Fatal error|Stack trace:)',body)
    global additional
    additional = sum(len(p)+2 for p in re.findall(rb'(?im)^Set-Cookie: ([^;\r\n]+)',headers) if p.split(b'=')[0].decode() not in names)
    result = dict(jar)
    deleted = set()
    for pair in re.findall(rb'(?im)^Set-Cookie: ([^;\r\n]+)',headers):
        key, val = pair.decode().split('=',1)
        assert key not in ('auth108','other108')
        if key in names:
            if val in ('deleted',''):
                result.pop(key,None)
                deleted.add(key)
            else:
                result[key] = val
    return result, deleted

def size(jar):
    return len('Cookie: '+'; '.join(k+'='+v for k,v in jar.items()))

for version in ['82','83','84','85']:
    base = {'auth108':'fixture','other108':'z'*2100}
    small,_ = call('small',base,'saved')
    assert set(small)==names|set(base)
    assert size(small)+additional<=4096 or sys.argv[1]=='stock'
    saved,_ = call('read',small,'empty' if sys.argv[1]=='stock' else 'normal')
    large,deleted = call('large',saved,'large')
    print(version,'large',size(large)+additional,len(deleted),flush=True)
    if sys.argv[1]=='stock':
        assert size(large)>8192
        continue
    assert large==base and deleted==names
    recovered,_=call('read',large,'empty')
    assert size(recovered)<=4096 and names<=set(recovered)
    direct,_=call('direct',{},'direct')
    assert set(direct)==names and '%2F' in direct['commandr_state']
    edge={'auth108':'x'*(4096-additional-size(direct)-len('; auth108='))}
    good,_=call('direct',edge,'direct')
    assert size(good)+additional==4096
    good['auth108']+='x'
    bad,expired=call('direct',good,'direct')
    assert expired==names and set(bad)=={'auth108'}
    for mode in ('vars','code','lang'):
        cleared,expired=call(mode,small,'direct')
        assert cleared==base and expired==names
    repeated=small
    import base64, urllib.parse
    for _ in range(5):
        repeated,_=call('read',repeated,'normal')
        assert repeated['commandr_state']==small['commandr_state']
        assert base64.b64decode(urllib.parse.unquote(repeated['commandr_state']))==b'a:1:{s:9:"sample108";s:6:"normal";}'
        assert names<=set(repeated) and size(repeated)+additional<=4096
    pending,_=call('pending',base,'direct')
    assert pending==base
    print(version,'PASS',flush=True)
