<?php
/** CLI-only columns registration compatibility; named asset registration adapters. */
if(PHP_SAPI!=='cli'){exit(2);}
error_reporting(E_ALL);set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n){throw new ErrorException($s,0,$n,$f,$l);}return false;});
$root=$argv[1]??dirname(__DIR__,3);$checks=0;$registrations=array();
function check($ok,$label){global $checks;if(!$ok){throw new RuntimeException($label);}$checks++;}
function cms_version_number(){return 10.0;}
function require_css($name){$GLOBALS['registrations'][]=array('css',$name);}
function require_javascript($name){$GLOBALS['registrations'][]=array('javascript',$name);}
require $root.'/sources_custom/hooks/systems/addon_registry/columns.php';
require $root.'/sources_custom/hooks/systems/startup/columns.php';
$r=new Hook_addon_registry_columns();$files=$r->get_file_list();
check(count($files)===4,'four payloads');foreach($files as $file){check(is_file($root.'/'.$file),'payload exists');}
check($r->get_version()===10.0,'version');
check($r->get_dependencies()===array('requires'=>array(),'recommends'=>array(),'conflicts_with'=>array()),'no dependencies');
check($r->get_chmod_array()===array()&&$r->get_chmod_array(true)===array(),'no permission changes');
foreach(array('get_category','get_author','get_licence','get_description','get_default_icon') as $method){check(is_string($r->$method())&&$r->$method()!=='','text metadata');}
check($r->get_applicable_tutorials()===array()&&count($r->get_copyright_attribution())===1,'tutorial/attribution metadata');
$hook=new Hook_startup_columns();
check($hook->run()===null,'startup returns normally');
check($GLOBALS['registrations']===array(array('css','columns'),array('javascript','jquery'),array('javascript','columns')),'registration order and names');
check(is_file($root.'/themes/default/javascript/jquery.js'),'bundled jQuery dependency');
echo json_encode(array('php'=>PHP_VERSION,'checks'=>$checks,'payloads'=>4,'php_payloads'=>2,'registrations'=>$GLOBALS['registrations'],'diagnostics'=>array()),JSON_UNESCAPED_SLASHES)."\n";
