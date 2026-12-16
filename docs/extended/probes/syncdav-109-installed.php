<?php
// Private fresh install only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W15_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !str_starts_with(basename($dir), 'points31-8'.PHP_MINOR_VERSION.'-') ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['twitter_support','under18s','user_simple_csv_sync','webdav','setup','twitter','age','csv','finish'],true)) exit('isolation');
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
    if (!in_array($phase,['setup','twitter','age','csv','finish'])) {
        early(!addon_installed($phase) && $registered($phase)===null,'pre');
        install_addon($phase.'-10.x.tar',null,true,true,$dir.'/'.$phase.'.tar');
        early($registered($phase)===$phase,'registration');
    } else {
        foreach (['twitter_support','under18s','user_simple_csv_sync','webdav'] as $id) {
            early(addon_installed($id) && $registered($id)===$id,$id);
        }
        $admin=$db->query_select_value('f_members','id',['m_username'=>'W01Admin']);
        early(addon_installed('commandr'),'Commandr');
        if ($phase==='setup') {
            foreach (['users_inactive_occasionals','cns_groups','cns_groups_action','cns_groups_action2'] as $code) require_code($code);
            foreach (['last_insult_time','last_disastr_time','last_downloads_followup_email_send'] as $key) set_value($key,'2147483647');
            $last=$db->query_select_value('f_groups','MAX(id)');
            while ($last<10) $last=cns_make_group('FixtureGroup'.$last,comes_with_permissions:false);
            early($db->query_select_value('f_groups','id',['id'=>10])===10,'bound group');
            create_session($admin,1);
        } else {
            early(get_member()===$admin,'session');
            if ($phase==='csv') {
                foreach (['f_members','f_member_custom_fields','f_group_members'] as $table) {
                    $GLOBALS['FORUM_DB']->query("CREATE TEMPORARY TABLE w15_$table LIKE cms_$table");
                }
            }
            if ($phase==='finish') {
                early(!$db->query_select('f_members',['id'],null,'WHERE id>=910001'),'temporary members');
                require_code('user_import');
                early(!USER_IMPORT_TEST_MODE && !USER_IMPORT_ENABLED,'restored');
            } else {
                ob_start();
                require $dir.'/'.$phase.'.php';
                $checks=ob_get_clean();
                echo $checks;
                early(!str_contains($checks,'FAIL ') && substr_count($checks,'PASS ')===['twitter'=>8,'age'=>27,'csv'=>15][$phase],'checks');
                if ($phase==='csv') {
                    $row=$db->query_select('f_members',['*'],['id'=>950001])[0];
                    $custom=$db->query_select('f_member_custom_fields',['*'],['mf_member_id'=>950001])[0];
                    for ($i=2;$i<=51;$i++) {
                        $row['id']=950000+$i;
                        $row['m_username']='Fixture, "'.$i.'"';
                        $row['m_email_address']='row'.$i.'@example.invalid';
                        $db->query_insert('f_members',$row);
                        $custom['mf_member_id']=$row['id'];
                        $db->query_insert('f_member_custom_fields',$custom);
                    }
                    do_user_export(true);
                }
            }
        }
    }
    echo "\nPASS $phase ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e).' '.substr(preg_replace('/[^a-zA-Z0-9 _:.()-]/','',$e->getMessage()),0,80)."\n";
}
