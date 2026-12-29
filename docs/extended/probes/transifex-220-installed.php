<?php
// Disposable MyISAM installation only, one request per invocation.
if (PHP_SAPI !== 'cli') {
    exit;
}
function verify220($ok, $label)
{
    if (!$ok) {
        throw new RuntimeException($label);
    }
}
$FILE_BASE = dirname(__DIR__, 3);
$home = dirname($FILE_BASE);
verify220(preg_match('~^/var/tmp/render220\.[a-zA-Z0-9]{6}/core$~D', $FILE_BASE)
    && ini_get('mysqli.default_socket') === $home . '/db.sock'
    && count(file('/proc/net/dev')) === 3 && !function_exists('mail')
    && !ini_get('allow_url_fopen') && ini_get('sendmail_path') === '/bin/false'
    && fileowner($home) !== 0 && (fileperms($home) & 077) === 0, 'Isolation required');
chdir($FILE_BASE);
require $FILE_BASE . '/_config.php';
verify220($SITE_INFO['db_site'] === 'render220' && $SITE_INFO['db_site_host'] === 'localhost'
    && $SITE_INFO['db_forums'] === 'render220' && $SITE_INFO['db_forums_host'] === 'localhost', 'Private database required');
$private220 = new mysqli('localhost', $SITE_INFO['db_site_user'], $SITE_INFO['db_site_password'], 'render220', 0, $home . '/db.sock');
verify220(realpath($private220->query('SELECT @@datadir')->fetch_row()[0]) === $home . '/db'
    && $private220->query("SELECT c_value FROM cms_config WHERE c_name='site_closed'")->fetch_row()[0] === '1', 'Unexpected database');
$private220->close();
unset($SITE_INFO);
$RELATIVE_PATH = '';
$EXTERNAL_CALL = true;
$_SERVER['HTTP_HOST'] = 'render220.invalid';
$action220 = $argv[1];
$language220 = $argv[2];
$ids220 = array_slice($argv, 3);
require $FILE_BASE . '/sources/global.php';
verify220(get_db_site() === 'render220' && get_option('site_closed') === '1', 'Closed site required');
require_code('site');
if ($action220 === 'install-package') {
    verify220(preg_match('/^[0-9a-f]{64}$/D', $language220), 'Expected reviewed package hash');
    $tar220 = $home . '/stage/language_ZZ-' . $language220 . '.tar';
    verify220(realpath($tar220) === $tar220 && hash_file('sha256', $tar220) === $language220, 'Package changed');
    foreach (['lang_custom/ZZ/trial220.ini', 'pages/comcode_custom/ZZ/trial220.txt',
        'sources_custom/hooks/systems/addon_registry/language_ZZ.php'] as $target220) {
        verify220(!file_exists($target220) && !is_link($target220), 'Existing file');
    }
    require_code('addons2');
    require_code('abstract_file_manager');
    require_code('tar');
    require_code('files');
    $archive220 = tar_open($tar220, 'rb');
    $names220 = array_column(tar_get_directory($archive220), 'path');
    tar_close($archive220);
    sort($names220);
    verify220($names220 === ['addon.inf', 'lang_custom/ZZ/trial220.ini', 'pages/comcode_custom/ZZ/trial220.txt',
        'sources_custom/hooks/systems/addon_registry/language_ZZ.php'], 'Unexpected package members');
    install_addon('language_ZZ.tar', null, true, true, $tar220);
    verify220($GLOBALS['SITE_DB']->query_select_value_if_there('addons', 'addon_name',
        ['addon_name' => 'language_ZZ']) === 'language_ZZ', 'Registration failed');
    echo "PASS installed package\n";
    exit;
}
if ($action220 === 'expire-test') {
    verify220(multi_lang_content(), 'Multilingual fixture required');
    $db220 = $GLOBALS['SITE_DB'];
    $where220 = ['the_zone' => '', 'the_page' => 'trial220'];
    $rows220 = $db220->query_select('cached_comcode_pages', ['cc_page_title', 'string_index'], $where220, '', null, null, false, []);
    verify220(count($rows220) > 0, 'Warm page required');
    $before220 = $db220->query_select_value('translate', 'COUNT(*)');
    $count220 = 0;
    foreach ($rows220 as $row220) {
        foreach ($row220 as $key220) {
            $count220 += $db220->query_select_value('translate', 'COUNT(*)', ['id' => $key220]);
        }
    }
    expire_comcode_page_rows('', 'trial220');
    expire_comcode_page_rows('', 'trial220');
    verify220($count220 >= 2 && $db220->query_select_value('translate', 'COUNT(*)') === $before220 - $count220
        && $db220->query_select_value('cached_comcode_pages', 'COUNT(*)', $where220) === 0, 'Unexpected eviction count');
    foreach ($rows220 as $row220) {
        foreach ($row220 as $key220) {
            verify220($db220->query_select_value('translate', 'COUNT(*)', ['id' => $key220]) === 0, 'Orphan cache row');
        }
    }
    echo "PASS title and body eviction\n";
    exit;
}
if ($action220 === 'refresh') {
    require __DIR__ . '/../tools/transifex-cache.php';
    foreach ($ids220 as $id220) {
        translation_refresh($home . '/stage', $id220);
    }
    echo "PASS refresh\n";
    exit;
}
verify220(in_array($language220, ['EN', 'ZZ'], true), 'Fixture language required');
$GLOBALS['USER_LANG_CACHED'] = $language220;
require_lang('trial220', $language220);
$label220 = do_lang('TRIAL220', null, null, null, $language220);
if (in_array('label220', $ids220, true)) {
    $embedded220 = request_page('label220', true, '', null, true)->evaluate();
    $wanted220 = $action220 === 'translated' ? 'Nuevo220' : 'Original220';
    verify220(str_contains($embedded220, $wanted220), 'Stale compiled INI label');
    echo "PASS embedded label\n";
}
$route220 = _request_page('trial220', '', null, $language220);
$html220 = request_page('trial220', true, '', null, true)->evaluate();
$expected220 = $action220 === 'translated' ? 'Nuevo220' : 'Original220';
echo 'ROUTE ', $route220[4], ' LABEL ', $label220, ' BODY ', substr(trim(strip_tags($html220)), 0, 120), "\n";
verify220($label220 === $expected220 && str_contains($html220, $expected220 . 'Body'), 'Unexpected rendered locale');
verify220(!preg_match('~\[/?(?:tt|sup|sub|s|highlight|b)\]~', $html220), 'Unrendered tag');
echo "PASS $action220 $language220\n";
