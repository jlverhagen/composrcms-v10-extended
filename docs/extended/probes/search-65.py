"""Private unserved #65 fixtures only. See ../search-65.md before running."""
import json,subprocess as sp,urllib.parse as up,re,sys
from pathlib import Path
d=Path.cwd()
site=d/'site'
def page(target,post=None,v='82',cookie=''):
 path,_,q=target.partition('?')
 b=up.urlencode(post or {}).encode()
 env=dict(PRIVATE_193='fixture',REDIRECT_STATUS='200',SERVER_PROTOCOL='HTTP/1.1',SERVER_NAME='localhost',HTTP_HOST='localhost',SERVER_PORT='80',REMOTE_ADDR='127.0.0.1',SERVER_ADDR='127.0.0.1',SCRIPT_NAME='/'+path,SCRIPT_FILENAME=str(site/path) if path.startswith('site/') else str(d/'runner.php'),REQUEST_URI='/'+target,DOCUMENT_ROOT=str(site),QUERY_STRING=q,HTTP_USER_AGENT='Mozilla/5.0 private193',REQUEST_METHOD='POST' if b else 'GET',CONTENT_TYPE='application/x-www-form-urlencoded',CONTENT_LENGTH=str(len(b)),HTTP_COOKIE=cookie,PATH='/usr/bin:/bin')
 args=['/opt/remi/php'+v+'/root/usr/bin/php-cgi']
 for x in ['pdo_mysql.default_socket='+str(d/'private.sock'),'mysqli.default_socket='+str(d/'private.sock'),'sendmail_path=/bin/true','allow_url_fopen=0','memory_limit=512M','display_errors=1','disable_functions=fsockopen,pfsockopen,stream_socket_client']:
  args.extend(['-d',x])
 r=sp.run(args,input=b,cwd=site,env=env,capture_output=True,timeout=150)
 return (r.stdout+r.stderr).decode(errors='replace')
