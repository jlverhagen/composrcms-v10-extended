"""Private, unserved alpha.38 clone only. Uses the stopped synthetic fixture described in pointstore-193.md."""
import json,subprocess as sp,urllib.parse as up,re,sys
from pathlib import Path
d=Path.cwd()
site=d/'site'
def page(target,post=None,v='82',cookie=''):
 path,_,q=target.partition('?')
 b=up.urlencode(post or {}).encode()
 env=dict(PRIVATE_193='fixture',REDIRECT_STATUS='200',SERVER_PROTOCOL='HTTP/1.1',SERVER_NAME='localhost',HTTP_HOST='localhost',SERVER_PORT='80',REMOTE_ADDR='127.0.0.1',SERVER_ADDR='127.0.0.1',SCRIPT_NAME='/'+path,SCRIPT_FILENAME=str(site/path) if path.startswith(('adminzone/','data_custom/')) else str(d/'runner.php'),REQUEST_URI='/'+target,DOCUMENT_ROOT=str(site),QUERY_STRING=q,HTTP_USER_AGENT='Mozilla/5.0 private193',REQUEST_METHOD='POST' if b else 'GET',CONTENT_TYPE='application/x-www-form-urlencoded',CONTENT_LENGTH=str(len(b)),HTTP_COOKIE=cookie,PATH='/usr/bin:/bin')
 args=['/opt/remi/php'+v+'/root/usr/bin/php-cgi']
 for x in ['mysqli.default_socket='+str(d/'private.sock'),'sendmail_path=/bin/true','allow_url_fopen=0','memory_limit=512M','display_errors=1','disable_functions=fsockopen,pfsockopen,stream_socket_client']:
  args.extend(['-d',x])
 r=sp.run(args,input=b,cwd=site,env=env,capture_output=True,timeout=150)
 return (r.stdout+r.stderr).decode(errors='replace')
if not __debug__: raise RuntimeError('Run with assertions enabled')
assert d.parent==Path('/tmp') and (d.stat().st_mode & 0o077)==0 and site.resolve()==site
assert d.name.startswith('ratings140.') and (d/'private.sock').is_socket()
assert sp.check_output(['mariadb','--no-defaults','--socket='+str(d/'private.sock'),'-NB','cms193','-e','SELECT @@datadir,@@skip_networking']).decode().strip()==str(d/'db')+'/\t1'
config=(site/'_config.php').read_text()
assert "'cms193'" in config and "'c193_'" in config and "'localhost'" in config
assert not (site/'install.php').exists()
assert not any(p.is_symlink() for p in d.rglob('*'))
assert __import__('os').getuid() != 0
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
    if (addon_installed('custom_ratings', true)) exit('Already present');
    require_code('addons2');
    require_code('abstract_file_manager');
    require_code('version2');
    $_POST = array('uses_ftp'=>'0');
    install_addon('custom_ratings.tar', null, true, true, __DIR__.'/ratings.tar');
    echo 'INSTALL140';
    exit;
}

