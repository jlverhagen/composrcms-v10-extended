<?php
// Private fresh install only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W15_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !str_starts_with(basename($dir), 'points31-8'.PHP_MINOR_VERSION.'-') ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['buildr','member_filedumps','comcode_html_whitelist','session','world','markup','preflight','accept','repeat'],true)) exit('isolation');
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
    if (!in_array($phase,['session','world','markup','preflight','accept','repeat'])) {
        early(!addon_installed($phase) && $registered($phase)===null,'pre');
        install_addon($phase.'-10.x.tar',null,true,true,$dir.'/'.$phase.'.tar');
        early($registered($phase)===$phase,'registration');
    } else {
        foreach (['buildr','member_filedumps','comcode_html_whitelist'] as $id) {
            early(addon_installed($id) && $registered($id)===$id,$id);
        }
        $admin=$db->query_select_value('f_members','id',['m_username'=>'W01Admin']);
        if ($phase==='session') {
            foreach (['users_inactive_occasionals','cns_members','cns_members_action','cns_members_action2'] as $code) require_code($code);
            foreach (['last_insult_time','last_disastr_time','last_downloads_followup_email_send'] as $key) set_value($key,'2147483647');
            $names=[7=>'w15_bankr_1205',8=>'w15_bantr_1206'];
            for ($id=1+$db->query_select_value('f_members','MAX(id)');$id<=8;$id++) {
                $member=cns_make_member($names[$id]??'W15Role'.$id,bin2hex(random_bytes(20)),'role'.$id.'@example.invalid',[],null,null,null,[],allow_emails:0,allow_emails_from_staff:0);
                early($member===$id,'member id '.$member);
            }
            foreach (['buildr-live-20261206','member-filedumps-live-20261209'] as $folder) mkdir($dir.'/w15-'.$folder,0700);
            create_session($admin,1);
        } else {
            early(get_member()===$admin,'admin');
            if ($phase==='world') {
                $result=require $dir.'/buildr-installed.php';
            } elseif ($phase==='markup') {
                $file=__DIR__.'/text_custom/comcode_whitelist.txt';
                $stock=file_get_contents($file);
                $expected="[b]W15 literal[/b]\n/\\[i\\]W15 regex [0-9]+\\[\\/i\\]/\n<w15literal>\n</w15literal>\n/<w15regex data-w15=\"[0-9]+\">/\n</w15regex>\n";
                try {
                    file_put_contents($file,$expected);
                    $result=require $dir.'/whitelist-installed.php';
                } finally {
                    file_put_contents($file,$stock);
                }
            } else {
                if ($phase==='preflight') {
                    require_code('points');
                    foreach ($db->query_select('f_members',['id']) as $row) {
                        total_points($row['id']);
                        available_points($row['id']);
                        get_gift_points_used($row['id']);
                    }
                }
                $GLOBALS['W15_MEMBER_FILEDUMPS_PHASE']=$phase;
                $result=require $dir.'/member-filedumps-installed.php';
                if ($phase==='preflight') {
                    $folder=__DIR__.'/uploads/filedump/w15_bankr_1205';
                    mkdir($folder.'/nested',0700,true);
                    foreach (['file2.txt'=>2,'file10 & notes.txt'=>10,'nested/report #?.txt'=>5] as $name=>$length) {
                        file_put_contents($folder.'/'.$name,str_repeat('x',$length));
                    }
                }
            }
            early(!empty($result['checks']) && !in_array(false,$result['checks'],true),'assertions');
            echo 'checks '.count($result['checks']).' ';
        }
    }
    echo "\nPASS $phase ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e).' '.substr(preg_replace('/[^a-zA-Z0-9 _:.()-]/','',$e->getMessage()),0,80)."\n";
}