if not __debug__: raise RuntimeError('Run with assertions enabled')
assert d.parent==Path('/tmp') and (d.stat().st_mode & 0o077)==0 and site.resolve()==site
assert d.name.startswith('search65.') and (d/'private.sock').is_socket()
assert sp.check_output(['mariadb','--no-defaults','--socket='+str(d/'private.sock'),'-NB','cms193','-e','SELECT @@datadir,@@skip_networking']).decode().strip()==str(d/'db')+'/\t1'
config=(site/'_config.php').read_text()
assert "'cms193'" in config and "'c193_'" in config and "'localhost'" in config
assert not (site/'install.php').exists()
assert not any(p.is_symlink() for p in d.rglob('*'))
assert __import__('os').getuid() != 0
multilingual = bool(re.search(r"""\['multi_lang_content'\]\s*=\s*'1'""",config))
if sys.argv[1]=='languages': assert multilingual
if sys.argv[1] in ('translate','translated'): assert not multilingual
assert sys.argv[1] in ('seed','standard','limited','web','translate','translated','languages')
script=r"""<?php
if (PHP_SAPI !== 'cgi-fcgi' || getenv('SERVER_NAME') !== 'localhost' || getenv('PRIVATE_193') !== 'fixture') exit;
$FILE_BASE=__DIR__.'/site';chdir($FILE_BASE);
$RELATIVE_PATH='';
require $FILE_BASE.'/sources/global.php';
$mode=get_param_string('action193');
if (!($GLOBALS['DB_STATIC_OBJECT'] instanceof Database_super_mysql) || get_class($GLOBALS['DB_STATIC_OBJECT']) !== 'Database_Static_' . $SITE_INFO['db_type']) exit('DRIVER65');
if ($mode==='session') {
    require_code('users_inactive_occasionals');
    create_session(get_param_integer('role'),1);
    exit;
}

if ($mode==='fixture_open' || $mode==='fixture_close') {
    if (get_member()!=2) exit;
    if ($GLOBALS['SITE_DB']->query_value_if_there('SELECT @@datadir') !== __DIR__.'/db/') exit;
    require_code('config2');
    erase_persistent_cache();
    set_option('site_closed', $mode==='fixture_open' ? '0' : '1');
    exit('CHANGED65');
}
if ($mode === 'cap' || $mode === 'reset') {
    if (get_member()!=2) exit;
    if ($mode==='cap') set_value('maximum_result_count_point','2');
    else delete_value('maximum_result_count_point');
    exit('CAP65');
}
if ($mode === 'rebuild65') {
    if (get_member()!=2 || $GLOBALS['SITE_DB']->query_value_if_there('SELECT @@datadir') !== __DIR__.'/db/') exit;
    $GLOBALS['HAS_MULTI_LANG_CONTENT'] = true;
    if ($GLOBALS['SITE_DB']->table_exists('news_search_text')) {
        require_code('news2');
        refresh_news_search_text();
    }
    exit('READY65');
}
if ($mode === 'translated') $GLOBALS['HAS_MULTI_LANG_CONTENT'] = true;
require_code('database_search');
require_code('search');
require_code('hooks/modules/search/news');
$hook = new Hook_search_news();
$search = function ($word,$meta,$size,$start,$where,$sort,$operator) use ($mode,$hook) {
    if ($mode==='translated') {
        // Exercise the translated SQL path independently of non-translated catalogue metadata.
        $order=($sort==='add_date') ? 'date_and_time' : '';
        $fields=array('r.title'=>'SHORT_TRANS__COMCODE','r.news'=>'LONG_TRANS__COMCODE','r.news_article'=>'LONG_TRANS__COMCODE');
        $rows=get_search_rows('news','id',$word,false,$operator,$meta,'DESC',$size,$start,false,'news r',$fields,'validated=1',$where,$order,'r.*',array(),'news','news_category');
        return array_map(function($row) {return array('data'=>$row);},$rows);
    }
    return $hook->run($word,$meta,'DESC',$size,$start,false,$where,'',null,null,$sort,$size,$operator,'','!',false);
};
$operator = 'AND';
list($where) = build_content_where('quartzmark',false,$operator);
$GLOBALS['TOTAL_SEARCH_RESULTS'] = 7;
$meta = $search('quartzmark',true,1,0,$where,'add_date',$operator);
$extra = array($GLOBALS['TOTAL_SEARCH_RESULTS'],array_column(array_column($meta,'data'),'id'),MAXIMUM_RESULT_COUNT_POINT);
$visible = search_news_rows($GLOBALS['SITE_DB'],array(array('SELECT r.* FROM c193_news r WHERE r.id IN (101,105)', ' FROM c193_news r WHERE r.id IN (101,105)',false)),2,'','ASC',array(1=>true));
if ((count($visible)!==1) || ($GLOBALS['TOTAL_SEARCH_RESULTS']!==$extra[0]+1)) exit('FILTER65');
if ($mode!=='translated') {
    $GLOBALS['TOTAL_SEARCH_RESULTS']=0;
    list($where)=build_content_where('quartzmark',false,$operator);
    $titles=$hook->run('quartzmark',false,'DESC',1,0,true,$where,'',null,null,'add_date',1,$operator,'','!',false);
    if ($titles || $GLOBALS['TOTAL_SEARCH_RESULTS']!==0) exit('TITLE65');
    $ascending=$hook->run('quartzmark',false,'ASC',2,0,false,$where,'',null,null,'add_date',2,$operator,'','!',false);
    if (array_column(array_column($ascending,'data'),'id')!==array(101,102)) exit('ASC65');
}
$results = array();
foreach (array('quartzmark','overlapmark','splitmark','tagmark','bodymark','zeromark') as $word) {
    foreach (array('add_date','relevance') as $sort) {
        foreach (array(1,2,5) as $size) {
            foreach (array(0,1,2,3,4) as $start) {
                $GLOBALS['TOTAL_SEARCH_RESULTS'] = 0;
                $operator = 'AND';
                list($where) = build_content_where($word,false,$operator);
                $rows = $search($word,false,$size,$start,$where,$sort,$operator);
                $results[] = array($word,$sort,$size,$start,$GLOBALS['TOTAL_SEARCH_RESULTS'],array_column(array_column($rows,'data'),'id'));
            }
        }
    }
}
echo 'RESULT65'.json_encode(array(get_member(),$results,$extra)).'END65';
"""
(d/'runner.php').write_text(script)
def sql(q):
 return sp.check_output(['mariadb','--no-defaults','--socket='+str(d/'private.sock'),'-NB','cms193','-e',q],text=True).strip()
