<?php
// CLI only. Capture all forum, database and template effects in memory.
if (PHP_SAPI !== 'cli') exit;
error_reporting(E_ALL);
set_error_handler(function ($level, $message) { throw new ErrorException($message, 0, $level); });
require dirname(__DIR__, 3) . '/site/pages/modules_custom/report_content.php';

require dirname(__DIR__, 3) . '/sources/member_mentions.php';
require dirname(__DIR__, 3) . '/sources/cns_topics.php';
require dirname(__DIR__, 3) . '/sources/cns_forums.php';
require dirname(__DIR__, 3) . '/sources/hooks/systems/content_meta_aware/news.php';
require dirname(__DIR__, 3) . '/sources/hooks/systems/content_meta_aware/download.php';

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
    public function is_super_admin($id) { return $id === 999; }
    public function query_delete(...$args) {}
    public function get_guest_id() { return 1; }
    public function query_select($table, $fields, $where, $extra = '', $limit = null)
    {
        global $fault, $reads;
        $reads[] = $table;
        if ($table === 'report_limits') return array(array('r_window'=>0, 'r_hits'=>0));
        if ($table === 'report_rounds') return isset($where['r_busy']) ? array($where) : array();
        if ($table === 'report_entries') return isset($where['r_post']) ? array($where) : array();
        if ($table === 'f_topics' || $table === 'f_posts') return ($fault === 'missing_post') ? array() : array($where);
        if (($table === 'news' || $table === 'download_downloads') !== ($this === $GLOBALS['SITE_DB'])) throw new RuntimeException('Wrong connection');
        switch ($table) {
            case 'f_forums':
                if ($where !== ($fault === 'numeric' ? array('id'=>7) : array('f_name'=>'reports')) || $limit !== 2) throw new RuntimeException('Forum selector');
                if ($fault === 'missing') return array();
                $row = array('id'=>$fault === 'stale' ? 8 : 7, 'f_parent_forum'=>$fault === 'root' ? null : 1, 'f_redirection'=>$fault === 'redirect' ? 'elsewhere' : '');
                return $fault === 'ambiguous' ? array($row, $row) : array($row);
            case 'group_category_access':
            case 'member_category_access':
                if ($where !== array('module_the_name'=>'forums','category_name'=>'7')) throw new RuntimeException('ACL selector');
                if ($table === 'member_category_access') {
                    if (!str_contains($extra, 'active_until IS NULL OR active_until>')) throw new RuntimeException('Grant lifetime');
                    return $fault === 'personal' ? array(array('member_id'=>19)) : array();
                }
                return array(array('group_id'=>2), array('group_id'=>3));
            case 'f_groups':
                if ($where['id'] === 2) return array(array('g_is_super_admin'=>1));
                if ($fault === 'orphan') return array();
                return array(array('g_is_super_moderator'=>($fault === 'public' ? 0 : 1)));
            case 'news':
            case 'download_downloads':
                if ($where !== array('id'=>5)) throw new RuntimeException('Target selector');
                return $fault === 'deleted' ? array() : array(array($table === 'news' ? 'news_category' : 'category_id'=>$fault === 'nocat' ? null : 4, 'validated'=>$fault === 'hidden' ? 0 : 1));
        }
        throw new RuntimeException($table);
    }
    public function query_select_value_if_there($table, ...$args) {
        if ($table === 'f_forums' && $args === array('f_allows_anonymous_posts', array('id'=>7))) return (int)$GLOBALS['allow'];
        if (!in_array($table, array('report_entries','report_guest_review'), true)) throw new RuntimeException('Unexpected topic lookup');
        $GLOBALS['reads'][] = 'duplicate';
        return $GLOBALS['fault'] === 'duplicate' ? 1 : null;
    }
    public function query_select_value(...$args) { return 1; }
    public function get_table_prefix() { return 'owned_'; }
    public function query_insert($table, ...$args) {
        if ($table === 'report_entries') $GLOBALS['effects'][] = 'insert';
    }
    public function query_update($table, $changes, ...$args) {
        if (is_guest() && !in_array($table, array('report_limits', 'report_guest_review'), true)) throw new RuntimeException('Guest touched member state');
        if (($changes['r_stage'] ?? null) === 2) $GLOBALS['effects'][] = 'review';
        return 1;
    }
}
function get_site_salt() { return 'private-fixture'; }
function get_ip_address($amount) { return $GLOBALS['network'] ?? '192.0.2.*'; }
function get_member() { return is_guest() ? 1 : ($GLOBALS['account'] ?? 14); }
function get_zone_name() { return 'site'; }
function get_module_zone($page) { return $GLOBALS['fault'] === 'nozone' ? null : 'site'; }
function has_actual_page_access($member, $page, $zone) {
    return $member === get_member() && $zone === 'site' && $GLOBALS['fault'] !== $page;
}
function has_privilege($member, $privilege) {
    return $member === get_member() && $privilege === 'may_report_post' && $GLOBALS['fault'] !== 'privilege';
}
function has_category_access($member, $module, $id) {
    if ($module === 'forums') {
        if ($member !== 1 || $id !== '7') throw new RuntimeException('Guest check');
        return $GLOBALS['fault'] === 'guestread';
    }
    return $member === get_member() && $module === ($GLOBALS['target'] === 'news' ? 'news' : 'downloads') && $id === '4' && $GLOBALS['fault'] !== 'category';
}
function cns_check_post($post) {
    if ($GLOBALS['fault'] === 'revoked') $GLOBALS['allow'] = false;
    if ($GLOBALS['fault'] === 'badpost') throw new RejectedReport('badpost');
    if ($GLOBALS['fault'] === 'withdrawn') $GLOBALS['fault'] = 'hidden';
    if ($GLOBALS['fault'] === 'changed') $GLOBALS['fault'] = 'public';
}
function require_code($name) {}
function get_forum_type() { return 'cns'; }
function get_option($name) { return $name === 'reported_times' ? ($GLOBALS['threshold'] ?? '3') : ($GLOBALS['fault'] === 'numeric' ? '7' : 'reports'); }
function get_session_id($even_if_shy = false) {
    if (!is_guest()) throw new RuntimeException('Session used as member identity');
    return $GLOBALS['session'] ?? 'owned-session';
}
function cms_srv($key) { return $_SERVER[$key]; }
function addon_installed($name) { return $name === 'captcha' ? $GLOBALS['submit'] : (in_array($name, array('news', 'downloads', 'unvalidated', 'cns_reported_posts'), true) && $GLOBALS['fault'] !== 'dependency'); }
function enforce_captcha() { if (!$GLOBALS['captcha']) throw new RejectedReport('captcha'); }
function get_content_object($type) {
    if ($GLOBALS['fault'] === 'nohook') return null;
    if ($GLOBALS['fault'] === 'wrongdb') return new class extends Hook_content_meta_aware_news {
        public function info($zone = null, $get_extended_data = false) { return array('connection'=>$GLOBALS['FORUM_DB']) + parent::info(); }
    };
    return $type === 'news' ? new Hook_content_meta_aware_news() : new Hook_content_meta_aware_download();
}
function content_get_details($type, $id) {
    global $fault, $reads;
    $reads[] = 'details';
    $info = get_content_object($type)->info();
    $row = array('submitter'=>55, 'date_and_time'=>100, 'add_date'=>100, 'edit_date'=>$GLOBALS['edited'] ?? 200, 'id'=>$fault === 'wrongid' ? 6 : (int)$GLOBALS['item'], 'validated'=>$fault === 'changedvalidation' ? 0 : 1, $info['category_field']=>$fault === 'moved' ? 8 : 4);
    return array('Owned', null, $info, $row, $GLOBALS['link']);
}
function is_guest() { return $GLOBALS['guest']; }
function simulate_report_mention($type) {
    $GLOBALS['MEMBER_MENTIONS_IN_COMCODE'][] = 17;
    dispatch_member_mention_notifications($type, '9');
    if ($GLOBALS['MEMBER_MENTIONS_IN_COMCODE']) throw new RuntimeException('Pending private mention');
}
function cns_make_topic(...$args) { simulate_report_mention('topic'); if ($args[0] !== 7) throw new RuntimeException('Wrong forum'); $GLOBALS['effects'][] = 'topic'; return 9; }
function cns_make_post(...$args) { simulate_report_mention('post'); if ($args[0] !== 9 || !$args[4] || $args[16] !== 7) throw new RuntimeException('Wrong topic'); $GLOBALS['effects'][] = end($args); return 10; }
function decache($name) { $GLOBALS['evicted'][] = $name; }
function get_param_string($name, $default = null) { if ($name === 'report_mode') return $GLOBALS['mode'] ?? (is_guest() ? 'review' : 'member'); return $name === 'report_round' ? ($GLOBALS['round'] ?? '1') : post_param_string($name); }
function post_param_string($name) { return array('content_type'=>$GLOBALS['target'], 'content_id'=>$GLOBALS['item'], 'post'=>'Owned')[$name]; }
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
function build_url($args, ...$rest) { $GLOBALS['rendered_round'] = $args['report_round']; $GLOBALS['rendered_mode'] = $args['report_mode']; return new Tempcode(); }
function get_posting_form(...$args) {}
function do_template($name, $args) {
    if ($name === 'REPORTED_CONTENT_FCOMCODE') $GLOBALS['form_link'] = $args['URL'];
    return new Tempcode();
}

