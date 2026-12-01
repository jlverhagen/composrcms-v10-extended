<?php
/** CLI direct-source API tests; database/filter/language services are named in-memory adapters. */
if(PHP_SAPI!=='cli'){exit(2);}
error_reporting(E_ALL);set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n){throw new ErrorException($s,0,$n,$f,$l);}return false;});
$root=$argv[1]??dirname(__DIR__,3);$checks=0;$enabled=true;$filter='';$updates=array();$trans_existing=null;
function oo_check($ok,$label){global $checks;if(!$ok){throw new RuntimeException($label);}$checks++;}
function cms_version_number(){return 10.0;}
function addon_installed($n){global $enabled;return $enabled;}
function require_code($n){}
function get_table_prefix(){return 'fixture_';}
function parse_filtercode($s){global $filter;$filter=$s;return array();}
function filtercode_to_sql(...$a){return array(array(),array(),'');}
function db_string_equal_to($k,$v){return $k."='".$v."'";}
function get_translated_text($s){return $s;}
function do_lang_tempcode($s){return $s;}
function warn_exit($s){throw new DomainException($s);}
function get_catalogue_entry_field_values($catalogue,$id){return array(
 array('cf_name'=>'Name','cf_type'=>'short','cf_id'=>11,'effective_value_pure'=>'Fixture café'),
 array('cf_name'=>'Count','cf_type'=>'integer','cf_id'=>12,'effective_value'=>'7'),
 array('cf_name'=>'Price','cf_type'=>'float','cf_id'=>13,'effective_value'=>'1.5'),
 array('cf_name'=>'Description','cf_type'=>'long_trans','cf_id'=>14,'effective_value'=>'Body')
);}
function get_fields_hook($type){return new class($type){private $type;function __construct($type){$this->type=$type;}function get_field_value_row_bits($v){return array(null,null,$this->type);}};}
function insert_lang_comcode($field,$val,$level){return array($field=>101);}
function lang_remap_comcode($field,$id,$val){return array($field=>$id);}
class OopFixtureDB{
 public $reads=0;public $queries=array();public $writes=array();
 function translate_field_ref($f){return $f;}
 function query_select_value($t,$f,$where){return 11;}
 function query_select_value_if_there($t,$f,$where){global $trans_existing;return $t==='catalogue_efv_long_trans'?$trans_existing:1;}
 function query_select($t,$f,$where=array(),...$args){
  $this->reads++;
  if(strpos($t,'catalogue_efv_short s JOIN')===0){return array(array('ce_id'=>1,'cv_value'=>'A'),array('ce_id'=>2,'cv_value'=>'B'));}
  if(($where['id']??0)===999){return array();}
  if($t==='catalogue_entries'){return array(array('id'=>$where['id'],'c_name'=>'fixture'));}
  return array(array('id'=>$where['id'],'label'=>'Fixture row'));
 }
 function query($q,$max=null,$start=0){$this->queries[]=array($q,$max,$start);return array(array('id'=>1));}
 function query_value_if_there($q){$this->queries[]=array($q);return 1;}
 function query_update($t,$fields,$where,...$args){$this->writes[]=array($t,$fields,$where);}
}
$GLOBALS['SITE_DB']=new OopFixtureDB();
require $root.'/sources_custom/hooks/systems/addon_registry/content_oop_api.php';$registry=new Hook_addon_registry_content_oop_api();
oo_check(count($registry->get_file_list())===2,'two payloads');foreach($registry->get_file_list() as $f){oo_check(is_file($root.'/'.$f),'payload');}
oo_check($registry->get_chmod_array()===array()&&$registry->get_dependencies()['requires']===array(),'metadata');oo_check($registry->get_version()===10.0,'version');
require $root.'/sources_custom/content3.php';init__content3();
class FixtureCatalogueObject extends CMS_API_catalogue_object{public $catalogue='fixture';public function lookup($id,$field){return $this->_keyfield_entity_id_convert($id,$field);}}
class FixtureDatabaseObject extends CMS_API_database_object{public $table='fixture_rows';}
class FixturePlainObject extends CMS_API_object{}
$plain=new FixturePlainObject(5);$plain->set('label','Value');oo_check($plain->get('label')==='Value'&&$plain->entity_id===5,'plain object');
$enabled=false;
oo_check(catalogue_find_options('Name','fixture')===array(),'absent options');
oo_check(catalogue_query_select('fixture',array('*'))===array(),'absent select');
oo_check(catalogue_query_select_count('fixture')===0,'absent count');
$absent=new FixtureCatalogueObject(1);$absent->set('Name','Ignored');oo_check($absent->properties===null,'absent object');
$enabled=true;
$options=catalogue_find_options('Name','fixture');oo_check($options===array(1=>'A',2=>'B'),'options');
$reads=$GLOBALS['SITE_DB']->reads;oo_check(catalogue_find_options('Name','fixture')===$options&&$reads===$GLOBALS['SITE_DB']->reads,'option cache');
foreach(array(array('*'),array('Name'),array('id'),array('Name','Count','Price')) as $select){
 $rows=catalogue_query_select('fixture',$select,array('Count'=>7),'Name=Fixture',10,2);
 oo_check(count($rows)===1,'selection row');oo_check(isset($rows[0]['Name'])===(in_array('Name',$select)||in_array('*',$select)),'field projection');
 oo_check(strpos($filter,'Count=7')!==false,'where conversion');
 $n=count($GLOBALS['SITE_DB']->queries);oo_check(catalogue_query_select('fixture',$select,array('Count'=>7),'Name=Fixture',10,2)===$rows&&count($GLOBALS['SITE_DB']->queries)===$n,'query cache');
}
oo_check(catalogue_query_select_count('fixture',array('Name'=>'Fixture'))===1,'count');
$object=new FixtureCatalogueObject(1);oo_check($object->get('Name')==='Fixture café'&&$object->entity_id===1,'catalogue read');
$reads=$GLOBALS['SITE_DB']->reads;$cached=new FixtureCatalogueObject(1);oo_check($cached->properties===$object->properties&&$reads===$GLOBALS['SITE_DB']->reads,'catalogue cache');
oo_check($object->lookup('key','Name')===1,'key lookup');
foreach(array(array('Name','Updated'),array('Count','12'),array('Count',''),array('Count',null),array('Price','2.5'),array('Price',''),array('Price',null)) as $case){
 $object->set($case[0],$case[1]);oo_check($object->get($case[0])===$case[1],'local property updated');
 $write=end($GLOBALS['SITE_DB']->writes);oo_check($write[2]['ce_id']===1,'entry identifier');
}
$trans_existing=null;$object->set('Description','First');$write=end($GLOBALS['SITE_DB']->writes);oo_check($write[1]===array('cv_value'=>101),'translated insert adapter');
$trans_existing=101;$object->set('Description','Again');$write=end($GLOBALS['SITE_DB']->writes);oo_check($write[1]===array('cv_value'=>101),'translated remap adapter');
foreach(array(function()use($object){$object->set('Missing','x');},function(){new FixtureCatalogueObject(999);},function(){new FixtureDatabaseObject(999);}) as $f){try{$f();throw new RuntimeException('expected missing resource rejection');}catch(DomainException $e){oo_check(true,'expected rejection');}}
$missing=new FixtureCatalogueObject(999,true);oo_check($missing->properties===null,'missing okay');
$db=new FixtureDatabaseObject(3);oo_check($db->get('label')==='Fixture row'&&$db->entity_id===3,'database read');$reads=$GLOBALS['SITE_DB']->reads;$again=new FixtureDatabaseObject(3);oo_check($again->properties===$db->properties&&$reads===$GLOBALS['SITE_DB']->reads,'database cache');
$db->set('label','Updated');$write=end($GLOBALS['SITE_DB']->writes);oo_check($db->get('label')==='Updated'&&$write===array('fixture_rows',array('label'=>'Updated'),array('id'=>3)),'database setter');
echo json_encode(array('php'=>PHP_VERSION,'checks'=>$checks,'payloads'=>2,'diagnostics'=>array(),'real_database_writes'=>0),JSON_UNESCAPED_SLASHES)."\n";
