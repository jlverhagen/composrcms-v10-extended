<?php
// Private fresh install only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W15_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !str_starts_with(basename($dir), 'unslider229-8'.PHP_MINOR_VERSION.'-') ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['unslider','stock'],true)) exit('isolation');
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
    require_code('config2');
    if (get_option('site_closed')!=='1') set_option('site_closed','1');
    early(get_option('site_closed')==='1','closed');
    foreach (['files','files2','abstract_file_manager','addons','addons2'] as $code) require_code($code);
    require_lang('addons');
    $registered = fn($id) => $db->query_select_value_if_there('addons','addon_name',['addon_name'=>$id]);
    if ($phase==='unslider') {
        early(!addon_installed($phase) && $registered($phase)===null,'pre');
        install_addon($phase.'-10.x.tar',null,true,true,$dir.'/'.$phase.'.tar');
        early($registered($phase)===$phase,'registration');
    } else {
        require_code('site');
        early(addon_installed('unslider'),'registered');
        $GLOBALS['MEMBER_CACHED']=2;
        $html=do_block('main_unslider',['pages'=>'slide1,slide2,slide3,slide4,slide5,slide6','cache'=>'0'])->evaluate();
        $doc=new DOMDocument();
        early(@$doc->loadHTML($html,LIBXML_NONET),'parse slides');
        $slides=(new DOMXPath($doc))->query('//div[@id="unslider"]/ul/li');
        early($slides->length===6 && substr_count($html,'class="comcode_page"')===6,'six slides');
        early(!preg_match('~<(iframe|object|embed)\\b|(?:src|href)=["\\x27](?:https?:)?//(?!fresh\\.invalid/)~i',$html),'local sample');
        early(str_contains($html,'sunset') && str_contains($html,'wood'),'bundled backgrounds');
    }
    echo "PASS $phase ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo "FAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e).' '.substr(preg_replace('/[^a-zA-Z0-9 _:.()-]/','',$e->getMessage()),0,120)."\n";
}
