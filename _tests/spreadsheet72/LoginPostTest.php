<?php
// Standalone CLI regression for the private Admin Zone module. No CMS or login data.
if (PHP_SAPI !== 'cli') {
    exit;
}
require __DIR__ . '/admin_sheet72.php';
function require_code($name) {}
function get_member() { return 4; }
function get_screen_title($name) { return ''; }
function make_string_tempcode($text) { return $text; }
function generate_csrf_token() { return 'fixture'; }
function escape_html($text) { return $text; }
function post_param_string($name) {
    if (!isset($_POST[$name])) {
        throw new RuntimeException('Unexpected required field');
    }
    return $_POST[$name];
}
function post_param_integer($name, $default) { return $default; }
class Hook_task_sheet72 {
    public static function allowed($owner) { return $owner === 4; }
}
$GLOBALS['SITE_DB'] = new class {
    public function query_select(...$args) { return []; }
};
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = ['unrelated' => 'fixture'];
$module = new Module_admin_sheet72();
if (!str_contains($module->run(), 'Queue XLSX')) {
    throw new RuntimeException('Missing form on unrelated POST');
}
$_POST = ['sheet_action' => 'unknown'];
if ($module->run() !== 'Workbook unavailable') {
    throw new RuntimeException('Unexpected action handling');
}
echo PHP_VERSION . " PASS\n";
