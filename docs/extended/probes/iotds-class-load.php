<?php
/** Actual Core CRUD and notification parent declarations, without initialization. */
if(PHP_SAPI!=='cli'){exit(2);}$root=$argv[1]??dirname(__DIR__,3);$checks=0;error_reporting(E_ALL);set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n){throw new ErrorException($s,0,$n,$f,$l);}return false;});
function require_code($n){}function do_lang($n,...$a){return $n;}function cms_version_number(){return 10.0;}function ck($v,$s){global $checks;if(!$v){throw new RuntimeException($s);}++$checks;}
require $root.'/sources/crud_module.php';require $root.'/sources/notifications.php';require $root.'/cms/pages/modules_custom/cms_iotds.php';require $root.'/sources_custom/hooks/systems/notifications/iotd_chosen.php';require $root.'/site/pages/modules_custom/iotds.php';
ck(is_subclass_of('Module_cms_iotds','Standard_crud_module'),'actual CRUD parent');ck(is_subclass_of('Hook_notification_iotd_chosen','Hook_Notification'),'actual notification parent');ck((new Module_iotds())->info()['version']===4,'module metadata');ck(isset((new Hook_notification_iotd_chosen())->list_handled_codes()['iotd_chosen']),'notification code');
echo json_encode(array('php'=>PHP_VERSION,'checks'=>$checks,'diagnostics'=>array(),'limits'=>'Actual parent declaration/metadata only, no initialization or installed CMS workflow.'))."\n";
