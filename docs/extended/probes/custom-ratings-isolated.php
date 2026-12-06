<?php
/** Bounded CLI custom-ratings configuration/consumer checks. No CMS DB writes. */
if (PHP_SAPI !== 'cli') { exit(2); }
$root=$argv[1]??dirname(__DIR__,3);
error_reporting(E_ALL);
set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n){throw new ErrorException($s,0,$n,$f,$l);}return false;});
$checks=0;
function cr_check($ok,$label){global $checks;if(!$ok){throw new RuntimeException($label);}++$checks;}
function cms_version_number(){return 10.0;}
require $root.'/sources_custom/hooks/systems/addon_registry/custom_ratings.php';
$hook=new Hook_addon_registry_custom_ratings();
$files=$hook->get_file_list();cr_check(count($files)===2,'two payloads');foreach($files as $f){cr_check(is_file($root.'/'.$f),'payload '.$f);}
cr_check($hook->get_version()===10.0&&$hook->get_category()==='Development','registry');
cr_check($hook->get_dependencies()===array('requires'=>array(),'recommends'=>array(),'conflicts_with'=>array()),'dependencies');
require $root.'/sources_custom/feedback.php';
init__feedback();
$config=$GLOBALS['RATINGS_STRUCTURE'];$reviews=$GLOBALS['REVIEWS_STRUCTURE'];
cr_check(MAX_LIKES_TO_SHOW===20&&RATING_TYPE_star_choice===0&&RATING_TYPE_like_dislike===1,'constants');
cr_check(count($config['images'][1])===4&&$config['images'][0]===RATING_TYPE_star_choice,'image criteria');
cr_check($config['catalogues__links'][0]===RATING_TYPE_like_dislike,'link likes');
cr_check($reviews['news']===array('Informative','Insightful'),'review configuration');
// Only rename stock initializer to coexist with addon; consumer bodies are unchanged.
$stock=file_get_contents($root.'/sources/feedback.php');
$stock=str_replace('function init__feedback(', 'function cr_stock_init__feedback(', $stock);
$tmp=tempnam(sys_get_temp_dir(),'w15-ratings-');file_put_contents($tmp,$stock);
try { require $tmp; } finally { unlink($tmp); }
class Tempcode{public $text;function __construct($t=''){$this->text=$t;}function evaluate(){return $this->text;}}
function mixed(){return null;}
function get_option($k){return array('is_on_rating'=>$GLOBALS['cr_enabled'],'likes'=>'0','allow_own_rate'=>'1')[$k];}
function integer_format($n){return strval($n);}
function set_extra_request_metadata($v){$GLOBALS['cr_meta'][]=$v;}
function get_member(){return 3;}
function is_guest(){return false;}
function get_page_name(){return 'fixture';}
function has_privilege($m,$p,$page){return true;}
function do_lang_tempcode($s){return new Tempcode($s);}
function get_self_url(){return 'https://example.invalid/ratings';}
function do_template($t,$p){$GLOBALS['cr_templates'][]=array($t,$p);return new Tempcode('fixture-template');}
function post_param_integer($k,$default=null){return $GLOBALS['cr_post'][$k]??$default;}
function attach_message($t,$type){$GLOBALS['cr_messages'][]=$type;}
class CR_DB{public $count=0;public $rows=0;function query_select($table,$fields,$where,$order='',$max=null){++$this->count;if($fields[0]==='COUNT(*) AS cnt'){return array(array('cnt'=>$this->rows,'compound_rating'=>$this->rows*8));}return array(array('rating_member'=>3));}function query($sql){return array();}}
class CR_Forum{function is_super_admin($m){return true;}function get_username($m){return 'Fixture user';}}
function get_param_integer($k,$d){return 1;}
$GLOBALS['SITE_DB']=new CR_DB();$GLOBALS['FORUM_DRIVER']=new CR_Forum();
$GLOBALS['cr_enabled']='1';$GLOBALS['cr_post']=array();$GLOBALS['cr_templates']=array();$GLOBALS['cr_meta']=array();
foreach(array('catalogues__links','images','news') as $content){
 foreach(array(0,2) as $rows){
  foreach(array(null,'RATING_FORM','RATING_INLINE_STATIC') as $template){
   $GLOBALS['SITE_DB']->rows=$rows;$GLOBALS['RATING_DETAILS_CACHE']=array();
   $ret=get_rating_simple_array('https://example.invalid/fixture','Fixture café',$content,'fixture-'.strval($rows),$template);
   $criteria=$ret['ALL_RATING_CRITERIA'];
   cr_check(count($criteria)===($content==='images'?4:1),'consumer criteria');
   cr_check($ret['LIKES']===($content==='catalogues__links'),'consumer mode');
   cr_check($ret['HAS_RATINGS']===($rows>0)&&$ret['_OVERALL_NUM_RATINGS']===strval($rows),'aggregate');
   cr_check($ret['RATING_FORM'] instanceof Tempcode,'render adapter');
   if($rows>0){cr_check($ret['OVERALL_RATING']==='8','populated arithmetic');}
   $before=$GLOBALS['SITE_DB']->count;
   cr_check(get_rating_simple_array('https://example.invalid/fixture','Fixture café',$content,'fixture-'.strval($rows),$template)===$ret&&$GLOBALS['SITE_DB']->count===$before,'cached return');
  }
 }
 $GLOBALS['cr_post']=array();actualise_rating(true,$content,'fixture','https://example.invalid/fixture','Fixture');
 cr_check(empty($GLOBALS['cr_messages']),'absent submitted rating guard');
}
$GLOBALS['cr_enabled']='0';
cr_check(get_rating_simple_array('x','x','images','x')===null,'disabled display');
actualise_rating(true,'images','x','x','x');cr_check(empty($GLOBALS['cr_messages']),'disabled action');
$GLOBALS['cr_enabled']='1';actualise_rating(false,'images','x','x','x');cr_check(empty($GLOBALS['cr_messages']),'disallowed action');
// Actual loader source calls stock initializer after this sole-function override.
// Reproduce that order without redefining constants or installing addon.
cr_stock_init__feedback();
cr_check($GLOBALS['RATINGS_STRUCTURE']===array()&&$GLOBALS['REVIEWS_STRUCTURE']===array(),'stock initializer resets configuration');
echo json_encode(array('php'=>PHP_VERSION,'checks'=>$checks,'consumer_cases'=>18,'payload_files'=>2,'diagnostics'=>array(),'configured_ratings'=>$config,'configured_reviews'=>$reviews,'loader_order_limitation'=>'Stock init resets custom configuration; not repaired in PHP-only scope.'),JSON_UNESCAPED_SLASHES)."\n";
