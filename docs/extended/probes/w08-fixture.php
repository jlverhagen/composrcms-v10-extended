<?php
// Private fresh install only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W03_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !str_starts_with(basename($dir), 'fresh-roles-8'.PHP_MINOR_VERSION.'-') ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['queue','run','idle','repeat','reject','end'],true)) exit('isolation');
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
function w08($ok,$label) {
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
    require_code('tasks');
    require_code('config2');
    require_code('hooks/systems/cron/tasks');
    $owner = get_member();
    $member = $db->query_select_value('f_members','id',['m_username'=>'W03Member']);
    w08($member!==$owner && $db->query_select_value('f_posts','COUNT(*)',['p_poster'=>$member])===0,'fixture member');
    $count = static fn() => $db->query_select_value('f_members','m_cache_num_posts',['id'=>$member]);
    $snapshot = $dir.'/w08-baseline';
    $baseline = static fn() => $db->query_select('task_queue',['*'],null,'ORDER BY id');
    if ($phase==='queue') {
        w08(!file_exists($snapshot),'new run');
        $pre = $baseline();
        file_put_contents($snapshot,hash('sha256',serialize($pre)));
        foreach ($pre as $job) {
            w08($job['t_locked']===0,'initial lock');
            $db->query_update('task_queue',['t_locked'=>1],['id'=>$job['id']]);
        }
        echo "\nPARKED ".count($pre)."\n";
    }
    $queue = static fn() => $db->query_select('task_queue',['id','t_locked','t_hook','t_member_id','t_title','t_send_notification'],['t_locked'=>0]);
    $failure = $phase==='reject';
    $hook = $failure ? 'w08_reject' : 'cns_members_recache';
    $title = 'W08 '.$hook;
    if ($phase!=='run') w08($queue()===[],'unexpected jobs');
    if ($phase==='queue') {
        w08($count()===0,'initial count');
        set_option('tasks_background','1');
        $db->query_update('f_members',['m_cache_num_posts'=>37],['id'=>$member]);
    }
    if (in_array($phase,['queue','repeat','reject'],true)) {
        w08(get_option('tasks_background')==='1','background');
        call_user_func_array__long_task($title,null,$hook,[]);
    }
    $rows = $queue();
    $idle = in_array($phase,['idle','end'],true);
    if (!$idle) {
        w08(count($rows)===1 && $rows[0]['t_hook']===$hook && $rows[0]['t_locked']===0 &&
            $rows[0]['t_member_id']===$owner && $rows[0]['t_title']===$title && $rows[0]['t_send_notification']===1,'selected task');
        w08($db->query_select_value('task_queue','t_args',['id'=>$rows[0]['id']])===serialize([]),'arguments');
    }
    if ($phase==='queue' || $phase==='run') w08($count()===37,'deferred');
    if ($phase!=='queue') {
        $GLOBALS['LAST_NOTIFICATION_LANG_CALL'] = null;
        (new Hook_cron_tasks())->run();
        w08($queue()===[] && $count()===0 && empty($GLOBALS['RUNNING_TASK']),'postcondition');
        $report = $GLOBALS['LAST_NOTIFICATION_LANG_CALL'];
        if ($idle) {
            w08($report===null,'duplicate report');
        } elseif ($failure) {
            w08($report[0]==='TASK_FAILED_BODY' && $report[1]==='W08 controlled rejection','failure report');
        } else {
            w08($report[0]==='TASK_COMPLETED_BODY_SIMPLE','completion');
        }
    }
    $jobs = count($queue());
    if ($phase==='end') {
        foreach ($baseline() as $job) $db->query_update('task_queue',['t_locked'=>0],['id'=>$job['id']]);
        w08(hash('sha256',serialize($baseline()))===file_get_contents($snapshot),'restored');
        echo "\nRESTORED ".count($baseline())."\n";
    }
    echo "\nPASS $phase ".PHP_VERSION." jobs=".$jobs." posts=".$count()." report=".($report[0]??'none')."\n";
} catch (Throwable $e) {
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e).' '.substr(preg_replace('/[^a-zA-Z0-9 _:.()-]/','',$e->getMessage()),0,80)."\n";
}
