<?php
/** Actual Core redirect-parent declaration checks only; no login/session method execution. */
if(PHP_SAPI!=='cli'){exit(2);}$root=$argv[1]??dirname(__DIR__,3);$checks=0;
error_reporting(E_ALL);set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n){throw new ErrorException($s,0,$n,$f,$l);}return false;});
foreach(array('join','lost_password','login') as $name){require $root.'/pages/modules/'.$name.'.php';require $root.'/pages/modules_custom/'.$name.'.php';if(!is_subclass_of('Mx_'.$name,'Module_'.$name)){throw new RuntimeException('parent declaration');}++$checks;$class='Mx_'.$name;$object=new $class();if(!is_array($object->info())){throw new RuntimeException('module metadata');}++$checks;}
echo json_encode(array('php'=>PHP_VERSION,'checks'=>$checks,'actual_core_parent_sources'=>true,'diagnostics'=>array(),'limits'=>'Actual declaration inheritance and metadata only; no Core initialization, native CMS or account/session execution.'),JSON_UNESCAPED_SLASHES)."\n";
