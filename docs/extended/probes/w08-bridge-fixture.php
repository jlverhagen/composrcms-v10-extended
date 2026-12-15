<?php
// Private fresh install only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W03_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !str_starts_with(basename($dir), 'fresh-roles-8'.PHP_MINOR_VERSION.'-') ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['throw','retry','other'],true)) exit('isolation');
$probe = new mysqli('localhost','fixture','','fresh');
if ($probe->query('SELECT @@datadir,@@skip_networking')->fetch_row() !== [$dir.'/db/','1']) exit('database');
$probe->close();
chdir(__DIR__);
$FILE_BASE = __DIR__;
$RELATIVE_PATH = '';
$EXTERNAL_CALL = true;
ob_start();
require __DIR__.'/sources/global.php';
$db = $GLOBALS['SITE_DB'];
foreach ([$db,$GLOBALS['FORUM_DB']] as $conn) {
    $info = $conn->query('SELECT DATABASE() AS dbname, @@datadir AS basepath')[0];
    if ($info['dbname'] !== 'fresh' || $info['basepath'] !== $dir.'/db/' || $conn->get_table_prefix() !== 'cms_') exit('database');
}

if (!$GLOBALS['FORUM_DRIVER']->is_super_admin(get_member()) || $GLOBALS['FORUM_DRIVER']->get_username(get_member())!=='W01Admin') exit('admin');
function w08($ok,$label) {
    if (!$ok) throw new RuntimeException($label);
}
error_reporting(E_ALL);
set_error_handler(static function ($n,$s,$f,$l) {
    if (error_reporting() & $n) throw new ErrorException($s,0,$n,$f,$l);
    return false;
});
try {
    require_code('failure');
    set_throw_errors();
    require_code('notifications');
    $GLOBALS['NOTIFICATIONS_ON'] = false;
    require_code('misc_scripts');
    $hook = $phase==='other' ? 'w08_other' : 'w08_throw';
    w08(get_param_string('limit_hook','')===$hook && !$GLOBALS['DEV_MODE'] && empty($GLOBALS['SITE_INFO']['custom_share_domain']),'limit');
    $log = __DIR__.'/data_custom/cron_log.txt';
    if ($phase==='throw') {
        w08(!file_exists($log) && is_null(get_value_newer_than('last_cron_finished',0,true)),'fresh');
        touch($log);
    }
    $caught = false;
    try {
        cron_bridge_script(__DIR__.'/data/cron_bridge.php');
    } catch (RuntimeException $e) {
        if ($phase!=='throw' || $e->getMessage()!=='W08 expected exception') throw $e;
        $caught = true;
    }
    $lock = get_value_newer_than('cron_currently_running__w08_throw',time()-18000,true);
    $done = get_value_newer_than('last_cron_finished',0,true);
    $calls = get_value_newer_than('w08_calls',0,true);
    $other = get_value_newer_than('w08_other_runs',0,true);
    w08($caught===($phase==='throw') && $calls==='1' && $lock==='1','throw state');
    w08($other===($phase==='other'?'1':null) && is_null(get_value_newer_than('cron_currently_running__w08_other',0,true)),'other state');
    w08($done===($phase==='throw'?null:'-'),'completion state');
    echo "\nPASS $phase ".PHP_VERSION." lock=$lock calls=$calls caught=".(int)$caught." finished=".(int)isset($done)." other=".(int)$other."\n";
} catch (Throwable $e) {
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e).' '.substr(preg_replace('/[^a-zA-Z0-9 _:.()-]/','',$e->getMessage()),0,80)."\n";
}
