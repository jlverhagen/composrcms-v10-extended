<?php
// Private fresh install only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W15_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !str_starts_with(basename($dir), 'mail31-8'.PHP_MINOR_VERSION.'-') ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['cloudinary','better_mail','disabled','html','mixed','external','banned'],true)) exit('isolation');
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
    if (error_reporting() & $n) {
        file_put_contents(dirname(__DIR__).'/diagnostics',basename($f).':'.$l.' '.$s."\n",FILE_APPEND);
        throw new ErrorException($s,0,$n,$f,$l);
    }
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
    if (!in_array($phase,['disabled','html','mixed','external','banned'])) {
        early(!addon_installed($phase) && $registered($phase)===null,'pre');
        install_addon($phase.'-10.x.tar',null,true,true,$dir.'/'.$phase.'.tar');
        early($registered($phase)===$phase,'registration');
    } else {
        foreach (['cloudinary','better_mail'] as $id) {
            early(addon_installed($id) && $registered($id)===$id,$id);
        }
        require_code('hooks/systems/cdn_transfer/cloudinary');
        early(!(new Hook_cdn_transfer_cloudinary())->is_enabled(),'cloud');
        require_code('config2');
        require_code('mail');
        early(function_exists('non_overridden__mail_wrap'),'override');
        early(empty($GLOBALS['SITE_INFO']['redirect_email_output']),'redirect');
        foreach (['use'=>'1','host'=>'127.0.0.1','port'=>'25252','username'=>'','password'=>''] as $key=>$value) {
            set_option('smtp_sockets_'.$key,$value);
        }
        early(get_option('smtp_sockets_host')==='127.0.0.1' && get_option('smtp_sockets_port')==='25252','host');
        $GLOBALS['SITE_INFO']['no_email_output']=$phase==='disabled'?'1':'0';
        $to='recipient@fresh.invalid';
        if ($phase==='banned') {
            $id=$db->query_select_value('f_members','id',['m_username'=>'W01Admin','m_is_perm_banned'=>0]);
            $old=$db->query_select_value('f_members','m_email_address',['id'=>$id]);
            $to='member@fresh.invalid';
            $db->query_update('f_members',['m_is_perm_banned'=>1,'m_email_address'=>$to],['id'=>$id]);
            early($GLOBALS['FORUM_DRIVER']->is_banned($id),'ban');
        }
        if ($phase==='external') early($GLOBALS['FORUM_DRIVER']->get_member_from_email_address($to)===null,'nonmember');
        $attachment=null;
        if ($phase==='mixed') {
            $path=$dir.'/fixture.txt';
            early(!file_exists($path),'unique');
            file_put_contents($path,"W15 attachment\n");
            $attachment=[$path=>'mail.txt'];
            foreach ([0,8192,8193,8194] as $size) {
                $extra=$dir.'/file'.$size.'.txt';
                early(!file_exists($extra),'fixture');
                file_put_contents($extra,str_repeat('X',$size));
                $attachment[$extra]='file'.$size.'.txt';
            }
        }
        $ok=mail_wrap('W15 '.$phase.' café',$phase==='html'?'<b>W15Body</b>':'[b]W15Body[/b]',[$to],['W15 Recipient'],
            'sender@fresh.invalid','W15 Sender',in_array($phase,['external','banned'])?3:1,$attachment,true,
            in_html:$phase==='html',bypass_queue:true,extra_cc_addresses:['cc@fresh.invalid'],
            extra_bcc_addresses:['bcc@fresh.invalid'],require_recipient_valid_since:1700000000);
        if ($phase==='banned') $db->query_update('f_members',['m_is_perm_banned'=>0,'m_email_address'=>$old],['id'=>$id]);
        if (!$ok && $phase!=='disabled') {
            foreach (($GLOBALS['ATTACHED_MESSAGES_RAW']??[]) as $row) {
                if (is_array($row) && isset($row[0]) && !is_array($row[0])) echo "\nSMTP ".(is_object($row[0])?$row[0]->evaluate():$row[0])."\n";
            }
        }
        early($ok===($phase!=='disabled'),'result');
        if ($phase==='mixed') early(file_get_contents($path)==="W15 attachment\n",'attachment');
    }
    echo "\nPASS $phase ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e).' '.substr(preg_replace('/[^a-zA-Z0-9 _:.()-]/','',$e->getMessage()),0,80)."\n";
}
