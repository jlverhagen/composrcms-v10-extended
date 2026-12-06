<?php
/** CLI declaration checks with actual Core parent sources; no CMS bootstrap or effects. */
if (PHP_SAPI !== 'cli') { exit(2); }
error_reporting(E_ALL); set_error_handler(function ($n,$s,$f,$l) { if (error_reporting() & $n) { throw new ErrorException($s,0,$n,$f,$l); } return false; });
$root = $argv[1] ?? dirname(__DIR__,3); $checks = 0;
function dl_check($ok,$label) { global $checks; if (!$ok) { throw new RuntimeException($label); } ++$checks; }
function require_code($name) {}
function cms_version_number() { return 10.0; }
function do_lang($name, ...$args) { return $name; }
require $root . '/sources/crud_module.php'; require $root . '/sources/notifications.php';
foreach (array('adminzone/pages/modules_custom/admin_disastr.php','sources_custom/hooks/systems/addon_registry/disastr.php','sources_custom/hooks/modules/pointstore/disastr.php','sources_custom/hooks/systems/cron/disastr.php','sources_custom/hooks/systems/page_groupings/disastr.php','sources_custom/hooks/systems/notifications/got_disease.php') as $file) { require $root . '/' . $file; }
dl_check(is_subclass_of('Module_admin_disastr','Standard_crud_module'),'actual CRUD parent');
dl_check(is_subclass_of('Hook_notification_got_disease','Hook_Notification'),'actual notification parent');
dl_check((new Module_admin_disastr())->info()['version'] === 3,'module version');
dl_check(count((new Hook_addon_registry_disastr())->get_file_list()) === 15,'registry payloads');
dl_check(isset((new Hook_notification_got_disease())->list_handled_codes()['got_disease']),'notification codes');
foreach (array('Hook_pointstore_disastr','Hook_cron_disastr','Hook_page_groupings_disastr') as $class) { dl_check((new ReflectionClass($class))->isInstantiable(),'hook declaration'); }
echo json_encode(array('php'=>PHP_VERSION,'checks'=>$checks,'actual_core_parent_sources'=>true,'diagnostics'=>array(),'limits'=>'Declarations and metadata only. Named require_code/version/language adapters; no Core initialization, CMS bootstrap, installed templates or real effects.'),JSON_UNESCAPED_SLASHES) . "\n";
