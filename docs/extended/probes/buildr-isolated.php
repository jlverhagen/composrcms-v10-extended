<?php
/** CLI-only Buildr compatibility checks: native GD and named in-memory CMS adapters. */
if(PHP_SAPI!=='cli'){exit(2);}
error_reporting(E_ALL);
set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n){throw new ErrorException($s,0,$n,$f,$l);}return false;});
$root=$argv[1]??dirname(__DIR__,3);$checks=0;$map_results=array();
function check($ok,$label){global $checks;if(!$ok){throw new RuntimeException($label);}$checks++;}
function cms_version_number(){return 10.0;}
function require_code($name){} function require_lang($name){} function require_css($name){}
function get_member(){return 42;} function get_module_zone($name){return $GLOBALS['zone'];}
function get_page_zone(...$args){return $GLOBALS['zone'];}
function has_zone_access(...$args){return $GLOBALS['access'];}
function addon_installed($name){return $GLOBALS['installed'];}
function either_param_string($name,$default=''){return $GLOBALS['params'][$name]??$default;}
function cms_srv($name){return $GLOBALS['method'];}
function do_lang($key,...$args){return $key;}
function do_lang_tempcode($key,...$args){return new Tempcode($key);}
function get_screen_title($key){return new Tempcode($key);}
function escape_html($text){return htmlspecialchars($text,ENT_QUOTES,'UTF-8');}
function build_url($map,$zone){return new Tempcode($zone.':'.json_encode($map));}
function i_solemnly_declare($flags){}
function get_timezoned_date($time){return date('Y-m-d',$time);}
function comcode_to_tempcode($text,$member){return new Tempcode($text);}
function warn_exit($message){throw new DomainException('expected missing resource');}
function fatal_exit($message){throw new DomainException('expected denied');}
define('I_UNDERSTAND_SQL_INJECTION',1);define('I_UNDERSTAND_XSS',2);define('I_UNDERSTAND_PATH_INJECTION',4);
class Tempcode{
 public $text;public function __construct($text=''){$this->text=$text;}
 public function attach($other){$this->text.=$other->text;}
 public function evaluate_echo(){echo $this->text;}
}
function do_template($name,$map){$GLOBALS['templates'][]=array($name,$map);return new Tempcode($name);}
class BuildrFixtureForum{
 public function get_username($id){return $GLOBALS['known_user']?'Fixture member':null;}
 public function get_member_from_username($name){return 43;}
}
class BuildrFixtureDatabase{
 public $selects=array();public $ops=array();public $tables=true;public $value=null;public $member_rows=array();public $room_rows=array();public $message_rows=array();public $joined_rows=array();
 public function get_table_prefix(){return 'fixture_';}
 public function table_exists($name){return $this->tables;}
 public function query_select($table,$fields,$where=array(),...$args){
  $this->selects[]=array($table,$fields,$where);
  if($table==='w_members'){return $this->member_rows[$where['id']]??array();}
  if($table==='w_rooms'){return $this->room_rows;}
  if(strpos($table,'w_members m JOIN ')===0){return $this->joined_rows;}
  throw new RuntimeException('Unexpected fixture select '.$table);
 }
 public function query_select_value($table,$field,$where=array(),...$args){
  if(strpos($field,'MIN(')===0){return $GLOBALS['map_min'];}
  if(strpos($field,'MAX(')===0){return $GLOBALS['map_max'];}
  return $this->value;
 }
 public function query_select_value_if_there(...$args){return $this->value;}
 public function query($sql,...$args){$this->ops[]=array('query',$sql);return $this->message_rows;}
 public function query_insert($table,$data,...$args){$this->ops[]=array('insert',$table,$data);return 1;}
 public function query_update($table,$data,$where,...$args){$this->ops[]=array('update',$table,$data,$where);}
 public function query_delete($table,$where,...$args){$this->ops[]=array('delete',$table,$where);}
}
$GLOBALS['SITE_DB']=$db=new BuildrFixtureDatabase();$GLOBALS['FORUM_DRIVER']=new BuildrFixtureForum();
$GLOBALS['installed']=true;$GLOBALS['access']=true;$GLOBALS['zone']='buildr';$GLOBALS['known_user']=true;$GLOBALS['method']='GET';$GLOBALS['params']=array();$GLOBALS['templates']=array();
foreach(array('sources_custom/buildr.php','sources_custom/buildr_action.php','sources_custom/buildr_screens.php','sources_custom/buildr_scripts.php','buildr/pages/modules_custom/buildr.php','sources_custom/hooks/systems/addon_registry/buildr.php','sources_custom/hooks/systems/page_groupings/buildr.php','sources_custom/hooks/modules/admin_themewizard/buildr.php','sources_custom/hooks/modules/members/buildr.php','sources_custom/hooks/modules/topicview/buildr.php') as $file){require $root.'/'.$file;}
$r=new Hook_addon_registry_buildr();$files=$r->get_file_list();
check(count($files)>100,'large addon inventory');
foreach($files as $file){check(is_file($root.'/'.$file),'payload exists '.$file);}
check($r->get_version()===10.0 && $r->get_category()==='Fun and Games','registry metadata');
check($r->get_dependencies()['requires']===array('points','pointstore','chat'),'dependencies');
check($r->get_chmod_array()===array('buildr_addon'),'registry permissions');
init__buildr();check(get_buildr_prices_default()===array('mud_portal'=>2,'mud_item_copy'=>1,'mud_item'=>3,'mud_room'=>4,'mud_realm'=>30),'prices');
foreach(array(''=>null,'42'=>42) as $value=>$expected){$GLOBALS['params']['owner']=(string)$value;check(grab_new_owner('owner')===$expected,'blank/numeric owner');}
$db->member_rows=array(42=>array(array('location_realm'=>1,'location_x'=>-1,'location_y'=>2)),43=>array(array('location_realm'=>1,'location_x'=>-1,'location_y'=>2)));
check(get_loc_details(42)===array(1,-1,2),'member location');
check(get_loc_details(99,true)===null,'optional missing member');
try{get_loc_details(99);check(false,'missing member should warn');}catch(DomainException $e){check(true,'missing member exits');}
check(check_coexist(42,43),'same room');
$db->member_rows[43][0]['location_x']=0;check(!check_coexist(42,43),'different room');
foreach(array(null,0,2) as $value){$db->value=$value;check(room_exists(0,0,1)===($value!==null),'room lookup');check(item_held(42,'Fixture item')===($value!==null),'inventory lookup');}
foreach(array(1,4) as $value){
 $db->value=$value;$db->ops=array();remove_item_person(42,'Fixture item');check($db->ops[0][0]===($value===1?'delete':'update'),'inventory removal');
 $db->ops=array();add_item_person(42,'Fixture item');check($db->ops[0][2]['item_count']===$value+1,'inventory increment');
 $db->ops=array();take_an_item_from_room(1,0,0,'Fixture item',42);check($value===1?count($db->ops)===1:count($db->ops)===0,'finite/infinite room removal');
}
$db->value=null;$db->ops=array();add_item_person(42,'Fixture item');check($db->ops[0][0]==='insert' && $db->ops[0][2]['item_count']===1,'new inventory');
$db->ops=array();add_item_to_room(1,0,0,'Fixture item',1,2,42);check($db->ops[0][2]['i_count']===1,'new room item');
$db->value=4;$db->ops=array();hurt(42);check($db->ops[0][2]['health']===3,'health decrement');
$db->ops=array();dehurt(42);check($db->ops[0][2]['health']===5,'health increment');
$db->ops=array();add_item('Fixture item',1,0,'',42,2,1,'Demo');check($db->ops[0][1]==='w_itemdef' && $db->ops[0][2]['max_per_player']===2,'captured item definition');
$db->ops=array();add_room('Fixture room',1,0,0,'','','','','',0,1,0,1,'',42,1);check($db->ops[0][1]==='w_rooms' && $db->ops[0][2]['locked_down']===1,'captured room definition');
$db->ops=array();add_realm(1,'Fixture realm','Fixture troll',array(1=>array('q'=>'Question','a'=>'Answer')),42,0);check($db->ops[0][2]['q1']==='Question' && $db->ops[0][2]['q30']==='','realm question defaults');
$module=new Module_buildr();check($module->info()['version']===3 && isset($module->get_entry_points()['browse']),'module metadata');
foreach(array('confirm','reallocate','additem','additemcopy','addroom','addrealm','addportal','edititem','edititemcopy','editroom','editrealm','editportal') as $type){$GLOBALS['params']['type']=$type;check($module->pre_run()===null && $module->title instanceof Tempcode,'module pre-run '.$type);}
$GLOBALS['zone']=null;check((new Hook_page_groupings_buildr())->run()===array(),'absent zone navigation');
$GLOBALS['zone']='buildr';check(count((new Hook_page_groupings_buildr())->run())===1,'zone navigation');
check((new Hook_admin_themewizard_buildr())->run()===array(array('logo/buildr-logo'),array()),'theme wizard');
$GLOBALS['installed']=false;check((new Hook_members_buildr())->run(42)===array(),'uninstalled member hook');
$GLOBALS['installed']=true;$GLOBALS['access']=false;check((new Hook_members_buildr())->run(42)===array(),'denied member hook');
$GLOBALS['access']=true;$db->value=42;check(count((new Hook_members_buildr())->run(42))===1,'member link');
$db->tables=false;check((new Hook_topicview_buildr())->run(42)===null,'absent table topic hook');$db->tables=true;
$db->joined_rows=array();unset($GLOBALS['BUILDR_MEMBER_CACHE']);check((new Hook_topicview_buildr())->run(42)===null,'empty topic lookup');
$db->joined_rows=array(array('room_name'=>'Fixture room','name'=>'Fixture realm','location_realm'=>1,'location_x'=>0,'location_y'=>0));
$hook=new Hook_topicview_buildr();$a=$hook->run(42);check($a instanceof Tempcode && $hook->run(42)===$a,'topic cache');
$db->message_rows=array(array('originator_id'=>43,'destination'=>null,'m_message'=>'Fixture message','m_datetime'=>1),array('originator_id'=>43,'destination'=>42,'m_message'=>'Private fixture','m_datetime'=>1));
ob_start();buildr_messages_script();$out=ob_get_clean();check($out==='W_MESSAGES_HTML_WRAP','messages rendering adapter');
$GLOBALS['known_user']=false;ob_start();buildr_messages_script();ob_end_clean();check(true,'deleted sender fallback');
$GLOBALS['known_user']=true;
$room=array('name'=>'Fixture room name with several lines of text for native GD rendering','owner'=>42,'allow_portal'=>1,'locked_left'=>1,'locked_right'=>1,'locked_up'=>1,'locked_down'=>1);
foreach(array('empty','single','negative-grid','unvisited','head') as $case){
 $GLOBALS['map_min']=$case==='empty'?null:($case==='negative-grid'?-1:0);$GLOBALS['map_max']=$case==='empty'?null:0;
 $db->room_rows=$case==='empty'?array():array($room);$db->value=$case==='unvisited'?null:42;$GLOBALS['method']=$case==='head'?'HEAD':'GET';
 ob_start();try{download_map(1,0,0);$png=ob_get_clean();}catch(Throwable $e){ob_end_clean();throw $e;}
 if($case==='head'){check($png==='','HEAD has no image body');}else{$size=getimagesizefromstring($png);check($size!==false && $size[2]===IMAGETYPE_PNG,'native PNG '.$case);check($size[0]===($case==='negative-grid'?250:160),'map width '.$case);}
 $map_results[$case]=array('bytes'=>strlen($png),'sha256'=>hash('sha256',$png));
}
echo json_encode(array('php'=>PHP_VERSION,'checks'=>$checks,'payloads'=>count($files),'php_payloads'=>count(array_filter($files,function($p){return substr($p,-4)==='.php';})),'map_cases'=>$map_results,'diagnostics'=>array()),JSON_UNESCAPED_SLASHES)."\n";
