<?php
/** Actual Core notification parent declaration, without initialization or dispatch. */
if(PHP_SAPI!=='cli'){exit(2);} $root=$argv[1]??dirname(__DIR__,3); $checks=0;
error_reporting(E_ALL); set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n){throw new ErrorException($s,0,$n,$f,$l);}return false;});
function fl_check($ok,$label){global $checks;if(!$ok){throw new RuntimeException($label);}++$checks;}
function do_lang($s,...$args){return $s;}
require $root.'/sources/notifications.php'; require $root.'/sources_custom/hooks/systems/notifications/downloads_followup_email.php';
fl_check(is_subclass_of('Hook_notification_downloads_followup_email','Hook_Notification'),'actual Core parent');
$hook=new Hook_notification_downloads_followup_email();
fl_check($hook->supports_categories('downloads_followup_email')===true,'category metadata');
define('A_INSTANT_EMAIL',1);fl_check($hook->get_initial_setting('downloads_followup_email')===1,'initial setting');
fl_check(isset($hook->list_handled_codes()['downloads_followup_email']),'handled code');
echo json_encode(array('php'=>PHP_VERSION,'checks'=>$checks,'actual_core_parent_source'=>true,'diagnostics'=>array(),'limits'=>'Declaration and metadata only; language adapter, no Core initialization, CMS/SQL/preferences/dispatch.'),JSON_UNESCAPED_SLASHES)."\n";
