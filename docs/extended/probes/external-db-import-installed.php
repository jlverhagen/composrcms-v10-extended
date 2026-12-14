<?php
// Private FPM fixture only. Use the retained isolated w15trickstr snapshot.
if (!isset($dir) || __DIR__ !== $dir || PHP_SAPI !== 'fpm-fcgi' ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    get_option('site_closed') !== '1' || !addon_installed('external_db_login')) exit('fixture');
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
    $phase = $_SERVER['W15_PHASE'];
    w15_check(in_array($phase,['split','combined','absent'],true), 'phase');
    require_code('external_db');
    require_code('notifications');
    $GLOBALS['NOTIFICATIONS_ON'] = false;
    $db->query('DO 1');
    $sql = $db->connection_write[0];
    foreach (['f_members','f_member_custom_fields','f_group_members','values_elective'] as $t) {
        if (!$sql->query("CREATE TEMPORARY TABLE w15_$t LIKE cms_$t") ||
            !$sql->query("ALTER TABLE w15_$t RENAME TO cms_$t")) throw new RuntimeException('shadow');
    }
    $sql->query('ALTER TABLE cms_f_members AUTO_INCREMENT=9001');
    w15_check((int)$GLOBALS['FORUM_DB']->query_select_value('f_members','COUNT(*)') === 0, 'empty cohort');
    $options = ['db_type'=>'mysqli','db_name'=>'w15trickstr','db_host'=>'localhost','db_user'=>'composr','db_password'=>'',
        'username_field'=>'label','password_field'=>'material','email_address_field'=>'mail'];
    if ($phase === 'split') $options += ['dob_day_field'=>'d','dob_month_field'=>'m','dob_year_field'=>'y'];
    if ($phase === 'combined') $options['dob_field'] = 'birth';
    foreach ($options as $key=>$value) set_value('external_db_login__'.$key,$value,true);
    $external = external_db();
    w15_check($external !== null && $external->query('SELECT @@datadir AS dir')[0]['dir'] === $dir.'/db/', 'private connector');
    $external->query('CREATE TEMPORARY TABLE w15_source (label varchar(30),mail varchar(100),birth varchar(10),d int,m int,y int)');
    $external->query("INSERT INTO w15_source VALUES ('W15Import','w15import@example.invalid','1992-02-29',29,2,1992)");
    $record = $external->query('SELECT * FROM w15_source')[0];
    $record['material'] = bin2hex(random_bytes(24));
    $member = external_db_user_add($record);
    w15_check($member === 9001, 'import');
    $read = static fn() => $db->query_select('f_members',['m_username','m_email_address','m_dob_day','m_dob_month','m_dob_year'],['id'=>9001])[0];
    $row = $read();
    w15_check($row['m_username'] === 'W15Import' && $row['m_email_address'] === $record['mail'], 'initial fields');
    w15_check([$row['m_dob_day'],$row['m_dob_month'],$row['m_dob_year']] === ($phase === 'absent' ? [null,null,null] : [29,2,1992]), 'date fields');
    $record['label'] = 'W15Edited';
    $record['mail'] = 'w15edited@example.invalid';
    external_db_user_sync($member,$record);
    $row = $read();
    w15_check($row['m_username'] === 'W15Edited' && $row['m_email_address'] === $record['mail'], 'sync');
    $record['label'] = '';
    external_db_user_sync($member,$record);
    w15_check($read()['m_username'] === 'W15Edited' && (int)$db->query_select_value('f_members','COUNT(*)') === 1, 'empty label preserves name');
    echo "DONE $phase ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo 'FAIL '.basename($e->getFile()).':'.$e->getLine().' '.get_class($e)."\n";
} finally {
    restore_error_handler();
}
