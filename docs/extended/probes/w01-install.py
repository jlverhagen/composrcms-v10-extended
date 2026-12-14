"""Private direct FastCGI installer. Run only on an empty offline W01 instance."""
import os, pathlib, re, secrets, subprocess, sys, urllib.parse

d = pathlib.Path(sys.argv[1])
v = sys.argv[2]
root = d/'site'
assert d.name.startswith('fresh-') and (d/'db.sock').is_socket()
assert not (root/'_config.php').exists() and not (root/'_config.php').is_symlink()
assert (d/(v+'.sock')).is_socket()
password = secrets.token_hex(18)
admin = secrets.token_hex(18)
settings = dict(max=50000,default_lang='EN',email='fixture@example.invalid',interest_level=3,
    advertise_on=0,use_multi_db=0,use_msn=0,db_type='mysqli',forum_type='cns',
    board_path=str(root/'forums'),board_prefix='',domain='fresh.invalid',
    base_url='http://fresh.invalid',table_prefix='cms_',cns_table_prefix='cms_',
    master_password=password,master_password_confirm=password,send_error_emails_ocproducts=0,
    admin_username='W01Admin',cns_admin_password=admin,cns_admin_password_confirm=admin,
    user_cookie='cms_member_id',pass_cookie='cms_member_hash',cookie_domain='',cookie_path='/',
    cookie_days=120,multi_lang_content=0,self_learning_cache=0)
for key in ('db_site','db_forums'):
    settings.update({key:'fresh',key+'_host':'localhost',key+'_user':'fixture',key+'_password':''})

def request(name, script, query, fields=None):
    body = urllib.parse.urlencode(fields).encode() if fields else b''
    env = dict(SCRIPT_FILENAME=str(root/script), SCRIPT_NAME='/'+script, DOCUMENT_ROOT=str(root),
        SERVER_NAME='fresh.invalid', HTTP_HOST='fresh.invalid', SERVER_PORT='80',
        REMOTE_ADDR='127.0.0.1',SERVER_PROTOCOL='HTTP/1.1',REDIRECT_STATUS='200',
        REQUEST_METHOD='POST' if fields else 'GET',REQUEST_URI='/'+script+'?'+query,
        QUERY_STRING=query,CONTENT_TYPE='application/x-www-form-urlencoded',CONTENT_LENGTH=str(len(body)))
    result = subprocess.run(['/bin/cgi-fcgi','-bind','-connect',str(d/(v+'.sock'))],
        env=env,input=body,capture_output=True,timeout=240)
    pathlib.Path(name+'.out').write_bytes(result.stdout)
    pathlib.Path(name+'.err').write_bytes(result.stderr)
    headers,_,html = result.stdout.partition(b'\r\n\r\n')
    status = re.search(rb'Status: (\d+)',headers)
    code = int(status[1]) if status else 200
    visible = re.sub(rb'<(script|style)\b.*?</\1>', b'', html, flags=re.S|re.I)
    bad = re.findall(rb'An error has occurred|PHP (?:Fatal|Warning|Deprecated|Notice)|Stack trace:|Fatal error:|Uncaught \w+',visible,re.I)
    print(name,code,len(html),len(result.stderr),len(bad),flush=True)
    assert result.returncode==0 and code==200 and html and not bad and not result.stderr
    return html

for step in range(1,11):
    html = request('step'+str(step),'install.php','step='+str(step),settings if step>1 else None)
    if step < 10:
        assert ('step='+str(step+1)).encode() in html, step
assert (root/'_config.php').stat().st_size > 200
assert (root/'data_custom/errorlog.php').read_bytes()==b'<?php return; ?>\n'
assert b'2026.12.1-alpha.30' in (root/'sources_custom/extended_version.php').read_bytes()
for filename in ('install.php','data.cms'):
    if (root/filename).exists():
        (root/filename).rename(d/filename)
for page in ('cold','warm'):
    html=request(page,'index.php','page=start')
    assert b'</html>' in html.lower() and len(html)>4000
assert (root/'data_custom/errorlog.php').read_bytes()==b'<?php return; ?>\n'
