<?php
// Private fresh install only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W15_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !str_starts_with(basename($dir), 'pair31-8'.PHP_MINOR_VERSION.'-') ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['addon_publish','alternate_emoticons','cold','warm'],true)) exit('isolation');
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
    if (!in_array($phase,['cold','warm'])) {
        early(!addon_installed($phase) && $registered($phase)===null,'pre');
        install_addon($phase.'-10.x.tar',null,true,true,$dir.'/'.$phase.'.tar');
        early($registered($phase)===$phase,'registration');
    } else {
        foreach (['addon_publish','alternate_emoticons'] as $id) {
            early(addon_installed($id) && $registered($id)===$id,$id);
        }
        require_code('addon_publish');
        require_code('hooks/systems/page_groupings/addon_publish');
        $pages=(new Hook_page_groupings_addon_publish())->run();
        $links=array_map(fn($row)=>$row[2][0],$pages);
        foreach (['build_addons','publish_addons_as_downloads'] as $page) early(in_array($page,$links,true),$page);
        $cats=find_addon_category_list();
        foreach (['Development','Graphical'] as $cat) early(in_array($cat,$cats,true),$cat);
        $hook=new Hook_addon_registry_alternate_emoticons();
        $desc=generate_addon_description(['description'=>$hook->get_description(),'dependencies'=>['fixture'],
            'incompatibilities'=>[],'licence'=>$hook->get_licence(),'copyright_attribution'=>[$hook->get_author()]]);
        foreach (['fixture','Philip Withnall','Licence'] as $part) early(str_contains($desc,$part),$part);
        require_code('themes');
        $images=0;
        foreach ($hook->get_file_list() as $path) {
            if (!str_starts_with($path,'themes/')) continue;
            $id='cns_emoticons/'.pathinfo($path,PATHINFO_FILENAME);
            $resolved=find_theme_image($id,false,true,'default','EN');
            early($resolved===$path,$id.' '.$resolved);
            $img=imagecreatefromstring(file_get_contents(__DIR__.'/'.$path));
            early($img instanceof GdImage && imagesx($img)>0 && imagesy($img)>0,$id);
            ++$images;
        }
        early($images===26,'images');
    }
    echo "\nPASS $phase ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e).' '.substr(preg_replace('/[^a-zA-Z0-9 _:.()-]/','',$e->getMessage()),0,80)."\n";
}
