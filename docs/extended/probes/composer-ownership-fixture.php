<?php
// Private fresh install only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W15_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !str_starts_with(basename($dir), 'ownership31-8'.PHP_MINOR_VERSION.'-') ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['install','remove','after'],true)) exit('isolation');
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


function early($ok,$label) {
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
    early(get_option('site_closed')==='1','closed');
    foreach (['files','files2','abstract_file_manager','addons','addons2'] as $code) require_code($code);
    require_lang('addons');
    $registered = fn($id) => $db->query_select_value_if_there('addons','addon_name',['addon_name'=>$id]);
    $manifest=__DIR__.'/composer.json';
    $owned=$dir.'/synthetic.json';
    early(file_get_contents($owned)==='{"name":"w15/private-fixture"}','fixture');
    early(file_get_contents(__DIR__.'/composer.lock')==='{}','lock');
    if ($phase==='install') {
        early($registered('composer')===null && !addon_installed('composer'),'empty');
        early(file_get_contents($manifest)===file_get_contents($owned),'before');
        install_addon('composer-10.x.tar',null,true,true,$dir.'/composer.tar');
        early($registered('composer')==='composer','registration');
    } elseif ($phase==='remove') {
        early(addon_installed('composer') && $registered('composer')==='composer','present');
        early(file_get_contents($manifest)==='{"name":"w15/private-edited"}','edited');
        early(!in_array('composer.json',addon_info_for_removal('composer')['files'],true),'preview');
        early(($GLOBALS['w15_owned']??0)===1,'startup');
        uninstall_addon('composer');
    } else {
        early(!addon_installed('composer') && $registered('composer')===null,'gone');
        early(!isset($GLOBALS['w15_owned']),'inactive');
    }
    echo "\nPASS $phase ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e).' '.substr(preg_replace('/[^a-zA-Z0-9 _:.()-]/','',$e->getMessage()),0,80)."\n";
}
