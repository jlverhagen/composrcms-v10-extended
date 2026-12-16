<?php
// Private fresh install only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W15_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !preg_match('/^points31-8'.PHP_MINOR_VERSION.'-legacyreplay[a-z]*$/D', basename($dir)) ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['remove','first','upgrade','install','verify'],true)) exit('isolation');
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
    require_lang('upgrade');
    foreach (['tar','zones','global3','form_templates','caches'] as $code) require_code($code);
    $GLOBALS['AFM_FTP_CONN']=false;
    $GLOBALS['SITE_INFO']['prefer_direct_code_call']='0';
    $names=['installer','recommend','failover','supermember_directory','tickets'];
    $name=$_SERVER['ADDON_TEST']??'';
    early(in_array($name,$names,true),'name');
    $registered=fn($n)=>$db->query_select_value_if_there('addons','addon_name',['addon_name'=>$n])!==null;
    $fixture_registry=fn($n)=>'sources/hooks/systems/addon_registry/'.$n.'.php';
    if ($phase==='remove') {
        early($registered($name)&&is_file($fixture_registry($name)),'present '.$name);
        uninstall_addon($name);
        early(!$registered($name)&&!is_file($fixture_registry($name)),'removed '.$name);
    } elseif ($phase==='upgrade'||$phase==='first') {
        $src=file_get_contents('sources/upgrade.php');
        early(hash('sha256',$src)===hash_file('sha256',$dir.($phase==='first'?'/baseline.php':'/candidate.php')),'running revision');
        require_once 'sources/upgrade.php';
        $start=strpos($src,'// Find addons to extract');
        $end=strpos($src,'// Do extraction within iframe',$start);
        early($start!==false && $end!==false,'anchors');
        $upgrade_resource=tar_open($dir.'/upgrade.tar','rb');
        $directory=tar_get_directory($upgrade_resource);
        early(count($directory)===6265,'full package');
        $popup_simple_extract=$phase!=='first';
        $dry_run=false;
        $data=['todo'=>[]];
        eval(substr($src,$start,$end-$start));
        foreach ($names as $n) {
            early(!$registered($n)&&!is_file($fixture_registry($n))&&!in_array($fixture_registry($n),array_column($data['todo'],0),true),'still absent '.$n);
        }
        early(!is_file('collaboration/pages/modules/supermembers.php'),'no live module');
    } elseif ($phase==='install') {
        early(!$registered($name),'absent');
        install_addon($name.'.tar');
    } else {
        foreach ($names as $n) early($registered($n)&&addon_installed($n),'registration '.$n);
        early(is_file('collaboration/pages/modules/supermembers.php'),'module');
        early($db->query_select_value_if_there('modules','module_the_name',['module_the_name'=>'supermembers'])==='supermembers','module registered');
    }
    echo "\nPASS ".$phase." ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e).' '.substr(preg_replace('/[^a-zA-Z0-9 _:.()-]/','',$e->getMessage()),0,120)."\n";
}
