<?php
// Private fresh install only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W03_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !str_starts_with(basename($dir), 'fresh-roles-8'.PHP_MINOR_VERSION.'-') ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/sh '.$dir.'/capture' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['compose','banned','queue','fail','retry','idle','disabled'],true)) exit('isolation');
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

if (!$GLOBALS['FORUM_DRIVER']->is_super_admin(get_member()) || $GLOBALS['FORUM_DRIVER']->get_username(get_member())!=='W01Admin') exit('admin');
function w09($ok,$label) {
    if (!$ok) throw new RuntimeException($label);
}
error_reporting(E_ALL);
$expected = 0;
set_error_handler(static function ($n,$s,$f,$l) use ($phase,&$expected) {
    if ($phase==='fail' && $n===E_WARNING && basename($f)==='mail.php' && str_contains($s,'Sendmail exited with') && $GLOBALS['SUPPRESS_ERROR_DEATH'] && !$expected) {
        $expected++;
        return composr_error_handler($n,$s,$f,$l);
    }
    if (error_reporting() & $n) throw new ErrorException($s,0,$n,$f,$l);
    return false;
});
try {
    require_code('failure');
    set_throw_errors();
    require_code('notifications');
    $GLOBALS['NOTIFICATIONS_ON'] = false;
    require_code('mail');
    require_code('config2');
    require_code('files2');
    require_code('hooks/systems/cron/mail_queue');
    $to = ['recipient@fresh.invalid'];
    $name = ['W09 Local'];
    $from = 'sender@fresh.invalid';
    $rows = static fn() => $db->query_select('logged_mail_messages',['*'],['m_queued'=>1]);
    $subject = 'W09 queued';
    w09(empty($GLOBALS['SITE_INFO']['redirect_email_output']) && get_option('smtp_sockets_use')==='0','transport');
    $GLOBALS['SITE_INFO']['no_email_output'] = $phase==='disabled'?'1':'0';
    if ($phase==='compose' || $phase==='disabled') {
        w09($rows()===[],'setup jobs');
        $temp = cms_tempnam('w09');
        $safe = __DIR__.'/safe_mode_temp/w09-'.$phase.'.txt';
        $keep = $dir.'/keep-'.$phase.'.txt';
        w09(!file_exists($safe) && !file_exists($keep),'unique');
        $attachments = [$temp=>'temp.txt',$safe=>'safe.txt',$keep=>'keep.txt'];
        foreach ($attachments as $path=>$label) file_put_contents($path,"W09 ".$label."\n");
        w09(is_temp_file($temp) && is_temp_file($safe) && !is_temp_file($keep),'paths');
        $ok = mail_wrap('W09 direct café','[b]W09Direct[/b] café Ω',$to,$name,$from,'W09 Sender',1,$attachments,true,bypass_queue:true);
        w09($ok===($phase==='compose'),'direct outcome');
        w09(!file_exists($safe) && !file_exists($temp) && file_get_contents($keep)==="W09 keep.txt\n",'cleanup');
    } elseif ($phase==='banned') {
        $id = $db->query_select_value('f_members','id',['m_username'=>'W03Member','m_email_address'=>'member@example.invalid','m_is_perm_banned'=>0]);
        w09($id!==get_member() && $rows()===[],'fixture');
        $db->query_update('f_members',['m_is_perm_banned'=>1],['id'=>$id]);
        try {
            w09(mail_wrap('W09 filtered','W09Filtered',['member@example.invalid'],['W03Member'],$from,'W09 Sender',3,null,true,bypass_queue:true),'filtered');
            w09($db->query_select_value('logged_mail_messages','COUNT(*)',['m_subject'=>'W09 filtered'])===0,'no log row');
        } finally {
            $db->query_update('f_members',['m_is_perm_banned'=>0],['id'=>$id]);
        }
    } elseif ($phase==='queue') {
        w09($rows()===[],'initial');
        set_option('mail_queue','1');
        set_option('mail_queue_debug','0');
        w09(cron_installed(),'cron flag');
        w09(mail_wrap($subject,'[i]W09Queued[/i]',$to,$name,$from,'W09 Sender',3,null,true,bypass_queue:false),'enqueue');
        $q = $rows();
        w09(count($q)===1 && $q[0]['m_subject']===$subject,'queued');
        file_put_contents($dir.'/queued.sha',hash('sha256',serialize($q)));
    } else {
        $q = $rows();
        if ($phase==='idle') {
            w09($q===[],'empty');
        } else {
            w09(count($q)===1 && hash('sha256',serialize($q))===file_get_contents($dir.'/queued.sha') &&
                $q[0]['m_to_email']===serialize($to) && $q[0]['m_subject']===$subject,'owned');
        }
        (new Hook_cron_mail_queue())->run();
        if ($phase==='fail') {
            w09($rows()===$q,'retained');
        } else {
            w09($rows()===[] && $db->query_select_value('logged_mail_messages','COUNT(*)',['m_subject'=>$subject,'m_queued'=>0])===1,'sent once');
        }
    }
    echo "\nPASS $phase ".PHP_VERSION." pending=".count($rows())." transport_warning=$expected\n";
} catch (Throwable $e) {
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e).' '.substr(preg_replace('/[^a-zA-Z0-9 _:.()-]/','',$e->getMessage()),0,90)."\n";
}
