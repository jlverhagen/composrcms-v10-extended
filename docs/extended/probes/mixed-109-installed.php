<?php
// Private fresh install only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W15_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !str_starts_with(basename($dir), 'points31-8'.PHP_MINOR_VERSION.'-') ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['browser_detect','calculatr','columns','comcode_flip_tag','unslider','seed','firefox','chrome','absent','again','session'],true)) exit('isolation');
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
    if (!in_array($phase,['seed','firefox','chrome','absent','again','session'])) {
        early(!addon_installed($phase) && $registered($phase)===null,'pre');
        install_addon($phase.'-10.x.tar',null,true,true,$dir.'/'.$phase.'.tar');
        early($registered($phase)===$phase,'registration');
    } else {
        foreach (['browser_detect','calculatr','columns','comcode_flip_tag','unslider'] as $id) {
            early(addon_installed($id) && $registered($id)===$id,$id);
        }


        $page='w15combined';
        $file=__DIR__.'/pages/comcode_custom/EN/'.$page.'.txt';
        $admin=$db->query_select_value('f_members','id',['m_username'=>'W01Admin']);
        if ($phase==='seed') {
            early(!file_exists($file),'fresh');
            $text=<<<'COMCODE'
[title]W15Combined[/title]

[surround="column_wrapper_2"]
W15Column café & marker

[flip="W15Front" final_color="88AAFF" speed="100"]W15Back[/flip]
[/surround]

[block cache="0" message="W15Product xxx" equation="this.Amount*this.Quantity" Amount="Amount" Quantity="Quantity"]main_calculator[/block]

[block cache="0" pages="slide3,slide1" width="640" slider_id="w15slider"]main_unslider[/block]

[block cache="0" firefox_needed="999" chrome_needed="999"]browser_upgrade_suggest[/block]
COMCODE;
            early(file_put_contents($file,$text)===strlen($text),'write');
            $db->query_insert('comcode_pages',['the_page'=>$page,'the_zone'=>'','p_parent_page'=>'','p_order'=>1,'p_add_date'=>time(),'p_edit_date'=>null,'p_submitter'=>$admin,'p_validated'=>1,'p_show_as_edit'=>0]);
        } elseif ($phase==='session') {
            require_code('users_inactive_occasionals');
            create_session($admin,1);
        } else {
            early(is_guest() && get_option('is_on_comcode_page_cache')==='1','guest cache');
            $where=['the_page'=>$page,'the_zone'=>''];
            $count=fn()=>$db->query_select_value('cached_comcode_pages','COUNT(*)',$where);
            early($count()===($phase==='firefox'?0:1),'before');
            $html=request_page($page,true,'',null,true)->evaluate();
            early($count()===1,'cached');
            foreach (['column_wrapper_2','W15Column','W15Front','W15Back','flipbox_','W15Product','this.amount*this.quantity','w15slider','shop.jpg','sunset.jpg'] as $marker) {
                early(str_contains($html,$marker),$marker);
            }
            early(strpos($html,'shop.jpg')<strpos($html,'sunset.jpg'),'order');
            early(str_contains($html,'old version of Mozilla Firefox')===in_array($phase,['firefox','again']),'firefox');
            early(str_contains($html,'old version of Google Chrome')===($phase==='chrome'),'chrome');
            foreach (['columns','jquery_flip','unslider','checking'] as $js) early(isset($GLOBALS['JAVASCRIPTS'][$js]),$js);
            foreach (['columns','flip','unslider'] as $css) early(isset($GLOBALS['CSSS'][$css]),$css);
        }
    }
    echo "\nPASS $phase ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e).' '.substr(preg_replace('/[^a-zA-Z0-9 _:.()-]/','',$e->getMessage()),0,80)."\n";
}
