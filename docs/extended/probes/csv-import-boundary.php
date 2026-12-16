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
function get_session_id() { return 'fixture-session'; }
function generate_csrf_token() { return 'fixture'; }
function escape_html($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
function cns_make_member(...$args) { $GLOBALS['creates']++; }
function cns_edit_member(...$args) { $GLOBALS['edits']++; }
function produce_salt() { return 'fixture'; }
$creates = $edits = 0;
$SITE_DB = $FORUM_DB = new class {
    public function query_select_value_if_there($table, $field, $where) {
        if ($table === 'f_members') return ($where['id'] === '7') ? 7 : null;
        if ($table !== 'post_tokens' || $where['token'] !== 'fixture' || $where['member_id'] !== 2 ||
            $where['session_id'] !== get_session_id()) return null;
        return 123;
    }
    public function query_update($table, $changes, $where, $end, $max, $start, $affected) {
        if (!$affected || $table !== 'post_tokens' || $changes !== array('generation_time' => 0) ||
            $where['generation_time'] !== 123) throw new RuntimeException('claim');
        return ($GLOBALS['case'] === 'race') ? 0 : 1;
    }
};
function get_custom_file_base() { return sys_get_temp_dir(); }
function php_function_allowed($name) { return false; }
function cns_get_all_custom_fields_match() { $GLOBALS['parsed']++; return array(); }
function http_download_file(...$args) {
    $GLOBALS['downloads']++;
    fwrite($args[10], "Member ID\n");
    return $GLOBALS['case'] === 'failed' ? null : true;
}
$FORUM_DRIVER = new class {
    public function is_super_admin($id) { return $GLOBALS['case'] !== 'member' && $GLOBALS['case'] !== 'member_get'; }
};
require $root . '/sources_custom/user_import.php';
require $root . '/sources_custom/hooks/systems/cron/user_import.php';
function get_value($name) { return null; }
function set_value($name, $value) { $GLOBALS['scheduled']++; }
$downloads = $parsed = $scheduled = 0;
$file = tempnam(sys_get_temp_dir(), 'csv84');
try {
    $bytes = $case === 'rows' ? "Member ID,Username\n7,Existing\n8,New\n,Skipped\nshort\n" : "Member ID\n";
    file_put_contents($file, $bytes);
    define('USER_IMPORT_TEMP_PATH', basename($file));
    define('USER_IMPORT_URL', in_array($case, array('remote', 'failed', 'remote_get')) ? 'https://fixture.invalid/' : null);
    define('USER_IMPORT_ENABLED', !in_array($case, array('disabled', 'cron_off')));
    define('USER_IMPORT_TEST_MODE', false);
    define('USER_IMPORT_DELIM', ',');
    $USER_IMPORT_WANTED = array('id' => 'Member ID');
    define('USER_IMPORT_MATCH_KEY', 'id');
    if ($case === 'rows') $USER_IMPORT_WANTED['m_username'] = 'Username';
    $_SERVER['REQUEST_METHOD'] = in_array($case, array('get','member_get','remote_get')) ? 'GET' : 'POST';
    if ($case !== 'unchecked') $_POST['confirm_import'] = '1';
    if ($case !== 'missing') $_POST['csrf_token'] = $case === 'invalid' ? 'wrong' : 'fixture';
    $cron = in_array($case, array('cron', 'cron_off'));
    $denied = false;
    ob_start();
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
    $html = ob_get_clean();
    $blocked = in_array($case, array('disabled', 'member', 'member_get', 'missing', 'unchecked', 'inactive'));
    $conflict = in_array($case, array('invalid', 'race'));
    $form = in_array($case, array('get', 'remote_get'));
    if (($blocked !== $denied) || ($conflict !== (http_response_code() === 409)) ||
        ($form !== str_contains($html, 'name="confirm_import"')) ||
        ($form && !str_contains($html, 'name="csrf_token" value="fixture"')) ||
        ($parsed !== intval(!$form && !$blocked && !$conflict && !in_array($case, array('failed','cron_off')))) ||
        ($downloads !== intval(!$form && USER_IMPORT_URL !== null)) || ($scheduled !== intval($case === 'cron')) ||
        ($creates !== intval($case === 'rows')) || ($edits !== intval($case === 'rows')) ||
        ($case === 'rows' && (!str_contains($html, 'Rows skipped</dt><dd>2') || substr_count($html, '<dd>1</dd>') !== 2)) ||
        ($case === 'failed' && !str_contains($html, 'Import could not start')) ||
        (file_get_contents($file) !== $bytes)) {
        throw new RuntimeException($case);
    }
    echo "PASS $case\n";
} finally {
    unlink($file);
}
