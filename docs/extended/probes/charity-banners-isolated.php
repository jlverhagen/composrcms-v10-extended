<?php
/** CLI-only charity_banners compatibility; database/banner effects captured in memory. */
if(PHP_SAPI!=='cli'){exit(2);}
error_reporting(E_ALL);set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n){throw new ErrorException($s,0,$n,$f,$l);}return false;});
$root=$argv[1]??dirname(__DIR__,3);$checks=0;$render_cases=0;$known_missing_seed_images=array();
function check($ok,$label){global $checks;if(!$ok){throw new RuntimeException($label);}$checks++;}
function cms_version_number(){return 10.0;}
define('I_UNDERSTAND_SQL_INJECTION',1);define('I_UNDERSTAND_XSS',2);define('I_UNDERSTAND_PATH_INJECTION',4);
function i_solemnly_declare($flags){check($flags===7,'declaration flags');}
function require_code($name){}function require_css($name){}
function get_value($name){return $GLOBALS['long_cache']?'1':null;}
function brand_name(){return 'Fixture CMS';}function get_brand_base_url(){return 'https://example.invalid';}
function get_member(){return 42;}function addon_installed($name){return $GLOBALS['unvalidated'];}
function insert_lang_comcode($field,$caption,$level){return array($field=>$caption);}
function log_it(...$args){$GLOBALS['logs'][]=$args;}function decache($name){$GLOBALS['decaches'][]=$name;}
function banner_select_sql($type){$GLOBALS['select_types'][]=$type;return 'FIXTURE BANNER SELECT';}
function get_translated_tempcode($table,$row,$field){return new Tempcode($row[$field]);}
function show_banner(...$args){$GLOBALS['shown'][]=$args;return new Tempcode('Banner '.$args[0]);}
function do_template($name,$params){$GLOBALS['templates'][]=array($name,$params);return new Tempcode($name);}
class Tempcode{public $text;public function __construct($text=''){$this->text=$text;}public function attach($tpl){$this->text.=$tpl->text;}}
class CharityFixtureForum{public function get_guest_id(){return 1;}}
function get_custom_file_base(){return $GLOBALS['root'];}
function get_translated_text($value){return $value;}
class CharityFixtureDatabase{
 public function query_select($table,$fields,$where,$order,$max){return array($this->rows[$table][$where['name']]);}
 public function query_update($table,$set,$where){
    $row=$this->rows[$table][$where['name']];
    ksort($row); ksort($where);
    check(array_intersect_key($row,$where)===$where && array_keys($set)===array('img_url'),'guarded image-only update');
    $this->rows[$table][$where['name']]=$set+$row;
    $this->writes[]=array($table,$set);
 }
 public $rows=array();public $writes=array();public $selected=array();
 public function query_select_value_if_there($table,$field,$where){$key=$where['id']??$where['name'];return isset($this->rows[$table][$key])?$key:null;}
 public function query_insert($table,$row){$key=$row['id']??$row['name'];$this->rows[$table][$key]=$row;$this->writes[]=array($table,$row);}
 public function query($sql,$max){check($sql==='FIXTURE BANNER SELECT ORDER BY name' && $max===200,'query ordering/cap');return $this->selected;}
}
$GLOBALS['SITE_DB']=$db=new CharityFixtureDatabase();$GLOBALS['FORUM_DRIVER']=new CharityFixtureForum();
$GLOBALS['logs']=array();$GLOBALS['decaches']=array();$GLOBALS['unvalidated']=false;$GLOBALS['long_cache']=false;
require $root.'/sources_custom/hooks/systems/addon_registry/charity_banners.php';
require $root.'/sources_custom/banners3.php';
require $root.'/sources_custom/blocks/main_buttons.php';
$r=new Hook_addon_registry_charity_banners();$files=$r->get_file_list();
check(count($files)===24,'24 payloads');
foreach($files as $file){check(is_file($root.'/'.$file),'payload exists');}
check($r->get_version()===10.0 && $r->get_chmod_array()===array(),'registry metadata');
check($r->get_dependencies()['requires']===array('Conversr','banners'),'dependencies');
$b=new Block_main_buttons();check($b->info()['parameters']===array('param','extra','max','height','title'),'block metadata');
check($b->caching_environment()['ttl']===60*24*7,'default cache TTL as implemented');
$GLOBALS['long_cache']=true;check($b->caching_environment()['ttl']===60*60*24*365*5,'configured cache TTL');$GLOBALS['long_cache']=false;
$b->install();check(count($db->rows['banner_types'])===1 && count($db->rows['banners'])===17,'seed type and17 banners');
check($db->rows['banner_types']['buttons']['t_image_width']===120 && $db->rows['banner_types']['buttons']['t_image_height']===60,'seed dimensions');
check(count($db->writes)===18 && count($GLOBALS['logs'])===18 && count($GLOBALS['decaches'])===34,'captured seed effects');
$b->install();check(count($db->writes)===18 && count($GLOBALS['logs'])===18,'repeat install unchanged');
foreach($db->rows['banners'] as $row){
    check($row['validated']===1 && $row['submitter']===1 && is_int($row['add_date']),'seed defaults');
    check(is_file($root.'/'.$row['img_url']),'seed file exists');
}
$fresh=$db->rows['banners']['gnu'];
$old=$fresh;
$old['img_url']='data_custom/images/causes/gnu.gif';
$old['hits_to']=17;
foreach(array('site_url'=>'custom','caption'=>'Different','img_url'=>'mine.gif','submitter'=>3,'validated'=>0,'edit_date'=>123,'b_type'=>'other','b_title_text'=>'Custom') as $key=>$value){
    $custom=array($key=>$value)+$old;
    $db->rows['banners']['gnu']=$custom;
    $b->install(2);
    check($db->rows['banners']['gnu']===$custom,'custom '.$key);
}
$db->rows['banners']['gnu']=$old;
$b->install(2);
$b->install(2);
check(count($db->writes)===19 && $db->rows['banners']['gnu']==(array('hits_to'=>17)+$fresh),'repair once');
foreach(array(false,true) as $unvalidated){
 $GLOBALS['unvalidated']=$unvalidated;$name=$unvalidated?'fixture-validated-policy':'fixture-forced-validation';
 add_banner_quiet($name,'fixture.gif','Fixture','Fixture', 'nonnumeric','https://example.invalid','nonnumeric','',0,null,null,0,'buttons',123);
 $row=$db->rows['banners'][$name];
 check($row['importance_modulus']===3 && $row['campaign_remaining']===null && $row['submitter']===42 && $row['add_date']===123,'helper normalization');
 check($row['validated']===($unvalidated?0:1),'validation policy');
}
$all=array_values(array_slice($db->rows['banners'],0,3));
foreach(array(0,1,3) as $count){foreach(array('','side') as $extra){foreach(array(null,0,1,2,10) as $max){
 $db->selected=array_slice($all,0,$count);$GLOBALS['shown']=array();$GLOBALS['templates']=array();$GLOBALS['select_types']=array();
 $map=array('param'=>'buttons','extra'=>$extra,'title'=>'Fixture & title','height'=>'180px');if($max!==null){$map['max']=strval($max);}
 $out=$b->run($map);$expected=min($count,$max===null?100:$max);
 check($out instanceof Tempcode && count($GLOBALS['shown'])===$expected,'selected banner count');
 check($GLOBALS['select_types']===array('buttons'),'banner type passed');
 $last=$GLOBALS['templates'][count($GLOBALS['templates'])-1];check($last[0]==='BLOCK_MAIN_BUTTONS' && $last[1]['TITLE']==='Fixture & title' && strpos($last[1]['SET_HEIGHT'],'180px')!==false,'wrapper parameters');
 $wrappers=array_slice($GLOBALS['templates'],0,-1);
 foreach($wrappers as $i=>$wrapper){check($wrapper[0]==='BLOCK_MAIN_BANNER_WAVE_BWRAP_CUSTOM' && $wrapper[1]['MORE_COMING']===($i<$expected-1),'more-coming flag');}
 $render_cases++;
}}}
$db->selected=array();$GLOBALS['shown']=array();$GLOBALS['templates']=array();$b->run(array());
$last=end($GLOBALS['templates']);check($last[1]['TITLE']==='I support' && $last[1]['SET_HEIGHT']==='' && $last[1]['TYPE']==='','missing options defaults');
foreach(array('1.5rem'=>true,'50%'=>true,'auto'=>true,'100%'=>false,'no units'=>false,'100px;'=>false,'12px"'=>false) as $height=>$valid){
    $b->run(array('height'=>$height));
    $last=end($GLOBALS['templates']);
    check(($last[1]['SET_HEIGHT']!=='')===$valid,'dimension '.$height);
}
$images=0;
foreach($files as $file){if(substr(strtolower($file),-4)!=='.gif'){continue;}
 $bytes=file_get_contents($root.'/'.$file);$size=getimagesizefromstring($bytes);check($size!==false && $size[2]===IMAGETYPE_GIF,'GIF metadata');
 $image=imagecreatefromstring($bytes);check($image instanceof GdImage && imagesx($image)===$size[0] && imagesy($image)===$size[1],'native GIF decode');$images++;unset($image);
}
check($images===17,'17 bundled GIFs');
echo json_encode(array('php'=>PHP_VERSION,'checks'=>$checks,'render_cases'=>$render_cases+1,'native_gif_decodes'=>$images,'seed_banners'=>17,'known_missing_seed_images'=>$known_missing_seed_images,'diagnostics'=>array()),JSON_UNESCAPED_SLASHES)."\n";
