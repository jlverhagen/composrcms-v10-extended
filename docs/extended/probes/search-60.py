"""Run beside the #65 probe as probe.py on a stopped, cloned #65 dataset."""
import time
import sys
mode=sys.argv[1]
assert mode in ('run','save','baseline','scale')
sys.argv[1]='web'
from pathlib import Path
base=Path('probe.py').read_text()
exec(base[:base.index('def run(role,v):')])
def put(i,value):
 val="CONVERT(0x"+value.encode().hex()+" USING utf8mb4)"
 sql(f"update c193_translate set text_original={val} where id={730000+i} and language='EN'" if multilingual else f"update c193_news set news_article={val} where id={i}")
def search(word,v='82',limit=20,start=0,role=2):
 q=up.urlencode(dict(page='search',type='results',id='news',content=word,search_news=1,search_max=limit,direction='DESC',sort='add_date',days=-1,search_start=start))
 body=page('site/index.php?'+q,v=v,cookie=login(role,v))
 ids=sorted(set(map(int,re.findall('SampleItem([0-9]+)',body))))
 if 'Status: 500' in body or not ids and 'yielded no results' not in body:
  (d/'fail.out').write_text(body)
  raise RuntimeError(' '.join(re.sub('<[^>]*>',' ',body).split())[:300])
 print(v,word,ids,flush=True)
 return ids
assert sql("select count(*) from c193_news where id between 101 and 116")=="16"
for i,value in enumerate(['café naïve','caf&eacute; na&#239;ve','caf&#233; na&iuml;ve','caf&#xE9; naïve','caf&amp;eacute;','eacute'],107):
 if mode in ('baseline','run'): put(i,value)
if mode=='baseline':
 assert search('café')==[107]
 assert search('eacute')==[108,111,112]
 sys.exit()
script=script.replace("if ($mode==='session')", """if ($mode==='upgrade60' || $mode==='rebuild60' || $mode==='save60') {
 if (get_member()!=2) exit;
 require_code('news2');
 require_code('news');
 require_lang('news');
 if ($mode==='save60') {
  $title='Fixture'.uniqid().PHP_VERSION_ID;
  $id=add_news($title,'Trial', 'Fixture', 0,0,0,0,'','jalape&ntilde;o',1,array(1),null,null,0,null,null,'','manual','manual',array());
  $db=$GLOBALS['SITE_DB'];
  $where=array('s_id'=>$id,'s_lang'=>multi_lang_content()?user_lang():'');
  if ($db->query_select_value('news_search_text','s_news_article',$where)!=='jalapeño') exit('ADD60');
  edit_news($id,$title,'Trial','Fixture',0,0,0,0,'','fa&#231;ade',1,array(1),'manual','manual','',null,null,null,null,array());
  if ($db->query_select_value('news_search_text','s_news_article',$where)!=='façade') exit('EDIT60');
  delete_news($id);
  if ($db->query_select_value_if_there('news_search_text','s_id',array('s_id'=>$id))!==null) exit('DELETE60');
 } elseif ($mode==='upgrade60') {
  require_once $FILE_BASE.'/site/pages/modules/news.php';
  (new Module_news())->install(7);
 } else refresh_news_search_text();
 exit('DONE60');
}
if ($mode==='session')""")
(d/'runner.php').write_text(script)
def refresh(action,v='82'):
 result=page('index.php?action193='+action+'60',v=v,cookie=login(2,v))
 if 'DONE60' not in result:
  (d/'fail.out').write_text(result)
  raise RuntimeError(' '.join(re.sub('<[^>]*>',' ',result).split())[-300:])
if mode=='save':
 for v in ('82','83','84','85'): refresh('save',v)
 print('PASS SAVE')
 sys.exit()
if mode=='scale':
 assert not multilingual
 assert sql('select count(*) from c193_news where id>=10000')=='0'
 try:
  for offset in range(0,2048,128):
   sql("insert into c193_news values "+','.join(f"({10000+i},1700000000,'Scale{i}','',concat(repeat('benchmark material ',110),' caf&eacute; ',if({i}%256=0,'rareword','normal')),0,0,0,'','Fixture',2,1,NULL,1,0,'','',2,'',2,'',2)" for i in range(offset,offset+128)))
  t=time.monotonic()
  refresh('rebuild')
  print('rebuild',round(time.monotonic()-t,3))
  assert sql("select count(*) from c193_news_search_text where s_id>=10000")=='2048'
  t=time.monotonic()
  for i in range(20):
   assert sql("select count(*) from c193_news_search_text where match(s_title,s_news,s_news_article) against('+rareword +café' in boolean mode)")=='8'
  print('ms including CLI',round((time.monotonic()-t)*50,2))
 finally:
  sql('delete from c193_news where id between 10000 and 12047')
  refresh('rebuild')
 sys.exit()
def original():
 return sql("select id,hex(text_original) from c193_translate where id between 730107 and 730112 and language='EN' order by id" if multilingual else "select id,hex(news_article) from c193_news where id between 107 and 112 order by id")
before=original()
refresh('upgrade')
print(sql("select s_id,s_news_article from c193_news_search_text where s_id between 107 and 112 and s_lang in ('','EN')"))
for v in ['82','83','84','85']:
 assert search('café',v)==[107,108,109,110]
 assert search('eacute',v)==[111,112]
 assert search('naïve',v)==[107,108,109,110]
 assert search('café naïve',v)==[107,108,109,110]
 assert search('"café naïve"',v)==[107,108,109,110]
 assert search('café',v,1,1)==[109]
 assert search('cafe',v)==[107,108,109,110]
 assert search('+café +naïve',v)==[107,108,109,110]
 assert search('+café -absentword',v)==[107,108,109,110]
refresh('rebuild')
assert search('café')==[107,108,109,110]
assert before==original()
print('PASS60')
