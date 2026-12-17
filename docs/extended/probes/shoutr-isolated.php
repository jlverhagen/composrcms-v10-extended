<?php
/** Actual addon source; database/chat/forum/language/UI services are explicit in-memory fixtures. */
if (PHP_SAPI !== 'cli') { exit(2); }
$root = $argv[1]; $negative_only = in_array('--negative-only', $argv, true); $baseline = in_array('--baseline', $argv, true);
$checks = 0; $cases = 0; $failures = array();
error_reporting(E_ALL);
set_error_handler(function ($n, $s, $f, $l) { if (error_reporting() & $n) { throw new ErrorException($s, 0, $n, $f, $l); } return false; });
function ck($v, $s) { ++$GLOBALS['checks']; if (!$v) { throw new RuntimeException($s); } }
function tc($s, $f) { ++$GLOBALS['cases']; try { $f(); } catch (Throwable $e) { $GLOBALS['failures'][] = array('case' => $s, 'error' => get_class($e) . ': ' . $e->getMessage()); } }
class Tempcode {
    public $text; public $name; public $params;
    public function __construct($s = '', $n = '', $p = array()) { $this->text = $s; $this->name = $n; $this->params = $p; }
    public function attach($s) { $this->text .= $s instanceof self ? $s->evaluate() : $s; }
    public function evaluate() { return $this->text; }
}
class DatabaseFixture {
    public $calls = array(); public $minimum = 12; public $missing_first = false;
    public function query_select_value_if_there($table, $field, $where) { $this->calls[] = array('minimum', $table, $field, $where); return $this->minimum; }
    public function query_select($table, $fields, $where, $extra, $max) {
        $this->calls[] = array('select', $table, $fields, $where, $extra, $max);
        ck($table === 'chat_rooms' && $fields === array('*') && $max === 1, 'room query');
        if ($this->missing_first) { return array(); }
        return array(array('id' => $where['id'], 'is_im' => 0));
    }
}
class ForumFixture {
    public $profiles = array();
    public function get_username($id) { return $id === 999 ? null : $GLOBALS['current_name']; }
    public function get_member_from_username($s) { return $s === 'deleted' ? null : ($s === 'guest' ? 0 : 42); }
    public function member_profile_hyperlink($id, $profile, $name) { $this->profiles[] = array($id, $profile, $name); return new Tempcode('member:' . ($id ?? 'missing') . ':' . $name); }
}
function cms_version_number() { return 10.0; }
function addon_installed($name) { ck($name === 'chat', 'chat dependency gate'); return $GLOBALS['chat_installed']; }
function require_lang($name) { $GLOBALS['effects']['langs'][] = $name; }
function require_css($name) { $GLOBALS['effects']['css'][] = $name; }
function require_code($name) { $GLOBALS['effects']['requires'][] = $name; }
function require_javascript($name) { $GLOBALS['effects']['js'][] = $name; }
function i_solemnly_declare($v) { ck($v === 7, 'declared contract'); }
function paragraph($s, $id = '', $class = '') { $GLOBALS['effects']['paragraphs'][] = array($s, $id, $class); return new Tempcode('paragraph:' . ($s instanceof Tempcode ? $s->evaluate() : $s)); }
function check_chatroom_access($row, $soft) { $GLOBALS['effects']['access'][] = array($row, $soft); return $GLOBALS['allowed']; }
function get_module_zone($name) { ck($name === 'chat', 'chat zone'); return 'site'; }
function user_lang() { return 'EN'; }
function get_param_integer($key, $default = null) { ck($key === 'room_id', 'room key'); return $GLOBALS['target_room'] ?? $default; }
function post_param_string($name, $default = '') { ck($name === 'shoutbox_message', 'post key'); return $GLOBALS['posted']; }
function get_option($name) { ck(in_array($name, array('chat_default_post_font', 'chat_default_post_colour'), true), 'post option'); return $name === 'chat_default_post_font' ? 'Arial' : '#123456'; }
function chat_post_message(...$args) { $GLOBALS['effects']['posts'][] = $args; return $GLOBALS['post_success']; }
function chat_get_room_content(...$args) { $GLOBALS['effects']['content'][] = $args; return $GLOBALS['messages']; }
function get_member() { return 7; }
function do_lang($name, ...$args) { return $name === 'FLOOD_CONTROL_BLOCKED' ? $GLOBALS['flood_translation'] : $name . (count($args) ? ':' . implode('|', $args) : ''); }
function do_lang_tempcode($name, ...$args) { return new Tempcode(do_lang($name, ...$args)); }
function do_template($name, $params) { $GLOBALS['effects']['templates'][] = array($name, $params); return new Tempcode($name === 'BLOCK_SIDE_SHOUTBOX_MESSAGE' ? $params['MESSAGE']->evaluate() : 'block', $name, $params); }
function get_self_url($keep, $semi, $params) { ck($keep === false && $semi === false, 'self URL flags'); return 'https://fixture.invalid/?room_id=' . $params['room_id']; }
define('I_UNDERSTAND_SQL_INJECTION', 1); define('I_UNDERSTAND_XSS', 2); define('I_UNDERSTAND_PATH_INJECTION', 4);
require $root . '/sources_custom/hooks/systems/addon_registry/shoutr.php';
require $root . '/sources_custom/blocks/side_shoutbox.php';
function reset_fixture() {
    $GLOBALS['target_room'] = 12; $GLOBALS['SHOUTR_POST_HANDLED'] = false;
    $GLOBALS['SITE_DB'] = new DatabaseFixture(); $GLOBALS['FORUM_DRIVER'] = new ForumFixture(); $GLOBALS['DO_NOT_CACHE_THIS'] = false;
    $GLOBALS['effects'] = array_fill_keys(array('langs', 'css', 'requires', 'js', 'paragraphs', 'access', 'posts', 'content', 'templates'), array());
    $GLOBALS['chat_installed'] = true; $GLOBALS['allowed'] = true; $GLOBALS['posted'] = ''; $GLOBALS['post_success'] = true; $GLOBALS['messages'] = array(); $GLOBALS['current_name'] = 'Current'; $GLOBALS['flood_translation'] = 'Wait {1} seconds';
}
function make_string_tempcode($text) { return new Tempcode($text); }
function escape_html($text) { return htmlspecialchars($text, ENT_QUOTES, 'UTF-8'); }
function message($text, $system = 0, $name = 'member', $time = 1700000000) { return array('the_message' => new Tempcode($text), 'system_message' => $system, 'username' => $name, 'member_id' => $name === 'deleted' ? 999 : ($name === 'guest' ? 0 : 42), 'date_and_time' => $time, 'date_and_time_nice' => new Tempcode('nice-time')); }
if ($negative_only) {
    reset_fixture(); $out = (new Block_side_shoutbox())->run(array('max' => -1));
    ck($out->params['NUM_MESSAGES'] === '0' && $out->params['MESSAGES']->evaluate() === '', 'negative limit terminates with zero messages');
    echo json_encode(array('php' => PHP_VERSION, 'negative_probe' => 'terminated', 'assertions' => $checks)) . "\n"; exit(0);
}
tc('registry/template/CSS', function () use ($root) {
    $r = new Hook_addon_registry_shoutr(); ck(count($r->get_file_list()) === 7 && count(array_unique($r->get_file_list())) === 7, 'seven unique payloads');
    foreach ($r->get_file_list() as $p) { ck(is_file($root . '/' . $p), 'payload exists'); }
    ck($r->get_dependencies() === array('requires' => array('JavaScript enabled', 'chat'), 'recommends' => array(), 'conflicts_with' => array()), 'dependency metadata');
    ck($r->get_version() === 10.0 && $r->get_chmod_array() === array() && $r->get_chmod_array(true) === array() && $r->get_copyright_attribution() === array() && $r->get_applicable_tutorials() === array(), 'registry arrays');
    foreach (array('get_author', 'get_category', 'get_description', 'get_licence', 'get_default_icon') as $m) { ck(is_string($r->$m()) && $r->$m() !== '', 'registry text'); }
    $i = (new Block_side_shoutbox())->info(); ck($i['version'] === 3 && $i['parameters'] === array('param', 'max') && $i['locked'] === false, 'block metadata');
    $tpl = file_get_contents($root . '/themes/default/templates_custom/BLOCK_SIDE_SHOUTBOX.tpl');
    foreach (array('{$HAS_ACTUAL_PAGE_ACCESS,chat}', '{$REQUIRE_CSS,shoutbox}', '{MESSAGES}', '{URL}', '{CHATROOM_ID%}', '{LAST_MESSAGE_ID%}', '((SHAKE))', '{$INSERT_SPAMMER_BLACKHOLE}') as $t) { ck(strpos($tpl, $t) !== false, 'static template marker ' . $t); }
    $css = file_get_contents($root . '/themes/default/css_custom/shoutbox.css'); ck(strpos($css, 'icons/24x24/menu/_generic_spare/8') !== false && strpos($css, 'icons/48x48/menu/_generic_spare/8') !== false, 'CSS asset references');
});
foreach (array('missing_chat', 'no_room', 'missing_room', 'denied') as $mode) { tc('gate ' . $mode, function () use ($mode) {
    reset_fixture(); $db = $GLOBALS['SITE_DB'];
    if ($mode === 'missing_chat') { $GLOBALS['chat_installed'] = false; }
    if ($mode === 'no_room') { $db->minimum = null; }
    if ($mode === 'missing_room') { $db->missing_first = true; }
    if ($mode === 'denied') { $GLOBALS['allowed'] = false; }
    $out = (new Block_side_shoutbox())->run(array());
    ck($GLOBALS['effects']['posts'] === array() && $GLOBALS['effects']['content'] === array(), 'gate before chat effects');
    ck($GLOBALS['DO_NOT_CACHE_THIS'] === ($mode === 'denied'), 'access cache flag');
    ck($out->evaluate() === ($mode === 'missing_chat' ? 'paragraph:The chat addon must be installed' : ''), 'gate response');
    if ($mode === 'missing_chat') { ck($db->calls === array() && $GLOBALS['effects']['js'] === array(), 'dependency short circuit'); }
}); }
tc('multiple blocks and repeated room', function () use ($baseline) {
    reset_fixture();
    $GLOBALS['posted'] = 'Synthetic shout';
    foreach (array(8, 12, 12, 9) as $room) {
        (new Block_side_shoutbox())->run(array('param' => $room));
    }
    if ($baseline) {
        // Historical blocks submitted once per render, regardless of the form action.
        ck(array_column($GLOBALS['effects']['posts'], 0) === array(8, 12, 12, 9), 'historical post fan-out');
        return;
    }
    ck(array_column($GLOBALS['effects']['posts'], 0) === array(12), 'exactly one destination');
    ck(array_column($GLOBALS['effects']['content'], 11) === array(false, true, false, false), 'only sender requests post feedback');
    foreach (array(null, 9) as $target) {
        reset_fixture();
        $GLOBALS['posted'] = '((SHAKE))';
        $GLOBALS['target_room'] = $target;
        (new Block_side_shoutbox())->run(array('param' => 12));
        ck(empty($GLOBALS['effects']['posts']), 'no matching room');
    }
});
if (!$baseline) {
    tc('stable author ID and missing profile', function () {
        reset_fixture();
        $row = message('first', 0, 'renamed');
        $row['member_id'] = 73;
        $missing = message('second', 0, 'unknown & unavailable');
        $missing['missing_author'] = true;
        $GLOBALS['messages'] = array($row, $missing);
        (new Block_side_shoutbox())->run(array('max' => 2));
        ck($GLOBALS['FORUM_DRIVER']->profiles === array(array(73, true, 'renamed')), 'use stored ID without a reverse username lookup');
        $templates = $GLOBALS['effects']['templates'];
        ck($templates[1][1]['MEMBER']->evaluate() === 'unknown &amp; unavailable', 'missing author is escaped plain text');
    });
}
$limits = array(null, '', '0', 0, 1, 2, '2.8', 5, 'junk', -1, -100);
if (!$baseline) {
    $limits = array_merge($limits, array(500, 501, PHP_INT_MAX));
}
foreach ($limits as $limit) {
    if ($baseline && (int)$limit < 0) { continue; }
    foreach (array(false, true) as $explicit) { foreach (array('', 'Synthetic shout', '((SHAKE))') as $post) { foreach (array(true, false) as $success) {
        tc('limits/post ' . json_encode(array($limit, $explicit, $post, $success)), function () use ($limit, $explicit, $post, $success, $baseline) {
            reset_fixture(); $GLOBALS['posted'] = $post; $GLOBALS['post_success'] = $success; for ($i = 0; $i < 6; ++$i) { $GLOBALS['messages'][] = message('message' . $i); }
            $map = array('max' => $limit); if ($explicit) { $map['param'] = '12'; }
            $num = min(500, max(0, (int)$limit)); $out = (new Block_side_shoutbox())->run($map);
            ck($out->name === 'BLOCK_SIDE_SHOUTBOX' && $out->params['NUM_MESSAGES'] === (string)$num && $out->params['CHATROOM_ID'] === '12', 'block output');
            ck($out->params['LAST_MESSAGE_ID'] === '-1' && $out->params['BLOCK_PARAMS'] === '', 'legacy polling cursor/empty params retained');
            ck($GLOBALS['effects']['js'] === array('text_ghosts', 'shake', 'shoutbox', 'ajax') && $GLOBALS['effects']['css'] === array('chat'), 'asset requests');
            ck(count($GLOBALS['effects']['posts']) === ($post === '' ? 0 : 1), 'post gate');
            if ($post !== '') { ck($GLOBALS['effects']['posts'][0] === array(12, $post, 'Arial', '#123456', 15), 'actual post callback shape'); }
            $call = $GLOBALS['effects']['content'][0]; ck(count($call) === 12 && $call[0] === 12 && $call[2] === (($baseline || $num === 0) ? $num * 3 : max(50, $num * 3)) && $call[7] === -1 && $call[8] === 'site' && $call[10] === true && $call[11] === ($post !== ''), 'content adapter contract');
            $keep = min(6, $num); $expected = ''; for ($i = 6 - $keep; $i < 6; ++$i) { $expected .= 'message' . $i; }
            ck($out->params['MESSAGES']->evaluate() === $expected, 'newest messages bounded');
            ck(count($GLOBALS['SITE_DB']->calls) === ($explicit ? 1 : 2) + ($baseline ? 1 : 0), 'explicit/default room queries');
            ck(count($GLOBALS['FORUM_DRIVER']->profiles) === 6, 'profile services called for rendered candidates');
        });
    } } }
}
foreach (array('Wait {1} seconds', 'Wait {1} #seconds', 'Attendez ({1}) # unités') as $translation) { foreach (array('', 'Synthetic shout') as $post) {
    tc('message filtering ' . json_encode(array($translation, $post)), function () use ($translation, $post, $baseline) {
        reset_fixture(); $GLOBALS['flood_translation'] = $translation; $GLOBALS['posted'] = $post;
        $flood = str_replace('{1}', '12', $translation);
        $GLOBALS['messages'] = array(message('public'), message('entered room', 1), message($flood, 1), message('[private="Other"]hidden[/private]', 1), message('[private="Current"]own[/private]', 1), message('deleted-public', 0, 'deleted'), message('guest-public', 0, 'guest', null));
        $out = (new Block_side_shoutbox())->run(array('max' => 20)); $expected = 'public' . $flood . ($post === '' ? '' : '[private="Current"]own[/private]') . 'deleted-publicguest-public';
        ck($out->params['MESSAGES']->evaluate() === $expected, 'current private/system/flood filtering preserved');
        $tpl = $GLOBALS['effects']['templates']; $last = $tpl[count($tpl) - 2][1]; ck($last['TIME_RAW'] === '' && $last['TIME'] instanceof Tempcode, 'nullable timestamp strval/Tempcode');
        ck(in_array(array(null, true, 'deleted'), $GLOBALS['FORUM_DRIVER']->profiles, true) === $baseline && in_array(array(0, true, 'guest'), $GLOBALS['FORUM_DRIVER']->profiles, true), 'deleted/guest identities captured');
    });
} }
tc('default max and explicit zero room', function () use ($baseline) {
    reset_fixture(); $out = (new Block_side_shoutbox())->run(array('param' => 0)); ck($out->params['NUM_MESSAGES'] === '5' && $out->params['CHATROOM_ID'] === '0', 'default max/room zero conversion'); ck($GLOBALS['effects']['content'][0][2] === ($baseline ? 15 : 50), 'default overfetch');
});
echo json_encode(array('php' => PHP_VERSION, 'assertions' => $checks, 'cases' => $cases, 'failures' => $failures, 'baseline' => $baseline, 'limits' => 'Actual registry/block source with captured database/chat/forum/access/language/Tempcode/post/asset services. Static template/CSS contracts only. No actual SQL/messages/posts/presence/privacy/permissions/CMS/Tempcode compilation/FPM/browser/security or full polling/animation acceptance. Existing integration behavior preserved; #204.'), JSON_PRETTY_PRINT) . "\n";
exit(count($failures) === 0 ? 0 : 1);
