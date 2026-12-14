<?php
// Private FPM fixture only. Use the retained isolated w15trickstr snapshot.
if (!isset($dir) || __DIR__ !== $dir || PHP_SAPI !== 'fpm-fcgi' ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    get_option('site_closed') !== '1' || !addon_installed('bantr') || !addon_installed('points')) exit('fixture');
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
    require_code('hooks/systems/cron/insults');
    require_code('notifications');
    $forum = $GLOBALS['FORUM_DRIVER'];
    w15_check($forum->get_username(7) === 'w15_bankr_1205' && $forum->get_username(8) === 'w15_bantr_1206', 'owned actors');
    w15_check(get_value('last_insult_time') === '2147483647', 'original pause');
    $db->query('DO 1');
    $sql = $db->connection_write[0];
    foreach (['f_members', 'values'] as $t) {
        $filter = $t === 'f_members' ? 'id IN (1,7,8)' : '1=1';
        if (!$sql->query("CREATE TEMPORARY TABLE w15_$t LIKE cms_$t") ||
            !$sql->query("INSERT INTO w15_$t SELECT * FROM cms_$t WHERE $filter") ||
            !$sql->query("ALTER TABLE w15_$t RENAME TO cms_$t")) throw new RuntimeException('shadow');
    }
    w15_check((int)$GLOBALS['FORUM_DB']->query_select_value('f_members','COUNT(*)') === 3, 'isolated cohort');
    $sql->query("UPDATE cms_f_members SET m_validated=0,m_validated_email_confirm_code='held' WHERE id IN (7,8)");
    $count = static fn($t) => (int)$db->query_select_value($t,'COUNT(*)');
    $topics = $count('f_topics');
    $posts = $count('f_posts');
    $gifts = $count('gifts');
    $challenge = get_file_base().'/text_custom/EN/insults.txt';
    if (realpath($challenge) !== __DIR__.'/site/text_custom/EN/insults.txt') exit('fixture');
    file_put_contents($challenge, 'W15 challenge '.PHP_VERSION."=W15 response to challenge\n");
    $cron = new Hook_cron_insults();
    foreach ([0,7,8] as $id) {
        if ($id) $sql->query("UPDATE cms_f_members SET m_validated=1,m_validated_email_confirm_code='' WHERE id=$id");
        set_value('last_insult_time', '0');
        $start = time();
        $cron->run();
        w15_check((int)get_value('last_insult_time') >= $start, 'scheduled '.$id);
        $delta = (int)($id === 8);
        w15_check($count('f_topics') === $topics+$delta && $count('f_posts') === $posts+$delta, 'selection '.$id);
    }
    $t = $db->query_select('f_topics',['id','t_pt_to','t_pt_from','t_forum_id'],null,'ORDER BY id DESC',1)[0];
    $actors = [$t['t_pt_to'],$t['t_pt_from']];
    sort($actors);
    w15_check($actors === [7,8] && $t['t_forum_id'] === null, 'private topic');
    $post = $db->query_select('f_posts',['p_post','p_poster'],['p_topic_id'=>$t['id']])[0];
    $body = get_translated_text($post['p_post'],$GLOBALS['FORUM_DB']);
    w15_check($post['p_poster'] === $forum->get_guest_id() && str_contains($body,'[b]W15 challenge '.PHP_VERSION.'[/b]'), 'system post');
    w15_check(str_contains($body,get_option('insult_points').' points'), 'configured reward text');
    $cron->run();
    w15_check($count('f_topics') === $topics+1 && $count('f_posts') === $posts+1, 'daily throttle');
    w15_check($count('gifts') === $gifts, 'no premature award');
    require_code('users_inactive_occasionals');
    require_code('points');
    $recipient = $t['t_pt_to'];
    create_session($recipient);
    $GLOBALS['MEMBER_CACHED'] = null;
    w15_check(get_member() === $recipient, 'private recipient');
    $reply = static function ($text) use ($t,$recipient) {
        $_POST['post'] = $_REQUEST['post'] = $text;
        return cns_make_post($t['id'], '', $text, is_starter: false, validated: 1, poster: $recipient,
            check_permissions: false, skip_post_checks: true, is_pt: true, send_notification: false);
    };
    $before = available_points($recipient);
    $reply('Wrong answer');
    w15_check($count('gifts') === $gifts, 'wrong answer');
    $reply('W15 response to challenge');
    w15_check($count('gifts') === $gifts+1, 'one gift');
    unset($GLOBALS['POINT_INFO_CACHE'][$recipient],$GLOBALS['TOTAL_POINTS_CACHE'][$recipient]);
    w15_check(available_points($recipient) === $before+(int)get_option('insult_points'), 'balance');
    $reply('W15 response to challenge');
    w15_check($count('gifts') === $gifts+1 && $count('f_posts') === $posts+5, 'no duplicate gift or congratulations');
    echo "DONE bantr ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo 'FAIL '.basename($e->getFile()).':'.$e->getLine().' '.$e->getMessage()."\n";
} finally {
    restore_error_handler();
}
