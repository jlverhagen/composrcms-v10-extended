<?php
// Private fresh install only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W15_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !str_starts_with(basename($dir), 'bill31-8'.PHP_MINOR_VERSION.'-') ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['community_billboard','composer','cold','warm','zero','negative','expiry'],true)) exit('isolation');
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
    if (!in_array($phase,['cold','warm','zero','negative','expiry'])) {
        early(!addon_installed($phase) && $registered($phase)===null,'pre');
        install_addon($phase.'-10.x.tar',null,true,true,$dir.'/'.$phase.'.tar');
        early($registered($phase)===$phase,'registration');
    } else {
        foreach (['community_billboard','composer'] as $id) {
            early(addon_installed($id) && $registered($id)===$id,$id);
        }
        early(addon_installed('pointstore') && $db->table_exists('community_billboard'),'schema');
        early(class_exists('Hook_startup_composer',false),'startup');
        early(json_decode(file_get_contents(__DIR__.'/composer.json'),true,512,JSON_THROW_ON_ERROR)===[],'manifest');
        if ($phase==='cold') {
            early(!is_file(__DIR__.'/vendor/autoload.php') && !class_exists('W15LoaderProbe'),'missing');
        } else {
            early(($GLOBALS['w15_loader_calls']??0)===1,'loader calls');
            early(W15LoaderProbe::value()===PHP_VERSION,'autoload');
        }
        require_code('community_billboard');
        require_code('hooks/systems/symbols/COMMUNITY_BILLBOARD');
        require_code('hooks/modules/pointstore/community_billboard');
        require_code('form_templates');
        require_code('points');
        require_lang('pointstore');
        $shop=new Hook_pointstore_community_billboard();
        $shop->init();
        $symbol=new Hook_symbol_COMMUNITY_BILLBOARD();
        $rows=fn()=>$db->query_select('community_billboard',['*'],null,'ORDER BY id');
        early(get_option('system_community_billboard')==='','fallback');
        early(count($shop->info())===1,'store');
        if ($phase==='cold') {
            early($rows()===[] && $symbol->run([])==='','empty');
            $id=add_community_billboard_message('PrivateBillboard',2,'fixture',0);
            early(count($rows())===1 && $symbol->run([])==='','pending');
            choose_community_billboard_message($id);
            early(str_contains($symbol->run([]),'PrivateBillboard'),'chosen');
        } elseif ($phase==='warm') {
            early(str_contains($symbol->run([]),'PrivateBillboard'),'reload');
            edit_community_billboard_message($rows()[0]['id'],'EditedBillboard','fixture',1);
            early(str_contains($symbol->run([]),'EditedBillboard'),'edit');
            add_community_billboard_message('QueuedBillboard',1,'fixture',0);
            $list=create_selection_list_community_billboard_messages()->evaluate();
            early(str_contains($list,'EditedBillboard') && str_contains($list,'QueuedBillboard'),'list');
        } elseif ($phase==='expiry') {
            $before=$rows();
            early(count($before)===2 && $before[1]['activation_time']===null,'queue');
            $db->query_update('community_billboard',['activation_time'=>time()-259200],['id'=>$before[0]['id']]);
            persistent_cache_delete('COMMUNITY_BILLBOARD');
            early($symbol->run([])==='','expired');
            choose_community_billboard_message($before[1]['id']);
            early(str_contains($symbol->run([]),'QueuedBillboard'),'next');
        } else {
            $before=$rows();
            $points=available_points(get_member());
            early(post_param_integer('days')===($phase==='zero'?0:-1),'duration');
            foreach (['__community_billboard','___community_billboard'] as $method) {
                $html=$shop->$method()->evaluate();
                early(str_contains($html,'positive number of days'),'guard');
                early($rows()===$before && available_points(get_member())===$points,'unchanged');
            }
        }
    }
    echo "\nPASS $phase ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e).' '.substr(preg_replace('/[^a-zA-Z0-9 _:.()-]/','',$e->getMessage()),0,80)."\n";
}
