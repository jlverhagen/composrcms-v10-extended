<?php
/** CLI direct-source tutorial fixtures, temporary cache and in-memory CMS services only. */
if(PHP_SAPI!=='cli'){exit(2);}
error_reporting(E_ALL);set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n){throw new ErrorException($s,0,$n,$f,$l);}return false;});
$root=$argv[1]??dirname(__DIR__,3);$fixture=sys_get_temp_dir().'/w15-tutorials-'.PHP_VERSION_ID.'-'.getmypid();mkdir($fixture,0700,true);mkdir($fixture.'/uploads/website_specific',0700,true);mkdir($fixture.'/docs/pages/comcode_custom',0700,true);symlink($root.'/docs/pages/comcode_custom/EN',$fixture.'/docs/pages/comcode_custom/EN');
define('FILE_WRITE_FIX_PERMISSIONS',1);define('FILE_WRITE_SYNC_FILE',2);
define('I_UNDERSTAND_SQL_INJECTION',1);define('I_UNDERSTAND_XSS',2);define('I_UNDERSTAND_PATH_INJECTION',4);
$checks=0;$captured=array();
function tu_check($ok,$label){global $checks;if(!$ok){throw new RuntimeException($label);}$checks++;}
function cms_version_number(){return 10.0;}
function require_code($n){}
function require_lang($n){}
function get_custom_file_base(){global $fixture;return $fixture;}
function get_param_integer($n,$default=0){return $default;}
function get_param_string($n,$default='',$empty=false){return $default;}
function get_table_prefix(){return 'fixture_';}
function db_cast($f,$t){return $f;}
function db_string_equal_to($f,$v){return $f."='".$v."'";}
function list_to_map($k,$rows){$a=array();foreach($rows as $r){$a[$r[$k]]=$r;}return $a;}
function collapse_1d_complexity($k,$rows){return array_column($rows,$k);}
function cms_file_get_contents_safe($p){return file_get_contents($p);}
function cms_file_put_contents_safe($p,$s,$flags){file_put_contents($p,$s);}
function looks_like_url($s){return preg_match('#^https?://#',$s)===1;}
function find_theme_image($name,$quiet=false){global $root;foreach(array('png','jpg','gif') as $ext){if(is_file($root.'/themes/default/images_custom/'.$name.'.'.$ext)){return 'https://example.invalid/'.$name.'.'.$ext;}}return $quiet?'':'https://example.invalid/fallback.png';}
function build_url($map,...$args){return 'https://example.invalid/docs/?page='.rawurlencode($map['page']);}
function static_evaluate_tempcode($s){return $s;}
function get_timezoned_date($n,$time=false){return gmdate('Y-m-d',(int)$n);}
function display_rating(...$args){return 'Fixture rating';}
function do_template($name,$params){return array('template'=>$name,'params'=>$params);}
function get_page_name(){return 'tut_fixture';}
function get_self_url(){return 'https://example.invalid/docs/fixture';}
function post_param_string($n,$default=''){return $_POST[$n]??$default;}
function decache($n){}
function actualise_rating(...$a){}
function i_solemnly_declare($n){}
function module_installed($n){return true;}
function sort_maps_by(&$rows,$field){$desc=substr($field,0,1)==='!';$f=$desc?substr($field,1):$field;uasort($rows,function($a,$b)use($f,$desc){return ($a[$f]<=>$b[$f])*($desc?-1:1);});}
class TutorialFixtureDB{
 public $tables=array();public $inserts=0;public $drops=array();
 function create_table($t,$schema){$this->tables[$t]=array();}
 function create_index(...$args){}
 function query_insert($t,$row,$id=false){$this->inserts++;if($id){$row['id']=count($this->tables[$t]??array())+1;}$this->tables[$t][]=$row;return $id?$row['id']:null;}
 function query_select($table,$fields,$where=array(),...$args){
  $t=explode(' ',$table)[0];$rows=$this->tables[$t]??array();$out=array();
  foreach($rows as $r){$ok=true;foreach($where as $k=>$v){if(($r[$k]??null)!=$v){$ok=false;}}if($ok){$out[]=$r+array('rating'=>null,'rating_recent'=>null,'likes'=>0,'likes_recent'=>0);}}
  return $out;
 }
 function query_select_value_if_there($t,$field,$where){$rows=$this->query_select($t,array($field),$where);return $rows[0][$field]??null;}
 function query_update($t,$fields,$where,...$args){foreach($this->tables[$t] as &$r){$ok=true;foreach($where as $k=>$v){if($r[$k]!=$v){$ok=false;}}if($ok){$r=array_merge($r,$fields);}}}
 function drop_table_if_exists($t){$this->drops[]=$t;}
}
class TutorialFixtureForum{function get_guest_id(){return 0;}}
$GLOBALS['SITE_DB']=new TutorialFixtureDB();$GLOBALS['FORUM_DRIVER']=new TutorialFixtureForum();
require $root.'/sources_custom/hooks/systems/addon_registry/composr_tutorials.php';$registry=new Hook_addon_registry_composr_tutorials();$files=$registry->get_file_list();$missing=array();
foreach($files as $f){if(!is_file($root.'/'.$f)){$missing[]=$f;}}
tu_check(count($files)===count(array_unique($files)),'unique registry paths');
tu_check($registry->get_dependencies()['requires']===array(),'no required addon dependencies');
require $root.'/sources_custom/tutorials.php';init__tutorials();
require $root.'/docs/pages/modules_custom/tutorials.php';$module=new Module_tutorials();$module->install();
$external=count($GLOBALS['SITE_DB']->tables['tutorials_external']);tu_check($external>0,'seeded external fixtures');
$all=list_tutorials();$internal=count($all)-$external;tu_check($internal>0,'internal docs read');
foreach($all as $metadata){tu_check(is_string($metadata['title'])&&is_array($metadata['tags']),'metadata shape');tu_check(is_array(templatify_tutorial($metadata,true)),'simple metadata');tu_check(isset(templatify_tutorial($metadata,false)['RATING_TPL']),'full metadata');}
$cached=list_tutorials();tu_check($all===$cached,'warm cache roundtrip');
foreach(array('pinned','recent','likes','likes_recent','rating','rating_recent','views','title') as $criteria){$selected=list_tutorials_by($criteria);tu_check(is_array($selected),'criterion result');$filtered=list_tutorials_by($criteria,'Installation');foreach($filtered as $row){tu_check(in_array('Installation',$row['tags']),'tag filter');}}
tu_check(is_array(list_tutorial_tags())&&is_array(list_tutorial_tags(true)),'tag lists');
tu_check(_find_tutorial_image_for_tag('Advice & Guidance')==='advice_and_guidance','icon normalisation');
tu_check(remove_code_block_contents('[code="PHP"]example[/code]')==='[code="PHP"][/code]','code masking');
foreach(array('tutorial_sql_rating','tutorial_sql_rating_recent','tutorial_sql_likes','tutorial_sql_likes_recent') as $fn){tu_check(strpos($fn('fixture_id'),'fixture_rating')!==false,'SQL helper');}
require $root.'/sources_custom/blocks/main_tutorials_carousel.php';$carousel=new Block_main_tutorials_carousel();
foreach(array(array(),array('param'=>'pinned'),array('param'=>'title')) as $map){$result=$carousel->run($map);tu_check($result['template']==='BLOCK_MAIN_TUTORIALS_CAROUSEL','carousel template');}
require $root.'/sources_custom/blocks/main_tutorial_rating.php';$rating=new Block_main_tutorial_rating();
for($i=0;$i<2;$i++){$result=$rating->run(array());tu_check($result['template']==='BLOCK_MAIN_TUTORIAL_RATING','rating template');}
tu_check($GLOBALS['SITE_DB']->query_select_value_if_there('tutorials_internal','t_views',array('t_page_name'=>'tut_fixture'))===2,'view counter adapter');
$module->uninstall();tu_check(count($GLOBALS['SITE_DB']->drops)===4,'drop calls captured');
echo json_encode(array('php'=>PHP_VERSION,'checks'=>$checks,'payloads'=>count($files),'php_payloads'=>count(array_filter($files,function($f){return substr($f,-4)==='.php';})),'missing_payloads'=>$missing,'internal_docs'=>$internal,'external_seed_rows'=>$external,'fixture_directory'=>$fixture,'diagnostics'=>array()),JSON_UNESCAPED_SLASHES)."\n";
