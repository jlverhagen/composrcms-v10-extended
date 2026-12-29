<?php
// Disposable MyISAM installation only, one request per invocation.
if (PHP_SAPI !== 'cli') {
    exit;
}
function verify223($ok, $label)
{
    if (!$ok) {
        throw new RuntimeException($label);
    }
}
$FILE_BASE = dirname(__DIR__, 3);
$home = dirname($FILE_BASE);
verify223(preg_match('~^/var/tmp/lifecycle221\.[a-zA-Z0-9]{6}/core$~D', $FILE_BASE)
    && ini_get('mysqli.default_socket') === $home . '/db.sock'
    && count(file('/proc/net/dev')) === 3 && !function_exists('mail')
    && !ini_get('allow_url_fopen') && ini_get('sendmail_path') === '/bin/false'
    && fileowner($home) !== 0 && (fileperms($home) & 077) === 0, 'Isolation required');
chdir($FILE_BASE);
require $FILE_BASE . '/_config.php';
verify223($SITE_INFO['db_site'] === 'translation221' && $SITE_INFO['db_site_host'] === 'localhost'
    && $SITE_INFO['db_forums'] === 'translation221' && $SITE_INFO['db_forums_host'] === 'localhost', 'Private database required');
$private221 = new mysqli('localhost', $SITE_INFO['db_site_user'], $SITE_INFO['db_site_password'], 'translation221', 0, $home . '/db.sock');
verify223(realpath($private221->query('SELECT @@datadir')->fetch_row()[0]) === $home . '/db'
    && $private221->query("SELECT c_value FROM cms_config WHERE c_name='site_closed'")->fetch_row()[0] === '1', 'Unexpected database');
$private221->close();
unset($SITE_INFO);
$RELATIVE_PATH = '';
$EXTERNAL_CALL = true;
$_SERVER['HTTP_HOST'] = 'translation221.invalid';
$_SERVER['REQUEST_METHOD'] = 'GET';
require $FILE_BASE . '/sources/global.php';
require_code('site');
require_code('addons');
require_code('addons2');
require_code('database_action');
require_code('abstract_file_manager');
require_code('tar');
require_code('files');
$action = $argv[1] ?? '';
verify223(in_array($action, ['old','upgrade','install','check','remove','absent'], true), 'package action');
$db = $GLOBALS['SITE_DB'];
$addon = 'transliteration';
$where = ['addon_name'=>$addon];
$old = $action === 'old';
$source = $home . ($old ? '/oldcore223' : '/auditcore223');
$count = $old ? 179 : 183;
$version = static function () use ($db,$where) {
    return $db->query_select_value_if_there('addons','addon_version',$where);
};
$paths = static function () use ($db,$where) {
    return array_column($db->query_select('addons_files',['filename'],$where),'filename');
};
$check = static function ($directory,$inventory,$expected) {
    verify223(count(array_unique($inventory)) === $expected && count($inventory) === $expected, 'inventory');
    foreach ($inventory as $path) {
        verify223(is_file($path) && hash_file('sha256',$path) === hash_file('sha256',$directory.'/'.$path),'modified file ' . $path);
    }
};
if ($action === 'absent') {
    verify223($version() === null && !$paths() && !addon_installed($addon), 'unregistered');
    verify223(function_exists('transliterator_transliterate') === extension_loaded('intl'), 'native state');
} else {
    if ($old || $action === 'install' || $action === 'upgrade') {
        $archive = $home . ($old ? '/oldpkg223/transliteration-10.x.tar' : '/verified223/82/package/transliteration-10.x.tar');
        $tar = tar_open($archive,'rb');
        $members = array_column(tar_get_directory($tar),'path');
        tar_close($tar);
        $members = array_values(array_diff($members,['addon.inf']));
        verify223(count($members) === $count, 'archive count');
        if ($action === 'upgrade') {
            verify223(floatval($version()) === 10.0, 'old version');
            $check($home.'/oldcore223',$paths(),179);
        } else {
            verify223($version() === null && !$paths(), 'fresh install');
        }
        foreach ($members as $path) {
            verify223(is_file($source.'/'.$path) && (!file_exists($path) || in_array($path,$paths(),true)), 'unexpected file ' . $path);
        }
        install_addon('transliteration.tar', null, true, true, $archive);
    }
    verify223(floatval($version()) === ($old ? 10.0 : 10.01), 'registered version');
    $inventory = $paths();
    $check($source,$inventory,$count);
    if ($action === 'check') {
        verify223(addon_installed($addon) && function_exists('transliterator_transliterate'), 'startup');
        verify223((new ReflectionFunction('transliterator_transliterate'))->isInternal() === extension_loaded('intl'), 'owner');
        require_code('character_sets');
        verify223(transliterate_string('CAFÉ') === (extension_loaded('intl') ? 'cafe' : 'CAFE'), 'actual engine');
    }
    if ($action === 'remove') {
        uninstall_addon($addon);
        verify223($version() === null && !$paths(), 'unregister');
        foreach ($inventory as $path) {
            verify223(!file_exists($path), 'removed ' . $path);
        }
    }
}
echo 'PASS ' . $action . ' ' . PHP_VERSION . (extension_loaded('intl') ? ' intl' : ' fallback') . PHP_EOL;
