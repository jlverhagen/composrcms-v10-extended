<?php
// CLI only. Fake request, authorisation and database services. Actual TAR writer.
if (PHP_SAPI !== 'cli' || $argc !== 4) {
    exit(2);
}
$root = dirname(__DIR__, 3);
$fixture = $argv[1];
$format = $argv[2];
$case = $argv[3];
if (!in_array($format, array('sql', 'tar'), true)) {
    exit(2);
}
require $root . '/sources/tar.php';
require $root . '/sources_custom/meta_toolkit_export.php';
$SITE_INFO = array('meta_export_folders' => array('uploads/fixture'));
$FORUM_DRIVER = new class {
    public function is_super_admin($member) { return $GLOBALS['case'] !== 'ordinary'; }
};
$SITE_DB = new class {
    public function query_select_value($table, $field) { return $GLOBALS['case'] === 'large' ? 10001 : 2; }
};
function require_code($name) {}
function get_member() { return 4; }
function access_denied($reason) { throw new RuntimeException('denied'); }
function warn_exit($message) { throw new RuntimeException('stopped'); }
function csrf_filter_active() { return true; }
function check_csrf_token($token) { if ($token !== 'fixture') { throw new RuntimeException('token'); } }
function generate_csrf_token() { return 'fixture'; }
function cms_srv($key) { return $GLOBALS['case'] === 'start' ? 'GET' : 'POST'; }
function cms_ob_end_clean() {}
function get_self_url(...$args) { return 'fixture'; }
function get_custom_file_base() { return $GLOBALS['fixture']; }
function get_file_base() { return $GLOBALS['root']; }
function escape_html($text) { return htmlspecialchars($text, ENT_QUOTES, 'UTF-8'); }
function make_string_tempcode($message) { return $message; }
function get_screen_title(...$args) { return new class { public function evaluate_echo() { echo 'Title'; } }; }
function integer_format($n) { return (string)$n; }
function post_param_string($key, $default = null) { return $_POST[$key] ?? $default; }
function find_all_tables($db) { return array('sample' => array()); }
function get_sql_dump($stream, $drops, $status, $skip, $only) {
    if ($drops || $only !== array('sample')) { throw new LogicException('Unexpected SQL scope'); }
    if ($GLOBALS['case'] === 'overflow') {
        for ($i = 0; $i < 33; $i++) { fwrite($stream, str_repeat('x', 1048576)); }
    }
    fwrite($stream, "fixture SQL\n");
    if ($GLOBALS['case'] === 'partial') { throw new RuntimeException('interrupted'); }
}
$_POST = array(
    'export_selection' => $format === 'sql' ? 'sample' : 'uploads/fixture',
    'csrf_token' => 'fixture',
);
if ($case === 'ordinary' || $case === 'token' || $case === 'unlisted') {
    if ($case === 'token') { unset($_POST['csrf_token']); }
    if ($case === 'unlisted') { $_POST['export_selection'] = 'unapproved'; }
}
try {
    if ($case !== 'start' && $case !== 'preview') {
        ob_start();
        meta_export_page($format);
        $html = ob_get_clean();
        if (!preg_match('/name="export_plan" value="([a-f0-9]{64})"/', $html, $matches)) {
            exit(3);
        }
        $_POST['export_plan'] = ($case === 'changed') ? 'outdated' : $matches[1];
        $_POST['export_confirm'] = ($case === 'unchecked') ? '' : 'yes';
        $_POST['export_action'] = 'download';
    }
    meta_export_page($format);
} catch (RuntimeException $e) {
    while (ob_get_level()) { ob_end_clean(); }
    fwrite(STDERR, $e->getMessage());
    exit(4);
}
