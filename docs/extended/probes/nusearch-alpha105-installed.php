<?php
/** Published package, native read-only loader/SQL/helper matrix; full indexer stays held. */
return(function(){
 $phase=$GLOBALS['W15_NU105_PHASE']??'test';$db=$GLOBALS['SITE_DB'];$checks=array();
 $ck=function($ok,$n)use(&$checks){$checks[$n]=(bool)$ok;if(!$ok)throw new RuntimeException('NuSearch105: '.$n);};
 $GLOBALS['W15_NUSEARCH_HELPER_PHASE']='accept';$before=require '/home/composr/w15-post-messaging-preservation-20261210/preservation.php';
 $ck(count($before['checks'])===18&&!in_array(false,$before['checks'],true)&&$before['snapshot_keys']===76,'current_full76_before');
 $manifest=json_decode(file_get_contents(__DIR__.'/payload-comparison.json'),true,512,JSON_THROW_ON_ERROR);
 foreach($manifest as$row)$ck(hash_file('sha256',$row['installed_path'])===$row['packaged_sha256'],'published_'.str_replace('/','_',$row['path']));
 $ck(!is_file(get_file_base().'/sources_custom/hooks/systems/cron/composr_fulltext_indexer.php'),'indexer_outside_discovery');
 $snapshot=function()use($db){$out=array();foreach($db->query('SHOW TABLES')as$row){$full=reset($row);$prefix=$db->get_table_prefix();if(strpos($full,$prefix)!==0)continue;$t=substr($full,strlen($prefix));if($t!=='ft_index_commonality'&&$t!=='w15_nu_1209_content'&&!preg_match('/_fulltext_index$/',$t))continue;$rows=array_map('serialize',$db->query_select($t,array('*')));sort($rows);$out[$t]=array('rows'=>count($rows),'sha256'=>hash('sha256',serialize($rows)));}ksort($out);return array('tables'=>$out,'cursor'=>get_value('last_composr_fulltext_indexer_time',null,true));};
 $old=$GLOBALS['UPON_QUERY_HOOKS_CACHE'];
 if(!class_exists('W15Nu105ReadGuard',false)){class W15Nu105ReadGuard{public $writes=0;public $reads=0;public function run_pre($ob,$q,$max,$start,$fail,$insert){if(preg_match('/^\s*\(?\s*(SELECT|SHOW)\b/i',$q)){++$this->reads;return;}++$this->writes;throw new RuntimeException('Nu105 blocked SQL write');}}}
 $guard=new W15Nu105ReadGuard();$GLOBALS['UPON_QUERY_HOOKS_CACHE']=($old??array())+array('w15_nu105_guard'=>$guard);
 try{
  $now=$snapshot();$path=__DIR__.'/index-state.json';if(!is_file($path)){$ck($phase==='preflight','fresh_index_baseline_only');file_put_contents($path,json_encode($now,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));chmod($path,0600);}
  $baseline=json_decode(file_get_contents($path),true,512,JSON_THROW_ON_ERROR);$ck($baseline===$now,'all_index_rows_and_cursor_before');
  $loader=require __DIR__.'/nusearch-alpha105-loader.php';$queries=require __DIR__.'/nusearch-alpha105-query.php';
  $ck(!in_array(false,$loader['checks'],true)&&!in_array(false,$queries['checks'],true),'native_loader_and_sql_pass');
  $ck($snapshot()===$baseline,'all_index_rows_and_cursor_after');$ck($guard->writes===0,'zero_write_attempts');
  $GLOBALS['W15_NUSEARCH_HELPER_PHASE']='accept';$after=require '/home/composr/w15-post-messaging-preservation-20261210/preservation.php';$ck(!in_array(false,$after['checks'],true)&&$after['snapshot_keys']===76,'current_full76_after');
  return array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'phase'=>$phase,'checks'=>$checks,'loader'=>$loader,'queries'=>$queries,'helper'=>$before,'preservation_after'=>$after,'index_baseline'=>$baseline,'sql_write_attempts'=>$guard->writes,'reads'=>$guard->reads,'scope'=>'Published eight live payloads plus one held cron payload; native loader, retained synthetic SELECTs and catalogue helper only. No full indexer, hook execution, migration, global content search, provider requests, permission or performance acceptance. Known CRC result failure remains separately recorded.');
 }finally{$GLOBALS['UPON_QUERY_HOOKS_CACHE']=$old;}
})();
