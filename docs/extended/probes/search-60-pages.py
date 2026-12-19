"""Use only on private network-disabled #65 clones upgraded by search-60.py."""
import sys,html
from pathlib import Path
mode=sys.argv[1]
assert mode in ('baseline','pages','nusearch','editor','imports')
sys.argv[1]='web'
base=Path('probe.py').read_text()
exec(base[:base.index('def run(role,v):')].replace("if path.startswith('site/')", "if path.startswith('site/') or q.startswith('page=uxtest')"))
assert sql('select count(*) from c193_news_search_text')!='0'
extra=r"""
if (in_array($mode,array('savepage','editor','rss','wordpress'))) {
 if (get_member()!=2) exit;
 require_code('zones3');
 require_code('news2');
 require_code('news');
 require_code('database_action');
 require_code('tasks');
 if ($mode==='savepage') {
  $name=post_param_string('name');
  if (preg_match('/^uxtest[0-9]+$/D',$name)!==1) exit;
  $source=post_param_string('post');
  $path=save_comcode_page('',$name,'EN',$source,1);
  if (file_get_contents($path)!==$source) exit('source differs');
  $out=$source;
 } elseif ($mode==='editor') {
  $source=post_param_string('post');
  $out=array($source,comcode_to_tempcode($source)->evaluate(),comcode_to_tempcode($source,null,false,null,null,null,true)->evaluate());
 } elseif ($mode==='rss') {
  require_code('rss');
  require_code('hooks/systems/tasks/import_rss');
  $rss=new CMS_RSS(__DIR__.'/feed.xml',true);
  if ($rss->error!==null || count($rss->gleamed_items)!=1) exit('feed error');
  $out=(new Hook_task_import_rss())->run(0,0,1,0,0,$rss)[0];
 } else {
  require_code('hooks/systems/tasks/import_wordpress');
  $out=(new Hook_task_import_wordpress())->run(0,0,1,0,0,0)[0];
 }
 exit('BEGIN60'.json_encode($out).'END60');
}
"""
(d/'runner.php').write_text(script.replace("if ($mode==='session')",extra+"\nif ($mode==='session')"))
def request(target,post=None):
 body=page(target,post=post,v=v,cookie=cookie)
 if 'Status: 500' in body or 'Fatal error:' in body or re.search(r'(?:<b>|PHP |^)(?:Warning|Deprecated|Notice)(?:</b>)?:',body,re.M):
  (d/'p60.err').write_text(body)
  raise RuntimeError(target)
 return body
def act(action,**post):
 body=request('index.php?action193='+action,post)
 match=re.search('BEGIN60(.*?)END60',body)
 if not match:
  (d/'p60.err').write_text(body)
  raise RuntimeError((action,body[-130:]))
 return json.loads(match[1])
def plain(s):
 return ' '.join(html.unescape(re.sub('<[^>]+>',' ',s)).split())
def search(term,limit=20,start=0,**options):
 body=request('site/index.php?'+up.urlencode(dict(page='search',type='results',id='comcode_pages',content=term,search_comcode_pages=1,search_max=limit,sort='title',direction='ASC',days=-1,search_start=start,**options)))
 ids=sorted(re.findall(r'buttons__more" href="[^"]*page=uxtest(\d+)"',body))
 print(v,term,ids,re.findall('approximately [0-9]+ results',plain(body))[:1],flush=True)
 (d/'p60.out').write_text(body)
 return ids
