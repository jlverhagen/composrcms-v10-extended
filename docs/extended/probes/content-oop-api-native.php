<?php
/** CLI installed CMS DB helper integration; session-local temporary table only. */
if(PHP_SAPI!=='cli'){exit(2);}
$root=$argv[1]??dirname(__DIR__,3);$FILE_BASE='/home/composr/public_html';chdir($FILE_BASE);
$_SERVER['SCRIPT_FILENAME']=$FILE_BASE.'/index.php';$RELATIVE_PATH='';$FORCE_INVISIBLE_GUEST=false;$EXTERNAL_CALL=false;$KNOWN_UTF8=true;
require $FILE_BASE.'/sources/global.php';
error_reporting(E_ALL);set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n){throw new ErrorException($s,0,$n,$f,$l);}return false;});
require $root.'/sources_custom/content3.php';init__content3();
$checks=0;function oo_native_check($ok,$label){global $checks;if(!$ok){throw new RuntimeException($label);}$checks++;}
$table='w15_capi_'.strval(getmypid());$full=get_table_prefix().$table;$db=$GLOBALS['SITE_DB'];
$db->query('CREATE TEMPORARY TABLE '.$full.' (id INTEGER NOT NULL, label VARCHAR(100) NOT NULL)');
try{
 $db->query_insert($table,array('id'=>1,'label'=>'Fixture café'));
 $db->query_insert($table,array('id'=>2,'label'=>'Second'));
 $class=new class($table,1) extends CMS_API_database_object{public function __construct($table,$id){$this->table=$table;parent::__construct($id);}};
 oo_native_check($class->get('label')==='Fixture café'&&$class->entity_id===1,'actual CMS select');
 $type=get_class($class);$cached=new $type($table,1);
 oo_native_check($cached->properties===$class->properties,'read cache');
 $second=new $type($table,2);oo_native_check($second->get('label')==='Second','different id');
 $class->set('label','Updated café');
 oo_native_check($db->query_select_value($table,'label',array('id'=>1))==='Updated café','actual CMS update');
 oo_native_check($class->get('label')==='Updated café','object updated');
 $catalogues=addon_installed('catalogues');
 if(!$catalogues){oo_native_check(catalogue_query_select('fixture',array('*'))===array(),'absent addon select guard');oo_native_check(catalogue_query_select_count('fixture')===0,'absent addon count guard');}
 echo json_encode(array('php'=>PHP_VERSION,'checks'=>$checks,'actual_cms_database_helpers'=>true,'temporary_table_only'=>true,'catalogues_installed'=>$catalogues,'site_closed'=>get_option('site_closed'),'diagnostics'=>array()),JSON_UNESCAPED_SLASHES)."\n";
}finally{$db->query('DROP TEMPORARY TABLE '.$full);}
