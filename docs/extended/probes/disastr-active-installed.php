<?php
// Private FPM fixture only. Use the retained isolated w15trickstr snapshot.
if (!isset($dir) || __DIR__ !== $dir || PHP_SAPI !== 'fpm-fcgi' ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    get_option('site_closed') !== '1' || !addon_installed('disastr') || !addon_installed('chat')) exit('fixture');
$db = $GLOBALS['SITE_DB'];
foreach ([$db, $GLOBALS['FORUM_DB']] as $conn) {
    $info = $conn->query('SELECT DATABASE() AS dbname, @@datadir AS basepath, @@skip_networking AS offline')[0];
    if ($info['dbname'] !== 'w15trickstr' || $info['basepath'] !== $dir.'/db/' || !$info['offline'] ||
        $conn->get_table_prefix() !== 'cms_') exit('database');
}
function w15_check($ok, $name) {
    if (!$ok) throw new RuntimeException($name);
    echo "PASS $name\n";
}
error_reporting(E_ALL);
set_error_handler(static function ($n, $s, $f, $l) {
    if (error_reporting() & $n) throw new ErrorException($s, 0, $n, $f, $l);
    return false;
});
try {
    $case = $_SERVER['W15_PHASE'];
    w15_check(in_array($case, ['empty','guest','sick','immune','friend','repeat','random'], true), 'phase');
    w15_check(get_value('last_disastr_time') === '2147483647', 'paused baseline');
    require_code('hooks/systems/cron/disastr');
    $db->query('DO 1');
    $sql = $db->connection_write[0];
    w15_check($sql instanceof mysqli, 'connection');
    // The only selectable accounts are owned test members. Never edit original tables.
    foreach (['f_members','diseases','members_diseases','chat_friends','chargelog','values','f_member_custom_fields'] as $table) {
        $sql->query("CREATE TEMPORARY TABLE w15_$table LIKE cms_$table");
        $filter = match ($table) {
            'f_members' => 'id IN (1,7,8)',
            'diseases' => 'id=8',
            'members_diseases' => 'member_id=7 AND disease_id=8',
            'chat_friends','chargelog' => '0=1',
            default => '1=1',
        };
        $sql->query("INSERT INTO w15_$table SELECT * FROM cms_$table WHERE $filter");
        $sql->query("ALTER TABLE w15_$table RENAME TO cms_$table");
    }
    w15_check($db->query_select_value('diseases','name') === 'W15 Disastr sick', 'owned fixture');
    w15_check($GLOBALS['FORUM_DB']->query_select_value('f_members','COUNT(*)') == 3, 'restricted cohort');
    $sql->query("UPDATE cms_f_members SET m_validated=0,m_validated_email_confirm_code='held' WHERE id IN (7,8)");
    if ($case === 'random') $sql->query("UPDATE cms_f_members SET m_validated=1,m_validated_email_confirm_code='' WHERE id=8");
    $sql->query('UPDATE cms_diseases SET enabled=1, last_spread_time=0, points_per_spread=2 WHERE id=8');
    if (!in_array($case, ['empty','random'], true)) {
        $friend = $case === 'guest' ? 1 : 8;
        $sql->query("INSERT INTO cms_chat_friends (member_likes,member_liked,date_and_time) VALUES (7,$friend,1)");
    }
    if (in_array($case, ['sick','immune','repeat'], true)) {
        $db->query_insert('members_diseases', ['member_id'=>8,'disease_id'=>8,'sick'=>(int)($case==='sick'),
            'immunisation'=>(int)($case==='immune'),'cure'=>(int)($case==='repeat')]);
    }
    set_value('last_disastr_time', '0');
    $start = time();
    $hook = new Hook_cron_disastr();
    $hook->run();
    w15_check((int)get_value('last_disastr_time') >= $start, 'daily timestamp');
    w15_check((int)$db->query_select_value('diseases','last_spread_time') >= $start, 'spread complete');
    $count = $case === 'sick' ? 2 : 1;
    w15_check((int)$db->query_select_value('chargelog','COUNT(*)') === $count, 'charge count');
    w15_check((int)$db->query_select_value('chargelog','SUM(amount)') === 2*$count, 'charge total');
    $state = $db->query_select('members_diseases',['member_id','sick','cure','immunisation'],null,'ORDER BY member_id');
    $expected = [[7,1,0,0]];
    if (!in_array($case,['empty','guest'],true)) $expected[] = $case === 'immune' ? [8,0,0,1] : [8,1,0,0];
    w15_check(array_map('array_values',$state) == $expected, 'exact member outcomes');
    $hook->run();
    w15_check((int)$db->query_select_value('chargelog','COUNT(*)') === $count, 'no second charge');
    w15_check($state === $db->query_select('members_diseases',['member_id','sick','cure','immunisation'],null,'ORDER BY member_id'), 'daily guard');
    echo "DONE $case ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo 'FAIL '.basename($e->getFile()).':'.$e->getLine().' '.$e->getMessage()."\n";
} finally {
    restore_error_handler();
}
