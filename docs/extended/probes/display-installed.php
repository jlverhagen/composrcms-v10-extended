<?php
// Private fresh install only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W15_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !str_starts_with(basename($dir), 'display31-8'.PHP_MINOR_VERSION.'-') ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['content_read_tracking','less','sortable_tables','cold','warm'],true)) exit('isolation');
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
        foreach (['content_read_tracking','less','sortable_tables'] as $id) {
            early(addon_installed($id) && $registered($id)===$id,$id);
        }
        require_code('hooks/systems/symbols/MARK_READ');
        require_code('hooks/systems/symbols/HAS_READ');
        $mark=new Hook_symbol_MARK_READ();
        $has=new Hook_symbol_HAS_READ();
        $key=['fixture','W15Read'];
        $guest=get_member();
        $count=fn()=>$db->query_select_value('content_read','COUNT(*)');
        early(is_guest($guest) && $has->run($key)==='1' && $mark->run($key)==='','guest');
        early($count()==($phase==='cold'?0:1),'guest rows');
        try {
            $GLOBALS['MEMBER_CACHED']=990001;
            early($has->run($key)===($phase==='cold'?'0':'1'),'persist');
            $mark->run($key);
            $mark->run($key);
            early($count()==1 && $has->run($key)==='1','duplicate');
            $GLOBALS['MEMBER_CACHED']=990002;
            early($has->run($key)==='0' && $has->run(['fixture','W15Read','5','1'])==='1','separation');
        } finally {
            $GLOBALS['MEMBER_CACHED']=$guest;
        }
        $csv=__DIR__.'/uploads/website_specific/w15.csv';
        $cache=$dir.'/css-cache';
        if ($phase==='cold') {
            mkdir($cache);
            file_put_contents($dir.'/variables.less',"@size: 7px;\n");
            file_put_contents($csv,"Name,Qty\n\"Maple, Red\",42\n\nPine\nOak,17,Ignored\n");
        }
        require_code('ILess/Autoloader');
        ILess_Autoloader::register();
        $less=new ILess_Parser(['import_dirs'=>[$dir]],new ILess_Cache_FileSystem(['cache_dir'=>$cache]));
        $less->parseString('@import "variables.less"; .tree {width:(@size * 3); .leaf {color:lighten(#000,100%);}}');
        $css=$less->getCSS();
        early(str_contains($css,'21px') && str_contains($css,'.tree .leaf') && str_contains($css,'#fff'),'css '.$css);
        if ($phase==='cold') file_put_contents($dir.'/expected.css',$css);
        early(file_get_contents($dir.'/expected.css')===$css,'repeat');
        require_code('blocks/main_sortable_table');
        $block=new Block_main_sortable_table();
        $html=$block->run(['param'=>'w15.csv'])->evaluate();
        foreach (['Maple, Red','Oak','Pine','42'] as $word) early(str_contains($html,$word),$word);
        early(!str_contains($html,'Ignored'),'extra');
        $html=$block->run(['param'=>'cms_content_read'])->evaluate();
        early(str_contains($html,'W15Read'),'database');
    }
    echo "\nPASS $phase ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e).' '.substr(preg_replace('/[^a-zA-Z0-9 _:.()-]/','',$e->getMessage()),0,80)."\n";
}
