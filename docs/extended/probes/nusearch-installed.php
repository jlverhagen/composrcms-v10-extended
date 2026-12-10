<?php
/** Installed CMS loader and owned SQL engine checks; full-site indexing deliberately unrun. */
return (function(){
 $phase=$GLOBALS['W15_NUSEARCH_PHASE']??'accept';$checks=array();$cases=0;
 $ck=function($ok,$name)use(&$checks){$checks[$name]=(bool)$ok;if(!$ok)throw new RuntimeException('Nusearch: '.$name);};
 $dir=dirname(get_custom_file_base()).'/w15-nusearch-live-20261209';$path=$dir.'/state.json';$state=is_file($path)?json_decode(file_get_contents($path),true,512,JSON_THROW_ON_ERROR):array();$db=$GLOBALS['SITE_DB'];$f=$GLOBALS['FORUM_DB'];
 $save=function()use(&$state,$path){file_put_contents($path,json_encode($state,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));chmod($path,0600);};
 $ck(get_option('site_closed')==='1'&&get_site_default_lang()==='EN'&&!multi_lang_content(),'resting_site_language');foreach(array('last_insult_time','last_disastr_time','last_downloads_followup_email_send')as$k)$ck(get_value($k)==='2147483647','paused_'.$k);
 $ck(addon_installed('search')&&get_forum_type()==='cns','native_prerequisites');require_code('points');
    $digest=function($rows){$rows=array_map('serialize',$rows);sort($rows);return hash('sha256',serialize($rows));};
    $snapshot=function()use($db,$f,&$state,$digest){
        $out=array();$tables=array('newsletters','newsletter_archive','newsletter_subscribers','newsletter_subscribe','newsletter_drip_send','newsletter_periodic','privilege_list','config','chat_friends','members_mentors','db_meta','db_meta_indices','filedump','gifts','chargelog','group_points','members_gifts','iotd','download_downloads','download_logging','notifications_enabled','digestives_tin','digestives_consumed','group_category_access','member_category_access','group_privileges','rating','review_supplement');
        foreach($db->query_select('db_meta',array('m_table'))as$r)if(preg_match('/^(booking|bookable|buildr|calendar|quiz|catalogue|prices|members_diseases)/',$r['m_table']))$tables[]=$r['m_table'];
        foreach(array_unique($tables)as$t){if(!$db->table_exists($t))continue;$rows=$db->query_select($t,array('*'));if($t==='db_meta')$rows=array_values(array_filter($rows,function($r){return strpos($r['m_table'],'w15_nu_')!==0;}));if($t==='db_meta_indices')$rows=array_values(array_filter($rows,function($r){return strpos($r['i_table'],'w15_nu_')!==0;}));$out[$t]=$digest($rows);}
        foreach(array('f_groups','f_group_members','f_member_custom_fields','f_forum_groupings','f_topics','f_posts','f_forums')as$t)$out[$t]=$digest($f->query_select($t,array('*')));
        $out['member_identity']=$digest($f->query_select('f_members',array('id','m_username','m_email_address','m_pass_hash_salted','m_pass_salt','m_password_compat_scheme','m_validated','m_primary_group','m_language','m_avatar_url','m_is_perm_banned')));
        foreach($f->query_select('f_members',array('id'),null,'ORDER BY id')as$r){$id=$r['id'];$GLOBALS['TOTAL_POINTS_CACHE']=array();$GLOBALS['POINT_INFO_CACHE']=array();$out['balances'][$id]=array(total_points($id),available_points($id),get_gift_points_used($id));}ksort($out);return$out;
    };
 $index='w15_nu_fulltext_index';$content='w15_nu_1209_content';
 $liveIndexes=array('ft_index_commonality','cpages_fulltext_index','ce_fulltext_index','f_posts_fulltext_index','f_pposts_fulltext_index');
 $indexState=function()use($db,$liveIndexes,$digest){$r=array();foreach($liveIndexes as$t)$r[$t]=$db->table_exists($t)?$digest($db->query_select($t,array('*'))):null;$r['cursor']=get_value('last_composr_fulltext_indexer_time',null,true);return$r;};
 if(!isset($state['prior'])){
  $ck($phase==='preflight'&&!addon_installed('nusearch'),'preinstall_only');$ck(!$db->table_exists($index)&&!$db->table_exists($content),'owned_tables_absent');$state['prior']=$snapshot();$state['live_indexes']=$indexState();$save();
 }
 $ck($state['prior']===$snapshot(),'prior_data_before');$ck($state['live_indexes']===$indexState(),'live_indexes_and_cursor_preserved');
 if($phase==='preflight')return array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'phase'=>$phase,'checks'=>$checks,'snapshot_keys'=>count($state['prior']),'live_indexes'=>$state['live_indexes']);
 $ck(addon_installed('nusearch'),'addon_installed');require_code('search');
 $ck((new ReflectionFunction('init__search'))->getFileName()!==get_file_base().'/sources/search.php','override_loader_active');
 $ck(defined('MINIMUM_AUTOCOMPLETE_LENGTH')&&defined('APPEARANCE_CONTEXT_body')&&APPEARANCE_CONTEXT_body===3,'core_and_addon_constants');
 $ck(class_exists('Composr_fulltext_engine')&&class_exists('FieldsSearchHook'),'engine_parent_available');
 if(!isset($state['owned_tables_created'])){
  $ck($phase==='accept'&&!$db->table_exists($index),'new_fixture_schema_only');if($db->table_exists($content))$ck($db->query_select_value($content,'COUNT(*)')===0,'retained_partial_empty_content');
  if(!$db->table_exists($content))$db->create_table($content,array('id'=>'*INTEGER','title'=>'SHORT_TEXT','body'=>'LONG_TEXT','category'=>'INTEGER','created'=>'TIME','edited'=>'?TIME'));
  $db->create_table($index,array('i_id'=>'*INTEGER','i_lang'=>'*LANGUAGE_NAME','i_ngram'=>'*INTEGER','i_ac'=>'*INTEGER','i_occurrence_rate'=>'REAL','i_category'=>'INTEGER'));
  $db->create_index($index,'content_id',array('i_id'));$state['owned_tables_created']=true;$save();
 }
 $oldReport=error_reporting(E_ALL);set_error_handler(function($n,$s,$file,$line){if(error_reporting()&$n)throw new ErrorException($s,0,$n,$file,$line);return false;});
 $savedGet=$_GET;$savedConfig=$GLOBALS['SEARCH_CONFIG_OVERRIDE']??null;$oldTotal=$GLOBALS['TOTAL_SEARCH_RESULTS']??null;
 try{
  $GLOBALS['SEARCH_CONFIG_OVERRIDE']=array('fulltext_scale_by_commonality'=>'0','fulltext_allow_fuzzy_search'=>'0','fulltext_use_imprecise_ordering'=>'1');
  $t=Composr_fulltext_engine::get_tokeniser('EN');$ck($t instanceof LangTokeniser_EN,'native_tokeniser_loader');
  foreach(array('','hello','+alpha -beta','"hello world"','123 456','Café déjà')as$q){$r=$t->query_to_search_tokens($q);++$cases;$ck(count($r)===3,'token_tuple_'.strval($cases));}
  $ck($t->query_to_search_tokens('+alpha -beta "hello world"')===array(array('hello world'=>false),array('alpha'=>true),array('beta'=>true)),'boolean_contract');
  foreach(array('0','1')as$cron){$_GET['keep_has_cron']=$cron;$_GET['keep_composr_fulltext_engine']='1';$ck(can_use_composr_fulltext_engine('cns_posts','alpha',false)===($cron==='1'),'native_selector_cron_'.$cron);++$cases;}
  $ck(!can_use_composr_fulltext_engine('cns_posts','',true),'blank_guard');$_GET['keep_composr_fulltext_engine']='0';$ck(!can_use_composr_fulltext_engine('cns_posts','alpha',false),'url_off');$ck(can_use_composr_fulltext_engine('cns_posts','alpha',true),'heavy_filter');
  foreach(array('cns_posts','cns_own_pt','catalogue_entries','comcode_pages')as$h){require_code('hooks/modules/search/'.$h);$o=object_factory('Hook_search_'.$h);$ck($o instanceof FieldsSearchHook&&method_exists($o,'index_for_search'),'native_hook_loader_'.$h);++$cases;}
  require_code('hooks/systems/cron/composr_fulltext_indexer');$ck(isset(find_all_hooks('systems','cron')['composr_fulltext_indexer'])&&method_exists('Hook_cron_composr_fulltext_indexer','run'),'cron_discovered_unrun');
  $engine=new Composr_fulltext_engine();$id=PHP_MAJOR_VERSION*10+PHP_MINOR_VERSION;
  $rows=array(array('id'=>$id*10+1,'title'=>'alpha','body'=>'elephant','category'=>1,'created'=>100,'edited'=>null),array('id'=>$id*10+2,'title'=>'alpha','body'=>'ox','category'=>2,'created'=>200,'edited'=>201));
  foreach($rows as$row){$existing=$db->query_select($content,array('*'),array('id'=>$row['id']));if(empty($existing))$db->query_insert($content,$row);else$ck($existing===array($row),'owned_content_exact_'.$row['id']);}
  foreach(array(null,0,10)as$i=>$initial){$row=$rows[$i%2];$n=$initial;$stats=array();$engine->index_for_search($db,$index,$row,array('title'=>1,'body'=>3),array('id'=>'i_id'),array('category'=>'i_category'),$n,$stats,'EN',false);++$cases;$ck($n===($initial===null?null:$initial+2),'optional_counter_'.$i);$stored=$db->query_select($index,array('*'),array('i_id'=>$row['id']));$ck(count($stored)===2,'owned_index_rows_'.$i);foreach($stored as$j=>$v)$ck(is_finite($v['i_occurrence_rate'])&&$v['i_occurrence_rate']>0,'finite_rate_'.$i.'_'.$j);}
  $search=function($q,$extra='',$meta=false,$title=false,$max=10,$start=0)use($engine,$db,$index,$content,$id){$GLOBALS['TOTAL_SEARCH_RESULTS']=0;return$engine->get_search_rows($db,$index,$db->get_table_prefix().$content.' r',array('id'=>'i_id'),' AND r.id IN ('.strval($id*10+1).','.strval($id*10+2).')',$extra,$q,true,$meta,$title,$max,$start,'id','ASC');};
  foreach(array(array('alpha','',false,true,array($id*10+1,$id*10+2)),array('elephant','',false,false,array($id*10+1)),array('alpha',' AND ixxx.i_category=2',false,true,array($id*10+2)),array('alpha','',true,false,array()),array('','',false,false,array()))as$i=>$c){$r=$search($c[0],$c[1],$c[2],$c[3]);++$cases;$ck(array_column($r,'id')===$c[4],'native_sql_search_'.$i);$ck($GLOBALS['TOTAL_SEARCH_RESULTS']===count($c[4]),'native_sql_count_'.$i);}
  $r=$search('alpha','',false,true,1,1);++$cases;$ck(array_column($r,'id')===array($id*10+2)&&$GLOBALS['TOTAL_SEARCH_RESULTS']===2,'native_sql_pagination');
  $stats=array();$where=$engine->generate_since_where_clause($db,$index,array('created'=>false,'edited'=>true),100,$stats);++$cases;$ck($stats===null&&strpos($where,'created>100')!==false&&strpos($where,'edited IS NOT NULL')!==false,'native_incremental_predicate');
  $ck($state['prior']===$snapshot(),'prior_data_after');$ck($state['live_indexes']===$indexState(),'live_indexes_after');
  $counts=array('content'=>$db->query_select_value($content,'COUNT(*)'),'index'=>$db->query_select_value($index,'COUNT(*)'));
  return array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'phase'=>$phase,'checks'=>$checks,'native_cases'=>$cases,'snapshot_keys'=>count($state['prior']),'owned_counts'=>$counts,'scope'=>'Actual installed CMS override/tokeniser/hook loading and actual CMS MySQL owned index/search/counter/filter/count/pagination predicates. Hook info/run/render and full-site cron/schema migrations/real content indexing/permission/ranking/performance/diagnostic endpoint remain unrun. No commonality weighting. Known CRC collisions remain #184; successful synthetic distinct-length queries are not broad search correctness acceptance.');
 }finally{$_GET=$savedGet;$GLOBALS['SEARCH_CONFIG_OVERRIDE']=$savedConfig;$GLOBALS['TOTAL_SEARCH_RESULTS']=$oldTotal;restore_error_handler();error_reporting($oldReport);}
})();
