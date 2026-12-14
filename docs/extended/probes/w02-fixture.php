<?php
// Private W01 clone only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W02_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !str_starts_with(basename($dir), 'session-8'.PHP_MINOR_VERSION.'-') ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['setup','guest','member','age'],true)) exit('isolation');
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
function check_w02($ok,$label) {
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
    $name = 'W02Member';
    $id = $db->query_select_value_if_there('f_members','id',['m_username'=>$name]);
    if ($phase === 'setup') {
        check_w02(is_null($id) && get_option('site_closed') === '1' && is_guest(),'initial');
        require_code('config2');
        require_code('cns_members_action');
        require_code('cns_members_action2');
        require_code('cns_members');
        require_code('cns_groups');
        require_code('notifications');
        $GLOBALS['NOTIFICATIONS_ON'] = false;
        $pw = post_param_string('fixture_value');
        check_w02(strlen($pw) === 36,'fixture');
        $id = cns_make_member($name,$pw,'member@example.invalid',[],null,null,null,[],allow_emails:0,allow_emails_from_staff:0);
        check_w02(is_int($id) && !is_guest($id) && !$GLOBALS['FORUM_DRIVER']->is_super_admin($id),'role');
        set_option('site_closed','0');
    } else {
        check_w02(is_int($id) && get_option('site_closed') === '0','ready');
        if ($phase === 'guest') {
            check_w02(is_guest(),'guest');
        } else {
            check_w02(get_member() === $id && !is_guest(),'member');
            $where = ['member_id'=>$id,'the_session'=>get_session_id()];
            check_w02($db->query_select_value('sessions','session_confirmed',$where) === 1,'confirmed');
            if ($phase === 'age') {
                $expiry = intval(3600 * max(0.017,floatval(get_option('session_expiry_time'))));
                $db->query_update('sessions',['last_activity'=>time()-$expiry-120],$where);
                check_w02($db->query_select_value('sessions','last_activity',$where) < time()-$expiry,'aged');
                require_code('caches');
                persistent_cache_delete('SESSION_CACHE');
            }
        }
    }
    echo "\nPASS $phase ".PHP_VERSION."\n";
} catch (Throwable $e) {
    if (get_class($e) === 'RuntimeException') echo "\nFAIL ".substr($e->getMessage(),0,18)."\n";
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e)."\n";
} finally {
    restore_error_handler();
}
