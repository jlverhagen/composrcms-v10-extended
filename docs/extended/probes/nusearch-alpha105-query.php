<?php
/** Native read-only retained-fixture SQL and physical metadata preservation. */
return(function(){
 $phase=$GLOBALS['W15_NU105_PHASE']??'test';$checks=array();$cases=0;$ck=function($ok,$name)use(&$checks){$checks[$name]=(bool)$ok;if(!$ok)throw new RuntimeException('Nusearch resume: '.$name);};
 $db=$GLOBALS['SITE_DB'];$f=$GLOBALS['FORUM_DB'];
 $ck(get_option('site_closed')==='1'&&get_site_default_lang()==='EN'&&!multi_lang_content(),'resting_site');foreach(array('last_insult_time','last_disastr_time','last_downloads_followup_email_send')as$k)$ck(get_value($k)==='2147483647','paused_'.$k);
 $oldHooks=$GLOBALS['UPON_QUERY_HOOKS_CACHE'];$oldGet=$_GET;$oldConfig=$GLOBALS['SEARCH_CONFIG_OVERRIDE']??null;$oldTotal=$GLOBALS['TOTAL_SEARCH_RESULTS']??null;$oldReport=error_reporting(E_ALL);
 if(!class_exists('W15NuResumeReadGuard',false)){class W15NuResumeReadGuard{public $blocked=0;public $selects=0;public function run_pre($ob,$query,$max,$start,$fail_ok,$get_insert_id){if(!preg_match('/^\s*\(?\s*(SELECT|SHOW)\b/i',$query)){++$this->blocked;throw new RuntimeException('Read-only audit blocked unexpected SQL write');}++$this->selects;}}}
 $guard=new W15NuResumeReadGuard();$GLOBALS['UPON_QUERY_HOOKS_CACHE']=($oldHooks??array())+array('w15_nusearch_read_guard'=>$guard);set_error_handler(function($n,$s,$file,$line){if(error_reporting()&$n)throw new ErrorException($s,0,$n,$file,$line);return false;});
 try{
 
 require_code('search');$ck(function_exists('non_overridden__init__search')&&defined('MINIMUM_AUTOCOMPLETE_LENGTH')&&defined('APPEARANCE_CONTEXT_body'),'native_initializers');
 $index='w15_nu_fulltext_index';$content='w15_nu_1209_content';$ck($db->query_select_value($content,'COUNT(*)')===2&&$db->query_select_value($index,'COUNT(*)')===4,'original_owned_rows_retained');
 $GLOBALS['SEARCH_CONFIG_OVERRIDE']=array('fulltext_scale_by_commonality'=>'0','fulltext_allow_fuzzy_search'=>'0','fulltext_use_imprecise_ordering'=>'1');$engine=new Composr_fulltext_engine();
 $search=function($q,$extra='',$meta=false,$title=false,$max=10,$start=0)use($engine,$db,$index,$content){$GLOBALS['TOTAL_SEARCH_RESULTS']=0;return$engine->get_search_rows($db,$index,$db->get_table_prefix().$content.' r',array('id'=>'i_id'),' AND r.id IN (821,822)',$extra,$q,true,$meta,$title,$max,$start,'id','ASC');};
 foreach(array(array('alpha','',false,true,array(821,822)),array('ox','',false,false,array(822)),array('alpha',' AND ixxx.i_category=2',false,true,array(822)),array('alpha','',true,false,array()),array('','',false,false,array()))as$i=>$c){$r=$search($c[0],$c[1],$c[2],$c[3]);++$cases;$ck(array_column($r,'id')===$c[4],'native_select_ids_'.$i);$ck($GLOBALS['TOTAL_SEARCH_RESULTS']===count($c[4]),'native_count_'.$i);}
 $r=$search('alpha','',false,true,1,1);++$cases;$ck(array_column($r,'id')===array(822)&&$GLOBALS['TOTAL_SEARCH_RESULTS']===2,'native_pagination_count');
 $stemmer=Composr_fulltext_engine::get_stemmer('EN');$terms=array();foreach(array('alpha','elephant','ox')as$word){$stem=is_object($stemmer)?$stemmer->stem($word):$word;$terms[$word]=array('stem'=>$stem,'crc'=>(new CRC24())->calculate($stem));}
 $collision=$search('elephant');$witness=array('terms'=>$terms,'returned_ids'=>array_column($collision,'id'),'total'=>$GLOBALS['TOTAL_SEARCH_RESULTS'],'expected_text_match_ids'=>array(821),'is_correct_search_result'=>array_column($collision,'id')===array(821));
 $ck($guard->blocked===0,'no_write_attempt');
 return array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'phase'=>$phase,'checks'=>$checks,'native_cases'=>$cases,'write_attempts'=>$guard->blocked,'queries_observed'=>$guard->selects,'collision_witness'=>$witness,'private_package_directory'=>defined('EXTENDED_LOCAL_ADDON_DIRECTORY')?EXTENDED_LOCAL_ADDON_DIRECTORY:null,'scope'=>'Actual installed CMS/MySQL read-only synthetic rows: non-colliding title/body/filter/meta/count/pagination checks. Collision witness is observed failure, not search correctness acceptance. No SQL writes, indexer execution, hook info/run/render, global migration, real content search, permission or performance acceptance.');
 }finally{$GLOBALS['UPON_QUERY_HOOKS_CACHE']=$oldHooks;$_GET=$oldGet;$GLOBALS['SEARCH_CONFIG_OVERRIDE']=$oldConfig;$GLOBALS['TOTAL_SEARCH_RESULTS']=$oldTotal;restore_error_handler();error_reporting($oldReport);}
})();
