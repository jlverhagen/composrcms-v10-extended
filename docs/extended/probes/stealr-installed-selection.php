<?php
if(!defined('COMPOSR')&&empty($GLOBALS['SITE_DB']))exit;
if(get_db_site()!=='w15stealr'||get_option('site_closed')!=='1')exit('clone only');
require_code('config2');
require_code('hooks/systems/cron/stealr');
require_code('cns_groups2');
require_lang('stealr');
class W15Selection extends Hook_cron_stealr{
 public $calls=[];
 protected function do_point_transfer($amount,$from,$to){
  $this->calls[]=[$amount,$from,$to];
 }
}
$n=0;
$check=function($ok,$label)use(&$n){
 if(!$ok)throw new RuntimeException($label);
 $n++;
};
set_error_handler(function($no,$msg,$file,$line){
 if(error_reporting()&$no)throw new ErrorException($msg,0,$no,$file,$line);
 return false;
});
try{
 foreach(['points','pointstore','cns_forum','stealr'] as $a)$check(addon_installed($a),$a);
 foreach(['type','number','points','group'] as $k){
  $key='stealr_'.$k;
  require_code('hooks/systems/config/'.$key);
  $class='Hook_config_'.$key;
  $hook=new $class();
  $d=$hook->get_details();
  $check($d['addon']==='stealr'&&$d['category']==='POINTSTORE',$key);
  $check(do_lang($d['human_name'])!==''&&do_lang($d['explanation'])!=='','labels');
  $check(is_string($hook->get_default()),'default');
  if($k==='type')$types=explode('|',$d['list_options']);
 }
 $check(count($types)===4,'types');
 $driver=$GLOBALS['FORUM_DRIVER'];
 $guest=$driver->get_guest_id();
 foreach($driver->get_usergroup_list() as $id=>$label){
  $pool=cns_get_group_members_raw($id);
  if(count($pool)>0&&!in_array($guest,$pool))break;
 }
 $check(count($pool)>0&&!in_array($guest,$pool),'pool');
 set_option('stealr_points','10');
 set_option('stealr_number','1');
 foreach([0,1,2,3,4,5,6] as $i){
  set_option('stealr_type',$types[min($i,3)]);
  set_option('stealr_group',$i===5?'W15-no-such-group':($i===4?$label:strval($id)));
  if($i===6)set_option('stealr_number','-1');
  set_value('last_thieving_time','1');
  $cron=new W15Selection();
  $cron->run();
  $check(count($cron->calls)===($i>=5?0:1),'count '.$i);
  $stamp=get_value('last_thieving_time');
  $check(intval($stamp)>=time()-60,'stamp '.$i);
  if($i<5){
   [$amount,$from,$to]=$cron->calls[0];
   $check($from!=$guest&&$to!==null&&$from!=$to&&$to!=$guest,'selection '.$i);
   $check($amount===min(10,available_points($from)),'amount '.$i);
   if($i>=3)$check(in_array($from,$pool),'group');
  }
  $before=$cron->calls;
  $cron->run();
  $check($before===$cron->calls&&$stamp===get_value('last_thieving_time'),'weekly '.$i);
 }
 echo "PASS $n\n";
}catch(Throwable $e){
 echo 'FAIL '.get_class($e).' '.$e->getMessage().' '.basename($e->getFile()).':'.$e->getLine()."\n";
}finally{restore_error_handler();}
