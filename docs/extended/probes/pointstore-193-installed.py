"""Private CGI acceptance only. See pointstore-193.md for the disposable fixture.
Run outside any served directory. Uses synthetic member 3 and administrator 2.
"""
import json,time,subprocess as sp,urllib.parse as up,re,sys,html
from pathlib import Path
d=Path.cwd()
site=d/'site'
def page(target,post=None,v='82',cookie=''):
 path,_,q=target.partition('?')
 b=up.urlencode(post or {}).encode()
 env=dict(PRIVATE_193='fixture',REDIRECT_STATUS='200',SERVER_PROTOCOL='HTTP/1.1',SERVER_NAME='localhost',HTTP_HOST='localhost',SERVER_PORT='80',REMOTE_ADDR='127.0.0.1',SERVER_ADDR='127.0.0.1',SCRIPT_NAME='/'+path,SCRIPT_FILENAME=str(site/path) if path.startswith('adminzone/') else str(d/'runner.php'),REQUEST_URI='/'+target,DOCUMENT_ROOT=str(site),QUERY_STRING=q,HTTP_USER_AGENT='Mozilla/5.0 private193',REQUEST_METHOD='POST' if b else 'GET',CONTENT_TYPE='application/x-www-form-urlencoded',CONTENT_LENGTH=str(len(b)),HTTP_COOKIE=cookie,PATH='/usr/bin:/bin')
 args=['/opt/remi/php'+v+'/root/usr/bin/php-cgi']
 for x in ['mysqli.default_socket='+str(d/'private.sock'),'sendmail_path=/bin/true','allow_url_fopen=0','memory_limit=512M','display_errors=1','disable_functions=curl_exec,fsockopen,pfsockopen,stream_socket_client']:
  args.extend(['-d',x])
 r=sp.run(args,input=b,cwd=site,env=env,capture_output=True,timeout=150)
 return (r.stdout+r.stderr).decode(errors='replace')
def clean(s):
 return ' '.join(html.unescape(re.sub('<[^>]+>',' ',re.sub(r'(?is)<(script|style).*?</\1>','',s))).split())

if not __debug__: raise RuntimeError('Run with assertions enabled')
assert d.parent==Path('/tmp') and (d.stat().st_mode & 0o077)==0 and site.resolve()==site
assert d.name.startswith('cache193.') and (d/'private.sock').is_socket()
assert sp.check_output(['mariadb','--no-defaults','--socket='+str(d/'private.sock'),'-NB','cms193','-e','SELECT @@datadir,@@skip_networking']).decode().strip()==str(d/'db')+'/\t1'
config=(site/'_config.php').read_text()
assert "'cms193'" in config and "'c193_'" in config and "'localhost'" in config
assert not (site/'install.php').exists()
assert not (d/'runner.php').is_symlink()
script=r"""<?php
if (PHP_SAPI !== 'cgi-fcgi' || getenv('SERVER_NAME') !== 'localhost' || getenv('PRIVATE_193') !== 'fixture') exit;
$FILE_BASE=getcwd();
$RELATIVE_PATH='';
require $FILE_BASE.'/sources/global.php';
$mode=get_param_string('action193');
if ($mode==='session') {
    require_code('users_inactive_occasionals');
    create_session(2,1);
    exit;
}
require_code('permissions');
require_code('ecommerce');
require_code('hooks/systems/ecommerce/permission');
require_code('hooks/systems/ecommerce/custom');
require_lang('ecommerce');
require_lang('pointstore');
function access193() {
    return array(has_zone_access(3,'z193'),has_page_access(3,'p193','site'),has_category_access(3,'downloads','9193'),has_privilege(3,'priv193',''));
}
$before=access193();
$last=persistent_cache_get('probe193');
persistent_cache_set('probe193','warm');
$seq=get_param_string('seq','a');
$codes=array('zone_access','page_access','category_access','privileges');
if ($mode==='seed') {
    foreach ($GLOBALS['FORUM_DRIVER']->get_members_groups(3) as $g) {
        $GLOBALS['SITE_DB']->query_insert('group_page_access',array('zone_name'=>'site','page_name'=>'p193','group_id'=>$g));
    }
    foreach ($codes as $i=>$kind) {
        $row=array('id'=>1930+$i,'p_mail_subject'=>'','p_mail_body'=>'','p_enabled'=>1,'p_cost'=>100,'p_hours'=>2,'p_type'=>'member_'.$kind,'p_privilege'=>'priv193','p_zone'=>$i===0?'z193':($i===1?'site':''),'p_page'=>$i===1?'p193':'','p_module'=>$i===2?'downloads':'','p_category'=>$i===2?'9193':'');
        $row+=insert_lang('p_title','Fixture '.$kind,1);
        $row+=insert_lang_comcode('p_description','Test fixture',1);
        $GLOBALS['SITE_DB']->query_insert('pstore_permissions',$row);
    }
    clear_permissions_runtime_cache();
}
if (in_array($mode,array('buy','refund','partial','expire'))) {
    foreach ($codes as $i=>$kind) {
        $code='PERMISSION_'.strval(1930+$i);
        $id='payment-'.$seq.'-'.$i;
        $quote=pointstore_money_quote(100);
        if ($mode==='buy') {
            handle_confirmed_transaction('3','_'.$code,'Completed','','','',$quote[0],$quote[1],$id,'-1','','paypal');
        } elseif ($mode==='expire') {
            $GLOBALS['SITE_DB']->query_update('member_'.$kind,array('active_until'=>time()+8),array('member_id'=>3));
        } else {
            handle_confirmed_transaction('3','_'.$code,'Refunded','','','',($mode==='partial')?'-0.01':'-'.$quote[0],$quote[1],$mode.'-'.$seq.'-'.$i,$id,'','paypal');
        }
    }
}
echo 'OUT193'.json_encode(array($before,access193(),get_debug_type($GLOBALS['PERSISTENT_CACHE']),$last,addon_installed('pointstore_to_main'),get_option('points_per_currency_unit'),get_option('ecommerce_test_mode'))).'END193';
"""
def run(mode,v='82',seq='a',suffix=''):
 target='adminzone/index.php?page=admin_ecommerce_logs&type=logs&action193='+mode+'&seq='+seq+suffix
 if mode=='admin':
  response=page('index.php?page=start&action193=session',v=v)
  cookies='; '.join(re.findall('(?im)^Set-Cookie: ([^;]+)',response))
  cookies='; '.join(k+'='+value for k,value in dict(c.split('=',1) for c in cookies.split('; ')).items())
  result=page(target,v=v,cookie=cookies)
 else:
  result=page('index.php?page=start&action193='+mode+'&seq='+seq,v=v)
 assert not re.search(r'PHP ERROR|Fatal error:|Critical error|PHP Warning: |Deprecated: ',result), (mode,v,seq)
 match=re.search('OUT193(.*?)END193',result)
 print(mode,v,seq,match[1] if match else re.findall('(?is)<title>(.*?)</title>',result)[:1],flush=True)
 return result

