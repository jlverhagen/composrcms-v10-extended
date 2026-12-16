<?php
// Private fresh install only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W15_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !str_starts_with(basename($dir), 'points31-8'.PHP_MINOR_VERSION.'-') ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['pointstore_to_main','seed','catalogue','prior','zero','restore','repeat'],true)) exit('isolation');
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
    if (!in_array($phase,['seed','catalogue','prior','zero','restore','repeat'])) {
        early(!addon_installed($phase) && $registered($phase)===null,'pre');
        install_addon($phase.'-10.x.tar',null,true,true,$dir.'/'.$phase.'.tar');
        early($registered($phase)===$phase,'registration');
    } else {
        foreach (['pointstore_to_main'] as $id) {
            early(addon_installed($id) && $registered($id)===$id,$id);
        }

        require_code('ecommerce');
        require_code('config2');
        $member=$db->query_select_value('f_members','id',['m_username'=>'W01Admin']);
        $path=$dir.'/catalogue.json';
        if ($phase==='seed') {
            early(!file_exists($path),'fresh');
            set_option('points_per_currency_unit','10');
            $ids=[];
            foreach (['c','p'] as $prefix) {
                $table=$prefix==='c'?'pstore_customs':'pstore_permissions';
                foreach ([[1,25],[0,25],[1,0]] as $i=>[$enabled,$cost]) {
                    $row=$prefix==='c'?['c_one_per_member'=>1]:['p_hours'=>null,'p_type'=>'member_zone_access','p_zone'=>'w15dummy','p_page'=>'','p_module'=>'','p_privilege'=>'','p_category'=>''];
                    $row[$prefix.'_enabled']=$enabled;
                    $row[$prefix.'_cost']=$cost;
                    $row+=insert_lang($prefix.'_title','W15Title'.$prefix.$i,2);
                    $row+=insert_lang_comcode($prefix.'_description','W15Description'.$prefix.$i,2);
                    $row+=insert_lang($prefix.'_mail_subject','',2);
                    $row+=insert_lang($prefix.'_mail_body','',2);
                    $ids[$prefix][]=$db->query_insert($table,$row,true);
                }
            }
            file_put_contents($path,json_encode($ids));
        } else {
            $ids=json_decode(file_get_contents($path),true);
            foreach (['custom'=>'c','permission'=>'p'] as $name=>$prefix) {
                require_code('hooks/systems/ecommerce/'.$name);
                $class='Hook_ecommerce_'.$name;
                $hook=new $class();
                $items=$hook->get_products();
                $keys=array_map(fn($id)=>strtoupper($name).'_'.$id,$ids[$prefix]);
                [$key,$disabled,$free]=$keys;
                early(!isset($items[$disabled]) && !isset($items[$free]),'filters');
                if ($phase==='zero') {
                    early(get_option('points_per_currency_unit')==='0' && !$items,'zero conversion');
                } else {
                    early(isset($items[$key]),'listed '.$name);
                    $row=$items[$key];
                    early($row[0]===PRODUCT_PURCHASE_WIZARD && floatval($row[1])===2.5 && $row[4]==='W15Title'.$prefix.'0' && $row[5]===get_option('currency'),'metadata');
                }
                early(str_contains($hook->get_message($key)->evaluate(),'W15Description'.$prefix.'0'),'description');
                early($hook->is_available($disabled,$member)===ECOMMERCE_PRODUCT_DISABLED,'disabled');
                early($hook->is_available($key,$GLOBALS['FORUM_DRIVER']->get_guest_id())===ECOMMERCE_PRODUCT_NO_GUESTS,'guest');
                $owned=$prefix==='c' && $phase!=='catalogue';
                early($hook->is_available($key,$member)===($owned?ECOMMERCE_PRODUCT_ALREADY_HAS:ECOMMERCE_PRODUCT_AVAILABLE),'availability '.$name);
            }
            if ($phase==='catalogue') {
                $db->query_insert('sales',['date_and_time'=>time(),'memberid'=>$member,'purchasetype'=>'PURCHASE_CUSTOM_PRODUCT','details'=>'W15Titlec0','details2'=>strval($ids['c'][0])]);
            }
            if ($phase==='prior') set_option('points_per_currency_unit','0');
            if ($phase==='zero') set_option('points_per_currency_unit','10');
        }
    }
    echo "\nPASS $phase ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e).' '.substr(preg_replace('/[^a-zA-Z0-9 _:.()-]/','',$e->getMessage()),0,80)."\n";
}
