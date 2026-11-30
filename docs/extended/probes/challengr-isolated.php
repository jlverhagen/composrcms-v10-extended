<?php
/** CLI-only direct override transformation and full transformed module execution.
 * All database, scoring, point, activity and notification effects are in-memory.
 */
if(PHP_SAPI!=='cli'){exit(2);}
error_reporting(E_ALL);set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n){throw new ErrorException($s,0,$n,$f,$l);}return false;});
$root=$argv[1]??dirname(__DIR__,3);$checks=0;$cases=0;
function check($ok,$label){global $checks;if(!$ok){throw new RuntimeException($label);}$checks++;}
function cms_version_number(){return 10.0;}
define('I_UNDERSTAND_SQL_INJECTION',1);define('I_UNDERSTAND_XSS',2);define('I_UNDERSTAND_PATH_INJECTION',4);
function i_solemnly_declare($flags){check($flags===7,'declaration');}
function override_str_replace_exactly($search,$replace,$subject,$times=1){
 if(substr_count($subject,$search)!==$times){throw new DomainException('override anchor mismatch');}
 return str_replace($search,str_replace('<ditto>',$search,$replace),$subject);
}
function require_code($name){} function require_lang($name){} function require_css($name){}
function addon_installed($name){return $name==='points' && $GLOBALS['enabled'];}
function get_member(){return 42;}function is_guest(){return false;}
function get_param_string($name,$default=''){return 'do';}
function get_param_integer($name,$default=0){return $name==='id'?1:$default;}
function get_value($name){return '1';}function has_category_access(...$args){return true;}
function has_privilege(...$args){return true;}
function get_translated_text($id){return 'Fixture quiz';}
function make_fractionable_editable(...$args){return 'Fixture quiz';}
function do_lang($key,...$args){return $key;}function do_lang_tempcode($key,...$args){return new Tempcode($key);}
function make_string_tempcode($text){return new Tempcode($text);}function escape_html($text){return htmlspecialchars($text,ENT_QUOTES,'UTF-8');}
function seo_meta_load_for(...$args){}function breadcrumb_set_self(...$args){}function breadcrumb_set_parents(...$args){}
function set_extra_request_metadata(...$args){}function get_screen_title(...$args){return new Tempcode('Fixture title');}
function charge_member($member,$cost,$reason){$GLOBALS['charges'][]=array($member,$cost,$reason);}
function system_gift_transfer($reason,$points,$member){$GLOBALS['awards'][]=array($member,$points);}
function integer_format($number){return strval($number);}function comcode_escape($text){return $text;}
function get_site_default_lang(){return 'EN';}
function syndicate_described_activity(...$args){$GLOBALS['activities'][]=$args;}
function do_notification_template(...$args){return new Tempcode('Fixture mail');}
function dispatch_notification(...$args){$GLOBALS['notifications'][]=$args;}
function get_translated_tempcode(...$args){return new Tempcode();}
function do_template($name,$params){$GLOBALS['rendered']=array($name,$params);return new Tempcode($name);}
function score_quiz(...$args){return array(1,0,1,array(),array(),array(),array(),100,100,'1','100','','','','','',$GLOBALS['passed']);}
class Tempcode{private $text;public function __construct($text=''){$this->text=$text;}public function evaluate(...$args){return $this->text;}public function is_empty(){return $this->text==='';}}
class ChallengrFixtureForum{public function get_username($member){return 'Fixture member';}public function member_profile_url(...$args){return 'https://example.invalid/member';}}
class ChallengrFixtureDatabase{
 public $writes=array();
 public function query_select($table,...$args){return $table==='quizzes'?array($GLOBALS['quiz']):array();}
 public function query_select_value_if_there(...$args){return time();}
 public function query_insert(...$args){$this->writes[]=array('insert',$args);return 1;}
 public function query_update(...$args){$this->writes[]=array('update',$args);}
}
require $root.'/sources_custom/hooks/systems/addon_registry/challengr.php';
require $root.'/site/pages/modules_custom/quiz.php';
$r=new Hook_addon_registry_challengr();check(count($r->get_file_list())===5,'five payloads');
foreach($r->get_file_list() as $file){check(is_file($root.'/'.$file),'payload exists');}
check($r->get_dependencies()['requires']===array('quizzes'),'quiz dependency');
check($r->get_version()===10.0 && $r->get_chmod_array()===array(),'registry metadata');
$stock=file_get_contents($root.'/site/pages/modules/quiz.php');
$changed=init__site__pages__modules_custom__quiz($stock);
check(substr_count($changed,'charge_member(')===1 && substr_count($changed,'$points_difference -= $cost;')===1,'two override additions');
foreach(array('',str_replace("// Give them their result if it is a test.",'// Missing fixture anchor',$stock)) as $bad){
 try{init__site__pages__modules_custom__quiz($bad);check(false,'bad anchors rejected');}catch(DomainException $e){check(true,'bad anchors rejected');}
}
$generated=tempnam(sys_get_temp_dir(),'w15-challengr-');file_put_contents($generated,$changed);
try{
 require $generated;
 $GLOBALS['FORUM_DRIVER']=new ChallengrFixtureForum();$GLOBALS['SITE_DB']=$db=new ChallengrFixtureDatabase();
 foreach(array(false,true) as $enabled){foreach(array('TEST','COMPETITION','SURVEY') as $type){foreach(array(0,1,5,100,1001) as $points){foreach(array(false,true,null) as $passed){
  $GLOBALS['enabled']=$enabled;$GLOBALS['passed']=$passed;$GLOBALS['charges']=array();$GLOBALS['awards']=array();$GLOBALS['notifications']=array();$GLOBALS['activities']=array();$db->writes=array();
  $GLOBALS['quiz']=array('id'=>1,'q_type'=>$type,'q_points_for_passing'=>$points,'q_name'=>1,'q_timeout'=>null,'q_redo_time'=>null,'q_num_winners'=>0,'q_tied_newsletter'=>null,'q_close_time'=>null,'q_open_time'=>0,'q_reveal_answers'=>0);
  $module=new Module_quiz();$module->pre_run();$cost=intval(floor($points/2));
  check($GLOBALS['charges']===($enabled && $type==='TEST'?array(array(42,$cost,'Entered a test')):array()),'captured entry charge');
  $module->_do_quiz();
  $award=$enabled && $points!==0 && ($type!=='TEST'||$passed===true)?$points:0;
  $expected_difference=$award-($enabled && $points!==0?$cost:0);
  check($GLOBALS['rendered'][0]==='QUIZ_DONE_SCREEN' && $GLOBALS['rendered'][1]['POINTS_DIFFERENCE']===strval($expected_difference),'reported net points');
  check($GLOBALS['awards']===($award!==0?array(array(42,$award)):array()),'captured award');
  check(count($GLOBALS['notifications'])===($type==='COMPETITION'?0:1),'captured notifications');
  check(count($db->writes)===3,'captured entry/time/results writes');
  $cases++;
 }}}}
 echo json_encode(array('php'=>PHP_VERSION,'checks'=>$checks,'module_cases'=>$cases,'transformed_source_sha256'=>hash('sha256',$changed),'diagnostics'=>array()),JSON_UNESCAPED_SLASHES)."\n";
}finally{unlink($generated);}
