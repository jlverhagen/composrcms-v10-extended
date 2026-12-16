<?php
// Private fresh install only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W15_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !str_starts_with(basename($dir), 'points31-8'.PHP_MINOR_VERSION.'-') ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['tester','meta_toolkit','testing_platform','theme_debug','setup','tester_step','suite','css','picker','finish'],true)) exit('isolation');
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
    if (!in_array($phase,['setup','tester_step','suite','css','picker','finish'])) {
        early(!addon_installed($phase) && $registered($phase)===null,'pre');
        install_addon($phase.'-10.x.tar',null,true,true,$dir.'/'.$phase.'.tar');
        early($registered($phase)===$phase,'registration');
    } else {
        foreach (['tester','meta_toolkit','testing_platform','theme_debug'] as $id) {
            early(addon_installed($id) && $registered($id)===$id,$id);
        }
        $admin=$db->query_select_value('f_members','id',['m_username'=>'W01Admin']);
        early($admin===2,'expected synthetic administrator');
        if ($phase==='setup') {
            require_code('users_inactive_occasionals');
            foreach (['last_insult_time','last_disastr_time','last_downloads_followup_email_send'] as $key) set_value($key,'2147483647');
            create_session($admin,1);
        } else {
            early(get_member()===$admin,'session');
            if ($phase==='tester_step') {
                $step=get_param_string('step');
                $_SERVER['W15_STEP']=$step;
                $mode=get_param_string('mode','assigned');
                if ($mode!=='assigned') $_SERVER['W15_NULL']=$mode;
                require $dir.'/workflow.php';
                early($ok===true,'tester '.$step);
                if ($step==='create') {
                    $section=$db->query_select_value('test_sections','s_assigned_to');
                    $test=$db->query_select_value('tests','t_assigned_to');
                    early(is_null($section)===in_array($mode,['section','both'],true),'section assignment');
                    early(is_null($test)===in_array($mode,['test','both'],true),'test assignment');
                }
            } elseif ($phase==='suite') {
                $_SERVER['W15_CASE']=get_param_string('case');
                require $dir.'/runner.php';
                early($ok===true && get_option('site_closed')==='1','suite');
            } elseif ($phase==='css') {
                require $dir.'/analyser.php';
            } elseif ($phase==='picker') {
                early(!isset($_GET['theme']),'no target theme');
                ob_start();
                require __DIR__.'/adminzone/pages/minimodules_custom/fix_partial_themewizard_css.php';
                $html=ob_get_clean();
                early(str_contains($html,'You must pick a theme') && !str_contains($html,'Made changes for'),'picker');
            } else {
                foreach (['tests','test_sections'] as $table) early($db->query_select_value($table,'COUNT(*)')===0,'cleanup');
            }
        }
    }
    echo "\nPASS $phase ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e).' '.substr(preg_replace('/[^a-zA-Z0-9 _:.()-]/','',$e->getMessage()),0,80)."\n";
}
