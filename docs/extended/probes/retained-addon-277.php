<?php
// Private fresh install only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W15_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !str_starts_with(basename($dir), 'points31-8'.PHP_MINOR_VERSION.'-') ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['prepare','baseline','dry','apply','repeat','direct','custom','retry','install','verify'],true)) exit('isolation');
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
    $file='sources/tickets.php';
    $reg='sources/hooks/systems/addon_registry/tickets.php';
    $archive='imports/addons/tickets.tar';
    $old=file_get_contents($dir.'/old.php');
    $target=file_get_contents($dir.'/target.php');
    $registered=fn()=>$db->query_select_value_if_there('addons','addon_name',['addon_name'=>'tickets'])!==null;
    $read=function($path) {
        $t=tar_open($path,'rb');
        $a=[];
        foreach(tar_get_directory($t) as $m) $a[$m['path']]=tar_get_file($t,$m['path']);
        tar_close($t);
        return $a;
    };
    if ($phase==='prepare') {
        early($registered() && is_file($file) && is_file($reg) && !file_exists($archive),'installed');
        early(file_get_contents($file)===$target && $old!==$target,'source');
        file_put_contents($file,$old);
        $i=read_addon_info('tickets');
        create_addon('tickets.tar',$i['files'],'tickets',implode(',',$i['incompatibilities']),implode(',',$i['dependencies']),$i['author'],$i['organisation'],$i['version'],$i['category'],implode("\n",$i['copyright_attribution']),$i['licence'],$i['description'],'imports/addons');
        early($read($archive)[$file]['data']===$old,'archived');
        copy($archive,$dir.'/original.tar');
        uninstall_addon('tickets');
        early(!is_file($file)&&!is_file($reg)&&!$registered(),'uninstalled');
    } elseif ($phase==='install') {
        early(!$registered()&&!is_file($file),'still absent');
        install_addon('tickets.tar');
    } elseif ($phase==='verify') {
        early($registered()&&addon_installed('tickets')&&is_file($reg)&&file_get_contents($file)===$target,'reinstalled');
        require_code('tickets');
        early(function_exists('get_ticket_forum_id'),'loaded');
        $id=get_ticket_forum_id(null,null,false,true);
        early(is_int($id) && get_ticket_forum_id(null,null,false,true)===$id,'forum cache');
    } else {
        $src=file_get_contents($dir.'/'.($phase==='baseline'?'baseline':'candidate').'.php');
        $start=strpos($src,'// Find addons to extract');
        $end=strpos($src,'// Do extraction within iframe',$start);
        early($start!==false && $end!==false,'source anchors');
        if ($phase!=='baseline') require_once $dir.'/candidate.php';
        $upgrade_resource=tar_open($dir.($phase==='direct'?'/next.tar':'/upgrade.tar'),'rb');
        $directory=tar_get_directory($upgrade_resource);
        $popup_simple_extract=$phase!=='direct';
        $dry_run=$phase==='dry';
        $data=['todo'=>[]];
        if ($phase!=='direct') early(count($directory)===6265,'full package');
        $prior=hash_file('sha256',$archive);
        eval(substr($src,$start,$end-$start));
        early(!$registered()&&!is_file($file)&&!is_file($reg)&&!in_array($file,array_column($data['todo'],0),true)&&!in_array($reg,array_column($data['todo'],0),true),'no live writes');
        $a=$read($archive);
        if (in_array($phase,['baseline','dry','repeat','custom'],true)) early(hash_file('sha256',$archive)===$prior,'stable');
        if ($phase==='baseline'||$phase==='dry') early($a[$file]['data']===$old,'stale');
        elseif ($phase==='custom'||$phase==='direct') early($a[$file]['data']==="version=local\n",'custom retained');
        else {
            early($a[$file]['data']===$target,'repaired');
            $b=$read($dir.'/original.tar');
            unset($a[$file],$b[$file]);
            early($a===$b,'preserve other entries');
        }
    }
    echo "\nPASS ".$phase." ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e).' '.substr(preg_replace('/[^a-zA-Z0-9 _:.()-]/','',$e->getMessage()),0,120)."\n";
}
