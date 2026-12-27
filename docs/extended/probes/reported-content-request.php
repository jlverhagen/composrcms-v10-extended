<?php
// CLI only. Capture all forum, database and template effects in memory.
if (PHP_SAPI !== 'cli') exit;
error_reporting(E_ALL);
set_error_handler(function ($level, $message) { throw new ErrorException($message, 0, $level); });
require dirname(__DIR__, 3) . '/site/pages/modules_custom/report_content.php';

class RejectedReport extends RuntimeException {}
class Tempcode
{
    public function __construct(public $value = '') {}
    public function evaluate() { return $this->value; }
    public function is_empty() { return $this->value === ''; }
}
class CaptureReport
{
    public function forum_id_from_name($name) { return 7; }
    public function query_select_value_if_there(...$args) { return null; }
    public function query_select_value(...$args) { return 1; }
    public function get_table_prefix() { return 'owned_'; }
    public function query_insert(...$args) { $GLOBALS['effects'][] = 'insert'; }
}
function require_code($name) {}
function get_forum_type() { return 'cns'; }
function get_option($name) { return $name === 'reported_times' ? '3' : 'reports'; }
function get_session_id() { return 'owned'; }
function cms_srv($key) { return $_SERVER[$key]; }
function addon_installed($name) { return $name === 'captcha' && $GLOBALS['submit']; }
function enforce_captcha() { if (!$GLOBALS['captcha']) throw new RejectedReport('captcha'); }
function content_get_details(...$args) { return array('Owned', null, array(), array(), $GLOBALS['link']); }
function is_guest() { return $GLOBALS['guest']; }
function cns_forum_allows_anonymous_posts($forum) { return $forum === 7 && $GLOBALS['allow']; }
function cns_make_topic(...$args) { $GLOBALS['effects'][] = 'topic'; return 9; }
function cns_make_post(...$args) { $GLOBALS['effects'][] = end($args); return 10; }
function decache($name) {}
function get_param_string($name) { return post_param_string($name); }
function post_param_string($name) { return array('content_type'=>'news', 'content_id'=>'5', 'post'=>'Owned')[$name]; }
function post_param_integer($name, $default) { return $_POST[$name] ?? $default; }
function warn_exit($reason) { throw new RejectedReport($reason); }
function do_lang_tempcode($name, ...$args) { return $name; }
function do_lang($name, ...$args) { return $name; }
function redirect_screen($title, $url, $message) { return $url->evaluate(); }
function build_keep_form_fields(...$args) {}
function paragraph($text) {}
function escape_html($text) { return $text; }
function integer_format($n) { return (string)$n; }
function url_default_parameters__enable() {}
function url_default_parameters__disable() {}
function form_input_various_ticks(...$args) {}
function build_url(...$args) { return new Tempcode(); }
function get_posting_form(...$args) {}
function do_template($name, $args) {
    if ($name === 'REPORTED_CONTENT_FCOMCODE') $GLOBALS['form_link'] = $args['URL'];
    return new Tempcode();
}

$SITE_DB = $FORUM_DB = $FORUM_DRIVER = new CaptureReport();
$module = new Module_report_content();
$canonical = 'https://owned.invalid/news/5';
$cases = 0;
foreach (array('GET', 'POST') as $method) {
    $_SERVER['REQUEST_METHOD'] = $method;
    foreach (array(false, true) as $guest)
    foreach (array(false, true) as $allow)
    foreach (array(null, 0, 1, 2) as $anonymous)
    foreach (array(null, new Tempcode(), new Tempcode($canonical)) as $link)
    foreach (array(false, true) as $captcha) {
        $_POST = array('url'=>'https://ignored.invalid/', 'anonymous'=>$anonymous);
        $effects = array();
        $submit = true;
        $expected = 'ACCESS_DENIED';
        if ($method === 'POST') {
            if (!$captcha) $expected = 'captcha';
            elseif (!$link || $link->is_empty()) $expected = 'MISSING_RESOURCE';
            elseif (!$anonymous || ($anonymous === 1 && !$guest && $allow)) $expected = $canonical;
        }
        try { $result = $module->actualiser(); } catch (RejectedReport $e) { $result = $e->getMessage(); }
        if ($result !== $expected || $effects !== ($expected === $canonical ? array('topic', $anonymous === 1, 'insert') : array())) {
            throw new RuntimeException('Submission mismatch ' . $cases);
        }
        $cases++;
    }
}
$submit = false;
$_SERVER['REQUEST_METHOD'] = 'GET';
foreach (array(null, new Tempcode(), new Tempcode($canonical)) as $link) {
    $form_link = null;
    try { $module->form(); } catch (RejectedReport $e) {
        if ($e->getMessage() !== 'MISSING_RESOURCE' || ($link && !$link->is_empty())) throw $e;
    }
    if ($form_link !== (($link && !$link->is_empty()) ? $canonical : null)) throw new RuntimeException('Form link mismatch');
    $cases++;
}
echo 'PASS ', PHP_VERSION, ' ', $cases, " report request cases\n";
