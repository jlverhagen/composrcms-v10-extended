<?php
/** Actual Core parents, declaration/metadata only, without CMS initialization. */
if(PHP_SAPI!=='cli'){exit(2);} $root=$argv[1]??dirname(__DIR__,3);$checks=0;
error_reporting(E_ALL);set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n){throw new ErrorException($s,0,$n,$f,$l);}return false;});
function require_code($n){} function do_lang($n,...$a){return $n;} function cms_version_number(){return 10.0;}
function ck($ok,$label){global $checks;if(!$ok){throw new RuntimeException($label);}++$checks;}
require $root.'/sources/crud_module.php';require $root.'/sources/notifications.php';
foreach(array('adminzone/pages/modules_custom/admin_giftr.php','sources_custom/hooks/systems/notifications/gift.php','sources_custom/hooks/systems/addon_registry/giftr.php','sources_custom/hooks/modules/pointstore/giftr.php','sources_custom/hooks/modules/members/gifts.php','sources_custom/hooks/systems/page_groupings/giftr.php') as $f){require $root.'/'.$f;}
ck(is_subclass_of('Module_admin_giftr','Standard_crud_module'),'actual CRUD parent');ck(is_subclass_of('Hook_notification_gift','Hook_Notification'),'actual notification parent');ck((new Module_admin_giftr())->info()['version']===5,'version');ck(isset((new Hook_notification_gift())->list_handled_codes()['gift']),'notification code');
foreach(array('Hook_pointstore_giftr','Hook_members_gifts','Hook_page_groupings_giftr') as $c){ck((new ReflectionClass($c))->isInstantiable(),'hook');}
echo json_encode(array('php'=>PHP_VERSION,'checks'=>$checks,'diagnostics'=>array(),'limits'=>'Actual Core parent declaration and metadata only; no Core initialization or real effects.'))."\n";
