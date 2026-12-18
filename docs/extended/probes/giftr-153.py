"""Private network-isolated W04 clones only, never a configured web root."""
import concurrent.futures, html, os, pathlib, re, subprocess, sys, urllib.parse
P=pathlib.Path
d,v,core=P(sys.argv[1]),sys.argv[2],P(sys.argv[3])
root=d/'site'
assert d.name.startswith('giftr153-'+v+'-') and (d/'db.sock').is_socket()
hooks=root/'sources/hooks/systems/cron'
assert (d/'disabled').is_dir() and not (root/'sources_custom/hooks/systems/cron').exists()
def sql(query):
    return subprocess.check_output(['mariadb','--no-defaults','--socket='+str(d/'db.sock'),'-Nse',query,'fresh'],text=True).strip()
assert sql('SELECT @@datadir')==str(d)+'/db/' and sql('SELECT @@skip_networking')=='1'
assert sql("SELECT id FROM cms_f_members WHERE m_username='W03Member'")=='4'
assert sql("SELECT id FROM cms_f_members WHERE m_username='W01Admin'")=='2'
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
if (PHP_SAPI!=='fpm-fcgi'||!isset($_SERVER['TEST153'])||ini_get('mysqli.default_socket')!==$dir.'/db.sock'||ini_get('sendmail_path')!=='/bin/false')exit('guard');
chdir(__DIR__);
$FILE_BASE=__DIR__;
$RELATIVE_PATH='';
$EXTERNAL_CALL=true;
$CSRF_TOKENS=true;
require __DIR__.'/sources/global.php';
$MEMBER_CACHED=4;
if ($FORUM_DRIVER->get_username(4)!=='W03Member'||has_privilege(4,'give_points_self')) exit('actor');
require_code('points');
if ($_SERVER['TEST153']==='setup') {
 if (!$SITE_DB->table_exists('giftr')) {
  require __DIR__.'/adminzone/pages/modules_custom/admin_giftr.php';
  (new Module_admin_giftr())->install();
 }
 $FORUM_DRIVER->set_custom_field(4,'points_gained_given','1500');
 echo 'READY153'; exit;
}
if ($_SERVER['TEST153']==='balance') {echo 'BAL153='.available_points(4);exit;}
require __DIR__.'/site/pages/modules/pointstore.php';
$out=(new Module_pointstore())->run();
echo 'RESULT153'.$out->evaluate();
"""
(root/'fixture153.php').write_text(wrapper)
(root/"fixture153.php").chmod(0o644)
def req(mode,post=None):
    script='fixture153.php'
    query='page=pointstore&id=giftr&type='+mode+('&gift=1' if mode=='action_done' else '')
    data=urllib.parse.urlencode(post or {}).encode()
    env=dict(SCRIPT_FILENAME=str(root/script),SCRIPT_NAME='/'+script,DOCUMENT_ROOT=str(root),
        SERVER_NAME='fresh.invalid',HTTP_HOST='fresh.invalid',SERVER_PORT='80',TEST153=mode,
        REMOTE_ADDR='127.0.0.1',SERVER_PROTOCOL='HTTP/1.1',REDIRECT_STATUS='200',
        CONTENT_TYPE='application/x-www-form-urlencoded',CONTENT_LENGTH=str(len(data)),REQUEST_METHOD='POST' if data else 'GET',REQUEST_URI='/'+script+'?'+query,QUERY_STRING=query)
    res=subprocess.run(['/bin/cgi-fcgi','-bind','-connect',str(d/(v+'.sock'))],input=data,env=env,capture_output=True,timeout=22,check=True)
    head,_,body=res.stdout.decode(errors='replace').partition('\r\n\r\n')
    if 'RESULT153' not in body and mode in ('setup','balance') and 'READY153' not in body and 'BAL153' not in body:
        print(re.sub(r'\s+',' ',re.sub('<[^>]*>', '',body))[:240],res.stderr[:120])
    return body
assert 'READY153' in req('setup')
def balance(): return int(req('balance').split('BAL153=')[1].split('<')[0])
def snapshot():
    return (balance(),sql('SELECT COUNT(*),COALESCE(SUM(amount),0) FROM cms_chargelog WHERE member_id=4'),
            sql('SELECT is_anonymous FROM cms_members_gifts WHERE to_member_id=2 AND from_member_id=4 ORDER BY id'))
def form(anon=0,price="10 points"):
    body=req('action_done')
    fields={k:html.unescape(val) for k,val in re.findall(r'name="(csrf_token|gift|giftr_quote)"[^>]*value="([^"]*)"',body)}
    assert len(fields)==3 and price in body, list(fields)
    return dict(fields,username='W01Admin',gift_message='Private test',anonymous=anon)
def post(fields):
    return req('action_done2',fields)
def pair(a,b):
    with concurrent.futures.ThreadPoolExecutor(2) as pool:
        list(pool.map(post,[a,b]))
before=snapshot()
print(v,before)
assert before[1:]==('0\t0','')
assert 'A Bouquet of Flowers' in req('action')
f=form()
req('action_done2')
post({k:val for k,val in f.items() if k!='csrf_token'})
assert snapshot()==before
for change in ['enabled=0','enabled=1,price=-10','price=11','price=2000000']:
    sql('UPDATE cms_giftr SET '+change+' WHERE id=1')
    post(f)
    assert snapshot()==before
    if change in ('enabled=0','enabled=1,price=-10'):
        assert 'A Bouquet of Flowers' not in req('action')
sql('UPDATE cms_giftr SET price=2000 WHERE id=1')
post(form(price='2,000 points'))
assert snapshot()==before
sql('UPDATE cms_giftr SET price=10 WHERE id=1')
pair(f,f)
print(v,'first',snapshot())
assert snapshot()==(before[0]-10,'1\t10','0')
post(f)
assert snapshot()==(before[0]-10,'1\t10','0')
a,b=form(1),form(1)
pair(a,b)
print(v,'second',snapshot())
assert snapshot()==(before[0]-20,'2\t20','0\n1')
post(a)
post(b)
assert snapshot()==(before[0]-20,'2\t20','0\n1')
assert sql("SELECT COUNT(*) FROM cms_values_elective WHERE the_name='giftr_sender_4' AND the_value LIKE 'busy%'")=='0'
sql("UPDATE cms_values_elective SET the_value='busy_fixture',date_and_time=UNIX_TIMESTAMP() WHERE the_name='giftr_sender_4'")
assert 'name="giftr_quote"' not in req('action_done')
sql("UPDATE cms_values_elective SET date_and_time=UNIX_TIMESTAMP()-360 WHERE the_name='giftr_sender_4'")
sql('UPDATE cms_giftr SET price=0 WHERE id=1')
fresh=form(price='0 points')
post(fresh)
post(fresh)
assert snapshot()==(before[0]-20,'3\t20','0\n1\n0')
assert sql("SELECT COUNT(*) FROM cms_values_elective WHERE the_name='giftr_sender_4' AND the_value LIKE 'busy%'")=='0'
print(v,'PASS')
