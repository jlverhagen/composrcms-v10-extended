<?php
// Private fresh install only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W15_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !str_starts_with(basename($dir), 'points31-8'.PHP_MINOR_VERSION.'-') ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['shoutr','login','empty','first','second','both','one','zero','repeat'],true)) exit('isolation');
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
    if (!in_array($phase,['login','empty','first','second','both','one','zero','repeat'])) {
        early(!addon_installed($phase) && $registered($phase)===null,'pre');
        install_addon($phase.'-10.x.tar',null,true,true,$dir.'/'.$phase.'.tar');
        early($registered($phase)===$phase,'registration');
    } else {
        foreach (['shoutr'] as $id) {
            early(addon_installed($id) && $registered($id)===$id,$id);
        }


        require_code('chat');
        require_code('chat_shoutbox');
        require_code('users_inactive_occasionals');
        $admin=$db->query_select_value('f_members','id',['m_username'=>'W01Admin']);
        $room=$db->query_select_value('chat_rooms','MIN(id)',['is_im'=>0]);
        early(is_int($room),'room');
        if ($phase==='login') {
            create_session($admin,1);
        } else {
            early(get_member()===$admin,'session');
            $max=match($phase){'one'=>1,'zero'=>0,default=>5};
            $map=['param'=>strval($room),'max'=>strval($max),'cache'=>'0'];
            $block=fn()=>do_block('side_shoutbox',$map)->evaluate();
            $poll=fn()=>shoutbox_script(true,$room,$max)->evaluate();
            $rows=fn()=>$db->query_select('chat_messages',['id','member_id','the_message'],['room_id'=>$room,'system_message'=>0],'ORDER BY id');
            $n=match($phase){'empty'=>0,'first'=>1,default=>2};
            $old=$rows();
            early(count($old)===$n-(int)in_array($phase,['first','second']),'before');
            $views=match($phase){'first'=>[$block()],'second'=>[$poll()],default=>[$block(),$poll()]};
            $new=$rows();
            early(count($new)===$n && array_slice($new,0,count($old))===$old,'stored '.count($new));
            foreach ($new as $i=>$row) {
                early($row['member_id']===$admin && str_contains(get_translated_text($row['the_message']),'W15Chat'.$i),'author and text');
            }
            foreach ($views as $idx=>$html) {
                early(str_contains($html,'var sb_room_id='.$room.';'),'room script');
                if ($max>0 && $n>0) early(str_contains($html,'W01Admin'),'author '.$idx);
                early(str_contains($html,'W15Chat0')===($n>0 && $max>1),'first '.$idx);
                early(str_contains($html,'W15Chat1')===($n===2 && $max>0),'second '.$idx);
                if ($n===2 && $max>1) early(strpos($html,'W15Chat0')<strpos($html,'W15Chat1'),'order');
            }
        }
    }
    echo "\nPASS $phase ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e).' '.substr(preg_replace('/[^a-zA-Z0-9 _:.()-]/','',$e->getMessage()),0,80)."\n";
}