def seed():
 assert sql("select count(*) from c193_news")=='0'
 assert sql("select count(*) from c193_seo_meta_keywords where meta_for_type='news'")=='0'
 sql("update c193_f_members set m_username='quartzmark',m_join_time=1699999999 where id=3")
 sql("delete from c193_group_category_access where module_the_name='news' and (category_name='3' or (category_name='2' and group_id<>9))")
 for i in range(1,17):
  title='SampleItem'+str(100+i)
  tags=[]
  body=''
  if i<=5:
   if i!=2: body+=' quartzmark bodymark'
   if i!=1: tags.extend(['quartzmark','tagmark'])
   if i<=3: body+=' overlapmark'; tags.append('overlapmark')
   if i==1: body+=' splitmark'
   if i==2: tags.append('splitmark')
   if i==3: tags.append('quartzmark')
  cat=2 if i==4 else 3 if i==5 else 1
  if not multilingual:
   sql(f"insert into c193_news values({100+i},{1700000000+i},'{title}','{body}','',0,0,0,'','Fixture',2,1,NULL,{cat},0,'','',2,'',2,'',2)")
   for tag in tags: sql(f"insert into c193_seo_meta_keywords(meta_for_type,meta_for_id,meta_keyword) values('news','{100+i}','{tag}')")
   continue
  key=100+i
  for base,value in [(710000,title),(720000,body),(730000,'overlapmark' if i==3 else '')]:
   sql(f"insert into c193_translate values({key+base},'EN',1,'{value}','',0,2)")
  sql(f"insert into c193_news(id,date_and_time,title,news,news_article,allow_rating,allow_comments,allow_trackbacks,notes,author,submitter,validated,edit_date,news_category,news_views,news_image) values({key},{1700000000+i},{710000+key},{720000+key},{730000+key},0,0,0,'','Fixture',2,1,NULL,{cat},0,'')")
  for j,tag in enumerate(tags):
   k=740000+10*i+j
   sql(f"insert into c193_translate values({k},'EN',1,'{tag}','',0,2)")
   sql(f"insert into c193_seo_meta_keywords(meta_for_type,meta_for_id,meta_keyword) values('news','{key}',{k})")
 if multilingual: sql("insert into c193_translate values (720106,'FR',1,'quartzmark','',0,2)")
def login(role,v):
 if role==1: return ''
 response=page('index.php?action193=session&role='+str(role),v=v)
 cookies=re.findall('(?im)^Set-Cookie: ([^;]+)',response)
 return '; '.join(k+'='+v for k,v in dict(c.split('=',1) for c in cookies).items())
def run(role,v):
 cookie=login(role,v)
 response=page('index.php?page=search&action193='+sys.argv[1],v=v,cookie=cookie)
 match=re.search('RESULT65(.*?)END65',response)
 if not match:
  (d/'fail.out').write_text(response);raise RuntimeError('hook failed')
 member,results,(meta,first,cap)=json.loads(match[1])
 assert member==role,(member,role)
 visible=[101,102,103]+([104] if role!=1 else [])+([105] if role==2 else [])
 assert cap==(2 if sys.argv[1]=='limited' else 1000),cap
 assert meta==7+min(cap,len(visible)-1) and first==[visible[-1]],(meta,first,role)
 prefixes={}
 for word,sort,size,start,total,ids in results:
  expected=dict(quartzmark=visible,overlapmark=[101,102,103],splitmark=[101,102],tagmark=visible[1:],bodymark=[i for i in visible if i!=102],zeromark=[])[word]
  assert total==min(cap,len(expected)),(role,word,sort,size,start,total,ids,expected)
  assert len(ids)==min(size+start,len(expected)) and len(set(ids))==len(ids) and set(ids)<=set(expected),(word,ids)
  if start==0: prefixes[word,sort,size]=ids
  else:
   prior=prefixes[word,sort,size]
   assert ids[:len(prior)]==prior,(word,sort,prior,ids)
   prefixes[word,sort,size]=ids
  if sort=='add_date': assert ids==expected[::-1][:size+start],(word,ids,expected)
 print(v,role,len(results),'pass',flush=True)

def web(role,v):
 cookie=login(role,v)
 n={1:3,3:4,2:5}[role]
 for start in range(n):
  query='page=search&type=results&id=news&content=quartzmark&search_news=1&search_max=1&direction=DESC&sort=add_date&days=-1&search_start='+str(start)
  route='site/index.php?'
  body=page(route+query,v=v,cookie=cookie)
  if 'SampleItem' not in body:
   (d/'fail.out').write_text(body);raise RuntimeError(('no rows',role,start))
  ids=set(re.findall('SampleItem([0-9]+)',body))
  links=set(re.findall('search_start=(\\d+)',body))
  import html
  plain=' '.join(html.unescape(re.sub('<[^>]+>',' ',body)).split())
  assert 'approximately '+str(n)+' results' in plain,(role,start,n)
  assert set(map(int,links))-{0}==set(range(1,n)),(role,start,links)
  print(v,role,start,'page passed',flush=True)
  assert ids=={str(100+n-start)}

 if role==2:
  multi='site/index.php?page=search&type=results&content=quartzmark&search_news=1&search_cns_members=1&search_max=10&direction=DESC&sort=add_date&days=-1'
  body=page(multi,v=v,cookie=cookie)
  plain=' '.join(html.unescape(re.sub('<[^>]+>',' ',body)).split())
  assert 'approximately 6 results' in plain and len(set(re.findall('SampleItem([0-9]+)',body)))==5,re.findall(r'.{0,10}approx.{0,42}',plain,re.I)[:1]
  print(v,'multi-hook passed',flush=True)