$target = 'news';
$item = '5';
$fault = '';
$reads = array();
$SITE_DB = new CaptureReport();
$FORUM_DB = $FORUM_DRIVER = new CaptureReport();
$module = new Module_report_content();
$canonical = 'https://owned.invalid/news/5';
$cases = 0;
$MEMBER_MENTIONS_IN_COMCODE = array(42);
try {
    without_member_mention_notifications(function () {
        simulate_report_mention('topic');
        without_member_mention_notifications(function () { simulate_report_mention('post'); });
        simulate_report_mention('post');
        throw new RejectedReport();
    });
} catch (RejectedReport $e) {}
if (!empty($SUPPRESS_MEMBER_MENTIONS) || $MEMBER_MENTIONS_IN_COMCODE !== array(42)) throw new RuntimeException('Mention scope');
$cases++;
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
        if ($result !== $expected || $effects !== ($expected === $canonical ? array('topic', $anonymous === 1, $guest ? 'review' : 'insert') : array())) {
            throw new RuntimeException('Submission mismatch ' . $cases);
        }
        $cases++;
    }
}
$submit = false;
$guest = false;
$_SERVER['REQUEST_METHOD'] = 'GET';
foreach (array(null, new Tempcode(), new Tempcode($canonical)) as $link) {
    $form_link = null;
    try { $module->form(); } catch (RejectedReport $e) {
        if ($e->getMessage() !== 'MISSING_RESOURCE' || ($link && !$link->is_empty())) throw $e;
    }
    if ($form_link !== (($link && !$link->is_empty()) ? $canonical : null)) throw new RuntimeException('Form link mismatch');
    $cases++;
}
$captcha = true;
$_POST = array();
foreach (array(false, true) as $guest)
foreach (array('news', 'download') as $kind) {
    foreach (array(false, true) as $submit) {
        $_SERVER['REQUEST_METHOD'] = $submit ? 'POST' : 'GET';
        foreach (array('', 'numeric', 'report_content', 'dependency', 'privilege', 'guestread', 'personal', 'public', 'orphan', 'root', 'redirect', 'missing', 'ambiguous', 'stale', 'nozone', 'nohook', 'category', 'deleted', 'nocat', 'hidden', 'wrongid', 'changedvalidation', 'moved', 'duplicate', 'other', 'alias', 'overflow', 'wrongdb', $kind === 'news' ? 'news' : 'downloads') as $case) {
            $fault = $case;
            $target = $case === 'other' ? 'post' : $kind;
            $item = $case === 'alias' ? '05' : ($case === 'overflow' ? '999999999999999999999' : '5');
            $effects = $reads = array();
            $form_link = null;
            $success = true;
            try { $submit ? $module->actualiser() : $module->form(); }
            catch (RejectedReport $e) { $success = false; }
            if ($success !== in_array($case, array('', 'numeric'), true)
                || $effects !== (($submit && $success) ? array('topic', false, $guest ? 'review' : 'insert') : array())
                || $form_link !== ((!$submit && $success) ? $canonical : null)
                || (!$success && $case !== 'duplicate' && in_array('duplicate', $reads))
                || (!$success && !in_array($case, array('duplicate','wrongid','changedvalidation','moved')) && in_array('details', $reads))) {
                throw new RuntimeException('Authorization mismatch ' . $kind . '/' . $case);
            }
            $cases++;
        }
    }
}
$target = 'news';
$item = '5';
$submit = true;
$guest = false;
$allow = true;
foreach (array('changed','badpost','withdrawn','revoked') as $fault) {
    $_POST = array('anonymous'=>1);
    $effects = array();
    try { $module->actualiser(); throw new RuntimeException('Unexpected write'); } catch (RejectedReport $e) {}
    if ($effects) throw new RuntimeException('Early write');
    $cases++;
}
if (!empty($SUPPRESS_MEMBER_MENTIONS) || $MEMBER_MENTIONS_IN_COMCODE !== array(42)) throw new RuntimeException('Report mention scope');
echo 'PASS ', PHP_VERSION, ' ', $cases, " report request cases\n";
