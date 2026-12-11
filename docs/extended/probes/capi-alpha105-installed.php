<?php
/** Published library with native owned setters and exact private field-row restoration. */
return(function()use($w15_phase){
 $db=$GLOBALS['SITE_DB'];$dir=__DIR__;$checks=array();$ck=function($ok,$n)use(&$checks){$checks[$n]=(bool)$ok;if(!$ok)throw new RuntimeException('Published Content OOP: '.$n);};
 $GLOBALS['W15_NUSEARCH_HELPER_PHASE']='accept';$before=require '/home/composr/w15-post-messaging-preservation-20261210/preservation.php';$ck(!in_array(false,$before['checks'],true),'full76_keys_before');
 $state=json_decode(file_get_contents($dir.'/state.json'),true,512,JSON_THROW_ON_ERROR);$ck($state['catalogue']==='w15_capi_1207'&&$state['category']===10&&$state['entries']===array('A'=>5,'B'=>6)&&$state['fields']===array('Code'=>38,'Count'=>39,'Price'=>40,'Description'=>41),'retained_exact_owned_fixture');
 foreach(array(5,6)as$id){$r=$db->query_select('catalogue_entries',array('*'),array('id'=>$id))[0];$ck($r['ce_submitter']===7&&$r['ce_validated']===0&&$r['c_name']==='w15_capi_1207','retained_unvalidated_entry_'.$id);}
 if($w15_phase==='preflight'){$r=require __DIR__.'/capi-alpha105-inner.php';$r['checks']+=$checks;return$r;}
 foreach(array('sources_custom/content3.php'=>'df16ef146ede766088c824d24847e04310ad76280827ba1ac2f33aff2a10c2c8','sources_custom/hooks/systems/addon_registry/content_oop_api.php'=>'e941f0ca3f943a855a69bc83c7687338a3ecb53321fa2a3a886266385c26b215')as$n=>$h)$ck(hash_file('sha256',get_file_base().'/'.$n)===$h,'published_payload_'.basename($n));
 $rows=array();foreach(array('short','short_trans','integer','float')as$t){$rows[$t]=$db->query_select('catalogue_efv_'.$t,array('*'),array('ce_id'=>5));$rows[$t]=array_merge($rows[$t],$db->query_select('catalogue_efv_'.$t,array('*'),array('ce_id'=>6)));$ck(count($rows[$t])===2,'retained_two_rows_'.$t);}
 $digest=function($rows){$r=array_map('serialize',$rows);sort($r);return hash('sha256',serialize($r));};
 $token='owned-php'.PHP_MAJOR_VERSION.PHP_MINOR_VERSION.'-'.bin2hex(random_bytes(4));$backup=$dir.'/'.$token.'.serialized';$ck(!is_file($backup),'private_snapshot_absent');file_put_contents($backup,serialize($rows));chmod($backup,0600);
 $restored=false;
 try{$r=require __DIR__.'/capi-alpha105-inner.php';}
 finally{
  foreach($rows as$t=>$items)foreach($items as$row){$map=$row;unset($map['ce_id'],$map['cf_id']);$db->query_update('catalogue_efv_'.$t,$map,array('ce_id'=>$row['ce_id'],'cf_id'=>$row['cf_id']),'',1);}
  $now=array();foreach($rows as$t=>$items){$current=array_merge($db->query_select('catalogue_efv_'.$t,array('*'),array('ce_id'=>5)),$db->query_select('catalogue_efv_'.$t,array('*'),array('ce_id'=>6)));$now[$t]=$digest($current)===$digest($items);}
  $restored=!in_array(false,$now,true);file_put_contents($dir.'/'.$token.'.restored.json',json_encode(array('php'=>PHP_VERSION,'tables'=>$now,'complete'=>$restored),JSON_PRETTY_PRINT));init__content3();
 }
 $ck($restored,'all_owned_field_rows_restored_exactly');$GLOBALS['W15_NUSEARCH_HELPER_PHASE']='accept';$after=require '/home/composr/w15-post-messaging-preservation-20261210/preservation.php';$ck(!in_array(false,$after['checks'],true),'full76_keys_after');
 $r['checks']+=$checks;$r['owned_field_tables_restored']=4;$r['scope']='Actual published Content OOP source, real CMS/catalogue SQL/filter/translation services and connection-local temporary DB table. Existing private unvalidated entries5/6 only; exact4field-table rows restored including derived columns in finally. Request caches explicitly reset; no substituted database/filter/translation services. Full76-key guard before/after. Library consumer UI/API, ordinary authorization, cache coherency/concurrency and missing translated-row creation remain untested.';return$r;
})();
