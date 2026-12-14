<?php
// Private FPM fixture only. Use the retained isolated w15trickstr snapshot.
if (!isset($dir) || __DIR__ !== $dir || PHP_SAPI !== 'fpm-fcgi' ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    get_option('site_closed') !== '1' || !addon_installed('iotds')) exit('fixture');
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
    $GLOBALS['MEMBER_CACHED'] = 7;
    w15_check(get_member() === 7 && $GLOBALS['FORUM_DRIVER']->get_username(7) === 'w15_bankr_1205', 'actor');
    w15_check(is_uploaded_file($_FILES['image__upload']['tmp_name']), 'multipart');
    require_code('images');
    require_code('iotds');
    require_code('iotds2');
    require_code('crud_module');
    require_code('content2');
    require_code('form_templates');
    require_code('hooks/systems/preview/iotd');
    require_code('notifications');
    require_lang('iotds');
    $GLOBALS['NOTIFICATIONS_ON'] = false;
    $count = static fn() => (int)$db->query_select_value('iotd','COUNT(*)');
    $before = $count();
    $title = $_POST['title'];
    if ($phase === 'preview') {
        $preview = (new Hook_preview_iotd())->run()[0]->evaluate();
        w15_check(str_contains($preview,$title), 'preview title');
        w15_check(str_contains($preview,'iotds_addon'), 'local preview');
        w15_check($count() === $before, 'preview has no row');
    } elseif ($phase === 'publish') {
        require_once get_file_base().'/cms/pages/modules_custom/cms_iotds.php';
        $module = new Module_cms_iotds();
        $id = (int)$module->add_actualisation();
        $row = $db->query_select('iotd',['*'],['id'=>$id])[0];
        w15_check($count() === $before+1 && $row['submitter'] === 7 && !$row['is_current'], 'draft');
        w15_check(get_translated_text($row['i_title']) === $title, 'title');
        foreach (['url'=>'iotds_addon','thumb_url'=>'iotds_addon_thumbs'] as $field=>$folder) {
            w15_check(str_starts_with($row[$field],'uploads/'.$folder.'/'), $field.' directory');
            $size = getimagesize(get_file_base().'/'.rawurldecode($row[$field]));
            w15_check($size[0] > 0 && $size[1] > 0 && ($field === 'url' ? $size[0] === 640 : $size[0] < 640), $field.' dimensions');
        }
        set_iotd($id);
        $current = $db->query_select('iotd',['id','used','date_and_time'],['is_current'=>1]);
        w15_check(count($current) === 1 && $current[0]['id'] === $id && $current[0]['used'] && $current[0]['date_and_time'] > 0, 'published');
    } else exit('phase');
    echo "DONE $phase ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo 'FAIL '.basename($e->getFile()).':'.$e->getLine().' '.$e->getMessage()."\n";
} finally {
    restore_error_handler();
}