forms=['café naïve','caf&eacute; na&#239;ve','caf&#233; na&iuml;ve','caf&#xE9; naïve','caf&amp;eacute;','eacute']
for v in (['82'] if mode=='baseline' else ['82','83','84','85']):
 cookie=login(2,v)
 if mode=='nusearch':
  assert (site/'sources_custom/hooks/modules/search/comcode_pages.php').is_file()
  assert not (site/'sources_custom/hooks/systems/cron/composr_fulltext_indexer.php').exists()
  # Four literal matches exercise both the SQL and in-memory paths on a warm cache.
  for i in range(4):
   source=f'[title]Warmcase{i}[/title]'+chr(10)*2+'warmmarkerforty'
   assert act('savepage',name='uxtest'+str(40+i),post=source)==source
  expected=['40','41','42','43']
  for repeat in range(2):
   assert search('warmmarkerforty')==expected
   assert 'approximately 4 results' in plain((d/'p60.out').read_text())
  assert sql("select count(*) from c193_cpages_v2_fulltext_index")=='0'
  for i,item in enumerate(expected):
   assert search('warmmarkerforty',1,i)==[item]
   assert 'approximately 4 results' in plain((d/'p60.out').read_text())
 if mode in ('pages','baseline','nusearch'):
  for i,value in enumerate(forms):
   source=f'[title]Pagecase{i}[/title]\n\nuxword{value}'
   assert act('savepage',name='uxtest'+str(i),post=source)==source
  for term in ['uxwordcafé','uxwordcafé','eacute','"uxwordcafé naïve"','+uxwordcafé +naïve']:
   ids=search(term)
   if mode!='baseline': assert ids==(['4','5'] if term=='eacute' else ['0','1','2','3'])
  if mode in ('pages','nusearch'):
   assert int(sql("select count(distinct the_page) from c193_cached_comcode_pages where the_page like 'uxtest%' and length(the_page)=7"))>=4
   assert search('uxwordcaf&#xE9;')==['0','1','2','3']
   assert search('UXWORDCAFÉ')==['0','1','2','3']
   assert search('uxwordcafé -naïve')==[]
   assert search('uxwordcafé',only_titles=1)==[]
   assert search('Pagecase1',only_titles=1)==['1']
   assert search('uxwordcafé',search_under='forum')==[]
   for i in range(4):
    assert search('uxwordcafé',1,i)==[str(i)]
    assert 'approximately 4 results' in plain((d/'p60.out').read_text())
   sql("update c193_comcode_pages set p_validated=0 where the_zone='' and the_page='uxtest1'")
   try:
    assert 'CHANGED65' in page('index.php?action193=fixture_open',v=v,cookie=cookie)
    cookie=login(3,v)
    assert search('uxwordcafé')==['0','2','3']
   finally:
    cookie=login(2,v)
    assert 'CHANGED65' in page('index.php?action193=fixture_close',v=v,cookie=cookie)
    sql("update c193_comcode_pages set p_validated=1 where the_zone='' and the_page='uxtest1'")
 if mode=='editor':
  for wys in (0,1):
   value='café caf&eacute; caf&#233; caf&#xE9;'
   original='<p>caf&eacute; caf&eacute; caf&eacute; caf&eacute; na&iuml;ve na&iuml;ve</p>' if wys else value
   src,view,edit=act('editor',post=original,post__is_wysiwyg=wys)
   second,again,_=act('editor',post=edit if wys else src,post__is_wysiwyg=wys)
   print(v,wys,src,plain(view),plain(again),flush=True)
   assert plain(view)==plain(again)
   if wys: assert plain(view)=='café café café café naïve naïve'
   name='uxtest'+str(70+wys)
   saved='[title]Editorcase[/title]\n\n'+second
   assert act('savepage',name=name,post=saved)==saved
   assert plain(view) in plain(request('index.php?page='+name))
 if mode=='imports':
  key=630000+int(v)
  prefix='wppdo'+v
  sql(f"""create table {prefix}_users(ID int,user_login varchar(30));
  insert into {prefix}_users values(1,'FixtureOwner');
  create table {prefix}_posts as select {key} ID,1 post_author,'publish' post_status,'post' post_type,'closed' comment_status,'closed' ping_status,'2026-01-01 12:00:00' post_date_gmt,'2026-01-02 12:00:00' post_modified_gmt,'<p>wppdomarker{v} caf&eacute; na&#239;ve</p>' post_content,'' post_password,'WordBatch{v}' post_title;
  create table {prefix}_terms as select 1 term_id,'general' slug,'General' name;
  create table {prefix}_term_taxonomy as select 1 term_id,1 term_taxonomy_id;
  create table {prefix}_term_relationships as select {key} object_id,1 term_taxonomy_id,1 term_order;
  create table {prefix}_comments(comment_post_ID int,comment_date_gmt datetime)""")
  (d/'feed.xml').write_text(f'<rss version="2.0"><channel><title>Test</title><link>http://localhost/</link><description>Fixture</description><item><title>FeedBatch{v}</title><link>http://localhost/feed{v}</link><description><![CDATA[<p>rsspdomarker{v} caf&#xE9; na&iuml;ve</p>]]></description><category>General</category></item></channel></rss>')
  for task,args in [('rss',{}),('wordpress',dict(wp_host='localhost',wp_db='cms193',wp_db_user='fixture',wp_db_password='',wp_table_prefix=prefix))]:
   assert act(task,**args)=='text/html'
   marker=('rss' if task=='rss' else 'wp')+'pdomarker'+v
   indexed=sql(f"select s_id,s_title,s_news,s_news_article from c193_news_search_text where s_news like '%{marker}%' or s_news_article like '%{marker}%'")
   print(v,task,indexed[:158],flush=True)
   assert 'café naïve' in indexed and len(indexed.splitlines())==1
   title=('FeedBatch' if task=='rss' else 'WordBatch')+v
   query=up.urlencode(dict(page='search',type='results',id='news',content='"'+marker+' café naïve"',search_news=1,search_max=10,days=-1))
   assert title in request('site/index.php?'+query),title
print('PASS',mode)
