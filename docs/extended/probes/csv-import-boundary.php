<?php
// CLI-only adapters. No site bootstrap, member data, network or mail.
if (PHP_SAPI !== 'cli') {
    exit(2);
}
$root = dirname(__DIR__, 3);
$case = $argv[1];
function require_code($name) {}
function get_member() { return 2; }
function access_denied($reason) { throw new RuntimeException('denied'); }
function post_param_string($key, $default) { return $_POST[$key] ?? $default; }
function csrf_filter_active() { return $GLOBALS['case'] !== 'inactive'; }
function check_csrf_token($value) { if ($value !== 'fixture') access_denied('token'); }
function get_custom_file_base() { return sys_get_temp_dir(); }
function php_function_allowed($name) { return false; }
function cns_get_all_custom_fields_match() { $GLOBALS['parsed']++; return array(); }
function http_download_file(...$args) {
    $GLOBALS['downloads']++;
    fwrite($args[10], "Member ID\n");
    return $GLOBALS['case'] === 'failed' ? null : true;
}
$FORUM_DRIVER = new class {
    public function is_super_admin($id) { return $GLOBALS['case'] !== 'member'; }
};
require $root . '/sources_custom/user_import.php';
require $root . '/sources_custom/hooks/systems/cron/user_import.php';
function get_value($name) { return null; }
function set_value($name, $value) { $GLOBALS['scheduled']++; }
$downloads = $parsed = $scheduled = 0;
$file = tempnam(sys_get_temp_dir(), 'csv84');
try {
    $bytes = "Member ID\n";
    file_put_contents($file, $bytes);
    define('USER_IMPORT_TEMP_PATH', basename($file));
    define('USER_IMPORT_URL', in_array($case, array('remote', 'failed')) ? 'https://fixture.invalid/' : null);
    define('USER_IMPORT_ENABLED', !in_array($case, array('disabled', 'cron_off')));
    define('USER_IMPORT_TEST_MODE', false);
    define('USER_IMPORT_DELIM', ',');
    $USER_IMPORT_WANTED = array('id' => 'Member ID');
    $_SERVER['REQUEST_METHOD'] = $case === 'get' ? 'GET' : 'POST';
    if ($case !== 'missing') $_POST['csrf_token'] = $case === 'invalid' ? 'wrong' : 'fixture';
    $cron = in_array($case, array('cron', 'cron_off'));
    $denied = false;
    try {
        if ($cron) {
            (new Hook_cron_user_import())->run();
        } else {
            $entry = explode("require(\$FILE_BASE . '/sources/global.php');", file_get_contents($root . '/data_custom/user_import.php'), 2)[1];
            $sapi = $case === 'cli' ? 'cli' : 'fpm-fcgi';
            eval(str_replace('PHP_SAPI', var_export($sapi, true), $entry));
        }
    } catch (RuntimeException $e) {
        if ($e->getMessage() !== 'denied') throw $e;
        $denied = true;
    }
    $blocked = in_array($case, array('disabled', 'get', 'member', 'missing', 'invalid', 'inactive'));
    if (($blocked !== $denied) || ($parsed !== intval(!$blocked && !in_array($case, array('failed','cron_off')))) ||
        ($downloads !== intval(USER_IMPORT_URL !== null)) || ($scheduled !== intval($case === 'cron')) ||
        (file_get_contents($file) !== $bytes)) {
        throw new RuntimeException($case);
    }
    echo "PASS $case\n";
} finally {
    unlink($file);
}
