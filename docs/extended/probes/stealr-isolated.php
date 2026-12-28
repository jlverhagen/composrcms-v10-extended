<?php
namespace W15Stealr;
/** Exact addon source and Core conventional group helper; all points/DB/topic/notification effects are captured. */
if (PHP_SAPI !== 'cli') { exit(2); }
$GLOBALS['root']=$argv[1];$GLOBALS['checks']=0;$GLOBALS['cases']=0;$GLOBALS['failures']=array();
error_reporting(E_ALL);
set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n){throw new \ErrorException($s,0,$n,$f,$l);}return false;});
function ck($v,$s){++$GLOBALS['checks'];if(!$v){throw new \RuntimeException($s);}}
function tc($s,$f){++$GLOBALS['cases'];try{$f();}catch(\Throwable$e){$GLOBALS['failures'][]=array('case'=>$s,'error'=>get_class($e).': '.$e->getMessage());}}
function source($path){$code='';foreach(token_get_all(file_get_contents($path))as$t){if(is_array($t)&&$t[0]===T_OPEN_TAG){continue;}$code.=is_array($t)?$t[1]:$t;}eval('namespace '.__NAMESPACE__.';'.$code);}
function core_function($path,$name){$ts=token_get_all(file_get_contents($path));for($i=0;$i<count($ts);$i++){if(!is_array($ts[$i])||$ts[$i][0]!==T_FUNCTION){continue;}$j=$i+1;while(is_array($ts[$j])&&$ts[$j][0]===T_WHITESPACE){$j++;}if(!is_array($ts[$j])||$ts[$j][1]!==$name){continue;}$c='';$d=0;$opened=false;for($j=$i;$j<count($ts);$j++){$t=$ts[$j];$c.=is_array($t)?$t[1]:$t;if($t==='{'){$d++;$opened=true;}if($t==='}'){$d--;if($opened&&$d===0){eval('namespace '.__NAMESPACE__.';'.$c);return;}}}}throw new \RuntimeException('missing Core helper');}
function get_db_type(){return 'mysqli';}
function get_db_site(){return 'fixture';}
function get_member(){return $GLOBALS['actor']??88;}
function get_page_zone($page,$error){return 'site';}
function has_zone_access($id,$zone){return $zone==='site';}
function has_page_access($id,$page,$zone,$now){ck($zone==='site' && $now,'zone check');return empty($GLOBALS['deny_page']);}
function notifications_enabled($code,$cat,$id){return empty($GLOBALS['disabled']);}
function do_notification_lang($code,...$args){return do_lang($code,...$args);}
function dispatch_notification(...$args){
 $GLOBALS['effects']['notifications'][]=$args;
 if(!empty($GLOBALS['fail_notice']))throw new \RuntimeException('delivery');
}
class DatabaseFixture{
 public $history=[];
 public $busy=false;
 public $setting=0;
 public function table_exists($t){return $t==='stealr_history';}
 public function query_value_if_there($sql,...$args){
  if($this->pdo)return $this->pdo->query($sql)->fetchColumn();
  return $this->busy?0:1;
 }
 public $state=null;
 public $pdo=null;
 public $excluded=array();
 public function query_select_value_if_there($table,$field,$where){
  if($table==='notifications_enabled')return $this->setting;
  if($table==='f_members'){
   ck($where['m_validated']===1 && $where['m_is_perm_banned']===0 && $where['m_validated_email_confirm_code']==='','membership filter');
   return in_array($where['id'],$this->excluded,true)?null:$where['id'];
  }
  ck($table==='values','state table');
  if($where['the_name']==='last_thieving_time') return $GLOBALS['last'];
  if($this->pdo){
   $v=$this->pdo->query('SELECT the_value FROM fixture_state WHERE id=1')->fetchColumn();
   return $v===false?null:$v;
  }
  return $this->state;
 }
 public function query_insert($table,$map,$ret=false,$fail=false){
  if($table==='stealr_history'){$this->history[]=['id'=>count($this->history)+1]+$map;return;}
  ck($table==='values' && $fail && $map['the_name']==='stealr_weekly_state','unique claim');
  if($this->pdo){
   $this->pdo->prepare('INSERT IGNORE INTO fixture_state VALUES(1,?)')->execute([$map['the_value']]);
  }elseif($this->state===null){$this->state=$map['the_value'];}
 }
 public function query_update($table,$map,$where,$end,$max,$start,$count){
  ck($table==='values' && $count && $max===1 && $where['the_name']==='stealr_weekly_state','conditional write');
  if($this->pdo){
   $s=$this->pdo->prepare('UPDATE fixture_state SET the_value=? WHERE id=1 AND the_value=?');
   $s->execute([$map['the_value'],$where['the_value']]);
   return $s->rowCount();
  }
  if($this->state!==$where['the_value'])return 0;
  $this->state=$map['the_value'];
  return 1;
 }
 public $calls=array();public $random_fail=false;public $recipient=99;public $primary=array(11,12);public $secondary=array(12,13);public $random=array(11,12,13);
 public function get_table_prefix(){return 'fixture_';}
 public function query($sql,$max=null,$start=null,$fail=false){$this->calls[]=array('sql',$sql,$max,$start,$fail);if(strpos($sql,' AND id<>0 AND')===false){return $this->recipient===null?array():array(array('id'=>$this->recipient));}if($this->random_fail){return null;}return array_map(function($id){return array('id'=>$id);},array_slice($this->random,0,max(0,$max)));}
 public function query_select($table,$fields,$where,...$rest){
 if($table==='values')return [['the_value'=>$this->state,'date_and_time'=>2000000]];
 if($table==='stealr_history')return array_values(array_filter(array_reverse($this->history),function($r)use($where){return !$where || !array_diff_assoc($where,$r);}));
 if($table==='chargelog')return array_map(function($v){return ['amount'=>$v[1]];},$GLOBALS['effects']['charges']);
 if($table==='gifts')return $GLOBALS['effects']['gifts'];
 $this->calls[]=array('group',$table,$fields,$where);$ids=$table==='f_group_members'?$this->secondary:$this->primary;return array_map(function($id)use($table){return $table==='f_group_members'?array('gm_member_id'=>$id,'gm_validated'=>1):array('id'=>$id,'m_username'=>'User'.$id);},$ids);}
}
function points_used($id){return $GLOBALS['used']??0;}
function point_info($id){return ['points_gained_given'=>$GLOBALS['given']??0];}
function has_privilege($id,$priv){return $id!==77;}
class ForumFixture{
 public function is_super_admin($id){return $id===88;}
 public $members=array();public $groups=array(4=>'Member',7=>'Staff',9=>'4');public $missing=array();public $top_calls=array();
 public function get_guest_id(){return 0;}
 public function get_top_posters($max){$this->top_calls[]=$max;return $this->members;}
 public function mrow_id($r){return $r['id'];}
 public function get_usergroup_list(){return $this->groups;}
 public function get_username($id,$display=false){return in_array($id,$this->missing,true)?null:($display?'Display ':'User ').$id;}
}
function time(){return $GLOBALS['now'];}
function cms_version_number(){return 10.0;}
function addon_installed($n){return in_array($n,$GLOBALS['addons'],true);}
function get_forum_type(){return $GLOBALS['forum_type'];}
function require_code($n){$GLOBALS['effects']['requires'][]=$n;}
function require_lang($n){$GLOBALS['effects']['langs'][]=$n;}
function get_value($n){ck($n==='last_thieving_time','weekly key');return $GLOBALS['last'];}
function set_value($n,$v){$GLOBALS['last']=$v;$GLOBALS['effects']['values'][]=array($n,$v);}
function get_option($n,$null=false){return $GLOBALS['options'][$n]??null;}
function available_points($id){$GLOBALS['effects']['available'][]=$id;return $GLOBALS['balances'][$id]??20;}
function integer_format($n){return (string)$n;}
function do_lang($n,...$args){$GLOBALS['effects']['translations'][]=array($n,$args);return $n==='MEMBER'?'Member':$n.':'.json_encode($args);}
function db_string_equal_to($key,$value){return $key."='".$value."'";}
function db_function($n){ck($n==='RAND','random SQL symbol');return 'FIXTURE_RANDOM()';}
function find_all_hooks($type,$system){ck($type==='systems'&&$system==='cns_implicit_usergroups','Core implicit discovery');return array();}
function charge_member(...$a){
 if($GLOBALS['SITE_DB']->pdo){usleep(100000);}
 if($GLOBALS['nested']){$GLOBALS['nested']=false;(new Hook_cron_stealr())->run();}
 $GLOBALS['effects']['charges'][]=$a;}
