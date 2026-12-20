<?php
// Run directly with PHP CLI from a Core checkout. No installation or database required.
if (PHP_SAPI !== 'cli') {
    exit;
}
require dirname(__DIR__, 3) . '/sources/site.php';
require dirname(__DIR__, 3) . '/sources/templates_redirect_screen.php';

class Tempcode
{
    public $items = array();
    public function attach($item) { $this->items[] = $item; }
}
function require_code($name) {}
function get_webservice_result($message) { return null; }
function get_member() { return $GLOBALS['MEMBER_CACHED']; }
function is_guest($id) { return $id === 1; }
function get_session_id() { return 'fixture'; }
function get_param_integer($name, $default) { return $default; }
function get_param_string($name, $default) { return $default; }
function do_lang($key) { return $key; }
function do_lang_tempcode($key) { return $key; }
function escape_html($value) { return htmlspecialchars($value); }
function do_template($name, $args) { return $args['MESSAGE'] ?? $name; }
function assign_refresh($url, $seconds) {}
function check_messages($actual, $expected)
{
    if ($actual !== $expected) {
        throw new RuntimeException('Unexpected messages: ' . json_encode($actual));
    }
}

$FORUM_DRIVER = new class {
    public function is_super_admin($id) { return $id === 2; }
};
$SITE_DB = new class {
    public $queue = array();
    public function query_insert($table, $row) { $this->queue[] = $row['r_message']; }
};
$ATTACH_MESSAGE_CALLED = 0;
foreach (array(null, 1, 3, 2) as $MEMBER_CACHED) {
    foreach (array(false, true) as $TEMPCODE_OUTPUT_STARTED) {
        $ATTACHED_MESSAGES_RAW = $SITE_DB->queue = array();
        $ATTACHED_MESSAGES = $LATE_ATTACHED_MESSAGES = null;
        $REFRESH_URL = array('index.php');
        $GETTING_MEMBER = true;
        attach_admin_warning('STARTUP');
        $GETTING_MEMBER = false;
        check_messages($ATTACHED_MESSAGES_RAW, array());
        attach_admin_warning('MISSING_OPTION', 'setting');
        attach_admin_warning('MISSING_OPTION', 'setting');
        attach_admin_warning('MISSING_LANG_STRING', 'string');
        attach_message('Validation', 'warn');
        $expected = ($MEMBER_CACHED === 2) ? array('ADMIN_DIAGNOSTIC_NOTICE', 'MISSING_OPTION', 'MISSING_LANG_STRING', 'Validation') : array('Validation');
        check_messages(($TEMPCODE_OUTPUT_STARTED ? $LATE_ATTACHED_MESSAGES : $ATTACHED_MESSAGES)->items, $expected);
        check_messages($SITE_DB->queue, array('Validation'));
        $SITE_DB->queue = array();
        _redirect_screen('Title', 'index.php', null, true);
        check_messages($SITE_DB->queue, array('Validation'));
    }
}
echo "Admin diagnostic checks passed.\n";
