<?php
/** Actual installed populated task imports; new owned rows only, finally removed. */
return(function(){
 $phase=$GLOBALS['W15_CSV_LANGUAGE_PHASE']??'preflight';if(!$GLOBALS['FORUM_DRIVER']->is_super_admin(get_member()))access_denied('I_ERROR');$db=$GLOBALS['SITE_DB'];$checks=array();$cases=array();$ck=function($b,$n)use(&$checks){$checks[$n]=(bool)$b;if(!$b)throw new RuntimeException('CSV language witness: '.$n);};
 $GLOBALS['W15_NUSEARCH_HELPER_PHASE']='accept';$p=require '/home/composr/w15-post-messaging-preservation-20261210/preservation.php';$ck($p['snapshot_keys']===76&&!in_array(false,$p['checks'],true),'full76_before');
 require_code('newsletter');require_code('global4');require_code('extended_version');require_code('hooks/systems/tasks/import_newsletter_subscribers');require_lang('newsletter');require_lang('cns');
 $ck(extended_distribution_version()==='2026.12.1-alpha.28','released_alpha28');
 foreach(array('sources/hooks/systems/tasks/import_newsletter_subscribers.php'=>'e91b0ef3bda7deee7e9155ed8306e34e8060dec181dec5bb33c0e2edd6c16bc9','adminzone/pages/modules/admin_newsletter.php'=>'0b7420187a33654a6a7677b96c90c9dbaa409edfbe637413d4e4076e94276400','sources/newsletter.php'=>'769faa40f9fb4107c7f3d5254b9c2a0c9e9e9fb20148ac951c8cebe2e9ab21ec')as$n=>$h)$ck(hash_file('sha256',get_file_base().'/'.$n)===$h,'released_'.basename($n));
 $ck(is_dir(get_custom_file_base().'/lang_custom/TA')||is_dir(get_custom_file_base().'/lang/TA'),'TA_available');
 $v=strval(PHP_MAJOR_VERSION).strval(PHP_MINOR_VERSION);$fixture=json_decode(file_get_contents(__DIR__.'/fixtures/'.$v.'/expected.json'),true,512,JSON_THROW_ON_ERROR);$emails=$fixture['emails'];
 $id=$db->query_select_value('newsletters','MIN(id)');$ck($id!==null,'existing_newsletter');
 foreach($emails as$e){$ck($db->query_select('newsletter_subscribers',array('*'),array('email'=>$e))===array(),'new_address_'.$e);$ck($db->query_select('newsletter_subscribe',array('*'),array('email'=>$e))===array(),'no_existing_subscriptions_'.$e);}
 if($phase!=='test')return array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'phase'=>$phase,'checks'=>$checks,'scope'=>'Read-only preflight/restored state; no populated task executed.');
 if(!class_exists('W15CsvLanguageGuard',false)){class W15CsvLanguageGuard{public $emails=array();public $ids=array();public $prefix;public $newsletterId;public $writes=0;public $blocked=0;public $reads=0;public function run_pre($ob,$q,$max,$start,$fail,$insert){if(preg_match('/^\s*\(?\s*(SELECT|SHOW)\b/i',$q)){++$this->reads;return;}$ok=false;$table=preg_quote($this->prefix,'/');
  if(preg_match('/^INSERT INTO '.$table.'newsletter_(subscribers|subscribe) \([a-z_, ]+\) VALUES \(.+\)$/s',$q)){foreach($this->emails as$e)if(strpos($q,"'".$e."'")!==false)$ok=true;}
  if(preg_match('/^DELETE FROM '.$table.'newsletter_(subscribers|subscribe) WHERE \((?:newsletter_id='.$this->newsletterId.' AND )?email=\x27([^\x27]+)\x27(?: AND newsletter_id='.$this->newsletterId.')?\)\s*(?:LIMIT 1)?\s*$/',$q,$m))$ok=in_array($m[2],$this->emails,true);
  if(preg_match('/^UPDATE '.$table.'newsletter_subscribers SET .* WHERE \(id=(\d+)\)\s*(?:LIMIT 1)?\s*$/',$q,$m))$ok=in_array(intval($m[1]),$this->ids,true);
  if(!$ok){++$this->blocked;$blockedPath=__DIR__.'/blocked-'.$GLOBALS['W15_CSV_LANGUAGE_PHASE'].'-php'.PHP_MAJOR_VERSION.PHP_MINOR_VERSION.'.json';if(is_file($blockedPath))$blockedPath.='.'.strval(time());file_put_contents($blockedPath,json_encode(array('query'=>$q),JSON_PRETTY_PRINT));throw new RuntimeException('Populated CSV guard blocked unexpected SQL write');}++$this->writes;
 }}}
 $oldHooks=$GLOBALS['UPON_QUERY_HOOKS_CACHE'];$oldConfig=$GLOBALS['CONFIG_OPTIONS_CACHE'];$oldMass=get_mass_import_mode();$oldLimit=$GLOBALS['NO_QUERY_LIMIT'];$oldReport=error_reporting(E_ALL);$guard=new W15CsvLanguageGuard();$guard->emails=$emails;$guard->prefix=$db->get_table_prefix();$guard->newsletterId=$id;$GLOBALS['UPON_QUERY_HOOKS_CACHE']=($oldHooks??array())+array('w15_csv_language_guard'=>$guard);
 set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n)throw new ErrorException($s,0,$n,$f,$l);return false;});
 $cleanup=array();$retainedIds=array();
 try{
  $GLOBALS['CONFIG_OPTIONS_CACHE']['stats_when_closed']=array('c_value'=>'0','_cached_string_value'=>'0');$ck(get_option('stats_when_closed')==='0','request_local_no_effect_logging');
  $run=function($name,$level=1)use(&$cases,$ck,$id,$v,$db,$guard,$emails){$input=__DIR__.'/consumed-'.$v.'-'.$name.'-'.str_replace('.','-',strval(microtime(true))).'.csv';$ck(!file_exists($input),'fresh_input_'.$name);copy(__DIR__.'/fixtures/'.$v.'/'.$name.'.csv',$input);$r=(new Hook_task_import_newsletter_subscribers())->run('EN',$id,$level,$input);$ck(is_array($r)&&$r[0]==='text/html'&&!file_exists($input),'native_task_'.$name);foreach($emails as$e){$x=$db->query_select_value_if_there('newsletter_subscribers','id',array('email'=>$e));if($x!==null&&!in_array($x,$guard->ids,true))$guard->ids[]=$x;}$cases[]=$name;};
  $sub=function($e)use($db){$rows=$db->query_select('newsletter_subscribers',array('*'),array('email'=>$e));return count($rows)===1?$rows[0]:null;};
  $subscription=function($e)use($db,$id){$rows=$db->query_select('newsletter_subscribe',array('*'),array('email'=>$e,'newsletter_id'=>$id));return count($rows)===1?$rows[0]:null;};
  $witnesses=array();
  foreach(array('hash-before-language','language-before-hash')as$name){
   $run($name);$e=$fixture['cases'][$name]['email'];$row=$sub($e);$want=$fixture['cases'][$name];
   $ck($row!==null,'created_'.$name);$retainedIds[$e]=$row['id'];
   $ck($row['code_confirm']===9321,'unconfirmed_'.$name);$ck($subscription($e)['the_level']===1,'subscription_'.$name);
   $ck($row['language']==='EN','witness_falls_back_to_EN_'.$name);$ck($row['the_password']===$want['buggy_hash'],'witness_hash_'.$name);
   $witnesses[$name]=array('intended_language'=>'TA','actual_language'=>$row['language'],'password_matches_intended'=>$row['the_password']==='owned-language-hash','language_correct'=>$row['language']==='TA','confirmed_delivery_tested'=>false);
  }
  $ck($guard->blocked===0,'no_unexpected_sql_write');
 }finally{
  // Only newly absent-at-start addresses are eligible for cleanup. No old row is removed.
  foreach($emails as$e){$db->query_delete('newsletter_subscribe',array('email'=>$e));$db->query_delete('newsletter_subscribers',array('email'=>$e));$cleanup[$e]=$db->query_select('newsletter_subscribe',array('*'),array('email'=>$e))===array()&&$db->query_select('newsletter_subscribers',array('*'),array('email'=>$e))===array();}
  $cleanupPath=__DIR__.'/cleanup-php'.$v.'.json';if(is_file($cleanupPath))$cleanupPath.='.'.strval(time());file_put_contents($cleanupPath,json_encode(array('rows_removed'=>$cleanup,'blocked'=>$guard->blocked,'owned_write_statements'=>$guard->writes),JSON_PRETTY_PRINT));
  $GLOBALS['UPON_QUERY_HOOKS_CACHE']=$oldHooks;$GLOBALS['CONFIG_OPTIONS_CACHE']=$oldConfig;set_mass_import_mode($oldMass);$GLOBALS['NO_QUERY_LIMIT']=$oldLimit;restore_error_handler();error_reporting($oldReport);
 }
 $ck(!in_array(false,$cleanup,true),'new_owned_rows_removed');$GLOBALS['W15_NUSEARCH_HELPER_PHASE']='accept';$p=require '/home/composr/w15-post-messaging-preservation-20261210/preservation.php';$ck($p['snapshot_keys']===76&&!in_array(false,$p['checks'],true),'full76_after');
 return array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'phase'=>$phase,'diagnostic_checks'=>$checks,'cases'=>$cases,'known_failures'=>$witnesses,'owned_subscriber_ids'=>array_values($retainedIds),'owned_write_statements'=>$guard->writes,'unexpected_writes'=>$guard->blocked,'all_new_rows_removed'=>!in_array(false,$cleanup,true),'scope'=>'Known-failure witness only. Actual installed task with actual MySQL inserts/updates/deletes for four new unconfirmed example.invalid addresses only; two known-incorrect language/header cases, not semantic acceptance. Full preexisting-row preservation before/after; no real subscribers/members edited, no mail or scheduled task. Request-local logging and interest-level settings restored. Not ordinary multipart upload/controller/preview/send acceptance; auto-increment high-water may advance. Input masters/reports retained.');
})();
