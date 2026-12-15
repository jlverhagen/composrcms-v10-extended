<?php
// Private fresh install only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W15_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !str_starts_with(basename($dir), 'nativeprofile31-8'.PHP_MINOR_VERSION.'-') ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['installprofile_generator','cold','warm','inspect'],true)) exit('isolation');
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
    if (!in_array($phase,['cold','warm','inspect'])) {
        early(!addon_installed($phase) && $registered($phase)===null,'pre');
        install_addon($phase.'-10.x.tar',null,true,true,$dir.'/'.$phase.'.tar');
        early($registered($phase)===$phase,'registration');
    } else {
        early(addon_installed('installprofile_generator'),'installed');
        foreach (['zones','zones2','comcode_compiler','config2','tar','site'] as $dep) require_code($dep);
        if ($phase==='cold') {
            set_option('forum_posts_per_page','37');
            $page=get_custom_file_base().'/pages/comcode_custom/'.get_site_default_lang().'/start.txt';
            if (is_file($page)) early(copy($page,$dir.'/original-start.txt'),'backup');
            early(file_put_contents($page,'[block max="7"]main_news[/block]')>0,'page');
        }
        if ($phase==='inspect') {
            early(!HHVM && ($GLOBALS['SITE_INFO']['prefer_direct_code_call'] ?? '0')!=='1','parse only');
            $methods=['info','get_addon_list','field_defaults','default_blocks','block_options','install_code'];
            $bits=extract_module_functions($dir.'/generated.php',$methods);
            foreach ($methods as $i=>$method) early(is_string($bits[$i]),$method);
            early(str_contains($bits[0],'My Custom installprofile'),'title');
            early(str_contains($bits[1],'installprofile_generator'),'addon');
            early(str_contains($bits[2],'guest_zone_access'),'settings');
            early(str_contains($bits[3],'main_news') && str_contains($bits[4],'"max"=>"7"'),'blocks');
            early(str_contains($bits[5],'set_option("forum_posts_per_page", "37")'),'option');
            early(!str_contains($bits[5],'set_option("site_closed"'),'closed excluded');
        } else {
            require __DIR__.'/adminzone/pages/minimodules_custom/installprofile_generator.php';
            early(false,'missing exit');
        }
    }
    echo "\nPASS $phase ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e).' '.substr(preg_replace('/[^a-zA-Z0-9 _:.()-]/','',$e->getMessage()),0,80)."\n";
}
