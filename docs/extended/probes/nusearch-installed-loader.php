<?php
/** Read-only native loader matrix after the broader probe stopped on lifecycle drift. */
return(function(){
 $checks=array();$ck=function($b,$n)use(&$checks){$checks[$n]=(bool)$b;if(!$b)throw new RuntimeException($n);};$db=$GLOBALS['SITE_DB'];$dir=dirname(get_custom_file_base()).'/w15-nusearch-live-20261209';$state=json_decode(file_get_contents($dir.'/state.json'),true,512,JSON_THROW_ON_ERROR);
 $ck(get_option('site_closed')==='1'&&get_site_default_lang()==='EN'&&!multi_lang_content(),'resting_site');foreach(array('last_insult_time','last_disastr_time','last_downloads_followup_email_send')as$k)$ck(get_value($k)==='2147483647','paused_'.$k);
 $old=error_reporting(E_ALL);set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n)throw new ErrorException($s,0,$n,$f,$l);return false;});$get=$_GET;
 try{require_code('search');$ck(function_exists('non_overridden__init__search'),'parent_loaded_after_override');$ck(defined('MINIMUM_AUTOCOMPLETE_LENGTH')&&defined('MAXIMUM_AUTOCOMPLETE_SUGGESTIONS')&&APPEARANCE_CONTEXT_body===3,'all_initializers_complete');$t=Composr_fulltext_engine::get_tokeniser('EN');$ck($t instanceof LangTokeniser_EN,'native_tokeniser');$cases=0;
 foreach(array('','hello','+alpha -beta','"hello world"','123 456','Café déjà')as$q){$r=$t->query_to_search_tokens($q);$ck(count($r)===3,'token_tuple_'.strval(++$cases));}
 $ck($t->query_to_search_tokens('+alpha -beta "hello world"')===array(array('hello world'=>false),array('alpha'=>true),array('beta'=>true)),'boolean_contract');
 foreach(array('0','1')as$v){$_GET['keep_has_cron']=$v;$_GET['keep_composr_fulltext_engine']='1';$ck(can_use_composr_fulltext_engine('cns_posts','alpha',false)===($v==='1'),'cron_gate_'.$v);++$cases;}
 $ck(!can_use_composr_fulltext_engine('cns_posts','',true),'blank_guard');$_GET['keep_composr_fulltext_engine']='0';$ck(!can_use_composr_fulltext_engine('cns_posts','alpha',false),'url_off');$ck(can_use_composr_fulltext_engine('cns_posts','alpha',true),'heavy_filter');
 $index=array();foreach(array('ft_index_commonality','ce_fulltext_index','cpages_fulltext_index','f_posts_fulltext_index','f_pposts_fulltext_index')as$t)$index[$t]=$db->table_exists($t,true)?$db->query_select_value($t,'COUNT(*)'):null;
 return array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'phase'=>$GLOBALS['W15_NUSEARCH_PHASE'],'status'=>'loader_pass_integration_blocked','checks'=>$checks,'native_cases'=>$cases,'index_counts'=>$index,'cursor'=>get_value('last_composr_fulltext_indexer_time',null,true),'scope'=>'Read-only actual CMS override initialization/tokeniser/selector. Broader SQL harness stopped on mismatch and unexpected index lifecycle change. Original failure retained. Full indexing, permissions, ranking and benchmark remain unaccepted. Indexer hook held outside discovery pending investigation.');
 }finally{$_GET=$get;restore_error_handler();error_reporting($old);}
})();
