"""Private network-isolated W04 clones only, never a configured web root."""
import concurrent.futures, hashlib, os, pathlib, subprocess, sys, time
P=pathlib.Path
d,v,core=P(sys.argv[1]),sys.argv[2],P(sys.argv[3])
root=d/'site'
assert d.name.startswith('disastr263-'+v+'-') and (d/'db.sock').is_socket()
hooks=root/'sources/hooks/systems/cron'
assert (d/'disabled').is_dir() and not (root/'sources_custom/hooks/systems/cron').exists()
def sql(query):
    return subprocess.check_output(['mariadb','--no-defaults','--socket='+str(d/'db.sock'),'-Nse',query,'fresh'],text=True).strip()
assert sql('SELECT @@datadir')==str(d)+'/db/' and sql('SELECT @@skip_networking')=='1'
import html, re, urllib.parse
assert sql("SELECT id FROM cms_f_members WHERE m_username='W03Member'")=='4'
for name in P('files').read_text().splitlines():
    if '/cron/' in name: continue
    dest=root/name
    dest.parent.mkdir(parents=True,exist_ok=True)
    dest.write_bytes((P('overlay')/name).read_bytes())
    dest.chmod(0o644)
    for parent in dest.parents:
        if parent==root: break
        if parent.stat().st_uid==0: parent.chmod(0o755)
wrapper="""<?php
$dir=dirname(__DIR__);
if (PHP_SAPI!=='fpm-fcgi'||!isset($_SERVER['TEST263'])||ini_get('mysqli.default_socket')!==$dir.'/db.sock'||ini_get('sendmail_path')!=='/bin/false')exit('guard');
chdir(__DIR__);
$FILE_BASE=__DIR__;
$RELATIVE_PATH='';
$EXTERNAL_CALL=true;
$CSRF_TOKENS=true;
require __DIR__.'/sources/global.php';
$MEMBER_CACHED=4;
if ($FORUM_DRIVER->get_username(4)!=='W03Member'||has_privilege(4,'give_points_self')) exit('actor');
require_code('points');
if ($_SERVER['TEST263']==='setup') {
 if (!$SITE_DB->table_exists('diseases')) {
  require __DIR__.'/adminzone/pages/modules_custom/admin_disastr.php';
  (new Module_admin_disastr())->install();
 }
 $FORUM_DRIVER->set_custom_field(4,'points_gained_given','1500');
 echo 'READY263'; exit;
}
if ($_SERVER['TEST263']==='balance') {echo 'BAL263='.available_points(4);exit;}
require __DIR__.'/site/pages/modules/pointstore.php';
$out=(new Module_pointstore())->run();
echo 'RESULT263'.$out->evaluate();
"""
(root/'fixture263.php').write_text(wrapper)
(root/"fixture263.php").chmod(0o644)
def req(mode,post=None):
    script='fixture263.php'
    query='page=pointstore&id=disastr&type='+mode+'&disease=1'
    data=urllib.parse.urlencode(post or {}).encode()
    env=dict(SCRIPT_FILENAME=str(root/script),SCRIPT_NAME='/'+script,DOCUMENT_ROOT=str(root),
        SERVER_NAME='fresh.invalid',HTTP_HOST='fresh.invalid',SERVER_PORT='80',TEST263=mode,
        REMOTE_ADDR='127.0.0.1',SERVER_PROTOCOL='HTTP/1.1',REDIRECT_STATUS='200',
        CONTENT_TYPE='application/x-www-form-urlencoded',CONTENT_LENGTH=str(len(data)),REQUEST_METHOD='POST' if data else 'GET',REQUEST_URI='/'+script+'?'+query,QUERY_STRING=query)
    res=subprocess.run(['/bin/cgi-fcgi','-bind','-connect',str(d/(v+'.sock'))],input=data,env=env,capture_output=True,timeout=22,check=True)
    head,_,body=res.stdout.decode(errors='replace').partition('\r\n\r\n')
    if 'RESULT263' not in body and mode in ('confirm','setup','balance') and 'READY263' not in body and 'BAL263' not in body:
        print(re.sub(r'\s+',' ',re.sub('<[^>]*>', '',body))[:240],res.stderr[:120])
    return body
assert 'READY263' in req('setup')
def balance(): return int(req('balance').split('BAL263=')[1].split('<')[0])
def state(): return sql('SELECT sick,cure,immunisation FROM cms_members_diseases WHERE disease_id=1 AND member_id=4')
def charges(): return sql('SELECT amount FROM cms_chargelog WHERE member_id=4 ORDER BY amount')
def snapshot(): return balance(),state(),charges()
assert not charges() and not state()
before=snapshot()
print(v,before)
assert before[0]>=150
def form():
    body=req('confirm')
    fields={k:html.unescape(val) for k,val in re.findall(r'name="(csrf_token|disease|disastr_quote)"[^>]*value="([^"]*)"',body)}
    assert len(fields)==3, list(fields)
    return fields
f=form()
req('action_done')
req('action_done',{k:val for k,val in f.items() if k!='csrf_token'})
assert snapshot()==before
sql('UPDATE cms_diseases SET enabled=0 WHERE id=1')
req('action_done',f)
assert snapshot()==before
sql('UPDATE cms_diseases SET enabled=1, immunisation_price=51 WHERE id=1')
req('action_done',f)
assert snapshot()==before
sql('UPDATE cms_diseases SET immunisation_price=50 WHERE id=1')
assert snapshot()==before
req('action_done',f)
print(v,snapshot())
assert snapshot()==(before[0]-50,'0\t0\t1','50')
req('action_done',f)
assert snapshot()==(before[0]-50,'0\t0\t1','50')
sql('UPDATE cms_members_diseases SET sick=1, immunisation=0 WHERE member_id=4 AND disease_id=1')
f=form()
req('action_done',f)
assert snapshot()==(before[0]-150,'0\t1\t0','50\n100')
req('action_done',f)
assert snapshot()==(before[0]-150,'0\t1\t0','50\n100')
print(v,'PASS')