(d/'runner.php').write_text(script.replace('$FILE_BASE=getcwd();',"$FILE_BASE=__DIR__.'/site';chdir($FILE_BASE);"))


versions=['82','83','84','85']
def verify_access(mode,v,seq,before,after):
 result=run(mode,v,seq)
 data=json.loads(re.search('OUT193(.*?)END193',result)[1])
 assert data[:2]==[[before]*4,[after]*4] and data[2:5]==['Persistent_caching_filecache','warm',True],(mode,v,data)
def readers(expected):
 for v in versions:verify_access('read',v,'a',expected,expected)
def admin_checks(v):
 prefix='&pointstore_review=1'
 def screen(key,params,expected):
  result=run('admin',v,key,params)
  assert 'Transactions' in result and 'Pointstore refunds and reversals awaiting review' in result
  assert sorted(re.findall('partial-b-([0-3])',result))==list(expected),(key,'transactions')
  if params:
   assert 'All transactions' in result and 'refund-a-' not in result and 'type=trigger' not in result.split('All transactions')[-1].split('</table>')[0]
   assert 'name="pointstore_review"' in result
  return result
 full=screen('all','','0123')
 assert 'refund-a-0' in full and 'pointstore_review=1' in full
 screen('review',prefix,'0123')
 first=screen('first',prefix+'&max=2&sort=t_amount+ASC','01')
 assert any('start=2' in link and 'pointstore_review=1' in link for link in re.findall('href="([^"]+)"',first))
 screen('next',prefix+'&max=2&sort=t_amount+ASC&start=2','23')
 filtered=screen('filter',prefix+'&type_code=PERMISSION_1932&id=3','2')
 assert re.search('<option[^>]*selected[^>]*>PERMISSION_1932',filtered) and re.search('name="id"[^>]*value="3"',filtered)
 screen('empty',prefix+'&type_code=PERMISSION_1932&id=999','')
 print('review passed',v)
if sys.argv[1]=='lifecycle':
 run('seed')
 readers(False)
 verify_access('buy','82','a',False,True)
 readers(True)
 verify_access('refund','83','a',True,False)
 readers(False)
 verify_access('buy','84','b',False,True)
 verify_access('partial','85','b',True,True)
 readers(True)
 run('expire')
 readers(True)
 time.sleep(9)
 readers(False)
elif sys.argv[1]!='review':
 raise ValueError('Use lifecycle on a new private fixture or review on the retained synthetic rows')
for version in versions:admin_checks(version)
