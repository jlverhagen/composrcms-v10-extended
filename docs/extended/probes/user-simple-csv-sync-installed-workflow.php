<?php
// Disposable private clone only. Enable USER_IMPORT_TEST_MODE in the clone.
if (!isset($dir) || __DIR__ !== $dir || !addon_installed('user_simple_csv_sync') || get_option('site_closed') !== '1') exit('fixture');
error_reporting(E_ALL);
set_error_handler(static function ($n, $s, $f, $l) {
    if (error_reporting() & $n) throw new ErrorException($s, 0, $n, $f, $l);
    return false;
});
function csv_check($ok, $label) {
    if (!$ok) throw new RuntimeException($label);
    echo "PASS $label\n";
}
try {
    require_code('hooks/systems/cron/user_import');
    require_code('hooks/systems/cron/user_export');
    require_code('user_import');
    require_code('user_export');
    csv_check(USER_IMPORT_TEST_MODE && !USER_IMPORT_ENABLED && !USER_EXPORT_ENABLED, 'local mode');
    $db = $GLOBALS['FORUM_DB'];
    $p = $db->get_table_prefix();
    foreach (['f_members','f_member_custom_fields','f_group_members'] as $table) {
        $db->query("CREATE TEMPORARY TABLE $p$table LIKE w15_$table");
    }
    $db->query("ALTER TABLE {$p}f_members AUTO_INCREMENT=950001");
    csv_check($db->query_select_value('f_members', 'COUNT(*)') == 0, 'empty');
    $input = get_custom_file_base().'/'.USER_IMPORT_TEMP_PATH;
    $output = get_custom_file_base().'/'.USER_EXPORT_PATH;
    $mapping = $GLOBALS['USER_IMPORT_WANTED'];
    foreach (['', "\r\n", "Composr member ID,Username,E-mail address\r\n950001,Incomplete\r\n"] as $i=>$data) {
        file_put_contents($input, $data);
        do_user_import();
        csv_check($db->query_select_value('f_members','COUNT(*)') == 0, 'empty or short '.$i);
    }
    $header = "Username,E-mail address,Composr member ID\r\n";
    file_put_contents($input, $header."Skipped,skip@example.invalid,\r\nFixtureOne,first@example.invalid,950001\r\n");
    (new Hook_cron_user_import())->run();
    csv_check($db->query_select_value('f_members','COUNT(*)') == 0, 'disabled import');
    do_user_import();
    $rows = $db->query_select('f_members', ['id','m_username','m_email_address']);
    csv_check(count($rows) === 1 && $rows[0]['id'] == 950001 && $rows[0]['m_username'] === 'FixtureOne', 'create and skip blank ID');
    csv_check($db->query_select_value('f_members','m_photo_url') === '', 'default photo');
    $db->query_update('f_members', ['m_photo_url'=>'fixture.jpg'], ['id'=>950001]);
    csv_check($GLOBALS['USER_IMPORT_WANTED'] === $mapping, 'mapping preserved');
    file_put_contents($input, "Composr member ID,Username,E-mail address\r\n950001,Partial\r\n950001,FixtureTwo,second@example.invalid\r\n");
    do_user_import();
    $rows = $db->query_select('f_members', ['m_email_address','m_username','m_photo_url']);
    csv_check(count($rows) === 1 && $rows[0]['m_email_address'] === 'second@example.invalid' && $rows[0]['m_username'] === 'FixtureTwo', 'edit by ID');
    csv_check($rows[0]['m_photo_url'] === 'fixture.jpg', 'preserve photo');
    file_put_contents($output, 'placeholder');
    (new Hook_cron_user_export())->run();
    csv_check(file_get_contents($output) === 'placeholder', 'disabled export');
    do_user_export(true);
    $fh = fopen($output, 'rb');
    csv_check(fgetcsv($fh, escape: '\\') === array_values($GLOBALS['USER_EXPORT_WANTED']), 'export columns');
    csv_check(fgetcsv($fh, escape: '\\') === ['950001','FixtureTwo','second@example.invalid'], 'export row');
    csv_check(fgetcsv($fh, escape: '\\') === false, 'no duplicate');
    fclose($fh);
} catch (Throwable $e) {
    echo 'FAIL '.basename($e->getFile()).':'.$e->getLine().' '.$e->getMessage()."\n";
} finally {
    restore_error_handler();
}
