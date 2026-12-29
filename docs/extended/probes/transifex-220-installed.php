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
$route220 = _request_page('trial220', '', null, $language220);
$html220 = request_page('trial220', true, '', null, true)->evaluate();
$expected220 = $action220 === 'translated' ? 'Nuevo220' : 'Original220';
echo 'ROUTE ', $route220[4], ' LABEL ', $label220, ' BODY ', substr(trim(strip_tags($html220)), 0, 120), "\n";
verify220($label220 === $expected220 && str_contains($html220, $expected220 . 'Body'), 'Unexpected rendered locale');
verify220(!str_contains($html220, '[tt]') && !str_contains($html220, '[sup]') && !str_contains($html220, '[s]'), 'Unrendered tag');
echo "PASS $action220 $language220\n";