if ($mode === 'snippet') {
    require_code('hooks/systems/snippets/rating');
    $handler = new Hook_snippet_rating();
    $handler->run()->evaluate();
    $id = strval(92400000 + PHP_MINOR_VERSION);
    $rows = $GLOBALS['SITE_DB']->query_select('rating', array('rating_for_type','rating'), array('rating_for_id'=>$id));
    echo 'ROWS140'.json_encode($rows).'END140';
    exit;
}
if ($mode === 'refresh') {
    persistent_cache_delete('CODE_OVERRIDES');
    exit('REFRESH140');
}
require_code('feedback');
require_code('topics');
$check = function ($ok, $name) {
    if (!$ok) exit('FAIL140 '.$name);
};
$check(get_option('site_closed') === '1' && get_option('is_on_rating') === '1', 'settings');
$custom = ($mode === 'verify');
$check(addon_installed('custom_ratings', true) === ($mode !== 'stock'), 'addon');
$check(function_exists('non_overridden__init__feedback') === ($mode !== 'stock'), 'loader');
$reviews = new CMS_Topic();
$reviews->render_as_comment_topic('news', '14000001', true, false, get_option('comments_forum_name'), null, array(), true, false, null, true, 10)->evaluate();
$check($reviews->reviews_rating_criteria === ($custom ? array('Informative', 'Insightful') : array('')), 'reviews');
$check(count($GLOBALS['RATINGS_STRUCTURE']) === ($custom ? 2 : 0), 'ratings');
$check(count($GLOBALS['REVIEWS_STRUCTURE']) === ($custom ? 1 : 0), 'review-map');
$db = $GLOBALS['SITE_DB'];
$id = strval(91400000 + PHP_MINOR_VERSION);
$where = array('rating_for_id' => $id);
$check($db->query_select_value('rating', 'COUNT(*)', $where) == 0, 'reserved');
$read = function ($kind, $tpl = null) use ($id) {
    return get_rating_simple_array(get_base_url(), 'Fixture', $kind, $id, $tpl);
};
$cases = 0;
foreach (array('images', 'catalogues__links', 'news') as $kind) {
    foreach (array(false, true) as $seed) {
        $row = $where + array('rating_for_type' => _real_feedback_type($kind), 'rating_member' => 7,
            'rating_ip' => '', 'rating_time' => time(), 'rating' => 8);
        if ($seed) $db->query_insert('rating', $row);
        $GLOBALS['RATING_DETAILS_CACHE'] = array();
        foreach (array(null, 'RATING_FORM', 'RATING_INLINE_STATIC') as $tpl) {
            $data = $read($kind, $tpl);
            $html = $data['RATING_FORM']->evaluate();
            $check($data['HAS_RATINGS'] === $seed, 'presence');
            $check(count($data['ALL_RATING_CRITERIA']) === (($custom && $kind === 'images') ? 4 : 1), 'criteria');
            $check($data['OVERALL_RATING'] === ($seed ? '8' : '0'), 'average');
            if ($custom && $kind === 'catalogues__links') $check($data['LIKES'], 'likes');
            if ($custom && $kind === 'images' && $seed && $tpl === 'RATING_INLINE_STATIC') {
                foreach (array('Scenery','Quality','Artiness') as $label) $check(strpos($html,$label) !== false, $label);
            }
            $check($read($kind, $tpl)['RATING_FORM']->evaluate() === $html, 'cache');
            $cases++;
        }
        if ($seed) $db->query_delete('rating', $row);
    }
}
if ($custom) {
    $vote = function ($type, $value) use ($id) {
        actualise_specific_rating($value, get_page_name(), get_member(), 'images', $type, $id, get_base_url(), 'Fixture');
    };
    foreach (array('' => 8, 'scenery' => 2, 'quality' => 4, 'art' => 6) as $type => $score) $vote($type, $score);
    $scores = function () use ($read) {
        return array_column($read('images')['ALL_RATING_CRITERIA'], 'RATING');
    };
    $check($scores() === array('8','2','4','6'), 'distinct');
    $check($read('images')['OVERALL_RATING'] === '5', 'combined');
    $check(already_rated(array('images','images_scenery','images_quality','images_art'), $id), 'complete');
    $vote('quality', 7);
    $vote('art', null);
    $check($scores() === array('8','2','7','0'), 'replace');
    $check(!already_rated(array('images','images_scenery','images_quality','images_art'), $id), 'partial');
    $check($db->query_select_value('rating','COUNT(*)',$where) == 3, 'rows');
    foreach (array('','scenery','quality') as $type) $vote($type, null);
    $check($db->query_select_value('rating','COUNT(*)',$where) == 0, 'clean');
}
echo 'OK140 '.$cases;
"""
(d/'runner.php').write_text(script)
def login(v):
 response=page('index.php?page=start&action193=session',v=v)
 cookies=re.findall('(?im)^Set-Cookie: ([^;]+)',response)
 return '; '.join(k+'='+v for k,v in dict(c.split('=',1) for c in cookies).items())

mode=sys.argv[1]
assert sp.check_output(['mariadb','--no-defaults','--socket='+str(d/'private.sock'),'-NB','cms193','-e',
 'SELECT COUNT(*) FROM c193_rating WHERE rating_for_id IN (92400002,92400003,92400004,92400005)']).strip()==b'0'
assert mode in ('stock','setup','baseline','verify')
if mode in ('baseline','verify','stock'):
 assert 'REFRESH140' in page('index.php?page=start&action193=refresh',cookie=login('82'))
for version in (['82'] if mode=='setup' else ['82','83','84','85']):
 result=page('index.php?page=start&action193='+mode,v=version,cookie=login(version))
 failed=re.search(r'FAIL140 [\w-]+',result)
 assert not failed,failed.group()
 assert not re.search('PHP ERROR|Fatal error:|Critical error|PHP Warning: |Deprecated: |Stack trace:',result,re.I)
 assert ('INSTALL140' if mode=='setup' else 'OK140 18') in result
 if mode == 'verify':
  key=str(92400000+int(version[-1]))
  target='index.php?page=start&action193=snippet&content_type=images&template=&id='+key+'&type='
  cookie=login(version)
  for criterion,post,expected in [('unconfigured',{'rating':3},[]),('quality',{'rating':6},[{'rating_for_type':'images_quality','rating':6}]),('quality',{'remove':1},[])]:
   response=page(target+criterion,post,v=version,cookie=cookie)
   assert not re.search('PHP ERROR|Fatal error:|Critical error|PHP Warning: |Deprecated: |Stack trace:',response,re.I)
   rows=re.search('ROWS140(.*?)END140',response)
   assert rows and json.loads(rows[1])==expected,criterion
 print(mode,version,'passed',flush=True)
