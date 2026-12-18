"""Private network-isolated W04 clones only, never a configured web root."""
import html, pathlib, re, subprocess, sys, urllib.parse
P=pathlib.Path
d,v,core=P(sys.argv[1]),sys.argv[2],P(sys.argv[3])
root=d/'site'
assert d.name.startswith('theme75-'+v+'-') and (d/'db.sock').is_socket()
hooks=root/'sources/hooks/systems/cron'
assert (d/'disabled').is_dir() and not (root/'sources_custom/hooks/systems/cron').exists()
def sql(query):
    return subprocess.check_output(['mariadb','--no-defaults','--socket='+str(d/'db.sock'),'-Nse',query,'fresh'],text=True).strip()
assert sql('SELECT @@datadir')==str(d)+'/db/' and sql('SELECT @@skip_networking')=='1'
assert sql("SELECT id FROM cms_f_members WHERE m_username='W03Member'")=='4'
assert sql("SELECT id FROM cms_f_members WHERE m_username='W01Admin'")=='2'
assert sql('SELECT m_primary_group FROM cms_f_members WHERE id=4')=='9'
assert sql('SELECT m_primary_group FROM cms_f_members WHERE id=1')=='1'
# In the fresh private clone only, keep the stock runtime default and expose
# exactly three synthetic non-default themes to the diagnostic page.
themes=root/'themes'
backup=d/'unused-themes'
backup.mkdir()
for item in list(themes.iterdir()):
    if item.is_dir() and item.name!='default':
        item.rename(backup/item.name)
names=['public75','staff75','private75']
for name in names:
    theme=themes/name
    theme.mkdir(mode=0o755)
    theme.chmod(0o755)
    for part in ['css_custom','templates_custom','images_custom']:
        (theme/part).mkdir()
        (theme/part).chmod(0o755)
    for path,data in [('theme.ini','title='+name+'\n'),('css_custom/test.css','.'+name+'marker {\n')]:
        (theme/path).write_text(data)
        (theme/path).chmod(0o644)
def install(path,data):
    path.write_bytes(data)
    path.chmod(0o644)
install(root/'pages/minimodules_custom/theme_debug.php',P('candidate.php').read_bytes())
wrapper="""<?php
$dir=dirname(__DIR__);
if (PHP_SAPI!=='fpm-fcgi'||!isset($_SERVER['TEST75'])||ini_get('mysqli.default_socket')!==$dir.'/db.sock'||ini_get('sendmail_path')!=='/bin/false')exit('guard');
chdir(__DIR__);
$FILE_BASE=__DIR__;
$RELATIVE_PATH='';
$EXTERNAL_CALL=true;
require __DIR__.'/sources/global.php';
$MEMBER_CACHED=intval($_SERVER['TEST75']);
if (!in_array($MEMBER_CACHED, [1,2,4], true) || $FORUM_DRIVER->get_guest_id()!==1) exit('actor');
require_code('permissions');
if (isset($_GET['keep_theme'])) {
    if (isset($_GET['keep_su'])) {
        require_code('users_inactive_occasionals');
        $MEMBER_CACHED=try_su_login($MEMBER_CACHED);
    }
    $USER_THEME_CACHE=null;
    echo 'RESOLVED75='.get_member().'/'.$FORUM_DRIVER->get_theme('');
    exit;
}
echo 'ACCESS75='.intval(has_actual_page_access(get_member(),'admin_themes')).';';
include __DIR__.'/pages/minimodules_custom/theme_debug.php';
echo 'END75';
"""
install(root/'fixture75.php',wrapper.encode())
def req(actor,query='page=theme_debug'):
    script='fixture75.php'
    env=dict(SCRIPT_FILENAME=str(root/script),SCRIPT_NAME='/'+script,DOCUMENT_ROOT=str(root),
        SERVER_NAME='fresh.invalid',HTTP_HOST='fresh.invalid',SERVER_PORT='80',TEST75=str(actor),
        REMOTE_ADDR='127.0.0.1',SERVER_PROTOCOL='HTTP/1.1',REDIRECT_STATUS='200',
        REQUEST_METHOD='GET',REQUEST_URI='/'+script+'?'+query,QUERY_STRING=query)
    res=subprocess.run(['/bin/cgi-fcgi','-bind','-connect',str(d/(v+'.sock'))],env=env,capture_output=True,timeout=25,check=True)
    head,_,body=res.stdout.decode(errors='replace').partition('\r\n\r\n')
    assert not res.stderr, res.stderr[:160]
    return body
tables=['cms_group_category_access','cms_member_category_access']
def snapshot():
    return tuple(sql('SELECT * FROM '+table+' ORDER BY 1,2,3') for table in tables)
assert not any(name in data for name in names for data in snapshot())
sql("INSERT INTO cms_group_category_access(module_the_name,category_name,group_id) VALUES ('theme','public75',1),('theme','public75',9)")
sql("INSERT INTO cms_member_category_access(module_the_name,category_name,member_id) VALUES ('theme','staff75',4)")
sql("CREATE TABLE writes75 (event_name varchar(80))")
for table in tables:
    for op in ['INSERT','UPDATE','DELETE']:
        event=table+op
        sql(f"CREATE TRIGGER {event} AFTER {op} ON {table} FOR EACH ROW INSERT INTO writes75 VALUES ('{event}')")
before=snapshot()
for actor in [1,4]:
    body=req(actor)
    assert 'ACCESS75=0;' in body and 'END75' not in body and all(n not in body for n in names), (actor,body[:120])
print(v,'ordinary member and guest denied')
def links(body):
    return [html.unescape(url) for url in re.findall(r'href="([^"]+)"',body) if 'keep_theme=' in url]
admin=req(2)
assert 'END75' in admin and all(n+'marker' in admin for n in names), re.sub(r'\s+',' ',re.sub('<[^>]*>','',admin))[:240]
urls=links(admin)
guest=[url for url in urls if 'keep_su=' in url]
assert len(urls)==16 and len(guest)==1 and 'keep_theme=public75' in guest[0], (len(urls),guest)
assert 'RESOLVED75=1/public75' in req(2,urllib.parse.urlsplit(guest[0]).query)
assert 'RESOLVED75=1/default' in req(1,'page=start&keep_theme=staff75')
print(v,'admin and guest preview passed')
sql("INSERT INTO cms_group_zone_access(zone_name,group_id) VALUES ('adminzone',9)")
sql("INSERT INTO cms_member_page_access(zone_name,page_name,member_id) VALUES ('adminzone','admin_themes',4)")
staff=req(4)
assert 'END75' in staff and 'staff75marker' in staff and 'public75marker' in staff and 'private75' not in staff, staff[:170]
assert len(links(staff))==10 and 'keep_su=' not in staff
assert 'RESOLVED75=4/staff75' in req(4,'page=start&keep_theme=staff75')
assert 'RESOLVED75=4/default' in req(4,'page=start&keep_theme=private75')
assert links(req(2))==urls and links(req(4))==links(staff)
# The guest has a theme grant but cannot visit the landing page.
sql("INSERT INTO cms_group_page_access(zone_name,page_name,group_id) VALUES ('','start',1)")
restricted=links(req(2))
assert len(restricted)==15 and not any('keep_su=' in u for u in restricted)
assert snapshot()==before and sql('SELECT COUNT(*) FROM writes75')=='0'
print(v,'PASS restricted staff, repeat, zero group/member category writes')
