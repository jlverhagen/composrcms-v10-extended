<?php
// Private clone only, guarded by trickstr-installed-bootstrap.php.
if (PHP_SAPI !== 'fpm-fcgi' || !isset($dir) || $dir !== __DIR__ ||
    ini_get('mysqli.default_socket') !== $dir . '/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    !str_starts_with(basename($dir), 'follow80-') || get_option('site_closed') !== '1') {
    exit('isolation');
}
$phase = $_SERVER['W15_PHASE'];
$staff = $phase === 'staff';
if ($staff) {
    $GLOBALS['MEMBER_CACHED'] = 2;
}
$db = $GLOBALS['FORUM_DB'];
$prefix = $db->get_table_prefix();
require_code('cns_forums');
$visible = get_forum_access_sql('id');
$forums = $db->query("SELECT id, CASE WHEN ($visible) THEN 1 ELSE 0 END AS allowed FROM {$prefix}f_forums ORDER BY id");
$render = function ($max = 10) use ($staff) {
    if ($staff) {
        $GLOBALS['MEMBER_CACHED'] = 2;
    }
    return do_block('main_best_posters', array('max' => strval($max)))->evaluate();
};
$check = function ($ok, $name) {
    if (!$ok) {
        exit("FAIL $name\n");
    }
};
$check($staff ? $GLOBALS['FORUM_DRIVER']->is_super_admin(get_member()) : is_guest(), 'actor');
$check(addon_installed('top_posters') && $prefix === 'cms_', 'seed');
$rights = array_column($forums, 'allowed', 'id');
$check($rights[1] && (bool)$rights[3] === $staff, 'permissions');
$stats = function ($max = 10) use ($render) {
    preg_match_all('/[0-9]+ (?:letters|posts)/', $render($max), $hits);
    return implode(' ', $hits[0]);
};
$actual = $stats();
$check($actual === ($staff ? '101 letters 2 posts 57 letters 1 posts' : '57 letters 1 posts 57 letters 1 posts'), 'installed ranking');
$db->query('CREATE TEMPORARY TABLE cms_f_topics (id INT PRIMARY KEY,t_forum_id INT,t_validated INT)');
$db->query('CREATE TEMPORARY TABLE cms_f_posts (p_poster INT,p_topic_id INT,p_validated INT,p_intended_solely_for INT,p_post VARCHAR(64))');
$db->query('CREATE TEMPORARY TABLE cms_translate (id INT PRIMARY KEY,text_original VARCHAR(64))');
$db->query('INSERT INTO cms_f_topics VALUES (1,1,1),(2,3,1),(3,NULL,1),(4,1,0),(5,999999,1)');
$db->query("INSERT INTO cms_translate VALUES (11,'aaa'),(12,'bbbbb'),(13,'ccccccccc')");
$peer = (int)$db->query_value_if_there('SELECT MIN(id) FROM cms_f_members WHERE id>2');
$check($peer > 2, 'peer');
foreach (array(false, true) as $mode) {
    $GLOBALS['HAS_MULTI_LANG_CONTENT'] = $mode;
    $db->query('DELETE FROM cms_f_posts');
    $check($stats() === '', 'empty');
    list($a, $b, $c) = $mode ? array(11, 12, 13) : array("'aaa'", "'bbbbb'", "'ccccccccc'");
    $db->query("INSERT INTO cms_f_posts VALUES (1,1,1,NULL,$c),(2,1,0,NULL,$c),(2,1,1,2,$c),(2,3,1,NULL,$c),(2,4,1,NULL,$c),(2,5,1,NULL,$c),(2,6,1,NULL,$c)");
    $check($stats() === '', 'excluded');
    $db->query("INSERT INTO cms_f_posts VALUES (2,1,1,NULL,$a),(2,1,1,NULL,$b),($peer,2,1,NULL,$c)");
    $best = $staff ? '9 letters 1 posts' : '4 letters 2 posts';
    $check($stats(1) === $best, 'max');
    $check($stats() === ($staff ? $best . ' 4 letters 2 posts' : $best), 'rank');
}
$check(ob_get_clean() === '', 'diagnostics');
echo "PASS $actual\nDONE $phase " . PHP_VERSION . "\n";
