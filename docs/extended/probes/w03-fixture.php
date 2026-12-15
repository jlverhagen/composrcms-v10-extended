<?php
// Private fresh install only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W03_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !str_starts_with(basename($dir), 'fresh-roles-8'.PHP_MINOR_VERSION.'-') ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['setup','guest','member','admin'],true)) exit('isolation');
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
function check_w03($ok,$label) {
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
    $name = 'W03Member';
    $id = $db->query_select_value_if_there('f_members','id',['m_username'=>$name]);
    if ($phase === 'setup') {
        check_w03(is_null($id) && get_option('site_closed') === '1' && is_guest(),'initial');
        require_code('config2');
        require_code('cns_members_action');
        require_code('cns_members_action2');
        require_code('cns_members');
        require_code('cns_groups');
        require_code('notifications');
        $GLOBALS['NOTIFICATIONS_ON'] = false;
        $pw = post_param_string('fixture_value');
        check_w03(strlen($pw) === 36,'fixture');
        $id = cns_make_member($name,$pw,'member@example.invalid',[],null,null,null,[],allow_emails:0,allow_emails_from_staff:0);
        check_w03(is_int($id) && !is_guest($id) && !$GLOBALS['FORUM_DRIVER']->is_super_admin($id),'role');
        set_option('site_closed','0');
    } else {
        check_w03(is_int($id) && get_option('site_closed') === '0','ready');
        $current = get_member();
        $admin = $db->query_select_value('f_members','id',['m_username'=>'W01Admin']);
        $expected = ['guest'=>$GLOBALS['FORUM_DRIVER']->get_guest_id(),'member'=>$id,'admin'=>$admin];
        check_w03($current === $expected[$phase], 'identity');
        check_w03($GLOBALS['FORUM_DRIVER']->is_super_admin($current) === ($phase==='admin'), 'role');
        require_code('zones');
        for ($i=0;$i<2;$i++) {
            check_w03(has_actual_page_access($current,'start',''), 'start');
            check_w03(has_zone_access($current,'adminzone') === ($phase==='admin'), 'adminzone');
            foreach (['admin_errorlog','admin_addons'] as $page) {
                check_w03(has_actual_page_access($current,$page,'adminzone') === ($phase==='admin'),$page);
            }
            foreach (['bookmarks','notifications'] as $module) {
                require_code('site/pages/modules/'.$module.'.php');
                $class = 'Module_'.$module;
                $entries = (new $class())->get_entry_points(true,$current);
                check_w03(isset($entries['browse']) === ($module==='bookmarks' && $phase!=='guest'),$module);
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
