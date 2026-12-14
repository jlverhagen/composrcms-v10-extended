<?php
// Private FPM fixture only. Use the retained isolated w15trickstr snapshot.
if (!isset($dir) || __DIR__ !== $dir || PHP_SAPI !== 'fpm-fcgi' ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    get_option('site_closed') !== '1' || !addon_installed('content_read_tracking')) exit('fixture');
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
    $db->query('DO 1');
    $sql = $db->connection_write[0];
    foreach (['content_read', 'theme_images'] as $table) {
        if (!$sql->query("CREATE TEMPORARY TABLE w15_$table LIKE cms_$table") ||
            !$sql->query("ALTER TABLE w15_$table RENAME TO cms_$table")) throw new RuntimeException('shadow');
    }
    $forum = $GLOBALS['FORUM_DRIVER'];
    $GLOBALS['USERGROUP_LIST_CACHE'] = null;
    $groups = $forum->get_usergroup_list();
    w15_check(count($groups) > 0 && $groups === $forum->get_usergroup_list(), 'group lookup');
    $own = $forum->get_usergroup_list(false, false, false, null, 7);
    $cache = $GLOBALS['USERGROUP_LIST_CACHE'][0][0][0][serialize(null)];
    w15_check($cache[''][0] === $groups && $cache[7][0] === $own, 'distinct cache keys');
    foreach ([['comcode_page', ['id'=>1], null], ['comcode_page', [''=>7], '7'], ['news', ['news_image'=>'','news_views'=>5], '5']] as $i=>$case) {
        $GLOBALS['METADATA'] = array_fill_keys(['created','creator','publisher','modified','title','description','validated','type'], 'existing');
        set_extra_request_metadata([], $case[1], $case[0], ':start');
        w15_check(($GLOBALS['METADATA']['views'] ?? null) === $case[2] && $GLOBALS['METADATA']['content_type'] === $case[0], 'mapping '.$i);
    }
    require_code('themes');
    $GLOBALS['USER_THEME_CACHE'] = 'w15_missing';
    $id = 'w15_no_such_icon';
    $path = 'themes/w15_missing/images/w15_no_such_icon.png';
    $GLOBALS['THEME_IMAGES_CACHE'][THEME_IMAGE_PLACE_SITE][$id] = $path;
    $db->query_insert('theme_images', ['id'=>$id,'theme'=>'w15_missing','lang'=>user_lang(),'path'=>$path]);
    w15_check(support_smart_decaching() && $forum->get_theme() === 'w15_missing', 'theme context');
    w15_check(find_theme_image($id, true, true) === '', 'missing image');
    w15_check($db->query_select_value('theme_images','path',['id'=>$id]) === '', 'cached empty path');
    require_code('hooks/systems/symbols/MARK_READ');
    require_code('hooks/systems/symbols/HAS_READ');
    $mark = new Hook_symbol_MARK_READ();
    $has = new Hook_symbol_HAS_READ();
    $args = ['news','w15_read','1'];
    w15_check(is_guest() && $mark->run($args) === '' && $has->run($args) === '1' && (int)$db->query_select_value('content_read','COUNT(*)') === 0, 'guest');
    $GLOBALS['MEMBER_CACHED'] = 7;
    w15_check(get_member() === 7 && $has->run($args) === '0', 'unread');
    $rows = [];
    for ($i=0; $i<501; $i++) $rows[] = "('news','old$i',7,1)";
    $sql->query('INSERT INTO cms_content_read (r_content_type,r_content_id,r_member_id,r_time) VALUES '.implode(',', $rows));
    $seed = 0;
    do {
        mt_srand(++$seed);
    } while (mt_rand(0,100) !== 1 && $seed < 10000);
    $old = static fn() => (int)$db->query_select_value('content_read','COUNT(*)',['r_time'=>1]);
    w15_check($old() === 501 && $seed < 10000, 'expiry fixture');
    mt_srand($seed);
    $mark->run($args);
    w15_check($old() === 1 && $has->run($args) === '1', 'native cleanup limit');
    mt_srand($seed);
    $mark->run($args);
    w15_check($old() === 0 && (int)$db->query_select_value('content_read','COUNT(*)') === 1, 'duplicate and remainder');
    $GLOBALS['MEMBER_CACHED'] = 8;
    w15_check($has->run($args) === '0', 'member isolation');
    echo "DONE boundaries ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo 'FAIL '.basename($e->getFile()).':'.$e->getLine().' '.$e->getMessage()."\n";
} finally {
    restore_error_handler();
}
