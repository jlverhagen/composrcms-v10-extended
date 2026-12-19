"""Private, unserved alpha.38 clone only. Uses the stopped synthetic fixture described in pointstore-193.md."""
import json,time,subprocess as sp,urllib.parse as up,re,sys,html
from pathlib import Path
d=Path.cwd()
site=d/'site'
def page(target,post=None,v='82',cookie='',snapshot=None):
 path,_,q=target.partition('?')
 b=up.urlencode(post or {}).encode()
 env=dict(PRIVATE_193='fixture',REDIRECT_STATUS='200',SERVER_PROTOCOL='HTTP/1.1',SERVER_NAME='localhost',HTTP_HOST='localhost',SERVER_PORT='80',REMOTE_ADDR='127.0.0.1',SERVER_ADDR='127.0.0.1',SCRIPT_NAME='/'+path,SCRIPT_FILENAME=str(site/path) if path.startswith(('adminzone/','data_custom/')) else str(d/'runner.php'),REQUEST_URI='/'+target,DOCUMENT_ROOT=str(site),QUERY_STRING=q,HTTP_USER_AGENT='Mozilla/5.0 private193',REQUEST_METHOD='POST' if b else 'GET',CONTENT_TYPE='application/x-www-form-urlencoded',CONTENT_LENGTH=str(len(b)),HTTP_COOKIE=cookie,PATH='/usr/bin:/bin')
 args=['/opt/remi/php'+v+'/root/usr/bin/php-cgi']
 for x in ['mysqli.default_socket='+str(d/'private.sock'),'sendmail_path=/bin/true','allow_url_fopen=0','memory_limit=512M','display_errors=1','disable_functions=fsockopen,pfsockopen,stream_socket_client']:
  args.extend(['-d',x])
 if snapshot:
  env['CASE_161']=snapshot
  args.extend(['-d','auto_prepend_file='+str(d/'snapshot.php')])
 r=sp.run(args,input=b,cwd=site,env=env,capture_output=True,timeout=150)
 return (r.stdout+r.stderr).decode(errors='replace')
def clean(s):
 return ' '.join(html.unescape(re.sub('<[^>]+>',' ',re.sub(r'(?is)<(script|style).*?</\1>','',s))).split())

if not __debug__: raise RuntimeError('Run with assertions enabled')
assert d.parent==Path('/tmp') and (d.stat().st_mode & 0o077)==0 and site.resolve()==site
assert d.name.startswith('health161.') and (d/'private.sock').is_socket()
assert sp.check_output(['mariadb','--no-defaults','--socket='+str(d/'private.sock'),'-NB','cms193','-e','SELECT @@datadir,@@skip_networking']).decode().strip()==str(d/'db')+'/\t1'
config=(site/'_config.php').read_text()
assert "'cms193'" in config and "'c193_'" in config and "'localhost'" in config
assert not (site/'install.php').exists()
assert not (d/'runner.php').is_symlink()
script=r"""<?php
if (PHP_SAPI !== 'cgi-fcgi' || getenv('SERVER_NAME') !== 'localhost' || getenv('PRIVATE_193') !== 'fixture') exit;
$FILE_BASE=__DIR__.'/site';chdir($FILE_BASE);
$RELATIVE_PATH='';
require $FILE_BASE.'/sources/global.php';
$mode=get_param_string('action193');
if ($mode==='session') {
    require_code('users_inactive_occasionals');
    create_session(2,1);
    exit;
}
if (get_member()!=2) exit('No fixture administrator');
if ($mode==='setup') {
    if (addon_installed('health_check', true)) exit('Already present');
    require_code('addons2');
    require_code('abstract_file_manager');
    require_code('version2');
    $_POST = array('uses_ftp'=>'0');
    install_addon('health_check.tar', null, true, true, __DIR__.'/hc.tar');
    echo 'INSTALL161';
    exit;
}
require_code('health_check');
$sections=find_health_check_categories_and_sections();
echo 'SECTIONS161'.json_encode(array(count($sections),array_keys($sections['Upkeep']),get_option('hc_cron_sections_to_run'),addon_installed('health_check', true))).'END161';
"""
(d/'runner.php').write_text(script)
def login(v):
 response=page('index.php?page=start&action193=session',v=v)
 cookies=re.findall('(?im)^Set-Cookie: ([^;]+)',response)
 return '; '.join(k+'='+v for k,v in dict(c.split('=',1) for c in cookies).items())
def normal(result):
 assert not re.search('PHP ERROR|Fatal error:|Critical error|PHP Warning: |Deprecated: |Stack trace:',result,re.I),clean(result)[250:580]