def bilingual(role,v):
 cookie=login(role,v)
 import html
 n={1:3,3:4,2:5}[role]
 for lag,word,expected in [('FR','pierrebleue',list(range(100+n,100,-1))),('EN','pierrebleue',[]),('FR','bodymark',[])]:
  for start in range(max(1,len(expected))):
   query=f'site/index.php?page=search&type=results&id=news&content={word}&search_news=1&search_max=1&direction=DESC&sort=add_date&days=-1&search_start={start}&keep_lang={lag}'
   body=page(query,v=v,cookie=cookie)
   plain=' '.join(html.unescape(re.sub('<[^>]+>',' ',body)).split())
   try:
    assert not re.search('PHP (Warning|Deprecated|Notice)|Fatal error|Stack trace:',body)
    if expected:
     assert 'approximately '+str(n)+' results' in plain
     assert set(re.findall('ArticleTest([0-9]+)',body))=={str(expected[start])}
     assert set(map(int,re.findall('search_start=(\\d+)',body)))-{0}==set(range(1,n))
    else:
     assert 'yielded no results' in plain and 'ArticleTest' not in body and 'SampleItem' not in body
   except AssertionError:
    (d/'bilingual-fail.html').write_text(body)
    raise RuntimeError((lag,word,role,v,start,re.findall('.{0,14}(?:approximate|results|ArticleTest|SampleItem).{0,38}',plain)[:5]))
   print(v,role,lag,word,start,'ok',flush=True)

if sys.argv[1]=='languages':
 (site/'lang_custom/FR').mkdir(exist_ok=True)
 if sql("select count(*) from c193_translate where language='FR' and id=710101")=='0':
  sql("insert into c193_translate select id,'FR',1,replace(replace(text_original,'SampleItem','ArticleTest'),'quartzmark','pierrebleue'),'',0,2 from c193_translate where language='EN' and id between 710101 and 740999 and id<>720106")
  sql("update c193_translate set text_original=replace(text_original,'bodymark','corps') where language='FR' and id between 720101 and 720105")
if sys.argv[1] in ('web','languages'):
 def state(mode):
  assert 'CHANGED65' in page('index.php?action193=fixture_'+mode,cookie=login(2,'82'))
 assert sql("select count(*) from c193_group_zone_access where zone_name='site' and group_id=1")=='0'
 sql("insert into c193_group_zone_access values ('site',1)")
 try:
  state('open')
  for v in ('82','83','84','85'):
   for role in (1,3,2): (web if sys.argv[1]=='web' else bilingual)(role,v)
 finally:
  sql("delete from c193_group_zone_access where zone_name='site' and group_id=1")
  state('close')
 sys.exit()
if sys.argv[1]=='seed': seed()
def translate():
 assert sql("select count(*) from c193_translate where id between 700000 and 799999")=='0'
 assert sql("select count(*) from c193_news")=='16'
 for table,field,base in [('news','title',710000),('news','news',720000),('news','news_article',730000),('seo_meta_keywords','meta_keyword',740000)]:
  cond=" where meta_for_type='news'" if table!='news' else ''
  sql(f"insert into c193_translate select id+{base},'EN',1,{field},'',0,2 from c193_{table}"+cond)
  sql(f"update c193_{table} set {field}=id+{base}"+cond)
 # Second translated field overlaps the first. A non-current language cannot add a result.
 sql("update c193_translate set text_original='overlapmark' where id=730103")
 sql("insert into c193_translate values (720106,'FR',1,'quartzmark','',0,2)")
if sys.argv[1]=='translate': translate(); sys.exit()
# The legacy translate phase writes translation IDs directly, outside the News API.
if sys.argv[1]=='translated':
 assert 'READY65' in page('index.php?action193=rebuild65',cookie=login(2,'82'))
def limit(mode):
 assert 'CAP65' in page('index.php?action193='+mode,cookie=login(2,'82'))
if sys.argv[1]=='limited':
 assert sql("select count(*) from c193_values where the_name='maximum_result_count_point'")=='0'
 limit('cap')
try:
 for v in ('82','83','84','85'):
  for role in (2,1,3): run(role,v)
finally:
 if sys.argv[1]=='limited': limit('reset')
