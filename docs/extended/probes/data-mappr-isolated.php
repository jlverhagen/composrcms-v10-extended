<?php
/** Direct-source CLI data_mappr fixtures. CMS/forum/DB/Tempcode services are adapters. */
if(PHP_SAPI!=='cli'){exit(2);}$root=$argv[1]??dirname(__DIR__,3);
error_reporting(E_ALL);set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n){throw new ErrorException($s,0,$n,$f,$l);}return false;});
$checks=0;function dm_check($ok,$label){global $checks;if(!$ok){throw new RuntimeException($label);}++$checks;}
define('I_UNDERSTAND_SQL_INJECTION',1);define('I_UNDERSTAND_XSS',2);define('I_UNDERSTAND_PATH_INJECTION',4);define('STRING_MAGIC_NULL','__MISSING__');
function i_solemnly_declare($v){}function cms_version_number(){return 10.0;}function require_code($n){}function require_lang($n){}function mixed(){return null;}
class Tempcode{public $name;public $params;private $text;function __construct($text='',$name='',$params=array()){$this->text=$text;$this->name=$name;$this->params=$params;}function evaluate(){return $this->text;}}
function do_template($name,$params,$a=null,$b=false,$c=null){return new Tempcode('fixture-template',$name,$params);}
function do_lang($s,$a=null,$b=null,$c=null,$d=null,$fail=true){if(strpos($s,'MAP_POSITION_FIELD_field_')===0){return null;}return array('LATITUDE'=>'Latitude','LONGITUDE'=>'Longitude','NA'=>'N/A','NA_EM'=>'N/A')[$s]??$s;}
function do_lang_tempcode($s,$a=null){return new Tempcode($s);}
function paragraph($s,$a,$b){return new Tempcode($s,'paragraph');}function escape_html($s){return htmlspecialchars($s,ENT_QUOTES,'UTF-8');}
function load_catalogue_row($n,$fail){return $n==='missing'?null:array('c_name'=>$n);}
function find_all_hooks($a,$b){return array('fixture'=>'x');}
class Hook_Map_fixture{function get_data(...$args){return array(array(array('ID'=>'99','ENTRY_TITLE'=>'Extra','LATITUDE'=>'3','LONGITUDE'=>'4','CC_ID'=>'8','ENTRY_CONTENT'=>'Extra','STAR'=>'0')),array(99=>true));}}
function object_factory($n){return new $n();}
function db_string_equal_to($k,$v){return $k."='".str_replace("'","''",$v)."'";}
function selectcode_to_sqlfragment(...$args){return 'fixture_select=1';}function parse_filtercode($s){return $s;}function filtercode_to_sql(...$args){return array(array(),array(), ' AND fixture_filter=1');}
function addon_installed($n){return $n==='content_privacy'&&$GLOBALS['dm_privacy'];}
function get_privacy_where_clause($a,$b){return array('',' AND fixture_privacy=1');}
function get_translated_text($s){return $s;}
function get_catalogue_entry_map($entry,...$args){return array('ID'=>strval($entry['id']),'FIELD_0'=>new Tempcode('Fixture café'),'_FIELD_1_PURE'=>$entry['lat'],'_FIELD_2_PURE'=>$entry['long'],'FIELD_1_PURE'=>$entry['lat'],'FIELD_2_PURE'=>$entry['long']);}
class DM_DB{public $queries=array();public $field_reads=0;public $entries=array();function get_table_prefix(){return 'fixture_';}function translate_field_ref($f){return $f;}function query($sql,$max){$this->queries[]=array($sql,$max);return $this->entries;}function query_select(...$a){++$this->field_reads;return array(array('id'=>1,'cf_name'=>'Latitude'),array('id'=>2,'cf_name'=>'Longitude'));}}
function option_value_from_field_array($f,$k,$d){return $f['options'][$k]??$d;}
function get_param_string($k,$d){return $GLOBALS['dm_get'][$k]??$d;}
function post_param_string($k,$d){return $GLOBALS['dm_post'][$k]??$d;}
function exact_match_sql(...$a){return $a;}function float_format($v,$dp,$trim){$s=number_format($v,$dp,'.','');return $trim?rtrim(rtrim($s,'0'),'.'):$s;}
function float_to_raw_string($v,$dp,$trim=false){$s=number_format($v,$dp,'.','');return rtrim(rtrim($s,'0'),'.');}
function float_unformat($s,$strict=false){return floatval($s);}
function _form_input($name,$title,$desc,$input,$required,$unused){return $input;}function form_input_float(...$args){return new Tempcode('float','float',array('args'=>$args));}
function warn_exit($s){throw new DomainException('expected-invalid-number');}
function get_table_prefix(){return 'fixture_';}function decache($block){$GLOBALS['dm_decached'][]=$block;}
$GLOBALS['SITE_DB']=new DM_DB();$GLOBALS['dm_privacy']=false;$GLOBALS['XSS_DETECT']=false;$GLOBALS['dm_get']=array();$GLOBALS['dm_post']=array();$GLOBALS['dm_decached']=array();
require $root.'/sources_custom/hooks/systems/addon_registry/data_mappr.php';$registry=new Hook_addon_registry_data_mappr();
$files=$registry->get_file_list();dm_check(count($files)===10,'payload count');foreach($files as $file){dm_check(is_file($root.'/'.$file),'payload '.$file);}
dm_check($registry->get_dependencies()['requires']===array('catalogues'),'declared dependency');
require $root.'/sources_custom/blocks/main_google_map.php';require $root.'/sources_custom/hooks/systems/fields/float.php';require $root.'/sources_custom/hooks/systems/config/google_map_key.php';require $root.'/sources_custom/catalogues2.php';require $root.'/sources_custom/hooks/systems/upon_query/google_maps.php';
$block=new Block_main_google_map();dm_check(in_array('catalogue',$block->info()['parameters']),'block info');
$empty=$block->run(array());dm_check($empty->params['DATA']===array()&&$empty->params['WIDTH']==='100%'&&$empty->params['HEIGHT']==='300px','defaults empty block');
$missing=$block->run(array('catalogue'=>'missing'));dm_check($missing->name==='paragraph','missing catalogue');
$cases=2;
foreach(array(false,true) as $privacy){foreach(array('', '/', '7') as $select){foreach(array(false,true) as $star){
 $GLOBALS['dm_privacy']=$privacy;$GLOBALS['CAT_FIELDS_CACHE']=array();$db=$GLOBALS['SITE_DB'];$db->entries=array(array('id'=>11,'cc_id'=>8,'lat'=>'44.2','long'=>'-88.4'),array('id'=>12,'cc_id'=>8,'lat'=>'','long'=>'bad'));$db->queries=array();
 $p=array('catalogue'=>'fixture','title'=>'Fixture café','width'=>'640','height'=>'300','select'=>$select,'filter'=>'fixture','star_entry'=>$star?'11':'','guid'=>'fixture-guid');
 $result=$block->run($p)->params;$skip=$select==='/'&&!$star;
 dm_check($result['WIDTH']==='640px'&&$result['HEIGHT']==='300px','numeric dimensions');
 dm_check(count($result['DATA'])===($skip?0:1),'numeric coordinates only');
 if(!$skip){$pin=$result['DATA'][0];dm_check($pin['ENTRY_TITLE']==='Fixture café'&&$pin['CC_ID']==='8'&&$pin['_GUID']==='fixture-guid','marker mapping');dm_check($pin['STAR']===($star?'1':'0'),'star flag');$q=$db->queries[0][0];dm_check(strpos($q,'fixture_filter=1')!==false&&((strpos($q,'fixture_privacy=1')!==false)===$privacy),'filter/privacy fragments');}
 if($privacy&&$star){dm_check(strpos($q,' OR r.id=11)) AND fixture_privacy=1')!==false,'privacy covers normal and forced selection');}
 $before=$db->field_reads;$block->run($p);dm_check($before===$db->field_reads,'field cache');
 ++$cases;
}}}
$extra=$block->run(array('extra_sources'=>'fixture'))->params;dm_check(count($extra['DATA'])===1&&$extra['DATA'][0]['ID']==='99','extra hook data');++$cases;
$field=new Hook_fields_float();$f=array('id'=>4,'trans_name'=>'Amount','cf_required'=>0,'options'=>array());
dm_check($field->get_field_value_row_bits(null)===array('float_unescaped',null,'float'),'nullable default');
dm_check($field->get_field_value_row_bits(null,true,'')===array('float_unescaped','0','float'),'required default');
dm_check($field->get_search_inputter($f)['TYPE']==='_FLOAT','float search');
$f['options']['range_search']='on';$GLOBALS['dm_get']=array('option_4_from'=>'1','option_4_to'=>'3');dm_check($field->get_search_inputter($f)['SPECIAL']==='1;3'&&$field->inputted_to_sql_for_search($f,0)===null,'range search');
$f['options']=array();dm_check($field->inputted_to_sql_for_search($f,2)[2]==='float','exact adapter');
foreach(array('',null,'0','1.25','-88.4',new Tempcode('N/A'),new Tempcode('value')) as $v){$render=$field->render_field_value($f,$v);dm_check(is_string($render)||$render instanceof Tempcode,'render type');}
foreach(array('dp','trim','price') as $mode){$f['options']=array('decimal_points_behaviour'=>$mode);dm_check(is_string($field->render_field_value($f,'2.00')),'render precision '.$mode);}
foreach(array(null,'','44.2','N/A') as $lat){$GLOBALS['LATITUDE']=null;$field->get_field_inputter('Latitude','',$f,$lat,true);$input=$field->get_field_inputter('Longitude','',$f,'-88.4',true);dm_check($input->name==='FORM_SCREEN_INPUT_MAP_POSITION'&&$input->params['LONGITUDE']==='-88.4','coordinate input');}
dm_check($field->get_field_inputter('Amount','',$f,null,true)->name==='float','generic float input');
foreach(array('Latitude','Longitude','cms_latitude','cms_longitude','Amount') as $name){
 $f['trans_name']=$name;$GLOBALS['dm_post']=array('latitude'=>'44.2','longitude'=>'-88.4','field_4'=>'1.25');dm_check($field->inputted_to_field_value(false,$f)==='1.25','explicit field wins');
 $GLOBALS['dm_post']=array('latitude'=>'44.2','longitude'=>'-88.4');$value=$field->inputted_to_field_value(true,$f);dm_check($name==='Amount'?$value===STRING_MAGIC_NULL:(floatval($value)===(stripos($name,'latitude')!==false?44.2:-88.4)),'coordinate fallback');
}
$GLOBALS['dm_post']=array('field_4'=>'not-a-number');try{$field->inputted_to_field_value(false,$f);throw new RuntimeException('invalid value not rejected');}catch(DomainException $e){dm_check(true,'invalid guard');}
$config=new Hook_config_google_map_key();dm_check($config->get_default()===''&&$config->get_details()['addon']==='data_mappr','config');
$modified=init__catalogues2("decache('main_cc_embed');");dm_check(strpos($modified,"decache('main_google_map');")!==false,'catalogue modifier');
$hook=new Hook_upon_query_google_maps();foreach(array('SELECT main_cc_embed FROM fixture_cache',"DELETE FROM fixture_cache WHERE main_cc_embed=1","DELETE FROM fixture_cache WHERE other=1") as $sql){$hook->run_post(null,$sql,null,null,false,false,null);}
dm_check($GLOBALS['dm_decached']===array('main_google_map'),'cache hook');
if (($argv[2] ?? '') === '--marker-sql') {
    require __DIR__ . '/data-mappr-marker-sql.php';
}
echo json_encode(array('php'=>PHP_VERSION,'checks'=>$checks,'block_cases'=>$cases,'payload_files'=>10,'diagnostics'=>array()),JSON_UNESCAPED_SLASHES)."\n";