if sys.argv[1]=='setup':
 assert __import__('hashlib').sha256((d/'hc.tar').read_bytes()).hexdigest()=='3ca887548bfd05df4043400c8963d8352a39dfdc1d2c961372d35fae5163bf92'
 result=page('index.php?page=start&action193=setup',cookie=login('82'))
 normal(result)
 assert 'INSTALL161' in result,clean(result)[:230]
 print('installed')
elif sys.argv[1]=='check':
 # Each synthetic snapshot is built once. Only the CGI process sees its paths.
 (d/'snapshot.php').write_text("""<?php
$base = __DIR__ . '/case-' . getenv('CASE_161');
define('EXTENDED_BROWSER_CONFIG_PATH', $base . '/config');
define('EXTENDED_CATALOGUE_HIGH_WATER_PATH', $base . '/record');
""")
 build="""<?php
if (PHP_SAPI !== 'cli') exit(1);
$pair = sodium_crypto_sign_keypair();
$issued = time() - 120;
foreach (array('valid','expired','signature','rollback','key','unsupported') as $case) {
    $base = __DIR__ . '/case-' . $case;
    if (!is_dir($base)) mkdir($base, 0700);
    $raw = json_encode(array('schema_version'=>1, 'source_id'=>'sample', 'issued_at'=>$issued,
        'expires_at'=>time()+($case==='expired' ? -5 : 1800), 'addons'=>array()));
    $sig = sodium_crypto_sign_detached($case==='signature' ? 'different' : $raw, sodium_crypto_sign_secretkey($pair));
    file_put_contents($base.'/data', $raw);
    file_put_contents($base.'/sig', json_encode(array('algorithm'=>'Ed25519','key_id'=>'PRIVATE161','signature'=>base64_encode($sig))));
    file_put_contents($base.'/record', json_encode(array('version'=>1,'sources'=>array('sample'=>array(
        'issued_at'=>$case==='rollback' ? $issued+1 : $issued,'sha256'=>hash('sha256',$raw))))));
    $source = array('id'=>'sample','enabled'=>true,'manifest_path'=>$case==='unsupported' ? 'relative' : $base.'/data',
        'signature_path'=>$base.'/sig','trusted_keys'=>array('PRIVATE161'=>base64_encode(sodium_crypto_sign_publickey($pair))),
        'allowed_key_ids'=>$case==='key' ? array() : array('PRIVATE161'));
    file_put_contents($base.'/config',json_encode(array('schema_version'=>1,'sources'=>array($source))));
}
"""
 (d/'generate.php').write_text(build)
 sp.run(['/opt/remi/php82/root/usr/bin/php',str(d/'generate.php')],check=True)
 def snapshots():
  return {p:(p.read_bytes(),p.stat().st_mtime_ns) for p in d.glob('case-*/*')}
 baseline=snapshots()

 for v in ['82','83','84','85']:
  guest=page('data_custom/health_check.php',v=v)
  assert '403' in guest and guest.strip().endswith('Access denied.') and str(d) not in guest and 'Stack trace' not in guest,clean(guest)[:300]
  cookie=login(v)
  info=page('index.php?page=start&action193=discover',v=v,cookie=cookie)
  normal(info)
  n,sections,cron,installed=json.loads(re.search('SECTIONS161(.*?)END161',info)[1])
  assert installed and cron=='' and 'Signed addon catalogues' in sections and 'Extended updater' in sections,(sections,cron)
  admin=page('adminzone/index.php?page=admin_health_check',v=v,cookie=cookie)
  normal(admin)
  assert 'Signed addon catalogues' in admin and 'Extended updater' in admin,clean(admin)[:310]
  selection=','.join('Upkeep \\ '+x for x in sections if x.endswith(' version') or x in ('Signed addon catalogues','Extended updater'))
  report=page('data_custom/health_check.php?'+up.urlencode(dict(sections_to_run=selection,passes=1,skips=1,manual_checks=1)),v=v,cookie=cookie)
  normal(report)
  assert 'Extended 2026.12.1-alpha.38' in report and 'No local signed catalogue' in report and 'FAIL:' not in report and 'PASS:' in report,clean(report)[-470:]
  for case,expected in dict(valid='verified 0 entries',expired='expired',signature='invalid signature',rollback='rollback',key='verification key',unsupported='unsupported').items():
   signed=page('data_custom/health_check.php?'+up.urlencode(dict(sections_to_run='Upkeep \\ Signed addon catalogues',passes=1,skips=1)),v=v,cookie=cookie,snapshot=case)
   normal(signed)
   assert expected in signed and ('FAIL:' in signed)==(case!='valid') and 'PRIVATE161' not in signed and str(d) not in signed,(case,clean(signed)[-180:])
  assert baseline==snapshots()
  print(v,'six signed catalogue cases passed')
  print(v,n,len(sections),'guest 403, admin, discovery, offline report',report.count('PASS:'),report.count('SKIP:'))