function system_gift_transfer(...$a){if($GLOBALS['interrupt'])throw new \RuntimeException('interrupt');$GLOBALS['effects']['gifts'][]=$a;}
function cns_make_topic(...$a){$GLOBALS['effects']['topics'][]=$a;return 71;}
function cns_make_post(...$a){$GLOBALS['effects']['posts'][]=$a;return 81;}
function send_pt_notification(...$a){$GLOBALS['effects']['notifications'][]=$a;}
source($GLOBALS['root'].'/sources_custom/hooks/systems/addon_registry/stealr.php');source($GLOBALS['root'].'/sources_custom/hooks/systems/cron/stealr.php');foreach(array('group','number','points','type','destination')as$n){source($GLOBALS['root'].'/sources_custom/hooks/systems/config/stealr_'.$n.'.php');}
core_function($GLOBALS['root'].'/sources/cns_groups2.php','cns_get_group_members_raw');

function reset_fixture(){
 $GLOBALS['actor']=88;$GLOBALS['deny_page']=$GLOBALS['disabled']=$GLOBALS['fail_notice']=false;
 $GLOBALS['effects']=array_fill_keys(array('requires','langs','values','available','translations','charges','gifts','topics','posts','notifications'),array());$GLOBALS['FORUM_DB']=new DatabaseFixture();$GLOBALS['FORUM_DRIVER']=new ForumFixture();$GLOBALS['FORUM_DRIVER']->members=array(array('id'=>11,'m_last_visit_time'=>1),array('id'=>12,'m_last_visit_time'=>2),array('id'=>13,'m_last_visit_time'=>3));
 $GLOBALS['addons']=array('stealr','points');$GLOBALS['forum_type']='cns';$GLOBALS['now']=2000000;$GLOBALS['last']=null;$GLOBALS['options']=['stealr_number'=>'1','stealr_points'=>'10','stealr_type'=>types()[0],'stealr_destination'=>'Random eligible member'];
 $GLOBALS['SITE_DB']=new DatabaseFixture();
 $GLOBALS['interrupt']=$GLOBALS['nested']=false;
 $GLOBALS['used']=$GLOBALS['given']=0;$GLOBALS['balances']=array(11=>40,12=>20,13=>5);$GLOBALS['LDAP_CONNECTION']=null;$GLOBALS['PROBATION_GROUP_CACHE']=false;
}
function victim_ids(){return array_map(function($a){return $a[0];},$GLOBALS['effects']['charges']);}
function types(){return array('Members that are inactive, but has lots points','Members that are rich','Members that are random','Members that are in a certain usergroup');}
tc('registry/config/language',function(){reset_fixture();$r=new Hook_addon_registry_stealr();ck(count($r->get_file_list())===10&&count(array_unique($r->get_file_list()))===10,'ten payloads');foreach($r->get_file_list()as$p){ck(is_file($GLOBALS['root'].'/'.$p),'payload exists');}ck($r->get_dependencies()['requires']===array('Cron','cns_forum','points','pointstore'),'current dependencies');ck($r->get_version()===10.01&&$r->get_chmod_array()===array()&&$r->get_chmod_array(true)===array()&&$r->get_copyright_attribution()===array()&&$r->get_applicable_tutorials()===array(),'metadata arrays');foreach(array('get_author','get_category','get_description','get_licence','get_default_icon')as$m){ck(is_string($r->$m())&&$r->$m()!=='','metadata text');}$defaults=array('group'=>'Member','number'=>'1','points'=>'10','type'=>types()[0],'destination'=>'Random eligible member');foreach($defaults as$n=>$v){$class=__NAMESPACE__.'\\Hook_config_stealr_'.$n;$ob=new $class();$d=$ob->get_details();ck($ob->get_default()===$v&&$d['addon']==='stealr'&&$d['category']==='POINTSTORE','config contract');if($n==='type'){ck(explode('|',$d['list_options'])===types(),'four strategies');}}$ini=\parse_ini_file($GLOBALS['root'].'/lang_custom/EN/stealr.ini',true,INI_SCANNER_RAW);foreach(array('STEALR_GET','STEALR_GAVE_YOU','STEALR_PT_TOPIC','STEALR_PT_TOPIC_POST')as$k){ck(isset($ini['strings'][$k]),'native language key');}});
function play(){
 (new Hook_cron_stealr())->run();
 return $GLOBALS['effects'];
}
// Optional private concurrent worker. The fixture socket and tables are created by the caller.
if(isset($argv[3]) && $argv[3]==='worker'){
 reset_fixture();
 $GLOBALS['SITE_DB']->pdo=new \PDO('mysql:unix_socket='.$argv[2].';dbname=stealr_fixture','nobody','');
 $e=play();
 echo json_encode([count($e['charges']),count($e['gifts'])]),"\n";
 exit;
}
tc('destination choices',function(){
 $d=(new Hook_config_stealr_destination())->get_details();
 ck($d['list_options']==='Random eligible member|Remove from circulation','Admin Zone choices');
 $ini=\parse_ini_file($GLOBALS['root'].'/lang_custom/EN/stealr.ini',true,INI_SCANNER_RAW);
 foreach([$d['human_name'],$d['explanation'],'STEALR_REMOVED'] as $k)ck(!empty($ini['strings'][$k]),'language');
});
foreach(types() as $type)foreach(['Random eligible member','Remove from circulation'] as $mode){
 tc("$type $mode",function()use($type,$mode){
  reset_fixture();
  $GLOBALS['options']=['stealr_type'=>$type,'stealr_group'=>'4','stealr_number'=>'3','stealr_points'=>'30','stealr_destination'=>$mode];
  $GLOBALS['FORUM_DRIVER']->members[1]['m_last_visit_time']=1;
  $GLOBALS['nested']=true;
  $e=play();
  $ids=victim_ids();sort($ids);
  ck($ids===[11,12,13],'unique sources including timestamp ties');
  foreach($e['charges'] as $i=>$charge){
   ck($charge[1]===min(30,$GLOBALS['balances'][$charge[0]]),'positive bounded debit');
   if($mode==='Random eligible member')ck($e['gifts'][$i][2]===99 && $e['gifts'][$i][1]===$charge[1],'matching credit');
  }
  ck(count($e['gifts'])===($mode==='Random eligible member'?3:0),'destination');
  ck(!$e['topics'] && !$e['notifications'],'no unsolicited messages');
  ck(count($e['values'])===1,'once');
  $GLOBALS['last']=null;
  $GLOBALS['now']+=604799;
  ck(count(play()['charges'])===3,'stale cache before boundary');
  $GLOBALS['now']++;
  ck(count(play()['charges'])===6,'next week');
 });
}
foreach(['stealr_number','stealr_points'] as $field)foreach([null,'','0','-1','+3','2.3',' 9','1e2','bad','2147483648'] as $v){
 tc($field.json_encode($v),function()use($field,$v){
  reset_fixture();$GLOBALS['options'][$field]=$v;$e=play();
  ck(!$e['charges']&&!$e['gifts']&&!$e['values'],'invalid setting');
 });
}
foreach([null,0,11,77,88,98] as $id)tc('bad recipient '.json_encode($id),function()use($id){
 reset_fixture();$GLOBALS['FORUM_DB']->excluded=[98];$GLOBALS['FORUM_DB']->recipient=$id;
 $e=play();ck(!$e['charges']&&!$e['gifts']&&!$e['values'],'skip without recipient');
});
foreach(['negative','zero','overflow','gift overflow','unknown','count','recent','missing','external','unavailable','disabled','stale','admin'] as $case)tc($case,function()use($case){
 reset_fixture();
 switch($case){
  case 'negative':$GLOBALS['balances']=array_fill_keys([11,12,13],-4);break;
  case 'zero':$GLOBALS['balances']=array_fill_keys([11,12,13],0);break;
  case 'overflow':$GLOBALS['used']=2147483646;break;
  case 'gift overflow':$GLOBALS['given']=2147483647;break;
  case 'unknown':$GLOBALS['options']['stealr_destination']='unknown';break;
  case 'count':$GLOBALS['options']['stealr_number']='101';break;
  case 'recent':$GLOBALS['last']='1999999';break;
  case 'missing':$GLOBALS['addons']=[];break;
  case 'external':$GLOBALS['forum_type']='none';break;
  case 'unavailable':unset($GLOBALS['FORUM_DB']);break;
  case 'disabled':$GLOBALS['addons']=['stealr'];break;
  case 'stale':$GLOBALS['SITE_DB']->state='debit:old';break;
  case 'admin':$GLOBALS['FORUM_DRIVER']->members=[['id'=>88,'m_last_visit_time'=>0]];break;
 }
 $e=play();ck(!$e['charges']&&!$e['gifts']&&!$e['values'],'no effects');
});
foreach ([0,1] as $mode) tc('ranking and eligibility '.$mode,function()use($mode){
 reset_fixture();
 $GLOBALS['options']['stealr_type']=types()[$mode];
 $GLOBALS['options']['stealr_number']='10';
 $GLOBALS['options']['stealr_destination']='Remove from circulation';
 $GLOBALS['FORUM_DB']->excluded=[98];
 $GLOBALS['FORUM_DRIVER']->members=[];
 foreach([0,77,88,98,14,15,13,12,11,11] as $id){
  $GLOBALS['FORUM_DRIVER']->members[]=['id'=>$id,'m_last_visit_time'=>$id===13?1:2];
 }
 $GLOBALS['balances']=[11=>40,12=>40,13=>5,14=>0,15=>-1,77=>100,88=>110,98=>120];
 play();
 ck(victim_ids()===($mode?[11,12,13]:[13,11,12]),'eligible positive balances, visit order and stable ID ties');
});
tc('ambiguous name and missing group',function(){
 foreach(['Duplicate','Missing'] as $group){
  reset_fixture();
  $GLOBALS['options']['stealr_type']=types()[3];
  $GLOBALS['options']['stealr_group']=$group;
  $GLOBALS['FORUM_DRIVER']->groups=[4=>'Duplicate',7=>'Duplicate'];
  $e=play();
  ck(!$e['charges']&&!$e['gifts']&&!$e['values'],'unresolved group must skip');
 }
});
tc('interrupted credit',function(){
 reset_fixture();$GLOBALS['interrupt']=true;
 try{play();ck(false,'expected interruption');}catch(\RuntimeException $e){ck($e->getMessage()==='interrupt','credit failed');}
 $GLOBALS['interrupt']=false;$GLOBALS['now']+=1209600;
 $e=play();
 ck(count($e['charges'])===1&&!$e['values']&&!$e['gifts'],'no duplicate after interruption');
 ck(str_starts_with($GLOBALS['SITE_DB']->state,'credit:'),'hold for reconciliation');
});
function held_game(){
 reset_fixture();
 $GLOBALS['interrupt']=true;
 try{play();}catch(\RuntimeException $e){ck($e->getMessage()==='interrupt','expected failure');}
 $GLOBALS['interrupt']=false;$GLOBALS['now']+=301;$GLOBALS['used']=10;
 return new Hook_cron_stealr();
}
foreach(['complete','reconciled','stale','changed','gift','busy','unauthorized','recent','deleted','repair_failure'] as $case){
 tc('recover '.$case,function()use($case){
  $game=held_game();$db=$GLOBALS['SITE_DB'];$r=$game->review();ck($r['credit'],'initial evidence');
  $v=$r['version'];$act='complete';
  switch($case){
   case 'reconciled':$act='reconciled';break;
   case 'stale':$v='old';break;
   case 'changed':$GLOBALS['given']=3;break;
   case 'gift':$GLOBALS['effects']['gifts'][]=['prior'];break;
   case 'busy':$db->busy=true;break;
   case 'unauthorized':$GLOBALS['actor']=99;ck($game->review()===null,'no review');break;
   case 'recent':$GLOBALS['now']-=300;break;
   case 'deleted':$GLOBALS['FORUM_DB']->excluded=[99];break;
   case 'repair_failure':$GLOBALS['interrupt']=true;break;
  }
  try{$ok=$game->recover($act,$v);ck($ok===in_array($case,['complete','reconciled'],true),'decision');}
  catch(\RuntimeException $e){ck($case==='repair_failure'&&$e->getMessage()==='interrupt','expected repair failure');}
  $GLOBALS['interrupt']=false;
  ck(!$game->recover($act,$v),'no replay');
  ck(count($GLOBALS['effects']['charges'])===1,'no new charge');
  ck(count($GLOBALS['effects']['gifts'])===(in_array($case,['complete','gift'],true)?1:0),'credit count');
  if($case==='repair_failure')ck(!$game->review()['credit'],'ambiguous repair held');
  if($case==='complete')ck($db->history[3]['s_actor']===88 && $db->history[3]['s_event']==='credit_completed','audit actor');
 });
}
foreach(['enabled','disabled','denied','failure','removal'] as $case){
 tc('notice '.$case,function()use($case){
  reset_fixture();$db=$GLOBALS['SITE_DB'];$db->setting=1;
  $GLOBALS['deny_page']=$case==='denied';$GLOBALS['disabled']=$case==='disabled';$GLOBALS['fail_notice']=$case==='failure';
  if($case==='removal')$GLOBALS['options']['stealr_destination']='Remove from circulation';
  play();$e=play();$n=$e['notifications'];
  ck(count($n)===(in_array($case,['enabled','failure'],true)?1:0),'delivery attempts');
  if($n)ck($n[0][4]===[99] && $n[0][8]===true && $n[0][7]===false && !str_contains($n[0][3],'User'),'private recipient');
  ck(count($e['charges'])===1&&!$e['topics'],'final before notification');
  if($case==='failure')ck(end($db->history)['s_event']==='notice_failed','failure recorded');
 });
}
echo json_encode(['php'=>PHP_VERSION,'assertions'=>$GLOBALS['checks'],'cases'=>$GLOBALS['cases'],'failures'=>$GLOBALS['failures'],'limits'=>'Synthetic members and captured points effects. No live account or delivery.'],JSON_PRETTY_PRINT)."\n";
exit(count($GLOBALS['failures'])?1:0);
